@extends('layouts.platform')
@section('title', 'مشترياتي — أثر')
@section('noindex', '1')
@section('content')
<section class="app-hero"><div class="shell"><x-athar.breadcrumbs :items="[['لوحتي', route('dashboard')], ['مشترياتي', null]]" /><h1>مشترياتي</h1><p class="muted">الحزم التي اشتريتها وملفاتها.</p></div></section>
<section class="section-tight"><div class="shell">
    <x-athar.flash />
    <div class="grid grid-2">
    @forelse($orders as $order)
        <article class="card" data-order="{{ $order->public_id }}">
            <h2>{{ $order->product_title }}</h2>
            <p class="small muted">{{ \App\Domain\Store\Models\StoreOrder::money($order->amount, $order->currency) }} · {{ $order->paid_at?->format('Y/m/d') }}</p>
            @if($order->isPaid())
                <ul class="list">@foreach($order->product->files as $file)<li><span><span dir="auto">{{ $file->name }}</span> <span class="muted small">{{ $file->humanSize() }}</span></span><a class="text-link" href="{{ route('app.purchases.download', [$order, $file]) }}" aria-label="تنزيل {{ $file->name }}">تنزيل</a></li>@endforeach</ul>
            @else
                <p>استُرد مبلغ هذا الطلب، ولم يعد التنزيل متاحاً.</p>
            @endif
            <p class="small muted">رقم الطلب: <span dir="ltr">{{ $order->public_id }}</span></p>
        </article>
    @empty
        <div class="card"><h2>لا مشتريات بعد</h2><p>ستظهر ملفات كل حزمة هنا فور تأكيد دفعها.</p><a class="btn btn-primary" href="{{ route('store.index') }}">تصفّح المتجر</a></div>
    @endforelse
    </div>
</div></section>
@endsection
