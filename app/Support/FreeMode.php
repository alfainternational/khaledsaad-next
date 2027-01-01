<?php

namespace App\Support;

use App\Domain\Store\Models\StoreOrder;
use App\Models\User;

/**
 * كل الموقع مجاني مؤقتاً. One switch (PLATFORM_FREE): prices read as free, no new payment can start, and a pack or
 * service is granted without PayPal. The payment code and the stored prices stay, so switching it off restores them.
 * Each account has a number of free orders; after the last one that account alone sees prices and pays as usual.
 */
final class FreeMode
{
    /** Stored product texts mention paying; they are reworded on display so the database keeps the originals. */
    private const REWORDED = [
        '، ثم تدفع.' => '.',
        ', then pay.' => '.',
        'إذا أردت أن تحسبها بنفسك، فحزمة التسعير والربح أرخص.' => 'إذا أردت أن تحسبها بنفسك، فاستخدم حزمة التسعير والربح.',
    ];

    private const LIMITED = 'free_limit_reached';

    public static function on(): bool
    {
        return config('platform.free') && ! self::limited();
    }

    /** The site is free, but the account behind this request has used all its free orders. */
    public static function limited(): bool
    {
        return config('platform.free') && request()->attributes->get(self::LIMITED, false);
    }

    /** Decides for the rest of this request which side the account is on. */
    public static function applyTo(?User $user): void
    {
        $limited = config('platform.free') && $user && self::ordersUsed($user) >= self::ordersPerUser();
        request()->attributes->set(self::LIMITED, $limited);
        if ($limited) {
            app('translator')->setLoaded([]); // texts read before the account was known were the free ones
        }
    }

    public static function ordersPerUser(): int
    {
        return (int) config('platform.free_orders_per_user');
    }

    public static function ordersUsed(User $user): int
    {
        return StoreOrder::query()->where('user_id', $user->id)->where('status', 'paid')->where('amount', 0)->count();
    }

    public static function reword(mixed $text): mixed
    {
        return self::on() && is_string($text) ? strtr($text, self::REWORDED) : $text;
    }

    /** lang/free/{locale}.json replaces the sentences that mention a price or a payment, whenever the reader is on the free side. */
    public static function useTexts(): void
    {
        app()->extend('translation.loader', fn () => new FreeTextLoader(app('files'), [
            base_path('vendor/laravel/framework/src/Illuminate/Translation/lang'), lang_path(),
        ]));
    }
}
