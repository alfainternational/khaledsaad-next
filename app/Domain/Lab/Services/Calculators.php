<?php

namespace App\Domain\Lab\Services;

use InvalidArgumentException;

/**
 * The calculators (blueprint §4.8). Pure functions: the page computes them instantly in the browser with the same
 * formulas (see the calculator view script) and the server computes them here for the shareable/copyable result and tests.
 *
 * Benchmarks are written explicitly with their source so the learner can disagree with them:
 *  - LTV:CAC ≥ 3 as the healthy floor for subscription/SMB businesses (David Skok, forEntrepreneurs "SaaS Metrics 2.0").
 *  - ROAS break-even = 1 / gross margin (standard unit-economics identity).
 *  - CAC payback ≤ 12 months (same source as LTV:CAC).
 *  - A/B sample size n ≈ 16·p(1−p)/d² per variant for α=0.05, power 0.8 (Evan Miller's calculator approximation of the two-proportion z-test).
 */
class Calculators
{
    public static function compute(string $slug, array $input): array
    {
        return match ($slug) {
            'cac' => self::cac($input),
            'ltv' => self::ltv($input),
            'roas' => self::roas($input),
            'conversion-sample' => self::conversion($input),
            'product-price' => self::productPrice($input),
            'discount-impact' => self::discountImpact($input),
            'monthly-break-even' => self::monthlyBreakEven($input),
            'freelance-rate' => self::freelanceRate($input),
            default => throw new InvalidArgumentException('حاسبة غير معروفة.'),
        };
    }

    private static function num(array $input, string $key, float $default = 0): float
    {
        return is_numeric($input[$key] ?? null) ? (float) $input[$key] : $default;
    }

    /** Price = cost ÷ (1 − fees − margin): fees and margin are both shares of the selling price. Amounts carry no currency. */
    public static function productPrice(array $i): array
    {
        $cost = 0.0;
        foreach (['cost', 'packaging', 'shipping', 'marketing', 'returns', 'other'] as $key) {
            $cost += max(0, self::num($i, $key));
        }
        $fees = max(0, self::num($i, 'fees')) / 100;
        $margin = max(0, self::num($i, 'margin')) / 100;
        $price = max(0, self::num($i, 'price'));
        $up = fn (float $n) => ceil(round($n * 100, 6)) / 100; // rounding down would miss the target by a fraction
        $breakEven = $cost > 0 && $fees < 1 ? $up($cost / (1 - $fees)) : null;
        $target = $cost > 0 && $fees + $margin < 1 ? $up($cost / (1 - $fees - $margin)) : null;
        $profit = $cost > 0 && $price > 0 ? round($price * (1 - $fees) - $cost, 2) : null;
        $current = $profit === null ? null : $profit / $price;

        $meaning = match (true) {
            $cost <= 0 => 'أدخل تكلفة المنتج أولاً.',
            $target === null => 'مجموع الرسوم والهامش يبلغ 100٪ أو أكثر، ولا يوجد سعر يحقق ذلك. خفّض أحدهما.',
            $profit === null => 'هذا السعر يغطي التكلفة والرسوم ويترك لك الهامش الذي طلبته.',
            $profit < 0 => 'تخسر '.number_format(-$profit, 2).' في كل طلب بسعرك الحالي.',
            $price >= $target => 'سعرك الحالي يحقق هدفك، ويترك لك '.number_format($profit, 2).' من كل طلب.',
            default => 'سعرك الحالي يترك لك '.number_format($profit, 2).' من كل طلب، وهو أقل من هدفك.',
        };

        return [
            'headline' => $target === null ? '—' : number_format($target, 2),
            'label' => 'السعر الذي يحقق هامشك',
            'rows' => [
                ['تكاليف الطلب قبل رسوم الدفع', number_format($cost, 2)],
                ['أقل سعر يغطي هذه التكاليف', $breakEven === null ? '—' : number_format($breakEven, 2)],
                ['المتبقي من الطلب بسعرك الحالي', $profit === null ? '— (أدخل سعرك)' : number_format($profit, 2)],
                ['هامشك الحالي', $current === null ? '—' : number_format($current * 100, 1).'٪'],
            ],
            'meaning' => $meaning,
            'benchmark' => 'لا يوجد هامش صحيح لكل المنتجات. النتيجة قبل المصاريف الشهرية والضرائب، وقارن السعر بمنافسيك قبل اعتماده.',
            'values' => ['cost' => $cost, 'break_even' => $breakEven, 'target' => $target, 'profit' => $profit],
        ];
    }

    /** What a discount leaves per order, and how many orders bring back the same total. Cost does not fall with the price. */
    public static function discountImpact(array $i): array
    {
        $price = max(0, self::num($i, 'price'));
        $cost = max(0, self::num($i, 'cost'));
        $fees = max(0, self::num($i, 'fees')) / 100;
        $discount = max(0, self::num($i, 'discount')) / 100;
        $orders = max(0, self::num($i, 'orders'));
        $valid = $price > 0 && $cost > 0 && $fees < 1 && $discount < 1;
        $newPrice = $valid ? $price * (1 - $discount) : null;
        $before = $valid ? round($price * (1 - $fees) - $cost, 2) : null;
        $after = $valid ? round($newPrice * (1 - $fees) - $cost, 2) : null;
        $comparable = $valid && $before > 0 && $after > 0;
        $needed = $comparable && $orders > 0 ? (int) ceil(round($orders * $before / $after, 6)) : null;
        $extra = $comparable ? ($before / $after - 1) * 100 : null;

        $meaning = match (true) {
            ! $valid => 'أدخل السعر والتكلفة، ونسبة خصم ورسوم أقل من 100٪.',
            $before <= 0 => 'سعرك قبل الخصم لا يترك ربحاً. راجع السعر أو التكلفة قبل أي عرض.',
            $after <= 0 => 'هذا الخصم يأخذ كل المتبقي من الطلب. زيادة المبيعات لن تعوضه، فاختر خصماً أصغر.',
            $extra < 0.05 => 'لا يغيّر هذا الخصم المتبقي من الطلب.',
            default => 'لتجمع المبلغ نفسه تحتاج إلى طلبات أكثر بنحو '.number_format($extra, 1).'٪'.($needed === null ? '' : '، أي '.number_format($needed - $orders).' طلباً إضافياً بعد التقريب إلى طلبات كاملة').'. هل تتوقع هذه الزيادة فعلاً؟',
        };

        return [
            'headline' => $after === null ? '—' : number_format($after, 2),
            'label' => 'المتبقي من الطلب بعد الخصم',
            'rows' => [
                ['السعر بعد الخصم', $newPrice === null ? '—' : number_format($newPrice, 2)],
                ['المتبقي من الطلب قبل الخصم', $before === null ? '—' : number_format($before, 2)],
                ['نقص المتبقي من الطلب', $valid && $before > 0 ? number_format(($before - $after) / $before * 100, 1).'٪' : '—'],
                ['الطلبات اللازمة لتعويض الخصم', $needed === null ? '—' : number_format($needed)],
            ],
            'meaning' => $meaning,
            'benchmark' => 'تفترض النتيجة أن تكلفة الطلب لا تتغير مع الخصم. الحساب قبل المصاريف الشهرية والضرائب، ولا يتوقع أثر الخصم على الطلب.',
            'values' => ['before' => $before, 'after' => $after, 'needed' => $needed, 'extra' => $extra],
        ];
    }

    /** Orders per month that cover fixed expenses plus an optional profit goal. */
    public static function monthlyBreakEven(array $i): array
    {
        $fixed = max(0, self::num($i, 'fixed'));
        $goal = max(0, self::num($i, 'goal'));
        $price = max(0, self::num($i, 'price'));
        $cost = max(0, self::num($i, 'cost'));
        $fees = max(0, self::num($i, 'fees')) / 100;
        $valid = $price > 0 && $cost > 0 && $fixed + $goal > 0;
        $unit = $valid ? round($price * (1 - $fees) - $cost, 2) : null;
        $orders = $unit > 0 ? (int) ceil(round(($fixed + $goal) / $unit, 6)) : null;
        $left = $orders === null ? null : round($orders * $unit - $fixed, 2);

        $meaning = match (true) {
            ! $valid => 'أدخل مصاريفك الشهرية وسعر الطلب وتكلفته.',
            $orders === null => 'كل طلب لا يترك ربحاً، فلا يوجد عدد طلبات يغطي مصاريفك. ارفع السعر أو خفّض التكلفة أولاً.',
            default => 'عند '.number_format($orders).' طلب في الشهر تغطي مصاريفك ويبقى لك '.number_format($left, 2).'. قارن العدد بمبيعاتك الحالية.',
        };

        return [
            'headline' => $orders === null ? '—' : number_format($orders),
            'label' => 'عدد الطلبات المطلوب في الشهر',
            'rows' => [
                ['المتبقي من الطلب الواحد', $unit === null ? '—' : number_format($unit, 2)],
                ['المبيعات المطلوبة في الشهر', $orders === null ? '—' : number_format($orders * $price, 2)],
                ['متوسط الطلبات في اليوم', $orders === null ? '—' : number_format($orders / 30, 1)],
                ['يبقى لك بعد المصاريف', $left === null ? '—' : number_format($left, 2)],
            ],
            'meaning' => $meaning,
            'benchmark' => 'اكتب في المصاريف الشهرية ما تدفعه حتى لو لم تبع شيئاً، مثل الإيجار والاشتراكات والرواتب. الحساب قبل الضرائب، ويفترض أن السعر والتكلفة ثابتان.',
            'values' => ['unit' => $unit, 'orders' => $orders, 'left' => $left],
        ];
    }

    /** Hourly floor from the income a freelancer needs; only hours a client pays for count. */
    public static function freelanceRate(array $i): array
    {
        $need = max(0, self::num($i, 'income')) + max(0, self::num($i, 'expenses'));
        $hours = max(0, self::num($i, 'hours'));
        $fees = max(0, self::num($i, 'fees')) / 100;
        $project = max(0, self::num($i, 'project_hours'));
        $revisions = max(0, self::num($i, 'revisions')) / 100;
        $up = fn (float $n) => ceil(round($n * 100, 6)) / 100;
        $hourly = $need > 0 && $hours > 0 && $fees < 1 ? $need / (1 - $fees) / $hours : null;
        $total = $project * (1 + $revisions);
        $price = $hourly !== null && $total > 0 ? $up($hourly * $total) : null;

        $meaning = match (true) {
            $hourly === null => 'أدخل دخلك المطلوب وساعاتك المدفوعة، ورسوماً أقل من 100٪.',
            $price === null => 'هذا أقل سعر للساعة يحقق الدخل الذي كتبته إذا بعت كل ساعاتك المدفوعة.',
            default => 'مشروع يحتاج '.number_format($total, 1).' ساعة مع التعديلات لا يقل سعره عن '.number_format($price, 2).'.',
        };

        return [
            'headline' => $hourly === null ? '—' : number_format($up($hourly), 2),
            'label' => 'أقل سعر للساعة',
            'rows' => [
                ['المطلوب شهرياً بعد الرسوم', number_format($need, 2)],
                ['المطلوب شهرياً قبل الرسوم', $hourly === null ? '—' : number_format($up($need / (1 - $fees)), 2)],
                ['ساعات المشروع مع التعديلات', number_format($total, 1)],
                ['أقل سعر للمشروع', $price === null ? '—' : number_format($price, 2)],
            ],
            'meaning' => $meaning,
            'benchmark' => 'احسب الساعات التي يدفع العميل مقابلها فقط، لا وقت العروض والمراسلة. النتيجة حد أدنى قبل الضرائب، ويمكنك طلب سعر أعلى بحسب قيمة العمل.',
            'values' => ['hourly' => $hourly === null ? null : $up($hourly), 'project' => $price],
        ];
    }

    public static function cac(array $i): array
    {
        $spend = self::num($i, 'spend');
        $customers = self::num($i, 'customers');
        $cac = $customers > 0 ? $spend / $customers : null;

        return [
            'headline' => $cac === null ? '—' : number_format($cac, 1).' ريال',
            'label' => 'تكلفة اكتساب العميل الواحد',
            'rows' => [['الإنفاق', number_format($spend).' ريال'], ['العملاء الجدد', number_format($customers)], ['CAC', $cac === null ? '—' : number_format($cac, 1).' ريال']],
            'meaning' => $cac === null ? 'أدخل عدد عملاء أكبر من صفر.' : 'كل عميل جديد كلّفك '.number_format($cac, 1).' ريالاً تسويقياً. الرقم بلا معنى وحده: قارنه بهامش الربح من العميل الواحد وبقيمته الدائمة (LTV).',
            'benchmark' => 'قاعدة إرشادية: CAC ≤ ثلث LTV، وأن يُستردّ خلال 12 شهراً من هامش العميل (SaaS Metrics 2.0، forEntrepreneurs).',
            'values' => ['cac' => $cac],
        ];
    }

    public static function ltv(array $i): array
    {
        $avg = self::num($i, 'avg_order');
        $perYear = self::num($i, 'orders_per_year');
        $years = self::num($i, 'years');
        $margin = self::num($i, 'margin') / 100;
        $cac = self::num($i, 'cac');
        $ltv = $avg * $perYear * $years * $margin;
        $ratio = $cac > 0 ? $ltv / $cac : null;
        $verdict = $ratio === null ? '' : ($ratio >= 3 ? 'نسبة صحية (≥ 3).' : ($ratio >= 1 ? 'نسبة ضعيفة (1–3): تربح لكن النمو بطيء ومكلف.' : 'تخسر على كل عميل: خفّض CAC أو ارفع التكرار والهامش.'));

        return [
            'headline' => number_format($ltv).' ريال',
            'label' => 'القيمة الدائمة للعميل (ربحاً إجمالياً)',
            'rows' => [['الإيراد من العميل', number_format($avg * $perYear * $years).' ريال'], ['هامش الربح', (int) round($margin * 100).'٪'], ['LTV', number_format($ltv).' ريال'], ['LTV : CAC', $ratio === null ? '— (أدخل CAC)' : number_format($ratio, 1).' : 1']],
            'meaning' => 'العميل الواحد يترك لك '.number_format($ltv).' ريالاً ربحاً إجمالياً طوال علاقته بك. '.$verdict.' أكبر رافعة عادةً هي عدد الطلبات في السنة، لا السعر.',
            'benchmark' => 'المعيار المرجعي: LTV ≥ 3 × CAC (David Skok, SaaS Metrics 2.0). أقل من 1 يعني أنك تدفع لتخسر.',
            'values' => ['ltv' => $ltv, 'ratio' => $ratio],
        ];
    }

    public static function roas(array $i): array
    {
        $revenue = self::num($i, 'revenue');
        $spend = self::num($i, 'spend');
        $margin = self::num($i, 'margin') / 100;
        $roas = $spend > 0 ? $revenue / $spend : null;
        $breakEven = $margin > 0 ? 1 / $margin : null;
        $verdict = $roas === null || $breakEven === null ? '' : ($roas >= $breakEven * 1.3 ? 'الإعلانات مربحة بعد التكلفة.' : ($roas >= $breakEven ? 'على نقطة التعادل تقريباً: أي ارتفاع في التكلفة يحوّلها إلى خسارة.' : 'الإعلانات تخسر: كل ريال إعلان يعيد أقل من تكلفته بعد هامش الربح.'));

        return [
            'headline' => $roas === null ? '—' : number_format($roas, 2).'×',
            'label' => 'العائد على الإنفاق الإعلاني',
            'rows' => [['الإيراد', number_format($revenue).' ريال'], ['الإنفاق', number_format($spend).' ريال'], ['ROAS', $roas === null ? '—' : number_format($roas, 2).'×'], ['نقطة التعادل', $breakEven === null ? '—' : number_format($breakEven, 2).'× (1 ÷ الهامش)']],
            'meaning' => $roas === null ? 'أدخل إنفاقاً أكبر من صفر.' : 'كل ريال إعلان أعاد '.number_format($roas, 2).' ريالاً إيراداً. '.$verdict,
            'benchmark' => 'نقطة التعادل = 1 ÷ هامش الربح الإجمالي (بهامش 40٪ تحتاج ROAS 2.5× لتصل إلى الصفر). المعيار العملي للمتاجر الصغيرة: ≥ 1.3 × نقطة التعادل.',
            'values' => ['roas' => $roas, 'break_even' => $breakEven],
        ];
    }

    public static function conversion(array $i): array
    {
        $visitors = self::num($i, 'visitors');
        $conversions = self::num($i, 'conversions');
        $lift = self::num($i, 'lift') / 100;
        $rate = $visitors > 0 ? $conversions / $visitors : null;
        $sample = null;
        if ($rate !== null && $rate > 0 && $rate < 1 && $lift > 0) {
            $d = $rate * $lift;
            $sample = (int) ceil(16 * $rate * (1 - $rate) / ($d * $d));
        }

        return [
            'headline' => $rate === null ? '—' : number_format($rate * 100, 2).'٪',
            'label' => 'معدل التحويل',
            'rows' => [['الزيارات', number_format($visitors)], ['التحويلات', number_format($conversions)], ['معدل التحويل', $rate === null ? '—' : number_format($rate * 100, 2).'٪'], ['العينة لكل نسخة', $sample === null ? '—' : number_format($sample).' زيارة']],
            'meaning' => $rate === null ? 'أدخل زيارات أكبر من صفر.' : 'من كل 100 زائر يتحوّل '.number_format($rate * 100, 1).'. لكشف تحسين نسبي قدره '.(int) round($lift * 100).'٪ تحتاج '.($sample === null ? '—' : number_format($sample)).' زيارة لكل نسخة قبل أن تحكم؛ قبل ذلك الفرق ضجيج.',
            'benchmark' => 'معدل تحويل صفحات الهبوط الإعلانية للمشاريع الصغيرة: 2–5٪ معيار عملي. حجم العينة ≈ 16·p(1−p)/d² لكل نسخة (α=0.05، قوة 0.8؛ تقريب Evan Miller لاختبار النسبتَين).',
            'values' => ['rate' => $rate, 'sample' => $sample],
        ];
    }
}
