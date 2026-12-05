{{-- Course cover image and page/course hero media uploads. Shared by the full-page form and the create/edit dialogs; $formId keeps ids unique when many dialogs share a page. --}}
@php
    $mediaFormId = $formId ?? 'record';
    // Errors and old input belong only to the form that was submitted (dialogs post a _modal_id).
    $mediaActive = $mediaFormId === 'record' || old('_modal_id') === $mediaFormId;
    $mediaError = fn (string $key) => $mediaActive ? $errors->first($key) : null;
@endphp
@if($module==='courses')
    @php $imageError = $mediaError('image'); @endphp
    <div class="field course-image-field">
        <label for="{{ $mediaFormId }}-course-image">Course image <span class="optional">(optional)</span></label>
        @if($record?->image_path)<img class="course-image-preview" src="{{ $record->image_path }}" alt="Current image for {{ $record->title }}"><label class="check-label"><input type="checkbox" name="remove_image" value="1"> Remove this image</label>@endif
        <input id="{{ $mediaFormId }}-course-image" type="file" name="image" data-shrink-image accept="image/png,image/jpeg,image/webp" @if($imageError) aria-invalid="true" aria-describedby="{{ $mediaFormId }}-course-image-error" @endif>
        <small>JPG, PNG or WebP. Large photos are resized automatically. A wide picture (about 16:9) looks best on course cards.@if($record?->image_path) Uploading a new image replaces the current one.@endif</small>
        @if($imageError)<p class="field-error" id="{{ $mediaFormId }}-course-image-error" role="alert">{{ $imageError }}</p>@endif
    </div>
@endif
@if(\App\Services\FeaturedMedia::supports($module))
    @php
        $featured = \App\Services\FeaturedMedia::columns($module);
        $featuredPath = $record?->{$featured['path']};
        $featuredType = $record?->{$featured['type']};
        $featuredPoster = $record?->{$featured['poster']};
        $featuredAlt = $record?->{$featured['alt']};
        $mediaErrorText = $mediaError('media');
        $posterErrorText = $mediaError('poster');
        $altErrorText = $mediaError('media_alt');
    @endphp
    @php
        $linkErrorText = $mediaError('media_url');
        $savedSource = in_array($featuredType, ['image', 'video', 'link'], true) ? $featuredType : 'none';
        $chosenSource = $mediaActive ? old('media_source', $savedSource) : $savedSource;
        $savedLink = $featuredType === 'link' ? $featuredPath : '';
        $mediaLabel = match ($module) { 'pages' => 'Hero media', 'programs' => 'Banner picture or video', default => 'Featured media' };
        $sources = ['none' => 'No media', 'image' => 'Picture', 'video' => 'Video file', 'link' => 'Video link (YouTube or Vimeo)'];
    @endphp
    <div class="field featured-media-field" data-featured-media data-saved-source="{{ $savedSource }}">
        <fieldset class="featured-media-source">
            <legend>{{ $mediaLabel }} <span class="optional">(optional)</span></legend>
            @foreach($sources as $value => $text)
                <label class="check-label"><input type="radio" name="media_source" value="{{ $value }}" data-featured-source @checked($chosenSource === $value)> {{ $text }}</label>
            @endforeach
        </fieldset>
        @if($featuredPath)
            <div class="featured-media-current">
                @if($featuredType==='link')
                    <small>Current video link: <a href="{{ $featuredPath }}" target="_blank" rel="noopener noreferrer">{{ $featuredPath }}</a></small>
                @elseif($featuredType==='video')<video class="course-image-preview" src="{{ \App\Services\FeaturedMedia::url($featuredPath) }}" @if($featuredPoster)poster="{{ \App\Services\FeaturedMedia::url($featuredPoster) }}"@endif controls preload="metadata"></video>
                @else<img class="course-image-preview" src="{{ \App\Services\FeaturedMedia::url($featuredPath) }}" alt="{{ $featuredAlt ?: 'Current featured picture' }}">@endif
                <small>Choose “No media” to remove it.</small>
            </div>
        @endif
    </div>
    <div class="field featured-media-panel" data-featured-panel="image video">
        <label for="{{ $mediaFormId }}-media" data-featured-upload-label>Upload a picture or video</label>
        <input id="{{ $mediaFormId }}-media" type="file" name="media" data-shrink-image accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" @if($mediaErrorText) aria-invalid="true" aria-describedby="{{ $mediaFormId }}-media-error" @endif>
        <small data-featured-upload-help>A JPG, PNG or WebP picture (large photos are resized automatically), or an MP4 or WebM video up to 50 MB.@if($featuredPath&&$featuredType!=='link') Leave empty to keep the current file.@endif</small>
        @if($mediaErrorText)<p class="field-error" id="{{ $mediaFormId }}-media-error" role="alert">{{ $mediaErrorText }}</p>@endif
    </div>
    <div class="field featured-media-panel" data-featured-panel="video">
        <label for="{{ $mediaFormId }}-poster">Video poster image <span class="optional">(optional)</span></label>
        @if($featuredPoster&&$featuredType==='video')<img class="course-image-preview" src="{{ \App\Services\FeaturedMedia::url($featuredPoster) }}" alt="Current poster image">@endif
        <input id="{{ $mediaFormId }}-poster" type="file" name="poster" data-shrink-image accept="image/png,image/jpeg,image/webp" @if($posterErrorText) aria-invalid="true" aria-describedby="{{ $mediaFormId }}-poster-error" @endif>
        <small>Shown before the video starts. JPG, PNG or WebP; large photos are resized automatically.</small>
        @if($posterErrorText)<p class="field-error" id="{{ $mediaFormId }}-poster-error" role="alert">{{ $posterErrorText }}</p>@endif
    </div>
    <div class="field featured-media-panel" data-featured-panel="link">
        <label for="{{ $mediaFormId }}-media-url">Video link</label>
        <input id="{{ $mediaFormId }}-media-url" type="url" name="media_url" maxlength="255" placeholder="https://www.youtube.com/watch?v=…" value="{{ $mediaActive ? old('media_url', $savedLink) : $savedLink }}" @if($linkErrorText) aria-invalid="true" aria-describedby="{{ $mediaFormId }}-media-url-error" @endif>
        <small>Paste a YouTube or Vimeo link. The video plays on the page without being uploaded here.</small>
        @if($linkErrorText)<p class="field-error" id="{{ $mediaFormId }}-media-url-error" role="alert">{{ $linkErrorText }}</p>@endif
    </div>
    <div class="field featured-media-panel" data-featured-panel="image video link">
        <label for="{{ $mediaFormId }}-media-alt">Description for screen readers (alt text) <span class="optional">(optional)</span></label>
        <input id="{{ $mediaFormId }}-media-alt" type="text" name="media_alt" maxlength="255" value="{{ $mediaActive ? old('media_alt', $featuredAlt) : $featuredAlt }}">
        <small>Describes the picture or video. Leave blank if it is decorative.</small>
        @if($altErrorText)<p class="field-error" role="alert">{{ $altErrorText }}</p>@endif
    </div>
@endif
