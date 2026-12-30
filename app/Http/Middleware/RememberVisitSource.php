<?php

namespace App\Http\Middleware;

use App\Domain\Store\Services\StoreFunnel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Keep where this visit came from (utm_source, else the referring site's name) so a sale can be traced to its channel. */
class RememberVisitSource
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->hasSession()) {
            $source = StoreFunnel::sourceOf($request);
            if ($source !== null) {
                $request->session()->put(StoreFunnel::SESSION_KEY, $source);
            }
        }

        return $next($request);
    }
}
