<!-- Inline critical styles to guarantee modal and components render correctly -->
<style>
    /* Modal overlay - must be fixed over entire viewport */
    .modal-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(4px);
        z-index: 9000;
        justify-content: center;
        align-items: center;
    }
    .modal-overlay.active {
        display: flex;
    }
    .modal-panel {
        background: var(--card-bg, #fff);
        border-radius: 16px;
        box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
        width: 90vw;
        max-width: 960px;
        max-height: 90vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px 24px;
        border-bottom: 1px solid var(--border-color, #e2e8f0);
        flex-shrink: 0;
    }
    .modal-header h2 {
        font-size: 18px;
        font-weight: 700;
        color: var(--text-primary, #1e293b);
        margin: 0;
    }
    .modal-close {
        background: none;
        border: none;
        cursor: pointer;
        color: var(--text-secondary, #64748b);
        padding: 4px;
        border-radius: 6px;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .modal-close:hover {
        background: var(--light-bg, #f8fafc);
        color: var(--text-primary, #1e293b);
    }
    .modal-close svg { width: 20px; height: 20px; }
    .modal-body {
        padding: 24px;
        overflow-y: auto;
        flex: 1;
    }

    /* Enrichment cards */
    .enrichment-card { position: relative; transition: all 0.2s ease; }
    .enrichment-card.disabled {
        opacity: 0.45;
        pointer-events: none;
        user-select: none;
    }
    .enrichment-card.disabled::after {
        content: 'Coming Soon';
        position: absolute;
        top: 12px;
        right: 12px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--text-secondary, #64748b);
        background: var(--light-bg, #f8fafc);
        padding: 4px 10px;
        border-radius: 12px;
        border: 1px solid var(--border-color, #e2e8f0);
    }

    /* Sci-fi radar pulse */
    .geocode-radar {
        position: relative;
        width: 120px;
        height: 120px;
        margin: 0 auto 16px;
    }
    .geocode-radar .ring {
        position: absolute;
        top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        border-radius: 50%;
        border: 2px solid var(--primary-color, #6366f1);
        opacity: 0;
        animation: radarPulse 2s ease-out infinite;
    }
    .geocode-radar .ring:nth-child(1) { width: 40px; height: 40px; animation-delay: 0s; }
    .geocode-radar .ring:nth-child(2) { width: 70px; height: 70px; animation-delay: 0.5s; }
    .geocode-radar .ring:nth-child(3) { width: 100px; height: 100px; animation-delay: 1s; }
    .geocode-radar .center-dot {
        position: absolute;
        top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        width: 12px; height: 12px;
        background: var(--primary-color, #6366f1);
        border-radius: 50%;
        box-shadow: 0 0 12px rgba(99, 102, 241, 0.6);
        animation: dotGlow 1.5s ease-in-out infinite alternate;
    }
    @keyframes radarPulse {
        0%   { opacity: 0.8; transform: translate(-50%, -50%) scale(0.5); }
        100% { opacity: 0;   transform: translate(-50%, -50%) scale(1.4); }
    }
    @keyframes dotGlow {
        0%   { box-shadow: 0 0 8px rgba(99, 102, 241, 0.4); }
        100% { box-shadow: 0 0 20px rgba(99, 102, 241, 0.8); }
    }

    /* Progress display */
    .geocode-progress-large { text-align: center; margin-bottom: 16px; }
    .geocode-progress-large .percentage {
        font-size: 48px;
        font-weight: 800;
        color: var(--primary-color, #6366f1);
        line-height: 1;
        font-variant-numeric: tabular-nums;
    }
    .geocode-progress-large .label {
        font-size: 13px;
        color: var(--text-secondary, #64748b);
        margin-top: 4px;
    }

    /* Map in modal */
    #geocode-map {
        width: 100%;
        height: 300px;
        border-radius: 8px;
        border: 1px solid var(--border-color, #e2e8f0);
        margin-bottom: 16px;
        background: #1a1a2e;
    }

    /* Terminal log */
    .geocode-log {
        background: #0f172a;
        border-radius: 8px;
        padding: 12px;
        height: 180px;
        overflow-y: auto;
        font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
        font-size: 12px;
        line-height: 1.6;
        color: #94a3b8;
    }
    .geocode-log .log-entry {
        padding: 2px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }
    .geocode-log .log-success  { color: #34d399; }
    .geocode-log .log-fallback { color: #fbbf24; }
    .geocode-log .log-failed   { color: #f87171; }
    .geocode-log .log-info     { color: #60a5fa; }

    /* Download Websites modal map */
    #download-map {
        width: 100%;
        height: 300px;
        border-radius: 8px;
        border: 1px solid var(--border-color, #e2e8f0);
        margin-bottom: 16px;
        background: #1a1a2e;
    }

    /* Download Websites terminal log */
    .download-log {
        background: #0f172a;
        border-radius: 8px;
        padding: 12px;
        height: 180px;
        overflow-y: auto;
        font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
        font-size: 12px;
        line-height: 1.6;
        color: #94a3b8;
    }
    .download-log .log-entry {
        padding: 2px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }
    .download-log .log-success { color: #34d399; }
    .download-log .log-failed  { color: #f87171; }
    .download-log .log-info    { color: #60a5fa; }

    /* Download radar uses teal instead of indigo */
    .download-radar {
        position: relative;
        width: 120px;
        height: 120px;
        margin: 0 auto 16px;
    }
    .download-radar .ring {
        position: absolute;
        top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        border-radius: 50%;
        border: 2px solid #14b8a6;
        opacity: 0;
        animation: downloadRadarPulse 2s ease-out infinite;
    }
    .download-radar .ring:nth-child(1) { width: 40px; height: 40px; animation-delay: 0s; }
    .download-radar .ring:nth-child(2) { width: 70px; height: 70px; animation-delay: 0.5s; }
    .download-radar .ring:nth-child(3) { width: 100px; height: 100px; animation-delay: 1s; }
    .download-radar .center-dot {
        position: absolute;
        top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        width: 12px; height: 12px;
        background: #14b8a6;
        border-radius: 50%;
        box-shadow: 0 0 12px rgba(20, 184, 166, 0.6);
        animation: downloadDotGlow 1.5s ease-in-out infinite alternate;
    }
    @keyframes downloadRadarPulse {
        0%   { opacity: 0.8; transform: translate(-50%, -50%) scale(0.5); }
        100% { opacity: 0;   transform: translate(-50%, -50%) scale(1.4); }
    }
    @keyframes downloadDotGlow {
        0%   { box-shadow: 0 0 8px rgba(20, 184, 166, 0.4); }
        100% { box-shadow: 0 0 20px rgba(20, 184, 166, 0.8); }
    }

    /* Download candidate count spinner */
    @keyframes dlSpinRotate {
        0%   { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }

    /* ---- Website Enrichment modal styles ---- */
    #we-modal .modal-panel { max-width: 1100px; }

    .we-radar {
        position: relative;
        width: 120px;
        height: 120px;
        margin: 0 auto 16px;
    }
    .we-radar .ring {
        position: absolute; top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        border-radius: 50%;
        border: 2px solid #f59e0b;
        opacity: 0;
        animation: weRadarPulse 2s ease-out infinite;
    }
    .we-radar .ring:nth-child(1) { width: 40px; height: 40px; animation-delay: 0s; }
    .we-radar .ring:nth-child(2) { width: 70px; height: 70px; animation-delay: 0.5s; }
    .we-radar .ring:nth-child(3) { width: 100px; height: 100px; animation-delay: 1s; }
    .we-radar .center-dot {
        position: absolute; top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        width: 12px; height: 12px;
        background: #f59e0b;
        border-radius: 50%;
        box-shadow: 0 0 12px rgba(245, 158, 11, 0.6);
        animation: weDotGlow 1.5s ease-in-out infinite alternate;
    }
    @keyframes weRadarPulse {
        0%   { opacity: 0.8; transform: translate(-50%, -50%) scale(0.5); }
        100% { opacity: 0;   transform: translate(-50%, -50%) scale(1.4); }
    }
    @keyframes weDotGlow {
        0%   { box-shadow: 0 0 8px rgba(245, 158, 11, 0.4); }
        100% { box-shadow: 0 0 20px rgba(245, 158, 11, 0.8); }
    }

    .we-running-content {
        display: flex;
        gap: 16px;
        margin-bottom: 16px;
    }
    .we-running-content .we-map-col {
        flex: 1;
        min-width: 0;
    }
    .we-running-content .we-details-col {
        flex: 1;
        min-width: 0;
    }
    #we-map {
        width: 100%;
        height: 300px;
        border-radius: 8px;
        border: 1px solid var(--border-color, #e2e8f0);
        background: #1a1a2e;
    }

    .we-business-panel {
        background: var(--light-bg, #f8fafc);
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: 8px;
        padding: 16px;
        height: 300px;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .we-business-panel .we-logo {
        max-height: 80px;
        max-width: 200px;
        border-radius: 6px;
        background: #fff;
        padding: 4px;
        margin-bottom: 12px;
    }
    .we-business-panel .we-biz-name {
        font-size: 16px;
        font-weight: 700;
        color: var(--text-primary, #1e293b);
        margin-bottom: 4px;
    }
    .we-business-panel .we-biz-url {
        font-size: 12px;
        color: #f59e0b;
        word-break: break-all;
        margin-bottom: 12px;
    }
    .we-business-panel .we-biz-url a { color: inherit; text-decoration: underline; }
    .we-business-panel .we-biz-summary {
        font-size: 13px;
        color: var(--text-secondary, #64748b);
        line-height: 1.5;
        flex: 1;
        overflow-y: auto;
    }

    .we-log {
        background: #0f172a;
        border-radius: 8px;
        padding: 12px;
        height: 180px;
        overflow-y: auto;
        font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
        font-size: 12px;
        line-height: 1.6;
        color: #94a3b8;
    }
    .we-log .log-entry {
        padding: 2px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }
    .we-log .log-success { color: #34d399; }
    .we-log .log-failed  { color: #f87171; }
    .we-log .log-info    { color: #60a5fa; }
    .we-log .log-warning { color: #fbbf24; }

    /* ---- Apollo Sync modal styles ---- */
    .ap-radar {
        position: relative;
        width: 120px;
        height: 120px;
        margin: 0 auto 16px;
    }
    .ap-radar .ring {
        position: absolute; top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        border-radius: 50%;
        border: 2px solid #ec4899;
        opacity: 0;
        animation: apRadarPulse 2s ease-out infinite;
    }
    .ap-radar .ring:nth-child(1) { width: 40px; height: 40px; animation-delay: 0s; }
    .ap-radar .ring:nth-child(2) { width: 70px; height: 70px; animation-delay: 0.5s; }
    .ap-radar .ring:nth-child(3) { width: 100px; height: 100px; animation-delay: 1s; }
    .ap-radar .center-dot {
        position: absolute; top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        width: 12px; height: 12px;
        background: #ec4899;
        border-radius: 50%;
        box-shadow: 0 0 12px rgba(236, 72, 153, 0.6);
        animation: apDotGlow 1.5s ease-in-out infinite alternate;
    }
    @keyframes apRadarPulse {
        0%   { opacity: 0.8; transform: translate(-50%, -50%) scale(0.5); }
        100% { opacity: 0;   transform: translate(-50%, -50%) scale(1.4); }
    }
    @keyframes apDotGlow {
        0%   { box-shadow: 0 0 8px rgba(236, 72, 153, 0.4); }
        100% { box-shadow: 0 0 20px rgba(236, 72, 153, 0.8); }
    }

    .ap-log {
        background: #0f172a;
        border-radius: 8px;
        padding: 12px;
        height: 180px;
        overflow-y: auto;
        font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
        font-size: 12px;
        line-height: 1.6;
        color: #94a3b8;
    }
    .ap-log .log-entry {
        padding: 2px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }
    .ap-log .log-success { color: #34d399; }
    .ap-log .log-failed  { color: #f87171; }
    .ap-log .log-info    { color: #60a5fa; }
    .ap-log .log-warning { color: #fbbf24; }

    .ap-list-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        border-radius: 8px;
        border: 2px solid var(--border-color, #e2e8f0);
        cursor: pointer;
        transition: all 0.2s ease;
        margin-bottom: 8px;
    }
    .ap-list-item:hover {
        border-color: #ec4899;
        background: rgba(236, 72, 153, 0.04);
    }
    .ap-list-item.selected {
        border-color: #ec4899;
        background: rgba(236, 72, 153, 0.08);
    }
    .ap-list-item .ap-list-radio {
        width: 18px; height: 18px;
        border-radius: 50%;
        border: 2px solid var(--border-color, #e2e8f0);
        flex-shrink: 0;
        display: flex; align-items: center; justify-content: center;
        transition: all 0.2s ease;
    }
    .ap-list-item.selected .ap-list-radio {
        border-color: #ec4899;
        background: #ec4899;
    }
    .ap-list-item.selected .ap-list-radio::after {
        content: '';
        width: 6px; height: 6px;
        border-radius: 50%;
        background: #fff;
    }
</style>

<!-- Page Header -->
<div class="card">
    <h1 class="card-header">Data Enrichment</h1>
    <p class="card-subtitle">Enrich business data with geocoding, descriptions, logos, and contact information</p>
</div>

<!-- Enrichment Area Cards -->
<div class="grid grid-2">

    <!-- 1. Geocoding (Active) -->
    <div class="card enrichment-card" id="geocoding-card">
        <div style="display: flex; align-items: flex-start; gap: 16px;">
            <div style="width: 48px; height: 48px; background: rgba(99, 102, 241, 0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="var(--primary-color)" style="width: 24px; height: 24px;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <div style="flex: 1;">
                <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 4px;">Geocoding</h3>
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 16px;">Convert business addresses to map coordinates</p>

                <div id="geocode-stats" style="margin-bottom: 16px;">
                    <p id="geocode-percentage" style="font-size: 36px; font-weight: 800; color: var(--primary-color); line-height: 1; margin-bottom: 4px;">--</p>
                    <p id="geocode-count" style="font-size: 13px; color: var(--text-secondary);">Loading statistics...</p>
                    <p id="geocode-ungeocodable" style="font-size: 12px; color: var(--text-secondary); margin-top: 6px; display: none;">
                        <span style="color: var(--danger-color);" id="ungeocodable-text"></span>
                    </p>
                </div>

                <button class="btn btn-primary" id="btn-geocode-now" onclick="openGeocodeModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    Geocode Now
                </button>
            </div>
        </div>
    </div>

    <!-- 2. Download Websites (Active) -->
    <div class="card enrichment-card" id="download-card">
        <div style="display: flex; align-items: flex-start; gap: 16px;">
            <div style="width: 48px; height: 48px; background: rgba(20, 184, 166, 0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#14b8a6" style="width: 24px; height: 24px;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                </svg>
            </div>
            <div style="flex: 1;">
                <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 4px;">Download Websites</h3>
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 16px;">Download and archive business website HTML pages</p>

                <div id="download-stats" style="margin-bottom: 16px;">
                    <p id="download-percentage" style="font-size: 36px; font-weight: 800; color: #14b8a6; line-height: 1; margin-bottom: 4px;">--</p>
                    <p id="download-count" style="font-size: 13px; color: var(--text-secondary);">Loading statistics...</p>
                    <p id="download-failed-stat" style="font-size: 12px; color: var(--text-secondary); margin-top: 6px; display: none;">
                        <span style="color: var(--danger-color);" id="download-failed-text"></span>
                    </p>
                    <div id="download-type-breakdown" style="margin-top: 8px; font-size: 12px; color: var(--text-secondary); display: none;">
                        <span id="download-co-stat"></span><br>
                        <span id="download-gm-stat"></span>
                    </div>
                </div>

                <button class="btn btn-primary" id="btn-download-now" onclick="openDownloadModal()" style="background: #14b8a6; border-color: #14b8a6;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Download Now
                </button>
            </div>
        </div>
    </div>

    <!-- 3. Website Enrichment & Logo Download (Active) -->
    <div class="card enrichment-card" id="we-card">
        <div style="display: flex; align-items: flex-start; gap: 16px;">
            <div style="width: 48px; height: 48px; background: rgba(245, 158, 11, 0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#f59e0b" style="width: 24px; height: 24px;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
            <div id="we-card-content" style="flex: 1; min-width: 0;">
                <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 4px;">Website Enrichment & Logo</h3>
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 16px;">Summarise websites and collect company logos, favicons, and relevant business photos</p>

                <div id="we-date-range" class="we-date-range"></div>
                <div id="we-stats" style="margin-bottom: 16px;">
                    <p id="we-percentage" style="font-size: 36px; font-weight: 800; color: #f59e0b; line-height: 1; margin-bottom: 4px;">--</p>
                    <p id="we-count" style="font-size: 13px; color: var(--text-secondary);">Loading statistics...</p>
                    <p id="we-failed-stat" style="font-size: 12px; color: var(--text-secondary); margin-top: 6px; display: none;">
                        <span style="color: var(--danger-color);" id="we-failed-text"></span>
                    </p>
                    <p id="we-media-stat" class="we-media-stat"></p>
                    <div id="we-type-breakdown" style="margin-top: 8px; font-size: 12px; color: var(--text-secondary); display: none;">
                        <span id="we-co-stat"></span><br>
                        <span id="we-gm-stat"></span>
                    </div>
                </div>

                <button class="btn btn-primary" id="btn-enrich-now" onclick="openEnrichModal()" style="background: #f59e0b; border-color: #f59e0b;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    Start Enrichment
                </button>
            </div>
        </div>
    </div>

    <!-- 4. Apollo.io Sync (Active) -->
    <div class="card enrichment-card" id="apollo-card">
        <div style="display: flex; align-items: flex-start; gap: 16px;">
            <div style="width: 48px; height: 48px; background: rgba(236, 72, 153, 0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#ec4899" style="width: 24px; height: 24px;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.658 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                </svg>
            </div>
            <div style="flex: 1;">
                <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 4px;">Apollo.io Sync</h3>
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 16px;">Sync directory list businesses to Apollo.io as accounts</p>

                <button class="btn btn-primary" id="btn-apollo-sync" onclick="openApolloModal()" style="background: #ec4899; border-color: #ec4899;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Sync Now
                </button>
            </div>
        </div>
    </div>

</div>

<!-- ============================================
     GEOCODING MODAL (fixed overlay, outside page flow)
     ============================================ -->
<div class="modal-overlay" id="geocode-modal">
    <div class="modal-panel">
        <div class="modal-header">
            <h2 id="modal-title">Geocoding</h2>
            <button class="modal-close" onclick="closeGeocodeModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="modal-body">

            <!-- SETUP PHASE -->
            <div id="geocode-setup">
                <!-- Nominatim server status -->
                <div id="nominatim-status" style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px; padding: 10px 14px; border-radius: 8px; background: var(--light-bg, #f8fafc); border: 1px solid var(--border-color, #e2e8f0);">
                    <span id="nominatim-icon" style="font-size: 18px;">&#8987;</span>
                    <span id="nominatim-text" style="font-size: 13px; color: var(--text-secondary);">Checking Nominatim server...</span>
                </div>

                <p style="margin-bottom: 20px; color: var(--text-secondary);">
                    Configure filters to target specific areas, or start immediately to geocode all un-geocoded businesses.
                </p>

                <div class="grid grid-2" style="margin-bottom: 20px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="filter-postcodes">Priority Postcodes</label>
                        <input type="text" id="filter-postcodes" placeholder="e.g. 1060, 1061, 2010" oninput="updateCandidateCount()">
                        <small style="color: var(--text-secondary); font-size: 12px;">Comma-separated postcode list</small>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="filter-suburb">Suburb (ADDRESS2)</label>
                        <input type="text" id="filter-suburb" placeholder="e.g. Mt Wellington" oninput="updateCandidateCount()">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="filter-city">City (ADDRESS3)</label>
                        <input type="text" id="filter-city" placeholder="e.g. Auckland" oninput="updateCandidateCount()">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Matching Candidates</label>
                        <p id="candidate-count" style="font-size: 24px; font-weight: 700; color: var(--primary-color); padding: 6px 0;">
                            --
                        </p>
                        <small style="color: var(--text-secondary); font-size: 12px;">Un-geocoded businesses matching filters</small>
                    </div>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button class="btn btn-primary" id="btn-start-geocoding" onclick="startGeocoding()">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Start Geocoding
                    </button>
                    <button class="btn btn-secondary" onclick="closeGeocodeModal()">Cancel</button>
                </div>
            </div>

            <!-- RUNNING PHASE -->
            <div id="geocode-running" style="display: none;">

                <!-- Sci-fi radar animation + progress -->
                <div class="geocode-radar">
                    <div class="ring"></div>
                    <div class="ring"></div>
                    <div class="ring"></div>
                    <div class="center-dot"></div>
                </div>

                <div class="geocode-progress-large">
                    <div class="percentage" id="geocode-running-pct">0.0%</div>
                    <div class="label" id="geocode-running-label">Starting geocoding...</div>
                </div>

                <!-- Thread & rate stats -->
                <div id="geocode-thread-stats" style="display: flex; justify-content: center; gap: 24px; margin-bottom: 16px; font-size: 13px; color: var(--text-secondary, #64748b);">
                    <span><strong id="active-threads-count">0</strong> / <strong><?php echo $config['geocoding']['threads']; ?></strong> threads</span>
                    <span><strong id="geocode-rate" style="color: var(--primary-color, #6366f1); font-variant-numeric: tabular-nums;">0.0</strong> geocodes/sec</span>
                </div>

                <!-- OSM Map -->
                <div id="geocode-map"></div>

                <!-- Stop button (above the log so it's always visible) -->
                <div style="text-align: center; margin-bottom: 16px;">
                    <button class="btn btn-secondary" id="btn-stop-geocoding" onclick="stopGeocoding()">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                        </svg>
                        Stop Geocoding
                    </button>
                </div>

                <!-- Terminal log (fixed height, auto-scrolls) -->
                <div class="geocode-log" id="geocode-log"></div>

            </div>

        </div>
    </div>
</div>

<!-- ============================================
     DOWNLOAD WEBSITES MODAL (fixed overlay, outside page flow)
     ============================================ -->
<div class="modal-overlay" id="download-modal">
    <div class="modal-panel">
        <div class="modal-header">
            <h2 id="download-modal-title">Download Websites</h2>
            <button class="modal-close" onclick="closeDownloadModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="modal-body">

            <!-- SETUP PHASE -->
            <div id="download-setup">
                <div class="dl-job-modes" role="group" aria-label="Website download mode">
                    <button type="button" id="dl-job-new" aria-pressed="true" onclick="setDownloadJobMode('new')">Download new websites</button>
                    <button type="button" id="dl-job-refresh" aria-pressed="false" onclick="setDownloadJobMode('refresh')">Refresh existing downloads</button>
                </div>
                <div id="dl-refresh-panel" class="dl-refresh-panel" hidden>
                    <label for="dl-refresh-slider">Refresh websites last downloaded on or before the selected date</label>
                    <input type="range" id="dl-refresh-slider" min="0" max="1" value="0" step="1" disabled>
                    <div class="dl-refresh-dates"><span id="dl-refresh-earliest"></span><span id="dl-refresh-latest"></span></div>
                    <p id="dl-refresh-selected-date" role="status" aria-live="polite">Choose a source and filters to load download dates.</p>
                    <p id="dl-refresh-count" role="status" aria-live="polite"></p>
                    <p id="dl-refresh-scale"></p><p id="dl-refresh-undated"></p>
                    <p>More recent downloads will be kept. A failed refresh keeps the existing website archive and enrichment data.</p>
                </div>
                <p style="margin-bottom: 16px; color: var(--text-secondary);">
                    Choose a data source, filter method, and target specific businesses, or start immediately to download all pending.
                </p>

                <!-- Source type toggle -->
                <div style="display: flex; gap: 8px; margin-bottom: 16px;">
                    <button class="btn btn-sm dl-source-btn" id="dl-source-co-btn" onclick="setDownloadSourceType('Companies Office')" style="flex: 1; padding: 8px 16px; font-size: 13px; font-weight: 600; border-radius: 8px; border: 2px solid var(--primary-color); background: var(--primary-color); color: #fff; cursor: pointer; transition: all 0.2s ease;">
                        <img src="<?php echo $base_url; ?>public/images/companies_office-logo-2026.png" alt="CO" style="width: 15px; height: 15px; object-fit: contain; vertical-align: -2px; margin-right: 4px;">
                        Companies Office
                    </button>
                    <button class="btn btn-sm dl-source-btn" id="dl-source-gm-btn" onclick="setDownloadSourceType('Google Maps')" style="flex: 1; padding: 8px 16px; font-size: 13px; font-weight: 600; border-radius: 8px; border: 2px solid var(--border-color, #e2e8f0); background: transparent; color: var(--text-secondary, #64748b); cursor: pointer; transition: all 0.2s ease;">
                        <img src="<?php echo $base_url; ?>public/images/Google_Maps_Logo_2020.svg" alt="GM" style="width: 15px; height: 15px; object-fit: contain; vertical-align: -2px; margin-right: 4px;">
                        Google Maps
                    </button>
                </div>

                <!-- Filter mode toggle buttons -->
                <div style="display: flex; gap: 8px; margin-bottom: 16px;">
                    <button class="btn btn-sm dl-mode-btn active" id="dl-mode-address-btn" onclick="setDownloadFilterMode('address')" style="flex: 1; padding: 8px 16px; font-size: 13px; font-weight: 600; border-radius: 8px; border: 2px solid var(--primary-color); background: var(--primary-color); color: #fff; cursor: pointer; transition: all 0.2s ease;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 15px; height: 15px; vertical-align: -2px; margin-right: 4px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        Address Filters
                    </button>
                    <button class="btn btn-sm dl-mode-btn" id="dl-mode-map-btn" onclick="setDownloadFilterMode('map')" style="flex: 1; padding: 8px 16px; font-size: 13px; font-weight: 600; border-radius: 8px; border: 2px solid var(--border-color, #e2e8f0); background: transparent; color: var(--text-secondary, #64748b); cursor: pointer; transition: all 0.2s ease;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 15px; height: 15px; vertical-align: -2px; margin-right: 4px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                        </svg>
                        Map Area
                    </button>
                </div>

                <!-- Side-by-side panels container -->
                <div class="enrichment-filter-panels" style="display: flex; gap: 16px; margin-bottom: 20px;">

                    <!-- ADDRESS FILTER PANEL -->
                    <div id="dl-panel-address" style="flex: 1; transition: opacity 0.25s ease; min-width: 0;">
                        <div class="grid grid-2" style="margin-bottom: 0;">
                            <div class="form-group" style="margin-bottom: 12px;">
                                <label for="dl-filter-postcodes">Priority Postcodes</label>
                                <input type="text" id="dl-filter-postcodes" placeholder="e.g. 1060, 1061, 2010" oninput="updateDownloadCandidateCount()">
                                <small style="color: var(--text-secondary); font-size: 12px;">Comma-separated postcode list</small>
                            </div>
                            <div class="form-group" style="margin-bottom: 12px;">
                                <label for="dl-filter-suburb">Suburb (ADDRESS2)</label>
                                <input type="text" id="dl-filter-suburb" placeholder="e.g. Mt Wellington" oninput="updateDownloadCandidateCount()">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="dl-filter-city">City (ADDRESS3)</label>
                                <input type="text" id="dl-filter-city" placeholder="e.g. Auckland" oninput="updateDownloadCandidateCount()">
                            </div>
                        </div>
                    </div>

                    <!-- MAP FILTER PANEL -->
                    <div id="dl-panel-map" style="flex: 1; transition: opacity 0.25s ease; opacity: 0.35; pointer-events: none; min-width: 0;">
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label for="dl-filter-map">Select Map Area</label>
                            <select id="dl-filter-map" onchange="updateDownloadCandidateCount()" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--border-color, #e2e8f0); background: var(--card-bg, #fff); color: var(--text-primary, #1e293b); font-size: 14px;">
                                <option value="">-- Choose a map --</option>
                            </select>
                            <small style="color: var(--text-secondary); font-size: 12px;">Limit to geocoded businesses within the map polygon</small>
                        </div>
                        <div id="dl-map-info" style="display: none; padding: 10px 14px; background: var(--light-bg, #f8fafc); border-radius: 8px; border: 1px solid var(--border-color, #e2e8f0);">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-size: 13px; color: var(--text-secondary);">Area</span>
                                <span id="dl-map-area" style="font-size: 13px; font-weight: 600; color: var(--text-primary, #1e293b);">--</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 4px;">
                                <span style="font-size: 13px; color: var(--text-secondary);">Total Businesses</span>
                                <span id="dl-map-businesses" style="font-size: 13px; font-weight: 600; color: var(--text-primary, #1e293b);">--</span>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Candidate count (shared between both modes) -->
                <div style="text-align: center; margin-bottom: 20px; padding: 16px; background: var(--light-bg, #f8fafc); border-radius: 10px; border: 1px solid var(--border-color, #e2e8f0);">
                    <label style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-secondary, #64748b); font-weight: 600; display: block; margin-bottom: 4px;">Matching Candidates</label>
                    <div style="position: relative; display: inline-block;">
                        <p id="dl-candidate-count" style="font-size: 32px; font-weight: 800; color: #14b8a6; padding: 2px 0; margin: 0; font-variant-numeric: tabular-nums;">
                            --
                        </p>
                        <div id="dl-candidate-spinner" style="display: none; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
                            <svg width="36" height="36" viewBox="0 0 36 36" style="animation: dlSpinRotate 1s linear infinite;">
                                <circle cx="18" cy="18" r="14" fill="none" stroke="#14b8a6" stroke-width="3" stroke-dasharray="60 30" stroke-linecap="round" />
                            </svg>
                        </div>
                    </div>
                    <small id="dl-candidate-caption" style="color: var(--text-secondary); font-size: 12px; display: block;">Businesses with websites pending download</small>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button class="btn btn-primary" id="btn-start-downloading" onclick="startDownloading()" style="background: #14b8a6; border-color: #14b8a6;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Start Downloading
                    </button>
                    <button class="btn btn-secondary" onclick="closeDownloadModal()">Cancel</button>
                </div>
            </div>

            <!-- RUNNING PHASE -->
            <div id="download-running" style="display: none;">

                <!-- Teal radar animation + progress -->
                <div class="download-radar">
                    <div class="ring"></div>
                    <div class="ring"></div>
                    <div class="ring"></div>
                    <div class="center-dot"></div>
                </div>

                <div class="geocode-progress-large">
                    <div class="percentage" id="download-running-pct" style="color: #14b8a6;">0.0%</div>
                    <div class="label" id="download-running-label">Starting downloads...</div>
                </div>

                <!-- Thread & rate stats -->
                <div id="download-thread-stats" style="display: flex; justify-content: center; gap: 24px; margin-bottom: 16px; font-size: 13px; color: var(--text-secondary, #64748b);">
                    <span><strong id="dl-active-threads-count">0</strong> / <strong><?php echo $config['website_download']['threads']; ?></strong> threads</span>
                    <span><strong id="download-rate" style="color: #14b8a6; font-variant-numeric: tabular-nums;">0.0</strong> downloads/sec</span>
                </div>

                <!-- OSM Map -->
                <div id="download-map"></div>

                <!-- Stop button -->
                <div style="text-align: center; margin-bottom: 16px;">
                    <button class="btn btn-secondary" id="btn-stop-downloading" onclick="stopDownloading()">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                        </svg>
                        Stop Downloading
                    </button>
                </div>

                <!-- Terminal log -->
                <div class="download-log" id="download-log"></div>

            </div>

        </div>
    </div>
</div>

<!-- ============================================
     WEBSITE ENRICHMENT MODAL (fixed overlay, outside page flow)
     ============================================ -->
<div class="modal-overlay" id="we-modal">
    <div class="modal-panel">
        <div class="modal-header">
            <h2 id="we-modal-title">Website Enrichment</h2>
            <button class="modal-close" onclick="closeEnrichModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="modal-body">

            <!-- SETUP PHASE -->
            <div id="we-setup"><div id="we-modal-date-range" class="we-date-range"></div>
                <!-- LLM server status -->
                <div id="we-llm-status" style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px; padding: 10px 14px; border-radius: 8px; background: var(--light-bg, #f8fafc); border: 1px solid var(--border-color, #e2e8f0);">
                    <span id="we-llm-icon" style="font-size: 18px;">&#8987;</span>
                    <span id="we-llm-text" style="font-size: 13px; color: var(--text-secondary);">Checking LLM server...</span>
                </div>

                <p style="margin-bottom: 16px; color: var(--text-secondary);">
                    Choose a data source, configure filters to target specific areas, or start immediately to enrich all pending websites.
                </p>

                <!-- Source type toggle -->
                <div style="display: flex; gap: 8px; margin-bottom: 16px;">
                    <button class="btn btn-sm we-source-btn" id="we-source-co-btn" onclick="setEnrichSourceType('Companies Office')" style="flex: 1; padding: 8px 16px; font-size: 13px; font-weight: 600; border-radius: 8px; border: 2px solid var(--primary-color); background: var(--primary-color); color: #fff; cursor: pointer; transition: all 0.2s ease;">
                        <img src="<?php echo $base_url; ?>public/images/companies_office-logo-2026.png" alt="CO" style="width: 15px; height: 15px; object-fit: contain; vertical-align: -2px; margin-right: 4px;">
                        Companies Office
                    </button>
                    <button class="btn btn-sm we-source-btn" id="we-source-gm-btn" onclick="setEnrichSourceType('Google Maps')" style="flex: 1; padding: 8px 16px; font-size: 13px; font-weight: 600; border-radius: 8px; border: 2px solid var(--border-color, #e2e8f0); background: transparent; color: var(--text-secondary, #64748b); cursor: pointer; transition: all 0.2s ease;">
                        <img src="<?php echo $base_url; ?>public/images/Google_Maps_Logo_2020.svg" alt="GM" style="width: 15px; height: 15px; object-fit: contain; vertical-align: -2px; margin-right: 4px;">
                        Google Maps
                    </button>
                </div>

                <!-- Filter mode toggle buttons -->
                <div style="display: flex; gap: 8px; margin-bottom: 16px;">
                    <button class="btn btn-sm we-mode-btn active" id="we-mode-address-btn" onclick="setEnrichFilterMode('address')" style="flex: 1; padding: 8px 16px; font-size: 13px; font-weight: 600; border-radius: 8px; border: 2px solid var(--primary-color); background: var(--primary-color); color: #fff; cursor: pointer; transition: all 0.2s ease;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 15px; height: 15px; vertical-align: -2px; margin-right: 4px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        Address Filters
                    </button>
                    <button class="btn btn-sm we-mode-btn" id="we-mode-map-btn" onclick="setEnrichFilterMode('map')" style="flex: 1; padding: 8px 16px; font-size: 13px; font-weight: 600; border-radius: 8px; border: 2px solid var(--border-color, #e2e8f0); background: transparent; color: var(--text-secondary, #64748b); cursor: pointer; transition: all 0.2s ease;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 15px; height: 15px; vertical-align: -2px; margin-right: 4px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                        </svg>
                        Map Area
                    </button>
                </div>

                <!-- Side-by-side panels container -->
                <div class="enrichment-filter-panels" style="display: flex; gap: 16px; margin-bottom: 20px;">

                    <!-- ADDRESS FILTER PANEL -->
                    <div id="we-panel-address" style="flex: 1; transition: opacity 0.25s ease; min-width: 0;">
                        <div class="grid grid-2" style="margin-bottom: 0;">
                            <div class="form-group" style="margin-bottom: 12px;">
                                <label for="we-filter-postcodes">Priority Postcodes</label>
                                <input type="text" id="we-filter-postcodes" placeholder="e.g. 1060, 1061, 2010" oninput="updateEnrichCandidateCount()">
                                <small style="color: var(--text-secondary); font-size: 12px;">Comma-separated postcode list</small>
                            </div>
                            <div class="form-group" style="margin-bottom: 12px;">
                                <label for="we-filter-suburb">Suburb (ADDRESS2)</label>
                                <input type="text" id="we-filter-suburb" placeholder="e.g. Mt Wellington" oninput="updateEnrichCandidateCount()">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="we-filter-city">City (ADDRESS3)</label>
                                <input type="text" id="we-filter-city" placeholder="e.g. Auckland" oninput="updateEnrichCandidateCount()">
                            </div>
                        </div>
                    </div>

                    <!-- MAP FILTER PANEL -->
                    <div id="we-panel-map" style="flex: 1; transition: opacity 0.25s ease; opacity: 0.35; pointer-events: none; min-width: 0;">
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label for="we-filter-map">Select Map Area</label>
                            <select id="we-filter-map" onchange="updateEnrichCandidateCount()" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--border-color, #e2e8f0); background: var(--card-bg, #fff); color: var(--text-primary, #1e293b); font-size: 14px;">
                                <option value="">-- Choose a map --</option>
                            </select>
                            <small style="color: var(--text-secondary); font-size: 12px;">Limit to geocoded businesses within the map polygon</small>
                        </div>
                        <div id="we-map-info" style="display: none; padding: 10px 14px; background: var(--light-bg, #f8fafc); border-radius: 8px; border: 1px solid var(--border-color, #e2e8f0);">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-size: 13px; color: var(--text-secondary);">Area</span>
                                <span id="we-map-area" style="font-size: 13px; font-weight: 600; color: var(--text-primary, #1e293b);">--</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 4px;">
                                <span style="font-size: 13px; color: var(--text-secondary);">Total Businesses</span>
                                <span id="we-map-businesses" style="font-size: 13px; font-weight: 600; color: var(--text-primary, #1e293b);">--</span>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Candidate count (shared between both modes) -->
                <div style="text-align: center; margin-bottom: 20px; padding: 16px; background: var(--light-bg, #f8fafc); border-radius: 10px; border: 1px solid var(--border-color, #e2e8f0);">
                    <label style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-secondary, #64748b); font-weight: 600; display: block; margin-bottom: 4px;">Matching Candidates</label>
                    <div style="position: relative; display: inline-block;">
                        <p id="we-candidate-count" style="font-size: 32px; font-weight: 800; color: #f59e0b; padding: 2px 0; margin: 0; font-variant-numeric: tabular-nums;">
                            --
                        </p>
                        <div id="we-candidate-spinner" style="display: none; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
                            <svg width="36" height="36" viewBox="0 0 36 36" style="animation: dlSpinRotate 1s linear infinite;">
                                <circle cx="18" cy="18" r="14" fill="none" stroke="#f59e0b" stroke-width="3" stroke-dasharray="60 30" stroke-linecap="round" />
                            </svg>
                        </div>
                    </div>
                    <small style="color: var(--text-secondary); font-size: 12px; display: block;">Downloaded websites pending enrichment</small>
                </div>

                <!-- LLM Model dropdown -->
                <div class="form-group" style="margin-bottom: 20px;">
                    <label for="we-llm-model">LLM Provider</label>
                    <select id="we-llm-model" onchange="checkLlmStatus()" style="width: 100%; padding: 8px 12px; border: 1px solid var(--border-color, #e2e8f0); border-radius: 8px; font-size: 13px; background: var(--card-bg, #fff); color: var(--text-primary, #1e293b);">
                        <?php foreach ($config['llm']['providers'] as $idx => $provider): ?>
                            <option value="<?php echo $idx; ?>"><?php echo htmlspecialchars($provider['name']); ?> (<?php echo htmlspecialchars($provider['model']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button class="btn btn-primary" id="btn-start-enriching" onclick="startEnriching()" style="background: #f59e0b; border-color: #f59e0b;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Start Enrichment
                    </button>
                    <button class="btn btn-secondary" onclick="closeEnrichModal()">Cancel</button>
                </div>
            </div>

            <!-- RUNNING PHASE -->
            <div id="we-running" style="display: none;">

                <!-- Amber radar animation + progress -->
                <div class="we-radar">
                    <div class="ring"></div>
                    <div class="ring"></div>
                    <div class="ring"></div>
                    <div class="center-dot"></div>
                </div>

                <div class="geocode-progress-large">
                    <div class="percentage" id="we-running-pct" style="color: #f59e0b;">0.0%</div>
                    <div class="label" id="we-running-label">Starting enrichment...</div>
                </div>

                <!-- Thread & rate stats -->
                <div id="we-thread-stats" style="display: flex; justify-content: center; gap: 24px; margin-bottom: 16px; font-size: 13px; color: var(--text-secondary, #64748b);">
                    <span><strong id="we-active-threads-count">0</strong> / <strong><?php echo $config['website_enrichment']['threads']; ?></strong> threads</span>
                    <span><strong id="we-rate" style="color: #f59e0b; font-variant-numeric: tabular-nums;">0.0</strong> enrichments/sec</span>
                    <span id="we-rate-limit-display" style="color: var(--text-secondary);"></span>
                </div>

                <!-- Side-by-side: Map + Business Details -->
                <div class="we-running-content">
                    <div class="we-map-col">
                        <div id="we-map"></div>
                    </div>
                    <div class="we-details-col">
                        <div class="we-business-panel" id="we-business-panel">
                            <div style="text-align: center; padding: 40px 0; color: var(--text-secondary); font-size: 13px;">
                                Waiting for first enrichment result...
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stop button -->
                <div style="text-align: center; margin-bottom: 16px;">
                    <button class="btn btn-secondary" id="btn-stop-enriching" onclick="stopEnriching()">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                        </svg>
                        Stop Enrichment
                    </button>
                    <div id="we-thread-indicators" class="we-thread-indicators" role="list" aria-label="Enrichment threads"></div>
                    <p id="we-stop-status" class="we-stop-status" role="status" aria-live="polite"></p>
                </div>

                <!-- Terminal log -->
                <div class="we-log" id="we-log"></div>

            </div>

        </div>
    </div>
</div>

<!-- ============================================
     APOLLO SYNC MODAL
     ============================================ -->
<div class="modal-overlay" id="ap-modal">
    <div class="modal-panel" style="max-width: 700px;">
        <div class="modal-header">
            <h2 id="ap-modal-title">Apollo.io Sync</h2>
            <button class="modal-close" onclick="closeApolloModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div class="modal-body">

            <!-- SELECT LIST PHASE -->
            <div id="ap-setup">
                <p style="margin-bottom: 16px; color: var(--text-secondary);">
                    Select a directory list to sync to Apollo.io. Businesses will be created as accounts on Apollo.
                </p>

                <div id="ap-list-container" style="margin-bottom: 20px;">
                    <p style="color: var(--text-secondary); font-size: 13px;">Loading directory lists...</p>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button class="btn btn-primary" id="ap-btn-check" onclick="apCheckSync()" disabled style="background: #ec4899; border-color: #ec4899;">
                        Start Sync
                    </button>
                    <button class="btn btn-secondary" onclick="closeApolloModal()">Cancel</button>
                </div>
            </div>

            <!-- STATUS CHECK PHASE -->
            <div id="ap-status" style="display: none;">
                <div style="margin-bottom: 16px;">
                    <label for="ap-apollo-list-select" style="display:block;font-size:13px;font-weight:500;color:var(--text-primary);margin-bottom:6px">Apollo List</label>
                    <select id="ap-apollo-list-select" onchange="apApolloListChanged()" style="width:100%;padding:8px 12px;border:1px solid var(--border-color);border-radius:6px;font-size:14px;background:var(--card-bg);color:var(--text-primary);box-sizing:border-box">
                        <option value="">Loading lists...</option>
                    </select>
                    <div id="ap-new-list-wrap" style="display:none;margin-top:8px">
                        <input type="text" id="ap-new-list-name" placeholder="Enter new list name" style="width:100%;padding:8px 12px;border:1px solid var(--border-color);border-radius:6px;font-size:14px;background:var(--card-bg);color:var(--text-primary);box-sizing:border-box">
                    </div>
                </div>
                <div id="ap-audit-section" style="display:none;margin-bottom:16px;padding:16px;background:#fdf2f8;border-radius:10px;border:1px solid #fbcfe8">
                    <div id="ap-audit-content" style="text-align:center">
                        <p style="color:var(--text-secondary);font-size:13px;margin:0">Checking list membership...</p>
                    </div>
                </div>
                <div id="ap-status-content" style="margin-bottom: 20px; padding: 16px; background: var(--light-bg, #f8fafc); border-radius: 10px; border: 1px solid var(--border-color, #e2e8f0);">
                    <p style="color: var(--text-secondary); font-size: 13px;">Checking Apollo status...</p>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button class="btn btn-primary" id="ap-btn-start" onclick="apStartSync()" style="display: none; background: #ec4899; border-color: #ec4899;">
                        Start Sync
                    </button>
                    <button class="btn btn-secondary" id="ap-btn-back" onclick="apBackToSetup()">Back</button>
                </div>
            </div>

            <!-- RUNNING PHASE -->
            <div id="ap-running" style="display: none;">
                <div class="ap-radar">
                    <div class="ring"></div>
                    <div class="ring"></div>
                    <div class="ring"></div>
                    <div class="center-dot"></div>
                </div>

                <div style="text-align: center; margin-bottom: 16px;">
                    <div id="ap-running-pct" style="font-size: 48px; font-weight: 800; color: #ec4899; line-height: 1; font-variant-numeric: tabular-nums;">0.0%</div>
                    <div id="ap-running-label" style="font-size: 13px; color: var(--text-secondary); margin-top: 4px;">Starting sync...</div>
                </div>

                <div style="text-align: center; margin-bottom: 16px;">
                    <button class="btn btn-secondary" id="ap-btn-stop" onclick="apStopSync()">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                        </svg>
                        Stop Sync
                    </button>
                </div>

                <div id="ap-log" class="ap-log"></div>
            </div>

        </div>
    </div>
</div>

<!-- ============================================
     JAVASCRIPT
     ============================================ -->
<script>
(function() {
    // ---- Configuration ----
    const baseUrl = '<?php echo $base_url; ?>';
    const threadCount = <?php echo (int)$config['geocoding']['threads']; ?>;
    const mapConfig = {
        defaultLat: <?php echo $config['map']['default_lat']; ?>,
        defaultLng: <?php echo $config['map']['default_lng']; ?>,
        defaultZoom: <?php echo $config['map']['default_zoom']; ?>,
        tileUrl: '<?php echo $config['map']['local_tile_url']; ?>'
    };

    // ---- State ----
    let geocodeMap = null;
    let geocodeMarkerGroup = null;
    let isGeocoding = false;
    let geocodedCount = 0;
    let totalCount = 0;
    let sessionGeocoded = 0;
    let sessionFailed = 0;
    let candidateDebounceTimer = null;
    let activeWorkers = 0;
    let rateTimestamps = [];
    let rateInterval = null;
    let sessionCandidates = 0;
    let gcBatch = [];
    let gcBatchLoading = false;

    // ---- Move modal to body so it escapes .main-content overflow clipping ----
    document.body.appendChild(document.getElementById('geocode-modal'));

    // ---- Load initial stats ----
    loadStats();

    async function loadStats() {
        try {
            const response = await fetch(baseUrl + 'api/enrichment/stats');
            if (!response.ok) throw new Error('Failed to fetch stats');
            const data = await response.json();
            if (!data.success) throw new Error(data.error || 'Stats API error');

            geocodedCount = data.geocoded;
            totalCount = data.total;

            document.getElementById('geocode-percentage').textContent = data.percentage + '%';
            document.getElementById('geocode-count').textContent =
                data.geocoded.toLocaleString() + ' of ' + data.total.toLocaleString() + ' businesses geocoded';

            // Show ungeocodable stat if any exist
            if (data.ungeocodable > 0) {
                var ugEl = document.getElementById('geocode-ungeocodable');
                ugEl.style.display = '';
                document.getElementById('ungeocodable-text').textContent =
                    data.ungeocodable.toLocaleString() + ' business addresses cannot be geocoded (' + data.ungeocodable_pct + '%)';
            }
        } catch (err) {
            console.error('Stats load error:', err);
            document.getElementById('geocode-percentage').textContent = 'Error';
            document.getElementById('geocode-count').textContent = 'Could not load statistics';
        }
    }

    // ---- Candidate count (debounced) ----
    window.updateCandidateCount = function() {
        clearTimeout(candidateDebounceTimer);
        candidateDebounceTimer = setTimeout(fetchCandidateCount, 400);
    };

    async function fetchCandidateCount() {
        const postcodes = document.getElementById('filter-postcodes').value.trim();
        const suburb = document.getElementById('filter-suburb').value.trim();
        const city = document.getElementById('filter-city').value.trim();

        const params = new URLSearchParams();
        if (postcodes) params.set('postcodes', postcodes);
        if (suburb) params.set('suburb', suburb);
        if (city) params.set('city', city);

        try {
            const response = await fetch(baseUrl + 'api/enrichment/candidates?' + params.toString());
            if (!response.ok) throw new Error('Failed to fetch candidates');
            const data = await response.json();
            if (!data.success) throw new Error(data.error || 'Candidates API error');

            document.getElementById('candidate-count').textContent = data.candidate_count.toLocaleString();
        } catch (err) {
            document.getElementById('candidate-count').textContent = 'Error';
            console.error('Candidate count error:', err);
        }
    }

    // ---- Nominatim health check ----
    let nominatimAvailable = false;

    async function checkNominatim() {
        var icon = document.getElementById('nominatim-icon');
        var text = document.getElementById('nominatim-text');
        var statusBar = document.getElementById('nominatim-status');
        var startBtn = document.getElementById('btn-start-geocoding');

        icon.textContent = '\u23F3';
        text.textContent = 'Checking Nominatim server...';
        statusBar.style.borderColor = 'var(--border-color, #e2e8f0)';
        startBtn.disabled = true;

        try {
            var response = await fetch(baseUrl + 'api/enrichment/nominatim-status');
            if (!response.ok) throw new Error('Status check failed');
            var data = await response.json();

            if (data.available) {
                PageErrors.clear('nominatim');
                nominatimAvailable = true;
                icon.textContent = '\u2705';
                text.textContent = 'Nominatim server is online and ready';
                text.style.color = 'var(--success-color, #10b981)';
                statusBar.style.borderColor = 'var(--success-color, #10b981)';
                startBtn.disabled = false;
            } else {
                PageErrors.show('nominatim', 'Nominatim is unavailable. Addresses cannot be geocoded. Check the geocoding server in Configuration and retry.', checkNominatim);
                nominatimAvailable = false;
                icon.textContent = '\u274C';
                text.textContent = 'Nominatim server is offline — geocoding unavailable';
                text.style.color = 'var(--danger-color, #ef4444)';
                statusBar.style.borderColor = 'var(--danger-color, #ef4444)';
                startBtn.disabled = true;
            }
        } catch (err) {
            PageErrors.show('nominatim', 'Could not check Nominatim availability. Geocoding is unavailable until the service can be reached.', checkNominatim);
            nominatimAvailable = false;
            icon.textContent = '\u274C';
            text.textContent = 'Could not reach Nominatim server — geocoding unavailable';
            text.style.color = 'var(--danger-color, #ef4444)';
            statusBar.style.borderColor = 'var(--danger-color, #ef4444)';
            startBtn.disabled = true;
        }
    }

    // ---- Modal management ----
    window.openGeocodeModal = function() {
        const modal = document.getElementById('geocode-modal');
        modal.classList.add('active');

        // Reset to setup phase
        document.getElementById('geocode-setup').style.display = '';
        document.getElementById('geocode-running').style.display = 'none';
        document.getElementById('modal-title').textContent = 'Geocoding';

        // Check Nominatim availability
        checkNominatim();

        // Load initial candidate count
        fetchCandidateCount();
    };

    window.closeGeocodeModal = async function() {
        if (isGeocoding) {
            if (!await AppUI.confirm('Geocoding is still running. Are you sure you want to close?')) {
                return;
            }
            isGeocoding = false;
        }

        // Clear rate updater
        if (rateInterval) {
            clearInterval(rateInterval);
            rateInterval = null;
        }

        document.getElementById('geocode-modal').classList.remove('active');

        // Destroy map to free memory
        if (geocodeMap) {
            geocodeMap.remove();
            geocodeMap = null;
            geocodeMarkerGroup = null;
        }

        // Refresh main page stats
        loadStats();
    };

    // Close on overlay click (not panel)
    document.getElementById('geocode-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeGeocodeModal();
        }
    });

    // Close on Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && document.getElementById('geocode-modal').classList.contains('active')) {
            closeGeocodeModal();
        }
    });

    // ---- Start geocoding ----
    window.startGeocoding = async function() {
        document.getElementById('geocode-setup').style.display = 'none';
        document.getElementById('geocode-running').style.display = '';
        document.getElementById('modal-title').textContent = 'Geocoding in Progress';

        sessionGeocoded = 0;
        sessionFailed = 0;
        activeWorkers = 0;
        rateTimestamps = [];
        sessionCandidates = 0;
        gcBatch = [];
        gcBatchLoading = false;

        document.getElementById('geocode-log').innerHTML = '';
        document.getElementById('geocode-running-pct').textContent = '0.0%';
        document.getElementById('geocode-running-label').textContent = 'Fetching candidate count...';
        document.getElementById('active-threads-count').textContent = '0';
        document.getElementById('geocode-rate').textContent = '0.0';

        // Reset stop button
        resetStopButton();

        // Fetch the candidate count for the current filters before starting
        var filters = {
            postcodes: document.getElementById('filter-postcodes').value.trim(),
            suburb: document.getElementById('filter-suburb').value.trim(),
            city: document.getElementById('filter-city').value.trim(),
        };

        try {
            var params = new URLSearchParams();
            if (filters.postcodes) params.set('postcodes', filters.postcodes);
            if (filters.suburb) params.set('suburb', filters.suburb);
            if (filters.city) params.set('city', filters.city);

            var countResponse = await fetch(baseUrl + 'api/enrichment/candidates?' + params.toString());
            if (countResponse.ok) {
                var countData = await countResponse.json();
                if (countData.success) {
                    sessionCandidates = countData.candidate_count;
                }
            }
        } catch (err) {
            console.error('Could not fetch initial candidate count:', err);
        }

        document.getElementById('geocode-running-label').textContent = 'Starting geocoding...';

        // Initialize map after a short delay to let the container become visible
        setTimeout(function() {
            initGeocodeMap();

            isGeocoding = true;

            // Start rate display updater
            rateInterval = setInterval(updateRateDisplay, 1000);

            addLogEntry('Geocoding started with ' + threadCount + ' threads, ' +
                sessionCandidates.toLocaleString() + ' candidates. Filters: ' +
                (filters.postcodes || filters.suburb || filters.city
                    ? JSON.stringify(filters)
                    : 'none (all un-geocoded)'),
                'info'
            );

            var workers = [];
            for (var i = 0; i < threadCount; i++) {
                workers.push(geocodeWorker(i, filters));
            }

            // When all workers finish
            Promise.all(workers).then(function() {
                clearInterval(rateInterval);
                rateInterval = null;

                var sessionAttempted = sessionGeocoded + sessionFailed;

                if (isGeocoding) {
                    // Completed naturally (no more candidates)
                    isGeocoding = false;
                    document.getElementById('btn-stop-geocoding').textContent = 'Done';
                    document.getElementById('btn-stop-geocoding').disabled = true;
                    document.getElementById('modal-title').textContent = 'Geocoding Complete';
                    document.getElementById('geocode-running-pct').textContent = '100%';
                    document.getElementById('geocode-running-label').textContent =
                        'Complete — ' + sessionGeocoded + ' geocoded, ' + sessionFailed + ' failed of ' + sessionCandidates.toLocaleString() + ' candidates';
                    Notify.success('Geocoding complete! ' + sessionGeocoded + ' businesses geocoded.', 'Geocoding');
                } else {
                    // Stopped by user
                    document.getElementById('modal-title').textContent = 'Geocoding Stopped';
                    document.getElementById('geocode-running-label').textContent =
                        'Stopped — ' + sessionGeocoded + ' geocoded, ' + sessionFailed + ' failed of ' + sessionCandidates.toLocaleString() + ' candidates';
                    resetStopButton();
                }

                document.getElementById('active-threads-count').textContent = '0';
            });
        }, 100);
    };

    window.stopGeocoding = function() {
        isGeocoding = false;
        var stopBtn = document.getElementById('btn-stop-geocoding');
        stopBtn.disabled = true;
        stopBtn.textContent = 'Stopping...';
        addLogEntry('Geocoding stopped by user. Waiting for ' + activeWorkers + ' active threads to finish...', 'info');
    };

    function resetStopButton() {
        var stopBtn = document.getElementById('btn-stop-geocoding');
        stopBtn.disabled = false;
        stopBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" /></svg> Stop Geocoding';
    }

    // ---- Rate calculation ----
    function calculateRate() {
        var now = Date.now();
        var windowMs = 10000; // 10 second sliding window
        rateTimestamps = rateTimestamps.filter(function(t) { return now - t < windowMs; });
        if (rateTimestamps.length < 2) return rateTimestamps.length > 0 ? rateTimestamps.length.toFixed(1) : '0.0';
        var elapsed = (now - rateTimestamps[0]) / 1000;
        return elapsed > 0 ? (rateTimestamps.length / elapsed).toFixed(1) : '0.0';
    }

    function updateRateDisplay() {
        document.getElementById('geocode-rate').textContent = calculateRate();
        document.getElementById('active-threads-count').textContent = activeWorkers;
    }

    // ---- Initialize Leaflet map ----
    function initGeocodeMap() {
        var mapContainer = document.getElementById('geocode-map');

        // Destroy existing map
        if (geocodeMap) {
            geocodeMap.remove();
            geocodeMap = null;
        }

        // Ensure the container is visible and has dimensions
        mapContainer.style.display = 'block';

        geocodeMap = L.map('geocode-map', {
            center: [mapConfig.defaultLat, mapConfig.defaultLng],
            zoom: mapConfig.defaultZoom,
            zoomControl: true
        });

        L.tileLayer(mapConfig.tileUrl, {
            maxZoom: 19,
            attribution: '&copy; OSM contributors'
        }).addTo(geocodeMap);

        geocodeMarkerGroup = L.layerGroup().addTo(geocodeMap);

        // Multiple invalidateSize calls to handle layout settling
        geocodeMap.invalidateSize();
        setTimeout(function() { geocodeMap.invalidateSize(); }, 300);
        setTimeout(function() { geocodeMap.invalidateSize(); }, 800);
    }

    // ---- Batch management ----
    async function fetchGeocodeBatch(filters) {
        var params = new URLSearchParams();
        params.set('mode', 'batch');
        if (filters.postcodes) params.set('postcodes', filters.postcodes);
        if (filters.suburb) params.set('suburb', filters.suburb);
        if (filters.city) params.set('city', filters.city);
        var resp = await fetch(baseUrl + 'api/enrichment/candidates?' + params.toString());
        var data = await resp.json();
        if (!data.success) throw new Error(data.error || 'Batch fetch failed');
        return data.candidates || [];
    }

    async function getNextGeocodeCandidate(filters) {
        if (gcBatch.length > 0) return gcBatch.shift();
        if (gcBatchLoading) {
            while (gcBatchLoading && isGeocoding) await sleep(100);
            return gcBatch.length > 0 ? gcBatch.shift() : null;
        }
        gcBatchLoading = true;
        try {
            addLogEntry('Fetching next batch of candidates...', 'info');
            gcBatch = await fetchGeocodeBatch(filters);
            gcBatchLoading = false;
            if (gcBatch.length === 0) return null;
            addLogEntry('Loaded ' + gcBatch.length + ' candidates', 'info');
            return gcBatch.shift();
        } catch (e) {
            gcBatchLoading = false;
            throw e;
        }
    }

    // ---- Single geocoding worker (runs in parallel with others) ----
    async function geocodeWorker(workerId, filters) {
        activeWorkers++;
        updateRateDisplay();

        while (isGeocoding) {
            try {
                var candidate = await getNextGeocodeCandidate(filters);
                if (!candidate) {
                    addLogEntry('Thread ' + (workerId + 1) + ': No more candidates.', 'info');
                    break;
                }

                var response = await fetch(baseUrl + 'api/enrichment/geocode', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(candidate),
                });

                if (!response.ok) {
                    throw new Error('Server error: ' + response.status);
                }

                var data = await response.json();

                if (!data.success) {
                    throw new Error(data.error || 'Geocode API error');
                }

                // Track rate
                rateTimestamps.push(Date.now());

                // Process result
                if (data.status === 'success' || data.status === 'fallback') {
                    sessionGeocoded++;
                    geocodedCount++;

                    // Add marker to map
                    if (geocodeMap && data.lat && data.lon) {
                        var marker = L.circleMarker(
                            [data.lat, data.lon],
                            {
                                radius: 6,
                                fillColor: data.status === 'fallback' ? '#fbbf24' : '#10b981',
                                color: data.status === 'fallback' ? '#d97706' : '#059669',
                                weight: 2,
                                opacity: 1,
                                fillOpacity: 0.8,
                            }
                        );
                        marker.bindPopup(
                            '<strong>' + escapeHtml(data.business_name) + '</strong><br><small>' + escapeHtml(data.address) + '</small>'
                        );
                        geocodeMarkerGroup.addLayer(marker);

                        // Pan to latest point
                        geocodeMap.setView([data.lat, data.lon], Math.max(geocodeMap.getZoom(), 10));
                    }

                    addLogEntry(
                        data.business_name + ' \u2192 ' + data.geocode + (data.used_fallback ? ' (cleaned address)' : ''),
                        data.status
                    );
                } else {
                    sessionFailed++;
                    addLogEntry(
                        data.business_name + ' \u2192 Failed to geocode',
                        'failed'
                    );
                }

                // Update progress (based on session attempts vs initial candidate count)
                var sessionAttempted = sessionGeocoded + sessionFailed;
                var currentPct = sessionCandidates > 0 ? ((sessionAttempted / sessionCandidates) * 100).toFixed(1) : '0.0';
                document.getElementById('geocode-running-pct').textContent = currentPct + '%';
                document.getElementById('geocode-running-label').textContent =
                    sessionAttempted.toLocaleString() + ' of ' + sessionCandidates.toLocaleString() + ' processed (' + sessionGeocoded + ' geocoded, ' + sessionFailed + ' failed)';

            } catch (err) {
                console.error('Worker ' + workerId + ' error:', err);
                addLogEntry('Thread ' + (workerId + 1) + ' error: ' + err.message, 'failed');
                addLogEntry('Thread ' + (workerId + 1) + ' retrying in 5s...', 'info');
                await sleep(5000);
            }
        }

        activeWorkers--;
        updateRateDisplay();
    }

    // ---- Helpers ----
    function addLogEntry(text, type) {
        var log = document.getElementById('geocode-log');
        var entry = document.createElement('div');
        entry.className = 'log-entry log-' + type;
        var timestamp = new Date().toLocaleTimeString();
        entry.textContent = '[' + timestamp + '] ' + text;
        log.appendChild(entry);
        // Force scroll to bottom
        requestAnimationFrame(function() {
            log.scrollTop = log.scrollHeight;
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    function sleep(ms) {
        return new Promise(function(resolve) { setTimeout(resolve, ms); });
    }
})();
</script>

<!-- ============================================
     DOWNLOAD WEBSITES JAVASCRIPT
     ============================================ -->
<script>
(function() {
    // ---- Configuration ----
    const baseUrl = '<?php echo $base_url; ?>';
    const dlThreadCount = <?php echo (int)$config['website_download']['threads']; ?>;
    const dlMapConfig = {
        defaultLat: <?php echo $config['map']['default_lat']; ?>,
        defaultLng: <?php echo $config['map']['default_lng']; ?>,
        defaultZoom: <?php echo $config['map']['default_zoom']; ?>,
        tileUrl: '<?php echo $config['map']['local_tile_url']; ?>'
    };

    // ---- State ----
    let downloadMap = null;
    let downloadMarkerGroup = null;
    let isDownloading = false;
    let dlSessionDownloaded = 0;
    let dlSessionFailed = 0;
    let dlCandidateDebounceTimer = null;
    let dlActiveWorkers = 0;
    let dlRateTimestamps = [];
    let dlRateInterval = null;
    let dlSessionCandidates = 0;
    let dlFilterMode = 'address'; // 'address' or 'map'
    let dlMapPicker = null;
    let dlMapsData = [];          // cached maps list from API
    let dlSourceType = 'Companies Office'; // 'Companies Office' or 'Google Maps'
    let dlBatch = [];
    let dlBatchLoading = false;
    let dlJobMode = 'new', dlRefreshControl = null, dlRefreshCutoff = null, dlCandidateSequence = 0, dlJobSequence = 0, dlStarting = false;

    function downloadFilters() {
        var filters={type:dlSourceType,download_mode:dlJobMode};
        if(dlFilterMode==='map'){var mapId=document.getElementById('dl-filter-map').value;if(mapId)filters.map_id=mapId;}
        else ['postcodes','suburb','city'].forEach(function(key){var value=document.getElementById('dl-filter-'+key).value.trim();if(value)filters[key]=value;});
        if(dlJobMode==='refresh'&&dlRefreshCutoff)filters.cutoff=dlRefreshCutoff;
        return filters;
    }
    function refreshControl() {
        if(!dlRefreshControl)dlRefreshControl=window.WebsiteRefreshSlider.create({
            loadTimeline:async function(){var params=new URLSearchParams(downloadFilters());params.set('mode','timeline');var response=await fetch(baseUrl+'api/enrichment/download-candidates?'+params);var data=await response.json();if(!response.ok||!data.success)throw new Error(data.error||'Could not load download dates.');return data;},
            onChange:function(selection){if(dlJobMode!=='refresh')return;dlRefreshCutoff=selection.cutoff;document.getElementById('dl-candidate-count').textContent=selection.ready?selection.count.toLocaleString():'—';document.getElementById('btn-start-downloading').disabled=!selection.ready||selection.count===0;}
        });
        return dlRefreshControl;
    }
    window.setDownloadJobMode=function(mode){
        if(isDownloading||dlStarting)return;
        dlJobMode=mode==='refresh'?'refresh':'new';dlRefreshCutoff=null;
        document.getElementById('dl-job-new').setAttribute('aria-pressed',String(dlJobMode==='new'));document.getElementById('dl-job-refresh').setAttribute('aria-pressed',String(dlJobMode==='refresh'));
        document.getElementById('dl-refresh-panel').hidden=dlJobMode!=='refresh';
        document.getElementById('btn-start-downloading').textContent=dlJobMode==='refresh'?'Start refreshing websites':'Start Downloading';
        document.getElementById('dl-candidate-caption').textContent=dlJobMode==='refresh'?'Previously downloaded websites at or before your cutoff':'Businesses with websites pending download';
        updateDownloadCandidateCount();
    };

    // ---- Move modal to body so it escapes .main-content overflow clipping ----
    document.body.appendChild(document.getElementById('download-modal'));

    // ---- Source type toggle ----
    window.setDownloadSourceType = function(type) {
        dlSourceType = type;
        var coBtn = document.getElementById('dl-source-co-btn');
        var gmBtn = document.getElementById('dl-source-gm-btn');

        if (type === 'Companies Office') {
            coBtn.style.background = 'var(--primary-color)';
            coBtn.style.borderColor = 'var(--primary-color)';
            coBtn.style.color = '#fff';
            gmBtn.style.background = 'transparent';
            gmBtn.style.borderColor = 'var(--border-color, #e2e8f0)';
            gmBtn.style.color = 'var(--text-secondary, #64748b)';
        } else {
            gmBtn.style.background = 'var(--primary-color)';
            gmBtn.style.borderColor = 'var(--primary-color)';
            gmBtn.style.color = '#fff';
            coBtn.style.background = 'transparent';
            coBtn.style.borderColor = 'var(--border-color, #e2e8f0)';
            coBtn.style.color = 'var(--text-secondary, #64748b)';
        }

        dlMapPicker?.refresh();

        updateDownloadCandidateCount();
    };

    // ---- Load initial stats ----
    loadDownloadStats();

    async function loadDownloadStats() {
        try {
            var response = await fetch(baseUrl + 'api/enrichment/download-stats');
            if (!response.ok) throw new Error('Failed to fetch download stats');
            var data = await response.json();
            if (!data.success) throw new Error(data.error || 'Download stats API error');

            document.getElementById('download-percentage').textContent = data.percentage + '%';
            document.getElementById('download-count').textContent =
                data.downloaded.toLocaleString() + ' of ' + data.total.toLocaleString() + ' websites downloaded';

            if (data.failed > 0) {
                var failEl = document.getElementById('download-failed-stat');
                failEl.style.display = '';
                document.getElementById('download-failed-text').textContent =
                    data.failed.toLocaleString() + ' websites could not be downloaded (' + data.failed_pct + '%)';
            }

            // Per-type breakdown
            if (data.companies_office && data.google_maps) {
                var bd = document.getElementById('download-type-breakdown');
                bd.style.display = '';
                var co = data.companies_office;
                var gm = data.google_maps;
                document.getElementById('download-co-stat').textContent =
                    'Companies Office: ' + co.downloaded.toLocaleString() + '/' + co.total.toLocaleString() + ' (' + co.percentage + '%)';
                document.getElementById('download-gm-stat').textContent =
                    'Google Maps: ' + gm.downloaded.toLocaleString() + '/' + gm.total.toLocaleString() + ' (' + gm.percentage + '%)';
            }
        } catch (err) {
            console.error('Download stats load error:', err);
            document.getElementById('download-percentage').textContent = 'Error';
            document.getElementById('download-count').textContent = 'Could not load statistics';
        }
    }

    // ---- Filter mode toggle ----
    window.setDownloadFilterMode = function(mode) {
        dlFilterMode = mode;
        var addressPanel = document.getElementById('dl-panel-address');
        var mapPanel = document.getElementById('dl-panel-map');
        var addressBtn = document.getElementById('dl-mode-address-btn');
        var mapBtn = document.getElementById('dl-mode-map-btn');

        if (mode === 'address') {
            addressPanel.style.opacity = '1';
            addressPanel.style.pointerEvents = 'auto';
            mapPanel.style.opacity = '0.35';
            mapPanel.style.pointerEvents = 'none';
            addressBtn.style.background = 'var(--primary-color)';
            addressBtn.style.borderColor = 'var(--primary-color)';
            addressBtn.style.color = '#fff';
            mapBtn.style.background = 'transparent';
            mapBtn.style.borderColor = 'var(--border-color, #e2e8f0)';
            mapBtn.style.color = 'var(--text-secondary, #64748b)';
        } else {
            mapPanel.style.opacity = '1';
            mapPanel.style.pointerEvents = 'auto';
            addressPanel.style.opacity = '0.35';
            addressPanel.style.pointerEvents = 'none';
            mapBtn.style.background = 'var(--primary-color)';
            mapBtn.style.borderColor = 'var(--primary-color)';
            mapBtn.style.color = '#fff';
            addressBtn.style.background = 'transparent';
            addressBtn.style.borderColor = 'var(--border-color, #e2e8f0)';
            addressBtn.style.color = 'var(--text-secondary, #64748b)';

            loadDlMapsList();
        }

        updateDownloadCandidateCount();
    };

    function loadDlMapsList() {
        if(!dlMapPicker)dlMapPicker=window.EnrichmentMapPicker.create({
            select:document.getElementById('dl-filter-map'),baseUrl:baseUrl,tileUrl:dlMapConfig.tileUrl,
            getSource:function(){return dlSourceType;},onMaps:function(maps){dlMapsData=maps;}
        });
        return dlMapPicker.load();
    }
    // ---- Candidate count (debounced) ----
    window.updateDownloadCandidateCount = function() {
        clearTimeout(dlCandidateDebounceTimer);
        dlCandidateSequence++;document.getElementById('btn-start-downloading').disabled=true;
        if(dlJobMode==='refresh'&&dlRefreshControl)dlRefreshControl.invalidate();
        dlCandidateDebounceTimer = setTimeout(fetchDownloadCandidateCount, 400);
    };

    function showCandidateSpinner() {
        var countEl = document.getElementById('dl-candidate-count');
        var spinner = document.getElementById('dl-candidate-spinner');
        countEl.style.opacity = '0.2';
        spinner.style.display = 'block';
    }

    function hideCandidateSpinner() {
        var countEl = document.getElementById('dl-candidate-count');
        var spinner = document.getElementById('dl-candidate-spinner');
        countEl.style.opacity = '1';
        spinner.style.display = 'none';
    }

    async function fetchDownloadCandidateCount() {
        clearTimeout(dlCandidateDebounceTimer);
        var sequence=++dlCandidateSequence;
        showCandidateSpinner();
        document.getElementById('btn-start-downloading').disabled=true;
        dlMapPicker?.refresh();
        try {
            if(dlJobMode==='refresh'){await refreshControl().load();return;}
            var response=await fetch(baseUrl+'api/enrichment/download-candidates?'+new URLSearchParams(downloadFilters()));
            var data=await response.json();
            if(!response.ok||!data.success)throw new Error(data.error||'Could not load website candidates.');
            if(sequence!==dlCandidateSequence)return;
            document.getElementById('dl-candidate-count').textContent=data.candidate_count.toLocaleString();
            document.getElementById('btn-start-downloading').disabled=data.candidate_count===0;
        }catch(error){
            if(sequence===dlCandidateSequence)document.getElementById('dl-candidate-count').textContent=error.message;
        }finally{if(sequence===dlCandidateSequence)hideCandidateSpinner();}
    }
    // ---- Modal management ----
    window.openDownloadModal = function() {
        var modal = document.getElementById('download-modal');
        modal.classList.add('active');
        if(isDownloading||dlStarting)return;
        setDownloadJobMode('new');

        // Reset to setup phase
        document.getElementById('download-setup').style.display = '';
        document.getElementById('download-running').style.display = 'none';
        document.getElementById('download-modal-title').textContent = 'Download Websites';

        // Reset source type to Companies Office
        setDownloadSourceType('Companies Office');

        // Reset filter mode to address
        setDownloadFilterMode('address');

        // Reset map selection
        document.getElementById('dl-filter-map').value = '';
        dlMapPicker?.refresh();
        document.getElementById('dl-map-info').style.display = 'none';

        // Load initial candidate count
        fetchDownloadCandidateCount();
    };

    window.closeDownloadModal = async function() {
        if (isDownloading) {
            if (!await AppUI.confirm('Downloads are still running. Are you sure you want to close?')) {
                return;
            }
            isDownloading = false;
        }
        dlJobSequence++;dlStarting=false;dlCandidateSequence++;clearTimeout(dlCandidateDebounceTimer);dlRefreshControl?.invalidate();

        // Clear rate updater
        if (dlRateInterval) {
            clearInterval(dlRateInterval);
            dlRateInterval = null;
        }

        document.getElementById('download-modal').classList.remove('active');

        // Destroy map to free memory
        if (downloadMap) {
            downloadMap.remove();
            downloadMap = null;
            downloadMarkerGroup = null;
        }

        // Refresh main page stats
        loadDownloadStats();
    };

    // Close on overlay click (not panel)
    document.getElementById('download-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeDownloadModal();
        }
    });

    // Close on Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && document.getElementById('download-modal').classList.contains('active')) {
            closeDownloadModal();
        }
    });

    // ---- Start downloading ----
    window.startDownloading = async function() {
        if(isDownloading||dlStarting||document.getElementById('btn-start-downloading').disabled)return;
        var filters=downloadFilters();
        if(dlJobMode==='refresh'&&(!dlRefreshControl?.getSelection().ready||!filters.cutoff))return;
        dlStarting=true;var runId=++dlJobSequence;clearTimeout(dlCandidateDebounceTimer);dlCandidateSequence++;
        document.getElementById('download-setup').style.display = 'none';
        document.getElementById('download-running').style.display = '';
        document.getElementById('download-modal-title').textContent = 'Downloading Websites';

        dlSessionDownloaded = 0;
        dlSessionFailed = 0;
        dlActiveWorkers = 0;
        dlRateTimestamps = [];
        dlSessionCandidates = 0;
        dlBatch = [];
        dlBatchLoading = false;

        document.getElementById('download-log').innerHTML = '';
        document.getElementById('download-running-pct').textContent = '0.0%';
        document.getElementById('download-running-label').textContent = 'Fetching candidate count...';
        document.getElementById('dl-active-threads-count').textContent = '0';
        document.getElementById('download-rate').textContent = '0.0';

        // Reset stop button
        resetDlStopButton();

        // Fetch the candidate count for the current filters before starting
        try {
            var params = new URLSearchParams(filters);
            params.set('type', dlSourceType);
            if (filters.map_id) params.set('map_id', filters.map_id);
            if (filters.postcodes) params.set('postcodes', filters.postcodes);
            if (filters.suburb) params.set('suburb', filters.suburb);
            if (filters.city) params.set('city', filters.city);

            var countResponse = await fetch(baseUrl + 'api/enrichment/download-candidates?' + params.toString());
            var countData=await countResponse.json();
            if(!countResponse.ok||!countData.success)throw new Error(countData.error||'Could not confirm website candidates.');
            if(runId!==dlJobSequence)return;
            dlSessionCandidates=countData.candidate_count;
            if(filters.download_mode==='refresh')filters.refresh_started_at=countData.server_now;
            if(!dlSessionCandidates)throw new Error('No websites match the selected download mode and date.');
        } catch (err) {
            console.error('Could not fetch initial download candidate count:', err);
            if(runId!==dlJobSequence)return;
            dlStarting=false;document.getElementById('download-setup').style.display='';document.getElementById('download-running').style.display='none';document.getElementById('dl-candidate-count').textContent=err.message;return;
        }

        document.getElementById('download-running-label').textContent = 'Starting downloads...';

        // Initialize map after a short delay to let the container become visible
        setTimeout(function() {
            if(runId!==dlJobSequence)return;dlStarting=false;
            initDownloadMap();

            isDownloading = true;

            // Start rate display updater
            dlRateInterval = setInterval(updateDlRateDisplay, 1000);

            var filterDesc = 'none (all pending)';
            if (filters.map_id) {
                var selMap = dlMapsData.find(function(m) { return m.id == filters.map_id; });
                filterDesc = 'Map: ' + (selMap ? selMap.name : 'ID ' + filters.map_id);
            } else if (filters.postcodes || filters.suburb || filters.city) {
                filterDesc = JSON.stringify(filters);
            }

            addDownloadLogEntry('Download started with ' + dlThreadCount + ' threads, ' +
                dlSessionCandidates.toLocaleString() + ' candidates. Filters: ' + filterDesc,
                'info'
            );

            var workers = [];
            for (var i = 0; i < dlThreadCount; i++) {
                workers.push(downloadWorker(i, filters, runId));
            }

            // When all workers finish
            Promise.all(workers).then(function() {
                if(runId!==dlJobSequence)return;
                clearInterval(dlRateInterval);
                dlRateInterval = null;

                var sessionAttempted = dlSessionDownloaded + dlSessionFailed;

                if (isDownloading) {
                    // Completed naturally
                    isDownloading = false;
                    document.getElementById('btn-stop-downloading').textContent = 'Done';
                    document.getElementById('btn-stop-downloading').disabled = true;
                    document.getElementById('download-modal-title').textContent = 'Downloads Complete';
                    document.getElementById('download-running-pct').textContent = '100%';
                    document.getElementById('download-running-label').textContent =
                        'Complete \u2014 ' + dlSessionDownloaded + ' downloaded, ' + dlSessionFailed + ' failed of ' + dlSessionCandidates.toLocaleString() + ' candidates';
                    Notify.success('Website downloads complete! ' + dlSessionDownloaded + ' websites downloaded.', 'Downloads');
                } else {
                    // Stopped by user
                    document.getElementById('download-modal-title').textContent = 'Downloads Stopped';
                    document.getElementById('download-running-label').textContent =
                        'Stopped \u2014 ' + dlSessionDownloaded + ' downloaded, ' + dlSessionFailed + ' failed of ' + dlSessionCandidates.toLocaleString() + ' candidates';
                    resetDlStopButton();
                }

                document.getElementById('dl-active-threads-count').textContent = '0';
            });
        }, 100);
    };

    window.stopDownloading = function() {
        isDownloading = false;
        var stopBtn = document.getElementById('btn-stop-downloading');
        stopBtn.disabled = true;
        stopBtn.textContent = 'Stopping...';
        addDownloadLogEntry('Downloads stopped by user. Waiting for ' + dlActiveWorkers + ' active threads to finish...', 'info');
    };

    function resetDlStopButton() {
        var stopBtn = document.getElementById('btn-stop-downloading');
        stopBtn.disabled = false;
        stopBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" /></svg> Stop Downloading';
    }

    // ---- Rate calculation ----
    function calculateDlRate() {
        var now = Date.now();
        var windowMs = 10000;
        dlRateTimestamps = dlRateTimestamps.filter(function(t) { return now - t < windowMs; });
        if (dlRateTimestamps.length < 2) return dlRateTimestamps.length > 0 ? dlRateTimestamps.length.toFixed(1) : '0.0';
        var elapsed = (now - dlRateTimestamps[0]) / 1000;
        return elapsed > 0 ? (dlRateTimestamps.length / elapsed).toFixed(1) : '0.0';
    }

    function updateDlRateDisplay() {
        document.getElementById('download-rate').textContent = calculateDlRate();
        document.getElementById('dl-active-threads-count').textContent = dlActiveWorkers;
    }

    // ---- Initialize Leaflet map ----
    function initDownloadMap() {
        var mapContainer = document.getElementById('download-map');

        // Destroy existing map
        if (downloadMap) {
            downloadMap.remove();
            downloadMap = null;
        }

        mapContainer.style.display = 'block';

        downloadMap = L.map('download-map', {
            center: [dlMapConfig.defaultLat, dlMapConfig.defaultLng],
            zoom: dlMapConfig.defaultZoom,
            zoomControl: true
        });

        L.tileLayer(dlMapConfig.tileUrl, {
            maxZoom: 19,
            attribution: '&copy; OSM contributors'
        }).addTo(downloadMap);

        downloadMarkerGroup = L.layerGroup().addTo(downloadMap);

        // Multiple invalidateSize calls to handle layout settling
        downloadMap.invalidateSize();
        setTimeout(function() { downloadMap.invalidateSize(); }, 300);
        setTimeout(function() { downloadMap.invalidateSize(); }, 800);
    }

    // ---- Batch management ----
    async function fetchDownloadBatch(filters) {
        var params = new URLSearchParams(filters);
        params.set('type', filters.type);
        params.set('mode', 'batch');
        if (filters.map_id) params.set('map_id', filters.map_id);
        if (filters.postcodes) params.set('postcodes', filters.postcodes);
        if (filters.suburb) params.set('suburb', filters.suburb);
        if (filters.city) params.set('city', filters.city);
        var resp = await fetch(baseUrl + 'api/enrichment/download-candidates?' + params.toString());
        var data = await resp.json();
        if (!data.success) throw new Error(data.error || 'Batch fetch failed');
        return data.candidates || [];
    }

    async function getNextDownloadCandidate(filters,runId) {
        if(runId!==dlJobSequence)return null;
        if (dlBatch.length > 0) return dlBatch.shift();
        if (dlBatchLoading) {
            while (dlBatchLoading && isDownloading && runId===dlJobSequence) await dlSleep(100);
            if(runId!==dlJobSequence)return null;
            return dlBatch.length > 0 ? dlBatch.shift() : null;
        }
        dlBatchLoading = true;
        try {
            addDownloadLogEntry('Fetching next batch of candidates...', 'info');
            var nextBatch=await fetchDownloadBatch(filters);if(runId!==dlJobSequence)return null;dlBatch=nextBatch;
            dlBatchLoading = false;
            if (dlBatch.length === 0) return null;
            addDownloadLogEntry('Loaded ' + dlBatch.length + ' candidates', 'info');
            return dlBatch.shift();
        } catch (e) {
            if(runId===dlJobSequence)dlBatchLoading = false;
            throw e;
        }
    }

    // ---- Single download worker ----
    async function downloadWorker(workerId, filters, runId) {
        dlActiveWorkers++;
        updateDlRateDisplay();

        while (isDownloading && runId===dlJobSequence) {
            try {
                var candidate = await getNextDownloadCandidate(filters,runId);
                if(!isDownloading||runId!==dlJobSequence)break;
                if (!candidate) {
                    addDownloadLogEntry('Thread ' + (workerId + 1) + ': No more candidates.', 'info');
                    break;
                }

                var response = await fetch(baseUrl + 'api/enrichment/download-website', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        id: candidate.id,
                        type: filters.type,
                        website: candidate.website,
                        name: candidate.name,
                        lat: candidate.lat,
                        lng: candidate.lng,
                        download_mode:filters.download_mode,
                        cutoff:filters.cutoff,
                        refresh_started_at:filters.refresh_started_at
                    }),
                });

                if (!response.ok) {
                    throw new Error('Server error: ' + response.status);
                }

                var data = await response.json();
                if(runId!==dlJobSequence)break;

                if (!data.success) {
                    throw new Error(data.error || 'Download API error');
                }

                // Skip: another tab already claimed this ID — just loop again
                if (data.status === 'skip') {
                    await dlSleep(200);
                    continue;
                }

                // Track rate
                dlRateTimestamps.push(Date.now());

                // Process result
                if (data.status === 'success') {
                    dlSessionDownloaded++;

                    // Add green marker to map
                    if (downloadMap && data.lat && data.lon) {
                        var marker = L.circleMarker(
                            [data.lat, data.lon],
                            {
                                radius: 6,
                                fillColor: '#10b981',
                                color: '#059669',
                                weight: 2,
                                opacity: 1,
                                fillOpacity: 0.8,
                            }
                        );
                        marker.bindPopup(
                            '<strong>' + escapeHtml(data.business_name) + '</strong><br><small>' + escapeHtml(data.website) + '</small>'
                        );
                        downloadMarkerGroup.addLayer(marker);
                        downloadMap.setView([data.lat, data.lon], Math.max(downloadMap.getZoom(), 10));
                    }

                    addDownloadLogEntry(
                        data.business_name + ' \u2192 ' + data.filename,
                        'success'
                    );
                } else {
                    dlSessionFailed++;

                    // Add red marker to map
                    if (downloadMap && data.lat && data.lon) {
                        var marker = L.circleMarker(
                            [data.lat, data.lon],
                            {
                                radius: 6,
                                fillColor: '#f87171',
                                color: '#dc2626',
                                weight: 2,
                                opacity: 1,
                                fillOpacity: 0.8,
                            }
                        );
                        marker.bindPopup(
                            '<strong>' + escapeHtml(data.business_name) + '</strong><br><small>' + escapeHtml(data.website) + ' (failed)</small>'
                        );
                        downloadMarkerGroup.addLayer(marker);
                    }

                    addDownloadLogEntry(
                        data.business_name + ' \u2192 Failed (' + escapeHtml(data.website) + ')' +
                        (data.fail_reason ? ' — ' + escapeHtml(data.fail_reason) : ''),
                        'failed'
                    );
                }

                // Update progress
                var sessionAttempted = dlSessionDownloaded + dlSessionFailed;
                var currentPct = dlSessionCandidates > 0 ? Math.min(100, (sessionAttempted / dlSessionCandidates) * 100).toFixed(1) : '0.0';
                document.getElementById('download-running-pct').textContent = currentPct + '%';
                document.getElementById('download-running-label').textContent =
                    sessionAttempted.toLocaleString() + ' of ' + dlSessionCandidates.toLocaleString() + ' processed (' + dlSessionDownloaded + ' downloaded, ' + dlSessionFailed + ' failed)';

            } catch (err) {
                console.error('Download worker ' + workerId + ' error:', err);
                addDownloadLogEntry('Thread ' + (workerId + 1) + ' error: ' + err.message, 'failed');
                addDownloadLogEntry('Thread ' + (workerId + 1) + ' retrying in 5s...', 'info');
                await dlSleep(5000);
            }
        }

        if(runId===dlJobSequence){dlActiveWorkers--;updateDlRateDisplay();}
    }

    // ---- Helpers ----
    function addDownloadLogEntry(text, type) {
        var log = document.getElementById('download-log');
        var entry = document.createElement('div');
        entry.className = 'log-entry log-' + type;
        var timestamp = new Date().toLocaleTimeString();
        entry.textContent = '[' + timestamp + '] ' + text;
        log.appendChild(entry);
        requestAnimationFrame(function() {
            log.scrollTop = log.scrollHeight;
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    function dlSleep(ms) {
        return new Promise(function(resolve) { setTimeout(resolve, ms); });
    }
})();
</script>

<!-- ============================================
     WEBSITE ENRICHMENT JAVASCRIPT
     ============================================ -->
<script>
(function() {
    // ---- Configuration ----
    const baseUrl = '<?php echo $base_url; ?>';
    const weThreadCount = <?php echo (int)$config['website_enrichment']['threads']; ?>;
    const weMapConfig = {
        defaultLat: <?php echo $config['map']['default_lat']; ?>,
        defaultLng: <?php echo $config['map']['default_lng']; ?>,
        defaultZoom: <?php echo $config['map']['default_zoom']; ?>,
        tileUrl: '<?php echo $config['map']['local_tile_url']; ?>'
    };

    // ---- State ----
    let weMap = null;
    let weMarkerGroup = null;
    let isEnriching = false;
    let weSessionEnriched = 0;
    let weSessionFailed = 0;
    let weCandidateDebounceTimer = null;
    let weActiveWorkers = 0;
    let weRateTimestamps = [];
    let weRateInterval = null;
    let weSessionCandidates = 0;
    let weRateLimit = 180;
    let weRequestTimestamps = [];
    let weSourceType = 'Companies Office'; // 'Companies Office' or 'Google Maps'
    let weFilterMode = 'address'; // 'address' or 'map'
    let weMapPicker = null;
    let weMapsData = [];

    let weDateControl=null,weStatsSequence=0,weStatsTimer=null,weCandidateSequence=0,weCandidateTotal=null,weStarting=false,weRunId=0;
    let weStopping=false,weThreadStates=[],weThreadIndicators=[];
    let wePaused=false,weRunFilters=null;
    const weWorkWaiters=new Set();
    function weRangeFilters(){return weDateControl?.getFilters();}
    function weUpdateStartButton(){document.getElementById('btn-start-enriching').disabled=!llmAvailable||!weRangeFilters()||!weCandidateTotal||weStarting||isEnriching;}
    document.addEventListener('DOMContentLoaded',async function(){
        document.getElementById('btn-enrich-now').disabled=true;
        weDateControl=window.WebsiteEnrichmentRange.create({containers:[document.getElementById('we-date-range'),document.getElementById('we-modal-date-range')],onChange:function(){
            weStatsSequence++;clearTimeout(weStatsTimer);weStatsTimer=setTimeout(loadEnrichStats,200);
            if(document.getElementById('we-modal').classList.contains('active'))updateEnrichCandidateCount();
        }});
        try{
            var response=await fetch(baseUrl+'api/enrichment/summarise-stats?mode=timeline');var data=await response.json();
            if(!response.ok||!data.success)throw new Error(data.error||'Could not load website download dates.');
            weDateControl.setTimeline(data.timeline);document.getElementById('btn-enrich-now').disabled=false;
        }catch(error){weDateControl.error(error.message);document.getElementById('we-count').textContent=error.message;}
    });
    // ---- Move modal to body so it escapes .main-content overflow clipping ----
    document.body.appendChild(document.getElementById('we-modal'));

    // ---- Source type toggle ----
    window.setEnrichSourceType = function(type) {
        weSourceType = type;
        var coBtn = document.getElementById('we-source-co-btn');
        var gmBtn = document.getElementById('we-source-gm-btn');

        if (type === 'Companies Office') {
            coBtn.style.background = 'var(--primary-color)';
            coBtn.style.borderColor = 'var(--primary-color)';
            coBtn.style.color = '#fff';
            gmBtn.style.background = 'transparent';
            gmBtn.style.borderColor = 'var(--border-color, #e2e8f0)';
            gmBtn.style.color = 'var(--text-secondary, #64748b)';
        } else {
            gmBtn.style.background = 'var(--primary-color)';
            gmBtn.style.borderColor = 'var(--primary-color)';
            gmBtn.style.color = '#fff';
            coBtn.style.background = 'transparent';
            coBtn.style.borderColor = 'var(--border-color, #e2e8f0)';
            coBtn.style.color = 'var(--text-secondary, #64748b)';
        }

        weMapPicker?.refresh();

        updateEnrichCandidateCount();
    };

    // ---- Filter mode toggle ----
    window.setEnrichFilterMode = function(mode) {
        weFilterMode = mode;
        var addressPanel = document.getElementById('we-panel-address');
        var mapPanel = document.getElementById('we-panel-map');
        var addressBtn = document.getElementById('we-mode-address-btn');
        var mapBtn = document.getElementById('we-mode-map-btn');

        if (mode === 'address') {
            addressPanel.style.opacity = '1';
            addressPanel.style.pointerEvents = 'auto';
            mapPanel.style.opacity = '0.35';
            mapPanel.style.pointerEvents = 'none';
            addressBtn.style.background = 'var(--primary-color)';
            addressBtn.style.borderColor = 'var(--primary-color)';
            addressBtn.style.color = '#fff';
            mapBtn.style.background = 'transparent';
            mapBtn.style.borderColor = 'var(--border-color, #e2e8f0)';
            mapBtn.style.color = 'var(--text-secondary, #64748b)';
        } else {
            mapPanel.style.opacity = '1';
            mapPanel.style.pointerEvents = 'auto';
            addressPanel.style.opacity = '0.35';
            addressPanel.style.pointerEvents = 'none';
            mapBtn.style.background = 'var(--primary-color)';
            mapBtn.style.borderColor = 'var(--primary-color)';
            mapBtn.style.color = '#fff';
            addressBtn.style.background = 'transparent';
            addressBtn.style.borderColor = 'var(--border-color, #e2e8f0)';
            addressBtn.style.color = 'var(--text-secondary, #64748b)';

            loadWeMapslist();
        }

        updateEnrichCandidateCount();
    };

    function loadWeMapslist() {
        if(!weMapPicker)weMapPicker=window.EnrichmentMapPicker.create({
            select:document.getElementById('we-filter-map'),baseUrl:baseUrl,tileUrl:weMapConfig.tileUrl,
            getSource:function(){return weSourceType;},onMaps:function(maps){weMapsData=maps;}
        });
        return weMapPicker.load();
    }
    // ---- Load initial stats ----
    async function loadEnrichStats() {
        var range=weRangeFilters();if(!range)return;var sequence=++weStatsSequence;
        try {
            var response = await fetch(baseUrl + 'api/enrichment/summarise-stats?'+new URLSearchParams(range));
            if (!response.ok) throw new Error('Failed to fetch stats');
            var data = await response.json();
            if (!data.success) throw new Error(data.error || 'Stats API error');
            if(sequence!==weStatsSequence)return;

            document.getElementById('we-percentage').textContent = data.percentage + '%';
            document.getElementById('we-count').textContent =
                data.enriched.toLocaleString() + ' of ' + data.total.toLocaleString() + ' downloaded versions have summaries';
            document.getElementById('we-media-stat').textContent=(data.logos||0).toLocaleString()+' versions have logos · '+(data.media_pending||0).toLocaleString()+' await the favicon/photo check';
            document.getElementById('we-failed-stat').style.display=data.failed>0?'':'none';

            if (data.failed > 0) {
                var failEl = document.getElementById('we-failed-stat');
                failEl.style.display = '';
                document.getElementById('we-failed-text').textContent =
                    data.failed.toLocaleString() + ' versions failed previously and can be retried (' + data.failed_pct + '%)';
            }

            // Per-type breakdown
            if (data.companies_office && data.google_maps) {
                var bd = document.getElementById('we-type-breakdown');
                bd.style.display = '';
                var co = data.companies_office;
                var gm = data.google_maps;
                document.getElementById('we-co-stat').textContent =
                    'Companies Office: ' + co.enriched.toLocaleString() + '/' + co.total.toLocaleString() + ' (' + co.percentage + '%)';
                document.getElementById('we-gm-stat').textContent =
                    'Google Maps: ' + gm.enriched.toLocaleString() + '/' + gm.total.toLocaleString() + ' (' + gm.percentage + '%)';
            }
        } catch (err) {
            if(sequence!==weStatsSequence)return;
            console.error('Enrich stats load error:', err);
            document.getElementById('we-percentage').textContent = 'Error';
            document.getElementById('we-count').textContent = 'Could not load statistics';
        }
    }

    // ---- Candidate count (debounced) ----
    window.updateEnrichCandidateCount = function() {
        weCandidateSequence++;weCandidateTotal=null;weUpdateStartButton();
        clearTimeout(weCandidateDebounceTimer);
        weCandidateDebounceTimer = setTimeout(fetchEnrichCandidateCount, 400);
    };

    function showWeCandidateSpinner() {
        var countEl = document.getElementById('we-candidate-count');
        var spinner = document.getElementById('we-candidate-spinner');
        countEl.style.opacity = '0.2';
        spinner.style.display = 'block';
    }

    function hideWeCandidateSpinner() {
        var countEl = document.getElementById('we-candidate-count');
        var spinner = document.getElementById('we-candidate-spinner');
        countEl.style.opacity = '1';
        spinner.style.display = 'none';
    }

    async function fetchEnrichCandidateCount() {
        var range=weRangeFilters();if(!range)return;var sequence=++weCandidateSequence;weCandidateTotal=null;weUpdateStartButton();
        showWeCandidateSpinner();

        var params = new URLSearchParams(range);
        params.set('type', weSourceType);
        weMapPicker?.refresh();
        if(weFilterMode==='map'){
            var mapId=document.getElementById('we-filter-map').value;if(mapId)params.set('map_id',mapId);
        }else{
            ['postcodes','suburb','city'].forEach(function(key){var value=document.getElementById('we-filter-'+key).value.trim();if(value)params.set(key,value);});
        }
        try {
            var response = await fetch(baseUrl + 'api/enrichment/summarise-candidates?' + params.toString());
            if (!response.ok) throw new Error('Failed to fetch candidates');
            var data = await response.json();
            if (!data.success) throw new Error(data.error || 'Candidates API error');

            if(sequence!==weCandidateSequence)return;weCandidateTotal=data.candidate_count;weUpdateStartButton();
            document.getElementById('we-candidate-count').textContent = data.candidate_count.toLocaleString();
        } catch (err) {
            if(sequence!==weCandidateSequence)return;
            document.getElementById('we-candidate-count').textContent = 'Error';
            console.error('Enrich candidate count error:', err);
        } finally {
            if(sequence===weCandidateSequence)hideWeCandidateSpinner();
        }
    }

    // ---- LLM health check ----
    let llmAvailable = false;

    window.checkLlmStatus = async function() {
        var icon = document.getElementById('we-llm-icon');
        var text = document.getElementById('we-llm-text');
        var statusBar = document.getElementById('we-llm-status');
        var startBtn = document.getElementById('btn-start-enriching');
        var providerIdx = document.getElementById('we-llm-model').value;

        icon.textContent = '\u23F3';
        text.textContent = 'Checking LLM server...';
        text.style.color = '';
        statusBar.style.borderColor = 'var(--border-color, #e2e8f0)';
        startBtn.disabled = true;

        try {
            var response = await fetch(baseUrl + 'api/enrichment/llm-status?provider=' + providerIdx);
            if (!response.ok) throw new Error('Status check failed');
            var data = await response.json();

            if (data.rate_limit) {
                weRateLimit = data.rate_limit;
            }

            if (data.available) {
                llmAvailable = true;
                icon.textContent = '\u2705';
                text.textContent = 'LLM server is online (' + data.model + ') \u2014 rate limit: ' + weRateLimit + ' req/s';
                text.style.color = 'var(--success-color, #10b981)';
                statusBar.style.borderColor = 'var(--success-color, #10b981)';
                weUpdateStartButton();
            } else {
                llmAvailable = false;
                icon.textContent = '\u274C';
                text.textContent = 'LLM server is offline \u2014 enrichment unavailable';
                text.style.color = 'var(--danger-color, #ef4444)';
                statusBar.style.borderColor = 'var(--danger-color, #ef4444)';
                startBtn.disabled = true;
            }
        } catch (err) {
            llmAvailable = false;
            icon.textContent = '\u274C';
            text.textContent = 'Could not reach LLM server \u2014 enrichment unavailable';
            text.style.color = 'var(--danger-color, #ef4444)';
            statusBar.style.borderColor = 'var(--danger-color, #ef4444)';
            startBtn.disabled = true;
        }
    };

    // ---- Modal management ----
    window.openEnrichModal = function() {
        if(!weRangeFilters())return;
        if(isEnriching||weStarting||weStopping||weActiveWorkers>0){document.getElementById('we-modal').classList.add('active');return;}
        var modal = document.getElementById('we-modal');
        modal.classList.add('active');

        // Reset to setup phase
        document.getElementById('we-setup').style.display = '';
        document.getElementById('we-running').style.display = 'none';
        document.getElementById('we-modal-title').textContent = 'Website Enrichment';

        // Reset source type to Companies Office
        setEnrichSourceType('Companies Office');

        // Reset filter mode to address
        setEnrichFilterMode('address');

        // Reset map selection
        document.getElementById('we-filter-map').value = '';
        weMapPicker?.refresh();
        document.getElementById('we-map-info').style.display = 'none';

        // Check LLM availability
        checkLlmStatus();

        // Load initial candidate count
        fetchEnrichCandidateCount();
    };

    window.closeEnrichModal = async function() {
        if (isEnriching||weStarting||weActiveWorkers>0) {
            if (!await AppUI.confirm('Enrichment is still running. Are you sure you want to close?')) {
                return;
            }
            isEnriching = false;
        }

        weRunId++;weStarting=false;weStopping=false;weActiveWorkers=0;weWakeWaitingWorkers();weCandidateSequence++;clearTimeout(weCandidateDebounceTimer);weDateControl?.setDisabled(false);
        // Clear rate updater
        if (weRateInterval) {
            clearInterval(weRateInterval);
            weRateInterval = null;
        }

        document.getElementById('we-modal').classList.remove('active');

        // Destroy map to free memory
        if (weMap) {
            weMap.remove();
            weMap = null;
            weMarkerGroup = null;
        }

        // Refresh main page stats
        loadEnrichStats();
    };

    // Close on overlay click (not panel)
    document.getElementById('we-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeEnrichModal();
        }
    });

    // Close on Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && document.getElementById('we-modal').classList.contains('active')) {
            closeEnrichModal();
        }
    });

    // ---- Rate limiting (sliding window) ----
    async function awaitRateLimit(runId) {
        while (isEnriching&&runId===weRunId) {
            var now = Date.now();
            weRequestTimestamps = weRequestTimestamps.filter(function(t) { return now - t < 1000; });
            if (weRequestTimestamps.length < weRateLimit) {
                weRequestTimestamps.push(now);
                return true;
            }
            // Wait until the oldest timestamp exits the 1-second window
            var waitMs = 1000 - (now - weRequestTimestamps[0]) + 1;
            if (waitMs < 1) waitMs = 1;
            await weWaitForWork(waitMs);
        }
        return false;
    }

    // ---- Start enrichment ----
    window.resumeEnriching = function(){return startEnriching(true);};
    window.startEnriching = async function(resume) {
        var resuming=resume===true;
        if(isEnriching||weStarting||weStopping||weActiveWorkers>0||(resuming?(!wePaused||!weRunFilters):(document.getElementById('btn-start-enriching').disabled||!weRangeFilters())))return;
        var selectedRange=resuming?null:{...weRangeFilters()};var runId=++weRunId;weStarting=true;wePaused=false;weDateControl.setDisabled(true);
        document.getElementById('we-setup').style.display = 'none';
        document.getElementById('we-running').style.display = '';
        document.getElementById('we-modal-title').textContent = 'Enrichment in Progress';

        if(!resuming){weSessionEnriched = 0;weSessionFailed = 0;}
        weActiveWorkers = 0;
        weRateTimestamps = [];
        weRequestTimestamps = [];
        if(!resuming)weSessionCandidates = 0;

        if(!resuming){document.getElementById('we-log').innerHTML = '';document.getElementById('we-running-pct').textContent = '0.0%';}
        document.getElementById('we-running-label').textContent = 'Fetching candidate count...';
        document.getElementById('we-active-threads-count').textContent = '0';
        document.getElementById('we-rate').textContent = '0.0';
        document.getElementById('we-rate-limit-display').textContent = weRateLimit + ' req/s limit';

        // Reset business panel
        if(!resuming)document.getElementById('we-business-panel').innerHTML =
            '<div style="text-align: center; padding: 40px 0; color: var(--text-secondary); font-size: 13px;">Waiting for first enrichment result...</div>';

        // Reset stop button
        weResetStopButton();

        // Gather filters based on active mode
        var filters = resuming?{...weRunFilters}:{ type: weSourceType, ...selectedRange };
        if (!resuming&&weFilterMode === 'map') {
            var mapId = document.getElementById('we-filter-map').value;
            if (mapId) {
                filters.map_id = parseInt(mapId, 10);
            }
        } else if(!resuming) {
            filters.postcodes = document.getElementById('we-filter-postcodes').value.trim();
            filters.suburb = document.getElementById('we-filter-suburb').value.trim();
            filters.city = document.getElementById('we-filter-city').value.trim();
        }
        if(!resuming)filters.provider=parseInt(document.getElementById('we-llm-model').value,10);
        weRunFilters={...filters};

        try {
            var countResponse=await fetch(baseUrl+'api/enrichment/summarise-candidates?'+new URLSearchParams(filters));
            var countData=await countResponse.json();if(runId!==weRunId)return;
            if(!countResponse.ok||!countData.success)throw new Error(countData.error||'Could not confirm enrichment candidates.');
            if(!countData.run_id||!countData.run_started_at)throw new Error('Reload the page to start a new enrichment run.');
            filters.run_id=countData.run_id;filters.run_started_at=countData.run_started_at;weRunFilters={...filters};
            weSessionCandidates=weSessionEnriched+weSessionFailed+countData.candidate_count;
            if(!countData.candidate_count){
                if(!resuming)throw new Error('No pending archive versions match the selected dates and filters.');
                weStarting=false;weDateControl.setDisabled(false);loadEnrichStats();
                var doneButton=document.getElementById('btn-stop-enriching');doneButton.textContent='Done';doneButton.disabled=true;
                document.getElementById('we-modal-title').textContent='Enrichment Complete';document.getElementById('we-running-pct').textContent='100%';
                document.getElementById('we-running-label').textContent='Complete — '+weSessionEnriched+' enriched, '+weSessionFailed+' failed. No pending websites remain in the selected range.';
                return;
            }
        }catch(error){
            if(runId!==weRunId)return;
            weStarting=false;weDateControl.setDisabled(false);
            if(resuming){weShowStopped();document.getElementById('we-stop-status').textContent=error.message;}
            else{document.getElementById('we-setup').style.display='';document.getElementById('we-running').style.display='none';document.getElementById('we-candidate-count').textContent=error.message;weUpdateStartButton();}
            return;
        }
        document.getElementById('we-running-label').textContent = 'Starting enrichment...';

        // Initialize map after a short delay to let the container become visible
        setTimeout(function() {
            if(runId!==weRunId)return;weStarting=false;
            if(!resuming||!weMap)initWeMap();

            isEnriching = true;

            // Start rate display updater
            weRateInterval = setInterval(weUpdateRateDisplay, 1000);

            weAddLogEntry('Enrichment '+(resuming?'resumed':'started')+' with ' + weThreadCount + ' threads, ' +
                weSessionCandidates.toLocaleString() + ' candidates. Rate limit: ' + weRateLimit + ' req/s. Filters: ' +
                (filters.map_id || filters.postcodes || filters.suburb || filters.city
                    ? JSON.stringify(filters)
                    : 'none (all pending)'),
                'info'
            );

            var workers = [];
            for (var i = 0; i < weThreadCount; i++) {
                workers.push(enrichWorker(i, filters,runId));
            }

            // When all workers finish
            Promise.all(workers).then(function() {
                if(runId!==weRunId)return;weDateControl.setDisabled(false);loadEnrichStats();
                clearInterval(weRateInterval);
                weRateInterval = null;

                if (isEnriching) {
                    // Completed naturally (no more candidates)
                    isEnriching = false;
                    document.getElementById('btn-stop-enriching').textContent = 'Done';
                    document.getElementById('btn-stop-enriching').disabled = true;
                    document.getElementById('we-modal-title').textContent = 'Enrichment Complete';
                    document.getElementById('we-running-pct').textContent = '100%';
                    document.getElementById('we-running-label').textContent =
                        'Complete \u2014 ' + weSessionEnriched + ' enriched, ' + weSessionFailed + ' failed of ' + weSessionCandidates.toLocaleString() + ' candidates' + (weSessionFailed?' — failures remain available for a new run.':'');
                    Notify.success('Enrichment complete! ' + weSessionEnriched + ' websites enriched.', 'Enrichment');
                } else {
                    // Stopped by user
                    document.getElementById('we-modal-title').textContent = 'Enrichment Stopped';
                    document.getElementById('we-running-label').textContent =
                        'Stopped \u2014 ' + weSessionEnriched + ' enriched, ' + weSessionFailed + ' failed of ' + weSessionCandidates.toLocaleString() + ' candidates';
                    weShowStopped();
                }

                document.getElementById('we-active-threads-count').textContent = '0';
            });
        }, 100);
    };

    window.stopEnriching = function() {
        if(weStopping||(!isEnriching&&!weStarting))return;
        var wasStarting=weStarting;
        isEnriching = false;
        weStopping=true;
        weWakeWaitingWorkers();
        document.getElementById('we-modal-title').textContent='Stopping Enrichment';
        weUpdateThreadIndicators();
        weAddLogEntry('Stop requested. Waiting for ' + weActiveWorkers + ' threads to finish their current work.', 'info');
        if(wasStarting){
            weRunId++;weStarting=false;weDateControl?.setDisabled(false);
            weShowStopped();loadEnrichStats();
        }
    };

    function weUpdateThreadIndicators(){
        weThreadIndicators.forEach(function(chip,index){
            var state=weThreadStates[index]==='running'?(weStopping?'stopping':'running'):'offline';
            chip.className='we-thread-indicator '+state;
            chip.title='Thread '+(index+1)+': '+state;
            chip.setAttribute('aria-label',chip.title);
        });
        if(weStopping){
            var button=document.getElementById('btn-stop-enriching');
            button.disabled=true;
            button.classList.toggle('we-is-stopping',weActiveWorkers>0);
            button.setAttribute('aria-busy',String(weActiveWorkers>0));
            button.textContent=weActiveWorkers>0?'Stopping · '+weActiveWorkers+' remaining':'Stopped';
            document.getElementById('we-stop-status').textContent=weActiveWorkers>0?weActiveWorkers+' of '+weThreadCount+' threads still finishing. No new websites will be started.':'All '+weThreadCount+' threads are offline.';
        }
    }

    function weShowStopped(){
        weUpdateThreadIndicators();weStopping=false;wePaused=true;
        var button=document.getElementById('btn-stop-enriching');button.disabled=false;button.textContent='Resume Enrichment';button.onclick=window.resumeEnriching;button.classList.remove('we-is-stopping');button.setAttribute('aria-busy','false');
        document.getElementById('we-stop-status').textContent='All threads are offline. Resume to continue the remaining websites with the same settings.';
        document.getElementById('we-modal-title').textContent='Enrichment Stopped';
        document.getElementById('we-running-label').textContent='Stopped — '+weSessionEnriched+' enriched, '+weSessionFailed+' failed of '+weSessionCandidates.toLocaleString()+' candidates';
    }

    function weResetStopButton() {
        weStopping=false;weThreadStates=Array(weThreadCount).fill('offline');
        var indicators=document.getElementById('we-thread-indicators');indicators.replaceChildren();
        weThreadIndicators=weThreadStates.map(function(state,index){var chip=document.createElement('span');chip.setAttribute('role','listitem');chip.textContent=String(index+1);indicators.appendChild(chip);return chip;});
        document.getElementById('we-stop-status').textContent='';
        var stopBtn = document.getElementById('btn-stop-enriching');
        stopBtn.onclick=window.stopEnriching;
        stopBtn.classList.remove('we-is-stopping');stopBtn.setAttribute('aria-busy','false');
        stopBtn.disabled = false;
        stopBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" /></svg> Stop Enrichment';
        weUpdateThreadIndicators();
    }

    // ---- Rate calculation ----
    function weCalculateRate() {
        var now = Date.now();
        var windowMs = 10000; // 10 second sliding window
        weRateTimestamps = weRateTimestamps.filter(function(t) { return now - t < windowMs; });
        if (weRateTimestamps.length < 2) return weRateTimestamps.length > 0 ? weRateTimestamps.length.toFixed(1) : '0.0';
        var elapsed = (now - weRateTimestamps[0]) / 1000;
        return elapsed > 0 ? (weRateTimestamps.length / elapsed).toFixed(1) : '0.0';
    }

    function weUpdateRateDisplay() {
        document.getElementById('we-rate').textContent = weCalculateRate();
        document.getElementById('we-active-threads-count').textContent = weActiveWorkers;
        weUpdateThreadIndicators();
    }

    // ---- Initialize Leaflet map ----
    function initWeMap() {
        var mapContainer = document.getElementById('we-map');

        if (weMap) {
            weMap.remove();
            weMap = null;
        }

        mapContainer.style.display = 'block';

        weMap = L.map('we-map', {
            center: [weMapConfig.defaultLat, weMapConfig.defaultLng],
            zoom: weMapConfig.defaultZoom,
            zoomControl: true
        });

        L.tileLayer(weMapConfig.tileUrl, {
            maxZoom: 19,
            attribution: '&copy; OSM contributors'
        }).addTo(weMap);

        weMarkerGroup = L.layerGroup().addTo(weMap);

        weMap.invalidateSize();
        setTimeout(function() { weMap.invalidateSize(); }, 300);
        setTimeout(function() { weMap.invalidateSize(); }, 800);
    }

    // ---- Update business details panel ----
    function updateBusinessPanel(data) {
        var panel = document.getElementById('we-business-panel');
        var html = '';
        if (data.has_logo && data.logo_base64) {
            html += '<img class="we-logo" src="' + weEscapeHtml(data.logo_base64) + '" alt="Logo">';
        }
        html += '<div class="we-biz-name">' + weEscapeHtml(data.business_name) + '</div>';
        var website=String(data.website||'').trim(),websiteLink=null;
        try {
            var url=new URL(website.startsWith('//')?'https:'+website:(/^[a-z][a-z\d+.-]*:/i.test(website)?website:'https://'+website));
            if(url.protocol==='http:'||url.protocol==='https:')websiteLink=url.href;
        } catch(error) {}
        html += '<div class="we-biz-url">' + (websiteLink?'<a href="'+weEscapeHtml(websiteLink)+'" target="_blank" rel="noopener noreferrer">'+weEscapeHtml(website)+'</a>':weEscapeHtml(website)) + '</div>';
        html += '<div class="we-biz-summary">' + weEscapeHtml(data.summary || 'No summary generated') + '</div>';
        if(data.has_favicon){
            html+='<img class="we-favicon" src="'+weEscapeHtml(baseUrl+'api/enrichment/media?'+new URLSearchParams({type:data.type,id:data.id,kind:'favicon',filename:data.filename,download_timestamp:data.download_timestamp||''}))+'" alt="Website favicon">';
        }
        if(Array.isArray(data.images)&&data.images.length){
            html+='<div class="we-photo-gallery">';
            data.images.forEach(function(photo,index){
                var url=baseUrl+'api/enrichment/media?'+new URLSearchParams({type:data.type,id:data.id,kind:'image',index:index,filename:data.filename,download_timestamp:data.download_timestamp||''});
                html+='<a href="'+weEscapeHtml(url)+'" target="_blank" rel="noopener"><img loading="lazy" src="'+weEscapeHtml(url)+'" alt="'+weEscapeHtml(photo.alt||'Business photo')+'"></a>';
            });
            html+='</div>';
        }
        panel.innerHTML = html;
    }

    // ---- Single enrichment worker (runs in parallel with others) ----
    async function enrichWorker(workerId, filters,runId) {
        weActiveWorkers++;
        weThreadStates[workerId]='running';
        weUpdateRateDisplay();
        try {
        while (isEnriching&&runId===weRunId) {
            try {
                // Enforce rate limit before making request
                if(!await awaitRateLimit(runId))break;

                if (!isEnriching||runId!==weRunId) break;

                var response = await fetch(baseUrl + 'api/enrichment/summarise-website', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(filters),
                });

                if (!response.ok) {
                    throw new Error('Server error: ' + response.status);
                }

                var data = await response.json();
                if(runId!==weRunId)break;

                if (!data.success) {
                    throw new Error(data.error || 'Enrich API error');
                }

                // No more candidates — signal all workers to stop
                if (data.complete) {
                    weAddLogEntry('Thread ' + (workerId + 1) + ': No more candidates.', 'info');
                    break;
                }

                // Skip race-condition duplicates
                if (data.status === 'skip') {
                    continue;
                }

                // Track rate
                weRateTimestamps.push(Date.now());

                // Process result
                if (data.status === 'success') {
                    weSessionEnriched++;

                    // Update business panel
                    updateBusinessPanel(data);
                    (data.media_warnings||[]).forEach(function(warning){weAddLogEntry(data.business_name+': '+warning,'failed');});

                    // Add marker to map
                    if (weMap && data.lat && data.lon) {
                        var marker = L.circleMarker(
                            [data.lat, data.lon],
                            {
                                radius: 6,
                                fillColor: '#10b981',
                                color: '#059669',
                                weight: 2,
                                opacity: 1,
                                fillOpacity: 0.8,
                            }
                        );
                        marker.bindPopup(
                            '<strong>' + weEscapeHtml(data.business_name) + '</strong><br><small>' + weEscapeHtml(data.website || '') + '</small>'
                        );
                        weMarkerGroup.addLayer(marker);
                        weMap.setView([data.lat, data.lon], Math.max(weMap.getZoom(), 10));
                    }

                    var summarySnippet = data.summary ? data.summary.substring(0, 80) + (data.summary.length > 80 ? '...' : '') : 'N/A';
                    weAddLogEntry(
                        data.business_name + ' \u2192 ' + (data.media_only?'Media updated; summary preserved':summarySnippet) + (data.has_logo ? ' [logo]' : '') + (data.has_favicon?' [favicon]':'') + (data.images?.length?' ['+data.images.length+' photos]':''),
                        'success'
                    );
                } else {
                    weSessionFailed++;

                    // Add red marker to map
                    if (weMap && data.lat && data.lon) {
                        var failMarker = L.circleMarker(
                            [data.lat, data.lon],
                            {
                                radius: 6,
                                fillColor: '#f87171',
                                color: '#dc2626',
                                weight: 2,
                                opacity: 1,
                                fillOpacity: 0.8,
                            }
                        );
                        failMarker.bindPopup(
                            '<strong>' + weEscapeHtml(data.business_name) + '</strong><br><small>Failed</small>'
                        );
                        weMarkerGroup.addLayer(failMarker);
                    }

                    weAddLogEntry(
                        data.business_name + ' \u2192 Failed' + (data.fail_reason ? ': ' + data.fail_reason : '') + (data.retryable?' — available to retry in the next run':''),
                        'failed'
                    );
                }

                // Update progress
                var sessionAttempted = weSessionEnriched + weSessionFailed;
                var currentPct = weSessionCandidates > 0 ? ((sessionAttempted / weSessionCandidates) * 100).toFixed(1) : '0.0';
                document.getElementById('we-running-pct').textContent = currentPct + '%';
                document.getElementById('we-running-label').textContent =
                    sessionAttempted.toLocaleString() + ' of ' + weSessionCandidates.toLocaleString() + ' processed (' + weSessionEnriched + ' enriched, ' + weSessionFailed + ' failed)';

            } catch (err) {
                if(runId!==weRunId)break;
                console.error('Enrich worker ' + workerId + ' error:', err);
                weAddLogEntry('Thread ' + (workerId + 1) + ' error: ' + err.message, 'failed');
                if(!isEnriching)break;
                weAddLogEntry('Thread ' + (workerId + 1) + ' retrying in 5s...', 'info');
                await weWaitForWork(5000);
            }
        }
        } finally {
            if(runId===weRunId){
                weThreadStates[workerId]='offline';weActiveWorkers=Math.max(0,weActiveWorkers-1);
                weUpdateRateDisplay();
                if(weStopping)weAddLogEntry('Thread '+(workerId+1)+' is offline. '+weActiveWorkers+' remaining.','info');
            }
        }
    }

    // ---- Helpers ----
    function weAddLogEntry(text, type) {
        var log = document.getElementById('we-log');
        var entry = document.createElement('div');
        entry.className = 'log-entry log-' + type;
        var timestamp = new Date().toLocaleTimeString();
        entry.textContent = '[' + timestamp + '] ' + text;
        log.appendChild(entry);
        requestAnimationFrame(function() {
            log.scrollTop = log.scrollHeight;
        });
    }

    function weEscapeHtml(text) {
        if (!text) return '';
        var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    function weWaitForWork(ms) {
        return new Promise(function(resolve) {
            var done=function(){clearTimeout(timer);weWorkWaiters.delete(done);resolve();};
            var timer=setTimeout(done,ms);weWorkWaiters.add(done);
        });
    }
    function weWakeWaitingWorkers(){Array.from(weWorkWaiters).forEach(function(done){done();});}
})();
</script>

<!-- ============================================
     APOLLO SYNC IIFE
     ============================================ -->
<script>
(function() {
    var apBaseUrl = '<?php echo $base_url; ?>';
    var apSelectedListId = null;
    var apSelectedListName = '';
    var apSelectedApolloList = '';
    var apSyncStatus = null;
    var apIsSyncing = false;
    var apStopRequested = false;
    var apSessionSynced = 0;
    var apSessionFailed = 0;
    var apSessionTotal = 0;
    var apIsUpdateMode = false;
    var apAuditRunning = false;
    var apAuditVersion = 0;
    var apAuditMissing = [];
    var apAuditInList = 0;
    var apAuditTotal = 0;

    // Move modal to body to escape overflow clipping
    document.body.appendChild(document.getElementById('ap-modal'));

    // ---- Open / Close ----
    window.openApolloModal = function() {
        apSelectedListId = null;
        apSelectedListName = '';
        apSyncStatus = null;
        document.getElementById('ap-setup').style.display = '';
        document.getElementById('ap-status').style.display = 'none';
        document.getElementById('ap-running').style.display = 'none';
        document.getElementById('ap-btn-check').disabled = true;
        document.getElementById('ap-modal-title').textContent = 'Apollo.io Sync';
        apAuditRunning = false;
        apAuditMissing = [];
        apAuditInList = 0;
        apAuditTotal = 0;
        document.getElementById('ap-modal').classList.add('active');
        apLoadLists();
    };

    window.closeApolloModal = async function() {
        if (apIsSyncing) {
            if (!await AppUI.confirm('Sync is running. Are you sure you want to close?')) return;
            apStopRequested = true;
        }
        document.getElementById('ap-modal').classList.remove('active');
    };

    // Click outside to close
    document.getElementById('ap-modal').addEventListener('click', function(e) {
        if (e.target === document.getElementById('ap-modal')) closeApolloModal();
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && document.getElementById('ap-modal').classList.contains('active')) {
            closeApolloModal();
        }
    });

    // ---- Load directory lists ----
    function apLoadLists() {
        var container = document.getElementById('ap-list-container');
        container.innerHTML = '<p style="color: var(--text-secondary); font-size: 13px;">Loading directory lists...</p>';

        fetch(apBaseUrl + '/api/directory-lists/list')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success || !data.lists || data.lists.length === 0) {
                    container.innerHTML = '<p style="color: var(--text-secondary); font-size: 13px;">No directory lists found. Create one first from the Directory Lists page.</p>';
                    return;
                }

                var html = '';
                data.lists.forEach(function(list) {
                    var syncInfo = list.time_last_sync
                        ? 'Last sync: ' + new Date(list.time_last_sync).toLocaleDateString()
                        : 'Never synced';

                    html += '<div class="ap-list-item" data-id="' + list.id + '" data-name="' + apEscapeHtml(list.name) + '" onclick="apSelectList(this)">'
                        + '<div class="ap-list-radio"></div>'
                        + '<div style="flex: 1; min-width: 0;">'
                        + '<div style="font-weight: 600; font-size: 14px; color: var(--text-primary, #1e293b);">' + apEscapeHtml(list.name) + '</div>'
                        + '<div style="font-size: 12px; color: var(--text-secondary, #64748b); margin-top: 2px;">'
                        + list.business_count + ' businesses &middot; ' + syncInfo
                        + '</div>'
                        + '</div>'
                        + '</div>';
                });
                container.innerHTML = html;
            })
            .catch(function(err) {
                container.innerHTML = '<p style="color: var(--danger-color); font-size: 13px;">Failed to load lists: ' + apEscapeHtml(err.message) + '</p>';
            });
    }

    // ---- Select a list ----
    window.apSelectList = function(el) {
        // Deselect all
        var items = document.querySelectorAll('.ap-list-item');
        items.forEach(function(item) { item.classList.remove('selected'); });

        // Select this one
        el.classList.add('selected');
        apSelectedListId = parseInt(el.getAttribute('data-id'));
        apSelectedListName = el.getAttribute('data-name');
        document.getElementById('ap-btn-check').disabled = false;
    };

    // ---- Load Apollo lists dropdown ----
    function apLoadApolloLists() {
        var sel = document.getElementById('ap-apollo-list-select');
        sel.innerHTML = '<option value="">Loading lists...</option>';

        fetch(apBaseUrl + '/api/apollo/lists')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                sel.innerHTML = '<option value="">-- Select an Apollo list --</option>';
                if (data.success && data.lists) {
                    data.lists.forEach(function(list) {
                        var opt = document.createElement('option');
                        opt.value = list.name;
                        opt.textContent = list.name;
                        sel.appendChild(opt);
                    });
                }
                var newOpt = document.createElement('option');
                newOpt.value = '__new__';
                newOpt.textContent = '+ Create new list...';
                sel.appendChild(newOpt);

                // Pre-select if a list matches the directory list name
                for (var i = 0; i < sel.options.length; i++) {
                    if (sel.options[i].value === apSelectedListName) {
                        sel.selectedIndex = i;
                        apSelectedApolloList = apSelectedListName;
                        apRunAudit();
                        break;
                    }
                }
            })
            .catch(function() {
                sel.innerHTML = '<option value="">Failed to load lists</option>';
            });
    }

    // ---- Apollo list dropdown change ----
    window.apApolloListChanged = function() {
        var sel = document.getElementById('ap-apollo-list-select');
        var newWrap = document.getElementById('ap-new-list-wrap');
        if (sel.value === '__new__') {
            newWrap.style.display = '';
            document.getElementById('ap-new-list-name').value = apSelectedListName;
            document.getElementById('ap-new-list-name').focus();
            apSelectedApolloList = '';
            document.getElementById('ap-audit-section').style.display = 'none';
        } else {
            newWrap.style.display = 'none';
            apSelectedApolloList = sel.value;
            if (sel.value) {
                apRunAudit();
            } else {
                document.getElementById('ap-audit-section').style.display = 'none';
            }
        }
    };

    // ---- Get effective Apollo list name ----
    function apGetSelectedApolloListName() {
        var sel = document.getElementById('ap-apollo-list-select');
        if (sel.value === '__new__') {
            return document.getElementById('ap-new-list-name').value.trim();
        }
        return sel.value;
    }

    // ---- Check sync status ----
    window.apCheckSync = function() {
        if (!apSelectedListId) return;

        document.getElementById('ap-setup').style.display = 'none';
        document.getElementById('ap-status').style.display = '';
        document.getElementById('ap-modal-title').textContent = 'Apollo.io Sync \u2014 ' + apSelectedListName;
        document.getElementById('ap-new-list-wrap').style.display = 'none';
        document.getElementById('ap-audit-section').style.display = 'none';
        apAuditRunning = false;
        apAuditMissing = [];
        apAuditInList = 0;
        apAuditTotal = 0;

        apLoadApolloLists();

        var statusContent = document.getElementById('ap-status-content');
        statusContent.innerHTML = '<p style="color: var(--text-secondary); font-size: 13px;">Checking Apollo sync status...</p>';
        document.getElementById('ap-btn-start').style.display = 'none';

        fetch(apBaseUrl + '/api/apollo/sync-status', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ list_id: apSelectedListId })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) {
                statusContent.innerHTML = '<p style="color: var(--danger-color); font-size: 13px;">Error: ' + apEscapeHtml(data.error) + '</p>';
                return;
            }

            apSyncStatus = data;
            var html = '';
            var btnEl = document.getElementById('ap-btn-start');
            var newCount = data.new_count || 0;
            var updatedCount = data.updated_count || 0;
            var totalChanges = newCount + updatedCount;

            html += '<div style="text-align: center;">';

            if (data.time_last_sync) {
                html += '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#34d399" style="width: 48px; height: 48px; margin-bottom: 12px;">'
                    + '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />'
                    + '</svg>'
                    + '<h3 style="font-size: 16px; font-weight: 700; margin-bottom: 8px;">Apollo Sync Status</h3>'
                    + '<p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 12px;">Last synced: <strong>' + new Date(data.time_last_sync).toLocaleString() + '</strong></p>';
            } else {
                html += '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#ec4899" style="width: 48px; height: 48px; margin-bottom: 12px;">'
                    + '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />'
                    + '</svg>'
                    + '<h3 style="font-size: 16px; font-weight: 700; margin-bottom: 8px;">Sync to Apollo.io</h3>'
                    + '<p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 12px;"><strong>' + data.total_businesses.toLocaleString() + '</strong> businesses ready to sync.</p>';
            }

            if (totalChanges > 0) {
                html += '<div style="display: flex; justify-content: center; gap: 24px; margin-bottom: 8px;">';
                if (newCount > 0) {
                    html += '<div><span style="font-size: 28px; font-weight: 800; color: #ec4899;">' + newCount.toLocaleString() + '</span><br><span style="font-size: 12px; color: var(--text-secondary);">New to sync</span></div>';
                }
                if (updatedCount > 0) {
                    html += '<div><span style="font-size: 28px; font-weight: 800; color: #f59e0b;">' + updatedCount.toLocaleString() + '</span><br><span style="font-size: 12px; color: var(--text-secondary);">Updated</span></div>';
                }
                html += '</div>';

                apIsUpdateMode = false;
                apSessionTotal = newCount + updatedCount;
                btnEl.textContent = 'Start Sync';
                btnEl.style.display = '';
                btnEl.disabled = false;
            } else {
                html += '<p style="font-size: 14px; font-weight: 600; color: #34d399;">All businesses are up to date!</p>';
                btnEl.style.display = 'none';
            }

            html += '</div>';
            statusContent.innerHTML = html;
        })
        .catch(function(err) {
            statusContent.innerHTML = '<p style="color: var(--danger-color); font-size: 13px;">Failed to check status: ' + apEscapeHtml(err.message) + '</p>';
        });
    };

    // ---- Back to setup ----
    window.apBackToSetup = function() {
        document.getElementById('ap-status').style.display = 'none';
        document.getElementById('ap-setup').style.display = '';
        document.getElementById('ap-modal-title').textContent = 'Apollo.io Sync';
    };

    // ---- Start sync ----
    window.apStartSync = function() {
        if (!apSelectedListId || !apSyncStatus) return;

        var selectedList = apGetSelectedApolloListName();
        if (!selectedList) {
            Notify.error('Please select an Apollo list', 'List Required');
            return;
        }
        apSelectedApolloList = selectedList;

        apIsSyncing = true;
        apStopRequested = false;
        apSessionSynced = 0;
        apSessionFailed = 0;

        document.getElementById('ap-status').style.display = 'none';
        document.getElementById('ap-running').style.display = '';
        document.getElementById('ap-modal-title').textContent = 'Syncing to Apollo.io';
        document.getElementById('ap-running-pct').textContent = '0.0%';
        document.getElementById('ap-running-label').textContent = 'Starting sync...';
        document.getElementById('ap-log').innerHTML = '';

        apAddLogEntry('Using Apollo list: ' + apSelectedApolloList, 'info');

        var newCount = apSyncStatus.new_count || 0;
        var updatedCount = apSyncStatus.updated_count || 0;

        if (newCount > 0) {
            apAddLogEntry('Syncing ' + newCount.toLocaleString() + ' new businesses...', 'info');
            apIsUpdateMode = false;
            apSessionTotal = newCount + updatedCount;
            apRunSyncLoop();
        } else if (updatedCount > 0) {
            apAddLogEntry('Updating ' + updatedCount.toLocaleString() + ' businesses...', 'info');
            apIsUpdateMode = true;
            apSessionTotal = updatedCount;
            apRunSyncLoop();
        }
    };

    // ---- Sync loop (batched) ----
    async function apRunSyncLoop() {
        while (!apStopRequested) {
            try {
                var resp = await fetch(apBaseUrl + '/api/apollo/sync-batch', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        list_id: apSelectedListId,
                        is_update: apIsUpdateMode,
                        batch_size: 25,
                        apollo_list_name: apSelectedApolloList
                    })
                });

                var data = await resp.json();

                if (!data.success) {
                    apSessionFailed++;
                    apAddLogEntry('Error: ' + (data.error || 'Unknown error'), 'failed');
                    if (resp.status >= 500) {
                        apAddLogEntry('Retrying in 3s...', 'info');
                        await apSleep(3000);
                        continue;
                    }
                    break;
                }

                if (data.complete) {
                    if (!apIsUpdateMode && apSyncStatus && (apSyncStatus.updated_count || 0) > 0) {
                        apAddLogEntry('New inserts complete. Switching to update mode...', 'info');
                        apIsUpdateMode = true;
                        continue;
                    }
                    apAddLogEntry('Sync complete!', 'success');
                    break;
                }

                // Process batch results
                var action = data.is_update ? 'Updated' : 'Synced';
                var syncedArr = data.synced || [];
                var failedArr = data.failed || [];

                apSessionSynced += syncedArr.length;
                apSessionFailed += failedArr.length;

                if (syncedArr.length > 0) {
                    apAddLogEntry(action + ' ' + syncedArr.length + ' businesses', 'success');
                }
                for (var fi = 0; fi < failedArr.length; fi++) {
                    apAddLogEntry('Failed: ' + failedArr[fi].business_name + ' \u2014 ' + failedArr[fi].error, 'failed');
                }

                // Update progress
                var attempted = apSessionSynced + apSessionFailed;
                var pct = apSessionTotal > 0 ? ((attempted / apSessionTotal) * 100).toFixed(1) : '0.0';
                document.getElementById('ap-running-pct').textContent = pct + '%';
                document.getElementById('ap-running-label').textContent =
                    attempted + ' of ' + apSessionTotal + ' processed (' + apSessionSynced + ' synced, ' + apSessionFailed + ' failed)';

            } catch (err) {
                apSessionFailed++;
                apAddLogEntry('Network error: ' + err.message, 'failed');
                apAddLogEntry('Retrying in 5s...', 'info');
                await apSleep(5000);
            }
        }

        apFinishSync(!apStopRequested);
    }

    // ---- Stop sync ----
    window.apStopSync = function() {
        apStopRequested = true;
        apAddLogEntry('Stop requested, finishing current operation...', 'warning');
    };

    // ---- Finish sync ----
    function apFinishSync(success) {
        apIsSyncing = false;

        if (success) {
            document.getElementById('ap-modal-title').textContent = 'Sync Complete';
            document.getElementById('ap-running-pct').textContent = '100%';
        } else if (apStopRequested) {
            document.getElementById('ap-modal-title').textContent = 'Sync Stopped';
        } else {
            document.getElementById('ap-modal-title').textContent = 'Sync Error';
        }

        document.getElementById('ap-running-label').textContent =
            apSessionSynced + ' synced, ' + apSessionFailed + ' failed';
        document.getElementById('ap-btn-stop').style.display = 'none';
    }

    // ---- Audit list membership ----
    async function apRunAudit() {
        var listName = apGetSelectedApolloListName();
        if (!listName || !apSelectedListId) return;

        apAuditVersion++;
        var myVersion = apAuditVersion;
        apAuditRunning = true;
        apAuditMissing = [];
        apAuditInList = 0;
        apAuditTotal = 0;

        var section = document.getElementById('ap-audit-section');
        var content = document.getElementById('ap-audit-content');
        section.style.display = '';
        content.innerHTML = '<p style="color:var(--text-secondary);font-size:13px;margin:0">Checking list membership...</p>';

        var offset = 0;
        var batchSize = 10;

        try {
            while (true) {
                if (myVersion !== apAuditVersion) return;

                var resp = await fetch(apBaseUrl + '/api/apollo/audit-list', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        list_id: apSelectedListId,
                        apollo_list_name: listName,
                        offset: offset,
                        batch_size: batchSize
                    })
                });

                if (myVersion !== apAuditVersion) return;

                var data = await resp.json();
                if (!data.success) {
                    content.innerHTML = '<p style="color:var(--danger-color);font-size:13px;margin:0">Audit error: ' + apEscapeHtml(data.error) + '</p>';
                    apAuditRunning = false;
                    return;
                }

                apAuditTotal = data.total_synced;

                if (apAuditTotal === 0) {
                    content.innerHTML = '<p style="color:var(--text-secondary);font-size:13px;margin:0">No synced accounts to audit.</p>';
                    apAuditRunning = false;
                    return;
                }

                apAuditInList += data.in_list;
                if (data.missing && data.missing.length > 0) {
                    apAuditMissing = apAuditMissing.concat(data.missing);
                }

                var checked = data.checked;
                content.innerHTML = '<p style="color:var(--text-secondary);font-size:13px;margin:0">'
                    + 'Checking list membership... ' + checked + ' of ' + apAuditTotal + ' checked'
                    + '</p>';

                if (data.complete) break;
                offset = data.checked;
            }

            if (myVersion !== apAuditVersion) return;
            apAuditRunning = false;
            apRenderAuditReport(listName);

        } catch (err) {
            if (myVersion !== apAuditVersion) return;
            content.innerHTML = '<p style="color:var(--danger-color);font-size:13px;margin:0">Audit failed: ' + apEscapeHtml(err.message) + '</p>';
            apAuditRunning = false;
        }
    }

    function apRenderAuditReport(listName) {
        var content = document.getElementById('ap-audit-content');
        var missingCount = apAuditMissing.length;

        if (missingCount === 0) {
            content.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;gap:8px">'
                + '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#34d399" style="width:20px;height:20px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>'
                + '<span style="color:#34d399;font-size:13px;font-weight:600">All ' + apAuditTotal + ' synced accounts are in "' + apEscapeHtml(listName) + '"</span>'
                + '</div>';
        } else {
            content.innerHTML = '<div style="text-align:center">'
                + '<p style="font-size:14px;font-weight:600;color:var(--text-primary);margin:0 0 8px">Audit Complete</p>'
                + '<div style="display:flex;justify-content:center;gap:24px;margin-bottom:12px">'
                + '<div><span style="font-size:24px;font-weight:700;color:#34d399">' + apAuditInList + '</span><br><span style="font-size:11px;color:var(--text-secondary)">In list</span></div>'
                + '<div><span style="font-size:24px;font-weight:700;color:#ef4444">' + missingCount + '</span><br><span style="font-size:11px;color:var(--text-secondary)">Missing</span></div>'
                + '</div>'
                + '<p style="font-size:12px;color:var(--text-secondary);margin:0 0 12px">'
                + missingCount + ' account' + (missingCount !== 1 ? 's are' : ' is') + ' not in "' + apEscapeHtml(listName) + '"'
                + '</p>'
                + '<button class="btn btn-sm" onclick="apFixMissing()" style="background:#ec4899;color:white;border:none">'
                + '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>'
                + ' Add ' + missingCount + ' missing account' + (missingCount !== 1 ? 's' : '') + ' to list'
                + '</button>'
                + '</div>';
        }
    }

    // ---- Fix missing accounts ----
    window.apFixMissing = async function() {
        if (apAuditMissing.length === 0) return;
        var listName = apGetSelectedApolloListName();
        if (!listName) return;

        var content = document.getElementById('ap-audit-content');
        var total = apAuditMissing.length;
        var fixedCount = 0;
        var failedCount = 0;

        var batchSize = 10;
        for (var i = 0; i < total; i += batchSize) {
            var batch = apAuditMissing.slice(i, i + batchSize);

            content.innerHTML = '<p style="color:var(--text-secondary);font-size:13px;margin:0">'
                + 'Adding accounts to list... ' + (fixedCount + failedCount) + ' of ' + total + ' processed'
                + '</p>';

            try {
                var resp = await fetch(apBaseUrl + '/api/apollo/fix-list', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        accounts: batch,
                        apollo_list_name: listName
                    })
                });

                var data = await resp.json();
                if (data.success) {
                    fixedCount += (data.fixed || []).length;
                    failedCount += (data.failed || []).length;
                } else {
                    failedCount += batch.length;
                }
            } catch (err) {
                failedCount += batch.length;
            }
        }

        if (failedCount === 0) {
            content.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;gap:8px">'
                + '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#34d399" style="width:20px;height:20px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>'
                + '<span style="color:#34d399;font-size:13px;font-weight:600">All ' + fixedCount + ' accounts added to "' + apEscapeHtml(listName) + '"</span>'
                + '</div>';
        } else {
            content.innerHTML = '<div style="text-align:center">'
                + '<p style="font-size:13px;margin:0">'
                + '<span style="color:#34d399;font-weight:600">' + fixedCount + ' added</span>'
                + ', <span style="color:#ef4444;font-weight:600">' + failedCount + ' failed</span>'
                + '</p></div>';
        }
        apAuditMissing = [];
    };

    // ---- Helpers ----
    function apAddLogEntry(text, type) {
        var log = document.getElementById('ap-log');
        var entry = document.createElement('div');
        entry.className = 'log-entry log-' + type;
        var timestamp = new Date().toLocaleTimeString();
        entry.textContent = '[' + timestamp + '] ' + text;
        log.appendChild(entry);
        requestAnimationFrame(function() {
            log.scrollTop = log.scrollHeight;
        });
    }

    function apEscapeHtml(text) {
        if (!text) return '';
        var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    function apSleep(ms) {
        return new Promise(function(resolve) { setTimeout(resolve, ms); });
    }
})();
</script>
