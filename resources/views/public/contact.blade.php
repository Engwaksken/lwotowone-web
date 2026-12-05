@extends('layout')
@section('title',$heroTitle.' | Lwotowone Enterprises Ltd')
@section('description',filled($sitePage->meta_description??null)?$sitePage->meta_description:$heroLead)
@section('content')
@php
    $contact = fn($key) => trim((string) ($settings[$key] ?? ''));
    $email = $contact('contact_email'); $phone = $contact('contact_phone'); $address = $contact('contact_address'); $hours = $contact('contact_hours');
    $whatsapp = $contact('contact_whatsapp'); $whatsappNumber = preg_replace('/\D/', '', $whatsapp);
    $mapPlace = $contact('contact_map_location') ?: $address;
    $heroType=$sitePage->hero_media_type??null;
@endphp
<x-page-hero size="compact" class="list-hero" :url="$heroType==='link'?null:$hero_media_url" :type="$heroType" :poster="$hero_poster_url" :alt="$sitePage->hero_alt??null" :color="$heroColor">
    <span class="page-hero-eyebrow">Let's create opportunities together</span>
    <h1>{{ $heroTitle }}</h1>
    <p class="page-hero-lead">{{ $heroLead }}</p>
</x-page-hero>
<div class="page-section contact-section">
@if($heroType==='link'&&$hero_media_url)@include('partials.featured-media',['url'=>$hero_media_url,'type'=>'link','alt'=>$sitePage->hero_alt??null])@endif
<div class="contact-layout">
    <form class="panel contact-form" method="post" action="/contact">
        @csrf
        <h2>Send us a message</h2>
        @foreach(['name'=>'Your name','email'=>'Email address'] as $f=>$label)
            <div class="field"><label for="{{ $f }}">{{ $label }}</label><input id="{{ $f }}" type="{{ $f==='email'?'email':'text' }}" name="{{ $f }}" value="{{ old($f) }}" autocomplete="{{ $f }}" required></div>
        @endforeach
        <div class="field"><label for="message">Message</label><textarea id="message" name="message" rows="7" required>{{ old('message') }}</textarea></div>
        <button type="submit">Send enquiry</button>
    </form>
    <aside class="contact-side" aria-label="Contact details">
        <section class="panel contact-details">
            <h2>Contact details</h2>
            @if($email||$phone||$whatsapp||$address||$hours)
                <ul>
                    @if($phone)<li><i class="fas fa-phone" aria-hidden="true"></i><div><strong>Phone</strong><a href="tel:{{ preg_replace('/[^0-9+]/','',$phone) }}">{{ $phone }}</a></div></li>@endif
                    @if($whatsapp&&$whatsappNumber!=='')<li><i class="fab fa-whatsapp" aria-hidden="true"></i><div><strong>WhatsApp</strong><a href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener">{{ $whatsapp }}<span class="sr-only"> (opens WhatsApp)</span></a></div></li>@endif
                    @if($email)<li><i class="fas fa-envelope" aria-hidden="true"></i><div><strong>Email</strong><a href="mailto:{{ $email }}">{{ $email }}</a></div></li>@endif
                    @if($address)<li><i class="fas fa-map-marker-alt" aria-hidden="true"></i><div><strong>Address</strong><span>{!! nl2br(e($address)) !!}</span></div></li>@endif
                    @if($hours)<li><i class="far fa-clock" aria-hidden="true"></i><div><strong>Office hours</strong><span>{!! nl2br(e($hours)) !!}</span></div></li>@endif
                </ul>
                @if($phone||($whatsapp&&$whatsappNumber!=='')||$email)
                    <div class="contact-quick-actions">
                        @if($phone)<a class="button" href="tel:{{ preg_replace('/[^0-9+]/','',$phone) }}"><i class="fas fa-phone" aria-hidden="true"></i> Call us</a>@endif
                        @if($whatsapp&&$whatsappNumber!=='')<a class="button contact-whatsapp" href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp" aria-hidden="true"></i> WhatsApp<span class="sr-only"> (opens WhatsApp)</span></a>@endif
                        @if($email)<a class="button secondary" href="mailto:{{ $email }}"><i class="fas fa-envelope" aria-hidden="true"></i> Email us</a>@endif
                    </div>
                @endif
            @else
                <p class="muted">Send us a message using the form and we will get back to you.</p>
            @endif
        </section>
    </aside>
</div>
</div>
@if($mapPlace)
    {{-- Full-width map under the form and details. --}}
    <section class="contact-map" aria-labelledby="contact-map-title">
        <div class="contact-map-heading">
            <div><span class="section-kicker">Visit us</span><h2 id="contact-map-title">Find us</h2>@if($address)<p>{!! nl2br(e($address)) !!}</p>@endif</div>
            <div class="actions">
                <a class="button" href="https://www.google.com/maps/dir/?api=1&amp;destination={{ urlencode($mapPlace) }}" target="_blank" rel="noopener"><i class="fas fa-directions" aria-hidden="true"></i> Get directions<span class="sr-only"> (opens in a new tab)</span></a>
                <a class="button secondary" href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($mapPlace) }}" target="_blank" rel="noopener">Open in Google Maps <i class="fas fa-external-link-alt" aria-hidden="true"></i><span class="sr-only"> (opens in a new tab)</span></a>
            </div>
        </div>
        <iframe title="Map showing {{ $mapPlace }}" src="https://www.google.com/maps?q={{ urlencode($mapPlace) }}&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
    </section>
@endif
@endsection
