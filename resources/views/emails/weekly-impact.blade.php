<x-mail::message>
# {{ $package->title }}

**مهمتك هذا الأسبوع:** {{ $package->task }}

<x-mail::button :url="$toolUrl">
{{ $package->button }}
</x-mail::button>

@if($reading)
للقراءة إن أردت التفصيل: [{{ $reading['title'] }}]({{ $readingUrl }})
@endif

فريق أثر

<x-mail::subcopy>
وصلتك هذه الرسالة لأنك أكّدت اشتراكك في «أثر الأسبوعي». [غيّر اهتماماتك]({{ $manageUrl }}) أو [ألغِ الاشتراك]({{ $unsubscribeUrl }}).
</x-mail::subcopy>
</x-mail::message>
