{{-- رسوم التصميم الخطية؛ اللون من --accent في العنصر الحاوي. --}}
@props(['kind'])
@php($shapes = [
    'tools' => '<rect x="81" y="15" width="78" height="51" rx="6"/><path d="M92 25h56M95 54v-15m13 15V32m13 22V44m13 10V29m13 25V38"/><path d="M48 52h22m-11-11v22M175 41h27m-13-13v26"/><circle cx="34" cy="21" r="3"/><circle cx="210" cy="62" r="3"/>',
    'service' => '<rect x="85" y="18" width="70" height="49" rx="4"/><path d="M96 33h45M96 42h35M96 51h27M77 60l-23-17 15-19 16 12m70 27 25-19-15-20-10 10"/><circle cx="39" cy="28" r="4"/><path d="M195 55h24m-12-12v24"/>',
    'learn' => '<path d="M120 69V13M120 57C85 57 73 47 73 33c24 0 47 6 47 24Zm0-13c35 0 47-10 47-24-24 0-47 6-47 24Z"/><circle cx="120" cy="12" r="6"/><path d="M68 64h-35m175-36h-35M35 52v24m175-60v24"/><circle cx="34" cy="64" r="3"/><circle cx="208" cy="28" r="3"/>',
    'resources' => '<rect x="70" y="19" width="51" height="51" rx="4" transform="rotate(-8 95 45)"/><rect x="119" y="16" width="51" height="51" rx="4" transform="rotate(8 145 42)"/><path d="M82 31h28m-28 10h25m-25 11h16m48-22v24m-11-12h22"/><circle cx="40" cy="49" r="3"/><circle cx="200" cy="30" r="3"/><path d="M43 49h18m121-19h15"/>',
    'weekly' => '<rect x="71" y="19" width="98" height="52" rx="6"/><path d="m72 22 48 30 48-30M74 68l31-26m61 26-30-26"/><path d="M40 39h20m-12-8v16m138-12h19m-10-9v18"/><circle cx="33" cy="61" r="3"/><circle cx="216" cy="15" r="3"/>',
    'chart' => '<path d="M74 66V16m0 50h98M85 53l22-16 16 9 19-27 20 15"/><circle cx="107" cy="37" r="3"/><circle cx="142" cy="19" r="3"/><path d="M43 52H60m120-27h17M43 61h17m120-27h17"/>',
    'content' => '<rect x="83" y="13" width="75" height="59" rx="4"/><path d="M96 24h17v16H96Zm28 1h22m-22 8h16M96 48h49M96 57h41M96 65h25"/><path d="M53 24h21m-11-10v20m107 34h22"/><circle cx="202" cy="68" r="3"/>',
])
<svg viewBox="0 0 240 86" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 43H228M120 4V82" opacity=".13" stroke-dasharray="2 5"/><circle cx="120" cy="43" r="36" opacity=".18" stroke-dasharray="1 5"/>{!! $shapes[$kind] ?? $shapes['chart'] !!}</svg>
