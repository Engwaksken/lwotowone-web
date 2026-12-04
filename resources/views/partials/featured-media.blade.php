{{-- Hero (pages) or featured (courses) media. Expects $url, $type ('image'|'video'|'link'), optional $poster and $alt. For 'link', $url is a YouTube/Vimeo embed URL. Empty alt marks a picture as decorative. --}}
@if(!empty($url))
    <figure class="featured-media">
        @if(($type ?? null)==='link')
            <div class="lesson-video featured-media-embed"><iframe src="{{ $url }}" title="{{ !empty($alt) ? $alt : 'Featured video' }}" loading="lazy" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
        @elseif(($type ?? null)==='video')
            <video src="{{ $url }}" @if(!empty($poster))poster="{{ $poster }}"@endif controls playsinline preload="metadata" @if(!empty($alt))aria-label="{{ $alt }}"@endif></video>
        @else
            <img src="{{ $url }}" alt="{{ $alt ?? '' }}" loading="lazy" decoding="async">
        @endif
    </figure>
@endif
