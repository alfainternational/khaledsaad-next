@extends('layouts.platform')
@section('title', 'أثر — تعلّم. طبّق. قِس الأثر.')
@section('description', 'منصة تعلّم بالممارسة للتسويق والذكاء الاصطناعي: جرّب على مشروعك الآن بلا تسجيل، شخّص مشروعك، واخرج من كل درس بأصل يُقاس في الواقع.')
@push('structured-data')
<script type="application/ld+json" nonce="{{ $cspNonce }}">{!! json_encode([['@'.'context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'أثر', 'url' => url('/'), 'logo' => asset('images/logo.png'), 'sameAs' => array_values(config('platform.social'))], ['@'.'context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'أثر', 'url' => url('/'), 'potentialAction' => ['@type' => 'SearchAction', 'target' => route('search').'?q={search_term_string}', 'query-input' => 'required name=search_term_string']]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@push('head')
<link rel="stylesheet" href="{{ asset('css/athar-polish.css') }}?v={{ filemtime(public_path('css/athar-polish.css')) }}">
<script nonce="{{ $cspNonce }}" src="{{ asset('js/vendor/gsap.min.js') }}" defer></script>
@endpush
@section('content')
@php($problems = \App\Domain\Assessment\Services\Catalog::PROBLEMS)
@php($budgets = \App\Domain\Assessment\Services\Catalog::BUDGETS)
<nav class="home-quick" aria-label="أقسام الصفحة"><a href="#map">الخريطة</a><a href="#toolbox">الأدوات</a>@if($products->isNotEmpty())<a href="#offers">الخدمات</a>@endif<a href="#learning">الأكاديمية</a><a href="#templates">القوالب</a><a href="#journal">المجلة</a><a href="#weekly-home">الأسبوعي</a></nav>
@include('partials.growth-map')
<div class="home-body">
<section class="home-section" aria-labelledby="entry-title">
    <div class="home-heading"><div><span class="home-kicker">من أين تبدأ؟</span><h2 id="entry-title">لكل مرحلة، خطوة واضحة.</h2></div><p>ابدأ من الخريطة أو اختصر الطريق إلى ما تحتاجه اليوم.</p></div>
    <div class="entry-grid">
        <a class="entry" data-tone="pricing" href="#toolbox"><span class="art"><x-athar.art kind="tools" /></span><b><span class="polish-inline-icon">@include('partials.atlas-icon',['icon'=>'calculator'])</span>أريد أن أنجزها بنفسي</b><small>{{ $tools->count() }} أداة عملية</small></a>
        @if($products->isNotEmpty())<a class="entry" data-tone="operations" href="#offers"><span class="art"><x-athar.art kind="service" /></span><b><span class="polish-inline-icon">@include('partials.atlas-icon',['icon'=>'package'])</span>أحتاج مساعدة جاهزة</b><small>{{ $products->where('type', 'service')->count() }} خدمات و{{ $products->where('type', 'pack')->count() }} حزم رقمية</small></a>@endif
        <a class="entry" data-tone="marketing" href="#learning"><span class="art"><x-athar.art kind="learn" /></span><b><span class="polish-inline-icon">@include('partials.atlas-icon',['icon'=>'book-open'])</span>أريد تطوير مهاراتي</b><small>{{ $courses->count() }} مساراً للتعلّم</small></a>
        <a class="entry" data-tone="customer" href="#templates"><span class="art"><x-athar.art kind="resources" /></span><b><span class="polish-inline-icon">@include('partials.atlas-icon',['icon'=>'files'])</span>أريد قالباً أبدأ به</b><small>{{ $counts['templates'] }} قالباً قابلاً للتنزيل</small></a>
    </div>
    <div class="home-try" id="first-step-section">
    @if($continue)
    <div class="try-box" id="continue-box">
        <x-athar.kicker>أكمل من حيث توقفت</x-athar.kicker>
        <h2>{{ $continue['lesson']->title }}</h2>
        <p class="muted">{{ $continue['lesson']->course->title }} · الدرس {{ $continue['lesson']->position }} من {{ $continue['progress']['total'] }}</p>
        <x-athar.progress :value="$continue['progress']['percent']" :done="$continue['progress']['done']" :total="$continue['progress']['total']" />
        <div class="btn-row" style="margin-top:14px"><x-athar.button href="{{ route('academy.lesson', [$continue['lesson']->course, $continue['lesson']]) }}">أكمل الدرس</x-athar.button><x-athar.button variant="text" href="{{ route('dashboard') }}">لوحتي</x-athar.button></div>
    </div>
    @else
    <div class="try-box" id="try-box">
        <x-athar.kicker>جرّب على مشروعك الآن</x-athar.kicker>
        <h2>أول خطوة لمشروعك خلال ثانية، بلا تسجيل</h2>
        <p class="muted small">ثلاثة حقول → خطوة مقترحة بسبب ودرس محدد. بقواعد لا ذكاء اصطناعي.</p>
        <form id="try-form" method="get" action="{{ route('home') }}" data-rules="{{ json_encode($rules, JSON_UNESCAPED_UNICODE) }}" data-assess="{{ route('assess.start') }}">
            <div class="fields">
                <div class="field"><label for="try-offer">ماذا تبيع ولمن؟</label><input id="try-offer" name="offer" required maxlength="120" placeholder="مثال: منتجات عناية طبيعية للنساء في الرياض" value="{{ request('offer') }}"></div>
                <div class="field"><label for="try-problem">أكبر مشكلة الآن</label><select id="try-problem" name="problem" required><option value="">اختر…</option>@foreach($problems as $key => $label)<option value="{{ $key }}" @selected(request('problem') === $key)>{{ $label }}</option>@endforeach</select></div>
                <div class="field"><label for="try-budget">الميزانية الشهرية للتسويق</label><select id="try-budget" name="budget">@foreach($budgets as $key => $label)<option value="{{ $key }}" @selected(request('budget', '2000') === (string) $key)>{{ $label }}</option>@endforeach</select></div>
            </div>
            <x-athar.button type="submit" block>أعطني أول خطوة</x-athar.button>
        </form>
        <div class="first-step" id="first-step" @if(! $firstStep) hidden @endif aria-live="polite">
            <x-athar.kicker>أصلك الأول</x-athar.kicker>
            <h3 data-step>{{ $firstStep['step'] ?? '' }}</h3>
            <p data-reason>{{ $firstStep['reason'] ?? '' }}</p>
            <p class="small"><b>الدرس:</b> <span data-lesson-title>{{ $firstStep['lesson_title'] ?? '' }}</span></p>
            <div class="btn-row"><a class="btn btn-primary" data-assess-link href="{{ $firstStep ? route('assess.start', ['offer' => request('offer'), 'problem' => request('problem'), 'budget' => request('budget')]) : route('assess.start') }}">أكمل التشخيص</a><a class="btn btn-secondary" data-lesson-link href="{{ $firstStep['lesson_url'] ?? route('academy.index') }}">افتح الدرس</a></div>
        </div>
    </div>
    @endif
    </div>
</section>

<section class="home-section" id="toolbox" data-catalog data-limit="8" aria-labelledby="tools-title">
    <div class="home-heading"><div><span class="home-kicker">مختبر أثر · {{ $tools->count() }} أداة</span><h2 id="tools-title">أدوات تُنهي عملاً، لا تزيده.</h2><p>احسب، خطّط، اكتب، اختبر. اختر من الأدوات حسب حاجتك.</p></div><a class="home-link" href="{{ route('tools.index') }}">دليل الأدوات الكامل</a></div>
    <div class="home-controls"><div class="chips" data-filters="{{ json_encode($tools->pluck('category')->unique()->values(), JSON_UNESCAPED_UNICODE) }}" role="group" aria-label="تصفية الأدوات"></div><input class="home-search" type="search" data-search hidden placeholder="ابحث عن أداة…" aria-label="ابحث عن أداة"></div>
    <div class="home-grid is-4">
        @foreach($tools as $tool)
        <a class="tool-tile" data-cat="{{ $tool['category'] }}" data-tone="{{ $tool['tone'] }}" href="{{ $tool['url'] }}" @if($loop->index >= 8) data-extra @endif><span class="tile-top"><span class="tile-icon"><x-athar.path-icon :path="$tool['tone']" /></span><em>{{ $tool['category'] }}</em></span><h3>{{ $tool['name'] }}</h3><p>{{ $tool['description'] }}</p><small class="feeds"><b>يغذّي:</b> {{ $tool['feeds'] }}</small><small>{{ $tool['cost'] }}</small><strong>افتح الأداة</strong></a>
        @endforeach
    </div>
    <p class="home-empty" data-empty hidden>لا نتائج بهذا الاسم.</p>
    <button class="home-more" type="button" data-more hidden data-less="عرض أقل">عرض الأدوات الـ{{ $tools->count() }}</button>
</section>

@if($products->isNotEmpty())
<section class="home-section is-panel" id="offers" data-catalog aria-labelledby="offers-title">
    <div class="home-heading"><div><span class="home-kicker">متجر أثر</span><h2 id="offers-title">أنجز الجزء الذي يستهلك وقتك.</h2><p>خدمات مخصصة لمشروعك، أو ملفات جاهزة تستخدمها بنفسك.</p></div><a class="home-link" href="{{ route('store.index') }}">زيارة المتجر</a></div>
    <div class="home-controls"><div class="chips" data-filters="{{ json_encode(['خدمة مخصصة', 'ملفات رقمية'], JSON_UNESCAPED_UNICODE) }}" role="group" aria-label="تصفية المتجر"></div></div>
    <div class="home-grid is-3">
        @foreach($products as $product)<x-athar.offer-tile :product="$product" />@endforeach
    </div>
</section>
@endif

<section class="home-section" id="learning" data-catalog data-limit="6" aria-labelledby="learning-title">
    <div class="home-heading"><div><span class="home-kicker">أكاديمية أثر</span><h2 id="learning-title">تعلّم ثم طبّق على مشروعك.</h2><p>{{ $courses->count() }} مساراً · {{ $counts['lessons'] }} درساً · برنامجان لأصحاب المشاريع والمسوّقين.</p></div><a class="home-link" href="{{ route('academy.index') }}">دخول الأكاديمية</a></div>
    <div class="program-grid">
        <a class="program" data-tone="customer" href="{{ route('academy.index') }}#program-owner"><span class="art"><x-athar.art kind="service" /></span><div><small>أصحاب المشاريع</small><h3>طوّر مشروعك خطوة بخطوة</h3><p>من تحديد الأولويات إلى خطة تسويق قابلة للتنفيذ.</p></div></a>
        <a class="program" data-tone="operations" href="{{ route('academy.index') }}#program-marketer"><span class="art"><x-athar.art kind="learn" /></span><div><small>المسوّقون والوكالات</small><h3>ارتقِ بعملك التسويقي</h3><p>أدوات قابلة للتطبيق وقياس الأثر لكل عميل.</p></div></a>
    </div>
    <div class="home-controls"><div class="chips" data-filters="{{ json_encode($courses->pluck('level')->unique()->values(), JSON_UNESCAPED_UNICODE) }}" role="group" aria-label="تصفية المسارات"></div></div>
    <div class="home-grid is-3">
        @foreach($courses as $course)
        <a class="tool-tile" data-cat="{{ $course->level }}" data-tone="{{ ['متقدم' => 'operations', 'متوسط' => 'customer'][$course->level] ?? 'marketing' }}" href="{{ route('academy.show', $course) }}" @if($loop->index >= 6) data-extra @endif><span class="course-step" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></span><em>{{ $course->level }}</em><h3>{{ $course->title }}</h3><p>{{ $course->summary }}</p><small>{{ $course->lessons_count }} دروس · {{ $course->duration_minutes }} دقيقة</small></a>
        @endforeach
    </div>
    <button class="home-more" type="button" data-more hidden data-less="عرض أقل">عرض جميع المسارات الـ{{ $courses->count() }}</button>
</section>

<section class="home-section" id="templates" data-catalog data-limit="6" aria-labelledby="templates-title">
    <div class="home-heading"><div><span class="home-kicker">مكتبة أثر · {{ $counts['templates'] }} قالباً</span><h2 id="templates-title">ابدأ من قالب، لا من صفحة فارغة.</h2><p>موارد عربية عملية تعاينها وتنزّلها بلا حساب.</p></div><a class="home-link" href="{{ route('resources') }}">كل القوالب الـ{{ $counts['templates'] }}</a></div>
    <div class="home-grid is-3">
        @foreach($templates as $template)
        <a class="template-tile" href="{{ route('resources.show', $template) }}" @if($loop->index >= 6) data-extra @endif><span class="paper"><svg viewBox="0 0 34 42" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M6 2h15l7 7v30H6Zm15 0v8h7M11 16h12M11 23h12M11 30h8"/></svg></span><div><small>{{ $template->lesson?->course?->title ?? 'مكتبة أثر' }} · قالب</small><h3>{{ $template->name }}</h3><p>{{ $template->description }}</p></div></a>
        @endforeach
    </div>
    <button class="home-more" type="button" data-more hidden data-less="عرض أقل">عرض نماذج إضافية من المكتبة</button>
</section>

@if($articles->isNotEmpty())
<section class="home-section" id="journal" aria-labelledby="journal-title">
    <div class="home-heading"><div><span class="home-kicker">مجلة أثر · {{ $counts['articles'] }} مادة</span><h2 id="journal-title">معرفة تقود إلى قرار.</h2><p>أدلة، أخبار، رؤى، دراسات حالة وأبحاث في التسويق والذكاء الاصطناعي.</p></div><a class="home-link" href="{{ route('articles.index') }}">قراءة المجلة</a></div>
    <nav class="mag-nav" aria-label="أقسام المجلة"><a href="{{ route('articles.index') }}">مقالات وأدلة</a><a href="{{ route('news.index') }}">الأخبار</a><a href="{{ route('insights.index') }}">رؤى عالمية</a><a href="{{ route('case-studies.index') }}">دراسات حالة</a><a href="{{ route('research.index') }}">الأبحاث</a><a href="{{ route('glossary.index') }}">القاموس</a></nav>
    <div class="home-grid is-3 article-tiles">
        @foreach($articles as $article)
        @php([$tone, $kind] = [['pricing', 'chart'], ['marketing', 'content'], ['operations', 'tools'], ['customer', 'service'], ['learning', 'learn']][$loop->index % 5])
        <a class="tool-tile" data-tone="{{ $tone }}" href="{{ route('articles.show', $article) }}"><span class="art"><x-athar.art :kind="$kind" /></span><small>{{ $article->typeLabel() }} · {{ $article->reading_minutes }} دقائق</small><h3>{{ $article->title }}</h3><p>{{ $article->excerpt }}</p>@if($article->relatedTool)<small><b>طبّق بـ:</b> {{ $article->relatedTool->name }}</small>@endif<span class="home-link">اقرأ المزيد</span></a>
        @endforeach
    </div>
</section>
@endif
@if(array_filter($numbers))
<section class="section section-tight" aria-label="أرقام حيّة"><div class="shell">
    <div class="numbers">
        @if($numbers['assets_week'] !== null)<div class="number"><b>{{ number_format($numbers['assets_week']) }}</b><span>أصل أُنشئ هذا الأسبوع</span></div>@endif
        @if($numbers['results'] !== null)<div class="number"><b>{{ number_format($numbers['results']) }}</b><span>نتيجة واقعية سُجّلت</span></div>@endif
        @if($numbers['improvement'] !== null)<div class="number"><b>+{{ $numbers['improvement'] }}</b><span>نقطة متوسط التحسّن بعد المسار الأول</span></div>@endif
        @if($numbers['last_asset'])<div class="number"><b style="font-size:20px">{{ $numbers['last_asset']['type'] }}</b><span>آخر أصل: {{ $numbers['last_asset']['sector'] }} · {{ $numbers['last_asset']['city'] }} · {{ $numbers['last_asset']['when'] }}</span></div>@endif
    </div>
</div></section>
@endif

<section class="weekly-band" id="weekly-home" aria-labelledby="weekly-title">
    <span class="art"><x-athar.art kind="weekly" /></span>
    <div><span class="home-kicker">أثر الأسبوعي</span><h2 id="weekly-title">خطوة واحدة. كل أسبوع.</h2><p>اختر ما يهم مشروعك: التسعير، التسويق، تجربة العميل أو الأتمتة. مهمة وأداة وقراءة مفيدة في كل رسالة.</p><a class="btn" href="{{ route('weekly.show') }}">اختر اهتماماتك وشاهد الرسائل</a></div>
    <aside><small>مثال من النشرة</small><b>كم طلباً تحتاج لتغطية مصاريف متجرك؟</b><p>مهمة: قارن عدد طلبات الشهر الماضي بنقطة التعادل.</p><a href="{{ route('tools.calculator','monthly-break-even') }}">حاسبة التعادل الشهري</a></aside>
</section>
</div>
@endsection
@push('scripts')<script nonce="{{ $cspNonce }}" src="{{ asset('js/home.js') }}?v={{ filemtime(public_path('js/home.js')) }}" defer></script>@endpush
@push('scripts')
<script nonce="{{ $cspNonce }}">
(function(){
  var f=document.getElementById('try-form');if(!f)return;
  var rules=JSON.parse(f.dataset.rules||'{}'),box=document.getElementById('first-step');
  f.addEventListener('submit',function(e){
    var offer=f.offer.value.trim(),problem=f.problem.value,budget=f.budget.value;
    if(!problem)return;
    e.preventDefault();
    var r=rules[problem]||rules.no_target;var v=r&&(budget==='0'&&r.budget_zero?r.budget_zero:(r.default||r));
    if(!v)return;
    var name=offer?offer.slice(0,80):'مشروعك';
    box.querySelector('[data-step]').textContent=v.step.replace('{offer}',name);
    box.querySelector('[data-reason]').textContent=v.reason;
    box.querySelector('[data-lesson-title]').textContent=v.title;
    box.querySelector('[data-lesson-link]').href=v.url;
    var q=new URLSearchParams({offer:offer,problem:problem,budget:budget});
    box.querySelector('[data-assess-link]').href=f.dataset.assess+'?'+q.toString();
    try{localStorage.setItem('athar-try',JSON.stringify({offer:offer,problem:problem,budget:budget,at:Date.now()}))}catch(err){}
    box.hidden=false;box.scrollIntoView({behavior:'smooth',block:'nearest'});
    window.atharEvent&&window.atharEvent('home.first_step',{problem:problem,budget:budget});
  });
})();
</script>
@endpush

