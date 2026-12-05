@extends('layout')
@php $heroType=$sitePage->hero_media_type??null; @endphp
@section('title',$heroTitle.' | Lwotowone Enterprises Ltd')
@section('description',filled($sitePage->meta_description??null)?$sitePage->meta_description:\Illuminate\Support\Str::limit($heroLead,160))
@section('content')
<x-page-hero size="compact" class="list-hero" :url="$heroType==='link'?null:$hero_media_url" :type="$heroType" :poster="$hero_poster_url" :alt="$sitePage->hero_alt??null" :color="$heroColor">
    <span class="page-hero-eyebrow">Open calls</span>
    <h1>{{ $heroTitle }}</h1>
    <p class="page-hero-lead">{{ $heroLead }}</p>
    @if($calls->isNotEmpty())<p class="list-hero-count"><i class="fas fa-bullhorn" aria-hidden="true"></i> {{ $calls->count() }} {{ $calls->count()===1?'call is':'calls are' }} open</p>@endif
</x-page-hero>
<div class="page-section">
    @if($heroType==='link'&&$hero_media_url)@include('partials.featured-media',['url'=>$hero_media_url,'type'=>'link','alt'=>$sitePage->hero_alt??null])@endif
    <div class="public-list-grid">
        @forelse($calls as $call)
            <article class="list-card">
                <a class="list-card-link" href="/calls/{{ $call->token }}">
                    <span class="card-body">
                        <span class="home-course-meta"><span><i class="far fa-clock" aria-hidden="true"></i> Apply by {{ \Carbon\Carbon::parse($call->closes_at)->format('j M Y, g:i a') }}</span></span>
                        <h2 class="list-card-title">{{ $call->title }}</h2>
                        <p>{{ \Illuminate\Support\Str::limit($call->description,250) }}</p>
                        <em>View call and apply &rarr;</em>
                    </span>
                </a>
            </article>
        @empty
            <div class="empty">No calls are open right now. <a href="/contact">Ask us when the next one opens</a>.</div>
        @endforelse
    </div>
</div>
@endsection
