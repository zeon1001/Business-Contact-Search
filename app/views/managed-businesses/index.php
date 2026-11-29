<?php require_once __DIR__.'/../../models/PhpUploadLimits.php'; $noteUploadLimits=PhpUploadLimits::current(); ?>
<div class="card">
    <h1 class="card-header">Managed Businesses</h1>
    <div class="mb-actions"><input id="mb-search" type="search" placeholder="Search name or address" aria-label="Search businesses"><button type="button" class="btn btn-primary" id="mb-add">Add business</button></div>
    <p id="mb-status" class="ui-status" role="status" aria-live="polite"></p>
    <div class="mb-scroll"><table id="mb-table" class="table mb-business-table"><thead><tr><th>Business</th><th>Address</th><th>Contact</th><th>Industry</th><th><span class="mb-muted">Details</span></th></tr></thead><tbody></tbody></table></div>
    <div class="mb-pagination"><span id="mb-page"></span><div class="pagination-btns"><button type="button" class="btn btn-secondary" id="mb-prev">Previous</button><button type="button" class="btn btn-secondary" id="mb-next">Next</button></div></div>
</div>
<dialog id="mb-dialog" class="mb-dialog" aria-labelledby="mb-title">
    <form id="mb-form">
        <div class="mb-modal-header"><div><h2 id="mb-title">Add managed business</h2><p class="mb-muted">Start with a name and street address. Other details are optional.</p></div><button type="button" class="mb-close" id="mb-add-close" aria-label="Close add business">&times;</button></div>
        <div class="mb-modal-body">
            <fieldset class="mb-section"><legend>Business information</legend><div class="mb-grid" id="mb-fields-business"></div><div id="mb-selected-logo" class="mb-selected-logo" hidden></div></fieldset>
            <fieldset class="mb-section"><legend>Location</legend><div class="mb-grid" id="mb-fields-location"></div>
                <div class="mb-lookup-box"><p>Compare your entries with the directories. Blank fields with one source are preselected; if more than one directory supplies a blank field, choose the source before saving.</p><button type="button" class="btn btn-secondary" id="mb-lookup">Look up details</button><p id="mb-lookup-status" role="status" aria-live="polite"></p><div id="mb-add-comparison-actions" class="mb-rescan-actions" hidden><p id="mb-choice-status" role="status" aria-live="polite"></p><button type="button" class="btn btn-primary" id="mb-use-comparison">Use selected values</button></div><div id="mb-matches"></div></div>
            </fieldset>
            <fieldset class="mb-section"><legend>Contact details</legend><div class="mb-grid" id="mb-fields-contact"></div></fieldset>
            <fieldset class="mb-section"><legend>Industry</legend><div class="mb-grid" id="mb-fields-industry"></div></fieldset>
            <fieldset class="mb-section"><legend>Map coordinates</legend><p class="mb-muted">Optional. Add both coordinates to show a precise location on the map, or use coordinates from a matching record.</p><div class="mb-grid" id="mb-fields-coordinates"></div></fieldset>
            <fieldset class="mb-section"><legend>Internal notes</legend><div class="mb-grid" id="mb-fields-notes"></div></fieldset>
        </div>
        <div class="mb-modal-footer"><p id="mb-save-status" role="status" aria-live="polite"></p><button class="btn btn-secondary" id="mb-cancel" type="button">Cancel</button><button class="btn btn-primary" id="mb-save" type="submit">Save business</button></div>
    </form>
</dialog>
<dialog id="mb-detail-dialog" class="mb-dialog" aria-labelledby="mb-detail-title">
    <div class="mb-modal-header"><div><h2 id="mb-detail-title">Business details</h2><p id="mb-detail-subtitle" class="mb-muted"></p></div><button type="button" class="mb-close" id="mb-detail-close" aria-label="Close business details">&times;</button></div>
    <div class="mb-modal-body" id="mb-detail-body" aria-live="polite"></div>
    <div id="mb-delete-confirm" class="mb-delete-confirm" hidden>
        <p id="mb-delete-question"></p><p class="mb-muted">The business will be removed from this list. Its saved details and history will be retained.</p>
        <div class="mb-actions"><button type="button" class="btn mb-delete-button" id="mb-delete-confirm-button">Delete business</button><button type="button" class="btn btn-secondary" id="mb-delete-cancel">Keep business</button></div>
    </div>
    <div class="mb-modal-footer"><p id="mb-delete-status" role="status" aria-live="polite"></p><button type="button" class="btn btn-primary" id="mb-edit">Edit business</button><button type="button" class="btn mb-delete-button" id="mb-delete" disabled>Delete business</button><button type="button" class="btn btn-secondary" id="mb-detail-done">Close</button></div>
</dialog>
<dialog id="mb-edit-dialog" class="mb-dialog" aria-labelledby="mb-edit-title">
    <div class="mb-detail-tabs" role="tablist" aria-label="Edit business"><button type="button" id="mb-edit-details-tab" role="tab" aria-controls="mb-edit-form" aria-selected="true">Business details</button><button type="button" id="mb-edit-contacts-tab" role="tab" aria-controls="mb-edit-contacts-panel" aria-selected="false" tabindex="-1">Contacts</button></div>
    <form id="mb-edit-form" role="tabpanel" aria-labelledby="mb-edit-details-tab">
        <div class="mb-modal-header"><div><h2 id="mb-edit-title">Edit business</h2><p class="mb-muted">Changes are recorded in Record Admin → Change history.</p></div><button type="button" class="mb-close" id="mb-edit-close" aria-label="Close business editor">&times;</button></div>
        <div class="mb-modal-body" id="mb-edit-fields"></div>
        <div class="mb-modal-footer"><p id="mb-edit-status" role="status" aria-live="polite"></p><button type="button" class="btn btn-secondary" id="mb-edit-cancel">Cancel</button><button type="submit" class="btn btn-primary" id="mb-edit-save">Save changes</button></div>
    </form>
    <div id="mb-edit-contacts-panel" role="tabpanel" aria-labelledby="mb-edit-contacts-tab" hidden></div>
    <div class="mb-modal-footer" id="mb-edit-contacts-footer" hidden><button type="button" class="btn btn-secondary" id="mb-edit-contacts-close">Close editor</button></div>
</dialog>
<dialog id="mb-note-dialog" class="mb-dialog mb-note-dialog" aria-labelledby="mb-note-title" data-endpoint="<?php echo htmlspecialchars($base_url . 'api/managed-businesses/notes',ENT_QUOTES,'UTF-8'); ?>" data-file-endpoint="<?php echo htmlspecialchars($base_url . 'api/managed-businesses/file',ENT_QUOTES,'UTF-8'); ?>">
    <div class="mb-modal-header"><div><h2 id="mb-note-title">New note</h2><p id="mb-note-dates" class="mb-muted"></p></div><button type="button" class="mb-close" id="mb-note-close" aria-label="Close note">&times;</button></div>
    <div class="mb-modal-body">
        <div id="mb-note-editor" aria-label="Note content"></div>
        <h3 class="mb-attachment-heading">Attachments</h3>
        <div class="mb-dropzone" id="mb-note-dropzone" tabindex="0" role="button" aria-label="Choose files or drop files here" data-upload-limits="<?php echo htmlspecialchars(json_encode($noteUploadLimits,JSON_THROW_ON_ERROR),ENT_QUOTES,'UTF-8'); ?>">
            <strong>Drop files here or click to browse</strong><span class="mb-muted" id="mb-note-upload-limits"></span>
        </div>
        <input type="file" id="mb-note-files" multiple hidden>
        <div id="mb-note-attachments" class="mb-attachment-list"></div>
    </div>
    <div class="mb-modal-footer"><p id="mb-note-status" role="status" aria-live="polite"></p><button type="button" class="btn btn-secondary" id="mb-note-cancel">Cancel</button><button type="button" class="btn btn-primary" id="mb-note-save">Save note</button></div>
</dialog>
<script>
(function(){
    const endpoint = <?php echo json_encode($base_url . 'api/managed-businesses/data'); ?>;
    const fields = {name:'Business name',street_address:'Street address',legal_name:'Legal name',unit_suite:'Unit / suite',address_line_2:'Address line 2',suburb:'Suburb',city:'City',region:'Region',postcode:'Postcode',country_code:'Country code (e.g. NZ)',phone:'Phone',email:'Email',website_url:'Website',description:'Description',logo_url:'Logo URL',favicon_url:'Favicon URL',industry_code:'Industry code',industry_name:'Industry',latitude:'Latitude',longitude:'Longitude',notes:'Internal notes'};
    const labels = {companies_office:'Companies Office',google_maps:'Google Maps',openstreetmap:'OpenStreetMap'};
    const tileUrl = <?php echo json_encode($config['map']['local_tile_url']); ?>;
    const logoEndpoint = <?php echo json_encode($base_url . 'api/managed-businesses/logo'); ?>;
    const sourceIcons = <?php echo json_encode(['companies_office'=>$base_url.'public/images/companies_office-logo-2026.png','google_maps'=>$base_url.'public/images/Google_Maps_Logo_2020.svg','openstreetmap'=>$base_url.'public/images/openstreetmap-icon.svg']); ?>;
    const sections = {
        business:['name','legal_name','description','logo_url','favicon_url'],
        location:['unit_suite','street_address','address_line_2','suburb','city','region','postcode','country_code'],
        contact:['phone','email','website_url'],industry:['industry_name','industry_code'],
        coordinates:['latitude','longitude'],notes:['notes']
    };
    const $ = id=>document.getElementById(id);
    const dialog=$('mb-dialog'), form=$('mb-form'); let origins={}, selectedLogo='', selectedFavicon='', page=1, listSequence=0, lookupSequence=0, timer, searchTimer, saving=false;
    const inputs={};
    let addComparison=null, directoryExtras={additional_industries:null,opening_hours:null,business_images:null}, addChoiceState={selections:{},unresolved:[]}, lookupInProgress=false, detailRescanController=null;
    function el(tag,text){const n=document.createElement(tag);if(text!==undefined)n.textContent=text;return n;}
    async function request(body,query=''){
        const r=await fetch(endpoint+query,body?{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(body)}:{});
        const d=await r.json();if(!r.ok||!d.success)throw new Error(d.error||'Request failed');return d;
    }
    for(const key of Object.values(sections).flat()){
        const label=fields[key];
        const wrap=el('label',label),input=el(['description','notes'].includes(key)?'textarea':'input');input.name=key;inputs[key]=input;
        if(['logo_url','favicon_url'].includes(key))wrap.hidden=true;
        input.required=['name','street_address'].includes(key);
        if(['latitude','longitude'].includes(key)){input.type='number';input.step='any';input.min=key==='latitude'?-90:-180;input.max=key==='latitude'?90:180;}
        else if(key==='email')input.type='email';else if(['website_url','logo_url','favicon_url'].includes(key)){input.type='text';input.inputMode='url';input.addEventListener('blur',()=>{if(input.value.trim()&&!/^[a-z][a-z0-9+.-]*:/i.test(input.value.trim()))input.value='https://'+input.value.trim();});}
        const hint=el('span');hint.className='mb-origin';hint.id='mb-origin-'+key;
        input.addEventListener('input',()=>{delete origins[key==='latitude'||key==='longitude'?'geocode':key];hint.textContent='Manual entry';if(['latitude','longitude'].includes(key)){$('mb-origin-latitude').textContent='Manual entry';$('mb-origin-longitude').textContent='Manual entry';}if(key==='favicon_url'){selectedFavicon='';}if(key==='logo_url'){selectedLogo='';$('mb-selected-logo').hidden=true;}if(['name','street_address'].includes(key)){clearTimeout(timer);lookupSequence++;resetComparison();setLookupBusy(false);$('mb-lookup-status').textContent='';if(inputs.name.value.trim().length>=2&&inputs.street_address.value.trim())setLookupBusy(true);timer=setTimeout(lookup,700);}else addComparison?.updateManaged(managedFormValues(),['latitude','longitude'].includes(key)?'geocode':key==='logo_url'?'logo_path':key==='favicon_url'?'favicon_path':key);});
        if(['description','notes','logo_url','website_url','address_line_2'].includes(key))wrap.className='mb-wide';
        if(input.tagName==='TEXTAREA')input.rows=3;
        if(key==='phone')input.type='tel';
        const autocomplete={name:'organization',street_address:'address-line1',address_line_2:'address-line2',city:'address-level2',region:'address-level1',postcode:'postal-code',country_code:'country',phone:'tel',email:'email',website_url:'url'};
        if(autocomplete[key])input.autocomplete=autocomplete[key];
        if(key==='country_code'){input.maxLength=2;input.placeholder='NZ';}
        if(['website_url','logo_url'].includes(key))input.placeholder='www.example.com or https://example.com';
        if(input.required)wrap.firstChild.textContent+=' *';
        wrap.append(input,hint);$('mb-fields-'+Object.keys(sections).find(section=>sections[section].includes(key))).append(wrap);
    }
    async function load(){
        const seq=++listSequence;$('mb-status').textContent='Loading businesses...';$('mb-status').dataset.state='loading';
        try{const d=await request(null,'?search='+encodeURIComponent($('mb-search').value)+'&page='+page);if(seq!==listSequence)return;page=d.page;
            const tbody=$('mb-table').querySelector('tbody');tbody.replaceChildren();
            for(const b of d.businesses){const tr=el('tr');
                const nameCell=el('td'),nameButton=el('button');nameButton.type='button';nameButton.className='mb-business-link mb-business-identity';nameButton.setAttribute('aria-haspopup','dialog');
                const logo=businessLogo(b);if(logo){const img=el('img');img.src=logo;img.alt='';img.className='mb-logo-thumb';img.loading='lazy';img.referrerPolicy='no-referrer';img.addEventListener('error',()=>img.remove());nameButton.append(img);}nameButton.append(el('span',b.name));if(Number(b.is_member)===1)nameButton.append(memberBadge());nameCell.append(nameButton);let photoCount=0;try{photoCount=(typeof b.business_images==='string'?JSON.parse(b.business_images):b.business_images)?.length||0;}catch(e){}if(photoCount){const count=el('small',photoCount+' image'+(photoCount===1?'':'s'));count.className='mb-media-count';nameCell.append(count);}
                tr.append(nameCell,el('td',addressText(b)),el('td',[b.phone,b.email,b.website_url].filter(Boolean).join(' • ')),el('td',b.industry_name||'—'));
                const td=el('td'),view=el('button','View details');view.type='button';view.className='btn btn-secondary';view.setAttribute('aria-haspopup','dialog');view.setAttribute('aria-label','View details for '+b.name);td.append(view);const edit=el('button','Edit');edit.type='button';edit.className='btn btn-secondary';edit.setAttribute('aria-label','Edit '+b.name);edit.setAttribute('aria-haspopup','dialog');edit.onclick=async e=>{e.stopPropagation();await openDetails(b.id,b.name);if(activeBusiness&&String(activeBusiness.id)===String(b.id))openEditor();};td.append(edit);tr.append(td);
                tr.addEventListener('click',e=>{if(!e.target.closest('button'))nameButton.focus();openDetails(b.id,b.name);});tbody.append(tr);
            }
            $('mb-status').dataset.state=d.total?'ready':'empty';$('mb-status').textContent=d.total?d.total+' businesses':'No managed businesses yet. Add a business to get started.';$('mb-page').textContent='Page '+page+' of '+Math.max(1,Math.ceil(d.total/25));$('mb-prev').disabled=page<=1;$('mb-next').disabled=page*25>=d.total;
        }catch(e){if(seq===listSequence){$('mb-status').dataset.state='error';$('mb-status').textContent=e.message;}}
    }
    const detailDialog=$('mb-detail-dialog');let detailSequence=0, detailMap=null, activeBusiness=null, deleting=false, rescanApplying=false;
    const extraLabels={favicon_path:'Downloaded favicon path',logo_path:'Downloaded logo path',id:'Record ID',additional_industries:'Additional industries',opening_hours:'Opening hours',business_images:'Business images',created_at:'Created at',updated_at:'Updated at',archived_at:'Archived at',geocode:'Map coordinates',managed_business_id:'Managed business ID',source_link_id:'Source link ID',enrichment_run_id:'Enrichment run ID',field_name:'Field',source_record_id:'Source record ID',source_type:'Source',source_snapshot:'Source snapshot',source_hash:'Source hash'};
    function clearWebsitePlaceholder(input){
        input.addEventListener('blur',()=>{if(/^(?:https?:\/\/)?no\s+website\/?$/i.test(input.value.trim())){input.value='';input.dispatchEvent(new Event('input',{bubbles:true}));}});
    }
    clearWebsitePlaceholder(inputs.website_url);
    const labelFor=key=>fields[key]||extraLabels[key]||key.replace(/_/g,' ').replace(/^./,c=>c.toUpperCase());
    const editDialog=$('mb-edit-dialog'),editForm=$('mb-edit-form'),editInputs={},jsonFields=['additional_industries','opening_hours','business_images'];
    let editBusiness=null,editInitial={},editSaving=false,editSequence=0,loadEditorContacts=()=>{};
    function editorTab(contacts){
        editForm.hidden=contacts;$('mb-edit-contacts-panel').hidden=!contacts;$('mb-edit-contacts-footer').hidden=!contacts;
        for(const [id,selected] of [['mb-edit-details-tab',!contacts],['mb-edit-contacts-tab',contacts]]){$(id).setAttribute('aria-selected',String(selected));$(id).tabIndex=selected?0:-1;}
        if(contacts)loadEditorContacts();
    }
    $('mb-edit-details-tab').onclick=()=>{if(!editSaving)editorTab(false);};$('mb-edit-contacts-tab').onclick=()=>{if(!editSaving)editorTab(true);};
    for(const id of ['mb-edit-details-tab','mb-edit-contacts-tab'])$(id).addEventListener('keydown',event=>{if(!['ArrowRight','ArrowLeft','Home','End'].includes(event.key))return;event.preventDefault();const contacts=event.key==='End'||(event.key!=='Home'&&id==='mb-edit-details-tab');editorTab(contacts);$(contacts?'mb-edit-contacts-tab':'mb-edit-details-tab').focus();});
    for(const [section,keys] of Object.entries({...sections,industry:[...sections.industry,'additional_industries','opening_hours'],media:['business_images']})){
        const group=el('fieldset'),grid=el('div');group.className='mb-section';grid.className='mb-grid';group.append(el('legend',section==='notes'?'Original notes':section.charAt(0).toUpperCase()+section.slice(1)));
        for(const key of keys){
            const label=el('label',labelFor(key)),input=el(['description','notes',...jsonFields].includes(key)?'textarea':'input');input.name='edit-'+key;input.id='mb-edit-'+key;editInputs[key]=input;
            input.required=['name','street_address'].includes(key);
            if(key==='website_url')clearWebsitePlaceholder(input);
            if(['latitude','longitude'].includes(key)){input.type='number';input.step='any';input.min=key==='latitude'?-90:-180;input.max=key==='latitude'?90:180;}
            else if(key==='email')input.type='email';else if(key==='phone')input.type='tel';
            if(input.tagName==='TEXTAREA'){input.rows=4;label.className='mb-wide';}
            if(jsonFields.includes(key)){const hint=el('span','Enter a JSON array or object, or leave blank to clear.');hint.className='mb-muted';label.append(hint);}
            label.append(input);grid.append(label);
        }
        group.append(grid);$('mb-edit-fields').append(group);
    }
    function openEditor(){
        if(!activeBusiness||deleting||rescanApplying||editSaving)return;
        editBusiness={...activeBusiness};editInitial={};
        for(const [key,input] of Object.entries(editInputs)){
            let value=editBusiness[key]??'';
            if(jsonFields.includes(key)&&value!==''){try{value=JSON.stringify(typeof value==='string'?JSON.parse(value):value,null,2);}catch(e){}}
            input.value=String(value);editInitial[key]=input.value;
        }
        const seq=++editSequence;
        loadEditorContacts=mountManagedContacts($('mb-edit-contacts-panel'),editBusiness,detailSequence,()=>seq===editSequence&&editDialog.open);
        editorTab(false);$('mb-edit-title').textContent='Edit '+editBusiness.name;$('mb-edit-status').textContent='';editDialog.showModal();editInputs.name.focus();
    }
    $('mb-edit').onclick=openEditor;
    $('mb-edit-close').onclick=$('mb-edit-cancel').onclick=$('mb-edit-contacts-close').onclick=()=>{if(!editSaving)editDialog.close();};
    editDialog.addEventListener('close',()=>{editSequence++;});
    editDialog.addEventListener('cancel',e=>{if(editSaving)e.preventDefault();});
    editForm.onsubmit=async e=>{
        e.preventDefault();if(editSaving||!editBusiness)return;
        const changes={},baseline={};
        for(const [key,input] of Object.entries(editInputs))if(input.value!==editInitial[key]){changes[key]=input.value;baseline[key]=editBusiness[key]??null;}
        if(Object.hasOwn(changes,'latitude')||Object.hasOwn(changes,'longitude'))for(const key of ['latitude','longitude']){changes[key]=editInputs[key].value;baseline[key]=editBusiness[key]??null;}
        for(const kind of ['logo','favicon'])if(Object.hasOwn(changes,kind+'_url'))baseline[kind+'_path']=editBusiness[kind+'_path']??null;
        if(!Object.keys(changes).length){$('mb-edit-status').textContent='No changes to save.';return;}
        editSaving=true;editForm.querySelectorAll('input,textarea,button').forEach(n=>n.disabled=true);$('mb-edit-status').textContent='Saving changes…';
        try{
            const result=await request({action:'update',id:editBusiness.id,fields:changes,baseline});editDialog.close();
            await openDetails(editBusiness.id,editInputs.name.value);await load();
            $('mb-delete-status').textContent=result.changed_fields.length?'Changes saved and recorded in change history.':'No changes to save.';
        }catch(error){$('mb-edit-status').textContent=error.message;}
        finally{editSaving=false;editForm.querySelectorAll('input,textarea,button').forEach(n=>n.disabled=false);}
    };
    function addressText(b){return [b.unit_suite,b.street_address,b.address_line_2,b.suburb,b.city,b.region,b.postcode,b.country_code].filter(Boolean).join(', ');}
    function safeUrl(value){if(typeof value!=='string'||!value.trim())return null;try{const url=new URL(/^[a-z][a-z0-9+.-]*:/i.test(value)?value:'https://'+value);return ['http:','https:'].includes(url.protocol)?url.href:null;}catch(e){return null;}}
    function businessLogo(b){return b.logo_path?logoEndpoint+'?business_id='+encodeURIComponent(b.id):safeUrl(b.logo_url)|| (b.favicon_path?logoEndpoint+'?kind=favicon&business_id='+encodeURIComponent(b.id):safeUrl(b.favicon_url));}
    function link(text,url){const a=el('a',text);a.href=url;a.target='_blank';a.rel='noopener noreferrer';return a;}
    function structuredValue(value){
        if(value===null||value==='')return el('span','Not provided');
        if(Array.isArray(value)){
            if(!value.length)return el('span','None listed');
            const list=el('ul');list.className='mb-structured-list';
            for(const entry of value){const item=el('li');item.append(structuredValue(entry));list.append(item);}return list;
        }
        if(typeof value==='object'){
            if(!Object.keys(value).length)return el('span','None listed');
            const dl=el('dl');dl.className='mb-structured-facts';
            for(const [key,entry] of Object.entries(value)){const item=el('div'),dd=el('dd');dd.append(structuredValue(entry));item.append(el('dt',labelFor(key)),dd);dl.append(item);}return dl;
        }
        return el('span',String(value));
    }
    function valueNode(key,value){
        if(value===null||value===undefined||value===''){const n=el('span','Not provided');n.className='mb-muted';return n;}
        if(['additional_industries','opening_hours','source_snapshot','old_value','new_value'].includes(key)){
            try{value=JSON.parse(value);}catch(e){}
        }
        if(['additional_industries','opening_hours'].includes(key))return structuredValue(value);
        if(typeof value==='object'){const pre=el('pre',JSON.stringify(value,null,2));pre.className='mb-json';return pre;}
        if(['website_url','logo_url','favicon_url'].includes(key)&&safeUrl(value))return link(value,safeUrl(value));
        if(key==='phone'&&/^[+\d\s().-]+$/.test(value)){const a=el('a',value);a.href='tel:'+value.replace(/[^+\d]/g,'');return a;}
        if(key==='email'&&/^[^\s@]+@[^\s@]+$/.test(value)){const a=el('a',value);a.href='mailto:'+encodeURIComponent(value);return a;}
        return el('span',String(value)+(/_at$/.test(key)?' UTC':''));
    }
    let inlineEditor=null;
    function editableValue(container,record,key){
        const edit=el('button','Edit');edit.type='button';edit.className='mb-inline-edit';edit.setAttribute('aria-label','Edit '+labelFor(key));
        function display(){container.replaceChildren(key==='business_images'?el('span','Image details'):valueNode(key,record[key]),edit);}
        edit.onclick=()=>{
            if(deleting||rescanApplying||editSaving)return;
            if(inlineEditor){inlineEditor.focus();return;}
            const seq=detailSequence,form=el('form'),grid=el('div'),actions=el('div'),status=el('p'),save=el('button','Save'),cancel=el('button','Cancel'),inputs={},initial={};
            const keys=['latitude','longitude'].includes(key)?['latitude','longitude']:[key];
            form.className='mb-inline-form';grid.className='mb-grid';actions.className='mb-actions';status.setAttribute('role','status');status.setAttribute('aria-live','polite');
            for(const field of keys){
                const label=el('label',labelFor(field)),input=el(['description','notes',...jsonFields].includes(field)?'textarea':'input');
                input.name='inline-'+field;input.required=['name','street_address'].includes(field);input.value=record[field]??'';
                if(field==='website_url')clearWebsitePlaceholder(input);
                if(jsonFields.includes(field)&&input.value!==''){try{input.value=JSON.stringify(typeof input.value==='string'?JSON.parse(input.value):input.value,null,2);}catch(e){}}
                if(['latitude','longitude'].includes(field)){input.type='number';input.step='any';input.min=field==='latitude'?-90:-180;input.max=field==='latitude'?90:180;}
                else if(field==='email')input.type='email';else if(field==='phone')input.type='tel';
                if(input.tagName==='TEXTAREA'){input.rows=4;label.className='mb-wide';}
                inputs[field]=input;initial[field]=String(input.value);label.append(input);grid.append(label);
            }
            if(jsonFields.includes(key)){const hint=el('p','Enter a JSON array or object, or leave blank to clear.');hint.className='mb-muted';form.append(hint);}
            save.type='submit';save.className='btn btn-primary';cancel.type='button';cancel.className='btn btn-secondary';actions.append(save,cancel);form.append(grid,actions,status);container.replaceChildren(form);
            const session={focus:()=>inputs[key].focus()};inlineEditor=session;session.focus();
            function close(){if(inlineEditor===session)inlineEditor=null;display();edit.focus();}
            cancel.onclick=close;
            form.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();event.stopPropagation();if(!rescanApplying)close();}});
            form.onsubmit=async event=>{
                event.preventDefault();if(rescanApplying||deleting||seq!==detailSequence)return;
                if(keys.every(field=>String(inputs[field].value)===initial[field])){close();return;}
                const changes={},baseline={};for(const field of keys){changes[field]=inputs[field].value;baseline[field]=record[field]??null;}
                for(const kind of ['logo','favicon'])if(Object.hasOwn(changes,kind+'_url'))baseline[kind+'_path']=record[kind+'_path']??null;
                rescanApplying=true;status.textContent='Saving changes…';
                const controls=[...$('mb-detail-body').querySelectorAll('input,textarea,button'),...['mb-edit','mb-delete','mb-detail-close','mb-detail-done'].map($)];
                const disabled=controls.map(control=>control.disabled);controls.forEach(control=>control.disabled=true);
                let result;
                try{result=await request({action:'update',id:record.id,fields:changes,baseline});}
                catch(error){status.textContent=error.message;}
                finally{rescanApplying=false;controls.forEach((control,index)=>control.disabled=disabled[index]);}
                if(result&&seq===detailSequence&&detailDialog.open){
                    inlineEditor=null;await openDetails(record.id,changes.name||record.name);await load();
                    $('mb-delete-status').textContent=result.changed_fields.length?'Changes saved and recorded in change history.':'No changes to save.';
                }
            };
        };
        display();
    }
    function facts(record,keys=Object.keys(record),editable=false){
        const dl=el('dl');dl.className='mb-facts';
        for(const key of keys){const item=el('div');if(['description','notes','additional_industries','opening_hours','source_snapshot','old_value','new_value','error_message'].includes(key))item.className='mb-wide';item.append(el('dt',labelFor(key)));const dd=el('dd');if(editable&&Object.hasOwn(editInputs,key))editableValue(dd,record,key);else dd.append(valueNode(key,record[key]));item.append(dd);dl.append(item);}return dl;
    }
    function mediaSection(b){
        const section=el('section');section.className='mb-section';section.append(el('h3','Business images'));
        let images=b.business_images;try{if(typeof images==='string')images=JSON.parse(images);}catch(e){images=[];}
        const gallery=el('div');gallery.className='mb-media-gallery';
        if(Array.isArray(images))images.forEach((entry,index)=>{const figure=el('figure');if(!entry.path){figure.append(el('span','Saved image unavailable'));gallery.append(figure);return;}const url=logoEndpoint+'?kind=image&business_id='+encodeURIComponent(b.id)+'&index='+index,a=link('',url),img=el('img');img.src=url;img.alt=entry.alt||b.name+' image '+(index+1);img.loading='lazy';img.referrerPolicy='no-referrer';img.addEventListener('error',()=>img.remove());a.append(img);figure.append(a);gallery.append(figure);});
        if(!gallery.children.length)gallery.append(el('p','No business images selected. Use Directory updates to check downloaded website media.'));section.append(gallery);const editor=el('div');editor.className='mb-media-editor';editableValue(editor,b,'business_images');section.append(editor);return section;
    }
    function detailSection(title,record,keys,editable=false){const section=el('section');section.className='mb-section';section.append(el('h3',title),facts(record,keys,editable));return section;}
    function recordList(title,records,summary){
        const section=el('details');section.className='mb-section';section.append(el('summary',title+' ('+records.length+')'));
        if(!records.length){const p=el('p','No records stored.');p.className='mb-muted';section.append(p);}
        for(const record of records){const item=el('details');item.className='mb-record';item.append(el('summary',summary(record)),facts(record));section.append(item);}return section;
    }
    function memberBadge(){const badge=el('span','Member');badge.className='mb-member-badge';badge.title='Current member';return badge;}
    function renderBusinessTitle(b){
        const title=$('mb-detail-title');title.replaceChildren(el('span',b.name));
        const favicon=b.favicon_path?logoEndpoint+'?kind=favicon&business_id='+encodeURIComponent(b.id):safeUrl(b.favicon_url);
        if(favicon){const img=el('img');img.src=favicon;img.alt='';img.className='mb-title-favicon';img.referrerPolicy='no-referrer';img.addEventListener('error',()=>img.remove());title.replaceChildren(img,el('span',b.name));}
        if(Number(b.is_member)===1)title.append(memberBadge());
    }
    function mountMemberships(panel,b,seq){
        panel.className='mb-membership-panel';
        const actions=el('div'),add=el('button','Add membership period'),reload=el('button','Reload membership history'),status=el('p'),editor=el('div'),list=el('div');
        actions.className='mb-actions';status.setAttribute('role','status');status.setAttribute('aria-live','polite');
        for(const button of [add,reload]){button.type='button';button.className='btn btn-secondary';}add.className='btn btn-primary';actions.append(add,reload);
        panel.append(el('h3','Membership history'),el('p','Enter membership dates to the day. Start and end dates are inclusive. Leave the end date blank for ongoing membership. Current membership uses today in Pacific/Auckland.'),actions,status,editor,list);
        let busy=false,editing=false;
        const current=()=>seq===detailSequence&&detailDialog.open;
        function lock(value){busy=value;panel.querySelectorAll('input,button').forEach(control=>control.disabled=value);if(editing){add.disabled=true;reload.disabled=true;}}
        function closeEditor(){editing=false;editor.replaceChildren();add.disabled=reload.disabled=false;add.focus();}
        function edit(period={}){
            if(busy||editing||!current())return;editing=true;add.disabled=reload.disabled=true;
            const form=el('form'),grid=el('div'),buttons=el('div'),message=el('p'),save=el('button','Save membership period'),cancel=el('button','Cancel'),inputs={};
            grid.className='mb-grid';buttons.className='mb-actions';message.setAttribute('role','status');form.append(el('h4',period.id?'Edit membership period':'Add membership period'));
            for(const [field,title] of [['starts_on','From date'],['ends_on','To date (optional)']]){const label=el('label',title),input=el('input');input.type='date';input.name=field;input.min='1000-01-01';input.max='9999-12-31';input.required=field==='starts_on';input.value=period[field]??'';label.append(input);grid.append(label);inputs[field]=input;}
            save.type='submit';save.className='btn btn-primary';cancel.type='button';cancel.className='btn btn-secondary';cancel.onclick=()=>{if(!busy)closeEditor();};buttons.append(save,cancel);form.append(grid,buttons,message);editor.replaceChildren(form);inputs.starts_on.focus();
            form.onsubmit=async event=>{
                event.preventDefault();if(busy||!current())return;
                if(!inputs.starts_on.value){message.textContent='Enter a start date.';return;}
                if(inputs.ends_on.value&&inputs.ends_on.value<inputs.starts_on.value){message.textContent='The end date must be on or after the start date.';return;}
                lock(true);message.textContent='Saving membership period…';
                try{await request({action:'save_membership',id:String(b.id),membership_id:period.id??null,period:{starts_on:inputs.starts_on.value,ends_on:inputs.ends_on.value,revision:period.revision}});if(!current())return;closeEditor();lock(false);if(await refresh(true))status.textContent='Membership period saved.';}
                catch(error){if(current())message.textContent=error.message;}
                finally{lock(false);}
            };
        }
        function controls(period,container){
            const change=el('button','Edit period'),remove=el('button','Delete period');for(const button of [change,remove]){button.type='button';button.className='btn btn-secondary';}container.className='mb-actions';container.replaceChildren(change,remove);change.onclick=()=>edit(period);
            remove.onclick=()=>{
                if(busy||editing||!current())return;const yes=el('button','Confirm delete'),no=el('button','Cancel');for(const button of [yes,no]){button.type='button';button.className='btn btn-secondary';}container.replaceChildren(el('span','Delete this membership period?'),yes,no);yes.focus();no.onclick=()=>controls(period,container);
                yes.onclick=async()=>{if(busy||!current())return;lock(true);status.textContent='Deleting membership period…';try{await request({action:'delete_membership',id:String(b.id),membership_id:period.id,revision:period.revision});if(current()){lock(false);if(await refresh(true))status.textContent='Membership period deleted.';}}catch(error){if(current())status.textContent=error.message;}finally{lock(false);}};
            };
        }
        async function refresh(changed=false){
            if(busy||!current())return;lock(true);status.textContent='Loading membership history…';list.setAttribute('aria-busy','true');
            try{
                const data=await request(null,'?id='+encodeURIComponent(b.id)+'&memberships=1');if(!current())return;
                b.is_member=data.is_member;activeBusiness.is_member=data.is_member;renderBusinessTitle(b);list.replaceChildren();
                for(const period of data.periods){const card=el('section'),buttons=el('div');card.className='mb-section';card.append(el('h4',period.starts_on+' to '+(period.ends_on||'Ongoing')));card.append(el('p',period.is_current?'Current membership':period.starts_on>data.today?'Upcoming membership':'Past membership'));controls(period,buttons);card.append(buttons);list.append(card);}
                if(!data.periods.length)list.append(el('p','No membership periods yet.'));status.textContent='';if(changed)await load();return true;
            }catch(error){if(current())status.textContent=error.message;}
            finally{lock(false);list.removeAttribute('aria-busy');}
        }
        add.onclick=()=>edit();reload.onclick=()=>{if(!editing)refresh();};return ()=>{if(!editing)refresh();};
    }
    function mountManagedContacts(panel,b,seq,isCurrent=null){
        const heading=el('h3','Contacts'),help=el('p','Add and manage contacts directly for this business. Enter their details manually and mark key contacts as needed.'),actions=el('div'),add=el('button','Add contact'),reload=el('button','Reload contacts'),status=el('p'),editor=el('div'),list=el('div');
        panel.className='mb-contacts-panel';help.className='mb-muted';actions.className='mb-actions';status.setAttribute('role','status');status.setAttribute('aria-live','polite');
        for(const button of [add,reload]){button.type='button';button.className='btn btn-secondary';}add.className='btn btn-primary';actions.append(add,reload);panel.append(heading,help,actions,status,editor,list);
        let busy=false,editing=false;
        const current=isCurrent||(()=>seq===detailSequence&&detailDialog.open);
        function lock(value){busy=value;panel.querySelectorAll('input,textarea,button').forEach(control=>control.disabled=value);}
        function closeEditor(){editor.replaceChildren();editing=false;add.disabled=reload.disabled=false;add.focus();}
        function edit(contact={}){
            if(busy||editing||!current())return;editing=true;add.disabled=reload.disabled=true;
            const form=el('form'),grid=el('div'),buttons=el('div'),save=el('button','Save contact'),cancel=el('button','Cancel'),message=el('p'),inputs={};grid.className='mb-grid';buttons.className='mb-actions';message.setAttribute('role','status');
            form.append(el('h4',contact.id?'Edit contact':'Add contact'));
            const fields={first_name:'First name',last_name:'Last name',position:'Position',phone:'Phone',email:'Email',notes:'Notes'};
            for(const [key,title] of Object.entries(fields)){
                const label=el('label',title),input=el(key==='notes'?'textarea':'input');input.name='contact-'+key;input.value=contact[key]??'';input.maxLength=key==='notes'?16000:key==='email'?320:key==='position'?255:100;
                if(key==='email')input.type='email';else if(key==='phone')input.type='tel';if(key==='notes'){label.className='mb-wide';input.rows=3;}label.append(input);grid.append(label);inputs[key]=input;
            }
            const keyLabel=el('label'),key=el('input');key.type='checkbox';key.name='is_key_contact';key.checked=Number(contact.is_key_contact)===1;keyLabel.className='mb-contact-key';keyLabel.append(key,document.createTextNode(' Key contact'));grid.append(keyLabel);
            save.type='submit';save.className='btn btn-primary';cancel.type='button';cancel.className='btn btn-secondary';cancel.onclick=()=>{if(!busy)closeEditor();};buttons.append(save,cancel);form.append(grid,buttons,message);editor.replaceChildren(form);inputs.first_name.focus();
            form.onsubmit=async event=>{
                event.preventDefault();if(busy||!current())return;
                if(!inputs.first_name.value.trim()&&!inputs.last_name.value.trim()){message.textContent='Enter a first or last name.';inputs.first_name.focus();return;}
                const values=Object.fromEntries(Object.entries(inputs).map(([field,input])=>[field,input.value]));values.is_key_contact=key.checked;values.revision=contact.revision;
                lock(true);message.textContent='Saving contact…';
                try{await request({action:'save_contact',id:String(b.id),contact_id:contact.id??null,contact:values});if(!current())return;closeEditor();lock(false);if(await load())status.textContent='Contact saved.';}
                catch(error){if(current())message.textContent=error.message;}
                finally{lock(false);if(editing)add.disabled=reload.disabled=true;}
            };
        }
        async function remove(contact,container){
            if(busy||editing||!current())return;
            const question=el('div'),yes=el('button','Delete contact'),no=el('button','Cancel');question.className='mb-actions';question.append(el('span','Delete this contact?'));for(const button of [yes,no]){button.type='button';button.className='btn btn-secondary';}question.append(yes,no);container.replaceChildren(question);yes.focus();no.onclick=()=>renderControls(contact,container);
            yes.onclick=async()=>{if(busy||!current())return;lock(true);status.textContent='Deleting contact…';try{await request({action:'delete_contact',id:String(b.id),contact_id:contact.id,revision:contact.revision});if(current()){lock(false);if(await load())status.textContent='Contact deleted.';}}catch(error){if(current())status.textContent=error.message;}finally{lock(false);}};
        }
        function renderControls(contact,container){const change=el('button','Edit contact'),removeButton=el('button','Delete');for(const button of [change,removeButton]){button.type='button';button.className='btn btn-secondary';}change.onclick=()=>edit(contact);removeButton.onclick=()=>remove(contact,container);container.className='mb-actions';container.replaceChildren(change,removeButton);}
        async function load(){
            if(busy||!current())return;lock(true);status.textContent='Loading contacts…';list.setAttribute('aria-busy','true');
            try{
                const data=await request(null,'?id='+encodeURIComponent(b.id)+'&managed_contacts=1');if(!current())return;list.replaceChildren();
                for(const contact of data.contacts){const card=el('section'),controls=el('div');card.className='mb-section mb-contact-card';card.append(el('h4',[contact.first_name,contact.last_name].filter(Boolean).join(' ')));if(Number(contact.is_key_contact)===1){const badge=el('span','Key contact');badge.className='mb-key-contact-badge';card.append(badge);}card.append(facts(contact,['position','phone','email','notes']));renderControls(contact,controls);card.append(controls);list.append(card);}
                if(!data.contacts.length)list.append(el('p','No contacts yet. Add a contact to get started.'));status.textContent='';return true;
            }catch(error){if(current())status.textContent=error.message;}
            finally{lock(false);list.removeAttribute('aria-busy');}
        }
        add.onclick=()=>edit();reload.onclick=()=>{if(!editing)load();};return ()=>{if(!editing)load();};
    }
    function mountBusinessContacts(panel,b,seq){
        panel.className='mb-contacts-panel';
        const heading=el('h3','Apollo contact search'),help=el('p','Search Apollo for contacts associated with this business. Results are saved to linked directory lists. To manually add, edit, or delete business contacts, use the Contacts tab.');help.className='mb-muted';
        const actions=el('div'),search=el('button','Search Apollo contacts'),saved=el('button','Show saved Apollo contacts'),status=el('p'),results=el('div'),pager=el('div'),previous=el('button','Previous'),next=el('button','Next'),pageLabel=el('span');
        actions.className='mb-actions mb-contacts-toolbar';pager.className='mb-actions mb-contacts-pager';status.className='mb-contacts-status';status.setAttribute('role','status');results.className='mb-scroll mb-contacts-results';results.tabIndex=0;results.setAttribute('role','region');results.setAttribute('aria-label','Business contacts');pager.hidden=true;
        for(const button of [search,saved,previous,next]){button.type='button';button.className='btn btn-secondary';}search.className='btn btn-primary';
        actions.append(search,saved);pager.append(previous,pageLabel,next);panel.append(heading,help,actions,status,results,pager);
        let busy=false,page=1,total=0,mode='saved',loaded=false;
        function current(){return seq===detailSequence&&detailDialog.open;}
        async function load(nextMode,nextPage){
            if(busy||!current())return;busy=true;mode=nextMode;page=nextPage;
            [search,saved,previous,next].forEach(button=>button.disabled=true);status.textContent=mode==='search'?'Searching Apollo contacts…':'Loading saved Apollo contacts…';results.setAttribute('aria-busy','true');
            try{
                const d=mode==='search'?await request({action:'search_contacts',id:String(b.id),page}):await request(null,'?id='+encodeURIComponent(b.id)+'&contacts=1&page='+page);
                if(!current())return;loaded=true;total=d.total;results.replaceChildren();
                if(d.contacts.length){
                    const table=el('table'),thead=el('thead'),header=el('tr'),tbody=el('tbody');table.className='mb-contacts-table';table.setAttribute('aria-label','Apollo contacts at '+b.name);
                    ['Name','Role','Email','Phone','Location','Profile'].forEach(text=>{const th=el('th',text);th.scope='col';header.append(th);});thead.append(header);table.append(thead,tbody);
                    for(const contact of d.contacts){
                        const row=el('tr'),name=el('td'),identity=el('div'),nameText=el('div');identity.className='mb-contact-identity';
                        const displayName=contact.full_name||[contact.first_name,contact.last_name].filter(Boolean).join(' ')||'Name unavailable';
                        const avatar=el('span',[contact.first_name||displayName,contact.last_name].filter(Boolean).map(part=>part.trim().charAt(0)).join('').slice(0,2).toUpperCase());avatar.className='mb-contact-avatar';avatar.setAttribute('aria-hidden','true');
                        nameText.append(el('strong',displayName));if(contact.seniority){const seniority=el('span',contact.seniority.replace(/_/g,' '));seniority.className='mb-contact-seniority';nameText.append(seniority);}identity.append(avatar,nameText);name.append(identity);row.append(name,el('td',contact.title||'—'));
                        for(const [field,kind,available] of [['email','email',contact.has_email],['direct_phone','phone',contact.has_phone]]){const cell=el('td');if(contact[field])cell.append(valueNode(kind,contact[field]));else{const badge=el('span',available?'Enrichment available':'Not available');badge.className=available?'mb-contact-badge':'mb-contact-unavailable';cell.append(badge);}row.append(cell);}
                        row.append(el('td',[contact.city,contact.country].filter(Boolean).join(', ')||'—'));const profile=el('td');if(safeUrl(contact.linkedin_url)){const a=link('LinkedIn ↗',safeUrl(contact.linkedin_url));a.className='mb-contact-profile';a.setAttribute('aria-label','Open LinkedIn profile for '+displayName);profile.append(a);}else{const missing=el('span','—');missing.className='mb-contact-unavailable';profile.append(missing);}row.append(profile);tbody.append(row);
                    }results.append(table);
                }else{const empty=el('div');empty.className='mb-contacts-empty';empty.append(el('strong',mode==='search'?'No Apollo contacts found':'No saved Apollo contacts yet'),el('p',mode==='search'?'Try again after checking the linked business or website.':'Search Apollo for contacts, or use the Contacts tab to add a contact manually.'));results.append(empty);}
                status.textContent=total+' contact'+(total===1?'':'s')+(mode==='search'?(d.can_save?'. Results saved to linked directory lists.':'. Link a directory-list business to save results in Directory Contacts.')+'. Search results may include abbreviated names.': ' saved in directory lists.');
                pageLabel.textContent='Page '+page+' of '+Math.max(1,Math.ceil(total/25));
                pager.hidden=total<=25;
            }catch(e){if(current())status.textContent=e.message;}
            finally{busy=false;if(current()){results.removeAttribute('aria-busy');search.disabled=saved.disabled=false;previous.disabled=page<=1;next.disabled=page*25>=total;}}
        }
        search.onclick=()=>load('search',1);saved.onclick=()=>load('saved',1);previous.onclick=()=>load(mode,page-1);next.onclick=()=>load(mode,page+1);
        return ()=>{if(!loaded)load('saved',1);};
    }
    async function openDetails(id,name){
        inlineEditor=null;
        const seq=++detailSequence;const body=$('mb-detail-body');
        detailRescanController?.destroy();detailRescanController=null;
        activeBusiness=null;$('mb-edit').disabled=true;$('mb-delete').disabled=true;$('mb-delete-confirm').hidden=true;$('mb-delete-status').textContent='';
        if(detailMap){detailMap.remove();detailMap=null;}
        $('mb-detail-title').textContent=name;$('mb-detail-subtitle').textContent='Business details';body.replaceChildren(el('p','Loading business details…'));body.setAttribute('aria-busy','true');
        if(!detailDialog.open)detailDialog.showModal();
        body.scrollTop=0;
        try{
            const d=await request(null,'?id='+encodeURIComponent(id));if(seq!==detailSequence||!detailDialog.open)return;
            const b=d.business;activeBusiness={...b,id:String(b.id)};$('mb-edit').disabled=false;$('mb-delete').disabled=false;body.replaceChildren();$('mb-detail-title').textContent=b.name;$('mb-detail-subtitle').textContent=[b.industry_name,addressText(b)].filter(Boolean).join(' • ');
            renderBusinessTitle(b);
            const tabs=el('div'),overview=el('div'),contactsPanel=el('div'),admin=el('div');tabs.className='mb-detail-tabs';tabs.setAttribute('role','tablist');tabs.setAttribute('aria-label','Business details');
            const managedContactsPanel=el('div'),membershipPanel=el('div'),panels=[overview,managedContactsPanel,contactsPanel,admin,membershipPanel],tabButtons=[];let loadContacts=()=>{},loadManagedContacts=()=>{},loadMemberships=()=>{};
            ['Business details','Contacts','Apollo contact search','Record Admin','Membership history'].forEach((title,index)=>{
                const button=el('button',title);button.type='button';button.id='mb-detail-tab-'+index;button.setAttribute('role','tab');button.setAttribute('aria-controls','mb-detail-panel-'+index);panels[index].id='mb-detail-panel-'+index;panels[index].setAttribute('role','tabpanel');panels[index].setAttribute('aria-labelledby',button.id);
                function activate(){tabButtons.forEach((tab,i)=>{tab.setAttribute('aria-selected',String(i===index));tab.tabIndex=i===index?0:-1;panels[i].hidden=i!==index;});if(index===2)loadContacts();if(index===1)loadManagedContacts();if(index===4)loadMemberships();if(index===0&&detailMap)requestAnimationFrame(()=>detailMap?.invalidateSize());}
                button.onclick=activate;button.addEventListener('keydown',event=>{let target;if(event.key==='ArrowRight')target=(index+1)%panels.length;else if(event.key==='ArrowLeft')target=(index+panels.length-1)%panels.length;else if(event.key==='Home')target=0;else if(event.key==='End')target=panels.length-1;else return;event.preventDefault();tabButtons[target].onclick();tabButtons[target].focus();});tabButtons.push(button);tabs.append(button);
            });
            body.append(tabs,...panels);loadContacts=mountBusinessContacts(contactsPanel,b,seq);loadManagedContacts=mountManagedContacts(managedContactsPanel,b,seq);loadMemberships=mountMemberships(membershipPanel,b,seq);tabButtons[0].onclick();
            const grid=el('div');grid.className='mb-detail-grid';const main=el('div'),location=el('section');location.className='mb-section';
            if(businessLogo(b)){const img=el('img');img.src=businessLogo(b);img.alt=b.name+' logo';img.className='mb-logo mb-logo-large';img.referrerPolicy='no-referrer';img.addEventListener('error',()=>img.remove());main.append(img);}
            main.append(mediaSection(b));
            main.append(detailSection('Business information',b,sections.business,true),detailSection('Contact details',b,sections.contact,true),detailSection('Industry & opening hours',b,[...sections.industry,'additional_industries','opening_hours'],true));
            location.append(el('h3','Location'));const map=el('div');map.className='mb-map';map.setAttribute('aria-label','Map showing '+b.name);location.append(map);
            const lat=Number(b.latitude),lon=Number(b.longitude),hasPoint=b.latitude!==null&&b.latitude!==''&&b.latitude!==undefined&&b.longitude!==null&&b.longitude!==''&&b.longitude!==undefined&&Number.isFinite(lat)&&Number.isFinite(lon)&&Math.abs(lat)<=90&&Math.abs(lon)<=180;
            if(!hasPoint)map.textContent='No coordinates stored for this business.';
            else if(!window.L)map.textContent='The map could not load. Use the map link below to view this location.';
            location.append(facts(b,[...sections.location,'latitude','longitude'],true));
            if(hasPoint){const p=el('p'),button=link('','https://www.openstreetmap.org/?mlat='+lat+'&mlon='+lon+'#map=17/'+lat+'/'+lon),icon=el('img');button.className='btn btn-secondary mb-osm-button';icon.src=sourceIcons.openstreetmap;icon.alt='';icon.width=24;icon.height=24;button.append(icon,el('span','Open in OpenStreetMap'));p.append(button);location.append(p);}
            grid.append(main,location);overview.append(grid);
            if(window.ManagedBusinessRescanUI){
                const rescanSection=el('section');rescanSection.className='mb-section';overview.append(rescanSection);
                detailRescanController=window.ManagedBusinessRescanUI.mount(rescanSection,b,{
                    endpoint,logoEndpoint,icons:sourceIcons,labels:{...fields,...extraLabels},
                    onBusy:busy=>{rescanApplying=busy;['mb-detail-close','mb-detail-done'].forEach(id=>$(id).disabled=busy);$('mb-edit').disabled=busy||!activeBusiness;$('mb-delete').disabled=busy||!activeBusiness;},
                    onApplied:async changed=>{await openDetails(b.id,b.name);await load();$('mb-delete-status').textContent=changed.length?changed.length+' field'+(changed.length===1?'':'s')+' updated from directories.':'Selected values are already up to date.';}
                });
            }
            const notesSection=el('section');notesSection.className='mb-section';overview.append(notesSection);
            if(window.ManagedBusinessNotesUI)window.ManagedBusinessNotesUI.mount(notesSection,String(b.id));
            else notesSection.append(el('p','Notes could not load. Refresh the page and try again.'));
            overview.append(detailSection('Original notes',b,['notes'],true));
            admin.append(detailSection('Record information',b,['id','created_at','updated_at']));
            admin.append(recordList('Linked sources',b.sources,r=>(labels[r.source_type]||r.source_type)+' • '+r.source_record_id+' • '+r.status));
            admin.append(recordList('Field sources & verification',b.field_state,r=>labelFor(r.field_name)+' • '+(r.origin==='manual'?'Manual entry':'Linked source #'+r.source_link_id)));
            admin.append(recordList('Enrichment runs',b.enrichment_runs,r=>'Run #'+r.id+' • '+r.status+' • '+r.started_at+' UTC'));
            admin.append(recordList('Change history',b.field_history,r=>labelFor(r.field_name)+' • '+r.action+' • '+r.recorded_at+' UTC'));
            if(hasPoint&&window.L){
                detailMap=L.map(map,{scrollWheelZoom:false}).setView([lat,lon],16);
                L.tileLayer(tileUrl,{maxZoom:19,attribution:'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'}).addTo(detailMap);
                L.marker([lat,lon]).addTo(detailMap).bindPopup(el('span',b.name));
                requestAnimationFrame(()=>{if(detailMap)detailMap.invalidateSize();});
            }
        }catch(e){if(seq===detailSequence&&detailDialog.open){body.replaceChildren(el('p',e.message));const retry=el('button','Try again');retry.type='button';retry.className='btn btn-secondary';retry.onclick=()=>openDetails(id,name);body.append(retry);}}
        finally{if(seq===detailSequence)body.removeAttribute('aria-busy');}
    }
    $('mb-detail-close').onclick=$('mb-detail-done').onclick=()=>{if(!deleting&&!rescanApplying)detailDialog.close();};
    detailDialog.addEventListener('cancel',e=>{if(deleting||rescanApplying)e.preventDefault();});
    detailDialog.addEventListener('close',()=>{detailSequence++;activeBusiness=null;detailRescanController?.destroy();detailRescanController=null;if(detailMap){detailMap.remove();detailMap=null;}});
    $('mb-delete').onclick=()=>{if(!activeBusiness||deleting||rescanApplying)return;$('mb-delete-question').textContent='Delete “'+activeBusiness.name+'”?';$('mb-delete-confirm').hidden=false;$('mb-delete-cancel').focus();};
    $('mb-delete-cancel').onclick=()=>{if(!deleting){$('mb-delete-confirm').hidden=true;$('mb-delete').focus();}};
    $('mb-delete-confirm-button').onclick=async()=>{
        if(!activeBusiness||deleting||rescanApplying)return;deleting=true;const business=activeBusiness;
        const buttons=['mb-delete','mb-delete-confirm-button','mb-delete-cancel','mb-detail-close','mb-detail-done'];buttons.forEach(id=>$(id).disabled=true);$('mb-delete-status').textContent='Deleting business…';
        try{await request({action:'delete',id:business.id});detailDialog.close();await load();$('mb-search').focus();}
        catch(e){$('mb-delete-status').textContent=e.message;}
        finally{deleting=false;buttons.forEach(id=>$(id).disabled=false);}
    };
    for(const modal of [dialog,detailDialog])modal.addEventListener('click',e=>{if(e.target!==modal)return;const rect=modal.getBoundingClientRect();if((e.clientX<rect.left||e.clientX>rect.right||e.clientY<rect.top||e.clientY>rect.bottom)&&!(modal===dialog&&saving)&&!(modal===detailDialog&&(deleting||rescanApplying)))modal.close();});
    function setLookupBusy(busy){
        lookupInProgress=busy;
        const button=$('mb-lookup');button.disabled=busy||saving;button.replaceChildren();
        if(busy){const spinner=el('span');spinner.className='mb-spinner';spinner.setAttribute('aria-hidden','true');button.append(spinner,document.createTextNode(' Looking up values…'));}
        else button.textContent='Look up details';
        $('mb-matches').setAttribute('aria-busy',String(busy));
        refreshAddActions();
    }
    function managedFormValues(){
        const values=Object.fromEntries(Object.entries(inputs).map(([key,input])=>[key,input.value]));
        values.geocode=values.latitude||values.longitude?{latitude:values.latitude===''?null:Number(values.latitude),longitude:values.longitude===''?null:Number(values.longitude)}:null;
        values.logo_path=selectedLogo?{logo:true,token:selectedLogo}:values.logo_url?{logo:true,url:values.logo_url}:null;
        values.favicon_path=selectedFavicon?{token:selectedFavicon}:null;
        return {...values,...directoryExtras};
    }
    function refreshAddActions(){
        const unresolved=addChoiceState.unresolved.length;
        $('mb-save').disabled=saving||lookupInProgress||unresolved>0;
        $('mb-use-comparison').disabled=saving||lookupInProgress||unresolved>0||!Object.keys(addChoiceState.selections).length;
        $('mb-choice-status').textContent=unresolved?'Choose a directory for '+unresolved+' blank field'+(unresolved===1?'':'s')+' before continuing.':Object.keys(addChoiceState.selections).length+' directory values selected. These will be included when you save.';
    }
    function resetComparison(){addComparison?.destroy();addComparison=null;addChoiceState={selections:{},unresolved:[]};$('mb-add-comparison-actions').hidden=true;$('mb-matches').replaceChildren();refreshAddActions();}
    function showSelectedLogo(candidate){
        selectedLogo=candidate.token;const preview=el('img');preview.src=logoEndpoint+'?candidate='+encodeURIComponent(candidate.token);preview.alt='Selected company logo';preview.className='mb-logo';
        const clear=el('button','Clear logo');clear.type='button';clear.className='btn btn-secondary';clear.onclick=()=>{selectedLogo='';$('mb-selected-logo').hidden=true;addComparison?.updateManaged(managedFormValues(),'logo_path');};
        $('mb-selected-logo').replaceChildren(preview,el('span','Full logo selected from '+(labels[candidate.source_type]||candidate.source_type)+'.'),clear);$('mb-selected-logo').hidden=false;
    }
    function applySourceValue(candidate,field,value){
        inputs[field].value=value;origins[field==='latitude'||field==='longitude'?'geocode':field]=candidate.token;
        $('mb-origin-'+field).textContent=(labels[candidate.source_type]||candidate.source_type)+' • '+candidate.looked_up_at+' UTC';
        inputs[field].classList.remove('mb-field-applied');void inputs[field].offsetWidth;inputs[field].classList.add('mb-field-applied');
    }
    function applyComparison(){
        if(!addComparison)return true;if(!addComparison.validate())return false;
        const choices=addComparison.getSelections(),candidates=addComparison.getCandidates();
        for(const [field,token] of Object.entries(choices)){
            const candidate=candidates[token],values=window.ManagedBusinessComparison.values(candidate,{...fields,additional_industries:'Additional industries',opening_hours:'Opening hours',business_images:'Business images'});
            if(field==='favicon_path'){selectedFavicon=token;}
            else if(field==='logo_path')showSelectedLogo(candidate);
            else if(field==='geocode'){applySourceValue(candidate,'latitude',values.geocode.latitude);applySourceValue(candidate,'longitude',values.geocode.longitude);}
            else if(Object.hasOwn(directoryExtras,field)){directoryExtras[field]=values[field];origins[field]=token;}
            else if(inputs[field])applySourceValue(candidate,field,values[field]);
        }
        addComparison.updateManaged(managedFormValues());$('mb-save-status').textContent=Object.keys(choices).length?'Selected directory values added. Review them before saving.':'';return true;
    }
    async function lookup(){
        clearTimeout(timer);const seq=++lookupSequence;const name=inputs.name.value.trim(),address=inputs.street_address.value.trim();
        resetComparison();if(name.length<2||!address){setLookupBusy(false);$('mb-lookup-status').textContent='Enter a name and street address to look up details.';return;}
        setLookupBusy(true);$('mb-lookup-status').textContent='Looking for possible matches...';
        try{
            const d=await request({action:'lookup',name,address});if(seq!==lookupSequence||!dialog.open)return;
            $('mb-lookup-status').textContent=(d.matches.length?'Review managed and directory values below. Choose a business in a directory header if several matches were found.':'No possible matches found. You can save your manual details.')+(d.warnings.length?' '+d.warnings.join('. ')+'.':'');
            if(d.matches.length){
                if(!window.ManagedBusinessComparison)throw new Error('The comparison table could not load. Refresh the page and try again.');
                $('mb-add-comparison-actions').hidden=false;
                addComparison=window.ManagedBusinessComparison.mount($('mb-matches'),{mode:'add',managed:managedFormValues(),matches:d.matches,labels:fields,icons:sourceIcons,logoEndpoint,
                    managedLogoUrl:()=>selectedLogo?logoEndpoint+'?candidate='+encodeURIComponent(selectedLogo):safeUrl(inputs.logo_url.value),onChange:state=>{addChoiceState=state;refreshAddActions();}
                });
            }
        }catch(e){if(seq===lookupSequence)$('mb-lookup-status').textContent=e.message+' You can still save manual details.';}
        finally{if(seq===lookupSequence)setLookupBusy(false);}
    }
    $('mb-use-comparison').onclick=applyComparison;
    $('mb-add').onclick=()=>{form.reset();origins={};selectedLogo='';selectedFavicon='';directoryExtras={additional_industries:null,opening_hours:null,business_images:null};$('mb-selected-logo').hidden=true;$('mb-selected-logo').replaceChildren();lookupSequence++;resetComparison();setLookupBusy(false);$('mb-save-status').textContent='';$('mb-lookup-status').textContent='';document.querySelectorAll('.mb-origin').forEach(n=>n.textContent='');dialog.showModal();inputs.name.focus();};
    $('mb-cancel').onclick=$('mb-add-close').onclick=()=>{if(!saving)dialog.close();};dialog.addEventListener('cancel',e=>{if(saving)e.preventDefault();});dialog.addEventListener('close',()=>{clearTimeout(timer);lookupSequence++;resetComparison();setLookupBusy(false);});
    $('mb-lookup').onclick=lookup;
    form.onsubmit=async e=>{e.preventDefault();if(saving||lookupInProgress)return;if(!applyComparison())return;saving=true;clearTimeout(timer);lookupSequence++;setLookupBusy(false);$('mb-save').disabled=true;$('mb-cancel').disabled=true;const values={...Object.fromEntries(Object.entries(inputs).map(([k,v])=>[k,v.value])),...directoryExtras};
        // Freeze editing while saving so displayed values match the submitted record.
        form.querySelectorAll('input,textarea,button').forEach(n=>n.disabled=true);
        try{await request({action:'create',fields:values,origins,logo_source_token:selectedLogo,favicon_source_token:selectedFavicon});dialog.close();page=1;await load();}catch(e){$('mb-save-status').textContent=e.message;}finally{saving=false;form.querySelectorAll('input,textarea,button').forEach(n=>n.disabled=false);refreshAddActions();}
    };
    $('mb-search').oninput=()=>{clearTimeout(searchTimer);searchTimer=setTimeout(()=>{page=1;load();},300);};$('mb-prev').onclick=()=>{page--;load();};$('mb-next').onclick=()=>{page++;load();};load();
})();
</script>
