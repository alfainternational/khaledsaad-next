<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * العربية في الجذر، والإنجليزية تحت ‎/en‎. Only the pages listed here have an English version;
 * the academy, magazine and lab are Arabic, so their /en address goes to the Arabic page.
 */
final class SiteLocale
{
    public const ENGLISH_ROUTES = [
        'home', 'store.*', 'app.store.*', 'app.purchases.*', 'contact', 'about', 'privacy', 'terms',
        'login', 'register', 'password.*', 'verification.*', 'profile.*',
    ];

    public static function isEnglish(): bool
    {
        return app()->getLocale() === 'en';
    }

    public static function hasEnglish(?string $routeName): bool
    {
        return $routeName !== null && Str::is(self::ENGLISH_ROUTES, $routeName);
    }

    /** Address of a site path ("/store") in the given language, whatever language this request or job runs in. */
    public static function url(string $locale, string $path = '/'): string
    {
        $root = rtrim((string) (request()->attributes->get('site_root') ?? config('app.url')), '/');

        return $root.($locale === 'en' ? '/en' : '').($path === '/' ? '' : '/'.ltrim($path, '/'));
    }

    /** This page in the other language, or that language's home page when it has no counterpart. */
    public static function switchUrl(Request $request): string
    {
        if (self::isEnglish()) {
            return self::url('ar', $request->getPathInfo());
        }

        return self::url('en', self::hasEnglish($request->route()?->getName()) ? $request->getPathInfo() : '/');
    }
}
