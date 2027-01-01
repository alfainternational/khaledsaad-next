<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** عرض محدود المدة على كل الأسعار. It starts and ends by the clock, and the checkout charges what the pages show. */
final class Sale
{
    public static function startsAt(): ?CarbonImmutable
    {
        $start = config('platform.sale.starts_at');

        return $start ? CarbonImmutable::parse($start) : null;
    }

    public static function endsAt(): ?CarbonImmutable
    {
        return self::startsAt()?->addHours((int) config('platform.sale.hours'));
    }

    public static function active(): bool
    {
        $start = self::startsAt();

        return ! FreeMode::on() && $start !== null && now()->greaterThanOrEqualTo($start) && now()->lessThan(self::endsAt());
    }

    public static function percent(): int
    {
        return (int) config('platform.sale.percent');
    }

    /** The amount to charge now, in minor units. */
    public static function price(int $minor): int
    {
        if (FreeMode::on()) {
            return 0;
        }

        return self::active() ? (int) round($minor * (100 - self::percent()) / 100) : $minor;
    }

    /** "الأحد 3 يناير، 12:00 م بتوقيت السعودية" */
    public static function endLabel(): string
    {
        $end = self::endsAt()->setTimezone('Asia/Riyadh')->locale(app()->getLocale());

        return SiteLocale::isEnglish() ? $end->translatedFormat('l j F, g:i A').' Riyadh time' : $end->translatedFormat('l j F، g:i A').' بتوقيت السعودية';
    }
}
