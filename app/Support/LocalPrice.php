<?php

namespace App\Support;

use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** السعر التقريبي بعملة بلد الزائر. Display only: the charge is always the USD price. */
final class LocalPrice
{
    public const COOKIE = 'athar-currency';

    /** Written by the layout script from the browser's own time zone, so no IP lookup is needed. */
    public const TIMEZONE_COOKIE = 'athar-tz';

    public const CACHE_KEY = 'currency:rates';

    /** The visitor's choice first, then their time zone, then the region in their browser language. */
    public static function currency(Request $request): string
    {
        $chosen = $request->cookie(self::COOKIE);
        if (is_string($chosen) && config("currencies.list.{$chosen}")) {
            return $chosen;
        }

        return self::forCountry(self::country($request));
    }

    public static function forCountry(?string $country): string
    {
        foreach (config('currencies.list') as $code => $currency) {
            if ($country !== null && in_array($country, $currency['countries'], true)) {
                return $code;
            }
        }

        return 'USD';
    }

    /** "≈ 146 ريال سعودي", or null when the dollar price is all there is to show. */
    public static function label(int $usdMinor, string $code): ?string
    {
        $currency = config("currencies.list.{$code}");
        $rate = $code === 'USD' || ! $currency ? null : self::rate($code, $currency);
        if ($rate === null) {
            return null;
        }
        $amount = number_format($usdMinor / 100 * $rate, $currency['decimals'] ?? 0);

        return SiteLocale::isEnglish() ? "≈ {$code} {$amount}" : "≈ {$amount} {$currency['ar']}";
    }

    /** A fetched rate far from the configured one is a broken feed, not a market move. */
    public static function plausible(string $code, mixed $rate): bool
    {
        $reference = (float) config("currencies.list.{$code}.rate");

        return is_numeric($rate) && $rate > $reference * 0.5 && $rate < $reference * 2;
    }

    private static function rate(string $code, array $currency): ?float
    {
        if ($currency['pegged'] ?? false) {
            return (float) $currency['rate'];
        }
        $memo = request()->attributes; // one cache read per page, however many prices it shows
        if (! $memo->has(self::CACHE_KEY)) {
            $memo->set(self::CACHE_KEY, rescue(fn () => Cache::get(self::CACHE_KEY), null, false));
        }
        $stored = $memo->get(self::CACHE_KEY);
        if (! is_array($stored) || ($stored['at'] ?? 0) < now()->subDays(config('currencies.max_age_days'))->timestamp) {
            return null;
        }

        return isset($stored['rates'][$code]) ? (float) $stored['rates'][$code] : null;
    }

    private static function country(Request $request): ?string
    {
        $zone = $request->cookie(self::TIMEZONE_COOKIE);
        if (is_string($zone) && preg_match('#^[A-Za-z_]+(/[A-Za-z0-9_+-]+){1,2}$#', $zone)) {
            try {
                $code = (new DateTimeZone($zone === 'Asia/Calcutta' ? 'Asia/Kolkata' : $zone))->getLocation()['country_code'] ?? null;
                if (is_string($code) && preg_match('/^[A-Z]{2}$/', $code)) {
                    return $code;
                }
            } catch (Throwable) {
                // An unknown zone name falls through to the browser language.
            }
        }

        return preg_match('/^[a-z]{2,3}-([A-Z]{2})\b/', (string) $request->header('Accept-Language'), $match) ? $match[1] : null;
    }
}
