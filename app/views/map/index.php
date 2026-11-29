<style>
    /* Override main content padding for full map height */
    .main-content {
        padding: 0;
        display: flex;
        flex-direction: column;
    }

    .map-controls {
        padding: 12px 24px;
        background: var(--card-bg);
        border-bottom: 1px solid var(--border-color);
        display: flex;
        gap: 16px;
        flex-wrap: wrap;
        align-items: center;
        position: relative;
        z-index: 500;
    }

    #map {
        flex: 1;
        min-height: 500px;
    }

    /* ── Custom dropdown base ── */
    .custom-dropdown {
        position: relative;
    }

    .custom-dropdown-trigger {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 7px 12px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        font-size: 14px;
        background: var(--card-bg);
        cursor: pointer;
        user-select: none;
        white-space: nowrap;
        transition: border-color 0.15s, opacity 0.15s;
    }

    .custom-dropdown-trigger:hover {
        border-color: var(--primary-color);
    }

    .custom-dropdown-trigger .dd-arrow {
        margin-left: auto;
        font-size: 10px;
        color: var(--text-secondary);
        transition: transform 0.2s;
    }

    .custom-dropdown.open .dd-arrow {
        transform: rotate(180deg);
    }

    .custom-dropdown-trigger .dd-label {
        font-weight: 500;
        color: var(--text-secondary);
    }

    .custom-dropdown-trigger .dd-value {
        color: var(--text-primary);
    }

    /* ── Map Layer dropdown ── */
    .ml-trigger {
        min-width: 260px;
    }

    .ml-panel {
        visibility: hidden;
        opacity: 0;
        pointer-events: none;
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        width: 520px;
        max-height: 60vh;
        overflow-y: auto;
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        z-index: 600;
        padding: 6px;
        transition: opacity 0.15s;
    }

    .custom-dropdown.open .ml-panel {
        visibility: visible;
        opacity: 1;
        pointer-events: auto;
    }

    .ml-loading {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 24px 12px;
        color: var(--text-secondary);
        font-size: 13px;
    }

    .ml-loading .stat-loading {
        width: 16px;
        height: 16px;
    }

    .ml-card {
        display: flex;
        gap: 12px;
        padding: 8px;
        border-radius: 8px;
        cursor: pointer;
        transition: background 0.1s;
        border: 2px solid transparent;
    }

    .ml-card:hover {
        background: var(--light-bg);
    }

    .ml-card.selected {
        border-color: var(--primary-color);
        background: rgba(99, 102, 241, 0.04);
    }

    .ml-card-preview {
        width: 150px;
        height: 110px;
        border-radius: 6px;
        overflow: hidden;
        flex-shrink: 0;
        background: #e5e7eb;
        position: relative;
    }

    .ml-preview-loader {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #e5e7eb;
        z-index: 10;
        transition: opacity 0.3s;
    }

    .ml-preview-loader.loaded {
        opacity: 0;
        pointer-events: none;
    }

    .ml-card-info {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 0;
    }

    .ml-card-name {
        font-weight: 600;
        font-size: 14px;
        color: var(--text-primary);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ml-card-topstats {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        font-size: 11px;
        color: var(--text-secondary);
    }

    .ml-card-topstats span {
        background: var(--light-bg);
        padding: 2px 6px;
        border-radius: 4px;
        white-space: nowrap;
    }

    .ml-card-sources {
        display: flex;
        flex-direction: column;
        gap: 2px;
        margin-top: 2px;
    }

    .ml-src-row {
        display: flex;
        align-items: center;
        gap: 4px;
        font-size: 11px;
        color: var(--text-secondary);
    }

    .ml-src-row svg {
        width: 14px;
        height: 14px;
        flex-shrink: 0;
    }

    .ml-src-count {
        font-weight: 600;
        color: var(--text-primary);
        min-width: 28px;
    }

    .stat-loading {
        display: inline-block;
        width: 12px;
        height: 12px;
        border: 1.5px solid var(--border-color);
        border-top-color: var(--primary-color);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    /* ── Data Source dropdown ── */
    .ds-trigger {
        min-width: 220px;
    }

    .ds-trigger.disabled {
        opacity: 0.45;
        pointer-events: none;
        cursor: default;
    }

    .ds-trigger .ds-icon-wrap {
        display: flex;
        align-items: center;
    }

    .ds-trigger .ds-icon-wrap svg {
        width: 18px;
        height: 18px;
    }

    .ds-trigger .ds-count-badge {
        font-size: 12px;
        font-weight: 600;
        color: var(--primary-color);
        margin-left: 4px;
    }

    .ds-panel {
        visibility: hidden;
        opacity: 0;
        pointer-events: none;
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        width: 260px;
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        z-index: 600;
        padding: 4px;
        transition: opacity 0.15s;
    }

    .custom-dropdown.open .ds-panel {
        visibility: visible;
        opacity: 1;
        pointer-events: auto;
    }

    .ds-option {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 10px;
        border-radius: 6px;
        cursor: pointer;
        transition: background 0.1s;
        border: 2px solid transparent;
    }

    .ds-option:hover {
        background: var(--light-bg);
    }

    .ds-option.selected {
        border-color: var(--primary-color);
        background: rgba(99, 102, 241, 0.04);
    }

    .ds-option svg {
        width: 20px;
        height: 20px;
        flex-shrink: 0;
    }

    .ds-option-name {
        flex: 1;
        font-size: 13px;
        font-weight: 500;
        color: var(--text-primary);
    }

    .ds-option-count {
        font-size: 13px;
        font-weight: 600;
        color: var(--primary-color);
    }

    /* ── BIC filter dropdown ── */
    .bic-filter-wrap {
        display: none;
    }

    .bic-filter-wrap.visible {
        display: flex;
        align-items: center;
    }

    .bic-filter-wrap select {
        padding: 7px 28px 7px 10px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        font-size: 13px;
        font-family: inherit;
        background: var(--card-bg);
        color: var(--text-primary);
        cursor: pointer;
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%236b7280'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 10px center;
        max-width: 340px;
        transition: border-color 0.15s;
    }

    .bic-filter-wrap select:hover {
        border-color: var(--primary-color);
    }

    .bic-filter-wrap select:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.15);
    }

    .bic-hidden {
        display: none !important;
    }

    /* ── Display mode toggle ── */
    .dm-toggle {
        display: none;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        overflow: hidden;
    }

    .dm-toggle.visible {
        display: flex;
    }

    .dm-toggle-btn {
        display: flex;
        align-items: center;
        gap: 5px;
        padding: 7px 12px;
        font-size: 13px;
        font-family: inherit;
        font-weight: 500;
        background: var(--card-bg);
        color: var(--text-secondary);
        border: none;
        cursor: pointer;
        transition: background 0.15s, color 0.15s;
        white-space: nowrap;
    }

    .dm-toggle-btn:not(:last-child) {
        border-right: 1px solid var(--border-color);
    }

    .dm-toggle-btn:hover {
        background: var(--light-bg);
    }

    .dm-toggle-btn.active {
        background: var(--primary-color);
        color: #fff;
    }

    .dm-toggle-btn svg {
        width: 16px;
        height: 16px;
    }

    /* ── Data source loading indicator ── */
    .ds-loading-spinner {
        display: none;
        width: 20px;
        height: 20px;
        border: 2.5px solid var(--border-color);
        border-top-color: var(--primary-color);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
        flex-shrink: 0;
    }

    .ds-loading-spinner.active {
        display: block;
    }

    /* ── Popup styles ── */
    .popup-content {
        font-size: 13px;
        line-height: 1.5;
        max-width: 280px;
    }

    .popup-content strong {
        display: block;
        margin-bottom: 8px;
        color: var(--primary-color);
    }

    .popup-content img {
        max-width: 120px;
        max-height: 80px;
        display: block;
        margin: 8px 0;
        border-radius: 4px;
    }

    .popup-content p {
        margin: 8px 0;
        font-size: 12px;
        color: var(--text-secondary);
    }

    .popup-content small {
        display: block;
        margin-top: 8px;
        color: var(--text-secondary);
    }

    .popup-business + .popup-business { border-top: 1px solid var(--border-color); margin-top: 12px; padding-top: 12px; }
    .popup-heading { display: flex; align-items: center; gap: 8px; }
    .popup-heading strong { margin: 0; }
    .popup-content .popup-favicon { width: 24px; height: 24px; object-fit: contain; flex-shrink: 0; }
    .popup-photos { display: flex; flex-wrap: wrap; gap: 6px; }
    .popup-content .popup-photo { width: 120px; height: 80px; object-fit: cover; margin: 0; }
    #map-plot-count { font-size: 12px; color: var(--text-secondary); }
</style>

<div class="map-controls">
    <div style="flex: 1; display: flex; gap: 16px; align-items: center; flex-wrap: wrap;">
        <!-- Map Layer custom dropdown -->
        <div class="custom-dropdown" id="ml-dropdown">
            <div class="custom-dropdown-trigger ml-trigger" id="ml-trigger">
                <span class="dd-label">Map Layer:</span>
                <span class="dd-value" id="ml-selected-name">-- None --</span>
                <span class="dd-arrow">&#9660;</span>
            </div>
            <div class="ml-panel" id="ml-panel">
                <div id="ml-cards-container">
                    <div class="ml-loading" id="ml-loading">
                        <span class="stat-loading"></span>
                        Loading available maps...
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Source custom dropdown -->
        <div class="custom-dropdown" id="ds-dropdown">
            <div class="custom-dropdown-trigger ds-trigger disabled" id="ds-trigger">
                <span class="ds-icon-wrap" id="ds-selected-icon"></span>
                <span class="dd-value" id="ds-selected-name">Data Source</span>
                <span class="ds-count-badge" id="ds-selected-count"></span>
                <span class="dd-arrow">&#9660;</span>
            </div>
            <div class="ds-panel" id="ds-panel">
                <div class="ds-option selected" data-source="companies-office">
                    <img src="<?php echo $base_url; ?>public/images/companies_office-logo-2026.png" alt="CO" style="width:16px;height:16px;object-fit:contain">
                    <span class="ds-option-name">Companies Office</span>
                    <span class="ds-option-count" id="ds-count-co">-</span>
                </div>
                <div class="ds-option" data-source="google-maps">
                    <img src="<?php echo $base_url; ?>public/images/Google_Maps_Logo_2020.svg" alt="GM" style="width:16px;height:16px;object-fit:contain">
                    <span class="ds-option-name">Google Maps</span>
                    <span class="ds-option-count" id="ds-count-gm">-</span>
                </div>
                <div class="ds-option" data-source="osm">
                    <img src="<?php echo $base_url; ?>public/images/openstreetmap-icon.svg" alt="OpenStreetMap" style="width:16px;height:16px;object-fit:contain">
                    <span class="ds-option-name">OpenStreetMap</span>
                    <span class="ds-option-count" id="ds-count-osm">-</span>
                </div>
            </div>
        </div>

        <!-- BIC Industry filter (visible only for Companies Office) -->
        <div class="bic-filter-wrap" id="bic-filter-wrap">
            <select id="bic-filter">
                <option value="">All Industries</option>
                <option value="A">A | Agriculture, Forestry and Fishing</option>
                <option value="B">B | Mining</option>
                <option value="C">C | Manufacturing</option>
                <option value="D">D | Electricity, Gas, Water and Waste Services</option>
                <option value="E">E | Construction</option>
                <option value="F">F | Wholesale Trade</option>
                <option value="G">G | Retail Trade</option>
                <option value="H">H | Accommodation and Food Services</option>
                <option value="I">I | Transport, Postal and Warehousing</option>
                <option value="J">J | Information Media and Telecommunications</option>
                <option value="K">K | Financial and Insurance Services</option>
                <option value="L">L | Rental, Hiring and Real Estate Services</option>
                <option value="M">M | Professional, Scientific and Technical Services</option>
                <option value="N">N | Administrative and Support Services</option>
                <option value="O">O | Public Administration and Safety</option>
                <option value="P">P | Education and Training</option>
                <option value="Q">Q | Health Care and Social Assistance</option>
                <option value="R">R | Arts and Recreation Services</option>
                <option value="S">S | Other Services</option>
            </select>
        </div>

        <!-- Display mode toggle -->
        <div class="dm-toggle" id="dm-toggle">
            <button class="dm-toggle-btn active" data-mode="markers">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><circle cx="5" cy="7" r="2"/><circle cx="19" cy="8" r="2"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="17" r="2"/></svg>
                Markers
            </button>
            <button class="dm-toggle-btn" data-mode="heatmap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2c-4 4-7 7-7 11a7 7 0 0014 0c0-4-3-7-7-11z"/><circle cx="12" cy="14" r="3" fill="currentColor" opacity="0.3"/></svg>
                Heat Map
            </button>
        </div>

        <div class="ds-loading-spinner" id="ds-loading"></div>
        <span id="map-plot-count" role="status" aria-live="polite"></span>
    </div>

    <button class="btn btn-secondary" id="reset-map-btn" onclick="resetMapView()">Reset View</button>
</div>

<div id="map"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const mapConfig = {
        defaultLat: <?php echo $config['map']['default_lat']; ?>,
        defaultLng: <?php echo $config['map']['default_lng']; ?>,
        defaultZoom: <?php echo $config['map']['default_zoom']; ?>,
        tileUrl: '<?php echo $config['map']['local_tile_url']; ?>'
    };

    const baseUrl = '<?php echo $base_url; ?>';

    // SVG icon strings for data sources
    const DS_ICONS = {
        'companies-office': '<img src="' + baseUrl + 'public/images/companies_office-logo-2026.png" alt="CO" style="width:16px;height:16px;object-fit:contain">',
        'google-maps': '<img src="' + baseUrl + 'public/images/Google_Maps_Logo_2020.svg" alt="GM" style="width:16px;height:16px;object-fit:contain">',
        'osm': '<img src="' + baseUrl + 'public/images/openstreetmap-icon.svg" alt="OpenStreetMap" style="width:16px;height:16px;object-fit:contain">'
    };

    const DS_NAMES = {
        'companies-office': 'Companies Office',
        'google-maps': 'Google Maps',
        'osm': 'OpenStreetMap'
    };

    // ── Main map init ──
    const map = L.map('map').setView(
        [mapConfig.defaultLat, mapConfig.defaultLng],
        mapConfig.defaultZoom
    );

    L.tileLayer(mapConfig.tileUrl, {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    window.businessMap = map;

    let currentKmlLayer = null;
    let businessMarkerGroup = L.layerGroup();

    // ── State ──
    let mapsData = [];           // All maps with stats
    let selectedMapId = null;
    let selectedSource = 'companies-office';
    let displayMode = 'markers'; // 'markers' or 'heatmap'
    let miniMaps = {};           // Lazy-init mini Leaflet instances
    let miniMapsInited = new Set(); // Track which map IDs have been initialized
    let mapsLoaded = false;
    let currentHeatLayer = null;
    let lastLoadedPoints = [];   // Store lat/lng from last data load for mode switching

    // ── localStorage persistence ──
    const LS_MAP = 'bcs_map_selectedMap';
    const LS_SRC = 'bcs_map_selectedSource';
    const LS_MODE = 'bcs_map_displayMode';

    function saveState() {
        try {
            localStorage.setItem(LS_MAP, selectedMapId || '');
            localStorage.setItem(LS_SRC, selectedSource);
            localStorage.setItem(LS_MODE, displayMode);
        } catch(e) {}
    }

    // ── Utility functions ──
    function escapeHtml(text) {
        if (!text) return '';
        const escMap = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => escMap[m]);
    }

    function formatOsmType(type) {
        if (!type) return '';
        return type.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    }

    function fmtNum(n) {
        return (n || 0).toLocaleString();
    }

    // ── Map marker functions ──
    function clearHeatLayer() {
        if (currentHeatLayer) {
            map.removeLayer(currentHeatLayer);
            currentHeatLayer = null;
        }
    }

    function clearMarkers() {
        businessMarkerGroup.clearLayers();
        businessMarkerGroup.remove();
        clearHeatLayer();
        lastLoadedPoints = [];
        document.getElementById('map-plot-count').textContent = '';
    }

    function clearAll() {
        ++loadGeneration;
        hideDsLoading();
        if (currentKmlLayer) {
            map.removeLayer(currentKmlLayer);
            currentKmlLayer = null;
        }
        clearMarkers();
    }

    function renderHeatMap(points) {
        clearHeatLayer();
        businessMarkerGroup.remove();
        if (points.length === 0) return;
        currentHeatLayer = L.heatLayer(points, {
            radius: 25,
            blur: 15,
            maxZoom: 17,
            max: 1.0,
            gradient: {0.2: '#0000ff', 0.4: '#00ffff', 0.6: '#00ff00', 0.8: '#ffff00', 1.0: '#ff0000'}
        }).addTo(map);
    }

    function getHeatPointsForCurrentFilter() {
        if (selectedSource !== 'companies-office' || !bicFilterSelect.value) {
            return lastLoadedPoints;
        }
        // Filter points by BIC code
        const filtered = [];
        businessMarkerGroup.eachLayer(function(marker) {
            visibleBusinesses(marker).forEach(b => filtered.push([b.lat, b.lon]));
        });
        return filtered;
    }

    function applyDisplayMode() {
        if (displayMode === 'heatmap') {
            renderHeatMap(getHeatPointsForCurrentFilter());
        } else if (displayMode === 'markers') {
            clearHeatLayer();
            if (lastLoadedPoints.length > 0) {
                businessMarkerGroup.addTo(map);
                if (selectedSource === 'companies-office') applyBicFilter();
            }
        }
    }

    function renderPolygon(data) {
        if (currentKmlLayer) {
            map.removeLayer(currentKmlLayer);
            currentKmlLayer = null;
        }
        if (data.polygon && data.polygon.length >= 3) {
            currentKmlLayer = L.polygon(data.polygons || data.polygon, {
                color: '#e74c3c',
                weight: 2,
                opacity: 0.8,
                fillColor: '#e74c3c',
                fillOpacity: 0.15,
            }).addTo(map);
            currentKmlLayer.bindPopup('<strong>' + escapeHtml(data.name) + '</strong>');
            map.fitBounds(currentKmlLayer.getBounds(), { padding: [30, 30] });
        }
    }

    function visibleBusinesses(marker) {
        return marker.businesses.filter(b => selectedSource !== 'companies-office' || !bicFilterSelect.value || (b.bic_codes || [b.bic_code]).includes(bicFilterSelect.value));
    }

    function popupBusiness(business) {
        const image = (url, alt, cls) => `<img class="${cls}" src="${escapeHtml(url)}" alt="${escapeHtml(alt)}" loading="lazy" onerror="this.remove()">`;
        const photos = (business.images || []).map(photo => image(baseUrl + photo.url, photo.alt || 'Business photo', 'popup-photo')).join('');
        return `<article class="popup-business">
            <div class="popup-heading">${business.favicon_url ? image(baseUrl + business.favicon_url, 'Website favicon', 'popup-favicon') : ''}<strong>${escapeHtml(business.name)}</strong></div>
            ${business.primary_industry ? `<p>${escapeHtml(business.primary_industry)}</p>` : ''}
            ${business.logo_url ? image(business.logo_url, 'Company logo', 'popup-logo') : ''}
            <p>${escapeHtml(business.description || formatOsmType(business.business_type) || 'No description available')}</p>
            ${photos ? `<div class="popup-photos">${photos}</div>` : ''}
            ${business.id != null ? `<small>ID: ${escapeHtml(String(business.id))}</small>` : ''}
        </article>`;
    }

    function renderLocations(data, source) {
        clearMarkers();
        const businesses = source === 'osm' ? (data.pois || []) : (data.businesses || []);
        const locations = new Map();
        const seen = new Set();
        businesses.forEach(b => {
            const key = `${b.lat},${b.lon}`;
            const recordKey = `${b.id}|${key}`;
            if (b.id != null && seen.has(recordKey)) return;
            seen.add(recordKey);
            if (!locations.has(key)) locations.set(key, []);
            locations.get(key).push(b);
            lastLoadedPoints.push([b.lat, b.lon]);
        });
        locations.forEach(members => {
            const first = members[0];
            const enriched = members.some(b => b.description);
            const marker = L.circleMarker([first.lat, first.lon], {
                radius: members.length > 1 ? 10 : 8,
                fillColor: source === 'osm' ? '#f59e0b' : source === 'google-maps' ? (enriched ? '#8b5cf6' : '#c4b5fd') : (enriched ? '#10b981' : '#3b82f6'),
                color: source === 'osm' ? '#d97706' : source === 'google-maps' ? (enriched ? '#7c3aed' : '#a78bfa') : (enriched ? '#059669' : '#1e40af'),
                weight: 2, opacity: 1, fillOpacity: 0.8
            });
            marker.businesses = members;
            marker.bindPopup(() => {
                const visible = visibleBusinesses(marker);
                return `<div class="popup-content">${visible.length > 1 ? `<p><b>${visible.length} businesses at this location</b></p>` : ''}${visible.map(popupBusiness).join('')}</div>`;
            }, {maxWidth: 320, maxHeight: 400});
            businessMarkerGroup.addLayer(marker);
        });
        applyDisplayMode();
        updatePlotCount();
        if (!businesses.length) Notify.warning(`No businesses found within "${data.name}"`, DS_NAMES[source], 5000);
    }

    function updatePlotCount() {
        let businesses = 0, locations = 0;
        businessMarkerGroup.eachLayer(marker => {
            const count = visibleBusinesses(marker).length;
            businesses += count;
            if (count) locations++;
        });
        document.getElementById('map-plot-count').textContent = `${fmtNum(businesses)} ${businesses === 1 ? 'business' : 'businesses'} at ${fmtNum(locations)} ${locations === 1 ? 'location' : 'locations'}`;
    }
    function apiFetch(url) {
        return fetch(url)
            .then(response => response.json().then(data => {
                if (!response.ok || !data.success) {
                    const err = new Error(data.error || `API Error: ${response.status} ${response.statusText}`);
                    err.detail = data.detail || null;
                    err.statusCode = response.status;
                    throw err;
                }
                return data;
            }));
    }

    // ── Load map data (markers) ──
    const dsSpinner = document.getElementById('ds-loading');

    function showDsLoading() { dsSpinner.classList.add('active'); }
    function hideDsLoading() { dsSpinner.classList.remove('active'); }

    let loadGeneration = 0;
    function loadMapData() {
        const generation = ++loadGeneration;
        clearMarkers();
        if (!selectedMapId) { hideDsLoading(); return; }
        const source = selectedSource;
        const endpoints = {'companies-office':'businesses', 'google-maps':'gm-businesses', 'osm':'osm-pois'};
        showDsLoading();
        apiFetch(baseUrl + 'api/maps/' + endpoints[source] + '?id=' + encodeURIComponent(selectedMapId))
            .then(data => {
                if (generation !== loadGeneration) return;
                renderPolygon(data);
                renderLocations(data, source);
            })
            .catch(error => {
                if (generation !== loadGeneration) return;
                console.error('Error loading map data:', error);
                Notify.error(error.message || 'Failed to load map data', 'Map Error', 0, error.detail);
            })
            .finally(() => { if (generation === loadGeneration) hideDsLoading(); });
    }
    function renderMapLayerCards() {
        const container = document.getElementById('ml-cards-container');
        container.innerHTML = '';

        if (mapsData.length === 0) {
            container.innerHTML = '<div class="ml-loading" style="color:var(--text-secondary)">No maps available</div>';
            return;
        }

        mapsData.forEach(function(m) {
            const card = document.createElement('div');
            card.className = 'ml-card' + (selectedMapId == m.id ? ' selected' : '');
            card.dataset.mapId = m.id;

            const hasArea = m.area_sqkm !== undefined;
            const hasCounts = m.business_count !== undefined;

            card.innerHTML =
                '<div class="ml-card-preview" id="ml-preview-' + m.id + '">' +
                    '<div class="ml-preview-loader" id="ml-loader-' + m.id + '"><span class="stat-loading"></span></div>' +
                '</div>' +
                '<div class="ml-card-info">' +
                    '<div class="ml-card-name">' + escapeHtml(m.name) + '</div>' +
                    '<div class="ml-card-topstats">' +
                        '<span id="ml-area-' + m.id + '">' + (hasArea ? m.area_sqkm.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' sq km' : '<span class="stat-loading"></span>') + '</span>' +
                        '<span id="ml-streets-' + m.id + '"><span class="stat-loading"></span></span>' +
                        '<span id="ml-roads-' + m.id + '"><span class="stat-loading"></span></span>' +
                    '</div>' +
                    '<div class="ml-card-sources">' +
                        '<div class="ml-src-row">' +
                            '<img src="' + baseUrl + 'public/images/companies_office-logo-2026.png" alt="CO" style="width:16px;height:16px;object-fit:contain">' +
                            '<span class="ml-src-count" id="ml-co-' + m.id + '">' + (hasCounts ? fmtNum(m.business_count) : '<span class="stat-loading"></span>') + '</span>' +
                            '<span>Companies Office</span>' +
                        '</div>' +
                        '<div class="ml-src-row">' +
                            '<img src="' + baseUrl + 'public/images/Google_Maps_Logo_2020.svg" alt="GM" style="width:16px;height:16px;object-fit:contain">' +
                            '<span class="ml-src-count" id="ml-gm-' + m.id + '">' + (hasCounts ? fmtNum(m.gm_business_count) : '<span class="stat-loading"></span>') + '</span>' +
                            '<span>Google Maps</span>' +
                        '</div>' +
                        '<div class="ml-src-row">' +
                            '<img src="<?php echo $base_url; ?>public/images/openstreetmap-icon.svg" alt="OpenStreetMap" style="width:16px;height:16px;object-fit:contain">' +
                            '<span class="ml-src-count" id="ml-osm-' + m.id + '"><span class="stat-loading"></span></span>' +
                            '<span>OpenStreetMap</span>' +
                        '</div>' +
                    '</div>' +
                '</div>';

            container.appendChild(card);
        });
    }

    function initMiniMaps() {
        mapsData.forEach(function(m) {
            if (miniMapsInited.has(m.id)) return;
            if (!m.polygon || m.polygon.length < 3) return;
            const el = document.getElementById('ml-preview-' + m.id);
            if (!el) return;

            miniMapsInited.add(m.id);

            const mm = L.map(el, {
                zoomControl: false,
                attributionControl: false,
                dragging: false,
                scrollWheelZoom: false,
                doubleClickZoom: false,
                boxZoom: false,
                keyboard: false,
                touchZoom: false,
            });

            const tileLayer = L.tileLayer(mapConfig.tileUrl, { maxZoom: 19 }).addTo(mm);

            // Fade out loading overlay once tiles are ready
            const loader = document.getElementById('ml-loader-' + m.id);
            if (loader) {
                tileLayer.on('load', function() {
                    loader.classList.add('loaded');
                });
            }

            const polygon = L.polygon(m.polygons || m.polygon, {
                color: '#6366f1',
                weight: 2,
                opacity: 0.9,
                fillColor: '#6366f1',
                fillOpacity: 0.15,
            }).addTo(mm);

            miniMaps[m.id] = mm;
            mm.invalidateSize();
            mm.fitBounds(polygon.getBounds(), { padding: [10, 10] });
        });
    }

    function refreshMiniMaps() {
        // Invalidate sizes and re-fit bounds for all initialized maps
        Object.keys(miniMaps).forEach(function(id) {
            const mm = miniMaps[id];
            const m = mapsData.find(x => x.id == id);
            mm.invalidateSize();
            if (m && m.polygon && m.polygon.length >= 3) {
                mm.fitBounds(L.polygon(m.polygons || m.polygon).getBounds(), { padding: [10, 10] });
            }
        });
    }

    // ── Load street stats async ──
    function loadStreetStats() {
        const ids = mapsData.map(m => m.id);
        if (ids.length === 0) return;

        MapStats.load(baseUrl, ids)
            .then(data => {
                if (!data.success) return;
                mapsData.forEach(function(m) {
                    const s = data.stats[m.id];
                    if (s && !s.error) {
                        m.street_count = s.count || 0;
                        m.total_km = s.total_km || 0;
                        m.osm_poi_count = s.poi_count || 0;
                    } else {
                        m.street_count = null;
                        m.total_km = null;
                        m.osm_poi_count = null;
                    }

                    // Update card badges
                    const streetsEl = document.getElementById('ml-streets-' + m.id);
                    const roadsEl = document.getElementById('ml-roads-' + m.id);
                    const osmEl = document.getElementById('ml-osm-' + m.id);
                    StatValue.set(streetsEl, m.street_count === null ? 'Unavailable' : fmtNum(m.street_count) + ' streets', m.street_count === null);
                    StatValue.set(roadsEl, m.total_km === null ? 'Unavailable' : m.total_km.toLocaleString(undefined, {minimumFractionDigits: 1, maximumFractionDigits: 1}) + ' km roads', m.total_km === null);
                    StatValue.set(osmEl, m.osm_poi_count === null ? 'Unavailable' : fmtNum(m.osm_poi_count), m.osm_poi_count === null);
                });

                // Update data source OSM count if a map is selected
                if (selectedMapId) updateDsCountsForMap(selectedMapId);
            })
            .catch(function() {
                mapsData.forEach(function(m) {
                    m.street_count = m.total_km = m.osm_poi_count = null;
                    ['ml-streets-', 'ml-roads-', 'ml-osm-'].forEach(function(prefix) {
                        const el = document.getElementById(prefix + m.id);
                        StatValue.set(el, 'Unavailable', true);
                    });
                });
                if (selectedMapId) updateDsCountsForMap(selectedMapId);
            });
    }

    // ── Data source dropdown helpers ──
    function updateDsCountsForMap(mapId) {
        const m = mapsData.find(x => x.id == mapId);
        if (!m) return;

        document.getElementById('ds-count-co').textContent = m.business_count !== undefined ? fmtNum(m.business_count) : '...';
        document.getElementById('ds-count-gm').textContent = m.gm_business_count !== undefined ? fmtNum(m.gm_business_count) : '...';
        StatValue.set(document.getElementById('ds-count-osm'), m.osm_poi_count === null ? 'Unavailable' : m.osm_poi_count !== undefined ? fmtNum(m.osm_poi_count) : '...', m.osm_poi_count === null);

        // Update trigger count
        updateDsTrigger();
    }

    function updateDsTrigger() {
        const trigger = document.getElementById('ds-trigger');
        const iconWrap = document.getElementById('ds-selected-icon');
        const nameEl = document.getElementById('ds-selected-name');
        const countEl = document.getElementById('ds-selected-count');

        iconWrap.innerHTML = DS_ICONS[selectedSource] || '';
        const iconEl = iconWrap.querySelector('svg') || iconWrap.querySelector('img');
        if (iconEl) { iconEl.style.width = '18px'; iconEl.style.height = '18px'; }
        nameEl.textContent = DS_NAMES[selectedSource];

        // Get current count for selected source
        const m = mapsData.find(x => x.id == selectedMapId);
        if (m) {
            let count = '...';
            if (selectedSource === 'companies-office' && m.business_count !== undefined) count = fmtNum(m.business_count);
            else if (selectedSource === 'google-maps' && m.gm_business_count !== undefined) count = fmtNum(m.gm_business_count);
            else if (selectedSource === 'osm' && m.osm_poi_count !== undefined) count = m.osm_poi_count === null ? 'Unavailable' : fmtNum(m.osm_poi_count);
            countEl.textContent = '(' + count + ')';
            countEl.classList.toggle('stat-unavailable', selectedSource === 'osm' && m.osm_poi_count === null);
        } else {
            countEl.textContent = '';
            countEl.classList.remove('stat-unavailable');
        }

        // Highlight selected option in panel
        document.querySelectorAll('#ds-panel .ds-option').forEach(function(opt) {
            opt.classList.toggle('selected', opt.dataset.source === selectedSource);
        });
    }

    function setDsEnabled(enabled) {
        const trigger = document.getElementById('ds-trigger');
        trigger.classList.toggle('disabled', !enabled);
    }

    // ── Dropdown open/close logic ──
    function openDropdown(id) {
        const dd = document.getElementById(id);
        if (dd.classList.contains('open')) {
            dd.classList.remove('open');
            return;
        }
        // Close all other dropdowns first
        document.querySelectorAll('.custom-dropdown.open').forEach(function(d) {
            d.classList.remove('open');
        });
        dd.classList.add('open');

        // Refresh mini maps when map layer panel opens (maps already initialized)
        if (id === 'ml-dropdown' && mapsLoaded) {
            refreshMiniMaps();
        }
    }

    // Close dropdowns on outside click
    document.addEventListener('click', function(e) {
        document.querySelectorAll('.custom-dropdown.open').forEach(function(dd) {
            if (!dd.contains(e.target)) {
                dd.classList.remove('open');
            }
        });
    });

    // Map Layer trigger click
    document.getElementById('ml-trigger').addEventListener('click', function(e) {
        e.stopPropagation();
        openDropdown('ml-dropdown');
    });

    // Data Source trigger click
    document.getElementById('ds-trigger').addEventListener('click', function(e) {
        e.stopPropagation();
        if (this.classList.contains('disabled')) return;
        openDropdown('ds-dropdown');
    });

    // Map Layer panel clicks (delegation)
    document.getElementById('ml-panel').addEventListener('click', function(e) {
        const card = e.target.closest('.ml-card');
        if (card) {
            selectMapLayer(parseInt(card.dataset.mapId, 10));
        }
    });

    // Data Source panel clicks (delegation)
    document.getElementById('ds-panel').addEventListener('click', function(e) {
        const opt = e.target.closest('.ds-option');
        if (!opt) return;
        selectDataSource(opt.dataset.source);
    });

    // ── Selection handlers ──
    function selectMapLayer(mapId) {
        // Close dropdown
        document.getElementById('ml-dropdown').classList.remove('open');

        selectedMapId = mapId;
        saveState();

        // Update trigger text
        const nameEl = document.getElementById('ml-selected-name');
        if (mapId) {
            const m = mapsData.find(x => x.id == mapId);
            nameEl.textContent = m ? m.name : 'Map #' + mapId;
        } else {
            nameEl.textContent = '-- None --';
        }

        // Update card selection highlights
        document.querySelectorAll('.ml-card').forEach(function(card) {
            card.classList.toggle('selected', card.dataset.mapId == mapId);
        });

        // Enable/disable data source
        if (mapId) {
            setDsEnabled(true);
            updateDsCountsForMap(mapId);
            updateBicVisibility();
            updateDmVisibility();

            // Render polygon on main map and load data
            const m = mapsData.find(x => x.id == mapId);
            if (m && m.polygon) {
                renderPolygon({ name: m.name, polygon: m.polygon, polygons: m.polygons });
            }
            loadMapData();
        } else {
            setDsEnabled(false);
            clearAll();
            updateBicVisibility();
            updateDmVisibility();
            document.getElementById('ds-count-co').textContent = '-';
            document.getElementById('ds-count-gm').textContent = '-';
            document.getElementById('ds-count-osm').textContent = '-';
            document.getElementById('ds-selected-count').textContent = '';
            document.getElementById('ds-selected-name').textContent = 'Data Source';
            document.getElementById('ds-selected-icon').innerHTML = '';
        }
    }

    function selectDataSource(source) {
        document.getElementById('ds-dropdown').classList.remove('open');
        selectedSource = source;
        saveState();
        bicFilterSelect.value = '';
        updateDsTrigger();
        updateBicVisibility();
        loadMapData();
    }

    // ── BIC Industry filter ──
    const bicFilterWrap = document.getElementById('bic-filter-wrap');
    const bicFilterSelect = document.getElementById('bic-filter');

    function updateBicVisibility() {
        if (selectedSource === 'companies-office' && selectedMapId) {
            bicFilterWrap.classList.add('visible');
        } else {
            bicFilterWrap.classList.remove('visible');
            bicFilterSelect.value = '';
        }
    }

    function applyBicFilter() {
        businessMarkerGroup.eachLayer(function(marker) {
            marker.closePopup();
            const el = marker.getElement();
            if (!el) return;
            if (visibleBusinesses(marker).length) {
                el.classList.remove('bic-hidden');
            } else {
                el.classList.add('bic-hidden');
            }
        });
        updatePlotCount();
    }

    bicFilterSelect.addEventListener('change', function() {
        if (displayMode === 'heatmap') {
            renderHeatMap(getHeatPointsForCurrentFilter());
        } else {
            applyBicFilter();
        }
        updatePlotCount();
    });

    // ── Display mode toggle ──
    const dmToggle = document.getElementById('dm-toggle');

    function updateDmVisibility() {
        dmToggle.classList.toggle('visible', !!selectedMapId);
    }

    function updateDmButtons() {
        dmToggle.querySelectorAll('.dm-toggle-btn').forEach(function(btn) {
            btn.classList.toggle('active', btn.dataset.mode === displayMode);
        });
    }

    dmToggle.addEventListener('click', function(e) {
        const btn = e.target.closest('.dm-toggle-btn');
        if (!btn || btn.dataset.mode === displayMode) return;
        displayMode = btn.dataset.mode;
        saveState();
        updateDmButtons();
        applyDisplayMode();
    });

    // ── Reset ──
    window.resetMapView = function() {
        clearAll();
        selectedMapId = null;
        selectedSource = 'companies-office';
        displayMode = 'markers';
        saveState();
        document.getElementById('ml-selected-name').textContent = '-- None --';
        document.querySelectorAll('.ml-card').forEach(function(card) {
            card.classList.remove('selected');
        });
        setDsEnabled(false);
        bicFilterSelect.value = '';
        updateBicVisibility();
        updateDmVisibility();
        updateDmButtons();
        document.getElementById('ds-count-co').textContent = '-';
        document.getElementById('ds-count-gm').textContent = '-';
        document.getElementById('ds-count-osm').textContent = '-';
        document.getElementById('ds-selected-count').textContent = '';
        document.getElementById('ds-selected-name').textContent = 'Data Source';
        document.getElementById('ds-selected-icon').innerHTML = '';
        map.setView(
            [mapConfig.defaultLat, mapConfig.defaultLng],
            mapConfig.defaultZoom
        );
    };

    // ── Restore saved display mode ──
    const savedMode = localStorage.getItem(LS_MODE);
    if (savedMode === 'markers' || savedMode === 'heatmap') {
        displayMode = savedMode;
        updateDmButtons();
    }

    // ── Initial data load (two-phase: names first, then full stats) ──

    // Phase 1: Fast load of map names — renders cards and restores selection immediately
    fetch(baseUrl + 'api/maps/list')
        .then(response => {
            if (!response.ok) throw new Error(`API Error: ${response.status} ${response.statusText}`);
            return response.json();
        })
        .then(data => {
            if (!data.success) throw new Error(data.error || 'Failed to load maps');
            mapsData = data.maps; // [{id, name}] only
            mapsLoaded = true;
            renderMapLayerCards();

            // Restore saved map layer and data source immediately
            const savedMap = localStorage.getItem(LS_MAP);
            if (savedMap && mapsData.some(m => m.id == savedMap)) {
                const savedSrc = localStorage.getItem(LS_SRC);
                if (savedSrc && DS_NAMES[savedSrc]) {
                    selectedSource = savedSrc;
                    updateDsTrigger();
                }
                selectMapLayer(parseInt(savedMap, 10));
            }

            // Phase 2: Load full stats (polygon, area, counts) in background
            fetch(baseUrl + 'api/maps/stats')
                .then(r => {
                    if (!r.ok) throw new Error(`API Error: ${r.status} ${r.statusText}`);
                    return r.json();
                })
                .then(statsData => {
                    if (!statsData.success) throw new Error(statsData.error || 'Failed to load map stats');

                    // Merge full stats into existing mapsData
                    statsData.maps.forEach(function(full) {
                        const existing = mapsData.find(m => m.id === full.id);
                        if (existing) {
                            existing.polygon = full.polygon;
                            existing.polygons = full.polygons;
                            existing.area_sqkm = full.area_sqkm;
                            existing.business_count = full.business_count;
                            existing.gm_business_count = full.gm_business_count;
                        }
                    });

                    // Update card stats that were showing spinners
                    mapsData.forEach(function(m) {
                        const areaEl = document.getElementById('ml-area-' + m.id);
                        const coEl = document.getElementById('ml-co-' + m.id);
                        const gmEl = document.getElementById('ml-gm-' + m.id);
                        if (areaEl && m.area_sqkm !== undefined) areaEl.textContent = m.area_sqkm.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' sq km';
                        if (coEl && m.business_count !== undefined) coEl.textContent = fmtNum(m.business_count);
                        if (gmEl && m.gm_business_count !== undefined) gmEl.textContent = fmtNum(m.gm_business_count);
                    });

                    // Init mini maps now that we have polygon data
                    initMiniMaps();
                    loadStreetStats();

                    // Update data source counts if a map is already selected
                    if (selectedMapId) updateDsCountsForMap(selectedMapId);
                })
                .catch(err => console.error('Stats load error:', err));
        })
        .catch(error => {
            console.error('Error loading maps:', error);
            mapsLoaded = true;
            const container = document.getElementById('ml-cards-container');
            container.innerHTML = '<div class="ml-loading" style="color:var(--danger-color)">Failed to load maps</div>';
            Notify.error('Failed to load map layers: ' + error.message, 'Map Layers');
        });
});
</script>
