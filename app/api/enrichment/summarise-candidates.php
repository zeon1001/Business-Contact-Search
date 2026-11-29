<?php
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');
try{
    require_once __DIR__.'/../../models/WebsiteEnrichment.php';
    require_once __DIR__.'/../../models/ManagedBusinessStorage.php';
    $config=require __DIR__.'/../../../config/bootstrap.php';$c=$config['database'];
    $mysqli=new mysqli($c['host'],$c['user'],$c['pass'],$c['db'],$c['port']);$mysqli->set_charset('utf8mb4');
    $input=$_GET;$input['type']=WebsiteEnrichment::type($input['type']??'Companies Office');
    unset($input['run_id'],$input['run_started_at']); // Start and Resume include failures from previous runs.
    $model=new WebsiteEnrichment($mysqli,$config);
    $count=$model->count($input);
    $started=$model->rows('SELECT UTC_TIMESTAMP(6) started')[0]['started'];
    echo json_encode(['success'=>true,'candidate_count'=>$count,'run_id'=>ManagedBusinessStorage::uuid(),'run_started_at'=>$started],JSON_THROW_ON_ERROR);
}catch(Throwable $e){http_response_code($e instanceof InvalidArgumentException?400:500);error_log($e->getMessage());echo json_encode(['success'=>false,'error'=>$e instanceof InvalidArgumentException?$e->getMessage():'Could not count enrichment candidates. Check the database schema.']);}
finally{if(isset($mysqli)&&$mysqli instanceof mysqli)$mysqli->close();}
