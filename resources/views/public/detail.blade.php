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
    @php
        $typeLabel=['programs'=>'Programme','opportunities'=>'Opportunity','events'=>'Event','posts'=>'Story'][$type]??ucfirst($type);
        $backLabel=['programs'=>'All programmes','opportunities'=>'All opportunities','events'=>'All events','posts'=>'All stories'][$type]??'Back';
        $body=trim((string)($record->body??$record->description??''));
        // Programmes can have a banner picture, video or video link and a banner colour (set in the admin form).
        $bannerType=$type==='programs'?($record->featured_media_type??null):null;
        $bannerColor=$type==='programs'?\App\Services\SitePages::color($record):null;
        $aboutHeading=['events'=>'About this event','opportunities'=>'About this opportunity','programs'=>'About this programme'][$type]??'The story';
        $starts=!empty($record->starts_at)?\Carbon\Carbon::parse($record->starts_at):null;
        $ends=!empty($record->ends_at)?\Carbon\Carbon::parse($record->ends_at):null;
        $deadline=!empty($record->deadline)?\Carbon\Carbon::parse($record->deadline):null;
        $facts=array_filter(match($type){
            'programs'=>['Category'=>$record->category??null,'Courses'=>!empty($programmeCourses)&&count($programmeCourses)?count($programmeCourses):null],
            'opportunities'=>['Type'=>$record->type??null,'Organisation'=>$record->organisation??null,'Location'=>$record->location??null,'Apply by'=>$deadline?->format('j F Y')],
            'events'=>['Starts'=>$starts?->format('D j M Y, g:i a'),'Ends'=>$ends?->format($starts&&$ends&&$starts->isSameDay($ends)?'g:i a':'D j M Y, g:i a'),'Location'=>$record->location??null,'Places'=>$record->capacity??null],
            'posts'=>['Published'=>!empty($record->created_at)?\Carbon\Carbon::parse($record->created_at)->format('j F Y'):null],
            default=>[],
        },fn($value)=>$value!==null&&$value!=='');
        $heroFacts=match($type){
            'opportunities'=>array_filter([$record->type??null,$deadline?'Apply by '.$deadline->format('j M Y'):null]),
            'events'=>array_filter([$starts?->format('D j M, g:i a'),$record->location??null]),
            'programs'=>array_filter([$record->category??null]),
            'posts'=>array_filter([!empty($record->created_at)?\Carbon\Carbon::parse($record->created_at)->format('j F Y'):null]),
            default=>[],
        };
    @endphp
    <x-page-hero size="medium" class="detail-hero" :url="$bannerType&&$bannerType!=='link'?($featured_media_url??null):null" :type="$bannerType" :poster="$featured_poster_url??null" :alt="$record->featured_alt??null" :color="$bannerColor">
        <a class="page-hero-back" href="/{{ $type }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> {{ $backLabel }}</a>
        <p class="page-hero-facts">{{ implode(' · ',array_merge([$typeLabel],$heroFacts)) }}</p>
        <h1>{{ $record->title }}</h1>
        @if(!empty($record->summary))<p class="page-hero-lead">{{ $record->summary }}</p>@endif
        @if($type!=='posts')<div class="page-hero-actions">@include('public.detail-actions')</div>@endif
    </x-page-hero>
    <div class="course-layout detail-layout{{ $type==='posts'?' is-article':'' }}">
        <div class="course-main">
            @if($bannerType==='link')@include('partials.featured-media',['url'=>$featured_media_url??null,'type'=>'link','alt'=>$record->featured_alt??null])@endif
            @if($body!=='')
                <section class="course-section" aria-labelledby="detail-about"><h2 id="detail-about">{{ $aboutHeading }}</h2><div class="prose">{{ $body }}</div></section>
            @endif
            @if($type==='programs'&&!empty($programmeCourses)&&count($programmeCourses))
                <section class="course-section" aria-labelledby="detail-courses"><h2 id="detail-courses">Courses in this programme</h2>
                    <div class="detail-course-list">
                        @foreach($programmeCourses as $course)
                            <a class="home-course" href="/courses/{{ $course->id }}">
                                <span class="card-media">@if(!empty($course->image_path))<img class="course-card-image" src="{{ $course->image_path }}" alt="" loading="lazy">@else<i class="fas fa-book-open" aria-hidden="true"></i>@endif</span>
                                <span class="card-body">
                                    <span class="home-course-meta"><span>{{ $course->level }}</span><span><i class="far fa-clock" aria-hidden="true"></i> {{ $course->duration_hours }} hours</span></span>
                                    <strong>{{ $course->title }}</strong>
                                    @if(!empty($course->summary))<span class="home-course-summary">{{ \Illuminate\Support\Str::limit($course->summary,120) }}</span>@endif
                                    <em>View course &rarr;</em>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
        @if($type==='posts')
            <aside class="course-glance">
                <h2>Start your own story</h2>
                <p class="muted">Short, practical courses with mentors who stay with you after the course.</p>
                <div class="course-glance-actions"><a class="button" href="/courses">Browse courses</a></div>
            </aside>
        @else
            <section class="course-glance" aria-labelledby="detail-glance-title">
                <h2 id="detail-glance-title">At a glance</h2>
                @if($facts)<dl>@foreach($facts as $label=>$value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach</dl>@endif
                <div class="course-glance-actions">@include('public.detail-actions')</div>
            </section>
        @endif
    </div>
@endif
@endsection
