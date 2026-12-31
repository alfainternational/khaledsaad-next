@php($totals = collect($map)->flatMap(fn ($path) => collect($path['goals'])->flatMap(fn ($goal) => $goal['items']))->unique('ref'))
<section class="gmap" id="map" aria-label="خريطة النمو" data-marks="{{ json_encode($marks) }}" @if($viewer->isMember()) data-save="{{ route('map.mark') }}" data-token="{{ csrf_token() }}" @endif data-search="{{ route('search') }}">
    <script type="application/json" id="gmap-data" nonce="{{ $cspNonce }}">{!! json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <div class="gmap-stage">
        <div class="gmap-bar">
            <nav class="gmap-crumbs" aria-label="مكانك في الخريطة"></nav>
            <div class="gmap-progress" hidden><span>أنجزت <b data-done>0</b> من {{ $totals->where('type', '!=', 'مدفوع')->count() }} أداة ومادة</span><i><u></u></i></div>
            <a class="gmap-btn" href="{{ route('weekly.show') }}">أثر الأسبوعي</a>
            <button class="gmap-btn" type="button" data-find hidden>ابحث <kbd>F</kbd></button>
        </div>
        <header class="gmap-head">
            <h1 data-title>أين يحتاج مشروعك إلى أثر؟</h1>
            <p data-description>اختر ما يشغلك، وجرّب أداة تحلّه هنا مباشرة، ثم علّم ما أنجزته. بلا تسجيل.</p>
            <a class="gmap-help" href="{{ route('assess.start') }}">لا تعرف من أين تبدأ؟ شخّص مشروعك</a>
        </header>
        <div class="gmap-tabs" role="group" aria-label="المسارات" hidden></div>
        <div class="gmap-goals" role="group" aria-label="أهداف المسار" hidden></div>
        <div class="gmap-wheel" hidden><svg viewBox="0 0 1200 560" preserveAspectRatio="xMidYMin meet" aria-hidden="true" focusable="false"></svg>
            <button class="gmap-btn gmap-turn is-prev" type="button" data-turn="-1" aria-label="المسار السابق">→</button><button class="gmap-btn gmap-turn is-next" type="button" data-turn="1" aria-label="المسار التالي">←</button>
        </div>
        <div class="gmap-list">
            @foreach($map as $path)
            <section class="gmap-card" data-path="{{ $path['key'] }}"><h2>{{ $path['title'] }}</h2><p>{{ $path['description'] }}</p>
                @foreach($path['goals'] as $goal)
                <details data-goal="{{ $goal['key'] }}"><summary><span>{{ $goal['title'] }}<small>{{ $goal['question'] }}</small></span><em>{{ count($goal['items']) }}</em></summary><ul>@foreach($goal['items'] as $item)<li><a href="{{ $item['url'] }}">{{ $item['title'] }}</a> <small>{{ $item['type'] }}</small></li>@endforeach</ul></details>
                @endforeach
            </section>
            @endforeach
        </div>
        <p class="gmap-totals"><span class="is-tools"><b>{{ $totals->where('type', 'أداة')->count() }}</b> أداة تعمل هنا</span><span class="is-reads"><b>{{ $totals->whereNotIn('type', ['أداة', 'مدفوع'])->count() }}</b> مقالاً ودرساً وصفحة</span><span><b>{{ collect($map)->sum(fn ($path) => count($path['goals'])) }}</b> هدفاً صغيراً</span></p>
    </div>
    <aside class="gmap-panel" aria-label="تفاصيل الاختيار" tabindex="-1" hidden></aside>
    <dialog class="gmap-find" aria-label="ابحث في الخريطة"><form method="get" action="{{ route('search') }}" role="search"><input class="input" name="q" autocomplete="off" placeholder="خصم، إعلان، سعر…" aria-label="ابحث عن أداة أو هدف"><button class="gmap-btn" type="button" data-close>إغلاق</button></form><div data-results></div><p class="small muted">زر الإدخال يبحث في الموقع كله.</p></dialog>
</section>
@push('scripts')<script nonce="{{ $cspNonce }}" src="{{ asset('js/growth-map.js') }}?v={{ filemtime(public_path('js/growth-map.js')) }}" defer></script>@endpush
