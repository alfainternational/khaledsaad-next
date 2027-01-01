@extends('layouts.platform')
@section('title', 'About Athar and Khaled Saad')
@section('description', 'Who runs Athar, how the services are done, and how we use AI tools.')
@section('body_class', 'reading-surface')
@section('content')
<x-athar.schema :data="['@type' => 'AboutPage', 'name' => 'About Athar and Khaled Saad', 'url' => url()->current(), 'inLanguage' => 'en', 'isPartOf' => ['@type' => 'WebSite', 'name' => 'Athar', 'url' => route('home')], 'about' => ['@type' => 'Organization', 'name' => 'Athar', 'url' => route('home')]]" />
<article class="reading-page reading-page--about reading-page--focused">
<header class="article-hero reading-hero"><div class="reading-frame"><x-athar.breadcrumbs :items="[['About', null]]" /><span class="kicker">Why Athar?</span><h1>Knowledge you can put to work and measure</h1><p class="lead">Athar is run by Khaled Saad for business owners and marketers. The name is Arabic for "impact".</p></div></header>
<section class="section-tight"><div class="reading-width"><div class="article-body">
<h2>What Athar is</h2>
<p>Athar began with a simple question: what will change in your business after you learn something? You can read a lot about marketing and still be unsure about your first decision, so we tie each idea to one specific step.</p>
<p>The Arabic side of the site is a free learning platform with lessons, templates, calculators and a magazine. The English side offers our services and packs.</p>
<h2>How we work</h2>
<p>Each service page says what you receive, what is not included{{ \App\Support\FreeMode::on() ? '' : ', what it costs' }} and when it arrives. You answer a few questions, we prepare the document, and you can ask for one round of revisions.</p>
<p>Any example figures we show are there to explain a decision. They are not a promise of results.</p>
<h2>Who is behind it</h2>
<p>Khaled Saad owns Athar and is responsible for its direction. To ask something or correct a mistake, use the <a href="{{ route('contact') }}">contact page</a>.</p>
<h2>How we use AI</h2>
<p>We may use AI tools to prepare drafts and analysis. A person reviews the work before it is delivered. Please do not send us trade secrets or your customers' personal data. See the <a href="{{ route('privacy') }}">privacy policy</a>.</p>
</div><aside class="reading-application"><div><span class="kicker">Start here</span><h2>See what we offer</h2><p>{{ \App\Support\FreeMode::on() ? 'Every service is free right now, with its delivery time on the page.' : 'Every service has its price and delivery time on the page.' }}</p></div><a class="btn btn-primary" href="{{ route('store.index') }}">Open the store →</a></aside></div></section>
</article>
@endsection
