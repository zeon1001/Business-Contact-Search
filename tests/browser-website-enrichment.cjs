const fs=require('node:fs'),path=require('node:path'),{pathToFileURL}=require('node:url'),assert=require('node:assert/strict');
const wait=ms=>new Promise(r=>setTimeout(r,ms));let close=async()=>{};
(async()=>{
 let tabs;for(let i=0;i<50;i++){try{tabs=await(await fetch('http://127.0.0.1:18794/json/list')).json();break;}catch{await wait(100);}}
 const socket=new WebSocket(tabs.find(t=>t.type==='page').webSocketDebuggerUrl);await new Promise(r=>socket.addEventListener('open',r,{once:true}));
 let id=0;const pending=new Map();socket.addEventListener('message',e=>{const data=JSON.parse(e.data),request=pending.get(data.id);if(request){pending.delete(data.id);data.error?request.reject(Error(data.error.message)):request.resolve(data.result)}});
 const command=(method,params={})=>new Promise((resolve,reject)=>{const next=++id;pending.set(next,{resolve,reject});socket.send(JSON.stringify({id:next,method,params}))});close=async()=>{await command('Browser.close');socket.close()};await command('Page.enable');
 for(const[width,height,mobile]of[[1440,900,false],[900,1400,false],[390,844,true],[320,740,true]]){
  await command('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile});await command('Page.navigate',{url:pathToFileURL(path.resolve(process.argv[2])).href+'?width='+width});
  let report;for(let i=0;i<100;i++){const data=await command('Runtime.evaluate',{expression:'document.getElementById("qa-report")?.textContent',returnByValue:true});if(data.result.value){const value=JSON.parse(data.result.value);if(value.width===width){report=value;break;}}await wait(50);}
  if(!report){const diagnostic=await command('Runtime.evaluate',{expression:'JSON.stringify({report:document.getElementById("qa-report")?.textContent,errors:typeof qaErrors!=="undefined"?qaErrors:[],width:innerWidth})',returnByValue:true});throw Error('Fixture did not finish at '+width+': '+diagnostic.result.value);}
  assert(report.inside&&!report.localOverflow,'modal overflow');assert(report.enabled);assert.deepEqual(report.errors,[]);
  if(process.argv[3]==='maps'){
   for(const key of['ready','selectedBeforeStats','usableBeforeStats','searchWorks','escapeWorks','candidateUsesMap'])assert(report[key],key+' failed');
   assert.equal(report.listRequests,1);assert.equal(report.fullStatsRequests,0);assert.equal(report.gmZero,'0');assert.equal(report.downloadCount,'200');assert.equal(report.selected,'2');
   assert.equal(report.outlinePaths,2);assert(report.hasHoles,'KML holes missing');
  }else if(process.argv[3]==='range'){
   assert(!report.mainOverflow,'main range overflow');assert.equal(report.initial,'66.7%');assert.equal(report.lowerPercentage,'50%');assert.equal(report.selectedPercentage,'100%');
   assert.equal(Number(report.defaultTo),Date.parse('2026-11-07T00:00:00Z'));
   assert.equal(Number(report.from),Date.parse('2026-02-01T00:00:00Z'));assert.equal(Number(report.to),Date.parse('2026-10-01T00:00:00Z'));
   for(const request of[report.candidate,report.post]){assert.equal(request.download_from,'2026-02-01T00:00:00.000Z');assert.equal(request.download_to,'2026-10-01T00:00:00.000Z');}
  }else{
   assert.equal(report.count,'3');
   if(width===1440){assert.equal(report.batch.download_mode,'refresh');assert.equal(report.batch.cutoff,'2026-01-01 00:00:00');assert.equal(report.post.download_mode,'refresh');assert.equal(report.post.refresh_started_at,'2026-11-06 00:00:00.000000');}
  }
  console.log(JSON.stringify(report));
  if(['range','maps'].includes(process.argv[3])&&width===390){const shot=await command('Page.captureScreenshot',{format:'png',captureBeyondViewport:false,fromSurface:true});fs.writeFileSync(process.argv[2]+'.png',Buffer.from(shot.data,'base64'));}
 }
 await close();console.log('PASS: desktop, portrait and mobile layouts, slider statistics and request propagation.');
})().catch(async error=>{console.error(error);try{await close()}catch{}process.exitCode=1});
