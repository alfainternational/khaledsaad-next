@extends('layouts.platform')
@section('title', __('متجر الخدمات والحزم — أثر'))
@section('description', __('خدمات مكتوبة لمشروعك بسعر وموعد معلنين، وحزم ملفات جاهزة للتنزيل تشتريها مرة واحدة.'))
@section('canonical', route('store.index'))
@if($products->isEmpty())@section('noindex', '1')@endif
@section('content')
<x-athar.schema :data="['@type' => 'CollectionPage', 'name' => __('متجر الخدمات والحزم'), 'url' => route('store.index'), 'inLanguage' => app()->getLocale(), 'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => $products->count(), 'itemListElement' => $products->values()->map(fn ($p, $k) => ['@type' => 'ListItem', 'position' => $k + 1, 'name' => $p->text('title'), 'url' => route('store.show', $p)])->all()]]" />
<section class="page-hero"><div class="shell"><x-athar.breadcrumbs :items="[[__('المتجر'), null]]" /><span class="kicker">{{ __('المتجر') }}</span><h1>{{ __('هل تبيع منتجاتك بالسعر الصحيح؟') }}</h1><p>{{ __('اعرف أين يضيع ربحك، وما الذي يعطّل الشراء في متجرك.') }} {{ __('سعر واضح قبل الدفع، بلا اشتراك، وكل ما تشتريه يبقى في حسابك.') }}</p></div></section>
<section class="section-tight"><div class="shell">
<x-athar.flash />
@foreach(['service' => [__('خدمات ننفذها لك'), __('تجيب عن أسئلة قصيرة، وتستلم ملفاً مكتوباً لمشروعك.')], 'pack' => [__('حزم جاهزة للتنزيل'), __('ملفات تعدّلها وتستخدمها بنفسك.')]] as $type => [$heading, $intro])
@continue($products->where('type', $type)->isEmpty())
<h2>{{ $heading }}</h2><p class="muted">{{ $intro }}</p>
<div class="home-grid is-3 store-group">@foreach($products->where('type', $type) as $product)<x-athar.offer-tile :product="$product" />@endforeach</div>
@endforeach
@if($products->isEmpty())<div class="card"><h2>{{ __('لا يوجد ما يُعرض الآن') }}</h2><p>{{ __('القوالب المجانية متاحة للتنزيل بلا حساب.') }}</p><a class="btn btn-secondary" href="{{ route('resources') }}">{{ __('تصفّح القوالب المجانية') }}</a></div>@endif
</div></section>
@endsection
