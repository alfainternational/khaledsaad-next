<?php

namespace App\Support;

use App\Domain\Store\Services\StoreFunnel;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * خطوة متابعة واحدة قبل طلب الحزمة أو الخدمة المجانية، على المنصة التي جاء منها الزائر فقط.
 * No platform lets a website confirm a follow without breaking its rules or its privacy model, so the page never claims
 * it did: it only knows the visitor opened our account. Facebook and YouTube forbid requiring a follow in exchange for
 * content, so there 'required' stays false and the visitor may continue without it.
 */
final class FollowStep
{
    private const COOKIE = 'follow_step';

    private const OPENED = 'follow_opened';

    /** @return array{key:string,name:string,url:string,required:bool}|null the single platform to show, or null when there is no step */
    public static function pending(Request $request): ?array
    {
        if (! FreeMode::on()) {
            return null;
        }
        $source = StoreFunnel::source($request);
        foreach (config('platform.follow') as $key => $platform) {
            if (in_array($source, $platform['sources'], true)) {
                return $platform['url'] && ! in_array($key, self::done($request), true)
                    ? ['key' => $key, 'name' => $platform[SiteLocale::isEnglish() ? 'en' : 'ar'], 'url' => $platform['url'], 'required' => $platform['required']]
                    : null;
            }
        }

        return null;
    }

    public static function markOpened(Request $request, string $key): void
    {
        $request->session()->put(self::OPENED, $key);
    }

    public static function opened(Request $request, string $key): bool
    {
        return $request->session()->get(self::OPENED) === $key;
    }

    /** Remembered for a year, so a returning visitor is not asked twice. */
    public static function complete(Request $request, string $key): Cookie
    {
        return cookie(self::COOKIE, implode(',', array_unique([...self::done($request), $key])), 60 * 24 * 365);
    }

    /** @return list<string> */
    private static function done(Request $request): array
    {
        $value = $request->cookie(self::COOKIE);

        return is_string($value) ? array_values(array_intersect(explode(',', $value), array_keys(config('platform.follow')))) : [];
    }
}
