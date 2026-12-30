@extends('layouts.platform')
@section('title', $product->title.' — متجر أثر')
@section('description', $product->summary)
@section('og_type', 'product')
@section('canonical', route('store.show', $product))
@section('content')
<x-athar.schema :data="['@type' => 'Product', 'name' => $product->title, 'description' => $product->summary, 'url' => route('store.show', $product), 'brand' => ['@type' => 'Brand', 'name' => 'أثر'], 'offers' => ['@type' => 'Offer', 'price' => number_format($product->price / 100, 2, '.', ''), 'priceCurrency' => $product->currency, 'availability' => $paymentsEnabled ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => route('store.show', $product)]]" />
<section class="page-hero"><div class="shell"><x-athar.breadcrumbs :items="[['المتجر', route('store.index')], [$product->title, null]]" /><h1>{{ $product->title }}</h1><p>{{ $product->summary }}</p></div></section>
<section class="section-tight"><div class="shell">
<x-athar.flash />
<div class="store-layout">
    <article class="article-body">
        @if($product->includes)<h2>ماذا تحوي الحزمة</h2><ul>@foreach($product->includes as $line)<li>{{ $line }}</li>@endforeach</ul>@endif
        {!! \App\Support\Markdown::toHtml($product->description, literalLevels: true) !!}
    </article>
    <aside class="card store-buy" aria-label="شراء الحزمة">
        <p class="price">{{ $product->priceLabel() }}</p>
        <p class="small muted">دفعة واحدة، بلا اشتراك.</p>
        @if($owned)
            <a class="btn btn-primary" href="{{ route('app.purchases.index') }}">نزّل ملفاتك</a>
            <p class="small muted">هذه الحزمة ضمن مشترياتك.</p>
        @elseif($paymentsEnabled)
            <a class="btn btn-primary" href="{{ route('app.store.checkout', $product) }}">اشترِ الحزمة</a>
            @guest<p class="small muted">ستسجّل الدخول أولاً، لتبقى الملفات محفوظة في حسابك.</p>@endguest
        @else
            <p class="small">الشراء غير متاح حالياً.</p>
            <a class="btn btn-secondary" href="{{ route('contact') }}">تواصل معنا</a>
        @endif
        <h2 class="card-title">الملفات</h2>
        <ul class="list">@foreach($product->files as $file)<li><span dir="auto">{{ $file->name }}</span><span class="muted small">{{ $file->extension() }} · {{ $file->humanSize() }}</span></li>@endforeach</ul>
    </aside>
</div></div></section>
@endsection
