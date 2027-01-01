<?php

namespace App\Http\Middleware;

use App\Support\FreeMode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** An account that used all its free orders sees prices again; everyone else keeps the free site. */
class ApplyFreeLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        FreeMode::applyTo($request->user());

        return $next($request);
    }
}
