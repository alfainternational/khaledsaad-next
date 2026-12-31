<?php

namespace App\Domain\Growth\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** One week of «أثر الأسبوعي»: one task, one tool, one reading, one button. `item` and `reading` are growth-map references. */
class WeeklyPackage extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['position' => 'integer', 'is_published' => 'boolean'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('position')->orderBy('id');
    }
}
