<?php

namespace App\Http\Controllers\Site;

use App\Domain\Insights\Services\EventRecorder;
use App\Domain\Lab\Services\LabCatalog;
use App\Domain\Lab\Services\PricingSheet;
use App\Http\Controllers\Controller;
use App\Http\Requests\PricedProductRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PricingSheetController extends Controller
{
    private const SORTS = ['status' => 'الأحوج للمراجعة', 'margin' => 'الأقل هامشاً', 'profit' => 'الأعلى ربحاً', 'name' => 'الاسم'];

    public function __construct(private readonly PricingSheet $sheet) {}

    public function index(Request $request)
    {
        $products = $this->sheet->products($request->user(), $request->session());
        // Remembered for the visit, so adding a product does not reset the comparison.
        $view = (array) $request->session()->get('pricing.view', []);
        $sort = $request->query('sort', $view['sort'] ?? null);
        $sort = is_string($sort) && isset(self::SORTS[$sort]) ? $sort : 'status';
        $discount = $request->query('discount', $view['discount'] ?? null);
        $discount = is_numeric($discount) ? min(90, max(0, (float) $discount)) : 0.0;
        $request->session()->put('pricing.view', ['sort' => $sort, 'discount' => $discount]);
        $editId = $request->query('edit');
        $editId = is_string($editId) && isset($products[$editId]) ? $editId : null;
        $rows = $this->sheet->analyse($products, $discount, $sort);

        return response()->view('site.tools.pricing', [
            'rows' => $rows, 'counts' => $rows->countBy('status'), 'sort' => $sort, 'sorts' => self::SORTS, 'discount' => $discount,
            'editId' => $editId, 'editing' => $editId === null ? null : $products[$editId],
            'fields' => LabCatalog::calculators()['product-price']['input_schema'], 'member' => $request->user() !== null,
            'full' => count($products) >= PricingSheet::MAX_PRODUCTS,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function store(PricedProductRequest $request, EventRecorder $events): RedirectResponse
    {
        if (! $this->sheet->add($request->user(), $request->session(), $request->validated('name'), $request->amounts())) {
            return back()->withErrors(['sheet' => 'وصلت إلى الحد: '.PricingSheet::MAX_PRODUCTS.' منتجاً. احذف منتجاً لتضيف غيره.'])->withInput();
        }
        $events->record($request, 'pricing.product_added'); // no names or amounts: they are the visitor's own business figures

        return redirect()->to(route('tools.pricing').'#products')->with('status', 'أُضيف المنتج.');
    }

    public function update(PricedProductRequest $request, string $product): RedirectResponse
    {
        abort_unless($this->sheet->update($request->user(), $request->session(), $product, $request->validated('name'), $request->amounts()), 404);

        return redirect()->to(route('tools.pricing').'#products')->with('status', 'حُفظ التعديل.');
    }

    public function destroy(Request $request, string $product): RedirectResponse
    {
        abort_unless($this->sheet->remove($request->user(), $request->session(), $product), 404);

        return redirect()->to(route('tools.pricing').'#products')->with('status', 'حُذف المنتج.');
    }

    /** Reached by the «save» button: `auth` sends the visitor to sign in, and login itself moves the products. */
    public function save(): RedirectResponse
    {
        return redirect()->to(route('tools.pricing').'#products')->with('status', 'منتجاتك محفوظة في حسابك.');
    }

    public function export(Request $request): Response
    {
        // The file is what the customer is looking at: same order, same trial discount.
        $view = (array) $request->session()->get('pricing.view', []);
        $discount = (float) ($view['discount'] ?? 0);
        $rows = $this->sheet->analyse($this->sheet->products($request->user(), $request->session()), $discount, $view['sort'] ?? 'status');

        return response(PricingSheet::csv($rows, $discount), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="athar-pricing.csv"', 'Cache-Control' => 'no-store, private',
        ]);
    }
}
