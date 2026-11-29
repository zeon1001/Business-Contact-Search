<style>
    .dc-controls {
        display: flex;
        gap: 12px;
        margin-bottom: 20px;
        flex-wrap: wrap;
        align-items: center;
    }

    /* ── Custom dropdown (list picker) ── */
    .custom-dropdown { position: relative; }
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
        transition: border-color 0.15s;
        min-width: 280px;
    }
    .custom-dropdown-trigger:hover { border-color: var(--primary-color); }
    .custom-dropdown-trigger .dd-arrow {
        margin-left: auto;
        font-size: 10px;
        color: var(--text-secondary);
        transition: transform 0.2s;
    }
    .custom-dropdown.open .dd-arrow { transform: rotate(180deg); }
    .custom-dropdown-trigger .dd-label { font-weight: 500; color: var(--text-secondary); }
    .custom-dropdown-trigger .dd-value { color: var(--text-primary); display: inline-flex; align-items: center; gap: 6px; }

    .dc-panel {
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
    .custom-dropdown.open .dc-panel { visibility: visible; opacity: 1; pointer-events: auto; }

    .dc-loading {
        display: flex; align-items: center; justify-content: center;
        gap: 10px; padding: 24px 12px; color: var(--text-secondary); font-size: 13px;
    }

    .dc-card {
        display: flex; gap: 12px; padding: 8px;
        border-radius: 8px; cursor: pointer;
        transition: background 0.1s; border: 2px solid transparent;
    }
    .dc-card:hover { background: var(--light-bg); }
    .dc-card.selected { border-color: var(--primary-color); background: rgba(99,102,241,0.04); }

    .dc-card-preview {
        width: 140px; height: 100px; border-radius: 6px;
        overflow: hidden; flex-shrink: 0; background: #e5e7eb; position: relative;
    }
    .dc-preview-loader {
        position: absolute; inset: 0;
        display: flex; align-items: center; justify-content: center;
        background: #e5e7eb; z-index: 10; transition: opacity 0.3s;
    }
    .dc-preview-loader.loaded { opacity: 0; pointer-events: none; }

    .dc-card-info { flex: 1; display: flex; flex-direction: column; gap: 4px; min-width: 0; }
    .dc-card-name {
        font-weight: 600; font-size: 14px; color: var(--text-primary);
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .dc-card-dir { font-size: 11px; color: var(--text-secondary); display: flex; align-items: center; gap: 4px; }
    .dir-logo { height: 14px; width: auto; object-fit: contain; flex-shrink: 0; }
    .dd-trigger-logo { height: 16px; width: auto; object-fit: contain; flex-shrink: 0; }
    .dc-card-stats { display: flex; flex-direction: column; gap: 2px; margin-top: 2px; }
    .dc-stat-row { display: flex; align-items: center; gap: 4px; font-size: 11px; color: var(--text-secondary); }
    .dc-stat-row svg { width: 14px; height: 14px; flex-shrink: 0; }
    .dc-stat-count { font-weight: 600; color: var(--text-primary); min-width: 28px; }

    /* ── Filter bar ── */
    .filter-bar {
        display: flex;
        align-items: center;
        gap: 6px;
        flex: 1;
        min-width: 300px;
        padding: 4px 8px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        background: var(--card-bg);
        flex-wrap: wrap;
        cursor: text;
        position: relative;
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

    /* ── Stats bar ── */
    .dc-stats { display: flex; gap: 16px; margin-bottom: 16px; flex-wrap: wrap; }
    .dc-stat { display: flex; align-items: center; gap: 6px; font-size: 13px; color: var(--text-secondary); }
    .dc-stat strong { color: var(--text-primary); font-weight: 600; }

    /* ── Table ── */
    .dc-table-wrap { overflow-x: auto; margin: 0 -24px; padding: 0 24px; }
    .dc-table { width: 100%; table-layout: fixed; min-width: 900px; }
    .dc-table td { vertical-align: middle; font-size: 13px; padding: 8px 10px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .dc-table th { font-size: 13px; padding: 8px 10px; text-align: left; font-weight: 600; color: var(--text-secondary); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; position: relative; }
    .dc-table tbody tr { border-bottom: 1px solid var(--border-color); }
    .dc-table tbody tr:hover { background: rgba(99,102,241,0.03); }

    /* ── Column resize handles ── */
    .col-resize-handle {
        position: absolute; right: -3px; top: 0; bottom: 0; width: 6px;
        cursor: col-resize; z-index: 2; user-select: none;
    }
    .col-resize-handle:hover, .col-resize-handle.active { background: var(--primary-color); opacity: 0.4; border-radius: 1px; }
    .dc-table.resizing, .dc-table.resizing * { cursor: col-resize !important; user-select: none !important; }

    .logo-cell { width: 40px; text-align: center; }
    .logo-cell img { width: 32px; height: 32px; object-fit: contain; border-radius: 4px; background: #f3f4f6; }
    .logo-placeholder {
        width: 32px; height: 32px; display: inline-flex; align-items: center;
        justify-content: center; background: #f3f4f6; border-radius: 4px;
        font-size: 14px; color: var(--text-secondary);
    }
    .seniority-badge {
        display: inline-block; padding: 2px 8px; border-radius: 4px;
        font-size: 11px; font-weight: 500; text-transform: capitalize;
        background: #ede9fe; color: #7c3aed;
    }
    .seniority-badge.c-suite   { background: #fef3c7; color: #b45309; }
    .seniority-badge.vp        { background: #dbeafe; color: #1d4ed8; }
    .seniority-badge.director  { background: #dcfce7; color: #15803d; }
    .seniority-badge.manager   { background: #e0e7ff; color: #4338ca; }
    .seniority-badge.senior    { background: #f0fdf4; color: #166534; }
    .linkedin-link { display: inline-flex; align-items: center; color: #0a66c2; text-decoration: none; }
    .linkedin-link:hover { opacity: 0.7; }
    .linkedin-link svg { width: 16px; height: 16px; }

    .pagination { display: flex; justify-content: space-between; align-items: center; margin-top: 16px; flex-wrap: wrap; gap: 8px; }
    .pagination-btns { display: flex; gap: 6px; align-items: center; }
    .pagination-btns button:disabled { opacity: 0.4; cursor: default; }
    .page-info { font-size: 13px; color: var(--text-secondary); }
    .pagination-left { display: flex; align-items: center; gap: 12px; }
    .per-page-select {
        padding: 4px 8px; border: 1px solid var(--border-color); border-radius: 4px;
        font-size: 13px; background: var(--card-bg); color: var(--text-primary); cursor: pointer;
    }
    .page-num-input {
        width: 48px; padding: 3px 6px; border: 1px solid var(--border-color); border-radius: 4px;
        font-size: 13px; text-align: center; background: var(--card-bg); color: var(--text-primary);
        -moz-appearance: textfield;
    }
    .page-num-input::-webkit-outer-spin-button,
    .page-num-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

    .prompt-card-inner { text-align: center; padding: 60px 20px; color: var(--text-secondary); }
    .prompt-card-inner svg { width: 48px; height: 48px; opacity: 0.4; }
    .prompt-card-inner p { font-size: 15px; margin-top: 12px; }

    .stat-loading {
        display: inline-block; width: 12px; height: 12px;
        border: 1.5px solid var(--border-color); border-top-color: var(--primary-color);
        border-radius: 50%; animation: dc-spin 0.8s linear infinite;
    }
    @keyframes dc-spin { to { transform: rotate(360deg); } }

    /* ── Checkbox column ── */
    .dc-table .cb-cell { width: 36px; text-align: center; }
    .dc-table .cb-cell input[type="checkbox"] { cursor: pointer; width: 15px; height: 15px; }

    /* ── Enrich button in row ── */
    .enrich-icon-btn {
        display: inline-flex; align-items: center; justify-content: center;
        width: 28px; height: 28px; border: none; border-radius: 4px;
        background: transparent; cursor: pointer; color: var(--text-secondary);
        transition: background 0.15s, color 0.15s;
    }
    .enrich-icon-btn:hover { background: #fef3c7; color: #f59e0b; }
    .enrich-icon-btn svg { width: 16px; height: 16px; }

    /* ── Selection toolbar ── */
    .selection-toolbar {
        display: flex; align-items: center; gap: 12px; padding: 8px 12px;
        background: #eef2ff; border-radius: 6px; margin-bottom: 12px; flex-wrap: wrap;
    }
    .selection-toolbar .sel-count { font-size: 13px; font-weight: 600; color: #4338ca; }
    .sel-btn {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 5px 12px; border: none; border-radius: 4px; font-size: 12px;
        font-weight: 500; cursor: pointer; transition: opacity 0.15s;
    }
    .sel-btn-enrich { background: #f59e0b; color: #fff; }
    .sel-btn-enrich:hover { opacity: 0.85; }
    .sel-btn-all { background: #4338ca; color: #fff; }
    .sel-btn-all:hover { opacity: 0.85; }
    .sel-btn-export { background: #10b981; color: #fff; }
    .sel-btn-export:hover { opacity: 0.85; }
    .sel-btn-dup { background: #8b5cf6; color: #fff; }
    .sel-btn-dup:hover { opacity: 0.85; }
    .sel-btn-clear { background: transparent; color: var(--text-secondary); font-size: 12px; border: none; cursor: pointer; }
    .sel-btn-clear:hover { color: #e74c3c; }

    /* ── Duplicate check modal ── */
    .dup-modal-panel { width: 720px; }
    .dup-summary { display: flex; gap: 20px; margin-bottom: 16px; font-size: 14px; }
    .dup-summary-stat { display: flex; align-items: center; gap: 6px; }
    .dup-summary-stat strong { color: #8b5cf6; }
    .dup-group {
        border: 1px solid var(--border-color); border-radius: 8px; margin-bottom: 12px; overflow: hidden;
    }
    .dup-group-header {
        display: flex; align-items: center; gap: 10px; padding: 10px 14px;
        background: #f5f3ff; font-size: 13px; font-weight: 600; color: #5b21b6; cursor: pointer;
    }
    .dup-group-header:hover { background: #ede9fe; }
    .dup-group-badge {
        background: #8b5cf6; color: #fff; font-size: 11px; font-weight: 600;
        padding: 2px 8px; border-radius: 10px; margin-left: auto;
    }
    .dup-group-body { padding: 0; }
    .dup-contact-row {
        display: flex; align-items: center; gap: 12px; padding: 8px 14px;
        font-size: 13px; border-top: 1px solid var(--border-color);
    }
    .dup-contact-row:first-child { border-top: none; }
    .dup-contact-name { font-weight: 600; min-width: 140px; }
    .dup-contact-title { color: var(--text-secondary); flex: 1; }
    .dup-contact-email { color: #6366f1; font-size: 12px; }
    .dup-contact-phone { color: var(--text-secondary); font-size: 12px; }
    .dup-no-results { text-align: center; padding: 40px 20px; color: var(--text-secondary); font-size: 14px; }
    .dup-loading { text-align: center; padding: 40px 20px; }

    /* ── Enrichment modal ── */
    .ce-modal-overlay {
        display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5);
        z-index: 9000; align-items: center; justify-content: center;
    }
    .ce-modal-overlay.active { display: flex; }
    .ce-modal-panel {
        background: var(--card-bg); border-radius: 12px; width: 560px; max-height: 90vh;
        display: flex; flex-direction: column; overflow: hidden;
        box-shadow: 0 20px 60px rgba(0,0,0,0.2);
    }
    .ce-modal-header {
        display: flex; align-items: center; justify-content: space-between;
        padding: 16px 20px; border-bottom: 1px solid var(--border-color);
    }
    .ce-modal-header h2 { font-size: 16px; font-weight: 600; margin: 0; }
    .ce-modal-close {
        background: none; border: none; font-size: 22px; cursor: pointer;
        color: var(--text-secondary); line-height: 1;
    }
    .ce-modal-close:hover { color: var(--text-primary); }
    .ce-modal-body { padding: 20px; overflow-y: auto; flex: 1; }

    /* Setup phase */
    .ce-stat-row {
        display: flex; align-items: center; gap: 8px; padding: 8px 0;
        font-size: 14px; color: var(--text-primary);
    }
    .ce-stat-row svg { width: 18px; height: 18px; flex-shrink: 0; }
    .ce-stat-value { font-weight: 600; }
    .ce-stat-loading { display: inline-block; width: 14px; height: 14px;
        border: 2px solid var(--border-color); border-top-color: var(--primary-color);
        border-radius: 50%; animation: dc-spin 0.8s linear infinite; }

    .ce-options { margin-top: 16px; padding-top: 16px; border-top: 1px solid var(--border-color); }
    .ce-option-row {
        display: flex; align-items: center; gap: 10px; padding: 8px 0; font-size: 14px;
    }
    .ce-option-row input[type="checkbox"] { width: 16px; height: 16px; cursor: pointer; }
    .ce-option-hint { font-size: 11px; color: var(--text-secondary); margin-left: auto; }

    .ce-credit-box {
        margin-top: 16px; padding: 12px 16px; background: #fef3c7; border-radius: 8px;
        display: flex; align-items: center; gap: 8px; font-size: 14px;
    }
    .ce-credit-box svg { width: 20px; height: 20px; color: #f59e0b; flex-shrink: 0; }
    .ce-credit-value { font-weight: 700; color: #b45309; }

    .ce-start-btn {
        margin-top: 16px; width: 100%; padding: 10px; border: none; border-radius: 6px;
        font-size: 14px; font-weight: 600; cursor: pointer;
        background: #f59e0b; color: #fff; transition: opacity 0.15s;
    }
    .ce-start-btn:hover { opacity: 0.85; }
    .ce-start-btn:disabled { opacity: 0.5; cursor: default; }

    /* Running phase */
    .ce-progress-large {
        text-align: center; padding: 12px 0;
    }
    .ce-progress-pct {
        font-size: 48px; font-weight: 800; color: #f59e0b;
        font-variant-numeric: tabular-nums;
    }
    .ce-progress-label { font-size: 13px; color: var(--text-secondary); margin-top: 4px; }

    .ce-run-stats {
        display: flex; justify-content: center; gap: 24px;
        font-size: 13px; color: var(--text-secondary); margin-bottom: 12px;
    }
    .ce-run-stats strong { color: var(--text-primary); }

    .ce-log {
        background: #0f172a; border-radius: 8px; padding: 12px;
        max-height: 240px; overflow-y: auto; font-family: monospace;
        font-size: 12px; line-height: 1.6;
    }
    .ce-log .log-entry { white-space: pre-wrap; word-break: break-all; }
    .ce-log .log-success { color: #34d399; }
    .ce-log .log-info { color: #60a5fa; }
    .ce-log .log-warning { color: #fbbf24; }
    .ce-log .log-failed { color: #f87171; }

    .ce-stop-btn {
        margin-top: 12px; width: 100%; padding: 10px; border: none; border-radius: 6px;
        font-size: 14px; font-weight: 600; cursor: pointer;
        background: #ef4444; color: #fff; transition: opacity 0.15s;
    }
    .ce-stop-btn:hover { opacity: 0.85; }
    .ce-stop-btn:disabled { opacity: 0.5; cursor: default; }
</style>

<div class="card">
    <h1 class="card-header">Directory Contacts</h1>
    <p class="card-subtitle">Browse people synced from business directory lists via Apollo</p>
</div>

<div class="dc-controls">
    <!-- Rich custom dropdown -->
    <div class="custom-dropdown" id="dc-dropdown">
        <div class="custom-dropdown-trigger" id="dc-trigger">
            <span class="dd-label">List:</span>
            <span class="dd-value" id="dc-selected-name">-- Select a Directory List --</span>
            <span class="dd-arrow">&#9660;</span>
        </div>
        <div class="dc-panel" id="dc-panel">
            <div id="dc-cards-container">
                <div class="dc-loading" id="dc-loading">
                    <span class="stat-loading"></span>
                    Loading directory lists...
                </div>
            </div>
        </div>
    </div>

    <!-- Slack-style filter bar -->
    <div class="filter-bar" id="dc-filter-bar" style="display:none">
        <div class="filter-chips" id="dc-filter-chips"></div>
        <input type="text" class="filter-input" id="dc-filter-input"
               placeholder="Search/filter..." autocomplete="off">
        <div class="filter-dropdown" id="dc-filter-dropdown"></div>
    </div>
</div>

<!-- Prompt card -->
<div class="card" id="dc-prompt-card">
    <div class="prompt-card-inner">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
        </svg>
        <p>Select a directory list above to browse contacts</p>
    </div>
</div>

<!-- Stats bar -->
<div class="dc-stats" id="dc-stats" style="display:none">
    <div class="dc-stat">Businesses: <strong id="dc-stat-biz">0</strong></div>
    <div class="dc-stat">Apollo-synced: <strong id="dc-stat-synced">0</strong></div>
    <div class="dc-stat">Pending contact sync: <strong id="dc-stat-unsynced">0</strong></div>
    <div class="dc-stat">Total contacts: <strong id="dc-stat-contacts">0</strong></div>
</div>

<!-- Results card -->
<div class="card" id="dc-results-card" style="display:none">
    <!-- Enrich all matching filter (shown whenever contacts are loaded) -->
    <div class="selection-toolbar" id="dc-enrich-all-toolbar" style="display:none">
        <button class="sel-btn sel-btn-all" id="dc-sel-all-filter" onclick="window.ceOpenModal('filter')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            Enrich all matching filter
        </button>
        <button class="sel-btn sel-btn-export" onclick="window.csvOpenModal('filter')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
            Export CSV
        </button>
        <button class="sel-btn sel-btn-dup" onclick="window.dupOpenModal()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
            Check Duplicates
        </button>
    </div>
    <!-- Selection toolbar (hidden until contacts selected) -->
    <div class="selection-toolbar" id="dc-sel-toolbar" style="display:none">
        <span class="sel-count" id="dc-sel-count">0 selected</span>
        <button class="sel-btn sel-btn-enrich" id="dc-sel-enrich-btn" onclick="window.ceOpenModal('selected')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            Enrich Selected
        </button>
        <button class="sel-btn sel-btn-export" onclick="window.csvOpenModal('selected')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
            Export CSV
        </button>
        <button class="sel-btn sel-btn-clear" onclick="window.ceClearSelection()">Clear</button>
    </div>

    <p class="page-info" id="dc-summary" style="margin-bottom:12px"></p>
    <div class="dc-table-wrap">
    <table class="table table-compact dc-table">
        <thead>
            <tr>
                <th class="cb-cell"><input type="checkbox" id="dc-select-all" title="Select all on this page"></th>
                <th style="width:40px"></th>
                <th data-col="business">Business<span class="col-resize-handle"></span></th>
                <th data-col="first_name">First Name<span class="col-resize-handle"></span></th>
                <th data-col="last_name">Last Name<span class="col-resize-handle"></span></th>
                <th data-col="title">Title<span class="col-resize-handle"></span></th>
                <th data-col="seniority">Seniority<span class="col-resize-handle"></span></th>
                <th data-col="location">Location<span class="col-resize-handle"></span></th>
                <th data-col="email">Email<span class="col-resize-handle"></span></th>
                <th data-col="phone">Phone<span class="col-resize-handle"></span></th>
                <th style="width:30px"></th>
                <th style="width:36px"></th>
            </tr>
        </thead>
        <tbody id="dc-tbody"></tbody>
    </table>
    </div>

    <div class="pagination">
        <div class="pagination-left">
            <div class="page-info" id="dc-page-info"></div>
            <select class="per-page-select" id="dc-per-page" title="Rows per page">
                <option value="25">25 / page</option>
                <option value="50" selected>50 / page</option>
                <option value="100">100 / page</option>
                <option value="200">200 / page</option>
                <option value="500">500 / page</option>
            </select>
        </div>
        <div class="pagination-btns">
            <button class="btn btn-secondary" id="dc-btn-first" disabled>First</button>
            <button class="btn btn-secondary" id="dc-btn-prev" disabled>Previous</button>
            <span class="page-info">Page <input type="number" class="page-num-input" id="dc-page-input" value="1" min="1"> / <span id="dc-page-total">1</span></span>
            <button class="btn btn-secondary" id="dc-btn-next" disabled>Next</button>
            <button class="btn btn-secondary" id="dc-btn-last" disabled>Last</button>
        </div>
    </div>
</div>

<!-- Enrichment Modal -->
<div class="ce-modal-overlay" id="ce-modal">
    <div class="ce-modal-panel">
        <div class="ce-modal-header">
            <h2>Enrich Contacts</h2>
            <button class="ce-modal-close" onclick="window.ceCloseModal()">&times;</button>
        </div>
        <div class="ce-modal-body">
            <!-- Setup phase -->
            <div id="ce-setup">
                <div class="ce-stat-row">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span id="ce-stat-total"><span class="ce-stat-loading"></span></span>
                    <span>contacts selected</span>
                </div>
                <div class="ce-stat-row" id="ce-stat-enriched-row" style="display:none">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span id="ce-stat-enriched"><span class="ce-stat-loading"></span></span>
                    <span>already enriched (will be skipped)</span>
                </div>
                <div class="ce-stat-row">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span id="ce-stat-email"><span class="ce-stat-loading"></span></span>
                    <span>have email available for enrichment</span>
                </div>
                <div class="ce-stat-row">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                    <span id="ce-stat-phone"><span class="ce-stat-loading"></span></span>
                    <span>have direct phone available for enrichment</span>
                </div>

                <div class="ce-options">
                    <div class="ce-option-row">
                        <input type="checkbox" id="ce-opt-email" checked onchange="window.ceUpdateCredits()">
                        <label for="ce-opt-email">Reveal email addresses</label>
                        <span class="ce-option-hint">1 credit each</span>
                    </div>
                    <div class="ce-option-row">
                        <input type="checkbox" id="ce-opt-phone" onchange="window.ceUpdateCredits()">
                        <label for="ce-opt-phone">Reveal direct phone numbers</label>
                        <span class="ce-option-hint">9 credits each</span>
                    </div>
                </div>

                <div class="ce-credit-box">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span>Estimated: <span class="ce-credit-value" id="ce-credit-est">--</span> Apollo credits</span>
                </div>
                <div id="ce-phone-note" style="display:none;margin-top:8px;padding:8px 12px;background:#dbeafe;border-radius:6px;font-size:12px;color:#1d4ed8">
                    Phone numbers are delivered asynchronously by Apollo via webhook. They will appear in the table after a few minutes.
                </div>

                <button class="btn btn-primary ce-start-btn" id="ce-start-btn" disabled onclick="window.ceStartEnrichment()">
                    Start Enrichment
                </button>
            </div>

            <!-- Running phase -->
            <div id="ce-running" style="display:none">
                <div class="ce-progress-large">
                    <div class="ce-progress-pct" id="ce-run-pct">0.0%</div>
                    <div class="ce-progress-label" id="ce-run-label">Starting enrichment...</div>
                </div>
                <div class="ce-run-stats">
                    <span><strong id="ce-run-processed">0</strong> / <strong id="ce-run-total">0</strong> enriched</span>
                    <span><strong id="ce-run-rate" style="color:#f59e0b">0.0</strong> enrichments/sec</span>
                </div>
                <div class="ce-log" id="ce-log"></div>
                <button class="ce-stop-btn" id="ce-stop-btn" onclick="window.ceStopEnrichment()">
                    Stop Enrichment
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Export CSV Modal -->
<div class="ce-modal-overlay" id="csv-modal">
    <div class="ce-modal-panel">
        <div class="ce-modal-header">
            <h2>Export to CSV</h2>
            <button class="ce-modal-close" onclick="window.csvCloseModal()">&times;</button>
        </div>
        <div class="ce-modal-body">
            <div id="csv-setup">
                <div class="ce-stat-row">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span id="csv-stat-contacts"><span class="ce-stat-loading"></span></span>
                    <span>contacts to export</span>
                </div>
                <div class="ce-stat-row">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span id="csv-stat-businesses"><span class="ce-stat-loading"></span></span>
                    <span>unique businesses</span>
                </div>
                <div class="ce-stat-row">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span id="csv-stat-enriched"><span class="ce-stat-loading"></span></span>
                    <span>enriched with email/phone</span>
                </div>

                <button class="btn btn-primary ce-start-btn" id="csv-start-btn" disabled onclick="window.csvStartDownload()">
                    Start Download
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Duplicate Check Modal -->
<div class="ce-modal-overlay" id="dup-modal">
    <div class="ce-modal-panel dup-modal-panel">
        <div class="ce-modal-header">
            <h2>Duplicate Check</h2>
            <button class="ce-modal-close" onclick="window.dupCloseModal()">&times;</button>
        </div>
        <div class="ce-modal-body" id="dup-body">
            <div class="dup-loading" id="dup-loading">
                <span class="ce-stat-loading" style="width:24px;height:24px"></span>
                <p style="margin-top:10px;color:var(--text-secondary)">Scanning for duplicates...</p>
            </div>
            <div id="dup-results" style="display:none">
                <div class="dup-summary" id="dup-summary"></div>
                <div id="dup-groups"></div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var baseUrl = '<?php echo $base_url; ?>';
    var tileUrl = '<?php echo $config['map']['local_tile_url']; ?>';
    var currentPage = 1, totalPages = 1, perPage = 50;
    var selectedListId = '';
    var selectedListDataSource = 'Companies Office';

    // Init shared business tooltip
    BizTooltip.init(baseUrl, tileUrl);
    BizTooltip.bindContainer(document.getElementById('dc-tbody'));
    var lastTotal = 0; // total contacts for current filter

    // Dropdown state
    var listsData = [];
    var miniMaps = {};
    var miniMapsInited = new Set();
    var listsLoaded = false;

    // ======== FILTER STATE ========
    var activeFilters = [];
    var freeformSearch = '';

    // ── Persist / restore filter state per list ──
    function saveFilterState() {
        if (!selectedListId) return;
        try {
            localStorage.setItem('bcs_dc_filters_' + selectedListId, JSON.stringify({
                activeFilters: activeFilters,
                freeformSearch: freeformSearch,
                perPage: perPage
            }));
        } catch(e) {}
    }
    function restoreFilterState(listId) {
        try {
            var raw = localStorage.getItem('bcs_dc_filters_' + listId);
            if (!raw) return false;
            var state = JSON.parse(raw);
            if (Array.isArray(state.activeFilters)) activeFilters = state.activeFilters;
            if (typeof state.freeformSearch === 'string') freeformSearch = state.freeformSearch;
            if (state.perPage) perPage = parseInt(state.perPage) || 50;
            return true;
        } catch(e) { return false; }
    }
    var filterMode = null;
    var currentFilterField = null;
    var ddActiveIndex = -1;
    var freeformTimer = null;

    var filterFields = [
        { key: 'business_name', label: 'Business Name' },
        { key: 'first_name', label: 'First Name' },
        { key: 'last_name', label: 'Last Name' },
        { key: 'title', label: 'Title' },
        { key: 'seniority', label: 'Seniority' },
        { key: 'city', label: 'City' },
        { key: 'enriched', label: 'Enriched', boolean: true, options: ['yes', 'no'] },
        { key: 'people_count', label: 'People Count', numeric: true, operators: ['>=', '=', '<='] }
    ];

    var prebuiltFilters = [
        {
            label: 'Managers & Officers',
            field: 'title',
            values: ['*manager*', '*officer*', '*director*', '*president*', '*chief*',
                     '*head of*', '*lead*', '*supervisor*', '*vp*', '*vice president*']
        },
        {
            label: 'Enriched',
            field: 'enriched',
            values: ['yes'],
            boolean: true
        }
    ];

    // ======== SELECTION STATE ========
    var selectedContactIds = new Set();
    var selectAllFilterMode = false;

    function escapeHtml(text) {
        if (!text && text !== 0) return '';
        var map = {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'};
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    function dirLogo(dirName, cssClass) {
        cssClass = cssClass || 'dir-logo';
        if (/google\s*maps/i.test(dirName)) return '<img class="' + cssClass + '" src="' + baseUrl + 'public/images/Google_Maps_Logo_2020.svg" alt="Google Maps">';
        if (/companies\s*office/i.test(dirName)) return '<img class="' + cssClass + '" src="' + baseUrl + 'public/images/companies_office-logo-2026.png" alt="Companies Office">';
        return '';
    }

    function fmtNum(n) { return (n || 0).toLocaleString(); }

    // ======== CUSTOM DROPDOWN ========
    document.getElementById('dc-trigger').addEventListener('click', function(e) {
        e.stopPropagation();
        var dd = document.getElementById('dc-dropdown');
        if (dd.classList.contains('open')) { dd.classList.remove('open'); return; }
        dd.classList.add('open');
        if (listsLoaded) refreshMiniMaps();
    });

    document.addEventListener('click', function(e) {
        var dd = document.getElementById('dc-dropdown');
        if (dd.classList.contains('open') && !dd.contains(e.target)) dd.classList.remove('open');
        var filterBar = document.getElementById('dc-filter-bar');
        var filterDd = document.getElementById('dc-filter-dropdown');
        if (filterDd.classList.contains('open') && !filterBar.contains(e.target)) closeFilterDropdown();
    });

    function renderListCards() {
        var container = document.getElementById('dc-cards-container');
        container.innerHTML = '';
        if (listsData.length === 0) {
            container.innerHTML = '<div class="dc-loading" style="color:var(--text-secondary)">No directory lists available</div>';
            return;
        }
        listsData.forEach(function(list) {
            var card = document.createElement('div');
            card.className = 'dc-card' + (selectedListId == list.id ? ' selected' : '');
            card.dataset.listId = list.id;
            card.innerHTML =
                '<div class="dc-card-preview" id="dc-preview-' + list.id + '">' +
                    '<div class="dc-preview-loader" id="dc-loader-' + list.id + '"><span class="stat-loading"></span></div>' +
                '</div>' +
                '<div class="dc-card-info">' +
                    '<div class="dc-card-name">' + escapeHtml(list.name) + '</div>' +
                    '<div class="dc-card-dir">' + dirLogo(list.directory_name) + escapeHtml(list.directory_name) + ' &middot; ' + escapeHtml(list.map_name) + '</div>' +
                    '<div class="dc-card-stats">' +
                        '<div class="dc-stat-row"><svg viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg><span class="dc-stat-count">' + fmtNum(list.business_count) + '</span><span>Businesses</span></div>' +
                        '<div class="dc-stat-row"><svg viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg><span class="dc-stat-count">' + fmtNum(list.apollo_count) + '</span><span>In Apollo</span></div>' +
                        '<div class="dc-stat-row"><svg viewBox="0 0 24 24" fill="none" stroke="#8b5cf6" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg><span class="dc-stat-count">' + fmtNum(list.people_count) + '</span><span>Contacts synced</span></div>' +
                    '</div></div>';
            card.addEventListener('click', function() { selectList(list.id); });
            container.appendChild(card);
        });
    }

    function initMiniMaps() {
        listsData.forEach(function(list) {
            if (miniMapsInited.has(list.id)) return;
            if (!list.polygon || list.polygon.length < 3) return;
            var el = document.getElementById('dc-preview-' + list.id);
            if (!el) return;
            miniMapsInited.add(list.id);
            var mm = L.map(el, { zoomControl:false, attributionControl:false, dragging:false, scrollWheelZoom:false, doubleClickZoom:false, boxZoom:false, keyboard:false, touchZoom:false });
            var tl = L.tileLayer(tileUrl, { maxZoom: 19 }).addTo(mm);
            var loader = document.getElementById('dc-loader-' + list.id);
            if (loader) tl.on('load', function() { loader.classList.add('loaded'); });
            var polygon = L.polygon(list.polygon, { color:'#6366f1', weight:2, opacity:0.9, fillColor:'#6366f1', fillOpacity:0.15 }).addTo(mm);
            miniMaps[list.id] = mm;
            mm.invalidateSize();
            mm.fitBounds(polygon.getBounds(), { padding: [10, 10] });
        });
    }

    function refreshMiniMaps() {
        Object.keys(miniMaps).forEach(function(id) {
            var mm = miniMaps[id];
            var list = listsData.find(function(x) { return x.id == id; });
            mm.invalidateSize();
            if (list && list.polygon && list.polygon.length >= 3) mm.fitBounds(L.polygon(list.polygon).getBounds(), { padding: [10, 10] });
        });
    }

    function selectList(listId, restore) {
        selectedListId = listId;
        var listObj = listsData.find(function(l) { return l.id == listId; });
        selectedListDataSource = listObj ? (listObj.data_source || 'Companies Office') : 'Companies Office';
        currentPage = 1;
        filterMode = null; currentFilterField = null;
        if (restore && restoreFilterState(listId)) {
            // Restored filters from localStorage
        } else {
            activeFilters = []; freeformSearch = '';
        }
        renderChips();
        // Persist selection
        try { localStorage.setItem('bcs_dc_selectedList', listId || ''); } catch(e) {}
        var fi = document.getElementById('dc-filter-input');
        fi.value = freeformSearch || ''; fi.placeholder = 'Search/filter...';
        closeFilterDropdown();
        // Sync perPage dropdown if restored
        var ppSel = document.getElementById('dc-per-page');
        if (ppSel) ppSel.value = perPage;
        selectedContactIds.clear(); selectAllFilterMode = false; updateSelectionToolbar();

        var list = listsData.find(function(x) { return x.id == listId; });
        var nameEl = document.getElementById('dc-selected-name');
        if (list) {
            nameEl.innerHTML = dirLogo(list.directory_name, 'dd-trigger-logo') + ' ' + escapeHtml(list.name);
        } else {
            nameEl.textContent = '-- Select a Directory List --';
        }
        document.getElementById('dc-dropdown').classList.remove('open');
        document.querySelectorAll('.dc-card').forEach(function(c) { c.classList.toggle('selected', c.dataset.listId == listId); });

        if (!selectedListId) {
            document.getElementById('dc-prompt-card').style.display = '';
            document.getElementById('dc-results-card').style.display = 'none';
            document.getElementById('dc-filter-bar').style.display = 'none';
            document.getElementById('dc-stats').style.display = 'none';
            return;
        }
        document.getElementById('dc-prompt-card').style.display = 'none';
        document.getElementById('dc-filter-bar').style.display = '';
        document.getElementById('dc-stats').style.display = '';
        document.getElementById('dc-results-card').style.display = '';
        loadSyncStatus();
        loadContacts();
    }

    // Load lists on page init
    fetch(baseUrl + 'api/directory-contacts/lists')
        .then(function(r) { if (!r.ok) throw new Error('API Error: ' + r.status); return r.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Failed to load lists');
            listsData = data.lists; listsLoaded = true;
            renderListCards(); initMiniMaps();
            // Restore previously selected list
            try {
                var saved = localStorage.getItem('bcs_dc_selectedList');
                if (saved && listsData.some(function(l) { return l.id == saved; })) {
                    selectList(saved, true);
                }
            } catch(e) {}
        })
        .catch(function(err) {
            listsLoaded = true;
            document.getElementById('dc-cards-container').innerHTML = '<div class="dc-loading" style="color:#e74c3c">Failed to load lists: ' + escapeHtml(err.message) + '</div>';
        });

    // ======== FILTER BAR ========
    var filterInput = document.getElementById('dc-filter-input');
    var filterDropdown = document.getElementById('dc-filter-dropdown');

    document.getElementById('dc-filter-bar').addEventListener('click', function(e) {
        if (e.target.closest('.filter-chip-remove')) return;
        filterInput.focus();
    });

    filterInput.addEventListener('focus', function() { showFilterDropdown(); });

    filterInput.addEventListener('input', function() {
        var val = this.value;
        if (filterMode === 'value' || filterMode === 'numeric-value') { closeFilterDropdown(); }
        else {
            showFilterDropdown(val);
            clearTimeout(freeformTimer);
            freeformTimer = setTimeout(function() {
                var hadSearch = freeformSearch.length > 0;
                freeformSearch = val;
                if (!filterMode && (val.length > 0 || hadSearch)) { currentPage = 1; loadContacts(); }
            }, 400);
        }
    });

    filterInput.addEventListener('keydown', function(e) {
        var items = filterDropdown.querySelectorAll('.filter-dd-item');
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!filterDropdown.classList.contains('open')) { showFilterDropdown(); return; }
            ddActiveIndex = Math.min(ddActiveIndex + 1, items.length - 1); updateDdActive(items);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault(); ddActiveIndex = Math.max(ddActiveIndex - 1, -1); updateDdActive(items);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (filterDropdown.classList.contains('open') && ddActiveIndex >= 0 && items[ddActiveIndex]) items[ddActiveIndex].click();
            else if (filterMode === 'numeric-value' && this.value.trim()) addNumericValue(this.value.trim());
            else if (filterMode === 'value' && this.value.trim()) addValueToFilter(this.value.trim());
            else if (!filterMode && this.value.trim()) { clearTimeout(freeformTimer); freeformSearch = this.value.trim(); currentPage = 1; loadContacts(); closeFilterDropdown(); }
        } else if (e.key === 'Escape') {
            if (filterMode === 'value' || filterMode === 'numeric-value') { resetFilterInput(); }
            else closeFilterDropdown();
        } else if (e.key === 'Backspace' && this.value === '') {
            if (activeFilters.length > 0) { activeFilters.pop(); renderChips(); currentPage = 1; loadContacts(); }
        } else if ((e.key === ',' || e.key === 'Tab') && filterMode === 'value' && this.value.trim()) {
            e.preventDefault(); addValueToFilter(this.value.trim());
        }
    });

    function showFilterDropdown(query) {
        query = (query || '').toLowerCase().trim();
        if (filterMode === 'value') { closeFilterDropdown(); return; }
        var html = '';
        var matchingFields = filterFields.filter(function(f) { return !query || f.label.toLowerCase().indexOf(query) !== -1 || f.key.toLowerCase().indexOf(query) !== -1; });
        if (matchingFields.length > 0) {
            html += '<div class="filter-dd-section-label">Filter by</div>';
            matchingFields.forEach(function(f) {
                html += '<div class="filter-dd-item" data-action="select-field" data-field-key="' + f.key + '" data-field-label="' + escapeHtml(f.label) + '">' +
                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>' +
                    '<span>' + escapeHtml(f.label) + '</span></div>';
            });
        }
        var matchingPrebuilt = [];
        prebuiltFilters.forEach(function(p, origIdx) { if (!query || p.label.toLowerCase().indexOf(query) !== -1) matchingPrebuilt.push({ preset: p, origIdx: origIdx }); });
        if (matchingPrebuilt.length > 0) {
            html += '<div class="filter-dd-divider"></div><div class="filter-dd-section-label">Quick filters</div>';
            matchingPrebuilt.forEach(function(item) {
                var p = item.preset;
                html += '<div class="filter-dd-item" data-action="prebuilt" data-prebuilt-index="' + item.origIdx + '">' +
                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>' +
                    '<span>' + escapeHtml(p.label) + '</span><span class="filter-dd-item-desc">' + (p.boolean ? 'boolean' : p.values.length + ' values') + '</span></div>';
            });
        }
        if (!query) { html += '<div class="filter-dd-divider"></div><div class="filter-dd-hint">Type to search across all fields, or select a filter above</div>'; }
        if (html) {
            filterDropdown.innerHTML = html; ddActiveIndex = -1; filterDropdown.classList.add('open');
            filterDropdown.querySelectorAll('.filter-dd-item').forEach(function(item) {
                item.addEventListener('click', function(e) {
                    e.stopPropagation();
                    if (this.dataset.action === 'select-field') selectFilterField(this.dataset.fieldKey, this.dataset.fieldLabel);
                    else if (this.dataset.action === 'prebuilt') applyPrebuiltFilter(parseInt(this.dataset.prebuiltIndex));
                });
            });
        } else closeFilterDropdown();
    }

    function closeFilterDropdown() { filterDropdown.classList.remove('open'); ddActiveIndex = -1; }
    function updateDdActive(items) {
        items.forEach(function(item, i) { item.classList.toggle('active', i === ddActiveIndex); });
        if (ddActiveIndex >= 0 && items[ddActiveIndex]) items[ddActiveIndex].scrollIntoView({ block: 'nearest' });
    }
    function selectFilterField(key, label) {
        var fieldDef = filterFields.find(function(f) { return f.key === key; });
        if (fieldDef && fieldDef.boolean) {
            // Boolean field — show options dropdown instead of free text
            currentFilterField = { key: key, label: label };
            filterInput.value = '';
            filterInput.placeholder = 'Select ' + label + '...';
            var html = '<div class="filter-dd-section-label">' + escapeHtml(label) + '</div>';
            fieldDef.options.forEach(function(opt) {
                html += '<div class="filter-dd-item" data-action="bool-value" data-value="' + escapeHtml(opt) + '">' +
                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/>' +
                    (opt === 'yes' ? '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>' : '<path stroke-linecap="round" stroke-linejoin="round" d="M15 9l-6 6M9 9l6 6"/>') +
                    '</svg>' +
                    '<span>' + opt.charAt(0).toUpperCase() + opt.slice(1) + '</span></div>';
            });
            filterDropdown.innerHTML = html; ddActiveIndex = -1; filterDropdown.classList.add('open');
            filterDropdown.querySelectorAll('.filter-dd-item').forEach(function(item) {
                item.addEventListener('click', function(e) {
                    e.stopPropagation();
                    addValueToFilter(this.dataset.value);
                });
            });
            return;
        }
        if (fieldDef && fieldDef.numeric) {
            // Numeric field — show operator picker, then prompt for number
            currentFilterField = { key: key, label: label };
            filterInput.value = '';
            filterInput.placeholder = 'Select comparison...';
            var opLabels = { '>=': 'Greater than or equal to', '=': 'Equal to', '<=': 'Less than or equal to' };
            var opIcons = {
                '>=': '<path stroke-linecap="round" stroke-linejoin="round" d="M7 8l5 4-5 4M7 4h10"/>',
                '=':  '<path stroke-linecap="round" stroke-linejoin="round" d="M5 9h14M5 15h14"/>',
                '<=': '<path stroke-linecap="round" stroke-linejoin="round" d="M17 8l-5 4 5 4M7 4h10"/>'
            };
            var html = '<div class="filter-dd-section-label">' + escapeHtml(label) + '</div>';
            fieldDef.operators.forEach(function(op) {
                html += '<div class="filter-dd-item" data-action="numeric-op" data-op="' + escapeHtml(op) + '">' +
                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' + (opIcons[op] || '') + '</svg>' +
                    '<span>' + escapeHtml(opLabels[op] || op) + '</span></div>';
            });
            filterDropdown.innerHTML = html; ddActiveIndex = -1; filterDropdown.classList.add('open');
            filterDropdown.querySelectorAll('.filter-dd-item').forEach(function(item) {
                item.addEventListener('click', function(e) {
                    e.stopPropagation();
                    var op = this.dataset.op;
                    filterMode = 'numeric-value';
                    currentFilterField.numericOp = op;
                    filterInput.value = '';
                    filterInput.placeholder = label + ' ' + op + ' (enter a number)...';
                    filterInput.type = 'number'; filterInput.min = '0';
                    closeFilterDropdown(); filterInput.focus();
                });
            });
            return;
        }
        filterMode = 'value'; currentFilterField = { key: key, label: label };
        filterInput.value = ''; filterInput.placeholder = 'Enter ' + label + ' value (use * for wildcards)...';
        closeFilterDropdown(); filterInput.focus();
    }
    function resetFilterInput() {
        filterMode = null; currentFilterField = null;
        filterInput.type = 'text'; filterInput.removeAttribute('min');
        filterInput.value = freeformSearch; filterInput.placeholder = 'Search/filter...';
        closeFilterDropdown();
    }
    function addNumericValue(raw) {
        var num = parseInt(raw, 10);
        if (isNaN(num) || num < 0) return;
        if (!currentFilterField || !currentFilterField.numericOp) return;
        var combined = currentFilterField.numericOp + num;
        // Numeric filters replace rather than accumulate
        var existing = activeFilters.find(function(f) { return f.field === currentFilterField.key; });
        if (existing) existing.values = [combined];
        else activeFilters.push({ field: currentFilterField.key, label: currentFilterField.label, values: [combined] });
        filterMode = null; currentFilterField = null;
        filterInput.type = 'text'; filterInput.removeAttribute('min');
        filterInput.value = ''; filterInput.placeholder = 'Search/filter...';
        freeformSearch = '';
        renderChips(); currentPage = 1; loadContacts(); filterInput.focus();
    }
    function addValueToFilter(value) {
        if (!currentFilterField) return;
        var fieldDef = filterFields.find(function(f) { return f.key === currentFilterField.key; });
        var existing = activeFilters.find(function(f) { return f.field === currentFilterField.key; });
        if (existing) {
            if (fieldDef && fieldDef.boolean) existing.values = [value]; // boolean: replace, not accumulate
            else if (existing.values.indexOf(value) === -1) existing.values.push(value);
        }
        else activeFilters.push({ field: currentFilterField.key, label: currentFilterField.label, values: [value] });
        filterMode = null; currentFilterField = null; filterInput.value = ''; filterInput.placeholder = 'Search/filter...';
        freeformSearch = '';
        renderChips(); currentPage = 1; loadContacts(); filterInput.focus();
    }
    function applyPrebuiltFilter(index) {
        var preset = prebuiltFilters[index]; if (!preset) return;
        var existing = activeFilters.find(function(f) { return f.field === preset.field; });
        if (existing) { preset.values.forEach(function(v) { if (existing.values.indexOf(v) === -1) existing.values.push(v); }); }
        else { var fd = filterFields.find(function(f) { return f.key === preset.field; }); activeFilters.push({ field: preset.field, label: fd ? fd.label : preset.label, values: preset.values.slice() }); }
        filterInput.value = ''; freeformSearch = '';
        closeFilterDropdown(); renderChips(); currentPage = 1; loadContacts(); filterInput.focus();
    }
    function renderChips() {
        var container = document.getElementById('dc-filter-chips'); var html = '';
        activeFilters.forEach(function(filter, fi) {
            var valuesText = filter.values.map(function(v) { return escapeHtml(v); }).join(' | ');
            html += '<div class="filter-chip" data-filter-index="' + fi + '"><span class="filter-chip-field">' + escapeHtml(filter.label) + ':</span><span class="filter-chip-values" title="' + escapeHtml(filter.values.join(' | ')) + '">' + valuesText + '</span><span class="filter-chip-remove" data-filter-index="' + fi + '">&times;</span></div>';
        });
        container.innerHTML = html;
        container.querySelectorAll('.filter-chip-remove').forEach(function(btn) {
            btn.addEventListener('click', function(e) { e.stopPropagation(); activeFilters.splice(parseInt(this.dataset.filterIndex), 1); renderChips(); currentPage = 1; loadContacts(); });
        });
    }

    // ======== SELECTION ========
    var lastCheckedCb = null; // track last clicked checkbox for shift-click range selection

    document.getElementById('dc-select-all').addEventListener('change', function() {
        var checked = this.checked;
        document.querySelectorAll('.dc-row-cb').forEach(function(cb) {
            cb.checked = checked;
            var id = parseInt(cb.dataset.contactId);
            if (checked) selectedContactIds.add(id); else selectedContactIds.delete(id);
        });
        lastCheckedCb = null;
        selectAllFilterMode = false;
        updateSelectionToolbar();
    });

    function onRowCheckboxClick(e) {
        var cb = e.target;
        var id = parseInt(cb.dataset.contactId);

        // Shift-click: select/deselect range between last clicked and current
        // (click event is a MouseEvent so e.shiftKey is available)
        if (e.shiftKey && lastCheckedCb && lastCheckedCb !== cb) {
            e.preventDefault(); // prevent default toggle, we'll set checked manually
            var allCbs = Array.from(document.querySelectorAll('.dc-row-cb'));
            var startIdx = allCbs.indexOf(lastCheckedCb);
            var endIdx = allCbs.indexOf(cb);
            if (startIdx > -1 && endIdx > -1) {
                var lo = Math.min(startIdx, endIdx);
                var hi = Math.max(startIdx, endIdx);
                var checked = lastCheckedCb.checked; // match the state of the anchor checkbox
                for (var i = lo; i <= hi; i++) {
                    allCbs[i].checked = checked;
                    var rid = parseInt(allCbs[i].dataset.contactId);
                    if (checked) selectedContactIds.add(rid); else selectedContactIds.delete(rid);
                }
            }
        } else {
            // Normal click — browser already toggled cb.checked
            if (cb.checked) selectedContactIds.add(id); else selectedContactIds.delete(id);
        }

        lastCheckedCb = cb;
        selectAllFilterMode = false;
        updateSelectionToolbar();
        // Update header checkbox
        var allCbs2 = document.querySelectorAll('.dc-row-cb');
        var allChecked = allCbs2.length > 0 && Array.from(allCbs2).every(function(c) { return c.checked; });
        document.getElementById('dc-select-all').checked = allChecked;
    }

    function updateSelectionToolbar() {
        var toolbar = document.getElementById('dc-sel-toolbar');
        var count = selectAllFilterMode ? lastTotal : selectedContactIds.size;
        if (count > 0) {
            toolbar.style.display = '';
            var label = selectAllFilterMode ? fmtNum(count) + ' selected (all matching filter)' : fmtNum(count) + ' selected';
            document.getElementById('dc-sel-count').textContent = label;
        } else {
            toolbar.style.display = 'none';
        }
        // Show "enrich all matching filter" button whenever contacts are loaded
        var enrichAllToolbar = document.getElementById('dc-enrich-all-toolbar');
        var selAllBtn = document.getElementById('dc-sel-all-filter');
        if (lastTotal > 0 && !selectAllFilterMode) {
            enrichAllToolbar.style.display = '';
            selAllBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg> Enrich all ' + fmtNum(lastTotal) + ' matching filter';
        } else {
            enrichAllToolbar.style.display = 'none';
        }
    }

    window.ceClearSelection = function() {
        selectedContactIds.clear(); selectAllFilterMode = false;
        document.getElementById('dc-select-all').checked = false;
        document.querySelectorAll('.dc-row-cb').forEach(function(cb) { cb.checked = false; });
        updateSelectionToolbar();
    };

    // ======== PAGINATION ========
    document.getElementById('dc-btn-first').addEventListener('click', function() { currentPage = 1; loadContacts(); });
    document.getElementById('dc-btn-prev').addEventListener('click', function() { if (currentPage > 1) { currentPage--; loadContacts(); } });
    document.getElementById('dc-btn-next').addEventListener('click', function() { if (currentPage < totalPages) { currentPage++; loadContacts(); } });
    document.getElementById('dc-btn-last').addEventListener('click', function() { currentPage = totalPages; loadContacts(); });

    document.getElementById('dc-per-page').addEventListener('change', function() {
        perPage = parseInt(this.value);
        currentPage = 1;
        loadContacts();
    });

    var pageInput = document.getElementById('dc-page-input');
    pageInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            var val = parseInt(this.value);
            if (val >= 1 && val <= totalPages && val !== currentPage) {
                currentPage = val;
                loadContacts();
            } else {
                this.value = currentPage;
            }
        }
    });
    pageInput.addEventListener('blur', function() {
        var val = parseInt(this.value);
        if (val >= 1 && val <= totalPages && val !== currentPage) {
            currentPage = val;
            loadContacts();
        } else {
            this.value = currentPage;
        }
    });

    // ======== LOAD SYNC STATUS ========
    function loadSyncStatus() {
        if (!selectedListId) return;
        fetch(baseUrl + 'api/directory-contacts/sync-status?list_id=' + selectedListId)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) return;
                document.getElementById('dc-stat-biz').textContent = fmtNum(data.total_businesses);
                document.getElementById('dc-stat-synced').textContent = fmtNum(data.synced_businesses);
                document.getElementById('dc-stat-unsynced').textContent = fmtNum(data.unsynced_businesses);
                document.getElementById('dc-stat-contacts').textContent = fmtNum(data.total_contacts);
            }).catch(function() {});
    }

    // ======== LOAD CONTACTS ========
    function buildFilterParams() {
        var params = '';
        if (activeFilters.length > 0) {
            var fp = activeFilters.map(function(f) { return { field: f.field, values: f.values }; });
            params += '&filters=' + encodeURIComponent(JSON.stringify(fp));
        }
        if (freeformSearch && activeFilters.length === 0) params += '&search=' + encodeURIComponent(freeformSearch);
        return params;
    }

    function loadContacts() {
        if (!selectedListId) return;
        saveFilterState();
        var params = 'list_id=' + selectedListId + '&page=' + currentPage + '&per_page=' + perPage + buildFilterParams();

        // Clear selection on every reload (page change, filter change, per-page change)
        selectedContactIds.clear();
        selectAllFilterMode = false;
        document.getElementById('dc-select-all').checked = false;
        updateSelectionToolbar();

        document.getElementById('dc-tbody').innerHTML =
            '<tr><td colspan="12" style="text-align:center;padding:30px;color:var(--text-secondary)"><span class="stat-loading"></span> Loading contacts...</td></tr>';

        fetch(baseUrl + 'api/directory-contacts/list?' + params)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.error || 'Failed to load contacts');
                totalPages = data.total_pages || 1;
                lastTotal = data.total;
                renderContacts(data.contacts);
                updatePagination(data.total);
                updateSelectionToolbar();
            })
            .catch(function(err) {
                document.getElementById('dc-tbody').innerHTML =
                    '<tr><td colspan="12" style="text-align:center;padding:30px;color:#e74c3c">' + escapeHtml(err.message) + '</td></tr>';
            });
    }

    // ======== RENDER CONTACTS TABLE ========
    function renderContacts(contacts) {
        lastCheckedCb = null; // reset shift-click anchor on re-render
        var tbody = document.getElementById('dc-tbody');
        if (!contacts || contacts.length === 0) {
            tbody.innerHTML = '<tr><td colspan="12" style="text-align:center;padding:40px;color:var(--text-secondary)">No contacts found</td></tr>';
            return;
        }
        var html = '';
        contacts.forEach(function(c) {
            var isChecked = selectedContactIds.has(c.id) || selectAllFilterMode;
            var logoCell;
            if (c.has_logo) {
                var logoId = c.data_source === 'Google Maps' ? c.google_maps_id : c.nzbn;
                var logoType = c.data_source === 'Google Maps' ? 'Google Maps' : 'Companies Office';
                logoCell = '<img src="' + baseUrl + 'api/businesses/logo?id=' + encodeURIComponent(logoId) + '&type=' + encodeURIComponent(logoType) + '" alt="" loading="lazy">';
            }
            else logoCell = '<span class="logo-placeholder">' + escapeHtml((c.business_name || '?').charAt(0).toUpperCase()) + '</span>';

            var seniorityHtml;
            if (c.seniority) {
                var cls = 'seniority-badge';
                var s = c.seniority.toLowerCase();
                if (s === 'c_suite' || s === 'owner' || s === 'founder') cls += ' c-suite';
                else if (s === 'vp') cls += ' vp';
                else if (s === 'director') cls += ' director';
                else if (s === 'manager') cls += ' manager';
                else if (s === 'senior') cls += ' senior';
                seniorityHtml = '<span class="' + cls + '">' + escapeHtml(c.seniority.replace('_', ' ')) + '</span>';
            } else seniorityHtml = '<span style="color:var(--text-secondary)">-</span>';

            var loc = [c.city, c.country].filter(Boolean).join(', ') || '-';

            var linkedinHtml = '';
            if (c.linkedin_url) {
                linkedinHtml = '<a class="linkedin-link" href="' + escapeHtml(c.linkedin_url) + '" target="_blank" rel="noopener" title="LinkedIn"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg></a>';
            }

            html += '<tr>' +
                '<td class="cb-cell"><input type="checkbox" class="dc-row-cb" data-contact-id="' + c.id + '"' + (isChecked ? ' checked' : '') + '></td>' +
                '<td class="logo-cell">' + logoCell + '</td>' +
                '<td><span' + (c.google_maps_id ? ' data-biz-gm="' + escapeHtml(c.google_maps_id) + '"' : (c.nzbn ? ' data-biz-nzbn="' + escapeHtml(c.nzbn) + '"' : '')) + '>' + escapeHtml(c.business_name) + '</span></td>' +
                '<td>' + escapeHtml(c.first_name) + '</td>' +
                '<td>' + escapeHtml(c.last_name) + '</td>' +
                '<td>' + escapeHtml(c.title || '-') + '</td>' +
                '<td>' + seniorityHtml + '</td>' +
                '<td>' + escapeHtml(loc) + '</td>' +
                '<td>' + (c.email ? '<a href="mailto:' + escapeHtml(c.email) + '" style="color:var(--primary-color);text-decoration:none;font-size:12px">' + escapeHtml(c.email) + '</a>' : '<span style="color:var(--text-secondary)">-</span>') + '</td>' +
                '<td>' + (c.direct_phone ? '<a href="tel:' + escapeHtml(c.direct_phone) + '" style="color:var(--text-primary);text-decoration:none;font-size:12px">' + escapeHtml(c.direct_phone) + '</a>' : '<span style="color:var(--text-secondary)">-</span>') + '</td>' +
                '<td>' + linkedinHtml + '</td>' +
                '<td><button class="enrich-icon-btn" title="Enrich this contact" data-contact-id="' + c.id + '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg></button></td>' +
                '</tr>';
        });
        tbody.innerHTML = html;

        // Attach checkbox handlers
        tbody.querySelectorAll('.dc-row-cb').forEach(function(cb) { cb.addEventListener('click', onRowCheckboxClick); });
        // Attach enrich button handlers
        tbody.querySelectorAll('.enrich-icon-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var cid = parseInt(this.dataset.contactId);
                window.ceOpenModal('single', [cid]);
            });
        });
    }

    // ======== PAGINATION UPDATE ========
    function updatePagination(total) {
        var from = total === 0 ? 0 : ((currentPage - 1) * perPage) + 1;
        var to = Math.min(currentPage * perPage, total);
        document.getElementById('dc-summary').textContent = total.toLocaleString() + ' total contacts';
        document.getElementById('dc-page-info').textContent = 'Showing ' + from.toLocaleString() + ' \u2013 ' + to.toLocaleString() + ' of ' + total.toLocaleString();
        document.getElementById('dc-page-input').value = currentPage;
        document.getElementById('dc-page-input').max = totalPages;
        document.getElementById('dc-page-total').textContent = totalPages;
        document.getElementById('dc-btn-first').disabled = (currentPage <= 1);
        document.getElementById('dc-btn-prev').disabled  = (currentPage <= 1);
        document.getElementById('dc-btn-next').disabled   = (currentPage >= totalPages);
        document.getElementById('dc-btn-last').disabled   = (currentPage >= totalPages);
    }

    // ======== ENRICHMENT MODAL (IIFE) ========
    (function() {
        var ceIds = [];           // Contact IDs to enrich
        var ceEmailAvail = 0;
        var cePhoneAvail = 0;
        var ceIsRunning = false;
        var ceStopRequested = false;
        var ceProcessed = 0;
        var ceTotal = 0;
        var ceRateTimestamps = [];
        var ceRevealPhone = false;

        // Move modal to body to escape overflow clipping
        document.body.appendChild(document.getElementById('ce-modal'));

        window.ceOpenModal = function(mode, ids) {
            // Reset
            document.getElementById('ce-setup').style.display = '';
            document.getElementById('ce-running').style.display = 'none';
            document.getElementById('ce-log').innerHTML = '';
            document.getElementById('ce-opt-email').checked = true;
            document.getElementById('ce-opt-phone').checked = false;
            document.getElementById('ce-start-btn').disabled = true;
            document.getElementById('ce-stat-total').innerHTML = '<span class="ce-stat-loading"></span>';
            document.getElementById('ce-stat-email').innerHTML = '<span class="ce-stat-loading"></span>';
            document.getElementById('ce-stat-phone').innerHTML = '<span class="ce-stat-loading"></span>';
            document.getElementById('ce-credit-est').textContent = '--';
            document.getElementById('ce-stat-enriched-row').style.display = 'none';
            ceEmailAvail = 0; cePhoneAvail = 0; ceIds = [];
            ceIsRunning = false; ceStopRequested = false;

            document.getElementById('ce-modal').classList.add('active');

            // Determine which contacts
            var statsUrl = baseUrl + 'api/directory-contacts/enrichment-stats?';
            if (mode === 'single' && ids && ids.length > 0) {
                statsUrl += 'ids=' + ids.join(',');
            } else if (mode === 'selected') {
                statsUrl += 'ids=' + Array.from(selectedContactIds).join(',');
            } else if (mode === 'filter') {
                statsUrl += 'list_id=' + selectedListId + buildFilterParams();
            }

            fetch(statsUrl)
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (!data.success) throw new Error(data.error || 'Failed to load stats');
                    ceIds = data.contact_ids || [];
                    ceEmailAvail = data.email_available || 0;
                    cePhoneAvail = data.phone_available || 0;
                    var alreadyEnriched = data.already_enriched || 0;
                    document.getElementById('ce-stat-total').innerHTML = '<span class="ce-stat-value">' + fmtNum(data.total) + '</span>';
                    if (alreadyEnriched > 0) {
                        document.getElementById('ce-stat-enriched-row').style.display = '';
                        document.getElementById('ce-stat-enriched').innerHTML = '<span class="ce-stat-value">' + fmtNum(alreadyEnriched) + '</span>';
                    } else {
                        document.getElementById('ce-stat-enriched-row').style.display = 'none';
                    }
                    document.getElementById('ce-stat-email').innerHTML = '<span class="ce-stat-value">' + fmtNum(ceEmailAvail) + '</span>';
                    document.getElementById('ce-stat-phone').innerHTML = '<span class="ce-stat-value">' + fmtNum(cePhoneAvail) + '</span>';
                    window.ceUpdateCredits();
                    document.getElementById('ce-start-btn').disabled = false;
                })
                .catch(function(err) {
                    document.getElementById('ce-stat-total').innerHTML = '<span style="color:#e74c3c">Error</span>';
                    document.getElementById('ce-stat-email').innerHTML = '<span style="color:#e74c3c">' + escapeHtml(err.message) + '</span>';
                    document.getElementById('ce-stat-phone').innerHTML = '';
                });
        };

        window.ceCloseModal = async function() {
            if (ceIsRunning) {
                if (!await AppUI.confirm('Enrichment is running. Stop and close?')) return;
                ceStopRequested = true;
            }
            document.getElementById('ce-modal').classList.remove('active');
        };

        window.ceUpdateCredits = function() {
            var emailChecked = document.getElementById('ce-opt-email').checked;
            var phoneChecked = document.getElementById('ce-opt-phone').checked;
            var credits = (emailChecked ? ceEmailAvail : 0) + (phoneChecked ? cePhoneAvail * 9 : 0);
            document.getElementById('ce-credit-est').textContent = fmtNum(credits);
            document.getElementById('ce-phone-note').style.display = phoneChecked ? '' : 'none';
            // Disable start if nothing to enrich
            // Count contacts that will actually be enriched (have at least one selected data type available)
            var enrichable = 0;
            if (emailChecked && phoneChecked) {
                // Union: contacts that have email OR phone available — approximate with max
                enrichable = Math.max(ceEmailAvail, cePhoneAvail);
            } else if (emailChecked) {
                enrichable = ceEmailAvail;
            } else if (phoneChecked) {
                enrichable = cePhoneAvail;
            }
            // Can't exceed total unenriched
            if (enrichable > ceIds.length) enrichable = ceIds.length;
            var btn = document.getElementById('ce-start-btn');
            if (ceIds.length > 0 && enrichable > 0 && (emailChecked || phoneChecked)) {
                btn.disabled = false;
                btn.textContent = 'Start Enrichment (' + fmtNum(enrichable) + ' contacts)';
            } else {
                btn.disabled = true;
                btn.textContent = ceIds.length === 0 ? 'All contacts already enriched' : 'Start Enrichment';
            }
        };

        window.ceStartEnrichment = function() {
            var revealEmail = document.getElementById('ce-opt-email').checked;
            var revealPhone = document.getElementById('ce-opt-phone').checked;
            if (!revealEmail && !revealPhone) return;

            ceIsRunning = true;
            ceStopRequested = false;
            ceRevealPhone = revealPhone;
            ceProcessed = 0;
            ceTotal = ceIds.length;
            ceRateTimestamps = [];

            document.getElementById('ce-setup').style.display = 'none';
            document.getElementById('ce-running').style.display = '';
            document.getElementById('ce-run-total').textContent = fmtNum(ceTotal);
            document.getElementById('ce-run-processed').textContent = '0';
            document.getElementById('ce-run-pct').textContent = '0.0%';
            document.getElementById('ce-run-label').textContent = 'Starting enrichment...';
            document.getElementById('ce-stop-btn').disabled = false;
            document.getElementById('ce-stop-btn').textContent = 'Stop Enrichment';

            ceAddLog('Starting enrichment of ' + ceTotal + ' contacts...', 'info');

            // Chunk IDs into batches of 10
            var batches = [];
            for (var i = 0; i < ceIds.length; i += 10) {
                batches.push(ceIds.slice(i, i + 10));
            }

            processBatches(batches, 0, revealEmail, revealPhone);
        };

        function processBatches(batches, index, revealEmail, revealPhone) {
            if (ceStopRequested || index >= batches.length) {
                finishEnrichment(ceStopRequested ? 'Enrichment stopped by user.' : 'Enrichment complete!');
                return;
            }

            var batch = batches[index];

            fetch(baseUrl + 'api/directory-contacts/enrich-batch', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    ids: batch,
                    reveal_email: revealEmail,
                    reveal_phone: revealPhone
                })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.error || 'Batch failed');
                var results = data.results || [];
                results.forEach(function(r) {
                    ceProcessed++;
                    ceRateTimestamps.push(Date.now());

                    if (r.status === 'success') {
                        var parts = [r.name];
                        if (r.email) parts.push(r.email);
                        if (r.phone) parts.push(r.phone);
                        ceAddLog(parts.join(' | '), 'success');
                    } else if (r.status === 'no_match') {
                        ceAddLog(r.name + ' - no match in Apollo', 'warning');
                    } else {
                        ceAddLog(r.name + ' - ' + (r.error || 'error'), 'failed');
                    }
                });

                updateRunProgress();

                // Next batch
                if (!ceStopRequested) {
                    processBatches(batches, index + 1, revealEmail, revealPhone);
                } else {
                    finishEnrichment('Enrichment stopped by user.');
                }
            })
            .catch(function(err) {
                ceAddLog('Batch error: ' + err.message, 'failed');
                // Continue to next batch on error
                ceProcessed += batch.length;
                updateRunProgress();
                if (!ceStopRequested) processBatches(batches, index + 1, revealEmail, revealPhone);
                else finishEnrichment('Enrichment stopped by user.');
            });
        }

        function updateRunProgress() {
            var pct = ceTotal > 0 ? (ceProcessed / ceTotal * 100) : 0;
            document.getElementById('ce-run-pct').textContent = pct.toFixed(1) + '%';
            document.getElementById('ce-run-processed').textContent = fmtNum(ceProcessed);
            document.getElementById('ce-run-label').textContent = 'Enriching contacts...';

            // Rate calculation (sliding 10s window)
            var now = Date.now();
            ceRateTimestamps = ceRateTimestamps.filter(function(t) { return now - t < 10000; });
            var rate = ceRateTimestamps.length > 0 ? (ceRateTimestamps.length / 10).toFixed(1) : '0.0';
            document.getElementById('ce-run-rate').textContent = rate;
        }

        function finishEnrichment(message) {
            ceIsRunning = false;
            ceAddLog(message, 'info');
            if (ceRevealPhone && !ceStopRequested) {
                ceAddLog('Phone numbers will be delivered asynchronously via webhook. Refresh the page in a few minutes.', 'info');
            }
            document.getElementById('ce-stop-btn').textContent = 'Done';
            document.getElementById('ce-stop-btn').disabled = true;
            document.getElementById('ce-run-pct').textContent = ceStopRequested ? document.getElementById('ce-run-pct').textContent : '100%';
            document.getElementById('ce-run-label').textContent = message;

            if (!ceStopRequested) {
                var msg = 'Enrichment complete! ' + ceProcessed + ' contacts enriched.';
                if (ceRevealPhone) msg += ' Phone numbers will arrive via webhook shortly.';
                Notify.success(msg);
            }

            // Refresh the table
            loadContacts();
            loadSyncStatus();
        }

        function ceAddLog(text, type) {
            var log = document.getElementById('ce-log');
            var entry = document.createElement('div');
            entry.className = 'log-entry log-' + type;
            var ts = new Date().toLocaleTimeString();
            entry.textContent = '[' + ts + '] ' + text;
            log.appendChild(entry);
            requestAnimationFrame(function() { log.scrollTop = log.scrollHeight; });
        }

        window.ceStopEnrichment = function() {
            if (!ceIsRunning) {
                window.ceCloseModal();
                return;
            }
            ceStopRequested = true;
            document.getElementById('ce-stop-btn').disabled = true;
            document.getElementById('ce-stop-btn').textContent = 'Stopping...';
            ceAddLog('Stop requested. Waiting for current batch to finish...', 'info');
        };
    })();

    // ======== DUPLICATE CHECK MODAL (IIFE) ========
    (function() {
        document.body.appendChild(document.getElementById('dup-modal'));

        window.dupOpenModal = function() {
            if (!selectedListId) return;
            document.getElementById('dup-modal').classList.add('active');
            document.getElementById('dup-loading').style.display = '';
            document.getElementById('dup-results').style.display = 'none';

            var params = 'list_id=' + encodeURIComponent(selectedListId);
            if (freeformSearch) params += '&search=' + encodeURIComponent(freeformSearch);
            if (activeFilters.length > 0) params += '&filters=' + encodeURIComponent(JSON.stringify(activeFilters));

            fetch(baseUrl + 'api/directory-contacts/duplicate-check?' + params)
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (!data.success) throw new Error(data.error || 'Unknown error');
                    document.getElementById('dup-loading').style.display = 'none';
                    document.getElementById('dup-results').style.display = '';

                    // Summary
                    var summaryHtml = '<div class="dup-summary-stat">' +
                        '<svg viewBox="0 0 24 24" fill="none" stroke="#8b5cf6" stroke-width="2" style="width:18px;height:18px"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>' +
                        '<strong>' + fmtNum(data.total_contacts) + '</strong> contacts scanned</div>' +
                        '<div class="dup-summary-stat">' +
                        '<svg viewBox="0 0 24 24" fill="none" stroke="' + (data.duplicate_groups > 0 ? '#ef4444' : '#10b981') + '" stroke-width="2" style="width:18px;height:18px"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>' +
                        '<strong>' + fmtNum(data.duplicate_groups) + '</strong> duplicate groups</div>' +
                        '<div class="dup-summary-stat">' +
                        '<strong>' + fmtNum(data.duplicate_contacts) + '</strong> contacts in duplicates</div>';
                    document.getElementById('dup-summary').innerHTML = summaryHtml;

                    // Groups
                    var groupsEl = document.getElementById('dup-groups');
                    if (data.groups.length === 0) {
                        groupsEl.innerHTML = '<div class="dup-no-results">' +
                            '<svg viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2" style="width:40px;height:40px;margin:0 auto 10px"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>' +
                            '<p>No duplicate contacts found.</p></div>';
                        return;
                    }

                    var html = '';
                    data.groups.forEach(function(group, gi) {
                        html += '<div class="dup-group">';
                        html += '<div class="dup-group-header" onclick="this.nextElementSibling.style.display=this.nextElementSibling.style.display===\'none\'?\'\':\'none\'">';
                        html += '<span>' + escapeHtml(group.business_name) + ' &mdash; ' + escapeHtml(group.first_name) + '</span>';
                        if (group.title) html += '<span style="font-weight:400;color:var(--text-secondary)">' + escapeHtml(group.title) + '</span>';
                        html += '<span class="dup-group-badge">' + group.count + ' duplicates</span>';
                        html += '</div>';
                        html += '<div class="dup-group-body">';
                        group.contacts.forEach(function(c) {
                            html += '<div class="dup-contact-row">';
                            html += '<span class="dup-contact-name">' + escapeHtml(c.full_name || (c.first_name + ' ' + c.last_name)) + '</span>';
                            html += '<span class="dup-contact-title">' + escapeHtml(c.title || '') + '</span>';
                            if (c.email) html += '<span class="dup-contact-email">' + escapeHtml(c.email) + '</span>';
                            if (c.direct_phone) html += '<span class="dup-contact-phone">' + escapeHtml(c.direct_phone) + '</span>';
                            if (c.linkedin_url) html += '<a href="' + escapeHtml(c.linkedin_url) + '" target="_blank" style="color:#0a66c2;font-size:12px" title="LinkedIn">LI</a>';
                            html += '</div>';
                        });
                        html += '</div></div>';
                    });
                    groupsEl.innerHTML = html;
                })
                .catch(function(err) {
                    document.getElementById('dup-loading').style.display = 'none';
                    document.getElementById('dup-results').style.display = '';
                    document.getElementById('dup-summary').innerHTML = '';
                    document.getElementById('dup-groups').innerHTML = '<div class="dup-no-results" style="color:#e74c3c">Error: ' + escapeHtml(err.message) + '</div>';
                });
        };

        window.dupCloseModal = function() {
            document.getElementById('dup-modal').classList.remove('active');
        };
    })();

    // ======== EXPORT CSV MODAL (IIFE) ========
    (function() {
        var csvMode = '';
        var csvParams = '';

        document.body.appendChild(document.getElementById('csv-modal'));

        window.csvOpenModal = function(mode) {
            csvMode = mode;
            document.getElementById('csv-start-btn').disabled = true;
            document.getElementById('csv-stat-contacts').innerHTML = '<span class="ce-stat-loading"></span>';
            document.getElementById('csv-stat-businesses').innerHTML = '<span class="ce-stat-loading"></span>';
            document.getElementById('csv-stat-enriched').innerHTML = '<span class="ce-stat-loading"></span>';

            document.getElementById('csv-modal').classList.add('active');

            // Build query string for this export scope
            if (mode === 'selected') {
                csvParams = 'ids=' + Array.from(selectedContactIds).join(',');
            } else {
                csvParams = 'list_id=' + selectedListId + buildFilterParams();
            }

            fetch(baseUrl + 'api/directory-contacts/export-stats?' + csvParams)
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (!data.success) throw new Error(data.error || 'Failed to load stats');
                    document.getElementById('csv-stat-contacts').innerHTML = '<span class="ce-stat-value">' + fmtNum(data.total_contacts) + '</span>';
                    document.getElementById('csv-stat-businesses').innerHTML = '<span class="ce-stat-value">' + fmtNum(data.unique_businesses) + '</span>';
                    document.getElementById('csv-stat-enriched').innerHTML = '<span class="ce-stat-value">' + fmtNum(data.enriched_contacts) + '</span>';
                    document.getElementById('csv-start-btn').disabled = data.total_contacts === 0;
                    document.getElementById('csv-start-btn').textContent = data.total_contacts > 0
                        ? 'Start Download (' + fmtNum(data.total_contacts) + ' contacts)'
                        : 'No contacts to export';
                })
                .catch(function(err) {
                    document.getElementById('csv-stat-contacts').innerHTML = '<span style="color:#e74c3c">Error</span>';
                    document.getElementById('csv-stat-businesses').innerHTML = '<span style="color:#e74c3c">' + escapeHtml(err.message) + '</span>';
                    document.getElementById('csv-stat-enriched').innerHTML = '';
                });
        };

        window.csvCloseModal = function() {
            document.getElementById('csv-modal').classList.remove('active');
        };

        window.csvStartDownload = function() {
            // Trigger file download via hidden link
            var url = baseUrl + 'api/directory-contacts/export-csv?' + csvParams;
            var a = document.createElement('a');
            a.href = url;
            a.download = '';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);

            Notify.success('CSV download started.');
            window.csvCloseModal();
        };
    })();

    // ======== COLUMN RESIZE ========
    (function() {
        var table = document.querySelector('.dc-table');
        var headerRow = table.querySelector('thead tr');
        var ths = headerRow.querySelectorAll('th[data-col]');
        var pinnedCols = {}; // data-col -> pixel width (user-set)
        var fixedWidth = 36 + 40 + 30 + 36; // cb + logo + linkedin + enrich
        var dragState = null;

        function distributeWidths() {
            var tableW = table.offsetWidth;
            var availW = tableW - fixedWidth;
            var pinnedTotal = 0;
            var flexCount = 0;

            ths.forEach(function(th) {
                var col = th.dataset.col;
                if (pinnedCols[col]) {
                    pinnedTotal += pinnedCols[col];
                } else {
                    flexCount++;
                }
            });

            var flexW = flexCount > 0 ? Math.max(50, (availW - pinnedTotal) / flexCount) : 50;

            ths.forEach(function(th) {
                var col = th.dataset.col;
                th.style.width = (pinnedCols[col] || flexW) + 'px';
            });
        }

        // Initial distribution
        distributeWidths();
        window.addEventListener('resize', distributeWidths);

        // Drag logic
        headerRow.addEventListener('mousedown', function(e) {
            var handle = e.target.closest('.col-resize-handle');
            if (!handle) return;
            e.preventDefault();

            var th = handle.parentElement;
            var startX = e.clientX;
            var startW = th.offsetWidth;
            handle.classList.add('active');
            table.classList.add('resizing');

            dragState = { th: th, handle: handle, startX: startX, startW: startW };

            function onMove(ev) {
                if (!dragState) return;
                var newW = Math.max(50, dragState.startW + (ev.clientX - dragState.startX));
                pinnedCols[dragState.th.dataset.col] = newW;
                distributeWidths();
            }

            function onUp() {
                if (dragState) {
                    dragState.handle.classList.remove('active');
                    table.classList.remove('resizing');
                    dragState = null;
                }
                document.removeEventListener('mousemove', onMove);
                document.removeEventListener('mouseup', onUp);
            }

            document.addEventListener('mousemove', onMove);
            document.addEventListener('mouseup', onUp);
        });

        // Double-click handle to reset that column
        headerRow.addEventListener('dblclick', function(e) {
            var handle = e.target.closest('.col-resize-handle');
            if (!handle) return;
            var col = handle.parentElement.dataset.col;
            delete pinnedCols[col];
            distributeWidths();
        });
    })();
});
</script>
