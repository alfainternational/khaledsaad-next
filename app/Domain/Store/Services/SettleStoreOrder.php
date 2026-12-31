<?php

namespace App\Domain\Store\Services;

use App\Domain\Commerce\Services\PayPalClient;
use App\Domain\Store\Models\StoreOrder;
use App\Mail\StorePurchaseReady;
use App\Mail\StoreServiceNotice;
use App\Support\SiteLocale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

/**
 * Turn a confirmed PayPal capture into a right to download, and take that right back on a full refund.
 * Both directions are idempotent, because the return URL and the webhook race each other.
 */
class SettleStoreOrder
{
    /**
     * @param  array{id:string,amount_minor:int,currency:string}  $capture
     *
     * @throws InvalidArgumentException when the order is unknown or the capture does not match its snapshot
     */
    public function paid(string $publicId, string $paypalOrderId, array $capture, array $payload, string $source): bool
    {
        $order = DB::transaction(function () use ($publicId, $paypalOrderId, $capture, $payload, $source): ?StoreOrder {
            $order = StoreOrder::query()->where('public_id', $publicId)->lockForUpdate()->first();
            if (! $order) {
                throw new InvalidArgumentException('طلب المتجر غير معروف.');
            }
            if (in_array($order->status, ['paid', 'refunded'], true)) {
                return null;
            }
            if ($order->provider_checkout_id !== $paypalOrderId) {
                throw new InvalidArgumentException('معرّف PayPal لا يطابق طلب المتجر.');
            }
            if ($order->amount !== (int) $capture['amount_minor'] || strtoupper($order->currency) !== strtoupper($capture['currency'])) {
                throw new InvalidArgumentException('قيمة الدفعة أو عملتها لا تطابق طلب المتجر.');
            }

            // `cancelled` settles too: a buyer who cancels, goes back and approves has paid, and must get the files.
            $order->update([
                'status' => 'paid',
                'provider_capture_id' => $capture['id'],
                'payload' => ['source' => $source] + $payload,
                'paid_at' => now(),
            ] + ($order->isService() && $order->brief ? ServiceBrief::clock($order) : []));

            return $order;
        });

        if ($order === null) {
            return false;
        }
        if ($order->isService() && $order->brief_at) {
            ServiceBrief::notifyTeam($order);
        }
        // A mail failure must never undo or hide a purchase that already happened.
        if ($order->user) {
            rescue(fn () => Mail::to($order->user)->queue($order->isService() && $order->brief_at
                ? (new StoreServiceNotice(__('بدأنا العمل: :title', ['title' => $order->product_title], $order->locale), __('تأكد الدفع ووصلتنا إجاباتك. موعد التسليم: :date.', ['date' => $order->due_at->format('Y/m/d')], $order->locale), __('تابع طلبك', [], $order->locale), SiteLocale::url($order->locale, '/app/purchases'), $order->public_id))->locale($order->locale)
                : ($order->isService()
                ? (new StoreServiceNotice(__('خطوة واحدة لنبدأ: :title', ['title' => $order->product_title], $order->locale), __('تأكد الدفع. أجب عن أسئلة الخدمة في صفحة مشترياتك، ويبدأ حساب موعد التسليم بعدها.', [], $order->locale), __('أجب عن الأسئلة', [], $order->locale), SiteLocale::url($order->locale, '/app/purchases'), $order->public_id))->locale($order->locale)
                : (new StorePurchaseReady($order))->locale($order->locale))));
        }

        return true;
    }

    /** Returns a note when nothing was revoked, null when access was withdrawn (or already had been). */
    public function refunded(StoreOrder $order, int $refundedMinor): ?string
    {
        return DB::transaction(function () use ($order, $refundedMinor): ?string {
            $locked = StoreOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'refunded') {
                return null;
            }
            if ($locked->status !== 'paid') {
                return 'refund for a store order that is not paid';
            }
            if ($refundedMinor < $locked->amount) {
                return 'partial refund: access kept';
            }
            $locked->update(['status' => 'refunded', 'refunded_at' => now()]);

            return null;
        });
    }

    /** The store order a refund/reversal event belongs to, by our own id first and the capture link second. */
    public function orderForRefund(array $resource): ?StoreOrder
    {
        $customId = (string) ($resource['custom_id'] ?? '');
        if ($customId !== '' && $order = StoreOrder::query()->where('public_id', $customId)->first()) {
            return $order;
        }
        $up = collect($resource['links'] ?? [])->firstWhere('rel', 'up')['href'] ?? '';
        $captureId = basename((string) parse_url((string) $up, PHP_URL_PATH));

        return $captureId === '' ? null : StoreOrder::query()->where('provider_capture_id', $captureId)->first();
    }

    /** Total refunded so far when PayPal reports it, otherwise the amount of this refund alone. */
    public static function refundedMinor(array $resource): int
    {
        return PayPalClient::toMinor((string) ($resource['seller_payable_breakdown']['total_refunded_amount']['value']
            ?? $resource['amount']['value'] ?? '0'));
    }
}
