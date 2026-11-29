<?php
require_once __DIR__.'/../app/models/ManagedBusiness.php';
function checkEdit($ok,$message) { if (!$ok) throw new RuntimeException($message); }
class EditRows {
    public function __construct(private $row) {}
    public function get_result() { return $this; }
    public function fetch_assoc() { return $this->row; }
}
class EditConnection {
    public $queries=[]; public $committed=false; public $rolledBack=false;
    public function begin_transaction() { $this->queries=[]; $this->committed=$this->rolledBack=false; }
    public function commit() { $this->committed=true; }
    public function rollback() { $this->queries=[]; $this->rolledBack=true; }
}
class EditModel extends ManagedBusiness {
    public $business=['id'=>'1','name'=>'Example','street_address'=>'1 Queen Street','phone'=>'123','latitude'=>'-36.8','longitude'=>'174.7','logo_path'=>'logos/old.png','logo_url'=>null];
    public $failHistory=false;
    public function __construct() { $this->db=new EditConnection(); }
    public function query($sql,$params=[]) {
        checkEdit(substr_count($sql,'?')===count($params),'SQL parameter count');
        if (str_starts_with($sql,'SELECT')) { checkEdit(str_contains($sql,'FOR UPDATE') && str_contains($sql,'deleted_at IS NULL'),'Lock active business');return new EditRows($this->business); }
        if ($this->failHistory && str_contains($sql,'INSERT INTO managed_business_field_history')) throw new RuntimeException('History failure');
        $this->db->queries[]=[$sql,$params];return new EditRows(null);
    }
}
function rejectsEdit($fn,$code=null) {
    http_response_code(200);
    try { $fn(); } catch (InvalidArgumentException $e) { if ($code!==null) checkEdit(http_response_code()===$code,'Response status');return; }
    throw new RuntimeException('Expected invalid edit');
}
$m=new EditModel();
$changed=$m->update('1',['name'=>'Renamed','phone'=>'','email'=>'hello@example.com'],['name'=>'Example','phone'=>'123','email'=>null]);
checkEdit($changed===['name','phone','email'] && $m->db->committed,'Save all edits atomically');
$history=array_values(array_filter($m->db->queries,fn($q)=>str_contains($q[0],'INSERT INTO managed_business_field_history')));
checkEdit(count($history)===3,'One history record per changed field');
checkEdit(json_decode($history[0][1][2],true)==='Example' && json_decode($history[0][1][3],true)==='Renamed','Old and new values');
checkEdit($history[1][1][4]==='cleared' && $history[1][1][3]==='null','Clearing recorded');
$states=array_filter($m->db->queries,fn($q)=>str_contains($q[0],"origin='manual',source_link_id=NULL,enrichment_run_id=NULL,refresh_policy='manual_only'"));
checkEdit(count($states)===3,'Edited values become manual');
checkEdit($m->update('1',['phone'=>'123'],['phone'=>'123'])===[] && !$m->db->queries,'No-op has no history');
$m->update('1',['latitude'=>'','longitude'=>''],['latitude'=>'-36.8','longitude'=>'174.7']);
$history=array_values(array_filter($m->db->queries,fn($q)=>str_contains($q[0],'INSERT INTO managed_business_field_history')));
checkEdit(count($history)===1 && $history[0][1][1]==='geocode' && $history[0][1][4]==='cleared','Paired coordinates can be cleared');
$m->update('1',['opening_hours'=>'{"Mon":"9-5"}'],['opening_hours'=>null]);
$history=array_values(array_filter($m->db->queries,fn($q)=>str_contains($q[0],'INSERT INTO managed_business_field_history')));
checkEdit(json_decode($history[0][1][3],true)===['Mon'=>'9-5'],'JSON stored as structured history');
$m->update('1',['logo_url'=>'example.com/logo.png'],['logo_url'=>null,'logo_path'=>'logos/old.png']);
checkEdit(count(array_filter($m->db->queries,fn($q)=>str_contains($q[0],'INSERT INTO managed_business_field_history')))===2,'URL replacement clears downloaded override with history');
rejectsEdit(fn()=>$m->update('1',['phone'=>'456'],['phone'=>'stale']),409);
checkEdit($m->db->rolledBack && !$m->db->queries,'Conflict rolls back');
rejectsEdit(fn()=>$m->update('1',['name'=>''],['name'=>'Example']));
rejectsEdit(fn()=>$m->update('1',['email'=>'bad'],['email'=>null]));
rejectsEdit(fn()=>$m->update('1',['latitude'=>'91','longitude'=>'174'],['latitude'=>'-36.8','longitude'=>'174.7']));
rejectsEdit(fn()=>$m->update('1',['latitude'=>'1'],['latitude'=>'-36.8']));
rejectsEdit(fn()=>$m->update('1',['opening_hours'=>'bad json'],['opening_hours'=>null]));
rejectsEdit(fn()=>$m->update('1',['id'=>'2'],['id'=>'1']));
$m->business['website_url']='No Website';
$changed=$m->update('1',['phone'=>'456'],['phone'=>'123']);
checkEdit(in_array('website_url',$changed,true),'Saving legacy business clears website placeholder');
$m->business['website_url']='https://example.com';
$changed=$m->update('1',['website_url'=>' nO wEbSiTe '],['website_url'=>'https://example.com']);
$history=array_values(array_filter($m->db->queries,fn($q)=>str_contains($q[0],'INSERT INTO managed_business_field_history')));
checkEdit($history[0][1][3]==='null' && $history[0][1][4]==='cleared','Placeholder input saves as cleared website with history');
$m->failHistory=true;
try { $m->update('1',['phone'=>'456'],['phone'=>'123']); throw new LogicException('Expected failure'); }
catch (RuntimeException $e) { checkEdit(!($e instanceof LogicException) && $m->db->rolledBack && !$m->db->queries,'History failure rolls back'); }
$m->business=null;rejectsEdit(fn()=>$m->update('1',['phone'=>'456'],['phone'=>'123']),404);
echo "Managed business edit checks passed\n";
