@extends('layouts.platform')
@section('title', 'المتجر — الإدارة — أثر')
@section('noindex', '1')
@section('content')
@php($statusLabels = ['draft' => 'مسودة', 'published' => 'منشورة', 'archived' => 'مؤرشفة'])
@php($orderLabels = ['pending' => 'بانتظار الدفع', 'paid' => 'مدفوع', 'cancelled' => 'ملغى', 'refunded' => 'مسترد'])
<section class="app-hero"><div class="shell">
    <div class="split"><div><x-athar.kicker>الإدارة</x-athar.kicker><h1>المتجر</h1></div><a class="btn btn-primary" href="{{ route('admin.store.create') }}">حزمة جديدة</a></div>
    @include('admin.partials.nav')
</div></section>
<section class="section-tight"><div class="shell stack" style="gap:24px">
    <x-athar.flash />
    @if(\App\Support\FreeMode::on())<x-athar.alert type="info">الموقع مجاني الآن: الزائر يأخذ الحزم ويطلب الخدمات بلا دفع، وأسعارك محفوظة هنا ولا تظهر له. للعودة إلى البيع اضبط PLATFORM_FREE=false في ملف ‎.env.</x-athar.alert>
    @elseif(! $paypalConfigured)<x-athar.alert type="info">مفاتيح PayPal غير مضبوطة، فزر الشراء مخفي عن الزوار. الحزم المنشورة تظهر للتصفح فقط.</x-athar.alert>
    @elseif($paypalMode === 'sandbox')<x-athar.alert type="info">PayPal في وضع الاختبار (sandbox): الدفعات غير حقيقية، لكنها تفتح التنزيل فعلاً.</x-athar.alert>@endif
    <div class="stat-grid" aria-label="مؤشرات المتجر">
        <div class="stat"><b>{{ $stats['published'] }}</b><span>حزم منشورة</span></div>
        <div class="stat"><b>{{ $stats['sales'] }}</b><span>مبيعات مدفوعة</span></div>
        <div class="stat"><b>{{ number_format($stats['revenue'] / 100, 2) }}</b><span>المحصَّل بالدولار (قبل رسوم PayPal)</span></div>
        <div class="stat"><b>{{ $stats['refunds'] }}</b><span>طلبات مستردة</span></div>
        <div class="stat"><b>{{ $stats['free'] }}</b><span>طلبات مجانية</span></div>
    </div>
    @if($openServices->isNotEmpty())<div class="card"><h2>طلبات خدمات تنتظر التنفيذ</h2><ul class="list">@foreach($openServices as $o)<li><span>{{ $o->product_title }} · {{ $o->serviceState() }}@if($o->due_at) · {{ $o->due_at->format('Y/m/d') }}@endif</span><a class="text-link" href="{{ route('admin.store.orders.show', $o) }}">افتح الطلب</a></li>@endforeach</ul></div>@endif
    <div class="card"><x-athar.kicker>آخر 30 يوماً</x-athar.kicker><h2>من المشاهدة إلى المال</h2>
        <p class="small muted">الزائر يُحسب مرة لكل خطوة في الجلسة الواحدة. زيارات الفريق والروبوتات المعروفة وطلبات الاختبار لا تُحسب. الصافي بالدولار بعد المسترد كاملاً وقبل رسوم PayPal.</p>
        @foreach(['products' => 'الحزمة أو الخدمة', 'sources' => 'مصدر الزيارة'] as $group => $label)
        <x-athar.table :caption="$label" class="admin-table"><thead><tr><th>{{ $label }}</th><th>مشاهدون</th><th>طلبات بالرسائل</th><th>بدؤوا الدفع</th><th>دفعوا أو أخذوها مجانًا</th><th>استلموا</th><th>استردوا</th><th>الصافي</th></tr></thead><tbody>
        @forelse($funnel[$group] as $name => $r)<tr><td><span dir="ltr">{{ $name }}</span></td><td>{{ $r['viewers'] }}</td><td>{{ $r['requests'] }}</td><td>{{ $r['checkouts'] }}</td><td>{{ $r['paid'] }}</td><td>{{ $r['delivered'] }}</td><td>{{ $r['refunded'] }}</td><td>{{ number_format($r['net'] / 100, 2) }}</td></tr>
        @empty<tr><td colspan="8" class="muted">لا زيارات مسجّلة بعد.</td></tr>@endforelse
        </tbody></x-athar.table>
        @endforeach
    </div>
    <div class="card"><x-athar.kicker>الحزم والخدمات</x-athar.kicker>
        <x-athar.table caption="الحزم" class="admin-table"><thead><tr><th>الحزمة</th><th>السعر</th><th>الملفات</th><th>المبيعات</th><th>الحالة</th><th>إجراء</th></tr></thead><tbody>
        @forelse($products as $p)<tr><td><b>{{ $p->title }}</b><br><span dir="ltr" class="small muted">{{ $p->slug }}</span></td><td>{{ $p->priceLabel() }}</td><td>{{ $p->files_count }}</td><td>{{ $p->sales_count }}</td><td>{{ $statusLabels[$p->status] ?? $p->status }}</td><td><a class="text-link" href="{{ route('admin.store.edit', $p->id) }}">تعديل</a></td></tr>
        @empty<tr><td colspan="6" class="muted" style="padding:24px">لا حزم بعد. أنشئ الأولى من «حزمة جديدة».</td></tr>@endforelse
        </tbody></x-athar.table>
    </div>
    <div class="card"><x-athar.kicker>آخر 50 طلباً</x-athar.kicker>
        <x-athar.table caption="الطلبات" class="admin-table"><thead><tr><th>رقم الطلب</th><th>الحزمة</th><th>المشتري</th><th>المبلغ</th><th>الحالة</th><th>التنزيلات</th><th>التاريخ</th></tr></thead><tbody>
        @forelse($orders as $o)<tr><td><span dir="ltr" class="small">{{ $o->public_id }}</span></td><td>{{ $o->product_title }}@if($o->is_test) <span class="small muted">(اختبار)</span>@endif</td><td><span dir="ltr">{{ $o->user?->email ?? '—' }}</span></td><td>{{ \App\Domain\Store\Models\StoreOrder::money($o->amount, $o->currency) }}</td><td>@if($o->isService() && $o->isPaid())<a class="text-link" href="{{ route('admin.store.orders.show', $o) }}">{{ $o->serviceState() }}</a>@else{{ $o->isPaid() && $o->amount === 0 ? 'مجاني' : ($orderLabels[$o->status] ?? $o->status) }}@endif</td><td>{{ $o->downloads_count }}</td><td>{{ ($o->paid_at ?? $o->created_at)->format('Y/m/d H:i') }}</td></tr>
        @empty<tr><td colspan="7" class="muted" style="padding:24px">لا طلبات بعد.</td></tr>@endforelse
        </tbody></x-athar.table>
    </div>
</div></section>
@endsection
