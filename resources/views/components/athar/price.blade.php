{{-- السعر بعملة الزائر (تقريبي) وبالدولار الذي يُحصَّل فعلاً. data-local-price tells the layout script this page depends on the visitor's currency. --}}
@props(['product', 'compact' => false])
@php($local = $product->currency === 'USD' ? \App\Support\LocalPrice::label($product->price, \App\Support\LocalPrice::currency(request())) : null)
@if($compact)
<strong data-local-price>{{ $local ?? $product->priceLabel() }}@if($local) <span class="small muted">({{ $product->priceLabel() }})</span>@endif</strong>
@else
<p class="price" data-local-price>{{ $local ?? $product->priceLabel() }}</p>
@if($local)<p class="small">{{ __('السعر الفعلي :price، وبه يتم الدفع. المبلغ بعملتك تقريبي، وقد يختلف قليلاً حسب سعر الصرف لدى بنكك أو PayPal.', ['price' => $product->priceLabel()]) }}</p>@endif
<p class="small muted"><a href="#currency">{{ __('غيّر العملة') }}</a></p>
@endif
