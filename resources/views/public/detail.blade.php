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
    @if($featuredType==='link')@include('partials.featured-media',['url'=>$featured_media_url??null,'type'=>'link','alt'=>$record->featured_alt??null])@endif
    @if(!empty($record->body??$record->description??null))<div class="prose course-body">{{ $record->body??$record->description }}</div>@endif
@else
<a href="/{{ $type }}">Back to {{ $type }}</a><h1>{{ $record->title }}</h1>@if(isset($record->summary))<p>{{ $record->summary }}</p>@endif<div class="prose">{{ $record->body??$record->description??'' }}</div>@if(isset($record->deadline))<p>Apply by {{ \Carbon\Carbon::parse($record->deadline)->format('d M Y') }}</p>@endif @if(isset($record->starts_at))<p>{{ $record->starts_at }} to {{ $record->ends_at }} · {{ $record->location }}</p>@endif
@include('public.detail-actions')
@endif
@endsection
