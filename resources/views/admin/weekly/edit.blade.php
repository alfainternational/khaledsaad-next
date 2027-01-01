@extends('layouts.platform')
@section('title', 'رسالة أسبوعية — الإدارة — أثر')
@section('noindex', '1')
@section('content')
<section class="app-hero"><div class="shell"><x-athar.kicker>أثر الأسبوعي</x-athar.kicker><h1>{{ $package->exists ? $package->title : 'رسالة جديدة' }}</h1>@include('admin.partials.nav')</div></section>
<section class="section-tight"><div class="shell"><x-athar.flash />
<form class="card stack" style="gap:14px" method="post" action="{{ $package->exists ? route('admin.weekly.update', $package) : route('admin.weekly.store') }}">@csrf @if($package->exists)@method('PUT')@endif
    @if($errors->any())<x-athar.alert type="error">{{ $errors->first() }}</x-athar.alert>@endif
    @foreach(['subject' => 'عنوان البريد', 'title' => 'العنوان داخل الرسالة', 'button' => 'نص الزر'] as $key => $label)<div class="field"><label for="w-{{ $key }}">{{ $label }}</label><input class="input" id="w-{{ $key }}" name="{{ $key }}" required maxlength="{{ $key === 'button' ? 40 : 120 }}" value="{{ old($key, $package->{$key}) }}"></div>@endforeach
    <div class="field"><label for="w-task">المهمة</label><textarea class="input" id="w-task" name="task" rows="4" required maxlength="600">{{ old('task', $package->task) }}</textarea></div>
    <div class="field"><label for="w-topic">الموضوع</label><select id="w-topic" name="topic">@foreach($topics as $key => $title)<option value="{{ $key }}" @selected(old('topic', $package->topic) === $key)>{{ $title }}</option>@endforeach</select></div>
    <div class="field"><label for="w-item">الأداة</label><select id="w-item" name="item">@foreach(array_filter($items, fn ($i) => $i['inside']) as $ref => $item)<option value="{{ $ref }}" @selected(old('item', $package->item) === $ref)>{{ $item['title'] }}</option>@endforeach</select></div>
    <div class="field"><label for="w-reading">للقراءة (اختياري)</label><select id="w-reading" name="reading"><option value="">بلا</option>@foreach(array_filter($items, fn ($i) => ! $i['inside'] && ! str_starts_with($i['ref'], 'store:')) as $ref => $item)<option value="{{ $ref }}" @selected(old('reading', $package->reading) === $ref)>{{ $item['type'] }}: {{ $item['title'] }}</option>@endforeach</select></div>
    <div class="field"><label for="w-position">الترتيب</label><input class="input" id="w-position" type="number" min="1" max="999" name="position" required value="{{ old('position', $package->position) }}"></div>
    <label><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $package->is_published))> منشورة</label>
    <div class="btn-row"><button class="btn btn-primary" type="submit">احفظ</button><a class="btn btn-text" href="{{ route('admin.weekly.index') }}">رجوع</a></div>
</form></div></section>
@endsection
