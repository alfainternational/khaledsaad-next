@extends('layouts.platform')
@section('title', 'طلب خدمة — الإدارة — أثر')
@section('noindex', '1')
@section('content')
<section class="app-hero"><div class="shell">
    <div class="split"><div><x-athar.kicker>الإدارة · المتجر</x-athar.kicker><h1>{{ $order->product_title }}</h1></div><a class="btn btn-secondary" href="{{ route('admin.store.index') }}">كل الطلبات</a></div>
    @include('admin.partials.nav')
</div></section>
<section class="section-tight"><div class="shell stack" style="gap:24px">
    <x-athar.flash />
    <div class="card"><h2>{{ $order->serviceState() }}</h2>
        <ul class="list">
            <li><span>المشتري</span><strong dir="ltr">{{ $order->user?->email ?? '—' }}</strong></li>
            <li><span>المبلغ</span><strong>{{ \App\Domain\Store\Models\StoreOrder::money($order->amount, $order->currency) }}</strong></li>
            <li><span>موعد التسليم</span><strong>{{ $order->due_at?->format('Y/m/d') ?? 'يبدأ بعد إجابة المشتري' }}</strong></li>
            <li><span>رقم الطلب</span><strong dir="ltr">{{ $order->public_id }}</strong></li>
        </ul>
    </div>
    <div class="card"><h2>إجابات المشتري</h2>
        @forelse($order->brief ?? [] as $item)<h3 class="card-title">{{ $item['q'] }}</h3><p style="white-space:pre-line;overflow-wrap:anywhere">{{ $item['a'] }}</p>
        @empty<p class="muted">لم يجب المشتري بعد. تظهر له الأسئلة في صفحة مشترياته.</p>@endforelse
    </div>
    @if($order->deliveries->isNotEmpty())<div class="card"><h2>ما سُلّم</h2><ul class="list">@foreach($order->deliveries as $file)<li><span dir="auto">{{ $file->name }}</span><span class="muted small">{{ $file->created_at->format('Y/m/d H:i') }}</span></li>@endforeach</ul></div>@endif
    @if($order->isPaid() && $order->brief_at)
    <form class="card" method="post" enctype="multipart/form-data" action="{{ route('admin.store.orders.deliver', $order) }}">@csrf
        <h2>{{ $order->delivered_at ? 'إضافة نسخة معدلة' : 'تسليم الطلب' }}</h2>
        <div class="field"><label for="file">الملف</label><input class="input" type="file" id="file" name="file" required></div>
        <div class="field"><label for="note">ملاحظة للمشتري</label><textarea class="input" id="note" name="note" rows="4" maxlength="3000">{{ old('note') }}</textarea></div>
        <button class="btn btn-primary" type="submit">تسليم وإشعار المشتري</button>
    </form>
    @endif
</div></section>
@endsection
