document.addEventListener('submit',event=>{if(event.defaultPrevented)return;const form=event.target;const message=event.submitter?.dataset.confirm||form.dataset.confirm;if(message&&!confirm(message)){event.preventDefault();return;}const button=form.querySelector('button[type="submit"]');if(button){button.disabled=true;setTimeout(()=>button.disabled=false,5000);}});

const labelFor=field=>{
    const container=field.closest('.field')||field.parentElement;
    const nearby=container?.querySelector('label');
    if(nearby)return nearby.textContent.replace(/\s+/g,' ').trim().replace(/\s*\(optional\)/i,'');
    if(field.id){
        const associated=[...document.querySelectorAll('label[for]')].find(label=>label.htmlFor===field.id);
        if(associated)return associated.textContent.replace(/\s+/g,' ').trim().replace(/\s*\(optional\)/i,'');
    }
    return field.name?field.name.replace(/[_-]+/g,' '):'this field';
};

document.querySelectorAll('input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),textarea').forEach(field=>{
    if(field.hasAttribute('placeholder')||field.type==='file'){
        if(field.type==='file'&&!field.hasAttribute('title'))field.title=`Choose ${labelFor(field).toLowerCase()}`;
        return;
    }
    const label=labelFor(field).toLowerCase();
    if(field instanceof HTMLTextAreaElement){field.placeholder=`Write ${label}`;return;}
    if(field.type==='date'||field.type==='datetime-local'||field.type==='time'){
        field.title=`Choose ${label}`;
        return;
    }
    field.placeholder=field.type==='search'?`Search ${label.replace(/^search\s+/,'')}`:`Enter ${label}`;
});

document.querySelectorAll('select').forEach(select=>{
    if(!select.hasAttribute('title'))select.title=`Choose ${labelFor(select).toLowerCase()}`;
    if(select.name==='period'||select.options[0]?.value==='')return;
    const prompt=document.createElement('option');
    prompt.value='';
    prompt.disabled=true;
    prompt.hidden=true;
    prompt.textContent=`Choose ${labelFor(select).toLowerCase()}`;
    select.insertBefore(prompt,select.firstChild);
});

document.querySelectorAll('input[type="password"]').forEach(input=>{
    const field=input.parentElement;
    if(!field||input.closest('.password-input-wrap'))return;
    const wrapper=document.createElement('span');
    wrapper.className='password-input-wrap';
    input.before(wrapper);
    wrapper.append(input);
    const toggle=document.createElement('button');
    toggle.type='button';
    toggle.className='password-eye-toggle';
    toggle.setAttribute('aria-controls',input.id||'');
    const eye='<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeOff='<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.3 0 2.5-.3 3.5-.7"/></svg>';
    const updateToggle=()=>{
        const visible=input.type==='text';
        const label=input.dataset.secretLabel||'password';
        toggle.setAttribute('aria-label',`${visible?'Hide':'Show'} ${label}`);
        toggle.setAttribute('aria-pressed',String(visible));
        toggle.title=`${visible?'Hide':'Show'} ${label}`;
        toggle.innerHTML=visible?eyeOff:eye;
    };
    toggle.addEventListener('click',()=>{
        input.type=input.type==='password'?'text':'password';
        updateToggle();
        input.focus();
    });
    updateToggle();
    input.insertAdjacentElement('afterend',toggle);
});

const aiSettings=document.querySelector('[data-ai-settings]');
document.querySelectorAll('[data-header-search]').forEach(disclosure=>{
    const toggle=disclosure.querySelector('summary'),input=disclosure.querySelector('input[type=search]'),popup=disclosure.querySelector('form');
    const position=()=>{if(!disclosure.open)return;const rect=disclosure.getBoundingClientRect(),width=popup.getBoundingClientRect().width;popup.style.left=(Math.max(16,Math.min(rect.right-width,window.innerWidth-width-16))-rect.left)+'px';popup.style.right='auto';};
    const close=restoreFocus=>{disclosure.open=false;if(restoreFocus)toggle.focus();};
    disclosure.addEventListener('toggle',()=>{toggle.setAttribute('aria-expanded',String(disclosure.open));toggle.setAttribute('aria-label',disclosure.open?'Close site search':'Open site search');if(disclosure.open){position();input.focus();}});
    toggle.setAttribute('aria-expanded',String(disclosure.open));
    disclosure.querySelector('[data-search-close]').addEventListener('click',()=>close(true));
    disclosure.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();close(true);}});
    document.addEventListener('click',event=>{if(disclosure.open&&!disclosure.contains(event.target))close(false);});
    window.addEventListener('resize',position);
});
document.querySelectorAll('[data-required-choice]').forEach(group=>{
    const checks=[...group.querySelectorAll('input[type=checkbox]')];
    const update=()=>checks[0]?.setCustomValidity(checks.some(check=>check.checked)?'':'Choose at least one option.');
    group.addEventListener('change',update);update();
});
document.querySelectorAll('[data-copy-link]').forEach(button=>button.addEventListener('click',async()=>{
    const input=document.getElementById(button.dataset.copyLink),status=button.closest('.share-dialog-body').querySelector('[data-copy-status]');
    try{if(navigator.clipboard&&window.isSecureContext)await navigator.clipboard.writeText(input.value);else{input.select();if(!document.execCommand('copy'))throw new Error('copy');}status.textContent='Link copied.';}
    catch{input.focus();input.select();status.textContent='Select and copy the link above.';}
}));
document.querySelectorAll('[data-survey-builder]').forEach(form=>{
    const list=form.querySelector('[data-survey-questions]'),template=document.querySelector('[data-survey-question-template]');
    const locked=form.dataset.locked==='1';
    const update=()=>{
        const cards=[...list.querySelectorAll('[data-survey-question]')];
        cards.forEach((card,index)=>{
            card.querySelector('[data-question-number]').textContent=`Question ${index+1}`;
            card.querySelectorAll('[name]').forEach(input=>input.name=input.name.replace(/^questions\[[^\]]+\]/,`questions[${index}]`));
            card.querySelectorAll('[id]').forEach(input=>input.id=input.id.replace(/question-(?:__INDEX__|\d+)-/,`question-${index}-`));
            card.querySelectorAll('[for]').forEach(label=>label.htmlFor=label.htmlFor.replace(/question-(?:__INDEX__|\d+)-/,`question-${index}-`));
            card.querySelector('[data-question-up]').disabled=locked||index===0;
            card.querySelector('[data-question-down]').disabled=locked||index===cards.length-1;
            card.querySelector('[data-question-remove]').disabled=locked||cards.length===1;
            const choices=['single_choice','multiple_choice'].includes(card.querySelector('[data-question-type]').value),panel=card.querySelector('[data-question-options]');
            panel.hidden=!choices;panel.querySelector('textarea').disabled=locked||!choices;panel.querySelector('textarea').required=choices&&!locked;
        });
        const add=form.querySelector('[data-question-add]');if(add)add.disabled=cards.length>=50;
    };
    form.querySelector('[data-question-add]')?.addEventListener('click',()=>{
        const bytes=crypto.getRandomValues(new Uint8Array(16));bytes[6]=(bytes[6]&15)|64;bytes[8]=(bytes[8]&63)|128;
        const hex=[...bytes].map(byte=>byte.toString(16).padStart(2,'0')).join('');const id=`${hex.slice(0,8)}-${hex.slice(8,12)}-${hex.slice(12,16)}-${hex.slice(16,20)}-${hex.slice(20)}`;
        const wrapper=document.createElement('div');wrapper.innerHTML=template.innerHTML.replaceAll('__ID__',id).replaceAll('__INDEX__',String(list.children.length));
        const card=wrapper.firstElementChild;list.append(card);update();card.querySelector('input:not([type=hidden])').focus();
    });
    list.addEventListener('click',event=>{
        if(locked)return;const button=event.target.closest('button'),card=button?.closest('[data-survey-question]');if(!card)return;
        if(button.hasAttribute('data-question-remove')&&list.children.length>1)card.remove();
        if(button.hasAttribute('data-question-up')&&card.previousElementSibling)list.insertBefore(card,card.previousElementSibling);
        if(button.hasAttribute('data-question-down')&&card.nextElementSibling)list.insertBefore(card.nextElementSibling,card);
        update();
    });
    list.addEventListener('change',update);update();
});
document.querySelectorAll('[data-certificate-create]').forEach(form=>{
    const type=form.querySelector('[data-certificate-subject]');
    const update=()=>form.querySelectorAll('[data-certificate-target]').forEach(panel=>{
        const active=panel.dataset.certificateTarget===type.value;panel.hidden=!active;
        panel.querySelectorAll('select').forEach(select=>{select.disabled=!active;select.required=active;});
    });
    type.addEventListener('change',update);update();
});
const updateLessonLanguage=form=>form.querySelectorAll('[data-lesson-language]').forEach(select=>{
    const language=select.value;
    select.form.querySelectorAll('[data-lesson-language-field]').forEach(field=>{
        const active=field.dataset.lessonLanguageField===language;field.dataset.languageHidden=active?'false':'true';
        field.querySelectorAll('input,textarea,select').forEach(control=>{
            const contentPanel=control.closest('[data-content-panel]');
            const visible=active&&(!contentPanel||!contentPanel.hidden);
            control.disabled=!visible;
            if(['title','title_lg','instructions','instructions_lg','description','description_lg'].includes(control.name))control.required=visible;
            if(['content_body','content_body_lg'].includes(control.name))control.required=visible&&select.form.querySelector('[data-content-source]')?.value==='write';
        });
    });
});
document.querySelectorAll('[data-lesson-language]').forEach(select=>{select.addEventListener('change',()=>updateLessonLanguage(select.form));updateLessonLanguage(select.form);});
// Modules and lessons belong to one course, so only offer those from the course chosen in the same form.
document.querySelectorAll('select[data-course-filter]').forEach(select=>{
    const course=select.form?.querySelector('select[name="course_id"]');
    if(!course)return;
    const update=()=>{
        select.querySelectorAll('option[data-course]').forEach(option=>{const other=option.dataset.course!==course.value;option.hidden=other;option.disabled=other;});
        if(select.selectedOptions[0]?.disabled)select.value='';
    };
    course.addEventListener('change',update);update();
});
document.querySelectorAll('[data-content-fields]').forEach(fields=>{
    const format=fields.querySelector('[data-content-format]'),source=fields.querySelector('[data-content-source]');
    const extensions={text:'.txt',file:'.pdf,.txt,.jpg,.jpeg,.png,.webp',video:'.mp4,.webm,.ogg,.ogv,.mov,.m4v',audio:'.mp3,.wav,.ogg,.m4a,.aac,.flac'};
    const update=()=>{
        const write=source.querySelector('[value="write"]');write.disabled=format.value!=='text';
        if(write.disabled&&source.value==='write')source.value='upload';
        fields.querySelectorAll('[data-content-panel]').forEach(panel=>{
            const active=panel.dataset.contentPanel===source.value;panel.hidden=!active;
            panel.querySelectorAll('input,textarea').forEach(input=>{input.disabled=!active;input.required=active&&(input.type!=='file'||fields.dataset.hasFile!=='1'||fields.dataset.originalFormat!==format.value);});
        });
        const file=fields.querySelector('[type="file"]');file.accept=extensions[format.value];
        fields.querySelector('[data-content-panel="upload"] label').textContent=`Upload ${format.options[format.selectedIndex].text.toLowerCase()}`;
        fields.querySelector('[data-content-file-help]').textContent=`Accepted: ${extensions[format.value]}. Maximum ${fields.dataset.maxMb||100} MB.`+(fields.dataset.hasFile==='1'&&fields.dataset.originalFormat===format.value?' Leave empty to keep the attached file.':'');
        if(fields.closest('form')?.querySelector('[data-lesson-language]'))updateLessonLanguage(fields.closest('form'));
    };
    format.addEventListener('change',update);source.addEventListener('change',update);update();
    // Let staff watch or listen to a chosen file before spending time uploading it.
    const picker=fields.querySelector('[type="file"]'),preview=fields.querySelector('[data-content-file-preview]');
    if(picker&&preview&&window.URL?.createObjectURL){
        let objectUrl=null;
        picker.addEventListener('change',()=>{
            if(objectUrl)URL.revokeObjectURL(objectUrl);objectUrl=null;preview.replaceChildren();preview.hidden=true;
            const file=picker.files?.[0];const kind=file&&['video','audio'].find(type=>file.type.startsWith(type+'/')||format.value===type);
            if(!kind)return;
            objectUrl=URL.createObjectURL(file);
            const label=document.createElement('strong');label.textContent=`Preview of ${file.name}`;
            const player=document.createElement(kind);player.controls=true;player.preload='metadata';player.src=objectUrl;player.className=kind==='video'?'resource-video':'resource-audio';
            player.addEventListener('error',()=>{const note=document.createElement('small');note.textContent='This browser can’t play this file, but you can still upload it.';player.replaceWith(note);},{once:true});
            preview.append(label,player);preview.hidden=false;
        });
    }
});
const certificateEditor=document.querySelector('[data-certificate-editor]');
if(certificateEditor){
    const canvas=certificateEditor.querySelector('[data-certificate-canvas]');
    const status=certificateEditor.querySelector('[data-certificate-preview-status]');
    const control=(key,property)=>certificateEditor.querySelector(`[name="placements[${key}][${property}]"]`);
    const selectField=key=>{
        certificateEditor.querySelectorAll('[data-placement-controls]').forEach(row=>row.open=row.dataset.placementControls===key);
        canvas.querySelectorAll('[data-placement]').forEach(item=>item.classList.toggle('is-selected',item.dataset.placement===key));
    };
    const sync=()=>{
        certificateEditor.querySelectorAll('[data-placement-controls]').forEach(row=>{
            const key=row.dataset.placementControls;
            const overlay=canvas?.querySelector(`[data-placement="${key}"]`);if(!overlay)return;
            const value=property=>control(key,property).value;
            overlay.hidden=!row.querySelector('[type=checkbox]').checked;
            overlay.style.left=value('x')+'%';overlay.style.top=value('y')+'%';overlay.style.width=value('width')+'%';overlay.style.textAlign={L:'left',C:'center',R:'right'}[value('align')];overlay.style.fontSize=(Number(value('font_size'))*25.4/72*canvas.clientWidth/Number(canvas.dataset.widthMm))+'px';
            overlay.style.color=value('color');overlay.style.fontFamily={dejavusans:'"DejaVu Sans", Arial, sans-serif',dejavuserif:'"DejaVu Serif", Georgia, serif',dejavusansmono:'"DejaVu Sans Mono", monospace'}[value('font_family')];
            overlay.style.fontWeight=value('font_style').includes('B')?'700':'400';overlay.style.fontStyle=value('font_style').includes('I')?'italic':'normal';
            const button=certificateEditor.querySelector(`[data-add-placement="${key}"]`);button.setAttribute('aria-pressed',String(!overlay.hidden));
        });
    };
    certificateEditor.addEventListener('input',sync);sync();
    if(canvas&&window.ResizeObserver)new ResizeObserver(sync).observe(canvas);
    const position=(key,x,y)=>{
        const width=Number(control(key,'width').value);
        control(key,'x').value=Math.max(0,Math.min(95,100-width,x)).toFixed(1);
        control(key,'y').value=Math.max(0,Math.min(95,y)).toFixed(1);sync();
    };
    canvas.querySelectorAll('[data-placement]').forEach(overlay=>{
        overlay.addEventListener('keydown',event=>{
            const key=overlay.dataset.placement;selectField(key);
            if(!['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(event.key))return;
            event.preventDefault();const step=event.shiftKey?1:0.1;
            position(key,Number(control(key,'x').value)+(event.key==='ArrowLeft'?-step:event.key==='ArrowRight'?step:0),Number(control(key,'y').value)+(event.key==='ArrowUp'?-step:event.key==='ArrowDown'?step:0));
        });
        overlay.addEventListener('click',()=>selectField(overlay.dataset.placement));
        overlay.addEventListener('pointerdown',event=>{
        event.preventDefault();overlay.focus({preventScroll:true});overlay.setPointerCapture(event.pointerId);selectField(overlay.dataset.placement);
        const rect=canvas.getBoundingClientRect(),key=overlay.dataset.placement;
        const x=control(key,'x'),y=control(key,'y');
        const initialX=Number(x.value),initialY=Number(y.value),startX=event.clientX,startY=event.clientY;
        const move=e=>position(key,initialX+(e.clientX-startX)*100/rect.width,initialY+(e.clientY-startY)*100/rect.height);
        const end=()=>{overlay.removeEventListener('pointermove',move);overlay.removeEventListener('pointerup',end);overlay.removeEventListener('pointercancel',end);};
        overlay.addEventListener('pointermove',move);overlay.addEventListener('pointerup',end);overlay.addEventListener('pointercancel',end);
        });
    });
    certificateEditor.querySelectorAll('[data-add-placement]').forEach(button=>{
        const key=button.dataset.addPlacement;
        button.addEventListener('click',()=>{control(key,'enabled').checked=true;selectField(key);sync();if(!canvas.hidden)canvas.querySelector(`[data-placement="${key}"]`).focus({preventScroll:true});});
        button.addEventListener('dragstart',event=>{event.dataTransfer.setData('text/plain',key);event.dataTransfer.effectAllowed='copy';});
    });
    canvas.addEventListener('dragover',event=>{event.preventDefault();event.dataTransfer.dropEffect='copy';});
    canvas.addEventListener('drop',event=>{
        event.preventDefault();const key=event.dataTransfer.getData('text/plain');if(![...certificateEditor.querySelectorAll('[data-add-placement]')].some(button=>button.dataset.addPlacement===key))return;
        const rect=canvas.getBoundingClientRect();control(key,'enabled').checked=true;position(key,(event.clientX-rect.left)*100/rect.width,(event.clientY-rect.top)*100/rect.height);selectField(key);
    });
    let previewVersion=0,objectUrl=null;
    const preview=async(url,format)=>{
        const version=++previewVersion;status.textContent='Loading design preview…';
        const image=canvas.querySelector('[data-certificate-image]'),target=canvas.querySelector('[data-certificate-pdf]');
        try{
            if(format==='pdf'){
                const pdfjs=await import('https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.10.38/pdf.min.mjs');pdfjs.GlobalWorkerOptions.workerSrc='https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.10.38/pdf.worker.min.mjs';
                const pdf=await pdfjs.getDocument(url).promise;
                try{
                    if(pdf.numPages!==1)throw new Error('Choose a single-page PDF.');
                    const page=await pdf.getPage(1),size=page.getViewport({scale:1}),viewport=page.getViewport({scale:1.5});
                    const buffer=document.createElement('canvas');buffer.width=viewport.width;buffer.height=viewport.height;
                    await page.render({canvasContext:buffer.getContext('2d'),viewport}).promise;if(version!==previewVersion)return;
                    target.width=buffer.width;target.height=buffer.height;target.getContext('2d').drawImage(buffer,0,0);target.hidden=false;image.hidden=true;
                    canvas.style.aspectRatio=`${size.width} / ${size.height}`;canvas.dataset.widthMm=String(size.width*25.4/72);
                }finally{await pdf.destroy();}
            }else{
                const loaded=new Image();loaded.src=url;await loaded.decode();if(version!==previewVersion)return;
                image.src=url;image.hidden=false;target.hidden=true;canvas.style.aspectRatio=`${loaded.naturalWidth} / ${loaded.naturalHeight}`;canvas.dataset.widthMm='297';
            }
            canvas.hidden=false;sync();status.textContent='Drag fields onto the design. Save to apply your changes to the PDF.';
        }catch(error){if(version===previewVersion)status.textContent=`Preview could not load. ${error.message||'Use the position controls and preview the saved PDF.'}`;}
    };
    certificateEditor.querySelector('[name="template"]').addEventListener('change',event=>{
        const file=event.target.files[0];if(!file)return;
        if(file.size>10*1024*1024){status.textContent='Choose a design no larger than 10 MB.';return;}
        if(objectUrl)URL.revokeObjectURL(objectUrl);objectUrl=URL.createObjectURL(file);
        preview(objectUrl,file.name.toLowerCase().endsWith('.pdf')?'pdf':'image');
    });
    if(canvas.dataset.background)preview(canvas.dataset.background,canvas.dataset.format);
}
const gatewayForm=document.querySelector('[data-payment-gateway]');
const bulkEnrollment=document.querySelector('#bulk-enrollment');
if(bulkEnrollment){
    const checks=[...document.querySelectorAll('input[form="bulk-enrollment"]:not(:disabled)')];
    const cohort=bulkEnrollment.querySelector('[name="cohort_id"]');
    const submit=bulkEnrollment.querySelector('[data-bulk-enrollment-submit]');
    const hint=document.querySelector('[data-bulk-enrollment-hint]');
    const updateBulkEnrollment=()=>{
        const selected=checks.filter(check=>check.checked).length;
        const ready=selected>0;
        if(submit)submit.disabled=!ready;
        if(hint)hint.textContent=selected?`${selected} participant${selected===1?'':'s'} selected. ${cohort.value?'Ready to enroll.':'Choose a cohort before submitting.'}`:'Select one or more participants to enable bulk enrollment.';
    };
    checks.forEach(check=>check.addEventListener('change',updateBulkEnrollment));
    cohort?.addEventListener('change',updateBulkEnrollment);
    document.querySelector('[data-select-enrollment]')?.addEventListener('click',()=>{
        const select=checks.some(check=>!check.checked);checks.forEach(check=>check.checked=select);updateBulkEnrollment();
    });
    updateBulkEnrollment();
}
if(gatewayForm){
    const types=JSON.parse(document.getElementById('payment-type-fields').textContent);
    const type=gatewayForm.querySelector('[name="provider_type"]');
    const api=gatewayForm.querySelector('[name="configure_api"]');
    const updateFields=()=>{
        const fields=types[type.value]||{};
        gatewayForm.querySelectorAll('[data-gateway-field]').forEach(container=>{
            const field=fields[container.dataset.gatewayField];
            const input=container.querySelector('input');
            const visible=Boolean(field)&&(!field.private||api.checked);
            container.hidden=!visible;input.disabled=!visible;input.required=visible&&Boolean(field.required||(api.checked&&field.api_required));
            if(field){container.querySelector('label').textContent=field.label+(input.required?' *':' (optional)');input.placeholder=`Enter ${field.label.toLowerCase()}`;}
        });
        const environment=gatewayForm.querySelector('[data-gateway-api-environment]');environment.hidden=!api.checked;environment.querySelector('select').disabled=!api.checked;
        gatewayForm.querySelector('[name="instructions"]').required=type.value==='Other';
    };
    type.addEventListener('change',updateFields);api.addEventListener('change',updateFields);updateFields();
}
if(aiSettings){
    const presets=JSON.parse(document.getElementById('ai-provider-presets').textContent);
    const provider=aiSettings.querySelector('#ai-provider');
    const choice=aiSettings.querySelector('#ai-model-choice');
    const model=aiSettings.querySelector('#ai-model');
    const baseUrl=aiSettings.querySelector('#ai-base-url');
    const testButton=aiSettings.querySelector('[data-ai-test]');
    const result=aiSettings.querySelector('[data-ai-test-result]');
    const syncModel=()=>{
        const custom=choice.value==='__custom';
        model.readOnly=!custom;
        if(!custom)model.value=choice.value;
        model.hidden=!custom;
        aiSettings.querySelector('.custom-model-label').hidden=!custom;
    };
    syncModel();
    choice.addEventListener('change',()=>{if(choice.value==='__custom')model.value='';syncModel();if(choice.value==='__custom')model.focus();});
    provider.addEventListener('change',()=>{
        const preset=presets[provider.value];
        choice.replaceChildren(...preset.models.map(value=>new Option(value,value)),new Option('Custom model ID','__custom'));
        choice.value=preset.models[0];baseUrl.value=preset.url;syncModel();
        result.textContent='Provider changed. Enter its API key and test the connection.';
        delete result.dataset.state;
    });
    let revision=0;
    aiSettings.addEventListener('input',()=>{revision++;result.textContent='';delete result.dataset.state;});
    testButton.addEventListener('click',async()=>{
        if(!aiSettings.reportValidity())return;
        if(aiSettings.querySelector('[name="clear_api_key"]')?.checked){result.textContent='Uncheck Remove saved API key before testing.';result.dataset.state='error';return;}
        const currentRevision=revision;
        testButton.disabled=true;result.textContent='Testing connection…';delete result.dataset.state;
        const data=Object.fromEntries(new FormData(aiSettings));delete data._method;
        try{
            const response=await fetch('/admin/site-settings/ai/test',{method:'POST',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify(data)});
            const payload=await response.json();
            if(currentRevision!==revision)return;
            result.textContent=payload.message||'Connection test failed. Try again shortly.';
            if(payload.errors)result.textContent=Object.values(payload.errors).flat().join(' ');
            result.dataset.state=response.ok&&payload.ok?'success':'error';
        }catch{if(currentRevision===revision){result.textContent='Could not complete the connection test. Check connectivity and try again.';result.dataset.state='error';}}
        finally{testButton.disabled=false;}
    });
}

// Forms marked data-form-tabs get one tab per [data-tab-label] section; without script every section stays visible.
document.querySelectorAll('form[data-form-tabs]').forEach((form,formIndex)=>{
    const sections=[...form.querySelectorAll('[data-tab-label]')].filter(section=>section.closest('form')===form);
    if(sections.length<2)return;
    const base=form.id||`form-tabs-${formIndex}`;
    const wrapper=document.createElement('div');wrapper.className='tabs form-tabs';wrapper.dataset.tabs='';
    const list=document.createElement('div');list.className='tab-list';list.setAttribute('role','tablist');list.setAttribute('aria-label',form.dataset.formTabs||'Form sections');
    wrapper.append(list);sections[0].before(wrapper);
    sections.forEach((section,index)=>{
        const tab=document.createElement('button');tab.type='button';tab.setAttribute('role','tab');tab.id=`${base}-tab-${index}`;tab.textContent=section.dataset.tabLabel;
        section.id||=`${base}-panel-${index}`;tab.setAttribute('aria-controls',section.id);tab.setAttribute('aria-selected',String(index===0));if(index)tab.tabIndex=-1;
        section.classList.add('tab-panel');section.setAttribute('role','tabpanel');section.setAttribute('aria-labelledby',tab.id);section.hidden=index>0;
        list.append(tab);wrapper.append(section);
    });
});

document.querySelectorAll('[data-tabs]').forEach(tabs=>{
    const tablist=tabs.querySelector('[role="tablist"]');
    const tabButtons=[...(tablist?.querySelectorAll('[role="tab"]')||[])];
    const panels=tabButtons.map(tab=>document.getElementById(tab.getAttribute('aria-controls'))).filter(Boolean);
    const activate=(tab,focus=false)=>{
        tabButtons.forEach(button=>{
            const selected=button===tab;
            button.setAttribute('aria-selected',String(selected));
            button.tabIndex=selected?0:-1;
            const panel=document.getElementById(button.getAttribute('aria-controls'));
            if(panel)panel.hidden=!selected;
        });
        if(focus)tab.focus();
    };
    tabs.classList.add('tabs-enhanced');
    const hashTarget=document.getElementById(decodeURIComponent(location.hash.slice(1)));
    const hashTab=hashTarget&&tabButtons.find(tab=>document.getElementById(tab.getAttribute('aria-controls'))?.contains(hashTarget));
    const requestedTab=document.querySelector('[data-open-settings-tab]')?.dataset.openSettingsTab;
    const requestedButton=document.getElementById(requestedTab?`settings-tab-${requestedTab}`:'');
    const requestedNestedButton=document.getElementById(document.querySelector('[data-open-tab-id]')?.dataset.openTabId||'');
    activate((requestedButton&&tabButtons.includes(requestedButton)?requestedButton:null)||(requestedNestedButton&&tabButtons.includes(requestedNestedButton)?requestedNestedButton:null)||hashTab||tabButtons.find(tab=>tab.getAttribute('aria-selected')==='true')||tabButtons[0]);
    tablist?.addEventListener('click',event=>{
        const tab=event.target.closest('[role="tab"]');
        if(tab&&tabButtons.includes(tab))activate(tab);
    });
    tablist?.addEventListener('keydown',event=>{
        const index=tabButtons.indexOf(document.activeElement);
        if(index<0)return;
        let next=index;
        if(event.key==='ArrowRight')next=(index+1)%tabButtons.length;
        else if(event.key==='ArrowLeft')next=(index-1+tabButtons.length)%tabButtons.length;
        else if(event.key==='Home')next=0;
        else if(event.key==='End')next=tabButtons.length-1;
        else return;
        event.preventDefault();activate(tabButtons[next],true);
    });
});

// Tabbed forms validate in script so a required field on a hidden tab opens that tab instead of failing silently.
const tabbedForms=[...document.querySelectorAll('form')].filter(form=>form.matches('[data-learner-profile]')||form.querySelector('.form-tabs'));
tabbedForms.forEach(form=>{form.noValidate=true;});
tabbedForms.forEach(form=>form.addEventListener('submit',event=>{
    const invalid=[...form.elements].find(field=>field.willValidate&&!field.checkValidity());
    if(!invalid)return;
    event.preventDefault();
    const panel=invalid.closest('[role="tabpanel"]');
    if(panel?.hidden){
        const tab=form.querySelector(`[aria-controls="${CSS.escape(panel.id)}"]`);
        tab?.click();
    }
    requestAnimationFrame(()=>{invalid.focus();invalid.reportValidity();});
}));

document.querySelectorAll('[data-dialog-open]').forEach(button=>button.addEventListener('click',()=>{
    document.getElementById(button.dataset.dialogOpen)?.showModal();
}));
document.querySelectorAll('[data-dialog-close]').forEach(button=>button.addEventListener('click',()=>button.closest('dialog')?.close()));
// Learners save files through an approved download request, so the media players offer no save menu.
document.addEventListener('contextmenu',event=>{if(event.target.closest?.('.resource-video,.resource-audio,.resource-image-viewer,.resource-document-viewer'))event.preventDefault();});
// Closing a dialog must stop anything still playing inside it, including embedded players.
document.querySelectorAll('dialog').forEach(dialog=>dialog.addEventListener('close',()=>{
    dialog.querySelectorAll('video,audio').forEach(media=>media.pause());
    dialog.querySelectorAll('.lesson-video iframe').forEach(frame=>{const src=frame.src;frame.src='about:blank';frame.src=src;});
}));
document.querySelectorAll('dialog').forEach(dialog=>dialog.addEventListener('click',event=>{
    if(event.target===dialog)dialog.close();
}));

document.querySelectorAll('form').forEach(form=>{
    const period=form.querySelector('select[name="period"]');
    const start=form.querySelector('input[name="start_date"]');
    const end=form.querySelector('input[name="end_date"]');
    if(!period||!start||!end)return;
    const updateDateRange=()=>{
        const custom=period.value==='custom';
        [start,end].forEach(input=>{
            input.closest('.field')?.toggleAttribute('hidden',!custom);
            input.disabled=!custom;
        });
    };
    period.addEventListener('change',updateDateRange);
    updateDateRange();
});

document.querySelectorAll('[data-dependent] input,[data-dependent] select,[data-dependent] textarea').forEach(input=>{
    input.dataset.requiredWhenActive='true';
    input.required=true;
});
document.querySelectorAll('select[data-toggle]').forEach(control=>{
    const updateDependent=()=>document.querySelectorAll(`[data-dependent="${CSS.escape(control.dataset.toggle)}"]`).forEach(field=>{
        const active=control.value==='1';
        field.hidden=!active;
        field.querySelectorAll('input,select,textarea').forEach(input=>{
            input.disabled=!active;
            if(input.dataset.requiredWhenActive==='true')input.required=active;
        });
    });
    control.addEventListener('change',updateDependent);
    updateDependent();
});

const reopen=document.querySelector('[data-reopen-dialog]');
if(reopen){
    const dialog=document.getElementById(reopen.dataset.reopenDialog),form=dialog?.querySelector('form');
    if(form)document.querySelectorAll('main > [data-form-feedback]').forEach(message=>form.prepend(message));
    dialog?.showModal();dialog?.querySelector('[data-form-feedback][role=alert]')?.focus();
}else document.querySelector('form [data-form-feedback][role=alert]')?.focus();

const preferenceKey='lwotowone-accessibility';
let preferences={scale:1,font:'site',spacing:'normal',colors:'normal',underline:false,motion:false};
try{preferences={...preferences,...JSON.parse(localStorage.getItem(preferenceKey)||'{}')};}catch{}
const applyPreferences=()=>{
    document.documentElement.style.zoom=String(preferences.scale);
    document.documentElement.classList.toggle('a11y-readable-font',preferences.font==='readable');
    document.documentElement.classList.toggle('a11y-serif-font',preferences.font==='serif');
    document.documentElement.classList.toggle('a11y-relaxed-spacing',preferences.spacing==='relaxed');
    document.documentElement.classList.toggle('a11y-wide-spacing',preferences.spacing==='wide');
    document.documentElement.classList.toggle('theme-high-contrast',preferences.colors==='contrast');
    document.documentElement.classList.toggle('theme-dark',preferences.colors==='dark');
    document.documentElement.classList.toggle('theme-grayscale',preferences.colors==='grayscale');
    document.documentElement.classList.toggle('underline-links',Boolean(preferences.underline));
    document.documentElement.classList.toggle('reduce-motion',Boolean(preferences.motion));
    document.querySelector('#a11y-text-size')?.setAttribute('value',String(Math.round(preferences.scale*100)));
    const output=document.querySelector('[data-a11y-output="text-size"]');if(output)output.value=`${Math.round(preferences.scale*100)}%`;
    ['font','spacing','colors'].forEach(key=>{const control=document.querySelector(`[data-accessibility="${key}"]`);if(control)control.value=preferences[key];});
    document.querySelector('[data-accessibility="underline"]')?.setAttribute('aria-pressed',String(Boolean(preferences.underline)));
    document.querySelector('[data-accessibility="motion"]')?.setAttribute('aria-pressed',String(Boolean(preferences.motion)));
};
const savePreferences=()=>{try{localStorage.setItem(preferenceKey,JSON.stringify(preferences));}catch{}applyPreferences();};
applyPreferences();
document.querySelectorAll('[data-accessibility]').forEach(button=>{
    if(button.matches('input[type="range"],select')){
        button.addEventListener(button.matches('input')?'input':'change',()=>{
            if(button.dataset.accessibility==='text-size')preferences.scale=Number(button.value)/100;
            else preferences[button.dataset.accessibility]=button.value;
            savePreferences();
        });
        return;
    }
    button.addEventListener('click',()=>{
    switch(button.dataset.accessibility){
        case'text-size':preferences.scale=Number(button.value)/100;break;
        case'font':preferences.font=button.value;break;
        case'spacing':preferences.spacing=button.value;break;
        case'colors':preferences.colors=button.value;break;
        case'underline':preferences.underline=!preferences.underline;break;
        case'motion':preferences.motion=!preferences.motion;break;
        case'read-aloud':{
            const readButton=button;
            if(window.speechSynthesis?.speaking){window.speechSynthesis.cancel();readButton.setAttribute('aria-pressed','false');readButton.innerHTML='<i class="fas fa-volume-up" aria-hidden="true"></i> Read page aloud';}
            else if(window.speechSynthesis&&window.SpeechSynthesisUtterance){const content=document.querySelector('#main,#auth-main')?.innerText?.trim();if(content){const speech=new SpeechSynthesisUtterance(content);speech.onend=()=>{readButton.setAttribute('aria-pressed','false');readButton.innerHTML='<i class="fas fa-volume-up" aria-hidden="true"></i> Read page aloud';};window.speechSynthesis.speak(speech);readButton.setAttribute('aria-pressed','true');readButton.innerHTML='<i class="fas fa-stop" aria-hidden="true"></i> Stop reading';}}
            break;
        }
        case'reset':preferences={scale:1,font:'site',spacing:'normal',colors:'normal',underline:false,motion:false};break;
    }
    savePreferences();
    });
});
document.addEventListener('keydown',event=>{if(event.altKey&&event.key==='0'){event.preventDefault();preferences={scale:1,font:'site',spacing:'normal',colors:'normal',underline:false,motion:false};savePreferences();}});

const helpChat=document.querySelector('[data-help-chat]');
if(helpChat){
    const toggle=helpChat.querySelector('.help-chat-toggle');
    const panel=helpChat.querySelector('.help-chat-panel');
    const close=helpChat.querySelector('[data-chat-close]');
    const input=helpChat.querySelector('#help-chat-input');
    const messages=helpChat.querySelector('[data-chat-messages]');
    const openChat=()=>{panel.hidden=false;toggle.setAttribute('aria-expanded','true');input.focus();};
    const closeChat=()=>{panel.hidden=true;toggle.setAttribute('aria-expanded','false');toggle.focus();};
    toggle.addEventListener('click',()=>panel.hidden?openChat():closeChat());
    close.addEventListener('click',closeChat);
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!panel.hidden)closeChat();});
    helpChat.querySelector('[data-chat-form]').addEventListener('submit',async event=>{
        event.preventDefault();const question=input.value.trim();if(!question)return;
        const userBubble=document.createElement('p');userBubble.className='chat-question';userBubble.textContent=question;messages.append(userBubble);
        input.value='';input.disabled=true;messages.scrollTop=messages.scrollHeight;
        const reply=document.createElement('p');reply.className='chat-reply';reply.textContent='One moment while I look into that…';messages.append(reply);
        try{
            const response=await fetch('/help/chat',{method:'POST',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content||''},body:JSON.stringify({message:question})});
            const result=await response.json();reply.textContent=response.ok&&result.reply?result.reply:'I could not reach the help service just now. Please visit /faq or contact our team at /contact.';
        }catch{reply.textContent='I could not reach the help service just now. Please visit /faq or contact our team at /contact.';}
        finally{input.disabled=false;input.focus();messages.scrollTop=messages.scrollHeight;}
    });
}


// Responsive primary navigation and dismissible profile menu.
document.querySelectorAll('[data-header-toggle]').forEach(toggle=>{
    const nav=document.getElementById(toggle.getAttribute('aria-controls'));
    toggle.addEventListener('click',()=>{
        const expanded=toggle.getAttribute('aria-expanded')==='true';
        toggle.setAttribute('aria-expanded',String(!expanded));
        nav.classList.toggle('is-open',!expanded);
        toggle.querySelector('i').className=`fas ${expanded?'fa-bars':'fa-times'}`;
    });
    nav?.addEventListener('click',event=>{if(event.target.closest('a')){toggle.setAttribute('aria-expanded','false');nav.classList.remove('is-open');toggle.querySelector('i').className='fas fa-bars';}});
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&toggle.getAttribute('aria-expanded')==='true'){toggle.click();toggle.focus();}});
});
document.querySelectorAll('[data-account-nav-toggle]').forEach(toggle=>{
    const nav=document.getElementById(toggle.getAttribute('aria-controls'));
    const setOpen=open=>{
        toggle.setAttribute('aria-expanded',String(open));
        toggle.querySelector('i').className=`fas ${open?'fa-times':'fa-bars'}`;
        toggle.querySelector('.sr-only').textContent=`${open?'Close':'Open'} account navigation`;
        nav?.classList.toggle('is-open',open);
    };
    toggle.addEventListener('click',()=>setOpen(toggle.getAttribute('aria-expanded')!=='true'));
    nav?.addEventListener('click',event=>{if(event.target.closest('a'))setOpen(false);});
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&toggle.getAttribute('aria-expanded')==='true'){setOpen(false);toggle.focus();}});
});
document.querySelectorAll('.profile-menu').forEach(menu=>document.addEventListener('click',event=>{if(menu.open&&!menu.contains(event.target))menu.open=false;}));

const pageBulkForm=document.querySelector('[data-page-bulk-form]');
if(pageBulkForm){
    const rows=[...document.querySelectorAll('[data-page-row-select]')];
    const selectAll=document.querySelector('[data-page-select-all]');
    const submit=pageBulkForm.querySelector('[data-page-bulk-submit]');
    const count=pageBulkForm.querySelector('[data-page-selected-count]');
    const update=()=>{
        const selected=rows.filter(input=>input.checked).length;
        count.textContent=selected;
        submit.disabled=selected===0;
        selectAll.checked=rows.length>0&&selected===rows.length;
        selectAll.indeterminate=selected>0&&selected<rows.length;
    };
    rows.forEach(input=>input.addEventListener('change',update));
    selectAll?.addEventListener('change',()=>{rows.forEach(input=>input.checked=selectAll.checked);update();});
    pageBulkForm.addEventListener('submit',event=>{
        if(!window.confirm(`Delete ${rows.filter(input=>input.checked).length} selected record(s)? This cannot be undone.`))event.preventDefault();
    });
    update();
}

document.querySelectorAll('[data-auto-dismiss]').forEach(message=>{
    window.setTimeout(()=>{
        message.classList.add('is-fading');
        window.setTimeout(()=>message.remove(),600);
    },5000);
});

// Registration: both policies must be opened and scrolled to the end before the learner can agree and continue.
const registerForm=document.querySelector('[data-register-form]');
if(registerForm){
    const keys=['terms','privacy'];
    const input=key=>registerForm.querySelector(`[data-policy-input="${key}"]`);
    const dialog=key=>document.querySelector(`[data-policy-dialog="${key}"]`);
    const consent=registerForm.querySelector('[data-policy-consent]');
    const unread=()=>keys.find(key=>input(key)?.value!=='1');
    const markRead=key=>{
        input(key).value='1';
        const status=registerForm.querySelector(`[data-policy-status="${key}"]`);
        status.innerHTML='<i class="fas fa-check-circle" aria-hidden="true"></i> Read';
        status.closest('[data-policy-open]').classList.add('is-read');
    };
    const open=key=>{
        const box=dialog(key);if(!box)return;
        box.showModal();
        const body=box.querySelector('[data-policy-body]');body.scrollTop=0;body.focus();checkEnd(box);
    };
    const checkEnd=box=>{
        const body=box.querySelector('[data-policy-body]');
        if(body.scrollTop+body.clientHeight<body.scrollHeight-8)return;
        box.querySelector('[data-policy-accept]').disabled=false;
        box.querySelector('[data-policy-hint]').textContent='Thank you for reading.';
    };
    keys.forEach(key=>{
        if(input(key)?.value==='1')markRead(key);
        const box=dialog(key);if(!box)return;
        box.querySelector('[data-policy-body]').addEventListener('scroll',()=>checkEnd(box),{passive:true});
        box.querySelector('[data-policy-accept]').addEventListener('click',()=>{
            markRead(key);box.close();
            const next=unread();
            if(next)open(next);else{consent.checked=true;consent.focus();}
        });
    });
    registerForm.querySelectorAll('[data-policy-open]').forEach(button=>button.addEventListener('click',()=>open(button.dataset.policyOpen)));
    consent.addEventListener('change',()=>{const next=unread();if(consent.checked&&next){consent.checked=false;open(next);}});
    // The form is split into tabs: first the terms and privacy notice, then the account details.
    const showTab=name=>document.getElementById(`register-tab-${name}`)?.click();
    registerForm.querySelector('[data-register-next]')?.addEventListener('click',()=>{
        const next=unread();
        if(next){open(next);return;}
        if(!consent.checked){consent.focus();consent.reportValidity();return;}
        showTab('details');
        registerForm.querySelector('#register-panel-details input:not([type=hidden]),#register-panel-details select')?.focus();
    });
    // A required field on a hidden tab can't be pointed out by the browser, so show its tab first.
    let switched=false;
    registerForm.addEventListener('invalid',event=>{
        if(switched)return;switched=true;setTimeout(()=>{switched=false;});
        const panel=event.target.closest('[role="tabpanel"]');
        if(panel?.hidden)document.getElementById(panel.getAttribute('aria-labelledby'))?.click();
    },true);
    registerForm.addEventListener('submit',event=>{const next=unread();if(next){event.preventDefault();showTab('policies');open(next);}});
}

// Learner profile: update the completion bar live as required answers are filled in.
const profileProgress=document.querySelector('[data-profile-progress]');
const learnerProfileForm=document.querySelector('form[data-learner-profile]');
if(profileProgress&&learnerProfileForm&&!profileProgress.classList.contains('is-complete')){
    const update=()=>{
        const groups=new Map();
        [...learnerProfileForm.elements].forEach(field=>{
            if(!field.required||!field.willValidate||field.closest('[hidden]:not([role="tabpanel"])'))return;
            const key=field.type==='radio'?`radio:${field.name}`:field;
            const filled=field.type==='radio'||field.type==='checkbox'?field.checked:field.value.trim()!=='';
            groups.set(key,(groups.get(key)||false)||filled);
        });
        const total=groups.size||1;const done=[...groups.values()].filter(Boolean).length;
        const percent=Math.round(100*done/total);
        profileProgress.querySelector('[data-profile-progress-value]').textContent=`${percent}%`;
        const bar=profileProgress.querySelector('[data-profile-progress-bar]');
        bar.setAttribute('aria-valuenow',String(percent));bar.querySelector('span').style.width=`${percent}%`;
        const note=profileProgress.querySelector('[data-profile-progress-note]');
        if(note)note.textContent=percent===100?'All required answers are filled in. Save your profile to unlock learning.':'Courses, lessons, resources, events and opportunities open once your profile is complete.';
    };
    learnerProfileForm.addEventListener('input',update);learnerProfileForm.addEventListener('change',()=>requestAnimationFrame(update));update();
}

document.querySelectorAll('form[data-upload-progress]').forEach(form=>{
    const status=form.querySelector('[data-upload-progress-status]');
    if(!status||!window.XMLHttpRequest||!window.FormData)return;
    const bar=status.querySelector('progress');
    const message=status.querySelector('span');
    form.addEventListener('submit',event=>{
        // Wait for any picture still being resized, then submit again with the smaller file.
        const shrinking=[...form.querySelectorAll('input[type="file"]')].map(input=>imageShrinkJobs.get(input)).filter(Boolean);
        if(shrinking.length){event.preventDefault();status.hidden=false;bar.value=0;message.textContent='Preparing picture…';Promise.allSettled(shrinking).then(()=>form.requestSubmit(event.submitter||undefined));return;}
        const files=[...form.querySelectorAll('input[type="file"]:not(:disabled)')].flatMap(input=>[...(input.files||[])]);
        if(!files.length)return;
        event.preventDefault();
        // Catch oversized files before uploading; the server would otherwise discard the whole form.
        const megabytes=bytes=>Math.max(1,Math.floor(bytes/1048576));
        const maxFile=Number(form.dataset.maxFileBytes)||0,maxRequest=Number(form.dataset.maxRequestBytes)||0;
        const large=maxFile&&files.find(file=>file.size>maxFile);
        if(large){status.hidden=false;bar.value=0;message.textContent=`“${large.name}” is ${megabytes(large.size)} MB. The largest file this server accepts is ${megabytes(maxFile)} MB.`;return;}
        if(maxRequest&&files.reduce((total,file)=>total+file.size,0)>maxRequest){status.hidden=false;bar.value=0;message.textContent=`These files add up to more than ${megabytes(maxRequest)} MB. Save fewer at a time.`;return;}
        const button=form.querySelector('button[type="submit"]');
        if(button)button.disabled=true;
        status.hidden=false;bar.value=0;message.textContent='Uploading… 0%';
        const request=new XMLHttpRequest();
        request.open((form.getAttribute('method')||'post').toUpperCase(),form.action);
        request.setRequestHeader('Accept','application/json');
        request.setRequestHeader('X-Requested-With','XMLHttpRequest');
        request.upload.addEventListener('progress',progress=>{
            if(!progress.lengthComputable)return;
            const percent=Math.round(progress.loaded/progress.total*100);
            bar.value=percent;message.textContent=percent<100?`Uploading… ${percent}%`:'Processing upload…';
        });
        const fail=text=>{bar.value=0;message.textContent=text;if(button)button.disabled=false;};
        request.addEventListener('load',()=>{
            let body={};try{body=JSON.parse(request.responseText||'{}');}catch(error){}
            if(request.status>=200&&request.status<300){
                const target=new URL(body.redirect||location.href,location.href);
                if(target.pathname===location.pathname&&target.search===location.search){history.replaceState(null,'',target);location.reload();}else location.assign(target);
                return;
            }
            if(request.status===413)return fail('This file is larger than the server allows. Choose a smaller file and try again.');
            if(request.status===419)return fail('Your session has expired. Refresh the page and try again.');
            fail(Object.values(body.errors||{}).flat()[0]||body.message||'The upload could not be saved. Please try again.');
        });
        request.addEventListener('error',()=>fail('The upload was interrupted. Check your connection and try again.'));
        request.send(new FormData(form));
    });
});

document.querySelectorAll('[data-lesson-order]').forEach(form=>{
    const groups=form.querySelector('[data-order-groups]'),status=form.querySelector('[data-order-status]');
    let dragged=null,dirty=false;
    const items=()=>[...form.querySelectorAll('[data-order-item]')];
    const update=()=>{
        items().forEach((item,index)=>{
            item.querySelector('[data-order-number]').textContent=String(index+1).padStart(2,'0');
            item.querySelector('[data-order-up]').disabled=!item.previousElementSibling;
            item.querySelector('[data-order-down]').disabled=!item.nextElementSibling;
        });
        form.querySelectorAll('[data-order-module]').forEach(module=>{
            const up=module.querySelector('[data-order-up]'),down=module.querySelector('[data-order-down]');
            if(up)up.disabled=!module.previousElementSibling?.hasAttribute('data-order-module');
            if(down)down.disabled=!module.nextElementSibling;
        });
    };
    const moved=element=>{
        dirty=true;update();if(!status)return;
        const name=element.querySelector('[data-order-name]')?.textContent.trim()||'Item';
        status.textContent=element.hasAttribute('data-order-item')?`Moved ${name} to position ${element.querySelector('[data-order-number]').textContent}. Save to keep this order.`:`Moved module ${name}. Save to keep this order.`;
    };
    form.addEventListener('click',event=>{
        const button=event.target.closest('[data-order-up],[data-order-down]');if(!button)return;
        const target=button.closest('[data-order-item]')||button.closest('[data-order-module]');if(!target)return;
        if(button.hasAttribute('data-order-up')&&target.previousElementSibling)target.parentElement.insertBefore(target,target.previousElementSibling);
        else if(button.hasAttribute('data-order-down')&&target.nextElementSibling)target.parentElement.insertBefore(target.nextElementSibling,target);
        else return;
        moved(target);if(button.disabled)(button.parentElement.querySelector('button:not(:disabled)')||button).focus();else button.focus();
    });
    form.addEventListener('dragstart',event=>{
        const item=event.target.closest?.('[data-order-item]');if(!item)return;
        dragged=item;item.classList.add('is-dragging');event.dataTransfer.effectAllowed='move';event.dataTransfer.setData('text/plain',item.querySelector('[name="lessons[]"]').value);
    });
    form.addEventListener('dragover',event=>{
        if(!dragged)return;const list=event.target.closest('[data-order-list]');if(list!==dragged.parentElement)return;
        event.preventDefault();event.dataTransfer.dropEffect='move';
        const next=[...list.querySelectorAll('[data-order-item]:not(.is-dragging)')].find(item=>{const box=item.getBoundingClientRect();return event.clientY<box.top+box.height/2;});
        if(next!==dragged.nextElementSibling)next?list.insertBefore(dragged,next):list.append(dragged);
    });
    form.addEventListener('drop',event=>{if(dragged)event.preventDefault();});
    form.addEventListener('dragend',()=>{if(!dragged)return;const item=dragged;dragged=null;item.classList.remove('is-dragging');moved(item);});
    form.addEventListener('submit',()=>{dirty=false;});
    window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});
    if(groups)update();
});
// Hero/featured media: pick no media, a picture, a video file or a video link, then show only the fields that choice needs.
document.querySelectorAll('[data-featured-media]').forEach(group=>{
    const form=group.closest('form');if(!form)return;
    const radios=[...group.querySelectorAll('[data-featured-source]')],panels=[...form.querySelectorAll('[data-featured-panel]')];
    const label=form.querySelector('[data-featured-upload-label]'),help=form.querySelector('[data-featured-upload-help]'),file=form.querySelector('input[type="file"][name="media"]');
    const keep=group.dataset.savedSource;
    const uploads={
        image:{label:'Upload a picture',accept:'image/jpeg,image/png,image/webp',help:'JPG, PNG or WebP. Large photos are resized automatically.'},
        video:{label:'Upload a video',accept:'video/mp4,video/webm',help:'MP4 or WebM, up to 50 MB.'},
    };
    const update=()=>{
        const source=radios.find(radio=>radio.checked)?.value||'none';
        panels.forEach(panel=>{
            const active=panel.dataset.featuredPanel.split(' ').includes(source);panel.hidden=!active;
            // Hidden fields are disabled so a file picked before switching is not uploaded.
            panel.querySelectorAll('input').forEach(input=>{input.disabled=!active;});
        });
        const upload=uploads[source];
        if(upload&&file){
            if(file.accept!==upload.accept&&file.value)file.value='';
            file.accept=upload.accept;file.required=keep!==source;
            if(label)label.textContent=upload.label;
            if(help)help.textContent=upload.help+(keep===source?' Leave empty to keep the current file.':'');
        }
        const link=form.querySelector('input[name="media_url"]');if(link)link.required=source==='link';
    };
    radios.forEach(radio=>radio.addEventListener('change',update));update();
});
// Large photos are resized in the browser before upload, so they fit the server's upload limit and upload quickly.
// The server resizes again if this is skipped (older browsers, no JavaScript).
const imageShrinkJobs=new WeakMap();
const shrinkPicture=async input=>{
    const file=input.files?.[0];
    if(!file||!/^image\/(jpeg|png|webp)$/.test(file.type)||!window.createImageBitmap||!window.DataTransfer)return;
    const maxEdge=1600,smallBytes=1.5*1024*1024;
    let bitmap;
    try{bitmap=await createImageBitmap(file,{imageOrientation:'from-image'});}catch(error){return;}
    try{
        const scale=Math.min(1,maxEdge/Math.max(bitmap.width,bitmap.height));
        if(scale===1&&file.size<=smallBytes)return;
        const canvas=document.createElement('canvas');
        canvas.width=Math.max(1,Math.round(bitmap.width*scale));canvas.height=Math.max(1,Math.round(bitmap.height*scale));
        const type=file.type==='image/jpeg'?'image/jpeg':'image/webp';
        const context=canvas.getContext('2d');
        context.imageSmoothingQuality='high';context.drawImage(bitmap,0,0,canvas.width,canvas.height);
        const blob=await new Promise(resolve=>canvas.toBlob(resolve,type,0.85));
        // Keep the original if the browser cannot write this format or the result is not smaller.
        if(!blob||blob.type!==type||blob.size>=file.size||input.files?.[0]!==file)return;
        const name=file.name.replace(/\.[^.]+$/,'')+(type==='image/jpeg'?'.jpg':'.webp');
        const transfer=new DataTransfer();transfer.items.add(new File([blob],name,{type,lastModified:Date.now()}));
        input.files=transfer.files;
    }finally{bitmap.close?.();}
};
document.addEventListener('change',event=>{
    const input=event.target;
    if(!(input instanceof HTMLInputElement)||input.type!=='file'||!input.matches('[data-shrink-image]'))return;
    const job=shrinkPicture(input).catch(()=>{}).finally(()=>{if(imageShrinkJobs.get(input)===job)imageShrinkJobs.delete(input);});
    imageShrinkJobs.set(input,job);
});
// Course banner video plays silently on a loop, with a pause button; it stays still for people who prefer reduced motion.
document.querySelectorAll('[data-hero-video]').forEach(video=>{
    const toggle=video.parentElement.querySelector('[data-hero-video-toggle]');
    const label=toggle?.querySelector('span'),icon=toggle?.querySelector('i');
    const show=()=>{if(!toggle)return;const paused=video.paused;label.textContent=paused?'Play video':'Pause video';icon.className=paused?'fas fa-play':'fas fa-pause';};
    video.addEventListener('play',show);video.addEventListener('pause',show);
    toggle?.addEventListener('click',()=>{if(video.paused)video.play().catch(()=>{});else video.pause();});
    if(toggle)toggle.hidden=false;
    if(!window.matchMedia('(prefers-reduced-motion: reduce)').matches)video.play().catch(show);
    show();
});

// Banner colour: the picker and the text box stay in step; clearing the text box keeps the brand colour.
document.addEventListener('input',event=>{
    const field=event.target.closest?.('[data-color-field]');if(!field)return;
    const picker=field.querySelector('[data-color-picker]'),text=field.querySelector('[data-color-text]');
    if(event.target===picker)text.value=picker.value.toUpperCase();
    else if(event.target===text&&/^#[0-9a-f]{6}$/i.test(text.value.trim()))picker.value=text.value.trim().toLowerCase();
});
document.addEventListener('click',event=>{
    const clear=event.target.closest?.('[data-color-clear]');if(!clear)return;
    const text=clear.closest('[data-color-field]')?.querySelector('[data-color-text]');if(text){text.value='';text.focus();}
});
