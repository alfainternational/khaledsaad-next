@extends('layouts.platform')
@section('title', $product->text('title').' — '.__('متجر أثر'))
@section('description', $product->text('summary'))
@section('og_type', 'product')
@section('canonical', route('store.show', $product))
@section('content')
<x-athar.schema :data="['@type' => $product->isService() ? 'Service' : 'Product', 'name' => $product->text('title'), 'description' => $product->text('summary'), 'url' => route('store.show', $product), 'brand' => ['@type' => 'Brand', 'name' => __('أثر')], 'offers' => ['@type' => 'Offer', 'price' => number_format($product->amountDue() / 100, 2, '.', ''), 'priceCurrency' => $product->currency, ...($product->onSale() ? ['priceValidUntil' => \App\Support\Sale::endsAt()->toDateString()] : []), 'availability' => ($free || $paymentsEnabled) && $hasCapacity ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => route('store.show', $product)]]" />
<section class="page-hero"><div class="shell"><x-athar.breadcrumbs :items="[[__('المتجر'), route('store.index')], [$product->text('title'), null]]" /><h1>{{ $product->text('title') }}</h1><p>{{ $product->text('summary') }}</p></div></section>
<section class="section-tight"><div class="shell">
<x-athar.flash />
<div class="store-layout">
    <article class="article-body">
        @if($product->text('includes'))<h2>{{ $product->isService() ? __('ما الذي ستستلمه') : __('ماذا تحوي الحزمة') }}</h2><ul>@foreach($product->text('includes') as $line)<li>{{ $line }}</li>@endforeach</ul>@endif
        @if($product->slug === 'pricing-profit-kit')<div id="sample">@include('partials.store-sample-pricing')</div>@endif
        @include('partials.store-sample')
        @if($product->isService() && $product->text('questions'))<h2 id="questions">{{ __('الأسئلة التي ستجيب عنها') }}</h2><p>{{ __('هذه كل الأسئلة. تجيب عنها أولاً، ثم تدفع.') }}</p><ol>@foreach($product->text('questions') as $question)<li>{{ $question }}</li>@endforeach</ol>@endif
        {!! \App\Support\Markdown::toHtml($product->text('description'), literalLevels: true) !!}
    </article>
    <aside class="card store-buy" aria-label="{{ __('الشراء') }}">
        <x-athar.price :product="$product" />
        <p class="small muted">{{ __('دفعة واحدة، بلا اشتراك.') }}</p>
        @if($product->isService())<p><strong>{{ __('التسليم خلال') }} {{ $product->delivery_days }} {{ __('أيام عمل') }}</strong><br><span class="small muted">{{ __('تُحسب من يوم الدفع.') }}</span></p>@endif
        @if($owned)
            <a class="btn btn-primary" href="{{ route('app.purchases.index') }}">{{ $product->isService() ? __('تابع طلبك') : __('نزّل ملفاتك') }}</a>
            <p class="small muted">{{ $product->isService() ? __('لديك طلب مفتوح لهذه الخدمة.') : __('هذه الحزمة ضمن مشترياتك.') }}</p>
        @elseif(! $hasCapacity)
            <p>{{ __('اكتمل عدد الطلبات التي نستطيع تنفيذها الآن. عُد بعد أيام.') }}</p>
        @elseif($free || $paymentsEnabled)
            @if($product->sampleHtml() || $product->slug === 'pricing-profit-kit')<a class="btn btn-secondary" href="#sample">{{ __('شاهد النموذج أولاً') }}</a>@endif
            <a class="btn btn-primary" href="{{ route('app.store.checkout', $product) }}">{{ $product->isService() ? __('أجب عن الأسئلة ثم ادفع') : __('اشترِ الحزمة') }}</a>
            @guest<p class="small muted">{{ __('ستسجّل الدخول أولاً، ليبقى ما تشتريه محفوظاً في حسابك.') }}</p>@endguest
        @else
            <a class="btn btn-primary" href="{{ route('contact', ['product' => $product->slug]) }}">{{ $product->isService() ? __('اطلب الخدمة') : __('اطلب الحزمة') }}</a>
            <p class="small muted">{{ __('الدفع الإلكتروني لم يُفعّل بعد. أرسل طلبك دون دفع، وهو لا يلزمك بشيء، وسنرد على بريدك بالخطوة التالية.') }}</p>
        @endif
        @if(! $free)<p class="small muted"><a href="{{ route('terms') }}#store-refunds">{{ __('اقرأ سياسة الاسترداد') }}</a></p>@endif
        @if($product->files->isNotEmpty())<h2 class="card-title">{{ __('الملفات') }}</h2>
        <ul class="list">@foreach($product->files as $file)<li><span dir="auto">{{ $file->name }}</span><span class="muted small">{{ $file->extension() }} · {{ $file->humanSize() }}</span></li>@endforeach</ul>@endif
    </aside>
</div></div></section>
@endsection
