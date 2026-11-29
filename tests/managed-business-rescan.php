<?php
// Run with mbstring enabled: php tests/managed-business-rescan.php
require_once __DIR__.'/../app/models/ManagedBusiness.php';
require_once __DIR__.'/../app/models/ManagedBusinessRescan.php';
if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC',1);
function verifyRescan($value,$message) { if (!$value) throw new RuntimeException($message); }
function rejectRescan($fn,$code=null) {
    try { $fn(); } catch (InvalidArgumentException $e) { if ($code!==null) verifyRescan(http_response_code()===$code,'Expected HTTP '.$code); http_response_code(200);return; }
    throw new RuntimeException('Expected rescan rejection');
}
class RescanRows {
    private $rows;
    public function __construct($rows=[]) { $this->rows=$rows; }
    public function fetch_assoc() { return $this->rows[0] ?? null; }
    public function fetch_all($mode) { return $this->rows; }
    public function get_result() { return $this; }
}
class RescanConnection {
    public $business;public $sources=[];public $runs=[];public $history=[];public $states=[];public $insert_id=20;private $before;
    public function begin_transaction() { $this->before=[$this->business,$this->sources,$this->runs,$this->history,$this->states,$this->insert_id]; }
    public function commit() { $this->before=null; }
    public function rollback() { [$this->business,$this->sources,$this->runs,$this->history,$this->states,$this->insert_id]=$this->before; }
}
class RescanModel {
    public $db;public $matches=[];public $logos=[];public $linked=[];public $failHistory=false;public $queries=[];
    public function __construct() {
        $this->db=new RescanConnection();
        $this->db->business=['id'=>'1','name'=>'Example','street_address'=>'1 Queen Street','legal_name'=>null,'phone'=>null,'description'=>'Manual description','latitude'=>null,'longitude'=>null,'logo_path'=>'logos/original.png','logo_url'=>null,'additional_industries'=>null,'opening_hours'=>'{"Tue":"closed","Mon":"9-5"}','notes'=>'Keep these notes','archived_at'=>null,'deleted_at'=>null];
        $this->db->sources[20]=['id'=>20,'source_type'=>'google_maps','source_record_id'=>'google-id'];
    }
    public function lookup($name,$address,$config,$linked=[]) { $this->linked=$linked;return ['matches'=>$this->matches,'warnings'=>[]]; }
    public function enrichedLogo($candidate) { return $this->logos[$candidate['source_record_id']]; }
    public function query($sql,$params=[]) {
        verifyRescan(substr_count($sql,'?')===count($params),'SQL parameter count: '.$sql);$this->queries[]=$sql;
        if (strpos($sql,'SELECT *,ST_Y')===0) return new RescanRows($params[0]==='1' && $this->db->business['deleted_at']===null ? [$this->db->business] : []);
        if (strpos($sql,'SELECT source_type,source_record_id')===0) return new RescanRows(array_values($this->db->sources));
        if (strpos($sql,'SELECT id FROM managed_business_sources')===0) return new RescanRows(array_values(array_map(function($s){return ['id'=>$s['id']];},array_filter($this->db->sources,function($s) use ($params){return $s['source_type']===$params[1] && $s['source_record_id']===$params[2];}))));
        if (strpos($sql,'UPDATE managed_business_sources')===0) return new RescanRows();
        if (strpos($sql,'INSERT INTO managed_business_sources')===0) { $id=++$this->db->insert_id;$this->db->sources[$id]=['id'=>$id,'source_type'=>$params[1],'source_record_id'=>$params[2]]; }
        elseif (strpos($sql,'INSERT INTO managed_business_enrichment_runs')===0) { $id=++$this->db->insert_id;$this->db->runs[$id]=$params; }
        elseif (strpos($sql,'INSERT INTO managed_business_field_state')===0) $this->db->states[$params[1]]=$params;
        elseif (strpos($sql,'INSERT INTO managed_business_field_history')===0) { if ($this->failHistory) throw new RuntimeException('Test history failure');$this->db->history[]=$params; }
        elseif (strpos($sql,'UPDATE managed_businesses SET')===0) {
            preg_match_all('/`([a-z_]+)`=\?|geocode=POINT\(\?,\?\)/',$sql,$assignments,PREG_SET_ORDER);$index=0;
            foreach ($assignments as $assignment) {
                if (strpos($assignment[0],'geocode=')===0) { $this->db->business['longitude']=$params[$index++];$this->db->business['latitude']=$params[$index++]; }
                else $this->db->business[$assignment[1]]=$params[$index++];
            }
        } else throw new RuntimeException('Unexpected SQL: '.$sql);
        return new RescanRows();
    }
}
function rescanCandidates($scan) {
    $c=[];foreach ($scan['matches'] as $index=>$candidate) $c['token-'.$index]=$candidate+['expires'=>time()+300];return $c;
}
$root=sys_get_temp_dir().'/managed-rescan-'.ManagedBusinessStorage::uuid();mkdir($root.'/logos',0750,true);
$storage=new ManagedBusinessStorage($root);
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jB6kAAAAASUVORK5CYII=');
file_put_contents($root.'/logos/original.png',$png);
try {
    $model=new RescanModel();$model->logos['google-id']=$png.'first';
    $model->matches=[['source_type'=>'google_maps','source_record_id'=>'google-id','linked_match'=>true,'has_enriched_logo'=>true,'looked_up_at'=>'2026-11-06 01:00:00','fields'=>['name'=>'Example','street_address'=>'1 Queen Street','phone'=>'123','description'=>'Enriched description','latitude'=>'-36.8','longitude'=>'174.7','additional_industries'=>'["Software"]','opening_hours'=>'{"Mon":"9-5","Tue":"closed"}']],['source_type'=>'companies_office','source_record_id'=>'99','linked_match'=>false,'has_enriched_logo'=>false,'looked_up_at'=>'2026-11-06 01:00:00','fields'=>['name'=>'Example','legal_name'=>'Example Limited']]];
    $rescan=new ManagedBusinessRescan($model,$storage);$scan=$rescan->scan('1',[]);$candidates=rescanCandidates($scan);
    verifyRescan(count($model->linked)===1 && $model->linked[0]['source_record_id']==='google-id','Linked source IDs must be passed to directory lookups');
    $diff=$scan['matches'][0]['differences'];
    verifyRescan($diff['phone']['kind']==='fill' && $diff['description']['kind']==='replace','Missing and changed fields must be distinguished');
    verifyRescan(isset($diff['logo_path'],$diff['geocode'],$diff['additional_industries']) && !isset($diff['name'],$diff['opening_hours']),'Logo hashes, paired coordinates and JSON comparisons must be supported');
    $selections=['phone'=>'token-0','description'=>'token-0','logo_path'=>'token-0','geocode'=>'token-0','additional_industries'=>'token-0','legal_name'=>'token-1'];
    $changed=$rescan->apply('1',$selections,$candidates);
    verifyRescan(count($changed)===6 && count($model->db->history)===6 && count($model->db->states)===6,'Every changed field needs history and current provenance');
    verifyRescan(count($model->db->runs)===2 && count($model->db->sources)===2,'Reuse existing links and save one enrichment run per selected source');
    verifyRescan($model->db->business['notes']==='Keep these notes' && $model->db->business['opening_hours']==='{"Tue":"closed","Mon":"9-5"}','Unselected values and notes must stay unchanged');
    verifyRescan($model->db->business['latitude']===-36.8 && $model->db->business['longitude']===174.7,'Coordinates must retain longitude/latitude ordering');
    $logoPath=$model->db->business['logo_path'];verifyRescan(file_get_contents($storage->path($logoPath))===$png.'first' && is_file($root.'/logos/original.png'),'New logos must be complete copies, retaining old images for history');
    $history=array_values(array_filter($model->db->history,function($h){return $h[1]==='description';}))[0];
    verifyRescan(json_decode($history[2],true)==='Manual description' && json_decode($history[3],true)==='Enriched description','History needs the old and new field values');
    verifyRescan($rescan->apply('1',$selections,$candidates)===[] && count($model->db->history)===6,'Repeated applications must not duplicate history');
    verifyRescan(!isset($rescan->scan('1',[])['matches'][0]['differences']['logo_path']),'Identical logo bytes must not be reported as a new logo');
    $model->matches[0]['fields']['phone']='456';$model->matches[0]['fields']['description']='Next enrichment';$model->logos['google-id']=$png.'second';
    $fresh=rescanCandidates($rescan->scan('1',[]));$model->db->business['phone']='Changed in another session';
    rejectRescan(function() use ($rescan,$fresh){$rescan->apply('1',['description'=>'token-0','phone'=>'token-0'],$fresh);},409);
    verifyRescan($model->db->business['description']==='Enriched description' && count($model->db->history)===6,'A stale field must reject the whole apply operation');
    $expired=$fresh;$expired['token-0']['expires']=time()-1;
    rejectRescan(function() use ($rescan,$expired){$rescan->apply('1',['description'=>'token-0'],$expired);});
    $wrong=$fresh;$wrong['token-0']['business_id']='2';
    rejectRescan(function() use ($rescan,$wrong){$rescan->apply('1',['description'=>'token-0'],$wrong);});
    rejectRescan(function() use ($rescan,$fresh){$rescan->apply('1',['notes'=>'token-0'],$fresh);});
    $model->logos['google-id']=$png.'third';
    rejectRescan(function() use ($rescan,$fresh){$rescan->apply('1',['logo_path'=>'token-0'],$fresh);},409);
    $model->logos['google-id']=$png.'second';$model->failHistory=true;$fileCount=count(glob($root.'/logos/*'));
    try { $rescan->apply('1',['description'=>'token-0','logo_path'=>'token-0'],$fresh);throw new LogicException('Expected history failure'); }
    catch (RuntimeException $e) { verifyRescan(!($e instanceof LogicException),'History failure must propagate'); }
    verifyRescan(count(glob($root.'/logos/*'))===$fileCount && $model->db->business['logo_path']===$logoPath && count($model->db->history)===6,'Failed persistence must roll back fields/history and clean only the new logo');
    $model->db->business['deleted_at']='2026-11-06 02:00:00';
    rejectRescan(function() use ($rescan,$fresh){$rescan->apply('1',['description'=>'token-0'],$fresh);},404);
} finally { foreach (glob($root.'/logos/*') as $file) $storage->delete('logos/'.basename($file));rmdir($root.'/logos');rmdir($root); }

// Verify the real lookup method fetches linked IDs even when name searches miss them.
class LinkedLookupModel extends ManagedBusiness {
    public $seen=[];
    public function __construct() {}
    public function query($sql,$params=[]) {
        $this->seen[]=[$sql,$params];
        if (strpos($sql,'LIKE ?')!==false) return new RescanRows();
        return new RescanRows([['source_record_id'=>$params[0],'has_enriched_logo'=>0,'name'=>'Renamed directory business','street_address'=>'1 Queen Street']]);
    }
}
$lookup=new LinkedLookupModel();
$result=$lookup->lookup('Old name','1 Queen Street',['osm'=>['host'=>'127.0.0.1','port'=>1,'db'=>'test','user'=>'test','pass'=>'test']],[['source_type'=>'companies_office','source_record_id'=>'99'],['source_type'=>'google_maps','source_record_id'=>'google-id']]);
verifyRescan(count($result['matches'])===2 && $result['matches'][0]['linked_match'] && $result['matches'][1]['linked_match'],'Exact linked lookups must survive directory name changes');
class LinkedOsmDatabase {
    public $calls=[];
    public function prepare($sql) { return new LinkedOsmStatement($this,$sql); }
}
class LinkedOsmStatement {
    private $owner;private $sql;private $rows=[];
    public function __construct($owner,$sql) { $this->owner=$owner;$this->sql=$sql; }
    public function execute($params) {
        $this->owner->calls[]=[$this->sql,$params];
        if (isset($params['record']) && ((strpos($this->sql,"ELSE 'node/'")!==false && $params['record']==='node/7') || (strpos($this->sql,"ELSE 'way/'")!==false && $params['record']==='way/8'))) $this->rows=[['source_record_id'=>$params['record'],'name'=>'Renamed OSM business']];
    }
    public function fetchAll($mode) { return $this->rows; }
}
$reflection=new ReflectionClass('Osm');$osm=$reflection->newInstanceWithoutConstructor();$pdo=new LinkedOsmDatabase();
$property=$reflection->getProperty('pdo');$property->setAccessible(true);$property->setValue($osm,$pdo);
$osmRows=$osm->searchManagedBusinesses('Old OSM name',['node/7','way/8']);
verifyRescan(count($osmRows)===2 && $osmRows[0]['source_record_id']==='node/7' && $osmRows[1]['source_record_id']==='way/8','OSM must fetch exact linked node/way records independently of names');
echo "PASS: linked directory rescans, empty/different fields, descriptions, JSON, logo hashes/copies, selected updates, paired coordinates, source provenance/history, idempotency, stale/expired selection protection, and file rollback.\n";
