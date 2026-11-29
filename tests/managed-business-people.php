<?php
require_once __DIR__.'/../app/models/ManagedBusinessPeople.php';
if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC',1);
function peopleCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
class PeopleRows {
    public function __construct(private $value){}
    public function get_result(){return $this;}
    public function fetch_assoc(){return $this->value;}
    public function fetch_all($mode){return $this->value;}
}
class PeopleDb {
    public $insert_id=8,$committed=false,$rolledBack=false;
    public function begin_transaction(){$this->committed=$this->rolledBack=false;}
    public function commit(){$this->committed=true;}
    public function rollback(){$this->rolledBack=true;}
}
class PeopleModel {
    public $db,$queries=[],$missing=false,$wrongBusiness=false,$fail=false;
    public function __construct(){$this->db=new PeopleDb();}
    public function query($sql,$params=[]){
        peopleCheck(substr_count($sql,'?')===count($params),'All SQL values must be bound');$this->queries[]=[$sql,$params];
        if(str_starts_with($sql,'SELECT id FROM managed_businesses')){
            peopleCheck(str_contains($sql,'archived_at IS NULL AND deleted_at IS NULL FOR UPDATE'),'Only active businesses, locked against deletion');
            return new PeopleRows($this->missing?null:['id'=>'1']);
        }
        if(str_starts_with($sql,'SELECT revision')){
            peopleCheck(str_contains($sql,'id=? AND managed_business_id=? FOR UPDATE') && $params===['8','1'],'Contact ownership and row lock');
            return new PeopleRows($this->wrongBusiness?null:['revision'=>'2']);
        }
        if(str_starts_with($sql,'SELECT *'))return new PeopleRows([['id'=>'8','first_name'=>'Alex']]);
        if($this->fail)throw new RuntimeException('Simulated database failure');
        return new PeopleRows(null);
    }
}
function peopleRejects($fn,$code=400){http_response_code(400);try{$fn();}catch(InvalidArgumentException $e){peopleCheck(http_response_code()===$code,'Error status');return;}throw new RuntimeException('Expected rejection');}
$m=new PeopleModel();$p=new ManagedBusinessPeople($m);
peopleCheck(count($p->load('1'))===1 && $m->db->committed,'List attached contacts');
$contact=['first_name'=>' Alex ','last_name'=>'Example','position'=>'Manager','email'=>'alex@example.com','phone'=>'+64 9 123 4567','is_key_contact'=>true];
peopleCheck($p->save('1',null,$contact)==='8','Create contact');
$insert=end($m->queries);peopleCheck($insert[1]===['1','Alex','Example','Manager','+64 9 123 4567','alex@example.com',null,1],'Normalize names and persist all contact fields and key flag');
$p->save('1','8',$contact+['revision'=>2]);peopleCheck($m->db->committed && str_contains(end($m->queries)[0],'revision=revision+1'),'Update with revision increment');
$p->delete('1','8',2);peopleCheck(end($m->queries)[1]===['8','1'] && $m->db->committed,'Delete scoped to business');
peopleRejects(fn()=>$p->save('1',null,['first_name'=>'']));
peopleRejects(fn()=>$p->save('1',null,['first_name'=>'Alex','email'=>'invalid']));
peopleRejects(fn()=>$p->save('1',null,['first_name'=>['bad']]));
peopleRejects(fn()=>$p->save('1',null,['first_name'=>str_repeat('x',101)]));
peopleRejects(fn()=>$p->save('1',null,['first_name'=>'Alex','is_key_contact'=>'yes']));
peopleRejects(fn()=>$p->save('1','8',$contact+['revision'=>1]),409);peopleCheck($m->db->rolledBack,'Stale edit rolls back');
peopleRejects(fn()=>$p->delete('1','8',1),409);
$m->wrongBusiness=true;peopleRejects(fn()=>$p->delete('1','8',2),404);peopleRejects(fn()=>$p->save('1','8',$contact+['revision'=>2]),404);
$m->wrongBusiness=false;$m->missing=true;peopleRejects(fn()=>$p->load('1'),404);peopleRejects(fn()=>$p->save('1',null,$contact),404);
$m->missing=false;$m->fail=true;try{$p->save('1',null,$contact);throw new LogicException('Expected failure');}catch(RuntimeException $e){peopleCheck(!($e instanceof LogicException)&&$m->db->rolledBack,'Database failure rolls back');}
echo "PASS: managed contact CRUD, business ownership, active business checks, validation, concurrent edit protection, and rollback.\n";
