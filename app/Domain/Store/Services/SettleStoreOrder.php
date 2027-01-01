<?php

namespace App\Domain\Store\Services;

use App\Domain\Commerce\Services\PayPalClient;
use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProduct;
use App\Mail\StorePurchaseReady;
use App\Mail\StoreServiceNotice;
use App\Models\User;
use App\Support\FreeMode;
use App\Support\SiteLocale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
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
        $this->notify($order);

        return true;
    }

    /**
     * Give a pack or open a service order at no charge. Null when the last service place has just been taken.
     *
     * @param  list<array{q:string,a:string}>|null  $brief
     */
    public function free(User $user, StoreProduct $product, ?array $brief, string $source): ?StoreOrder
    {
        $created = false;
        $order = DB::transaction(function () use ($user, $product, $brief, $source, &$created): ?StoreOrder {
            User::query()->whereKey($user->id)->lockForUpdate()->first(); // keeps parallel orders inside the account's free limit
            // The lock makes a double click one order, and keeps two people from taking the last place.
            $product = StoreProduct::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            if ($product->ownedBy($user)) {
                return $product->orders()->where('user_id', $user->id)->where('status', 'paid')->latest('id')->first();
            }
            if (! $product->hasCapacity() || FreeMode::ordersUsed($user) >= FreeMode::ordersPerUser()) {
                return null;
            }
            $created = true;
            $order = new StoreOrder([
                'public_id' => (string) Str::uuid(), 'user_id' => $user->id, 'store_product_id' => $product->id,
                'product_title' => $product->text('title'), 'locale' => app()->getLocale(), 'amount' => 0, 'currency' => $product->currency,
                'status' => 'paid', 'paid_at' => now(), 'type' => $product->type, 'delivery_days' => $product->delivery_days,
                'source' => $source, 'is_test' => false, 'brief' => $brief,
            ]);
            $order->fill($brief ? ServiceBrief::clock($order) : [])->save();

            return $order;
        });
        if ($created) {
            $this->notify($order);
        }

        return $order;
    }

    private function notify(StoreOrder $order): void
    {
        if ($order->isService() && $order->brief_at) {
            ServiceBrief::notifyTeam($order);
        }
        // A mail failure must never undo or hide a purchase that already happened.
        if ($order->user) {
            rescue(fn () => Mail::to($order->user)->queue($order->isService() && $order->brief_at
                ? (new StoreServiceNotice(__('بدأنا العمل: :title', ['title' => $order->product_title], $order->locale), __($order->amount === 0 ? 'وصلتنا إجاباتك. موعد التسليم: :date.' : 'تأكد الدفع ووصلتنا إجاباتك. موعد التسليم: :date.', ['date' => $order->due_at->format('Y/m/d')], $order->locale), __('تابع طلبك', [], $order->locale), SiteLocale::url($order->locale, '/app/purchases'), $order->public_id))->locale($order->locale)
                : ($order->isService()
                ? (new StoreServiceNotice(__('خطوة واحدة لنبدأ: :title', ['title' => $order->product_title], $order->locale), __('تأكد الدفع. أجب عن أسئلة الخدمة في صفحة مشترياتك، ويبدأ حساب موعد التسليم بعدها.', [], $order->locale), __('أجب عن الأسئلة', [], $order->locale), SiteLocale::url($order->locale, '/app/purchases'), $order->public_id))->locale($order->locale)
                : (new StorePurchaseReady($order))->locale($order->locale))));
        }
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
