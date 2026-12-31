@extends('layouts.platform')
@section('title', 'أثر — تعلّم. طبّق. قِس الأثر.')
@section('description', 'منصة تعلّم بالممارسة للتسويق والذكاء الاصطناعي: جرّب على مشروعك الآن بلا تسجيل، شخّص مشروعك، واخرج من كل درس بأصل يُقاس في الواقع.')
@push('structured-data')
<script type="application/ld+json" nonce="{{ $cspNonce }}">{!! json_encode([['@'.'context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'أثر', 'url' => url('/'), 'logo' => asset('images/logo.png'), 'sameAs' => array_values(config('platform.social'))], ['@'.'context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'أثر', 'url' => url('/'), 'potentialAction' => ['@type' => 'SearchAction', 'target' => route('search').'?q={search_term_string}', 'query-input' => 'required name=search_term_string']]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@push('head')
<script nonce="{{ $cspNonce }}" src="{{ asset('js/vendor/gsap.min.js') }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/athar-atlas.css') }}?v={{ filemtime(public_path('css/athar-atlas.css')) }}">
@endpush
@section('body_class','atlas-page')
@section('content')
@php($problems = \App\Domain\Assessment\Services\Catalog::PROBLEMS)
@php($budgets = \App\Domain\Assessment\Services\Catalog::BUDGETS)
<nav class="atlas-section-nav" aria-label="أقسام أثر"><a href="#map">خريطة النمو</a><a href="#atlas-tools">الأدوات</a><a href="#atlas-store">الخدمات والمتجر</a><a href="#atlas-academy">الأكاديمية</a><a href="#atlas-resources">الموارد</a><a href="#atlas-journal">المجلة</a><a href="#atlas-weekly">الأسبوعي</a></nav>
@include('partials.growth-map')
<div class="atlas-home">
<section class="atlas-section atlas-explore"><div class="atlas-heading"><div><span class="atlas-kicker">من أين تبدأ؟</span><h2>لكل مرحلة، خطوة واضحة.</h2></div><p>ابدأ من الخريطة أو اختصر الطريق إلى ما تحتاجه اليوم.</p></div>
<div class="atlas-entry-grid">
@foreach([['#atlas-tools','calculator','أريد أن أنجزها بنفسي', ($tools->count()+1) . ' أداة عملية','pricing'],['#atlas-store','package','أحتاج مساعدة جاهزة',$products->count().' خدمة وحزمة','operations'],['#atlas-academy','book-open','أريد تطوير مهاراتي',$courses->count().' مسارًا للتعلّم','marketing'],['#atlas-resources','files','أريد قالبًا أبدأ به',$resourceCount.' قالبًا','customer']] as [$link,$icon,$title,$description,$tone])
<a class="atlas-entry" href="{{ $link }}" data-tone="{{ $tone }}"><span class="atlas-art atlas-hero-art">@include('partials.atlas-icon',['icon'=>$icon])</span><b>{{ $title }}</b><small>{{ $description }}</small></a>
@endforeach
</div>
<details class="atlas-advisor" id="first-step-section" @if($continue || $firstStep) open @endif><summary>أحتاج مساعدة في اختيار أول خطوة</summary><div class="shell hero-grid">
    <div>
        <x-athar.kicker>لا تعرف من أين تبدأ؟</x-athar.kicker>
        <h2>قل لنا مشكلتك، ونقترح عليك <em>أول خطوة</em></h2>
        <p class="lead">أو أجب عن أسئلة التشخيص، واخرج بخريطة أولويات لمشروعك.</p>
        <div class="btn-row"><x-athar.button variant="secondary" href="{{ route('assess.start') }}">شخّص مشروعك مجاناً</x-athar.button></div>
    </div>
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
</div></details>
</section>
<section class="atlas-section" id="atlas-tools"><div class="atlas-heading"><div><span class="atlas-kicker">مختبر أثر · {{ $tools->count()+1 }} أداة</span><h2>أدوات تُنهي عملًا، لا تزيده.</h2><p>احسب، خطّط، اكتب، اختبر. اختر من الأدوات حسب حاجتك.</p></div><a class="atlas-link" href="{{ route('tools.index') }}">دليل الأدوات الكامل</a></div>
<div class="atlas-controls"><div class="atlas-chips" data-filter-group="tools"><button type="button" aria-pressed="true" data-filter="all">الكل</button>@foreach($tools->pluck('category')->prepend('التسعير')->filter()->unique() as $category)<button type="button" aria-pressed="false" data-filter="{{ $category }}">{{ $category }}</button>@endforeach</div><label class="sr-only" for="atlas-tool-search">ابحث عن أداة</label><input id="atlas-tool-search" class="input" type="search" placeholder="ابحث عن أداة…"></div>
<div class="atlas-grid atlas-tools" data-catalog="tools">
<article class="atlas-card" data-category="التسعير" data-title="قائمة تسعير المنتجات" data-tone="pricing"><span class="atlas-mini">@include('partials.atlas-icon',['icon'=>'calculator'])</span><h3><a href="{{ route('tools.pricing') }}">قائمة تسعير المنتجات</a></h3><p>أضف منتجاتك وقارن ما يبقى لك بعد البيع.</p><small>مجانية</small></article>
@foreach($tools as $tool)
<article class="atlas-card" data-category="{{ $tool->category }}" data-title="{{ $tool->name }}" data-tone="{{ $tool->kind === 'calculator' ? 'pricing' : ($tool->category === 'الذكاء الاصطناعي' ? 'operations' : 'marketing') }}"><span class="atlas-mini">@include('partials.atlas-icon',['icon'=>$tool->kind === 'calculator' ? 'calculator' : 'workflow'])</span><small>{{ $tool->category }}</small><h3><a href="{{ \App\Support\Markdown::toolUrl($tool) }}">{{ $tool->name }}</a></h3><p>{{ $tool->description }}</p><small>{{ in_array($tool->kind, ['panel','reader','studio'],true) ? 'يتطلب حسابًا' : 'متاح في المختبر' }}</small></article>
@endforeach</div>
<button class="atlas-more" type="button" data-more="tools" hidden>عرض الأدوات كلها</button><p data-empty="tools" class="atlas-empty" hidden>لا توجد أدوات مطابقة.</p></section>
@if($products->isNotEmpty())
<section class="atlas-section atlas-store" id="atlas-store"><div class="atlas-heading"><div><span class="atlas-kicker">متجر أثر</span><h2>أنجز الجزء الذي يستهلك وقتك.</h2><p>خدمات مخصصة لمشروعك، أو ملفات جاهزة تستخدمها بنفسك.</p></div><a class="atlas-link" href="{{ route('store.index') }}">زيارة المتجر</a></div>
<div class="atlas-chips" data-filter-group="offers"><button type="button" aria-pressed="true" data-filter="all">الكل</button><button type="button" aria-pressed="false" data-filter="service">خدمات مخصصة</button><button type="button" aria-pressed="false" data-filter="pack">حزم رقمية</button></div>
<div class="atlas-grid atlas-offers" data-catalog="offers">@foreach($products as $product)<div class="atlas-card atlas-product" data-category="{{ $product->type }}" data-tone="{{ $product->isService() ? 'operations' : 'pricing' }}"><a class="atlas-art" href="{{ route('store.show',$product) }}" aria-label="{{ $product->text('title') }}">@include('partials.atlas-icon',['icon'=>$product->isService()?'workflow':'package'])</a><x-athar.product-card :product="$product" /></div>@endforeach</div></section>
@endif
<section class="atlas-section" id="atlas-academy"><div class="atlas-heading"><div><span class="atlas-kicker">أكاديمية أثر</span><h2>تعلّم ثم طبّق على مشروعك.</h2><p>{{ $courses->count() }} مسارًا · {{ $courses->sum('lessons_count') }} درسًا · برنامجان لأصحاب المشاريع والمسوّقين.</p></div><a class="atlas-link" href="{{ route('academy.index') }}">دخول الأكاديمية</a></div>
<div class="atlas-programs"><a href="{{ route('academy.index') }}#program-owner" data-tone="customer">@include('partials.atlas-icon',['icon'=>'chart-no-axes-combined'])<div><small>لصاحب المشروع</small><h3>طوّر مشروعك خطوة بخطوة</h3><p>من تحديد الأولويات إلى خطة قابلة للتنفيذ.</p></div></a><a href="{{ route('academy.index') }}#program-marketer" data-tone="operations">@include('partials.atlas-icon',['icon'=>'book-open'])<div><small>للمسوّق والوكالة</small><h3>ارتقِ بعملك التسويقي</h3><p>أدوات وقياس لكل عميل.</p></div></a></div>
<div class="atlas-chips" data-filter-group="courses"><button type="button" aria-pressed="true" data-filter="all">الكل</button>@foreach($courses->pluck('level')->filter()->unique() as $level)<button type="button" aria-pressed="false" data-filter="{{ $level }}">{{ $level }}</button>@endforeach</div>
<div class="atlas-grid" data-catalog="courses">@foreach($courses as $course)<article class="atlas-card" data-category="{{ $course->level }}" data-tone="marketing"><span class="atlas-course-lines" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></span><small>{{ $course->level }} · {{ $course->lessons_count }} دروس</small><h3><a href="{{ route('academy.show',$course) }}">{{ $course->title }}</a></h3><p>{{ $course->outcome }}</p><small>{{ $course->duration_minutes }} دقيقة</small></article>@endforeach</div><button class="atlas-more" type="button" data-more="courses" hidden>عرض جميع المسارات</button></section>
<section class="atlas-section" id="atlas-resources"><div class="atlas-heading"><div><span class="atlas-kicker">مكتبة أثر · {{ $resourceCount }} قالبًا</span><h2>ابدأ من قالب، لا من صفحة فارغة.</h2><p>موارد عربية عملية قابلة للتنزيل.</p></div><a class="atlas-link" href="{{ route('resources') }}">كل القوالب</a></div><div class="atlas-grid atlas-resources">@foreach($resources as $template)<a class="atlas-card atlas-template" href="{{ route('resources.show',$template) }}" data-tone="customer"><span class="atlas-mini">@include('partials.atlas-icon',['icon'=>'files'])</span><div><small>قالب</small><h3>{{ $template->name }}</h3></div></a>@endforeach</div></section>
<section class="atlas-section" id="atlas-journal"><div class="atlas-heading"><div><span class="atlas-kicker">مجلة أثر · {{ $articleCount }} مادة</span><h2>معرفة تقود إلى قرار.</h2><p>أدلة، أخبار، رؤى، دراسات حالة وأبحاث.</p></div><a class="atlas-link" href="{{ route('articles.index') }}">قراءة المجلة</a></div><div class="atlas-mag-nav">@foreach(['articles.index'=>'مقالات وأدلة','news.index'=>'الأخبار','insights.index'=>'رؤى عالمية','case-studies.index'=>'دراسات حالة','research.index'=>'الأبحاث','glossary.index'=>'القاموس'] as $route=>$label)<a href="{{ route($route) }}">{{ $label }}</a>@endforeach</div><div class="atlas-grid atlas-articles">@foreach($articles as $article)<a class="atlas-card" href="{{ route('articles.show',$article) }}" data-tone="{{ $loop->first ? 'pricing' : 'marketing' }}"><span class="atlas-art">@include('partials.atlas-icon',['icon'=>$loop->first?'chart-no-axes-combined':'newspaper'])</span><small>{{ $article->eyebrow }} · {{ $article->reading_minutes }} دقائق</small><h3>{{ $article->title }}</h3><p>{{ $article->excerpt }}</p></a>@endforeach</div></section>
<section class="atlas-weekly" id="atlas-weekly"><div class="atlas-weekly-art">@include('partials.atlas-icon',['icon'=>'mail'])</div><div><span>أثر الأسبوعي</span><h2>خطوة واحدة. كل أسبوع.</h2><p>مهمة وأداة وقراءة مفيدة، بحسب اهتمامات مشروعك.</p><a class="btn btn-secondary" href="{{ route('weekly.show') }}">اختر اهتماماتك وشاهد الرسائل</a></div><div class="atlas-weekly-sample"><small>مثال من النشرة</small><h3>كم طلبًا تحتاج لتغطية مصاريف متجرك؟</h3><a href="{{ route('tools.calculator','monthly-break-even') }}">حاسبة التعادل الشهري</a></div></section>
</div>
@endsection
@push('scripts')
<script nonce="{{ $cspNonce }}" src="{{ asset('js/athar-atlas.js') }}?v={{ filemtime(public_path('js/athar-atlas.js')) }}" defer></script>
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

