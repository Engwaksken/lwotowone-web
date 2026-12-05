{{--
    Contact details and map location for the Contact us page. Used in Site settings and on the Contact page form in
    Website pages. $prefix keeps ids unique when several forms share a page; $contactSettings holds the saved values;
    $contactActive says whether errors and old input belong to this form.
--}}
@php
    $prefix=$prefix??'';
    $contactSettings=$contactSettings??\Illuminate\Support\Facades\DB::table('settings')->where('key','like','contact_%')->pluck('value','key')->all();
    $contactActive=$contactActive??true;
    $contactValue=fn($key)=>$contactActive?old($key,$contactSettings[$key]??''):($contactSettings[$key]??'');
    $contactError=fn($key)=>$contactActive?$errors->first($key):null;
    $contactFields=[
        'contact_phone'=>['Phone number','tel',60,'+256 700 000 000',null],
        'contact_whatsapp'=>['WhatsApp number','tel',60,'+256 700 000 000','Visitors can tap it to start a WhatsApp chat.'],
        'contact_email'=>['Email address','email',190,'info@example.org',null],
        'contact_address'=>['Address','textarea',500,'Plot, street, town',null],
        'contact_hours'=>['Office hours','textarea',300,'Monday to Friday, 8:00 am – 5:00 pm',null],
        'contact_map_location'=>['Map location','text',300,'Business name and town, or latitude,longitude','What to show on the map below the form, e.g. “Lwotowone Enterprises, Gulu” or “2.7746,32.2990”. If blank, the address is used. If both are blank, no map is shown.'],
    ];
@endphp
<div class="settings-fields contact-details-fields">
    @foreach($contactFields as $key=>[$label,$type,$max,$placeholder,$help])
        @php $fieldId=$prefix.$key; $error=$contactError($key); @endphp
        <div class="field">
            <label for="{{ $fieldId }}">{{ $label }} <span class="optional">(optional)</span></label>
            @if($type==='textarea')
                <textarea id="{{ $fieldId }}" name="{{ $key }}" rows="3" maxlength="{{ $max }}" placeholder="{{ $placeholder }}" @if($help)aria-describedby="{{ $fieldId }}-help"@endif>{{ $contactValue($key) }}</textarea>
            @else
                <input id="{{ $fieldId }}" type="{{ $type }}" name="{{ $key }}" value="{{ $contactValue($key) }}" maxlength="{{ $max }}" placeholder="{{ $placeholder }}" @if($help)aria-describedby="{{ $fieldId }}-help"@endif>
            @endif
            @if($help)<small id="{{ $fieldId }}-help">{{ $help }}</small>@endif
            @if($error)<p class="field-error" role="alert">{{ $error }}</p>@endif
        </div>
    @endforeach
</div>
