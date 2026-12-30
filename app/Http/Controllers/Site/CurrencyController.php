<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\LocalPrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

/** اختيار الزائر لعملة العرض. */
class CurrencyController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $code = $request->validate(['currency' => ['required', Rule::in(['auto', ...array_keys(config('currencies.list'))])]])['currency'];

        return back()->withCookie($code === 'auto' ? Cookie::forget(LocalPrice::COOKIE) : Cookie::make(LocalPrice::COOKIE, $code, 60 * 24 * 365));
    }
}
