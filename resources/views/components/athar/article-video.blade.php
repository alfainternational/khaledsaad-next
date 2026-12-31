@props(['slug'])
@php($video = config('platform.article_videos')[$slug] ?? null)
@if($video && $video['id'])
@php($watch = 'https://www.youtube.com/watch?v='.$video['id'])
<section class="article-video" id="video" aria-labelledby="video-h">
    <h2 id="video-h">شاهد الشرح في {{ $video['minutes'] }} دقائق</h2>
    <div class="article-video-frame" data-video="{{ $video['id'] }}" data-title="{{ $video['title'] }}">
        <a href="{{ $watch }}" target="_blank" rel="noopener"><img src="{{ asset($video['poster']) }}" width="1280" height="720" alt="" loading="lazy"><span class="article-video-play" aria-hidden="true"></span><span class="sr-only">شغّل فيديو: {{ $video['title'] }}</span></a>
    </div>
    <p class="small muted">يعمل الفيديو من يوتيوب عند الضغط على التشغيل.</p>
</section>
<style>
.article-video{margin:0 0 32px}.article-video h2{font-size:22px;margin:0 0 12px}
.article-video-frame{position:relative;aspect-ratio:16/9;border-radius:14px;overflow:hidden;background:#202b2d}
.article-video-frame a,.article-video-frame img,.article-video-frame iframe{display:block;width:100%;height:100%;border:0;object-fit:cover}
.article-video-frame a:focus-visible{outline:3px solid #b94e27;outline-offset:-3px}
.article-video-play{position:absolute;left:5%;bottom:7%;width:76px;height:76px;border-radius:50%;background:#b94e27;transition:transform .2s}
.article-video-play:after{content:"";position:absolute;left:31px;top:23px;border:solid transparent;border-width:15px 0 15px 24px;border-left-color:#fff}
.article-video-frame a:hover .article-video-play{transform:scale(1.07)}
.article-video .sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
@media (prefers-reduced-motion:reduce){.article-video-play{transition:none}}
</style>
<x-athar.schema :data="['@type' => 'VideoObject', 'name' => $video['title'], 'description' => $video['description'], 'thumbnailUrl' => asset($video['poster']), 'uploadDate' => $video['published'], 'duration' => $video['duration'], 'embedUrl' => 'https://www.youtube-nocookie.com/embed/'.$video['id'], 'url' => $watch, 'inLanguage' => 'ar']" />
@push('scripts')
<script nonce="{{ $cspNonce }}">
document.querySelectorAll('[data-video]').forEach(function(box){box.querySelector('a').addEventListener('click',function(e){
  if(e.ctrlKey||e.metaKey||e.shiftKey)return;e.preventDefault();
  var f=document.createElement('iframe');f.src='https://www.youtube-nocookie.com/embed/'+encodeURIComponent(box.dataset.video)+'?autoplay=1&rel=0&hl=ar';
  f.title=box.dataset.title;f.allow='autoplay; encrypted-media; picture-in-picture; fullscreen';f.allowFullscreen=true;f.referrerPolicy='strict-origin-when-cross-origin';box.replaceChildren(f);f.focus();
})});
</script>
@endpush
@endif
