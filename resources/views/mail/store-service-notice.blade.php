<x-mail::message>
# {{ $heading }}

{{ $line }}

<x-mail::button :url="$url">
{{ $action }}
</x-mail::button>

رقم الطلب: {{ $reference }}

مع التحية،<br>
فريق أثر
</x-mail::message>
