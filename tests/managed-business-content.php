<?php
// php -d extension=mbstring tests/managed-business-content.php
require_once __DIR__ . '/../app/models/ManagedBusinessStorage.php';
require_once __DIR__ . '/../app/models/ManagedBusinessNoteDocument.php';
require_once __DIR__ . '/../app/models/ManagedBusinessNotes.php';
require_once __DIR__ . '/../app/models/ManagedBusiness.php';
if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC',1);
function checkContent($value, $message) { if (!$value) throw new RuntimeException($message); }
function rejectsContent($fn) { try { $fn(); } catch (InvalidArgumentException $e) { return; } throw new RuntimeException('Expected input rejection'); }
$document = ['ops'=>[['insert'=>'Important', 'attributes'=>['bold'=>true]],['insert'=>"\n",'attributes'=>['list'=>'bullet']]]];
$validated = ManagedBusinessNoteDocument::validate($document);
checkContent($validated['plain_text'] === 'Important', 'Notes need plain-text previews');
checkContent(json_decode($validated['content_delta'],true) === $document, 'Formatting must survive storage');
rejectsContent(function() { ManagedBusinessNoteDocument::validate(['ops'=>[['insert'=>['image'=>'https://example.com/a.png']]]]); });
rejectsContent(function() { ManagedBusinessNoteDocument::validate(['ops'=>[['insert'=>'text','attributes'=>['link'=>'javascript:alert(1)']]]]); });
rejectsContent(function() { ManagedBusinessNoteDocument::validate(['ops'=>[['retain'=>3]]]); });
rejectsContent(function() { ManagedBusinessNoteDocument::validate(['ops'=>[['insert'=>str_repeat('x',50001)]]]); });
rejectsContent(function() { ManagedBusinessNoteDocument::validate(['ops'=>[['insert'=>"\n"]]]); });
checkContent(ManagedBusinessNoteDocument::validate(['ops'=>[['insert'=>"\n"]]],true)['plain_text'] === '', 'Attachment-only notes must be supported');
checkContent(ManagedBusinessStorage::originalName('C:\\fakepath\\Board meeting.pdf') === 'Board meeting.pdf', 'Keep the original filename without client paths');
checkContent(ManagedBusinessStorage::originalName('../../Café report.pdf') === 'Café report.pdf', 'Preserve Unicode display names');
$disk = ManagedBusinessStorage::diskName('Board meeting.PDF');
checkContent((bool)preg_match('/^board-meeting-[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\.bin$/D',$disk), 'Disk filenames must be Linux-safe UUID names');
checkContent(ManagedBusinessStorage::diskName('script.php') !== ManagedBusinessStorage::diskName('script.php'), 'Repeated filenames must remain unique');
$root = sys_get_temp_dir() . '/managed-content-test-' . ManagedBusinessStorage::uuid();
$storage = new ManagedBusinessStorage($root);
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jB6kAAAAASUVORK5CYII=');
$path = $storage->copyLogo($png);
checkContent(file_get_contents($storage->path($path)) === $png, 'Logo copies must preserve all image bytes');
$storage->delete($path); checkContent(!file_exists($storage->path($path)), 'Stored files must be removable');
try { $storage->path('attachments/../../config.php'); throw new LogicException('Traversal accepted'); } catch (RuntimeException $e) { checkContent(!($e instanceof LogicException),'Traversal rejected'); }
rejectsContent(function() use ($storage) { $storage->copyLogo('<svg><script>alert(1)</script></svg>'); });
rmdir($root . '/logos'); rmdir($root);

class ContentTestRows {
    private $rows;
    public function __construct($rows) { $this->rows=$rows; }
    public function fetch_assoc() { return $this->rows[0] ?? null; }
    public function fetch_all($mode) { return $this->rows; }
}
class ContentTestStatement {
    private $rows;
    public function __construct($rows=[]) { $this->rows=$rows; }
    public function get_result() { return new ContentTestRows($this->rows); }
}
class ContentTestConnection {
    public $notes=[]; public $files=[]; public $insert_id=0; public $active=true; public $queries=[];
    private $snapshot;
    public function begin_transaction() { $this->snapshot=[$this->notes,$this->files,$this->insert_id]; }
    public function commit() { $this->snapshot=null; }
    public function rollback() { [$this->notes,$this->files,$this->insert_id]=$this->snapshot; }
}
class ContentTestModel {
    public $db;
    public function __construct() { $this->db=new ContentTestConnection(); }
    public function query($sql,$params=[]) {
        checkContent(substr_count($sql,'?') === count($params),'SQL parameter count mismatch: ' . $sql);
        $this->db->queries[]=$sql;
        if (strpos($sql,'SELECT id FROM managed_businesses') === 0) return new ContentTestStatement($this->db->active && $params[0]==='1' ? [['id'=>'1']] : []);
        if (strpos($sql,'SELECT id,managed_business_id,content_delta') === 0) { $n=$this->db->notes[$params[0]] ?? null; return new ContentTestStatement($n && $n['managed_business_id']===$params[1] ? [$n] : []); }
        if (strpos($sql,'SELECT id,original_name,extension') === 0) return new ContentTestStatement(array_values(array_filter($this->db->files,function($f) use ($params) { return $f['note_id']===$params[0] && $f['deleted_at']===null; })));
        if (strpos($sql,'INSERT INTO managed_business_notes ') === 0) {
            $id=(string)++$this->db->insert_id;
            $this->db->notes[$id]=['id'=>$id,'managed_business_id'=>$params[0],'content_delta'=>$params[1],'plain_text'=>$params[2],'revision'=>1,'created_at'=>'2026-11-06 01:00:00.000000','updated_at'=>'2026-11-06 01:00:00.000000'];
        } elseif (strpos($sql,'UPDATE managed_business_notes SET content_delta') === 0) {
            $n=&$this->db->notes[$params[2]]; $n['content_delta']=$params[0];$n['plain_text']=$params[1];$n['revision']++;$n['updated_at']='2026-11-06 02:00:00.000000';
        } elseif (strpos($sql,'INSERT INTO managed_business_note_attachments ') === 0) {
            $id=(string)++$this->db->insert_id;
            $this->db->files[$id]=array_combine(['note_id','original_name','stored_path','extension','mime_type','size_bytes'],$params)+['id'=>$id,'created_at'=>'2026-11-06 01:00:00.000000','deleted_at'=>null];
        } elseif (strpos($sql,'SELECT stored_path,deleted_at') === 0) {
            $file=$this->db->files[$params[0]] ?? null;
            return new ContentTestStatement($file && $file['note_id']===$params[1] ? [$file] : []);
        } elseif (strpos($sql,'UPDATE managed_business_note_attachments SET deleted_at') === 0) $this->db->files[$params[0]]['deleted_at']='2026-11-06 03:00:00.000000';
        elseif (strpos($sql,'UPDATE managed_business_notes SET updated_at') === 0) $this->db->notes[$params[0]]['updated_at']='2026-11-06 03:00:00.000000';
        else throw new RuntimeException('Unexpected SQL: ' . $sql);
        return new ContentTestStatement();
    }
}
class ContentTestStorage extends ManagedBusinessStorage {
    public $paths=[]; public $uploaded=0; public $failAt=0;
    public function upload($file) {
        if (++$this->uploaded === $this->failAt) throw new InvalidArgumentException('Test upload failure');
        $path='attachments/file-' . $this->uploaded . '.bin'; $this->paths[$path]=true;
        return ['original_name'=>$file['name'],'stored_path'=>$path,'extension'=>'pdf','mime_type'=>'application/pdf','size_bytes'=>42];
    }
    public function copyLogo($bytes) { $this->paths['logos/test.png']=$bytes; return 'logos/test.png'; }
    public function delete($path) { unset($this->paths[$path]); }
}
$model=new ContentTestModel(); $fakeStorage=new ContentTestStorage(); $notes=new ManagedBusinessNotes($model,$fakeStorage);
$note=$notes->save('1','','',$document,[['name'=>'Report.pdf'],['name'=>'Report.pdf']]);
checkContent(count($note['attachments'])===2 && $note['revision']===1,'New notes must save multiple attachments');
$id=$note['id'];
$edited=$notes->save('1',$id,'1',['ops'=>[['insert'=>"Edited\n"]]],[]);
checkContent($edited['revision']===2 && $edited['created_at']===$note['created_at'] && $edited['updated_at']!==$note['updated_at'],'Edits must keep creation time and update edit time');
rejectsContent(function() use ($notes,$id,$document) { $notes->save('1',$id,'1',$document,[]); });
checkContent($notes->note('1',$id)['plain_text']==='Edited','Stale editors must not overwrite newer notes');
$fileId=$edited['attachments'][0]['id']; $removed=$notes->removeAttachment('1',$id,$fileId);
checkContent(count($removed['attachments'])===1 && count($fakeStorage->paths)===1,'Deleting an attachment must revoke it and remove its stored file');
$again=$notes->removeAttachment('1',$id,$fileId);
checkContent($again['revision']===$removed['revision'],'Repeated attachment deletion must be idempotent');
$fakeStorage->failAt=$fakeStorage->uploaded+2; $oldCount=count($model->db->notes);
rejectsContent(function() use ($notes,$document) { $notes->save('1','','',$document,[['name'=>'A.pdf'],['name'=>'B.pdf']]); });
checkContent(count($model->db->notes)===$oldCount && count($fakeStorage->paths)===1,'Failed multi-file uploads must roll back the note and clean earlier files');
$model->db->active=false;
rejectsContent(function() use ($notes,$id) { $notes->note('1',$id); });
http_response_code(200);
class ContentTestBusiness extends ManagedBusiness {
    public $recorded=[]; public $failHistory=false; public $testStorage; public $logoBytes;
    public function __construct($storage,$bytes) { $this->db=new ContentTestConnection();$this->testStorage=$storage;$this->logoBytes=$bytes; }
    protected function storage() { return $this->testStorage; }
    public function query($sql,$params=[]) {
        checkContent(substr_count($sql,'?')===count($params),'Business SQL parameter mismatch');
        $this->recorded[]=[$sql,$params];
        if (strpos($sql,'SELECT Logo FROM WebsiteDownload')===0) return new ContentTestStatement([['Logo'=>$this->logoBytes]]);
        if ($this->failHistory && strpos($sql,'INSERT INTO managed_business_field_history')===0) throw new RuntimeException('Test persistence failure');
        if (strpos($sql,'INSERT')===0) $this->db->insert_id++;
        return new ContentTestStatement();
    }
}
$logoStore=new ContentTestStorage();$business=new ContentTestBusiness($logoStore,$png);
$candidate=['source_type'=>'google_maps','source_record_id'=>'google-id','has_enriched_logo'=>true,'fields'=>['name'=>'Example','street_address'=>'1 Queen Street','additional_industries'=>'["Software"]','opening_hours'=>'{"Mon":"9–5"}'],'expires'=>time()+300,'looked_up_at'=>'2026-11-06 01:00:00'];
$business->create(['fields'=>['name'=>'Example','street_address'=>'1 Queen Street','notes'=>'First note','additional_industries'=>['Software'],'opening_hours'=>['Mon'=>'9–5']],'origins'=>['additional_industries'=>'logo-token','opening_hours'=>'logo-token'],'logo_source_token'=>'logo-token'],['logo-token'=>$candidate]);
$insert=array_values(array_filter($business->recorded,function($q) { return strpos($q[0],'INSERT INTO managed_businesses (')===0; }))[0];
checkContent(strpos($insert[0],'logo_path')!==false && in_array('logos/test.png',$insert[1],true),'Copied logo paths must be stored on the managed business');
$states=array_filter($business->recorded,function($q) { return strpos($q[0],'INSERT INTO managed_business_field_state')===0 && $q[1][1]==='logo_path' && $q[1][2]==='source'; });
checkContent(count($states)===1,'Copied logos must retain source attribution');
$jsonStates=array_filter($business->recorded,function($q){return strpos($q[0],'INSERT INTO managed_business_field_state')===0 && in_array($q[1][1],['additional_industries','opening_hours'],true) && $q[1][2]==='source';});
checkContent(count($jsonStates)===2,'Structured directory values must keep source attribution');
$jsonHistory=array_values(array_filter($business->recorded,function($q){return strpos($q[0],'INSERT INTO managed_business_field_history')===0 && $q[1][1]==='additional_industries';}))[0];
checkContent(json_decode($jsonHistory[1][2],true)===['Software'],'Structured history values must not be double-encoded');
rejectsContent(function() use ($business){$business->create(['fields'=>['name'=>'Example','street_address'=>'1 Queen Street','opening_hours'=>'not JSON']],[]);});
$initial=array_filter($business->recorded,function($q) { return strpos($q[0],'INSERT INTO managed_business_notes')===0 && $q[1][2]==='First note'; });
checkContent(count($initial)===1,'Initial business notes must become a note record');
rejectsContent(function() use ($business) { $business->create(['fields'=>['name'=>'Example','street_address'=>'1 Queen Street'],'logo_source_token'=>'expired'],[]); });
$business->failHistory=true;$logoStore->paths=[];
try { $business->create(['fields'=>['name'=>'Example','street_address'=>'1 Queen Street'],'logo_source_token'=>'logo-token'],['logo-token'=>$candidate]); throw new LogicException('Expected save failure'); } catch (RuntimeException $e) { checkContent(!($e instanceof LogicException),'Save failure exercised'); }
checkContent(!$logoStore->paths,'Failed business saves must remove newly copied logos');
echo "PASS: restricted rich text, filenames and UUIDs, exact logo copies, source attribution, initial notes, note revisions, multiple attachments, deletion retries, and file rollback.\n";
