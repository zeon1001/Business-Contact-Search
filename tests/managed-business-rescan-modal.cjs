const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const source=fs.readFileSync('app/views/managed-businesses/index.php','utf8');
const script=source.match(/<script>([\s\S]*?)<\/script>/)[1].replace(/<\?php[\s\S]*?\?>/g,'"stub"');
new vm.Script(script);
const all=[],ids={};
class Element {
 constructor(tag){this.tagName=tag.toUpperCase();this.children=[];this.events={};this.dataset={};this.value='';this.disabled=false;this.classList={add(){},remove(){}};all.push(this);}
 set textContent(v){this.text=String(v);this.children=[];} get textContent(){return (this.text||'')+this.children.map(c=>c.textContent).join('');}
 get firstChild(){return this.children[0]||{textContent:this.text};}
 append(...nodes){this.children.push(...nodes);} replaceChildren(...nodes){this.text='';this.children=nodes;}
 setAttribute(k,v){this[k]=v;} removeAttribute(k){delete this[k];}
 addEventListener(k,fn){(this.events[k]??=[]).push(fn);}
 dispatch(k,e={}){for(const fn of this.events[k]||[])fn(e);}
 querySelector(k){return k==='tbody'?ids.tbody:null;}
 querySelectorAll(){return all.filter(n=>['INPUT','TEXTAREA','BUTTON'].includes(n.tagName));}
 showModal(){this.open=true;}close(){this.open=false;this.dispatch('close');}
 focus(){} reset(){for(const n of all)if(n.name)n.value='';} remove(){}
}
for(const m of source.matchAll(/<([a-z]+)[^>]*\bid="([^"]+)"/g))ids[m[2]]=new Element(m[1]);
ids.tbody=new Element('tbody');
const schema=fs.readFileSync('database/schema_managed_businesses.sql','utf8');
const columns=[...schema.match(/CREATE TABLE IF NOT EXISTS managed_businesses \(([\s\S]*?)\n\)/)[1].matchAll(/^    ([a-z_]+) (?:BIGINT|VARCHAR|CHAR|POINT|TEXT|JSON|DATETIME)/gm)].map(m=>m[1]).filter(k=>k!=='geocode');
const business=Object.fromEntries(columns.map(k=>[k,null]));Object.assign(business,{id:'1',name:'Example <script>alert(1)</script>',street_address:'1 Queen Street',latitude:'-36.8',longitude:'174.7',additional_industries:'["Retail"]',opening_hours:'{"Monday":"9-5"}',created_at:'2026-11-05 01:00:00',sources:[{id:'3',source_type:'google_maps',source_record_id:'9',status:'confirmed'}],field_state:[{field_name:'phone',origin:'source',source_link_id:'3'}],enrichment_runs:[{id:'4',source_link_id:'3',status:'succeeded',source_snapshot:'{"phone":"123"}'}],field_history:[{id:'5',field_name:'phone',new_value:'"123"',action:'applied'}]});
let saved,failDetails=false,maps=0,removed=0;
let lookupMatches=[],lookupDeferred=null,lookupFailure=false,deleteFailure=false,deleted=false,deleteRequests=0;
const response=data=>({ok:true,json:async()=>({success:true,...data})});
const fetch=async(url,options)=>{
 const body=options?.body&&JSON.parse(options.body);
 if(body?.action==='lookup'){if(lookupDeferred)await lookupDeferred;if(lookupFailure)throw Error('Lookup failed');return response({warnings:[],matches:lookupMatches});}
 if(body?.action==='delete'){deleteRequests++;if(deleteFailure)throw Error('Delete failed');deleted=true;return response({id:body.id});}
 if(body){saved=body;return response({id:1});}
 if(url.includes('?id='))return response({business});
 return response({businesses:deleted?[]:[business],total:deleted?0:1,page:1});
};
const sandbox={document:{getElementById:k=>ids[k]||all.find(n=>n.id===k),createElement:t=>new Element(t),createTextNode:t=>{const n=new Element('#text');n.textContent=t;return n;},querySelectorAll:()=>all.filter(n=>n.className==='mb-origin')},fetch,URL,console,setTimeout,clearTimeout,requestAnimationFrame:f=>f(),L:{map:()=>{maps++;return {setView(){return this;},invalidateSize(){},remove(){removed++;}};},tileLayer:()=>({addTo(){}}),marker:()=>({addTo(){return this;},bindPopup(){return this;}})}};sandbox.window=sandbox;
business.logo_path='logos/copied.png';const rescans=[];sandbox.ManagedBusinessRescanUI={mount:(container,business,options)=>{rescans.push({container,business,options});return {destroy(){}};}};vm.runInNewContext(script,sandbox);
const flush=async()=>{for(let i=0;i<4;i++)await new Promise(setImmediate);};
(async()=>{
 await flush();ids.tbody.children[0].dispatch('click',{target:{closest:()=>true}});await flush();assert.equal(rescans.length,1);assert.equal(rescans[0].business.id,'1');assert.equal(rescans[0].options.labels.description,'Description');
 const callbacks=rescans[0].options;callbacks.onBusy(true);assert.equal(ids['mb-delete'].disabled,true);assert.equal(ids['mb-detail-done'].disabled,true);ids['mb-detail-close'].onclick();assert.equal(ids['mb-detail-dialog'].open,true);let prevented=false;ids['mb-detail-dialog'].dispatch('cancel',{preventDefault(){prevented=true;}});assert(prevented);
 business.description='Updated enrichment';business.name='Updated name';business.field_history.push({id:'6',field_name:'description',old_value:'"Old text"',new_value:'"Updated enrichment"',action:'applied'});
 await callbacks.onApplied(['description','name']);callbacks.onBusy(false);assert.equal(rescans.length,2);assert.equal(ids['mb-detail-title'].textContent,'Updated name');assert(ids['mb-detail-body'].textContent.includes('Updated enrichment'));assert(ids['mb-detail-body'].textContent.includes('Change history (2)'));assert(ids.tbody.textContent.includes('Updated name'));assert.equal(ids['mb-delete-status'].textContent,'2 fields updated from directories.');assert.equal(ids['mb-delete'].disabled,false);
 ids['mb-detail-done'].onclick();assert.equal(ids['mb-detail-dialog'].open,false);
 console.log('PASS: rescan control integration, modal close/delete guards while applying, and refreshed business details, list, source history, and save feedback.');
})().catch(error=>{console.error(error);process.exitCode=1;});
