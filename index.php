<?php
/**
 * Business Contact Search - Main Application Entry Point
 */

// Define the base path
define('BASE_PATH', __DIR__);
define('APP_PATH', BASE_PATH . '/app');
define('CONFIG_PATH', BASE_PATH . '/config');
define('PUBLIC_PATH', BASE_PATH . '/public');
define('UPLOADS_PATH', BASE_PATH . '/uploads');

// Load configuration
$config = require CONFIG_PATH . '/bootstrap.php';

// Boot page session tracker (generates GUID, kills zombie queries, logs page load)
require_once APP_PATH . '/models/PageSession.php';

// Calculate the web-based base URL for assets
// SCRIPT_NAME is the path to index.php, e.g., /business-contact-search/index.php
// We need just the directory part: /business-contact-search/
$base_url = dirname($_SERVER['SCRIPT_NAME']);
if ($base_url !== '/') {
    $base_url = rtrim($base_url, '/') . '/';
} else {
    $base_url = '/';
}

// Simple router
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
// Remove the base URL from the request to get just the page part
if ($base_url !== '/') {
    $request_uri = str_replace($base_url, '', $request_uri);
}
$request_uri = trim($request_uri, '/');

// Default to dashboard
if (empty($request_uri)) {
    $request_uri = 'dashboard';
}

// Parse the route
$parts = explode('/', $request_uri);
$page = $parts[0] ?: 'dashboard';

try {
    $pageSession = new PageSession($config);
} catch (DatabaseConnectionException $exception) {
    error_log((string) $exception);
    http_response_code(503);
    header('Cache-Control: no-store');
    header('Retry-After: 60');

    if ($page === 'api') {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['error' => 'Unable to connect to the database. Please try again in a moment.']);
    } else {
        header('Content-Type: text/html; charset=UTF-8');
        include APP_PATH . '/views/database-unavailable.php';
    }
    exit();
}

// Check if this is an API request
if ($page === 'api') {
    // Route API requests to appropriate endpoint files
    array_shift($parts); // Remove 'api' from parts
    $resource = $parts[0] ?? null;
    $action = $parts[1] ?? null;

    if ($resource && $action) {
        $api_file = APP_PATH . "/api/{$resource}/{$action}.php";
        if (file_exists($api_file)) {
            // Schema repair must work even when the page-session table needs repair.
            if ($resource !== 'system' || $action !== 'schema-update') {
                $pageSession->boot("api/{$resource}/{$action}");
            }
            include $api_file;
            exit();
        }
    }

    // API endpoint not found
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'API endpoint not found']);
    exit();
}

// Set up page-specific variables
$current_page = $page;
$title = 'Dashboard';
$content_file = null;
$extra_css = [];
$extra_js = [];

// Route handling
switch ($page) {
    case 'dashboard':
        $title = 'Dashboard';
        $content_file = APP_PATH . '/views/dashboard/index.php';
        break;

    case 'maps':
        $current_subpage = $parts[1] ?? '';
        if ($current_subpage === 'upload') {
            $title = 'Upload Map';
            $content_file = APP_PATH . '/views/maps/upload.php';
        } else {
            $title = 'Manage Maps';
            $content_file = APP_PATH . '/views/maps/manage.php';
            $extra_css[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
            $extra_css[] = $base_url . 'css/biz-tooltip.css';
            $extra_js[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
            $extra_js[] = $base_url . 'js/biz-tooltip.js';
            $extra_js[] = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js';
        }
        break;

    case 'map':
        $title = 'Interactive Map';
        $content_file = APP_PATH . '/views/map/index.php';
        $extra_css[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        $extra_js[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        $extra_js[] = 'https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js';
        break;

    case 'enrichment':
        $title = 'Data Enrichment';
        $content_file = APP_PATH . '/views/enrichment/index.php';
        $extra_css[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        $extra_css[] = $base_url.'css/website-enrichment.css?v='.filemtime(BASE_PATH.'/css/website-enrichment.css');
        $extra_js[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        $extra_js[] = $base_url.'js/website-refresh.js?v='.filemtime(BASE_PATH.'/js/website-refresh.js');
        $extra_js[] = $base_url.'js/website-enrichment-range.js?v='.filemtime(BASE_PATH.'/js/website-enrichment-range.js');
        $extra_js[] = $base_url.'js/enrichment-map-picker.js?v='.filemtime(BASE_PATH.'/js/enrichment-map-picker.js');
        break;

    case 'directory-lists':
        $title = 'Business Directory Lists';
        $content_file = APP_PATH . '/views/directory-lists/index.php';
        $extra_css[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        $extra_css[] = $base_url . 'css/biz-tooltip.css';
        $extra_js[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        $extra_js[] = $base_url . 'js/biz-tooltip.js';
        break;

    case 'directory-contacts':
        $title = 'Directory Contacts';
        $content_file = APP_PATH . '/views/directory-contacts/index.php';
        $extra_css[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        $extra_css[] = $base_url . 'css/biz-tooltip.css';
        $extra_js[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        $extra_js[] = $base_url . 'js/biz-tooltip.js';
        break;

    case 'managed-businesses':
        $title = 'Managed Businesses';
        $content_file = APP_PATH . '/views/managed-businesses/index.php';
        $extra_css[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        $extra_css[] = 'https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css';
        $extra_css[] = $base_url . 'css/managed-businesses.css?v=' . filemtime(BASE_PATH . '/css/managed-businesses.css');
        $extra_js[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        $extra_js[] = 'https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js';
        $extra_js[] = $base_url . 'js/managed-business-comparison.js?v=' . filemtime(BASE_PATH . '/js/managed-business-comparison.js');
        $extra_js[] = $base_url . 'js/managed-business-notes.js?v=' . filemtime(BASE_PATH . '/js/managed-business-notes.js');
        $extra_js[] = $base_url . 'js/managed-business-rescan.js?v=' . filemtime(BASE_PATH . '/js/managed-business-rescan.js');
        break;

    case 'businesses':
        $title = 'Businesses';
        $content_file = APP_PATH . '/views/businesses/index.php';
        $extra_css[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        $extra_css[] = $base_url . 'css/biz-tooltip.css';
        $extra_js[] = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        $extra_js[] = $base_url . 'js/biz-tooltip.js';
        break;

    case 'settings':
        if (($parts[1] ?? '') === 'database-ddl') {
            $title = 'Database DDL';
            $content_file = APP_PATH . '/views/settings/database-ddl.php';
            break;
        }
        $title = 'Configuration';
        $content_file = APP_PATH . '/views/settings/index.php';
        break;

    case 'system-info':
        $title = 'Application Information';
        $content_file = APP_PATH . '/views/system-info/index.php';
        break;

    default:
        http_response_code(404);
        $title = 'Page Not Found';
        $content_file = APP_PATH . '/views/404.php';
        break;
}

// Boot page session for this page render
$pageSession->boot($request_uri);

// Include the main layout
include APP_PATH . '/views/layouts/main.php';
