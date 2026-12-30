<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs before routing. /en is treated as the application's base path, exactly as if it were installed in that folder:
 * routes match without a prefix, and every generated link, redirect and signed URL keeps /en by itself.
 */
class SetSiteLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $base = $request->getBaseUrl();
        $path = $request->getPathInfo();
        $siteRoot = $request->getSchemeAndHttpHost().$base;
        $english = $path === '/en' || str_starts_with($path, '/en/');

        if ($english) {
            $query = $request->server->get('QUERY_STRING');
            $rest = substr($path, 3) ?: '/';
            $script = $base.'/en/index.php';
            $request = $request->duplicate(server: [
                'SCRIPT_NAME' => $script, 'PHP_SELF' => $script, 'SCRIPT_FILENAME' => public_path('index.php'),
                'REQUEST_URI' => $base.'/en'.$rest.(filled($query) ? '?'.$query : ''),
            ] + $request->server->all());
            app()->instance('request', $request);
        }

        $request->attributes->set('site_root', $siteRoot);
        app()->setLocale($english ? 'en' : 'ar');
        URL::useAssetOrigin($english ? $siteRoot : config('app.asset_url'));

        // views/en holds the English text of prose pages under the same view names.
        $finder = View::getFinder();
        $finder->setPaths([...($english ? [resource_path('views/en')] : []), ...config('view.paths')]);
        $finder->flush();

        return $next($request);
    }
}
