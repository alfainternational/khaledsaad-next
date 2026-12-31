<section class="gmap" id="map" aria-label="خريطة النمو" data-marks="{{ json_encode($marks) }}" @if($viewer->isMember()) data-save="{{ route('map.mark') }}" data-token="{{ csrf_token() }}" @endif data-search="{{ route('search') }}">
    <script type="application/json" id="gmap-data" nonce="{{ $cspNonce }}">{!! json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <div class="gmap-stage">
        <header class="gmap-head">
            <div><p class="tagline" lang="en" dir="ltr">ATHAR · GROWTH MAP</p><h1>مشروعك، خطوة بخطوة.</h1><p>أدوات وخدمات ومعرفة عملية تساعدك على بناء مشروعك وتسويقه وتطويره.</p></div>
            <div class="gmap-progress" hidden><svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="20"/><circle data-ring cx="24" cy="24" r="20" stroke-dasharray="0 126"/></svg><div><b dir="ltr"><span data-done>0</span> / {{ collect($map)->sum(fn ($path) => count($path['goals'])) }}</b><small>هدفاً منجزاً</small></div></div>
        </header>
        <div class="gmap-wheel">
            <svg viewBox="0 0 1280 600" aria-hidden="true" focusable="false"><defs><pattern id="gmap-dots" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r=".7" fill="currentColor" opacity=".25"/></pattern></defs><ellipse cx="640" cy="258" rx="410" ry="249" fill="url(#gmap-dots)" opacity=".65"/><g class="gmap-rings"><ellipse cx="640" cy="258" rx="132" ry="115" stroke-dasharray="2 5"/><ellipse cx="640" cy="258" rx="216" ry="179"/><ellipse cx="640" cy="258" rx="295" ry="224" stroke-dasharray="2 7"/><path d="M640 35V485M347 258H933" stroke-dasharray="2 7"/></g><g data-lines></g></svg>
            <p class="gmap-hint"><span lang="en">GROWTH ATLAS</span>خمسة مسارات · {{ collect($map)->sum(fn ($path) => count($path['goals'])) }} هدفاً عملياً</p>
            <button class="gmap-center" type="button" data-center aria-label="مشروعي: اعرف نقطة بدايتك"><svg viewBox="0 0 32 32" fill="none" stroke-width="1.5" aria-hidden="true"><path d="M16 29V7M16 15C8 15 6 10 6 5c7 0 10 4 10 10ZM16 21c8 0 10-5 10-10-7 0-10 4-10 10Z" stroke-linejoin="round"/></svg><b>مشروعي</b><small>ابدأ من هنا</small></button>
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
        <div class="gmap-legend"><div>@foreach(['pricing' => 'التسعير', 'marketing' => 'التسويق', 'customer' => 'العملاء', 'operations' => 'التشغيل', 'learning' => 'التعلّم'] as $key => $label)<span style="--c:var(--map-{{ $key }})">{{ $label }}</span>@endforeach</div><button type="button" data-find hidden>ابحث في الخريطة</button><a href="{{ route('weekly.show') }}"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.6" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/></svg>مهمة واحدة لمشروعك كل أسبوع ←</a></div>
    </div>
    <aside class="gmap-panel" role="dialog" aria-modal="true" aria-label="تفاصيل الاختيار" tabindex="-1" hidden></aside>
    <dialog class="gmap-find" aria-label="ابحث في الخريطة"><form method="get" action="{{ route('search') }}" role="search"><input class="input" name="q" autocomplete="off" placeholder="خصم، إعلان، سعر…" aria-label="ابحث عن أداة أو هدف"><button class="gmap-btn" type="button" data-close>إغلاق</button></form><div data-results></div><p class="small muted">زر الإدخال يبحث في الموقع كله.</p></dialog>
</section>
@push('scripts')<script nonce="{{ $cspNonce }}" src="{{ asset('js/growth-map.js') }}?v={{ filemtime(public_path('js/growth-map.js')) }}" defer></script>@endpush
