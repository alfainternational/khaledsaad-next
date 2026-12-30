<?php

namespace App\Http\Middleware;

use App\Support\SiteLocale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** صفحة بلا نسخة إنجليزية تُفتح بالعربية بدل صفحة نصفها مترجم. */
class RedirectUntranslatedPages
{
    public function handle(Request $request, Closure $next): Response
    {
        $name = $request->route()?->getName();
        if (! SiteLocale::isEnglish() || ! $request->isMethodSafe() || SiteLocale::hasEnglish($name)) {
            return $next($request);
        }
        // Sign-in lands on the dashboard, which is Arabic; an English buyer came for their purchases.
        if ($name === 'dashboard') {
            return redirect()->route('app.purchases.index');
        }
        $query = $request->getQueryString();

        return redirect()->away(SiteLocale::url('ar', $request->getPathInfo()).($query ? '?'.$query : ''));
    }
}
