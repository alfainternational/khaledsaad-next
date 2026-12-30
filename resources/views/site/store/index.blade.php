@extends('layouts.platform')
@section('title', 'متجر الخدمات والحزم — أثر')
@section('description', 'خدمات مكتوبة لمشروعك بسعر وموعد معلنين، وحزم ملفات جاهزة للتنزيل تشتريها مرة واحدة.')
@section('canonical', route('store.index'))
@if($products->isEmpty())@section('noindex', '1')@endif
@section('content')
<x-athar.schema :data="['@type' => 'CollectionPage', 'name' => 'متجر الخدمات والحزم', 'url' => route('store.index'), 'inLanguage' => 'ar', 'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => $products->count(), 'itemListElement' => $products->values()->map(fn ($p, $k) => ['@type' => 'ListItem', 'position' => $k + 1, 'name' => $p->title, 'url' => route('store.show', $p)])->all()]]" />
<section class="page-hero"><div class="shell"><x-athar.breadcrumbs :items="[['المتجر', null]]" /><span class="kicker">المتجر</span><h1>أنجز العمل بنفسك، أو اتركه لنا</h1><p>سعر واضح قبل الدفع، بلا اشتراك، وكل ما تشتريه يبقى في حسابك.</p></div></section>
<section class="section-tight"><div class="shell">
<x-athar.flash />
@foreach(['service' => ['خدمات ننفذها لك', 'تجيب عن أسئلة قصيرة، وتستلم ملفاً مكتوباً لمشروعك.'], 'pack' => ['حزم جاهزة للتنزيل', 'ملفات تعدّلها وتستخدمها بنفسك.']] as $type => [$heading, $intro])
@continue($products->where('type', $type)->isEmpty())
<h2>{{ $heading }}</h2><p class="muted">{{ $intro }}</p>
<div class="grid grid-3 store-group">@foreach($products->where('type', $type) as $product)
<article class="card content-card">
    <h3><a href="{{ route('store.show', $product) }}">{{ $product->title }}</a></h3>
    <p>{{ $product->summary }}</p>
    <div class="card-meta"><strong>{{ $product->priceLabel() }}</strong><span>{{ $product->isService() ? 'خلال '.$product->delivery_days.' أيام عمل' : 'عدد الملفات: '.$product->files_count }}</span></div>
    <div class="actions"><a class="text-link" href="{{ route('store.show', $product) }}">التفاصيل ←</a></div>
</article>
@endforeach</div>
@endforeach
@if($products->isEmpty())<div class="card"><h2>لا يوجد ما يُعرض الآن</h2><p>القوالب المجانية متاحة للتنزيل بلا حساب.</p><a class="btn btn-secondary" href="{{ route('resources') }}">تصفّح القوالب المجانية</a></div>@endif
</div></section>
@endsection
