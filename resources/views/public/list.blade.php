@extends('layout')
@php
    // The banner headline, intro, picture or video and colour are edited in Website pages (slug = this section).
    $listTitle=$heroTitle;$listLead=$heroLead;
    $listIcon=['programs'=>'fa-layer-group','courses'=>'fa-book-open','opportunities'=>'fa-briefcase','events'=>'fa-calendar-alt','posts'=>'fa-newspaper'][$type]??'fa-compass';
    $heroType=$sitePage->hero_media_type??null;
@endphp
@section('title',$listTitle.' | Lwotowone Enterprises Ltd')
@section('description',filled($sitePage->meta_description??null)?$sitePage->meta_description:\Illuminate\Support\Str::limit($listLead,160))
@section('content')
<x-page-hero size="compact" class="list-hero" :url="$heroType==='link'?null:$hero_media_url" :type="$heroType" :poster="$hero_poster_url" :alt="$sitePage->hero_alt??null" :color="$heroColor">
    <span class="page-hero-eyebrow">Discover your next step</span>
    <h1>{{ $listTitle }}</h1>
    <p class="page-hero-lead">{{ $listLead }}</p>
    @if($rows->total()>0)<p class="list-hero-count"><i class="fas {{ $listIcon }}" aria-hidden="true"></i> {{ $rows->total() }} {{ $rows->total()===1?'listing':'listings' }}</p>@endif
</x-page-hero>
<div class="page-section">
@if($heroType==='link'&&$hero_media_url)@include('partials.featured-media',['url'=>$hero_media_url,'type'=>'link','alt'=>$sitePage->hero_alt??null])@endif
<div class="public-list-grid{{ $type==='courses'?' course-grid':'' }}">
    @forelse($rows as $row)
        @php
            $chips=array_values(array_filter(match($type){
                'courses'=>[$row->level??null,!empty($row->duration_hours)?$row->duration_hours.' hours':null],
                'programs'=>[$row->category??null],
                'opportunities'=>[$row->type??null,!empty($row->deadline)?'Apply by '.\Carbon\Carbon::parse($row->deadline)->format('j M Y'):null],
                'events'=>[!empty($row->starts_at)?\Carbon\Carbon::parse($row->starts_at)->format('D j M, g:i a'):null],
                'posts'=>[!empty($row->created_at)?\Carbon\Carbon::parse($row->created_at)->format('j M Y'):null],
                default=>[],
            }));
            // Programme cards show the banner picture (or the video's poster) when there is one.
            $cardImage=$row->image_path??null;
            if($type==='programs'&&in_array($row->featured_media_type??null,['image','video'],true))$cardImage=\App\Services\FeaturedMedia::url($row->featured_media_type==='image'?$row->featured_media_path:($row->featured_poster_path??null));
            $place=$type==='opportunities'?trim(implode(' · ',array_filter([$row->organisation??null,$row->location??null]))):($row->location??null);
        @endphp
        <article class="list-card">
            <a class="list-card-link" href="/{{ $type }}/{{ $row->id }}">
                <span class="card-media">@if(!empty($cardImage))<img class="course-card-image" src="{{ $cardImage }}" alt="" loading="lazy">@else<i class="fas {{ $listIcon }}" aria-hidden="true"></i>@endif</span>
                <span class="card-body">
                    @if($chips)<span class="home-course-meta">@foreach($chips as $chip)<span>{{ $chip }}</span>@endforeach</span>@endif
                    <h3>{{ $row->title }}</h3>
                    <p>{{ \Illuminate\Support\Str::limit($row->summary??$row->description??$row->body??'',200) }}</p>
                    @if(!empty($place))<small><i class="fas fa-map-marker-alt" aria-hidden="true"></i> {{ $place }}</small>@endif
                    <em>View details &rarr;</em>
                </span>
            </a>
        </article>
    @empty
        <div class="empty">No published items available.</div>
    @endforelse
</div>
@include('partials.pagination',['rows'=>$rows,'hidePageCount'=>true])
</div>
@endsection
