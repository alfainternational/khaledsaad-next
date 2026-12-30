<?php

namespace App\Domain\Store\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

/** حزمة محتوى رقمية تُباع مرة واحدة. Prices are stored in minor units. */
class StoreProduct extends Model
{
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
        return ['includes' => 'array', 'price' => 'integer', 'position' => 'integer', 'published_at' => 'datetime'];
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

    public function ownedBy(?User $user): bool
    {
        return $user !== null && $this->orders()->where('user_id', $user->id)->where('status', 'paid')->exists();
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
