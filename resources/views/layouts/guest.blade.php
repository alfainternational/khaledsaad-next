@extends('layouts.platform', ['compactLayout' => true])
@php($authTitle = match(true) {
    request()->routeIs('register') => __('أنشئ حسابك في أثر'),
    request()->routeIs('password.request') => __('استعادة كلمة المرور'),
    request()->routeIs('password.reset') => __('اختر كلمة مرور جديدة'),
    request()->routeIs('verification.notice') => __('تأكيد بريدك الإلكتروني'),
    request()->routeIs('password.confirm') => __('أكد كلمة المرور'),
    default => __('دخول إلى أثر'),
})
@section('title', $authTitle.' — '.__('أثر'))
@section('description', __('حسابك في أثر لحفظ أصول مشروعك ومتابعة دروسك ونتائج تطبيقك.'))
@section('noindex', '1')
@section('content')
<section class="auth-section" data-auth-layout><div class="auth-card card">
<span class="kicker">{{ __('تعلّم. طبّق. قِس الأثر.') }}</span><h1>{{ $authTitle }}</h1>
<p class="muted">{{ __('احفظ أصولك، تابع تقدمك، وارجع إلى مشروعك من حيث توقفت.') }}</p>
{{ $slot }}
@if(request()->routeIs('login'))<p class="auth-switch">{{ __('تبدأ رحلتك هنا؟') }} <a class="text-link" href="{{ route('register') }}">{{ __('أنشئ حسابًا مجانيًا') }}</a></p>@endif
<p class="small muted auth-legal">{{ __('باستخدام أثر، اطّلع على') }} <a href="{{ route('terms') }}">{{ __('شروط الاستخدام') }}</a> {{ __('و') }}<a href="{{ route('privacy') }}">{{ __('سياسة الخصوصية') }}</a>.</p>
</div></section>
@endsection
