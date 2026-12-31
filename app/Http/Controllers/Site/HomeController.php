<?php

namespace App\Http\Controllers\Site;

use App\Domain\Academy\Models\Course;
use App\Domain\Academy\Models\Lesson;
use App\Domain\Academy\Models\ResourceTemplate;
use App\Domain\Academy\Services\ProgressService;
use App\Domain\Assessment\Services\AssessmentEngine;
use App\Domain\Assessment\Services\Catalog;
use App\Domain\Assessment\Services\FirstStepAdvisor;
use App\Domain\Content\Models\ContentItem;
use App\Domain\Growth\Services\GrowthMap;
use App\Domain\Insights\Services\EventRecorder;
use App\Domain\Lab\Models\Tool;
use App\Domain\Lab\Models\ToolOutput;
use App\Domain\Lab\Services\LabCatalog;
use App\Domain\Store\Models\StoreProduct;
use App\Http\Controllers\Controller;
use App\Support\Viewer;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function __invoke(Request $request, FirstStepAdvisor $advisor, AssessmentEngine $engine, ProgressService $progress, EventRecorder $events, Viewer $viewer, GrowthMap $map)
    {
        $events->record($request, 'visit.home');

        $continue = null;
        if ($viewer->isMember() && ! $viewer->isBeginner()) {
            $last = $progress->lastLesson($request->user());
            if ($last && $last->course) {
                $continue = ['lesson' => $last, 'progress' => $progress->courseProgress($request->user(), $last->course)];
            }
        }

        // Server-side first step when the form is submitted without JavaScript (?offer=&problem=&budget=).
        $firstStep = null;
        if ($request->filled('problem')) {
            $firstStep = $advisor->advise((string) $request->query('offer'), (string) $request->query('problem'), (string) $request->query('budget', '0'));
            $events->record($request, 'home.first_step', ['meta' => ['problem' => $request->query('problem')]]);
        }

        return view('site.home', [
            'map' => $map->paths(),
            'marks' => $map->marks($viewer->isMember() ? $request->user() : null),
            'products' => StoreProduct::published()->withCount('files')->limit(6)->get(),
            'continue' => $continue,
            'firstStep' => $firstStep,
            'rules' => $advisor->exportForBrowser(),
            'numbers' => $this->liveNumbers($engine),
            'courses' => Course::query()->where('is_published', true)->withCount('lessons')->orderBy('position')->get(),
            'tools' => $this->tools(),
            'templates' => ResourceTemplate::query()->where('is_published', true)->with('lesson.course')->orderBy('id')->limit(12)->get(),
            'articles' => $this->articles(),
            'counts' => [
                'templates' => ResourceTemplate::query()->where('is_published', true)->count(),
                'lessons' => Lesson::query()->whereNotNull('published_at')->count(),
                'articles' => ContentItem::published()->count(),
            ],
        ]);
    }

    /** كل أدوات المختبر، والتسعير أولاً لأنه أقرب سؤال للبيع. */
    private function tools(): Collection
    {
        $tones = ['التسعير' => 'pricing', 'الجمهور' => 'customer', 'التخطيط' => 'marketing', 'المحتوى' => 'learning', 'القياس' => 'customer', 'الإعلانات' => 'marketing', 'الذكاء الاصطناعي' => 'operations'];
        $tile = fn (string $name, string $category, string $description, string $url, string $cost, string $feeds) => ['feeds' => $feeds, 'name' => $name, 'category' => $category, 'description' => $description, 'url' => $url, 'cost' => $cost, 'tone' => $tones[$category] ?? 'pricing'];

        return collect([$tile('قائمة تسعير المنتجات', 'التسعير', 'احفظ منتجاتك وقارن أثر الخصم على جميعها.', route('tools.pricing'), 'مجانية', 'خطة مشروعك المجمّعة')])
            ->concat(Tool::query()->where('is_published', true)->where('slug', '!=', 'lesson-lab')->orderBy('position')->get()
                ->map(fn (Tool $tool) => $tile($tool->name, (string) $tool->category, (string) $tool->description, \App\Support\Markdown::toolUrl($tool), match ($tool->kind) { 'panel' => 'حساب ورصيد', 'reader', 'studio' => 'يتطلب حساباً', default => $tool->credit_cost ? 'مجانية · تحسين اختياري' : 'مجانية' }, collect($tool->feeds_into ?? [])->map(fn ($type) => LabCatalog::label($type))->implode('، ') ?: 'خطة مشروعك المجمّعة')))
            ->sortBy(fn (array $tool) => $tool['category'] === 'التسعير' ? 0 : 1)->values();
    }

    /** مقال التسعير في الواجهة، ثم أحدث المواد. */
    private function articles(): Collection
    {
        $lead = ContentItem::published()->where('slug', 'how-to-price-your-product')->first();

        $latest = ContentItem::published()->when($lead, fn ($q) => $q->whereKeyNot($lead->id))->latest('published_at')->limit(5)->get();

        return (new EloquentCollection([$lead, ...$latest]))->filter()->take(5)->load('relatedTool');
    }

    /** Real numbers from the database; a cell is hidden when its number is below 10 (blueprint §4.1 row 2). */
    private function liveNumbers(AssessmentEngine $engine): array
    {
        // Live numbers count learners' assets only, never the seeded illustrative examples of the lab.
        $assetsWeek = ToolOutput::query()->where('created_at', '>=', now()->subDays(7))->where('payload', 'not like', '%"illustrative":true%')->count();
        $results = DB::table('real_world_checkins')->whereNotNull('recorded_at')->count();
        $improvement = $engine->averageImprovement();
        $last = ToolOutput::query()->whereNotNull('output_type')->where('payload', 'not like', '%"illustrative":true%')->latest()->first();
        $lastProject = $last?->project_id ? DB::table('projects')->where('id', $last->project_id)->value('profile') : null;
        $profile = $lastProject ? (json_decode($lastProject, true) ?: []) : [];
        $typeLabels = ['value_card' => 'بطاقة قيمة', 'market_map' => 'خريطة سوق', 'segment_profile' => 'ملف شريحة', 'core_message' => 'رسالة أساسية', 'channel_plan' => 'خطة قناة', 'marketing_plan' => 'خطة تسويق'];

        return [
            'assets_week' => $assetsWeek >= 10 ? $assetsWeek : null,
            'results' => $results >= 10 ? $results : null,
            'improvement' => $improvement && $improvement['sample'] >= 10 ? $improvement['points'] : null,
            'last_asset' => $last ? [
                'type' => $typeLabels[$last->output_type] ?? $last->title,
                'sector' => Catalog::label(Catalog::SECTORS, $profile['sector'] ?? null, 'قطاع غير محدد'),
                'city' => $profile['city'] ?? 'مدينة غير محددة',
                'when' => $last->created_at->diffForHumans(),
            ] : null,
        ];
    }
}

