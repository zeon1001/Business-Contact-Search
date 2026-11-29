<?php
require_once __DIR__ . '/../../models/PageSession.php';
/**
 * API endpoint: POST /api/businesses/find-contacts
 * Scans a business's downloaded website (+ linked contact/about/team pages)
 * via LLM to extract people's contact details.
 *
 * Request body (JSON):
 *   id       - NZBN (Companies Office) or Google Maps entity ID
 *   type     - 'Companies Office' or 'Google Maps'
 *   provider - LLM provider index (optional, default 0)
 *
 * Response:
 *   { success, business_name, pages_checked, contacts: [{ name, role, email, phone }] }
 */

header('Content-Type: application/json');

// ---- Helper functions ----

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

function jsonish_extract(string $s): string {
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

function normalize_url(string $raw): ?string {
    $u = trim($raw);
    if ($u === '' || strcasecmp($u, 'No website') === 0) return null;
    if (!preg_match('~^https?://~i', $u)) $u = 'https://' . $u;
    $p = parse_url($u);
    if (!$p || empty($p['host'])) return null;
    if (empty($p['path'])) $u .= '/';
    return $u;
}

function business_name_variants(string $businessName): array {
    $variants = [];
    $add = static function(string $value) use (&$variants): void {
        $value = trim(preg_replace('/\s+/u', ' ', $value));
        if ($value === '') return;
        foreach ($variants as $variant) {
            if (mb_strtolower($variant, 'UTF-8') === mb_strtolower($value, 'UTF-8')) return;
        }
        $variants[] = $value;
    };

    $add($businessName);
    $withoutSuffix = preg_replace('/(?:,?\s+(?:limited|ltd\.?|incorporated|inc\.?|corporation|corp\.?))+$/iu', '', trim($businessName));
    if ($withoutSuffix !== trim($businessName)) $add($withoutSuffix);

    foreach (array_values($variants) as $variant) {
        if (preg_match('/\blimited$/iu', $variant)) $add(preg_replace('/\blimited$/iu', 'Ltd', $variant));
        elseif (preg_match('/\bltd\.?$/iu', $variant)) $add(preg_replace('/\bltd\.?$/iu', 'Limited', $variant));
        if (strpos($variant, '&') !== false) $add(str_replace('&', 'and', $variant));
        if (preg_match('/[^\p{L}\p{N}\s&]/u', $variant)) {
            $add(preg_replace('/[^\p{L}\p{N}&]+/u', ' ', $variant));
        }
    }

    return array_slice($variants, 0, 6);
}

function resolve_url(string $href, string $baseUrl): ?string {
    $href = trim($href);
    if ($href === '' || $href[0] === '#') return null;
    // Skip non-http schemes
    if (preg_match('~^(mailto|tel|javascript|data):~i', $href)) return null;
    // Skip file downloads and images
    if (preg_match('~\.(pdf|doc|docx|xls|xlsx|zip|rar|jpg|jpeg|png|gif|svg|mp4|mp3)$~i', $href)) return null;

    $baseParts = parse_url($baseUrl);
    $baseHost = strtolower($baseParts['host'] ?? '');
    $baseScheme = $baseParts['scheme'] ?? 'https';

    // Already absolute
    if (preg_match('~^https?://~i', $href)) {
        $hrefParts = parse_url($href);
        $hrefHost = strtolower($hrefParts['host'] ?? '');
        // Same-domain only
        if ($hrefHost !== $baseHost) return null;
        return $href;
    }
    // Protocol-relative
    if (str_starts_with($href, '//')) {
        $hrefParts = parse_url("https:$href");
        if (strtolower($hrefParts['host'] ?? '') !== $baseHost) return null;
        return "$baseScheme:$href";
    }
    // Absolute path
    if (str_starts_with($href, '/')) {
        return "$baseScheme://$baseHost$href";
    }
    // Relative path
    $path = $baseParts['path'] ?? '/';
    $dir = rtrim(dirname($path), '/');
    return "$baseScheme://$baseHost$dir/$href";
}

function extract_contact_links(string $html, string $baseUrl): array {
    $keywords = [
        'contact', 'about', 'team', 'staff', 'people', 'our-team',
        'our-people', 'meet-the-team', 'meet-our-team', 'leadership',
        'management', 'who-we-are', 'about-us', 'contact-us',
    ];

    $links = [];
    $doc = new DOMDocument();
    @$doc->loadHTML($html, LIBXML_NOERROR);

    // Check for <base href> tag
    $bases = $doc->getElementsByTagName('base');
    if ($bases->length > 0) {
        $baseHref = $bases->item(0)->getAttribute('href');
        if (!empty($baseHref)) {
            $resolved = resolve_url($baseHref, $baseUrl);
            if ($resolved) $baseUrl = $resolved;
        }
    }

    $anchors = $doc->getElementsByTagName('a');
    foreach ($anchors as $a) {
        $href = $a->getAttribute('href');
        if (empty($href)) continue;

        $hrefLower = strtolower($href);
        $textLower = strtolower(trim($a->textContent));
        $matched = false;

        foreach ($keywords as $kw) {
            if (strpos($hrefLower, $kw) !== false || strpos($textLower, $kw) !== false) {
                $matched = true;
                break;
            }
        }

        if ($matched) {
            $resolved = resolve_url($href, $baseUrl);
            if ($resolved && !in_array($resolved, $links)) {
                $links[] = $resolved;
            }
        }
    }

    return array_slice($links, 0, 5);
}

function fetch_page(string $url, int $timeout): ?string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER  => true,
        CURLOPT_FOLLOWLOCATION  => true,
        CURLOPT_MAXREDIRS       => 5,
        CURLOPT_CONNECTTIMEOUT  => $timeout,
        CURLOPT_TIMEOUT         => $timeout,
        CURLOPT_USERAGENT       => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
        CURLOPT_ACCEPT_ENCODING => '',
        CURLOPT_SSL_VERIFYPEER  => false,
        CURLOPT_SSL_VERIFYHOST  => 0,
        CURLOPT_COOKIEFILE      => '',
        CURLOPT_HTTPHEADER      => [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language: en-US,en;q=0.9',
        ],
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($body === false || $code >= 400) return null;
    return $body;
}

function llm_find_contacts(string $url, string $model, string $token,
    float $temperature, int $maxTokens, string $combinedHtml,
    string $businessName, int $timeout, int $connectTimeout): array
{
    $systemPrompt = 'You are a contact information extraction specialist. '
        . 'Return ONLY a JSON array of contact objects. Each object must have '
        . 'keys: "name", "role", "email", "phone". Use null for unknown fields. '
        . 'Only include real people with at least a name and one other field.';

    $nameVariants = json_encode(business_name_variants($businessName), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $userPrompt = "Extract all contact information for people associated with the business represented by these name variants: "
        . "{$nameVariants}.\n"
        . "These variants may differ in legal suffixes (such as Ltd/Limited), punctuation, spacing, or minor spelling. "
        . "Use the website's own business name, trading name, or branding when it clearly identifies the same business; do not include unrelated people or infer a match from a name alone.\n\n"
        . "Look for: staff names, job titles/roles, email addresses, phone numbers.\n"
        . "Return a JSON array of objects with keys: name, role, email, phone.\n"
        . "If no contacts are found, return an empty array [].\n\n"
        . "[HTML START]\n{$combinedHtml}\n[HTML END]";

    $payload = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => [['type' => 'text', 'text' => $userPrompt]]],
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
        return ['ok' => false, 'error' => "cURL error: {$err}", 'code' => $code];
    }

    $json = json_decode($resp, true);
    $content = $json['choices'][0]['message']['content'] ?? '';
    $clean = jsonish_extract($content);
    $parsed = json_decode($clean, true);

    if (is_array($parsed)) {
        // Could be a direct array or wrapped in a key
        if (isset($parsed[0]) || empty($parsed)) {
            return ['ok' => true, 'contacts' => $parsed];
        }
        // Check for a wrapper key like "contacts"
        if (isset($parsed['contacts']) && is_array($parsed['contacts'])) {
            return ['ok' => true, 'contacts' => $parsed['contacts']];
        }
        // Single contact object — wrap in array
        if (isset($parsed['name'])) {
            return ['ok' => true, 'contacts' => [$parsed]];
        }
    }

    // Fallback: empty result
    return ['ok' => true, 'contacts' => [], 'note' => 'Could not parse LLM response'];
}

// ---- Main endpoint logic ----

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    $weConfig = $config['website_enrichment'];

    $input = json_decode(file_get_contents('php://input'), true);
    $entityId    = isset($input['id']) ? trim($input['id']) : '';
    $type        = isset($input['type']) ? trim($input['type']) : 'Companies Office';
    $providerIdx = isset($input['provider']) ? (int)$input['provider'] : 0;

    if ($entityId === '') {
        throw new Exception('Missing required field: id');
    }
    if (!in_array($type, ['Companies Office', 'Google Maps'])) {
        throw new Exception('Invalid type: must be "Companies Office" or "Google Maps"');
    }

    $providers = $config['llm']['providers'] ?? [];
    if (!isset($providers[$providerIdx])) {
        throw new Exception("LLM provider index {$providerIdx} not found");
    }
    $provider = $providers[$providerIdx];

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

    // Look up the WebsiteDownload record
    $idCol = $type === 'Google Maps' ? 'GoogleMapsEntitiesId' : 'NZBN';
    $stmt = $mysqli->prepare(PageSession::sqlPrefix() .
        "SELECT Filename, Summary FROM WebsiteDownload WHERE $idCol = ? AND Type = ? LIMIT 1");
    $stmt->bind_param('ss', $entityId, $type);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if (!$row) {
        throw new Exception('No download record found for this business');
    }

    $filename = $row['Filename'];
    if (empty($filename) || $filename === 'N/A') {
        throw new Exception('Website has not been downloaded for this business');
    }

    $summary = $row['Summary'] ?? '';
    if (empty($summary) || $summary === 'N/A') {
        throw new Exception('Business has not been enriched yet');
    }

    // Get website URL for resolving relative links
    $websiteUrl = '';
    if ($type === 'Google Maps') {
        $wStmt = $mysqli->prepare(PageSession::sqlPrefix() .
            "SELECT website FROM google_maps_entities WHERE id = ? LIMIT 1");
        $wStmt->bind_param('s', $entityId);
    } else {
        $wStmt = $mysqli->prepare(PageSession::sqlPrefix() .
            "SELECT WEBSITE FROM nzbn_websites WHERE NZBN = ? LIMIT 1");
        $wStmt->bind_param('s', $entityId);
    }
    $wStmt->execute();
    $wResult = $wStmt->get_result();
    $wRow = $wResult->fetch_assoc();
    $wStmt->close();

    if ($wRow) {
        $websiteUrl = normalize_url($wRow['website'] ?? $wRow['WEBSITE'] ?? '') ?? '';
    }

    // Get business name
    $businessName = '';
    if ($type === 'Google Maps') {
        $nStmt = $mysqli->prepare(PageSession::sqlPrefix() .
            "SELECT name FROM google_maps_entities WHERE id = ? LIMIT 1");
        $nStmt->bind_param('s', $entityId);
    } else {
        $nStmt = $mysqli->prepare(PageSession::sqlPrefix() .
            "SELECT ENTITYNAME FROM nzbn_registered_office_address WHERE NZBN = ? LIMIT 1");
        $nStmt->bind_param('s', $entityId);
    }
    $nStmt->execute();
    $nResult = $nStmt->get_result();
    $nRow = $nResult->fetch_assoc();
    $nStmt->close();
    $businessName = mb_convert_encoding($nRow['name'] ?? $nRow['ENTITYNAME'] ?? '', 'UTF-8', 'UTF-8');

    $mysqli->close();

    // Read homepage HTML
    $filePath = $weConfig['website_dir'] . DIRECTORY_SEPARATOR . $filename;
    if (!is_file($filePath)) {
        throw new Exception('Downloaded HTML file not found');
    }
    $homepageHtml = @file_get_contents($filePath);
    if ($homepageHtml === false) {
        throw new Exception('Cannot read downloaded HTML file');
    }

    // Extract contact-related links
    $contactLinks = [];
    if (!empty($websiteUrl)) {
        $contactLinks = extract_contact_links($homepageHtml, $websiteUrl);
    }

    // Download linked contact/about/team pages
    $subpageHtmls = [];
    foreach ($contactLinks as $link) {
        $pageHtml = fetch_page($link, 10);
        if ($pageHtml !== null && strlen($pageHtml) > 100) {
            $subpageHtmls[] = $pageHtml;
        }
    }

    // Combine all HTML content
    $combinedHtml = $homepageHtml;
    foreach ($subpageHtmls as $spHtml) {
        $combinedHtml .= "\n\n--- ADDITIONAL PAGE ---\n\n" . $spHtml;
    }

    // Clean and truncate (24000 chars — 2x normal limit for multiple pages)
    $maxChars = ($weConfig['max_html_chars'] ?? 12000) * 2;
    $prepared = prepare_html_payload($combinedHtml, $maxChars);

    // Call LLM with contact-finding prompt (override max_completion_tokens to 2000)
    $maxTokens = max(2000, $provider['max_completion_tokens'] ?? 200);
    $llmResult = llm_find_contacts(
        $provider['url'],
        $provider['model'],
        $provider['token'],
        $provider['temperature'] ?? 1,
        $maxTokens,
        $prepared,
        $businessName,
        $weConfig['request_timeout'] ?? 25,
        $weConfig['connect_timeout'] ?? 5
    );

    if (!$llmResult['ok']) {
        throw new Exception('LLM error: ' . ($llmResult['error'] ?? 'Unknown'));
    }

    // Validate contacts: each must have at least a name + one other field
    $contacts = [];
    foreach ($llmResult['contacts'] as $c) {
        if (!is_array($c)) continue;
        $name = trim($c['name'] ?? '');
        if ($name === '') continue;
        $role = trim($c['role'] ?? $c['title'] ?? '');
        $email = trim($c['email'] ?? '');
        $phone = trim($c['phone'] ?? '');
        // Must have name + at least one other field
        if ($role === '' && $email === '' && $phone === '') continue;
        $contacts[] = [
            'name'  => $name,
            'role'  => $role ?: null,
            'email' => $email ?: null,
            'phone' => $phone ?: null,
        ];
    }

    echo json_encode([
        'success'       => true,
        'business_name' => $businessName,
        'pages_checked' => 1 + count($subpageHtmls),
        'contacts'      => $contacts,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
