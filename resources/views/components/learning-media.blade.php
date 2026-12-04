@props(['url','type'=>'document','title'=>'Learning content','external'=>false,'preload'=>'metadata'])
@php
    $embed=null;
    if($type==='video')$embed=\App\Services\VideoEmbed::url($url);
@endphp
@if($type==='video')
    @if($embed)<div class="lesson-video"><iframe src="{{ $embed }}" title="{{ $title }} video" loading="lazy" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
    @else<video class="resource-video" controls controlslist="nodownload noplaybackrate" disablepictureinpicture playsinline preload="{{ $preload }}" aria-label="{{ $title }}"><source src="{{ $url }}">Your browser cannot play this video.</video>@endif
@elseif($type==='audio')
    <audio class="resource-audio" controls preload="{{ $preload }}" aria-label="{{ $title }}"><source src="{{ $url }}">Your browser cannot play this audio.</audio>
@elseif($type==='image')
    <img class="resource-image-viewer" src="{{ $url }}" alt="{{ $title }}" loading="lazy">
@elseif(in_array($type,['pdf','text']))
    <div class="resource-document-viewer"><iframe src="{{ $url }}{{ $type==='pdf'?'#toolbar=0&navpanes=0':'' }}" title="{{ $title }} document" loading="lazy" @if($external)sandbox referrerpolicy="no-referrer"@endif></iframe></div>
@endif
@if($external||$type==='document')<p><a class="button secondary small" href="{{ $url }}" target="_blank" rel="noopener noreferrer">Open {{ $type==='document'?'document':'content' }}</a></p>@endif
