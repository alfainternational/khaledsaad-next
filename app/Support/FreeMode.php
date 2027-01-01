<?php

namespace App\Support;

/**
 * كل الموقع مجاني مؤقتاً. One switch (PLATFORM_FREE): prices read as free, no new payment can start, and a pack or
 * service is granted without PayPal. The payment code and the stored prices stay, so switching it off restores them.
 */
final class FreeMode
{
    /** Stored product texts mention paying; they are reworded on display so the database keeps the originals. */
    private const REWORDED = [
        '، ثم تدفع.' => '.',
        ', then pay.' => '.',
        'إذا أردت أن تحسبها بنفسك، فحزمة التسعير والربح أرخص.' => 'إذا أردت أن تحسبها بنفسك، فاستخدم حزمة التسعير والربح.',
    ];

    public static function on(): bool
    {
        return (bool) config('platform.free');
    }

    public static function reword(mixed $text): mixed
    {
        return self::on() && is_string($text) ? strtr($text, self::REWORDED) : $text;
    }

    /** lang/free/{locale}.json replaces the sentences that mention a price or a payment. */
    public static function useTexts(): void
    {
        if (self::on()) {
            app('translation.loader')->addPath(lang_path('free'));
        }
    }
}
