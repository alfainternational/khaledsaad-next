<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProductFile;
use App\Http\Controllers\Controller;
use App\Mail\StoreServiceNotice;
use App\Support\SiteLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** تنفيذ طلب خدمة: قراءة إجابات المشتري ثم تسليم الملفات. */
class StoreOrderController extends Controller
{
    private const EXTENSIONS = 'pdf,zip,docx,xlsx,pptx,csv,txt,md,png,jpg,jpeg';

    public function show(Request $request, StoreOrder $order): View
    {
        $this->authorizeOrder($request, $order);

        return view('admin.store.order', ['order' => $order->load('user', 'deliveries')]);
    }

    public function deliver(Request $request, StoreOrder $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        if (! $order->isPaid() || ! $order->brief_at) {
            return back()->withErrors(['file' => 'لا يُسلَّم إلا طلب مدفوع أجاب صاحبه عن الأسئلة.']);
        }
        $data = $request->validate([
            'file' => ['required', 'file', 'max:102400', 'extensions:'.self::EXTENSIONS, 'mimes:'.self::EXTENSIONS],
            'note' => ['nullable', 'string', 'max:3000'],
        ], ['file.required' => 'أرفق ملف التسليم.', 'file.extensions' => 'نوع الملف غير مسموح.', 'file.mimes' => 'محتوى الملف لا يطابق نوعاً مسموحاً.']);

        $upload = $request->file('file');
        $path = $upload->store('store/orders/'.$order->id, StoreProductFile::DISK);
        if ($path === false) {
            return back()->withErrors(['file' => 'تعذر حفظ الملف على القرص.']);
        }
        try {
            DB::transaction(function () use ($request, $order, $upload, $path, $data): void {
                $order->deliveries()->create([
                    'name' => StoreProductFile::safeName($upload->getClientOriginalName()), 'path' => $path,
                    'mime' => $upload->getMimeType() ?: 'application/octet-stream', 'bytes' => $upload->getSize(),
                ]);
                // A revision adds a file and keeps the first delivery date.
                $order->update(['delivered_at' => $order->delivered_at ?? now(), 'delivery_note' => $data['note'] ?? $order->delivery_note]);
                DB::table('audit_logs')->insert([
                    'user_id' => $request->user()->id, 'action' => 'store.order_delivered', 'subject_type' => 'store_order', 'subject_id' => (string) $order->id,
                    'context' => json_encode(['bytes' => $upload->getSize()]), 'request_id' => $request->attributes->get('request_id'),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk(StoreProductFile::DISK)->delete($path);
            throw $e;
        }
        if ($order->user) {
            rescue(fn () => Mail::to($order->user)->queue((new StoreServiceNotice(
                __('طلبك جاهز: :title', ['title' => $order->product_title], $order->locale), __('رفعنا ملف التسليم إلى حسابك. إن احتجت تعديلاً فاكتب لنا برقم الطلب.', [], $order->locale),
                __('نزّل الملف', [], $order->locale), SiteLocale::url($order->locale, '/app/purchases'), $order->public_id,
            ))->locale($order->locale)));
        }

        return back()->with('status', 'سُلّم الملف وأُرسل إشعار إلى المشتري.');
    }

    private function authorizeOrder(Request $request, StoreOrder $order): void
    {
        abort_unless(in_array($request->user()?->platform_role, StoreController::ROLES, true), 403);
        abort_unless($order->isService(), 404);
    }
}
