@props(['product'])
<article class="card content-card">
    <h3><a href="{{ route('store.show', $product) }}">{{ $product->text('title') }}</a></h3>
    <p>{{ $product->text('summary') }}</p>
    <div class="card-meta"><x-athar.price :product="$product" compact /><span>{{ $product->isService() ? __('خلال :days أيام عمل', ['days' => $product->delivery_days]) : __('عدد الملفات: :count', ['count' => $product->files_count]) }}</span></div>
    <div class="actions"><a class="text-link" href="{{ route('store.show', $product) }}">{{ __('التفاصيل ←') }}</a></div>
</article>
