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
        <input id="{{ $mediaFormId }}-course-image" type="file" name="image" accept="image/png,image/jpeg,image/webp" @if($imageError) aria-invalid="true" aria-describedby="{{ $mediaFormId }}-course-image-error" @endif>
        <small>JPG, PNG or WebP, up to 4 MB. A wide picture (about 16:9) looks best on course cards.@if($record?->image_path) Uploading a new image replaces the current one.@endif</small>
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
    <div class="field featured-media-field">
        <label for="{{ $mediaFormId }}-media">{{ $module==='pages'?'Hero media':'Featured media' }} (picture or video) <span class="optional">(optional)</span></label>
        @if($featuredPath)
            @if($featuredType==='video')<video class="course-image-preview" src="{{ \App\Services\FeaturedMedia::url($featuredPath) }}" @if($featuredPoster)poster="{{ \App\Services\FeaturedMedia::url($featuredPoster) }}"@endif controls preload="metadata"></video>
            @else<img class="course-image-preview" src="{{ \App\Services\FeaturedMedia::url($featuredPath) }}" alt="{{ $featuredAlt ?: 'Current featured picture' }}">@endif
            <label class="check-label"><input type="checkbox" name="remove_media" value="1"> Remove this media</label>
        @endif
        <input id="{{ $mediaFormId }}-media" type="file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" @if($mediaErrorText) aria-invalid="true" aria-describedby="{{ $mediaFormId }}-media-error" @endif>
        <small>A JPG, PNG or WebP picture up to 5 MB, or an MP4 or WebM video up to 50 MB.@if($featuredPath) Uploading new media replaces the current one.@endif</small>
        @if($mediaErrorText)<p class="field-error" id="{{ $mediaFormId }}-media-error" role="alert">{{ $mediaErrorText }}</p>@endif
    </div>
    <div class="field">
        <label for="{{ $mediaFormId }}-poster">Video poster image <span class="optional">(optional)</span></label>
        @if($featuredPoster&&$featuredType==='video')<img class="course-image-preview" src="{{ \App\Services\FeaturedMedia::url($featuredPoster) }}" alt="Current poster image">@endif
        <input id="{{ $mediaFormId }}-poster" type="file" name="poster" accept="image/png,image/jpeg,image/webp" @if($posterErrorText) aria-invalid="true" aria-describedby="{{ $mediaFormId }}-poster-error" @endif>
        <small>Shown before a video starts. Used only with video media, up to 5 MB. Ignored for pictures.</small>
        @if($posterErrorText)<p class="field-error" id="{{ $mediaFormId }}-poster-error" role="alert">{{ $posterErrorText }}</p>@endif
    </div>
    <div class="field">
        <label for="{{ $mediaFormId }}-media-alt">Picture or video description (alt text) <span class="optional">(optional)</span></label>
        <input id="{{ $mediaFormId }}-media-alt" type="text" name="media_alt" maxlength="255" value="{{ $mediaActive ? old('media_alt', $featuredAlt) : $featuredAlt }}">
        <small>Describes the picture or video for screen readers. Leave blank if it is decorative.</small>
        @if($altErrorText)<p class="field-error" role="alert">{{ $altErrorText }}</p>@endif
    </div>
@endif
