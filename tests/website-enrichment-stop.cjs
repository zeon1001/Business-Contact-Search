const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const delay=ms=>new Promise(resolve=>setTimeout(resolve,ms));
async function until(test,message){for(let i=0;i<200;i++){if(test())return;await delay(5);}throw Error(message);}
class Element {
 constructor(){this.children=[];this.style={};this.value='0';this.disabled=false;this.textContent='';this.attributes={};const classes=new Set();this.classList={add:name=>classes.add(name),remove:name=>classes.delete(name),contains:name=>classes.has(name),toggle:(name,value)=>value?classes.add(name):classes.delete(name)};}
 appendChild(child){this.children.push(child);return child;}replaceChildren(){this.children=[];}addEventListener(){}setAttribute(key,value){this.attributes[key]=value;}
}
function setup({threads=5,request,rate=180,count}={}){
 const elements=new Map(),document={getElementById(id){if(!elements.has(id))elements.set(id,new Element());return elements.get(id);},createElement(){return new Element()},body:new Element(),addEventListener(){}};
 const requests=[],map={remove(){},invalidateSize(){},addTo(){return this}};let runCounter=0;
 const fetch=async(url,options)=>{
  if(url.includes('summarise-website')){requests.push(options);return request(requests.length);}
  if(url.includes('summarise-candidates')){
   const response=count?await count():{ok:true,json:async()=>({success:true,candidate_count:10})};const payload=await response.json();const run=++runCounter;
   return {...response,json:async()=>({...payload,run_id:'00000000-0000-4000-8000-'+String(run).padStart(12,'0'),run_started_at:'2026-11-08 00:00:00.'+String(run).padStart(6,'0')})};
  }
  return {ok:true,json:async()=>({success:true,percentage:50,enriched:5,total:10,failed:0})};
 };
 const context={window:{},document,fetch,URL,URLSearchParams,Date,Math,Set,Array,String,Promise,setTimeout,clearTimeout,setInterval,clearInterval,console:{error(){}},requestAnimationFrame:fn=>fn(),confirm:()=>true,Notify:{success(){}},L:{map:()=>map,tileLayer:()=>map,layerGroup:()=>map}};
 vm.createContext(context);
 const view=fs.readFileSync('app/views/enrichment/index.php','utf8'),section=view.slice(view.indexOf('WEBSITE ENRICHMENT JAVASCRIPT'));
 let script=section.match(/<script>([\s\S]*?)<\/script>/)[1].replace(/<\?php[\s\S]*?\?>/g,'1').replace(/const weThreadCount = 1;/,'const weThreadCount = '+threads+';');
 script=script.replace(/\}\)\(\);\s*$/,'window.qa={configure(){weDateControl={getFilters:()=>({download_from:"2026-01-01T00:00:00Z",download_to:"2026-11-08T00:00:00Z"}),setDisabled(){}};llmAvailable=true;weCandidateTotal=10;weRateLimit='+rate+';},state:()=>({active:weActiveWorkers,stopping:weStopping,starting:weStarting,waiters:weWorkWaiters.size,states:weThreadStates,enriched:weSessionEnriched,failed:weSessionFailed})};})();');
 vm.runInContext(script,context);Object.assign(context,context.window);context.window.qa.configure();
 return {context,requests,$:id=>document.getElementById(id),state:context.window.qa.state};
}
const result=()=>({ok:true,json:async()=>({success:true,status:'success',business_name:'Example',website:'https://example.org',summary:'Summary',lat:null,lon:null})});
(async()=>{
 // Real workers with independently controlled in-flight HTTP responses.
 const pending=[],job=setup({request:()=>new Promise(resolve=>pending.push(resolve))});
 await job.context.startEnriching();await until(()=>pending.length===5,'workers did not start');
 job.context.stopEnriching();assert.equal(job.$('btn-stop-enriching').textContent,'Stopping · 5 remaining');assert(job.$('btn-stop-enriching').classList.contains('we-is-stopping'));
 for(let index=0;index<5;index++){
  pending[index](result());await until(()=>job.state().active===4-index,'thread did not go offline');
  assert.equal(Number(job.$('we-active-threads-count').textContent),4-index);
  assert.equal(job.$('we-thread-indicators').children[index].className,'we-thread-indicator offline');
  assert.equal(job.$('btn-stop-enriching').textContent,index<4?'Stopping · '+(4-index)+' remaining':'Resume Enrichment');
  if(index===1){job.context.openEnrichModal();assert.equal(job.$('we-setup').style.display,'none');await job.context.startEnriching();assert.equal(job.requests.length,5,'no second run during drain');}
 }
 await until(()=>!job.state().stopping,'stop did not finish');
 assert(!job.$('btn-stop-enriching').disabled);assert(!job.$('btn-stop-enriching').classList.contains('we-is-stopping'));assert.equal(job.$('btn-stop-enriching').attributes['aria-busy'],'false');
 const entries=job.$('we-log').children.length;job.context.stopEnriching();assert.equal(job.$('we-log').children.length,entries,'stop is idempotent after completion');assert.equal(job.requests.length,5,'no new websites after stop');
 // Resume uses the captured settings and retains the accumulated results and log.
 const originalFilters=JSON.parse(job.requests[0].body);
 job.$('we-filter-city').value='Changed while paused';job.$('we-llm-model').value='9';job.$('btn-start-enriching').disabled=true;
 await job.$('btn-stop-enriching').onclick();await job.context.resumeEnriching();
 await until(()=>pending.length===10,'resume did not restart workers');
 assert.equal(job.requests.length,10,'duplicate resume does not start extra workers');
 const resumedFilters=JSON.parse(job.requests[5].body);
 assert.notEqual(resumedFilters.run_id,originalFilters.run_id,'resume starts a fresh retry run');
 for(const key of Object.keys(originalFilters).filter(key=>!key.startsWith('run_')))assert.deepEqual(resumedFilters[key],originalFilters[key],'original source, range, filters and provider retained');
 assert.equal(job.state().enriched,5,'previous results retained');assert(job.$('we-log').children.length>entries,'previous log retained');
 assert.equal(job.$('btn-stop-enriching').onclick,job.context.stopEnriching,'button switches back to Stop');
 job.context.stopEnriching();for(let index=5;index<10;index++)pending[index](result());
 await until(()=>!job.state().stopping,'resumed run did not stop');assert.equal(job.state().enriched,10);assert.equal(job.$('btn-stop-enriching').textContent,'Resume Enrichment');
 // Rate-limited workers stop promptly; only the in-flight request needs to finish.
 let finish;const limited=setup({rate:1,request:()=>new Promise(resolve=>finish=resolve)});
 await limited.context.startEnriching();await until(()=>limited.requests.length===1&&limited.state().waiters===4,'rate-limited waiters missing');limited.context.stopEnriching();await until(()=>limited.state().active===1,'rate waiters did not wake on stop');finish(result());await until(()=>limited.state().active===0,'active request did not finish');
 // Retry delays also wake immediately instead of leaving fake active threads.
 const retry=setup({request:()=>Promise.reject(Error('Temporary network failure'))});await retry.context.startEnriching();await until(()=>retry.state().waiters===5,'retry waiters missing');retry.context.stopEnriching();await until(()=>retry.state().active===0,'retry waiters did not stop');
 // Stopping while candidate count is loading prevents delayed worker startup.
 let resolveCount;const starting=setup({count:()=>new Promise(resolve=>resolveCount=resolve),request:()=>{throw Error('unexpected request')}});const startup=starting.context.startEnriching();starting.context.stopEnriching();resolveCount({ok:true,json:async()=>({success:true,candidate_count:10})});await startup;await delay(120);assert.equal(starting.requests.length,0);assert.equal(starting.$('btn-stop-enriching').textContent,'Resume Enrichment');
 // Natural completion retains the Done state and cannot be changed by another Stop.
 const complete=setup({request:async()=>({ok:true,json:async()=>({success:true,complete:true})})});await complete.context.startEnriching();await until(()=>complete.$('btn-stop-enriching').textContent==='Done','natural completion missing');complete.context.stopEnriching();assert.equal(complete.$('btn-stop-enriching').textContent,'Done');
 // Another session may finish the remaining records before Resume is pressed.
 let counts=0;const emptyPending=[],empty=setup({count:async()=>({ok:true,json:async()=>({success:true,candidate_count:counts++?0:10})}),request:()=>new Promise(resolve=>emptyPending.push(resolve))});
 await empty.context.startEnriching();await until(()=>emptyPending.length===5,'empty-resume workers missing');empty.context.stopEnriching();emptyPending.forEach(resolve=>resolve(result()));await until(()=>!empty.state().stopping,'empty-resume stop missing');await empty.context.resumeEnriching();assert.equal(empty.$('btn-stop-enriching').textContent,'Done');assert.equal(empty.requests.length,5,'empty resume starts no workers');
 console.log('PASS: staggered shutdown, resume with original settings and accumulated results, duplicate-run guards, cancellation, startup stop and empty/natural completion.');
})().catch(error=>{console.error(error);process.exitCode=1;});
