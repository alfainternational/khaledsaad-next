{{-- السعر بعملة الزائر (تقريبي) وبالدولار الذي يُحصَّل فعلاً. data-local-price tells the layout script this page depends on the visitor's currency. --}}
@props(['product', 'compact' => false])
@if(\App\Support\FreeMode::on())
@if($compact)<strong>{{ __('مجاني') }}</strong>@else<p class="price">{{ __('مجاني') }}</p>@endif
@else
@php($local = $product->currency === 'USD' ? \App\Support\LocalPrice::label($product->amountDue(), \App\Support\LocalPrice::currency(request())) : null)
@php($before = $product->onSale() ? $product->priceLabel() : null)
@if($compact)
<strong data-local-price>{{ $local ?? $product->dueLabel() }}@if($local) <span class="small muted">({{ $product->dueLabel() }})</span>@endif @if($before)<s class="price-before"><span class="sr-only">{{ __('بدلاً من') }}</span> {{ $before }}</s>@endif</strong>
@else
<p class="price" data-local-price>{{ $local ?? $product->dueLabel() }} @if($before)<s class="price-before"><span class="sr-only">{{ __('بدلاً من') }}</span> {{ $before }}</s>@endif</p>
@if($before)<p class="small"><strong>{{ __('خصم :percent% حتى :end', ['percent' => \App\Support\Sale::percent(), 'end' => \App\Support\Sale::endLabel()]) }}</strong></p>@endif
@if($local)<p class="small">{{ __('السعر الفعلي :price، وبه يتم الدفع. المبلغ بعملتك تقريبي، وقد يختلف قليلاً حسب سعر الصرف لدى بنكك أو PayPal.', ['price' => $product->dueLabel()]) }}</p>@endif
<p class="small muted"><a href="#currency">{{ __('غيّر العملة') }}</a></p>
@endif
@endif
