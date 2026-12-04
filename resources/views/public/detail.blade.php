@extends('layout')
@section('content')
@if($type==='courses')
    @php
        // Banner background: the featured picture or video, else the course image, else the brand colour.
        // A YouTube/Vimeo link cannot sit behind text, so it plays below the banner instead.
        $featuredType=$record->featured_media_type??null;
        $bannerVideo=$featuredType==='video'?($featured_media_url??null):null;
        $bannerImage=$featuredType==='image'?($featured_media_url??null):($record->image_path??null);
        $bannerAlt=$featuredType==='image'?($record->featured_alt??''):'';
        $courseFacts=array_filter([$record->level??null,!empty($record->duration_hours)?$record->duration_hours.' '.((float)$record->duration_hours===1.0?'hour':'hours'):null]);
    @endphp
    <section class="course-hero{{ ($bannerVideo||$bannerImage)?' has-media':'' }}" aria-labelledby="course-title">
        @if($bannerVideo)
            <video src="{{ $bannerVideo }}" class="course-hero-media" @if(!empty($featured_poster_url))poster="{{ $featured_poster_url }}"@endif muted loop playsinline preload="metadata" data-hero-video @if(!empty($record->featured_alt))aria-label="{{ $record->featured_alt }}"@else aria-hidden="true"@endif></video>
            <button type="button" class="course-hero-toggle" data-hero-video-toggle hidden><i class="fas fa-pause" aria-hidden="true"></i><span>Pause video</span></button>
        @elseif($bannerImage)
            <img src="{{ $bannerImage }}" class="course-hero-media" alt="{{ $bannerAlt }}" fetchpriority="high" decoding="async">
        @endif
        <div class="course-hero-copy">
            <a class="course-hero-back" href="/courses"><i class="fas fa-arrow-left" aria-hidden="true"></i> All courses</a>
            @if($courseFacts)<p class="course-hero-facts">{{ implode(' · ',$courseFacts) }}</p>@endif
            <h1 id="course-title">{{ $record->title }}</h1>
            @if(!empty($record->summary))<p class="course-hero-summary">{{ $record->summary }}</p>@endif
            <div class="course-hero-actions">@include('public.detail-actions')</div>
        </div>
    </section>
    @php
        // One item per line; bullets or numbers typed at the start of a line are dropped.
        $courseLines=fn($text)=>array_values(array_filter(array_map(fn($line)=>trim(preg_replace('/^\s*(?:[-•*–]|\d+[.)])\s*/u','',$line)),preg_split('/\R/u',(string)$text)),'strlen'));
        $outcomes=$courseLines($record->outcomes??'');
        $requirements=$courseLines($record->requirements??'');
        $about=trim((string)($record->description??''));
        $audience=trim((string)($record->audience??''));
    @endphp
    <div class="course-layout">
        <div class="course-main">
            @if($featuredType==='link')@include('partials.featured-media',['url'=>$featured_media_url??null,'type'=>'link','alt'=>$record->featured_alt??null])@endif
            @if($about!=='')
                <section class="course-section" aria-labelledby="course-about"><h2 id="course-about">About this course</h2><div class="prose">{{ $about }}</div></section>
            @endif
            @if($outcomes)
                <section class="course-section" aria-labelledby="course-outcomes"><h2 id="course-outcomes">What you’ll be able to do</h2>
                    <ul class="course-outcomes">@foreach($outcomes as $outcome)<li><i class="fas fa-check" aria-hidden="true"></i><span>{{ $outcome }}</span></li>@endforeach</ul>
                </section>
            @endif
            @if($audience!=='')
                <section class="course-section" aria-labelledby="course-audience"><h2 id="course-audience">Who this course is for</h2><div class="prose">{{ $audience }}</div></section>
            @endif
            @if($requirements)
                <section class="course-section" aria-labelledby="course-requirements"><h2 id="course-requirements">What you’ll need</h2>
                    <ul class="course-requirements">@foreach($requirements as $item)<li>{{ $item }}</li>@endforeach</ul>
                </section>
            @endif
        </div>
        <section class="course-glance" aria-labelledby="course-glance-title">
            <h2 id="course-glance-title">Course at a glance</h2>
            <dl>
                @if(!empty($record->level))<div><dt>Level</dt><dd>{{ $record->level }}</dd></div>@endif
                @if(!empty($record->duration_hours))<div><dt>Duration</dt><dd>{{ $record->duration_hours }} {{ (float)$record->duration_hours===1.0?'hour':'hours' }}</dd></div>@endif
                @if(!empty($programme))<div><dt>Programme</dt><dd><a href="/programs/{{ $programme->id }}">{{ $programme->title }}</a></dd></div>@endif
                @if(!empty($prerequisite))<div><dt>Complete first</dt><dd><a href="/courses/{{ $prerequisite->id }}">{{ $prerequisite->title }}</a></dd></div>@endif
                @if(!empty($certificate))<div><dt>Certificate</dt><dd>Awarded when you complete the course</dd></div>@endif
            </dl>
            <div class="course-glance-actions">@include('public.detail-actions')</div>
        </section>
    </div>
@else
<a href="/{{ $type }}">Back to {{ $type }}</a><h1>{{ $record->title }}</h1>@if(isset($record->summary))<p>{{ $record->summary }}</p>@endif<div class="prose">{{ $record->body??$record->description??'' }}</div>@if(isset($record->deadline))<p>Apply by {{ \Carbon\Carbon::parse($record->deadline)->format('d M Y') }}</p>@endif @if(isset($record->starts_at))<p>{{ $record->starts_at }} to {{ $record->ends_at }} · {{ $record->location }}</p>@endif
@include('public.detail-actions')
@endif
@endsection
