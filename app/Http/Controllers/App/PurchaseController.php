<?php

namespace App\Http\Controllers\App;

use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreOrderFile;
use App\Domain\Store\Models\StoreProductFile;
use App\Http\Controllers\Controller;
use App\Mail\StoreServiceNotice;
use App\Support\SiteLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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
        $questions = array_values($order->product->text('questions') ?? []);
        $data = $request->validate(
            ['answers' => ['required', 'array', 'size:'.count($questions)], 'answers.*' => ['required', 'string', 'max:3000']],
            ['answers.*.required' => __('أجب عن كل الأسئلة. اكتب «لا يوجد» إن لم ينطبق السؤال.'), 'answers.*.max' => __('الإجابة أطول من 3000 حرف.')],
        );
        $due = now()->addWeekdays($order->delivery_days ?? 7)->endOfDay();
        $order->update([
            'brief' => array_map(fn ($q, $i) => ['q' => $q, 'a' => (string) ($data['answers'][$i] ?? '')], $questions, array_keys($questions)),
            'brief_at' => now(), 'due_at' => $due,
        ]);
        rescue(fn () => Mail::to(config('platform.support_email'))->queue(new StoreServiceNotice(
            'طلب خدمة جاهز للتنفيذ: '.$order->product_title, 'أجاب المشتري عن الأسئلة. آخر موعد للتسليم: '.$due->format('Y/m/d').'.',
            'افتح الطلب', SiteLocale::url('ar', route('admin.store.orders.show', $order, false)), $order->public_id,
        )));

        return back()->with('status', __('وصلتنا إجاباتك. موعد التسليم: :date.', ['date' => $due->format('Y/m/d')]));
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
