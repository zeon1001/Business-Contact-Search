<?php
/**
 * API endpoint: POST /api/directory-lists/extract-contacts
 * Processes a single business from a directory list: reads downloaded website HTML,
 * calls LLM to extract email addresses, inserts into BusinessAdditionalContacts.
 *
 * Request body (JSON):
 *   list_id  - Directory list ID
 *   provider - LLM provider index (optional, default 0)
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../models/PageSession.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

function ec_prepare_html(string $html, int $maxChars): string {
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

function ec_jsonish_extract(string $s): string {
    $s = trim($s);
    if (preg_match('/```(?:json)?\s*(.*?)```/is', $s, $m)) $s = $m[1];
    $s = preg_replace('/^\s*json\s*/i', '', $s);
    $s = str_replace(
        ["\xE2\x80\x9C", "\xE2\x80\x9D", "\xE2\x80\x98", "\xE2\x80\x99"],
        ['"', '"', "'", "'"],
        $s
    );
    $s = preg_replace('/,\s*([}\]])/m', '$1', $s);
    return trim($s);
}

function ec_llm_extract(string $url, string $model, string $token, float $temperature, int $maxTokens, string $html, int $timeout, int $connectTimeout): array {
    $prompt = "You will receive the raw HTML of a company's website (possibly truncated).\n\n" .
        "Tasks:\n" .
        "1) Find ALL email addresses visible on the page. Look in mailto: links, plain text, contact sections, footer, etc.\n" .
        "2) Find ALL phone numbers visible on the page. Look in tel: links, plain text, contact sections, footer, etc.\n" .
        "3) Return ONLY a compact JSON object with keys exactly: emails (array of strings), phones (array of strings).\n" .
        "4) If no emails or phones are found, return empty arrays.\n" .
        "5) Do NOT invent or guess contact details. Only extract what is explicitly present in the HTML.\n\n" .
        "[HTML START]\n{$html}\n[HTML END]";

    $payload = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => 'You are a precise data extractor. Return ONLY JSON with keys "emails" (array of email strings) and "phones" (array of phone strings). Never invent data.'],
            ['role' => 'user', 'content' => [['type' => 'text', 'text' => $prompt]]],
        ],
        'stream' => false,
        'temperature' => $temperature,
        'max_completion_tokens' => $maxTokens,
    ];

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
        return ['ok' => false, 'error' => "cURL error: {$err}"];
    }

    $json = json_decode($resp, true);
    $content = $json['choices'][0]['message']['content'] ?? '';
    $clean = ec_jsonish_extract($content);
    $parsed = json_decode($clean, true);

    if (!is_array($parsed)) {
        // Fallback: try to extract emails/phones with regex from LLM response
        $emails = [];
        $phones = [];
        if (preg_match_all('/[\w.+-]+@[\w-]+\.[\w.]+/', $content, $m)) {
            $emails = array_values(array_unique($m[0]));
        }
        if (!empty($emails)) {
            return ['ok' => true, 'emails' => $emails, 'phones' => $phones, 'note' => 'fallback'];
        }
        return ['ok' => false, 'error' => "Unexpected LLM response"];
    }

    return [
        'ok'     => true,
        'emails' => $parsed['emails'] ?? [],
        'phones' => $parsed['phones'] ?? [],
    ];
}

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    $input = json_decode(file_get_contents('php://input'), true);

    $listId       = isset($input['list_id']) ? (int)$input['list_id'] : 0;
    $providerIdx  = isset($input['provider']) ? (int)$input['provider'] : 0;

    if ($listId <= 0) {
        throw new Exception("List ID is required");
    }

    // LLM provider
    $providers = $config['llm']['providers'] ?? [];
    if (empty($providers) || !isset($providers[$providerIdx])) {
        throw new Exception("LLM provider not configured");
    }
    $provider = $providers[$providerIdx];

    $weConfig = $config['website_enrichment'] ?? [];
    $websiteDir = $weConfig['website_dir'] ?? (__DIR__ . '/../../../data/website-downloads');
    $maxHtmlChars = $weConfig['max_html_chars'] ?? 12000;
    $requestTimeout = $weConfig['request_timeout'] ?? 25;
    $connectTimeout = $weConfig['connect_timeout'] ?? 5;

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

    // Determine data source
    $dsStmt = $mysqli->prepare(PageSession::sqlPrefix() . "SELECT DataSource FROM BusinessDirectoryList WHERE Id = ?");
    if (!$dsStmt) throw new Exception("SQL prepare failed: " . $mysqli->error);
    $dsStmt->bind_param("i", $listId);
    $dsStmt->execute();
    $dsRow = $dsStmt->get_result()->fetch_assoc();
    $dsStmt->close();
    if (!$dsRow) throw new Exception("List not found");
    $dataSource = $dsRow['DataSource'] ?? 'Companies Office';
    $isGM = $dataSource === 'Google Maps';

    // Phase 1: Claim a candidate inside a transaction using FOR UPDATE SKIP LOCKED.
    // This prevents multiple threads from picking the same business.
    $mysqli->begin_transaction();

    if ($isGM) {
        $sql = PageSession::sqlPrefix() . "
            SELECT bdlb.Id AS bdlb_id, bdlb.GoogleMapsId AS ref_id,
                   g.name AS business_name, g.website,
                   wd.Filename, wd.Summary, wd.Logo,
                   ST_Y(g.geocode) AS lat, ST_X(g.geocode) AS lng
            FROM BusinessDirectoryListBusiness bdlb
            JOIN google_maps_entities g ON g.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
            JOIN WebsiteDownload wd ON wd.GoogleMapsEntitiesId = CONVERT(bdlb.GoogleMapsId USING utf8mb3) COLLATE utf8mb3_bin
                AND wd.Type = 'Google Maps'
                AND wd.Filename IS NOT NULL AND wd.Filename <> 'N/A'
            WHERE bdlb.BusinessDirectoryListId = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
              AND NOT EXISTS (
                  SELECT 1 FROM BusinessAdditionalContacts bac
                  WHERE bac.gm_id = g.id
              )
            LIMIT 1
            FOR UPDATE SKIP LOCKED
        ";
    } else {
        $sql = PageSession::sqlPrefix() . "
            SELECT bdlb.Id AS bdlb_id, bdlb.NZBN AS ref_id,
                   a.ENTITYNAME AS business_name,
                   (SELECT w2.WEBSITE FROM nzbn_websites w2 WHERE w2.NZBN = a.NZBN LIMIT 1) AS website,
                   wd.Filename, wd.Summary, wd.Logo,
                   ST_Y(a.geocode) AS lat, ST_X(a.geocode) AS lng
            FROM BusinessDirectoryListBusiness bdlb
            JOIN nzbn_registered_office_address a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
            JOIN WebsiteDownload wd ON wd.NZBN = CAST(bdlb.NZBN AS CHAR) AND wd.Type = 'Companies Office'
                AND wd.Filename IS NOT NULL AND wd.Filename <> 'N/A'
            WHERE bdlb.BusinessDirectoryListId = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
              AND NOT EXISTS (
                  SELECT 1 FROM BusinessAdditionalContacts bac
                  WHERE bac.co_nzbn = CAST(bdlb.NZBN AS UNSIGNED)
              )
            LIMIT 1
            FOR UPDATE SKIP LOCKED
        ";
    }

    $stmt = $mysqli->prepare($sql);
    if (!$stmt) { $mysqli->rollback(); throw new Exception("SQL prepare failed: " . $mysqli->error); }
    $stmt->bind_param("i", $listId);
    if (!$stmt->execute()) { $mysqli->rollback(); throw new Exception("Query failed: " . $stmt->error); }
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        $mysqli->commit();
        echo json_encode(['success' => true, 'complete' => true]);
        $mysqli->close();
        exit();
    }

    $bdlbId      = (int)$row['bdlb_id'];
    $refId       = $row['ref_id'];
    $businessName = mb_convert_encoding($row['business_name'], 'UTF-8', 'UTF-8');
    $website     = $row['website'];
    $filename    = $row['Filename'];
    $summary     = $row['Summary'] ?? null;
    $logoBase64  = (!empty($row['Logo'])) ? 'data:image/png;base64,' . base64_encode($row['Logo']) : null;
    $lat         = $row['lat'] !== null ? (float)$row['lat'] : null;
    $lng         = $row['lng'] !== null ? (float)$row['lng'] : null;

    // Immediately insert sentinel to claim this business, then commit to release the row lock.
    // Other threads will now see this sentinel and skip this business.
    $coNzbn = $isGM ? null : (int)$refId;
    $gmId   = $isGM ? $refId : null;
    $claimStmt = $mysqli->prepare("INSERT INTO BusinessAdditionalContacts (co_nzbn, gm_id, value, Type, TimeAdded) VALUES (?, ?, '', 'email', NOW())");
    if ($claimStmt) {
        $claimStmt->bind_param("is", $coNzbn, $gmId);
        $claimStmt->execute();
        $claimStmt->close();
    }
    $mysqli->commit();

    // Helper: return skipped response (sentinel already inserted above)
    $markSkipped = function($reason) use ($mysqli, $businessName) {
        echo json_encode([
            'success'       => true,
            'complete'      => false,
            'status'        => 'skipped',
            'business_name' => $businessName,
            'reason'        => $reason,
        ], JSON_UNESCAPED_UNICODE);
        $mysqli->close();
        exit();
    };

    // Read HTML file
    $filePath = $websiteDir . DIRECTORY_SEPARATOR . $filename;
    if (!is_file($filePath)) {
        $markSkipped('HTML file not found');
    }

    $html = @file_get_contents($filePath);
    if ($html === false) {
        $markSkipped('Cannot read HTML file');
    }

    $prepared = ec_prepare_html($html, $maxHtmlChars);

    // Call LLM
    $llmResult = ec_llm_extract(
        $provider['url'],
        $provider['model'],
        $provider['token'],
        $provider['temperature'] ?? 0.3,
        $provider['max_completion_tokens'] ?? 500,
        $prepared,
        $requestTimeout,
        $connectTimeout
    );

    $emails = [];
    $phones = [];

    if ($llmResult['ok']) {
        $emails = is_array($llmResult['emails']) ? $llmResult['emails'] : [];
        $phones = is_array($llmResult['phones']) ? $llmResult['phones'] : [];

        // Validate emails
        $emails = array_values(array_unique(array_filter($emails, function($e) {
            return filter_var($e, FILTER_VALIDATE_EMAIL) !== false;
        })));

        // Clean phones
        $phones = array_values(array_unique(array_filter($phones, function($p) {
            return preg_match('/[\d]{5,}/', preg_replace('/[\s\-\(\)]+/', '', $p));
        })));
    }

    // Insert real contacts into BusinessAdditionalContacts
    // (sentinel with empty value was already inserted during claim phase)
    $inserted = 0;

    $insertStmt = $mysqli->prepare("INSERT INTO BusinessAdditionalContacts (co_nzbn, gm_id, value, Type, TimeAdded) VALUES (?, ?, ?, ?, NOW())");
    if (!$insertStmt) throw new Exception("SQL prepare failed: " . $mysqli->error);

    foreach ($emails as $email) {
        $type = 'email';
        $insertStmt->bind_param("isss", $coNzbn, $gmId, $email, $type);
        if ($insertStmt->execute()) $inserted++;
    }

    foreach ($phones as $phone) {
        $type = 'phone';
        $insertStmt->bind_param("isss", $coNzbn, $gmId, $phone, $type);
        if ($insertStmt->execute()) $inserted++;
    }
    $insertStmt->close();

    $mysqli->close();

    echo json_encode([
        'success'       => true,
        'complete'      => false,
        'status'        => 'extracted',
        'business_name' => $businessName,
        'website'       => $website,
        'summary'       => $summary,
        'logo'          => $logoBase64,
        'emails'        => $emails,
        'phones'        => $phones,
        'inserted'      => $inserted,
        'lat'           => $lat,
        'lng'           => $lng,
        'llm_error'     => $llmResult['ok'] ? null : ($llmResult['error'] ?? 'Unknown'),
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
