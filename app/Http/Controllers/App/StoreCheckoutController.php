<?php

namespace App\Http\Controllers\App;

use App\Domain\Commerce\Services\PayPalClient;
use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProduct;
use App\Domain\Store\Services\ServiceBrief;
use App\Domain\Store\Services\SettleStoreOrder;
use App\Domain\Store\Services\StoreFunnel;
use App\Http\Controllers\Controller;
use App\Support\FollowStep;
use App\Support\FreeMode;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

/** شراء حزمة: مراجعة الطلب ← PayPal ← التأكيد. */
class StoreCheckoutController extends Controller
{
    /** PayPal approval links live for about three hours; an older pending order gets a fresh one instead. */
    private const REUSE_PENDING_MINUTES = 120;

    public function show(Request $request, StoreProduct $product, PayPalClient $paypal): View|RedirectResponse
    {
        abort_unless($product->isPublished(), 404);
        if ($product->ownedBy($request->user())) {
            return $this->alreadyOwned($product);
        }
        if (! $product->hasCapacity()) {
            return $this->full($product);
        }

        if ($platform = FollowStep::pending($request)) {
            return view('site.store.follow', compact('product', 'platform'));
        }

        return view('site.store.checkout', ['product' => $product->load('files'), 'paymentsEnabled' => $paypal->acceptsPayments(), 'free' => FreeMode::on(), 'answers' => ServiceBrief::draft($request->user()->id, $product)]);
    }

    /** Opens our account on the platform this visit came from, and remembers that it was opened. */
    public function followOpen(Request $request, StoreProduct $product): RedirectResponse
    {
        if (! $platform = FollowStep::pending($request)) {
            return redirect()->route('app.store.checkout', $product);
        }
        FollowStep::markOpened($request, $platform['key']);

        return redirect()->away($platform['url']);
    }

    public function followDone(Request $request, StoreProduct $product): RedirectResponse
    {
        $checkout = redirect()->route('app.store.checkout', $product);
        if (! $platform = FollowStep::pending($request)) {
            return $checkout;
        }
        if ($platform['required'] && ! FollowStep::opened($request, $platform['key'])) {
            return $checkout->with('info', 'افتح حسابنا أولاً من الزر، ثم ارجع وأكمل الطلب.');
        }

        return $checkout->withCookie(FollowStep::complete($request, $platform['key']));
    }

    public function store(Request $request, StoreProduct $product, PayPalClient $paypal, StoreFunnel $funnel, SettleStoreOrder $settle): RedirectResponse
    {
        abort_unless($product->isPublished(), 404);
        if ($product->ownedBy($request->user())) {
            return $this->alreadyOwned($product);
        }
        if (! $product->hasCapacity()) {
            return $this->full($product);
        }
        if (FollowStep::pending($request)) {
            return redirect()->route('app.store.checkout', $product);
        }
        if (FreeMode::on()) {
            $funnel->track($request, 'store.checkout', $product);
            $order = $settle->free($request->user(), $product, $product->isService() ? ServiceBrief::validated($request, $product) : null, StoreFunnel::source($request));

            return $order ? redirect()->route('app.purchases.index')->with('status', $this->paidMessage($order)) : $this->full($product);
        }
        if (! $paypal->acceptsPayments()) {
            return back()->withErrors(['payment' => 'الدفع عبر PayPal غير مفعّل حالياً. تواصل مع الدعم.']);
        }

        $brief = $product->isService() ? ServiceBrief::validated($request, $product) : null;
        $isTest = config('services.paypal.mode') !== 'live';
        $funnel->track($request, 'store.checkout', $product);
        $amount = $product->amountDue();
        $order = StoreOrder::query()
            ->where('is_test', $isTest)->where('user_id', $request->user()->id)->where('store_product_id', $product->id)
            ->where('status', 'pending')->where('amount', $amount)->where('currency', $product->currency)
            ->where('locale', app()->getLocale())->where('created_at', '>=', now()->subMinutes(self::REUSE_PENDING_MINUTES))
            ->latest('id')->first()
            ?? StoreOrder::query()->create([
                'public_id' => (string) Str::uuid(), 'user_id' => $request->user()->id, 'store_product_id' => $product->id,
                'product_title' => $product->text('title'), 'locale' => app()->getLocale(), 'amount' => $amount, 'currency' => $product->currency, 'status' => 'pending',
                'type' => $product->type, 'delivery_days' => $product->delivery_days,
                'source' => StoreFunnel::source($request), 'is_test' => $isTest,
            ]);

        if ($brief) {
            $order->update(['brief' => $brief]);
        }

        try {
            $created = $paypal->createOrder(
                $order->public_id, $order->amount, $order->currency, __('أثر').' — '.$order->product_title,
                route('app.store.paypal.return'), route('app.store.paypal.cancel'),
            );
        } catch (HttpClientException|RuntimeException $e) {
            Log::error('store.create_order.failed', ['order' => $order->public_id, 'error' => $e->getMessage()]);

            return back()->withErrors(['payment' => 'تعذر بدء الدفع عبر PayPal الآن. حاول بعد قليل.']);
        }
        $order->update(['provider_checkout_id' => $created['id']]);

        return redirect()->away($created['approve_url']);
    }

    /** PayPal sends the buyer back here with ?token=<paypal order id> after approval. */
    public function paypalReturn(Request $request, PayPalClient $paypal, SettleStoreOrder $settle): RedirectResponse
    {
        $order = $this->ownOrder($request);
        $purchases = redirect()->route('app.purchases.index');
        if ($order->status === 'refunded') {
            return $purchases->withErrors(['payment' => 'استُرد مبلغ هذا الطلب من قبل.']);
        }
        if ($order->isPaid()) {
            return $purchases->with('status', $this->paidMessage($order));
        }

        if (FreeMode::on()) {
            return redirect()->route('app.store.checkout', $order->product)->with('info', 'صار كل شيء مجانيًا، فلم نكمل الدفع ولم يُخصم منك شيء. أكمل طلبك من هنا.');
        }

        try {
            $captured = $paypal->captureOrder($order->provider_checkout_id);
            $capture = PayPalClient::completedCapture($captured);
            if (! $capture) {
                return $purchases->with('info', 'الدفعة قيد المراجعة لدى PayPal. ستظهر ملفاتك هنا فور تأكيدها.');
            }
            $settle->paid($order->public_id, $order->provider_checkout_id, $capture, $captured, 'return');
        } catch (HttpClientException $e) {
            if ($e instanceof RequestException && str_contains((string) $e->response?->body(), 'ORDER_ALREADY_CAPTURED')) {
                return $purchases->with('info', 'تم استلام الدفعة. ستظهر ملفاتك خلال لحظات؛ حدّث الصفحة.');
            }
            Log::error('store.capture.failed', ['order' => $order->public_id, 'error' => $e->getMessage()]);

            return $purchases->withErrors(['payment' => __('تعذر تأكيد الدفعة مع PayPal. إن خُصم المبلغ فستظهر ملفاتك تلقائياً، أو تواصل مع الدعم برقم الطلب :id', ['id' => $order->public_id])]);
        } catch (InvalidArgumentException $e) {
            Log::warning('store.capture.mismatch', ['order' => $order->public_id, 'reason' => $e->getMessage()]);

            return $purchases->withErrors(['payment' => __('الدفعة لا تطابق الطلب. تواصل مع الدعم برقم الطلب :id', ['id' => $order->public_id])]);
        }

        return $purchases->with('status', $this->paidMessage($order));
    }

    public function paypalCancel(Request $request): RedirectResponse
    {
        $order = $this->ownOrder($request);
        StoreOrder::query()->whereKey($order->id)->where('status', 'pending')->update(['status' => 'cancelled', 'updated_at' => now()]);

        return $order->product->isPublished()
            ? redirect()->route('store.show', $order->product)->with('info', $order->brief ? 'أُلغيت عملية الدفع ولم يُخصم شيء. إجاباتك محفوظة إن أردت الإكمال.' : 'أُلغيت عملية الدفع ولم يُخصم شيء.')
            : redirect()->route('store.index');
    }

    private function ownOrder(Request $request): StoreOrder
    {
        $token = $request->query('token');
        abort_unless(is_string($token) && $token !== '' && strlen($token) <= 64, 404);

        return StoreOrder::query()->where('provider_checkout_id', $token)->where('user_id', $request->user()->id)->firstOrFail();
    }

    private function paidMessage(StoreOrder $order): string
    {
        if ($order->amount === 0) {
            return $order->isService() ? 'وصلنا طلبك وإجاباتك. بدأنا العمل، وموعد التسليم مكتوب أدناه.' : 'ملفاتك جاهزة للتنزيل.';
        }
        if ($order->isService() && $order->refresh()->brief_at) {
            return 'تم الدفع ووصلتنا إجاباتك. بدأنا العمل، وموعد التسليم مكتوب أدناه.';
        }

        return $order->isService() ? 'تم الدفع. أجب عن الأسئلة أدناه لنبدأ العمل.' : 'تم الدفع. ملفاتك جاهزة للتنزيل.';
    }

    private function full(StoreProduct $product): RedirectResponse
    {
        return redirect()->route('store.show', $product)->with('info', 'اكتمل عدد الطلبات التي نستطيع تنفيذها الآن. عُد بعد أيام أو تواصل معنا.');
    }

    private function alreadyOwned(StoreProduct $product): RedirectResponse
    {
        return redirect()->route('app.purchases.index')->with('info', $product->isService()
            ? 'لديك طلب مفتوح لهذه الخدمة. تابعه من هنا.' : 'هذه الحزمة ضمن مشترياتك. نزّلها من هنا متى شئت.');
    }
}
