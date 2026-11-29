<?php
/**
 * API endpoint: GET /api/directory-contacts/export-csv
 * Streams a CSV download of contacts with all available data.
 *
 * Params: ids (comma-separated) OR list_id + filters + search
 */

try {
    $config = require __DIR__ . '/../../../config/bootstrap.php';
    require_once __DIR__ . '/../../models/DirectoryContacts.php';

    $model = new DirectoryContacts($config);
    $contacts = $model->getExportData($_GET);
    $model->close();

    $filename = 'contacts-export-' . date('Y-m-d-His') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, no-store, must-revalidate');

    $out = fopen('php://output', 'w');

    // Write UTF-8 BOM for Excel compatibility
    fwrite($out, "\xEF\xBB\xBF");

    // Header row
    fputcsv($out, [
        'Business Name',
        'NZBN',
        'First Name',
        'Last Name',
        'Full Name',
        'Title',
        'Seniority',
        'Departments',
        'City',
        'State',
        'Country',
        'Email',
        'Email Status',
        'Direct Phone',
        'Phone Status',
        'LinkedIn URL',
        'Twitter URL',
        'Facebook URL',
        'GitHub URL',
        'Apollo Organization',
        'Enriched',
    ]);

    foreach ($contacts as $row) {
        fputcsv($out, [
            $row['business_name'],
            $row['nzbn'],
            $row['first_name'],
            $row['last_name'],
            $row['full_name'],
            $row['title'],
            $row['seniority'],
            $row['departments'],
            $row['city'],
            $row['state'],
            $row['country'],
            $row['email'],
            $row['email_status'],
            $row['direct_phone'],
            $row['phone_status'],
            $row['linkedin_url'],
            $row['twitter_url'],
            $row['facebook_url'],
            $row['github_url'],
            $row['org_name'],
            $row['enriched'],
        ]);
    }

    fclose($out);

} catch (Exception $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
