@if(! \App\Support\FreeMode::on())
@php($shown = \App\Support\LocalPrice::currency(request()))
<form class="footer-currency" id="currency" method="post" action="{{ route('currency.store') }}">@csrf
    <label for="currency-select">{{ __('عملة عرض الأسعار') }}</label>
    <select id="currency-select" name="currency"><option value="auto">{{ __('حسب بلدي') }}</option>@foreach(config('currencies.list') as $code => $currency)<option value="{{ $code }}" @selected($shown === $code)>{{ $currency[app()->getLocale()] ?? $currency['en'] }} ({{ $code }})</option>@endforeach</select>
    <button class="btn btn-secondary" type="submit">{{ __('تغيير') }}</button>
</form>
@endif
