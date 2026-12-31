@extends('layouts.platform')
@section('title', 'أثر الأسبوعي — الإدارة — أثر')
@section('noindex', '1')
@section('content')
<section class="app-hero"><div class="shell">
    <x-athar.kicker>الإدارة · المحتوى</x-athar.kicker><h1>أثر الأسبوعي</h1>
    <p class="muted small">{{ $active }} مشترك مؤكّد · {{ $waiting }} لم يؤكّد بعد · الإرسال {{ $enabled ? 'مفعّل' : 'متوقف' }}</p>
    @include('admin.partials.nav')
</div></section>
<section class="section-tight"><div class="shell stack" style="gap:16px">
    <x-athar.flash />
    @unless($enabled)<x-athar.alert type="warning">الإرسال متوقف. لن تخرج أي رسالة أسبوعية قبل تفعيله من إعدادات الخادم.</x-athar.alert>@endunless
    <div class="btn-row"><x-athar.button href="{{ route('admin.weekly.create') }}">رسالة جديدة</x-athar.button><x-athar.button variant="secondary" href="{{ route('weekly.show') }}">صفحة الاشتراك</x-athar.button></div>
    <div class="card" style="padding:0"><x-athar.table caption="رسائل أثر الأسبوعي" class="admin-table"><thead><tr><th>الترتيب</th><th>عنوان البريد</th><th>الموضوع</th><th>الأداة</th><th>الحالة</th><th>أُرسلت</th></tr></thead><tbody>
        @foreach($packages as $package)<tr><td>{{ $package->position }}</td><td><a href="{{ route('admin.weekly.edit', $package) }}">{{ $package->subject }}</a></td><td>{{ \App\Domain\Growth\Services\GrowthMap::titles()[$package->topic] ?? $package->topic }}</td><td>{{ $items[$package->item]['title'] ?? 'الأداة غير منشورة، فلن تُرسل' }}</td><td>{{ $package->is_published ? 'منشورة' : 'مسودة' }}</td><td>{{ $sent[$package->id] ?? 0 }}</td></tr>@endforeach
    </tbody></x-athar.table></div>
</div></section>
@endsection
