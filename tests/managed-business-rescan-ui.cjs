const assert = require('assert/strict'), {Element, sandbox, vm, fs} = require('./helpers/comparison-dom.cjs');
const business={id:'1',name:'Example',phone:null,description:'Manual description',latitude:null,longitude:null,logo_path:'logos/old.png',logo_url:null};
let matches=[
 {token:'google-token',source_type:'google_maps',source_record_id:'google-id',linked_match:true,has_enriched_logo:true,logo_hash:'new-hash',fields:{name:'Example',phone:'123',description:'Enriched <script>text</script>',latitude:-36.8,longitude:174.7},differences:{phone:{kind:'fill'},description:{kind:'replace'},logo_path:{kind:'replace'},geocode:{kind:'fill'}}},
 {token:'other-token',source_type:'companies_office',source_record_id:'99',linked_match:false,fields:{name:'Example',phone:'456'},differences:{phone:{kind:'fill'}}}
];
let scanDelay,applyDelay,releaseScan,releaseApply,scanError=false,applyError=false,applied=[],payload;
const calls=[],busy=[];
const fetch=async(url,options)=>{
 const body=JSON.parse(options.body);calls.push(body);assert.equal(options.headers['X-Requested-With'],'XMLHttpRequest');
 if(body.action==='rescan'){if(scanDelay)await scanDelay;return {ok:!scanError,json:async()=>scanError?{success:false,error:'Directory unavailable'}:{success:true,business,matches,warnings:[]}};}
 payload=body;if(applyDelay)await applyDelay;return {ok:!applyError,json:async()=>applyError?{success:false,error:'Saved field changed. Rescan again.'}:{success:true,changed_fields:Object.keys(body.selections)}};
};
const env=sandbox({fetch});vm.runInNewContext(fs.readFileSync('js/managed-business-rescan.js','utf8'),env);
(async()=>{
 const container=new Element();env.ManagedBusinessRescanUI.mount(container,business,{endpoint:'/data',logoEndpoint:'/logo',labels:{name:'Business name',phone:'Phone',description:'Description'},onBusy:value=>busy.push(value),onApplied:async fields=>{applied=fields;}});
 const scanButton=container.children[0].children[1],status=container.children[2],actions=container.children[3],results=container.children[4],applyButton=actions.children[1];
 scanDelay=new Promise(resolve=>releaseScan=resolve);const scanning=scanButton.click();assert.equal(scanButton.disabled,true);assert(scanButton.children.some(n=>n.className==='mb-spinner'));await scanButton.click();assert.equal(calls.length,1);releaseScan();await scanning;scanDelay=null;
 assert(results.textContent.includes('Managed business'));assert(results.textContent.includes('Manual description'));assert(results.textContent.includes('Different value'));assert(results.textContent.includes('Choose a directory for Phone'));assert.equal(applyButton.disabled,true);
 const choose=async(field,token)=>{const input=results.querySelectorAll('input').find(n=>n.name.endsWith('-'+field)&&n.value===token);assert(input);input.checked=true;await input.fire('change');};
 await choose('phone','other-token');assert.equal(applyButton.disabled,false);await choose('description','google-token');await choose('logo_path','google-token');
 const images=results.querySelectorAll('img');assert(images.some(n=>n.src.includes('business_id=1')));assert(images.some(n=>n.src.includes('candidate=google-token')));
 applyDelay=new Promise(resolve=>releaseApply=resolve);const applying=applyButton.click();assert.equal(applyButton.disabled,true);assert.equal(busy[0],true);await applyButton.click();assert.equal(calls.filter(call=>call.action==='apply_rescan').length,1);releaseApply();await applying;applyDelay=null;
 assert.equal(payload.selections.phone,'other-token');assert.equal(payload.selections.description,'google-token');assert.equal(payload.selections.logo_path,'google-token');assert.equal(payload.selections.geocode,'google-token');assert.equal(applied.length,4);assert.equal(busy.at(-1),false);
 applyError=true;await applyButton.click();assert(status.textContent.includes('Saved field changed'));assert.equal(applyButton.disabled,false);applyError=false;
 Object.assign(business,{phone:'123',description:matches[0].fields.description,latitude:-36.8,longitude:174.7});matches=[{...matches[0],differences:{}}];await scanButton.click();assert(results.textContent.includes('Same value'));assert.equal(applyButton.disabled,true);
 scanError=true;await scanButton.click();assert.equal(status.textContent,'Directory unavailable');assert.equal(scanButton.disabled,false);
 console.log('PASS: rescan matrix, loading, automatic blank selections, required multi-source choices, current-value preservation, explicit overwrites, logo comparisons, update payloads, busy guards, and retries.');
})().catch(error=>{console.error(error);process.exitCode=1;});
