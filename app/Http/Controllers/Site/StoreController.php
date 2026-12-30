<?php

namespace App\Http\Controllers\Site;

use App\Domain\Commerce\Services\PayPalClient;
use App\Domain\Store\Models\StoreProduct;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** المتجر العام: القائمة وصفحة الحزمة. */
class StoreController extends Controller
{
    public function index(): View
    {
        return view('site.store.index', ['products' => StoreProduct::published()->withCount('files')->get()]);
    }

    public function show(Request $request, StoreProduct $product, PayPalClient $paypal): View
    {
        abort_unless($product->isPublished(), 404);

        return view('site.store.show', [
            'product' => $product->load('files'),
            'owned' => $product->ownedBy($request->user()),
            'hasCapacity' => $product->hasCapacity(),
            'paymentsEnabled' => $paypal->isConfigured(),
        ]);
    }
}
