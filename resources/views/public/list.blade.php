@extends('layout')
@php
    $listTitle=['programs'=>'Programmes','posts'=>'Stories'][$type]??ucfirst($type);
    [$listIcon,$listLead]=match($type){
        'programs'=>['fa-layer-group','Pathways in farming, trades and enterprise. Each programme brings together short courses, mentoring and support.'],
        'courses'=>['fa-book-open','Short, hands-on courses built around real work. Learn at your pace and earn a certificate when you finish.'],
        'opportunities'=>['fa-briefcase','Jobs, placements and enterprise openings from our partners. Apply before the deadline.'],
        'events'=>['fa-calendar-alt','Open days, workshops and meet-ups where you can learn, ask questions and meet others.'],
        'posts'=>['fa-newspaper','Stories from learners, mentors and communities putting new skills to work.'],
        default=>['fa-compass','Discover your next step.'],
    };
@endphp
@section('title',$listTitle.' | Lwotowone Enterprises Ltd')
@section('description',$listLead)
@section('content')
<x-page-hero size="compact" class="list-hero">
    <span class="page-hero-eyebrow">Discover your next step</span>
    <h1>{{ $listTitle }}</h1>
    <p class="page-hero-lead">{{ $listLead }}</p>
    @if($rows->total()>0)<p class="list-hero-count"><i class="fas {{ $listIcon }}" aria-hidden="true"></i> {{ $rows->total() }} {{ $rows->total()===1?'listing':'listings' }}</p>@endif
</x-page-hero>
<div class="page-section">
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
            $place=$type==='opportunities'?trim(implode(' · ',array_filter([$row->organisation??null,$row->location??null]))):($row->location??null);
        @endphp
        <article class="list-card">
            <a class="list-card-link" href="/{{ $type }}/{{ $row->id }}">
                <span class="card-media">@if(!empty($row->image_path))<img class="course-card-image" src="{{ $row->image_path }}" alt="" loading="lazy">@else<i class="fas {{ $listIcon }}" aria-hidden="true"></i>@endif</span>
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
