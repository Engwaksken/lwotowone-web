@extends('layout')
@section('title',$page->title.' | Lwotowone Enterprises Ltd')
@if(filled($page->meta_description ?? null))@section('description',$page->meta_description)@endif
@php
    // Uploaded pictures and videos fill the banner behind the title; a YouTube/Vimeo link plays below it instead.
    $heroType=$page->hero_media_type??null;
    $bannerUrl=$heroType==='link'?null:($hero_media_url??null);
    $legal=in_array($page->slug,['terms','privacy'],true);
@endphp
@section('content')
@if($page->slug==='about')
    <x-page-hero size="medium" class="about-hero" :url="$bannerUrl" :type="$heroType" :poster="$hero_poster_url??null" :alt="$page->hero_alt??null" :color="\App\Services\SitePages::color($page)">
        <span class="page-hero-eyebrow">A little about us</span>
        <h1>{{ $page->title }}</h1>
        <p class="page-hero-lead">{{ filled($page->meta_description??null)?$page->meta_description:'Lwotowone Enterprises Ltd is a Ugandan enterprise working with young people and communities to build useful skills, explore enterprise and create sustainable livelihoods.' }}</p>
        <div class="page-hero-actions"><a class="button button-light" href="/programs">Explore programmes</a><a class="button button-outline-light" href="/approach">Our approach</a></div>
    </x-page-hero>
    @if($heroType==='link')<div class="page-section">@include('partials.featured-media',['url'=>$hero_media_url??null,'type'=>'link','alt'=>$page->hero_alt??null])</div>@endif
    <div class="page-section about-story-layout">
        <article class="about-story">
            <span class="section-kicker">Who we are</span>
            <h2>Our story</h2>
            <div class="prose">{{ $page->body }}</div>
        </article>
        <aside class="about-belief">
            <i class="fas fa-quote-left" aria-hidden="true"></i>
            <span class="belief-mark">Our belief</span>
            <p>People learn best when knowledge meets practice, encouragement and the chance to try something for themselves.</p>
            <a href="/approach">Read about our approach &rarr;</a>
        </aside>
    </div>
    <section class="page-section about-work" aria-labelledby="about-work-title">
        <span class="section-kicker">What brings us together</span>
        <h2 id="about-work-title">Learning, enterprise and opportunity belong in the same conversation.</h2>
        <div class="about-work-grid">
            <article><span class="feature-icon"><i class="fas fa-tools" aria-hidden="true"></i></span><h3>Practical skills</h3><p>Hands-on learning helps people grow confidence and prepare for real tasks and responsibilities.</p></article>
            <article><span class="feature-icon"><i class="fas fa-lightbulb" aria-hidden="true"></i></span><h3>Enterprise thinking</h3><p>We encourage people to explore ideas, understand their resources and build step by step.</p></article>
            <article><span class="feature-icon"><i class="fas fa-hands-helping" aria-hidden="true"></i></span><h3>Support and connection</h3><p>Mentorship and community connections can help turn a new skill into a next step.</p></article>
        </div>
    </section>
    <section class="page-band about-cta">
        <div class="page-band-inner">
            <div><h2>There’s more than one way to begin.</h2><p>Take a look at our programmes and learning opportunities.</p></div>
            <a class="button button-light" href="/programs">Explore programmes</a>
        </div>
    </section>
@elseif($page->slug==='approach')
    @include('public.approach')
@else
    <x-page-hero :size="$legal?'compact':'medium'" class="content-hero" :url="$bannerUrl" :type="$heroType" :poster="$hero_poster_url??null" :alt="$page->hero_alt??null" :color="\App\Services\SitePages::color($page)">
        <span class="page-hero-eyebrow">{{ $legal?'Legal':'Lwotowone Enterprises Ltd' }}</span>
        <h1>{{ $page->title }}</h1>
        @if(filled($page->meta_description??null)&&!$legal)<p class="page-hero-lead">{{ $page->meta_description }}</p>@endif
        @if(!empty($page->updated_at))<p class="content-page-meta">Last updated {{ \Carbon\Carbon::parse($page->updated_at)->format('j F Y') }}</p>@endif
    </x-page-hero>
    <article class="content-page{{ $legal?' legal-page':'' }}">
        @if($heroType==='link')@include('partials.featured-media',['url'=>$hero_media_url??null,'type'=>'link','alt'=>$page->hero_alt??null])@endif
        <div class="prose page-content">{{ $page->body }}</div>
        @if($legal)<p class="content-page-footer">Questions about this page? <a href="/contact">Contact us</a>.</p>
        @else
            <aside class="content-page-next">
                <div><strong>Ready to learn something new?</strong><p>Browse short, practical courses or get in touch with our team.</p></div>
                <div class="actions"><a class="button" href="/courses">Browse courses</a><a class="button secondary" href="/contact">Contact us</a></div>
            </aside>
        @endif
    </article>
@endif
@endsection
