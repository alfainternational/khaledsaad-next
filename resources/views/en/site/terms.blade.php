@extends('layouts.platform')
@section('title', 'Terms of use | Athar')
@section('description', \App\Support\FreeMode::on() ? 'Terms for using Athar and its free services and packs.' : 'Terms for using Athar, its services and packs, and the refund policy.')
@section('content')
<section class="page-hero"><div class="narrow"><x-athar.breadcrumbs :items="[['Terms of use', null]]" /><h1>Terms of use</h1><p>Last updated: {{ \App\Support\FreeMode::on() ? '1 January 2027' : '31 December 2026' }}</p></div></section>
<section class="section-tight"><article class="narrow article-body">
<h2>What Athar is for</h2><p>Athar offers marketing learning, tools, services and file packs. Examples and calculators help you decide, based on stated assumptions. Business results depend on your product, your market and how you carry out the work, so no result is guaranteed.</p>
<h2>Your account and content</h2><p>You are responsible for giving correct details, protecting your account, and having the right to use any content you send us. Do not misuse, impersonate or disrupt the service.</p>
@if(\App\Support\FreeMode::on())
<h2>Everything is free right now</h2><p>All lessons, tools, packs and services are currently free, up to {{ \App\Support\FreeMode::ordersPerUser() }} store orders per account, and we ask for no payment details for them. After that, the account sees the price of any new order before confirming it. We may bring prices back later, but we will not ask you to pay for anything you received for free.</p>
<h2 id="store-refunds">Packs and services</h2>
<p><strong>Packs:</strong> you may use the files in your own work and with your clients. You may not resell them or publish them as they are.</p>
<p><strong>Services:</strong> we accept a limited number of orders at a time so that we can deliver on schedule. Each service includes one round of revisions, requested within 14 days of delivery. We may use AI tools to prepare a draft, and a person reviews it before delivery. Working days are Monday to Friday. We do not promise any level of sales or profit.</p>
<p>If you paid for an order before the site became free, your right to a refund is the same as when you bought it. Send us the order number through the <a href="{{ route('contact') }}">contact page</a>.</p>
@else
<h2>Prices and currency</h2><p>Prices are set and charged in US dollars through PayPal. An amount shown in another currency is approximate. The final amount in your currency depends on the exchange rate and any fees applied by your bank or PayPal.</p>
<h2 id="store-refunds">Purchases and refunds</h2>
<p><strong>Packs:</strong> you can get a full refund within 14 days of purchase without giving a reason. The download closes after the refund. You may use the files in your own work and with your clients. You may not resell them or publish them as they are.</p>
<p><strong>Services:</strong> you can get a full refund before delivery, if we miss the delivery date, or if the delivery does not match the service page. The price includes one round of revisions, requested within 14 days of delivery. We may use AI tools to prepare a draft, and a person reviews it before delivery. Working days are Monday to Friday.</p>
<p>To ask for a refund, send us the order number through the <a href="{{ route('contact') }}">contact page</a>. The money goes back to the same payment method through PayPal. We do not promise any level of sales or profit.</p>
@endif
<h2>Learning materials</h2><p>You may use the free templates in your own work and your clients' projects. Do not republish whole lessons or articles, or present them as your own, without permission.</p>
<h2>Changes and contact</h2><p>Content, services and prices may change. The values shown when you order are the ones that apply. We update the date on this page when the terms change. For any question, use the <a href="{{ route('contact') }}">contact page</a>.</p>
</article></section>
@endsection
