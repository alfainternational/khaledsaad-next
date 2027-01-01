@extends('layouts.platform')
@section('title', 'Privacy policy | Athar')
@section('description', 'What data Athar keeps, why, who processes it, and how to have it corrected or deleted.')
@section('content')
<section class="page-hero"><div class="narrow"><x-athar.breadcrumbs :items="[['Privacy policy', null]]" /><h1>Privacy policy</h1><p>Last updated: {{ \App\Support\FreeMode::on() ? '1 January 2027' : '31 December 2026' }}</p></div></section>
<section class="section-tight"><article class="narrow article-body">
<h2>The data we use</h2><p>We keep your account name, email and hashed password, your learning progress and assessment results, and the project details and assets you save. We use interaction events to improve lessons and tools, we record which store pages you open and which site you came from so we know which channels work, and we keep your contact details and message when you write to us. When you order from the store, we keep the order record. Your answers to service questions are stored encrypted so that we can do the work, and are erased when you delete your account.</p>
<h2>How we use it</h2><p>We use it to run your account and orders, and to send verification, password reset, order and reminder emails. The newsletter requires you to confirm your subscription, and you can cancel it from the link in each issue.</p>
<h2>Stored in your browser</h2><p>We use a sign-in session and cookies that protect forms. {{ \App\Support\FreeMode::on() ? 'We store your browser’s time zone in a cookie.' : 'We store your browser’s time zone in a cookie so we can show prices in your country’s currency, and we remember a currency you choose yourself.' }} Some preferences, such as dark mode, stay in your browser. You can delete all of these in your browser settings.</p>
<h2>Sharing and service providers</h2><p>Your saved work is not published automatically. If you create a sharing link, anyone who has it can read that item until you cancel it. {{ \App\Support\FreeMode::on() ? 'The site is free right now, so we ask for no payment details.' : 'PayPal processes payments and we do not keep your card details.' }} When you run an AI feature, the text it needs is sent to the model provider.</p>
<h2>Keeping and deleting data</h2><p>You can edit or delete your account yourself. To ask for a copy of your data, or about deleting it, contact support. Payment records, audit records and backups may be kept for as long as running the service and our legal obligations require.</p>
<h2>Contact</h2><p>For any privacy question, use the <a href="{{ route('contact') }}">contact page</a>.</p>
</article></section>
@endsection
