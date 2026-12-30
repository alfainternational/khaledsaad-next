<?php

namespace App\Domain\Store\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** ملف داخل حزمة. Lives on the private disk; the only way out is the purchase download route. */
class StoreProductFile extends Model
{
    public const DISK = 'local';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['bytes' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'store_product_id');
    }

    public function extension(): string
    {
        return strtoupper(pathinfo($this->name, PATHINFO_EXTENSION));
    }

    public function humanSize(): string
    {
        return $this->bytes >= 1048576
            ? number_format($this->bytes / 1048576, 1).' م.ب'
            : number_format(max(1, (int) round($this->bytes / 1024))).' ك.ب';
    }
}
