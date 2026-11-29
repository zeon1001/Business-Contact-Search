<?php
require_once __DIR__ . '/../../models/PageSession.php';
require_once __DIR__ . '/../../models/WebsiteDownloader.php';
require_once __DIR__ . '/../../models/WebsiteEnrichment.php';
require_once __DIR__ . '/../../models/WebsiteLlmResponse.php';
require_once __DIR__ . '/../../models/WebsiteLlmRequest.php';
/**
 * API endpoint: POST /api/enrichment/summarise-website
 * Processes a single downloaded website: calls LLM for summary + logo URL,
 * fetches/compresses logo, updates WebsiteDownload table.
 *
 * Request body (JSON):
 *   type      - 'Companies Office' (default) or 'Google Maps'
 *   postcodes - Comma-separated postcodes (optional)
 *   suburb    - Substring match (optional)
 *   city      - Substring match (optional)
 *   provider  - LLM provider index (optional, default 0)
 */

header('Content-Type: application/json');

// ---- Helper functions (ported from pba-geocoding/summarise_websites.php) ----

function prepare_html_payload(string $html, int $maxChars): string {
    $html = preg_replace('#<script\b[^<]*(?:(?!</script>)<[^<]*)*</script>#i', ' ', $html);
    $html = preg_replace('#<style\b[^<]*(?:(?!</style>)<[^<]*)*</style>#i', ' ', $html);
    $html = preg_replace('/<!--.*?-->/s', ' ', $html);
    $html = preg_replace("/[ \t]+/", ' ', $html);
    $html = preg_replace("/\n{2,}/", "\n", $html);
    if (mb_strlen($html, 'UTF-8') > $maxChars) {
        $html = mb_substr($html, 0, $maxChars, 'UTF-8') . "\n\n[TRUNCATED]";
    }
    return $html;
}

function llm_summarise(string $url, string $model, string $token, float $temperature, int $maxTokens, string $html, int $timeout, int $connectTimeout): array {
    $payload=WebsiteLlmRequest::build($model,$temperature,$maxTokens,$html);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => $connectTimeout,
    ]);

    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($resp === false) {
        return ['ok' => false, 'error' => "cURL error: {$err}", 'code' => $code, 'raw' => null];
    }

    return WebsiteLlmResponse::parse($resp,(int)$code);
}
function has_gd(): bool {
    return extension_loaded('gd') && function_exists('imagecreatefromstring');
}

function has_imagick(): bool {
    return class_exists('Imagick');
}

function fetch_image_url(string $url): array {
    try {
        $got=WebsiteMedia::fetchPublic($url,8388608,10);
        $info=WebsiteMedia::info($got['body']);
        return $info?['ok'=>true,'data'=>$got['body'],'ctype'=>$info['mime']]:['ok'=>false];
    } catch (Throwable $e) { return ['ok'=>false]; }
}
function fetch_and_fit_image(string $url, int $maxBytes, int $initialMaxDim, int $minDim, int $qStart, int $qMin, int $qStep, float $scaleStep): ?string {
    if (!preg_match('#^https?://#i', $url)) return null;
    $got = fetch_image_url($url);
    if (!$got['ok']) return null;
    $data = $got['data'] ?? '';
    $ctype = strtolower($got['ctype'] ?? '');

    if (!has_gd() && !has_imagick()) {
        if (strlen($data) <= $maxBytes && strpos($ctype, 'image/') === 0) return $data;
        return null;
    }

    if (has_imagick()) {
        try {
            $im = new Imagick();
            $im->readImageBlob($data);
            if ($im->getNumberImages() > 1) $im = $im->coalesceImages()->getImage();
            $im->setImageBackgroundColor('white');
            $im = $im->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
            $geo = $im->getImageGeometry();
            $w = $geo['width'];
            $h = $geo['height'];
            $scale = min($initialMaxDim / max($w, 1), $initialMaxDim / max($h, 1), 1.0);
            if ($scale < 1.0) $im->resizeImage((int)($w * $scale), (int)($h * $scale), Imagick::FILTER_LANCZOS, 1);
            $q = $qStart;
            while (true) {
                $im->setImageFormat('jpeg');
                $im->setImageCompressionQuality($q);
                $bin = $im->getImageBlob();
                if (strlen($bin) <= $maxBytes) return $bin;
                if ($q > $qMin) { $q = max($qMin, $q - $qStep); continue; }
                $geo = $im->getImageGeometry();
                $nw = (int)floor($geo['width'] * $scaleStep);
                $nh = (int)floor($geo['height'] * $scaleStep);
                if ($nw < $minDim || $nh < $minDim) return null;
                $im->resizeImage($nw, $nh, Imagick::FILTER_LANCZOS, 1);
                $q = $qStart;
            }
        } catch (Throwable $e) { /* fall through to GD */ }
    }

    if (has_gd()) {
        $img = @imagecreatefromstring($data);
        if (!$img) return null;
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min($initialMaxDim / max($w, 1), $initialMaxDim / max($h, 1), 1.0);
        $nw = max(1, (int)($w * $scale));
        $nh = max(1, (int)($h * $scale));
        $work = imagecreatetruecolor($nw, $nh);
        $white = imagecolorallocate($work, 255, 255, 255);
        imagefilledrectangle($work, 0, 0, $nw, $nh, $white);
        imagecopyresampled($work, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);
        $currW = $nw;
        $currH = $nh;
        $q = $qStart;
        while (true) {
            ob_start();
            imagejpeg($work, null, $q);
            $bin = ob_get_clean();
            if (strlen($bin) <= $maxBytes) { imagedestroy($work); return $bin; }
            if ($q > $qMin) { $q = max($qMin, $q - $qStep); continue; }
            $newW = (int)floor($currW * $scaleStep);
            $newH = (int)floor($currH * $scaleStep);
            if ($newW < $minDim || $newH < $minDim) { imagedestroy($work); return null; }
            $smaller = imagecreatetruecolor($newW, $newH);
            $white = imagecolorallocate($smaller, 255, 255, 255);
            imagefilledrectangle($smaller, 0, 0, $newW, $newH, $white);
            imagecopyresampled($smaller, $work, 0, 0, 0, 0, $newW, $newH, $currW, $currH);
            imagedestroy($work);
            $work = $smaller;
            $currW = $newW;
            $currH = $newH;
            $q = $qStart;
        }
    }

    return null;
}

function get_blob_capacity_bytes(mysqli $mysqli, string $dbName, string $table, string $column): int {
    $stmt = $mysqli->prepare(PageSession::sqlPrefix() . "SELECT CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1");
    $stmt->bind_param('sss', $dbName, $table, $column);
    if ($stmt->execute() && ($r = $stmt->get_result()) && ($row = $r->fetch_row())) {
        $len = (int)$row[0];
        if ($len > 0) return $len;
    }
    return 65535; // default BLOB
}

// ---- Main endpoint logic ----

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    $weConfig = $config['website_enrichment'];
    if(function_exists('set_time_limit'))set_time_limit(max(60,min(300,(int)$weConfig['request_timeout']+40)));

    // Parse JSON body
    $input = json_decode(file_get_contents('php://input'), true);
    $type        = isset($input['type']) ? trim($input['type']) : 'Companies Office';
    $mapId       = isset($input['map_id']) ? (int)$input['map_id'] : 0;
    $postcodes   = isset($input['postcodes']) ? trim($input['postcodes']) : '';
    $suburb      = isset($input['suburb'])    ? trim($input['suburb'])    : '';
    $city        = isset($input['city'])      ? trim($input['city'])      : '';
    $providerIdx = isset($input['provider'])  ? (int)$input['provider']   : 0;

    $run=WebsiteEnrichment::runId($input['run_id']??null);
    $runStarted=WebsiteEnrichment::date($input['run_started_at']??'');
    // Get LLM provider config
    $providers = $config['llm']['providers'] ?? [];
    $provider = $providers[$providerIdx] ?? null;

    $mysqli = new mysqli(
        $config['database']['host'],
        $config['database']['user'],
        $config['database']['pass'],
        $config['database']['db'],
        $config['database']['port']
    );

    if ($mysqli->connect_errno) {
        throw new Exception("Database connection failed: " . $mysqli->connect_error);
    }
    $mysqli->set_charset('utf8mb4');
    WebsiteDownloadQueue::type($type);

    // Get BLOB capacity for Logo column
    $blobLimit = get_blob_capacity_bytes($mysqli, $config['database']['db'], 'WebsiteDownload', 'Logo');

    $enrichment=new WebsiteEnrichment($mysqli,$config);
    $input['type']=$type;
    $rows=$enrichment->candidates($input);
    $row=$rows?$rows[array_rand($rows)]:null;
    if($row){
        $row['Id']=$type==='Google Maps'?$row['GoogleMapsEntitiesId']:$row['NZBN'];
        $source=$enrichment->entity($type,(string)$row['Id']);
        $row['ENTITYNAME']=$source['name']??(string)$row['Id'];
        $row['WEBSITE']=$source['website']??'';
        $row['lat']=$source['lat']??null;$row['lng']=$source['lng']??null;
    }
    // No more candidates
    if (!$row) {
        echo json_encode([
            'success'  => true,
            'complete' => true,
            'message'  => 'No more websites pending enrichment.',
        ]);
        exit();
    }

    $entityId     = $row['Id'];
    $filename     = $row['Filename'];
    $versionTimestamp = $row['DownloadTimestamp'];
    $businessName = mb_convert_encoding($row['ENTITYNAME'] ?? '', 'UTF-8', 'UTF-8');
    $website      = $row['WEBSITE'] ?? '';
    $queue = new WebsiteDownloadQueue($mysqli,$config);
    $websiteLock = WebsiteDownloader::lockName($type,$entityId);
    $websiteLocked = (int)($queue->rows('SELECT GET_LOCK(?,0) acquired',[$websiteLock])[0]['acquired'] ?? 0) === 1;
    if (!$websiteLocked) { echo json_encode(['success'=>true,'complete'=>false,'status'=>'skip','id'=>$entityId]); exit; }

    // Extract lat/lon (both Companies Office and Google Maps now use ST_Y/ST_X in SELECT)
    $lat = $row['lat'] !== null ? (float)$row['lat'] : null;
    $lon = $row['lng'] !== null ? (float)$row['lng'] : null;

    // Race-condition guard: check if another thread already enriched this one
    $idCol = $type === 'Google Maps' ? 'GoogleMapsEntitiesId' : 'NZBN';
    $claim = $mysqli->prepare(PageSession::sqlPrefix() . "SELECT Summary,Logo,Favicon,FaviconMime,BusinessImages,MediaCheckedAt,FinalURL,SourceURL,EnrichmentLastRun,EnrichmentAttemptedAt FROM WebsiteDownload WHERE $idCol = ? AND Type = ? AND Filename=? AND DownloadTimestamp <=> ? ORDER BY MediaCheckedAt DESC LIMIT 1");
    $claim->bind_param('ssss', $entityId, $type, $filename, $versionTimestamp);
    $claim->execute();
    $claimResult = $claim->get_result();
    $fresh = $claimResult->fetch_assoc();
    $alreadyClaimed = !WebsiteEnrichment::eligibleVersion($fresh,$run,$runStarted);
    $claim->close();

    if ($alreadyClaimed) {
        echo json_encode([
            'success'  => true,
            'complete' => false,
            'status'   => 'skip',
            'id'       => $entityId,
        ]);
        exit();
    }

    $enrichment->recordAttempt($type,$entityId,$filename,$versionTimestamp,$run);
    $enrichmentAttempted=true;
    // Failures remain pending; this run's timestamp prevents an immediate retry loop.
    $markFailed = function(string $reason) use ($enrichment,$entityId,$type,$businessName,$website,$lat,$lon,$filename,$versionTimestamp,$run) {
        $enrichment->recordFailure($type,$entityId,$filename,$versionTimestamp,$run,$reason);
        echo json_encode([
            'success'       => true,
            'complete'      => false,
            'status'        => 'failed',
            'id'            => $entityId,
            'business_name' => $businessName,
            'website'       => $website,
            'summary'       => null,
            'has_logo'      => false,
            'logo_base64'   => null,
            'lat'           => $lat,
            'lon'           => $lon,
            'fail_reason'   => $reason,
            'retryable'     => true,
        ], JSON_UNESCAPED_UNICODE);
        exit();
    };

    // Read HTML file
    if (!preg_match('/^[a-zA-Z0-9._-]+\.html?$/D',$filename)) $markFailed('Invalid website archive filename.');
    $filePath = $weConfig['website_dir'] . DIRECTORY_SEPARATOR . $filename;
    if (!is_file($filePath)) {
        $markFailed('HTML file not found: ' . $filename);
    }

    $html = @file_get_contents($filePath);
    if ($html === false) {
        $markFailed('Cannot read file: ' . $filename);
    }

    $mediaWebsite = $fresh['FinalURL'] ?: ($fresh['SourceURL'] ?: $website);
    if (!preg_match('#^https?://#i',$mediaWebsite)) $mediaWebsite='https://'.$mediaWebsite;
    $media=['favicon'=>null,'favicon_mime'=>null,'images'=>[],'warnings'=>[]];
    if($fresh['MediaCheckedAt']===null)$media=(new WebsiteMedia())->persist($mysqli,$type,$entityId,$filename,$html,$mediaWebsite,$versionTimestamp);
    $faviconBytes=$media['favicon'] ?? $fresh['Favicon'];
    $faviconMime=$media['favicon_mime'] ?? $fresh['FaviconMime'];
    $mediaResponse=['filename'=>$filename,'download_timestamp'=>$versionTimestamp,'has_favicon'=>$faviconBytes!==null,'favicon_base64'=>$faviconBytes!==null&&in_array($faviconMime,['image/png','image/jpeg','image/gif','image/webp','image/avif','image/x-icon'],true)?'data:'.$faviconMime.';base64,'.base64_encode($faviconBytes):null,'images'=>$media['images'] ?: (json_decode($fresh['BusinessImages']??'[]',true)?:[]),'media_warnings'=>$media['warnings']];
    if (WebsiteEnrichment::hasSummary($fresh['Summary'])) {
        $oldLogo=$fresh['Logo'];$info=$oldLogo?WebsiteMedia::info($oldLogo):null;
        echo json_encode(['success'=>true,'complete'=>false,'status'=>'success','media_only'=>true,'id'=>$entityId,'type'=>$type,'business_name'=>$businessName,'website'=>$website,'summary'=>$fresh['Summary']==='N/A'?null:$fresh['Summary'],'has_logo'=>$oldLogo!==null,'logo_base64'=>$info?'data:'.$info['mime'].';base64,'.base64_encode($oldLogo):null,'lat'=>$lat,'lon'=>$lon]+$mediaResponse,JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    if (!$provider) $markFailed('Choose an available LLM provider before generating a website summary.');

    // Prepare HTML payload
    $prepared = prepare_html_payload($html, $weConfig['max_html_chars']);

    // Call LLM
    $llmResult = llm_summarise(
        $provider['url'],
        $provider['model'],
        $provider['token'],
        $provider['temperature'] ?? 1,
        $provider['max_completion_tokens'] ?? 200,
        $prepared,
        $weConfig['request_timeout'],
        $weConfig['connect_timeout']
    );

    if (!$llmResult['ok']) {
        $markFailed('LLM error: ' . ($llmResult['error'] ?? 'Unknown'));
    }

    $summary = trim($llmResult['summary'] ?? '');
    if(!WebsiteEnrichment::hasSummary($summary))$markFailed('LLM returned no usable summary.');
    $logoUrl = !empty($llmResult['logo']) ? WebsiteMedia::resolve($mediaWebsite,$llmResult['logo']) : null;

    // Process logo
    $logoBlob = $fresh['Logo'];
    $oldLogoInfo=$logoBlob?WebsiteMedia::info($logoBlob):null;
    $logoBase64=$oldLogoInfo?'data:'.$oldLogoInfo['mime'].';base64,'.base64_encode($logoBlob):null;
    if ($logoUrl) {
        $fit = fetch_and_fit_image(
            $logoUrl,
            $blobLimit,
            $weConfig['logo_max_dim'],
            $weConfig['logo_min_dim'],
            $weConfig['logo_quality_start'],
            $weConfig['logo_quality_min'],
            $weConfig['logo_quality_step'],
            $weConfig['logo_scale_step']
        );
        if ($fit !== null && strlen($fit) <= $blobLimit) {
            $logoBlob = $fit;
            $fitInfo=WebsiteMedia::info($fit);
            $logoBase64=$fitInfo?'data:'.$fitInfo['mime'].';base64,'.base64_encode($fit):null;
        }
    }

    // Update database
    $sumParam = $summary;
    $logoParam = $logoBlob;

    $updateStmt = $mysqli->prepare("UPDATE WebsiteDownload SET Summary = ?, Logo = COALESCE(?,Logo),EnrichmentError=NULL WHERE $idCol = ? AND Type = ? AND Filename=? AND DownloadTimestamp <=> ?");
    $updateStmt->bind_param('sbssss', $sumParam, $logoParam, $entityId, $type, $filename, $versionTimestamp);
    if ($logoParam !== null) {
        $updateStmt->send_long_data(1, $logoParam);
    }
    $ok = $updateStmt->execute();
    $updateStmt->close();

    if (!$ok) {
        throw new Exception("DB update failed: " . $mysqli->error);
    }

    $status = ($summary !== '' && $summary !== 'N/A') ? 'success' : 'failed';

    echo json_encode([
        'success'       => true,
        'complete'      => false,
        'status'        => $status,
        'id'            => $entityId,
        'type'          => $type,
        'business_name' => $businessName,
        'website'       => $website,
        'summary'       => ($summary !== '' && $summary !== 'N/A') ? $summary : null,
        'has_logo'      => ($logoBlob !== null),
        'logo_base64'   => $logoBase64,
        'lat'           => $lat,
        'lon'           => $lon,
    ] + $mediaResponse, JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);

} catch (Throwable $e) {
    if(!empty($enrichmentAttempted)&&!empty($websiteLocked)){
        try{
            $enrichment->recordFailure($type,$entityId,$filename,$versionTimestamp,$run,$e->getMessage());
            echo json_encode(['success'=>true,'complete'=>false,'status'=>'failed','retryable'=>true,'id'=>$entityId,'type'=>$type,'business_name'=>$businessName,'website'=>$website,'lat'=>$lat,'lon'=>$lon,'fail_reason'=>$e->getMessage()],JSON_INVALID_UTF8_SUBSTITUTE);
        }catch(Throwable $recordError){http_response_code(500);error_log($recordError->getMessage());echo json_encode(['success'=>false,'error'=>'Could not save the enrichment error.']);}
    }else{
        http_response_code($e instanceof InvalidArgumentException?400:500);
        echo json_encode(['success'=>false,'error'=>$e->getMessage()],JSON_INVALID_UTF8_SUBSTITUTE);
    }
} finally {
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        if (!empty($websiteLocked)) { try { (new WebsiteDownloadQueue($mysqli))->rows('SELECT RELEASE_LOCK(?) released',[$websiteLock]); } catch (Throwable $cleanup) { error_log($cleanup->getMessage()); } }
        $mysqli->close();
    }
}
