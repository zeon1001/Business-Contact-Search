<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('BASE_PATH',dirname(__DIR__,2));
$base_url='file:///'.ltrim(str_replace('\\','/',BASE_PATH),'/').'/';
$config=['geocoding'=>['threads'=>1],'website_download'=>['threads'=>1],'website_enrichment'=>['threads'=>1],'map'=>['default_lat'=>-36.8,'default_lng'=>174.7,'default_zoom'=>10,'local_tile_url'=>''],'llm'=>['providers'=>[]]];
$title='Data Enrichment';$current_page='enrichment';$parts=['enrichment'];
$content_file=BASE_PATH.'/app/views/enrichment/index.php';$extra_css=[$base_url.'css/website-enrichment.css'];$extra_js=[$base_url.'js/website-refresh.js',$base_url.'js/website-enrichment-range.js',$base_url.'js/enrichment-map-picker.js'];
$fixture=<<<'JS'
const qaErrors=[],qaRequests=[];window.addEventListener('error',e=>qaErrors.push(e.message));window.addEventListener('unhandledrejection',e=>qaErrors.push(String(e.reason)));
window.fetch=async(url,options)=>{
 const u=new URL(url),body=options?.body?JSON.parse(options.body):null;qaRequests.push({url:u.href,body});
 let data={success:true,total:8,downloaded:8,enriched:8,geocoded:8,failed:0,pending:0,percentage:100,candidate_count:8};
 if(u.searchParams.get('mode')==='timeline')data={success:true,server_now:'2026-11-06 00:00:00.000000',timeline:{total:8,undated:0,earliest:'2026-01-01 00:00:00',latest:'2026-10-01 00:00:00',scale:'day',buckets:[{cutoff:'2026-01-01 00:00:00',count:3},{cutoff:'2026-10-01 00:00:00',count:5}]}};
 else if(u.searchParams.get('mode')==='batch')data={success:true,candidates:qaRequests.filter(r=>r.body?.id==='test').length?[]:[{id:'test',name:'Example',website:'https://example.org',lat:null,lng:null}]};
 else if(body?.id)data={success:true,status:'success',business_name:'Example',filename:'test.html'};
 else data.server_now='2026-11-06 00:00:00.000000';
 return {ok:true,json:async()=>data};
};
const map={setView(){return this},addTo(){return this},invalidateSize(){},remove(){},getZoom(){return 10}};
window.L={map:()=>map,tileLayer:()=>map,layerGroup:()=>map,control:{zoom:()=>map}};
window.addEventListener('DOMContentLoaded',async()=>{
 const wait=ms=>new Promise(r=>setTimeout(r,ms));openDownloadModal();setDownloadJobMode('refresh');await wait(600);
 const slider=document.getElementById('dl-refresh-slider');slider.value='1';slider.dispatchEvent(new Event('input'));
 const panel=document.querySelector('#download-modal .modal-panel'),rect=panel.getBoundingClientRect();
 const report={width:innerWidth,height:innerHeight,inside:rect.left>=0&&rect.right<=innerWidth+1&&rect.top>=0&&rect.bottom<=innerHeight+1,localOverflow:panel.scrollWidth>panel.clientWidth,count:document.getElementById('dl-candidate-count').textContent,enabled:!document.getElementById('btn-start-downloading').disabled,errors:qaErrors};
 if(innerWidth===1440){await startDownloading();await wait(500);const batch=qaRequests.find(r=>new URL(r.url).searchParams.get('mode')==='batch'),post=qaRequests.find(r=>r.body?.id==='test');report.batch=batch?Object.fromEntries(new URL(batch.url).searchParams):null;report.post=post?.body;}
 const output=document.createElement('pre');output.id='qa-report';output.hidden=true;output.textContent=JSON.stringify(report);document.body.append(output);
});
JS;
ob_start();include BASE_PATH.'/app/views/layouts/main.php';$html=ob_get_clean();echo str_replace('<head>','<head><script>'.$fixture.'</script>',$html);
