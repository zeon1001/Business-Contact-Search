<?php
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
try {
    $config=require __DIR__.'/../../../config/bootstrap.php';
    require_once __DIR__.'/../../models/WebsiteDownloadQueue.php';
    $c=$config['database'];$db=new mysqli($c['host'],$c['user'],$c['pass'],$c['db'],$c['port']);$db->set_charset('utf8mb4');
    $queue=new WebsiteDownloadQueue($db,$config);$mode=$_GET['mode']??'count';
    if($mode==='timeline')$result=['timeline'=>$queue->timeline($_GET)];
    elseif($mode==='batch')$result=['candidates'=>$queue->batch($_GET)];
    elseif($mode==='count')$result=['candidate_count'=>$queue->count($_GET)];
    else throw new InvalidArgumentException('Invalid candidate request.');
    // Use the same clock as LastAttemptAt, including on separately hosted databases.
    $result['server_now']=$queue->rows('SELECT UTC_TIMESTAMP(6) server_now')[0]['server_now'];
    echo json_encode(['success'=>true]+$result,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
} catch(Throwable $e) {
    http_response_code($e instanceof InvalidArgumentException?400:500);error_log('Website candidates: '.$e->getMessage());
    echo json_encode(['success'=>false,'error'=>$e instanceof InvalidArgumentException?$e->getMessage():'Could not check website candidates. Check the current schema and database connection.']);
} finally { if(isset($db)&&$db instanceof mysqli)$db->close(); }
