<?php
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
try {
    $id = $_GET['attachment_id'] ?? '';
    if (!is_string($id) || !preg_match('/^[1-9][0-9]*$/D',$id)) throw new InvalidArgumentException('Invalid attachment ID');
    require_once __DIR__ . '/../../models/ManagedBusiness.php';
    require_once __DIR__ . '/../../models/ManagedBusinessStorage.php';
    $model = new ManagedBusiness(require __DIR__ . '/../../../config/bootstrap.php');
    $file = $model->query('SELECT a.stored_path,a.original_name FROM managed_business_note_attachments a JOIN managed_business_notes n ON n.id=a.note_id JOIN managed_businesses b ON b.id=n.managed_business_id WHERE a.id=? AND a.deleted_at IS NULL AND b.deleted_at IS NULL AND b.archived_at IS NULL',[$id])->get_result()->fetch_assoc();
    if (!$file || strpos($file['stored_path'],'attachments/') !== 0) throw new InvalidArgumentException('Attachment not found');
    $path = (new ManagedBusinessStorage())->path($file['stored_path']);
    if (!is_file($path) || !is_readable($path)) throw new InvalidArgumentException('Attachment not found');
    $name = ManagedBusinessStorage::originalName($file['original_name']);
    $fallback = preg_replace('/[^a-zA-Z0-9._-]/','_',$name);
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('Content-Length: ' . filesize($path));
    readfile($path);
} catch (Throwable $e) {
    http_response_code($e instanceof InvalidArgumentException ? 404 : 500);
    header('Content-Type: text/plain; charset=UTF-8'); echo 'Attachment unavailable';
    if (!($e instanceof InvalidArgumentException)) error_log('Managed attachment: ' . $e->getMessage());
}
