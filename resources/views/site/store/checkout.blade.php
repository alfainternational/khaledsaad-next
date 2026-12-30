@extends('layouts.platform')
@section('title', 'مراجعة الطلب — أثر')
@section('noindex', '1')
@section('content')
<section class="app-hero"><div class="narrow"><x-athar.breadcrumbs :items="[['المتجر', route('store.index')], [$product->title, route('store.show', $product)], ['مراجعة الطلب', null]]" /><h1>مراجعة الطلب</h1></div></section>
<section class="section-tight"><div class="narrow">
    <x-athar.flash />
    <div class="card">
        <h2>{{ $product->title }}</h2>
        <ul class="list">
            @if($product->isService())<li><span>التسليم</span><strong>خلال {{ $product->delivery_days }} أيام عمل من إجابتك عن الأسئلة</strong></li>
            @else<li><span>عدد الملفات</span><strong>{{ $product->files->count() }}</strong></li>
            <li><span>التسليم</span><strong>تنزيل فوري من صفحة مشترياتك</strong></li>@endif
            <li><span>الحساب</span><strong dir="ltr">{{ $viewer->user()->email }}</strong></li>
            <li><span>المبلغ</span><strong>{{ $product->priceLabel() }}</strong></li>
        </ul>
        @if($paymentsEnabled)
            <form method="post" action="{{ route('app.store.checkout.store', $product) }}">@csrf<button class="btn btn-primary" type="submit">ادفع عبر PayPal</button></form>
            <p class="small muted">تُكمل الدفع في صفحة PayPal، ولا تصلنا بيانات بطاقتك. يخضع الشراء لـ<a href="{{ route('terms') }}">شروط الاستخدام</a> و<a href="{{ route('terms') }}#store-refunds">سياسة الاسترداد</a>.</p>
        @else
            <p>الدفع الإلكتروني غير مفعّل حالياً.</p>
        @endif
    </div>
</div></section>
@endsection
