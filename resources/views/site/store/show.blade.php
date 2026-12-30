@extends('layouts.platform')
@section('title', $product->title.' — متجر أثر')
@section('description', $product->summary)
@section('og_type', 'product')
@section('canonical', route('store.show', $product))
@section('content')
<x-athar.schema :data="['@type' => $product->isService() ? 'Service' : 'Product', 'name' => $product->title, 'description' => $product->summary, 'url' => route('store.show', $product), 'brand' => ['@type' => 'Brand', 'name' => 'أثر'], 'offers' => ['@type' => 'Offer', 'price' => number_format($product->price / 100, 2, '.', ''), 'priceCurrency' => $product->currency, 'availability' => $paymentsEnabled && $hasCapacity ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => route('store.show', $product)]]" />
<section class="page-hero"><div class="shell"><x-athar.breadcrumbs :items="[['المتجر', route('store.index')], [$product->title, null]]" /><h1>{{ $product->title }}</h1><p>{{ $product->summary }}</p></div></section>
<section class="section-tight"><div class="shell">
<x-athar.flash />
<div class="store-layout">
    <article class="article-body">
        @if($product->includes)<h2>{{ $product->isService() ? 'ما الذي ستستلمه' : 'ماذا تحوي الحزمة' }}</h2><ul>@foreach($product->includes as $line)<li>{{ $line }}</li>@endforeach</ul>@endif
        {!! \App\Support\Markdown::toHtml($product->description, literalLevels: true) !!}
    </article>
    <aside class="card store-buy" aria-label="الشراء">
        <p class="price">{{ $product->priceLabel() }}</p>
        <p class="small muted">دفعة واحدة، بلا اشتراك.</p>
        @if($product->isService())<p><strong>التسليم خلال {{ $product->delivery_days }} أيام عمل</strong><br><span class="small muted">تُحسب بعد أن تجيب عن أسئلة قصيرة.</span></p>@endif
        @if($owned)
            <a class="btn btn-primary" href="{{ route('app.purchases.index') }}">{{ $product->isService() ? 'تابع طلبك' : 'نزّل ملفاتك' }}</a>
            <p class="small muted">{{ $product->isService() ? 'لديك طلب مفتوح لهذه الخدمة.' : 'هذه الحزمة ضمن مشترياتك.' }}</p>
        @elseif(! $hasCapacity)
            <p>اكتمل عدد الطلبات التي نستطيع تنفيذها الآن. عُد بعد أيام.</p>
        @elseif($paymentsEnabled)
            <a class="btn btn-primary" href="{{ route('app.store.checkout', $product) }}">{{ $product->isService() ? 'اطلب الخدمة' : 'اشترِ الحزمة' }}</a>
            @guest<p class="small muted">ستسجّل الدخول أولاً، ليبقى ما تشتريه محفوظاً في حسابك.</p>@endguest
        @else
            <a class="btn btn-primary" href="{{ route('contact', ['product' => $product->slug]) }}">{{ $product->isService() ? 'اطلب الخدمة' : 'اطلب الحزمة' }}</a>
            <p class="small muted">نؤكد التفاصيل بالبريد أولاً، ثم نرسل طلب الدفع.</p>
        @endif
        <p class="small muted"><a href="{{ route('terms') }}#store-refunds">سياسة الاسترداد</a></p>
        @if($product->files->isNotEmpty())<h2 class="card-title">الملفات</h2>
        <ul class="list">@foreach($product->files as $file)<li><span dir="auto">{{ $file->name }}</span><span class="muted small">{{ $file->extension() }} · {{ $file->humanSize() }}</span></li>@endforeach</ul>@endif
    </aside>
</div></div></section>
@endsection
