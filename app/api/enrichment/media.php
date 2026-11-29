<?php
header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');
try {
    require_once __DIR__.'/../../models/WebsiteDownloadQueue.php';require_once __DIR__.'/../../models/WebsiteMedia.php';
    $type=WebsiteDownloadQueue::type($_GET['type']??'Companies Office');$id=$_GET['id']??'';$kind=$_GET['kind']??'favicon';
    if(!is_string($id)||$id===''||strlen($id)>255||!in_array($kind,['favicon','image'],true))throw new InvalidArgumentException('Invalid website media request.');
    $config=require __DIR__.'/../../../config/bootstrap.php';$c=$config['database'];$db=new mysqli($c['host'],$c['user'],$c['pass'],$c['db'],$c['port']);
    $queue=new WebsiteDownloadQueue($db);$column=$type==='Google Maps'?'GoogleMapsEntitiesId':'NZBN';
    $where=$kind==='favicon'?' AND Favicon IS NOT NULL AND OCTET_LENGTH(Favicon)>0':' AND BusinessImages IS NOT NULL AND BusinessImages <> \'[]\'';
    $params=[$id,$type];
    if(isset($_GET['filename'])){
        if(!is_string($_GET['filename'])||!preg_match('/^[a-zA-Z0-9._-]+\.html?$/D',$_GET['filename']))throw new InvalidArgumentException('Invalid archive filename.');
        $where=' AND Filename=? AND DownloadTimestamp <=> ?';$params[]=$_GET['filename'];$params[]=($_GET['download_timestamp']??'')===''?null:WebsiteDownloadQueue::date($_GET['download_timestamp']);
    }
    $row=$queue->rows("SELECT Favicon,BusinessImages FROM WebsiteDownload WHERE $column=? AND Type=? AND Filename NOT IN ('','N/A','PENDING')$where ORDER BY DownloadTimestamp DESC,Filename DESC LIMIT 1",$params)[0]??null;
    if(!$row)throw new InvalidArgumentException('Website media not found.');
    if($kind==='favicon'){$bytes=$row['Favicon'];$info=is_string($bytes)?WebsiteMedia::info($bytes,true):null;}
    else{
        $index=filter_var($_GET['index']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>20]]);$images=json_decode($row['BusinessImages']??'[]',true,512,JSON_THROW_ON_ERROR);
        if($index===false||!isset($images[$index]['path']))throw new InvalidArgumentException('Website image not found.');
        $path=(new WebsiteMedia())->path($images[$index]['path']);if(!is_file($path))throw new InvalidArgumentException('Website image not found.');
        $bytes=file_get_contents($path);$info=WebsiteMedia::info($bytes);
    }
    if(!$info)throw new InvalidArgumentException('Website image unavailable.');
    header('Content-Type: '.$info['mime']);header('Content-Length: '.strlen($bytes));echo $bytes;
}catch(Throwable $e){http_response_code($e instanceof InvalidArgumentException?404:500);header('Content-Type: text/plain; charset=UTF-8');echo 'Website media unavailable';if(!($e instanceof InvalidArgumentException))error_log($e->getMessage());}
finally{if(isset($db)&&$db instanceof mysqli)$db->close();}
