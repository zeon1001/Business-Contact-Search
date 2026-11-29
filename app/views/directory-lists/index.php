<style>
    .lists-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }
    .lists-header .btn { white-space: nowrap; }

    .lists-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .list-card {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        overflow: hidden;
        transition: box-shadow 0.2s;
    }
    .list-card:hover {
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }

    .list-card-preview {
        height: 180px;
        background: #f0f0f0;
        position: relative;
    }

    .list-card-body {
        padding: 16px;
    }

    .list-card-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 4px;
    }
    .list-card-title-row .list-card-name { flex: 1; min-width: 0; }
    .list-card-delete-btn {
        background: none;
        border: none;
        cursor: pointer;
        color: var(--text-secondary);
        padding: 4px;
        flex-shrink: 0;
        opacity: 0;
        transition: opacity 0.15s, color 0.15s;
        border-radius: 4px;
    }
    .list-card-title-row:hover .list-card-delete-btn { opacity: 1; }
    .list-card-delete-btn:hover { color: var(--danger-color); }
    .list-card-logo {
        width: 28px;
        height: 28px;
        border-radius: 4px;
        object-fit: contain;
        flex-shrink: 0;
    }
    .list-card-logo-placeholder {
        width: 28px;
        height: 28px;
        border-radius: 4px;
        background: var(--light-bg);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        color: var(--text-secondary);
    }
    .list-card-name {
        font-size: 16px;
        font-weight: 600;
        margin: 0;
        color: var(--text-primary);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .list-card-rename-btn {
        background: none;
        border: none;
        cursor: pointer;
        color: var(--text-secondary);
        padding: 2px;
        flex-shrink: 0;
        opacity: 0;
        transition: opacity 0.15s;
    }
    .list-card-title-row:hover .list-card-rename-btn { opacity: 1; }
    .list-card-rename-btn:hover { color: var(--text-primary); }
    .list-card-rename-input {
        font-size: 16px;
        font-weight: 600;
        color: var(--text-primary);
        background: var(--bg-tertiary);
        border: 1px solid var(--border-color);
        border-radius: 4px;
        padding: 2px 6px;
        margin: 0;
        flex: 1;
        min-width: 0;
    }
    .list-card-rename-input:focus { outline: none; border-color: #6366f1; }

    .list-card-datasource {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11px;
        font-weight: 500;
        padding: 3px 8px;
        border-radius: 4px;
        margin-bottom: 8px;
    }
    .list-card-datasource img {
        width: 14px;
        height: 14px;
    }
    .list-card-datasource.ds-co {
        background: #e0f2fe;
        color: #0369a1;
    }
    .list-card-datasource.ds-gm {
        background: #fef3c7;
        color: #b45309;
    }
    .list-card-meta {
        font-size: 12px;
        color: var(--text-secondary);
        margin-bottom: 12px;
        line-height: 1.6;
    }
    .list-card-meta span {
        display: block;
    }

    .list-card-stats {
        display: flex;
        gap: 20px;
        margin-bottom: 8px;
    }

    .list-stat {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .list-stat-value {
        font-size: 20px;
        font-weight: 700;
        color: var(--primary-color);
    }
    .list-stat-label {
        font-size: 11px;
        color: var(--text-secondary);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .list-card-dates {
        font-size: 11px;
        color: var(--text-secondary);
        margin-top: 8px;
    }

    .list-card-actions {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin-top: 14px;
        padding-top: 14px;
        border-top: 1px solid var(--border-color);
        flex-wrap: wrap;
    }

    .btn-sm {
        padding: 6px 12px;
        font-size: 13px;
        border-radius: 6px;
    }

    .list-action-step {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .step-number {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: var(--border-color);
        color: var(--text-secondary);
        font-size: 11px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .list-action-step .btn { flex: 1; text-align: left; }

    .apollo-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 10px;
        font-weight: 600;
        color: var(--text-secondary);
        letter-spacing: 0.5px;
        text-transform: uppercase;
        margin-bottom: 4px;
    }
    .apollo-badge svg { opacity: 0.7; }

    .btn-success {
        background-color: var(--success-color);
        color: white;
    }
    .btn-success:hover {
        background-color: #059669;
    }

    .btn-warning {
        background-color: var(--warning-color);
        color: white;
    }
    .btn-warning:hover {
        background-color: #d97706;
    }

    .btn-danger {
        background-color: var(--danger-color);
        color: white;
    }
    .btn-danger:hover {
        background-color: #dc2626;
    }

    .lists-empty {
        text-align: center;
        padding: 60px 20px;
        color: var(--text-secondary);
    }
    .lists-empty svg {
        width: 48px;
        height: 48px;
        margin-bottom: 16px;
        opacity: 0.4;
    }
    .lists-empty p { margin: 8px 0; }

    .lists-loading {
        text-align: center;
        padding: 60px 20px;
        color: var(--text-secondary);
    }

    /* Modal extras */
    .modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding: 16px 24px;
        border-top: 1px solid var(--border-color);
    }

    .form-group {
        margin-bottom: 16px;
    }
    .form-group label {
        display: block;
        font-size: 13px;
        font-weight: 500;
        color: var(--text-primary);
        margin-bottom: 6px;
    }
    .form-group input,
    .form-group select {
        width: 100%;
        padding: 8px 12px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        font-size: 14px;
        background: var(--card-bg);
        color: var(--text-primary);
        box-sizing: border-box;
    }
    .form-group input:focus,
    .form-group select:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(99,102,241,0.1);
    }

    .confirm-body {
        padding: 24px;
        text-align: center;
    }
    .confirm-body p {
        font-size: 14px;
        color: var(--text-secondary);
        margin: 8px 0 0;
    }
    .confirm-body .confirm-name {
        font-weight: 600;
        color: var(--text-primary);
    }
    .confirm-icon {
        width: 48px;
        height: 48px;
        margin: 0 auto 12px;
        color: var(--danger-color);
    }

    /* Add/Remove modal progress */
    .progress-setup {
        padding: 24px;
    }
    .progress-setup .candidate-info {
        text-align: center;
        margin-bottom: 20px;
    }
    .candidate-number {
        font-size: 48px;
        font-weight: 700;
        color: var(--primary-color);
        display: block;
    }
    .candidate-label {
        font-size: 14px;
        color: var(--text-secondary);
    }

    .progress-running {
        padding: 24px;
    }

    .progress-radar {
        width: 80px;
        height: 80px;
        margin: 0 auto 16px;
        position: relative;
    }
    .progress-radar .radar-ring {
        position: absolute;
        inset: 0;
        border-radius: 50%;
        border: 2px solid var(--success-color);
        animation: radarPulse 2s ease-out infinite;
        opacity: 0;
    }
    .progress-radar .radar-ring:nth-child(2) { animation-delay: 0.5s; }
    .progress-radar .radar-ring:nth-child(3) { animation-delay: 1s; }
    .progress-radar .radar-dot {
        position: absolute;
        top: 50%;
        left: 50%;
        width: 12px;
        height: 12px;
        margin: -6px 0 0 -6px;
        background: var(--success-color);
        border-radius: 50%;
        animation: dotGlow 1.5s ease-in-out infinite;
    }

    .progress-radar.danger .radar-ring { border-color: var(--danger-color); }
    .progress-radar.danger .radar-dot { background: var(--danger-color); }

    @keyframes radarPulse {
        0% { transform: scale(0.5); opacity: 0.8; }
        100% { transform: scale(1.4); opacity: 0; }
    }
    @keyframes dotGlow {
        0%, 100% { box-shadow: 0 0 4px rgba(16,185,129,0.4); }
        50% { box-shadow: 0 0 16px rgba(16,185,129,0.8); }
    }

    .progress-pct {
        text-align: center;
        font-size: 36px;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 4px;
    }
    .progress-label {
        text-align: center;
        font-size: 13px;
        color: var(--text-secondary);
        margin-bottom: 16px;
    }
    .progress-rate {
        text-align: center;
        font-size: 12px;
        color: var(--text-secondary);
        margin-bottom: 16px;
    }

    .progress-map {
        height: 200px;
        border-radius: 8px;
        overflow: hidden;
        margin-bottom: 12px;
        background: #f0f0f0;
    }

    .progress-log {
        max-height: 180px;
        overflow-y: auto;
        background: #1e293b;
        border-radius: 8px;
        padding: 10px 14px;
        font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
        font-size: 11px;
        line-height: 1.6;
        margin-bottom: 16px;
    }
    .log-entry { white-space: nowrap; }
    .log-success { color: #34d399; }
    .log-failed { color: #f87171; }
    .log-info { color: #94a3b8; }
    .log-warn { color: #fbbf24; }
    .log-error { color: #f87171; }
    .log-entry span[style*="color:#7c3aed"] { color: #c4b5fd !important; }
    .log-entry span[style*="color:#0891b2"] { color: #67e8f9 !important; }
    .log-entry span[style*="color:#f59e0b"] { color: #fbbf24 !important; }
    .log-entry span[style*="color:#ef4444"] { color: #fca5a5 !important; }
    .log-entry span[style*="color:#22c55e"] { color: #6ee7b7 !important; }

    .progress-actions {
        text-align: center;
    }

    /* Apollo Sync modal */
    .btn-apollo {
        background-color: #ec4899;
        color: white;
    }
    .btn-apollo:hover:not(:disabled) {
        background-color: #db2777;
    }
    .btn-apollo:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    @keyframes apoFlashField {
        0%, 100% { box-shadow: none; border-color: var(--border-color, #e2e8f0); }
        25%, 75% { box-shadow: 0 0 0 3px rgba(236, 72, 153, 0.3); border-color: #ec4899; }
    }
    .apo-flash-field {
        animation: apoFlashField 0.5s ease 3;
    }

    /* People Sync styles */
    .aps-biz-card {
        display: flex;
        align-items: flex-start;
        gap: 16px;
        padding: 16px;
        background: var(--light-bg, #f8fafc);
        border-radius: 10px;
        border: 1px solid var(--border-color, #e2e8f0);
        margin-bottom: 16px;
        transition: opacity 0.3s ease;
    }
    .aps-biz-card.aps-fade-out {
        opacity: 0;
    }
    .aps-biz-card .aps-logo {
        width: 48px;
        height: 48px;
        border-radius: 8px;
        object-fit: contain;
        background: white;
        border: 1px solid var(--border-color, #e2e8f0);
        flex-shrink: 0;
    }
    .aps-biz-card .aps-logo-placeholder {
        width: 48px;
        height: 48px;
        border-radius: 8px;
        background: var(--border-color, #e2e8f0);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .aps-biz-card .aps-biz-info {
        flex: 1;
        min-width: 0;
    }
    .aps-biz-card .aps-biz-name {
        font-size: 15px;
        font-weight: 600;
        color: var(--text-primary);
        margin: 0 0 2px;
    }
    .aps-biz-card .aps-biz-meta {
        font-size: 12px;
        color: var(--text-secondary);
        margin: 0;
    }
    .aps-biz-card .aps-people-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 8px;
        padding: 3px 10px;
        background: #8b5cf6;
        color: white;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
    }

    .apo-radar {
        position: relative;
        width: 120px;
        height: 120px;
        margin: 0 auto 16px;
    }
    .apo-radar .ring {
        position: absolute;
        top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        border-radius: 50%;
        border: 2px solid #ec4899;
        opacity: 0;
        animation: apoRadarPulse 2s ease-out infinite;
    }
    .apo-radar .ring:nth-child(1) { width: 40px; height: 40px; animation-delay: 0s; }
    .apo-radar .ring:nth-child(2) { width: 70px; height: 70px; animation-delay: 0.5s; }
    .apo-radar .ring:nth-child(3) { width: 100px; height: 100px; animation-delay: 1s; }
    .apo-radar .center-dot {
        position: absolute;
        top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        width: 12px; height: 12px;
        background: #ec4899;
        border-radius: 50%;
        box-shadow: 0 0 12px rgba(236, 72, 153, 0.6);
        animation: apoDotGlow 1.5s ease-in-out infinite alternate;
    }
    @keyframes apoRadarPulse {
        0%   { opacity: 0.8; transform: translate(-50%, -50%) scale(0.5); }
        100% { opacity: 0;   transform: translate(-50%, -50%) scale(1.4); }
    }
    @keyframes apoDotGlow {
        0%   { box-shadow: 0 0 8px rgba(236, 72, 153, 0.4); }
        100% { box-shadow: 0 0 20px rgba(236, 72, 153, 0.8); }
    }

    .apo-log {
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
    .apo-log .log-entry {
        padding: 2px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }
    .apo-log .log-success { color: #34d399; }
    .apo-log .log-failed  { color: #f87171; }
    .apo-log .log-info    { color: #60a5fa; }
    .apo-log .log-warning { color: #fbbf24; }

    /* Apollo Businesses modal */
    .apollo-biz-list {
        max-height: 400px;
        overflow-y: auto;
    }
    .apollo-biz-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 16px;
        border-bottom: 1px solid var(--border-color);
        cursor: pointer;
        transition: background 0.15s;
    }
    .apollo-biz-item:hover {
        background: var(--light-bg, #f8fafc);
    }
    .apollo-biz-item:last-child {
        border-bottom: none;
    }
    .apollo-biz-name {
        font-weight: 500;
        font-size: 14px;
        color: var(--text-primary);
    }
    .apollo-biz-addr {
        font-size: 12px;
        color: var(--text-secondary);
        margin-top: 2px;
    }
    .apollo-biz-icon {
        flex-shrink: 0;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #fce7f3;
        color: #ec4899;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .apollo-detail-grid {
        display: grid;
        grid-template-columns: 140px 1fr;
        gap: 8px 16px;
        font-size: 13px;
    }
    .apollo-detail-label {
        font-weight: 600;
        color: var(--text-secondary);
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: 0.5px;
        padding-top: 2px;
    }
    .apollo-detail-value {
        color: var(--text-primary);
        word-break: break-word;
    }
    .apollo-detail-value a {
        color: var(--primary-color);
        text-decoration: none;
    }
    .apollo-detail-value a:hover {
        text-decoration: underline;
    }
    .apollo-synced-link:hover {
        text-decoration: underline;
    }
    .no-people-link:hover {
        text-decoration: underline;
    }

    /* Filter bar (shared pattern from directory-contacts) */
    .filter-bar {
        display: flex; align-items: center; gap: 6px; flex: 1; min-width: 300px;
        padding: 4px 8px; border: 1px solid var(--border-color); border-radius: 6px;
        background: var(--card-bg); flex-wrap: wrap; cursor: text; position: relative;
        transition: border-color 0.15s;
    }
    .filter-bar:focus-within { border-color: var(--primary-color); }
    .filter-chips { display: flex; gap: 4px; flex-wrap: wrap; }
    .filter-chip {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 3px 8px; background: #e0e7ff; border-radius: 4px;
        font-size: 12px; white-space: nowrap; max-width: 360px;
    }
    .filter-chip-field { font-weight: 600; color: #4338ca; }
    .filter-chip-values { color: var(--text-primary); overflow: hidden; text-overflow: ellipsis; }
    .filter-chip-remove {
        cursor: pointer; color: var(--text-secondary); font-size: 14px;
        line-height: 1; margin-left: 2px; transition: color 0.15s;
    }
    .filter-chip-remove:hover { color: #e74c3c; }
    .filter-input {
        flex: 1; min-width: 140px; border: none; outline: none;
        font-size: 14px; background: transparent; color: var(--text-primary); padding: 4px 0;
    }
    .filter-input::placeholder { color: var(--text-secondary); }
    .filter-dropdown {
        display: none; position: absolute; top: calc(100% + 4px); left: 0; right: 0;
        background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 8px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.12); z-index: 700; max-height: 300px;
        overflow-y: auto; padding: 4px 0;
    }
    .filter-dropdown.open { display: block; }
    .filter-dd-section-label {
        font-size: 10px; font-weight: 600; text-transform: uppercase;
        letter-spacing: 0.5px; color: var(--text-secondary); padding: 8px 12px 4px;
    }
    .filter-dd-item {
        padding: 7px 12px; font-size: 13px; cursor: pointer;
        display: flex; align-items: center; gap: 8px;
        transition: background 0.1s; color: var(--text-primary);
    }
    .filter-dd-item:hover, .filter-dd-item.active { background: rgba(99,102,241,0.06); }
    .filter-dd-item svg { width: 16px; height: 16px; flex-shrink: 0; color: var(--text-secondary); }
    .filter-dd-item-desc { font-size: 11px; color: var(--text-secondary); margin-left: auto; }
    .filter-dd-divider { height: 1px; background: var(--border-color); margin: 4px 0; }
    .filter-dd-hint { font-size: 11px; color: var(--text-secondary); padding: 6px 12px; font-style: italic; }

    /* Geo hover tooltip for address cells */
    .geo-tooltip {
        position: fixed;
        width: 280px;
        height: 200px;
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.18);
        z-index: 9000;
        overflow: hidden;
        pointer-events: none;
    }
    .geo-tooltip-map { width: 100%; height: 100%; }

    /* HTML viewer syntax highlighting */
    .wedl-code-wrap {
        font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
        font-size: 12px;
        line-height: 1.6;
        counter-reset: line;
        background: #1e1e2e;
        color: #cdd6f4;
        padding: 0;
        margin: 0;
    }
    .wedl-code-line {
        display: flex;
        min-height: 19px;
    }
    .wedl-code-line:hover {
        background: rgba(255,255,255,0.04);
    }
    .wedl-line-num {
        flex: 0 0 48px;
        text-align: right;
        padding: 0 10px 0 0;
        color: #585b70;
        user-select: none;
        border-right: 1px solid #313244;
        margin-right: 10px;
    }
    .wedl-line-content {
        flex: 1;
        white-space: pre-wrap;
        word-break: break-all;
        padding-right: 12px;
    }
    /* Syntax colors */
    .hl-tag { color: #89b4fa; }
    .hl-attr { color: #f9e2af; }
    .hl-val { color: #a6e3a1; }
    .hl-comment { color: #585b70; font-style: italic; }
    .hl-entity { color: #f38ba8; }
    .hl-doctype { color: #cba6f7; }

    .wedl-view-btn {
        color: var(--primary-color);
        cursor: pointer;
        text-decoration: none;
        font-size: 12px;
    }
    .wedl-view-btn:hover { text-decoration: underline; }

    .npw-address-link {
        color: var(--primary-color);
        cursor: default;
        text-decoration: none;
    }
    .npw-address-link:hover { text-decoration: underline; }

    .npw-status-icon { font-size: 14px; }
    .npw-status-yes { color: #22c55e; }
    .npw-status-no { color: #d1d5db; }

</style>

<div class="card">
    <div class="lists-header">
        <div>
            <h1 class="card-header" style="margin-bottom:4px">Business Directory Lists</h1>
            <p class="card-subtitle">Manage geocoded business lists for directory publishing</p>
        </div>
        <button class="btn btn-primary" onclick="openCreateModal()">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            New List
        </button>
    </div>
</div>

<div id="lists-container">
    <div class="lists-loading">Loading lists...</div>
</div>

<!-- Create Modal -->
<div class="modal-overlay" id="create-modal">
    <div class="modal-panel" style="max-width:480px">
        <div class="modal-header">
            <h2>Create New List</h2>
            <button class="modal-close" onclick="closeCreateModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div class="modal-body" style="padding:24px">
            <div class="form-group">
                <label for="create-name">List Name</label>
                <input type="text" id="create-name" placeholder="e.g. Auckland CBD Restaurants">
            </div>
            <div class="form-group">
                <label for="create-directory">Business Directory</label>
                <select id="create-directory">
                    <option value="">Loading...</option>
                </select>
            </div>
            <div class="form-group">
                <label for="create-map">Map Region</label>
                <select id="create-map">
                    <option value="">Loading...</option>
                </select>
            </div>
            <div class="form-group">
                <label for="create-datasource">Data Source</label>
                <select id="create-datasource">
                    <option value="Companies Office">Companies Office</option>
                    <option value="Google Maps">Google Maps</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeCreateModal()">Cancel</button>
            <button class="btn btn-primary" id="create-submit-btn" onclick="submitCreate()">Create List</button>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal-overlay" id="delete-modal">
    <div class="modal-panel" style="max-width:420px">
        <div class="modal-header">
            <h2>Delete List</h2>
            <button class="modal-close" onclick="closeDeleteModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div class="confirm-body">
            <svg class="confirm-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <p>Are you sure you want to delete</p>
            <p class="confirm-name" id="delete-list-name"></p>
            <p>This will remove all businesses from this list.</p>
            <input type="hidden" id="delete-id">
        </div>
        <div class="modal-footer" style="justify-content:center">
            <button class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
            <button class="btn btn-danger" id="delete-confirm-btn" onclick="confirmDelete()">Delete</button>
        </div>
    </div>
</div>

<!-- Add Businesses Modal -->
<div class="modal-overlay" id="add-modal">
    <div class="modal-panel" style="max-width:640px">
        <div class="modal-header">
            <h2 id="add-modal-title">Add Businesses</h2>
            <button class="modal-close" onclick="closeAddModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div class="modal-body">
            <!-- Setup Phase -->
            <div id="add-setup" class="progress-setup">
                <div class="candidate-info">
                    <span class="candidate-number" id="add-candidate-count">...</span>
                    <span class="candidate-label">businesses in map boundary not yet in this list</span>
                </div>
                <div style="text-align:center">
                    <button class="btn btn-success" id="add-start-btn" onclick="startAdding()">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                        </svg>
                        Start Adding
                    </button>
                </div>
            </div>
            <!-- Running Phase -->
            <div id="add-running" class="progress-running" style="display:none">
                <div class="progress-radar">
                    <div class="radar-ring"></div>
                    <div class="radar-ring"></div>
                    <div class="radar-ring"></div>
                    <div class="radar-dot"></div>
                </div>
                <div class="progress-pct" id="add-pct">0.0%</div>
                <div class="progress-label" id="add-label">Starting...</div>
                <div class="progress-rate" id="add-rate">0.0 inserts/sec</div>
                <div class="progress-map" id="add-map-container"></div>
                <div class="progress-log" id="add-log"></div>
                <div class="progress-actions">
                    <button class="btn btn-danger btn-sm" id="add-stop-btn" onclick="stopAdding()">Stop</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Remove Out-of-Boundary Modal -->
<div class="modal-overlay" id="remove-modal">
    <div class="modal-panel" style="max-width:580px">
        <div class="modal-header">
            <h2 id="remove-modal-title">Check Boundaries</h2>
            <button class="modal-close" onclick="closeRemoveModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div class="modal-body">
            <!-- Setup Phase -->
            <div id="remove-setup" class="progress-setup">
                <div class="candidate-info">
                    <span class="candidate-number" id="remove-oob-count" style="color:var(--danger-color)">...</span>
                    <span class="candidate-label">businesses in list are outside the map boundary</span>
                </div>
                <div id="remove-none-msg" style="display:none;text-align:center;color:var(--success-color);font-weight:500;margin-top:12px">
                    All businesses are within boundary. No action needed.
                </div>
                <div id="remove-start-wrap" style="text-align:center">
                    <button class="btn btn-danger" id="remove-start-btn" onclick="startRemoving()">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Remove Out-of-Boundary
                    </button>
                </div>
            </div>
            <!-- Running Phase -->
            <div id="remove-running" class="progress-running" style="display:none">
                <div class="progress-radar danger">
                    <div class="radar-ring"></div>
                    <div class="radar-ring"></div>
                    <div class="radar-ring"></div>
                    <div class="radar-dot"></div>
                </div>
                <div class="progress-pct" id="remove-pct">0.0%</div>
                <div class="progress-label" id="remove-label">Starting...</div>
                <div class="progress-rate" id="remove-rate">0.0 removals/sec</div>
                <div class="progress-log" id="remove-log"></div>
                <div class="progress-actions">
                    <button class="btn btn-danger btn-sm" id="remove-stop-btn" onclick="stopRemoving()">Stop</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Apollo Sync Modal -->
<div class="modal-overlay" id="apollo-sync-modal">
    <div class="modal-panel" style="max-width:640px">
        <div class="modal-header">
            <h2 id="apo-modal-title">Apollo.io Sync</h2>
            <button class="modal-close" onclick="closeApolloSyncModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div class="modal-body">
            <!-- Setup Phase -->
            <div id="apo-setup" class="progress-setup">
                <div class="form-group" style="margin-bottom:16px">
                    <label for="apo-list-select">Apollo List</label>
                    <select id="apo-list-select" onchange="apoListChanged()">
                        <option value="">Loading lists...</option>
                    </select>
                    <div id="apo-new-list-wrap" style="display:none;margin-top:8px">
                        <input type="text" id="apo-new-list-name" placeholder="Enter new list name">
                    </div>
                </div>
                <div id="apo-audit-section" style="display:none;margin-bottom:16px;padding:16px;background:#fdf2f8;border-radius:10px;border:1px solid #fbcfe8">
                    <div id="apo-audit-content" style="text-align:center">
                        <p style="color:var(--text-secondary);font-size:13px;margin:0">Checking list membership...</p>
                    </div>
                    <div id="apo-audit-log" class="apo-log" style="display:none;margin-top:12px"></div>
                </div>
                <div id="apo-status-content" style="margin-bottom:20px;padding:16px;background:var(--light-bg,#f8fafc);border-radius:10px;border:1px solid var(--border-color,#e2e8f0)">
                    <p style="color:var(--text-secondary);font-size:13px;text-align:center;margin:0">Loading sync status...</p>
                </div>
                <div id="apo-setup-actions" style="text-align:center;display:none">
                    <div style="display:flex;justify-content:center;gap:10px">
                        <button class="btn btn-apollo" id="apo-start-btn" onclick="startApolloSync()">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                            Start Sync
                        </button>
                        <button class="btn btn-secondary btn-sm" id="apo-audit-btn" onclick="apoStartAudit()">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" /></svg>
                            Audit List
                        </button>
                    </div>
                </div>
            </div>
            <!-- Running Phase -->
            <div id="apo-running" class="progress-running" style="display:none">
                <div class="apo-radar">
                    <div class="ring"></div>
                    <div class="ring"></div>
                    <div class="ring"></div>
                    <div class="center-dot"></div>
                </div>
                <div style="text-align:center;margin-bottom:16px">
                    <div id="apo-running-pct" style="font-size:48px;font-weight:800;color:#ec4899;line-height:1;font-variant-numeric:tabular-nums">0.0%</div>
                    <div id="apo-running-label" style="font-size:13px;color:var(--text-secondary);margin-top:4px">Starting sync...</div>
                </div>
                <div id="apo-log" class="apo-log"></div>
                <div style="text-align:center;margin-top:16px">
                    <button class="btn btn-danger btn-sm" id="apo-stop-btn" onclick="stopApolloSync()">Stop</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Apollo Businesses Modal -->
<div class="modal-overlay" id="apollo-biz-modal">
    <div class="modal-panel" style="max-width:920px">
        <div class="modal-header">
            <h2 id="apollo-biz-title">Apollo Businesses</h2>
            <button class="modal-close" onclick="closeApolloBizModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div class="modal-body" style="padding:0">
            <!-- List view -->
            <div id="apollo-biz-list-view">
                <div id="apollo-biz-content" style="text-align:center;color:var(--text-secondary)">Loading...</div>
            </div>
            <!-- Detail view -->
            <div id="apollo-biz-detail-view" style="display:none">
                <div style="padding:12px 16px;border-bottom:1px solid var(--border-color)">
                    <button class="btn btn-secondary btn-sm" onclick="apolloBizBackToList()">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
                        Back to list
                    </button>
                </div>
                <div id="apollo-biz-detail-content" style="padding:20px 24px;max-height:70vh;overflow-y:auto">Loading...</div>
            </div>
        </div>
    </div>
</div>

<!-- No People Modal -->
<div class="modal-overlay" id="no-people-modal">
    <div class="modal-panel" style="max-width:960px">
        <div class="modal-header">
            <h2 id="no-people-title">Businesses With No People</h2>
            <button class="modal-close" onclick="closeNoPeopleModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div class="modal-body" style="padding:0">
            <div style="padding:12px 16px;border-bottom:1px solid var(--border-color)">
                <div class="filter-bar" id="np-filter-bar" style="margin:0;min-width:0">
                    <div class="filter-chips" id="np-filter-chips"></div>
                    <input type="text" class="filter-input" id="np-filter-input"
                           placeholder="Search/filter..." autocomplete="off">
                    <div class="filter-dropdown" id="np-filter-dropdown"></div>
                </div>
            </div>
            <div id="no-people-content" style="text-align:center;color:var(--text-secondary)">Loading...</div>
            <div id="no-people-pagination" style="display:none;padding:12px 16px;border-top:1px solid var(--border-color)">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
                    <div style="display:flex;align-items:center;gap:12px">
                        <span id="np-page-info" style="font-size:13px;color:var(--text-secondary)"></span>
                        <select id="np-per-page" title="Rows per page" style="padding:4px 8px;border:1px solid var(--border-color);border-radius:4px;font-size:13px;background:var(--card-bg);color:var(--text-primary);cursor:pointer">
                            <option value="25">25 / page</option>
                            <option value="50" selected>50 / page</option>
                            <option value="100">100 / page</option>
                            <option value="200">200 / page</option>
                        </select>
                    </div>
                    <div style="display:flex;gap:6px;align-items:center">
                        <button class="btn btn-secondary btn-sm" id="np-btn-first" disabled>First</button>
                        <button class="btn btn-secondary btn-sm" id="np-btn-prev" disabled>Previous</button>
                        <span style="font-size:13px;color:var(--text-secondary)">Page <input type="number" id="np-page-input" value="1" min="1" style="width:48px;padding:3px 6px;border:1px solid var(--border-color);border-radius:4px;font-size:13px;text-align:center;background:var(--card-bg);color:var(--text-primary);-moz-appearance:textfield"> / <span id="np-page-total">1</span></span>
                        <button class="btn btn-secondary btn-sm" id="np-btn-next" disabled>Next</button>
                        <button class="btn btn-secondary btn-sm" id="np-btn-last" disabled>Last</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- No People With Website Modal -->
<div class="modal-overlay" id="npw-modal">
    <div class="modal-panel" style="max-width:1060px">
        <div class="modal-header">
            <h2 id="npw-title">No People — With Website</h2>
            <button class="modal-close" onclick="closeNpwModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div class="modal-body" style="padding:0">
            <div style="padding:12px 16px;border-bottom:1px solid var(--border-color)">
                <input type="text" id="npw-search" class="filter-input" placeholder="Search business name or address..." autocomplete="off" style="width:100%">
            </div>
            <div id="npw-content" style="text-align:center;color:var(--text-secondary);padding:24px">Loading...</div>
            <div id="npw-pagination" style="display:none;padding:12px 16px;border-top:1px solid var(--border-color)">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
                    <div style="display:flex;align-items:center;gap:12px">
                        <span id="npw-page-info" style="font-size:13px;color:var(--text-secondary)"></span>
                        <select id="npw-per-page" title="Rows per page" style="padding:4px 8px;border:1px solid var(--border-color);border-radius:4px;font-size:13px;background:var(--card-bg);color:var(--text-primary);cursor:pointer">
                            <option value="50">50 / page</option>
                            <option value="100" selected>100 / page</option>
                            <option value="200">200 / page</option>
                            <option value="500">500 / page</option>
                        </select>
                    </div>
                    <div style="display:flex;gap:6px;align-items:center">
                        <button class="btn btn-secondary btn-sm" id="npw-btn-first" disabled>First</button>
                        <button class="btn btn-secondary btn-sm" id="npw-btn-prev" disabled>Previous</button>
                        <span style="font-size:13px;color:var(--text-secondary)">Page <input type="number" id="npw-page-input" value="1" min="1" style="width:48px;padding:3px 6px;border:1px solid var(--border-color);border-radius:4px;font-size:13px;text-align:center;background:var(--card-bg);color:var(--text-primary);-moz-appearance:textfield"> / <span id="npw-page-total">1</span></span>
                        <button class="btn btn-secondary btn-sm" id="npw-btn-next" disabled>Next</button>
                        <button class="btn btn-secondary btn-sm" id="npw-btn-last" disabled>Last</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="geo-tooltip" id="npw-geo-tooltip" style="display:none">
    <div id="npw-geo-tooltip-map" class="geo-tooltip-map"></div>
</div>

<!-- Downloaded Websites Modal -->
<div class="modal-overlay" id="wedl-modal">
    <div class="modal-panel" style="max-width:1060px">
        <div class="modal-header">
            <button class="btn btn-secondary btn-sm" id="wedl-back-btn" onclick="wedlBackToList()" style="display:none;margin-right:8px">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                Back
            </button>
            <h2 id="wedl-title" style="flex:1">Downloaded Websites</h2>
            <button class="modal-close" onclick="closeWedlModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div class="modal-body" style="padding:0">
            <!-- List View -->
            <div id="wedl-list-view">
                <div style="padding:12px 16px;border-bottom:1px solid var(--border-color)">
                    <input type="text" id="wedl-search" class="filter-input" placeholder="Search business name or address..." autocomplete="off" style="width:100%">
                </div>
                <div id="wedl-content" style="text-align:center;color:var(--text-secondary);padding:24px">Loading...</div>
                <div id="wedl-pagination" style="display:none;padding:12px 16px;border-top:1px solid var(--border-color)">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
                        <div style="display:flex;align-items:center;gap:12px">
                            <span id="wedl-page-info" style="font-size:13px;color:var(--text-secondary)"></span>
                            <select id="wedl-per-page" title="Rows per page" style="padding:4px 8px;border:1px solid var(--border-color);border-radius:4px;font-size:13px;background:var(--card-bg);color:var(--text-primary);cursor:pointer">
                                <option value="50">50 / page</option>
                                <option value="100" selected>100 / page</option>
                                <option value="200">200 / page</option>
                                <option value="500">500 / page</option>
                            </select>
                        </div>
                        <div style="display:flex;gap:6px;align-items:center">
                            <button class="btn btn-secondary btn-sm" id="wedl-btn-first" disabled>First</button>
                            <button class="btn btn-secondary btn-sm" id="wedl-btn-prev" disabled>Previous</button>
                            <span style="font-size:13px;color:var(--text-secondary)">Page <input type="number" id="wedl-page-input" value="1" min="1" style="width:48px;padding:3px 6px;border:1px solid var(--border-color);border-radius:4px;font-size:13px;text-align:center;background:var(--card-bg);color:var(--text-primary);-moz-appearance:textfield"> / <span id="wedl-page-total">1</span></span>
                            <button class="btn btn-secondary btn-sm" id="wedl-btn-next" disabled>Next</button>
                            <button class="btn btn-secondary btn-sm" id="wedl-btn-last" disabled>Last</button>
                        </div>
                    </div>
                </div>
            </div>
            <!-- HTML View -->
            <div id="wedl-html-view" style="display:none">
                <div id="wedl-html-content" style="max-height:520px;overflow:auto;padding:0"></div>
            </div>
        </div>
    </div>
</div>

<!-- Extract Contacts Modal -->
<div class="modal-overlay" id="ec-modal">
    <div class="modal-panel" style="max-width:960px">
        <div class="modal-header">
            <h2 id="ec-modal-title">Extract Contacts</h2>
            <button class="modal-close" onclick="closeExtractContactsModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div class="modal-body">
            <!-- Setup Phase -->
            <div id="ec-setup" class="progress-setup">
                <div class="candidate-info">
                    <span class="candidate-number" id="ec-candidate-count" style="color:#0891b2">...</span>
                    <span class="candidate-label">businesses with downloaded websites pending contact extraction</span>
                </div>
                <div id="ec-llm-info" style="margin:12px 0;padding:10px 14px;background:var(--light-bg,#f8fafc);border-radius:8px;border:1px solid var(--border-color);font-size:12px;display:none">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
                        <span id="ec-llm-status-dot" style="width:8px;height:8px;border-radius:50%;background:#94a3b8;display:inline-block"></span>
                        <strong style="font-size:13px">LLM Provider</strong>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:12px;color:var(--text-secondary)">
                        <span>Model: <strong id="ec-llm-model" style="color:var(--text-primary)">...</strong></span>
                        <span>Rate Limit: <strong id="ec-llm-rate-limit" style="color:var(--text-primary)">...</strong></span>
                        <span>Threads: <strong style="color:var(--text-primary)">5</strong></span>
                    </div>
                </div>
                <div id="ec-none-msg" style="display:none;text-align:center;color:var(--success-color);font-weight:500;margin-top:12px">
                    All businesses have been processed. No action needed.
                </div>
                <div id="ec-start-wrap" style="text-align:center">
                    <button class="btn" id="ec-start-btn" onclick="startExtractContacts()" style="background-color:#0891b2;color:#fff;border-color:#0891b2">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                        </svg>
                        Start Extraction
                    </button>
                </div>
            </div>
            <!-- Running Phase -->
            <div id="ec-running" style="display:none">
                <div style="display:flex;gap:16px;min-height:340px">
                    <!-- Left: map + business info -->
                    <div style="flex:0 0 280px;display:flex;flex-direction:column;gap:8px">
                        <div id="ec-map" style="width:280px;height:200px;border-radius:8px;overflow:hidden;border:1px solid var(--border-color);background:var(--light-bg,#f8fafc)"></div>
                        <div id="ec-biz-info" style="font-size:12px;line-height:1.5">
                            <div id="ec-biz-logo" style="text-align:center;margin-bottom:6px"></div>
                            <div id="ec-biz-name" style="font-weight:600;font-size:13px;margin-bottom:4px"></div>
                            <div id="ec-biz-summary" style="color:var(--text-secondary);max-height:80px;overflow-y:auto;margin-bottom:6px"></div>
                            <div id="ec-biz-contacts" style="font-size:12px"></div>
                        </div>
                    </div>
                    <!-- Right: progress + log -->
                    <div style="flex:1;display:flex;flex-direction:column;min-width:0">
                        <div style="text-align:center;margin-bottom:8px">
                            <div class="progress-pct" id="ec-pct" style="font-size:28px">0.0%</div>
                            <div class="progress-label" id="ec-label" style="font-size:13px;color:var(--text-secondary)">Starting...</div>
                            <div class="progress-rate" id="ec-rate" style="font-size:12px;color:var(--text-secondary)">0.0 extractions/sec</div>
                        </div>
                        <div id="ec-timing-bar" style="display:flex;gap:12px;justify-content:center;margin:4px 0 6px;font-size:11px;color:var(--text-secondary)">
                            <span>Avg: <strong id="ec-timing-avg" style="color:var(--text-primary)">-</strong></span>
                            <span>Min: <strong id="ec-timing-min" style="color:#22c55e">-</strong></span>
                            <span>Max: <strong id="ec-timing-max" style="color:#ef4444">-</strong></span>
                            <span>Last: <strong id="ec-timing-last" style="color:var(--text-primary)">-</strong></span>
                            <span>Elapsed: <strong id="ec-timing-elapsed" style="color:var(--text-primary)">0:00</strong></span>
                        </div>
                        <div id="ec-llm-running-info" style="text-align:center;font-size:11px;color:var(--text-secondary);margin-bottom:6px">
                            <span id="ec-llm-model-running"></span>
                        </div>
                        <div style="display:flex;gap:16px;justify-content:center;margin:8px 0;font-size:13px">
                            <span>Extracted: <strong id="ec-stat-extracted" style="color:#22c55e">0</strong></span>
                            <span>Emails: <strong id="ec-stat-emails" style="color:#0891b2">0</strong></span>
                            <span>Phones: <strong id="ec-stat-phones" style="color:#8b5cf6">0</strong></span>
                            <span>Skipped: <strong id="ec-stat-skipped" style="color:#f59e0b">0</strong></span>
                        </div>
                        <div class="progress-log" id="ec-log" style="flex:1;min-height:180px"></div>
                        <div class="progress-actions" style="margin-top:8px">
                            <button class="btn btn-danger btn-sm" id="ec-stop-btn" onclick="stopExtractContacts()">Stop</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Advanced Email Finder Modal -->
<div class="modal-overlay" id="aef-modal">
    <div class="modal-panel" style="max-width:1060px">
        <div class="modal-header">
            <h2 id="aef-modal-title">Advanced Email Finder</h2>
            <button class="modal-close" onclick="closeAdvancedEmailModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div class="modal-body">
            <!-- Setup Phase -->
            <div id="aef-setup" class="progress-setup">
                <div class="candidate-info">
                    <span class="candidate-number" id="aef-candidate-count" style="color:#7c3aed">...</span>
                    <span class="candidate-label">businesses with no emails found — ready for advanced scan</span>
                </div>
                <div id="aef-none-msg" style="display:none;text-align:center;color:var(--success-color);font-weight:500;margin-top:12px">
                    All businesses have been processed. No action needed.
                </div>
                <div id="aef-start-wrap" style="text-align:center">
                    <button class="btn" id="aef-start-btn" onclick="startAdvancedEmail()" style="background-color:#7c3aed;color:#fff;border-color:#7c3aed">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                        </svg>
                        Start Advanced Scan
                    </button>
                </div>
            </div>
            <!-- Running Phase -->
            <div id="aef-running" style="display:none">
                <div style="display:flex;gap:16px;min-height:400px">
                    <!-- Left: browser preview -->
                    <div style="flex:0 0 340px;display:flex;flex-direction:column;gap:8px">
                        <div id="aef-preview" style="width:340px;height:220px;border-radius:8px;overflow:hidden;border:1px solid var(--border-color);background:#1e1e2e;display:flex;align-items:center;justify-content:center">
                            <span style="color:#585b70;font-size:12px">Waiting for browser render...</span>
                        </div>
                        <div id="aef-step-indicator" style="font-size:12px;color:var(--text-secondary);text-align:center"></div>
                        <div id="aef-biz-info" style="font-size:12px;line-height:1.5">
                            <div id="aef-biz-name" style="font-weight:600;font-size:13px;margin-bottom:2px"></div>
                            <div id="aef-biz-url" style="color:var(--primary-color);font-size:11px;word-break:break-all;margin-bottom:6px"></div>
                            <div id="aef-biz-emails" style="font-size:12px"></div>
                        </div>
                    </div>
                    <!-- Right: progress + log -->
                    <div style="flex:1;display:flex;flex-direction:column;min-width:0">
                        <div style="text-align:center;margin-bottom:8px">
                            <div class="progress-pct" id="aef-pct" style="font-size:28px">0.0%</div>
                            <div class="progress-label" id="aef-label" style="font-size:13px;color:var(--text-secondary)">Starting...</div>
                            <div class="progress-rate" id="aef-rate" style="font-size:12px;color:var(--text-secondary)">0.0/sec</div>
                        </div>
                        <div style="display:flex;gap:12px;justify-content:center;margin:4px 0;font-size:11px;color:var(--text-secondary)">
                            <span>Avg: <strong id="aef-timing-avg" style="color:var(--text-primary)">-</strong></span>
                            <span>Elapsed: <strong id="aef-timing-elapsed" style="color:var(--text-primary)">0:00</strong></span>
                        </div>
                        <div style="display:flex;gap:16px;justify-content:center;margin:8px 0;font-size:13px">
                            <span>Scanned: <strong id="aef-stat-scanned" style="color:#7c3aed">0</strong></span>
                            <span>Emails found: <strong id="aef-stat-emails" style="color:#22c55e">0</strong></span>
                            <span>No result: <strong id="aef-stat-none" style="color:#f59e0b">0</strong></span>
                        </div>
                        <div class="progress-log" id="aef-log" style="flex:1;min-height:200px"></div>
                        <div class="progress-actions" style="margin-top:8px">
                            <button class="btn btn-danger btn-sm" id="aef-stop-btn" onclick="stopAdvancedEmail()">Stop</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Apollo People Sync Modal -->
<div class="modal-overlay" id="apollo-people-sync-modal">
    <div class="modal-panel" style="max-width:740px">
        <div class="modal-header">
            <h2 id="aps-modal-title">Apollo.io People Sync</h2>
            <button class="modal-close" onclick="closeApolloPeopleSyncModal()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <!-- Tabs -->
        <div style="display:flex;border-bottom:2px solid var(--border-color);padding:0 24px">
            <button class="btn" id="aps-tab-sync" onclick="apsSwitchTab('sync')" style="border:none;border-bottom:2px solid #8b5cf6;margin-bottom:-2px;border-radius:0;font-weight:600;font-size:13px;color:#8b5cf6;padding:10px 16px;background:transparent;cursor:pointer">Bulk Sync</button>
            <button class="btn" id="aps-tab-resync" onclick="apsSwitchTab('resync')" style="border:none;border-bottom:2px solid transparent;margin-bottom:-2px;border-radius:0;font-weight:600;font-size:13px;color:var(--text-secondary);padding:10px 16px;background:transparent;cursor:pointer">Re-sync Business</button>
        </div>
        <div class="modal-body">
            <!-- ===== BULK SYNC TAB ===== -->
            <div id="aps-tab-sync-content">
                <!-- Setup Phase -->
                <div id="aps-setup">
                    <div class="form-group" style="margin-bottom:16px">
                        <label style="font-weight:600;margin-bottom:8px;display:block">Location Filter</label>
                        <p style="font-size:12px;color:var(--text-secondary);margin:0 0 8px">Only sync people matching these locations</p>
                        <div style="display:flex;gap:8px">
                            <input type="text" id="aps-city" placeholder="City" value="Auckland" style="flex:1">
                            <input type="text" id="aps-country" placeholder="Country" value="New Zealand" style="flex:1">
                        </div>
                    </div>
                    <div id="aps-status-content" style="margin-bottom:20px;padding:16px;background:var(--light-bg,#f8fafc);border-radius:10px;border:1px solid var(--border-color,#e2e8f0)">
                        <p style="color:var(--text-secondary);font-size:13px;text-align:center;margin:0">Loading people sync status...</p>
                    </div>
                    <div id="aps-setup-actions" style="text-align:center;display:none">
                        <button class="btn btn-apollo" id="aps-start-btn" onclick="startApolloPeopleSync()" style="background-color:#8b5cf6">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            Start People Sync
                        </button>
                    </div>
                </div>
                <!-- Running Phase -->
                <div id="aps-running" style="display:none">
                    <div id="aps-current-biz" style="min-height:80px"></div>
                    <div style="text-align:center;margin-bottom:16px">
                        <div id="aps-running-pct" style="font-size:48px;font-weight:800;color:#8b5cf6;line-height:1;font-variant-numeric:tabular-nums">0.0%</div>
                        <div id="aps-running-label" style="font-size:13px;color:var(--text-secondary);margin-top:4px">Starting people sync...</div>
                    </div>
                    <div id="aps-log" class="apo-log"></div>
                    <div style="text-align:center;margin-top:16px">
                        <button class="btn btn-danger btn-sm" id="aps-stop-btn" onclick="stopApolloPeopleSync()">Stop</button>
                    </div>
                </div>
            </div>

            <!-- ===== RE-SYNC TAB ===== -->
            <div id="aps-tab-resync-content" style="display:none">
                <!-- Search -->
                <div style="margin-bottom:16px">
                    <input type="text" id="aps-resync-search" placeholder="Search businesses by name..." style="width:100%;box-sizing:border-box;padding:8px 12px;border:1px solid var(--border-color);border-radius:6px;font-size:14px;background:var(--card-bg);color:var(--text-primary)">
                </div>
                <!-- Location filter -->
                <div class="form-group" style="margin-bottom:16px">
                    <label style="font-weight:600;margin-bottom:8px;display:block;font-size:13px">Location Filter</label>
                    <div style="display:flex;gap:8px">
                        <input type="text" id="aps-resync-city" placeholder="City" value="Auckland" style="flex:1">
                        <input type="text" id="aps-resync-country" placeholder="Country" value="New Zealand" style="flex:1">
                    </div>
                </div>
                <!-- Business list -->
                <div id="aps-resync-list" style="max-height:200px;overflow-y:auto;border:1px solid var(--border-color);border-radius:8px;margin-bottom:16px">
                    <p style="color:var(--text-secondary);font-size:13px;text-align:center;padding:20px;margin:0">Type to search for a business</p>
                </div>
                <!-- Selected business detail -->
                <div id="aps-resync-detail" style="display:none">
                    <div id="aps-resync-detail-content"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?php echo $base_url; ?>';
    var tileUrl = '<?php echo $config['map']['local_tile_url']; ?>';
    var container = document.getElementById('lists-container');
    var listsData = [];
    var miniMaps = {};

    // Init shared business tooltip (delegate on body since modals are appended dynamically)
    BizTooltip.init(baseUrl, tileUrl);
    BizTooltip.bindContainer(document.body);

    // ========== LOAD & RENDER ==========
    window.loadLists = function() {
        container.innerHTML = '<div class="lists-loading">Loading lists...</div>';
        fetch(baseUrl + 'api/directory-lists/list')
            .then(function(r) {
                if (!r.ok) throw new Error('API Error: ' + r.status);
                return r.json();
            })
            .then(function(data) {
                if (!data.success) throw new Error(data.error || 'Failed to load lists');
                listsData = data.lists || [];
                renderLists();
            })
            .catch(function(error) {
                container.innerHTML =
                    '<div class="card"><div class="lists-empty">' +
                    '<p style="color:var(--danger-color)">' + escapeHtml(error.message) + '</p>' +
                    '</div></div>';
            });
    };

    function renderLists() {
        // Destroy existing mini maps
        Object.keys(miniMaps).forEach(function(key) {
            if (miniMaps[key]) miniMaps[key].remove();
        });
        miniMaps = {};

        if (!listsData || listsData.length === 0) {
            container.innerHTML =
                '<div class="card"><div class="lists-empty">' +
                '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">' +
                '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />' +
                '</svg>' +
                '<p style="font-size:16px;font-weight:500">No directory lists yet</p>' +
                '<p>Create a new list to get started.</p>' +
                '<button class="btn btn-primary" style="margin-top:16px" onclick="openCreateModal()">New List</button>' +
                '</div></div>';
            return;
        }

        var html = '<div class="lists-grid">';
        listsData.forEach(function(item) {
            var logoHtml;
            if (item.directory_logo) {
                logoHtml = '<img class="list-card-logo" src="' + item.directory_logo + '" alt="">';
            } else {
                logoHtml = '<div class="list-card-logo-placeholder"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5.5M9 21H3.5m0 0V5" /></svg></div>';
            }

            var created = item.time_created ? item.time_created.substring(0, 10) : '';
            var synced = item.time_last_sync ? item.time_last_sync.substring(0, 10) : '';

            var escapedName = escapeHtml(item.name).replace(/'/g, "\\'");

            html += '<div class="list-card" id="list-card-' + item.id + '">' +
                '<div class="list-card-preview" id="list-preview-' + item.id + '"></div>' +
                '<div class="list-card-body">' +

                // Title row: logo, name, rename btn, delete btn
                '<div class="list-card-title-row">' +
                logoHtml +
                '<h3 class="list-card-name" id="list-name-' + item.id + '">' + escapeHtml(item.name) + '</h3>' +
                '<button class="list-card-rename-btn" title="Rename list" onclick="startRenameList(' + item.id + ')">' +
                '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>' +
                '</button>' +
                '<button class="list-card-delete-btn" title="Delete list" onclick="openDeleteModal(' + item.id + ', \'' + escapedName + '\')">' +
                '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>' +
                '</button>' +
                '</div>' +

                // DataSource badge
                (function() {
                    var ds = item.data_source || 'Companies Office';
                    var isGM = ds === 'Google Maps';
                    var cls = isGM ? 'ds-gm' : 'ds-co';
                    var icon = isGM
                        ? '<img src="' + baseUrl + 'public/images/Google_Maps_Logo_2020.svg" alt="GM" style="width:14px;height:14px;object-fit:contain;vertical-align:-2px">'
                        : '<img src="' + baseUrl + 'public/images/companies_office-logo-2026.png" alt="CO" style="width:14px;height:14px;object-fit:contain;vertical-align:-2px">';
                    return '<div class="list-card-datasource ' + cls + '">' + icon + ' ' + escapeHtml(ds) + '</div>';
                })() +

                // Meta
                '<div class="list-card-meta">' +
                '<span>Directory: ' + escapeHtml(item.directory_name) + '</span>' +
                '<span style="color:var(--text-secondary);font-size:11px">Map: ' + escapeHtml(item.map_name) + '</span>' +
                '</div>' +

                // Stats (deferred — filled in async)
                '<div id="list-stats-' + item.id + '" data-list-id="' + item.id + '" data-list-name="' + escapedName + '">' +
                '<div class="list-card-stats">' +
                '<div class="list-stat">' +
                '<span class="list-stat-value" id="stat-candidates-' + item.id + '" style="color:var(--text-secondary)">...</span>' +
                '<span class="list-stat-label">candidates</span>' +
                '</div>' +
                '<div class="list-stat">' +
                '<span class="list-stat-value" id="stat-business-' + item.id + '" style="color:var(--text-secondary)">...</span>' +
                '<span class="list-stat-label">in list</span>' +
                '</div>' +
                '</div>' +
                '<div class="apollo-badge" style="margin-top:8px">' +
                '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:12px;height:12px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>' +
                'Apollo.io' +
                '</div>' +
                '<div class="list-card-stats">' +
                '<div class="list-stat">' +
                '<span class="list-stat-value" id="stat-synced-' + item.id + '" style="color:var(--text-secondary)">...</span>' +
                '<span class="list-stat-label">businesses synced</span>' +
                '</div>' +
                '<div class="list-stat">' +
                '<span class="list-stat-value" id="stat-people-' + item.id + '" style="color:#8b5cf6">...</span>' +
                '<span class="list-stat-label">people synced</span>' +
                '</div>' +
                '<div class="list-stat">' +
                '<span class="list-stat-value" id="stat-nopeople-' + item.id + '" style="color:#f59e0b">...</span>' +
                '<span class="list-stat-label">no people</span>' +
                '</div>' +
                '<div class="list-stat">' +
                '<span class="list-stat-value" id="stat-nopeople-website-' + item.id + '" style="color:#f59e0b">...</span>' +
                '<span class="list-stat-label">no people w/ website</span>' +
                '</div>' +
                '</div>' +

                // Website Extraction section
                '<div class="apollo-badge" style="margin-top:8px">' +
                '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:12px;height:12px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>' +
                'Website Extraction' +
                '</div>' +
                '<div class="list-card-stats">' +
                '<div class="list-stat">' +
                '<span class="list-stat-value" id="stat-we-downloaded-' + item.id + '" style="color:var(--text-secondary)">...</span>' +
                '<span class="list-stat-label">downloaded</span>' +
                '</div>' +
                '<div class="list-stat">' +
                '<span class="list-stat-value" id="stat-we-parsed-' + item.id + '" style="color:var(--text-secondary)">...</span>' +
                '<span class="list-stat-label">parsed</span>' +
                '</div>' +
                '<div class="list-stat">' +
                '<span class="list-stat-value" id="stat-we-email-' + item.id + '" style="color:var(--text-secondary)">...</span>' +
                '<span class="list-stat-label">w/ email</span>' +
                '</div>' +
                '<div class="list-stat">' +
                '<span class="list-stat-value" id="stat-we-phone-' + item.id + '" style="color:var(--text-secondary)">...</span>' +
                '<span class="list-stat-label">w/ phone</span>' +
                '</div>' +
                '</div>' +
                '</div>' +

                // Dates
                '<div class="list-card-dates">Created: ' + escapeHtml(created) + ' &middot; Synced: ' + escapeHtml(synced) + '</div>' +

                // Actions — numbered steps in order
                '<div class="list-card-actions">' +
                '<div class="list-action-step">' +
                '<span class="step-number">1</span>' +
                '<button class="btn btn-warning btn-sm" onclick="openRemoveModal(' + item.id + ')">' +
                '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 0l6-4m0 0l6 4" /></svg>' +
                ' Check Bounds' +
                '</button>' +
                '</div>' +
                '<div class="list-action-step">' +
                '<span class="step-number">2</span>' +
                '<button class="btn btn-success btn-sm" onclick="openAddModal(' + item.id + ')">' +
                '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>' +
                ' Add businesses to list' +
                '</button>' +
                '</div>' +
                '<div class="list-action-step">' +
                '<span class="step-number">3</span>' +
                '<button class="btn btn-apollo btn-sm" onclick="openApolloSyncModal(' + item.id + ', \'' + escapedName + '\')">' +
                '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>' +
                ' Apollo.io business sync' +
                '</button>' +
                '</div>' +
                '<div class="list-action-step">' +
                '<span class="step-number">4</span>' +
                '<button class="btn btn-apollo btn-sm" onclick="openApolloPeopleSyncModal(' + item.id + ', \'' + escapedName + '\')" style="background-color:#8b5cf6">' +
                '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>' +
                ' Apollo.io people sync' +
                '</button>' +
                '</div>' +
                '<div class="list-action-step">' +
                '<span class="step-number">5</span>' +
                '<button class="btn btn-sm" onclick="openAdvancedEmailModal(' + item.id + ', \'' + escapedName + '\')" style="background-color:#7c3aed;color:#fff;border-color:#7c3aed">' +
                '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>' +
                ' Advanced email finder' +
                '</button>' +
                '</div>' +
                '</div>' +

                '</div>' +
                '</div>';
        });
        html += '</div>';
        container.innerHTML = html;

        // Initialize mini Leaflet maps
        listsData.forEach(function(item) {
            if (!item.polygon || item.polygon.length < 3) return;

            var mm = L.map('list-preview-' + item.id, {
                zoomControl: false,
                attributionControl: false,
                dragging: false,
                scrollWheelZoom: false,
                doubleClickZoom: false,
                boxZoom: false,
                keyboard: false,
                touchZoom: false,
            });

            L.tileLayer(tileUrl, { maxZoom: 19 }).addTo(mm);

            var polygon = L.polygon(item.polygon, {
                color: '#6366f1',
                weight: 2,
                opacity: 0.9,
                fillColor: '#6366f1',
                fillOpacity: 0.15,
            }).addTo(mm);

            mm.fitBounds(polygon.getBounds(), { padding: [15, 15] });
            miniMaps[item.id] = mm;
        });

        // Deferred stats loading — fire all in parallel
        listsData.forEach(function(item) {
            loadListStats(item.id);
        });
    }

    function loadListStats(listId) {
        fetch(baseUrl + 'api/directory-lists/stats?id=' + listId)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success || !data.stats) return;
                var s = data.stats;

                // Update the listsData cache
                var item = listsData.find(function(l) { return l.id === listId; });
                if (item) {
                    item.candidate_count = s.candidate_count;
                    item.business_count = s.business_count;
                    item.synced_count = s.synced_count;
                    item.people_count = s.people_count;
                    item.no_people_count = s.no_people_count;
                    item.no_people_with_website_count = s.no_people_with_website_count;
                    item.websites_downloaded = s.websites_downloaded;
                    item.websites_parsed = s.websites_parsed;
                    item.parsed_with_email = s.parsed_with_email;
                    item.parsed_with_phone = s.parsed_with_phone;
                }

                var wrapper = document.getElementById('list-stats-' + listId);
                if (!wrapper) return;
                var listName = wrapper.dataset.listName || '';

                // Candidates
                var el = document.getElementById('stat-candidates-' + listId);
                if (el) { el.textContent = s.candidate_count.toLocaleString(); el.style.color = ''; }

                // Business count
                el = document.getElementById('stat-business-' + listId);
                if (el) { el.textContent = s.business_count.toLocaleString(); el.style.color = ''; }

                // Synced count
                el = document.getElementById('stat-synced-' + listId);
                if (el) {
                    el.textContent = s.synced_count.toLocaleString();
                    el.style.color = '';
                    if (s.synced_count > 0) {
                        el.classList.add('apollo-synced-link');
                        el.style.cursor = 'pointer';
                        el.style.color = '#ec4899';
                        el.onclick = function() { openApolloBusinessesModal(listId, listName); };
                    }
                }

                // People count
                el = document.getElementById('stat-people-' + listId);
                if (el) { el.textContent = s.people_count.toLocaleString(); }

                // No people count (with percentage of synced businesses)
                el = document.getElementById('stat-nopeople-' + listId);
                if (el) {
                    var noPct = s.synced_count > 0 ? ((s.no_people_count / s.synced_count) * 100).toFixed(1) : '0.0';
                    el.textContent = s.no_people_count.toLocaleString() + ' (' + noPct + '%)';
                    if (s.no_people_count > 0) {
                        el.classList.add('no-people-link');
                        el.style.cursor = 'pointer';
                        el.onclick = function() { openNoPeopleModal(listId, listName); };
                    }
                }

                // No people with website count
                el = document.getElementById('stat-nopeople-website-' + listId);
                if (el) {
                    var npwCount = s.no_people_with_website_count || 0;
                    el.textContent = npwCount.toLocaleString();
                    if (npwCount > 0) {
                        el.style.cursor = 'pointer';
                        el.style.textDecoration = 'underline';
                        el.onclick = function() { openNpwModal(listId, listName); };
                    }
                }

                // Website Extraction stats
                var dlCount = s.websites_downloaded || 0;
                var parsedCount = s.websites_parsed || 0;
                var emailCount = s.parsed_with_email || 0;
                var phoneCount = s.parsed_with_phone || 0;

                el = document.getElementById('stat-we-downloaded-' + listId);
                if (el) {
                    el.textContent = dlCount.toLocaleString();
                    el.style.color = '';
                    if (dlCount > 0) {
                        el.style.cursor = 'pointer';
                        el.style.textDecoration = 'underline';
                        el.style.color = '#0891b2';
                        el.onclick = function() { openWeDownloadedModal(listId, listName); };
                    }
                }

                el = document.getElementById('stat-we-parsed-' + listId);
                if (el) {
                    el.textContent = parsedCount.toLocaleString();
                    el.style.color = '';
                }

                el = document.getElementById('stat-we-email-' + listId);
                if (el) {
                    var emailPct = parsedCount > 0 ? ((emailCount / parsedCount) * 100).toFixed(1) : '0.0';
                    el.textContent = emailCount.toLocaleString() + ' (' + emailPct + '%)';
                    el.style.color = emailCount > 0 ? '#0891b2' : '';
                }

                el = document.getElementById('stat-we-phone-' + listId);
                if (el) {
                    var phonePct = parsedCount > 0 ? ((phoneCount / parsedCount) * 100).toFixed(1) : '0.0';
                    el.textContent = phoneCount.toLocaleString() + ' (' + phonePct + '%)';
                    el.style.color = phoneCount > 0 ? '#8b5cf6' : '';
                }
            })
            .catch(function() {
                // On failure, show dashes
                ['candidates', 'business', 'synced', 'people', 'nopeople'].forEach(function(key) {
                    var el = document.getElementById('stat-' + key + '-' + listId);
                    if (el) { el.textContent = '\u2014'; el.style.color = 'var(--text-secondary)'; }
                });
            });
    }

    // ========== CREATE MODAL ==========
    var createDropdownsLoaded = false;

    window.openCreateModal = function() {
        document.getElementById('create-name').value = '';
        document.getElementById('create-datasource').value = 'Companies Office';
        document.getElementById('create-modal').classList.add('active');

        if (!createDropdownsLoaded) {
            // Load directories and maps in parallel
            Promise.all([
                fetch(baseUrl + 'api/directory-lists/directories').then(function(r) { return r.json(); }),
                fetch(baseUrl + 'api/maps/list').then(function(r) { return r.json(); })
            ]).then(function(results) {
                var dirData = results[0];
                var mapData = results[1];

                var dirSelect = document.getElementById('create-directory');
                dirSelect.innerHTML = '<option value="">Select a directory...</option>';
                if (dirData.success && dirData.directories) {
                    dirData.directories.forEach(function(d) {
                        dirSelect.innerHTML += '<option value="' + d.id + '">' + escapeHtml(d.name) + '</option>';
                    });
                }

                var mapSelect = document.getElementById('create-map');
                mapSelect.innerHTML = '<option value="">Select a map...</option>';
                if (mapData.success && mapData.maps) {
                    mapData.maps.forEach(function(m) {
                        mapSelect.innerHTML += '<option value="' + m.id + '">' + escapeHtml(m.name) + '</option>';
                    });
                }

                createDropdownsLoaded = true;
            }).catch(function(err) {
                Notify.error('Failed to load form data: ' + err.message, 'Error');
            });
        }
    };

    window.closeCreateModal = function() {
        document.getElementById('create-modal').classList.remove('active');
    };

    window.submitCreate = function() {
        var name = document.getElementById('create-name').value.trim();
        var directoryId = parseInt(document.getElementById('create-directory').value);
        var mapId = parseInt(document.getElementById('create-map').value);
        var dataSource = document.getElementById('create-datasource').value;

        if (!name) {
            Notify.error('Please enter a list name', 'Name Required');
            return;
        }
        if (!directoryId) {
            Notify.error('Please select a business directory', 'Directory Required');
            return;
        }
        if (!mapId) {
            Notify.error('Please select a map', 'Map Required');
            return;
        }

        var btn = document.getElementById('create-submit-btn');
        btn.disabled = true;
        btn.textContent = 'Creating...';

        fetch(baseUrl + 'api/directory-lists/create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                name: name,
                business_directory_id: directoryId,
                map_id: mapId,
                data_source: dataSource
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Create failed');
            Notify.success('List created successfully', 'Created');
            closeCreateModal();
            loadLists();
        })
        .catch(function(err) {
            Notify.error(err.message, 'Error');
        })
        .finally(function() {
            btn.disabled = false;
            btn.textContent = 'Create List';
        });
    };

    // ========== RENAME LIST ==========
    window.startRenameList = function(id) {
        var nameEl = document.getElementById('list-name-' + id);
        if (!nameEl) return;
        var currentName = nameEl.textContent;
        var titleRow = nameEl.parentElement;

        // Hide the name and rename button
        var renameBtn = titleRow.querySelector('.list-card-rename-btn');
        nameEl.style.display = 'none';
        if (renameBtn) renameBtn.style.display = 'none';

        // Create input
        var input = document.createElement('input');
        input.type = 'text';
        input.value = currentName;
        input.className = 'list-card-rename-input';
        input.setAttribute('data-list-id', id);
        titleRow.appendChild(input);
        input.focus();
        input.select();

        function commitRename() {
            var newName = input.value.trim();
            if (!newName || newName === currentName) {
                cancelRename();
                return;
            }
            input.disabled = true;
            fetch(baseUrl + 'api/directory-lists/rename', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id, name: newName })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.error || 'Rename failed');
                nameEl.textContent = newName;
                // Update listsData so re-renders keep the new name
                for (var i = 0; i < listsData.length; i++) {
                    if (listsData[i].id === id) { listsData[i].name = newName; break; }
                }
                Notify.success('List renamed to "' + newName + '"');
                cancelRename();
            })
            .catch(function(err) {
                Notify.error(err.message);
                input.disabled = false;
                input.focus();
            });
        }

        function cancelRename() {
            if (input.parentElement) input.remove();
            nameEl.style.display = '';
            if (renameBtn) renameBtn.style.display = '';
        }

        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') { e.preventDefault(); commitRename(); }
            if (e.key === 'Escape') { e.preventDefault(); cancelRename(); }
        });
        input.addEventListener('blur', function() {
            // Small delay to allow click events to fire first
            setTimeout(function() {
                if (input.parentElement && !input.disabled) commitRename();
            }, 150);
        });
    };

    // ========== DELETE MODAL ==========
    window.openDeleteModal = function(id, name) {
        document.getElementById('delete-id').value = id;
        document.getElementById('delete-list-name').textContent = '"' + name + '"';
        document.getElementById('delete-modal').classList.add('active');
    };

    window.closeDeleteModal = function() {
        document.getElementById('delete-modal').classList.remove('active');
    };

    window.confirmDelete = function() {
        var id = parseInt(document.getElementById('delete-id').value);
        var btn = document.getElementById('delete-confirm-btn');
        btn.disabled = true;
        btn.textContent = 'Deleting...';

        fetch(baseUrl + 'api/directory-lists/delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Delete failed');
            Notify.success('List deleted successfully', 'Deleted');
            closeDeleteModal();
            listsData = listsData.filter(function(item) { return item.id !== id; });
            if (miniMaps[id]) {
                miniMaps[id].remove();
                delete miniMaps[id];
            }
            var card = document.getElementById('list-card-' + id);
            if (card) card.remove();
            if (listsData.length === 0) renderLists();
        })
        .catch(function(err) {
            Notify.error(err.message, 'Error');
        })
        .finally(function() {
            btn.disabled = false;
            btn.textContent = 'Delete';
        });
    };

    // ========== ADD BUSINESSES MODAL ==========
    var addListId = null;
    var addCandidates = 0;
    var addedCount = 0;
    var isAdding = false;
    var addMap = null;
    var addMarkerGroup = null;
    var addRateTimestamps = [];
    var addRateInterval = null;

    window.openAddModal = function(listId) {
        addListId = listId;
        addedCount = 0;
        addCandidates = 0;
        isAdding = false;
        addRateTimestamps = [];

        // Reset UI
        document.getElementById('add-setup').style.display = '';
        document.getElementById('add-running').style.display = 'none';
        document.getElementById('add-candidate-count').textContent = '...';
        document.getElementById('add-start-btn').disabled = false;
        document.getElementById('add-modal-title').textContent = 'Add Businesses';
        document.getElementById('add-log').innerHTML = '';
        document.getElementById('add-modal').classList.add('active');

        // Fetch candidate count
        fetch(baseUrl + 'api/directory-lists/candidates?id=' + listId)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.error);
                addCandidates = data.candidate_count;
                document.getElementById('add-candidate-count').textContent = addCandidates.toLocaleString();
                if (addCandidates === 0) {
                    document.getElementById('add-start-btn').disabled = true;
                }
            })
            .catch(function(err) {
                document.getElementById('add-candidate-count').textContent = 'Error';
                Notify.error(err.message, 'Error');
            });
    };

    window.closeAddModal = function() {
        if (isAdding) {
            isAdding = false;
        }
        if (addRateInterval) {
            clearInterval(addRateInterval);
            addRateInterval = null;
        }
        if (addMap) {
            addMap.remove();
            addMap = null;
        }
        document.getElementById('add-modal').classList.remove('active');
    };

    window.startAdding = function() {
        if (addCandidates === 0) return;
        isAdding = true;
        addedCount = 0;
        addRateTimestamps = [];

        // Switch to running phase
        document.getElementById('add-setup').style.display = 'none';
        document.getElementById('add-running').style.display = '';
        document.getElementById('add-modal-title').textContent = 'Adding Businesses...';
        document.getElementById('add-pct').textContent = '0.0%';
        document.getElementById('add-label').textContent = '0 of ' + addCandidates.toLocaleString() + ' added';
        document.getElementById('add-rate').textContent = '0.0 inserts/sec';
        document.getElementById('add-log').innerHTML = '';

        // Init Leaflet map for markers
        var mapContainer = document.getElementById('add-map-container');
        if (addMap) addMap.remove();
        addMap = L.map(mapContainer, {
            zoomControl: false,
            attributionControl: false,
        });
        L.tileLayer(tileUrl, { maxZoom: 19 }).addTo(addMap);
        addMarkerGroup = L.layerGroup().addTo(addMap);

        // Show polygon from list data
        var listItem = listsData.find(function(l) { return l.id === addListId; });
        if (listItem && listItem.polygon && listItem.polygon.length >= 3) {
            var poly = L.polygon(listItem.polygon, {
                color: '#6366f1', weight: 2, opacity: 0.7,
                fillColor: '#6366f1', fillOpacity: 0.1,
            }).addTo(addMap);
            addMap.fitBounds(poly.getBounds(), { padding: [15, 15] });
        } else {
            addMap.setView([-41.2, 174.9], 6);
        }

        // Rate display
        addRateInterval = setInterval(function() {
            var now = Date.now();
            addRateTimestamps = addRateTimestamps.filter(function(t) { return now - t < 10000; });
            var rate = '0.0';
            if (addRateTimestamps.length > 1) {
                var elapsed = (now - addRateTimestamps[0]) / 1000;
                if (elapsed > 0) rate = (addRateTimestamps.length / elapsed).toFixed(1);
            }
            document.getElementById('add-rate').textContent = rate + ' inserts/sec';
        }, 1000);

        addLogEntry('add-log', 'Started adding businesses to list', 'info');

        // Worker loop
        addWorker();
    };

    var ADD_BATCH_SIZE = 100;

    async function addWorker() {
        while (isAdding) {
            try {
                var response = await fetch(baseUrl + 'api/directory-lists/add-business', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: addListId, batch_size: ADD_BATCH_SIZE })
                });
                var data = await response.json();
                if (!data.success) throw new Error(data.error || 'Insert failed');

                if (data.complete) {
                    isAdding = false;
                    document.getElementById('add-modal-title').textContent = 'Complete';
                    document.getElementById('add-pct').textContent = '100%';
                    document.getElementById('add-label').textContent = addedCount.toLocaleString() + ' businesses added';
                    document.getElementById('add-stop-btn').textContent = 'Close';
                    document.getElementById('add-stop-btn').className = 'btn btn-primary btn-sm';
                    addLogEntry('add-log', 'All candidates have been added (' + addedCount.toLocaleString() + ' total)', 'info');
                    if (addRateInterval) { clearInterval(addRateInterval); addRateInterval = null; }
                    break;
                }

                var businesses = data.businesses || [];
                addedCount += businesses.length;
                var now = Date.now();
                for (var i = 0; i < businesses.length; i++) {
                    addRateTimestamps.push(now);
                }

                var pct = addCandidates > 0 ? ((addedCount / addCandidates) * 100).toFixed(1) : '0.0';
                document.getElementById('add-pct').textContent = pct + '%';
                document.getElementById('add-label').textContent =
                    addedCount.toLocaleString() + ' of ' + addCandidates.toLocaleString() + ' added';

                addLogEntry('add-log', 'Batch added ' + businesses.length + ' businesses (' + addedCount.toLocaleString() + ' total)', 'success');

                for (var j = 0; j < businesses.length; j++) {
                    var biz = businesses[j];
                    if (biz.lat && biz.lon && addMap) {
                        L.circleMarker([biz.lat, biz.lon], {
                            radius: 3, color: '#10b981', fillColor: '#10b981',
                            fillOpacity: 0.8, weight: 1
                        }).addTo(addMarkerGroup);
                    }
                }
            } catch (err) {
                addLogEntry('add-log', 'Error: ' + err.message, 'failed');
                await new Promise(function(r) { setTimeout(r, 2000); });
            }
        }
    }

    window.stopAdding = function() {
        if (isAdding) {
            isAdding = false;
            addLogEntry('add-log', 'Stopped by user after ' + addedCount.toLocaleString() + ' inserts', 'info');
            document.getElementById('add-modal-title').textContent = 'Stopped';
            document.getElementById('add-stop-btn').textContent = 'Close';
            document.getElementById('add-stop-btn').className = 'btn btn-primary btn-sm';
            document.getElementById('add-stop-btn').onclick = closeAddModal;
            if (addRateInterval) { clearInterval(addRateInterval); addRateInterval = null; }
        } else {
            closeAddModal();
            loadLists();
        }
    };

    // ========== REMOVE OUT-OF-BOUNDARY MODAL ==========
    var removeListId = null;
    var removeTotal = 0;
    var removedCount = 0;
    var isRemoving = false;
    var removeRateTimestamps = [];
    var removeRateInterval = null;

    window.openRemoveModal = function(listId) {
        removeListId = listId;
        removedCount = 0;
        removeTotal = 0;
        isRemoving = false;
        removeRateTimestamps = [];

        // Reset UI
        document.getElementById('remove-setup').style.display = '';
        document.getElementById('remove-running').style.display = 'none';
        document.getElementById('remove-oob-count').textContent = '...';
        document.getElementById('remove-start-btn').disabled = false;
        document.getElementById('remove-start-wrap').style.display = '';
        document.getElementById('remove-none-msg').style.display = 'none';
        document.getElementById('remove-modal-title').textContent = 'Check Boundaries';
        document.getElementById('remove-log').innerHTML = '';
        document.getElementById('remove-modal').classList.add('active');

        // Fetch out-of-boundary count
        fetch(baseUrl + 'api/directory-lists/out-of-boundary?id=' + listId)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.error);
                removeTotal = data.count;
                document.getElementById('remove-oob-count').textContent = removeTotal.toLocaleString();
                if (removeTotal === 0) {
                    document.getElementById('remove-start-wrap').style.display = 'none';
                    document.getElementById('remove-none-msg').style.display = '';
                }
            })
            .catch(function(err) {
                document.getElementById('remove-oob-count').textContent = 'Error';
                Notify.error(err.message, 'Error');
            });
    };

    window.closeRemoveModal = function() {
        if (isRemoving) {
            isRemoving = false;
        }
        if (removeRateInterval) {
            clearInterval(removeRateInterval);
            removeRateInterval = null;
        }
        document.getElementById('remove-modal').classList.remove('active');
    };

    window.startRemoving = function() {
        if (removeTotal === 0) return;
        isRemoving = true;
        removedCount = 0;
        removeRateTimestamps = [];

        // Switch to running phase
        document.getElementById('remove-setup').style.display = 'none';
        document.getElementById('remove-running').style.display = '';
        document.getElementById('remove-modal-title').textContent = 'Removing Businesses...';
        document.getElementById('remove-pct').textContent = '0.0%';
        document.getElementById('remove-label').textContent = '0 of ' + removeTotal.toLocaleString() + ' removed';
        document.getElementById('remove-rate').textContent = '0.0 removals/sec';
        document.getElementById('remove-log').innerHTML = '';

        // Rate display
        removeRateInterval = setInterval(function() {
            var now = Date.now();
            removeRateTimestamps = removeRateTimestamps.filter(function(t) { return now - t < 10000; });
            var rate = '0.0';
            if (removeRateTimestamps.length > 1) {
                var elapsed = (now - removeRateTimestamps[0]) / 1000;
                if (elapsed > 0) rate = (removeRateTimestamps.length / elapsed).toFixed(1);
            }
            document.getElementById('remove-rate').textContent = rate + ' removals/sec';
        }, 1000);

        addLogEntry('remove-log', 'Started removing out-of-boundary businesses', 'info');

        // Worker loop
        removeWorker();
    };

    async function removeWorker() {
        while (isRemoving) {
            try {
                var response = await fetch(baseUrl + 'api/directory-lists/remove-business', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: removeListId })
                });
                var data = await response.json();
                if (!data.success) throw new Error(data.error || 'Remove failed');

                if (data.complete) {
                    isRemoving = false;
                    document.getElementById('remove-modal-title').textContent = 'Complete';
                    document.getElementById('remove-pct').textContent = '100%';
                    document.getElementById('remove-label').textContent = removedCount.toLocaleString() + ' businesses removed';
                    document.getElementById('remove-stop-btn').textContent = 'Close';
                    document.getElementById('remove-stop-btn').className = 'btn btn-primary btn-sm';
                    addLogEntry('remove-log', 'All out-of-boundary businesses removed (' + removedCount.toLocaleString() + ' total)', 'info');
                    if (removeRateInterval) { clearInterval(removeRateInterval); removeRateInterval = null; }
                    break;
                }

                removedCount++;
                removeRateTimestamps.push(Date.now());

                var pct = removeTotal > 0 ? ((removedCount / removeTotal) * 100).toFixed(1) : '0.0';
                document.getElementById('remove-pct').textContent = pct + '%';
                document.getElementById('remove-label').textContent =
                    removedCount.toLocaleString() + ' of ' + removeTotal.toLocaleString() + ' removed';

                addLogEntry('remove-log', 'Removed: ' + data.business_name + ' (' + data.nzbn + ')', 'failed');
            } catch (err) {
                addLogEntry('remove-log', 'Error: ' + err.message, 'failed');
                await new Promise(function(r) { setTimeout(r, 2000); });
            }
        }
    }

    window.stopRemoving = function() {
        if (isRemoving) {
            isRemoving = false;
            addLogEntry('remove-log', 'Stopped by user after ' + removedCount.toLocaleString() + ' removals', 'info');
            document.getElementById('remove-modal-title').textContent = 'Stopped';
            document.getElementById('remove-stop-btn').textContent = 'Close';
            document.getElementById('remove-stop-btn').className = 'btn btn-primary btn-sm';
            document.getElementById('remove-stop-btn').onclick = closeRemoveModal;
            if (removeRateInterval) { clearInterval(removeRateInterval); removeRateInterval = null; }
        } else {
            closeRemoveModal();
            loadLists();
        }
    };

    // ========== UTILITIES ==========
    function addLogEntry(containerId, text, type) {
        var log = document.getElementById(containerId);
        var entry = document.createElement('div');
        entry.className = 'log-entry log-' + type;
        var timestamp = new Date().toLocaleTimeString();
        entry.textContent = '[' + timestamp + '] ' + text;
        log.appendChild(entry);
        requestAnimationFrame(function() { log.scrollTop = log.scrollHeight; });
    }

    function escapeHtml(text) {
        if (!text) return '';
        var m = { '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;' };
        return String(text).replace(/[&<>"']/g, function(c) { return m[c]; });
    }

    // Close modals on overlay click
    ['create-modal', 'delete-modal', 'add-modal', 'remove-modal', 'apollo-sync-modal', 'apollo-biz-modal', 'no-people-modal', 'npw-modal', 'wedl-modal', 'ec-modal', 'aef-modal'].forEach(function(id) {
        document.getElementById(id).addEventListener('click', function(e) {
            if (e.target === this) {
                if (id === 'create-modal') closeCreateModal();
                else if (id === 'delete-modal') closeDeleteModal();
                else if (id === 'add-modal') closeAddModal();
                else if (id === 'remove-modal') closeRemoveModal();
                else if (id === 'apollo-sync-modal') closeApolloSyncModal();
                else if (id === 'apollo-biz-modal') closeApolloBizModal();
                else if (id === 'no-people-modal') closeNoPeopleModal();
                else if (id === 'npw-modal') closeNpwModal();
                else if (id === 'wedl-modal') closeWedlModal();
                else if (id === 'ec-modal') closeExtractContactsModal();
                else if (id === 'aef-modal') closeAdvancedEmailModal();
            }
        });
    });

    // Escape key closes modals
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            if (document.getElementById('aef-modal').classList.contains('active')) closeAdvancedEmailModal();
            else if (document.getElementById('ec-modal').classList.contains('active')) closeExtractContactsModal();
            else if (document.getElementById('wedl-modal').classList.contains('active')) closeWedlModal();
            else if (document.getElementById('npw-modal').classList.contains('active')) closeNpwModal();
            else if (document.getElementById('no-people-modal').classList.contains('active')) closeNoPeopleModal();
            else if (document.getElementById('apollo-biz-modal').classList.contains('active')) closeApolloBizModal();
            else if (document.getElementById('apollo-sync-modal').classList.contains('active')) closeApolloSyncModal();
            else if (document.getElementById('add-modal').classList.contains('active')) closeAddModal();
            else if (document.getElementById('remove-modal').classList.contains('active')) closeRemoveModal();
            else if (document.getElementById('delete-modal').classList.contains('active')) closeDeleteModal();
            else if (document.getElementById('create-modal').classList.contains('active')) closeCreateModal();
        }
    });

    // Initial load
    loadLists();
});
</script>

<script>
// ========== APOLLO SYNC IIFE ==========
(function() {
    var apoBaseUrl = '<?php echo $base_url; ?>';
    var apoListId = null;
    var apoListName = '';
    var apoSelectedApolloList = '';
    var apoSyncStatus = null;
    var apoIsSyncing = false;
    var apoStopRequested = false;
    var apoSessionSynced = 0;
    var apoSessionFailed = 0;
    var apoSessionTotal = 0;
    var apoIsUpdateMode = false;
    var apoAuditRunning = false;
    var apoAuditVersion = 0;
    var apoAuditMissing = [];
    var apoFixStopRequested = false;
    var apoAuditInList = 0;
    var apoAuditTotal = 0;

    // ---- Open modal ----
    var apoSavedLabelId = '';

    window.openApolloSyncModal = function(listId, listName) {
        apoListId = listId;
        apoListName = listName;
        apoSelectedApolloList = '';
        apoSyncStatus = null;
        apoIsSyncing = false;
        apoStopRequested = false;
        apoSessionSynced = 0;
        apoSessionFailed = 0;
        apoSessionTotal = 0;

        // Look up saved ApolloLabelId from listsData
        apoSavedLabelId = '';
        var listItem = (typeof listsData !== 'undefined' && listsData) ? listsData.find(function(l) { return l.id === listId; }) : null;
        if (listItem && listItem.apollo_label_id) {
            apoSavedLabelId = listItem.apollo_label_id;
        }

        document.getElementById('apo-setup').style.display = '';
        document.getElementById('apo-running').style.display = 'none';
        document.getElementById('apo-status-content').innerHTML =
            '<p style="color:var(--text-secondary);font-size:13px;text-align:center;margin:0">Loading sync status...</p>';
        document.getElementById('apo-setup-actions').style.display = 'none';
        document.getElementById('apo-modal-title').textContent = 'Apollo.io Sync \u2014 ' + listName;
        document.getElementById('apo-log').innerHTML = '';
        document.getElementById('apo-new-list-wrap').style.display = 'none';
        document.getElementById('apo-audit-section').style.display = 'none';
        apoAuditRunning = false;
        apoAuditMissing = [];
        apoAuditInList = 0;
        apoAuditTotal = 0;
        document.getElementById('apollo-sync-modal').classList.add('active');

        apoLoadLists();
        apoCheckStatus();
    };

    // ---- Load Apollo lists into dropdown ----
    function apoLoadLists() {
        var sel = document.getElementById('apo-list-select');
        sel.innerHTML = '<option value="">Loading lists...</option>';

        fetch(apoBaseUrl + 'api/apollo/lists')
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

                // Pre-select: prefer saved ApolloLabelId, fall back to list name match
                var preselect = apoSavedLabelId || apoListName;
                for (var i = 0; i < sel.options.length; i++) {
                    if (sel.options[i].value === preselect) {
                        sel.selectedIndex = i;
                        apoSelectedApolloList = preselect;
                        document.getElementById('apo-start-btn').disabled = false;
                        break;
                    }
                }
            })
            .catch(function(err) {
                sel.innerHTML = '<option value="">Failed to load lists</option>';
            });
    }

    // ---- List dropdown change handler ----
    window.apoListChanged = function() {
        var sel = document.getElementById('apo-list-select');
        var newWrap = document.getElementById('apo-new-list-wrap');
        var startBtn = document.getElementById('apo-start-btn');
        if (sel.value === '__new__') {
            newWrap.style.display = '';
            document.getElementById('apo-new-list-name').value = apoListName;
            document.getElementById('apo-new-list-name').focus();
            apoSelectedApolloList = '';
            startBtn.disabled = true;
            apoHideAudit();

            // Enable start button when user types a new list name
            document.getElementById('apo-new-list-name').oninput = function() {
                apoSelectedApolloList = this.value.trim();
                startBtn.disabled = !apoSelectedApolloList;
            };
        } else {
            newWrap.style.display = 'none';
            apoSelectedApolloList = sel.value;
            startBtn.disabled = !sel.value;
            apoHideAudit();
        }
    };

    function apoHideAudit() {
        apoAuditVersion++;
        apoAuditRunning = false;
        apoAuditMissing = [];
        apoAuditInList = 0;
        apoAuditTotal = 0;
        document.getElementById('apo-audit-section').style.display = 'none';
    }

    window.apoStopAudit = function() {
        apoAuditVersion++;
        apoAuditRunning = false;
        var content = document.getElementById('apo-audit-content');
        content.innerHTML = '<p style="color:var(--text-secondary);font-size:13px;margin:0">Audit stopped.</p>';
        apoAuditLog('Audit stopped by user.', 'warning');
    };

    // ---- Get the effective selected list name ----
    function apoGetSelectedListName() {
        var sel = document.getElementById('apo-list-select');
        if (sel.value === '__new__') {
            return document.getElementById('apo-new-list-name').value.trim();
        }
        return sel.value;
    }

    // ---- Close modal ----
    window.closeApolloSyncModal = async function() {
        if (apoIsSyncing) {
            if (!await AppUI.confirm('Sync is running. Are you sure you want to close?')) return;
            apoStopRequested = true;
            apoIsSyncing = false;
        }
        document.getElementById('apollo-sync-modal').classList.remove('active');
        if (typeof loadLists === 'function') loadLists();
    };

    // ---- Check sync status ----
    function apoCheckStatus() {
        fetch(apoBaseUrl + 'api/apollo/sync-status', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ list_id: apoListId })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) {
                document.getElementById('apo-status-content').innerHTML =
                    '<p style="color:var(--danger-color);font-size:13px;text-align:center;margin:0">' + apoEscapeHtml(data.error) + '</p>';
                return;
            }
            apoSyncStatus = data;
            apoRenderStatus(data);
        })
        .catch(function(err) {
            document.getElementById('apo-status-content').innerHTML =
                '<p style="color:var(--danger-color);font-size:13px;text-align:center;margin:0">' + apoEscapeHtml(err.message) + '</p>';
        });
    }

    // ---- Render status ----
    function apoRenderStatus(data) {
        var html = '';
        var actionsEl = document.getElementById('apo-setup-actions');
        var startBtn = document.getElementById('apo-start-btn');
        var newCount = data.new_count || 0;
        var updatedCount = data.updated_count || 0;
        var totalChanges = newCount + updatedCount;

        html += '<div style="text-align:center">';

        if (data.time_last_sync) {
            html += '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#34d399" style="width:48px;height:48px;margin-bottom:12px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>'
                + '<h3 style="font-size:16px;font-weight:700;margin:0 0 8px">Apollo Sync Status</h3>'
                + '<p style="font-size:13px;color:var(--text-secondary);margin:0 0 12px">Last synced: <strong>'
                + new Date(data.time_last_sync).toLocaleString() + '</strong></p>';
        } else {
            html += '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#ec4899" style="width:48px;height:48px;margin-bottom:12px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>'
                + '<h3 style="font-size:16px;font-weight:700;margin:0 0 8px">Sync to Apollo.io</h3>'
                + '<p style="font-size:13px;color:var(--text-secondary);margin:0 0 12px"><strong>' + data.total_businesses.toLocaleString() + '</strong> businesses ready to sync.</p>';
        }

        if (totalChanges > 0) {
            html += '<div style="display:flex;justify-content:center;gap:24px;margin-bottom:8px">';
            if (newCount > 0) {
                html += '<div><span style="font-size:28px;font-weight:800;color:#ec4899">' + newCount.toLocaleString() + '</span><br><span style="font-size:12px;color:var(--text-secondary)">New to sync</span></div>';
            }
            if (updatedCount > 0) {
                html += '<div><span style="font-size:28px;font-weight:800;color:#f59e0b">' + updatedCount.toLocaleString() + '</span><br><span style="font-size:12px;color:var(--text-secondary)">Updated</span></div>';
            }
            html += '</div>';

            apoIsUpdateMode = false;
            apoSessionTotal = newCount > 0 ? newCount : updatedCount;
            startBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:16px;height:16px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg> Start Sync';
            actionsEl.style.display = '';
            startBtn.disabled = !apoSelectedApolloList;
        } else {
            html += '<p style="font-size:14px;font-weight:600;color:#34d399;margin:0">All businesses are up to date!</p>';
            actionsEl.style.display = 'none';
        }

        html += '</div>';
        document.getElementById('apo-status-content').innerHTML = html;
    }

    // ---- Start sync ----
    window.startApolloSync = function() {
        if (!apoListId || !apoSyncStatus) return;

        var selectedList = apoGetSelectedListName();
        if (!selectedList) {
            Notify.warning('Please choose an Apollo list before starting the sync.', 'List Required');
            var listEl = document.getElementById('apo-list-select');
            listEl.classList.add('apo-flash-field');
            listEl.focus();
            setTimeout(function() { listEl.classList.remove('apo-flash-field'); }, 1500);
            return;
        }
        apoSelectedApolloList = selectedList;

        apoIsSyncing = true;
        apoStopRequested = false;
        apoSessionSynced = 0;
        apoSessionFailed = 0;

        document.getElementById('apo-setup').style.display = 'none';
        document.getElementById('apo-running').style.display = '';
        document.getElementById('apo-modal-title').textContent = 'Syncing to Apollo.io';
        document.getElementById('apo-running-pct').textContent = '0.0%';
        document.getElementById('apo-running-label').textContent = 'Starting sync...';
        document.getElementById('apo-log').innerHTML = '';
        document.getElementById('apo-stop-btn').textContent = 'Stop';
        document.getElementById('apo-stop-btn').className = 'btn btn-danger btn-sm';
        document.getElementById('apo-stop-btn').onclick = stopApolloSync;

        apoAddLogEntry('Using Apollo list: ' + apoSelectedApolloList, 'info');

        var newCount = apoSyncStatus.new_count || 0;
        var updatedCount = apoSyncStatus.updated_count || 0;

        if (newCount > 0) {
            apoAddLogEntry('Syncing ' + newCount.toLocaleString() + ' new businesses...', 'info');
            apoIsUpdateMode = false;
            apoSessionTotal = newCount;
            apoRunSyncLoop();
        } else if (updatedCount > 0) {
            apoAddLogEntry('Updating ' + updatedCount.toLocaleString() + ' businesses...', 'info');
            apoIsUpdateMode = true;
            apoSessionTotal = updatedCount;
            apoRunSyncLoop();
        }
    };

    // ---- Sync loop (batched) ----
    async function apoRunSyncLoop() {
        while (!apoStopRequested) {
            try {
                var resp = await fetch(apoBaseUrl + 'api/apollo/sync-batch', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        list_id: apoListId,
                        is_update: apoIsUpdateMode,
                        batch_size: 25,
                        apollo_list_name: apoSelectedApolloList
                    })
                });

                var data = await resp.json();

                if (!data.success) {
                    apoSessionFailed++;
                    apoAddLogEntry('Error: ' + (data.error || 'Unknown error'), 'failed');
                    if (resp.status >= 500) {
                        apoAddLogEntry('Retrying in 3s...', 'warning');
                        await apoSleep(3000);
                        continue;
                    }
                    break;
                }

                if (data.complete) {
                    if (!apoIsUpdateMode && apoSyncStatus && (apoSyncStatus.updated_count || 0) > 0) {
                        var updCount = apoSyncStatus.updated_count;
                        apoAddLogEntry('New inserts complete. Switching to update mode (' + updCount.toLocaleString() + ' to update)...', 'info');
                        apoIsUpdateMode = true;
                        apoSessionSynced = 0;
                        apoSessionFailed = 0;
                        apoSessionTotal = updCount;
                        document.getElementById('apo-running-pct').textContent = '0.0%';
                        continue;
                    }
                    apoAddLogEntry('Sync complete! ' + apoSessionSynced.toLocaleString() + ' businesses processed.', 'success');
                    break;
                }

                // Log bulk API error if it occurred (individual fallback was used)
                if (data.bulk_error) {
                    apoAddLogEntry('Bulk API failed: ' + data.bulk_error + ' \u2014 fell back to individual creates', 'warning');
                }

                // Process batch results
                var action = data.is_update ? 'Updated' : 'Synced';
                var syncedArr = data.synced || [];
                var failedArr = data.failed || [];

                apoSessionSynced += syncedArr.length;
                apoSessionFailed += failedArr.length;

                if (syncedArr.length > 0) {
                    apoAddLogEntry(action + ' ' + syncedArr.length + ' businesses', 'success');
                }
                for (var fi = 0; fi < failedArr.length; fi++) {
                    apoAddLogEntry('Failed: ' + failedArr[fi].business_name + ' \u2014 ' + failedArr[fi].error, 'failed');
                }

                var attempted = apoSessionSynced + apoSessionFailed;
                var pct = apoSessionTotal > 0 ? ((attempted / apoSessionTotal) * 100).toFixed(1) : '0.0';
                document.getElementById('apo-running-pct').textContent = pct + '%';
                document.getElementById('apo-running-label').textContent =
                    attempted.toLocaleString() + ' of ' + apoSessionTotal.toLocaleString() + ' processed (' + apoSessionSynced.toLocaleString() + ' synced, ' + apoSessionFailed.toLocaleString() + ' failed)';

            } catch (err) {
                apoSessionFailed++;
                apoAddLogEntry('Network error: ' + err.message, 'failed');
                apoAddLogEntry('Retrying in 5s...', 'warning');
                await apoSleep(5000);
            }
        }

        apoFinishSync(!apoStopRequested);
    }

    // ---- Stop sync ----
    window.stopApolloSync = function() {
        if (apoIsSyncing) {
            apoStopRequested = true;
            apoAddLogEntry('Stop requested, finishing current operation...', 'warning');
        } else {
            closeApolloSyncModal();
        }
    };

    // ---- Finish sync ----
    function apoFinishSync(success) {
        apoIsSyncing = false;

        // Update listsData cache with the selected Apollo label so it persists for re-opening
        if (apoSelectedApolloList && apoListId) {
            var listItem = (typeof listsData !== 'undefined' && listsData) ? listsData.find(function(l) { return l.id === apoListId; }) : null;
            if (listItem) {
                listItem.apollo_label_id = apoSelectedApolloList;
            }
        }

        if (success) {
            document.getElementById('apo-modal-title').textContent = 'Sync Complete';
            document.getElementById('apo-running-pct').textContent = '100%';
        } else if (apoStopRequested) {
            document.getElementById('apo-modal-title').textContent = 'Sync Stopped';
        } else {
            document.getElementById('apo-modal-title').textContent = 'Sync Error';
        }

        document.getElementById('apo-running-label').textContent =
            apoSessionSynced.toLocaleString() + ' synced, ' + apoSessionFailed.toLocaleString() + ' failed';
        document.getElementById('apo-stop-btn').textContent = 'Close';
        document.getElementById('apo-stop-btn').className = 'btn btn-primary btn-sm';
        document.getElementById('apo-stop-btn').onclick = closeApolloSyncModal;
    }

    // ---- Audit list membership (user-initiated) ----
    window.apoStartAudit = function() {
        var listName = apoGetSelectedListName();
        if (!listName) {
            Notify.warning('Please choose an Apollo list before running the audit.', 'List Required');
            var listEl = document.getElementById('apo-list-select');
            listEl.classList.add('apo-flash-field');
            listEl.focus();
            setTimeout(function() { listEl.classList.remove('apo-flash-field'); }, 1500);
            return;
        }
        apoRunAudit();
    };

    async function apoRunAudit() {
        var listName = apoGetSelectedListName();
        if (!listName || !apoListId) return;

        apoAuditVersion++;
        var myVersion = apoAuditVersion;
        apoAuditRunning = true;
        apoAuditMissing = [];
        apoAuditInList = 0;
        apoAuditTotal = 0;

        var section = document.getElementById('apo-audit-section');
        var content = document.getElementById('apo-audit-content');
        var auditLog = document.getElementById('apo-audit-log');
        section.style.display = '';
        auditLog.innerHTML = '';
        auditLog.style.display = 'none';
        content.innerHTML = '<p style="color:var(--text-secondary);font-size:13px;margin:0">Checking list membership...</p>';

        var offset = 0;
        var batchSize = 10;

        apoAuditLog('Starting audit for list "' + listName + '"', 'info');

        try {
            while (true) {
                if (myVersion !== apoAuditVersion) return;

                apoAuditLog('Checking accounts ' + (offset + 1) + '-' + (offset + batchSize) + '...', 'info');

                var resp = await fetch(apoBaseUrl + 'api/apollo/audit-list', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        list_id: apoListId,
                        apollo_list_name: listName,
                        offset: offset,
                        batch_size: batchSize
                    })
                });

                if (myVersion !== apoAuditVersion) return;

                var data = await resp.json();
                if (!data.success) {
                    apoAuditLog('API error: ' + (data.error || 'Unknown error'), 'failed');
                    content.innerHTML = '<p style="color:var(--danger-color);font-size:13px;margin:0">Audit error: ' + apoEscapeHtml(data.error) + '</p>';
                    apoAuditRunning = false;
                    return;
                }

                apoAuditTotal = data.total_synced;

                if (apoAuditTotal === 0) {
                    apoAuditLog('No synced accounts found to audit.', 'warning');
                    content.innerHTML = '<p style="color:var(--text-secondary);font-size:13px;margin:0">No synced accounts to audit.</p>';
                    apoAuditRunning = false;
                    return;
                }

                apoAuditInList += data.in_list;
                var batchMissing = (data.missing && data.missing.length > 0) ? data.missing.length : 0;
                if (data.missing && data.missing.length > 0) {
                    apoAuditMissing = apoAuditMissing.concat(data.missing);
                }

                apoAuditLog('Batch result: ' + data.in_list + ' in list, ' + batchMissing + ' missing', data.in_list > 0 && batchMissing === 0 ? 'success' : (batchMissing > 0 ? 'warning' : 'success'));

                if (batchMissing > 0) {
                    for (var mi = 0; mi < data.missing.length; mi++) {
                        apoAuditLog('Missing: ' + (data.missing[mi].business_name || data.missing[mi].apollo_id), 'failed');
                    }
                }

                var checked = data.checked;
                content.innerHTML = '<p style="color:var(--text-secondary);font-size:13px;margin:0 0 8px">'
                    + 'Checking list membership... ' + checked + ' of ' + apoAuditTotal + ' checked'
                    + '</p>'
                    + '<button class="btn btn-danger btn-sm" onclick="apoStopAudit()" style="font-size:11px;padding:2px 10px">Stop</button>';

                if (data.complete) break;
                offset = data.checked;
            }

            if (myVersion !== apoAuditVersion) return;
            apoAuditRunning = false;
            apoAuditLog('Audit complete: ' + apoAuditInList + ' in list, ' + apoAuditMissing.length + ' missing', apoAuditMissing.length === 0 ? 'success' : 'warning');
            apoRenderAuditReport(listName);

        } catch (err) {
            if (myVersion !== apoAuditVersion) return;
            apoAuditLog('Audit failed: ' + err.message, 'failed');
            content.innerHTML = '<p style="color:var(--danger-color);font-size:13px;margin:0">Audit failed: ' + apoEscapeHtml(err.message) + '</p>';
            apoAuditRunning = false;
        }
    }

    function apoRenderAuditReport(listName) {
        var content = document.getElementById('apo-audit-content');
        var missingCount = apoAuditMissing.length;

        if (missingCount === 0) {
            content.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;gap:8px">'
                + '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#34d399" style="width:20px;height:20px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>'
                + '<span style="color:#34d399;font-size:13px;font-weight:600">All ' + apoAuditTotal + ' synced accounts are in "' + apoEscapeHtml(listName) + '"</span>'
                + '</div>';
        } else {
            content.innerHTML = '<div style="text-align:center">'
                + '<p style="font-size:14px;font-weight:600;color:var(--text-primary);margin:0 0 8px">Audit Complete</p>'
                + '<div style="display:flex;justify-content:center;gap:24px;margin-bottom:12px">'
                + '<div><span style="font-size:24px;font-weight:700;color:#34d399">' + apoAuditInList + '</span><br><span style="font-size:11px;color:var(--text-secondary)">In list</span></div>'
                + '<div><span style="font-size:24px;font-weight:700;color:#ef4444">' + missingCount + '</span><br><span style="font-size:11px;color:var(--text-secondary)">Missing</span></div>'
                + '</div>'
                + '<p style="font-size:12px;color:var(--text-secondary);margin:0 0 12px">'
                + missingCount + ' account' + (missingCount !== 1 ? 's are' : ' is') + ' not in "' + apoEscapeHtml(listName) + '"'
                + '</p>'
                + '<button class="btn btn-apollo btn-sm" onclick="apoFixMissing()">'
                + '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>'
                + ' Add ' + missingCount + ' missing account' + (missingCount !== 1 ? 's' : '') + ' to list'
                + '</button>'
                + '</div>';
        }
    }

    // ---- Fix missing accounts ----
    window.apoFixMissing = async function() {
        if (apoAuditMissing.length === 0) return;
        var listName = apoGetSelectedListName();
        if (!listName) return;

        apoFixStopRequested = false;
        var content = document.getElementById('apo-audit-content');
        var total = apoAuditMissing.length;
        var fixedCount = 0;
        var failedCount = 0;

        var batchSize = 10;
        apoAuditLog('Adding ' + total + ' missing accounts to "' + listName + '"...', 'info');

        for (var i = 0; i < total; i += batchSize) {
            if (apoFixStopRequested) {
                apoAuditLog('Fix stopped by user after ' + (fixedCount + failedCount) + ' of ' + total + ' processed', 'warning');
                break;
            }

            var batch = apoAuditMissing.slice(i, i + batchSize);

            content.innerHTML = '<p style="color:var(--text-secondary);font-size:13px;margin:0">'
                + 'Adding accounts to list... ' + (fixedCount + failedCount) + ' of ' + total + ' processed'
                + '</p>'
                + '<div style="text-align:center;margin-top:8px">'
                + '<button class="btn btn-danger btn-sm" onclick="apoStopFix()" style="font-size:11px;padding:2px 10px">Stop</button>'
                + '</div>';

            apoAuditLog('PATCH batch ' + (i + 1) + '-' + Math.min(i + batchSize, total) + ' of ' + total + '...', 'info');

            try {
                var resp = await fetch(apoBaseUrl + 'api/apollo/fix-list', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        accounts: batch,
                        apollo_list_name: listName
                    })
                });

                var data = await resp.json();
                if (data.success) {
                    var batchFixed = (data.fixed || []).length;
                    var batchFailed = (data.failed || []).length;
                    fixedCount += batchFixed;
                    failedCount += batchFailed;
                    if (batchFixed > 0) apoAuditLog('Added ' + batchFixed + ' accounts to list', 'success');
                    if (batchFailed > 0) {
                        for (var fi = 0; fi < (data.failed || []).length; fi++) {
                            apoAuditLog('Failed: ' + (data.failed[fi].business_name || data.failed[fi].apollo_id) + ' \u2014 ' + data.failed[fi].error, 'failed');
                        }
                    }
                } else {
                    failedCount += batch.length;
                    apoAuditLog('Batch failed: ' + (data.error || 'Unknown error'), 'failed');
                }
            } catch (err) {
                failedCount += batch.length;
                apoAuditLog('Network error: ' + err.message, 'failed');
            }
        }

        var stopLabel = apoFixStopRequested ? 'Fix stopped' : 'Fix complete';
        apoAuditLog(stopLabel + ': ' + fixedCount + ' added, ' + failedCount + ' failed', failedCount === 0 && !apoFixStopRequested ? 'success' : 'warning');

        if (failedCount === 0 && !apoFixStopRequested) {
            content.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;gap:8px">'
                + '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#34d399" style="width:20px;height:20px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>'
                + '<span style="color:#34d399;font-size:13px;font-weight:600">All ' + fixedCount + ' accounts added to "' + apoEscapeHtml(listName) + '"</span>'
                + '</div>';
        } else {
            content.innerHTML = '<div style="text-align:center">'
                + '<p style="font-size:13px;margin:0">'
                + '<span style="color:#34d399;font-weight:600">' + fixedCount + ' added</span>'
                + ', <span style="color:#ef4444;font-weight:600">' + failedCount + ' failed</span>'
                + (apoFixStopRequested ? ', <span style="color:var(--text-secondary)">' + (total - fixedCount - failedCount) + ' skipped</span>' : '')
                + '</p></div>';
        }
        apoAuditMissing = [];
        apoFixStopRequested = false;
    };

    window.apoStopFix = function() {
        apoFixStopRequested = true;
        apoAuditLog('Stop requested, finishing current batch...', 'warning');
    };

    // ---- Helpers ----
    function apoAddLogEntry(text, type) {
        var log = document.getElementById('apo-log');
        var entry = document.createElement('div');
        entry.className = 'log-entry log-' + type;
        var timestamp = new Date().toLocaleTimeString();
        entry.textContent = '[' + timestamp + '] ' + text;
        log.appendChild(entry);
        requestAnimationFrame(function() { log.scrollTop = log.scrollHeight; });
    }

    function apoAuditLog(text, type) {
        var log = document.getElementById('apo-audit-log');
        log.style.display = '';
        var entry = document.createElement('div');
        entry.className = 'log-entry log-' + type;
        var timestamp = new Date().toLocaleTimeString();
        entry.textContent = '[' + timestamp + '] ' + text;
        log.appendChild(entry);
        requestAnimationFrame(function() { log.scrollTop = log.scrollHeight; });
    }

    function apoEscapeHtml(text) {
        if (!text) return '';
        var m = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, function(c) { return m[c]; });
    }

    function apoSleep(ms) {
        return new Promise(function(resolve) { setTimeout(resolve, ms); });
    }
})();
</script>

<script>
// ========== NO PEOPLE BUSINESSES MODAL IIFE ==========
(function() {
    var npBaseUrl = '<?php echo $base_url; ?>';
    var npCurrentListId = 0;
    var npCurrentPage = 1;
    var npTotalPages = 1;
    var npPerPage = 50;

    // Filter state
    var npActiveFilters = [];
    var npFreeformSearch = '';
    var npFilterMode = null;
    var npCurrentFilterField = null;
    var npDdActiveIndex = -1;
    var npFreeformTimer = null;

    var npFilterFields = [
        { key: 'business_name', label: 'Business Name' },
        { key: 'address', label: 'Address' },
        { key: 'gm_linked', label: 'Google Maps Linked', boolean: true, options: ['yes', 'no'] },
        { key: 'has_website', label: 'Has Website', boolean: true, options: ['yes', 'no'] }
    ];

    var npPrebuiltFilters = [
        { label: 'Google Maps Linked', field: 'gm_linked', values: ['yes'], boolean: true },
        { label: 'Not on Google Maps', field: 'gm_linked', values: ['no'], boolean: true },
        { label: 'Has Website', field: 'has_website', values: ['yes'], boolean: true },
        { label: 'No Website', field: 'has_website', values: ['no'], boolean: true }
    ];

    var npFilterInput = document.getElementById('np-filter-input');
    var npFilterDropdown = document.getElementById('np-filter-dropdown');

    function npEscapeHtml(text) {
        if (!text) return '';
        var m = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, function(c) { return m[c]; });
    }

    // ── Filter bar logic ──
    document.getElementById('np-filter-bar').addEventListener('click', function(e) {
        if (e.target.closest('.filter-chip-remove')) return;
        npFilterInput.focus();
    });

    npFilterInput.addEventListener('focus', function() { npShowFilterDropdown(); });

    npFilterInput.addEventListener('input', function() {
        var val = this.value;
        if (npFilterMode === 'value') { npCloseFilterDropdown(); }
        else {
            npShowFilterDropdown(val);
            clearTimeout(npFreeformTimer);
            npFreeformTimer = setTimeout(function() {
                var hadSearch = npFreeformSearch.length > 0;
                npFreeformSearch = val;
                if (!npFilterMode && (val.length > 0 || hadSearch)) { npCurrentPage = 1; npLoadPage(); }
            }, 400);
        }
    });

    npFilterInput.addEventListener('keydown', function(e) {
        var items = npFilterDropdown.querySelectorAll('.filter-dd-item');
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!npFilterDropdown.classList.contains('open')) { npShowFilterDropdown(); return; }
            npDdActiveIndex = Math.min(npDdActiveIndex + 1, items.length - 1); npUpdateDdActive(items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault(); npDdActiveIndex = Math.max(npDdActiveIndex - 1, -1); npUpdateDdActive(items);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (npFilterDropdown.classList.contains('open') && npDdActiveIndex >= 0 && items[npDdActiveIndex]) items[npDdActiveIndex].click();
            else if (npFilterMode === 'value' && this.value.trim()) npAddValueToFilter(this.value.trim());
            else if (!npFilterMode && this.value.trim()) { clearTimeout(npFreeformTimer); npFreeformSearch = this.value.trim(); npCurrentPage = 1; npLoadPage(); npCloseFilterDropdown(); }
        } else if (e.key === 'Escape') {
            if (npFilterMode === 'value') { npResetFilterInput(); }
            else npCloseFilterDropdown();
        } else if (e.key === 'Backspace' && this.value === '') {
            if (npActiveFilters.length > 0) { npActiveFilters.pop(); npRenderChips(); npCurrentPage = 1; npLoadPage(); }
        } else if ((e.key === ',' || e.key === 'Tab') && npFilterMode === 'value' && this.value.trim()) {
            e.preventDefault(); npAddValueToFilter(this.value.trim());
        }
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        var bar = document.getElementById('np-filter-bar');
        if (npFilterDropdown.classList.contains('open') && !bar.contains(e.target)) npCloseFilterDropdown();
    });

    function npShowFilterDropdown(query) {
        query = (query || '').toLowerCase().trim();
        if (npFilterMode === 'value') { npCloseFilterDropdown(); return; }
        var html = '';
        var matchingFields = npFilterFields.filter(function(f) { return !query || f.label.toLowerCase().indexOf(query) !== -1 || f.key.toLowerCase().indexOf(query) !== -1; });
        if (matchingFields.length > 0) {
            html += '<div class="filter-dd-section-label">Filter by</div>';
            matchingFields.forEach(function(f) {
                html += '<div class="filter-dd-item" data-action="select-field" data-field-key="' + f.key + '" data-field-label="' + npEscapeHtml(f.label) + '">'
                    + '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>'
                    + '<span>' + npEscapeHtml(f.label) + '</span></div>';
            });
        }
        var matchingPrebuilt = [];
        npPrebuiltFilters.forEach(function(p, origIdx) { if (!query || p.label.toLowerCase().indexOf(query) !== -1) matchingPrebuilt.push({ preset: p, origIdx: origIdx }); });
        if (matchingPrebuilt.length > 0) {
            html += '<div class="filter-dd-divider"></div><div class="filter-dd-section-label">Quick filters</div>';
            matchingPrebuilt.forEach(function(item) {
                var p = item.preset;
                html += '<div class="filter-dd-item" data-action="prebuilt" data-prebuilt-index="' + item.origIdx + '">'
                    + '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>'
                    + '<span>' + npEscapeHtml(p.label) + '</span><span class="filter-dd-item-desc">' + (p.boolean ? 'boolean' : p.values.length + ' values') + '</span></div>';
            });
        }
        if (!query) { html += '<div class="filter-dd-divider"></div><div class="filter-dd-hint">Type to search across all fields, or select a filter above</div>'; }
        if (html) {
            npFilterDropdown.innerHTML = html; npDdActiveIndex = -1; npFilterDropdown.classList.add('open');
            npFilterDropdown.querySelectorAll('.filter-dd-item').forEach(function(item) {
                item.addEventListener('click', function(e) {
                    e.stopPropagation();
                    if (this.dataset.action === 'select-field') npSelectFilterField(this.dataset.fieldKey, this.dataset.fieldLabel);
                    else if (this.dataset.action === 'prebuilt') npApplyPrebuiltFilter(parseInt(this.dataset.prebuiltIndex));
                });
            });
        } else npCloseFilterDropdown();
    }

    function npCloseFilterDropdown() { npFilterDropdown.classList.remove('open'); npDdActiveIndex = -1; }
    function npUpdateDdActive(items) {
        items.forEach(function(item, i) { item.classList.toggle('active', i === npDdActiveIndex); });
        if (npDdActiveIndex >= 0 && items[npDdActiveIndex]) items[npDdActiveIndex].scrollIntoView({ block: 'nearest' });
    }

    function npSelectFilterField(key, label) {
        var fieldDef = npFilterFields.find(function(f) { return f.key === key; });
        if (fieldDef && fieldDef.boolean) {
            npCurrentFilterField = { key: key, label: label };
            npFilterInput.value = '';
            npFilterInput.placeholder = 'Select ' + label + '...';
            var html = '<div class="filter-dd-section-label">' + npEscapeHtml(label) + '</div>';
            fieldDef.options.forEach(function(opt) {
                html += '<div class="filter-dd-item" data-action="bool-value" data-value="' + npEscapeHtml(opt) + '">'
                    + '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/>'
                    + (opt === 'yes' ? '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>' : '<path stroke-linecap="round" stroke-linejoin="round" d="M15 9l-6 6M9 9l6 6"/>')
                    + '</svg>'
                    + '<span>' + opt.charAt(0).toUpperCase() + opt.slice(1) + '</span></div>';
            });
            npFilterDropdown.innerHTML = html; npDdActiveIndex = -1; npFilterDropdown.classList.add('open');
            npFilterDropdown.querySelectorAll('.filter-dd-item').forEach(function(item) {
                item.addEventListener('click', function(e) {
                    e.stopPropagation();
                    npAddValueToFilter(this.dataset.value);
                });
            });
            return;
        }
        npFilterMode = 'value'; npCurrentFilterField = { key: key, label: label };
        npFilterInput.value = ''; npFilterInput.placeholder = 'Enter ' + label + ' value (use * for wildcards)...';
        npCloseFilterDropdown(); npFilterInput.focus();
    }

    function npResetFilterInput() {
        npFilterMode = null; npCurrentFilterField = null;
        npFilterInput.value = npFreeformSearch; npFilterInput.placeholder = 'Search/filter...';
        npCloseFilterDropdown();
    }

    function npAddValueToFilter(value) {
        if (!npCurrentFilterField) return;
        var fieldDef = npFilterFields.find(function(f) { return f.key === npCurrentFilterField.key; });
        var existing = npActiveFilters.find(function(f) { return f.field === npCurrentFilterField.key; });
        if (existing) {
            if (fieldDef && fieldDef.boolean) existing.values = [value];
            else if (existing.values.indexOf(value) === -1) existing.values.push(value);
        }
        else npActiveFilters.push({ field: npCurrentFilterField.key, label: npCurrentFilterField.label, values: [value] });
        npFilterMode = null; npCurrentFilterField = null;
        npFilterInput.value = ''; npFilterInput.placeholder = 'Search/filter...';
        npFreeformSearch = '';
        npRenderChips(); npCurrentPage = 1; npLoadPage(); npFilterInput.focus();
    }

    function npApplyPrebuiltFilter(index) {
        var preset = npPrebuiltFilters[index]; if (!preset) return;
        var existing = npActiveFilters.find(function(f) { return f.field === preset.field; });
        if (existing) { preset.values.forEach(function(v) { if (existing.values.indexOf(v) === -1) existing.values.push(v); }); }
        else { var fd = npFilterFields.find(function(f) { return f.key === preset.field; }); npActiveFilters.push({ field: preset.field, label: fd ? fd.label : preset.label, values: preset.values.slice() }); }
        npFilterInput.value = ''; npFreeformSearch = '';
        npCloseFilterDropdown(); npRenderChips(); npCurrentPage = 1; npLoadPage(); npFilterInput.focus();
    }

    function npRenderChips() {
        var container = document.getElementById('np-filter-chips'); var html = '';
        npActiveFilters.forEach(function(filter, fi) {
            var valuesText = filter.values.map(function(v) { return npEscapeHtml(v); }).join(' | ');
            html += '<div class="filter-chip" data-filter-index="' + fi + '"><span class="filter-chip-field">' + npEscapeHtml(filter.label) + ':</span><span class="filter-chip-values" title="' + npEscapeHtml(filter.values.join(' | ')) + '">' + valuesText + '</span><span class="filter-chip-remove" data-filter-index="' + fi + '">&times;</span></div>';
        });
        container.innerHTML = html;
        container.querySelectorAll('.filter-chip-remove').forEach(function(btn) {
            btn.addEventListener('click', function(e) { e.stopPropagation(); npActiveFilters.splice(parseInt(this.dataset.filterIndex), 1); npRenderChips(); npCurrentPage = 1; npLoadPage(); });
        });
    }

    function npBuildFilterParams() {
        var body = { list_id: npCurrentListId, page: npCurrentPage, per_page: npPerPage };
        if (npActiveFilters.length > 0) {
            body.filters = npActiveFilters.map(function(f) { return { field: f.field, values: f.values }; });
        }
        if (npFreeformSearch && npActiveFilters.length === 0) {
            body.search = npFreeformSearch;
        }
        return body;
    }

    // ── Data loading ──
    function npLoadPage() {
        document.getElementById('no-people-content').innerHTML =
            '<p style="color:var(--text-secondary);font-size:13px;margin:0;padding:16px;text-align:center">Loading...</p>';
        document.getElementById('no-people-pagination').style.display = 'none';

        fetch(npBaseUrl + 'api/directory-lists/no-people-businesses', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(npBuildFilterParams())
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) {
                document.getElementById('no-people-content').innerHTML =
                    '<p style="color:var(--danger-color);font-size:13px;margin:0;padding:16px">' + npEscapeHtml(data.error) + '</p>';
                return;
            }

            var total = data.total || 0;
            npTotalPages = data.total_pages || 1;
            npCurrentPage = data.page || 1;
            var businesses = data.businesses || [];

            if (total === 0) {
                document.getElementById('no-people-content').innerHTML =
                    '<p style="color:var(--text-secondary);font-size:13px;margin:0;padding:16px;text-align:center">'
                    + (npActiveFilters.length > 0 || npFreeformSearch ? 'No businesses match the current filters.' : 'All synced businesses have people.')
                    + '</p>';
                document.getElementById('no-people-pagination').style.display = 'none';
                return;
            }

            var thStyle = 'text-align:left;padding:10px 12px;font-weight:600;color:var(--text-secondary);font-size:11px;text-transform:uppercase;letter-spacing:0.5px;border-bottom:2px solid var(--border-color)';
            var html = '<div style="max-height:420px;overflow-y:auto">'
                + '<table style="width:100%;border-collapse:collapse;font-size:13px">'
                + '<thead><tr style="background:var(--light-bg,#f8fafc);position:sticky;top:0;z-index:1">'
                + '<th style="' + thStyle + ';padding-left:16px">Business Name</th>'
                + '<th style="' + thStyle + '">NZBN</th>'
                + '<th style="' + thStyle + '">Address</th>'
                + '<th style="' + thStyle + '">GM</th>'
                + '<th style="' + thStyle + ';padding-right:16px">Website</th>'
                + '</tr></thead><tbody>';

            for (var i = 0; i < businesses.length; i++) {
                var biz = businesses[i];
                var addr = biz.address || '';
                if (biz.postcode) addr += (addr ? ', ' : '') + biz.postcode;

                // Website with source badge
                var websiteHtml;
                if (biz.website) {
                    var srcBadge = '';
                    if (biz.website_source === 'Companies Office') {
                        srcBadge = '<span style="display:inline-block;font-size:9px;padding:1px 4px;border-radius:3px;background:#dbeafe;color:#1e40af;margin-left:4px;vertical-align:middle;font-weight:600">CO</span>';
                    } else if (biz.website_source === 'Google Maps') {
                        srcBadge = '<span style="display:inline-block;font-size:9px;padding:1px 4px;border-radius:3px;background:#fef3c7;color:#92400e;margin-left:4px;vertical-align:middle;font-weight:600">GM</span>';
                    }
                    websiteHtml = '<a href="' + npEscapeHtml(biz.website) + '" target="_blank" onclick="event.stopPropagation()" style="color:#3b82f6;text-decoration:none">'
                        + npEscapeHtml(biz.website.replace(/^https?:\/\/(www\.)?/, '').replace(/\/$/, '')) + '</a>' + srcBadge;
                } else {
                    websiteHtml = '<span style="color:var(--text-secondary)">\u2014</span>';
                }

                // Google Maps linked indicator
                var gmHtml = biz.gm_linked
                    ? '<span title="Linked to Google Maps" style="color:#16a34a;font-size:16px">\u2714</span>'
                    : '<span style="color:var(--text-secondary)">\u2014</span>';

                html += '<tr style="border-bottom:1px solid var(--border-color);transition:background 0.15s" '
                    + 'onmouseover="this.style.background=\'var(--light-bg,#f8fafc)\'" onmouseout="this.style.background=\'\'">'
                    + '<td style="padding:10px 16px"><div style="font-weight:500;color:var(--text-primary)" data-biz-nzbn="' + npEscapeHtml(biz.nzbn || '') + '">' + npEscapeHtml(biz.business_name) + '</div></td>'
                    + '<td style="padding:10px 12px;color:var(--text-secondary);font-family:monospace;font-size:12px">' + npEscapeHtml(biz.nzbn || '\u2014') + '</td>'
                    + '<td style="padding:10px 12px;color:var(--text-secondary);font-size:12px">' + npEscapeHtml(addr || '\u2014') + '</td>'
                    + '<td style="padding:10px 12px;text-align:center">' + gmHtml + '</td>'
                    + '<td style="padding:10px 12px;padding-right:16px;font-size:12px">' + websiteHtml + '</td>'
                    + '</tr>';
            }

            html += '</tbody></table></div>';
            document.getElementById('no-people-content').innerHTML = html;

            // Update pagination
            var from = ((npCurrentPage - 1) * npPerPage) + 1;
            var to = Math.min(npCurrentPage * npPerPage, total);
            document.getElementById('np-page-info').textContent = 'Showing ' + from.toLocaleString() + ' \u2013 ' + to.toLocaleString() + ' of ' + total.toLocaleString();
            document.getElementById('np-page-input').value = npCurrentPage;
            document.getElementById('np-page-input').max = npTotalPages;
            document.getElementById('np-page-total').textContent = npTotalPages;
            document.getElementById('np-btn-first').disabled = (npCurrentPage <= 1);
            document.getElementById('np-btn-prev').disabled = (npCurrentPage <= 1);
            document.getElementById('np-btn-next').disabled = (npCurrentPage >= npTotalPages);
            document.getElementById('np-btn-last').disabled = (npCurrentPage >= npTotalPages);
            document.getElementById('no-people-pagination').style.display = '';
        })
        .catch(function(err) {
            document.getElementById('no-people-content').innerHTML =
                '<p style="color:var(--danger-color);font-size:13px;margin:0;padding:16px">Failed to load: ' + npEscapeHtml(err.message) + '</p>';
        });
    }

    // Pagination event listeners
    document.getElementById('np-btn-first').addEventListener('click', function() { npCurrentPage = 1; npLoadPage(); });
    document.getElementById('np-btn-prev').addEventListener('click', function() { if (npCurrentPage > 1) { npCurrentPage--; npLoadPage(); } });
    document.getElementById('np-btn-next').addEventListener('click', function() { if (npCurrentPage < npTotalPages) { npCurrentPage++; npLoadPage(); } });
    document.getElementById('np-btn-last').addEventListener('click', function() { npCurrentPage = npTotalPages; npLoadPage(); });

    document.getElementById('np-per-page').addEventListener('change', function() {
        npPerPage = parseInt(this.value);
        npCurrentPage = 1;
        npLoadPage();
    });

    var npPageInput = document.getElementById('np-page-input');
    npPageInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            var val = parseInt(this.value);
            if (val >= 1 && val <= npTotalPages && val !== npCurrentPage) {
                npCurrentPage = val;
                npLoadPage();
            } else {
                this.value = npCurrentPage;
            }
        }
    });
    npPageInput.addEventListener('blur', function() {
        var val = parseInt(this.value);
        if (val >= 1 && val <= npTotalPages && val !== npCurrentPage) {
            npCurrentPage = val;
            npLoadPage();
        } else {
            this.value = npCurrentPage;
        }
    });

    window.openNoPeopleModal = function(listId, listName) {
        npCurrentListId = listId;
        npCurrentPage = 1;
        npActiveFilters = [];
        npFreeformSearch = '';
        npFilterMode = null;
        npCurrentFilterField = null;
        npFilterInput.value = '';
        npFilterInput.placeholder = 'Search/filter...';
        npRenderChips();
        document.getElementById('np-per-page').value = npPerPage;
        document.getElementById('no-people-title').textContent = 'No People in Apollo \u2014 ' + listName;
        document.getElementById('no-people-modal').classList.add('active');
        npLoadPage();
    };

    window.closeNoPeopleModal = function() {
        document.getElementById('no-people-modal').classList.remove('active');
    };
})();
</script>

<script>
// ========== APOLLO BUSINESSES MODAL IIFE ==========
(function() {
    var abBaseUrl = '<?php echo $base_url; ?>';
    var abCurrentListName = '';
    var abCurrentApolloId = '';

    function abEscapeHtml(text) {
        if (!text) return '';
        var m = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, function(c) { return m[c]; });
    }

    // ---- Open modal ----
    window.openApolloBusinessesModal = function(listId, listName) {
        abCurrentListName = listName;
        document.getElementById('apollo-biz-title').textContent = 'Apollo Businesses \u2014 ' + listName;
        document.getElementById('apollo-biz-list-view').style.display = '';
        document.getElementById('apollo-biz-detail-view').style.display = 'none';
        document.getElementById('apollo-biz-content').innerHTML =
            '<p style="color:var(--text-secondary);font-size:13px;margin:0;padding:16px;text-align:center">Loading synced businesses...</p>';
        document.getElementById('apollo-biz-modal').classList.add('active');

        fetch(abBaseUrl + 'api/apollo/synced-businesses', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ list_id: listId })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) {
                document.getElementById('apollo-biz-content').innerHTML =
                    '<p style="color:var(--danger-color);font-size:13px;margin:0;padding:16px">' + abEscapeHtml(data.error) + '</p>';
                return;
            }

            var businesses = data.businesses || [];
            if (businesses.length === 0) {
                document.getElementById('apollo-biz-content').innerHTML =
                    '<p style="color:var(--text-secondary);font-size:13px;margin:0;padding:16px;text-align:center">No businesses have been synced to Apollo yet.</p>';
                return;
            }

            var thStyle = 'text-align:left;padding:10px 12px;font-weight:600;color:var(--text-secondary);font-size:11px;text-transform:uppercase;letter-spacing:0.5px;border-bottom:2px solid var(--border-color)';
            var html = '<div style="max-height:460px;overflow-y:auto">'
                + '<table style="width:100%;border-collapse:collapse;font-size:13px">'
                + '<thead><tr style="background:var(--light-bg,#f8fafc);position:sticky;top:0;z-index:1">'
                + '<th style="' + thStyle + ';padding-left:16px">Business Name</th>'
                + '<th style="' + thStyle + '">NZBN</th>'
                + '<th style="' + thStyle + '">Apollo ID</th>'
                + '<th style="' + thStyle + ';padding-right:16px">Website</th>'
                + '</tr></thead><tbody>';

            for (var i = 0; i < businesses.length; i++) {
                var biz = businesses[i];
                var websiteHtml = biz.website
                    ? '<a href="' + abEscapeHtml(biz.website) + '" target="_blank" onclick="event.stopPropagation()" style="color:#3b82f6;text-decoration:none">' + abEscapeHtml(biz.website.replace(/^https?:\/\/(www\.)?/, '').replace(/\/$/, '')) + '</a>'
                    : '<span style="color:var(--text-secondary)">\u2014</span>';
                html += '<tr style="cursor:pointer;border-bottom:1px solid var(--border-color);transition:background 0.15s" '
                    + 'onmouseover="this.style.background=\'var(--light-bg,#f8fafc)\'" onmouseout="this.style.background=\'\'" '
                    + 'onclick="viewApolloAccount(\'' + abEscapeHtml(biz.apollo_id) + '\', \'' + abEscapeHtml(biz.business_name).replace(/'/g, "\\'") + '\')">'
                    + '<td style="padding:10px 16px"><div style="font-weight:500;color:var(--text-primary)" data-biz-nzbn="' + abEscapeHtml(biz.nzbn || '') + '">' + abEscapeHtml(biz.business_name) + '</div>'
                    + '<div style="font-size:11px;color:var(--text-secondary);margin-top:2px">' + abEscapeHtml(biz.address || '') + '</div></td>'
                    + '<td style="padding:10px 12px;color:var(--text-secondary);font-family:monospace;font-size:12px">' + abEscapeHtml(biz.nzbn || '\u2014') + '</td>'
                    + '<td style="padding:10px 12px;color:var(--text-secondary);font-family:monospace;font-size:11px">' + abEscapeHtml(biz.apollo_id || '\u2014') + '</td>'
                    + '<td style="padding:10px 12px;padding-right:16px;font-size:12px">' + websiteHtml + '</td>'
                    + '</tr>';
            }

            html += '</tbody></table></div>';
            document.getElementById('apollo-biz-content').innerHTML = html;
        })
        .catch(function(err) {
            document.getElementById('apollo-biz-content').innerHTML =
                '<p style="color:var(--danger-color);font-size:13px;margin:0;padding:16px">Failed to load: ' + abEscapeHtml(err.message) + '</p>';
        });
    };

    // ---- Close modal ----
    window.closeApolloBizModal = function() {
        document.getElementById('apollo-biz-modal').classList.remove('active');
    };

    // ---- View account detail ----
    window.viewApolloAccount = function(apolloId, businessName) {
        abCurrentApolloId = apolloId;
        document.getElementById('apollo-biz-list-view').style.display = 'none';
        document.getElementById('apollo-biz-detail-view').style.display = '';
        document.getElementById('apollo-biz-title').textContent = businessName;
        document.getElementById('apollo-biz-detail-content').innerHTML =
            '<p style="color:var(--text-secondary);font-size:13px;text-align:center;margin:0">Loading account details from Apollo...</p>';

        fetch(abBaseUrl + 'api/apollo/account-detail', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ apollo_id: apolloId })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) {
                document.getElementById('apollo-biz-detail-content').innerHTML =
                    '<p style="color:var(--danger-color);font-size:13px;text-align:center;margin:0">' + abEscapeHtml(data.error) + '</p>';
                return;
            }

            var acc = data.account || {};
            var html = '<div class="apollo-detail-grid">';

            var fields = [
                ['Name', acc.name],
                ['Domain', acc.domain ? '<a href="https://' + abEscapeHtml(acc.domain) + '" target="_blank">' + abEscapeHtml(acc.domain) + '</a>' : null],
                ['Website', acc.website_url ? '<a href="' + abEscapeHtml(acc.website_url) + '" target="_blank">' + abEscapeHtml(acc.website_url) + '</a>' : null],
                ['Phone', acc.phone],
                ['Industry', acc.industry],
                ['Keywords', Array.isArray(acc.keywords) ? acc.keywords.join(', ') : acc.keywords],
                ['Employees', acc.estimated_num_employees != null ? acc.estimated_num_employees.toLocaleString() : null],
                ['Annual Revenue', acc.annual_revenue_printed],
                ['Founded', acc.founded_year],
                ['Address', formatAddress(acc)],
                ['City', acc.city],
                ['State', acc.state],
                ['Country', acc.country],
                ['Postal Code', acc.postal_code],
                ['LinkedIn', acc.linkedin_url ? '<a href="' + abEscapeHtml(acc.linkedin_url) + '" target="_blank">' + abEscapeHtml(acc.linkedin_url) + '</a>' : null],
                ['Facebook', acc.facebook_url ? '<a href="' + abEscapeHtml(acc.facebook_url) + '" target="_blank">' + abEscapeHtml(acc.facebook_url) + '</a>' : null],
                ['Twitter', acc.twitter_url ? '<a href="' + abEscapeHtml(acc.twitter_url) + '" target="_blank">' + abEscapeHtml(acc.twitter_url) + '</a>' : null],
                ['Labels', Array.isArray(acc.label_names) ? acc.label_names.join(', ') : (Array.isArray(acc.labels) ? acc.labels.map(function(l) { return l.name || l; }).join(', ') : null)],
                ['Apollo ID', '<span style="font-family:monospace;font-size:11px;color:var(--text-secondary)">' + abEscapeHtml(acc.id) + '</span>'],
            ];

            for (var i = 0; i < fields.length; i++) {
                var val = fields[i][1];
                if (val === null || val === undefined || val === '') continue;
                html += '<div class="apollo-detail-label">' + abEscapeHtml(fields[i][0]) + '</div>';
                html += '<div class="apollo-detail-value">' + val + '</div>';
            }

            html += '</div>';

            // Contact search section
            html += '<div style="margin-top:24px;border-top:1px solid var(--border-color);padding-top:16px">'
                + '<div style="margin-bottom:12px"><span style="font-size:12px;font-weight:600;color:var(--text-secondary);text-transform:uppercase;letter-spacing:0.5px">Contact Search</span></div>'
                + '<div style="display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap;margin-bottom:12px">'
                + '<div style="flex:2;min-width:180px">'
                + '<label style="display:block;font-size:11px;font-weight:500;color:var(--text-secondary);margin-bottom:4px">Titles (comma-separated)</label>'
                + '<input type="text" id="ab-contact-titles" value="manager, director, owner, CEO, managing director" style="width:100%;padding:6px 10px;border:1px solid var(--border-color);border-radius:6px;font-size:13px;background:var(--card-bg);color:var(--text-primary);box-sizing:border-box">'
                + '</div>'
                + '<div style="flex:1;min-width:120px">'
                + '<label style="display:block;font-size:11px;font-weight:500;color:var(--text-secondary);margin-bottom:4px">Location</label>'
                + '<input type="text" id="ab-contact-location" value="Auckland" style="width:100%;padding:6px 10px;border:1px solid var(--border-color);border-radius:6px;font-size:13px;background:var(--card-bg);color:var(--text-primary);box-sizing:border-box">'
                + '</div>'
                + '<button class="btn btn-apollo btn-sm" onclick="abSearchContacts()" id="ab-contact-go-btn" style="white-space:nowrap;height:33px">'
                + '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>'
                + ' Search'
                + '</button>'
                + '</div>'
                + '<div id="ab-contact-results"></div>'
                + '</div>';

            // Raw API response
            html += '<div style="margin-top:24px;border-top:1px solid var(--border-color);padding-top:16px">'
                + '<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">'
                + '<span style="font-size:12px;font-weight:600;color:var(--text-secondary);text-transform:uppercase;letter-spacing:0.5px">Raw Apollo API Response</span>'
                + '</div>'
                + '<pre style="background:#0f172a;color:#e2e8f0;border-radius:8px;padding:14px;font-size:11px;line-height:1.5;overflow:auto;max-height:400px;margin:0;white-space:pre-wrap;word-break:break-word">'
                + abEscapeHtml(JSON.stringify(acc, null, 2))
                + '</pre>'
                + '</div>';

            document.getElementById('apollo-biz-detail-content').innerHTML = html;
        })
        .catch(function(err) {
            document.getElementById('apollo-biz-detail-content').innerHTML =
                '<p style="color:var(--danger-color);font-size:13px;text-align:center;margin:0">Failed: ' + abEscapeHtml(err.message) + '</p>';
        });
    };

    // ---- Contact search ----
    window.abSearchContacts = function(page) {
        page = page || 1;
        var titlesInput = document.getElementById('ab-contact-titles');
        var locationInput = document.getElementById('ab-contact-location');
        var resultsDiv = document.getElementById('ab-contact-results');
        var goBtn = document.getElementById('ab-contact-go-btn');

        if (!titlesInput || !resultsDiv) return;

        var titles = titlesInput.value.split(',').map(function(t) { return t.trim(); }).filter(function(t) { return t.length > 0; });
        var location = locationInput ? locationInput.value.trim() : '';
        var locations = location ? [location] : [];

        goBtn.disabled = true;
        goBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px;animation:spin 1s linear infinite"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg> Searching...';
        resultsDiv.innerHTML = '<p style="color:var(--text-secondary);font-size:13px;text-align:center;margin:8px 0">Searching Apollo for contacts...</p>';

        fetch(abBaseUrl + 'api/apollo/search-contacts', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                apollo_account_id: abCurrentApolloId,
                person_titles: titles,
                person_locations: locations,
                page: page,
                per_page: 25
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            goBtn.disabled = false;
            goBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg> Search';

            if (!data.success) {
                resultsDiv.innerHTML = '<p style="color:var(--danger-color);font-size:13px;margin:8px 0">' + abEscapeHtml(data.error) + '</p>';
                return;
            }

            var people = data.people || [];
            var total = data.total_entries || 0;
            var currentPage = data.page || 1;
            var perPage = data.per_page || 25;

            if (people.length === 0) {
                resultsDiv.innerHTML = '<p style="color:var(--text-secondary);font-size:13px;text-align:center;margin:8px 0">No contacts found matching these criteria.</p>';
                return;
            }

            var showingFrom = ((currentPage - 1) * perPage) + 1;
            var showingTo = Math.min(currentPage * perPage, total);

            var html = '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">'
                + '<span style="font-size:12px;color:var(--text-secondary)">' + total.toLocaleString() + ' contact' + (total !== 1 ? 's' : '') + ' found</span>'
                + '<span style="font-size:11px;color:var(--text-secondary)">Showing ' + showingFrom + '\u2013' + showingTo + ' of ' + total.toLocaleString() + '</span>'
                + '</div>';

            html += '<div style="max-height:300px;overflow-y:auto;border:1px solid var(--border-color);border-radius:8px">'
                + '<table style="width:100%;border-collapse:collapse;font-size:12px">'
                + '<thead><tr style="background:var(--light-bg,#f8fafc);position:sticky;top:0;z-index:1">'
                + '<th style="text-align:left;padding:8px 12px;font-weight:600;color:var(--text-secondary);font-size:10px;text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border-color)">Name</th>'
                + '<th style="text-align:left;padding:8px 10px;font-weight:600;color:var(--text-secondary);font-size:10px;text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border-color)">Title</th>'
                + '<th style="text-align:left;padding:8px 10px;font-weight:600;color:var(--text-secondary);font-size:10px;text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border-color)">Location</th>'
                + '<th style="text-align:center;padding:8px 8px;font-weight:600;color:var(--text-secondary);font-size:10px;text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border-color)">Seniority</th>'
                + '<th style="text-align:center;padding:8px 8px;font-weight:600;color:var(--text-secondary);font-size:10px;text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border-color)">Email</th>'
                + '<th style="text-align:center;padding:8px 8px;font-weight:600;color:var(--text-secondary);font-size:10px;text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border-color)">Phone</th>'
                + '<th style="text-align:center;padding:8px 8px;font-weight:600;color:var(--text-secondary);font-size:10px;text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid var(--border-color)">LinkedIn</th>'
                + '</tr></thead><tbody>';

            for (var i = 0; i < people.length; i++) {
                var p = people[i];
                var loc = [p.city, p.state, p.country].filter(function(x) { return x; }).join(', ');
                var linkedinHtml = p.linkedin_url
                    ? '<a href="' + abEscapeHtml(p.linkedin_url) + '" target="_blank" title="View LinkedIn" style="color:#0a66c2;text-decoration:none"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:14px;height:14px"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg></a>'
                    : '<span style="color:var(--text-secondary);font-size:11px">\u2014</span>';

                var emailIcon = p.has_email
                    ? '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#34d399" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>'
                    : '<span style="color:var(--text-secondary);font-size:11px">\u2014</span>';

                var phoneIcon = (p.has_direct_phone === true || p.has_direct_phone === 'Yes')
                    ? '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#34d399" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>'
                    : '<span style="color:var(--text-secondary);font-size:11px">\u2014</span>';

                var seniorityBadge = p.seniority
                    ? '<span style="display:inline-block;padding:2px 6px;background:#fce7f3;color:#be185d;border-radius:4px;font-size:10px;font-weight:500;text-transform:capitalize">' + abEscapeHtml(p.seniority) + '</span>'
                    : '<span style="color:var(--text-secondary);font-size:11px">\u2014</span>';

                html += '<tr style="border-bottom:1px solid var(--border-color)">'
                    + '<td style="padding:8px 12px"><div style="font-weight:500;color:var(--text-primary)">' + abEscapeHtml(p.name || (p.first_name + ' ' + p.last_name)) + '</div></td>'
                    + '<td style="padding:8px 10px;color:var(--text-secondary)">' + abEscapeHtml(p.title || '\u2014') + '</td>'
                    + '<td style="padding:8px 10px;color:var(--text-secondary);font-size:11px">' + abEscapeHtml(loc || '\u2014') + '</td>'
                    + '<td style="padding:8px 8px;text-align:center">' + seniorityBadge + '</td>'
                    + '<td style="padding:8px 8px;text-align:center">' + emailIcon + '</td>'
                    + '<td style="padding:8px 8px;text-align:center">' + phoneIcon + '</td>'
                    + '<td style="padding:8px 8px;text-align:center">' + linkedinHtml + '</td>'
                    + '</tr>';
            }

            html += '</tbody></table></div>';

            // Pagination
            var totalPages = Math.ceil(total / perPage);
            if (totalPages > 1) {
                html += '<div style="display:flex;justify-content:center;gap:4px;margin-top:8px">';
                if (currentPage > 1) {
                    html += '<button class="btn btn-secondary btn-sm" style="padding:4px 8px;font-size:11px" onclick="abSearchContacts(' + (currentPage - 1) + ')">Previous</button>';
                }
                html += '<span style="padding:4px 8px;font-size:11px;color:var(--text-secondary)">Page ' + currentPage + ' of ' + totalPages + '</span>';
                if (currentPage < totalPages) {
                    html += '<button class="btn btn-secondary btn-sm" style="padding:4px 8px;font-size:11px" onclick="abSearchContacts(' + (currentPage + 1) + ')">Next</button>';
                }
                html += '</div>';
            }

            resultsDiv.innerHTML = html;
        })
        .catch(function(err) {
            goBtn.disabled = false;
            goBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg> Search';
            resultsDiv.innerHTML = '<p style="color:var(--danger-color);font-size:13px;margin:8px 0">Search failed: ' + abEscapeHtml(err.message) + '</p>';
        });
    };

    // ---- Back to list ----
    window.apolloBizBackToList = function() {
        document.getElementById('apollo-biz-list-view').style.display = '';
        document.getElementById('apollo-biz-detail-view').style.display = 'none';
        document.getElementById('apollo-biz-title').textContent = 'Apollo Businesses \u2014 ' + abCurrentListName;
    };

    function formatAddress(acc) {
        var parts = [];
        if (acc.raw_address) return acc.raw_address;
        if (acc.street_address) parts.push(acc.street_address);
        if (acc.city) parts.push(acc.city);
        if (acc.state) parts.push(acc.state);
        if (acc.postal_code) parts.push(acc.postal_code);
        if (acc.country) parts.push(acc.country);
        return parts.length > 0 ? abEscapeHtml(parts.join(', ')) : null;
    }
})();

// ========== Apollo People Sync IIFE ==========
(function() {
    var apsBaseUrl = '<?php echo $base_url; ?>';
    var apsListId = null;
    var apsListName = '';
    var apsIsSyncing = false;
    var apsStopRequested = false;
    var apsSessionTotal = 0;
    var apsSessionProcessed = 0;
    var apsSessionPeople = 0;

    function apsEscapeHtml(text) {
        if (!text) return '';
        var m = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, function(c) { return m[c]; });
    }

    function apsAddLogEntry(text, type) {
        var log = document.getElementById('aps-log');
        var entry = document.createElement('div');
        entry.className = 'log-entry log-' + type;
        var timestamp = new Date().toLocaleTimeString();
        entry.textContent = '[' + timestamp + '] ' + text;
        log.appendChild(entry);
        requestAnimationFrame(function() { log.scrollTop = log.scrollHeight; });
    }

    function apsSleep(ms) {
        return new Promise(function(resolve) { setTimeout(resolve, ms); });
    }

    // ---- Open modal ----
    window.openApolloPeopleSyncModal = function(listId, listName) {
        apsListId = listId;
        apsListName = listName;
        apsIsSyncing = false;
        apsStopRequested = false;
        apsSessionTotal = 0;
        apsSessionProcessed = 0;
        apsSessionPeople = 0;

        document.getElementById('aps-setup').style.display = '';
        document.getElementById('aps-running').style.display = 'none';
        document.getElementById('aps-status-content').innerHTML =
            '<p style="color:var(--text-secondary);font-size:13px;text-align:center;margin:0">Loading people sync status...</p>';
        document.getElementById('aps-setup-actions').style.display = 'none';
        document.getElementById('aps-modal-title').textContent = 'Apollo.io People Sync \u2014 ' + listName;
        document.getElementById('aps-log').innerHTML = '';
        document.getElementById('aps-current-biz').innerHTML = '';
        document.getElementById('apollo-people-sync-modal').classList.add('active');

        apsCheckStatus();
    };

    // ---- Check status ----
    function apsCheckStatus() {
        fetch(apsBaseUrl + 'api/apollo/people-sync-status', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ list_id: apsListId })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) {
                document.getElementById('aps-status-content').innerHTML =
                    '<p style="color:var(--danger-color);font-size:13px;text-align:center;margin:0">' + apsEscapeHtml(data.error) + '</p>';
                return;
            }
            apsSessionTotal = data.pending_count;
            apsRenderStatus(data);
        })
        .catch(function(err) {
            document.getElementById('aps-status-content').innerHTML =
                '<p style="color:var(--danger-color);font-size:13px;text-align:center;margin:0">' + apsEscapeHtml(err.message) + '</p>';
        });
    }

    // ---- Render status ----
    function apsRenderStatus(data) {
        var html = '<div style="text-align:center">';
        var actionsEl = document.getElementById('aps-setup-actions');

        if (data.pending_count > 0) {
            html += '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#8b5cf6" style="width:48px;height:48px;margin-bottom:12px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>'
                + '<h3 style="font-size:16px;font-weight:700;margin:0 0 8px">People Sync</h3>'
                + '<div style="display:flex;justify-content:center;gap:24px;margin-bottom:8px">'
                + '<div><span style="font-size:28px;font-weight:800;color:#8b5cf6">' + data.pending_count.toLocaleString() + '</span><br><span style="font-size:12px;color:var(--text-secondary)">Businesses pending</span></div>'
                + '<div><span style="font-size:28px;font-weight:800;color:var(--text-secondary)">' + data.total_synced.toLocaleString() + '</span><br><span style="font-size:12px;color:var(--text-secondary)">Total in Apollo</span></div>'
                + '</div>';
            actionsEl.style.display = '';
        } else {
            html += '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="#34d399" style="width:48px;height:48px;margin-bottom:12px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>'
                + '<h3 style="font-size:16px;font-weight:700;margin:0 0 8px">People Sync Complete</h3>'
                + '<p style="font-size:14px;font-weight:600;color:#34d399;margin:0">All ' + data.total_synced.toLocaleString() + ' businesses have been synced!</p>';
            actionsEl.style.display = 'none';
        }

        html += '</div>';
        document.getElementById('aps-status-content').innerHTML = html;
    }

    // ---- Start sync ----
    window.startApolloPeopleSync = function() {
        if (!apsListId) return;

        var city = document.getElementById('aps-city').value.trim();
        var country = document.getElementById('aps-country').value.trim();

        apsIsSyncing = true;
        apsStopRequested = false;
        apsSessionProcessed = 0;
        apsSessionPeople = 0;

        document.getElementById('aps-setup').style.display = 'none';
        document.getElementById('aps-running').style.display = '';
        document.getElementById('aps-modal-title').textContent = 'Syncing People from Apollo.io';
        document.getElementById('aps-running-pct').textContent = '0.0%';
        document.getElementById('aps-running-label').textContent = 'Starting people sync...';
        document.getElementById('aps-log').innerHTML = '';
        document.getElementById('aps-current-biz').innerHTML = '';
        document.getElementById('aps-stop-btn').textContent = 'Stop';
        document.getElementById('aps-stop-btn').className = 'btn btn-danger btn-sm';
        document.getElementById('aps-stop-btn').onclick = stopApolloPeopleSync;

        var locationParts = [city, country].filter(function(s) { return s; });
        var locations = locationParts.length > 0 ? [locationParts.join(', ')] : [];

        apsAddLogEntry('Starting people sync for ' + apsSessionTotal.toLocaleString() + ' businesses', 'info');
        if (locations.length > 0) {
            apsAddLogEntry('Location filter: ' + locations[0], 'info');
        }

        apsRunSyncLoop(locations);
    };

    // ---- Main sync loop ----
    async function apsRunSyncLoop(personLocations) {
        while (!apsStopRequested) {
            try {
                var resp = await fetch(apsBaseUrl + 'api/apollo/people-sync-next', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        list_id: apsListId,
                        person_locations: personLocations
                    })
                });

                var data = await resp.json();

                if (!data.success) {
                    apsAddLogEntry('Error: ' + (data.error || 'Unknown error'), 'failed');
                    if (resp.status >= 500) {
                        apsAddLogEntry('Retrying in 3s...', 'warning');
                        await apsSleep(3000);
                        continue;
                    }
                    break;
                }

                if (data.complete) {
                    apsAddLogEntry('People sync complete! ' + apsSessionProcessed.toLocaleString() + ' businesses processed, ' + apsSessionPeople.toLocaleString() + ' people synced.', 'success');
                    break;
                }

                apsSessionProcessed++;
                apsSessionPeople += (data.people_found || 0);

                // Render current business card with fade
                apsRenderBusinessCard(data);

                // Log entry
                var orgNote = data.organization_id ? ' (org:' + data.organization_id + ')' : ' (no org ID, used acct:' + data.account_id + ')';
                apsAddLogEntry(data.business_name + ' \u2014 ' + (data.people_found || 0) + ' people synced' + orgNote, data.people_found > 0 ? 'success' : 'info');

                // Update progress
                var pct = apsSessionTotal > 0 ? ((apsSessionProcessed / apsSessionTotal) * 100).toFixed(1) : '0.0';
                document.getElementById('aps-running-pct').textContent = pct + '%';
                document.getElementById('aps-running-label').textContent =
                    apsSessionProcessed.toLocaleString() + ' of ' + apsSessionTotal.toLocaleString() + ' businesses \u2014 '
                    + apsSessionPeople.toLocaleString() + ' people synced';

            } catch (err) {
                apsAddLogEntry('Network error: ' + err.message, 'failed');
                apsAddLogEntry('Retrying in 5s...', 'warning');
                await apsSleep(5000);
            }
        }

        apsFinishSync(!apsStopRequested);
    }

    // ---- Render business card with fade ----
    function apsRenderBusinessCard(data) {
        var container = document.getElementById('aps-current-biz');
        var existing = container.querySelector('.aps-biz-card');

        var logoHtml;
        if (data.logo_url) {
            logoHtml = '<img class="aps-logo" src="' + apsEscapeHtml(data.logo_url) + '" alt="" onerror="this.style.display=\'none\'">';
        } else {
            logoHtml = '<div class="aps-logo-placeholder"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:20px;height:20px;color:var(--text-secondary)"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5.5M9 21H3.5m0 0V5" /></svg></div>';
        }

        var metaParts = [];
        if (data.industry) metaParts.push(apsEscapeHtml(data.industry));
        if (data.business_address) metaParts.push(apsEscapeHtml(data.business_address));

        var descHtml = '';
        if (data.short_description) {
            var desc = data.short_description;
            if (desc.length > 120) desc = desc.substring(0, 120) + '...';
            descHtml = '<p class="aps-biz-meta" style="margin-top:4px;font-style:italic">' + apsEscapeHtml(desc) + '</p>';
        }

        var cardHtml = '<div class="aps-biz-card" style="opacity:0">'
            + logoHtml
            + '<div class="aps-biz-info">'
            + '<p class="aps-biz-name">' + apsEscapeHtml(data.business_name) + '</p>'
            + '<p class="aps-biz-meta">' + (metaParts.join(' \u00b7 ') || '') + '</p>'
            + descHtml
            + '<div class="aps-people-badge">'
            + '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:12px;height:12px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>'
            + (data.people_found || 0) + ' people'
            + '</div>'
            + '</div>'
            + '</div>';

        if (existing) {
            existing.classList.add('aps-fade-out');
            setTimeout(function() {
                container.innerHTML = cardHtml;
                var newCard = container.querySelector('.aps-biz-card');
                if (newCard) {
                    requestAnimationFrame(function() { newCard.style.opacity = '1'; });
                }
            }, 300);
        } else {
            container.innerHTML = cardHtml;
            var newCard = container.querySelector('.aps-biz-card');
            if (newCard) {
                requestAnimationFrame(function() { newCard.style.opacity = '1'; });
            }
        }
    }

    // ---- Finish sync ----
    function apsFinishSync(success) {
        apsIsSyncing = false;

        if (success) {
            document.getElementById('aps-modal-title').textContent = 'People Sync Complete';
            document.getElementById('aps-running-pct').textContent = '100%';
        } else if (apsStopRequested) {
            document.getElementById('aps-modal-title').textContent = 'People Sync Stopped';
        } else {
            document.getElementById('aps-modal-title').textContent = 'People Sync Error';
        }

        document.getElementById('aps-running-label').textContent =
            apsSessionProcessed.toLocaleString() + ' businesses, ' + apsSessionPeople.toLocaleString() + ' people synced';
        document.getElementById('aps-stop-btn').textContent = 'Close';
        document.getElementById('aps-stop-btn').className = 'btn btn-primary btn-sm';
        document.getElementById('aps-stop-btn').onclick = closeApolloPeopleSyncModal;
    }

    // ---- Stop sync ----
    window.stopApolloPeopleSync = function() {
        if (apsIsSyncing) {
            apsStopRequested = true;
            apsAddLogEntry('Stop requested, finishing current business...', 'warning');
        } else {
            closeApolloPeopleSyncModal();
        }
    };

    // ---- Close modal ----
    window.closeApolloPeopleSyncModal = async function() {
        if (apsIsSyncing) {
            if (!await AppUI.confirm('People sync is running. Are you sure you want to close?')) return;
            apsStopRequested = true;
            apsIsSyncing = false;
        }
        document.getElementById('apollo-people-sync-modal').classList.remove('active');
        if (typeof loadLists === 'function') loadLists();
    };

    // ========== TAB SWITCHING ==========
    window.apsSwitchTab = function(tab) {
        var syncTab = document.getElementById('aps-tab-sync');
        var resyncTab = document.getElementById('aps-tab-resync');
        var syncContent = document.getElementById('aps-tab-sync-content');
        var resyncContent = document.getElementById('aps-tab-resync-content');

        if (tab === 'sync') {
            syncTab.style.borderBottomColor = '#8b5cf6';
            syncTab.style.color = '#8b5cf6';
            resyncTab.style.borderBottomColor = 'transparent';
            resyncTab.style.color = 'var(--text-secondary)';
            syncContent.style.display = '';
            resyncContent.style.display = 'none';
        } else {
            syncTab.style.borderBottomColor = 'transparent';
            syncTab.style.color = 'var(--text-secondary)';
            resyncTab.style.borderBottomColor = '#8b5cf6';
            resyncTab.style.color = '#8b5cf6';
            syncContent.style.display = 'none';
            resyncContent.style.display = '';
        }
    };

    // ========== RE-SYNC TAB ==========
    var resyncSearchTimer = null;
    var resyncSelectedBiz = null;

    var resyncSearchInput = document.getElementById('aps-resync-search');

    resyncSearchInput.addEventListener('input', function() {
        var val = this.value.trim();
        clearTimeout(resyncSearchTimer);
        if (val.length < 2) {
            document.getElementById('aps-resync-list').innerHTML =
                '<p style="color:var(--text-secondary);font-size:13px;text-align:center;padding:20px;margin:0">Type at least 2 characters to search</p>';
            document.getElementById('aps-resync-detail').style.display = 'none';
            resyncSelectedBiz = null;
            return;
        }
        resyncSearchTimer = setTimeout(function() { resyncSearch(val); }, 300);
    });

    function resyncSearch(query) {
        if (!apsListId) return;
        document.getElementById('aps-resync-list').innerHTML =
            '<p style="color:var(--text-secondary);font-size:13px;text-align:center;padding:16px;margin:0">Searching...</p>';

        fetch(apsBaseUrl + 'api/apollo/resync-search', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ list_id: apsListId, search: query })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) {
                document.getElementById('aps-resync-list').innerHTML =
                    '<p style="color:var(--danger-color);font-size:13px;padding:16px;margin:0">' + apsEscapeHtml(data.error) + '</p>';
                return;
            }

            var businesses = data.businesses || [];
            if (businesses.length === 0) {
                document.getElementById('aps-resync-list').innerHTML =
                    '<p style="color:var(--text-secondary);font-size:13px;text-align:center;padding:20px;margin:0">No businesses found</p>';
                return;
            }

            var html = '';
            for (var i = 0; i < businesses.length; i++) {
                var biz = businesses[i];
                var syncDate = biz.last_synced ? biz.last_synced.substring(0, 10) : 'never';
                html += '<div class="aps-resync-row" data-index="' + i + '" style="padding:10px 14px;border-bottom:1px solid var(--border-color);cursor:pointer;transition:background 0.15s" '
                    + 'onmouseover="this.style.background=\'var(--light-bg,#f8fafc)\'" onmouseout="if(!this.classList.contains(\'selected\'))this.style.background=\'\'">'
                    + '<div style="display:flex;justify-content:space-between;align-items:center">'
                    + '<div>'
                    + '<div style="font-weight:500;font-size:13px" data-biz-nzbn="' + apsEscapeHtml(biz.nzbn) + '">' + apsEscapeHtml(biz.business_name) + '</div>'
                    + '<div style="font-size:11px;color:var(--text-secondary);margin-top:2px">' + apsEscapeHtml(biz.address || '') + '</div>'
                    + '</div>'
                    + '<div style="text-align:right;white-space:nowrap">'
                    + '<div style="font-size:12px"><span style="font-weight:600">' + biz.people_count + '</span> people'
                    + (biz.enriched_count > 0 ? ' <span style="color:#16a34a;font-weight:600">(' + biz.enriched_count + ' enriched)</span>' : '')
                    + '</div>'
                    + '<div style="font-size:10px;color:var(--text-secondary)">Synced: ' + apsEscapeHtml(syncDate) + '</div>'
                    + '</div>'
                    + '</div>'
                    + '</div>';
            }
            document.getElementById('aps-resync-list').innerHTML = html;

            // Bind click events
            document.querySelectorAll('.aps-resync-row').forEach(function(row) {
                row.addEventListener('click', function() {
                    var idx = parseInt(this.dataset.index);
                    resyncSelectBusiness(businesses[idx], this);
                });
            });
        })
        .catch(function(err) {
            document.getElementById('aps-resync-list').innerHTML =
                '<p style="color:var(--danger-color);font-size:13px;padding:16px;margin:0">' + apsEscapeHtml(err.message) + '</p>';
        });
    }

    function resyncSelectBusiness(biz, rowEl) {
        resyncSelectedBiz = biz;

        // Highlight selected row
        document.querySelectorAll('.aps-resync-row').forEach(function(r) {
            r.classList.remove('selected');
            r.style.background = '';
        });
        rowEl.classList.add('selected');
        rowEl.style.background = 'var(--light-bg,#f8fafc)';

        // Show detail panel
        var detail = document.getElementById('aps-resync-detail');
        detail.style.display = '';

        var detailContent = document.getElementById('aps-resync-detail-content');
        detailContent.innerHTML = '<p style="color:var(--text-secondary);font-size:13px;text-align:center;margin:0;padding:16px">Loading people...</p>';

        // Fetch existing people
        fetch(apsBaseUrl + 'api/apollo/resync-people', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ bdlb_id: biz.bdlb_id })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) {
                detailContent.innerHTML = '<p style="color:var(--danger-color);font-size:13px;margin:0;padding:16px">' + apsEscapeHtml(data.error) + '</p>';
                return;
            }
            resyncRenderDetail(biz, data.people || []);
        })
        .catch(function(err) {
            detailContent.innerHTML = '<p style="color:var(--danger-color);font-size:13px;margin:0;padding:16px">' + apsEscapeHtml(err.message) + '</p>';
        });
    }

    function resyncRenderDetail(biz, people) {
        var enrichedCount = people.filter(function(p) { return p.enriched; }).length;
        var html = '<div style="padding:16px;background:var(--light-bg,#f8fafc);border-radius:10px;border:1px solid var(--border-color)">'
            + '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">'
            + '<div>'
            + '<h4 style="margin:0;font-size:14px">' + apsEscapeHtml(biz.business_name) + '</h4>'
            + '<div style="font-size:12px;color:var(--text-secondary);margin-top:2px">' + apsEscapeHtml(biz.address || '') + '</div>'
            + '</div>'
            + '<button class="btn btn-apollo btn-sm" id="aps-resync-go-btn" style="background-color:#8b5cf6;white-space:nowrap" onclick="executeResync()">'
            + '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>'
            + ' Re-sync People'
            + '</button>'
            + '</div>';

        // Stats row
        html += '<div style="display:flex;gap:20px;margin-bottom:12px">'
            + '<div style="font-size:13px"><span style="font-weight:700;color:var(--text-primary)">' + people.length + '</span> <span style="color:var(--text-secondary)">people</span></div>'
            + '<div style="font-size:13px"><span style="font-weight:700;color:#16a34a">' + enrichedCount + '</span> <span style="color:var(--text-secondary)">enriched</span></div>'
            + '</div>';

        if (enrichedCount > 0) {
            html += '<div style="font-size:11px;color:#92400e;background:#fef3c7;padding:6px 10px;border-radius:6px;margin-bottom:12px">'
                + 'Enriched contacts will be automatically re-enriched after re-sync to preserve email/phone data.'
                + '</div>';
        }

        // People table
        if (people.length > 0) {
            html += '<div style="max-height:180px;overflow-y:auto;border:1px solid var(--border-color);border-radius:6px;background:var(--card-bg)">'
                + '<table style="width:100%;border-collapse:collapse;font-size:12px">'
                + '<thead><tr style="background:var(--light-bg,#f8fafc);position:sticky;top:0">'
                + '<th style="padding:6px 10px;text-align:left;font-weight:600;font-size:10px;text-transform:uppercase;color:var(--text-secondary)">Name</th>'
                + '<th style="padding:6px 10px;text-align:left;font-weight:600;font-size:10px;text-transform:uppercase;color:var(--text-secondary)">Title</th>'
                + '<th style="padding:6px 10px;text-align:left;font-weight:600;font-size:10px;text-transform:uppercase;color:var(--text-secondary)">Location</th>'
                + '<th style="padding:6px 10px;text-align:center;font-weight:600;font-size:10px;text-transform:uppercase;color:var(--text-secondary)">Status</th>'
                + '</tr></thead><tbody>';

            for (var i = 0; i < people.length; i++) {
                var p = people[i];
                var location = [p.city, p.country].filter(function(s) { return s; }).join(', ');
                var statusHtml = p.enriched
                    ? '<span style="color:#16a34a" title="Enriched' + (p.has_email ? ' \u2022 Has email' : '') + (p.has_phone ? ' \u2022 Has phone' : '') + '">\u2714</span>'
                    : '<span style="color:var(--text-secondary)">\u2014</span>';
                html += '<tr style="border-top:1px solid var(--border-color)">'
                    + '<td style="padding:5px 10px">' + apsEscapeHtml((p.first_name || '') + ' ' + (p.last_name || '')) + '</td>'
                    + '<td style="padding:5px 10px;color:var(--text-secondary)">' + apsEscapeHtml(p.title || '\u2014') + '</td>'
                    + '<td style="padding:5px 10px;color:var(--text-secondary)">' + apsEscapeHtml(location || '\u2014') + '</td>'
                    + '<td style="padding:5px 10px;text-align:center">' + statusHtml + '</td>'
                    + '</tr>';
            }
            html += '</tbody></table></div>';
        }

        html += '</div>';
        document.getElementById('aps-resync-detail-content').innerHTML = html;
    }

    window.executeResync = function() {
        if (!resyncSelectedBiz) return;

        var btn = document.getElementById('aps-resync-go-btn');
        btn.disabled = true;
        btn.textContent = 'Re-syncing...';

        var city = document.getElementById('aps-resync-city').value.trim();
        var country = document.getElementById('aps-resync-country').value.trim();
        var locationParts = [city, country].filter(function(s) { return s; });
        var locations = locationParts.length > 0 ? [locationParts.join(', ')] : [];

        fetch(apsBaseUrl + 'api/apollo/resync-execute', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                bdlb_id: resyncSelectedBiz.bdlb_id,
                person_locations: locations
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) {
                btn.disabled = false;
                btn.textContent = 'Re-sync People';
                if (typeof Notify !== 'undefined') Notify.error('Re-sync failed: ' + data.error);
                return;
            }

            var msg = data.business_name + ': ' + data.people_found + ' people found, ' + data.people_inserted + ' inserted';
            if (data.re_enriched_count > 0) {
                msg += ', ' + data.re_enriched_count + ' re-enriched';
            }
            if (typeof Notify !== 'undefined') Notify.success(msg);

            // Refresh the detail and search
            btn.disabled = false;
            btn.textContent = 'Re-sync People';
            resyncSelectedBiz.people_count = data.people_found;
            resyncSearch(resyncSearchInput.value.trim());

            // Re-select and reload detail
            setTimeout(function() {
                var bdlbId = resyncSelectedBiz.bdlb_id;
                fetch(apsBaseUrl + 'api/apollo/resync-people', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ bdlb_id: bdlbId })
                })
                .then(function(r) { return r.json(); })
                .then(function(pData) {
                    if (pData.success) resyncRenderDetail(resyncSelectedBiz, pData.people || []);
                });
            }, 500);
        })
        .catch(function(err) {
            btn.disabled = false;
            btn.textContent = 'Re-sync People';
            if (typeof Notify !== 'undefined') Notify.error('Re-sync failed: ' + err.message);
        });
    };
})();
</script>

<script>
// ========== NO PEOPLE WITH WEBSITE MODAL IIFE ==========
(function() {
    var npwBaseUrl = '<?php echo $base_url; ?>';
    var npwTileUrl = '<?php echo $config['map']['local_tile_url']; ?>';
    var npwListId = null;
    var npwListName = '';
    var npwPage = 1;
    var npwPerPage = 100;
    var npwTotalPages = 1;
    var npwSearchTimer = null;
    var npwGeoTooltipTimer = null;
    var npwGeoTooltipMap = null;
    var npwGeoTooltipEl = document.getElementById('npw-geo-tooltip');

    function npwEscape(text) {
        if (!text) return '';
        var m = { '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;' };
        return String(text).replace(/[&<>"']/g, function(c) { return m[c]; });
    }

    window.openNpwModal = function(listId, listName) {
        npwListId = listId;
        npwListName = listName;
        npwPage = 1;
        npwPerPage = 100;
        document.getElementById('npw-title').textContent = 'No People \u2014 With Website \u2014 ' + listName;
        document.getElementById('npw-search').value = '';
        document.getElementById('npw-per-page').value = '100';
        document.getElementById('npw-modal').classList.add('active');
        npwLoadPage();
    };

    window.closeNpwModal = function() {
        npwClearGeoTooltip();
        document.getElementById('npw-modal').classList.remove('active');
    };

    // Search input with debounce
    document.getElementById('npw-search').addEventListener('input', function() {
        if (npwSearchTimer) clearTimeout(npwSearchTimer);
        npwSearchTimer = setTimeout(function() {
            npwPage = 1;
            npwLoadPage();
        }, 400);
    });

    // Pagination
    document.getElementById('npw-btn-first').addEventListener('click', function() {
        if (npwPage > 1) { npwPage = 1; npwLoadPage(); }
    });
    document.getElementById('npw-btn-prev').addEventListener('click', function() {
        if (npwPage > 1) { npwPage--; npwLoadPage(); }
    });
    document.getElementById('npw-btn-next').addEventListener('click', function() {
        if (npwPage < npwTotalPages) { npwPage++; npwLoadPage(); }
    });
    document.getElementById('npw-btn-last').addEventListener('click', function() {
        if (npwPage < npwTotalPages) { npwPage = npwTotalPages; npwLoadPage(); }
    });
    document.getElementById('npw-page-input').addEventListener('change', function() {
        var val = parseInt(this.value);
        if (!isNaN(val) && val >= 1 && val <= npwTotalPages && val !== npwPage) {
            npwPage = val;
            npwLoadPage();
        } else {
            this.value = npwPage;
        }
    });
    document.getElementById('npw-page-input').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') { e.preventDefault(); this.dispatchEvent(new Event('change')); }
    });
    document.getElementById('npw-per-page').addEventListener('change', function() {
        npwPerPage = parseInt(this.value);
        npwPage = 1;
        npwLoadPage();
    });

    function npwLoadPage() {
        var content = document.getElementById('npw-content');
        content.innerHTML = '<div style="padding:24px;text-align:center;color:var(--text-secondary)">Loading...</div>';
        document.getElementById('npw-pagination').style.display = 'none';

        var search = document.getElementById('npw-search').value.trim();

        fetch(npwBaseUrl + 'api/directory-lists/no-people-with-website', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                list_id: npwListId,
                page: npwPage,
                per_page: npwPerPage,
                search: search
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Failed');

            npwTotalPages = data.total_pages;

            if (data.businesses.length === 0) {
                content.innerHTML = '<div style="padding:24px;text-align:center;color:var(--text-secondary)">No matching businesses found.</div>';
                return;
            }

            var html = '<div style="max-height:420px;overflow:auto">' +
                '<table style="width:100%;border-collapse:collapse;font-size:13px">' +
                '<thead><tr style="background:var(--light-bg,#f8fafc);position:sticky;top:0;z-index:1">' +
                '<th style="text-align:left;padding:8px 12px;border-bottom:2px solid var(--border-color);white-space:nowrap">Business Name</th>' +
                '<th style="text-align:left;padding:8px 12px;border-bottom:2px solid var(--border-color);white-space:nowrap">Address</th>' +
                '<th style="text-align:left;padding:8px 12px;border-bottom:2px solid var(--border-color);white-space:nowrap">Website</th>' +
                '<th style="text-align:center;padding:8px 12px;border-bottom:2px solid var(--border-color);white-space:nowrap" title="Website downloaded">DL</th>' +
                '<th style="text-align:center;padding:8px 12px;border-bottom:2px solid var(--border-color);white-space:nowrap" title="Enriched via LLM">LLM</th>' +
                '</tr></thead><tbody id="npw-tbody">';

            data.businesses.forEach(function(biz) {
                var addressHtml;
                if (biz.lat !== null && biz.lng !== null) {
                    addressHtml = '<span class="npw-address-link" data-geocode="' + biz.lat + ',' + biz.lng + '">' + npwEscape(biz.address) + '</span>';
                } else {
                    addressHtml = npwEscape(biz.address);
                }

                var websiteHtml = biz.website
                    ? '<a href="' + npwEscape(biz.website) + '" target="_blank" rel="noopener" style="color:var(--primary-color);text-decoration:none;word-break:break-all">' + npwEscape(biz.website.replace(/^https?:\/\/(www\.)?/, '').substring(0, 40)) + '</a>'
                    : '<span style="color:var(--text-secondary)">&mdash;</span>';

                var dlIcon = biz.downloaded
                    ? '<span class="npw-status-icon npw-status-yes" title="Downloaded">&#10003;</span>'
                    : '<span class="npw-status-icon npw-status-no" title="Not downloaded">&#10007;</span>';

                var llmIcon = biz.enriched
                    ? '<span class="npw-status-icon npw-status-yes" title="Enriched">&#10003;</span>'
                    : '<span class="npw-status-icon npw-status-no" title="Not enriched">&#10007;</span>';

                html += '<tr style="border-bottom:1px solid var(--border-color)" onmouseover="this.style.background=\'var(--light-bg,#f8fafc)\'" onmouseout="this.style.background=\'\'">' +
                    '<td style="padding:6px 12px;white-space:nowrap;max-width:240px;overflow:hidden;text-overflow:ellipsis" title="' + npwEscape(biz.business_name) + '">' + npwEscape(biz.business_name) + '</td>' +
                    '<td style="padding:6px 12px;max-width:240px;overflow:hidden;text-overflow:ellipsis" title="' + npwEscape(biz.address) + '">' + addressHtml + '</td>' +
                    '<td style="padding:6px 12px;max-width:200px;overflow:hidden;text-overflow:ellipsis">' + websiteHtml + '</td>' +
                    '<td style="padding:6px 12px;text-align:center">' + dlIcon + '</td>' +
                    '<td style="padding:6px 12px;text-align:center">' + llmIcon + '</td>' +
                    '</tr>';
            });

            html += '</tbody></table></div>';
            content.innerHTML = html;

            // Pagination
            document.getElementById('npw-page-info').textContent = data.total.toLocaleString() + ' businesses';
            document.getElementById('npw-page-input').value = data.page;
            document.getElementById('npw-page-input').max = data.total_pages;
            document.getElementById('npw-page-total').textContent = data.total_pages;
            document.getElementById('npw-btn-first').disabled = data.page <= 1;
            document.getElementById('npw-btn-prev').disabled = data.page <= 1;
            document.getElementById('npw-btn-next').disabled = data.page >= data.total_pages;
            document.getElementById('npw-btn-last').disabled = data.page >= data.total_pages;
            document.getElementById('npw-pagination').style.display = '';

            // Bind geo-tooltip events
            npwBindGeoTooltips();
        })
        .catch(function(err) {
            content.innerHTML = '<div style="padding:24px;text-align:center;color:var(--danger-color)">Error: ' + npwEscape(err.message) + '</div>';
        });
    }

    // --- Geo tooltip for address hover ---
    function npwShowGeoTooltip(cell, geocode) {
        npwClearGeoTooltip();
        npwGeoTooltipTimer = setTimeout(function() {
            var parts = geocode.split(',');
            if (parts.length < 2) return;
            var lat = parseFloat(parts[0]), lng = parseFloat(parts[1]);
            if (isNaN(lat) || isNaN(lng)) return;

            var rect = cell.getBoundingClientRect();
            var tooltipH = 200, tooltipW = 280;
            var top = rect.top - tooltipH - 8;
            if (top < 10) top = rect.bottom + 8;
            var left = rect.left;
            if (left + tooltipW > window.innerWidth) left = window.innerWidth - tooltipW - 10;

            npwGeoTooltipEl.style.top = top + 'px';
            npwGeoTooltipEl.style.left = left + 'px';
            npwGeoTooltipEl.style.display = 'block';

            setTimeout(function() {
                npwGeoTooltipMap = L.map('npw-geo-tooltip-map', {
                    zoomControl: false, attributionControl: false,
                    dragging: false, scrollWheelZoom: false, doubleClickZoom: false,
                    boxZoom: false, keyboard: false, touchZoom: false
                }).setView([lat, lng], 15);
                L.tileLayer(npwTileUrl, { maxZoom: 19 }).addTo(npwGeoTooltipMap);
                L.marker([lat, lng]).addTo(npwGeoTooltipMap);
            }, 10);
        }, 400);
    }

    function npwClearGeoTooltip() {
        if (npwGeoTooltipTimer) { clearTimeout(npwGeoTooltipTimer); npwGeoTooltipTimer = null; }
        if (npwGeoTooltipMap) { npwGeoTooltipMap.remove(); npwGeoTooltipMap = null; }
        if (npwGeoTooltipEl) npwGeoTooltipEl.style.display = 'none';
    }

    function npwBindGeoTooltips() {
        var tbody = document.getElementById('npw-tbody');
        if (!tbody) return;
        tbody.addEventListener('mouseover', function(e) {
            var link = e.target.closest('.npw-address-link');
            if (link && link.dataset.geocode) {
                npwShowGeoTooltip(link, link.dataset.geocode);
            }
        });
        tbody.addEventListener('mouseout', function(e) {
            var link = e.target.closest('.npw-address-link');
            if (link) npwClearGeoTooltip();
        });
    }
})();
</script>

<script>
// ========== DOWNLOADED WEBSITES MODAL IIFE ==========
(function() {
    var wedlBaseUrl = '<?php echo $base_url; ?>';
    var wedlListId = null;
    var wedlListName = '';
    var wedlPage = 1;
    var wedlPerPage = 100;
    var wedlTotalPages = 1;
    var wedlSearchTimer = null;

    function wedlEsc(text) {
        if (!text) return '';
        var m = { '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;' };
        return String(text).replace(/[&<>"']/g, function(c) { return m[c]; });
    }

    function wedlShowListView() {
        document.getElementById('wedl-list-view').style.display = '';
        document.getElementById('wedl-html-view').style.display = 'none';
        document.getElementById('wedl-back-btn').style.display = 'none';
        document.getElementById('wedl-title').textContent = 'Downloaded Websites \u2014 ' + wedlListName;
    }

    function wedlShowHtmlView() {
        document.getElementById('wedl-list-view').style.display = 'none';
        document.getElementById('wedl-html-view').style.display = '';
        document.getElementById('wedl-back-btn').style.display = '';
    }

    // Syntax highlight HTML source
    function wedlHighlightHtml(raw) {
        var escaped = wedlEsc(raw);
        // Comments
        escaped = escaped.replace(/&lt;!--[\s\S]*?--&gt;/g, function(m) {
            return '<span class="hl-comment">' + m + '</span>';
        });
        // Doctype
        escaped = escaped.replace(/(&lt;!DOCTYPE[^&]*?&gt;)/gi, function(m) {
            return '<span class="hl-doctype">' + m + '</span>';
        });
        // Tags with attributes
        escaped = escaped.replace(/(&lt;\/?)([\w\-]+)((?:\s+[\s\S]*?)?)(&gt;)/g, function(all, open, tag, attrs, close) {
            var highlighted = open + '<span class="hl-tag">' + tag + '</span>';
            if (attrs) {
                highlighted += attrs.replace(/([\w\-]+)(=)(&quot;|&#039;)(.*?)(\3)/g, function(am, attr, eq, q, val, qe) {
                    return '<span class="hl-attr">' + attr + '</span>' + eq + q + '<span class="hl-val">' + val + '</span>' + qe;
                });
            }
            highlighted += close;
            return highlighted;
        });
        // HTML entities
        escaped = escaped.replace(/&amp;[\w#]+;/g, function(m) {
            return '<span class="hl-entity">' + m + '</span>';
        });
        return escaped;
    }

    window.wedlViewHtml = function(filename, bizName) {
        wedlShowHtmlView();
        document.getElementById('wedl-title').textContent = bizName;
        document.getElementById('wedl-html-content').innerHTML = '<div style="padding:24px;text-align:center;color:var(--text-secondary)">Loading HTML...</div>';

        fetch(wedlBaseUrl + 'api/directory-lists/view-html?filename=' + encodeURIComponent(filename))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.error || 'Failed');

                var lines = data.html.split('\n');
                var html = '<div class="wedl-code-wrap">';
                for (var i = 0; i < lines.length; i++) {
                    html += '<div class="wedl-code-line">' +
                        '<span class="wedl-line-num">' + (i + 1) + '</span>' +
                        '<span class="wedl-line-content">' + wedlHighlightHtml(lines[i]) + '</span>' +
                        '</div>';
                }
                html += '</div>';
                document.getElementById('wedl-html-content').innerHTML = html;
            })
            .catch(function(err) {
                document.getElementById('wedl-html-content').innerHTML =
                    '<div style="padding:24px;text-align:center;color:var(--danger-color)">Error: ' + wedlEsc(err.message) + '</div>';
            });
    };

    window.wedlBackToList = function() {
        wedlShowListView();
    };

    window.openWeDownloadedModal = function(listId, listName) {
        wedlListId = listId;
        wedlListName = listName;
        wedlPage = 1;
        wedlPerPage = 100;
        document.getElementById('wedl-search').value = '';
        document.getElementById('wedl-per-page').value = '100';
        wedlShowListView();
        document.getElementById('wedl-modal').classList.add('active');
        wedlLoadPage();
    };

    window.closeWedlModal = function() {
        document.getElementById('wedl-modal').classList.remove('active');
    };

    document.getElementById('wedl-search').addEventListener('input', function() {
        if (wedlSearchTimer) clearTimeout(wedlSearchTimer);
        wedlSearchTimer = setTimeout(function() { wedlPage = 1; wedlLoadPage(); }, 400);
    });
    document.getElementById('wedl-btn-first').addEventListener('click', function() { if (wedlPage > 1) { wedlPage = 1; wedlLoadPage(); } });
    document.getElementById('wedl-btn-prev').addEventListener('click', function() { if (wedlPage > 1) { wedlPage--; wedlLoadPage(); } });
    document.getElementById('wedl-btn-next').addEventListener('click', function() { if (wedlPage < wedlTotalPages) { wedlPage++; wedlLoadPage(); } });
    document.getElementById('wedl-btn-last').addEventListener('click', function() { if (wedlPage < wedlTotalPages) { wedlPage = wedlTotalPages; wedlLoadPage(); } });
    document.getElementById('wedl-page-input').addEventListener('change', function() {
        var v = parseInt(this.value);
        if (!isNaN(v) && v >= 1 && v <= wedlTotalPages && v !== wedlPage) { wedlPage = v; wedlLoadPage(); } else { this.value = wedlPage; }
    });
    document.getElementById('wedl-page-input').addEventListener('keydown', function(e) { if (e.key === 'Enter') { e.preventDefault(); this.dispatchEvent(new Event('change')); } });
    document.getElementById('wedl-per-page').addEventListener('change', function() { wedlPerPage = parseInt(this.value); wedlPage = 1; wedlLoadPage(); });

    function wedlLoadPage() {
        var content = document.getElementById('wedl-content');
        content.innerHTML = '<div style="padding:24px;text-align:center;color:var(--text-secondary)">Loading...</div>';
        document.getElementById('wedl-pagination').style.display = 'none';

        fetch(wedlBaseUrl + 'api/directory-lists/downloaded-websites', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ list_id: wedlListId, page: wedlPage, per_page: wedlPerPage, search: document.getElementById('wedl-search').value.trim() })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Failed');
            wedlTotalPages = data.total_pages;

            if (data.businesses.length === 0) {
                content.innerHTML = '<div style="padding:24px;text-align:center;color:var(--text-secondary)">No matching businesses found.</div>';
                return;
            }

            var html = '<div style="max-height:420px;overflow:auto">' +
                '<table style="width:100%;border-collapse:collapse;font-size:13px">' +
                '<thead><tr style="background:var(--light-bg,#f8fafc);position:sticky;top:0;z-index:1">' +
                '<th style="text-align:left;padding:8px 12px;border-bottom:2px solid var(--border-color)">Business Name</th>' +
                '<th style="text-align:left;padding:8px 12px;border-bottom:2px solid var(--border-color)">Address</th>' +
                '<th style="text-align:left;padding:8px 12px;border-bottom:2px solid var(--border-color)">Website</th>' +
                '<th style="text-align:center;padding:8px 12px;border-bottom:2px solid var(--border-color)" title="LLM Enriched">LLM</th>' +
                '<th style="text-align:center;padding:8px 12px;border-bottom:2px solid var(--border-color)" title="Contact extraction done">Parsed</th>' +
                '<th style="text-align:center;padding:8px 12px;border-bottom:2px solid var(--border-color)" title="Emails found">Emails</th>' +
                '<th style="text-align:center;padding:8px 12px;border-bottom:2px solid var(--border-color)" title="Phones found">Phones</th>' +
                '<th style="text-align:center;padding:8px 12px;border-bottom:2px solid var(--border-color)">HTML</th>' +
                '</tr></thead><tbody>';

            data.businesses.forEach(function(biz) {
                var websiteHtml = biz.website
                    ? '<a href="' + wedlEsc(biz.website) + '" target="_blank" rel="noopener" style="color:var(--primary-color);text-decoration:none;word-break:break-all">' + wedlEsc(biz.website.replace(/^https?:\/\/(www\.)?/, '').substring(0, 35)) + '</a>'
                    : '\u2014';

                var enrichIcon = biz.enriched
                    ? '<span class="npw-status-icon npw-status-yes" title="Enriched">&#10003;</span>'
                    : '<span class="npw-status-icon npw-status-no" title="Not enriched">&#10007;</span>';

                var parsedIcon = biz.contacts_parsed
                    ? '<span class="npw-status-icon npw-status-yes" title="Parsed">&#10003;</span>'
                    : '<span class="npw-status-icon npw-status-no" title="Not parsed">&#10007;</span>';

                var emailHtml = biz.email_count > 0
                    ? '<span style="color:#0891b2;font-weight:600">' + biz.email_count + '</span>'
                    : '<span style="color:var(--text-secondary)">\u2014</span>';

                var phoneHtml = biz.phone_count > 0
                    ? '<span style="color:#8b5cf6;font-weight:600">' + biz.phone_count + '</span>'
                    : '<span style="color:var(--text-secondary)">\u2014</span>';

                var viewHtml = biz.filename
                    ? '<span class="wedl-view-btn" onclick="wedlViewHtml(\'' + wedlEsc(biz.filename) + '\', \'' + wedlEsc(biz.business_name).replace(/'/g, "\\'") + '\')">' +
                      '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px;vertical-align:-2px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" /></svg>' +
                      '</span>'
                    : '\u2014';

                html += '<tr style="border-bottom:1px solid var(--border-color)" onmouseover="this.style.background=\'var(--light-bg,#f8fafc)\'" onmouseout="this.style.background=\'\'">' +
                    '<td style="padding:6px 12px;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' + wedlEsc(biz.business_name) + '">' + wedlEsc(biz.business_name) + '</td>' +
                    '<td style="padding:6px 12px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' + wedlEsc(biz.address) + '">' + wedlEsc(biz.address) + '</td>' +
                    '<td style="padding:6px 12px;max-width:180px;overflow:hidden;text-overflow:ellipsis">' + websiteHtml + '</td>' +
                    '<td style="padding:6px 12px;text-align:center">' + enrichIcon + '</td>' +
                    '<td style="padding:6px 12px;text-align:center">' + parsedIcon + '</td>' +
                    '<td style="padding:6px 12px;text-align:center">' + emailHtml + '</td>' +
                    '<td style="padding:6px 12px;text-align:center">' + phoneHtml + '</td>' +
                    '<td style="padding:6px 12px;text-align:center">' + viewHtml + '</td>' +
                    '</tr>';
            });

            html += '</tbody></table></div>';
            content.innerHTML = html;

            document.getElementById('wedl-page-info').textContent = data.total.toLocaleString() + ' businesses';
            document.getElementById('wedl-page-input').value = data.page;
            document.getElementById('wedl-page-input').max = data.total_pages;
            document.getElementById('wedl-page-total').textContent = data.total_pages;
            document.getElementById('wedl-btn-first').disabled = data.page <= 1;
            document.getElementById('wedl-btn-prev').disabled = data.page <= 1;
            document.getElementById('wedl-btn-next').disabled = data.page >= data.total_pages;
            document.getElementById('wedl-btn-last').disabled = data.page >= data.total_pages;
            document.getElementById('wedl-pagination').style.display = '';
        })
        .catch(function(err) {
            content.innerHTML = '<div style="padding:24px;text-align:center;color:var(--danger-color)">Error: ' + wedlEsc(err.message) + '</div>';
        });
    }
})();
</script>

<script>
// ========== EXTRACT CONTACTS IIFE ==========
(function() {
    var ecBaseUrl = '<?php echo $base_url; ?>';
    var ecTileUrl = '<?php echo $config['map']['local_tile_url']; ?>';
    var EC_THREADS = 5;
    var ecListId = null;
    var ecListName = '';
    var ecTotal = 0;
    var ecProcessed = 0;
    var ecIsRunning = false;
    var ecStopRequested = false;
    var ecActiveThreads = 0;
    var ecCompleteCount = 0;
    var ecRateTimestamps = [];
    var ecRateInterval = null;
    var ecElapsedInterval = null;
    var ecStartTime = null;
    var ecStatExtracted = 0;
    var ecStatEmails = 0;
    var ecStatPhones = 0;
    var ecStatSkipped = 0;
    var ecMap = null;
    var ecMarkers = [];
    // Timing tracking
    var ecResponseTimes = [];
    var ecLlmModel = '';
    var ecLlmRateLimit = 0;

    function ecEscape(text) {
        if (!text) return '';
        var m = { '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;' };
        return String(text).replace(/[&<>"']/g, function(c) { return m[c]; });
    }

    function ecAddLog(text, type) {
        var log = document.getElementById('ec-log');
        if (!log) return;
        var entry = document.createElement('div');
        entry.className = 'log-entry log-' + (type || 'info');
        var ts = new Date().toLocaleTimeString();
        entry.innerHTML = '[' + ts + '] ' + text;
        log.appendChild(entry);
        requestAnimationFrame(function() { log.scrollTop = log.scrollHeight; });
    }

    function ecUpdateRate() {
        var now = Date.now();
        ecRateTimestamps = ecRateTimestamps.filter(function(t) { return now - t < 10000; });
        var rate = ecRateTimestamps.length > 0 ? (ecRateTimestamps.length / 10).toFixed(1) : '0.0';
        document.getElementById('ec-rate').textContent = rate + ' extractions/sec';
    }

    function ecRecordResponseTime(ms) {
        ecResponseTimes.push(ms);
        var sum = 0, min = Infinity, max = 0;
        for (var i = 0; i < ecResponseTimes.length; i++) {
            sum += ecResponseTimes[i];
            if (ecResponseTimes[i] < min) min = ecResponseTimes[i];
            if (ecResponseTimes[i] > max) max = ecResponseTimes[i];
        }
        var avg = sum / ecResponseTimes.length;
        document.getElementById('ec-timing-avg').textContent = (avg / 1000).toFixed(1) + 's';
        document.getElementById('ec-timing-min').textContent = (min / 1000).toFixed(1) + 's';
        document.getElementById('ec-timing-max').textContent = (max / 1000).toFixed(1) + 's';
        document.getElementById('ec-timing-last').textContent = (ms / 1000).toFixed(1) + 's';
    }

    function ecUpdateElapsed() {
        if (!ecStartTime) return;
        var elapsed = Math.floor((Date.now() - ecStartTime) / 1000);
        var mins = Math.floor(elapsed / 60);
        var secs = elapsed % 60;
        document.getElementById('ec-timing-elapsed').textContent = mins + ':' + (secs < 10 ? '0' : '') + secs;
    }

    function ecUpdateStats() {
            var pct = ecTotal > 0 ? Math.min(100, (ecProcessed / ecTotal) * 100).toFixed(1) : '0.0';
        document.getElementById('ec-pct').textContent = pct + '%';
        document.getElementById('ec-stat-extracted').textContent = ecStatExtracted.toLocaleString();
        document.getElementById('ec-stat-emails').textContent = ecStatEmails.toLocaleString();
        document.getElementById('ec-stat-phones').textContent = ecStatPhones.toLocaleString();
        document.getElementById('ec-stat-skipped').textContent = ecStatSkipped.toLocaleString();
    }

    function ecUpdateBizInfo(data) {
        // Logo
        var logoEl = document.getElementById('ec-biz-logo');
        if (data.logo) {
            logoEl.innerHTML = '<img src="' + data.logo + '" style="max-width:60px;max-height:60px;border-radius:6px">';
        } else {
            logoEl.innerHTML = '';
        }

        // Name
        document.getElementById('ec-biz-name').textContent = data.business_name || '';

        // Summary (first ~150 chars)
        var summaryEl = document.getElementById('ec-biz-summary');
        if (data.summary && data.summary !== 'N/A') {
            var short = data.summary.length > 150 ? data.summary.substring(0, 150) + '...' : data.summary;
            summaryEl.textContent = short;
        } else {
            summaryEl.textContent = '';
        }

        // Contacts found
        var contactsEl = document.getElementById('ec-biz-contacts');
        var parts = [];
        if (data.emails && data.emails.length > 0) {
            data.emails.forEach(function(e) {
                parts.push('<div style="color:#0891b2">\u2709 ' + ecEscape(e) + '</div>');
            });
        }
        if (data.phones && data.phones.length > 0) {
            data.phones.forEach(function(p) {
                parts.push('<div style="color:#8b5cf6">\u260E ' + ecEscape(p) + '</div>');
            });
        }
        if (parts.length === 0 && !data.llm_error) {
            parts.push('<div style="color:var(--text-secondary);font-style:italic">No contacts found</div>');
        }
        contactsEl.innerHTML = parts.join('');

        // Map marker
        if (data.lat != null && data.lng != null) {
            try {
                var marker = L.marker([data.lat, data.lng]).addTo(ecMap);
                var hasContacts = (data.emails && data.emails.length > 0) || (data.phones && data.phones.length > 0);
                if (hasContacts) {
                    marker.setIcon(L.divIcon({
                        className: '',
                        html: '<div style="width:10px;height:10px;border-radius:50%;background:#22c55e;border:2px solid #fff;box-shadow:0 1px 3px rgba(0,0,0,0.3)"></div>',
                        iconSize: [14, 14], iconAnchor: [7, 7]
                    }));
                } else {
                    marker.setIcon(L.divIcon({
                        className: '',
                        html: '<div style="width:8px;height:8px;border-radius:50%;background:#94a3b8;border:2px solid #fff;box-shadow:0 1px 3px rgba(0,0,0,0.3)"></div>',
                        iconSize: [12, 12], iconAnchor: [6, 6]
                    }));
                }
                ecMarkers.push(marker);
                ecMap.setView([data.lat, data.lng], 14);
            } catch (e) { /* ignore map errors */ }
        }
    }

    function ecInitMap() {
        if (ecMap) { ecMap.remove(); ecMap = null; }
        ecMarkers = [];
        ecMap = L.map('ec-map', {
            zoomControl: false, attributionControl: false
        }).setView([-41.2, 174.9], 6);
        L.tileLayer(ecTileUrl, { maxZoom: 19 }).addTo(ecMap);
    }

    window.openExtractContactsModal = function(listId, listName) {
        ecListId = listId;
        ecListName = listName;
        ecProcessed = 0;
        ecTotal = 0;
        ecIsRunning = false;
        ecStopRequested = false;
        ecActiveThreads = 0;
        ecCompleteCount = 0;
        ecStatExtracted = 0;
        ecStatEmails = 0;
        ecStatPhones = 0;
        ecStatSkipped = 0;
        ecRateTimestamps = [];

        ecResponseTimes = [];

        document.getElementById('ec-setup').style.display = '';
        document.getElementById('ec-running').style.display = 'none';
        document.getElementById('ec-candidate-count').textContent = '...';
        document.getElementById('ec-start-btn').disabled = false;
        document.getElementById('ec-start-wrap').style.display = '';
        document.getElementById('ec-none-msg').style.display = 'none';
        document.getElementById('ec-llm-info').style.display = 'none';
        document.getElementById('ec-modal-title').textContent = 'Extract Contacts \u2014 ' + listName;
        document.getElementById('ec-log').innerHTML = '';
        document.getElementById('ec-modal').classList.add('active');

        // Fetch LLM status
        fetch(ecBaseUrl + 'api/enrichment/llm-status')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) return;
                ecLlmModel = data.model || 'Unknown';
                ecLlmRateLimit = data.rate_limit || 0;
                var dot = document.getElementById('ec-llm-status-dot');
                dot.style.background = data.available ? '#22c55e' : '#ef4444';
                document.getElementById('ec-llm-model').textContent = ecLlmModel;
                document.getElementById('ec-llm-rate-limit').textContent = ecLlmRateLimit + ' req/s';
                document.getElementById('ec-llm-info').style.display = '';
            })
            .catch(function() {});

        fetch(ecBaseUrl + 'api/directory-lists/extract-contacts-count?id=' + listId)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.error);
                ecTotal = data.count;
                document.getElementById('ec-candidate-count').textContent = ecTotal.toLocaleString();
                if (ecTotal === 0) {
                    document.getElementById('ec-start-wrap').style.display = 'none';
                    document.getElementById('ec-none-msg').style.display = '';
                }
            })
            .catch(function(err) {
                document.getElementById('ec-candidate-count').textContent = 'Error';
                Notify.error(err.message, 'Error');
            });
    };

    window.closeExtractContactsModal = function() {
        ecStopRequested = true;
        if (ecRateInterval) { clearInterval(ecRateInterval); ecRateInterval = null; }
        if (ecElapsedInterval) { clearInterval(ecElapsedInterval); ecElapsedInterval = null; }
        if (ecMap) { ecMap.remove(); ecMap = null; }
        document.getElementById('ec-modal').classList.remove('active');
    };

    window.startExtractContacts = function() {
        if (ecTotal === 0) return;
        ecIsRunning = true;
        ecStopRequested = false;
        ecProcessed = 0;
        ecActiveThreads = 0;
        ecCompleteCount = 0;
        ecStatExtracted = 0;
        ecStatEmails = 0;
        ecStatPhones = 0;
        ecStatSkipped = 0;
        ecRateTimestamps = [];

        ecResponseTimes = [];
        ecStartTime = Date.now();

        document.getElementById('ec-setup').style.display = 'none';
        document.getElementById('ec-running').style.display = '';
        document.getElementById('ec-pct').textContent = '0.0%';
        document.getElementById('ec-label').textContent = 'Starting ' + EC_THREADS + ' threads...';
        document.getElementById('ec-modal-title').textContent = 'Extracting Contacts \u2014 ' + ecListName;
        document.getElementById('ec-timing-avg').textContent = '-';
        document.getElementById('ec-timing-min').textContent = '-';
        document.getElementById('ec-timing-max').textContent = '-';
        document.getElementById('ec-timing-last').textContent = '-';
        document.getElementById('ec-timing-elapsed').textContent = '0:00';
        document.getElementById('ec-llm-model-running').textContent = ecLlmModel ? ('Model: ' + ecLlmModel) : '';
        ecUpdateStats();

        // Init map
        setTimeout(function() {
            ecInitMap();
        }, 50);

        ecRateInterval = setInterval(ecUpdateRate, 2000);
        ecElapsedInterval = setInterval(ecUpdateElapsed, 1000);
        ecAddLog('Started contact extraction (' + EC_THREADS + ' threads)', 'info');

        // Launch all threads
        for (var i = 0; i < EC_THREADS; i++) {
            ecActiveThreads++;
            ecRunThread(i);
        }
    };

    window.stopExtractContacts = function() {
        ecStopRequested = true;
        document.getElementById('ec-stop-btn').disabled = true;
        document.getElementById('ec-stop-btn').textContent = 'Stopping...';
        ecAddLog('Stop requested — waiting for active threads to finish...', 'warn');
    };

    function ecRunThread(threadIdx) {
        if (ecStopRequested) {
            ecThreadDone(threadIdx, false);
            return;
        }

        var fetchStart = Date.now();
        fetch(ecBaseUrl + 'api/directory-lists/extract-contacts', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ list_id: ecListId })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            var elapsed = Date.now() - fetchStart;
            if (!data.success) throw new Error(data.error || 'Request failed');

            if (data.complete) {
                ecCompleteCount++;
                ecThreadDone(threadIdx, true);
                return;
            }

            ecProcessed++;
            ecRateTimestamps.push(Date.now());
            ecRecordResponseTime(elapsed);
            document.getElementById('ec-label').textContent = ecEscape(data.business_name);

            if (data.status === 'skipped') {
                ecStatSkipped++;
                ecAddLog(ecEscape(data.business_name) + ' \u2014 <span style="color:#f59e0b">skipped</span> (' + ecEscape(data.reason) + ')', 'warn');
            } else {
                var emailCount = (data.emails || []).length;
                var phoneCount = (data.phones || []).length;
                ecStatExtracted++;
                ecStatEmails += emailCount;
                ecStatPhones += phoneCount;

                var parts = [];
                if (emailCount > 0) parts.push('<span style="color:#0891b2">' + emailCount + ' email' + (emailCount > 1 ? 's' : '') + '</span>');
                if (phoneCount > 0) parts.push('<span style="color:#8b5cf6">' + phoneCount + ' phone' + (phoneCount > 1 ? 's' : '') + '</span>');
                var detail = parts.length > 0 ? parts.join(', ') : '<span style="color:var(--text-secondary)">no contacts</span>';

                if (data.llm_error) {
                    ecAddLog(ecEscape(data.business_name) + ' \u2014 <span style="color:#ef4444">LLM error</span>', 'error');
                } else {
                    ecAddLog(ecEscape(data.business_name) + ' \u2014 ' + detail, 'info');
                }

                // Update left panel with latest business info
                ecUpdateBizInfo(data);
            }

            ecUpdateStats();

            // Continue this thread
            ecRunThread(threadIdx);
        })
        .catch(function(err) {
            ecAddLog('Thread ' + threadIdx + ' error: ' + ecEscape(err.message), 'error');
            ecThreadDone(threadIdx, false);
        });
    }

    function ecThreadDone(threadIdx, wasComplete) {
        ecActiveThreads--;
        if (ecActiveThreads <= 0) {
            var allComplete = ecCompleteCount >= EC_THREADS;
            ecFinish(allComplete && !ecStopRequested);
        }
    }

    function ecFinish(success) {
        ecIsRunning = false;
        if (ecRateInterval) { clearInterval(ecRateInterval); ecRateInterval = null; }
        if (ecElapsedInterval) { clearInterval(ecElapsedInterval); ecElapsedInterval = null; }
        ecUpdateElapsed();
        document.getElementById('ec-stop-btn').disabled = false;
        document.getElementById('ec-stop-btn').textContent = 'Stop';
        document.getElementById('ec-modal-title').textContent = (success ? 'Complete' : 'Stopped') + ' \u2014 ' + ecListName;

        var totalSecs = ecStartTime ? Math.floor((Date.now() - ecStartTime) / 1000) : 0;
        var mins = Math.floor(totalSecs / 60);
        var secs = totalSecs % 60;
        var elapsed = mins + ':' + (secs < 10 ? '0' : '') + secs;
        var avgStr = ecResponseTimes.length > 0
            ? ((ecResponseTimes.reduce(function(a, b) { return a + b; }, 0) / ecResponseTimes.length) / 1000).toFixed(1) + 's avg'
            : '';

        var summary = 'Finished: ' + ecStatExtracted + ' extracted, ' + ecStatEmails + ' emails, ' + ecStatPhones + ' phones, ' + ecStatSkipped + ' skipped';
        summary += ' | ' + elapsed + ' elapsed';
        if (avgStr) summary += ', ' + avgStr;
        ecAddLog(summary, success ? 'info' : 'warn');

        if (success) {
            document.getElementById('ec-pct').textContent = '100%';
        }

        // Fit map to all markers
        if (ecMap && ecMarkers.length > 0) {
            try {
                var group = L.featureGroup(ecMarkers);
                ecMap.fitBounds(group.getBounds().pad(0.1));
            } catch (e) { /* ignore */ }
        }
    }
})();
</script>

<script>
// ========== ADVANCED EMAIL FINDER IIFE ==========
(function() {
    var aefBaseUrl = '<?php echo $base_url; ?>';
    var aefListId = null;
    var aefListName = '';
    var aefTotal = 0;
    var aefProcessed = 0;
    var aefIsRunning = false;
    var aefStopRequested = false;
    var aefAbortController = null;
    var aefStatEmails = 0;
    var aefStatNone = 0;
    var aefRateTimestamps = [];
    var aefRateInterval = null;
    var aefElapsedInterval = null;
    var aefStartTime = null;
    var aefResponseTimes = [];

    function aefEsc(t) {
        if (!t) return '';
        var m = { '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;' };
        return String(t).replace(/[&<>"']/g, function(c) { return m[c]; });
    }

    function aefLog(text, type) {
        var log = document.getElementById('aef-log');
        if (!log) return;
        var el = document.createElement('div');
        el.className = 'log-entry log-' + (type || 'info');
        el.innerHTML = '[' + new Date().toLocaleTimeString() + '] ' + text;
        log.appendChild(el);
        requestAnimationFrame(function() { log.scrollTop = log.scrollHeight; });
    }

    function aefUpdateRate() {
        var now = Date.now();
        aefRateTimestamps = aefRateTimestamps.filter(function(t) { return now - t < 10000; });
        document.getElementById('aef-rate').textContent = (aefRateTimestamps.length > 0 ? (aefRateTimestamps.length / 10).toFixed(1) : '0.0') + '/sec';
    }

    function aefUpdateElapsed() {
        if (!aefStartTime) return;
        var s = Math.floor((Date.now() - aefStartTime) / 1000);
        document.getElementById('aef-timing-elapsed').textContent = Math.floor(s / 60) + ':' + (s % 60 < 10 ? '0' : '') + (s % 60);
    }

    function aefUpdateStats() {
        var pct = aefTotal > 0 ? Math.min(100, (aefProcessed / aefTotal) * 100).toFixed(1) : '0.0';
        document.getElementById('aef-pct').textContent = pct + '%';
        document.getElementById('aef-stat-scanned').textContent = aefProcessed.toLocaleString();
        document.getElementById('aef-stat-emails').textContent = aefStatEmails.toLocaleString();
        document.getElementById('aef-stat-none').textContent = aefStatNone.toLocaleString();
        if (aefResponseTimes.length > 0) {
            var sum = aefResponseTimes.reduce(function(a, b) { return a + b; }, 0);
            document.getElementById('aef-timing-avg').textContent = ((sum / aefResponseTimes.length) / 1000).toFixed(1) + 's';
        }
    }

    function aefShowPreview(screenshot, stepText) {
        var preview = document.getElementById('aef-preview');
        if (screenshot) {
            preview.innerHTML = '<img src="' + screenshot + '" style="width:100%;height:100%;object-fit:cover;object-position:top">';
        } else {
            preview.innerHTML = '<span style="color:#585b70;font-size:12px">' + aefEsc(stepText || 'No preview') + '</span>';
        }
        document.getElementById('aef-step-indicator').innerHTML = stepText || '';
    }

    window.openAdvancedEmailModal = function(listId, listName) {
        aefListId = listId;
        aefListName = listName;
        aefProcessed = 0;
        aefTotal = 0;
        aefIsRunning = false;
        aefStopRequested = false;
        aefStatEmails = 0;
        aefStatNone = 0;
        aefRateTimestamps = [];
        aefResponseTimes = [];

        document.getElementById('aef-setup').style.display = '';
        document.getElementById('aef-running').style.display = 'none';
        document.getElementById('aef-candidate-count').textContent = '...';
        document.getElementById('aef-start-btn').disabled = false;
        document.getElementById('aef-start-wrap').style.display = '';
        document.getElementById('aef-none-msg').style.display = 'none';
        document.getElementById('aef-modal-title').textContent = 'Advanced Email Finder \u2014 ' + listName;
        document.getElementById('aef-log').innerHTML = '';
        document.getElementById('aef-modal').classList.add('active');

        fetch(aefBaseUrl + 'api/directory-lists/advanced-email-count?id=' + listId)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.error);
                aefTotal = data.count;
                document.getElementById('aef-candidate-count').textContent = aefTotal.toLocaleString();
                if (aefTotal === 0) {
                    document.getElementById('aef-start-wrap').style.display = 'none';
                    document.getElementById('aef-none-msg').style.display = '';
                }
            })
            .catch(function(err) {
                document.getElementById('aef-candidate-count').textContent = 'Error';
                Notify.error(err.message);
            });
    };

    window.closeAdvancedEmailModal = function() {
        aefStopRequested = true;
        if (aefAbortController) { aefAbortController.abort(); aefAbortController = null; }
        if (aefRateInterval) { clearInterval(aefRateInterval); aefRateInterval = null; }
        if (aefElapsedInterval) { clearInterval(aefElapsedInterval); aefElapsedInterval = null; }
        document.getElementById('aef-modal').classList.remove('active');
    };

    window.startAdvancedEmail = function() {
        if (aefTotal === 0) return;
        aefIsRunning = true;
        aefStopRequested = false;
        aefProcessed = 0;
        aefStatEmails = 0;
        aefStatNone = 0;
        aefRateTimestamps = [];
        aefResponseTimes = [];
        aefStartTime = Date.now();

        document.getElementById('aef-setup').style.display = 'none';
        document.getElementById('aef-running').style.display = '';
        document.getElementById('aef-modal-title').textContent = 'Scanning \u2014 ' + aefListName;
        aefUpdateStats();
        aefShowPreview(null, 'Starting browser...');

        aefRateInterval = setInterval(aefUpdateRate, 2000);
        aefElapsedInterval = setInterval(aefUpdateElapsed, 1000);
        aefLog('Started advanced email finder (browser + LLM)', 'info');
        aefRunLoop();
    };

    window.stopAdvancedEmail = function() {
        aefStopRequested = true;
        if (aefAbortController) {
            aefAbortController.abort();
        }
        document.getElementById('aef-stop-btn').disabled = true;
        document.getElementById('aef-stop-btn').textContent = 'Stopping...';
        aefLog('Stop requested — aborting current request...', 'warn');
    };

    function aefRunLoop() {
        if (aefStopRequested) { aefFinish(false); return; }

        var fetchStart = Date.now();
        document.getElementById('aef-step-indicator').innerHTML = '<span style="color:#7c3aed">Rendering homepage...</span>';

        aefAbortController = new AbortController();
        fetch(aefBaseUrl + 'api/directory-lists/advanced-email-finder', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ list_id: aefListId }),
            signal: aefAbortController.signal
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Request failed');
            if (data.complete) {
                aefLog('All businesses processed', 'info');
                aefFinish(true);
                return;
            }

            var elapsed = Date.now() - fetchStart;
            aefProcessed++;
            aefRateTimestamps.push(Date.now());
            aefResponseTimes.push(elapsed);

            document.getElementById('aef-label').textContent = aefEsc(data.business_name);
            document.getElementById('aef-biz-name').textContent = data.business_name || '';
            document.getElementById('aef-biz-url').textContent = data.website || '';

            // Animate through the steps visually
            var steps = data.steps || [];
            var lastScreenshot = null;
            var stepLog = [];

            steps.forEach(function(step) {
                if (step.screenshot) lastScreenshot = step.screenshot;

                if (step.step === 'render_homepage') {
                    if (step.success) {
                        var count = (step.emails_found || []).length;
                        stepLog.push('Homepage rendered' + (count > 0 ? ' \u2014 <span style="color:#22c55e">' + count + ' email' + (count > 1 ? 's' : '') + ' found!</span>' : ''));
                    } else {
                        stepLog.push('<span style="color:#ef4444">Homepage render failed: ' + aefEsc(step.error) + '</span>');
                    }
                } else if (step.step === 'llm_find_contact') {
                    if (step.contact_url) {
                        stepLog.push('LLM found contact page: <span style="color:#7c3aed">' + aefEsc(step.contact_url) + '</span>');
                    } else {
                        stepLog.push('LLM found no contact page link');
                    }
                } else if (step.step === 'render_contact') {
                    if (step.success) {
                        var count2 = (step.emails_found || []).length;
                        stepLog.push('Contact page rendered' + (count2 > 0 ? ' \u2014 <span style="color:#22c55e">' + count2 + ' email' + (count2 > 1 ? 's' : '') + ' found!</span>' : ' \u2014 no emails'));
                    } else {
                        stepLog.push('<span style="color:#ef4444">Contact page render failed</span>');
                    }
                }
            });

            aefShowPreview(lastScreenshot, steps.length > 2 ? 'Scanned homepage + contact page' : 'Scanned homepage');

            var emailsFound = data.emails || [];
            var emailHtml = '';
            if (emailsFound.length > 0) {
                aefStatEmails += emailsFound.length;
                emailHtml = emailsFound.map(function(e) { return '<div style="color:#22c55e">\u2709 ' + aefEsc(e) + '</div>'; }).join('');
                aefLog(aefEsc(data.business_name) + ' \u2014 <span style="color:#22c55e">' + emailsFound.length + ' email' + (emailsFound.length > 1 ? 's' : '') + '</span> ' + stepLog.join(' \u2192 '), 'info');
            } else {
                aefStatNone++;
                emailHtml = '<div style="color:var(--text-secondary);font-style:italic">No emails found</div>';
                aefLog(aefEsc(data.business_name) + ' \u2014 <span style="color:#f59e0b">no emails</span> ' + stepLog.join(' \u2192 '), 'warn');
            }
            document.getElementById('aef-biz-emails').innerHTML = emailHtml;

            aefUpdateStats();
            aefRunLoop();
        })
        .catch(function(err) {
            if (err.name === 'AbortError') {
                aefFinish(false);
            } else {
                aefLog('Error: ' + aefEsc(err.message), 'error');
                aefFinish(false);
            }
        });
    }

    function aefFinish(success) {
        aefIsRunning = false;
        aefAbortController = null;
        if (aefRateInterval) { clearInterval(aefRateInterval); aefRateInterval = null; }
        if (aefElapsedInterval) { clearInterval(aefElapsedInterval); aefElapsedInterval = null; }
        aefUpdateElapsed();
        document.getElementById('aef-stop-btn').disabled = false;
        document.getElementById('aef-stop-btn').textContent = 'Stop';
        document.getElementById('aef-modal-title').textContent = (success ? 'Complete' : 'Stopped') + ' \u2014 ' + aefListName;
        if (success) document.getElementById('aef-pct').textContent = '100%';

        var totalSecs = aefStartTime ? Math.floor((Date.now() - aefStartTime) / 1000) : 0;
        var m = Math.floor(totalSecs / 60), s = totalSecs % 60;
        aefLog('Finished: ' + aefProcessed + ' scanned, ' + aefStatEmails + ' emails found, ' + aefStatNone + ' no result | ' + m + ':' + (s < 10 ? '0' : '') + s + ' elapsed', success ? 'info' : 'warn');
    }
})();
</script>
