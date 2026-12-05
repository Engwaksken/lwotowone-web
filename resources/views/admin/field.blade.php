@php
    $optional=is_string($raw)&&str_starts_with($raw,'optional:');
    $type=$optional?substr($raw,9):$raw;
    $value=old($field,$record?->{$field});
@endphp
@php
    $languageFields=['lessons'=>['title','title_lg','body_lg','content_body_lg'],'assignments'=>['title','instructions','title_lg','instructions_lg'],'resources'=>['title','description','title_lg','description_lg','content_body_lg']][$module]??[];
    $fieldLanguage=in_array($field,$languageFields,true)?(str_ends_with($field,'_lg')?'lg':'en'):null;
    // Course page sections get their own labels and guidance; list fields take one item per line.
    $courseFields=[
        'description'=>['Course description','The full description of the course, shown on the course page under “About this course”.',null],
        'outcomes'=>['What learners will be able to do','One outcome per line, e.g. “Price your products for profit”. Shown as a checklist.','One outcome per line'],
        'audience'=>['Who this course is for','Describe the learners this course suits.',null],
        'requirements'=>['What learners need','One item per line, e.g. “A mobile phone” or “Basic reading in English”.','One item per line'],
        'title_lg'=>['Title (Luganda)','Shown to learners who chose Luganda. Leave blank to show the English title.',null],
        'summary_lg'=>['Summary (Luganda)','Leave blank to show the English summary.',null],
        'description_lg'=>['Course description (Luganda)','Leave blank to show the English text.',null],
        'outcomes_lg'=>['What learners will be able to do (Luganda)','One outcome per line. Leave blank to show the English list.','One outcome per line'],
        'audience_lg'=>['Who this course is for (Luganda)','Leave blank to show the English text.',null],
        'requirements_lg'=>['What learners need (Luganda)','One item per line. Leave blank to show the English list.','One item per line'],
    ];
    $fieldLang=$module==='courses'&&str_ends_with($field,'_lg')?'lg':null;
    [$customLabel,$fieldHelp,$placeholder]=$module==='courses'&&isset($courseFields[$field])?$courseFields[$field]:[null,null,null];
    if(in_array($module,['pages','programs'],true)&&$field==='hero_color')[$customLabel,$fieldHelp,$placeholder]=['Banner colour','Shown behind the banner text when there is no picture or video. Leave blank for the brand colour. Choose a dark colour so the white text stays easy to read.','#0B3F2C'];
@endphp
<div class="field" @if($fieldLanguage) data-lesson-language-field="{{ $fieldLanguage }}" @endif>
    <label for="{{ $formId }}-{{ $field }}">{{ $customLabel ?? '' }}@if(!$customLabel){{ $fieldLanguage==='en'?\App\Services\RecordPresentation::label($field).' (English)':\App\Services\RecordPresentation::label($field) }}@endif {{ $optional&&!$fieldLanguage?'(optional)':'' }}</label>
    @if($module==='users'&&$field==='role'&&($participantsOnly??false))
        <input type="hidden" id="{{ $formId }}-{{ $field }}" name="{{ $field }}" value="participant">
        <span class="muted">New accounts from this page are created as participants.</span>
    @elseif(isset($options[$field]))
        <select id="{{ $formId }}-{{ $field }}" name="{{ $field }}" @required(!$optional) @isset($options['_course'][$field])data-course-filter @endisset>
            <option value="">Select</option>
            @foreach($options[$field] as $v=>$label)
                <option value="{{ $v }}" @selected((string)$value===(string)$v) @isset($options['_course'][$field][$v])data-course="{{ $options['_course'][$field][$v] }}"@endisset>{{ $label }}</option>
            @endforeach
        </select>
    @elseif($type==='color')
        <div class="color-field" data-color-field>
            <input type="color" value="{{ preg_match('/^#[0-9a-fA-F]{6}$/',(string)$value)?$value:'#0b3f2c' }}" aria-label="Pick the {{ strtolower($customLabel??'colour') }}" data-color-picker>
            <input id="{{ $formId }}-{{ $field }}" name="{{ $field }}" type="text" value="{{ $value }}" maxlength="7" pattern="#[0-9a-fA-F]{6}" placeholder="{{ $placeholder }}" @if($fieldHelp)aria-describedby="{{ $formId }}-{{ $field }}-help"@endif data-color-text>
            <button type="button" class="secondary small" data-color-clear>Use brand colour</button>
        </div>
        @if($fieldHelp)<small id="{{ $formId }}-{{ $field }}-help">{{ $fieldHelp }}</small>@endif
    @elseif($type==='textarea')
        <textarea id="{{ $formId }}-{{ $field }}" name="{{ $field }}" @required(!$optional) @if($fieldLang)lang="lg"@endif @if($placeholder)placeholder="{{ $placeholder }}"@endif @if($fieldHelp)aria-describedby="{{ $formId }}-{{ $field }}-help"@endif>{{ $value }}</textarea>
        @if($fieldHelp)<small id="{{ $formId }}-{{ $field }}-help">{{ $fieldHelp }}</small>@endif
    @else
        @php
            $htmlType=match($type){'number','money'=>'number','datetime'=>'datetime-local','date'=>'date','email'=>'email','password'=>'password','url'=>'url','file'=>'file',default=>'text'};
            if($type==='datetime'&&$value)$value=\Carbon\Carbon::parse($value)->format('Y-m-d\TH:i');
            if($type==='date'&&$value)$value=\Carbon\Carbon::parse($value)->format('Y-m-d');
        @endphp
        <input id="{{ $formId }}-{{ $field }}" name="{{ $field }}" type="{{ $htmlType }}"
            @if($type==='file'&&$module==='resources')accept=".pdf,.txt,.jpg,.jpeg,.png,.webp,.mp4,.webm,.ogg"@endif
            @if(!in_array($type,['password','file']))value="{{ $value }}"@endif
            @if($type==='number')min="0"@endif
            @if($type==='money')min="0" step="0.01" inputmode="decimal" placeholder="Leave blank if free"@endif
            @if($fieldLang)lang="lg"@endif @if($fieldHelp)aria-describedby="{{ $formId }}-{{ $field }}-help"@endif
            @if(!$optional && !($type==='file'&&$record))required @endif>
        @if($fieldHelp)<small id="{{ $formId }}-{{ $field }}-help">{{ $fieldHelp }}</small>@endif
        @if($type==='file')<small>{{ $module==='resources'?'PDF, text, images, MP4, WebM or OGG video. Maximum 100 MB. Stored privately.':'PDF, text or image. Maximum 10 MB. Stored privately.' }}</small>@endif
    @endif
    @if($type==='money')<small>Optional. Leave blank for a free event. Learners are not charged during the free access period.</small>@endif
</div>
