<?php
require_once __DIR__.'/../app/models/ManagedBusinessContacts.php';
if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC',1);
function contactCheck($condition,$message) { if (!$condition) throw new RuntimeException($message); }
class ContactRows {
    private $rows;
    public function __construct($rows) { $this->rows=$rows; }
    public function get_result(){return $this;}
    public function fetch_all($mode){return $this->rows;}
}
class ContactModel {
    public $targets=[['Id'=>'10','DirectoryId'=>'account','DirectoryGeneralOrganizationId'=>'org','BusinessDirectoryListId'=>'2']];
    public $website='www.example.com';public $missing=false;
    public function details($id){return $this->missing?null:['website_url'=>$this->website];}
    public function query($sql,$params=[]){
        contactCheck(substr_count($sql,'?')===count($params),'All SQL values must be bound');
        if (strpos($sql,'SELECT DISTINCT d.Id')===0) {
            contactCheck(strpos($sql,"s.status='confirmed'")!==false && strpos($sql,'COALESCE(d.Deleted,0)=0')!==false,'Only confirmed sources and active directory entries');
            return new ContactRows($this->targets);
        }
        if (strpos($sql,'SELECT ApolloPersonId')===0) return new ContactRows([['ApolloPersonId'=>'existing']]);
        return new ContactRows([
            ['id'=>'1','person_id'=>'existing','full_name'=>'Enriched Name'],
            ['id'=>'2','person_id'=>'existing','full_name'=>'Duplicate from another list']
        ]);
    }
}
class ContactApollo {
    public $requests=[],$insertions=[];
    public function apolloRequest($method,$url){
        $this->requests[]=$url;
        if ($method==='GET')return ['account'=>['organization_id'=>'resolved-org']];
        return ['people'=>[
            ['id'=>'existing','organization_id'=>'org','first_name'=>'Abbreviated'],
            ['id'=>'new','organization_id'=>'org','first_name'=>'New Worker','title'=>'Designer'],
            ['id'=>'unrelated','organization_id'=>'different-org','first_name'=>'Other']
        ],'pagination'=>['total_entries'=>3]];
    }
    public function insertApolloPeople($id,$people){$this->insertions[$id]=$people;return count($people);}
}
$model=new ContactModel();$contacts=new ManagedBusinessContacts($model);$apollo=new ContactApollo();
$saved=$contacts->load('1');contactCheck($saved['total']===1 && $saved['domain']==='example.com','Deduplicate directory people and normalize website domains');
$result=$contacts->search('1',2,[],$apollo);
contactCheck(strpos($apollo->requests[0],'organization_ids[]=org')!==false && strpos($apollo->requests[0],'page=2')!==false,'Search must use organization ID and requested page');
contactCheck(count($apollo->insertions['10'])===1 && $apollo->insertions['10'][0]['id']==='new','Do not overwrite enriched records or save other organizations to the linked directory');
contactCheck($result['saved']===1 && $result['total']===3,'Report search pagination and saved results');
$model->targets=[];$apollo=new ContactApollo();$result=$contacts->search('1',1,[],$apollo);
contactCheck(strpos($apollo->requests[0],'q_organization_domains_list[]=example.com')!==false && !$result['can_save'] && !$apollo->insertions,'Unlinked businesses can search by domain without writing directory records');
$model->website='';
try {$contacts->search('1',1,[],$apollo);throw new LogicException('Unscoped search allowed');}catch(InvalidArgumentException $e){}
$model->missing=true;
try {$contacts->load('1');throw new LogicException('Missing business accepted');}catch(InvalidArgumentException $e){}
echo "PASS: source-scoped directory contacts, deduplication, Apollo organization/domain filters, paging, and enrichment preservation.\n";
