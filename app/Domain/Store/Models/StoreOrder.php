<?php

namespace App\Domain\Store\Models;

use App\Models\User;
use App\Support\SiteLocale;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** طلب شراء حزمة. Title, amount and currency are snapshots: later edits to the product never change a sale. */
class StoreOrder extends Model
{
    protected $guarded = [];

    protected $hidden = ['payload', 'brief'];

    protected function casts(): array
    {
        return [
            'is_test' => 'boolean', 'amount' => 'integer', 'payload' => 'array', 'downloads_count' => 'integer', 'delivery_days' => 'integer',
            'brief' => 'encrypted:array', 'brief_at' => 'datetime', 'due_at' => 'datetime', 'delivered_at' => 'datetime',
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

    public function deliveries(): HasMany
    {
        return $this->hasMany(StoreOrderFile::class)->orderBy('id');
    }

    public function isService(): bool
    {
        return $this->type === 'service';
    }

    public function serviceState(): string
    {
        return __(match (true) {
            $this->status === 'refunded' => 'استُرد المبلغ',
            ! $this->isPaid() => 'بانتظار الدفع',
            $this->delivered_at !== null => 'سُلّم الطلب',
            $this->brief_at === null => 'بانتظار إجابات المشتري',
            $this->due_at?->isPast() === true => 'تأخر التسليم',
            default => 'قيد التنفيذ',
        });
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public static function money(int $minor, string $currency): string
    {
        if ($minor === 0) {
            return __('مجاني');
        }
        $amount = number_format($minor / 100, $minor % 100 ? 2 : 0);
        if ($currency === 'USD') {
            if ($amount === '2' && ! SiteLocale::isEnglish()) {
                return 'دولاران';
            }

            return SiteLocale::isEnglish() ? '$'.$amount : $amount.(in_array($amount, ['3', '4', '5', '6', '7', '8', '9', '10'], true) ? ' دولارات' : ' دولار');
        }

        return $amount.' '.$currency;
    }
}
