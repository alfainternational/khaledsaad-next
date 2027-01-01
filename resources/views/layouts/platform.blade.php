@php($en = \App\Support\SiteLocale::isEnglish())
@php($translated = \App\Support\SiteLocale::hasEnglish(request()->route()?->getName()))
<!doctype html>
<html lang="{{ $en ? 'en' : 'ar' }}" dir="{{ $en ? 'ltr' : 'rtl' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F7F5EF" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#172022" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#F7F5EF" data-theme-color>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __(config('platform.name')).' — '.__(config('platform.tagline')))</title>
    <meta name="description" content="@yield('description', __('أثر: تعلّم التسويق والذكاء الاصطناعي بالممارسة. كل درس ينتهي بأصل لمشروعك أنت، وكل أصل يُقاس في الواقع.'))">
    <meta property="og:locale" content="{{ $en ? 'en_US' : 'ar_AR' }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="{{ __('أثر') }}">
    <meta property="og:title" content="@yield('title', __(config('platform.name')).' — '.__(config('platform.tagline')))">
    <meta property="og:description" content="@yield('description', __('أثر: تعلّم التسويق والذكاء الاصطناعي بالممارسة. كل درس ينتهي بأصل لمشروعك أنت، وكل أصل يُقاس في الواقع.'))">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:image" content="@yield('og_image', asset('images/og-default.png'))">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ __('أثر — تعلّم. طبّق. قِس الأثر.') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="@yield('og_image', asset('images/og-default.png'))">
    @if(View::hasSection('noindex'))<meta name="robots" content="noindex,follow">@endif
    <link rel="canonical" href="@yield('canonical', url()->current())">
    @if($translated && ! View::hasSection('noindex'))
    <link rel="alternate" hreflang="ar" href="{{ \App\Support\SiteLocale::url('ar', request()->getPathInfo()) }}">
    <link rel="alternate" hreflang="en" href="{{ \App\Support\SiteLocale::url('en', request()->getPathInfo()) }}">
    @else
    <link rel="alternate" hreflang="ar" href="@yield('canonical', url()->current())">
    @endif
    <link rel="alternate" type="application/rss+xml" title="أحدث محتوى أثر" href="{{ route('feed') }}">
    @stack('before-styles')
    <script nonce="{{ $cspNonce }}">(function(){var t;try{t=localStorage.getItem('athar-theme');if(localStorage.getItem('athar-depth')==='fast'){document.documentElement.classList.add('fast')}}catch(e){}if(t!=='dark'&&t!=='light'){t=window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}document.documentElement.setAttribute('data-theme',t);document.documentElement.classList.add('js');if(window.self!==window.top){document.documentElement.classList.add('embedded')}try{var z=Intl.DateTimeFormat().resolvedOptions().timeZone,m='athar-tz='+encodeURIComponent(z||'');if(z&&document.cookie.split('; ').indexOf(m)<0){document.cookie=m+';path=/;max-age=31536000;samesite=lax';window.atharZoneChanged=document.cookie.split('; ').indexOf(m)>=0}}catch(e){}})();</script>
    <link rel="preload" as="font" type="font/woff2" crossorigin href="/fonts/tajawal-400-normal.woff2">
    <link rel="stylesheet" href="{{ asset('css/platform.css') }}?v={{ filemtime(public_path('css/platform.css')) }}">
    @stack('structured-data')
    @stack('head')
</head>
<body class="@yield('body_class') {{ !empty($compactLayout) ? 'compact-layout' : '' }}">
<a class="skip-link" href="#main">{{ __('انتقل إلى المحتوى') }}</a>
@if($viewer->previewAs())
<div class="preview-banner">تعرض المنصة الآن كـ «{{ $viewer->previewLabel() }}» (معاينة إدارية). <form method="post" action="{{ route('admin.preview', ['as' => 'off']) }}">@csrf<button type="submit">إنهاء المعاينة</button></form></div>
@endif
@if($viewer->impersonating())
<div class="preview-banner" data-impersonation>تعرض المنصة الآن كالمستخدم «{{ $viewer->user()->name }}» — <form method="post" action="{{ route('admin.impersonation.stop') }}">@csrf<button type="submit">إنهاء</button></form></div>
@endif
@php($free = \App\Support\FreeMode::on())
@php($storeOpen = \App\Domain\Store\Models\StoreProduct::anyPublished())
@if(empty($compactLayout))@include('partials.sale-banner')@endif
<header class="site-header"><div class="shell nav-wrap">
    <a class="brand" href="{{ route('home') }}" aria-label="{{ __('أثر — الرئيسية') }}"><span class="brand-mark">أ</span><span>{{ __('أثر') }}</span></a>
    <nav id="main-nav" class="main-nav" aria-label="{{ __('التنقل الرئيسي') }}" @if(!empty($compactLayout)) hidden @endif>
        @if($en)
        <a href="{{ route('contact') }}" @if(request()->routeIs('contact')) aria-current="page" @endif>Contact</a>
        @else
        <a href="{{ route('home') }}#map" @if(request()->routeIs('home')) aria-current="page" @endif>خريطة النمو</a>
        <a href="{{ route('tools.index') }}" @if(request()->routeIs('tools.*')) aria-current="page" @endif>الأدوات</a>
        @if($storeOpen)<a href="{{ route('store.index') }}" @if(request()->routeIs('store.*', 'app.store.*')) aria-current="page" @endif>الخدمات والمتجر</a>@endif
        <a href="{{ route('academy.index') }}" @if(request()->routeIs('academy.*')) aria-current="page" @endif>الأكاديمية</a>
        <a href="{{ route('articles.index') }}" @if(request()->routeIs('articles.*')) aria-current="page" @endif>المجلة</a>
        <a href="{{ route('resources') }}" @if(request()->routeIs('resources*')) aria-current="page" @endif>الموارد</a>
        @endif
        @if($en)@if($storeOpen)<a href="{{ route('store.index') }}" @if(request()->routeIs('store.*', 'app.store.*')) aria-current="page" @endif>Store</a>@endif
        <a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif>About</a>@endif
        @if($viewer->isMember())<a class="btn btn-primary mobile-only" href="{{ route($en ? 'app.purchases.index' : 'dashboard') }}">{{ $en ? __('مشترياتي') : 'لوحتي' }}</a>@else<a class="btn btn-primary mobile-only" href="{{ $en ? route('store.index') : route('login') }}">{{ $en ? 'See services' : 'حسابي' }}</a>@endif
    </nav>
    <div class="nav-actions">
        <a class="lang-switch" href="{{ \App\Support\SiteLocale::switchUrl(request()) }}" lang="{{ $en ? 'ar' : 'en' }}" hreflang="{{ $en ? 'ar' : 'en' }}">{{ $en ? 'العربية' : 'English' }}</a>
        @if(! $en)<button class="icon-btn search-open" type="button" aria-label="بحث" aria-controls="search-layer" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></button>@endif
        <button class="icon-btn theme-toggle" type="button" aria-label="{{ __('تبديل الوضع الداكن') }}" aria-pressed="false"><svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg></button>
        @if($viewer->isMember())
            <a class="btn btn-secondary nav-cta" href="{{ route($en ? 'app.purchases.index' : 'dashboard') }}">{{ $en ? __('مشترياتي') : 'لوحتي' }}</a>
            <details class="account-menu"><summary aria-label="{{ __('قائمة الحساب') }}"><span class="initial" aria-hidden="true">{{ mb_substr($viewer->user()->name, 0, 1) }}</span><span class="name">{{ Str::limit($viewer->user()->name, 18) }} ▾</span></summary><div class="menu">
                @if($en)
                <a href="{{ route('app.purchases.index') }}">{{ __('مشترياتي') }}</a><a href="{{ route('profile.edit') }}">Account</a>
                @else
                @php($menuProject = \App\Domain\Workspace\Models\Project::query()->whereIn('workspace_id', $viewer->user()->workspaces()->pluck('workspaces.id'))->orderBy('id')->first())
                <a href="{{ route('dashboard') }}">لوحتي</a><a href="{{ route('app.progress') }}">تقدمي</a><a href="{{ route('app.outputs.index') }}">أصولي</a><a href="{{ route('app.watch') }}">مراقبة المنافسين</a><a href="{{ $menuProject ? route('app.projects.show', $menuProject) : route('dashboard').'#projects' }}">مشروعي</a><a href="{{ route('profile.edit') }}">الحساب</a>@if($storeOpen)<a href="{{ route('app.purchases.index') }}">{{ __('مشترياتي') }}</a>@endif<a href="{{ route('app.billing') }}">{{ __('الاشتراك والأرصدة') }}</a>
                @endif
                @if($viewer->isStaff())<a href="{{ route('admin.index') }}">غرفة التحكم</a>@endif
                <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('تسجيل الخروج') }}</button></form>
            </div></details>
        @else
            <a class="btn btn-primary nav-cta" href="{{ $en ? route('store.index') : route('assess.start') }}">{{ $en ? 'See services' : 'شخّص مشروعك' }}</a>
            @if(! $en)<a class="nav-account" href="{{ route('login') }}">حسابي</a>@endif
        @endif
        <button class="icon-btn nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="{{ __('القائمة') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
    </div>
</div></header>
@if(! $en)<div id="search-layer" class="search-layer" hidden><form action="{{ route('search') }}" role="search"><label class="sr-only" for="layer-q">ابحث في المنصة</label><input id="layer-q" class="input" name="q" placeholder="ابحث عن درس أو أداة أو مادة…"><button class="btn btn-primary" type="submit">بحث</button><button class="btn btn-secondary search-close" type="button">إغلاق</button></form></div>@endif
<script nonce="{{ $cspNonce }}">if(document.documentElement.classList.contains('embedded')){document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href]');if(a&&!a.target&&(a.origin!==location.origin||!/^\/(tools|qr|media)(\/|$)/.test(a.pathname)))a.target='_top'},true)}</script>
<main id="main">@yield('content')</main>
@if(!empty($compactLayout))
<footer class="auth-footer"><a href="{{ route('home') }}">{{ __('أثر · خالد سعد') }}</a><a href="{{ route('contact') }}">{{ __('تواصل معنا') }}</a><span>© {{ date('Y') }} {{ __('أثر') }}</span></footer>
@else
<footer class="site-footer"><div class="shell"><div class="footer-grid">
    <div><a class="brand brand-light" href="{{ route('home') }}"><span class="brand-mark">أ</span><span>{{ __('أثر') }}</span></a><p>{{ $en ? ($free ? 'Free written marketing and pricing work for small businesses and freelancers, with the delivery time stated up front.' : 'Written marketing and pricing work for small businesses and freelancers, with the price and delivery time stated up front.') : 'منصة عملية لبناء المشاريع والتسويق والذكاء الاصطناعي.' }}</p><p><strong>{{ __('تعلّم. طبّق. قِس الأثر.') }}</strong></p></div>
    @if($en)
    <div><h2>Services</h2>@if($storeOpen)<a href="{{ route('store.index') }}">Store</a>@endif<a href="{{ route('contact') }}">Contact</a><a href="{{ route('about') }}">About</a></div>
    <div><h2>In Arabic</h2><a href="{{ route('academy.index') }}">Academy</a><a href="{{ route('tools.index') }}">Tools</a><a href="{{ route('resources') }}">Free templates</a><a href="{{ route('articles.index') }}">Magazine</a></div>
    <div><h2>Policies</h2><a href="{{ route('terms') }}">Terms</a>@if(! $free)<a href="{{ route('terms') }}#store-refunds">Refunds</a>@endif<a href="{{ route('privacy') }}">Privacy</a></div>
    @else
    <div><h2>طوّر مشروعك</h2><a href="{{ route('tools.index') }}">الأدوات</a>@if($storeOpen)<a href="{{ route('store.index') }}">الخدمات والحزم</a>@endif<a href="{{ route('assess.start') }}">التشخيص</a><a href="{{ route('dashboard') }}">لوحة مشروعي</a><a href="{{ route('weekly.show') }}">أثر الأسبوعي</a></div>
    <div><h2>المعرفة</h2><a href="{{ route('academy.index') }}">الأكاديمية</a><a href="{{ route('resources') }}">الموارد والقوالب</a><a href="{{ route('articles.index') }}">المجلة</a><a href="{{ route('insights.index') }}">الرؤى العالمية</a><a href="{{ route('news.index') }}">الأخبار</a><a href="{{ route('case-studies.index') }}">دراسات الحالة</a><a href="{{ route('research.index') }}">الأبحاث</a><a href="{{ route('glossary.index') }}">القاموس</a></div>
    <div><h2>المنصة</h2><a href="{{ route('about') }}">عن أثر</a><a href="{{ route('pricing') }}">{{ $free ? 'مجاني بالكامل' : 'الخطط والأسعار' }}</a><a href="{{ route('contact') }}">تواصل معنا</a><a href="{{ route('privacy') }}">الخصوصية</a><a href="{{ route('terms') }}">الشروط</a><a href="{{ route('feed') }}">RSS</a><a href="{{ route('llms') }}">llms.txt</a></div>
    @endif
    <nav aria-label="{{ __('تابع أثر') }}"><h2>{{ __('تابع أثر') }}</h2>@foreach(config('platform.social') as $socialName => $socialUrl)<a href="{{ $socialUrl }}" rel="me noopener" target="_blank">{{ __($socialName) }}</a>@endforeach</nav>
</div>
@if(! $en)<div class="newsletter-wrap" id="newsletter">
<form class="newsletter" action="{{ route('newsletter.store') }}" method="post" data-newsletter>@csrf<label class="sr-only" for="footer-email">البريد الإلكتروني للنشرة</label><input id="footer-email" name="email" type="email" placeholder="بريدك لنشرة أسبوعية: فكرة، تطبيق، أداة" autocomplete="email" required><input class="sr-only" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true"><button class="btn btn-primary" type="submit">انضم</button></form>
<p class="newsletter-status" data-newsletter-status role="status" @if(! session('newsletter') && ! $errors->has('email')) hidden @endif>{{ session('newsletter') ?: $errors->first('email') }}</p>
<p class="small" style="margin:6px 0 0"><a href="{{ route('weekly.show') }}">اختر مواضيعك وشاهد الرسائل قبل الاشتراك</a></p>
</div>@endif
<x-athar.currency-picker />
<div class="footer-bottom"><span>© {{ date('Y') }} {{ __('أثر — خالد سعد') }}</span><span>{{ $en ? ($free ? 'Everything here is free right now.' : 'Prices are set in US dollars.') : 'محتوى عربي أصيل ومصادر عالمية مُراجعة.' }}</span></div></div></footer>
@endif
<script nonce="{{ $cspNonce }}">
(function(){
  var d=document,root=d.documentElement;
  // Prices on this page were rendered before the visitor's country was known: show them again in their currency.
  if(window.atharZoneChanged&&d.querySelector('[data-local-price]')&&!d.querySelector('.alert')){location.reload();return}
  var t=d.querySelector('.nav-toggle'),n=d.querySelector('#main-nav');
  t&&t.addEventListener('click',function(){var o=t.getAttribute('aria-expanded')==='true';t.setAttribute('aria-expanded',String(!o));n.classList.toggle('is-open',!o)});
  var th=d.querySelector('.theme-toggle');
  function cur(){var a=root.getAttribute('data-theme');if(a)return a;return window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}
  var systemTheme=window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)');
  var tc=d.querySelector('meta[data-theme-color]');
  function applyTheme(value){root.setAttribute('data-theme',value);if(th)th.setAttribute('aria-pressed',String(value==='dark'));if(tc)tc.setAttribute('content',value==='dark'?'#172022':'#F7F5EF')}
  function savedTheme(){try{return localStorage.getItem('athar-theme')}catch(e){return null}}
  if(th){applyTheme(cur());th.addEventListener('click',function(){var nx=cur()==='dark'?'light':'dark';applyTheme(nx);try{localStorage.setItem('athar-theme',nx)}catch(e){}})}
  if(systemTheme&&systemTheme.addEventListener)systemTheme.addEventListener('change',function(e){var saved=savedTheme();if(saved!=='dark'&&saved!=='light')applyTheme(e.matches?'dark':'light')});
  window.addEventListener('storage',function(e){if(e.key==='athar-theme')applyTheme(e.newValue==='dark'||e.newValue==='light'?e.newValue:systemTheme&&systemTheme.matches?'dark':'light')});
  var so=d.querySelector('.search-open'),sl=d.querySelector('#search-layer'),sc=d.querySelector('.search-close');
  function closeS(){sl.hidden=true;sl.classList.remove('is-open');so.setAttribute('aria-expanded','false')}
  so&&so.addEventListener('click',function(){sl.hidden=false;sl.classList.add('is-open');so.setAttribute('aria-expanded','true');sl.querySelector('input').focus()});
  sc&&sc.addEventListener('click',closeS);sl&&sl.addEventListener('click',function(e){if(e.target===sl)closeS()});
  d.addEventListener('keydown',function(e){if(e.key==='Escape'&&sl&&!sl.hidden)closeS()});
  var nl=d.querySelector('[data-newsletter]'),ns=d.querySelector('[data-newsletter-status]');
  var nlFallback=false;
  nl&&nl.addEventListener('submit',function(e){if(!window.fetch||nlFallback)return;e.preventDefault();var btn=nl.querySelector('button');btn.disabled=true;
    fetch(nl.action,{method:'POST',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body:new FormData(nl)}).then(function(r){return r.json().then(function(j){return {ok:r.ok,j:j}})}).then(function(x){ns.hidden=false;ns.textContent=x.ok?x.j.message:(x.j.message||(x.j.errors&&x.j.errors.email&&x.j.errors.email[0])||'تعذر الاشتراك الآن.');ns.classList.toggle('is-error',!x.ok);if(x.ok)nl.reset()}).catch(function(){nlFallback=true;nl.submit()}).finally(function(){btn.disabled=false})});
  d.addEventListener('click',function(e){d.querySelectorAll('details.account-menu[open]').forEach(function(m){if(!m.contains(e.target))m.removeAttribute('open')})});
  // One header menu at a time: opening the account menu closes the main nav (they overlap on narrow screens), and Escape closes both.
  function closeNav(){if(t&&n){t.setAttribute('aria-expanded','false');n.classList.remove('is-open')}}
  var am=d.querySelector('details.account-menu');
  am&&am.addEventListener('toggle',function(){if(am.open)closeNav()});
  d.addEventListener('keydown',function(e){if(e.key==='Escape'){closeNav();am&&am.removeAttribute('open')}});
  window.atharEvent=function(name,meta){try{var b=new Blob([JSON.stringify({event:name,meta:meta||{},_token:d.querySelector('meta[name=csrf-token]').content})],{type:'application/json'});if(navigator.sendBeacon){navigator.sendBeacon('{{ route('events.store') }}',b)}else{fetch('{{ route('events.store') }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':d.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({event:name,meta:meta||{}}),keepalive:true})}}catch(e){}};
})();
</script>
@stack('scripts')
</body></html>
