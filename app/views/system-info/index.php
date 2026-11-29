<style>
/* Usage bar charts */
.usage-bar-container { margin-bottom: 24px; }
.usage-bar-container:last-child { margin-bottom: 0; }
.usage-bar-label {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    margin-bottom: 6px;
}
.usage-bar-label .label-text {
    font-size: 14px;
    font-weight: 600;
    color: var(--text-primary);
    display: flex;
    align-items: center;
    gap: 8px;
}
.usage-bar-label .label-value {
    font-size: 14px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}
.usage-bar-track {
    height: 28px;
    background: var(--light-bg);
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid var(--border-color);
}
.usage-bar-fill {
    height: 100%;
    border-radius: 8px;
    transition: width 0.5s ease, background 0.5s ease;
    min-width: 0;
}
.usage-bar-fill.level-ok { background: linear-gradient(90deg, #10b981, #34d399); }
.usage-bar-fill.level-warn { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
.usage-bar-fill.level-danger { background: linear-gradient(90deg, #ef4444, #f87171); }
.usage-bar-detail {
    font-size: 12px;
    color: var(--text-secondary);
    margin-top: 4px;
}

/* Info rows for server info */
.info-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px solid var(--border-color);
}
.info-row:last-child { border-bottom: none; }
.info-label {
    flex-shrink: 0;
    width: 140px;
    font-size: 13px;
    font-weight: 600;
    color: var(--text-secondary);
}
.info-value {
    font-size: 14px;
    color: var(--text-primary);
    display: flex;
    align-items: center;
    gap: 8px;
    word-break: break-all;
}
.info-logo { width: 24px; height: 24px; flex-shrink: 0; }
.info-logo svg { width: 24px; height: 24px; }
.section-header .php-logo { width: 64px; height: 36px; flex-shrink: 0; }
.php-settings-card .info-label { width: 180px; }
.php-settings-card .info-value { flex-wrap: wrap; }
.php-settings-card .info-value code { font-size: 12px; color: var(--text-secondary); }
.php-settings-note { font-size: 13px; color: var(--text-secondary); margin: 16px 0 0; }
@media (max-width: 520px) {
    .php-settings-card .info-row { align-items: flex-start; flex-direction: column; gap: 4px; }
    .php-settings-card .info-label { width: auto; }
}

/* Stat tiles for database/storage */
.stat-tile {
    text-align: center;
    padding: 20px 16px;
}
.stat-tile .stat-icon {
    margin-bottom: 12px;
    display: flex;
    justify-content: center;
}
.stat-tile .stat-icon svg { width: 40px; height: 40px; }
.stat-tile .stat-value {
    font-size: 28px;
    font-weight: 700;
    color: var(--primary-color);
    font-variant-numeric: tabular-nums;
    margin-bottom: 4px;
}
.stat-tile .stat-label {
    font-size: 13px;
    color: var(--text-secondary);
}
.stat-tile .stat-sub {
    font-size: 12px;
    color: var(--text-secondary);
    margin-top: 4px;
    opacity: 0.8;
}

/* Section headers */
.section-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}
.section-header .section-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.section-header .section-icon svg { width: 20px; height: 20px; }
.section-header h3 {
    font-size: 16px;
    font-weight: 600;
    color: var(--text-primary);
    margin: 0;
}
.section-header p {
    font-size: 12px;
    color: var(--text-secondary);
    margin: 2px 0 0 0;
}

/* DB info header row */
.db-header {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-bottom: 4px;
}
.db-header .db-logo { width: 32px; height: 32px; }
.db-header .db-logo svg { width: 32px; height: 32px; }
.db-header .db-name {
    font-size: 20px;
    font-weight: 700;
    color: var(--primary-color);
}
.db-header .db-version {
    font-size: 14px;
    color: var(--text-secondary);
    font-weight: 400;
}

/* Loading pulse */
.loading-text { color: var(--text-secondary); }
@keyframes pulse-opacity {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.4; }
}
.loading-pulse { animation: pulse-opacity 1.5s ease-in-out infinite; }

/* Backup progress display */
.backup-progress-large { text-align: center; margin-bottom: 16px; }
.backup-progress-large .percentage {
    font-size: 48px;
    font-weight: 800;
    color: var(--primary-color, #6366f1);
    line-height: 1;
    font-variant-numeric: tabular-nums;
}
.backup-progress-large .label {
    font-size: 13px;
    color: var(--text-secondary, #64748b);
    margin-top: 4px;
}

/* Backup terminal log */
.backup-log {
    background: #0f172a;
    border-radius: 8px;
    padding: 12px;
    height: 220px;
    overflow-y: auto;
    font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
    font-size: 12px;
    line-height: 1.6;
    color: #94a3b8;
}
.backup-log .log-entry {
    padding: 2px 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}
.backup-log .log-success { color: #34d399; }
.backup-log .log-info    { color: #60a5fa; }
.backup-log .log-error   { color: #f87171; }
.backup-log .log-warn    { color: #fbbf24; }

/* Backup list table */
.backup-table { width: 100%; border-collapse: collapse; }
.backup-table th {
    text-align: left;
    padding: 10px 12px;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-secondary);
    border-bottom: 2px solid var(--border-color);
}
.backup-table td {
    padding: 12px;
    font-size: 14px;
    border-bottom: 1px solid var(--border-color);
}
.backup-table tr:last-child td { border-bottom: none; }

/* Backup stats row */
.backup-stats-row {
    display: flex;
    justify-content: center;
    gap: 32px;
    margin-bottom: 16px;
    font-size: 13px;
    color: var(--text-secondary);
}
.backup-stats-row .stat-item strong {
    color: var(--text-primary);
    font-variant-numeric: tabular-nums;
}
</style>

<!-- Page Header -->
<div class="card">
    <h1 class="card-header">Application Information</h1>
    <p class="card-subtitle">Server resources, database status, and storage usage</p>
</div>

<!-- Current System Usage -->
<div class="card">
    <div class="section-header">
        <div class="section-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--primary-color);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
        </div>
        <div>
            <h3>Current System Usage</h3>
            <p>Live metrics — updates every second</p>
        </div>
    </div>

    <!-- CPU -->
    <div class="usage-bar-container">
        <div class="usage-bar-label">
            <span class="label-text">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                </svg>
                CPU Usage
            </span>
            <span class="label-value" id="cpu-value"><span class="loading-text loading-pulse">--</span></span>
        </div>
        <div class="usage-bar-track">
            <div class="usage-bar-fill level-ok" id="cpu-bar-fill" style="width: 0%"></div>
        </div>
        <div class="usage-bar-detail" id="cpu-detail">Loading...</div>
    </div>

    <!-- RAM -->
    <div class="usage-bar-container">
        <div class="usage-bar-label">
            <span class="label-text">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                RAM Usage
            </span>
            <span class="label-value" id="ram-value"><span class="loading-text loading-pulse">--</span></span>
        </div>
        <div class="usage-bar-track">
            <div class="usage-bar-fill level-ok" id="ram-bar-fill" style="width: 0%"></div>
        </div>
        <div class="usage-bar-detail" id="ram-detail">Loading...</div>
    </div>

    <!-- Disk I/O -->
    <div class="usage-bar-container">
        <div class="usage-bar-label">
            <span class="label-text">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                </svg>
                Disk I/O
            </span>
            <span class="label-value" id="disk-io-value"><span class="loading-text loading-pulse">--</span></span>
        </div>
        <div class="usage-bar-track">
            <div class="usage-bar-fill level-ok" id="disk-bar-fill" style="width: 0%"></div>
        </div>
        <div class="usage-bar-detail" id="disk-detail">Loading...</div>
    </div>
</div>

<!-- Server Information -->
<div class="card">
    <div class="section-header">
        <div class="section-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--success-color);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
            </svg>
        </div>
        <div>
            <h3>Server Information</h3>
            <p>Host and hardware details</p>
        </div>
    </div>
    <div class="grid grid-2">
        <div>
            <div class="info-row">
                <span class="info-label">Hostname</span>
                <span class="info-value" id="info-hostname"><span class="loading-text loading-pulse">Loading...</span></span>
            </div>
            <div class="info-row">
                <span class="info-label">IPv4 Address</span>
                <span class="info-value" id="info-ipv4"><span class="loading-text loading-pulse">Loading...</span></span>
            </div>
            <div class="info-row">
                <span class="info-label">IPv6 Address</span>
                <span class="info-value" id="info-ipv6"><span class="loading-text loading-pulse">Loading...</span></span>
            </div>
        </div>
        <div>
            <div class="info-row">
                <span class="info-label">Operating System</span>
                <span class="info-value" id="info-os"><span class="loading-text loading-pulse">Loading...</span></span>
            </div>
            <div class="info-row">
                <span class="info-label">CPU Model</span>
                <span class="info-value" id="info-cpu"><span class="loading-text loading-pulse">Loading...</span></span>
            </div>
            <div class="info-row">
                <span class="info-label">CPU Cores</span>
                <span class="info-value" id="info-cpu-count"><span class="loading-text loading-pulse">Loading...</span></span>
            </div>
        </div>
    </div>
</div>

<!-- PHP settings come from the current web request, rather than a CLI process. -->
<div class="card php-settings-card">
    <div class="section-header">
        <svg class="php-logo" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 54" role="img" aria-label="PHP logo">
            <ellipse cx="50" cy="27" rx="49" ry="26" fill="#777bb3" />
            <text x="49" y="38" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="40" font-weight="bold" font-style="italic" fill="#232531" stroke="#fff" stroke-width="1" paint-order="stroke">php</text>
        </svg>
        <div>
            <h3>PHP Configuration</h3>
            <p>Active settings used by this website</p>
        </div>
    </div>
    <div class="grid grid-2">
        <div>
            <div class="info-row"><span class="info-label">PHP version</span><span class="info-value"><?php echo htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8'); ?></span></div>
            <div class="info-row"><span class="info-label">Server interface</span><span class="info-value"><?php echo htmlspecialchars(PHP_SAPI, ENT_QUOTES, 'UTF-8'); ?></span></div>
            <div class="info-row"><span class="info-label">File uploads</span><span class="info-value"><?php echo filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOLEAN) ? 'Enabled' : 'Disabled'; ?></span></div>
        </div>
        <div>
            <?php foreach ([
                'upload_max_filesize' => 'Maximum file size',
                'post_max_size' => 'Maximum request size',
                'max_file_uploads' => 'Files per request',
                'memory_limit' => 'Memory limit',
                'max_execution_time' => 'Execution timeout',
                'max_input_time' => 'Input timeout',
            ] as $phpDirective => $phpLabel):
                $phpValue = ini_get($phpDirective);
                $phpDisplay = $phpValue === false || $phpValue === '' ? 'Unavailable' : $phpValue;
                if ($phpValue !== false && $phpValue !== '' && in_array($phpDirective, ['max_execution_time', 'max_input_time'], true)) {
                    $phpDisplay = $phpValue === '-1' ? 'Uses execution timeout' : ($phpValue === '0' ? 'Unlimited' : $phpValue . ' seconds');
                }
                if ($phpDirective === 'memory_limit' && $phpValue === '-1') $phpDisplay = 'Unlimited';
                if ($phpDirective === 'post_max_size' && $phpValue === '0') $phpDisplay = 'Unlimited';
            ?>
            <div class="info-row">
                <span class="info-label"><?php echo htmlspecialchars($phpLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="info-value"><?php echo htmlspecialchars($phpDisplay, ENT_QUOTES, 'UTF-8'); ?> <code><?php echo htmlspecialchars($phpDirective, ENT_QUOTES, 'UTF-8'); ?></code></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <p class="php-settings-note">Managed business note attachment limits follow the active PHP file size and file count settings above. The request limit covers all files, note content, and upload overhead together. Web server limits can further restrict uploads. PHP size values use K, M, and G for kilobytes, megabytes, and gigabytes.</p>
</div>

<!-- Database Information -->
<div class="card">
    <div class="section-header">
        <div class="section-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--warning-color);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
            </svg>
        </div>
        <div>
            <h3>Database Information</h3>
            <p>Database engine and data statistics</p>
        </div>
    </div>
    <div id="db-info-content">
        <div class="db-header" id="db-header" style="display:none;">
            <span class="db-logo" id="db-logo"></span>
            <span class="db-name" id="db-name"></span>
            <span class="db-version" id="db-version"></span>
        </div>
        <div id="db-loading" class="loading-text loading-pulse" style="text-align:center; padding: 8px 0;">Loading database information...</div>
        <div class="grid grid-2" id="db-stats" style="display:none;">
            <div class="stat-tile">
                <div class="stat-value" id="db-records">--</div>
                <div class="stat-label">Total Records</div>
            </div>
            <div class="stat-tile">
                <div class="stat-value" id="db-size">--</div>
                <div class="stat-label">Database Size</div>
            </div>
        </div>
        <div class="grid grid-2" id="db-process-stats" style="display:none; margin-top: 8px;">
            <div class="stat-tile">
                <div class="stat-icon" style="color: var(--primary-color);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <div class="stat-value" id="db-active-queries">--</div>
                <div class="stat-label">Active Queries</div>
                <div class="stat-sub">Running against database</div>
            </div>
            <div class="stat-tile">
                <div class="stat-icon" id="db-slow-icon" style="color: var(--success-color);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="stat-value" id="db-slow-queries">--</div>
                <div class="stat-label">Slow Queries</div>
                <div class="stat-sub" id="db-slow-sub">Running longer than 10 seconds</div>
            </div>
        </div>
    </div>
</div>

<!-- Storage Information -->
<div class="card">
    <div class="section-header">
        <div class="section-icon" style="background: rgba(236, 72, 153, 0.1); color: var(--secondary-color);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
            </svg>
        </div>
        <div>
            <h3>Storage Information</h3>
            <p>File counts and sizes for application storage</p>
        </div>
    </div>
    <div class="grid grid-2" id="storage-stats">
        <div class="stat-tile">
            <div class="stat-icon" style="color: var(--primary-color);">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                </svg>
            </div>
            <div class="stat-value" id="storage-app-size"><span class="loading-text loading-pulse" style="font-size:16px;">Loading...</span></div>
            <div class="stat-label">Application Size</div>
            <div class="stat-sub" id="storage-app-detail">Excludes stored data and schema exports</div>
        </div>
        <div class="stat-tile">
            <div class="stat-icon" style="color: var(--secondary-color);">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                </svg>
            </div>
            <div class="stat-value" id="storage-data-size"><span class="loading-text loading-pulse" style="font-size:16px;">Loading...</span></div>
            <div class="stat-label">Downloaded Websites</div>
            <div class="stat-sub" id="storage-data-count">Counting files...</div>
            <div class="stat-sub" id="storage-data-path">Website downloads</div>
        </div>
        <?php foreach ([
            'business_images' => ['Business Images', 'Website photos, logos and favicons'],
            'note_attachments' => ['Note Attachments', 'Files attached to managed-business notes'],
            'database_backups' => ['Database Backups', 'Saved database backup files'],
            'schema_exports' => ['Schema Exports', 'Saved SQL schemas and export manifest'],
        ] as $storageKey => $storageLabels): ?>
        <div class="stat-tile">
            <div class="stat-value" id="storage-<?php echo $storageKey; ?>-size"><span class="loading-text loading-pulse" style="font-size:16px;">Loading...</span></div>
            <div class="stat-label"><?php echo $storageLabels[0]; ?></div>
            <div class="stat-sub" id="storage-<?php echo $storageKey; ?>-count">Counting files...</div>
            <div class="stat-sub"><?php echo $storageLabels[1]; ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Database Backups -->
<div class="card">
    <div class="section-header">
        <div class="section-icon" style="background: rgba(99, 102, 241, 0.1); color: var(--primary-color);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
        </div>
        <div style="flex: 1;">
            <h3>Database Backups</h3>
            <p>Backup files stored in data/database-backups/ &mdash; Total: <strong id="backup-total-size">--</strong></p>
        </div>
        <button class="btn btn-primary" onclick="openBackupModal()" style="display: flex; align-items: center; gap: 6px;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            Backup Database
        </button>
    </div>
    <table class="backup-table">
        <thead>
            <tr>
                <th>Filename</th>
                <th>Size</th>
                <th>Created (UTC)</th>
                <th style="text-align: right;">Actions</th>
            </tr>
        </thead>
        <tbody id="backup-list-body">
            <tr>
                <td colspan="4" style="text-align:center;color:var(--text-secondary);padding:24px;">
                    <span class="loading-text loading-pulse">Loading backups...</span>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<!-- Database Backup Modal -->
<div class="modal-overlay" id="backup-modal">
    <div class="modal-panel" style="max-width: 700px; width: 90vw;">
        <div class="modal-header">
            <h2 id="backup-modal-title">Database Backup</h2>
            <button class="modal-close" onclick="closeBackupModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="modal-body">
            <!-- CONFIRMATION PHASE -->
            <div id="backup-confirm">
                <p style="margin-bottom: 16px; color: var(--text-secondary);">
                    This will back up the configured database
                    <strong id="backup-db-name" style="color: var(--text-primary);"><?php echo htmlspecialchars($config['database']['db']); ?></strong>
                    (<span id="backup-db-size">--</span>) using mysqldump with gzip compression.
                </p>
                <p style="margin-bottom: 20px; color: var(--text-secondary); font-size: 13px;">
                    The backup will be saved to <code>data/database-backups/</code> with a UTC timestamp.
                    The database will remain fully accessible during the backup.
                </p>
                <div style="display: flex; gap: 12px;">
                    <button class="btn btn-primary" id="btn-start-backup" onclick="startBackup()">Start Backup</button>
                    <button class="btn btn-secondary" onclick="closeBackupModal()">Cancel</button>
                </div>
            </div>

            <!-- RUNNING PHASE -->
            <div id="backup-running" style="display: none;">
                <div class="backup-progress-large">
                    <div class="percentage" id="backup-pct">0%</div>
                    <div class="label" id="backup-label">Starting backup...</div>
                </div>

                <div class="usage-bar-track" style="margin-bottom: 16px;">
                    <div class="usage-bar-fill level-ok" id="backup-bar-fill" style="width: 0%;"></div>
                </div>

                <div class="backup-stats-row">
                    <span class="stat-item">Elapsed: <strong id="backup-elapsed">0s</strong></span>
                    <span class="stat-item">Tables: <strong id="backup-tables-done">0</strong> / <strong id="backup-tables-total">0</strong></span>
                </div>

                <div class="backup-log" id="backup-log"></div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?php echo $base_url; ?>';
    var previousDiskStats = null;
    var previousTimestamp = null;

    // ===== Inline SVG Logos =====
    var LOGOS = {
        // OS logos
        ubuntu: '<svg viewBox="0 0 256 256" xmlns="http://www.w3.org/2000/svg"><circle cx="128" cy="128" r="128" fill="#E95420"/><g fill="#fff"><circle cx="128" cy="68" r="20"/><circle cx="75" cy="159" r="20"/><circle cx="181" cy="159" r="20"/><path d="M128 92c-24 0-44.5 14.5-53.5 35l17.5 10c6-14 19.5-24 36-24s30 10 36 24l17.5-10C172.5 106.5 152 92 128 92z"/><path d="M74.5 139c-0.3 2-0.5 4-0.5 6.5 0 20 10.5 37.5 26.5 47.5l10-17.5c-10.5-6.5-17.5-18-17.5-31s0-4.5 0.5-6.5L76 128z"/><path d="M181.5 139l-17.5 10c0.3 2 0.5 4.5 0.5 6.5 0 13-7 24.5-17.5 31l10 17.5c16-10 26.5-27.5 26.5-47.5 0-2.5-0.2-4.5-0.5-6.5z"/></g></svg>',
        debian: '<svg viewBox="0 0 256 256" xmlns="http://www.w3.org/2000/svg"><circle cx="128" cy="128" r="128" fill="#A80030"/><text x="128" y="165" text-anchor="middle" font-size="140" font-family="serif" font-weight="bold" fill="white">D</text></svg>',
        centos: '<svg viewBox="0 0 256 256" xmlns="http://www.w3.org/2000/svg"><rect width="256" height="256" rx="28" fill="#932279"/><text x="128" y="150" text-anchor="middle" font-size="80" font-family="sans-serif" font-weight="bold" fill="white">CentOS</text></svg>',
        rhel: '<svg viewBox="0 0 256 256" xmlns="http://www.w3.org/2000/svg"><circle cx="128" cy="128" r="128" fill="#EE0000"/><text x="128" y="155" text-anchor="middle" font-size="70" font-family="sans-serif" font-weight="bold" fill="white">RHEL</text></svg>',
        fedora: '<svg viewBox="0 0 256 256" xmlns="http://www.w3.org/2000/svg"><circle cx="128" cy="128" r="128" fill="#294172"/><text x="128" y="160" text-anchor="middle" font-size="50" font-family="sans-serif" font-weight="bold" fill="white">fedora</text></svg>',
        rocky: '<svg viewBox="0 0 256 256" xmlns="http://www.w3.org/2000/svg"><circle cx="128" cy="128" r="128" fill="#10B981"/><text x="128" y="155" text-anchor="middle" font-size="60" font-family="sans-serif" font-weight="bold" fill="white">Rocky</text></svg>',
        alpine: '<svg viewBox="0 0 256 256" xmlns="http://www.w3.org/2000/svg"><circle cx="128" cy="128" r="128" fill="#0D597F"/><polygon points="128,50 200,180 56,180" fill="white"/></svg>',
        linux: '<svg viewBox="0 0 256 256" xmlns="http://www.w3.org/2000/svg"><circle cx="128" cy="128" r="128" fill="#333"/><text x="128" y="155" text-anchor="middle" font-size="60" font-family="sans-serif" font-weight="bold" fill="#FCC624">Tux</text></svg>',
        // CPU manufacturers
        amd: '<svg viewBox="0 0 256 64" xmlns="http://www.w3.org/2000/svg"><rect width="256" height="64" rx="8" fill="#fff" stroke="#ddd"/><g fill="#ED1C24"><path d="M30 50L48 14h10l18 36h-11l-3.5-7.5H44.5L41 50H30zm17.5-14.5h11L53 24l-5.5 11.5z"/><path d="M80 50V14h10l10 20 10-20h10v36h-9V28l-8.5 17h-5L89 28v22h-9z"/><path d="M130 50V14h15c10 0 17 7 17 18s-7 18-17 18h-15zm10-8h5c5 0 8-4 8-10s-3-10-8-10h-5v20z"/></g><polygon points="220,8 248,36 220,64 192,36" fill="#ED1C24"/><polygon points="220,20 236,36 220,52 204,36" fill="white"/></svg>',
        intel: '<svg viewBox="0 0 256 64" xmlns="http://www.w3.org/2000/svg"><rect width="256" height="64" rx="8" fill="#fff" stroke="#ddd"/><g fill="#0071C5"><text x="128" y="44" text-anchor="middle" font-size="36" font-family="sans-serif" font-weight="bold">intel</text><circle cx="193" cy="16" r="4"/></g></svg>',
        arm: '<svg viewBox="0 0 256 64" xmlns="http://www.w3.org/2000/svg"><rect width="256" height="64" rx="8" fill="#fff" stroke="#ddd"/><text x="128" y="44" text-anchor="middle" font-size="36" font-family="sans-serif" font-weight="bold" fill="#0091BD">arm</text></svg>',
        unknown: '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" fill="none" stroke="#64748b" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>',
        // Database logos
        mysql: '<svg viewBox="0 0 256 256" xmlns="http://www.w3.org/2000/svg"><circle cx="128" cy="128" r="128" fill="#00758F"/><text x="128" y="108" text-anchor="middle" font-size="50" font-family="sans-serif" font-weight="bold" fill="white">My</text><text x="128" y="168" text-anchor="middle" font-size="50" font-family="sans-serif" font-weight="bold" fill="#F29111">SQL</text></svg>',
        mariadb: '<svg viewBox="0 0 256 256" xmlns="http://www.w3.org/2000/svg"><circle cx="128" cy="128" r="128" fill="#003545"/><text x="128" y="108" text-anchor="middle" font-size="40" font-family="sans-serif" font-weight="bold" fill="white">Maria</text><text x="128" y="158" text-anchor="middle" font-size="40" font-family="sans-serif" font-weight="bold" fill="#C0765A">DB</text></svg>'
    };

    function getLogo(key, fallback) {
        return LOGOS[key] || LOGOS[fallback] || '';
    }

    // ===== Formatting Helpers =====
    function formatBytes(bytes) {
        if (bytes >= 1073741824) return (bytes / 1073741824).toFixed(1) + ' GB';
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
        if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return bytes + ' B';
    }

    function formatRate(bytesPerSec) {
        if (bytesPerSec >= 1073741824) return (bytesPerSec / 1073741824).toFixed(1) + ' GB/s';
        if (bytesPerSec >= 1048576) return (bytesPerSec / 1048576).toFixed(1) + ' MB/s';
        if (bytesPerSec >= 1024) return (bytesPerSec / 1024).toFixed(1) + ' KB/s';
        return bytesPerSec.toFixed(0) + ' B/s';
    }

    function formatNumber(n) {
        return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    function escapeHtml(text) {
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(text));
        return div.innerHTML;
    }

    function getLevel(pct) {
        if (pct >= 85) return 'level-danger';
        if (pct >= 60) return 'level-warn';
        return 'level-ok';
    }

    // ===== Realtime Stats =====
    function pollRealtime() {
        fetch(baseUrl + 'api/system/realtime')
            .then(function(resp) { return resp.json(); })
            .then(function(data) {
                if (!data.success) return;
                updateCpuBar(data.cpu);
                updateRamBar(data.ram);
                updateDiskIoBar(data.disk);
            })
            .catch(function() { /* silent on poll failure */ });
    }

    function updateCpuBar(cpu) {
        var pct = cpu.percent;
        var fill = document.getElementById('cpu-bar-fill');
        fill.style.width = pct + '%';
        fill.className = 'usage-bar-fill ' + getLevel(pct);
        document.getElementById('cpu-value').textContent = pct.toFixed(1) + '%';
        document.getElementById('cpu-detail').textContent = 'Aggregated across ' + cpu.cores + ' core' + (cpu.cores !== 1 ? 's' : '');
    }

    function updateRamBar(ram) {
        var pct = ram.percent;
        var fill = document.getElementById('ram-bar-fill');
        fill.style.width = pct + '%';
        fill.className = 'usage-bar-fill ' + getLevel(pct);
        document.getElementById('ram-value').textContent = pct.toFixed(1) + '%';
        document.getElementById('ram-detail').textContent = formatBytes(ram.used) + ' used of ' + formatBytes(ram.total) + ' (' + formatBytes(ram.available) + ' available)';
    }

    function updateDiskIoBar(disk) {
        var now = Date.now();
        if (previousDiskStats !== null && previousTimestamp !== null) {
            var elapsed = (now - previousTimestamp) / 1000;
            if (elapsed > 0) {
                var readRate = Math.max(0, (disk.bytes_read - previousDiskStats.bytes_read) / elapsed);
                var writeRate = Math.max(0, (disk.bytes_written - previousDiskStats.bytes_written) / elapsed);
                document.getElementById('disk-io-value').textContent = formatRate(readRate) + ' read / ' + formatRate(writeRate) + ' write';

                // Scale bar against 100 MB/s as reference
                var totalRate = readRate + writeRate;
                var pct = Math.min(100, (totalRate / (100 * 1024 * 1024)) * 100);
                var fill = document.getElementById('disk-bar-fill');
                fill.style.width = pct + '%';
                fill.className = 'usage-bar-fill ' + getLevel(pct);
                document.getElementById('disk-detail').textContent = 'Total read: ' + formatBytes(disk.bytes_read) + ' | Total written: ' + formatBytes(disk.bytes_written);
            }
        } else {
            document.getElementById('disk-io-value').innerHTML = '<span class="loading-text">Calculating...</span>';
            document.getElementById('disk-detail').textContent = 'Waiting for second sample...';
        }
        previousDiskStats = disk;
        previousTimestamp = now;
    }

    // ===== Static Info =====
    function loadStaticInfo() {
        fetch(baseUrl + 'api/system/info')
            .then(function(resp) { return resp.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.error || 'Failed to load');
                populateServerInfo(data.server);
                populateDatabaseInfo(data.database);
                populateStorageInfo(data.storage);
            })
            .catch(function(e) {
                Notify.error('Failed to load system information: ' + e.message);
            });
    }

    function populateServerInfo(server) {
        document.getElementById('info-hostname').textContent = server.hostname;
        document.getElementById('info-ipv4').textContent = server.ipv4;
        document.getElementById('info-ipv6').textContent = server.ipv6;

        // OS with logo
        var osEl = document.getElementById('info-os');
        osEl.innerHTML = '<span class="info-logo">' + getLogo(server.os.logo, 'linux') + '</span> ' + escapeHtml(server.os.name);

        // CPU with manufacturer logo
        var cpuEl = document.getElementById('info-cpu');
        cpuEl.innerHTML = '<span class="info-logo">' + getLogo(server.cpu.manufacturer, 'unknown') + '</span> ' + escapeHtml(server.cpu.model);

        document.getElementById('info-cpu-count').textContent = server.cpu.count + ' core' + (server.cpu.count !== 1 ? 's' : '');
    }

    function populateDatabaseInfo(db) {
        document.getElementById('db-loading').style.display = 'none';
        document.getElementById('db-header').style.display = 'flex';
        document.getElementById('db-stats').style.display = '';
        document.getElementById('db-process-stats').style.display = '';

        document.getElementById('db-logo').innerHTML = getLogo(db.logo, 'mysql');
        document.getElementById('db-name').textContent = db.software;
        document.getElementById('db-version').textContent = 'v' + db.version;
        document.getElementById('db-records').textContent = formatNumber(db.total_records);
        document.getElementById('db-size').textContent = db.total_size_human;

        // Process stats
        document.getElementById('db-active-queries').textContent = formatNumber(db.active_queries || 0);

        var slowCount = db.slow_queries || 0;
        document.getElementById('db-slow-queries').textContent = formatNumber(slowCount);
        var slowIcon = document.getElementById('db-slow-icon');
        if (slowCount > 0) {
            slowIcon.style.color = 'var(--danger-color, #ef4444)';
        } else {
            slowIcon.style.color = 'var(--success-color)';
        }
        if (db.zombie_timeout) {
            document.getElementById('db-slow-sub').textContent =
                'Running > 10s (auto-killed at ' + db.zombie_timeout + 's)';
        }
    }

    function populateStorageInfo(storage) {
        document.getElementById('storage-app-size').textContent = storage.app_size_human;
        if (storage.app_complete === false) {
            document.getElementById('storage-app-size').textContent += ' (partial)';
        }
        var categories = storage.categories || {};
        ['downloaded_websites', 'business_images', 'note_attachments', 'database_backups', 'schema_exports'].forEach(function(key) {
            var usage = categories[key];
            var prefix = key === 'downloaded_websites' ? 'storage-data' : 'storage-' + key;
            document.getElementById(prefix + '-size').textContent = usage ? usage.size_human : 'Unavailable';
            document.getElementById(prefix + '-count').textContent = usage
                ? Number(usage.file_count).toLocaleString() + (usage.file_count === 1 ? ' file' : ' files') + (usage.complete === false ? ' (partial; some files could not be measured)' : '')
                : 'File count unavailable';
        });
        if (storage.data_path && storage.data_path !== 'Not configured') {
            document.getElementById('storage-data-path').textContent = storage.data_path;
        }
    }

    // ===== Initialize =====
    loadStaticInfo();
    pollRealtime();
    setInterval(pollRealtime, 1000);

    // ===== Database Backup =====
    var backupEventSource = null;
    var isBackingUp = false;
    var backupStartTime = null;
    var backupElapsedInterval = null;
    var cachedDbInfo = null;

    // Store db info when it loads for the backup modal
    var origPopulateDb = populateDatabaseInfo;
    populateDatabaseInfo = function(db) {
        origPopulateDb(db);
        cachedDbInfo = db;
    };

    // Move modal to body to avoid z-index issues
    document.body.appendChild(document.getElementById('backup-modal'));

    window.openBackupModal = function() {
        var modal = document.getElementById('backup-modal');
        modal.classList.add('active');
        // Reset to confirm phase
        document.getElementById('backup-confirm').style.display = '';
        document.getElementById('backup-running').style.display = 'none';
        document.getElementById('backup-modal-title').textContent = 'Database Backup';
        document.getElementById('btn-start-backup').disabled = false;

        // Populate db size from cached info
        if (cachedDbInfo) {
            document.getElementById('backup-db-size').textContent = cachedDbInfo.total_size_human || '--';
        }
    };

    window.closeBackupModal = async function() {
        if (isBackingUp) {
            if (!await AppUI.confirm('A backup is in progress. Closing will NOT stop the server-side process. Close anyway?')) {
                return;
            }
            if (backupEventSource) {
                backupEventSource.close();
                backupEventSource = null;
            }
            isBackingUp = false;
            if (backupElapsedInterval) {
                clearInterval(backupElapsedInterval);
                backupElapsedInterval = null;
            }
        }
        document.getElementById('backup-modal').classList.remove('active');
    };

    // Close on overlay click
    document.getElementById('backup-modal').addEventListener('click', function(e) {
        if (e.target === this) closeBackupModal();
    });

    // Close on Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && document.getElementById('backup-modal').classList.contains('active')) {
            closeBackupModal();
        }
    });

    window.startBackup = function() {
        document.getElementById('backup-confirm').style.display = 'none';
        document.getElementById('backup-running').style.display = '';
        document.getElementById('backup-modal-title').textContent = 'Backup in Progress';
        document.getElementById('backup-log').innerHTML = '';
        document.getElementById('backup-pct').textContent = '0%';
        document.getElementById('backup-bar-fill').style.width = '0%';
        document.getElementById('backup-bar-fill').className = 'usage-bar-fill level-ok';
        document.getElementById('backup-tables-done').textContent = '0';
        document.getElementById('backup-tables-total').textContent = '0';
        document.getElementById('backup-elapsed').textContent = '0s';

        isBackingUp = true;
        backupStartTime = Date.now();

        // Elapsed timer
        backupElapsedInterval = setInterval(function() {
            if (!isBackingUp) { clearInterval(backupElapsedInterval); return; }
            var secs = Math.floor((Date.now() - backupStartTime) / 1000);
            var mins = Math.floor(secs / 60);
            var display = mins > 0 ? mins + 'm ' + (secs % 60) + 's' : secs + 's';
            document.getElementById('backup-elapsed').textContent = display;
        }, 1000);

        backupEventSource = new EventSource(baseUrl + 'api/system/backup-run');

        backupEventSource.onmessage = function(event) {
            var data = JSON.parse(event.data);
            handleBackupEvent(data);
        };

        backupEventSource.onerror = function() {
            backupEventSource.close();
            backupEventSource = null;
            if (isBackingUp) {
                isBackingUp = false;
                if (backupElapsedInterval) { clearInterval(backupElapsedInterval); backupElapsedInterval = null; }
                addBackupLog('Connection to server lost.', 'error');
                document.getElementById('backup-modal-title').textContent = 'Backup Failed';
                Notify.error('Database backup failed — connection lost.');
            }
        };
    };

    function handleBackupEvent(data) {
        switch (data.type) {
            case 'start':
                document.getElementById('backup-tables-total').textContent = data.total_tables;
                addBackupLog('Starting backup of database "' + escapeHtml(data.database) + '"', 'info');
                addBackupLog(data.total_tables + ' tables, ' + formatBytes(data.total_bytes) + ' estimated', 'info');
                break;

            case 'table_start':
                if (data.table_index === 0) {
                    addBackupLog('Dumping schema (CREATE TABLE statements)...', 'info');
                } else {
                    addBackupLog('Dumping: ' + escapeHtml(data.table) + ' (' + formatBytes(data.table_size) + ')...', 'info');
                }
                break;

            case 'table_done':
                if (data.table_index === 0) {
                    addBackupLog('Schema dump complete', 'success');
                } else {
                    document.getElementById('backup-pct').textContent = data.percent.toFixed(1) + '%';
                    document.getElementById('backup-bar-fill').style.width = data.percent + '%';
                    document.getElementById('backup-tables-done').textContent = data.table_index;
                    document.getElementById('backup-label').textContent =
                        'Table ' + data.table_index + ' of ' + data.total_tables + ' complete';
                    addBackupLog('Completed: ' + escapeHtml(data.table) + ' (' + data.percent.toFixed(1) + '%, ' + data.elapsed + 's)', 'success');
                }
                break;

            case 'compress_start':
                document.getElementById('backup-label').textContent = 'Compressing backup file...';
                addBackupLog('All tables dumped. Compressing with gzip...', 'info');
                break;

            case 'compress_done':
                addBackupLog('Compression complete — ratio: ' + data.ratio.toFixed(1) + ':1', 'success');
                break;

            case 'complete':
                backupEventSource.close();
                backupEventSource = null;
                isBackingUp = false;
                if (backupElapsedInterval) { clearInterval(backupElapsedInterval); backupElapsedInterval = null; }
                document.getElementById('backup-pct').textContent = '100%';
                document.getElementById('backup-bar-fill').style.width = '100%';
                document.getElementById('backup-modal-title').textContent = 'Backup Complete';
                document.getElementById('backup-label').textContent =
                    data.filename + ' (' + data.size_human + ') in ' + data.duration + 's';
                addBackupLog('Backup complete: ' + data.filename + ' (' + data.size_human + ')', 'success');
                Notify.success('Database backup completed: ' + data.filename);
                loadBackupList();
                break;

            case 'error':
                if (data.fatal) {
                    if (backupEventSource) { backupEventSource.close(); backupEventSource = null; }
                    isBackingUp = false;
                    if (backupElapsedInterval) { clearInterval(backupElapsedInterval); backupElapsedInterval = null; }
                    document.getElementById('backup-modal-title').textContent = 'Backup Failed';
                    Notify.error('Database backup failed: ' + data.message);
                }
                addBackupLog('ERROR: ' + escapeHtml(data.message), 'error');
                break;
        }
    }

    function addBackupLog(text, cls) {
        var log = document.getElementById('backup-log');
        var ts = new Date().toLocaleTimeString();
        var entry = document.createElement('div');
        entry.className = 'log-entry' + (cls ? ' log-' + cls : '');
        entry.textContent = '[' + ts + '] ' + text;
        log.appendChild(entry);
        log.scrollTop = log.scrollHeight;
    }

    // ===== Backup List =====
    function loadBackupList() {
        fetch(baseUrl + 'api/system/backup-list')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.error || 'Failed to load');
                renderBackupList(data.backups, data.total_size_human);
            })
            .catch(function(e) {
                document.getElementById('backup-list-body').innerHTML =
                    '<tr><td colspan="4" style="text-align:center;color:var(--text-secondary);padding:24px;">Failed to load backups</td></tr>';
            });
    }

    function renderBackupList(backups, totalSizeHuman) {
        var tbody = document.getElementById('backup-list-body');
        document.getElementById('backup-total-size').textContent = totalSizeHuman || '0 B';

        if (!backups || backups.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--text-secondary);padding:24px;">No backups found</td></tr>';
            return;
        }

        tbody.innerHTML = backups.map(function(b) {
            return '<tr>' +
                '<td style="font-family:monospace;font-size:13px;">' + escapeHtml(b.filename) + '</td>' +
                '<td>' + escapeHtml(b.size_human) + '</td>' +
                '<td>' + escapeHtml(b.created_human) + '</td>' +
                '<td style="text-align:right;white-space:nowrap;">' +
                    '<a href="' + baseUrl + 'api/system/backup-download?file=' +
                        encodeURIComponent(b.filename) + '" class="btn btn-secondary" style="padding:6px 12px;font-size:12px;margin-right:6px;">' +
                        'Download</a>' +
                    '<button class="btn btn-secondary" style="padding:6px 12px;font-size:12px;color:var(--danger-color,#ef4444);" ' +
                        'onclick="deleteBackup(\'' + escapeHtml(b.filename).replace(/'/g, "\\'") + '\')">Delete</button>' +
                '</td></tr>';
        }).join('');
    }

    window.deleteBackup = async function(filename) {
        if (!await AppUI.confirm('Delete backup "' + filename + '"? This cannot be undone.', {title: 'Delete backup', confirmLabel: 'Delete backup', destructive: true})) return;

        fetch(baseUrl + 'api/system/backup-delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ filename: filename })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Failed to delete');
            Notify.success('Backup deleted.');
            loadBackupList();
        })
        .catch(function(e) {
            Notify.error('Failed to delete backup: ' + e.message);
        });
    };

    // Load backup list on page load
    loadBackupList();
});
</script>
