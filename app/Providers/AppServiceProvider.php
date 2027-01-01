<?php

namespace App\Providers;

use App\Domain\Lab\Services\PricingSheet;
use App\Models\User;
use App\Support\FreeMode;
use App\Support\Viewer;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        FreeMode::useTexts();
        // Products a visitor priced before signing in follow them into the account.
        Event::listen(function (Login $login) {
            if ($login->user instanceof User && request()->hasSession()) {
                $this->app->make(PricingSheet::class)->moveToAccount($login->user, request()->session());
            }
        });
        Paginator::defaultView('vendor.pagination.athar');
        Paginator::defaultSimpleView('vendor.pagination.athar');
        $this->app->singleton(Viewer::class);
        View::composer('*', fn ($view) => $view->with('viewer', $this->app->make(Viewer::class)));
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by(Str::lower((string) $request->input('email')).'|'.$request->ip()));
        RateLimiter::for('search', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('contact', fn (Request $request) => Limit::perHour(5)->by($request->ip()));
        RateLimiter::for('ai', fn (Request $request) => Limit::perMinute(10)->by((string) ($request->user()?->id ?? $request->ip())));
        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
        RateLimiter::for('events', fn (Request $request) => Limit::perMinute(120)->by((string) ($request->user()?->id ?? $request->ip())));
        RateLimiter::for('reports', fn (Request $request) => Limit::perMinute(5)->by((string) ($request->user()?->id ?? $request->ip())));
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(5)->by((string) ($request->user()?->id ?? $request->ip())));
        RateLimiter::for('newsletter', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
