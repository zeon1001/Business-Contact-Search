const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const elements=new Map();
const document={getElementById(id){if(!elements.has(id))elements.set(id,{value:'0',textContent:'',listeners:{},addEventListener(type,fn){this.listeners[type]=fn},setAttribute(name,value){this[name]=value}});return elements.get(id)}};
const context={window:{},document,Date,Number,Math};vm.createContext(context);
vm.runInContext(fs.readFileSync('js/website-refresh.js','utf8'),context);
let selection,resolvePending;
const response={server_now:'2026-11-06 00:00:00.000000',timeline:{total:8,undated:1,earliest:'2026-01-01 00:00:00',latest:'2026-10-01 00:00:00',scale:'day',buckets:[{cutoff:'2026-01-01 00:00:00',count:2},{cutoff:'2026-10-01 00:00:00',count:5}]}};
let load=()=>Promise.resolve(response);
const control=context.window.WebsiteRefreshSlider.create({loadTimeline:()=>load(),onChange:value=>selection=value});
(async()=>{
 await control.load();assert.equal(selection.count,8);assert.equal(selection.cutoff,'2026-10-01 00:00:00');
 const slider=document.getElementById('dl-refresh-slider');slider.value='1';slider.listeners.input();assert.equal(selection.count,3);assert.equal(selection.cutoff,'2026-01-01 00:00:00');
 slider.value='0';slider.listeners.input();assert.equal(selection.count,1);assert.ok(new Date(selection.cutoff)<new Date('2026-01-01T00:00:00Z'));
 load=()=>new Promise(resolve=>resolvePending=resolve);const pending=control.load();control.invalidate();resolvePending(response);await pending;assert.equal(selection.ready,false);assert.equal(slider.disabled,true);
 load=()=>Promise.resolve({...response,timeline:{total:0,undated:0,earliest:null,latest:null,scale:'minute',buckets:[]}});await control.load();assert.equal(selection.count,0);assert.equal(slider.disabled,true);
 // Parse all inline scripts after replacing server-generated expressions.
 const view=fs.readFileSync('app/views/enrichment/index.php','utf8');
 for(const script of view.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/g))new vm.Script(script[1].replace(/<\?php[\s\S]*?\?>/g,'1'));
 assert.ok(view.includes('var filters=downloadFilters();'));assert.ok(!view.slice(view.indexOf('window.startDownloading'),view.indexOf('// ---- Batch management ----')).includes('var filters = { type: dlSourceType }'));
 console.log('Website refresh slider and inline JavaScript checks passed.');
})().catch(error=>{console.error(error);process.exitCode=1});
