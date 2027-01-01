@extends('layouts.platform')
@section('title', 'Athar | Marketing and pricing help for small businesses')
@php($free = \App\Support\FreeMode::on())
@section('description', 'Sales page reviews, product pricing, 30-day marketing plans and task automation for small businesses. '.($free ? 'Free right now' : 'Fixed price').', stated delivery time, one revision included.')
@push('structured-data')
<script type="application/ld+json" nonce="{{ $cspNonce }}">{!! json_encode([['@'.'context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'Athar', 'url' => url('/'), 'logo' => asset('images/logo.png'), 'sameAs' => array_values(config('platform.social'))], ['@'.'context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'Athar', 'url' => url('/'), 'inLanguage' => 'en']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@section('content')
<section class="hero"><div class="shell hero-grid">
    <div>
        <x-athar.kicker>For small businesses and freelancers</x-athar.kicker>
        <h1>Know your price.<br><em>Fix your page.</em></h1>
        <p class="lead">Written marketing and pricing work for your business, in English or Arabic. {{ $free ? 'It is free right now, and you see the delivery time before you order.' : 'You see the price and the delivery time before you order.' }}</p>
        <div class="btn-row"><x-athar.button href="{{ route('store.index') }}">{{ $free ? 'See the free services' : 'See services and prices' }}</x-athar.button><x-athar.button variant="secondary" href="{{ route('contact') }}">Ask a question</x-athar.button></div>
    </div>
    <div class="try-box">
        <x-athar.kicker>A quick example</x-athar.kicker>
        <h2>A 20% discount can cost half your profit</h2>
        <p>You sell at $100 and it costs you $60, so you keep $40. Take 20% off and you sell at $80, so you keep $20.</p>
        <p style="margin:0">To earn the same total, you now need twice as many orders. Our pricing service runs this kind of calculation on your own products.</p>
    </div>
</div></section>

@if($products->isNotEmpty())
<section class="section section-soft" id="services"><div class="shell">
    <div class="section-heading split"><div><x-athar.kicker>Store</x-athar.kicker><h2>What we can do for you</h2></div><x-athar.button variant="text" href="{{ route('store.index') }}">All services and packs →</x-athar.button></div>
    <div class="grid grid-3">@foreach($products as $product)<x-athar.product-card :product="$product" />@endforeach</div>
</div></section>
@endif

<section class="section section-dark"><div class="shell">
    <div class="section-heading"><x-athar.kicker>How a service works</x-athar.kicker><h2>From order to delivery</h2></div>
    <ol class="steps"><li><b>1</b><h3>See an example</h3><p>Each service page shows a sample result{{ $free ? '' : ', the price' }} and the delivery time.</p></li><li><b>2</b><h3>{{ $free ? 'Answer and order' : 'Answer, then pay' }}</h3><p>Reply to a few short questions about your business. {{ $free ? 'There is nothing to pay.' : 'Payment is the last step.' }}</p></li><li><b>3</b><h3>We work</h3><p>The delivery time starts once we have your answers.</p></li><li><b>4</b><h3>Receive</h3><p>You get a document you can use straight away.</p></li><li><b>5</b><h3>Revise</h3><p>One round of revisions is included.</p></li></ol>
</div></section>

<section class="section"><div class="shell">
    <div class="section-heading"><x-athar.kicker>Before you order</x-athar.kicker><h2>What we promise, and what we do not</h2></div>
    <div class="grid grid-3">
        @if($free)
        <article class="card"><h3>Free, with no card needed</h3><p>Services and packs cost nothing right now, and we never ask for payment details.</p></article>
        <article class="card"><h3>A limited number at a time</h3><p>We accept only as many service orders as we can deliver on the date we give you.</p></article>
        @else
        <article class="card"><h3>Full refund before delivery</h3><p>You can also get a full refund if we are late, or if the delivery does not match the service page.</p></article>
        <article class="card"><h3>14 days on packs</h3><p>Return a downloadable pack within 14 days for a full refund. You do not need to give a reason.</p></article>
        @endif
        <article class="card"><h3>No sales guarantees</h3><p>Results depend on your product, your market and how you carry out the work, so we never promise a sales figure.</p></article>
    </div>
</div></section>

<section class="section section-tight"><div class="shell"><div class="cta-band"><div><h2>Not sure which one you need?</h2><p class="muted" style="margin:0">Describe your situation in a few lines and we will reply by email.</p></div><x-athar.button href="{{ route('contact') }}">Write to us</x-athar.button></div></div></section>
@endsection
