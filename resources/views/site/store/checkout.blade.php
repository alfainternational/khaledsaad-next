@extends('layouts.platform')
@section('title', __('مراجعة الطلب — أثر'))
@section('noindex', '1')
@section('content')
<section class="app-hero"><div class="narrow"><x-athar.breadcrumbs :items="[[__('المتجر'), route('store.index')], [$product->text('title'), route('store.show', $product)], [__('مراجعة الطلب'), null]]" /><h1>{{ __('مراجعة الطلب') }}</h1></div></section>
<section class="section-tight"><div class="narrow">
    <x-athar.flash />
    @if(\App\Support\FreeMode::limited())<x-athar.alert type="info">{{ __('استخدمت طلباتك المجانية كلها، وعددها :count. يظهر السعر قبل أن تؤكد هذا الطلب.', ['count' => \App\Support\FreeMode::ordersPerUser()]) }}</x-athar.alert>@endif
    <div class="card">
        <h2>{{ $product->text('title') }}</h2>
        <ul class="list">
            @if($product->isService())<li><span>{{ __('التسليم') }}</span><strong>{{ __('خلال') }} {{ $product->delivery_days }} {{ __('أيام عمل من الدفع') }}</strong></li>
            @else<li><span>{{ __('عدد الملفات') }}</span><strong>{{ $product->files->count() }}</strong></li>
            <li><span>{{ __('التسليم') }}</span><strong>{{ __('تنزيل فوري من صفحة مشترياتك') }}</strong></li>@endif
            <li><span>{{ __('الحساب') }}</span><strong dir="ltr">{{ $viewer->user()->email }}</strong></li>
            <li><span>{{ __('المبلغ') }}</span><strong>{{ $product->dueLabel() }} @if($product->onSale())<s class="price-before"><span class="sr-only">{{ __('بدلاً من') }}</span> {{ $product->priceLabel() }}</s>@endif</strong></li>
            @if(! $free && $product->currency === 'USD' && $local = \App\Support\LocalPrice::label($product->amountDue(), \App\Support\LocalPrice::currency(request())))<li><span>{{ __('المبلغ التقريبي بعملتك') }}</span><strong>{{ $local }}</strong></li>@endif
        </ul>
        @if($free || $paymentsEnabled)
            <form method="post" action="{{ route('app.store.checkout.store', $product) }}">@csrf
                @if($product->isService())
                <h2>{{ __('أسئلة الخدمة') }}</h2>
                <p class="small muted">{{ __('نحفظ إجاباتك قبل الدفع. لا تكتب كلمات مرور أو بيانات بطاقات.') }} <a href="{{ route('store.show', $product) }}#sample">{{ __('شاهد نموذج الناتج') }}</a></p>
                @include('partials.store-questions')
                @endif
                <button class="btn btn-primary" type="submit">{{ $free ? ($product->isService() ? __('أرسل الإجابات واطلب الخدمة') : __('أضف الحزمة إلى حسابي')) : ($product->isService() ? __('احفظ الإجابات وتابع إلى PayPal') : __('ادفع عبر PayPal')) }}</button></form>
            @if($free)<p class="small muted">{{ __('مجاني، ولا نطلب بيانات دفع. يخضع الطلب لـ') }}<a href="{{ route('terms') }}">{{ __('شروط الاستخدام') }}</a>.</p>
            @else<p class="small muted">{{ __('تُكمل الدفع في صفحة PayPal، ولا تصلنا بيانات بطاقتك. يخضع الشراء لـ') }}<a href="{{ route('terms') }}">{{ __('شروط الاستخدام') }}</a> {{ __('و') }}<a href="{{ route('terms') }}#store-refunds">{{ __('سياسة الاسترداد') }}</a>.</p>@endif
        @else
            <p>{{ __('الدفع الإلكتروني غير مفعّل حالياً.') }}</p>
        @endif
    </div>
</div></section>
@endsection
