<?php

namespace App\Domain\Lab\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PricedProduct extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['inputs' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
