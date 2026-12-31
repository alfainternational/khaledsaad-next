@php($sample = $product->sampleHtml())
@if($sample)
<section class="store-sample" id="sample" aria-labelledby="sample-title">
    <h2 id="sample-title">{{ $product->isService() ? __('شاهد ما ستستلمه قبل أن تدفع') : __('اقرأ جزءاً من الملفات قبل أن تدفع') }}</h2>
    @if($product->isService())<p class="muted">{{ __('نموذج مختصر من الناتج، على مشروع افتراضي.') }}</p>@endif
    <div class="sample-paper">{!! $sample !!}</div>
</section>
@endif
