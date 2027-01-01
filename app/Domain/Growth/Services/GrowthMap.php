<?php

namespace App\Domain\Growth\Services;

use App\Domain\Academy\Models\Course;
use App\Domain\Content\Models\ContentItem;
use App\Domain\Lab\Models\Tool;
use App\Domain\Store\Models\StoreProduct;
use App\Models\User;
use App\Support\FreeMode;
use App\Support\Markdown;
use Illuminate\Support\Facades\DB;

/**
 * خريطة النمو: مشروعي في الوسط، وحوله خمسة مسارات، ولكل مسار أهداف صغيرة تفتح أدوات ومواد موجودة فعلاً.
 * Anything unpublished drops out of the map by itself, and a goal with nothing left disappears.
 */
class GrowthMap
{
    /** رسم كل مسار، يُستخدم في الخريطة وفي بطاقات الأدوات. */
    public const ICONS = [
        'pricing' => 'M5 17h14M7 14V9m5 5V5m5 9V2M3 21h18',
        'marketing' => 'M3 12h5l11-5v10l-11-5m0 0 2 8h4l-2-6m9-5 2-2m-2 7 2 2',
        'customer' => 'M12 20s-8-4.5-8-10a4 4 0 0 1 8-1 4 4 0 0 1 8 1c0 5.5-8 10-8 10Z',
        'operations' => 'M12 2v5m0 10v5M2 12h5m10 0h5M5 5l3 3m8 8 3 3M5 19l3-3m8-8 3-3M8 12a4 4 0 1 0 8 0 4 4 0 0 0-8 0Z',
        'learning' => 'M3 6l9-3 9 3v14l-9-3-9 3V6Zm9-3v14',
    ];

    /** path => [title, description, goals: key => [title, question, items]] — an item is "type:slug". */
    private const PATHS = [
        'pricing' => ['التسعير والربحية', 'اعرف ما يبقى لك من كل طلب قبل أن تبيع أكثر.', [
            'product' => ['سعّر منتجاتك', 'بكم أبيع حتى أربح؟', ['tool:product-price', 'page:pricing-sheet', 'article:how-to-price-your-product', 'store:pricing-profit-kit', 'store:pricing-review']],
            'discount' => ['اختبر خصماً', 'هل يستحق العرض ثمنه؟', ['tool:discount-impact']],
            'break-even' => ['غطِّ مصاريفك', 'كم طلباً أحتاج كل شهر؟', ['tool:monthly-break-even']],
            'service' => ['سعّر خدمتك', 'كم أطلب مقابل وقتي؟', ['tool:freelance-rate', 'article:how-to-price-a-consulting-service', 'store:freelancer-client-kit']],
        ]],
        'marketing' => ['التسويق والمبيعات', 'رسالة واضحة، لشريحة واحدة، في قناة تقيسها.', [
            'audience' => ['حدّد عميلك', 'من أول شخص أبيع له؟', ['tool:customer-persona', 'tool:market-panel', 'article:how-to-choose-your-first-customer-segment', 'course:audience-and-personas']],
            'message' => ['اكتب رسالتك', 'لماذا يشتري مني أنا؟', ['tool:value-proposition', 'tool:headlines-cta', 'article:how-to-write-a-value-proposition-customers-believe', 'course:offer-value-positioning']],
            'content' => ['خطّط محتواك', 'ماذا أنشر هذا الأسبوع؟', ['tool:content-calendar', 'tool:content-angle-generator', 'tool:visual-studio', 'article:content-calendar-you-actually-stick-to', 'course:social-media']],
            'ads' => ['احسب جدوى إعلاناتك', 'هل يعيد الإعلان ثمنه؟', ['tool:roas', 'tool:ad-campaign-simulator', 'tool:campaign-brief-builder', 'article:before-scaling-ad-budget', 'course:paid-ads']],
            'search' => ['اظهر في البحث', 'عمّ يبحث عميلي؟', ['tool:keyword-planner', 'course:seo-content-marketing']],
        ]],
        'customer' => ['تجربة العميل', 'من أول زيارة إلى الطلب الثاني.', [
            'page' => ['حسّن صفحة البيع', 'لماذا يخرج الزائر دون شراء؟', ['tool:landing-page-reviewer', 'article:why-visitors-leave-your-landing-page', 'store:sales-page-review']],
            'journey' => ['ارسم رحلة العميل', 'أين يتوقف عميلي؟', ['article:customer-journey-map', 'tool:conversion-sample']],
            'follow-up' => ['تابع بعد الطلب', 'كيف يعود ويشتري ثانية؟', ['tool:email-sequence', 'article:email-sequence-after-the-first-order', 'course:email-and-crm']],
            'value' => ['احسب قيمة عميلك', 'كم يستحق كسب عميل جديد؟', ['tool:ltv', 'tool:cac']],
        ]],
        'operations' => ['التشغيل والأتمتة', 'وقت أقل في التكرار، وأرقام تعرف مصدرها.', [
            'tracking' => ['تتبّع مصدر عملائك', 'من أين جاء هذا الطلب؟', ['tool:utm-builder', 'article:utm-links-what-to-tag-and-how-to-read-them', 'course:measurement-analytics-cro']],
            'assistant' => ['استخدم الذكاء الاصطناعي', 'ماذا أكتب له ليفيدني؟', ['tool:prompt-builder', 'article:ai-writing-without-sounding-like-everyone-else', 'course:ai-in-marketing']],
            'automation' => ['أتمت مهمة', 'ما المهمة التي تتكرر كل يوم؟', ['course:automation-workflows', 'store:automate-one-task']],
            'identity' => ['وحّد هوية مشروعك', 'هل يتكلم موقعي بصوت واحد؟', ['tool:brand-profile']],
        ]],
        'learning' => ['ابدأ وتعلّم', 'افهم الأساس، ثم اجمعه في خطة واحدة.', [
            'start' => ['اعرف نقطة بدايتك', 'ما أهم خطوة لمشروعي الآن؟', ['page:assess', 'course:marketing-foundations']],
            'plan' => ['ابنِ خطتك', 'ماذا أفعل في الشهر القادم؟', ['article:four-week-marketing-plan-without-a-team', 'article:digital-marketing-strategy-guide', 'course:integrated-marketing-plan', 'store:marketing-plan-30-days']],
            'write' => ['تعلّم الإقناع', 'كيف أكتب نصاً يُقرأ؟', ['course:content-writing-persuasion']],
            'reference' => ['ارجع لمرجع', 'ما معنى هذا المصطلح؟', ['page:glossary', 'page:resources']],
        ]],
    ];

    /** @return list<array{key:string,title:string,description:string,goals:list<array>}> */
    public function paths(): array
    {
        $items = $this->items();
        $paths = [];
        foreach (self::PATHS as $key => [$title, $description, $goals]) {
            $built = [];
            foreach ($goals as $goalKey => [$goalTitle, $question, $refs]) {
                $found = array_values(array_intersect_key(array_replace(array_flip($refs), $items), array_flip(array_filter($refs, fn ($ref) => isset($items[$ref])))));
                if ($found !== []) {
                    $built[] = ['key' => $goalKey, 'title' => $goalTitle, 'question' => $question, 'items' => $found];
                }
            }
            $paths[] = ['key' => $key, 'title' => $title, 'description' => $description, 'icon' => self::ICONS[$key], 'goals' => $built];
        }

        return $paths;
    }

    /** @return array<string, string> path key => title */
    public static function titles(): array
    {
        return array_map(fn (array $path) => $path[0], self::PATHS);
    }

    /** Every reference the map knows, published or not: the only values a mark may take. @return list<string> */
    public static function references(): array
    {
        return array_values(array_unique(array_merge(...array_values(array_map(
            fn (array $path) => array_merge(...array_values(array_map(fn (array $goal) => $goal[2], $path[2]))),
            self::PATHS,
        )))));
    }

    /** @return list<string> */
    public function marks(?User $user): array
    {
        return $user ? DB::table('growth_marks')->where('user_id', $user->id)->pluck('item')->all() : [];
    }

    /** @param list<string> $items */
    public function mark(User $user, array $items, bool $done): void
    {
        $items = array_values(array_intersect(self::references(), $items));
        if ($done) {
            DB::table('growth_marks')->insertOrIgnore(array_map(fn ($item) => ['user_id' => $user->id, 'item' => $item, 'created_at' => now()], $items));
        } else {
            DB::table('growth_marks')->where('user_id', $user->id)->whereIn('item', $items)->delete();
        }
    }

    /** @return array<string, array{ref:string,type:string,title:string,description:string,url:string,inside:bool}> */
    public function items(): array
    {
        $slugs = [];
        foreach (self::references() as $ref) {
            [$type, $slug] = explode(':', $ref, 2);
            $slugs[$type][] = $slug;
        }
        // "inside" items run in the side panel; the rest open their own page.
        $items = [
            'page:pricing-sheet' => ['أداة', 'قائمة تسعير المنتجات', 'أضف منتجاتك وقارن المتبقي من كل طلب.', route('tools.pricing'), true],
            'page:assess' => ['تشخيص', 'شخّص مشروعك', 'أسئلة قصيرة تنتهي بخريطة أولويات.', route('assess.start'), false],
            'page:glossary' => ['مرجع', 'قاموس التسويق', 'تعريف مباشر ومثال لكل مصطلح.', route('glossary.index'), false],
            'page:resources' => ['قوالب', 'القوالب الجاهزة', 'قوالب مجانية تبدأ منها بدل الصفحة الفارغة.', route('resources'), false],
        ];
        foreach (Tool::query()->where('is_published', true)->whereIn('slug', $slugs['tool'])->get() as $tool) {
            $items['tool:'.$tool->slug] = ['أداة', $tool->name, (string) $tool->description, Markdown::toolUrl($tool), true];
        }
        foreach (ContentItem::published()->whereIn('slug', $slugs['article'])->get(['slug', 'title', 'excerpt', 'reading_minutes']) as $article) {
            $items['article:'.$article->slug] = ['مقال', $article->title, $article->reading_minutes.' دقائق قراءة', route('articles.show', $article->slug), false];
        }
        foreach (Course::query()->where('is_published', true)->whereIn('slug', $slugs['course'])->withCount('lessons')->get() as $course) {
            $items['course:'.$course->slug] = ['مسار', $course->title, $course->lessons_count.' دروس، وكل درس ينتهي بأصل لمشروعك', route('academy.show', $course), false];
        }
        foreach (StoreProduct::published()->whereIn('slug', $slugs['store'])->get() as $product) {
            $items['store:'.$product->slug] = [FreeMode::on() ? 'من المتجر' : 'مدفوع', $product->title, (string) $product->summary, route('store.show', $product), false];
        }

        return collect($items)->map(fn (array $item, string $ref) => ['ref' => $ref, 'type' => $item[0], 'title' => $item[1], 'description' => $item[2], 'url' => $item[3], 'inside' => $item[4]])->all();
    }
}
