@extends('layouts.platform')
@section('title', __('الاشتراك والأرصدة').' — أثر')
@section('noindex', '1')
@section('content')
<section class="app-hero"><div class="shell">
    <x-athar.breadcrumbs :items="[['لوحتي', route('dashboard')], [__('الاشتراك والأرصدة'), null]]" />
    <h1>{{ __('الاشتراك والأرصدة') }}</h1>
    <p class="muted">{{ $freeCredits === null ? 'رصيد مساحة عملك وخطتك الحالية، والخطط المتاحة للاشتراك بدفعة مستقلة.' : 'رصيد مساحة عملك لميزات الذكاء الاصطناعي، بلا اشتراك ولا دفع.' }}</p>
</div></section>
<section class="section-tight"><div class="shell">
    <x-athar.flash />
    <div class="grid grid-2 billing-grid">
        @foreach($workspaces as $workspace)
            @php($ended = $workspace->subscription?->ends_at && \Illuminate\Support\Carbon::parse($workspace->subscription->ends_at)->isPast())
            <article class="card">
                <x-athar.kicker>مساحة العمل</x-athar.kicker>
                <h2>{{ $workspace->name }}</h2>
                <p class="price">{{ $workspace->balance }} <span>رصيد متاح</span></p>
                @if($freeCredits !== null)<p class="card-desc">يُضاف {{ $freeCredits }} رصيد كل شهر مجانًا، ومعها كل مزايا الخطة الاحترافية: الشهادات وحفظ المشاريع والأصول.</p>
                @else<ul class="list">
                    <li><span>الخطة</span><strong>{{ ['free' => 'المجانية', 'pro' => 'الاحترافية'][$workspace->subscription->plan ?? 'free'] ?? ($workspace->subscription->plan ?? 'المجانية') }}</strong></li>
                    <li><span>الحالة</span><strong>{{ $ended ? 'انتهت الفترة المدفوعة' : (['active' => 'نشطة', 'canceled' => 'ملغاة', 'cancelled' => 'ملغاة', 'past_due' => 'متأخرة السداد', 'pending' => 'بانتظار الدفع'][$workspace->subscription->status ?? 'active'] ?? ($workspace->subscription->status ?? 'نشطة')) }}</strong></li>
                    @if($workspace->subscription?->ends_at)<li><span>نهاية الفترة</span><span class="when">{{ \Illuminate\Support\Carbon::parse($workspace->subscription->ends_at)->format('Y/m/d') }}</span></li>@endif
                </ul>@endif
            </article>
        @endforeach
        @foreach($freeCredits === null ? $plans : [] as $plan)
            <article class="card featured-plan">
                <x-athar.kicker>خطة</x-athar.kicker>
                <h2>{{ $plan->name }}</h2>
                <p class="price">@php($due = \App\Support\Sale::price((int) $plan->price)){{ number_format($due / 100, $due % 100 ? 2 : 0) }} <span>{{ $plan->currency }} / شهر</span>@if($due < $plan->price) <s class="price-before"><span class="sr-only">بدلاً من</span> {{ number_format($plan->price / 100, $plan->price % 100 ? 2 : 0) }}</s>@endif</p>
                <p class="card-desc">{{ $plan->credits }} رصيد. تجديد يدوي بدفعة مستقلة؛ لا يوجد خصم متكرر تلقائي.</p>
                @if($workspaces->isNotEmpty())
                    @if($paymentsEnabled)
                        <form method="POST" action="{{ route('app.billing.orders.store') }}">@csrf<input type="hidden" name="workspace_id" value="{{ $workspaces->first()->id }}"><input type="hidden" name="plan_id" value="{{ $plan->id }}"><button class="btn btn-primary" type="submit">اشترك عبر PayPal</button></form>
                        <p class="small muted">الدفع يتم على صفحة PayPal الآمنة ولا نحتفظ ببيانات بطاقتك.</p>
                    @else
                        <p class="small muted">الدفع الإلكتروني غير مفعّل حالياً.</p>
                    @endif
                @endif
            </article>
        @endforeach
    </div>
</div></section>
@endsection
