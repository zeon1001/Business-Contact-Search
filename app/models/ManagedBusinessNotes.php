<?php
require_once __DIR__ . '/ManagedBusinessStorage.php';
require_once __DIR__ . '/ManagedBusinessNoteDocument.php';

class ManagedBusinessNotes {
    private $model;
    private $storage;
    public function __construct($model, $storage = null) {
        $this->model = $model;
        $this->storage = $storage ?? new ManagedBusinessStorage();
    }
    private function query($sql, $params = []) { return $this->model->query($sql,$params); }
    private function business($id, $lock = false) {
        if (!$this->query('SELECT id FROM managed_businesses WHERE id=? AND deleted_at IS NULL AND archived_at IS NULL' . ($lock ? ' FOR UPDATE' : ''),[$id])->get_result()->fetch_assoc()) {
            http_response_code(404); throw new InvalidArgumentException('Business not found.');
        }
    }
    public function list($businessId) {
        $this->business($businessId);
        return $this->query('SELECT n.id,n.managed_business_id,LEFT(n.plain_text,200) preview,n.revision,n.created_at,n.updated_at,(SELECT COUNT(*) FROM managed_business_note_attachments a WHERE a.note_id=n.id AND a.deleted_at IS NULL) attachment_count FROM managed_business_notes n WHERE n.managed_business_id=? ORDER BY n.updated_at DESC,n.id DESC',[$businessId])->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    public function note($businessId, $noteId) {
        $this->business($businessId);
        $row = $this->query('SELECT id,managed_business_id,content_delta,plain_text,revision,created_at,updated_at FROM managed_business_notes WHERE id=? AND managed_business_id=?',[$noteId,$businessId])->get_result()->fetch_assoc();
        if (!$row) { http_response_code(404); throw new InvalidArgumentException('Note not found.'); }
        $row['content_delta'] = json_decode($row['content_delta'],true,512,JSON_THROW_ON_ERROR);
        $row['attachments'] = $this->query('SELECT id,original_name,extension,mime_type,size_bytes,created_at FROM managed_business_note_attachments WHERE note_id=? AND deleted_at IS NULL ORDER BY created_at,id',[$noteId])->get_result()->fetch_all(MYSQLI_ASSOC);
        return $row;
    }
    public function save($businessId, $noteId, $revision, $document, $files) {
        $limits=PhpUploadLimits::current();
        if ($files && !$limits['enabled']) throw new InvalidArgumentException('File uploads are disabled in PHP configuration.');
        if (count($files)>$limits['max_files']) throw new InvalidArgumentException('Upload up to '.$limits['max_files'].' files per save, as configured in PHP. You can add more after saving.');
        $stored = [];
        $this->model->db->begin_transaction();
        try {
            $this->business($businessId,true);
            $existing = null;
            if ($noteId !== '') {
                $existing = $this->note($businessId,$noteId);
                if ((string)$existing['revision'] !== (string)$revision) {
                    http_response_code(409); throw new InvalidArgumentException('This note changed after you opened it. Reopen it to see the latest version before saving.');
                }
            }
            $content = ManagedBusinessNoteDocument::validate($document, (bool)$files || !empty($existing['attachments']));
            if ($existing) {
                $this->query('UPDATE managed_business_notes SET content_delta=?,plain_text=?,revision=revision+1,updated_at=UTC_TIMESTAMP(6) WHERE id=? AND managed_business_id=?',[$content['content_delta'],$content['plain_text'],$noteId,$businessId]);
            } else {
                $this->query('INSERT INTO managed_business_notes (managed_business_id,content_delta,plain_text) VALUES (?,?,?)',[$businessId,$content['content_delta'],$content['plain_text']]);
                $noteId = (string)$this->model->db->insert_id;
            }
            foreach ($files as $file) {
                $attachment = $this->storage->upload($file); $stored[] = $attachment['stored_path'];
                $this->query('INSERT INTO managed_business_note_attachments (note_id,original_name,stored_path,extension,mime_type,size_bytes) VALUES (?,?,?,?,?,?)',[$noteId,$attachment['original_name'],$attachment['stored_path'],$attachment['extension'],$attachment['mime_type'],$attachment['size_bytes']]);
            }
            $this->model->db->commit();
        } catch (Throwable $e) {
            $this->model->db->rollback();
            foreach ($stored as $path) { try { $this->storage->delete($path); } catch (Throwable $cleanup) { error_log($cleanup->getMessage()); } }
            throw $e;
        }
        return $this->note($businessId,$noteId);
    }
    public function removeAttachment($businessId, $noteId, $attachmentId) {
        $this->model->db->begin_transaction();
        try {
            $this->business($businessId,true);
            $this->note($businessId,$noteId);
            $row = $this->query('SELECT stored_path,deleted_at FROM managed_business_note_attachments WHERE id=? AND note_id=? FOR UPDATE',[$attachmentId,$noteId])->get_result()->fetch_assoc();
            if (!$row) { http_response_code(404); throw new InvalidArgumentException('Attachment not found.'); }
            if ($row['deleted_at'] === null) {
                $this->query('UPDATE managed_business_note_attachments SET deleted_at=UTC_TIMESTAMP(6) WHERE id=? AND note_id=?',[$attachmentId,$noteId]);
                $this->query('UPDATE managed_business_notes SET updated_at=UTC_TIMESTAMP(6) WHERE id=? AND managed_business_id=?',[$noteId,$businessId]);
            }
            $this->model->db->commit();
        } catch (Throwable $e) { $this->model->db->rollback(); throw $e; }
        // Tombstones revoke access immediately and make retries safe if disk cleanup fails.
        $this->storage->delete($row['stored_path']);
        return $this->note($businessId,$noteId);
    }
}
