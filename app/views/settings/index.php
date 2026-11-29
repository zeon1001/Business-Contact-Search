<style>
.config-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(420px, 1fr));
    gap: 24px;
    margin-bottom: 24px;
}

.config-tile-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
}

.config-tile-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.config-tile-icon svg {
    width: 24px;
    height: 24px;
}

.config-tile-title {
    flex: 1;
}

.config-tile-title h3 {
    font-size: 16px;
    font-weight: 700;
    margin: 0 0 2px 0;
}

.config-tile-title p {
    font-size: 12px;
    color: var(--text-secondary);
    margin: 0;
}

.config-status {
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.config-status svg {
    width: 18px;
    height: 18px;
}

.config-status.status-ok svg { color: var(--success-color); }
.config-status.status-fail svg { color: var(--danger-color); }
.config-status.status-loading { animation: spin 1s linear infinite; }
.config-status.status-loading svg { color: var(--text-secondary); }

.config-llm-tabs {
    display: flex;
    border-bottom: 2px solid var(--border-color);
    margin-bottom: 16px;
    gap: 0;
    overflow-x: auto;
}

.config-llm-tab {
    padding: 8px 16px;
    border-bottom: 2px solid transparent;
    margin-bottom: -2px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s ease;
    white-space: nowrap;
    user-select: none;
}

.config-llm-tab:hover { color: var(--primary-color); }
.config-llm-tab.active {
    border-bottom-color: var(--primary-color);
    color: var(--primary-color);
}

.config-llm-tab svg {
    width: 16px;
    height: 16px;
    flex-shrink: 0;
}

.config-tile-full {
    grid-column: 1 / -1;
}

.toggle-switch {
    position: relative;
    width: 44px;
    height: 24px;
    display: inline-block;
}

.toggle-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.toggle-slider {
    position: absolute;
    cursor: pointer;
    inset: 0;
    background-color: var(--border-color);
    border-radius: 24px;
    transition: 0.2s;
}

.toggle-slider::before {
    content: "";
    position: absolute;
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background: white;
    border-radius: 50%;
    transition: 0.2s;
}

.toggle-switch input:checked + .toggle-slider {
    background-color: var(--success-color);
}

.toggle-switch input:checked + .toggle-slider::before {
    transform: translateX(20px);
}

.form-group-sm {
    margin-bottom: 12px;
}

.form-group-sm label {
    display: block;
    font-size: 12px;
    font-weight: 500;
    margin-bottom: 4px;
    color: var(--text-secondary);
}

.form-group-sm input,
.form-group-sm select {
    width: 100%;
    padding: 8px 10px;
    font-size: 13px;
    border: 1px solid var(--border-color);
    border-radius: 8px;
    background: var(--card-bg);
    color: var(--text-primary);
    box-sizing: border-box;
    transition: border-color 0.2s;
}

.form-group-sm input:focus,
.form-group-sm select:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
}

.file-count-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 12px;
    color: var(--text-secondary);
    margin-top: 4px;
}

.config-row {
    display: grid;
    gap: 12px;
}

.config-row-2 { grid-template-columns: 1fr 1fr; }
.config-row-3 { grid-template-columns: 1fr 1fr 1fr; }
.config-row-2-1 { grid-template-columns: 2fr 1fr; }

.btn-sm {
    padding: 6px 14px;
    font-size: 13px;
    margin-top: 8px;
}

.llm-panel-actions {
    display: flex;
    gap: 8px;
    margin-top: 12px;
    flex-wrap: wrap;
}

@media (max-width: 768px) {
    .config-grid {
        grid-template-columns: 1fr;
    }
    .config-row-2, .config-row-3, .config-row-2-1 {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- Page Header -->
<div class="card">
    <h1 class="card-header">Configuration</h1>
    <p class="card-subtitle">Manage application settings, API credentials, and service connections</p>
    <div style="display: flex; gap: 12px; margin-top: 16px;">
        <button class="btn btn-primary" id="btn-save-config" onclick="window.saveAllConfig()">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            Save All Changes
        </button>
        <button class="btn btn-secondary" id="btn-reload-config" onclick="window.cfgReload()">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Reload
        </button>
    </div>
    <p id="config-file-status" role="status" aria-live="polite" style="display: none; margin: 12px 0 0; color: var(--danger-color); font-size: 13px;"></p>
</div>

<!-- Configuration Tiles Grid -->
<div class="config-grid">

    <!-- 1. Database Connection -->
    <div class="card" id="tile-database">
        <div class="config-tile-header">
            <div class="config-tile-icon" style="background: rgba(99, 102, 241, 0.1); color: #6366f1;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                </svg>
            </div>
            <div class="config-tile-title">
                <h3>Database Connection</h3>
                <p>MySQL connection settings</p>
            </div>
            <div class="config-status" id="status-database"></div>
        </div>
        <div class="form-group-sm">
            <label>Host</label>
            <input type="text" id="cfg-db-host">
        </div>
        <div class="config-row config-row-2-1">
            <div class="form-group-sm">
                <label>Database</label>
                <input type="text" id="cfg-db-name">
            </div>
            <div class="form-group-sm">
                <label>Port</label>
                <input type="text" id="cfg-db-port">
            </div>
        </div>
        <div class="config-row config-row-2">
            <div class="form-group-sm">
                <label>Username</label>
                <input type="text" id="cfg-db-user" autocomplete="off" data-1p-ignore>
            </div>
            <div class="form-group-sm">
                <label>Password</label>
                <input type="password" id="cfg-db-pass" autocomplete="off" data-1p-ignore>
            </div>
        </div>
        <button class="btn btn-secondary btn-sm" onclick="window.testDatabase()">Test Connection</button>
    </div>

    <!-- 2. Apollo.io -->
    <div class="card" id="tile-apollo">
        <div class="config-tile-header">
            <div class="config-tile-icon" style="background: rgba(99, 50, 200, 0.1);">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2L2 19.5h4.5L12 8.5l5.5 11H22L12 2z" fill="#6332C8"/>
                    <circle cx="12" cy="20" r="2" fill="#6332C8"/>
                </svg>
            </div>
            <div class="config-tile-title">
                <h3>Apollo.io</h3>
                <p>Contact enrichment API</p>
            </div>
            <div class="config-status" id="status-apollo"></div>
        </div>
        <div class="form-group-sm">
            <label>API Key</label>
            <input type="password" id="cfg-apollo-key" autocomplete="off" data-1p-ignore>
        </div>
        <div class="form-group-sm">
            <label>Base URL</label>
            <input type="text" id="cfg-apollo-url">
        </div>
        <div class="form-group-sm">
            <label>Webhook URL <span style="font-weight:400;color:var(--text-secondary)">(public URL of this app for phone reveals)</span></label>
            <input type="url" id="cfg-apollo-webhook" placeholder="https://your-domain.com/api/directory-contacts/apollo-webhook">
        </div>
        <button class="btn btn-secondary btn-sm" onclick="window.testApollo()">Test Connection</button>
    </div>

    <!-- 3. Google Places API -->
    <div class="card" id="tile-google-places">
        <div class="config-tile-header">
            <div class="config-tile-icon" style="background: rgba(66, 133, 244, 0.1);">
                <img src="<?php echo $base_url; ?>public/images/Google_Maps_Logo_2020.svg" alt="Google Maps" style="width:28px;height:28px;object-fit:contain">
            </div>
            <div class="config-tile-title">
                <h3>Google Places API</h3>
                <p>Business discovery via Google Places (New)</p>
            </div>
            <div class="config-status" id="status-google-places"></div>
        </div>
        <div class="form-group-sm">
            <label>API Key</label>
            <input type="password" id="cfg-gplaces-key" autocomplete="off" data-1p-ignore oninput="window.debouncedGooglePlacesCheck()">
        </div>
        <div style="margin-top: 4px; margin-bottom: 8px;">
            <a href="https://console.cloud.google.com/apis/library/places.googleapis.com" target="_blank" rel="noopener" style="font-size: 11px; color: var(--primary-color);">Enable Places API (New) in Google Cloud Console →</a>
        </div>
        <button class="btn btn-secondary btn-sm" onclick="window.testGooglePlaces()">Test Connection</button>
    </div>

    <!-- 4. Application Settings -->
    <div class="card" id="tile-app">
        <div class="config-tile-header">
            <div class="config-tile-icon" style="background: rgba(245, 158, 11, 0.1); color: #f59e0b;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <div class="config-tile-title">
                <h3>Application</h3>
                <p>General app settings</p>
            </div>
        </div>
        <div class="form-group-sm">
            <label>Application Name</label>
            <input type="text" id="cfg-app-name">
        </div>
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
            <label style="margin-bottom: 0; font-size: 12px; font-weight: 500; color: var(--text-secondary);">Debug Mode</label>
            <div class="toggle-switch">
                <input type="checkbox" id="cfg-app-debug">
                <span class="toggle-slider"></span>
            </div>
        </div>
        <div class="form-group-sm">
            <label>Timezone</label>
            <select id="cfg-app-timezone">
                <option value="Pacific/Auckland">Pacific/Auckland</option>
                <option value="Pacific/Chatham">Pacific/Chatham</option>
                <option value="Australia/Sydney">Australia/Sydney</option>
                <option value="Australia/Melbourne">Australia/Melbourne</option>
                <option value="UTC">UTC</option>
                <option value="Europe/London">Europe/London</option>
                <option value="America/New_York">America/New_York</option>
                <option value="America/Los_Angeles">America/Los_Angeles</option>
            </select>
        </div>
    </div>

    <!-- 4. Geocoding -->
    <div class="card" id="tile-geocoding">
        <div class="config-tile-header">
            <div class="config-tile-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="config-tile-title">
                <h3>Geocoding</h3>
                <p>Nominatim geocoding server</p>
            </div>
            <div class="config-status" id="status-geocoding"></div>
        </div>
        <div class="form-group-sm">
            <label>Server URL</label>
            <input type="text" id="cfg-geocoding-url" placeholder="http://localhost:8080">
        </div>
        <div class="form-group-sm">
            <label>Parallel Threads</label>
            <input type="text" id="cfg-geocoding-threads" style="width: 80px;">
        </div>
    </div>

    <!-- 5. Website Download -->
    <div class="card" id="tile-download">
        <div class="config-tile-header">
            <div class="config-tile-icon" style="background: rgba(59, 130, 246, 0.1); color: #3b82f6;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
            </div>
            <div class="config-tile-title">
                <h3>Website Download</h3>
                <p>HTML download settings</p>
            </div>
        </div>
        <div class="form-group-sm">
            <label>Download Path</label>
            <input type="text" id="cfg-download-path">
            <div class="file-count-badge" id="download-file-count"></div>
        </div>
        <div class="form-group-sm">
            <label>Parallel Threads</label>
            <input type="text" id="cfg-download-threads" style="width: 80px;">
        </div>
        <button class="btn btn-secondary btn-sm" onclick="window.testDownloadPath()">Test Path</button>
    </div>

    <!-- 6. Map Provider -->
    <div class="card" id="tile-map">
        <div class="config-tile-header">
            <div class="config-tile-icon" style="background: rgba(236, 72, 153, 0.1); color: #ec4899;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 0l6-3m-6 3v13m6-16l5.447 2.724A1 1 0 0121 7.618v10.764a1 1 0 01-1.447.894L15 17m0-10v13" />
                </svg>
            </div>
            <div class="config-tile-title">
                <h3>Map Provider</h3>
                <p>Map tile server and default view</p>
            </div>
            <div class="config-status" id="status-map"></div>
        </div>
        <div class="form-group-sm">
            <label>Tile Provider</label>
            <select id="cfg-map-provider">
                <option value="local">Local Server</option>
            </select>
        </div>
        <div class="form-group-sm">
            <label>Tile Server URL</label>
            <input type="text" id="cfg-map-tile-url">
        </div>
        <div class="config-row config-row-3">
            <div class="form-group-sm">
                <label>Default Lat</label>
                <input type="text" id="cfg-map-lat">
            </div>
            <div class="form-group-sm">
                <label>Default Lng</label>
                <input type="text" id="cfg-map-lng">
            </div>
            <div class="form-group-sm">
                <label>Default Zoom</label>
                <input type="text" id="cfg-map-zoom">
            </div>
        </div>

    </div>

    <div class="card" id="tile-osm">
        <div class="config-tile-header">
            <div class="config-tile-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--success-color);">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6c0-2 16-2 16 0v12c0 2-16 2-16 0V6zm0 0c0 2 16 2 16 0M4 12c0 2 16 2 16 0" /></svg>
            </div>
            <div class="config-tile-title">
                <h3>OpenStreetMap Database</h3>
                <p>PostgreSQL / PostGIS road and place data</p>
            </div>
            <div class="config-status" id="status-osm" role="img" aria-label="Not checked"></div>
        </div>
        <p class="text-muted" style="font-size: 13px;">Supplies street counts, road kilometres, and OpenStreetMap places. Nominatim has separate settings for address geocoding.</p>
            <div class="config-row config-row-2-1">
                <div class="form-group-sm">
                    <label>Host</label>
                    <input type="text" id="cfg-osm-host">
                </div>
                <div class="form-group-sm">
                    <label>Port</label>
                    <input type="text" id="cfg-osm-port">
                </div>
            </div>
            <div class="form-group-sm">
                <label>Database</label>
                <input type="text" id="cfg-osm-db">
            </div>
            <div class="config-row config-row-2">
                <div class="form-group-sm">
                    <label>Username</label>
                    <input type="text" id="cfg-osm-user" autocomplete="off" data-1p-ignore>
                </div>
                <div class="form-group-sm">
                    <label>Password</label>
                    <input type="password" id="cfg-osm-pass" autocomplete="off" data-1p-ignore>
                </div>
            </div>
            <p id="osm-connection-status" class="text-muted" role="status" aria-live="polite" style="font-size: 13px; overflow-wrap: anywhere;">Not checked</p>
            <button type="button" class="btn btn-secondary btn-sm" onclick="window.testOsm()">Test Connection</button>
    </div>

    <!-- 7. Browser (Browserless/Chromium) -->
    <div class="card" id="tile-browser">
        <div class="config-tile-header">
            <div class="config-tile-icon" style="background: rgba(14, 165, 233, 0.1); color: #0ea5e9;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                </svg>
            </div>
            <div class="config-tile-title">
                <h3>Browser</h3>
                <p>Browserless Chromium for enrichment tools</p>
            </div>
            <div class="config-status" id="status-browser"></div>
        </div>
        <div class="config-row config-row-2-1">
            <div class="form-group-sm">
                <label>Host</label>
                <input type="text" id="cfg-browser-host" placeholder="localhost" oninput="window.debouncedBrowserCheck()">
            </div>
            <div class="form-group-sm">
                <label>Port</label>
                <input type="text" id="cfg-browser-port" placeholder="3000" style="width: 80px;" oninput="window.debouncedBrowserCheck()">
            </div>
        </div>
        <div class="form-group-sm">
            <label>Token</label>
            <input type="text" id="cfg-browser-token" oninput="window.debouncedBrowserCheck()">
        </div>
        <button class="btn btn-secondary btn-sm" onclick="window.testBrowser()">Test Connection</button>
    </div>

    <!-- 8. LLM Providers (Full Width) -->
    <div class="card config-tile-full" id="tile-llm">
        <div class="config-tile-header">
            <div class="config-tile-icon" style="background: rgba(99, 102, 241, 0.1); color: #6366f1;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            </div>
            <div class="config-tile-title">
                <h3>LLM Providers</h3>
                <p>Language model endpoints for website enrichment</p>
            </div>
        </div>

        <div class="config-llm-tabs" id="llm-tabs"></div>
        <div id="llm-tab-panels"></div>

        <div style="margin-top: 12px;">
            <button class="btn btn-secondary btn-sm" onclick="window.addLlmProvider()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 14px; height: 14px;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Add Provider
            </button>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?php echo $base_url; ?>';

    // State
    var currentConfig = null;
    var debounceTimers = {};
    var abortControllers = {};
    var DEBOUNCE_MS = 1500;

    // SVG icons for status indicators
    var STATUS_ICONS = {
        loading: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>',
        ok: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
        fail: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>'
    };

    // OpenAI official logo SVG
    var OPENAI_ICON = '<svg viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg" style="width:16px;height:16px;"><path d="M22.282 9.821a5.985 5.985 0 00-.516-4.91 6.046 6.046 0 00-6.51-2.9A6.065 6.065 0 0011.694.123 6.116 6.116 0 005.291 2.7a6.006 6.006 0 00-4.024 2.913 6.052 6.052 0 00.742 7.164 5.98 5.98 0 00.516 4.911 6.047 6.047 0 006.51 2.9A6.065 6.065 0 0012.597 23.877a6.116 6.116 0 006.403-2.577 6.006 6.006 0 004.024-2.913 6.052 6.052 0 00-.742-7.164v.598zM12.597 22.14a4.57 4.57 0 01-2.932-1.065c.037-.02.102-.056.144-.081l4.868-2.812a.79.79 0 00.4-.693v-6.868l2.058 1.189a.073.073 0 01.04.056v5.684a4.59 4.59 0 01-4.578 4.59zm-9.847-4.215a4.557 4.557 0 01-.543-3.068c.036.021.099.06.144.084l4.868 2.812a.793.793 0 00.8 0l5.948-3.435v2.378a.074.074 0 01-.03.063L8.99 19.582a4.59 4.59 0 01-6.24-1.657zM1.542 7.857A4.56 4.56 0 013.94 5.846c0 .043-.001.119-.001.168v5.624a.79.79 0 00.399.693l5.948 3.435-2.058 1.189a.074.074 0 01-.071.005L3.21 14.147a4.59 4.59 0 01-1.668-6.29zm16.869 3.922l-5.948-3.435 2.058-1.189a.074.074 0 01.071-.005l4.947 2.857a4.577 4.577 0 01-.7 8.244v-5.78a.79.79 0 00-.399-.692h-.029zm2.047-3.078c-.036-.021-.099-.06-.144-.084l-4.868-2.812a.793.793 0 00-.8 0l-5.948 3.435V6.862a.074.074 0 01.03-.063l4.947-2.857a4.578 4.578 0 016.783 4.76zM8.396 12.56l-2.058-1.189a.073.073 0 01-.04-.056V5.631a4.578 4.578 0 017.51-3.514c-.037.02-.102.055-.144.08L8.796 5.01a.79.79 0 00-.4.693v6.858zm1.118-2.414l2.65-1.53 2.65 1.53v3.059l-2.65 1.53-2.65-1.53v-3.06z"/></svg>';

    // Generic AI / Qwen icon
    var QWEN_ICON = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>';

    function escapeHtml(text) {
        if (!text) return '';
        var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    function setStatus(elementId, state) {
        var el = document.getElementById(elementId);
        if (!el) return;
        el.className = 'config-status status-' + state;
        el.innerHTML = STATUS_ICONS[state] || '';
    }

    function debouncedCheck(serviceName, checkFn) {
        if (debounceTimers[serviceName]) clearTimeout(debounceTimers[serviceName]);
        debounceTimers[serviceName] = setTimeout(checkFn, DEBOUNCE_MS);
    }

    function abortableCheck(serviceName) {
        if (abortControllers[serviceName]) abortControllers[serviceName].abort();
        abortControllers[serviceName] = new AbortController();
        return abortControllers[serviceName].signal;
    }

    // ===== CONFIG LOAD =====
    function loadConfig() {
        fetch(baseUrl + 'api/config/load')
            .then(function(resp) { return resp.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.error || 'Failed to load');
                var configStatus = document.getElementById('config-file-status');
                configStatus.textContent = data.config_writable
                    ? ''
                    : 'The application settings are not writable. Check the settings file or mounted settings directory permissions.';
                configStatus.style.display = data.config_writable ? 'none' : 'block';
                currentConfig = data.config;
                populateAllFields();
                runAllChecks();
                if (typeof Notify !== 'undefined') Notify.success('Configuration loaded', 'Config', 2000);
            })
            .catch(function(e) {
                if (typeof Notify !== 'undefined') Notify.error('Failed to load configuration: ' + e.message);
                else console.error('Config load failed:', e.message);
            });
    }

    function populateAllFields() {
        // Database
        document.getElementById('cfg-db-host').value = currentConfig.database.host || '';
        document.getElementById('cfg-db-port').value = currentConfig.database.port || 3306;
        document.getElementById('cfg-db-user').value = currentConfig.database.user || '';
        document.getElementById('cfg-db-pass').value = currentConfig.database.pass || '';
        document.getElementById('cfg-db-name').value = currentConfig.database.db || '';

        // Apollo
        document.getElementById('cfg-apollo-key').value = currentConfig.apollo.apikey || '';
        document.getElementById('cfg-apollo-url').value = currentConfig.apollo.base_url || '';
        document.getElementById('cfg-apollo-webhook').value = currentConfig.apollo.webhook_url || '';

        // Google Places
        document.getElementById('cfg-gplaces-key').value = (currentConfig.google_places && currentConfig.google_places.api_key) || '';

        // App
        document.getElementById('cfg-app-name').value = currentConfig.app.name || '';
        document.getElementById('cfg-app-debug').checked = !!currentConfig.app.debug;
        document.getElementById('cfg-app-timezone').value = currentConfig.app.timezone || 'UTC';

        // Geocoding
        document.getElementById('cfg-geocoding-url').value = (currentConfig.geocoding && currentConfig.geocoding.url) || 'http://localhost:8080';
        document.getElementById('cfg-geocoding-threads').value = (currentConfig.geocoding && currentConfig.geocoding.threads) || 5;

        // Website Download
        document.getElementById('cfg-download-path').value = (currentConfig.website_download && currentConfig.website_download.download_path) || '';
        document.getElementById('cfg-download-threads').value = (currentConfig.website_download && currentConfig.website_download.threads) || 5;

        // Map
        document.getElementById('cfg-map-provider').value = (currentConfig.map && currentConfig.map.tile_provider) || 'local';
        document.getElementById('cfg-map-tile-url').value = (currentConfig.map && currentConfig.map.local_tile_url) || '';
        document.getElementById('cfg-map-lat').value = (currentConfig.map && currentConfig.map.default_lat) || -41.0;
        document.getElementById('cfg-map-lng').value = (currentConfig.map && currentConfig.map.default_lng) || 174.0;
        document.getElementById('cfg-map-zoom').value = (currentConfig.map && currentConfig.map.default_zoom) || 5;

        // OSM Database
        document.getElementById('cfg-osm-host').value = (currentConfig.osm && currentConfig.osm.host) || 'localhost';
        document.getElementById('cfg-osm-port').value = (currentConfig.osm && currentConfig.osm.port) || 5432;
        document.getElementById('cfg-osm-db').value = (currentConfig.osm && currentConfig.osm.db) || 'gis';
        document.getElementById('cfg-osm-user').value = (currentConfig.osm && currentConfig.osm.user) || '';
        document.getElementById('cfg-osm-pass').value = (currentConfig.osm && currentConfig.osm.pass) || '';

        // Browser
        document.getElementById('cfg-browser-host').value = (currentConfig.browser && currentConfig.browser.host) || 'localhost';
        document.getElementById('cfg-browser-port').value = (currentConfig.browser && currentConfig.browser.port) || 3000;
        document.getElementById('cfg-browser-token').value = (currentConfig.browser && currentConfig.browser.token) || '';

        // LLM Providers
        renderLlmProviders();

        // Initial path check
        checkDownloadPath();
    }

    // ===== GATHER CONFIG FOR SAVE =====
    function gatherConfig() {
        return {
            database: {
                host: document.getElementById('cfg-db-host').value,
                port: parseInt(document.getElementById('cfg-db-port').value) || 3306,
                user: document.getElementById('cfg-db-user').value,
                pass: document.getElementById('cfg-db-pass').value,
                db:   document.getElementById('cfg-db-name').value
            },
            apollo: {
                apikey:      document.getElementById('cfg-apollo-key').value,
                base_url:    document.getElementById('cfg-apollo-url').value,
                webhook_url: document.getElementById('cfg-apollo-webhook').value
            },
            google_places: {
                api_key: document.getElementById('cfg-gplaces-key').value
            },
            app: {
                name:     document.getElementById('cfg-app-name').value,
                debug:    document.getElementById('cfg-app-debug').checked,
                timezone: document.getElementById('cfg-app-timezone').value
            },
            geocoding: {
                threads: parseInt(document.getElementById('cfg-geocoding-threads').value) || 5,
                url:     document.getElementById('cfg-geocoding-url').value
            },
            website_download: {
                threads:       parseInt(document.getElementById('cfg-download-threads').value) || 5,
                download_path: document.getElementById('cfg-download-path').value
            },
            website_enrichment: currentConfig.website_enrichment,
            upload: currentConfig.upload,
            llm: {
                providers: gatherLlmProviders()
            },
            map: {
                default_lat:    parseFloat(document.getElementById('cfg-map-lat').value) || -41.0,
                default_lng:    parseFloat(document.getElementById('cfg-map-lng').value) || 174.0,
                default_zoom:   parseInt(document.getElementById('cfg-map-zoom').value) || 5,
                tile_provider:  document.getElementById('cfg-map-provider').value,
                local_tile_url: document.getElementById('cfg-map-tile-url').value
            },
            browser: {
                host: document.getElementById('cfg-browser-host').value,
                port: parseInt(document.getElementById('cfg-browser-port').value) || 3000,
                token: document.getElementById('cfg-browser-token').value
            },
            osm: {
                host: document.getElementById('cfg-osm-host').value,
                port: parseInt(document.getElementById('cfg-osm-port').value) || 5432,
                user: document.getElementById('cfg-osm-user').value,
                pass: document.getElementById('cfg-osm-pass').value,
                db:   document.getElementById('cfg-osm-db').value
            }
        };
    }

    // ===== SAVE =====
    window.saveAllConfig = function() {
        var btn = document.getElementById('btn-save-config');
        var originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px;animation:spin 1s linear infinite;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg> Saving...';

        var config = gatherConfig();
        fetch(baseUrl + 'api/config/save', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ config: config })
        })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Save failed');
            Notify.success('Configuration saved successfully');
            loadConfig();
        })
        .catch(function(e) {
            Notify.error('Failed to save: ' + e.message);
        })
        .finally(function() {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        });
    };

    window.cfgReload = function() {
        loadConfig();
    };

    // ===== RUN ALL CHECKS =====
    function runAllChecks() {
        checkOsm(false);
        checkGeocoding();
        checkMapTiles();
        checkAllLlmProviders();
        checkGooglePlaces();
        checkBrowser();
    }

    // ===== GEOCODING CHECK =====
    function checkGeocoding() {
        var url = document.getElementById('cfg-geocoding-url').value;
        if (!url) { setStatus('status-geocoding', 'fail'); return; }
        setStatus('status-geocoding', 'loading');
        var signal = abortableCheck('geocoding');
        fetch(baseUrl + 'api/config/test-geocoding', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ url: url }),
            signal: signal
        })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            setStatus('status-geocoding', data.available ? 'ok' : 'fail');
        })
        .catch(function(e) {
            if (e.name !== 'AbortError') setStatus('status-geocoding', 'fail');
        });
    }

    // ===== MAP TILES CHECK =====
    function checkMapTiles() {
        var url = document.getElementById('cfg-map-tile-url').value;
        if (!url) { setStatus('status-map', 'fail'); return; }
        setStatus('status-map', 'loading');
        var signal = abortableCheck('map');
        fetch(baseUrl + 'api/config/test-map', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ url: url }),
            signal: signal
        })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            setStatus('status-map', data.available ? 'ok' : 'fail');
        })
        .catch(function(e) {
            if (e.name !== 'AbortError') setStatus('status-map', 'fail');
        });
    }

    // ===== GOOGLE PLACES CHECK =====
    function checkGooglePlaces() {
        var key = document.getElementById('cfg-gplaces-key').value;
        if (!key) { setStatus('status-google-places', 'fail'); return; }
        setStatus('status-google-places', 'loading');
        var signal = abortableCheck('google-places');
        fetch(baseUrl + 'api/config/test-google-places', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ api_key: key }),
            signal: signal
        })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            setStatus('status-google-places', data.available ? 'ok' : 'fail');
        })
        .catch(function(e) {
            if (e.name !== 'AbortError') setStatus('status-google-places', 'fail');
        });
    }

    window.debouncedGooglePlacesCheck = function() {
        debouncedCheck('google-places', checkGooglePlaces);
    };

    window.testGooglePlaces = function() {
        setStatus('status-google-places', 'loading');
        var key = document.getElementById('cfg-gplaces-key').value;
        fetch(baseUrl + 'api/config/test-google-places', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ api_key: key })
        })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            if (data.available) {
                setStatus('status-google-places', 'ok');
                Notify.success('Google Places API connected', 'Google Places');
            } else {
                setStatus('status-google-places', 'fail');
                Notify.error(data.error || 'Connection failed (HTTP ' + (data.http_code || '?') + ')', 'Google Places');
            }
        })
        .catch(function(e) {
            setStatus('status-google-places', 'fail');
            Notify.error('Test failed: ' + e.message, 'Google Places');
        });
    };

    // ===== BROWSER CHECK =====
    function checkBrowser() {
        var host = document.getElementById('cfg-browser-host').value;
        var port = document.getElementById('cfg-browser-port').value;
        var token = document.getElementById('cfg-browser-token').value;
        if (!host || !port) { setStatus('status-browser', 'fail'); return; }
        setStatus('status-browser', 'loading');
        var signal = abortableCheck('browser');
        fetch(baseUrl + 'api/config/test-browser', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ host: host, port: parseInt(port), token: token }),
            signal: signal
        })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            setStatus('status-browser', data.available ? 'ok' : 'fail');
        })
        .catch(function(e) {
            if (e.name !== 'AbortError') setStatus('status-browser', 'fail');
        });
    }

    window.debouncedBrowserCheck = function() {
        debouncedCheck('browser', checkBrowser);
    };

    window.testBrowser = function() {
        setStatus('status-browser', 'loading');
        var host = document.getElementById('cfg-browser-host').value;
        var port = document.getElementById('cfg-browser-port').value;
        var token = document.getElementById('cfg-browser-token').value;
        fetch(baseUrl + 'api/config/test-browser', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ host: host, port: parseInt(port), token: token })
        })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            if (data.available) {
                setStatus('status-browser', 'ok');
                Notify.success('Browserless connected' + (data.version ? ' (v' + data.version + ')' : ''), 'Browser');
            } else {
                setStatus('status-browser', 'fail');
                Notify.error(data.error || 'Connection failed', 'Browser');
            }
        })
        .catch(function(e) {
            setStatus('status-browser', 'fail');
            Notify.error('Test failed: ' + e.message, 'Browser');
        });
    };

    // ===== DOWNLOAD PATH CHECK =====
    function checkDownloadPath() {
        var path = document.getElementById('cfg-download-path').value;
        var badge = document.getElementById('download-file-count');
        if (!path) {
            badge.innerHTML = '';
            return;
        }
        badge.innerHTML = 'Checking...';
        badge.style.color = 'var(--text-secondary)';
        fetch(baseUrl + 'api/config/test-path', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ path: path })
        })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            if (data.exists) {
                var count = (data.file_count || 0).toLocaleString();
                badge.innerHTML = count + ' files &middot; ' + (data.writable ? 'Writable' : 'Not writable');
                badge.style.color = data.writable ? 'var(--success-color)' : 'var(--danger-color)';
            } else {
                badge.innerHTML = 'Path not found';
                badge.style.color = 'var(--danger-color)';
            }
        })
        .catch(function() {
            badge.innerHTML = 'Check failed';
            badge.style.color = 'var(--danger-color)';
        });
    }

    // ===== TEST BUTTONS =====
    window.testDatabase = function() {
        setStatus('status-database', 'loading');
        fetch(baseUrl + 'api/config/test-database', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                host: document.getElementById('cfg-db-host').value,
                port: document.getElementById('cfg-db-port').value,
                user: document.getElementById('cfg-db-user').value,
                pass: document.getElementById('cfg-db-pass').value,
                db:   document.getElementById('cfg-db-name').value
            })
        })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            if (data.connected) {
                setStatus('status-database', 'ok');
                Notify.success('Connected to MySQL ' + (data.version || ''), 'Database');
            } else {
                setStatus('status-database', 'fail');
                Notify.error(data.error || 'Connection failed', 'Database');
            }
        })
        .catch(function(e) {
            setStatus('status-database', 'fail');
            Notify.error('Test failed: ' + e.message, 'Database');
        });
    };

    window.testApollo = function() {
        setStatus('status-apollo', 'loading');
        fetch(baseUrl + 'api/config/test-apollo', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                apikey:   document.getElementById('cfg-apollo-key').value,
                base_url: document.getElementById('cfg-apollo-url').value
            })
        })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            if (data.available) {
                setStatus('status-apollo', 'ok');
                Notify.success('Apollo.io API connected', 'Apollo.io');
            } else {
                setStatus('status-apollo', 'fail');
                Notify.error(data.error || 'Connection failed (HTTP ' + (data.http_code || '?') + ')', 'Apollo.io');
            }
        })
        .catch(function(e) {
            setStatus('status-apollo', 'fail');
            Notify.error('Test failed: ' + e.message, 'Apollo.io');
        });
    };

    window.testDownloadPath = function() {
        var path = document.getElementById('cfg-download-path').value;
        if (!path) {
            Notify.warning('Enter a path first', 'Website Download');
            return;
        }
        fetch(baseUrl + 'api/config/test-path', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ path: path })
        })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            if (!data.exists) {
                Notify.error('Directory does not exist: ' + escapeHtml(path), 'Path Test');
            } else if (!data.writable) {
                Notify.error('Directory exists but is not writable by the application', 'Path Test');
            } else {
                Notify.success('Path is valid and writable (' + (data.file_count || 0).toLocaleString() + ' files)', 'Path Test');
            }
        })
        .catch(function(e) {
            Notify.error('Test failed: ' + e.message, 'Path Test');
        });
    };

    function checkOsm(notify) {
        var statusText = document.getElementById('osm-connection-status');
        var statusIcon = document.getElementById('status-osm');
        clearTimeout(debounceTimers.osm);
        var signal = abortableCheck('osm');
        setStatus('status-osm', 'loading');
        statusIcon.setAttribute('aria-label', 'Checking connection');
        StatValue.set(statusText, 'Checking database connection and OpenStreetMap data...', false);
        return fetch(baseUrl + 'api/config/test-osm', {
            method: 'POST',
            signal: signal,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                host: document.getElementById('cfg-osm-host').value,
                port: document.getElementById('cfg-osm-port').value,
                user: document.getElementById('cfg-osm-user').value,
                pass: document.getElementById('cfg-osm-pass').value,
                db:   document.getElementById('cfg-osm-db').value
            })
        })
        .then(function(resp) {
            if (!resp.ok) throw new Error('Connection check failed (HTTP ' + resp.status + ')');
            return resp.json();
        })
        .then(function(data) {
            if (signal.aborted) return;
            if (data.success && data.connected) {
                setStatus('status-osm', 'ok');
                statusIcon.setAttribute('aria-label', 'Connected');
                StatValue.set(statusText, 'Connected. OpenStreetMap road and place data is readable.' + (data.version ? ' ' + data.version : ''), false);
                if (notify) Notify.success('OpenStreetMap database is ready', 'OSM Database');
            } else {
                setStatus('status-osm', 'fail');
                statusIcon.setAttribute('aria-label', 'Unavailable');
                StatValue.set(statusText, 'Unavailable: ' + (data.error || 'Connection failed'), true);
                if (notify) Notify.error(data.error || 'Connection failed', 'OSM Database');
            }
        })
        .catch(function(e) {
            if (signal.aborted || e.name === 'AbortError') return;
            setStatus('status-osm', 'fail');
            statusIcon.setAttribute('aria-label', 'Unavailable');
            StatValue.set(statusText, 'Could not check database: ' + e.message, true);
            if (notify) Notify.error('Test failed: ' + e.message, 'OSM Database');
        });
    }

    window.testOsm = function() { return checkOsm(true); };

    // ===== LLM PROVIDERS =====
    function getLlmTabIcon(name) {
        var lower = (name || '').toLowerCase();
        if (lower.includes('openai') || lower.includes('gpt')) {
            return OPENAI_ICON;
        }
        return QWEN_ICON;
    }

    function renderLlmProviders() {
        var providers = (currentConfig.llm && currentConfig.llm.providers) || [];
        var tabsEl = document.getElementById('llm-tabs');
        var panelsEl = document.getElementById('llm-tab-panels');
        tabsEl.innerHTML = '';
        panelsEl.innerHTML = '';

        if (providers.length === 0) {
            panelsEl.innerHTML = '<p style="color: var(--text-secondary); font-size: 13px;">No LLM providers configured. Click "Add Provider" to get started.</p>';
            return;
        }

        providers.forEach(function(provider, idx) {
            // Tab
            var tab = document.createElement('div');
            tab.className = 'config-llm-tab' + (idx === 0 ? ' active' : '');
            tab.dataset.idx = idx;
            tab.innerHTML = getLlmTabIcon(provider.name) +
                ' <span>' + escapeHtml(provider.name || 'Provider ' + (idx + 1)) + '</span>' +
                ' <span class="config-status" id="status-llm-' + idx + '"></span>';
            tab.onclick = function() { switchLlmTab(idx); };
            tabsEl.appendChild(tab);

            // Panel
            var panel = document.createElement('div');
            panel.id = 'llm-panel-' + idx;
            panel.style.display = idx === 0 ? '' : 'none';
            panel.innerHTML = buildLlmPanelHtml(provider, idx);
            panelsEl.appendChild(panel);
        });
    }

    function buildLlmPanelHtml(provider, idx) {
        return '<div class="config-row config-row-2">' +
            '<div class="form-group-sm">' +
                '<label>Provider Name</label>' +
                '<input type="text" id="cfg-llm-' + idx + '-name" value="' + escapeHtml(provider.name || '') + '">' +
            '</div>' +
            '<div class="form-group-sm">' +
                '<label>API URL (chat completions)</label>' +
                '<input type="text" id="cfg-llm-' + idx + '-url" value="' + escapeHtml(provider.url || '') + '" oninput="window.debouncedLlmCheck(' + idx + ')">' +
            '</div>' +
        '</div>' +
        '<div class="config-row config-row-2">' +
            '<div class="form-group-sm">' +
                '<label>Model</label>' +
                '<select id="cfg-llm-' + idx + '-model">' +
                    '<option value="' + escapeHtml(provider.model || '') + '">' + escapeHtml(provider.model || '-- select --') + '</option>' +
                '</select>' +
            '</div>' +
            '<div class="form-group-sm">' +
                '<label>API Token</label>' +
                '<input type="password" id="cfg-llm-' + idx + '-token" autocomplete="off" data-1p-ignore value="' + escapeHtml(provider.token || '') + '" oninput="window.debouncedLlmCheck(' + idx + ')">' +
            '</div>' +
        '</div>' +
        '<div class="config-row config-row-3">' +
            '<div class="form-group-sm">' +
                '<label>Temperature</label>' +
                '<input type="text" id="cfg-llm-' + idx + '-temp" value="' + (provider.temperature != null ? provider.temperature : 1) + '" style="width:80px;">' +
            '</div>' +
            '<div class="form-group-sm">' +
                '<label>Max Tokens</label>' +
                '<input type="text" id="cfg-llm-' + idx + '-maxtokens" value="' + (provider.max_completion_tokens != null ? provider.max_completion_tokens : 200) + '" style="width:100px;">' +
            '</div>' +
            '<div class="form-group-sm">' +
                '<label>Rate Limit (req/s)</label>' +
                '<input type="text" id="cfg-llm-' + idx + '-ratelimit" value="' + (provider.rate_limit != null ? provider.rate_limit : 180) + '" style="width:100px;">' +
            '</div>' +
        '</div>' +
        '<div class="llm-panel-actions">' +
            '<button class="btn btn-secondary btn-sm" onclick="window.testLlmProvider(' + idx + ')">' +
                'Test Connection &amp; Fetch Models' +
            '</button>' +
            '<button class="btn btn-secondary btn-sm" style="color: var(--danger-color);" onclick="window.removeLlmProvider(' + idx + ')">' +
                'Remove Provider' +
            '</button>' +
        '</div>';
    }

    function switchLlmTab(idx) {
        document.querySelectorAll('.config-llm-tab').forEach(function(t) { t.classList.remove('active'); });
        document.querySelectorAll('[id^="llm-panel-"]').forEach(function(p) { p.style.display = 'none'; });
        var tab = document.querySelector('.config-llm-tab[data-idx="' + idx + '"]');
        if (tab) tab.classList.add('active');
        var panel = document.getElementById('llm-panel-' + idx);
        if (panel) panel.style.display = '';
    }

    function checkLlmProvider(idx, notify) {
        var urlEl = document.getElementById('cfg-llm-' + idx + '-url');
        var tokenEl = document.getElementById('cfg-llm-' + idx + '-token');
        var nameEl = document.getElementById('cfg-llm-' + idx + '-name');
        var providerName = (nameEl && nameEl.value) || ('Provider ' + (idx + 1));
        if (!urlEl || !urlEl.value) { setStatus('status-llm-' + idx, 'fail'); return; }

        setStatus('status-llm-' + idx, 'loading');
        var signal = abortableCheck('llm-' + idx);

        fetch(baseUrl + 'api/config/test-llm', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                url: urlEl.value,
                token: tokenEl ? tokenEl.value : '',
                provider_index: idx
            }),
            signal: signal
        })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            setStatus('status-llm-' + idx, data.available ? 'ok' : 'fail');

            // Populate model dropdown
            if (data.available && data.models && data.models.length > 0) {
                var select = document.getElementById('cfg-llm-' + idx + '-model');
                if (select) {
                    var currentVal = select.value;
                    select.innerHTML = '';
                    data.models.forEach(function(m) {
                        var opt = document.createElement('option');
                        opt.value = m;
                        opt.textContent = m;
                        if (m === currentVal) opt.selected = true;
                        select.appendChild(opt);
                    });
                    if (currentVal && data.models.indexOf(currentVal) === -1) {
                        var opt = document.createElement('option');
                        opt.value = currentVal;
                        opt.textContent = currentVal + ' (not found on server)';
                        opt.selected = true;
                        select.insertBefore(opt, select.firstChild);
                    }
                }
                if (notify) Notify.success('Connected — ' + data.models.length + ' model(s) available', providerName);
            } else if (notify) {
                if (data.available) {
                    Notify.success('Connected but no models returned', providerName);
                } else {
                    Notify.error(data.error || 'Connection failed', providerName);
                }
            }
        })
        .catch(function(e) {
            if (e.name !== 'AbortError') {
                setStatus('status-llm-' + idx, 'fail');
                if (notify) Notify.error('Test failed: ' + e.message, providerName);
            }
        });
    }

    function checkAllLlmProviders() {
        var providers = (currentConfig.llm && currentConfig.llm.providers) || [];
        providers.forEach(function(_, idx) { checkLlmProvider(idx); });
    }

    function gatherLlmProviders() {
        var panels = document.querySelectorAll('[id^="llm-panel-"]');
        var providers = [];
        panels.forEach(function(panel, idx) {
            var nameEl = document.getElementById('cfg-llm-' + idx + '-name');
            if (!nameEl) return;
            providers.push({
                name: nameEl.value || '',
                url: (document.getElementById('cfg-llm-' + idx + '-url') || {}).value || '',
                model: (document.getElementById('cfg-llm-' + idx + '-model') || {}).value || '',
                token: (document.getElementById('cfg-llm-' + idx + '-token') || {}).value || '',
                temperature: parseFloat((document.getElementById('cfg-llm-' + idx + '-temp') || {}).value) || 1,
                max_completion_tokens: parseInt((document.getElementById('cfg-llm-' + idx + '-maxtokens') || {}).value) || 200,
                rate_limit: parseInt((document.getElementById('cfg-llm-' + idx + '-ratelimit') || {}).value) || 180
            });
        });
        return providers;
    }

    window.debouncedLlmCheck = function(idx) {
        debouncedCheck('llm-' + idx, function() { checkLlmProvider(idx); });
    };

    window.testLlmProvider = function(idx) {
        checkLlmProvider(idx, true);
    };

    window.addLlmProvider = function() {
        if (!currentConfig.llm) currentConfig.llm = { providers: [] };
        currentConfig.llm.providers = gatherLlmProviders();
        currentConfig.llm.providers.push({
            name: 'New Provider',
            url: '',
            model: '',
            token: '',
            temperature: 1,
            max_completion_tokens: 200,
            rate_limit: 180
        });
        renderLlmProviders();
        switchLlmTab(currentConfig.llm.providers.length - 1);
    };

    window.removeLlmProvider = async function(idx) {
        if (!await AppUI.confirm('Remove this LLM provider?', {title: 'Remove provider', confirmLabel: 'Remove', destructive: true})) return;
        currentConfig.llm.providers = gatherLlmProviders();
        currentConfig.llm.providers.splice(idx, 1);
        renderLlmProviders();
        if (currentConfig.llm.providers.length > 0) {
            checkAllLlmProviders();
        }
    };

    // ===== INPUT EVENT BINDINGS =====
    ['host', 'port', 'db', 'user', 'pass'].forEach(function(field) {
        document.getElementById('cfg-osm-' + field).addEventListener('input', function() {
            if (abortControllers.osm) abortControllers.osm.abort();
            setStatus('status-osm', 'loading');
            document.getElementById('status-osm').setAttribute('aria-label', 'Waiting to check changes');
            StatValue.set(document.getElementById('osm-connection-status'), 'Settings changed. Waiting to check connection...', false);
            debouncedCheck('osm', function() { checkOsm(false); });
        });
    });
    document.getElementById('cfg-geocoding-url').addEventListener('input', function() {
        debouncedCheck('geocoding', checkGeocoding);
    });

    document.getElementById('cfg-map-tile-url').addEventListener('input', function() {
        debouncedCheck('map', checkMapTiles);
    });

    document.getElementById('cfg-download-path').addEventListener('input', function() {
        debouncedCheck('download', checkDownloadPath);
    });

    // ===== INIT =====
    loadConfig();

});
</script>
