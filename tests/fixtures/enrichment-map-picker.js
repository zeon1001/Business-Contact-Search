const qaErrors=[],qaRequests=[];window.addEventListener('error',event=>qaErrors.push(event.message));window.addEventListener('unhandledrejection',event=>qaErrors.push(String(event.reason)));
let qaAreaResolve,qaCountResolve;
const qaMaps=[{id:1,name:'East Tamaki / Highbrook'},{id:2,name:'Heart of the City Auckland'}];
const qaOuter=[[-36.95,174.86],[-36.95,174.9],[-36.91,174.91],[-36.9,174.87],[-36.95,174.86]],qaHole=[[-36.94,174.875],[-36.93,174.89],[-36.92,174.88]],qaOther=[[-36.89,174.9],[-36.89,174.92],[-36.88,174.92]];
window.fetch=async(url,options)=>{
 const query=new URL(url);qaRequests.push(query);
 let data={success:true,total:10,downloaded:10,enriched:5,geocoded:10,failed:0,pending:5,percentage:50,candidate_count:5,available:true,model:'Mock',rate_limit:180,run_id:'00000000-0000-4000-8000-000000000001',run_started_at:'2026-11-08 00:00:00.000001'};
 if(query.pathname.endsWith('/maps/list')){await new Promise(resolve=>setTimeout(resolve,30));data={success:true,maps:qaMaps};}
 else if(query.pathname.endsWith('/maps/stats')){
  if(query.searchParams.has('summary'))return new Promise(resolve=>qaAreaResolve=()=>resolve({ok:true,json:async()=>({success:true,maps:qaMaps.map(map=>({...map,area_sqkm:map.id*2.5,polygon:qaOuter,polygons:map.id===1?[[qaOuter,qaHole],[qaOther]]:[[qaOuter]]}))})}));
  if(query.searchParams.get('id')==='1')return new Promise(resolve=>qaCountResolve=()=>resolve({ok:true,json:async()=>({success:true,id:1,area_sqkm:2.5,business_count:100,gm_business_count:0})}));
  data={success:true,id:2,area_sqkm:5,business_count:200,gm_business_count:20};
 }else if(query.searchParams.get('mode')==='timeline')data={success:true,timeline:{earliest:'2026-01-01 00:00:00',latest:'2026-11-07 00:00:00',undated:0}};
 return {ok:true,json:async()=>data};
};
window.addEventListener('DOMContentLoaded',async()=>{
 const wait=ms=>new Promise(resolve=>setTimeout(resolve,ms));await wait(350);
 openEnrichModal();setEnrichFilterMode('map');await wait(90);
 const enrichment=document.querySelector('#we-panel-map .enrichment-map-picker');enrichment.open=true;
 const ready=enrichment.querySelectorAll('.emp-card').length===2;
 enrichment.querySelector('.emp-card').click();await wait(450);
 const selectedBeforeStats=document.getElementById('we-filter-map').value==='1'&&document.getElementById('we-map-businesses').textContent.includes('Counting');
 const usableBeforeStats=!document.getElementById('btn-start-enriching').disabled;
 setEnrichSourceType('Google Maps');closeEnrichModal();openDownloadModal();setDownloadFilterMode('map');await wait(50);
 const download=document.querySelector('#dl-panel-map .enrichment-map-picker');download.open=true;
 download.querySelectorAll('.emp-card')[1].click();
 qaAreaResolve();qaCountResolve();await wait(500);
 download.open=true;await wait(70);download.querySelector('.emp-search').value='Heart';download.querySelector('.emp-search').dispatchEvent(new Event('input'));
 const searchWorks=[...download.querySelectorAll('.emp-card')].filter(card=>!card.hidden).length===1;
 download.querySelector('.emp-search').dispatchEvent(new KeyboardEvent('keydown',{key:'Escape',bubbles:true,cancelable:true}));
 const escapeWorks=!download.open&&document.getElementById('download-modal').classList.contains('active');
 download.open=true;
 const panel=document.querySelector('#download-modal .modal-panel'),rect=panel.getBoundingClientRect();
 const report={width:innerWidth,height:innerHeight,inside:rect.left>=0&&rect.right<=innerWidth+1&&rect.top>=0&&rect.bottom<=innerHeight+1,localOverflow:panel.scrollWidth>panel.clientWidth,enabled:!document.getElementById('btn-start-downloading').disabled,ready,selectedBeforeStats,usableBeforeStats,searchWorks,escapeWorks,outlinePaths:download.querySelector('.emp-card .emp-outline').childElementCount,hasHoles:download.querySelector('.emp-card .emp-outline path')?.getAttribute('d').split('M').length===3,listRequests:qaRequests.filter(query=>query.pathname.endsWith('/maps/list')).length,fullStatsRequests:qaRequests.filter(query=>query.pathname.endsWith('/maps/stats')&&!query.search).length,gmZero:document.getElementById('we-map-businesses').textContent,downloadCount:document.getElementById('dl-map-businesses').textContent,selected:document.getElementById('dl-filter-map').value,candidateUsesMap:qaRequests.some(query=>query.pathname.endsWith('/summarise-candidates')&&query.searchParams.get('map_id')==='1'),errors:qaErrors};
 const output=document.createElement('pre');output.id='qa-report';output.hidden=true;output.textContent=JSON.stringify(report);document.body.append(output);
});
