<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($title) ? $title . ' - ' : ''; ?>Business Contact Search</title>
    <link rel="icon" type="image/svg+xml" href="<?php echo $base_url; ?>images/favicon.svg?v=<?php echo filemtime(BASE_PATH . '/images/favicon.svg'); ?>">
    <link rel="stylesheet" href="<?php echo $base_url; ?>css/style.css?v=<?php echo filemtime(BASE_PATH . '/css/style.css'); ?>">
    <?php if (isset($extra_css)): ?>
        <?php foreach ((array)$extra_css as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <link rel="stylesheet" href="<?php echo $base_url; ?>css/ui.css?v=<?php echo filemtime(BASE_PATH . '/css/ui.css'); ?>">
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    Business Contact Search
                </div>
                <nav>
                    <ul>
                        <li><a href="<?php echo $base_url; ?>" class="<?php echo (isset($current_page) && $current_page === 'dashboard') ? 'active' : ''; ?>">Dashboard</a></li>
                        <li><a href="<?php echo $base_url; ?>maps/upload" class="<?php echo (isset($current_page) && $current_page === 'maps') ? 'active' : ''; ?>">Upload Map</a></li>
                        <li><a href="<?php echo $base_url; ?>map" class="<?php echo (isset($current_page) && $current_page === 'map') ? 'active' : ''; ?>">Map</a></li>
                        <li><a href="<?php echo $base_url; ?>enrichment" class="<?php echo (isset($current_page) && $current_page === 'enrichment') ? 'active' : ''; ?>">Enrichment</a></li>

                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Layout -->
    <div class="layout-wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-section">
                <div class="sidebar-title">Main</div>
                <ul class="sidebar-menu">
                    <li>
                        <a href="<?php echo $base_url; ?>" class="<?php echo (isset($current_page) && $current_page === 'dashboard') ? 'active' : ''; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-3m0 0l7-4 7 4M5 9v10a1 1 0 001 1h12a1 1 0 001-1V9m-9 3l3 3m0 0l3-3m-3 3v-6" />
                            </svg>
                            Dashboard
                        </a>
                    </li>
                </ul>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-title">Map Management</div>
                <ul class="sidebar-menu">
                    <li>
                        <a href="<?php echo $base_url; ?>maps/upload" class="<?php echo (isset($current_page) && $current_page === 'maps' && isset($current_subpage) && $current_subpage === 'upload') ? 'active' : ''; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v3a2 2 0 002 2h12a2 2 0 002-2v-3M12 16V3m-5 5 5-5 5 5" />
                            </svg>
                            Upload Map
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo $base_url; ?>maps" class="<?php echo (isset($current_page) && $current_page === 'maps' && (!isset($current_subpage) || $current_subpage === '')) ? 'active' : ''; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            Manage Maps
                        </a>
                    </li>
                </ul>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-title">Business Data</div>
                <ul class="sidebar-menu">
                    <li>
                        <a href="<?php echo $base_url; ?>map" class="<?php echo (isset($current_page) && $current_page === 'map') ? 'active' : ''; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 003 16.382V5.618a1 1 0 011.447-.894L9 7m0 0l6-4m0 0l6 4m0 0v11.618a1 1 0 01-1.447.894L15 17m0 0l-6 4m6-4v2.5" />
                            </svg>
                            Interactive Map
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo $base_url; ?>businesses" class="<?php echo ($current_page ?? '') === 'businesses' ? 'active' : ''; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5.5m0 0H9m3.5 0V7m0 0h3.5m-3.5 0h1" />
                            </svg>
                            Businesses
                        </a>
                    </li>
                </ul>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-title">Managed Businesses</div>
                <ul class="sidebar-menu"><li><a href="<?php echo $base_url; ?>managed-businesses" class="<?php echo $current_page === 'managed-businesses' ? 'active' : ''; ?>"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>Business List</a></li></ul>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-title">Enrichment</div>
                <ul class="sidebar-menu">
                    <li>
                        <a href="<?php echo $base_url; ?>enrichment" class="<?php echo (isset($current_page) && $current_page === 'enrichment') ? 'active' : ''; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            Data Enrichment
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo $base_url; ?>directory-lists" class="<?php echo (isset($current_page) && $current_page === 'directory-lists') ? 'active' : ''; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                            </svg>
                            Directory Lists
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo $base_url; ?>directory-contacts" class="<?php echo (isset($current_page) && $current_page === 'directory-contacts') ? 'active' : ''; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            Directory Contacts
                        </a>
                    </li>
                </ul>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-title">Integrations</div>
                <ul class="sidebar-menu">
                    <li>
                        <a href="<?php echo $base_url; ?>api" class="">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            API Documentation
                        </a>
                    </li>
                </ul>
            </div>

            <div class="sidebar-section">
                <div class="sidebar-title">Settings</div>
                <ul class="sidebar-menu">
                    <li>
                        <a href="<?php echo $base_url; ?>settings" class="<?php echo (isset($current_page) && $current_page === 'settings' && empty($parts[1])) ? 'active' : ''; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Configuration
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo $base_url; ?>settings/database-ddl" class="<?php echo ($current_page === 'settings' && ($parts[1] ?? '') === 'database-ddl') ? 'active' : ''; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6c0-2 16-2 16 0v12c0 2-16 2-16 0V6zm0 0c0 2 16 2 16 0M4 12c0 2 16 2 16 0" /></svg>
                            Database DDL
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo $base_url; ?>system-info" class="<?php echo (isset($current_page) && $current_page === 'system-info') ? 'active' : ''; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                            </svg>
                            Application Info
                        </a>
                    </li>
                    <li>
                        <button type="button" class="sidebar-schema-button" id="schema-update-button" data-endpoint="<?php echo htmlspecialchars($base_url . 'api/system/schema-update', ENT_QUOTES, 'UTF-8'); ?>" aria-haspopup="dialog">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6c0-2 16-2 16 0v12c0 2-16 2-16 0V6zm0 0c0 2 16 2 16 0M8 12l3 3 5-5" /></svg>
                            <span>Check &amp; update schema</span>
                        </button>
                    </li>
                </ul>
            </div>

        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div id="page-errors" aria-label="Page errors"></div>
            <?php
            // Include the page content
            if (isset($content_file)) {
                include $content_file;
            }
            ?>
        </main>
    </div>

    <dialog id="schema-update-dialog" class="schema-update-dialog" aria-labelledby="schema-update-title">
        <div class="schema-update-header"><h2 id="schema-update-title">Database schema check</h2><button type="button" class="schema-update-close" id="schema-update-close" aria-label="Close schema check">&times;</button></div>
        <div class="schema-update-body">
            <p id="schema-update-status" role="status" aria-live="polite"></p>
            <p class="schema-update-description">Checks the current application schema and adds missing tables, columns, indexes, and declared constraints. Existing data and definitions are preserved.</p>
            <div id="schema-update-results"></div>
        </div>
        <div class="schema-update-footer"><button type="button" class="btn btn-secondary" id="schema-update-retry" hidden>Check again</button><button type="button" class="btn btn-primary" id="schema-update-done">Done</button></div>
    </dialog>

    <!-- Scripts -->
    <script src="<?php echo $base_url; ?>js/page-errors.js?v=<?php echo filemtime(BASE_PATH . '/js/page-errors.js'); ?>"></script>
    <script src="<?php echo $base_url; ?>js/main.js?v=<?php echo filemtime(BASE_PATH . '/js/main.js'); ?>"></script>
    <script src="<?php echo $base_url; ?>js/ui.js?v=<?php echo filemtime(BASE_PATH . '/js/ui.js'); ?>"></script>
    <script src="<?php echo $base_url; ?>js/schema-update.js?v=<?php echo filemtime(BASE_PATH . '/js/schema-update.js'); ?>"></script>
    <?php if (isset($extra_js)): ?>
        <?php foreach ((array)$extra_js as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
