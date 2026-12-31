<?php

use App\Domain\Lab\Models\Tool;
use App\Domain\Lab\Services\LabCatalog;
use App\Domain\Store\Models\StoreProduct;
use Illuminate\Database\Migrations\Migration;

/** Reviewed wording for rows that already exist. Text an editor has changed no longer matches, so it stays as it is. */
return new class extends Migration
{
    private const PHRASES = [
        'وأقل سعر بلا خسارة والسعر المقترح' => 'وأقل سعر يغطي تكاليف المنتج والرسوم المدرجة والسعر المقترح',
        'أقل سعر بلا خسارة وسعر مقترح لكل منتج' => 'أقل سعر يغطي تكاليف المنتج والرسوم المدرجة وسعر مقترح لكل منتج',
        'The lowest price without a loss, and a suggested price, for each product' => 'The lowest price that covers the costs and fees you list, and a suggested price, for each product',
        'its lowest price without a loss and a suggested price' => 'the lowest price that covers the costs and fees you enter and a suggested price',
    ];

    public function up(): void
    {
        $this->reword(self::PHRASES);
        $discount = Tool::query()->where('slug', 'discount-impact')->first();
        if ($discount && str_contains((string) $discount->description, 'ربح الطلب بعد الخصم')) {
            $discount->update(array_intersect_key(LabCatalog::calculators()['discount-impact'], ['description' => 1, 'tagline' => 1]));
        }
        $freelance = Tool::query()->where('slug', 'freelance-rate')->first();
        if ($freelance && collect($freelance->input_schema)->firstWhere('key', 'hours')['label'] === 'الساعات المدفوعة في الشهر') {
            $freelance->update(['input_schema' => LabCatalog::calculators()['freelance-rate']['input_schema']]);
        }
    }

    public function down(): void
    {
        $this->reword(array_flip(self::PHRASES));
    }

    private function reword(array $phrases): void
    {
        foreach (StoreProduct::query()->whereIn('slug', ['pricing-profit-kit', 'pricing-review'])->get() as $product) {
            foreach (['summary', 'includes', 'translations'] as $field) {
                $product->{$field} = $this->replace($product->{$field}, $phrases);
            }
            $product->isDirty() && $product->save();
        }
    }

    private function replace(mixed $value, array $phrases): mixed
    {
        return is_array($value) ? array_map(fn ($v) => $this->replace($v, $phrases), $value) : (is_string($value) ? strtr($value, $phrases) : $value);
    }
};
