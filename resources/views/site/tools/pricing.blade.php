@extends('layouts.platform')
@section('title', 'قائمة تسعير المنتجات: قارن أرباح منتجاتك في مكان واحد — أثر')
@section('description', 'أضف منتجاتك وقارن المتبقي من كل طلب وهامشه، وجرّب أثر الخصم عليها كلها. مجانية داخل الموقع وبأي عملة.')
@section('content')
@php($money = fn (?float $n) => $n === null ? '—' : number_format($n, 2))
@php($old = fn (string $key, $default = '') => old($key, $editing === null ? $default : ($key === 'name' ? $editing['name'] : (($editing['inputs'][$key] ?? 0) ?: ''))))
<x-athar.schema :data="['@type' => 'WebApplication', 'name' => 'قائمة تسعير المنتجات', 'description' => trim($__env->yieldContent('description')), 'url' => route('tools.pricing'), 'inLanguage' => 'ar', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'isAccessibleForFree' => true, 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD']]" />
<section class="page-hero"><div class="shell">
    <x-athar.breadcrumbs :items="[['المختبر', route('tools.index')], ['قائمة تسعير المنتجات', null]]" />
    <span class="kicker">التسعير · أداة مجانية</span>
    <h1>ما الذي يبقى لك من كل منتج؟</h1>
    <p class="lead">أضف منتجاتك واحداً بعد الآخر، وقارن ما يبقى لك من كل طلب. مجاناً حتى {{ \App\Domain\Lab\Services\PricingSheet::MAX_PRODUCTS }} منتجاً.</p>
    <p class="small muted">اكتب كل الأسعار بعملة واحدة، فالأداة لا تحوّل العملات. {{ $member ? 'قائمتك محفوظة في حسابك.' : 'القائمة مؤقتة في هذه الزيارة، وتُحفظ إن دخلت حسابك.' }}</p>
</div></section>
<section class="section-tight"><div class="shell" id="sheet" aria-live="polite" data-url="{{ route('tools.pricing') }}">
    <x-athar.flash />
    <div class="sheet-layout">
        <form class="lab" method="post" action="{{ $editId ? route('tools.pricing.update', $editId) : route('tools.pricing.store') }}" id="product-form" data-sheet-form>
            @csrf @if($editId)@method('PUT')@endif
            <h2 style="font-size:22px">{{ $editId ? 'عدّل المنتج' : 'أضف منتجاً' }}</h2>
            <div class="field"><label for="p-name">اسم المنتج</label><input id="p-name" name="name" maxlength="120" required value="{{ $old('name') }}" @error('name') aria-invalid="true" @enderror></div>
            <div class="lab-fields" style="margin-top:14px">
                @foreach($fields as $field)
                <div class="field"><label for="p-{{ $field['key'] }}">{{ $field['label'] }}</label><input id="p-{{ $field['key'] }}" name="{{ $field['key'] }}" type="number" inputmode="decimal" step="any" min="0" value="{{ $old($field['key'], in_array($field['key'], ['fees', 'margin'], true) ? $field['default'] : '') }}" @error($field['key']) aria-invalid="true" @enderror></div>
                @endforeach
            </div>
            <div class="sheet-live" data-live hidden><span class="small muted">السعر الذي يحقق هامشك</span><b data-live-price>—</b><p class="small" data-live-text style="margin:0"></p></div>
            <div class="btn-row">
                <button class="btn btn-primary" type="submit" @disabled($full && ! $editId)>{{ $editId ? 'احفظ التعديل' : 'أضف إلى القائمة' }}</button>
                @if($editId)<a class="btn btn-text" href="{{ route('tools.pricing') }}" data-sheet-link>إلغاء</a>@endif
                @if($full && ! $editId)<span class="small muted">القائمة ممتلئة. احذف منتجاً لتضيف غيره.</span>@endif
            </div>
        </form>
        <div class="stack" style="gap:16px" id="products">
            @if($rows->isEmpty())
            <div class="card placeholder-card"><x-athar.kicker>القائمة فارغة</x-athar.kicker><p class="muted" style="margin:0">ابدأ بأكثر منتج تبيعه. بعد إضافة الثاني تظهر لك المقارنة.</p></div>
            @else
            <div class="sheet-counts">@foreach(\App\Domain\Lab\Services\PricingSheet::STATUSES as $key => [$label, $class])@if($counts->get($key))<span class="card-tag {{ $class }}">{{ $label }}: {{ $counts[$key] }}</span>@endif @endforeach</div>
            <form class="sheet-controls" method="get" action="{{ route('tools.pricing') }}" data-sheet-controls>
                <div class="field"><label for="s-sort">الترتيب</label><select id="s-sort" name="sort">@foreach($sorts as $key => $label)<option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>@endforeach</select></div>
                <div class="field"><label for="s-discount">جرّب خصماً على الكل: <output data-discount-out>{{ rtrim(rtrim(number_format($discount, 1), '0'), '.') }}</output>٪</label><input id="s-discount" name="discount" type="range" min="0" max="50" step="1" value="{{ $discount }}"></div>
                <button class="btn btn-secondary" type="submit" data-no-js>طبّق</button>
            </form>
            @foreach($rows as $row)
            @php([$label, $class] = \App\Domain\Lab\Services\PricingSheet::STATUSES[$row['status']])
            <article class="card sheet-product" data-product="{{ $row['id'] }}">
                <div class="split"><h3 style="font-size:18px;margin:0;overflow-wrap:anywhere">{{ $row['name'] }}</h3><span class="card-tag {{ $class }}">{{ $label }}</span></div>
                <dl class="sheet-figures">
                    <div><dt>المتبقي من الطلب</dt><dd @class(['verdict-text-bad' => $row['profit'] !== null && $row['profit'] < 0])>{{ $money($row['profit']) }}</dd></div>
                    <div><dt>هامشك الحالي</dt><dd>{{ $row['margin'] === null ? '—' : number_format($row['margin'], 1).'٪' }}</dd></div>
                    <div><dt>سعرك الحالي</dt><dd>{{ $money($row['price']) }}</dd></div>
                    <div><dt>السعر الذي يحقق هدفك</dt><dd>{{ $money($row['target']) }}</dd></div>
                    <div><dt>أقل سعر يغطي التكاليف والرسوم</dt><dd>{{ $money($row['break_even']) }}</dd></div>
                    <div><dt>تكاليف الطلب قبل رسوم الدفع</dt><dd>{{ $money($row['cost']) }}</dd></div>
                </dl>
                @if($discount > 0 && $row['price'] !== null)<p class="small sheet-discount">بعد الخصم: السعر {{ $money($row['discounted']) }}، والمتبقي <b @class(['verdict-text-bad' => $row['discounted_profit'] < 0])>{{ $money($row['discounted_profit']) }}</b></p>@endif
                <div class="btn-row"><a class="btn btn-text" href="{{ route('tools.pricing', ['edit' => $row['id']]) }}#product-form" data-sheet-link data-focus="#p-name" aria-label="عدّل {{ $row['name'] }}">عدّل</a>
                <form method="post" action="{{ route('tools.pricing.destroy', $row['id']) }}" data-sheet-form data-confirm="حذف هذا المنتج من القائمة؟">@csrf @method('DELETE')<button class="btn btn-text" type="submit" aria-label="احذف {{ $row['name'] }}">احذف</button></form></div>
            </article>
            @endforeach
            <div class="btn-row"><a class="btn btn-secondary" href="{{ route('tools.pricing.export') }}">{{ $discount > 0 ? 'نزّل القائمة مع الخصم لإكسل' : 'نزّل القائمة لإكسل' }}</a>@if(! $member)<a class="btn btn-primary" href="{{ route('tools.pricing.save') }}">احفظها في حسابك</a>@endif</div>
            <p class="small muted" style="margin:0">{{ $member ? 'القائمة محفوظة في حسابك ولا يراها غيرك من العملاء.' : 'القائمة مؤقتة في هذه الزيارة. احفظها في حساب مجاني لتجدها لاحقاً.' }} الأرقام قبل المصاريف الشهرية والضرائب.</p>
            @endif
        </div>
    </div>
</div></section>
<x-athar.service-offer slug="pricing-profit-kit" lead="تريد ملف إكسل يشمل حركة النقد؟" />
@endsection
@push('scripts')
@include('partials.product-price-script')
<script nonce="{{ $cspNonce }}">
(function(){
  var sheet=document.getElementById('sheet'),timer,turn=0;
  function live(){var f=document.getElementById('product-form'),box=f&&f.querySelector('[data-live]');if(!box)return;var r=window.atharProductPrice(function(k){return f.elements[k]&&f.elements[k].value});box.hidden=['cost','packaging','shipping','marketing','returns','other'].every(function(k){return !(parseFloat(f.elements[k].value)>0)});box.querySelector('[data-live-price]').textContent=r.h;box.querySelector('[data-live-text]').textContent=r.m}
  function ready(){sheet.querySelectorAll('[data-no-js]').forEach(function(b){b.hidden=true});live()}
  // The server draws every result; the page only swaps the part that changed.
  function load(url,options,focus,partOnly){var mine=++turn;sheet.setAttribute('aria-busy','true');return fetch(url,Object.assign({credentials:'same-origin'},options)).then(function(r){if(!r.ok)throw r;return r.text().then(function(html){if(mine!==turn)return;var fresh=new DOMParser().parseFromString(html,'text/html').getElementById('sheet');if(!fresh)throw r;var now=document.getElementById('product-form'),part=fresh.querySelector('#products');
    // Comparing or deleting must not wipe a product that is still being typed.
    if(partOnly&&part&&now&&!now.querySelector('[type=submit]').disabled)document.getElementById('products').innerHTML=part.innerHTML;else sheet.innerHTML=fresh.innerHTML;history.replaceState(null,'',r.url.split('#')[0]);ready();var t=focus&&sheet.querySelector(focus);if(t){t.focus();t.scrollIntoView({block:'center'})}})}).finally(function(){if(mine===turn)sheet.removeAttribute('aria-busy')})}
  document.addEventListener('submit',function(e){var f=e.target;if(!sheet.contains(f)||!(f.matches('[data-sheet-form]')||f.matches('[data-sheet-controls]')))return;
    if(f.dataset.confirm&&!window.confirm(f.dataset.confirm)){e.preventDefault();return}
    e.preventDefault();if(f.matches('[data-sheet-controls]')){controls(f);return}
    var b=f.querySelector('[type=submit]');b.disabled=true;load(f.action,{method:'POST',body:new FormData(f)},f.id==='product-form'?'#p-name':null,f.id!=='product-form'&&f.action!==document.getElementById('product-form').action).catch(function(){b.disabled=false;f.submit()})});
  function controls(f){var at=document.activeElement&&document.activeElement.id;load(sheet.dataset.url+'?'+new URLSearchParams(new FormData(f)).toString(),{},null,true).then(function(){var el=at&&document.getElementById(at);if(el)el.focus()}).catch(function(){})}
  sheet.addEventListener('click',function(e){var a=e.target.closest('[data-sheet-link]');if(!a||e.ctrlKey||e.metaKey||e.shiftKey)return;e.preventDefault();load(a.href,{},a.dataset.focus).catch(function(){location.href=a.href})});
  sheet.addEventListener('input',function(e){if(e.target.closest('#product-form'))live();if(e.target.id==='s-discount')sheet.querySelector('[data-discount-out]').textContent=e.target.value});
  sheet.addEventListener('change',function(e){var f=e.target.closest('[data-sheet-controls]');if(f){clearTimeout(timer);timer=setTimeout(function(){controls(f)},120)}});
  ready();
})();
</script>
@endpush
