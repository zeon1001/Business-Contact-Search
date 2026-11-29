<?php
/**
 * API endpoint: POST /api/directory-lists/advanced-email-finder
 * Advanced email finder: uses Browserless to render pages, then LLM to find contact page URLs.
 *
 * Flow per business:
 *   1. Render homepage via Browserless → extract emails from rendered HTML
 *   2. If no emails: send rendered HTML to LLM to identify contact page URL
 *   3. If contact URL found: render contact page via Browserless → extract emails
 *   4. Insert any found emails into BusinessAdditionalContacts
 *
 * Returns step-by-step progress for the JS to animate.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../models/PageSession.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

function aef_prepare_html(string $html, int $maxChars): string {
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

function aef_jsonish_extract(string $s): string {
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

/** Render a URL via Browserless and return the full HTML + screenshot (base64). */
function aef_browser_render(string $pageUrl, array $browserConfig, int $timeout = 30): array {
    $host = $browserConfig['host'] ?? 'localhost';
    $port = $browserConfig['port'] ?? 3000;
    $token = $browserConfig['token'] ?? '';

    $baseUrl = "http://{$host}:{$port}";

    $headers = ['Content-Type: application/json'];
    $qs = '';
    if (!empty($token)) {
        $qs = '?token=' . urlencode($token);
    }

    // Detect correct API path prefix by probing known variants
    static $pathPrefix = null;
    if ($pathPrefix === null) {
        $candidates = ['/chromium', '/chrome', ''];
        foreach ($candidates as $prefix) {
            $probeUrl = $baseUrl . $prefix . '/content' . $qs;
            $pch = curl_init($probeUrl);
            curl_setopt_array($pch, [
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_POSTFIELDS     => json_encode(['url' => 'about:blank']),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_CONNECTTIMEOUT => 5,
            ]);
            curl_exec($pch);
            $probeCode = curl_getinfo($pch, CURLINFO_RESPONSE_CODE);
            curl_close($pch);
            if ($probeCode >= 200 && $probeCode < 400) {
                $pathPrefix = $prefix;
                break;
            }
        }
        if ($pathPrefix === null) $pathPrefix = '/chromium'; // default
    }

    $contentPath    = $pathPrefix . '/content';
    $screenshotPath = $pathPrefix . '/screenshot';

    // Get rendered HTML content
    $contentUrl = $baseUrl . $contentPath . $qs;
    $ch = curl_init($contentUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_POSTFIELDS     => json_encode(['url' => $pageUrl]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $html = curl_exec($ch);
    $htmlErr = curl_error($ch);
    $htmlCode = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($html === false || $htmlCode < 200 || $htmlCode >= 400) {
        return ['ok' => false, 'error' => 'Browser render failed: ' . ($htmlErr ?: "HTTP {$htmlCode}"), 'html' => null, 'screenshot' => null];
    }

    // Take screenshot
    $screenshotUrl = $baseUrl . $screenshotPath . $qs;
    $ch2 = curl_init($screenshotUrl);
    curl_setopt_array($ch2, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_POSTFIELDS     => json_encode(['url' => $pageUrl]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $screenshotRaw = curl_exec($ch2);
    $ssCode = curl_getinfo($ch2, CURLINFO_RESPONSE_CODE);
    curl_close($ch2);

    $screenshot = null;
    if ($screenshotRaw !== false && $ssCode >= 200 && $ssCode < 400 && strlen($screenshotRaw) > 100) {
        $screenshot = 'data:image/png;base64,' . base64_encode($screenshotRaw);
    }

    return ['ok' => true, 'html' => $html, 'screenshot' => $screenshot, 'error' => null];
}

/** Extract emails from HTML using regex. */
function aef_extract_emails_from_html(string $html): array {
    $emails = [];
    // mailto: links
    if (preg_match_all('/mailto:([^\s"\'<>?]+)/i', $html, $m)) {
        $emails = array_merge($emails, $m[1]);
    }
    // General email pattern
    if (preg_match_all('/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/', $html, $m)) {
        $emails = array_merge($emails, $m[0]);
    }
    // Validate and deduplicate
    $emails = array_values(array_unique(array_filter($emails, function($e) {
        $e = trim($e, '.');
        return filter_var($e, FILTER_VALIDATE_EMAIL) !== false
            && !preg_match('/(example\.com|test\.com|sentry|wixpress|googleapis)/i', $e);
    })));
    return $emails;
}

/** Ask LLM to find contact page URL from rendered homepage HTML. */
function aef_llm_find_contact_url(string $llmUrl, string $model, string $token, float $temperature, string $html, string $websiteUrl, int $timeout, int $connectTimeout): array {
    $prepared = aef_prepare_html($html, 10000);

    $prompt = "You are given the rendered HTML of a company's homepage at: {$websiteUrl}\n\n" .
        "Task: Find the URL of the page most likely to contain email addresses or a contact form.\n" .
        "Look for links labeled 'Contact', 'Contact Us', 'Get in Touch', 'About', 'About Us', or similar.\n" .
        "Return ONLY a JSON object with key: contact_url (full absolute URL, or null if not found).\n\n" .
        "[HTML START]\n{$prepared}\n[HTML END]";

    $payload = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => 'You are a precise URL extractor. Return ONLY JSON with key "contact_url" (absolute URL string or null). Never invent URLs that are not in the HTML.'],
            ['role' => 'user', 'content' => [['type' => 'text', 'text' => $prompt]]],
        ],
        'stream' => false,
        'temperature' => $temperature,
        'max_completion_tokens' => 200,
    ];

    $ch = curl_init($llmUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Authorization: Bearer ' . $token],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_CONNECTTIMEOUT => $connectTimeout,
    ]);

    $resp = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        return ['ok' => false, 'error' => "cURL: {$err}", 'contact_url' => null];
    }

    $json = json_decode($resp, true);
    $content = $json['choices'][0]['message']['content'] ?? '';
    $clean = aef_jsonish_extract($content);
    $parsed = json_decode($clean, true);

    $contactUrl = null;
    if (is_array($parsed) && !empty($parsed['contact_url'])) {
        $contactUrl = $parsed['contact_url'];
    } elseif (preg_match('/"contact_url"\s*:\s*"([^"]+)"/i', $clean, $m)) {
        $contactUrl = $m[1];
    }

    // Validate URL
    if ($contactUrl && filter_var($contactUrl, FILTER_VALIDATE_URL) === false) {
        // Try making it absolute
        $parts = parse_url($websiteUrl);
        $base = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '');
        if (strpos($contactUrl, '/') === 0) {
            $contactUrl = $base . $contactUrl;
        } elseif (strpos($contactUrl, 'http') !== 0) {
            $contactUrl = $base . '/' . ltrim($contactUrl, '/');
        }
        if (filter_var($contactUrl, FILTER_VALIDATE_URL) === false) {
            $contactUrl = null;
        }
    }

    return ['ok' => true, 'contact_url' => $contactUrl];
}

// ---- Main endpoint ----
try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    $input = json_decode(file_get_contents('php://input'), true);

    $listId      = isset($input['list_id']) ? (int)$input['list_id'] : 0;
    $providerIdx = isset($input['provider']) ? (int)$input['provider'] : 0;

    if ($listId <= 0) throw new Exception("List ID is required");

    $browserConfig = $config['browser'] ?? [];
    if (empty($browserConfig['host'])) throw new Exception("Browser not configured");

    $providers = $config['llm']['providers'] ?? [];
    if (!isset($providers[$providerIdx])) throw new Exception("LLM provider not configured");
    $provider = $providers[$providerIdx];

    $weConfig = $config['website_enrichment'] ?? [];
    $requestTimeout = $weConfig['request_timeout'] ?? 25;
    $connectTimeout = $weConfig['connect_timeout'] ?? 5;

    $mysqli = new mysqli(
        $config['database']['host'], $config['database']['user'],
        $config['database']['pass'], $config['database']['db'], $config['database']['port']
    );
    if ($mysqli->connect_errno) throw new Exception("Database connection failed");

    // Determine data source
    $dsStmt = $mysqli->prepare(PageSession::sqlPrefix() . "SELECT DataSource FROM BusinessDirectoryList WHERE Id = ?");
    $dsStmt->bind_param("i", $listId);
    $dsStmt->execute();
    $dsRow = $dsStmt->get_result()->fetch_assoc();
    $dsStmt->close();
    if (!$dsRow) throw new Exception("List not found");
    $isGM = ($dsRow['DataSource'] ?? 'Companies Office') === 'Google Maps';

    // Find next candidate: has a downloaded website, not yet processed by AEF
    $mysqli->begin_transaction();

    if ($isGM) {
        $sql = PageSession::sqlPrefix() . "
            SELECT bdlb.Id AS bdlb_id, bdlb.GoogleMapsId AS ref_id,
                   g.name AS business_name, g.website,
                   ST_Y(g.geocode) AS lat, ST_X(g.geocode) AS lng
            FROM BusinessDirectoryListBusiness bdlb
            JOIN google_maps_entities g ON g.id = bdlb.GoogleMapsId COLLATE utf8mb4_unicode_ci
            JOIN WebsiteDownload wd ON wd.GoogleMapsEntitiesId = CONVERT(bdlb.GoogleMapsId USING utf8mb3) COLLATE utf8mb3_bin
                AND wd.Type = 'Google Maps'
                AND wd.Filename IS NOT NULL AND wd.Filename <> 'N/A'
            WHERE bdlb.BusinessDirectoryListId = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
              AND g.website IS NOT NULL AND g.website <> ''
              AND NOT EXISTS (
                  SELECT 1 FROM BusinessAdditionalContacts bac
                  WHERE bac.gm_id = g.id AND bac.Type = 'email' AND bac.value LIKE 'aef:%'
              )
            LIMIT 1
            FOR UPDATE SKIP LOCKED
        ";
    } else {
        $sql = PageSession::sqlPrefix() . "
            SELECT bdlb.Id AS bdlb_id, bdlb.NZBN AS ref_id,
                   a.ENTITYNAME AS business_name,
                   (SELECT w2.WEBSITE FROM nzbn_websites w2 WHERE w2.NZBN = a.NZBN LIMIT 1) AS website,
                   ST_Y(a.geocode) AS lat, ST_X(a.geocode) AS lng
            FROM BusinessDirectoryListBusiness bdlb
            JOIN nzbn_registered_office_address a ON a.NZBN = CAST(bdlb.NZBN AS UNSIGNED)
            JOIN WebsiteDownload wd ON wd.NZBN = CAST(bdlb.NZBN AS CHAR) AND wd.Type = 'Companies Office'
                AND wd.Filename IS NOT NULL AND wd.Filename <> 'N/A'
            WHERE bdlb.BusinessDirectoryListId = ?
              AND (bdlb.Deleted = 0 OR bdlb.Deleted IS NULL)
              AND NOT EXISTS (
                  SELECT 1 FROM BusinessAdditionalContacts bac
                  WHERE bac.co_nzbn = CAST(bdlb.NZBN AS UNSIGNED) AND bac.Type = 'email' AND bac.value LIKE 'aef:%'
              )
            LIMIT 1
            FOR UPDATE SKIP LOCKED
        ";
    }

    $stmt = $mysqli->prepare($sql);
    if (!$stmt) { $mysqli->rollback(); throw new Exception("SQL prepare failed: " . $mysqli->error); }
    $stmt->bind_param("i", $listId);
    if (!$stmt->execute()) { $mysqli->rollback(); throw new Exception("Query failed"); }
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row || empty($row['website'])) {
        $mysqli->commit();
        echo json_encode(['success' => true, 'complete' => true]);
        $mysqli->close();
        exit();
    }

    $refId = $row['ref_id'];
    $businessName = mb_convert_encoding($row['business_name'], 'UTF-8', 'UTF-8');
    $website = $row['website'];
    $lat = $row['lat'] !== null ? (float)$row['lat'] : null;
    $lng = $row['lng'] !== null ? (float)$row['lng'] : null;
    $coNzbn = $isGM ? null : (int)$refId;
    $gmId = $isGM ? $refId : null;

    // Insert sentinel to claim
    $claimStmt = $mysqli->prepare("INSERT INTO BusinessAdditionalContacts (co_nzbn, gm_id, value, Type, TimeAdded) VALUES (?, ?, 'aef:processing', 'email', NOW())");
    $claimStmt->bind_param("is", $coNzbn, $gmId);
    $claimStmt->execute();
    $sentinelId = $claimStmt->insert_id;
    $claimStmt->close();
    $mysqli->commit();

    $steps = [];
    $foundEmails = [];

    // Normalize URL
    $url = $website;
    if (strpos($url, 'http') !== 0) $url = 'https://' . $url;

    // Step 1: Render homepage
    $renderResult = aef_browser_render($url, $browserConfig, 30);
    $steps[] = [
        'step'       => 'render_homepage',
        'url'        => $url,
        'screenshot' => $renderResult['screenshot'],
        'success'    => $renderResult['ok'],
        'error'      => $renderResult['error'],
    ];

    if ($renderResult['ok'] && $renderResult['html']) {
        $foundEmails = aef_extract_emails_from_html($renderResult['html']);
        $steps[count($steps) - 1]['emails_found'] = $foundEmails;
    }

    $contactUrl = null;

    // Step 2: If no emails, ask LLM for contact page
    if (empty($foundEmails) && $renderResult['ok'] && $renderResult['html']) {
        $llmResult = aef_llm_find_contact_url(
            $provider['url'], $provider['model'], $provider['token'],
            $provider['temperature'] ?? 0.3,
            $renderResult['html'], $url,
            $requestTimeout, $connectTimeout
        );
        $contactUrl = $llmResult['contact_url'] ?? null;
        $steps[] = [
            'step'        => 'llm_find_contact',
            'contact_url' => $contactUrl,
            'success'     => $llmResult['ok'],
            'error'       => $llmResult['error'] ?? null,
        ];
    }

    // Step 3: Render contact page if found
    if (empty($foundEmails) && $contactUrl) {
        $contactRender = aef_browser_render($contactUrl, $browserConfig, 30);
        $steps[] = [
            'step'       => 'render_contact',
            'url'        => $contactUrl,
            'screenshot' => $contactRender['screenshot'],
            'success'    => $contactRender['ok'],
            'error'      => $contactRender['error'],
        ];

        if ($contactRender['ok'] && $contactRender['html']) {
            $foundEmails = aef_extract_emails_from_html($contactRender['html']);
            $steps[count($steps) - 1]['emails_found'] = $foundEmails;
        }
    }

    // Insert found emails
    $inserted = 0;
    if (!empty($foundEmails)) {
        $insStmt = $mysqli->prepare("INSERT INTO BusinessAdditionalContacts (co_nzbn, gm_id, value, Type, TimeAdded) VALUES (?, ?, ?, 'email', NOW())");
        foreach ($foundEmails as $email) {
            $insStmt->bind_param("iss", $coNzbn, $gmId, $email);
            if ($insStmt->execute()) $inserted++;
        }
        $insStmt->close();
    }

    // Update sentinel: mark as completed (change from 'aef:processing' to 'aef:done')
    $updStmt = $mysqli->prepare("UPDATE BusinessAdditionalContacts SET value = 'aef:done' WHERE Id = ?");
    $updStmt->bind_param("i", $sentinelId);
    $updStmt->execute();
    $updStmt->close();

    $mysqli->close();

    echo json_encode([
        'success'       => true,
        'complete'      => false,
        'business_name' => $businessName,
        'website'       => $website,
        'lat'           => $lat,
        'lng'           => $lng,
        'emails'        => $foundEmails,
        'inserted'      => $inserted,
        'steps'         => $steps,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
