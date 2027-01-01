<?php

namespace App\Domain\Store\Models;

use App\Models\User;
use App\Support\FreeMode;
use App\Support\Markdown;
use App\Support\Sale;
use App\Support\SiteLocale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

/** حزمة محتوى رقمية تُباع مرة واحدة. Prices are stored in minor units. */
class StoreProduct extends Model
{
    public const TYPES = ['pack', 'service'];

    public const STATUSES = ['draft', 'published', 'archived'];

    private const ANY_PUBLISHED_KEY = 'store:any_published';

    protected $guarded = [];

    protected static function booted(): void
    {
        $forget = fn () => Cache::forget(self::ANY_PUBLISHED_KEY);
        static::saved($forget);
        static::deleted($forget);
    }

    protected function casts(): array
    {
        return ['includes' => 'array', 'price' => 'integer', 'position' => 'integer', 'delivery_days' => 'integer', 'max_open' => 'integer', 'questions' => 'array', 'translations' => 'array', 'published_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function files(): HasMany
    {
        return $this->hasMany(StoreProductFile::class)->orderBy('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(StoreOrder::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->orderBy('position')->orderBy('id');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isService(): bool
    {
        return $this->type === 'service';
    }

    /** Selling more work than can be delivered on time is taking money for a promise we would break. */
    public function hasCapacity(): bool
    {
        return ! $this->isService() || $this->max_open === null
            || $this->orders()->where('status', 'paid')->whereNull('delivered_at')->count() < $this->max_open;
    }

    /** A pack is owned for good; a service only blocks a second purchase while the first is still open. */
    public function ownedBy(?User $user): bool
    {
        if ($this->isService()) {
            return $user !== null && $this->orders()->where('user_id', $user->id)->where('status', 'paid')->whereNull('delivered_at')->exists();
        }

        return $user !== null && $this->orders()->where('user_id', $user->id)->where('status', 'paid')->exists();
    }

    /** A text field in the visitor's language, or in Arabic when it has no translation. */
    public function text(string $field, ?string $locale = null): mixed
    {
        return FreeMode::reword(($this->translations[$locale ?? app()->getLocale()][$field] ?? null) ?: $this->getAttribute($field));
    }

    /** نموذج الناتج المعروض قبل الشراء: resources/store-samples/{slug}.{locale}.md */
    public function sampleHtml(): ?string
    {
        $path = resource_path('store-samples/'.basename($this->slug).'.'.(SiteLocale::isEnglish() ? 'en' : 'ar').'.md');

        return is_file($path) ? Markdown::toHtml((string) file_get_contents($path), literalLevels: true) : null;
    }

    public function onSale(): bool
    {
        return Sale::active();
    }

    /** What the buyer pays now; `price` stays the regular price. */
    public function amountDue(): int
    {
        return Sale::price($this->price);
    }

    public function dueLabel(): string
    {
        return StoreOrder::money($this->amountDue(), $this->currency);
    }

    public function priceLabel(): string
    {
        return StoreOrder::money($this->price, $this->currency);
    }

    /** The layout asks on every page whether to link the store, so the answer is cached until a product changes. */
    public static function anyPublished(): bool
    {
        return (bool) rescue(fn () => Cache::rememberForever(
            self::ANY_PUBLISHED_KEY,
            fn () => self::query()->where('status', 'published')->exists() ? 1 : 0,
        ), false, false);
    }
}
