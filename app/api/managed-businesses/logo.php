<?php
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
try {
    require_once __DIR__ . '/../../models/ManagedBusiness.php';
    require_once __DIR__ . '/../../models/ManagedBusinessStorage.php';
    $model = new ManagedBusiness(require __DIR__ . '/../../../config/bootstrap.php');
    require_once __DIR__ . '/../../models/WebsiteMedia.php';
    $kind=$_GET['kind'] ?? 'logo';
    if (!in_array($kind,['logo','favicon','image'],true)) throw new InvalidArgumentException('Invalid media kind');
    if (isset($_GET['candidate'])) {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        $token = $_GET['candidate'];
        if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/D',$token)) throw new InvalidArgumentException('Invalid logo selection');
        $candidate = $_SESSION['managed_candidates'][$token] ?? null;
        session_write_close();
        if (!$candidate || $candidate['expires'] < time()) throw new InvalidArgumentException('Media lookup expired');
        if ($kind==='image') $images=ManagedBusinessMedia::images($candidate['fields']['business_images'] ?? null);
        else {
            if (empty($candidate['has_enriched_'.$kind])) throw new InvalidArgumentException('Media unavailable');
            $bytes = $kind==='favicon' ? $model->enrichedFavicon($candidate) : $model->enrichedLogo($candidate);
            if (isset($candidate[$kind.'_hash']) && hash('sha256',$bytes)!==$candidate[$kind.'_hash']) throw new InvalidArgumentException('Directory media changed. Rescan to see its latest version.');
        }
    } else {
        $id = $_GET['business_id'] ?? '';
        if (!is_string($id) || !preg_match('/^[1-9][0-9]*$/D',$id)) throw new InvalidArgumentException('Invalid business ID');
        $row = $model->query('SELECT logo_path,favicon_path,business_images FROM managed_businesses WHERE id=? AND deleted_at IS NULL AND archived_at IS NULL',[$id])->get_result()->fetch_assoc();
        if (!$row) throw new InvalidArgumentException('Business not found');
        if ($kind==='image') $images=ManagedBusinessMedia::images($row['business_images']);
        else {
            if (empty($row[$kind.'_path']) || strpos($row[$kind.'_path'],$kind==='logo'?'logos/':'favicons/') !== 0) throw new InvalidArgumentException('Image not found');
            $path = (new ManagedBusinessStorage())->path($row[$kind.'_path']);
            if (!is_file($path)) throw new InvalidArgumentException('Image not found');
            $bytes = file_get_contents($path);
        }
    }
    if ($kind==='image') {
        $index=filter_var($_GET['index'] ?? 0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>17]]);
        if ($index===false || empty($images[$index]['path'])) throw new InvalidArgumentException('Image not found');
        $path=(new WebsiteMedia())->path($images[$index]['path']);
        if (!is_file($path)) throw new InvalidArgumentException('Image not found');
        $bytes=file_get_contents($path);
    }
    $info = WebsiteMedia::info($bytes,$kind==='favicon');
    if (!$info) throw new InvalidArgumentException('Image unavailable');
    header('Content-Type: ' . $info['mime']); header('Content-Length: ' . strlen($bytes));
    echo $bytes;
} catch (Throwable $e) {
    http_response_code($e instanceof InvalidArgumentException ? 404 : 500);
    header('Content-Type: text/plain; charset=UTF-8'); echo 'Logo unavailable';
    if (!($e instanceof InvalidArgumentException)) error_log('Managed logo: ' . $e->getMessage());
}
