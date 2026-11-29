<?php
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');
try{
    require_once __DIR__.'/../../models/WebsiteEnrichment.php';
    $config=require __DIR__.'/../../../config/bootstrap.php';$c=$config['database'];
    $mysqli=new mysqli($c['host'],$c['user'],$c['pass'],$c['db'],$c['port']);$mysqli->set_charset('utf8mb4');
    $model=new WebsiteEnrichment($mysqli,$config);
    $result=($_GET['mode']??'')==='timeline'?['timeline'=>$model->timeline()]:$model->stats($_GET);
    echo json_encode(['success'=>true]+$result,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
}catch(Throwable $e){http_response_code($e instanceof InvalidArgumentException?400:500);error_log($e->getMessage());echo json_encode(['success'=>false,'error'=>$e instanceof InvalidArgumentException?$e->getMessage():'Could not load enrichment statistics. Check the database schema.']);}
finally{if(isset($mysqli)&&$mysqli instanceof mysqli)$mysqli->close();}