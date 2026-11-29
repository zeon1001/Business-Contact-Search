<?php
// CLI-only browser fixture: render the actual page with local assets and mocked data.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASE_PATH',dirname(__DIR__,2));
$base_url='file:///' . ltrim(str_replace('\\','/',BASE_PATH),'/') . '/';
$config=['map'=>['local_tile_url'=>'']];$title='Managed Businesses';$current_page='managed-businesses';$parts=['managed-businesses'];
$content_file=BASE_PATH.'/app/views/managed-businesses/index.php';
$extra_css=[$base_url.'css/managed-businesses.css'];
$extra_js=array_map(function($file) use ($base_url){return $base_url.'js/'.$file;},['managed-business-comparison.js','managed-business-notes.js','managed-business-rescan.js']);
$business=['id'=>'1','name'=>'Xtracta','legal_name'=>null,'street_address'=>"Level 5, 45 O'Rorke Road",'suburb'=>'Penrose','city'=>'Auckland','region'=>null,'country_code'=>'NZ','postcode'=>'1061','phone'=>null,'email'=>null,'website_url'=>'https://www.xtracta.com','description'=>str_repeat('Xtracta provides AI-powered data extraction software and OCR solutions to help organisations automate unstructured documents. ',3),'industry_name'=>'Computer software publishing','industry_code'=>'','logo_path'=>null,'logo_url'=>null,'latitude'=>-36.91573471,'longitude'=>174.8161231,'sources'=>[],'field_state'=>[],'enrichment_runs'=>[],'field_history'=>[]];
$matches=[
    ['token'=>str_repeat('a',32),'source_type'=>'companies_office','source_record_id'=>'942900000001','linked_match'=>true,'has_enriched_logo'=>true,'logo_hash'=>'co-image','looked_up_at'=>'2026-11-06 10:00:00','fields'=>['name'=>'XTRACTA LIMITED','legal_name'=>'XTRACTA LIMITED','street_address'=>"Level 5, 45 O'Rorke Road",'suburb'=>'Penrose','city'=>'Auckland','country_code'=>'NZ','postcode'=>'1061','phone'=>'09 111 1111','email'=>'hello@xtracta.com','website_url'=>'https://www.xtracta.com','latitude'=>-36.91573831,'longitude'=>174.81607320884]],
    ['token'=>str_repeat('b',32),'source_type'=>'google_maps','source_record_id'=>'google-xtracta','linked_match'=>true,'has_enriched_logo'=>true,'logo_hash'=>'google-image','looked_up_at'=>'2026-11-06 10:00:00','fields'=>['name'=>'Xtracta','street_address'=>"Level 5/45 O'Rorke Road",'suburb'=>'Penrose','city'=>'Auckland','country_code'=>'NZ','postcode'=>'1061','phone'=>'09 222 2222','email'=>'hello@xtracta.com','website_url'=>'https://xtracta.com/','description'=>str_repeat('Xtracta provides AI-powered data extraction and OCR software to automate document processing, including invoices, contracts, and forms. Businesses can extract structured data accurately and integrate it into their existing workflows. ',4),'industry_name'=>'Software company','additional_industries'=>'["Software","Document processing"]','opening_hours'=>'{"Monday":"9:00–17:00","Tuesday":"9:00–17:00"}','latitude'=>-36.915738,'longitude'=>174.816073]],
    ['token'=>str_repeat('c',32),'source_type'=>'openstreetmap','source_record_id'=>'node/123','has_enriched_logo'=>false,'looked_up_at'=>'2026-11-06 10:00:00','fields'=>['name'=>'Xtracta','street_address'=>"45 O'Rorke Road",'city'=>'Auckland','phone'=>'09 333 3333','website_url'=>'https://xtracta.com/']],
];
foreach ($matches as &$match) {
    $match['differences']=[];
    foreach ($match['fields'] as $key=>$value) if (!in_array($key,['latitude','longitude'],true) && $value!==($business[$key] ?? null)) $match['differences'][$key]=['current_value'=>$business[$key]??null,'source_value'=>$value,'kind'=>empty($business[$key])?'fill':'replace'];
    if (isset($match['fields']['latitude'])) $match['differences']['geocode']=['kind'=>'replace'];
    if ($match['has_enriched_logo']) $match['differences']['logo_path']=['kind'=>'fill'];
} unset($match);
$mode=($argv[1]??'rescan')==='add'?'add':'rescan';
$fixture='const qaBusiness='.json_encode($business).';const qaMatches='.json_encode($matches).';const qaMode='.json_encode($mode).';';
$fixture.= <<<'JS'
const qaErrors=[];window.addEventListener('error',e=>qaErrors.push(e.message));window.addEventListener('unhandledrejection',e=>qaErrors.push(String(e.reason)));
window.fetch=async(url,options)=>{const body=options?.body?JSON.parse(options.body):null;let data;
if(body?.action==='lookup')data={matches:qaMatches,warnings:[]};else if(body?.action==='rescan')data={business:qaBusiness,matches:qaMatches,warnings:[]};else if(String(url).includes('/notes'))data={notes:[]};else if(String(url).includes('?id='))data={business:qaBusiness};else data={businesses:[qaBusiness],total:1,page:1};return {ok:true,json:async()=>({success:true,...data})};};
window.addEventListener('DOMContentLoaded',async()=>{
 const wait=ms=>new Promise(r=>setTimeout(r,ms));await wait(70);
 if(qaMode==='add'){document.getElementById('mb-add').click();document.querySelector('[name=name]').value='Xtracta';document.querySelector('[name=street_address]').value="45 O'Rorke Road";await document.getElementById('mb-lookup').onclick();}
 else{document.querySelector('#mb-table tbody button').click();await wait(70);[...document.querySelectorAll('#mb-detail-dialog button')].find(n=>n.textContent==='Rescan directories').click();}
 await wait(150);const dialog=document.querySelector('dialog[open]'),matrix=dialog.querySelector('.mb-comparison');matrix.scrollIntoView({block:'start'});await wait(80);
 const rect=dialog.getBoundingClientRect(),viewport=matrix.querySelector('.mb-comparison-viewport'),saved=matrix.querySelector('tbody th'),radio=matrix.querySelector('input[type=radio]');
 const report={mode:qaMode,width:innerWidth,height:innerHeight,pageOverflow:document.documentElement.scrollWidth>innerWidth+1,dialogInside:rect.left>=0&&rect.right<=innerWidth+1,closeVisible:dialog.querySelector('.mb-close').getBoundingClientRect().right<=innerWidth,managedWidth:saved.getBoundingClientRect().width,radioWidth:radio.getBoundingClientRect().width,columns:matrix.querySelector('thead tr').children.length,stickyManaged:getComputedStyle(saved).position,conflictNotice:matrix.querySelector('.mb-comparison-notice').textContent,actionBlocked:qaMode==='add'?document.getElementById('mb-save').disabled:[...dialog.querySelectorAll('button')].find(n=>n.textContent==='Apply selected changes').disabled,localScroll:viewport.scrollWidth>viewport.clientWidth,errors:qaErrors};
 const output=document.createElement('pre');output.id='qa-report';output.hidden=true;output.textContent=JSON.stringify(report);document.body.append(output);document.body.dataset.qaReady='true';
});
JS;
ob_start();include BASE_PATH.'/app/views/layouts/main.php';$html=ob_get_clean();
$html=str_replace('<head>','<head><script>'.$fixture.'</script>',$html);
$html=preg_replace('/const logoEndpoint = .*?;/', 'const logoEndpoint = '.json_encode($base_url.'public/images/companies_office-logo-2026.png').';',$html);
echo $html;
