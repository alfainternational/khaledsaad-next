@extends('layouts.platform')
@section('title', 'متجر الحزم الرقمية — أثر')
@section('description', 'حزم محتوى رقمية جاهزة للتنزيل: ملفات تسويقية تشتريها مرة واحدة وتستخدمها في مشروعك.')
@section('canonical', route('store.index'))
@if($products->isEmpty())@section('noindex', '1')@endif
@section('content')
<x-athar.schema :data="['@type' => 'CollectionPage', 'name' => 'متجر الحزم الرقمية', 'url' => route('store.index'), 'inLanguage' => 'ar', 'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => $products->count(), 'itemListElement' => $products->values()->map(fn ($p, $k) => ['@type' => 'ListItem', 'position' => $k + 1, 'name' => $p->title, 'url' => route('store.show', $p)])->all()]]" />
<section class="page-hero"><div class="shell"><x-athar.breadcrumbs :items="[['المتجر', null]]" /><span class="kicker">المتجر</span><h1>حزم جاهزة تبدأ بها العمل اليوم</h1><p>تشتري الحزمة مرة واحدة، وتبقى ملفاتها في حسابك.</p></div></section>
<section class="section-tight"><div class="shell">
<x-athar.flash />
<div class="grid grid-3">@forelse($products as $product)
<article class="card content-card">
    <h2><a href="{{ route('store.show', $product) }}">{{ $product->title }}</a></h2>
    <p>{{ $product->summary }}</p>
    <div class="card-meta"><strong>{{ $product->priceLabel() }}</strong><span>عدد الملفات: {{ $product->files_count }}</span></div>
    <div class="actions"><a class="text-link" href="{{ route('store.show', $product) }}">محتويات الحزمة ←</a></div>
</article>
@empty
<div class="card"><h2>لا توجد حزم معروضة الآن</h2><p>القوالب المجانية متاحة للتنزيل بلا حساب.</p><a class="btn btn-secondary" href="{{ route('resources') }}">تصفّح القوالب المجانية</a></div>
@endforelse</div>
</div></section>
@endsection
