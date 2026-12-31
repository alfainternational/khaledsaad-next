<?php

use App\Domain\Content\Models\ContentItem;
use App\Domain\Lab\Models\Tool;
use App\Domain\Lab\Services\LabCatalog;
use Illuminate\Database\Migrations\Migration;

/** Brings the reviewed wording to rows that already exist. Only the exact old sentences change, so editor changes survive. */
return new class extends Migration
{
    private const WORDING = [
        'منتج تكلفته الكاملة 75 ريالاً مع رسوم 3%' => 'منتج تكلفته 75 ريالاً قبل رسوم الدفع، مع رسوم 3%',
        'إذا كان العميل يدفع الشحن كاملاً، فلا تدخله في تكلفة القطعة.' => 'إذا كان العميل يدفع الشحن كاملاً، فلا تدخله في تكلفة القطعة، لكن انتبه: بوابة الدفع قد تأخذ رسومها على مبلغ الشحن أيضاً.',
        'هذا السعر لا يربحك شيئاً. فائدته أنك تعرف الحد الذي لا تنزل تحته، حتى في أقوى عروضك.' => 'هذا السعر يغطي التكاليف التي كتبتها فقط، ولا يغطي مصاريفك الشهرية. فائدته أنك تعرف الحد الذي لا تنزل تحته، حتى في أقوى عروضك.',
        'ربحك يبدأ من القطعة الرابعة والعشرين. إذا بدا العدد' => 'عند بيع 23 قطعة تغطي مصاريفك الثابتة ويبقى لك 6 ريالات. إذا بدا العدد',
        'وانتبه إلى أن رسوم الدفع تُحسب غالباً على المبلغ الكامل الذي دفعه العميل.' => 'وانتبه إلى أن رسوم الدفع قد تُحسب على المبلغ الكامل الذي دفعه العميل. مثلاً، مع ضريبة 15% ورسوم 3% تصبح الرسوم 3.45% من السعر قبل الضريبة، فاكتب هذه النسبة في الحاسبة.',
    ];

    public function up(): void
    {
        $this->reword(self::WORDING);
        $tool = collect(LabCatalog::tools())->firstWhere('slug', 'product-price');
        Tool::query()->where('slug', 'product-price')->first()
            ?->update(array_intersect_key($tool, array_flip(['description', 'tagline', 'input_schema', 'example_input'])));
    }

    /** The calculator fields stay: the page works with or without the separate returns field. */
    public function down(): void
    {
        $this->reword(array_flip(self::WORDING));
    }

    private function reword(array $pairs): void
    {
        $item = ContentItem::query()->where('slug', 'how-to-price-your-product')->first();
        if (! $item) {
            return;
        }
        $item->update([
            'tldr' => strtr((string) $item->tldr, $pairs),
            'body' => strtr((string) $item->body, $pairs),
            'faq' => array_map(fn (array $row) => array_map(fn ($text) => is_string($text) ? strtr($text, $pairs) : $text, $row), $item->faq ?? []),
        ]);
    }
};
