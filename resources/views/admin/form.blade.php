@extends('layout')
@section('content')
<div class="page-wrap">
    <a href="/admin/{{ $module }}">Back to {{ $meta['title'] }}</a>
    <h1 class="page-title">{{ $record?'Edit':'Create' }} record</h1>
    @if($module==='pages'&&$record?->slug==='home')<p class="page-intro">This is the website home page. The title is the main headline. In the body, the first paragraph appears under the headline and the remaining paragraphs fill “How it works here” (leave a blank line between paragraphs). Keep the slug as <strong>home</strong>; programmes, courses, events and stories are added automatically.</p>@endif
    <form class="panel" method="post" enctype="multipart/form-data" action="/admin/{{ $module }}{{ $record?'/'.$record->id:'' }}" data-upload-progress data-max-file-bytes="{{ \App\Services\UploadLimit::fileKilobytes()*1024 }}" data-max-request-bytes="{{ \App\Services\UploadLimit::requestBytes() }}">@csrf @if($record)@method('PUT')@endif
        @include('admin.fields',['formId'=>'record'])
        @if($module==='courses')
            <div class="field course-image-field">
                <label for="course-image">Course image <span class="optional">(optional)</span></label>
                @if($record?->image_path)<img class="course-image-preview" src="{{ $record->image_path }}" alt="Current image for {{ $record->title }}"><label class="check-label"><input type="checkbox" name="remove_image" value="1"> Remove this image</label>@endif
                <input id="course-image" type="file" name="image" accept="image/png,image/jpeg,image/webp" @error('image') aria-invalid="true" aria-describedby="course-image-error" @enderror>
                <small>JPG, PNG or WebP, up to 4 MB. A wide picture (about 16:9) looks best on course cards.@if($record?->image_path) Uploading a new image replaces the current one.@endif</small>
                @error('image')<p class="field-error" id="course-image-error" role="alert">{{ $message }}</p>@enderror
            </div>
        @endif
        @if(\App\Services\FeaturedMedia::supports($module))
            @php $featured=\App\Services\FeaturedMedia::columns($module); $featuredPath=$record?->{$featured['path']}; $featuredType=$record?->{$featured['type']}; $featuredPoster=$record?->{$featured['poster']}; $featuredAlt=$record?->{$featured['alt']}; @endphp
            <div class="field featured-media-field">
                <label for="{{ $module }}-media">{{ $module==='pages'?'Hero media':'Featured media' }} <span class="optional">(optional)</span></label>
                @if($featuredPath)
                    @if($featuredType==='video')<video class="course-image-preview" src="{{ \App\Services\FeaturedMedia::url($featuredPath) }}" @if($featuredPoster)poster="{{ \App\Services\FeaturedMedia::url($featuredPoster) }}"@endif controls preload="metadata"></video>
                    @else<img class="course-image-preview" src="{{ \App\Services\FeaturedMedia::url($featuredPath) }}" alt="{{ $featuredAlt ?: 'Current featured picture' }}">@endif
                    <label class="check-label"><input type="checkbox" name="remove_media" value="1"> Remove this media</label>
                @endif
                <input id="{{ $module }}-media" type="file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" @error('media') aria-invalid="true" aria-describedby="{{ $module }}-media-error" @enderror>
                <small>A JPG, PNG or WebP picture up to 5 MB, or an MP4 or WebM video up to 50 MB.@if($featuredPath) Uploading new media replaces the current one.@endif</small>
                @error('media')<p class="field-error" id="{{ $module }}-media-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="{{ $module }}-poster">Video poster image <span class="optional">(optional)</span></label>
                @if($featuredPoster&&$featuredType==='video')<img class="course-image-preview" src="{{ \App\Services\FeaturedMedia::url($featuredPoster) }}" alt="Current poster image">@endif
                <input id="{{ $module }}-poster" type="file" name="poster" accept="image/png,image/jpeg,image/webp" @error('poster') aria-invalid="true" aria-describedby="{{ $module }}-poster-error" @enderror>
                <small>Shown before a video starts. Used only with video media, up to 5 MB. Ignored for pictures.</small>
                @error('poster')<p class="field-error" id="{{ $module }}-poster-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="{{ $module }}-media-alt">Alt text <span class="optional">(optional)</span></label>
                <input id="{{ $module }}-media-alt" type="text" name="media_alt" maxlength="255" value="{{ old('media_alt', $featuredAlt) }}">
                <small>Describes the picture or video for screen readers. Leave blank if the media is decorative.</small>
                @error('media_alt')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
        @endif
        @if(in_array($module,['lessons','assignments']))
            <div class="field"><label for="record-attachments">Additional files (up to 10)</label><input id="record-attachments" type="file" name="attachments[]" multiple accept=".pdf,.txt,.jpg,.jpeg,.png,.webp,.mp4,.webm,.ogg,.ogv,.mov,.m4v,.mp3,.wav,.m4a,.aac,.flac"><small>Each file can be up to {{ \App\Services\UploadLimit::fileMegabytes() }} MB. Existing files remain attached when you edit.</small></div>
        @endif
        <div class="upload-progress" data-upload-progress-status hidden><progress max="100" value="0"></progress><span aria-live="polite">Uploading…</span></div>
        <button type="submit">Save record</button>
    </form>
</div>
@endsection
