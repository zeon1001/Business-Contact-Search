<?php
require_once __DIR__.'/../app/models/ManagedBusiness.php';
if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC',1);
function membershipCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
function membershipRejects($fn,$status=400){http_response_code(400);try{$fn();}catch(InvalidArgumentException $e){membershipCheck(http_response_code()===$status,'Expected HTTP status');return;}throw new RuntimeException('Expected rejection');}
foreach (['2026-02-29','2026-13-01','2026-11-31','2026-1-01','0000-01-01','',[]] as $value) membershipRejects(fn()=>ManagedBusinessMemberships::dates(['starts_on'=>$value]));
membershipRejects(fn()=>ManagedBusinessMemberships::dates(['starts_on'=>'2026-11-16','ends_on'=>'2026-11-15']));
membershipRejects(fn()=>ManagedBusinessMemberships::dates(['starts_on'=>'2026-11-16','ends_on'=>'invalid']));
membershipCheck(ManagedBusinessMemberships::dates(['starts_on'=>'2024-02-29','ends_on'=>'2024-02-29'])===['starts_on'=>'2024-02-29','ends_on'=>'2024-02-29'],'Valid leap day and same-day membership');
membershipCheck(ManagedBusinessMemberships::dates(['starts_on'=>'2026-11-16'])['ends_on']===null,'Ongoing membership');
$day='2026-11-16';
foreach ([['2026-11-16','2026-11-16',true],['2026-11-01','2026-11-16',true],['2026-11-16',null,true],['2026-11-17',null,false],['2026-01-01','2026-11-15',false]] as [$start,$end,$current]) membershipCheck(ManagedBusinessMemberships::isCurrent(['starts_on'=>$start,'ends_on'=>$end],$day)===$current,'Inclusive dates and future/past boundaries');
membershipCheck(ManagedBusinessMemberships::today()===(new DateTimeImmutable('now',new DateTimeZone('Pacific/Auckland')))->format('Y-m-d'),'Use Auckland day independently of PHP default timezone');
class MembershipRows {
    public function __construct(private $value){}
    public function get_result(){return $this;}
    public function fetch_assoc(){return $this->value;}
    public function fetch_all($mode){return $this->value;}
}
class MembershipDb {
    public $insert_id=5,$committed=false,$rolledBack=false;
    public function begin_transaction(){$this->committed=$this->rolledBack=false;}
    public function commit(){$this->committed=true;}
    public function rollback(){$this->rolledBack=true;}
}
class MembershipModel extends ManagedBusiness {
    public $queries=[],$missing=false,$wrongBusiness=false,$fail=false;
    public function __construct(){$this->db=new MembershipDb();}
    public function query($sql,$params=[]){
        membershipCheck(substr_count($sql,'?')===count($params),'Bind all SQL values');$this->queries[]=[$sql,$params];
        if(str_starts_with($sql,'SELECT *, ST_Y')){
            $today=ManagedBusinessMemberships::today();
            membershipCheck(str_contains($sql,ManagedBusinessMemberships::currentExpression()) && $params===[$today,$today,'1'],'Business details calculate badge with bound dates');
            return new MembershipRows(['id'=>'1','is_member'=>1]);
        }
        if(str_starts_with($sql,'SELECT id FROM managed_businesses')){
            membershipCheck(str_contains($sql,'archived_at IS NULL AND deleted_at IS NULL FOR UPDATE'),'Lock active business');
            return new MembershipRows($this->missing?null:['id'=>'1']);
        }
        if(str_starts_with($sql,'SELECT revision')){
            membershipCheck(str_contains($sql,'id=? AND managed_business_id=? FOR UPDATE') && $params===['5','1'],'Scope existing period to business and lock it');
            return new MembershipRows($this->wrongBusiness?null:['revision'=>'2']);
        }
        if(str_starts_with($sql,'SELECT * FROM managed_business_memberships'))return new MembershipRows([['id'=>'5','starts_on'=>'2020-01-01','ends_on'=>null]]);
        if(str_starts_with($sql,'SELECT'))return new MembershipRows([]);
        if($this->fail)throw new RuntimeException('Simulated database failure');
        return new MembershipRows(null);
    }
}
$m=new MembershipModel();$service=new ManagedBusinessMemberships($m);
$loaded=$service->load('1');membershipCheck($loaded['is_member'] && $loaded['periods'][0]['is_current'] && $m->db->committed,'Load history and calculate current membership');
$period=['starts_on'=>'2026-11-16','ends_on'=>'2027-11-15'];
membershipCheck($service->save('1',null,$period)==='5','Create period');membershipCheck(end($m->queries)[1]===['1','2026-11-16','2027-11-15'],'Persist date-only values linked to business');
$service->save('1','5',$period+['revision'=>2]);membershipCheck(str_contains(end($m->queries)[0],'revision=revision+1') && $m->db->committed,'Update with revision increment');
$service->delete('1','5',2);membershipCheck(end($m->queries)[1]===['5','1'] && $m->db->committed,'Scoped delete');
membershipRejects(fn()=>$service->save('1','5',$period+['revision'=>1]),409);membershipCheck($m->db->rolledBack,'Stale update rolls back');
membershipRejects(fn()=>$service->delete('1','5',1),409);
$m->wrongBusiness=true;membershipRejects(fn()=>$service->delete('1','5',2),404);membershipRejects(fn()=>$service->save('1','5',$period+['revision'=>2]),404);
$m->wrongBusiness=false;$m->missing=true;membershipRejects(fn()=>$service->load('1'),404);membershipRejects(fn()=>$service->save('1',null,$period),404);
$m->missing=false;$m->fail=true;try{$service->save('1',null,$period);throw new LogicException('Expected failure');}catch(RuntimeException $e){membershipCheck(!($e instanceof LogicException)&&$m->db->rolledBack,'Rollback on database failure');}
$m->fail=false;membershipCheck($m->details('1')['is_member']===1,'Detail response includes membership status');
echo "PASS: membership dates, inclusive boundaries, Auckland timezone, CRUD, business ownership, active business checks, edit conflicts, rollback, and badge SQL.\n";
