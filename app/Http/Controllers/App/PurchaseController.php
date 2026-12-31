<?php

namespace App\Http\Controllers\App;

use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreOrderFile;
use App\Domain\Store\Models\StoreProductFile;
use App\Domain\Store\Services\ServiceBrief;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** مشترياتي وتنزيل الملفات. Every download re-checks that this user holds a paid, unrefunded order. */
class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        return view('app.purchases.index', [
            'orders' => StoreOrder::query()->where('user_id', $request->user()->id)->whereIn('status', ['paid', 'refunded'])
                ->with('product.files', 'deliveries')->latest('paid_at')->get(),
        ]);
    }

    public function download(Request $request, StoreOrder $order, StoreProductFile $file): StreamedResponse
    {
        abort_unless(
            $order->user_id === $request->user()->id && $order->isPaid() && ! $order->isService() && $file->store_product_id === $order->store_product_id,
            404,
        );

        return $this->send($order, $file);
    }

    public function delivery(Request $request, StoreOrder $order, StoreOrderFile $file): StreamedResponse
    {
        abort_unless($order->user_id === $request->user()->id && $order->isPaid() && $file->store_order_id === $order->id, 404);

        return $this->send($order, $file);
    }

    /** The answers start the delivery clock, so they are accepted once. */
    public function brief(Request $request, StoreOrder $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id && $order->isPaid() && $order->isService(), 404);
        if ($order->brief_at) {
            return back()->with('info', 'وصلتنا إجاباتك من قبل. لأي إضافة تواصل معنا برقم الطلب.');
        }
        $order->update(['brief' => ServiceBrief::validated($request, $order->product)] + ServiceBrief::clock($order));
        ServiceBrief::notifyTeam($order);

        return back()->with('status', __('وصلتنا إجاباتك. موعد التسليم: :date.', ['date' => $order->due_at->format('Y/m/d')]));
    }

    private function send(StoreOrder $order, StoreProductFile|StoreOrderFile $file): StreamedResponse
    {
        $disk = Storage::disk(StoreProductFile::DISK);
        if (! $disk->exists($file->path)) {
            Log::error('store.file.missing', ['file' => $file->id, 'order' => $order->public_id]);
            abort(404);
        }
        $order->increment('downloads_count', 1, ['last_downloaded_at' => now()]);

        return $disk->download($file->path, $file->name, [
            'Content-Type' => $file->mime, 'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex',
        ]);
    }
}
