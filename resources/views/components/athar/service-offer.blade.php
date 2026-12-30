{{-- خدمة مدفوعة تناسب ما يفعله الزائر في هذه الصفحة. Renders nothing until that product is published. --}}
@props(['slug', 'lead'])
@php($offer = \App\Domain\Store\Models\StoreProduct::anyPublished() ? \App\Domain\Store\Models\StoreProduct::published()->where('slug', $slug)->first() : null)
@if($offer)
<section class="section section-tight" data-service-offer><div class="shell"><div class="cta-band"><div><x-athar.kicker>خدمة مدفوعة</x-athar.kicker><h2>{{ $lead }}</h2><p class="muted" style="margin:0">{{ $offer->text('title') }}: {{ $offer->text('summary') }} <x-athar.price :product="$offer" compact /></p></div><x-athar.button href="{{ route('store.show', $offer) }}">تفاصيل الخدمة</x-athar.button></div></div></section>
@endif
