<?php
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
try {
    if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');throw new InvalidArgumentException('POST required.');}
    if(($_SERVER['HTTP_SEC_FETCH_SITE']??'')==='cross-site'){http_response_code(403);throw new InvalidArgumentException('Same-origin request required.');}
    $input=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);if(!is_array($input))throw new InvalidArgumentException('Invalid download request.');
    $config=require __DIR__.'/../../../config/bootstrap.php';require_once __DIR__.'/../../models/WebsiteDownloader.php';
    $c=$config['database'];$db=new mysqli($c['host'],$c['user'],$c['pass'],$c['db'],$c['port']);$db->set_charset('utf8mb4');
    $queue=new WebsiteDownloadQueue($db,$config);
    if(empty($input['id'])){$batch=$queue->batch($input);if(!$batch){echo json_encode(['success'=>true,'complete'=>true]);exit;}$input['id']=$batch[0]['id'];}
    $downloader=new WebsiteDownloader($db,$queue,$config['website_download']['download_path']??null);
    echo json_encode(['success'=>true,'complete'=>false]+$downloader->download($input),JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
} catch(Throwable $e) {
    if(http_response_code()<400)http_response_code($e instanceof InvalidArgumentException||$e instanceof JsonException?400:500);
    error_log('Website download: '.$e->getMessage());echo json_encode(['success'=>false,'error'=>$e instanceof InvalidArgumentException?$e->getMessage():'Could not download this website. Check the database schema and storage permissions.']);
} finally { if(isset($db)&&$db instanceof mysqli)$db->close(); }
