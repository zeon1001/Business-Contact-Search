<?php
/** Date-only membership periods; end dates include the entire calendar day. */
class ManagedBusinessMemberships {
    public function __construct(private $model) {}
    public static function today() {
        return (new DateTimeImmutable('now',new DateTimeZone('Pacific/Auckland')))->format('Y-m-d');
    }
    public static function currentExpression() {
        return 'EXISTS (SELECT 1 FROM managed_business_memberships membership WHERE membership.managed_business_id=managed_businesses.id AND membership.starts_on<=? AND (membership.ends_on IS NULL OR membership.ends_on>=?))';
    }
    public static function dates($input) {
        if (!is_array($input)) throw new InvalidArgumentException('Invalid membership period.');
        $result=[];
        foreach (['starts_on','ends_on'] as $field) {
            $value=$input[$field] ?? '';
            if (!is_string($value)) throw new InvalidArgumentException('Invalid membership date.');
            if ($field==='ends_on' && $value==='') { $result[$field]=null;continue; }
            if (!preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D',$value)) throw new InvalidArgumentException('Enter a valid '.($field==='starts_on'?'start':'end').' date.');
            $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value,new DateTimeZone('Pacific/Auckland'));
            if (!$date || $date->format('Y-m-d')!==$value || $value<'1000-01-01') throw new InvalidArgumentException('Enter a valid '.($field==='starts_on'?'start':'end').' date.');
            $result[$field]=$value;
        }
        if ($result['ends_on']!==null && $result['ends_on']<$result['starts_on']) throw new InvalidArgumentException('The end date must be on or after the start date.');
        return $result;
    }
    public static function isCurrent($period,$today) {
        return $period['starts_on']<=$today && ($period['ends_on']===null || $period['ends_on']>=$today);
    }
    private function business($id) {
        $row=$this->model->query('SELECT id FROM managed_businesses WHERE id=? AND archived_at IS NULL AND deleted_at IS NULL FOR UPDATE',[$id])->get_result()->fetch_assoc();
        if (!$row) { http_response_code(404);throw new InvalidArgumentException('Business not found.'); }
    }
    private function period($businessId,$id,$revision) {
        $row=$this->model->query('SELECT revision FROM managed_business_memberships WHERE id=? AND managed_business_id=? FOR UPDATE',[$id,$businessId])->get_result()->fetch_assoc();
        if (!$row) { http_response_code(404);throw new InvalidArgumentException('Membership period not found for this business.'); }
        if (!is_scalar($revision) || (string)$revision!==(string)$row['revision']) { http_response_code(409);throw new InvalidArgumentException('This membership period changed. Reload membership history before trying again.'); }
    }
    public function load($businessId) {
        $this->model->db->begin_transaction();
        try {
            $this->business($businessId);
            $rows=$this->model->query('SELECT * FROM managed_business_memberships WHERE managed_business_id=? ORDER BY starts_on DESC,id DESC',[$businessId])->get_result()->fetch_all(MYSQLI_ASSOC);
            $today=self::today();$member=false;
            foreach ($rows as &$row) { $row['is_current']=self::isCurrent($row,$today);$member=$member||$row['is_current']; }
            unset($row);
            $this->model->db->commit();
            return ['periods'=>$rows,'is_member'=>$member,'today'=>$today];
        } catch (Throwable $e) { $this->model->db->rollback();throw $e; }
    }
    public function save($businessId,$id,$input) {
        $dates=self::dates($input);
        $this->model->db->begin_transaction();
        try {
            $this->business($businessId);
            if ($id!==null) {
                $this->period($businessId,$id,$input['revision'] ?? null);
                $this->model->query('UPDATE managed_business_memberships SET starts_on=?,ends_on=?,revision=revision+1,updated_at=UTC_TIMESTAMP(6) WHERE id=? AND managed_business_id=?',[$dates['starts_on'],$dates['ends_on'],$id,$businessId]);
            } else {
                $this->model->query('INSERT INTO managed_business_memberships (managed_business_id,starts_on,ends_on) VALUES (?,?,?)',[$businessId,$dates['starts_on'],$dates['ends_on']]);
                $id=(string)$this->model->db->insert_id;
            }
            $this->model->db->commit();return $id;
        } catch (Throwable $e) { $this->model->db->rollback();throw $e; }
    }
    public function delete($businessId,$id,$revision) {
        $this->model->db->begin_transaction();
        try {
            $this->business($businessId);$this->period($businessId,$id,$revision);
            $this->model->query('DELETE FROM managed_business_memberships WHERE id=? AND managed_business_id=?',[$id,$businessId]);
            $this->model->db->commit();
        } catch (Throwable $e) { $this->model->db->rollback();throw $e; }
    }
}
