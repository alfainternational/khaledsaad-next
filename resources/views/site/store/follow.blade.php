@extends('layouts.platform')
@section('title', __('خطوة قبل طلبك — أثر'))
@section('noindex', '1')
@section('content')
<section class="app-hero"><div class="narrow"><x-athar.breadcrumbs :items="[[__('المتجر'), route('store.index')], [$product->text('title'), route('store.show', $product)], [__('المتابعة'), null]]" /><h1>{{ __('تابعنا على :name', ['name' => $platform['name']]) }}</h1><p class="muted">{{ $platform['required'] ? __('«:title» مجاني حاليًا. مقابله متابعة واحدة على المنصة التي جئت منها.', ['title' => $product->text('title')]) : __('«:title» مجاني حاليًا. إن أفادك ما ننشره، فتابعنا على المنصة التي جئت منها.', ['title' => $product->text('title')]) }}</p></div></section>
<section class="section-tight"><div class="narrow">
    <x-athar.flash />
    <div class="card">
        <ol>
            <li>{{ __('افتح حساب أثر على :name واضغط متابعة.', ['name' => $platform['name']]) }}</li>
            <li>{{ __('ارجع إلى هذه الصفحة وأكمل طلبك.') }}</li>
        </ol>
        <div class="btn-row">
            <a class="btn btn-primary" href="{{ route('app.store.follow.open', $product) }}" target="_blank" rel="noopener">{{ __('افتح :name', ['name' => $platform['name']]) }}</a>
            <form method="post" action="{{ route('app.store.follow.done', $product) }}">@csrf<button class="btn btn-secondary" type="submit">{{ $platform['required'] ? __('تابعتُ، أكمل الطلب') : __('أكمل الطلب') }}</button></form>
        </div>
        <p class="small muted">{{ $platform['required'] ? __('نطلب هذا مرة واحدة، ولا نطلب منك متابعة منصة أخرى.') : __('المتابعة اختيارية، ويمكنك إكمال الطلب من دونها.') }}</p>
    </div>
</div></section>
@endsection
