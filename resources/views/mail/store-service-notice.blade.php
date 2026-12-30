<x-mail::message>
# {{ $heading }}

{{ $line }}

<x-mail::button :url="$url">
{{ $action }}
</x-mail::button>

{{ __('رقم الطلب:') }} {{ $reference }}

{{ __('مع التحية،') }}<br>
{{ __('فريق أثر') }}
</x-mail::message>
