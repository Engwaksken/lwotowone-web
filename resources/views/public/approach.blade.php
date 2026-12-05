{{--
    Our approach page. The body is plain text edited in Website pages; PageBlocks turns it into an opening statement,
    sections (a line in CAPITALS), a pathway (steps joined by →) and principles (a paragraph of short sentences).
--}}
@php
    $approach=\App\Services\PageBlocks::parse((string)$page->body);
    $heroLead=filled($page->meta_description??null)&&trim($page->meta_description)!==trim($page->title)?$page->meta_description:null;
@endphp
<x-page-hero size="medium" class="approach-hero" :url="$bannerUrl" :type="$heroType" :poster="$hero_poster_url??null" :alt="$page->hero_alt??null" :color="\App\Services\SitePages::color($page)">
    <span class="page-hero-eyebrow">Our approach</span>
    <h1>{{ $page->title }}</h1>
    @if($heroLead)<p class="page-hero-lead">{{ $heroLead }}</p>@endif
    <div class="page-hero-actions"><a class="button button-light" href="/courses">Browse courses</a><a class="button button-outline-light" href="/programs">Explore programmes</a></div>
</x-page-hero>
@if($heroType==='link')<div class="page-section">@include('partials.featured-media',['url'=>$hero_media_url??null,'type'=>'link','alt'=>$page->hero_alt??null])</div>@endif

@foreach($approach['sections'] as $sectionIndex=>$section)
    @php
        $paragraphs=array_values(array_filter($section['blocks'],fn($block)=>$block['type']==='paragraph'));
        $principles=collect($section['blocks'])->where('type','principles')->pluck('items')->flatten()->all();
        $pathways=array_values(array_filter($section['blocks'],fn($block)=>$block['type']==='pathway'));
        $statement=$sectionIndex===0&&!$section['heading']?$approach['intro']:null;
        $headingId='approach-section-'.$sectionIndex;
    @endphp
    <section class="page-section approach-section{{ $sectionIndex%2?' is-alt':'' }}" @if($section['heading']||$statement)aria-labelledby="{{ $headingId }}"@endif>
        <div class="approach-split{{ $principles?' has-principles':'' }}">
            <div class="approach-copy">
                @if($section['heading'])
                    <span class="section-kicker">{{ $sectionIndex===0?'Our approach':'What we believe' }}</span>
                    <h2 id="{{ $headingId }}">{{ $section['heading'] }}</h2>
                @elseif($statement)
                    <span class="section-kicker">Our vision</span>
                    <h2 id="{{ $headingId }}" class="approach-statement">{{ $statement }}</h2>
                @endif
                @foreach($paragraphs as $i=>$paragraph)<p class="{{ $i===0&&!$statement?'approach-lead':'' }}">{{ $paragraph['text'] }}</p>@endforeach
            </div>
            @if($principles)
                <ol class="approach-principles">
                    @foreach($principles as $i=>$principle)
                        <li><span class="approach-principle-icon"><i class="fas {{ \App\Services\PageBlocks::icon($principle) }}" aria-hidden="true"></i></span><span class="approach-principle-number" aria-hidden="true">{{ sprintf('%02d',$i+1) }}</span><span>{{ $principle }}</span></li>
                    @endforeach
                </ol>
            @endif
        </div>
        @foreach($pathways as $pathway)
            <div class="approach-pathway">
                <ol class="approach-steps" aria-label="Pathway: {{ implode(', then ',$pathway['steps']) }}">
                    @foreach($pathway['steps'] as $i=>$step)
                        <li><span class="approach-step-icon"><i class="fas {{ \App\Services\PageBlocks::icon($step) }}" aria-hidden="true"></i></span><small>Step {{ $i+1 }}</small><strong>{{ $step }}</strong></li>
                    @endforeach
                </ol>
                @if($pathway['caption']!=='')<p class="approach-pathway-caption">{{ $pathway['caption'] }}</p>@endif
            </div>
        @endforeach
    </section>
@endforeach

<section class="page-band approach-cta">
    <div class="page-band-inner">
        <div><h2>Ready to learn, practise and earn?</h2><p>Find a short, practical course or talk to us about what you want to build.</p></div>
        <div class="actions"><a class="button button-light" href="/courses">Browse courses</a><a class="button button-outline-light" href="/contact">Contact us</a></div>
    </div>
</section>
