<?php

namespace App\Domain\Store\Models;

use Illuminate\Database\Eloquent\Model;

/** ملف سُلّم لمشترٍ واحد ضمن طلب خدمة. Same private disk as pack files. */
class StoreOrderFile extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['bytes' => 'integer'];
    }
}
