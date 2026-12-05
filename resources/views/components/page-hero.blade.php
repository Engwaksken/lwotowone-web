{{--
    Full-width banner with the text over it. The background is an uploaded picture or a silent looping video
    (with a pause button, still for people who prefer reduced motion), else $fallbackImage, else the brand colour.
    A YouTube/Vimeo link cannot sit behind text: pages show it below the banner instead.
    size: 'large' (home), 'medium' (pages and details) or 'compact' (listings and legal pages).
    color: an optional #rrggbb banner colour (from Website pages) used instead of the brand colour.
    An optional `aside` slot sits beside the text on wide screens (the home page's "Happening now" card).
--}}
@props(['url'=>null,'type'=>null,'poster'=>null,'alt'=>null,'fallbackImage'=>null,'size'=>'medium','labelledby'=>null,'color'=>null])
@php
    $heroVideo=$type==='video'&&!empty($url)?$url:null;
    $heroImage=$type==='image'&&!empty($url)?$url:(!$heroVideo&&!empty($fallbackImage)?$fallbackImage:null);
    $heroAlt=$type==='image'&&!empty($url)?($alt??''):'';
    $heroColor=is_string($color)&&preg_match('/^#[0-9a-fA-F]{6}$/',$color)?$color:null;
@endphp
<section {{ $attributes->class(['page-hero','page-hero-'.$size,'has-media'=>$heroVideo||$heroImage,'has-aside'=>isset($aside)]) }} @if($labelledby)aria-labelledby="{{ $labelledby }}"@endif @if($heroColor)style="--hero-color:{{ $heroColor }}"@endif>
    @if($heroVideo)
        <video src="{{ $heroVideo }}" class="page-hero-media" @if(!empty($poster))poster="{{ $poster }}"@endif muted loop playsinline preload="metadata" data-hero-video @if(!empty($alt))aria-label="{{ $alt }}"@else aria-hidden="true"@endif></video>
        <button type="button" class="page-hero-toggle" data-hero-video-toggle hidden><i class="fas fa-pause" aria-hidden="true"></i><span>Pause video</span></button>
    @elseif($heroImage)
        <img src="{{ $heroImage }}" alt="{{ $heroAlt }}" class="page-hero-media" fetchpriority="high" decoding="async">
    @endif
    <div class="page-hero-inner">
        <div class="page-hero-copy">{{ $slot }}</div>
        @isset($aside)<div class="page-hero-aside">{{ $aside }}</div>@endisset
    </div>
</section>
