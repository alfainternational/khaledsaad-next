@extends('layouts.platform')
@section('title', __('حسابي — أثر'))
@section('noindex', '1')
@section('content')
<section class="app-hero"><div class="shell">
    <x-athar.breadcrumbs :items="[[__('لوحتي'), route('dashboard')], [__('الحساب'), null]]" />
    <h1>{{ __('الحساب') }}</h1>
    <p class="muted">{{ __('بيانات الدخول وكلمة المرور وحذف الحساب. مشروعك وأصولك في') }} <a class="text-link" href="{{ route('dashboard') }}">{{ __('لوحتي') }}</a>{{ __('، واشتراكك في') }} <a class="text-link" href="{{ route('app.billing') }}">{{ __('الاشتراك والأرصدة') }}</a>.</p>
</div></section>
<section class="section-tight"><div class="shell account-grid">
    <div class="card">@include('profile.partials.update-profile-information-form')</div>
    <div class="card">@include('profile.partials.update-password-form')</div>
    <div class="card danger-card">@include('profile.partials.delete-user-form')</div>
</div></section>
@endsection
@push('scripts')
<script nonce="{{ $cspNonce }}">document.querySelectorAll('[data-close-details]').forEach(function(b){b.addEventListener('click',function(){var d=b.closest('details');if(d){d.removeAttribute('open');var s=d.querySelector('summary');if(s)s.focus()}})});</script>
@endpush
