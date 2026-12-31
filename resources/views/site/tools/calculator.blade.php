@extends('layouts.platform')
@php($pricingTitles = ['product-price' => 'حاسبة تسعير المنتجات مجاناً: سعر البيع وهامش الربح — أثر', 'discount-impact' => 'حاسبة الخصم: كم يبقى من ربحك بعد التخفيض؟ — أثر', 'monthly-break-even' => 'حاسبة نقطة التعادل: كم طلباً يغطي مصاريفك الشهرية؟ — أثر', 'freelance-rate' => 'حاسبة تسعير المستقل: كم سعر ساعتك ومشروعك؟ — أثر'])
@php($isPricing = isset($pricingTitles[$tool->slug]))
@section('title', $pricingTitles[$tool->slug] ?? $tool->name.' — المختبر — أثر')
@section('description', $tool->description)
@section('content')
<x-athar.schema :data="['@type' => 'WebApplication', 'name' => $tool->name, 'description' => $tool->description, 'url' => route('tools.calculator', $tool->slug), 'inLanguage' => 'ar', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'isAccessibleForFree' => true, 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'], 'publisher' => ['@type' => 'Organization', 'name' => 'أثر', 'url' => route('home')]]" />
<section class="page-hero"><div class="shell">
    <x-athar.breadcrumbs :items="[['المختبر', route('tools.index')], [$tool->name, null]]" />
    <span class="kicker">{{ $tool->category }} · حاسبة مجانية</span>
    <h1>{{ $tool->name }}</h1>
    <p class="lead">{{ $tool->description }}</p>
    <nav class="filters" aria-label="الحاسبات">@foreach($calculators as $c)<a href="{{ route('tools.calculator', $c->slug) }}" @if($c->slug === $tool->slug) aria-current="true" @endif>{{ $c->name }}</a>@endforeach</nav>
</div></section>
<section class="section-tight"><div class="shell tool-layout calc-layout" id="calc" data-calc="{{ $tool->slug }}">
    <form class="lab" method="get" action="{{ route('tools.calculator', $tool->slug) }}" id="calc-form">
        <h2 style="font-size:22px">الأرقام</h2>
        <div class="lab-fields">
            @foreach($tool->fields() as $field)
            <div class="field"><label for="f-{{ $field['key'] }}">{{ $field['label'] }}</label><input id="f-{{ $field['key'] }}" name="{{ $field['key'] }}" type="number" step="any" min="0" value="{{ $input[$field['key']] }}" data-calc-input="{{ $field['key'] }}"></div>
            @endforeach
        </div>
        <div class="btn-row"><button class="btn btn-secondary" type="submit">احسب</button>@if($isPricing)<button class="btn btn-secondary" type="button" id="calc-clear" hidden>امسح المثال</button>@endif<span class="small muted">{{ $isPricing ? ($tool->slug === 'product-price' ? 'الأرقام المعبأة مثال لطلب من قطعة واحدة. اكتب أرقامك وتتحدث النتيجة فوراً.' : 'الأرقام المعبأة مثال. اكتب أرقامك وتتحدث النتيجة فوراً.') : 'النتيجة تتحدث فوراً وأنت تكتب.' }}</span></div>
    </form>
    <div class="stack" style="gap:16px">
        <div class="card calc-result" id="calc-result" data-calc-result>
            <x-athar.kicker>{{ $result['label'] }}</x-athar.kicker>
            <div class="calc-headline" data-headline>{{ $result['headline'] }}</div>
            <table class="table calc-table"><tbody data-rows>@foreach($result['rows'] as [$k, $v])<tr><th scope="row">{{ $k }}</th><td>{{ $v }}</td></tr>@endforeach</tbody></table>
            <h3 style="font-size:17px;margin-top:12px">ماذا يعني الرقم</h3><p data-meaning>{{ $result['meaning'] }}</p>
            <h3 style="font-size:17px">{{ $isPricing ? ($tool->slug === 'product-price' ? 'قبل اعتماد السعر' : 'انتبه') : 'المعيار المرجعي' }}</h3><p class="muted small" data-benchmark>{{ $result['benchmark'] }}</p>
            <textarea class="sr-only" id="calc-copy" readonly aria-hidden="true" tabindex="-1">{{ $result['label'] }}: {{ $result['headline'] }}
@foreach($result['rows'] as [$k, $v]){{ $k }}: {{ $v }}
@endforeach{{ $result['meaning'] }}</textarea>
            <div class="btn-row"><button class="btn btn-secondary" type="button" data-copy-target="#calc-copy">نسخ النتيجة</button>@if($isPricing)<button class="btn btn-secondary" type="button" id="calc-share" hidden>شارك النتيجة</button>@endif</div>
        </div>
        @if($tool->slug === 'product-price')
        <div class="side-box"><h3>كم تدفع لجذب عميل؟</h3><p class="small muted" style="margin:0">الربح المتبقي من الطلب هو أقصى ما يمكنك إنفاقه على جذب عميل جديد دون خسارة في الطلب الأول. إذا كتبت تكلفة التسويق في الحقول، فقد خُصمت من هذا الربح، فلا تحسبها مرتين. جرّب المبلغ في <a href="{{ route('tools.simulator') }}">محاكي الحملة</a> قبل الإنفاق.</p></div>
        @elseif($isPricing)
        <div class="side-box"><h3>{{ $tool->slug === 'freelance-rate' ? 'تبيع منتجات أيضاً؟' : 'لا تعرف تكلفة الطلب؟' }}</h3><p class="small muted" style="margin:0">اجمعها وحدد سعرك في <a href="{{ route('tools.calculator', 'product-price') }}">حاسبة تسعير المنتجات</a>.</p></div>
        @else
        <div class="side-box"><h3>كيف تُستخدم مع بقية المختبر</h3><p class="small muted" style="margin:0">احسب الرقم هنا، ثم ضعه في <a href="{{ route('tools.show', 'campaign-brief-builder') }}">موجز الحملة</a> كقاعدة إيقاف، أو جرّبه في <a href="{{ route('tools.simulator') }}">محاكي الحملة</a> قبل الإنفاق.</p></div>
        @endif
    </div>
</div></section>
@if($tool->slug === 'product-price')
@include('partials.pricing-faq')
<x-athar.service-offer slug="pricing-profit-kit" lead="عندك أكثر من منتج؟" />
@elseif($isPricing)
<x-athar.service-offer :slug="$tool->slug === 'freelance-rate' ? 'freelancer-client-kit' : 'pricing-profit-kit'" :lead="$tool->slug === 'freelance-rate' ? 'حددت سعرك. كيف تعرضه على العميل؟' : 'عندك أكثر من منتج؟'" />
@else
<x-athar.service-offer :slug="$tool->slug === 'conversion-sample' ? 'sales-page-review' : 'pricing-review'" lead="تريد أن نحسبها لك على منتجاتك؟" />
@endif
@endsection
@push('scripts')
@include('partials.asset-actions-script')
<script nonce="{{ $cspNonce }}">
(function(){
  var root=document.getElementById('calc'),slug=root.dataset.calc,inputs={};
  document.querySelectorAll('[data-calc-input]').forEach(function(i){inputs[i.dataset.calcInput]=i});
  var fmt=function(n,d){return Number(n).toLocaleString('en-US',{maximumFractionDigits:d===undefined?0:d,minimumFractionDigits:d||0})};
  var val=function(k){var v=parseFloat(inputs[k]&&inputs[k].value);return isNaN(v)?0:v};
  // Same formulas as App\Domain\Lab\Services\Calculators (server) — keep both in sync.
  var calc={
    'cac':function(){var s=val('spend'),c=val('customers'),cac=c>0?s/c:null;return {h:cac===null?'—':fmt(cac,1)+' ريال',rows:[['الإنفاق',fmt(s)+' ريال'],['العملاء الجدد',fmt(c)],['CAC',cac===null?'—':fmt(cac,1)+' ريال']],m:cac===null?'أدخل عدد عملاء أكبر من صفر.':'كل عميل جديد كلّفك '+fmt(cac,1)+' ريالاً تسويقياً. الرقم بلا معنى وحده: قارنه بهامش الربح من العميل الواحد وبقيمته الدائمة (LTV).'}},
    'ltv':function(){var a=val('avg_order'),p=val('orders_per_year'),y=val('years'),m=val('margin')/100,cac=val('cac'),ltv=a*p*y*m,r=cac>0?ltv/cac:null;var v=r===null?'':(r>=3?'نسبة صحية (≥ 3).':(r>=1?'نسبة ضعيفة (1–3): تربح لكن النمو بطيء ومكلف.':'تخسر على كل عميل: خفّض CAC أو ارفع التكرار والهامش.'));return {h:fmt(ltv)+' ريال',rows:[['الإيراد من العميل',fmt(a*p*y)+' ريال'],['هامش الربح',Math.round(m*100)+'٪'],['LTV',fmt(ltv)+' ريال'],['LTV : CAC',r===null?'— (أدخل CAC)':fmt(r,1)+' : 1']],m:'العميل الواحد يترك لك '+fmt(ltv)+' ريالاً ربحاً إجمالياً طوال علاقته بك. '+v+' أكبر رافعة عادةً هي عدد الطلبات في السنة، لا السعر.'}},
    'roas':function(){var rev=val('revenue'),s=val('spend'),m=val('margin')/100,roas=s>0?rev/s:null,be=m>0?1/m:null;var v=roas===null||be===null?'':(roas>=be*1.3?'الإعلانات مربحة بعد التكلفة.':(roas>=be?'على نقطة التعادل تقريباً: أي ارتفاع في التكلفة يحوّلها إلى خسارة.':'الإعلانات تخسر: كل ريال إعلان يعيد أقل من تكلفته بعد هامش الربح.'));return {h:roas===null?'—':fmt(roas,2)+'×',rows:[['الإيراد',fmt(rev)+' ريال'],['الإنفاق',fmt(s)+' ريال'],['ROAS',roas===null?'—':fmt(roas,2)+'×'],['نقطة التعادل',be===null?'—':fmt(be,2)+'× (1 ÷ الهامش)']],m:roas===null?'أدخل إنفاقاً أكبر من صفر.':'كل ريال إعلان أعاد '+fmt(roas,2)+' ريالاً إيراداً. '+v}},
    'conversion-sample':function(){var vis=val('visitors'),con=val('conversions'),lift=val('lift')/100,rate=vis>0?con/vis:null,n=null;if(rate!==null&&rate>0&&rate<1&&lift>0){var d=rate*lift;n=Math.ceil(16*rate*(1-rate)/(d*d))}return {h:rate===null?'—':fmt(rate*100,2)+'٪',rows:[['الزيارات',fmt(vis)],['التحويلات',fmt(con)],['معدل التحويل',rate===null?'—':fmt(rate*100,2)+'٪'],['العينة لكل نسخة',n===null?'—':fmt(n)+' زيارة']],m:rate===null?'أدخل زيارات أكبر من صفر.':'من كل 100 زائر يتحوّل '+fmt(rate*100,1)+'. لكشف تحسين نسبي قدره '+Math.round(lift*100)+'٪ تحتاج '+(n===null?'—':fmt(n))+' زيارة لكل نسخة قبل أن تحكم؛ قبل ذلك الفرق ضجيج.'}}
  };
  calc['product-price']=function(){
    var pos=function(k){return Math.max(0,val(k))},c=pos('cost')+pos('packaging')+pos('shipping')+pos('marketing')+pos('returns')+pos('other'),f=pos('fees')/100,m=pos('margin')/100,p=pos('price');
    var up=function(n){return Math.ceil(Number((n*100).toFixed(6)))/100};
    var be=c>0&&f<1?up(c/(1-f)):null,t=c>0&&f+m<1?up(c/(1-f-m)):null,g=c>0&&p>0?Math.round((p*(1-f)-c)*100)/100:null;
    var msg=c<=0?'أدخل تكلفة المنتج أولاً.':t===null?'مجموع الرسوم والهامش يبلغ 100٪ أو أكثر، ولا يوجد سعر يحقق ذلك. خفّض أحدهما.':g===null?'هذا السعر يغطي التكلفة والرسوم ويترك لك الهامش الذي طلبته.':g<0?'تخسر '+fmt(-g,2)+' في كل طلب بسعرك الحالي.':p>=t?'سعرك الحالي يحقق هدفك، ويترك لك '+fmt(g,2)+' من كل طلب.':'سعرك الحالي يترك لك '+fmt(g,2)+' من كل طلب، وهو أقل من هدفك.';
    return {h:t===null?'—':fmt(t,2),rows:[['تكاليف الطلب قبل رسوم الدفع',fmt(c,2)],['أقل سعر يغطي هذه التكاليف',be===null?'—':fmt(be,2)],['ربح الطلب بسعرك الحالي',g===null?'— (أدخل سعرك)':fmt(g,2)],['هامشك الحالي',g===null?'—':fmt(g/p*100,1)+'٪']],m:msg};
  };
  var up=function(n){return Math.ceil(Number((n*100).toFixed(6)))/100},pos=function(k){return Math.max(0,val(k))},r2=function(n){return (n<0?-1:1)*Math.round(Number((Math.abs(n)*100).toFixed(6)))/100},whole=function(n){return Math.ceil(Number(n.toFixed(6)))};
  calc['discount-impact']=function(){
    var p=pos('price'),c=pos('cost'),f=pos('fees')/100,d=pos('discount')/100,o=pos('orders'),ok=p>0&&c>0&&f<1&&d<1,np=ok?p*(1-d):null,b=ok?r2(p*(1-f)-c):null,a=ok?r2(np*(1-f)-c):null,cmp=ok&&b>0&&a>0,need=cmp&&o>0?whole(o*b/a):null,x=cmp?(b/a-1)*100:null;
    var msg=!ok?'أدخل السعر والتكلفة، ونسبة خصم ورسوم أقل من 100٪.':b<=0?'سعرك قبل الخصم لا يترك ربحاً. راجع السعر أو التكلفة قبل أي عرض.':a<=0?'هذا الخصم يأخذ كل ربح الطلب. زيادة المبيعات لن تعوضه، فاختر خصماً أصغر.':x<0.05?'لا يغيّر هذا الخصم ربح الطلب.':'لتجمع الربح نفسه تحتاج إلى طلبات أكثر بنحو '+fmt(x,1)+'٪. هل تتوقع هذه الزيادة فعلاً؟';
    return {h:a===null?'—':fmt(a,2),rows:[['السعر بعد الخصم',np===null?'—':fmt(r2(np),2)],['ربح الطلب قبل الخصم',b===null?'—':fmt(b,2)],['نقص ربح الطلب',ok&&b>0?fmt((b-a)/b*100,1)+'٪':'—'],['الطلبات اللازمة للربح نفسه',need===null?'—':fmt(need)]],m:msg};
  };
  calc['monthly-break-even']=function(){
    var x=pos('fixed'),g=pos('goal'),p=pos('price'),c=pos('cost'),f=pos('fees')/100,ok=p>0&&c>0&&x+g>0,u=ok?r2(p*(1-f)-c):null,n=u>0?whole((x+g)/u):null,left=n===null?null:r2(n*u-x);
    var msg=!ok?'أدخل مصاريفك الشهرية وسعر الطلب وتكلفته.':n===null?'كل طلب لا يترك ربحاً، فلا يوجد عدد طلبات يغطي مصاريفك. ارفع السعر أو خفّض التكلفة أولاً.':'عند '+fmt(n)+' طلب في الشهر تغطي مصاريفك ويبقى لك '+fmt(left,2)+'. قارن العدد بمبيعاتك الحالية.';
    return {h:n===null?'—':fmt(n),rows:[['ربح الطلب الواحد',u===null?'—':fmt(u,2)],['المبيعات المطلوبة في الشهر',n===null?'—':fmt(n*p,2)],['متوسط الطلبات في اليوم',n===null?'—':fmt(n/30,1)],['يبقى لك بعد المصاريف',left===null?'—':fmt(left,2)]],m:msg};
  };
  calc['freelance-rate']=function(){
    var need=pos('income')+pos('expenses'),h=pos('hours'),f=pos('fees')/100,t=pos('project_hours')*(1+pos('revisions')/100),hr=need>0&&h>0&&f<1?need/(1-f)/h:null,p=hr!==null&&t>0?up(hr*t):null;
    var msg=hr===null?'أدخل دخلك المطلوب وساعاتك المدفوعة، ورسوماً أقل من 100٪.':p===null?'هذا أقل سعر للساعة يحقق الدخل الذي كتبته إذا بعت كل ساعاتك المدفوعة.':'مشروع يحتاج '+fmt(t,1)+' ساعة مع التعديلات لا يقل سعره عن '+fmt(p,2)+'.';
    return {h:hr===null?'—':fmt(up(hr),2),rows:[['المطلوب شهرياً بعد الرسوم',fmt(need,2)],['المطلوب شهرياً قبل الرسوم',hr===null?'—':fmt(up(need/(1-f)),2)],['ساعات المشروع مع التعديلات',fmt(t,1)],['أقل سعر للمشروع',p===null?'—':fmt(p,2)]],m:msg};
  };
  function query(){var q=new URLSearchParams();Object.keys(inputs).forEach(function(k){q.set(k,inputs[k].value)});return location.pathname+'?'+q.toString()}
  var share=document.getElementById('calc-share');if(share){share.hidden=false;share.addEventListener('click',function(){var url=location.origin+query();if(navigator.share){navigator.share({title:document.querySelector('h1').textContent,url:url}).catch(function(){});return}(navigator.clipboard?navigator.clipboard.writeText(url):Promise.reject()).then(function(){share.textContent='✓ نُسخ الرابط'},function(){window.prompt('انسخ الرابط',url)}).then(function(){setTimeout(function(){share.textContent='شارك النتيجة'},1500)})})}
  function render(){var fn=calc[slug];if(!fn)return;var r=fn();var h=root.querySelector('[data-headline]');h.textContent=r.h;var tb=root.querySelector('[data-rows]');tb.innerHTML='';r.rows.forEach(function(row){var tr=document.createElement('tr'),th=document.createElement('th'),td=document.createElement('td');th.scope='row';th.textContent=row[0];td.textContent=row[1];tr.appendChild(th);tr.appendChild(td);tb.appendChild(tr)});root.querySelector('[data-meaning]').textContent=r.m;
    var copy=document.getElementById('calc-copy');copy.value=root.querySelector('.kicker').textContent+': '+r.h+'\n'+r.rows.map(function(x){return x[0]+': '+x[1]}).join('\n')+'\n'+r.m}
  Object.keys(inputs).forEach(function(k){inputs[k].addEventListener('input',render)});
  var clear=document.getElementById('calc-clear');if(clear){clear.hidden=false;clear.addEventListener('click',function(){Object.keys(inputs).forEach(function(k){inputs[k].value=''});render();inputs[Object.keys(inputs)[0]].focus()})}
  document.getElementById('calc-form').addEventListener('submit',function(e){e.preventDefault();render();try{var q=new URLSearchParams();Object.keys(inputs).forEach(function(k){q.set(k,inputs[k].value)});history.replaceState(null,'',location.pathname+'?'+q.toString())}catch(err){}});
})();
</script>
@endpush
