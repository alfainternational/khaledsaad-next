{{-- أيقونة المسار في خريطة النمو --}}
@props(['path'])
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ \App\Domain\Growth\Services\GrowthMap::ICONS[$path] ?? \App\Domain\Growth\Services\GrowthMap::ICONS['pricing'] }}"/></svg>
