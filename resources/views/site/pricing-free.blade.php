@extends('layouts.platform')
@section('title', 'مجاني بالكامل — أثر')
@section('description', 'كل دروس أثر وأدواتها وقوالبها وحزمها وخدماتها مجانية الآن لأصحاب الأعمال والمسوّقين، بلا اشتراك ولا بيانات دفع.')
@section('content')
@php($storeOpen = \App\Domain\Store\Models\StoreProduct::anyPublished())
@php($faq = [
    ['هل أحتاج إلى بطاقة دفع أو اشتراك؟', 'لا. الموقع مجاني الآن، ولا نطلب بيانات دفع.'],
    ['هل هناك حد للطلبات المجانية؟', 'نعم، '.\App\Support\FreeMode::ordersPerUser().' طلبًا من المتجر لكل حساب. بعدها يظهر لك سعر أي طلب جديد قبل أن تؤكده. الدروس والحاسبات والقوالب بلا حد.'],
    ['إلى متى يستمر ذلك؟', 'لم نحدد موعدًا لإعادة الأسعار. وإذا أعدناها، فلن نطلب منك ثمن ما حصلت عليه مجانًا.'],
    ['لماذا أحتاج إلى حساب؟', 'لحفظ مشروعك وتقدمك وملفاتك وطلباتك. الدروس والحاسبات والقوالب تعمل بلا حساب.'],
    ['ما حدود ميزات الذكاء الاصطناعي؟', 'يُضاف إلى حسابك '.$credits.' رصيد كل شهر، وتظهر تكلفة كل تشغيل قبل تنفيذه. التوليد بالقواعد والحاسبات لا يستهلك رصيدًا.'],
    ['كيف أحصل على الشهادة؟', 'أكمل دروس المسار بحفظ أصولها والإجابة عن أسئلة القرار، ثم سجّل نتيجة واقعية واحدة على الأقل. تصدر الشهادة مجانًا ومعها رابط تحقق عام، وهي لا تمثل اعتمادًا مهنيًا خارجيًا.'],
])
<x-athar.schema :data="['@type' => 'FAQPage', 'mainEntity' => collect($faq)->map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]])->all()]" />
<section class="page-hero"><div class="shell"><x-athar.breadcrumbs :items="[['مجاني بالكامل', null]]" /><span class="kicker">بلا اشتراك ولا بيانات دفع</span><h1>كل ما في أثر مجاني الآن.</h1><p>الدروس والأدوات والحزم والخدمات، ومعها مزايا الخطة الاحترافية.</p></div></section>
<section class="section-tight"><div class="narrow"><div class="grid grid-2 pricing-plans">
<article class="card"><span class="kicker">تعمل بها بنفسك</span><h2>الدروس والأدوات</h2><ul><li>كل المسارات والدروس والقوالب</li><li>الحاسبات والمولدات</li><li>{{ $credits }} رصيد ذكاء اصطناعي كل شهر</li><li>حفظ المشاريع والأصول</li><li>شهادات إكمال بتحقق عام</li></ul><a class="btn btn-primary" href="{{ route('register') }}">أنشئ حسابك</a></article>
@if($storeOpen)<article class="card"><span class="kicker">ننجزها لك</span><h2>الخدمات والحزم</h2><ul><li>خدمات مكتوبة لمشروعك بموعد تسليم معلن</li><li>جولة تعديل واحدة مع كل خدمة</li><li>ملفات إكسل ووورد جاهزة للتنزيل</li><li>نقبل عددًا محدودًا من طلبات الخدمات لنلتزم بالموعد</li></ul><a class="btn btn-primary" href="{{ route('store.index') }}">تصفّح الخدمات والحزم</a></article>@endif
</div>
<section class="card" style="margin-top:24px"><h2>هل لديك عمل أكبر من ذلك؟</h2><p>أثر من عمل خالد سعد. إذا كنت تبحث عن تعاون أو مشروع لشركتك، فاكتب ما تحتاجه وسنرد على بريدك.</p><div class="btn-row"><a class="btn btn-secondary" href="{{ route('contact') }}">تواصل مع خالد</a><a class="btn btn-text" href="{{ route('about') }}">عن أثر وخالد سعد</a></div></section>
<section class="card faq" style="margin-top:24px"><h2>أسئلة شائعة</h2>
@foreach($faq as [$question, $answer])<details><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>
@endforeach
</section></div></section>
@endsection
