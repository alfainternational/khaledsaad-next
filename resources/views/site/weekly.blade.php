@extends('layouts.platform')
@section('title', 'أثر الأسبوعي: مهمة واحدة وأداة واحدة كل أسبوع — أثر')
@section('description', 'اختر ما يهم مشروعك، وتصلك كل أسبوع رسالة واحدة: مهمة صغيرة، وأداة تنفّذها، ومقال قصير. شاهد الرسائل قبل أن تشترك.')
@if(request()->routeIs('weekly.manage'))@section('noindex', '1')@endif
@section('content')
@php($chosen = old('interests', $subscriber?->interests ?? array_keys($topics)))
<section class="page-hero"><div class="shell">
    <x-athar.breadcrumbs :items="[['أثر الأسبوعي', null]]" />
    <h1>مهمة واحدة لمشروعك كل أسبوع</h1>
    <p class="lead">رسالة قصيرة فيها مهمة، والأداة التي تنفّذها. تختار مواضيعها أنت، وتلغيها بضغطة.</p>
</div></section>
<section class="section-tight"><div class="shell weekly">
    <form class="lab" id="weekly" method="post" action="{{ $subscriber ? route('weekly.update', $subscriber->token) : route('newsletter.store') }}">
        @csrf @if($subscriber)@method('PUT')@else<input type="hidden" name="source" value="weekly"><input class="sr-only" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">@endif
        @if(session('newsletter'))<x-athar.alert type="success">{{ session('newsletter') }}</x-athar.alert>@endif
        @if($errors->any())<x-athar.alert type="error">{{ $errors->first() }}</x-athar.alert>@endif
        <fieldset class="weekly-topics"><legend>ما الذي يهمك الآن؟</legend>
            @foreach($topics as $key => $title)<label><input type="checkbox" name="interests[]" value="{{ $key }}" @checked(in_array($key, (array) $chosen, true))><span>{{ $title }}</span></label>@endforeach
        </fieldset>
        @unless($subscriber)<div class="field"><label for="weekly-email">بريدك الإلكتروني</label><input id="weekly-email" name="email" type="email" autocomplete="email" required value="{{ old('email', $email) }}"></div>@endunless
        <button class="btn btn-primary btn-block" type="submit">{{ $subscriber ? 'احفظ اهتماماتي' : 'اشترك مجاناً' }}</button>
        <p class="small muted">{{ $subscriber ? 'إن لم تختر شيئاً تصلك كل المواضيع.' : 'تصلك أولاً رسالة تأكيد، ولا نرسل شيئاً قبل أن تضغط عليها.' }}@if($subscriber) <a href="{{ route('newsletter.unsubscribe', $subscriber->token) }}" rel="nofollow">ألغِ الاشتراك</a>@endif</p>
        <p class="small weekly-follow"><span>تفضّل المتابعة بدل البريد؟</span> @foreach(config('platform.social') as $name => $url)<a href="{{ $url }}" rel="me noopener" target="_blank">{{ $name }}</a>@endforeach</p>
    </form>
    <div class="weekly-preview"><h2>هذا ما سيصلك</h2>
        @foreach($packages as $package)<article data-topic="{{ $package->topic }}" style="--dot:var(--map-{{ $package->topic }})"><small>{{ $topics[$package->topic] }}</small><h3>{{ $package->subject }}</h3><p>{{ $package->task }}</p><span>{{ $package->button }}</span></article>@endforeach
        <p class="muted" data-none hidden>اختر موضوعاً واحداً على الأقل لترى رسائله.</p>
    </div>
</div></section>
@endsection
@push('scripts')<script nonce="{{ $cspNonce }}">
(function(){var f=document.getElementById('weekly'),items=document.querySelectorAll('.weekly-preview [data-topic]'),none=document.querySelector('[data-none]');
function show(){var on=[].filter.call(f.querySelectorAll('[name="interests[]"]'),function(c){return c.checked}).map(function(c){return c.value}),n=0;items.forEach(function(a){a.hidden=on.indexOf(a.dataset.topic)<0;if(!a.hidden)n++});none.hidden=n>0}
f.addEventListener('change',show);show()})();
</script>@endpush
