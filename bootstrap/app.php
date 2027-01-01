<?php

use App\Http\Middleware\ApplyFreeLimit;
use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\ImpersonationGuard;
use App\Http\Middleware\RedirectLegacyUrls;
use App\Http\Middleware\RedirectUntranslatedPages;
use App\Http\Middleware\RememberVisitSource;
use App\Http\Middleware\RequestContext;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetSiteLocale;
use App\Support\LocalPrice;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SetSiteLocale::class);
        $middleware->append(RequestContext::class);
        $middleware->append(RedirectLegacyUrls::class);
        $middleware->web(prepend: [RedirectUntranslatedPages::class], append: [ApplyFreeLimit::class, RememberVisitSource::class, SecurityHeaders::class, ImpersonationGuard::class]);
        $middleware->encryptCookies(except: [LocalPrice::TIMEZONE_COOKIE]);
        $middleware->alias(['staff' => EnsureStaff::class]);
        $middleware->validateCsrfTokens(except: ['webhooks/paypal']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
