<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('BASE_PATH',dirname(__DIR__,2));
$base_url='file:///'.ltrim(str_replace('\\','/',BASE_PATH),'/').'/';
$config=['geocoding'=>['threads'=>1],'website_download'=>['threads'=>1],'website_enrichment'=>['threads'=>1],'map'=>['default_lat'=>-36.8,'default_lng'=>174.7,'default_zoom'=>10,'local_tile_url'=>''],'llm'=>['providers'=>[['name'=>'Mock','model'=>'mock']]]];
$title='Data Enrichment';$current_page='enrichment';$parts=['enrichment'];
$content_file=BASE_PATH.'/app/views/enrichment/index.php';$extra_css=[$base_url.'css/website-enrichment.css'];$extra_js=[$base_url.'js/website-refresh.js',$base_url.'js/website-enrichment-range.js',$base_url.'js/enrichment-map-picker.js'];
$fixture=<<<'JS'
const qaErrors=[],qaRequests=[];window.addEventListener('error',e=>qaErrors.push(e.message));window.addEventListener('unhandledrejection',e=>qaErrors.push(String(e.reason)));
let qaProcessed=false;
window.fetch=async(url,options)=>{
 const u=new URL(url),body=options?.body?JSON.parse(options.body):null;qaRequests.push({url:u.href,body});
 let data={success:true,total:3,downloaded:3,enriched:2,geocoded:3,failed:0,pending:1,percentage:66.7,candidate_count:1,available:true,model:'Mock',rate_limit:180};
 if(u.searchParams.get('mode')==='timeline')data={success:true,timeline:{earliest:'2026-01-01 00:00:00',latest:'2026-11-07 00:00:00',undated:1}};
 else if(u.pathname.endsWith('summarise-stats')){
  const from=Date.parse(u.searchParams.get('download_from')),to=Date.parse(u.searchParams.get('download_to'));
  const records=[{date:Date.parse('2026-01-01T00:00:00Z'),summary:1},{date:Date.parse('2026-03-01T00:00:00Z'),summary:1},{date:Date.parse('2026-11-07T00:00:00Z'),summary:0}].filter(r=>r.date>=from&&r.date<=to);
  const enriched=records.reduce((sum,r)=>sum+r.summary,0);data={...data,total:records.length,enriched,percentage:records.length?Math.round(1000*enriched/records.length)/10:0,logos:enriched,media_pending:records.length};
 }else if(u.pathname.endsWith('summarise-website')){
  data=qaProcessed?{success:true,complete:true}:{success:true,status:'success',id:'same-business',type:'Companies Office',business_name:'Example',summary:'Existing summary',media_only:true,filename:'march.html',download_timestamp:'2026-03-01 00:00:00',images:[]};qaProcessed=true;
 }
 return {ok:true,json:async()=>({...data,run_id:'00000000-0000-4000-8000-000000000001',run_started_at:'2026-11-08 00:00:00.000001'})};
};
const map={setView(){return this},addTo(){return this},invalidateSize(){},remove(){},getZoom(){return 10}};
window.L={map:()=>map,tileLayer:()=>map,layerGroup:()=>map,control:{zoom:()=>map}};
window.addEventListener('DOMContentLoaded',async()=>{
 const wait=ms=>new Promise(r=>setTimeout(r,ms));await wait(350);
 const main=document.getElementById('we-date-range'),lower=main.querySelector('[data-bound=from]'),upper=main.querySelector('[data-bound=to]');
 const initial=document.getElementById('we-percentage').textContent,defaultTo=upper.value;
 lower.value=Date.parse('2026-02-01T00:00:00Z');lower.dispatchEvent(new Event('input'));await wait(300);
 const lowerPercentage=document.getElementById('we-percentage').textContent;
 upper.value=Date.parse('2026-10-01T00:00:00Z');upper.dispatchEvent(new Event('input'));await wait(300);
 const selectedPercentage=document.getElementById('we-percentage').textContent;
 openEnrichModal();await wait(500);
 const modalRange=document.getElementById('we-modal-date-range'),panel=document.querySelector('#we-modal .modal-panel'),rect=panel.getBoundingClientRect();
 const report={width:innerWidth,height:innerHeight,inside:rect.left>=0&&rect.right<=innerWidth+1&&rect.top>=0&&rect.bottom<=innerHeight+1,localOverflow:panel.scrollWidth>panel.clientWidth,mainOverflow:main.scrollWidth>main.clientWidth,initial,defaultTo,lowerPercentage,selectedPercentage,from:modalRange.querySelector('[data-bound=from]').value,to:modalRange.querySelector('[data-bound=to]').value,enabled:!document.getElementById('btn-start-enriching').disabled,errors:qaErrors};
 await startEnriching();await wait(500);
 report.post=qaRequests.find(r=>r.body)?.body;
 report.candidate=Object.fromEntries(new URL(qaRequests.find(r=>new URL(r.url).pathname.endsWith('summarise-candidates')).url).searchParams);
 const output=document.createElement('pre');output.id='qa-report';output.hidden=true;output.textContent=JSON.stringify(report);document.body.append(output);
});
JS;
if(($argv[1]??'')==='maps')$fixture=file_get_contents(__DIR__.'/enrichment-map-picker.js');
ob_start();include BASE_PATH.'/app/views/layouts/main.php';$html=ob_get_clean();echo str_replace('<head>','<head><script>'.$fixture.'</script>',$html);
