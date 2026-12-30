@extends('layouts.platform')
@section('title', __('مشترياتي — أثر'))
@section('noindex', '1')
@section('content')
<section class="app-hero"><div class="shell"><x-athar.breadcrumbs :items="[[__('لوحتي'), route('dashboard')], [__('مشترياتي'), null]]" /><h1>{{ __('مشترياتي') }}</h1><p class="muted">{{ __('حزمك وملفاتها، وطلبات الخدمات ومواعيدها.') }}</p></div></section>
<section class="section-tight"><div class="shell">
    <x-athar.flash />
    <div class="grid grid-2">
    @forelse($orders as $order)
        <article class="card" data-order="{{ $order->public_id }}">
            <h2>{{ $order->product_title }}</h2>
            <p class="small muted">{{ \App\Domain\Store\Models\StoreOrder::money($order->amount, $order->currency) }} · {{ $order->paid_at?->format('Y/m/d') }}</p>
            @if($order->isPaid() && $order->isService())
                <p><strong>{{ $order->serviceState() }}</strong>@if($order->due_at && ! $order->delivered_at) · {{ __('موعد التسليم') }} {{ $order->due_at->format('Y/m/d') }}@endif</p>
                @if(! $order->brief_at)
                    <form method="post" action="{{ route('app.purchases.brief', $order) }}">@csrf
                        <p class="small muted">{{ __('يبدأ حساب') }} {{ $order->delivery_days }} {{ __('أيام عمل بعد إرسال إجاباتك. لا تكتب كلمات مرور أو بيانات بطاقات.') }}</p>
                        @foreach(array_values($order->product->text('questions') ?? []) as $i => $question)<div class="field"><label for="a-{{ $order->id }}-{{ $i }}">{{ $question }}</label><textarea class="input" id="a-{{ $order->id }}-{{ $i }}" name="answers[{{ $i }}]" rows="3" maxlength="3000" required>{{ old('answers.'.$i) }}</textarea></div>@endforeach
                        <button class="btn btn-primary" type="submit">{{ __('أرسل الإجابات') }}</button>
                    </form>
                @endif
                @if($order->delivery_note)<p style="white-space:pre-line">{{ $order->delivery_note }}</p>@endif
                @if($order->deliveries->isNotEmpty())<ul class="list">@foreach($order->deliveries as $file)<li><span dir="auto">{{ $file->name }}</span><a class="text-link" href="{{ route('app.purchases.delivery', [$order, $file]) }}" aria-label="{{ __('تنزيل') }} {{ $file->name }}">{{ __('تنزيل') }}</a></li>@endforeach</ul>@endif
            @elseif($order->isPaid())
                <ul class="list">@foreach($order->product->files as $file)<li><span><span dir="auto">{{ $file->name }}</span> <span class="muted small">{{ $file->humanSize() }}</span></span><a class="text-link" href="{{ route('app.purchases.download', [$order, $file]) }}" aria-label="{{ __('تنزيل') }} {{ $file->name }}">{{ __('تنزيل') }}</a></li>@endforeach</ul>
            @else
                <p>{{ __('استُرد مبلغ هذا الطلب، ولم يعد التنزيل متاحاً.') }}</p>
            @endif
            <p class="small muted">{{ __('رقم الطلب:') }} <span dir="ltr">{{ $order->public_id }}</span></p>
        </article>
    @empty
        <div class="card"><h2>{{ __('لا مشتريات بعد') }}</h2><p>{{ __('ستظهر حزمك وخدماتك هنا فور تأكيد الدفع.') }}</p><a class="btn btn-primary" href="{{ route('store.index') }}">{{ __('تصفّح المتجر') }}</a></div>
    @endforelse
    </div>
</div></section>
@endsection
