<?php
/**
 * API endpoint: POST /api/enrichment/geocode
 * Geocodes a single business.
 *
 * Request body (JSON) — batch mode (preferred):
 *   nzbn       - NZBN to geocode (skips SELECT when provided)
 *   entityname - Business name
 *   address1..4, postcode, country - Address fields
 *
 * Request body (JSON) — legacy filter mode:
 *   postcodes - Comma-separated postcodes (optional)
 *   suburb    - Substring match for ADDRESS2 (optional)
 *   city      - Substring match for ADDRESS3 (optional)
 */

header('Content-Type: application/json');

/**
 * Attempt to geocode an address via local Nominatim.
 * Returns "lat,lon" string on success, null on failure.
 */
function tryGeocode($address, $geocodingBaseUrl = 'http://localhost:8080') {
    $encoded = urlencode($address);
    $base = rtrim($geocodingBaseUrl, '/');
    $url = "{$base}/search?q={$encoded}&format=json&limit=1";

    $context = stream_context_create([
        'http' => [
            'timeout' => 10,
            'method'  => 'GET',
        ]
    ]);

    $response = @file_get_contents($url, false, $context);
    if ($response === false) return null;

    $data = json_decode($response, true);
    if (!empty($data) && isset($data[0]['lat']) && isset($data[0]['lon'])) {
        return $data[0]['lat'] . "," . $data[0]['lon'];
    }
    return null;
}

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/PageSession.php';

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

    // Parse JSON body
    $input = json_decode(file_get_contents('php://input'), true);

    if (!empty($input['nzbn'])) {
        // Batch mode: row data provided directly, skip SELECT
        $row = [
            'NZBN'     => $input['nzbn'],
            'ENTITYNAME' => $input['entityname'] ?? '',
            'ADDRESS1' => $input['address1'] ?? '',
            'ADDRESS2' => $input['address2'] ?? '',
            'ADDRESS3' => $input['address3'] ?? '',
            'ADDRESS4' => $input['address4'] ?? '',
            'POSTCODE' => $input['postcode'] ?? '',
            'COUNTRY'  => $input['country'] ?? '',
        ];
    } else {
        // Legacy filter mode: SELECT a candidate from the database
        $postcodes = isset($input['postcodes']) ? trim($input['postcodes']) : '';
        $suburb    = isset($input['suburb'])    ? trim($input['suburb'])    : '';
        $city      = isset($input['city'])      ? trim($input['city'])      : '';

        $where = ["geocode IS NULL AND geocode_failed = 0"];
        $params = [];
        $types = '';
        $filterConditions = [];

        if (!empty($postcodes)) {
            $codes = array_map('trim', explode(',', $postcodes));
            $codes = array_filter($codes);
            if (count($codes) > 0) {
                $placeholders = implode(',', array_fill(0, count($codes), '?'));
                $filterConditions[] = "POSTCODE IN ($placeholders)";
                foreach ($codes as $code) {
                    $params[] = $code;
                    $types .= 's';
                }
            }
        }

        if (!empty($suburb)) {
            $filterConditions[] = "ADDRESS2 LIKE ?";
            $params[] = '%' . $suburb . '%';
            $types .= 's';
        }

        if (!empty($city)) {
            $filterConditions[] = "ADDRESS3 LIKE ?";
            $params[] = '%' . $city . '%';
            $types .= 's';
        }

        if (count($filterConditions) > 0) {
            $where[] = '(' . implode(' OR ', $filterConditions) . ')';
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT * FROM nzbn_registered_office_address WHERE $whereClause LIMIT 20";

        $stmt = $mysqli->prepare(PageSession::sqlPrefix() . $sql);
        if (!$stmt) {
            throw new Exception("SQL prepare failed: " . $mysqli->error);
        }

        if (!empty($types)) {
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            throw new Exception("Select query failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $row = !empty($rows) ? $rows[array_rand($rows)] : null;
        $stmt->close();

        if (!$row) {
            echo json_encode([
                'success'  => true,
                'complete' => true,
                'message'  => 'No more un-geocoded businesses matching filters.',
            ]);
            $mysqli->close();
            exit();
        }
    }

    // Build full address string
    $addressParts = [
        $row['ADDRESS1'], $row['ADDRESS2'],
        $row['ADDRESS3'], $row['ADDRESS4'],
        $row['POSTCODE'], $row['COUNTRY']
    ];
    $address = implode(", ", array_filter($addressParts));

    // Attempt geocode
    $geocodingUrl = $config['geocoding']['url'] ?? 'http://localhost:8080';
    $geocode = tryGeocode($address, $geocodingUrl);

    // Fallback: regex cleanup and retry (mirrors geocode_update.php)
    $usedFallback = false;
    if ($geocode === null && !empty($addressParts[0])) {
        $cleanedParts = $addressParts;
        $cleanedParts[0] = preg_replace(
            '/^\s*((\d+(st|nd|rd|th)\s+Floor)|Floor\s*\d+|Level\s*\d+|Unit\s*[A-Za-z0-9]+|Suite\s*\d+|Flat\s*\d+)\s*,?\s*/i',
            '',
            $cleanedParts[0]
        );
        $cleanedAddress = implode(", ", array_filter($cleanedParts));

        if ($cleanedAddress !== $address) {
            $geocode = tryGeocode($cleanedAddress, $geocodingUrl);
            if ($geocode !== null) {
                $usedFallback = true;
            }
        }
    }

    // Determine status
    $status = 'failed';
    $lat = null;
    $lon = null;

    if ($geocode !== null) {
        $status = $usedFallback ? 'fallback' : 'success';
        $parts = explode(',', $geocode);
        $lat = (float)$parts[0];
        $lon = (float)$parts[1];
    }

    // Update database: store POINT geometry on success, or mark as failed
    if ($lat !== null && $lon !== null) {
        $wktPoint = 'POINT(' . $lon . ' ' . $lat . ')';
        $update = $mysqli->prepare("UPDATE nzbn_registered_office_address SET geocode = ST_GeomFromText(?), geocode_failed = 0 WHERE NZBN = ?");
        $update->bind_param("ss", $wktPoint, $row['NZBN']);
    } else {
        $update = $mysqli->prepare("UPDATE nzbn_registered_office_address SET geocode_failed = 1 WHERE NZBN = ?");
        $update->bind_param("s", $row['NZBN']);
    }
    if (!$update->execute()) {
        throw new Exception("Failed to update: " . $update->error);
    }
    $update->close();

    $mysqli->close();

    echo json_encode([
        'success'       => true,
        'complete'      => false,
        'status'        => $status,
        'nzbn'          => $row['NZBN'],
        'business_name' => mb_convert_encoding($row['ENTITYNAME'] ?? '', 'UTF-8', 'UTF-8'),
        'address'       => mb_convert_encoding($address, 'UTF-8', 'UTF-8'),
        'lat'           => $lat,
        'lon'           => $lon,
        'geocode'       => ($lat !== null) ? "{$lat},{$lon}" : null,
        'used_fallback' => $usedFallback,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
    ]);
}
