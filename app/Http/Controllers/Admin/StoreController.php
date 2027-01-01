<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Commerce\Services\PayPalClient;
use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProduct;
use App\Domain\Store\Models\StoreProductFile;
use App\Domain\Store\Services\StoreFunnel;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** إدارة المتجر — /admin/store: الحزم وملفاتها وحالتها وآخر الطلبات. كل تغيير يُسجَّل في التدقيق. */
class StoreController extends Controller
{
    public const ROLES = ['finance', 'admin', 'super_admin'];

    private const MAX_FILE_KB = 102400;

    private const EXTENSIONS = 'pdf,zip,docx,xlsx,pptx,csv,txt,md,png,jpg,jpeg';

    public function index(Request $request, PayPalClient $paypal, StoreFunnel $funnel): View
    {
        $this->authorizeRole($request);

        return view('admin.store.index', [
            'products' => StoreProduct::query()->withCount(['files', 'orders as sales_count' => fn ($q) => $q->where('status', 'paid')->where('is_test', false)])
                ->orderBy('position')->orderBy('id')->get(),
            'orders' => StoreOrder::query()->with('user')->latest('id')->limit(50)->get(),
            'openServices' => StoreOrder::query()->where('type', 'service')->where('status', 'paid')->whereNull('delivered_at')->orderByRaw('due_at is null')->orderBy('due_at')->get(),
            'paypalConfigured' => $paypal->isConfigured(),
            'paypalMode' => config('services.paypal.mode') === 'live' ? 'live' : 'sandbox',
            'funnel' => $funnel->report(),
            'stats' => [
                'published' => StoreProduct::query()->where('status', 'published')->count(),
                'sales' => StoreOrder::query()->where('is_test', false)->where('status', 'paid')->where('amount', '>', 0)->count(),
                'free' => StoreOrder::query()->where('status', 'paid')->where('amount', 0)->count(),
                'revenue' => (int) StoreOrder::query()->where('is_test', false)->where('status', 'paid')->where('currency', 'USD')->sum('amount'),
                'refunds' => StoreOrder::query()->where('is_test', false)->where('status', 'refunded')->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeRole($request);

        return view('admin.store.edit', ['product' => new StoreProduct(['status' => 'draft', 'currency' => 'USD', 'position' => 0])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeRole($request);
        $data = $this->validated($request, new StoreProduct);
        $product = DB::transaction(function () use ($request, $data): StoreProduct {
            $product = StoreProduct::query()->create($data + ['currency' => 'USD', 'status' => 'draft']);
            $this->audit($request, 'store.product_created', $product, ['slug' => $product->slug, 'price' => $product->price]);

            return $product;
        });

        return redirect()->route('admin.store.edit', $product->id)->with('status', 'حُفظت الحزمة مسودة. أضف ملفاتها ثم انشرها.');
    }

    public function edit(Request $request, StoreProduct $product): View
    {
        $this->authorizeRole($request);

        return view('admin.store.edit', ['product' => $product->load('files')]);
    }

    public function update(Request $request, StoreProduct $product): RedirectResponse
    {
        $this->authorizeRole($request);
        $data = $this->validated($request, $product);
        DB::transaction(function () use ($request, $product, $data): void {
            $before = $product->only(['slug', 'title', 'price']);
            $product->update($data);
            $this->audit($request, 'store.product_updated', $product, ['before' => $before, 'after' => $product->only(['slug', 'title', 'price'])]);
        });

        return back()->with('status', 'حُفظت التعديلات. الطلبات السابقة تحتفظ بسعرها وعنوانها.');
    }

    public function status(Request $request, StoreProduct $product): RedirectResponse
    {
        $this->authorizeRole($request);
        $status = $request->validate(['status' => ['required', Rule::in(StoreProduct::STATUSES)]])['status'];
        if ($status === 'published' && $product->isService() && (! $product->delivery_days || ! $product->questions)) {
            return back()->withErrors(['status' => 'حدد مدة التسليم وأسئلة المشتري قبل نشر الخدمة.']);
        }
        if ($status === 'published' && ! $product->isService() && ! $product->files()->exists()) {
            return back()->withErrors(['status' => 'لا يمكن نشر حزمة بلا ملفات: المشتري سيدفع ولن يجد ما ينزّله.']);
        }
        DB::transaction(function () use ($request, $product, $status): void {
            $before = $product->status;
            $product->update(['status' => $status, 'published_at' => $status === 'published' ? ($product->published_at ?? now()) : $product->published_at]);
            $this->audit($request, 'store.product_status', $product, ['before' => $before, 'after' => $status]);
        });

        return back()->with('status', ['draft' => 'أُعيدت الحزمة إلى المسودات.', 'published' => 'نُشرت الحزمة في المتجر.', 'archived' => 'أُرشفت الحزمة. يحتفظ من اشتراها بحق تنزيلها.'][$status]);
    }

    public function destroy(Request $request, StoreProduct $product): RedirectResponse
    {
        $this->authorizeRole($request);
        if ($product->orders()->exists()) {
            return back()->withErrors(['product' => 'لهذه الحزمة طلبات مسجلة، فلا تُحذف. أرشفها بدلاً من ذلك.']);
        }
        $paths = $product->files()->pluck('path')->all();
        DB::transaction(function () use ($request, $product): void {
            $this->audit($request, 'store.product_deleted', $product, ['slug' => $product->slug]);
            $product->delete();
        });
        Storage::disk(StoreProductFile::DISK)->delete($paths);

        return redirect()->route('admin.store.index')->with('status', 'حُذفت الحزمة.');
    }

    public function storeFile(Request $request, StoreProduct $product): RedirectResponse
    {
        $this->authorizeRole($request);
        $request->validate(
            ['file' => ['required', 'file', 'max:'.self::MAX_FILE_KB, 'extensions:'.self::EXTENSIONS, 'mimes:'.self::EXTENSIONS]],
            ['file.max' => 'حجم الملف يتجاوز 100 م.ب.', 'file.extensions' => 'نوع الملف غير مسموح.', 'file.mimes' => 'محتوى الملف لا يطابق نوعاً مسموحاً.'],
        );
        $upload = $request->file('file');
        $disk = Storage::disk(StoreProductFile::DISK);
        $path = $upload->store('store/'.$product->id, StoreProductFile::DISK);
        if ($path === false) {
            return back()->withErrors(['file' => 'تعذر حفظ الملف على القرص.']);
        }

        try {
            DB::transaction(function () use ($request, $product, $upload, $path): void {
                $file = $product->files()->create([
                    'name' => StoreProductFile::safeName($upload->getClientOriginalName()),
                    'path' => $path, 'mime' => $upload->getMimeType() ?: 'application/octet-stream', 'bytes' => $upload->getSize(),
                ]);
                $this->audit($request, 'store.file_added', $product, ['file' => $file->name, 'bytes' => $file->bytes]);
            });
        } catch (\Throwable $e) {
            $disk->delete($path);
            throw $e;
        }

        return back()->with('status', 'أُضيف الملف إلى الحزمة.');
    }

    public function destroyFile(Request $request, StoreProduct $product, StoreProductFile $file): RedirectResponse
    {
        $this->authorizeRole($request);
        abort_unless($file->store_product_id === $product->id, 404);
        $isLast = $product->files()->count() === 1;
        if ($isLast && ($product->isPublished() || $product->orders()->where('status', 'paid')->exists())) {
            return back()->withErrors(['file' => 'هذا آخر ملف في حزمة منشورة أو مبيعة. أضف البديل أولاً ثم احذفه.']);
        }
        DB::transaction(function () use ($request, $product, $file): void {
            $file->delete();
            $this->audit($request, 'store.file_removed', $product, ['file' => $file->name]);
        });
        Storage::disk(StoreProductFile::DISK)->delete($file->path);

        return back()->with('status', 'حُذف الملف من الحزمة.');
    }

    private function validated(Request $request, StoreProduct $product): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('store_products', 'slug')->ignore($product->id)],
            'summary' => ['required', 'string', 'max:300'],
            'description' => ['required', 'string', 'max:20000'],
            'includes' => ['nullable', 'string', 'max:4000'],
            'price' => ['required', 'decimal:0,2', 'min:1', 'max:10000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'type' => ['sometimes', Rule::in(StoreProduct::TYPES)],
            'delivery_days' => ['nullable', 'integer', 'min:1', 'max:60'],
            'max_open' => ['nullable', 'integer', 'min:1', 'max:100'],
            'questions' => ['nullable', 'string', 'max:4000'],
            'en_title' => ['nullable', 'string', 'max:160'],
            'en_summary' => ['nullable', 'string', 'max:300'],
            'en_includes' => ['nullable', 'string', 'max:4000'],
            'en_description' => ['nullable', 'string', 'max:20000'],
            'en_questions' => ['nullable', 'string', 'max:4000'],
        ], ['slug.regex' => 'الرابط بحروف إنجليزية صغيرة وأرقام وشرطات فقط.', 'price.min' => 'أقل سعر دولار واحد.']);

        $lines = fn (string $key): array => array_values(array_filter(array_map('trim', preg_split('/\R/u', $data[$key] ?? '') ?: []), fn ($line) => $line !== ''));
        $type = $product->type ?? $data['type'] ?? 'pack'; // fixed after creation: orders depend on it

        $english = array_filter([
            'title' => $data['en_title'] ?? null, 'summary' => $data['en_summary'] ?? null, 'description' => $data['en_description'] ?? null,
            'includes' => $lines('en_includes'), 'questions' => $type === 'service' ? $lines('en_questions') : null,
        ]);
        $data = array_filter($data, fn (string $key) => ! str_starts_with($key, 'en_'), ARRAY_FILTER_USE_KEY);

        return [
            'translations' => $english === [] ? null : ['en' => $english],
            'type' => $type,
            'questions' => $type === 'service' ? $lines('questions') : null,
            'price' => PayPalClient::toMinor((string) $data['price']),
            'position' => (int) ($data['position'] ?? 0),
            'includes' => $lines('includes'),
        ] + $data;
    }

    private function audit(Request $request, string $action, StoreProduct $product, array $context): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $request->user()->id, 'action' => $action, 'subject_type' => 'store_product', 'subject_id' => (string) $product->id,
            'context' => json_encode($context, JSON_UNESCAPED_UNICODE), 'request_id' => $request->attributes->get('request_id'),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function authorizeRole(Request $request): void
    {
        abort_unless(in_array($request->user()?->platform_role, self::ROLES, true), 403);
    }
}
