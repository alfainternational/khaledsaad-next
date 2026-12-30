@extends('layouts.platform')
@section('title', ($product->exists ? 'تعديل: '.$product->title : 'حزمة جديدة').' — الإدارة — أثر')
@section('noindex', '1')
@section('content')
<section class="app-hero"><div class="shell">
    <div class="split"><div><x-athar.kicker>الإدارة · المتجر</x-athar.kicker><h1>{{ $product->exists ? $product->title : 'حزمة جديدة' }}</h1></div>
        <div class="row">@if($product->exists && $product->isPublished())<a class="btn btn-secondary" href="{{ route('store.show', $product) }}">عرض في المتجر</a>@endif<a class="btn btn-secondary" href="{{ route('admin.store.index') }}">كل الحزم</a></div></div>
    @include('admin.partials.nav')
</div></section>
<section class="section-tight"><div class="shell stack" style="gap:24px">
    <x-athar.flash />
    <form class="card" method="post" action="{{ $product->exists ? route('admin.store.update', $product->id) : route('admin.store.store') }}">@csrf @if($product->exists)@method('PUT')@endif
        <div class="field"><label for="title">اسم الحزمة</label><input class="input" id="title" name="title" value="{{ old('title', $product->title) }}" required maxlength="160"></div>
        <div class="field"><label for="slug">الرابط (slug)</label><input class="input" dir="ltr" id="slug" name="slug" value="{{ old('slug', $product->slug) }}" required maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*"><span class="hint">حروف إنجليزية صغيرة وأرقام وشرطات. تغييره بعد النشر يكسر الروابط القديمة.</span></div>
        <div class="field"><label for="price">السعر بالدولار</label><input class="input" dir="ltr" type="number" step="0.01" min="1" max="10000" id="price" name="price" value="{{ old('price', $product->price ? number_format($product->price / 100, 2, '.', '') : '') }}" required></div>
        <div class="field"><label for="summary">الملخص</label><textarea class="input" id="summary" name="summary" rows="2" maxlength="300" required>{{ old('summary', $product->summary) }}</textarea><span class="hint">يظهر في بطاقة الحزمة ونتائج البحث.</span></div>
        <div class="field"><label for="includes">محتويات الحزمة</label><textarea class="input" id="includes" name="includes" rows="5" maxlength="4000">{{ old('includes', implode("\n", $product->includes ?? [])) }}</textarea><span class="hint">بند في كل سطر.</span></div>
        <div class="field"><label for="description">الوصف (Markdown)</label><textarea class="input" id="description" name="description" rows="12" maxlength="20000" required>{{ old('description', $product->description) }}</textarea></div>
        @if(! $product->exists)<div class="field"><label for="type">النوع</label><select class="input" id="type" name="type"><option value="pack">حزمة ملفات</option><option value="service" @selected(old('type') === 'service')>خدمة ننفذها</option></select><span class="hint">لا يتغير بعد الحفظ.</span></div>@endif
        @if(! $product->exists || $product->isService())
        <div class="field"><label for="delivery_days">مدة التسليم بأيام العمل (للخدمات)</label><input class="input" type="number" min="1" max="60" id="delivery_days" name="delivery_days" value="{{ old('delivery_days', $product->delivery_days) }}"></div>
        <div class="field"><label for="max_open">أقصى عدد طلبات مفتوحة (للخدمات)</label><input class="input" type="number" min="1" max="100" id="max_open" name="max_open" value="{{ old('max_open', $product->max_open) }}"><span class="hint">يتوقف البيع عند بلوغه، ويعود بعد التسليم.</span></div>
        <div class="field"><label for="questions">أسئلة المشتري بعد الدفع (للخدمات)</label><textarea class="input" id="questions" name="questions" rows="6" maxlength="4000">{{ old('questions', implode("\n", $product->questions ?? [])) }}</textarea><span class="hint">سؤال في كل سطر.</span></div>
        @endif
        @php($english = $product->translations['en'] ?? [])
        <details><summary>النسخة الإنجليزية</summary>
        <p class="hint">أي حقل فارغ يظهر بالعربية في الموقع الإنجليزي. حدّث هذه الحقول عندما تغيّر النص العربي.</p>
        <div class="field"><label for="en_title">الاسم بالإنجليزية</label><input class="input" dir="ltr" id="en_title" name="en_title" value="{{ old('en_title', $english['title'] ?? '') }}" maxlength="160"></div>
        <div class="field"><label for="en_summary">الملخص بالإنجليزية</label><textarea class="input" dir="ltr" id="en_summary" name="en_summary" rows="2" maxlength="300">{{ old('en_summary', $english['summary'] ?? '') }}</textarea></div>
        <div class="field"><label for="en_includes">المحتويات بالإنجليزية</label><textarea class="input" dir="ltr" id="en_includes" name="en_includes" rows="5" maxlength="4000">{{ old('en_includes', implode("\n", $english['includes'] ?? [])) }}</textarea><span class="hint">بند في كل سطر.</span></div>
        <div class="field"><label for="en_description">الوصف بالإنجليزية (Markdown)</label><textarea class="input" dir="ltr" id="en_description" name="en_description" rows="10" maxlength="20000">{{ old('en_description', $english['description'] ?? '') }}</textarea></div>
        @if(! $product->exists || $product->isService())<div class="field"><label for="en_questions">أسئلة المشتري بالإنجليزية</label><textarea class="input" dir="ltr" id="en_questions" name="en_questions" rows="6" maxlength="4000">{{ old('en_questions', implode("\n", $english['questions'] ?? [])) }}</textarea><span class="hint">بترتيب الأسئلة العربية نفسه.</span></div>@endif
        </details>
        <div class="field"><label for="position">الترتيب</label><input class="input" type="number" min="0" max="10000" id="position" name="position" value="{{ old('position', $product->position ?? 0) }}"></div>
        <div class="row"><button class="btn btn-primary" type="submit">{{ $product->exists ? 'حفظ التعديلات' : 'حفظ كمسودة' }}</button></div>
    </form>
    @if($product->exists)
    <div class="card" id="files"><h2>الملفات</h2>
        <ul class="list">@forelse($product->files as $file)<li><span><span dir="auto">{{ $file->name }}</span> <span class="muted small">{{ $file->humanSize() }}</span></span>
            <form method="post" action="{{ route('admin.store.files.destroy', [$product->id, $file->id]) }}">@csrf @method('DELETE')<button class="btn btn-text" type="submit" aria-label="حذف {{ $file->name }}">حذف</button></form></li>
        @empty<li class="muted">لا ملفات بعد. لا تُنشر الحزمة قبل إضافة ملف واحد على الأقل.</li>@endforelse</ul>
        <form method="post" enctype="multipart/form-data" action="{{ route('admin.store.files.store', $product->id) }}">@csrf
            <div class="field"><label for="file">إضافة ملف</label><input class="input" type="file" id="file" name="file" required><span class="hint">PDF أو ZIP أو Word أو Excel أو PowerPoint أو CSV أو نص أو صورة، حتى 100 م.ب. يرى المشتري اسم الملف كما ترفعه.</span></div>
            <button class="btn btn-secondary" type="submit">رفع الملف</button></form>
    </div>
    <div class="card" id="status"><h2>الحالة: {{ ['draft' => 'مسودة', 'published' => 'منشورة', 'archived' => 'مؤرشفة'][$product->status] ?? $product->status }}</h2>
        <div class="row">
        @foreach(['published' => 'نشر في المتجر', 'draft' => 'إعادة إلى المسودات', 'archived' => 'أرشفة'] as $value => $label)
            @if($product->status !== $value)<form method="post" action="{{ route('admin.store.status', $product->id) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $value }}"><button class="btn {{ $value === 'published' ? 'btn-primary' : 'btn-secondary' }}" type="submit">{{ $label }}</button></form>@endif
        @endforeach
        </div>
        <details><summary class="small">حذف الحزمة نهائياً</summary><p class="small">يُحذف سجل الحزمة وملفاتها. الحزمة التي لها طلبات تُؤرشف ولا تُحذف.</p><form method="post" action="{{ route('admin.store.destroy', $product->id) }}">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">حذف الحزمة</button></form></details>
    </div>
    @endif
</div></section>
@endsection
