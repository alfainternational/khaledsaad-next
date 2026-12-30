<?php

namespace App\Domain\Store\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** طلب شراء حزمة. Title, amount and currency are snapshots: later edits to the product never change a sale. */
class StoreOrder extends Model
{
    protected $guarded = [];

    protected $hidden = ['payload'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer', 'payload' => 'array', 'downloads_count' => 'integer',
            'paid_at' => 'datetime', 'refunded_at' => 'datetime', 'last_downloaded_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'store_product_id');
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public static function money(int $minor, string $currency): string
    {
        return number_format($minor / 100, $minor % 100 ? 2 : 0).' '.($currency === 'USD' ? 'دولار' : $currency);
    }
}
