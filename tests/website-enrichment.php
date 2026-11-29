<?php
require_once __DIR__.'/../app/models/WebsiteDownloader.php';
function check($ok,$message){if(!$ok)throw new RuntimeException($message);}
$html='<base href="https://example.org/company/"><link rel="shortcut icon" href="../brand.png"><meta property="og:image" content="photos/office.png"><script type="application/ld+json">{"image":{"contentUrl":"/team.png"},"logo":{"image":"/bad.png"}}</script><img src="/logo.png" width="500"><img src="/tiny.png" width="20"><img data-src="/room.png" alt="Office"><img srcset="/small.png 200w, /large.png 1200w" alt="Team">';
$found=WebsiteMedia::discover($html,'https://example.org/');
check($found['icons'][0]==='https://example.org/brand.png','relative favicon');
$urls=array_column($found['images'],'url');
foreach(['https://example.org/company/photos/office.png','https://example.org/team.png','https://example.org/room.png','https://example.org/large.png'] as $url)check(in_array($url,$urls,true),'missing candidate '.$url);
foreach(['/logo.png','/tiny.png','/bad.png'] as $bad)check(!in_array('https://example.org'.$bad,$urls,true),'unwanted image');
check(WebsiteMedia::resolve('https://example.org/a/b','../c#x')==='https://example.org/c','URL resolution');
foreach(['javascript:alert(1)','data:image/png;base64,xx','https://user:pass@example.org/a'] as $bad)check(WebsiteMedia::resolve('https://example.org/',$bad)===null,'unsafe URL');
foreach(['127.0.0.1','10.0.0.1','169.254.169.254','::1','::ffff:127.0.0.1'] as $ip)check(!WebsiteMedia::publicIp($ip),'private address');
check(WebsiteMedia::publicIp('8.8.8.8'),'public address');
$root=sys_get_temp_dir().'/website-media-test-'.bin2hex(random_bytes(8));
$image=imagecreatetruecolor(480,240);ob_start();imagepng($image);$png=ob_get_clean();
$media=new WebsiteMedia($root,function($url)use($png){return ['body'=>$png,'url'=>$url];});
try{
    $result=$media->collect($html,'https://example.org/');
    check($result['favicon_mime']==='image/png','favicon MIME');
    check(count($result['images'])===1,'duplicate image bytes deduplicated');
    $photo=$result['images'][0];check(preg_match('#data/website-media/[a-f0-9-]{36}\.png$#',$photo['path']),'GUID path');
    check(file_get_contents($media->path($photo['path']))===$png,'photo saved');
    check($photo['width']===480&&$photo['size_bytes']===strlen($png),'photo metadata');
    try{$media->path('data/website-media/../../secret');throw new LogicException('path accepted');}catch(RuntimeException $e){}
    $media->cleanup($result['images']);
    $badDb=new class {function prepare($sql){throw new RuntimeException('DB unavailable');}};
    try{$media->persist($badDb,'Google Maps','id','old.html',$html,'https://example.org/');throw new LogicException('persist accepted');}catch(RuntimeException $e){}
    check(glob($root.'/*')===[],'failed persistence removes new images');
}finally{foreach(glob($root.'/*')?:[] as $file)unlink($file);if(is_dir($root))rmdir($root);}
check(WebsiteDownloadQueue::date('2026-11-06T01:02:03.123Z')==='2026-11-06 01:02:03.123000','UTC cutoff');
try{WebsiteDownloadQueue::date('2026-02-30 00:00:00');throw new LogicException('invalid date accepted');}catch(InvalidArgumentException $e){}
class EnrichmentQueue extends WebsiteDownloadQueue {
    public $previous;public $queries=[];
    function __construct(){$this->previous=['records'=>1,'has_download'=>1,'latest_download'=>'2026-01-01 00:00:00','last_attempt'=>'2026-01-01 00:00:00','has_pending'=>0];}
    function rows($sql,$params=[]){$this->queries[]=[$sql,$params];if(str_contains($sql,'GET_LOCK'))return [['acquired'=>1]];if(str_contains($sql,'RELEASE_LOCK'))return [['released'=>1]];return [$this->previous];}
    function entity($type,$id){return ['id'=>$id,'website'=>'https://example.org','name'=>'Example','lat'=>null,'lng'=>null];}
}
class EnrichmentDb {
    public $queries=[];
    function prepare($sql){$this->queries[]=$sql;return new class {public $error='';function bind_param($types,&...$params){}function execute(){return true;}function close(){}};}
}
$queue=new EnrichmentQueue();$db=new EnrichmentDb();$calls=0;
$fetch=function()use(&$calls){$calls++;throw new RuntimeException('network failed');};
$downloader=new WebsiteDownloader($db,$queue,null,$fetch);
$input=['type'=>'Google Maps','id'=>'test','download_mode'=>'refresh','cutoff'=>'2026-01-01 00:00:00','refresh_started_at'=>'2026-11-06 00:00:00'];
$result=$downloader->download($input);
check($result['status']==='failed'&&$calls===1,'inclusive cutoff refresh attempts');
check(!str_contains(implode(' ',$db->queries),'Filename='),'failed refresh preserves archive');
check(!str_contains(implode(' ',$db->queries),'Summary='),'failed refresh preserves enrichment');
check(str_contains(end($queue->queries)[0],'RELEASE_LOCK'),'lock released on failure');
$queue->previous['last_attempt']='2026-11-06 00:00:00';
check($downloader->download($input)['status']==='skip'&&$calls===1,'same-run failure not retried');
$queue->previous['last_attempt']='2026-01-01 00:00:00';$queue->previous['latest_download']='2026-01-02 00:00:00';
check($downloader->download($input)['status']==='skip'&&$calls===1,'newer download not refreshed');
$queue->previous['latest_download']='2026-01-01 00:00:00';
$root=sys_get_temp_dir().'/website-download-test-'.bin2hex(random_bytes(8));
try{
    $downloader=new WebsiteDownloader($db,$queue,$root,fn()=>['body'=>'<html>Fresh</html>','url'=>'https://example.org/final']);
    $result=$downloader->download($input);check($result['status']==='success','successful refresh');
    check(file_get_contents($root.'/'.$result['filename'])==='<html>Fresh</html>','archive stored');
    check(str_starts_with(end($db->queries),'INSERT INTO WebsiteDownload'),'successful refresh stores a separate archive version');
    check(!str_contains(end($db->queries),'UPDATE'),'previous enrichment and timestamps are preserved');
}finally{foreach(glob($root.'/*')?:[] as $file)unlink($file);if(is_dir($root))rmdir($root);}
// Count and batch must use identical prepared predicates, including the run fence.
$capture=new class extends WebsiteDownloadQueue {
    public $sql=[];
    function __construct(){}
    function rows($sql,$params=[]){$this->sql[]=[$sql,$params];return [['n'=>3]];}
};
$capture->count($input);$capture->batch($input);
check($capture->sql[0][1]===$capture->sql[1][1],'count/batch bindings match');
check(str_contains($capture->sql[0][0],'latest_download<=?')&&str_contains($capture->sql[0][0],'last_attempt<?'),'refresh predicates');
check(str_contains($capture->sql[0][0],'GROUP BY GoogleMapsEntitiesId'),'unique business refresh count');
$timelineQueue=new class extends WebsiteDownloadQueue {
    function __construct(){}
    function rows($sql,$params=[]){
        if(str_contains($sql,' earliest,'))return [['earliest'=>'2026-01-01 00:00:00','latest'=>'2026-01-01 00:03:00','total'=>5,'undated'=>0]];
        $first=(int)floor(strtotime('2026-01-01 00:00:00 UTC')/60);
        return [['bucket_id'=>$first,'cutoff'=>'2026-01-01 00:00:00','n'=>2],['bucket_id'=>$first+3,'cutoff'=>'2026-01-01 00:03:00','n'=>3]];
    }
};
$timeline=$timelineQueue->timeline(['type'=>'Google Maps']);
check($timeline['scale']==='minute'&&count($timeline['buckets'])===4,'time scale preserves empty intervals');
check(array_column($timeline['buckets'],'count')===[2,0,0,3],'exact bucket counts');
echo "Website enrichment checks passed.\n";
