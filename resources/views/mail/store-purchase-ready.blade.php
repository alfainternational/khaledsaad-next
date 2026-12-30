<x-mail::message>
# {{ $name ? 'مرحباً '.$name.'،' : 'مرحباً،' }}

تأكد الدفع، وحزمة **{{ $title }}** جاهزة للتنزيل من صفحة مشترياتك.

<x-mail::button :url="$url">
نزّل ملفاتك
</x-mail::button>

المبلغ: {{ $amount }}<br>
رقم الطلب: {{ $reference }}

مع التحية،<br>
فريق أثر
</x-mail::message>
