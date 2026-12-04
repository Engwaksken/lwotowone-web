{{-- Hero (pages) or featured (courses) media. Expects $url, $type ('image'|'video'), optional $poster and $alt. Empty alt marks the media as decorative. --}}
@if(!empty($url))
    <figure class="featured-media">
        @if(($type ?? null)==='video')
            <video src="{{ $url }}" @if(!empty($poster))poster="{{ $poster }}"@endif controls playsinline preload="metadata" @if(!empty($alt))aria-label="{{ $alt }}"@endif></video>
        @else
            <img src="{{ $url }}" alt="{{ $alt ?? '' }}" loading="lazy" decoding="async">
        @endif
    </figure>
@endif
