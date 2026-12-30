<?php

namespace App\Http\Controllers\App;

use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProductFile;
use App\Http\Controllers\Controller;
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
                ->with('product.files')->latest('paid_at')->get(),
        ]);
    }

    public function download(Request $request, StoreOrder $order, StoreProductFile $file): StreamedResponse
    {
        abort_unless(
            $order->user_id === $request->user()->id && $order->isPaid() && $file->store_product_id === $order->store_product_id,
            404,
        );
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
