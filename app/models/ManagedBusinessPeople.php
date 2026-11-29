<?php
/** Contacts maintained directly against a managed business, independently of Apollo. */
class ManagedBusinessPeople {
    private const LIMITS = ['first_name'=>100,'last_name'=>100,'position'=>255,'phone'=>100,'email'=>320,'notes'=>16000];
    public function __construct(private $model) {}

    private function business($id) {
        $row=$this->model->query('SELECT id FROM managed_businesses WHERE id=? AND archived_at IS NULL AND deleted_at IS NULL FOR UPDATE',[$id])->get_result()->fetch_assoc();
        if (!$row) { http_response_code(404); throw new InvalidArgumentException('Business not found.'); }
    }
    public function load($id) {
        // Use a transaction so deletion cannot race the active-business check.
        $this->model->db->begin_transaction();
        try {
            $this->business($id);
            $rows=$this->model->query('SELECT * FROM managed_business_contacts WHERE managed_business_id=? ORDER BY is_key_contact DESC,last_name,first_name,id',[$id])->get_result()->fetch_all(MYSQLI_ASSOC);
            $this->model->db->commit();
            return $rows;
        } catch (Throwable $e) { $this->model->db->rollback(); throw $e; }
    }
    public function save($businessId,$contactId,$input) {
        if (!is_array($input)) throw new InvalidArgumentException('Invalid contact.');
        $values=[];
        foreach (self::LIMITS as $field=>$limit) {
            $value=$input[$field] ?? '';
            if (!is_scalar($value)) throw new InvalidArgumentException('Invalid contact '.$field.'.');
            $value=trim((string)$value);
            if (mb_strlen($value)>$limit) throw new InvalidArgumentException('Contact '.$field.' is too long.');
            $values[$field]=$value==='' ? null : $value;
        }
        if (!$values['first_name'] && !$values['last_name']) throw new InvalidArgumentException('Enter a first or last name.');
        if ($values['email'] && !filter_var($values['email'],FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid contact email.');
        if (!in_array($input['is_key_contact'] ?? false,[true,false,0,1,'0','1'],true)) throw new InvalidArgumentException('Invalid key contact flag.');
        $values['is_key_contact']=(int)(bool)($input['is_key_contact'] ?? false);
        $this->model->db->begin_transaction();
        try {
            $this->business($businessId);
            if ($contactId!==null) {
                $this->contact($businessId,$contactId,$input['revision'] ?? null);
                $assignments=implode(',',array_map(fn($field)=>"`$field`=?",array_keys($values)));
                $this->model->query('UPDATE managed_business_contacts SET '.$assignments.',revision=revision+1,updated_at=UTC_TIMESTAMP(6) WHERE id=? AND managed_business_id=?',[...array_values($values),$contactId,$businessId]);
            } else {
                $this->model->query('INSERT INTO managed_business_contacts (managed_business_id,'.implode(',',array_keys($values)).') VALUES ('.implode(',',array_fill(0,count($values)+1,'?')).')',[$businessId,...array_values($values)]);
                $contactId=(string)$this->model->db->insert_id;
            }
            $this->model->db->commit();
            return $contactId;
        } catch (Throwable $e) { $this->model->db->rollback(); throw $e; }
    }
    private function contact($businessId,$id,$revision) {
        $row=$this->model->query('SELECT revision FROM managed_business_contacts WHERE id=? AND managed_business_id=? FOR UPDATE',[$id,$businessId])->get_result()->fetch_assoc();
        if (!$row) { http_response_code(404); throw new InvalidArgumentException('Contact not found for this business.'); }
        if (!is_scalar($revision) || (string)$revision!==(string)$row['revision']) { http_response_code(409); throw new InvalidArgumentException('This contact changed. Reload contacts before trying again.'); }
    }
    public function delete($businessId,$id,$revision) {
        $this->model->db->begin_transaction();
        try {
            $this->business($businessId);$this->contact($businessId,$id,$revision);
            $this->model->query('DELETE FROM managed_business_contacts WHERE id=? AND managed_business_id=?',[$id,$businessId]);
            $this->model->db->commit();
        } catch (Throwable $e) { $this->model->db->rollback(); throw $e; }
    }
}
