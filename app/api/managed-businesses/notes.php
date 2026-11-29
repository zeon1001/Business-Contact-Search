<?php
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
try {
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method,['GET','POST'],true)) { http_response_code(405); header('Allow: GET, POST'); throw new InvalidArgumentException('GET or POST required.'); }
    if ($method === 'POST' && (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest' || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site')) { http_response_code(403); throw new InvalidArgumentException('Same-origin request required.'); }
    if ($method === 'POST' && !$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) throw new InvalidArgumentException('The upload exceeds the server request limit. Upload fewer or smaller files at a time.');
    $input = $method === 'GET' ? $_GET : $_POST;
    $id = function($key, $optional = false) use ($input) {
        $value = $input[$key] ?? '';
        if ($optional && $value === '') return '';
        if (!is_string($value) || !preg_match('/^[1-9][0-9]*$/D',$value)) throw new InvalidArgumentException('Invalid ' . str_replace('_',' ',$key) . '.');
        return $value;
    };
    $businessId = $id('business_id'); $noteId = $id('note_id',true);
    require_once __DIR__ . '/../../models/ManagedBusiness.php';
    require_once __DIR__ . '/../../models/ManagedBusinessNotes.php';
    $notes = new ManagedBusinessNotes(new ManagedBusiness(require __DIR__ . '/../../../config/bootstrap.php'));
    if ($method === 'GET') $result = $noteId === '' ? ['notes'=>$notes->list($businessId)] : ['note'=>$notes->note($businessId,$noteId)];
    elseif (($input['action'] ?? '') === 'save') {
        $content = $input['content_delta'] ?? '';
        if (!is_string($content) || strlen($content) > 262144) throw new InvalidArgumentException('The note document is too large.');
        $files = [];
        if (isset($_FILES['attachments'])) {
            $upload = $_FILES['attachments'];
            if (!is_array($upload['name'])) throw new InvalidArgumentException('Invalid attachment upload.');
            foreach ($upload['name'] as $index=>$name) {
                if (($upload['error'][$index] ?? null) === UPLOAD_ERR_NO_FILE) continue;
                $files[] = ['name'=>$name,'tmp_name'=>$upload['tmp_name'][$index] ?? '', 'error'=>$upload['error'][$index] ?? UPLOAD_ERR_PARTIAL];
            }
        }
        $revision = $noteId === '' ? '' : $id('revision');
        $result = ['note'=>$notes->save($businessId,$noteId,$revision,json_decode($content,true,512,JSON_THROW_ON_ERROR),$files)];
    } elseif (($input['action'] ?? '') === 'remove_attachment' && $noteId !== '') {
        $result = ['note'=>$notes->removeAttachment($businessId,$noteId,$id('attachment_id'))];
    } else throw new InvalidArgumentException('Unknown note action.');
    echo json_encode(['success'=>true]+$result,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    if (http_response_code() < 400) http_response_code($e instanceof InvalidArgumentException || $e instanceof JsonException ? 400 : 500);
    error_log('Managed business notes: ' . $e->getMessage());
    echo json_encode(['success'=>false,'error'=>$e instanceof InvalidArgumentException ? $e->getMessage() : 'Could not complete the note request. Check the database schema and file-storage permissions, then try again.'],JSON_INVALID_UTF8_SUBSTITUTE);
}
