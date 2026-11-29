<style>
    .biz-controls {
        display: flex;
        gap: 12px;
        margin-bottom: 20px;
        flex-wrap: wrap;
        align-items: center;
    }
    .biz-controls input {
        padding: 8px 12px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        font-size: 14px;
        flex: 1; min-width: 200px;
    }

    /* ── Custom dropdown (map layer picker) ── */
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
        min-width: 260px;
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
    .custom-dropdown-trigger .dd-value { color: var(--text-primary); }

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
    .custom-dropdown.open .ml-panel { visibility: visible; opacity: 1; pointer-events: auto; }

    .ml-loading {
        display: flex; align-items: center; justify-content: center;
        gap: 10px; padding: 24px 12px; color: var(--text-secondary); font-size: 13px;
    }
    .ml-loading .stat-loading { width: 16px; height: 16px; }

    .ml-card {
        display: flex; gap: 12px; padding: 8px;
        border-radius: 8px; cursor: pointer;
        transition: background 0.1s; border: 2px solid transparent;
    }
    .ml-card:hover { background: var(--light-bg); }
    .ml-card.selected { border-color: var(--primary-color); background: rgba(99,102,241,0.04); }

    .ml-card-preview {
        width: 150px; height: 110px; border-radius: 6px;
        overflow: hidden; flex-shrink: 0; background: #e5e7eb; position: relative;
    }
    .ml-preview-loader {
        position: absolute; inset: 0;
        display: flex; align-items: center; justify-content: center;
        background: #e5e7eb; z-index: 10; transition: opacity 0.3s;
    }
    .ml-preview-loader.loaded { opacity: 0; pointer-events: none; }

    .ml-card-info { flex: 1; display: flex; flex-direction: column; gap: 4px; min-width: 0; }
    .ml-card-name {
        font-weight: 600; font-size: 14px; color: var(--text-primary);
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .ml-card-topstats { display: flex; gap: 6px; flex-wrap: wrap; font-size: 11px; color: var(--text-secondary); }
    .ml-card-topstats span { background: var(--light-bg); padding: 2px 6px; border-radius: 4px; white-space: nowrap; }

    .ml-card-sources { display: flex; flex-direction: column; gap: 2px; margin-top: 2px; }
    .ml-src-row { display: flex; align-items: center; gap: 4px; font-size: 11px; color: var(--text-secondary); }
    .ml-src-row svg { width: 14px; height: 14px; flex-shrink: 0; }
    .ml-src-count { font-weight: 600; color: var(--text-primary); min-width: 28px; }

    .stat-loading {
        display: inline-block; width: 12px; height: 12px;
        border: 1.5px solid var(--border-color); border-top-color: var(--primary-color);
        border-radius: 50%; animation: spin 0.8s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* Source toggle button group */
    .source-toggle {
        display: flex;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        overflow: hidden;
    }
    .source-btn {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border: none;
        background: var(--card-bg);
        font-size: 13px;
        cursor: pointer;
        border-right: 1px solid var(--border-color);
        transition: background 0.15s, color 0.15s;
        white-space: nowrap;
    }
    .source-btn:last-child { border-right: none; }
    .source-btn:hover { background: var(--light-bg); }
    .source-btn.selected {
        background: var(--primary-color);
        color: #fff;
    }
    .source-btn svg { width: 16px; height: 16px; flex-shrink: 0; }
    .source-count {
        font-size: 11px;
        opacity: 0.7;
        margin-left: 2px;
    }

    .biz-summary {
        font-size: 13px;
        color: var(--text-secondary);
        margin-bottom: 8px;
    }

    .biz-table { width: 100%; }
    .biz-table td { vertical-align: top; font-size: 13px; }
    .biz-table th { font-size: 13px; }
    /* (geocode-cell removed — geocode column replaced by clickable address) */

    /* Logo column */
    .logo-cell { width: 40px; text-align: center; }
    .logo-cell img {
        width: 32px; height: 32px;
        object-fit: contain;
        border-radius: 4px;
        background: #f3f4f6;
    }
    .logo-placeholder {
        width: 32px; height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #f3f4f6;
        border-radius: 4px;
        color: #d1d5db;
    }

    /* Source indicator badges below business logo */
    .source-indicators {
        display: flex;
        gap: 2px;
        justify-content: center;
        margin-top: 3px;
    }
    .source-indicator {
        width: 14px; height: 14px;
        border-radius: 2px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .source-indicator img { width: 10px; height: 10px; object-fit: contain; }
    .source-indicator-co {
        background: #dbeafe;
    }
    .source-indicator-gm {
        background: #fee2e2;
    }

    /* Link filter dropdown on businesses page */
    .biz-link-filter {
        padding: 5px 8px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        font-size: 12px;
        background: var(--light-bg);
        color: var(--text-primary);
        margin-left: 8px;
    }

    /* Entity name cell with social icons */
    .entity-cell { display: flex; flex-direction: column; gap: 4px; }
    .entity-name-row { display: flex; align-items: center; gap: 6px; }
    .entity-name { font-weight: 500; }
    .website-icon {
        display: inline-flex;
        color: #6b7280;
        cursor: pointer;
        transition: color 0.15s;
        flex-shrink: 0;
        border: 0;
        padding: 0;
        background: transparent;
    }
    .website-icon:hover { color: #2563eb; }
    .social-icons { display: flex; gap: 6px; }
    .social-icon-link { display: inline-flex; align-items: center; }
    .social-icon {
        width: 18px; height: 18px;
        cursor: pointer; opacity: 0.5;
        transition: opacity 0.15s;
    }
    .social-icon:hover { opacity: 1; }
    .modal-header-actions { display: flex; align-items: center; gap: 12px; }
    .modal-open-tab {
        display: inline-flex;
        align-items: center;
        min-height: 32px;
        padding: 0 10px;
        border: 1px solid var(--primary-color);
        border-radius: 6px;
        background: var(--primary-color);
        color: #fff;
        font-size: 12px;
        font-weight: 500;
        text-decoration: none;
        white-space: nowrap;
    }
    .modal-open-tab:hover { filter: brightness(.92); }
    .search-embed-hint { margin: 0; padding: 7px 16px; color: var(--text-secondary); font-size: 12px; }

    /* NZBN cell with enrichment icons */
    .nzbn-cell { white-space: nowrap; }
    .enrichment-icons { display: flex; gap: 3px; margin-top: 4px; }
    .enrich-icon {
        display: inline-flex;
        width: 16px; height: 16px;
        transition: transform 0.15s;
    }
    .enrich-icon.enrich-active { cursor: pointer; opacity: 1; }
    .enrich-icon.enrich-active:hover { transform: scale(1.25); }
    .enrich-icon:not(.enrich-active) { opacity: 0.2; cursor: default; }

    /* Director links */
    .director-list { font-size: 12px; line-height: 1.6; }
    .director-link {
        color: var(--primary-color);
        cursor: pointer;
        text-decoration: none;
    }
    .director-link:hover { text-decoration: underline; }

    .btn-map {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 10px;
        font-size: 12px;
        border: 1px solid var(--primary-color);
        border-radius: 4px;
        background: transparent;
        color: var(--primary-color);
        cursor: pointer;
        transition: background 0.15s;
    }
    .btn-map:hover { background: var(--primary-color); color: #fff; }
    .btn-map svg { width: 14px; height: 14px; }

    .no-geocode { color: var(--text-secondary); font-size: 12px; font-style: italic; }

    /* Industry badge */
    .industry-badge {
        display: inline-block;
        background: #ede9fe;
        color: #7c3aed;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 12px;
        text-transform: capitalize;
    }
    .industry-badge.osm-type {
        background: #ecfccb;
        color: #4d7c0f;
    }

    /* Rating display */
    .rating-display { white-space: nowrap; font-size: 13px; }
    .rating-stars { color: #f59e0b; letter-spacing: -1px; }
    .rating-display small { color: var(--text-secondary); margin-left: 4px; }

    .pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .pagination-top { margin-bottom: 12px; }
    .pagination-bottom { margin-top: 16px; }
    .pagination-left { display: flex; align-items: center; gap: 12px; }
    .pagination-btns { display: flex; gap: 6px; align-items: center; }
    .pagination-btns button:disabled { opacity: 0.4; cursor: default; }
    .page-info { font-size: 13px; color: var(--text-secondary); }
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

    /* Prompt card */
    .prompt-card-inner {
        text-align: center;
        padding: 60px 20px;
        color: var(--text-secondary);
    }
    .prompt-card-inner svg { width: 48px; height: 48px; opacity: 0.4; }
    .prompt-card-inner p { font-size: 15px; margin-top: 12px; }

    /* Generic modal overlay */
    .modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.5);
        z-index: 9998;
    }
    .business-dialog {
        display: none;
        position: fixed;
        top: 50%; left: 50%;
        transform: translate(-50%,-50%);
        background: var(--card-bg);
        border-radius: 12px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        z-index: 9999;
        overflow: hidden;
        flex-direction: column;
    }
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 16px;
        border-bottom: 1px solid var(--border-color);
    }
    .modal-header h3 { margin: 0; font-size: 14px; }
    .modal-close {
        background: none; border: none; cursor: pointer;
        font-size: 20px; color: var(--text-secondary); line-height: 1;
    }
    .modal-close:hover { color: var(--text-primary); }

    /* Map modal */
    #map-modal { width: 500px; height: 400px; }
    #popup-map { flex: 1; }

    /* Director modal */
    #director-modal { width: 600px; max-height: 500px; }
    #director-body { padding: 16px; overflow-y: auto; max-height: 400px; }
    #director-body table { width: 100%; }
    #director-body td { font-size: 13px; padding: 6px 8px; }

    /* Enrichment modal */
    #enrichment-modal { width: 550px; max-height: 500px; }
    #enrichment-body { padding: 16px; overflow-y: auto; max-height: 400px; font-size: 13px; line-height: 1.6; }
    #enrichment-body img { max-width: 100%; max-height: 300px; display: block; margin: 8px auto; border-radius: 6px; }

    /* Embedded website and Google search modal */
    #search-modal { width: 900px; height: 600px; }
    #search-iframe { flex: 1; width: 100%; border: none; }
    .search-fallback {
        padding: 16px;
        text-align: center;
        font-size: 14px;
    }
    .search-fallback a {
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 500;
    }
    .search-fallback a:hover { text-decoration: underline; }

    /* Find Contacts button */
    .btn-contacts {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 8px;
        font-size: 11px;
        border: 1px solid #8b5cf6;
        border-radius: 4px;
        background: transparent;
        color: #8b5cf6;
        cursor: pointer;
        transition: background 0.15s, color 0.15s;
        margin-top: 4px;
        white-space: nowrap;
    }
    .btn-contacts:hover { background: #8b5cf6; color: #fff; }
    .btn-contacts svg { width: 12px; height: 12px; }

    /* Find Contacts modal */
    #contacts-modal { width: 700px; max-height: 600px; }
    #contacts-body { padding: 16px; overflow-y: auto; max-height: 500px; font-size: 13px; }
    #contacts-body table { width: 100%; }
    #contacts-body td { font-size: 13px; padding: 8px; vertical-align: top; }
    #contacts-body th {
        font-size: 12px;
        text-transform: uppercase;
        color: var(--text-secondary);
        padding: 6px 8px;
        text-align: left;
        border-bottom: 2px solid var(--border-color);
    }
    .contacts-loading {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 12px;
        padding: 40px;
        color: var(--text-secondary);
    }
    .contacts-loading .stat-loading { width: 24px; height: 24px; }
    .contacts-loading small { font-size: 12px; opacity: 0.7; }
    .contact-email a, .contact-phone a {
        color: var(--primary-color);
        text-decoration: none;
    }
    .contact-email a:hover, .contact-phone a:hover { text-decoration: underline; }
    .contacts-meta {
        font-size: 12px;
        color: var(--text-secondary);
        margin-bottom: 12px;
        padding-bottom: 8px;
        border-bottom: 1px solid var(--border-color);
    }

    /* Clickable address (geocoded) */
    .address-link {
        color: var(--primary-color);
        cursor: pointer;
        text-decoration: none;
    }
    .address-link:hover { text-decoration: underline; }

    /* Business name link */
    .entity-name-link {
        color: var(--primary-color);
        cursor: pointer;
        text-decoration: none;
        font-weight: 500;
    }
    .entity-name-link:hover { text-decoration: underline; }

    /* Address map modal info section */
    .map-modal-info {
        padding: 10px 16px;
        font-size: 13px;
        border-bottom: 1px solid var(--border-color);
    }
    .map-modal-info .map-address-text { font-weight: 500; }
    .map-modal-info .map-geocode-text { color: var(--text-secondary); margin-top: 2px; font-size: 12px; }

    /* Geo hover tooltip */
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

    /* Business detail modal */
    #business-detail-modal { width: min(1050px, 94vw); max-height: 90vh; }
    #business-detail-body { padding: 20px; overflow-y: auto; max-height: calc(90vh - 52px); }
    .business-detail-layout { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(260px, 1fr); gap: 16px; }
    .business-detail-main, .business-detail-aside { min-width: 0; display: flex; flex-direction: column; gap: 14px; }
    .business-detail-section { min-width: 0; padding: 16px; border: 1px solid var(--border-color); border-radius: 10px; background: var(--card-bg); }
    .business-detail-section h4 { margin: 0 0 12px; font-size: 14px; color: var(--text-primary); }
    .business-detail-heading { display: flex; align-items: center; gap: 14px; min-width: 0; }
    .business-detail-logo { width: 76px; height: 76px; flex: 0 0 76px; object-fit: contain; border: 1px solid var(--border-color); border-radius: 10px; background: #fff; padding: 5px; }
    .business-detail-heading-content { min-width: 0; display: flex; flex-direction: column; gap: 10px; }
    .business-detail-heading-content strong { font-size: 16px; overflow-wrap: anywhere; }
    .business-detail-favicon { width: 18px; height: 18px; margin-right: 6px; object-fit: contain; vertical-align: middle; }
    .business-detail-facts { display: grid; grid-template-columns: repeat(auto-fit,minmax(min(100%,220px),1fr)); gap: 12px; margin: 0; }
    .business-detail-fact { min-width: 0; }
    .business-detail-fact dt { margin-bottom: 3px; color: var(--text-secondary); font-size: 11px; font-weight: 600; }
    .business-detail-fact dd { margin: 0; color: var(--text-primary); font-size: 13px; line-height: 1.5; overflow-wrap: anywhere; }
    .business-detail-map { width: 100%; height: 240px; border-radius: 8px; overflow: hidden; }
    .business-detail-gallery { display: grid; grid-template-columns: repeat(auto-fill,minmax(120px,1fr)); gap: 10px; }
    .business-detail-gallery a { display: block; height: 120px; border-radius: 8px; overflow: hidden; background: var(--light-bg); }
    .business-detail-gallery img { width: 100%; height: 100%; object-fit: cover; }
    .business-detail-empty { margin: 0; color: var(--text-secondary); font-size: 13px; }
    .detail-grid { display: grid; grid-template-columns: 120px 1fr; gap: 6px 12px; font-size: 13px; line-height: 1.6; }
    .detail-label { color: var(--text-secondary); font-weight: 500; }
    .detail-value { color: var(--text-primary); word-break: break-word; }
    .detail-map { width: 100%; height: 200px; border-radius: 8px; margin-top: 12px; }
    .detail-directors { margin-top: 4px; }
    .detail-directors .director-link { display: inline-block; margin-right: 8px; }
    @media (max-width: 700px) {
        #business-detail-modal { width: calc(100vw - 20px); max-height: 94vh; }
        #business-detail-body { padding: 12px; max-height: calc(94vh - 52px); }
        .business-detail-layout { grid-template-columns: minmax(0,1fr); }
    }

    /* Classification cell with ellipsis */
    .biz-table .classification-td { width: 160px; max-width: 160px; }
    .classification-text {
        display: block;
        max-width: 160px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        font-size: 12px;
        color: var(--text-primary);
        cursor: default;
    }
    .classification-code {
        display: block;
        font-size: 11px;
        color: var(--text-secondary);
        margin-top: 2px;
    }

    /* Director modal clickable business rows */
    .director-biz-link {
        color: var(--primary-color);
        cursor: pointer;
        text-decoration: none;
    }
    .director-biz-link:hover { text-decoration: underline; }
    .btn-director-filter {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        font-size: 13px;
        border: 1px solid var(--primary-color);
        border-radius: 6px;
        background: transparent;
        color: var(--primary-color);
        cursor: pointer;
        transition: background 0.15s, color 0.15s;
    }
    .btn-director-filter:hover { background: var(--primary-color); color: #fff; }
    .btn-director-filter svg { width: 14px; height: 14px; }

    /* Match Businesses button */
    .btn-match {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        font-size: 13px;
        border: 1px solid #10b981;
        border-radius: 6px;
        background: transparent;
        color: #10b981;
        cursor: pointer;
        transition: background 0.15s, color 0.15s;
        white-space: nowrap;
    }
    .btn-match:hover { background: #10b981; color: #fff; }
    .btn-match svg { width: 16px; height: 16px; }

    /* Match modal */
    #match-modal { width: 95vw; max-width: 1200px; max-height: 85vh; }
    #match-body { padding: 16px; overflow-y: auto; max-height: calc(85vh - 60px); }

    .match-controls {
        display: flex;
        gap: 12px;
        align-items: center;
        margin-bottom: 12px;
        flex-wrap: wrap;
        padding-bottom: 12px;
        border-bottom: 1px solid var(--border-color);
    }
    .match-controls label { font-size: 13px; color: var(--text-secondary); white-space: nowrap; }
    .match-controls input[type="range"] { width: 120px; }
    .match-control-val { font-size: 13px; font-weight: 600; min-width: 40px; }
    .match-controls .btn-rematch {
        padding: 5px 12px;
        font-size: 12px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        background: var(--bg-primary);
        color: var(--text-primary);
        cursor: pointer;
    }
    .match-controls .btn-rematch:hover { background: var(--bg-tertiary); }
    .match-filter {
        padding: 5px 10px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
        font-size: 13px;
        width: 200px;
        background: var(--bg-primary);
        color: var(--text-primary);
    }

    .match-stats {
        display: flex;
        gap: 16px;
        margin-bottom: 12px;
        font-size: 13px;
        color: var(--text-secondary);
    }
    .match-stats strong { color: var(--text-primary); }

    .match-table { width: 100%; font-size: 13px; }
    .match-table th {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--text-secondary);
    }
    .match-table td { vertical-align: top; padding: 8px 6px; }

    .sim-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
    }
    .sim-high   { background: #dcfce7; color: #166534; }
    .sim-medium { background: #fef9c3; color: #854d0e; }
    .sim-low    { background: #fee2e2; color: #991b1b; }

    .dist-display { font-size: 12px; color: var(--text-secondary); white-space: nowrap; }

    /* Match hover tooltips */
    .match-tooltip {
        position: fixed;
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.18);
        z-index: 10000;
        overflow: hidden;
        pointer-events: none;
    }
    .match-tooltip-single { width: 300px; }
    .match-tooltip-single .mtt-map { width: 100%; height: 160px; }
    .match-tooltip-single .mtt-details {
        padding: 10px 12px;
        font-size: 12px;
        line-height: 1.5;
        max-height: 180px;
        overflow-y: auto;
    }
    .match-tooltip-single .mtt-name {
        font-weight: 600;
        font-size: 13px;
        color: var(--text-primary);
        margin-bottom: 6px;
    }
    .match-tooltip-single .mtt-row {
        display: flex;
        gap: 6px;
        margin-bottom: 3px;
    }
    .match-tooltip-single .mtt-label {
        color: var(--text-secondary);
        min-width: 65px;
        flex-shrink: 0;
        font-weight: 500;
    }
    .match-tooltip-single .mtt-value {
        color: var(--text-primary);
        word-break: break-word;
    }

    .match-tooltip-compare { width: 600px; }
    .match-tooltip-compare .mtt-map { width: 100%; height: 180px; }
    .mtt-compare-table {
        width: 100%;
        font-size: 12px;
        border-collapse: collapse;
    }
    .mtt-compare-table th {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--text-secondary);
        padding: 6px 8px;
        border-bottom: 1px solid var(--border-color);
        text-align: left;
    }
    .mtt-compare-table td {
        padding: 4px 8px;
        border-bottom: 1px solid var(--border-color);
        vertical-align: top;
        max-width: 170px;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .mtt-compare-table tr:last-child td { border-bottom: none; }
    .mtt-field-label { color: var(--text-secondary); font-weight: 500; width: 65px; white-space: nowrap; }
    .mtt-field-sim { text-align: center; width: 50px; }
    .mtt-field-sim .sim-badge { font-size: 10px; padding: 1px 5px; }

    .mtt-score-breakdown {
        padding: 8px 10px;
        font-size: 11px;
        border-top: 1px solid var(--border-color);
        background: var(--light-bg);
    }
    .mtt-score-breakdown .mtt-sb-title {
        font-weight: 600;
        font-size: 11px;
        color: var(--text-primary);
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .mtt-sb-group {
        margin-bottom: 5px;
    }
    .mtt-sb-group-label {
        font-weight: 600;
        color: var(--text-secondary);
        margin-bottom: 2px;
    }
    .mtt-sb-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1px 0;
        color: var(--text-secondary);
    }
    .mtt-sb-row .mtt-sb-label { flex: 1; }
    .mtt-sb-row .mtt-sb-val {
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        min-width: 42px;
        text-align: right;
    }
    .mtt-sb-row .mtt-sb-val.mtt-sb-best {
        color: var(--primary-color);
    }
    .mtt-sb-divider {
        border-top: 1px dashed var(--border-color);
        margin: 4px 0;
    }
    .mtt-sb-formula {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-weight: 600;
        color: var(--text-primary);
        padding-top: 2px;
    }
    .mtt-sb-formula .mtt-sb-val {
        font-size: 13px;
        min-width: 42px;
        text-align: right;
    }

    [data-hover] { cursor: default; }
    .match-hover-co strong, .match-hover-gm strong { text-decoration: underline; text-decoration-color: var(--text-secondary); text-underline-offset: 2px; }
    .match-hover-co:hover strong, .match-hover-gm:hover strong { text-decoration: none; }
    .match-hover-co:hover, .match-hover-gm:hover, .match-hover-sim:hover { background: var(--bg-secondary); }

    /* Linked row styling */
    .match-row-linked { background: rgba(16, 185, 129, 0.08); }
    .match-row-linked td:first-child { box-shadow: inset 3px 0 0 #10b981; }

    /* Checkbox column */
    .match-table th.match-cb-th,
    .match-table td.match-cb-td { width: 30px; text-align: center; padding: 6px 4px; }
    .match-cb-input { cursor: pointer; width: 15px; height: 15px; }

    /* Actions column */
    .match-table th.match-act-th { width: 70px; text-align: center; }
    .match-table td.match-act-td { text-align: center; white-space: nowrap; }
    .btn-link-sm, .btn-unlink-sm {
        display: inline-flex; align-items: center; gap: 3px;
        padding: 3px 8px; font-size: 11px; border-radius: 4px;
        cursor: pointer; border: 1px solid; transition: background 0.15s;
    }
    .btn-link-sm {
        border-color: #10b981; color: #10b981; background: transparent;
    }
    .btn-link-sm:hover { background: #10b981; color: #fff; }
    .btn-unlink-sm {
        border-color: #ef4444; color: #ef4444; background: transparent;
    }
    .btn-unlink-sm:hover { background: #ef4444; color: #fff; }

    /* Floating bulk action bar */
    .match-bulk-bar {
        position: fixed;
        bottom: 24px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 10001;
        display: flex; align-items: center; gap: 12px;
        padding: 10px 20px;
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.25);
        font-size: 13px;
        animation: matchBulkSlideUp 0.2s ease-out;
    }
    @keyframes matchBulkSlideUp {
        from { transform: translateX(-50%) translateY(20px); opacity: 0; }
        to   { transform: translateX(-50%) translateY(0); opacity: 1; }
    }
    .match-bulk-bar .bulk-count { font-weight: 600; color: var(--text-primary); }
    .match-bulk-bar .btn-bulk {
        padding: 6px 16px; font-size: 12px; border-radius: 6px;
        cursor: pointer; border: 1px solid; transition: background 0.15s;
        font-weight: 500;
    }
    .match-bulk-bar .btn-bulk-link {
        border-color: #10b981; color: #fff; background: #10b981;
    }
    .match-bulk-bar .btn-bulk-link:hover { background: #059669; border-color: #059669; }
    .match-bulk-bar .btn-bulk-unlink {
        border-color: #ef4444; color: #ef4444; background: transparent;
    }
    .match-bulk-bar .btn-bulk-unlink:hover { background: #ef4444; color: #fff; }

    /* Link filter dropdown */
    .match-link-filter {
        padding: 4px 8px; font-size: 12px;
        border: 1px solid var(--border-color); border-radius: 6px;
        background: var(--bg-primary); color: var(--text-primary);
        cursor: pointer;
    }
</style>

<div class="card">
    <h1 class="card-header">Businesses</h1>
    <p class="card-subtitle">Browse business records by map area and data source</p>
</div>

<div class="biz-controls">
    <!-- Map Layer custom dropdown (rich card picker) -->
    <div class="custom-dropdown" id="ml-dropdown">
        <div class="custom-dropdown-trigger" id="ml-trigger">
            <span class="dd-label">Map:</span>
            <span class="dd-value" id="ml-selected-name">-- Select a Map --</span>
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

    <div class="source-toggle" id="source-toggle" style="display:none">
        <button class="source-btn selected" data-source="companies-office">
            <img src="<?php echo $base_url; ?>public/images/companies_office-logo-2026.png" alt="CO" style="width:18px;height:18px;object-fit:contain">
            Companies Office
            <span class="source-count" id="src-count-co"></span>
        </button>
        <button class="source-btn" data-source="google-maps">
            <img src="<?php echo $base_url; ?>public/images/Google_Maps_Logo_2020.svg" alt="GM" style="width:18px;height:18px;object-fit:contain">
            Google Maps
            <span class="source-count" id="src-count-gm"></span>
        </button>
        <button class="source-btn" data-source="osm">
            <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" fill="#7eb73f"/><circle cx="12" cy="9" r="2.5" fill="#fff"/></svg>
            OpenStreetMap
            <span class="source-count" id="src-count-osm"></span>
        </button>
        <button class="source-btn" data-source="linked">
            <svg viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2">
                <path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/>
                <path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/>
            </svg>
            Linked
            <span class="source-count" id="src-count-linked"></span>
        </button>
    </div>

    <input type="text" id="biz-search" placeholder="Search by name, NZBN, address, or postcode..." style="display:none">

    <select class="biz-link-filter" id="biz-link-filter" style="display:none" onchange="bizLinkFilterChanged()">
        <option value="all">All</option>
        <option value="linked">Linked Only</option>
        <option value="unlinked">Unlinked Only</option>
    </select>

    <button class="btn-match" id="btn-match" style="display:none" onclick="openMatchModal()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/>
            <path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/>
        </svg>
        Match Businesses
    </button>
</div>

<!-- Prompt card shown before map selection -->
<div class="card" id="prompt-card">
    <div class="prompt-card-inner">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l5.447 2.724A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
        </svg>
        <p>Select a map area above to browse businesses</p>
    </div>
</div>

<!-- Results card (hidden until map + source selected) -->
<div class="card" id="results-card" style="display:none">
    <p class="biz-summary" id="biz-summary"></p>

    <div class="pagination pagination-top">
        <div class="pagination-left">
            <div class="page-info" id="page-info-top"></div>
            <select class="per-page-select" id="per-page-top" title="Rows per page">
                <option value="25">25 / page</option>
                <option value="50" selected>50 / page</option>
                <option value="100">100 / page</option>
                <option value="200">200 / page</option>
                <option value="500">500 / page</option>
            </select>
        </div>
        <div class="pagination-btns">
            <button class="btn btn-secondary" id="btn-first-top" disabled>First</button>
            <button class="btn btn-secondary" id="btn-prev-top" disabled>Previous</button>
            <span class="page-info">Page <input type="number" class="page-num-input" id="page-input-top" value="1" min="1"> / <span id="page-total-top">1</span></span>
            <button class="btn btn-secondary" id="btn-next-top" disabled>Next</button>
            <button class="btn btn-secondary" id="btn-last-top" disabled>Last</button>
        </div>
    </div>

    <div class="table-scroll"><table class="table biz-table">
        <thead id="biz-thead"></thead>
        <tbody id="biz-tbody"></tbody>
    </table></div>

    <div class="pagination pagination-bottom">
        <div class="pagination-left">
            <div class="page-info" id="page-info-bottom"></div>
            <select class="per-page-select" id="per-page-bottom" title="Rows per page">
                <option value="25">25 / page</option>
                <option value="50" selected>50 / page</option>
                <option value="100">100 / page</option>
                <option value="200">200 / page</option>
                <option value="500">500 / page</option>
            </select>
        </div>
        <div class="pagination-btns">
            <button class="btn btn-secondary" id="btn-first-bottom" disabled>First</button>
            <button class="btn btn-secondary" id="btn-prev-bottom" disabled>Previous</button>
            <span class="page-info">Page <input type="number" class="page-num-input" id="page-input-bottom" value="1" min="1"> / <span id="page-total-bottom">1</span></span>
            <button class="btn btn-secondary" id="btn-next-bottom" disabled>Next</button>
            <button class="btn btn-secondary" id="btn-last-bottom" disabled>Last</button>
        </div>
    </div>
</div>

<!-- Shared modal backdrop -->
<div class="modal-backdrop" id="modal-backdrop"></div>

<!-- Map modal -->
<div class="modal-panel business-dialog" id="map-modal">
    <div class="modal-header">
        <h3 id="popup-map-title">Business Location</h3>
        <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>
    <div class="map-modal-info" id="map-modal-info" style="display:none">
        <div class="map-address-text" id="map-modal-address"></div>
        <div class="map-geocode-text" id="map-modal-geocode"></div>
    </div>
    <div id="popup-map"></div>
</div>

<!-- Director modal -->
<div class="modal-panel business-dialog" id="director-modal">
    <div class="modal-header">
        <h3 id="director-title">Director</h3>
        <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>
    <div id="director-body">Loading...</div>
</div>

<!-- Enrichment modal -->
<div class="modal-panel business-dialog" id="enrichment-modal">
    <div class="modal-header">
        <h3 id="enrichment-title">Enrichment Data</h3>
        <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>
    <div id="enrichment-body"></div>
</div>

<!-- Embedded website and Google search modal -->
<div class="modal-panel business-dialog" id="search-modal">
    <div class="modal-header">
        <h3 id="search-title">Search</h3>
        <div class="modal-header-actions">
            <a class="modal-open-tab" id="search-open-new-tab" href="#" target="_blank" rel="noopener">Open in new tab</a>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
    </div>
    <p class="search-embed-hint" id="search-embed-hint">If this site blocks embedded viewing, use the button above to open it in a new tab.</p>
    <iframe id="search-iframe" sandbox="allow-scripts allow-same-origin allow-forms allow-popups"></iframe>
    <div class="search-fallback" id="search-fallback" style="display:none">
        <p>Embedded viewing is unavailable.</p>
        <a id="search-fallback-link" href="#" target="_blank" rel="noopener">Open in new tab</a>
    </div>
</div>

<!-- Find Contacts modal -->
<div class="modal-panel business-dialog" id="contacts-modal">
    <div class="modal-header">
        <h3 id="contacts-title">Find Contacts</h3>
        <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>
    <div id="contacts-body"></div>
</div>

<!-- Business Detail modal -->
<div class="modal-panel business-dialog" id="business-detail-modal">
    <div class="modal-header">
        <h3 id="business-detail-title">Business Details</h3>
        <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>
    <div id="business-detail-body"></div>
</div>

<!-- Match Businesses modal -->
<div class="modal-panel business-dialog" id="match-modal">
    <div class="modal-header">
        <h3 id="match-title">Match Businesses</h3>
        <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>
    <div id="match-body"></div>
</div>

<!-- Floating bulk action bar for match modal -->
<div class="match-bulk-bar" id="match-bulk-bar" style="display:none">
    <span class="bulk-count" id="match-bulk-count">0 selected</span>
    <button class="btn-bulk btn-bulk-link" onclick="bulkLinkMatches()">Link Selected</button>
    <button class="btn-bulk btn-bulk-unlink" onclick="bulkUnlinkMatches()">Unlink Selected</button>
</div>

<!-- Geo hover tooltip -->
<div class="geo-tooltip" id="geo-tooltip" style="display:none">
    <div id="geo-tooltip-map" class="geo-tooltip-map"></div>
</div>

<!-- Match hover tooltip (single entity) -->
<div class="match-tooltip match-tooltip-single" id="match-tooltip-single" style="display:none">
    <div id="match-tooltip-single-map" class="mtt-map"></div>
    <div id="match-tooltip-single-details" class="mtt-details"></div>
</div>

<!-- Match hover tooltip (similarity comparison) -->
<div class="match-tooltip match-tooltip-compare" id="match-tooltip-compare" style="display:none">
    <div id="match-tooltip-compare-map" class="mtt-map"></div>
    <div id="match-tooltip-compare-body"></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const baseUrl = '<?php echo $base_url; ?>';
    const tileUrl = '<?php echo $config['map']['local_tile_url']; ?>';

    // Init shared business tooltip
    BizTooltip.init(baseUrl, tileUrl);
    BizTooltip.bindContainer(document.getElementById('biz-tbody'));

    // ---- State ----
    let currentPage = 1, totalPages = 1, perPage = 50;
    let searchTerm = '', mapFilterId = '', searchTimer = null, popupMap = null;
    let selectedSource = 'companies-office';
    let gmAllData = null;      // Cached GM results for current map
    let osmAllData = null;     // Cached OSM results for current map
    let linkedAllData = null;  // Cached linked pairs for current map
    let cachedMapId = '';      // Track which map the caches belong to
    let currentPageBusinesses = []; // Currently rendered page data for detail lookups
    let bizLinkFilter = 'all';     // 'all', 'linked', 'unlinked'
    let geoTooltipTimer = null, geoTooltipMap = null;
    const geoTooltipEl = document.getElementById('geo-tooltip');

    // ---- Table configurations per source ----
    const TABLE_CONFIGS = {
        'companies-office': {
            columns: [
                { key: 'logo', label: '', width: '40px' },
                { key: 'name', label: 'Entity Name' },
                { key: 'nzbn', label: 'NZBN' },
                { key: 'classification', label: 'Classification' },
                { key: 'address', label: 'Address' },
                { key: 'directors', label: 'Directors' }
            ],
            searchPlaceholder: 'Search by name, NZBN, address, postcode, or director...',
            colCount: 6
        },
        'google-maps': {
            columns: [
                { key: 'logo', label: '', width: '40px' },
                { key: 'name', label: 'Name' },
                { key: 'industry', label: 'Industry' },
                { key: 'rating', label: 'Rating' },
                { key: 'address', label: 'Address' },
                { key: 'phone', label: 'Phone' }
            ],
            searchPlaceholder: 'Search by name, industry, address, or phone... (NZBN not available)',
            colCount: 6
        },
        'osm': {
            columns: [
                { key: 'name', label: 'Name' },
                { key: 'type', label: 'Type' },
                { key: 'location', label: 'Location' }
            ],
            searchPlaceholder: 'Search by name or type... (NZBN not available)',
            colCount: 3
        },
        'linked': {
            columns: [
                { key: 'co_name', label: 'Companies Office Name' },
                { key: 'gm_name', label: 'Google Maps Name' },
                { key: 'industry', label: 'Industry' },
                { key: 'co_address', label: 'Companies Office Address' },
                { key: 'gm_address', label: 'Google Maps Address' },
                { key: 'phone', label: 'Phone' }
            ],
            searchPlaceholder: 'Search by name, address, industry, or phone...',
            colCount: 6
        }
    };

    // ---- SVG icons ----
    const googleSvg = '<svg class="social-icon" onclick="event.stopPropagation();openSearch(\'google\',this.closest(\'tr\').dataset.name)" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 01-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09a6.97 6.97 0 010-4.17V7.07H2.18a11.01 11.01 0 000 9.86l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>';
    const facebookSvg = '<svg class="social-icon" viewBox="0 0 24 24"><path fill="#1877F2" d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047v-2.66c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.93-1.956 1.886v2.283h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z"/></svg>';
    const linkedinSvg = '<svg class="social-icon" viewBox="0 0 24 24"><path fill="#0A66C2" d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/></svg>';

    // Source indicator icons (small, for logo cell)
    const srcCoIcon = '<span class="source-indicator source-indicator-co" title="Companies Office"><img src="' + baseUrl + 'public/images/companies_office-logo-2026.png" alt="CO"></span>';
    const srcGmIcon = '<span class="source-indicator source-indicator-gm" title="Google Maps"><img src="' + baseUrl + 'public/images/Google_Maps_Logo_2020.svg" alt="GM"></span>';

    const enrichGeoSvg = '<svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 010-5 2.5 2.5 0 010 5z"/></svg>';
    const enrichWebSvg = '<svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/></svg>';
    const enrichDescSvg = '<svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16"><path d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8l-6-6zm-1 9H8v2h5v-2zm3-2H8v2h8v-2zM6 20V4h7v5h5v11H6z"/></svg>';
    const enrichLogoSvg = '<svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>';
    const websiteLinkSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16" aria-hidden="true"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>';
    const mapPinSvg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:14px;height:14px"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>';
    const contactsSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="12" height="12"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>';

    function normalizeExternalUrl(value) {
        var url = String(value || '').trim();
        if (!url || /^no website$/i.test(url)) return '';
        if (!/^https?:\/\//i.test(url)) {
            if (/^[a-z][a-z0-9+.-]*:/i.test(url) || url.indexOf('//') === 0) return '';
            url = 'http://' + url;
        }
        try {
            var parsed = new URL(url);
            return (parsed.protocol === 'http:' || parsed.protocol === 'https:') && parsed.hostname ? url : '';
        } catch (error) {
            return '';
        }
    }

    function renderSocialIcons(business) {
        var html = googleSvg
            .replace('class="social-icon"', 'class="social-icon" data-search-name="' + escapeAttr(business.name) + '"')
            .replace("this.closest('tr').dataset.name", 'this.dataset.searchName');
        var socialMedia = business.social_media || {};
        if (!socialMedia || typeof socialMedia !== 'object') socialMedia = {};

        [['facebook', facebookSvg, 'Facebook'], ['linkedin', linkedinSvg, 'LinkedIn']].forEach(function(item) {
            var url = normalizeExternalUrl(socialMedia[item[0]]);
            if (url) html += '<a class="social-icon-link" href="' + escapeAttr(url) + '" target="_blank" rel="noopener noreferrer" title="' + item[2] + '" aria-label="' + item[2] + '" onclick="event.stopPropagation()">' + item[1] + '</a>';
        });

        var websiteUrl = normalizeExternalUrl(business.website);
        if (websiteUrl) {
            html += '<button type="button" class="website-icon" title="' + escapeAttr(business.website) + '" aria-label="Open website for ' + escapeAttr(business.name) + '" data-website-url="' + escapeAttr(websiteUrl) + '" data-website-name="' + escapeAttr(business.name) + '" onclick="event.stopPropagation();openWebsiteFromButton(this)">' + websiteLinkSvg + '</button>';
        }
        return '<div class="social-icons">' + html + '</div>';
    }

    // ---- Map layer dropdown state ----
    let mapsData = [];
    let miniMaps = {};
    let miniMapsInited = new Set();
    let mapsLoaded = false;

    function fmtNum(n) { return (n || 0).toLocaleString(); }

    // ---- Dropdown open/close ----
    function openDropdown(id) {
        var dd = document.getElementById(id);
        if (dd.classList.contains('open')) { dd.classList.remove('open'); return; }
        document.querySelectorAll('.custom-dropdown.open').forEach(function(d) { d.classList.remove('open'); });
        dd.classList.add('open');
        if (id === 'ml-dropdown' && mapsLoaded) refreshMiniMaps();
    }

    document.addEventListener('click', function(e) {
        document.querySelectorAll('.custom-dropdown.open').forEach(function(dd) {
            if (!dd.contains(e.target)) dd.classList.remove('open');
        });
    });

    document.getElementById('ml-trigger').addEventListener('click', function(e) {
        e.stopPropagation();
        openDropdown('ml-dropdown');
        if (document.getElementById('ml-dropdown').classList.contains('open')) loadMapDetails();
    });

    // ---- Render map layer cards ----
    function renderMapLayerCards() {
        var container = document.getElementById('ml-cards-container');
        container.innerHTML = '';

        if (mapsData.length === 0) {
            container.innerHTML = '<div class="ml-loading" style="color:var(--text-secondary)">No maps available</div>';
            return;
        }

        mapsData.forEach(function(m) {
            var card = document.createElement('div');
            card.className = 'ml-card' + (mapFilterId == m.id ? ' selected' : '');
            card.dataset.mapId = m.id;
            var hasStats = m.area_sqkm !== undefined;

            card.innerHTML =
                '<div class="ml-card-preview" id="ml-preview-' + m.id + '">' +
                    '<div class="ml-preview-loader" id="ml-loader-' + m.id + '"><span class="stat-loading"></span></div>' +
                '</div>' +
                '<div class="ml-card-info">' +
                    '<div class="ml-card-name">' + escapeHtml(m.name) + '</div>' +
                    '<div class="ml-card-topstats">' +
                        '<span id="ml-area-' + m.id + '">' + (hasStats ? m.area_sqkm.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2}) + ' sq km' : '<span class="stat-loading"></span>') + '</span>' +
                        '<span id="ml-streets-' + m.id + '"><span class="stat-loading"></span></span>' +
                        '<span id="ml-roads-' + m.id + '"><span class="stat-loading"></span></span>' +
                    '</div>' +
                    '<div class="ml-card-sources">' +
                        '<div class="ml-src-row">' +
                            '<img src="' + baseUrl + 'public/images/companies_office-logo-2026.png" alt="CO" style="width:16px;height:16px;object-fit:contain">' +
                            '<span class="ml-src-count" id="ml-co-' + m.id + '">' + (hasStats ? fmtNum(m.business_count) : '<span class="stat-loading"></span>') + '</span>' +
                            '<span>Companies Office</span>' +
                        '</div>' +
                        '<div class="ml-src-row">' +
                            '<img src="' + baseUrl + 'public/images/Google_Maps_Logo_2020.svg" alt="GM" style="width:16px;height:16px;object-fit:contain">' +
                            '<span class="ml-src-count" id="ml-gm-' + m.id + '">' + (hasStats ? fmtNum(m.gm_business_count) : '<span class="stat-loading"></span>') + '</span>' +
                            '<span>Google Maps</span>' +
                        '</div>' +
                        '<div class="ml-src-row">' +
                            '<svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z" fill="#7eb73f"/><circle cx="12" cy="9" r="2.5" fill="#fff"/></svg>' +
                            '<span class="ml-src-count" id="ml-osm-' + m.id + '"><span class="stat-loading"></span></span>' +
                            '<span>OpenStreetMap</span>' +
                        '</div>' +
                    '</div>' +
                '</div>';

            container.appendChild(card);
        });
    }

    // ---- Mini map previews ----
    function initMiniMaps() {
        mapsData.forEach(function(m) {
            if (miniMapsInited.has(m.id)) return;
            if (!m.polygon || m.polygon.length < 3) return;
            var el = document.getElementById('ml-preview-' + m.id);
            if (!el) return;

            miniMapsInited.add(m.id);

            var mm = L.map(el, {
                zoomControl: false, attributionControl: false,
                dragging: false, scrollWheelZoom: false, doubleClickZoom: false,
                boxZoom: false, keyboard: false, touchZoom: false
            });

            var tl = L.tileLayer(tileUrl, { maxZoom: 19 }).addTo(mm);
            var loader = document.getElementById('ml-loader-' + m.id);
            if (loader) { tl.on('load', function() { loader.classList.add('loaded'); }); }

            var polygon = L.polygon(m.polygon, {
                color: '#6366f1', weight: 2, opacity: 0.9, fillColor: '#6366f1', fillOpacity: 0.15
            }).addTo(mm);

            miniMaps[m.id] = mm;
            mm.invalidateSize();
            mm.fitBounds(polygon.getBounds(), { padding: [10, 10] });
        });
    }

    function refreshMiniMaps() {
        Object.keys(miniMaps).forEach(function(id) {
            var mm = miniMaps[id];
            var m = mapsData.find(function(x) { return x.id == id; });
            mm.invalidateSize();
            if (m && m.polygon && m.polygon.length >= 3) {
                mm.fitBounds(L.polygon(m.polygon).getBounds(), { padding: [10, 10] });
            }
        });
    }

    // ---- Load street stats async ----
    function loadStreetStats() {
        var ids = mapsData.map(function(m) { return m.id; });
        if (ids.length === 0) return;

        MapStats.load(baseUrl, ids)
            .then(function(data) {
                if (!data.success) return;
                mapsData.forEach(function(m) {
                    var s = data.stats[m.id];
                    if (s && !s.error) {
                        m.street_count = s.count || 0;
                        m.total_km = s.total_km || 0;
                        m.osm_poi_count = s.poi_count || 0;
                    } else {
                        m.street_count = null;
                        m.total_km = null;
                        m.osm_poi_count = null;
                    }

                    var streetsEl = document.getElementById('ml-streets-' + m.id);
                    var roadsEl = document.getElementById('ml-roads-' + m.id);
                    var osmEl = document.getElementById('ml-osm-' + m.id);
                    StatValue.set(streetsEl, m.street_count === null ? 'Unavailable' : fmtNum(m.street_count) + ' streets', m.street_count === null);
                    StatValue.set(roadsEl, m.total_km === null ? 'Unavailable' : m.total_km.toLocaleString(undefined, {minimumFractionDigits:1, maximumFractionDigits:1}) + ' km roads', m.total_km === null);
                    StatValue.set(osmEl, m.osm_poi_count === null ? 'Unavailable' : fmtNum(m.osm_poi_count), m.osm_poi_count === null);
                });

                // Update source toggle OSM count if a map is selected
                if (mapFilterId) {
                    var m = mapsData.find(function(x) { return x.id == mapFilterId; });
                    if (m && m.osm_poi_count !== undefined) {
                        StatValue.set(document.getElementById('src-count-osm'), m.osm_poi_count === null ? '(Unavailable)' : '(' + fmtNum(m.osm_poi_count) + ')', m.osm_poi_count === null);
                    }
                }
            })
            .catch(function() {
                mapsData.forEach(function(m) {
                    m.street_count = m.total_km = m.osm_poi_count = null;
                    ['ml-streets-', 'ml-roads-', 'ml-osm-'].forEach(function(prefix) {
                        var el = document.getElementById(prefix + m.id);
                        StatValue.set(el, 'Unavailable', true);
                    });
                });
                if (mapFilterId) StatValue.set(document.getElementById('src-count-osm'), '(Unavailable)', true);
            });
    }

    // ---- Map card click (delegation) ----
    document.getElementById('ml-panel').addEventListener('click', function(e) {
        var card = e.target.closest('.ml-card');
        if (card) selectMapLayer(parseInt(card.dataset.mapId, 10));
    });

    function selectMapLayer(mapId) {
        // Close dropdown
        document.getElementById('ml-dropdown').classList.remove('open');

        mapFilterId = mapId ? String(mapId) : '';
        currentPage = 1;
        searchTerm = '';
        document.getElementById('biz-search').value = '';
        // Persist selection
        try { localStorage.setItem('bcs_biz_selectedMap', mapFilterId); } catch(e) {}

        // Update trigger text
        var nameEl = document.getElementById('ml-selected-name');
        if (mapId) {
            var m = mapsData.find(function(x) { return x.id == mapId; });
            nameEl.textContent = m ? m.name : 'Map #' + mapId;
        } else {
            nameEl.textContent = '-- Select a Map --';
        }

        // Update card selection highlights
        document.querySelectorAll('.ml-card').forEach(function(card) {
            card.classList.toggle('selected', card.dataset.mapId == mapId);
        });

        if (!mapFilterId) {
            ++dataRequestVersion;
            cancelCoDetails();
            document.getElementById('source-toggle').style.display = 'none';
            document.getElementById('biz-search').style.display = 'none';
            document.getElementById('biz-link-filter').style.display = 'none';
            document.getElementById('btn-match').style.display = 'none';
            document.getElementById('results-card').style.display = 'none';
            document.getElementById('prompt-card').style.display = '';
            return;
        }

        // Clear caches for new map
        if (cachedMapId !== mapFilterId) {
            gmAllData = null;
            osmAllData = null;
            linkedAllData = null;
            cachedMapId = mapFilterId;
        }

        // Show source toggle, search, link filter, match button, results
        document.getElementById('prompt-card').style.display = 'none';
        document.getElementById('source-toggle').style.display = '';
        document.getElementById('biz-search').style.display = '';
        document.getElementById('biz-link-filter').style.display = '';
        document.getElementById('btn-match').style.display = '';
        document.getElementById('results-card').style.display = '';

        // Update source counts from cached mapsData
        fetchSourceCounts(mapFilterId);

        // Load data for currently selected source
        renderThead();
        loadData();
    }

    // ---- Load maps data on page init (two-phase: names first, then full stats) ----

    // Phase 1: Fast load of map names — renders cards and restores selection immediately
    fetch(baseUrl + 'api/maps/list')
        .then(function(r) {
            if (!r.ok) throw new Error('API Error: ' + r.status);
            return r.json();
        })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Failed to load maps');
            mapsData = data.maps; // [{id, name}] only
            mapsLoaded = true;
            renderMapLayerCards();

            // Restore previously selected map immediately
            try {
                var savedMap = localStorage.getItem('bcs_biz_selectedMap');
                if (savedMap && mapsData.some(function(m) { return String(m.id) === String(savedMap); })) {
                    var savedSource = localStorage.getItem('bcs_biz_selectedSource');
                    if (savedSource && TABLE_CONFIGS[savedSource]) {
                        selectedSource = savedSource;
                        document.querySelectorAll('.source-btn').forEach(function(b) {
                            b.classList.toggle('selected', b.dataset.source === savedSource);
                        });
                    }
                    selectMapLayer(parseInt(savedMap, 10));
                }
            } catch(e) { console.warn('Failed to restore map selection:', e); }

            if (document.getElementById('ml-dropdown').classList.contains('open')) loadMapDetails();
        })
        .catch(function(err) {
            console.error('Error loading maps:', err);
            mapsLoaded = true;
            var container = document.getElementById('ml-cards-container');
            container.innerHTML = '<div class="ml-loading" style="color:#e74c3c">Failed to load maps</div>';
        });

    // ---- Source toggle ----
    document.querySelectorAll('.source-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var newSource = this.dataset.source;
            if (newSource === selectedSource) return;

            // Update button states
            document.querySelectorAll('.source-btn').forEach(function(b) { b.classList.remove('selected'); });
            this.classList.add('selected');

            selectedSource = newSource;
            currentPage = 1;
            searchTerm = '';
            bizLinkFilter = 'all';
            // Persist source selection
            try { localStorage.setItem('bcs_biz_selectedSource', newSource); } catch(e) {}
            document.getElementById('biz-search').value = '';
            document.getElementById('biz-link-filter').value = 'all';

            // Hide link filter for OSM and Linked tabs (not applicable)
            document.getElementById('biz-link-filter').style.display =
                (newSource === 'osm' || newSource === 'linked') ? 'none' : '';

            // Update search placeholder
            var config = TABLE_CONFIGS[selectedSource];
            document.getElementById('biz-search').placeholder = config.searchPlaceholder;

            // Update table headers and load data
            renderThead();
            loadData();
        });
    });

    // ---- Search (debounced) ----
    document.getElementById('biz-search').addEventListener('input', function() {
        clearTimeout(searchTimer);
        var val = this.value;
        searchTimer = setTimeout(function() {
            searchTerm = val;
            currentPage = 1;
            loadData();
        }, 400);
    });

    // ---- Link filter ----
    window.bizLinkFilterChanged = function() {
        bizLinkFilter = document.getElementById('biz-link-filter').value;
        currentPage = 1;
        loadData();
    };

    // ---- Pagination (top + bottom) ----
    ['top', 'bottom'].forEach(function(pos) {
        document.getElementById('btn-first-' + pos).addEventListener('click', function() { currentPage = 1; loadData(); });
        document.getElementById('btn-prev-' + pos).addEventListener('click', function() { if (currentPage > 1) { currentPage--; loadData(); } });
        document.getElementById('btn-next-' + pos).addEventListener('click', function() { if (currentPage < totalPages) { currentPage++; loadData(); } });
        document.getElementById('btn-last-' + pos).addEventListener('click', function() { currentPage = totalPages; loadData(); });

        document.getElementById('per-page-' + pos).addEventListener('change', function() {
            perPage = parseInt(this.value);
            currentPage = 1;
            // Sync the other per-page select
            var otherId = pos === 'top' ? 'per-page-bottom' : 'per-page-top';
            document.getElementById(otherId).value = this.value;
            loadData();
        });

        var pageInput = document.getElementById('page-input-' + pos);
        pageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                var val = parseInt(this.value);
                if (val >= 1 && val <= totalPages && val !== currentPage) {
                    currentPage = val;
                    loadData();
                } else {
                    this.value = currentPage;
                }
            }
        });
        pageInput.addEventListener('blur', function() {
            var val = parseInt(this.value);
            if (val >= 1 && val <= totalPages && val !== currentPage) {
                currentPage = val;
                loadData();
            } else {
                this.value = currentPage;
            }
        });
    });

    // ---- Render table headers ----
    function renderThead() {
        var config = TABLE_CONFIGS[selectedSource];
        var html = '<tr>';
        config.columns.forEach(function(col) {
            var style = col.width ? ' style="width:' + col.width + '"' : '';
            html += '<th' + style + '>' + escapeHtml(col.label) + '</th>';
        });
        html += '</tr>';
        document.getElementById('biz-thead').innerHTML = html;
    }

    var mapDetailsRequested = false;
    function loadMapDetails() {
        if (!mapsLoaded || mapDetailsRequested) return;
        mapDetailsRequested = true;
            // Phase 2: Load full stats (polygon, area, counts) in background
            fetch(baseUrl + 'api/maps/stats?summary=1')
                .then(function(r) {
                    if (!r.ok) throw new Error('API Error: ' + r.status);
                    return r.json();
                })
                .then(function(statsData) {
                    if (!statsData.success) throw new Error(statsData.error || 'Failed to load map stats');

                    // Merge full stats into existing mapsData
                    statsData.maps.forEach(function(full) {
                        var existing = mapsData.find(function(m) { return m.id === full.id; });
                        if (existing) {
                            existing.polygon = full.polygon;
                            existing.area_sqkm = full.area_sqkm;


                        }
                    });

                    // Update card stats that were showing spinners
                    mapsData.forEach(function(m) {
                        var areaEl = document.getElementById('ml-area-' + m.id);
                        var coEl = document.getElementById('ml-co-' + m.id);
                        var gmEl = document.getElementById('ml-gm-' + m.id);
                        if (areaEl && m.area_sqkm !== undefined) areaEl.textContent = m.area_sqkm.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2}) + ' sq km';
                        if (coEl && m.business_count !== undefined) coEl.textContent = fmtNum(m.business_count);
                        if (gmEl && m.gm_business_count !== undefined) gmEl.textContent = fmtNum(m.gm_business_count);
                    });

                    // Update source toggle counts if a map is already selected
                    if (mapFilterId) fetchSourceCounts(mapFilterId);

                    // Now init mini map previews (need polygon data)
                    initMiniMaps();
                    loadMapCounts();
                    loadStreetStats();
                })
                .catch(function(err) {
                    mapDetailsRequested = false;
                    console.error('Error loading map stats:', err);
                    // Cards still work for selection, just without stats
                    mapsData.forEach(function(m) {
                        var areaEl = document.getElementById('ml-area-' + m.id);
                        var coEl = document.getElementById('ml-co-' + m.id);
                        var gmEl = document.getElementById('ml-gm-' + m.id);
                        if (areaEl) areaEl.textContent = '--';
                        if (coEl) coEl.textContent = '--';
                        if (gmEl) gmEl.textContent = '--';
                    });
                });
    }

    // Counts are optional picker data. Fetch one map at a time.
    function loadMapCounts() {
        var pending = mapsData.slice();
        function next() {
            var m = pending.shift();
            if (!m) return;
            fetch(baseUrl + 'api/maps/stats?id=' + m.id)
                .then(function(r) { if (!r.ok) throw new Error('Statistics unavailable'); return r.json(); })
                .then(function(data) {
                    if (!data.success) throw new Error('Statistics unavailable');
                    m.business_count = data.business_count;
                    m.gm_business_count = data.gm_business_count;
                    document.getElementById('ml-co-' + m.id).textContent = fmtNum(m.business_count);
                    document.getElementById('ml-gm-' + m.id).textContent = fmtNum(m.gm_business_count);
                    if (mapFilterId == m.id) fetchSourceCounts(m.id);
                })
                .catch(function() {
                    document.getElementById('ml-co-' + m.id).textContent = '--';
                    document.getElementById('ml-gm-' + m.id).textContent = '--';
                })
                .then(next);
        }
        next();
    }
    // ---- Update source counts from cached mapsData ----
    function fetchSourceCounts(mapId) {
        var m = mapsData.find(function(x) { return x.id == mapId; });
        if (m) {
            var coEl = document.getElementById('src-count-co');
            var gmEl = document.getElementById('src-count-gm');
            var osmEl = document.getElementById('src-count-osm');
            coEl.textContent = m.business_count !== undefined ? '(' + fmtNum(m.business_count) + ')' : '';
            gmEl.textContent = m.gm_business_count !== undefined ? '(' + fmtNum(m.gm_business_count) + ')' : '';
            StatValue.set(osmEl, m.osm_poi_count === null ? '(Unavailable)' : m.osm_poi_count !== undefined ? '(' + fmtNum(m.osm_poi_count) + ')' : '', m.osm_poi_count === null);
            document.getElementById('src-count-linked').textContent = '';
        } else {
            document.getElementById('src-count-co').textContent = '';
            document.getElementById('src-count-gm').textContent = '';
            StatValue.set(document.getElementById('src-count-osm'), '', false);
            document.getElementById('src-count-linked').textContent = '';
        }
    }

    // ---- Data loading dispatcher ----
    var dataRequestVersion = 0;
    function loadData() {
        ++dataRequestVersion;
        cancelCoDetails();
        if (!mapFilterId) return;

        if (selectedSource === 'companies-office') {
            loadCompaniesOffice();
        } else if (selectedSource === 'google-maps') {
            loadGoogleMaps();
        } else if (selectedSource === 'osm') {
            loadOsm();
        } else if (selectedSource === 'linked') {
            loadLinked();
        }
    }

    // ---- Companies Office (server-side paginated) ----
    function loadCompaniesOffice() {
        var config = TABLE_CONFIGS['companies-office'];
        var sourceAtCall = selectedSource;
        var version = dataRequestVersion;
        var mapAtCall = mapFilterId;
        var params = new URLSearchParams({ page: currentPage, per_page: perPage, map_id: mapFilterId, mode: 'basic' });
        if (searchTerm) params.set('search', searchTerm);
        if (bizLinkFilter !== 'all') params.set('link_filter', bizLinkFilter);

        showLoading(config.colCount);

        fetch(baseUrl + 'api/businesses/list?' + params.toString())
            .then(function(r) { if (!r.ok) throw new Error('API Error: ' + r.status); return r.json(); })
            .then(function(data) {
                if (selectedSource !== sourceAtCall || mapFilterId !== mapAtCall || version !== dataRequestVersion) return; // tab changed
                if (!data.success) throw new Error(data.error || 'Failed');

                renderCoTable(data.businesses);
                loadCoDetails(data.businesses, version, mapAtCall);
                document.getElementById('biz-summary').textContent = 'Businesses loaded; counting results...';
                ['top', 'bottom'].forEach(function(pos) {
                    document.getElementById('page-info-' + pos).textContent = 'Counting results...';
                    document.getElementById('page-total-' + pos).textContent = '...';
                    ['first', 'prev', 'next', 'last'].forEach(function(button) {
                        document.getElementById('btn-' + button + '-' + pos).disabled = true;
                    });
                    document.getElementById('page-input-' + pos).disabled = true;
                });
                params.set('mode', 'count');
                return fetch(baseUrl + 'api/businesses/list?' + params.toString())
                    .then(function(r) { if (!r.ok) throw new Error('Count unavailable'); return r.json(); })
                    .then(function(counts) {
                        if (selectedSource !== sourceAtCall || mapFilterId !== mapAtCall || version !== dataRequestVersion) return;
                        if (!counts.success) throw new Error('Count unavailable');
                        totalPages = counts.total_pages || 1;
                        updatePagination(counts.total);
                        if (!searchTerm && bizLinkFilter === 'all') {
                            var m = mapsData.find(function(x) { return x.id == mapAtCall; });
                            if (m) m.business_count = counts.total;
                            document.getElementById('src-count-co').textContent = '(' + fmtNum(counts.total) + ')';
                        }
                    })
                    .catch(function() {
                        if (selectedSource !== sourceAtCall || mapFilterId !== mapAtCall || version !== dataRequestVersion) return;
                        document.getElementById('biz-summary').textContent = 'Businesses loaded; total unavailable. Reload to retry.';
                    });
            })
            .catch(function(error) {
                if (selectedSource !== sourceAtCall || mapFilterId !== mapAtCall || version !== dataRequestVersion) return;
                showError(error.message, config.colCount);
            });
    }

    // Keep two small batches in flight; stop obsolete work on navigation.
    var coDetailControllers = [];
    function cancelCoDetails() {
        coDetailControllers.forEach(function(controller) { controller.abort(); });
        coDetailControllers = [];
    }
    function loadCoDetails(rows, version, mapId) {
        var batches = [];
        for (var i = 0; i < rows.length; i += 10) batches.push(rows.slice(i, i + 10));
        function active() {
            return version === dataRequestVersion && selectedSource === 'companies-office' && mapFilterId === mapId;
        }
        function next() {
            if (!active() || !batches.length) return;
            var batch = batches.shift();
            var ids = batch.map(function(b) { return String(b.nzbn); });
            var controller = new AbortController();
            coDetailControllers.push(controller);
            fetch(baseUrl + 'api/businesses/details?ids=' + encodeURIComponent(ids.join(',')), {signal: controller.signal})
                .then(function(r) { if (!r.ok) throw new Error('Details unavailable'); return r.json(); })
                .then(function(data) {
                    if (!active()) return;
                    if (!data.success) throw new Error('Details unavailable');
                    var details = {};
                    (data.businesses || []).forEach(function(b) { details[String(b.nzbn)] = b; });
                    batch.forEach(function(b) {
                        var detail = details[String(b.nzbn)];
                        if (detail) Object.assign(b, detail);
                        b.details_pending = false;
                        b.details_error = !detail;
                    });
                    renderCoTable(rows, ids);
                })
                .catch(function(error) {
                    if (!active() || error.name === 'AbortError') return;
                    batch.forEach(function(b) { b.details_pending = false; b.details_error = true; });
                    renderCoTable(rows, ids);
                })
                .finally(function() {
                    var index = coDetailControllers.indexOf(controller);
                    if (index !== -1) coDetailControllers.splice(index, 1);
                    next();
                });
        }
        next();
        next();
    }
    // ---- Google Maps (client-side paginated) ----
    function loadGoogleMaps() {
        var config = TABLE_CONFIGS['google-maps'];
        var sourceAtCall = selectedSource;
        var mapAtCall = mapFilterId;

        if (!gmAllData) {
            showLoading(config.colCount);
            fetch(baseUrl + 'api/businesses/list-gm?map_id=' + mapFilterId)
                .then(function(r) { if (!r.ok) throw new Error('API Error: ' + r.status); return r.json(); })
                .then(function(data) {
                    if (selectedSource !== sourceAtCall || mapFilterId !== mapAtCall) return;
                    if (!data.success) throw new Error(data.error || 'Failed');
                    gmAllData = data.businesses;
                    renderGmPage();
                })
                .catch(function(error) {
                    if (selectedSource !== sourceAtCall || mapFilterId !== mapAtCall) return;
                    showError(error.message, config.colCount);
                });
        } else {
            renderGmPage();
        }
    }

    function renderGmPage() {
        var filtered = clientSideFilter(gmAllData, searchTerm, 'google-maps');
        // Apply link filter
        if (bizLinkFilter === 'linked') {
            filtered = filtered.filter(function(b) { return b.is_linked; });
        } else if (bizLinkFilter === 'unlinked') {
            filtered = filtered.filter(function(b) { return !b.is_linked; });
        }
        var result = clientSidePaginate(filtered, currentPage, perPage);
        totalPages = result.totalPages;
        currentPage = result.page;
        renderGmTable(result.businesses);
        updatePagination(result.total);
    }

    // ---- OSM (client-side paginated) ----
    function loadOsm() {
        var config = TABLE_CONFIGS['osm'];
        var sourceAtCall = selectedSource;
        var mapAtCall = mapFilterId;

        if (!osmAllData) {
            showLoading(config.colCount);
            fetch(baseUrl + 'api/businesses/list-osm?map_id=' + mapFilterId)
                .then(function(r) { if (!r.ok) throw new Error('API Error: ' + r.status); return r.json(); })
                .then(function(data) {
                    if (selectedSource !== sourceAtCall || mapFilterId !== mapAtCall) return;
                    if (!data.success) throw new Error(data.error || 'Failed');
                    osmAllData = data.businesses;
                    renderOsmPage();
                })
                .catch(function(error) {
                    if (selectedSource !== sourceAtCall || mapFilterId !== mapAtCall) return;
                    showError(error.message, config.colCount);
                });
        } else {
            renderOsmPage();
        }
    }

    function renderOsmPage() {
        var filtered = clientSideFilter(osmAllData, searchTerm, 'osm');
        var result = clientSidePaginate(filtered, currentPage, perPage);
        totalPages = result.totalPages;
        currentPage = result.page;
        renderOsmTable(result.businesses);
        updatePagination(result.total);
    }

    // ---- Linked (client-side paginated) ----
    function loadLinked() {
        var config = TABLE_CONFIGS['linked'];
        var sourceAtCall = selectedSource;
        var mapAtCall = mapFilterId;

        if (!linkedAllData) {
            showLoading(config.colCount);
            fetch(baseUrl + 'api/businesses/list-linked?map_id=' + mapFilterId)
                .then(function(r) { if (!r.ok) throw new Error('API Error: ' + r.status); return r.json(); })
                .then(function(data) {
                    if (selectedSource !== sourceAtCall || mapFilterId !== mapAtCall) return;
                    if (!data.success) throw new Error(data.error || 'Failed');
                    linkedAllData = data.businesses;
                    document.getElementById('src-count-linked').textContent = '(' + fmtNum(data.total) + ')';
                    renderLinkedPage();
                })
                .catch(function(error) {
                    if (selectedSource !== sourceAtCall || mapFilterId !== mapAtCall) return;
                    showError(error.message, config.colCount);
                });
        } else {
            renderLinkedPage();
        }
    }

    function renderLinkedPage() {
        var filtered = clientSideFilter(linkedAllData, searchTerm, 'linked');
        var result = clientSidePaginate(filtered, currentPage, perPage);
        totalPages = result.totalPages;
        currentPage = result.page;
        renderLinkedTable(result.businesses);
        updatePagination(result.total);
    }

    // ---- Client-side filtering ----
    function clientSideFilter(allData, term, source) {
        if (!term || !allData) return allData || [];
        var t = term.toLowerCase();

        return allData.filter(function(b) {
            if (source === 'google-maps') {
                return (b.name && b.name.toLowerCase().indexOf(t) !== -1) ||
                       (b.primary_industry && b.primary_industry.toLowerCase().indexOf(t) !== -1) ||
                       (b.address && b.address.toLowerCase().indexOf(t) !== -1) ||
                       (b.phone && b.phone.indexOf(t) !== -1);
            } else if (source === 'linked') {
                return (b.co_name && b.co_name.toLowerCase().indexOf(t) !== -1) ||
                       (b.gm_name && b.gm_name.toLowerCase().indexOf(t) !== -1) ||
                       (b.co_address && b.co_address.toLowerCase().indexOf(t) !== -1) ||
                       (b.gm_address && b.gm_address.toLowerCase().indexOf(t) !== -1) ||
                       (b.gm_industry && b.gm_industry.toLowerCase().indexOf(t) !== -1) ||
                       (b.gm_phone && b.gm_phone.indexOf(t) !== -1);
            } else { // osm
                return (b.name && b.name.toLowerCase().indexOf(t) !== -1) ||
                       (b.business_type && b.business_type.toLowerCase().indexOf(t) !== -1);
            }
        });
    }

    // ---- Client-side pagination ----
    function clientSidePaginate(filtered, page, pp) {
        var total = filtered.length;
        var tp = Math.ceil(total / pp) || 1;
        page = Math.max(1, Math.min(page, tp));
        var start = (page - 1) * pp;
        return { total: total, totalPages: tp, page: page, businesses: filtered.slice(start, start + pp) };
    }

    // ---- Render Companies Office table ----
    function renderCoTable(businesses, changedIds) {
        var tbody = document.getElementById('biz-tbody');
        currentPageBusinesses = businesses || [];
        if (!businesses || businesses.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--text-secondary)">No businesses found.</td></tr>';
            return;
        }

        var html = '';
        businesses.forEach(function(b, idx) {
            if (changedIds && changedIds.indexOf(String(b.nzbn)) === -1) return;
            var hasGeocode = !!b.geocode;
            var hasWebDownload = b.has_download;
            var hasDescription = !!b.summary;
            var hasLogo = b.has_logo;

            // Logo cell with source indicators
            var logoImg;
            if (hasLogo) {
                logoImg = '<img src="' + baseUrl + 'api/businesses/logo?nzbn=' + encodeURIComponent(b.nzbn) + '" alt="Logo" loading="lazy">';
            } else {
                logoImg = '<span class="logo-placeholder"><svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg></span>';
            }
            var sourceInd = '<div class="source-indicators">' + srcCoIcon;
            if (b.is_linked) sourceInd += srcGmIcon;
            sourceInd += '</div>';
            var logoCell = logoImg + sourceInd;

            // Entity name cell — name is clickable for details
            var nameCell = '<div class="entity-cell" data-biz-nzbn="' + escapeAttr(String(b.nzbn)) + '">' +
                '<div class="entity-name-row"><span class="entity-name-link" onclick="showBusinessDetail(' + idx + ')">' + escapeHtml(b.name) + '</span></div>' +
                renderSocialIcons(b) + '</div>';

            // NZBN cell with enrichment icons
            var nzbnStr = escapeHtml(String(b.nzbn));
            var enrichHtml = '<div class="enrichment-icons">';

            if (hasGeocode) {
                enrichHtml += '<span class="enrich-icon enrich-active" style="color:#10b981" title="Geocoded" onclick="showGeoMap(\'' + escapeAttr(b.geocode) + '\',\'' + escapeAttr(b.name) + '\')">' + enrichGeoSvg + '</span>';
            } else {
                enrichHtml += '<span class="enrich-icon" style="color:#10b981" title="Not geocoded">' + enrichGeoSvg + '</span>';
            }
            if (hasWebDownload) {
                enrichHtml += '<span class="enrich-icon enrich-active" style="color:#3b82f6" title="Website downloaded" onclick="showEnrichment(\'download\',\'' + escapeAttr(String(b.nzbn)) + '\',\'' + escapeAttr(b.name) + '\')">' + enrichWebSvg + '</span>';
            } else {
                enrichHtml += '<span class="enrich-icon" style="color:#3b82f6" title="Website not downloaded">' + enrichWebSvg + '</span>';
            }
            if (hasDescription) {
                enrichHtml += '<span class="enrich-icon enrich-active" style="color:#8b5cf6" title="Description available" onclick="showEnrichment(\'description\',\'' + escapeAttr(String(b.nzbn)) + '\',\'' + escapeAttr(b.name) + '\',\'' + escapeAttr(b.summary) + '\')">' + enrichDescSvg + '</span>';
            } else {
                enrichHtml += '<span class="enrich-icon" style="color:#8b5cf6" title="No description">' + enrichDescSvg + '</span>';
            }
            if (hasLogo) {
                enrichHtml += '<span class="enrich-icon enrich-active" style="color:#f59e0b" title="Logo available" onclick="showEnrichment(\'logo\',\'' + escapeAttr(String(b.nzbn)) + '\',\'' + escapeAttr(b.name) + '\')">' + enrichLogoSvg + '</span>';
            } else {
                enrichHtml += '<span class="enrich-icon" style="color:#f59e0b" title="No logo">' + enrichLogoSvg + '</span>';
            }
            enrichHtml += '</div>';

            // Find Contacts button for enriched businesses
            if (hasDescription) {
                enrichHtml += '<button class="btn-contacts" onclick="event.stopPropagation();findContacts(\'' +
                    escapeAttr(String(b.nzbn)) + '\',\'' + escapeAttr(b.name) + '\',\'Companies Office\')">' +
                    contactsSvg + ' Find Contacts</button>';
            }

            var nzbnCell = '<div class="nzbn-cell">' + nzbnStr + enrichHtml + '</div>';

            // Directors
            var directorsHtml = '';
            if (b.directors && b.directors.length > 0) {
                directorsHtml = '<div class="director-list">' +
                    b.directors.map(function(d) {
                        var display = escapeHtml((d.first + ' ' + d.last).trim());
                        return '<span class="director-link" onclick="showDirector(\'' +
                            escapeAttr(d.first) + '\',\'' + escapeAttr(d.last) + '\')">' + display + '</span>';
                    }).join('<br>') + '</div>';
            } else {
                directorsHtml = '<span class="no-geocode">None</span>';
            }

            // Classification (ellipsis with title tooltip + code underneath)
            var classCell;
            if (b.classification) {
                classCell = '<span class="classification-text" title="' + escapeAttr(b.classification) + '">' + escapeHtml(b.classification) + '</span>';
                if (b.classification_code) {
                    classCell += '<span class="classification-code">' + escapeHtml(b.classification_code) + '</span>';
                }
            } else {
                classCell = '<span class="no-geocode">-</span>';
            }

            // Address — clickable if geocoded
            var addressCell;
            if (hasGeocode) {
                addressCell = '<span class="address-link" data-geocode="' + escapeAttr(b.geocode) + '" onclick="showAddressMap(\'' + escapeAttr(b.geocode) + '\',\'' + escapeAttr(b.address) + '\',\'' + escapeAttr(b.name) + '\')">' + escapeHtml(b.address) + '</span>';
            } else {
                addressCell = escapeHtml(b.address);
            }

            if (b.details_pending || b.details_error) {
                var detailState = b.details_pending
                    ? '<span class="stat-loading" title="Loading details"></span>'
                    : '<span class="no-geocode stat-unavailable" title="Details unavailable. Reload to retry.">Unavailable</span>';
                logoCell = '<span class="logo-placeholder">' + detailState + '</span>' + srcCoIcon;
                nzbnCell = '<div class="nzbn-cell">' + nzbnStr + '<div class="enrichment-icons">' + detailState + '</div></div>';
                classCell = detailState;
                directorsHtml = detailState;
            }
            html += '<tr data-co-nzbn="' + escapeAttr(String(b.nzbn)) + '" data-name="' + escapeAttr(b.name) + '">' +
                '<td class="logo-cell">' + logoCell + '</td>' +
                '<td>' + nameCell + '</td>' +
                '<td>' + nzbnCell + '</td>' +
                '<td class="classification-td">' + classCell + '</td>' +
                '<td>' + addressCell + '</td>' +
                '<td>' + directorsHtml + '</td></tr>';
        });
        if (changedIds) {
            var staging = document.createElement('tbody');
            staging.innerHTML = html;
            Array.from(staging.children).forEach(function(row) {
                var old = Array.from(tbody.children).find(function(existing) {
                    return existing.dataset.coNzbn === row.dataset.coNzbn;
                });
                if (old) old.replaceWith(row);
            });
        } else {
            tbody.innerHTML = html;
        }
    }

    // ---- Render Google Maps table ----
    function renderGmTable(businesses) {
        var tbody = document.getElementById('biz-tbody');
        currentPageBusinesses = businesses || [];
        if (!businesses || businesses.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--text-secondary)">No businesses found.</td></tr>';
            return;
        }

        var html = '';
        businesses.forEach(function(b, idx) {
            var hasGeocode = !!b.geocode;

            // Logo with source indicators
            var logoImg;
            if (b.has_logo) {
                logoImg = '<img src="' + baseUrl + 'api/businesses/logo?id=' + encodeURIComponent(b.id) + '&type=Google%20Maps" alt="Logo" loading="lazy">';
            } else {
                logoImg = '<span class="logo-placeholder"><svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg></span>';
            }
            var sourceInd = '<div class="source-indicators">';
            if (b.is_linked) sourceInd += srcCoIcon;
            sourceInd += srcGmIcon + '</div>';
            var logoCell = logoImg + sourceInd;

            // Name with website and social links — name is clickable for details
            var gmContactsBtn = '';
            if (b.summary && b.summary !== 'N/A') {
                gmContactsBtn = '<button class="btn-contacts" onclick="event.stopPropagation();findContacts(\'' +
                    escapeAttr(String(b.id)) + '\',\'' + escapeAttr(b.name) + '\',\'Google Maps\')">' +
                    contactsSvg + ' Find Contacts</button>';
            }
            var nameCell = '<div class="entity-cell">' +
                '<div class="entity-name-row"><span class="entity-name-link" onclick="showBusinessDetail(' + idx + ')">' + escapeHtml(b.name) + '</span></div>' +
                renderSocialIcons(b) +
                gmContactsBtn + '</div>';

            // Industry badge
            var industryCell = b.primary_industry
                ? '<span class="industry-badge">' + escapeHtml(formatType(b.primary_industry)) + '</span>'
                : '<span class="no-geocode">-</span>';

            // Star rating
            var ratingCell;
            if (b.rating) {
                ratingCell = '<span class="rating-display"><span class="rating-stars">' + renderStars(b.rating) + '</span><small>' + b.rating.toFixed(1) + '</small></span>';
            } else {
                ratingCell = '<span class="no-geocode">-</span>';
            }

            // Phone
            var phoneCell = b.phone ? escapeHtml(b.phone) : '<span class="no-geocode">-</span>';

            // Address — clickable if geocoded
            var addressCell;
            if (hasGeocode) {
                addressCell = '<span class="address-link" data-geocode="' + escapeAttr(b.geocode) + '" onclick="showAddressMap(\'' + escapeAttr(b.geocode) + '\',\'' + escapeAttr(b.address || '') + '\',\'' + escapeAttr(b.name) + '\')">' + escapeHtml(b.address || '') + '</span>';
            } else {
                addressCell = escapeHtml(b.address || '');
            }

            html += '<tr data-name="' + escapeAttr(b.name) + '">' +
                '<td class="logo-cell">' + logoCell + '</td>' +
                '<td>' + nameCell + '</td>' +
                '<td>' + industryCell + '</td>' +
                '<td>' + ratingCell + '</td>' +
                '<td>' + addressCell + '</td>' +
                '<td>' + phoneCell + '</td></tr>';
        });
        tbody.innerHTML = html;
    }

    // ---- Render OSM table ----
    function renderOsmTable(businesses) {
        var tbody = document.getElementById('biz-tbody');
        currentPageBusinesses = businesses || [];
        if (!businesses || businesses.length === 0) {
            tbody.innerHTML = '<tr><td colspan="3" style="text-align:center;padding:40px;color:var(--text-secondary)">No businesses found.</td></tr>';
            return;
        }

        var html = '';
        businesses.forEach(function(b, idx) {
            var hasGeocode = !!b.geocode;

            // Name — clickable for details
            var nameCell = '<span class="entity-name-link" onclick="showBusinessDetail(' + idx + ')">' + escapeHtml(b.name) + '</span>';

            // Type badge
            var typeCell = b.business_type
                ? '<span class="industry-badge osm-type">' + escapeHtml(formatType(b.business_type)) + '</span>'
                : '<span class="no-geocode">-</span>';

            // Location — clickable if geocoded
            var locationCell;
            if (hasGeocode) {
                var locText = (b.lat && b.lon)
                    ? parseFloat(b.lat).toFixed(4) + ', ' + parseFloat(b.lon).toFixed(4)
                    : b.geocode;
                locationCell = '<span class="address-link" data-geocode="' + escapeAttr(b.geocode) + '" onclick="showAddressMap(\'' + escapeAttr(b.geocode) + '\',\'' + escapeAttr(locText) + '\',\'' + escapeAttr(b.name) + '\')">' + escapeHtml(locText) + '</span>';
            } else {
                locationCell = (b.lat && b.lon)
                    ? escapeHtml(parseFloat(b.lat).toFixed(4) + ', ' + parseFloat(b.lon).toFixed(4))
                    : '-';
            }

            html += '<tr data-name="' + escapeAttr(b.name) + '">' +
                '<td>' + nameCell + '</td>' +
                '<td>' + typeCell + '</td>' +
                '<td>' + locationCell + '</td></tr>';
        });
        tbody.innerHTML = html;
    }

    // ---- Render Linked pairs table ----
    function renderLinkedTable(businesses) {
        var tbody = document.getElementById('biz-tbody');
        currentPageBusinesses = businesses || [];
        if (!businesses || businesses.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--text-secondary)">No linked businesses found.</td></tr>';
            return;
        }

        var html = '';
        businesses.forEach(function(b, idx) {
            // CO name with source indicator + NZBN
            var coNameCell = '<div class="entity-cell" data-biz-nzbn="' + escapeAttr(String(b.co_nzbn)) + '">' +
                '<div class="entity-name-row">' + srcCoIcon +
                    '<span style="margin-left:4px;font-weight:500">' + escapeHtml(b.co_name) + '</span>' +
                '</div>' +
                '<span class="no-geocode" style="font-size:11px">' + escapeHtml(String(b.co_nzbn)) + '</span>' +
                renderSocialIcons({ name: b.co_name, website: b.co_website, social_media: b.social_media }) +
                '</div>';

            // GM name with source indicator
            var gmNameCell = '<div class="entity-cell">' +
                '<div class="entity-name-row">' + srcGmIcon +
                    '<span style="margin-left:4px;font-weight:500">' + escapeHtml(b.gm_name) + '</span>' +
                '</div>' +
                renderSocialIcons({ name: b.gm_name, website: b.gm_website, social_media: b.social_media }) +
                '</div>';

            // Industry badge
            var industryCell = b.gm_industry
                ? '<span class="industry-badge">' + escapeHtml(formatType(b.gm_industry)) + '</span>'
                : '<span class="no-geocode">-</span>';

            // CO address — clickable if geocoded
            var coAddrCell;
            if (b.co_geocode) {
                coAddrCell = '<span class="address-link" data-geocode="' + escapeAttr(b.co_geocode) + '" onclick="showAddressMap(\'' + escapeAttr(b.co_geocode) + '\',\'' + escapeAttr(b.co_address) + '\',\'' + escapeAttr(b.co_name) + '\')">' + escapeHtml(b.co_address) + '</span>';
            } else {
                coAddrCell = escapeHtml(b.co_address);
            }

            // GM address — clickable if geocoded
            var gmAddrCell;
            if (b.gm_geocode) {
                gmAddrCell = '<span class="address-link" data-geocode="' + escapeAttr(b.gm_geocode) + '" onclick="showAddressMap(\'' + escapeAttr(b.gm_geocode) + '\',\'' + escapeAttr(b.gm_address) + '\',\'' + escapeAttr(b.gm_name) + '\')">' + escapeHtml(b.gm_address) + '</span>';
            } else {
                gmAddrCell = escapeHtml(b.gm_address || '');
            }

            // Phone
            var phoneCell = b.gm_phone ? escapeHtml(b.gm_phone) : '<span class="no-geocode">-</span>';

            html += '<tr data-name="' + escapeAttr(b.co_name) + '">' +
                '<td>' + coNameCell + '</td>' +
                '<td>' + gmNameCell + '</td>' +
                '<td>' + industryCell + '</td>' +
                '<td>' + coAddrCell + '</td>' +
                '<td>' + gmAddrCell + '</td>' +
                '<td>' + phoneCell + '</td></tr>';
        });
        tbody.innerHTML = html;
    }

    // ---- Shared rendering helpers ----
    function formatType(type) {
        if (!type) return '';
        return type.replace(/_/g, ' ').replace(/\b\w/g, function(c) { return c.toUpperCase(); });
    }

    function renderStars(rating) {
        var full = Math.floor(rating);
        var half = (rating - full) >= 0.5 ? 1 : 0;
        var empty = 5 - full - half;
        var s = '';
        for (var i = 0; i < full; i++) s += '\u2605';
        if (half) s += '\u00BD';
        for (var i = 0; i < empty; i++) s += '\u2606';
        return s;
    }

    function showLoading(colCount) {
        ['top', 'bottom'].forEach(function(pos) {
            ['first', 'prev', 'next', 'last'].forEach(function(button) {
                document.getElementById('btn-' + button + '-' + pos).disabled = true;
            });
            document.getElementById('page-input-' + pos).disabled = true;
        });
        document.getElementById('biz-summary').textContent = 'Loading...';
        document.getElementById('biz-tbody').innerHTML =
            '<tr><td colspan="' + colCount + '" style="text-align:center;padding:30px;color:var(--text-secondary)">Loading...</td></tr>';
    }

    function showError(message, colCount) {
        document.getElementById('biz-summary').textContent = 'Error loading data';
        document.getElementById('biz-tbody').innerHTML =
            '<tr><td colspan="' + colCount + '" style="text-align:center;padding:30px;color:#e74c3c">' +
            escapeHtml(message) + '</td></tr>';
    }

    function updatePagination(total) {
        var from = total === 0 ? 0 : ((currentPage - 1) * perPage) + 1;
        var to = Math.min(currentPage * perPage, total);
        var infoText = 'Showing ' + from.toLocaleString() + ' \u2013 ' + to.toLocaleString() + ' of ' + total.toLocaleString();

        document.getElementById('biz-summary').textContent = total.toLocaleString() + ' total businesses';

        ['top', 'bottom'].forEach(function(pos) {
            document.getElementById('page-info-' + pos).textContent = infoText;
            document.getElementById('page-input-' + pos).value = currentPage;
            document.getElementById('page-input-' + pos).max = totalPages;
            document.getElementById('page-input-' + pos).disabled = false;
            document.getElementById('page-total-' + pos).textContent = totalPages;
            document.getElementById('per-page-' + pos).value = perPage;
            document.getElementById('btn-first-' + pos).disabled = (currentPage <= 1);
            document.getElementById('btn-prev-' + pos).disabled  = (currentPage <= 1);
            document.getElementById('btn-next-' + pos).disabled   = (currentPage >= totalPages);
            document.getElementById('btn-last-' + pos).disabled   = (currentPage >= totalPages);
        });
    }

    // ============ MODALS ============

    window.closeModal = function() {
        document.getElementById('modal-backdrop').style.display = 'none';
        document.getElementById('map-modal').style.display = 'none';
        document.getElementById('map-modal-info').style.display = 'none';
        document.getElementById('director-modal').style.display = 'none';
        document.getElementById('enrichment-modal').style.display = 'none';
        document.getElementById('search-modal').style.display = 'none';
        document.getElementById('contacts-modal').style.display = 'none';
        document.getElementById('business-detail-modal').style.display = 'none';
        document.getElementById('match-modal').style.display = 'none';
        document.getElementById('match-bulk-bar').style.display = 'none';
        document.getElementById('search-iframe').src = 'about:blank';
        document.getElementById('search-fallback').style.display = 'none';
        document.getElementById('search-open-new-tab').href = '#';
        if (popupMap) { popupMap.remove(); popupMap = null; }
        if (detailMap) { detailMap.remove(); detailMap = null; }
        clearGeoTooltip();
        clearMatchTooltip();
    };
    document.getElementById('modal-backdrop').addEventListener('click', closeModal);

    // ---- Geocode map popup ----
    window.showGeoMap = function(geocode, name) {
        var parts = geocode.split(',');
        if (parts.length < 2) return;
        var lat = parseFloat(parts[0]), lng = parseFloat(parts[1]);
        if (isNaN(lat) || isNaN(lng)) return;

        closeModal();
        document.getElementById('popup-map-title').textContent = name || 'Business Location';
        document.getElementById('map-modal-info').style.display = 'none';
        document.getElementById('modal-backdrop').style.display = 'block';
        document.getElementById('map-modal').style.display = 'flex';

        setTimeout(function() {
            popupMap = L.map('popup-map').setView([lat, lng], 16);
            L.tileLayer(tileUrl, { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(popupMap);
            L.marker([lat, lng]).addTo(popupMap).bindPopup('<strong>' + escapeHtml(name) + '</strong>').openPopup();
        }, 50);
    };

    // ---- Address map popup (shows address + geocode info) ----
    window.showAddressMap = function(geocode, address, name) {
        var parts = geocode.split(',');
        if (parts.length < 2) return;
        var lat = parseFloat(parts[0]), lng = parseFloat(parts[1]);
        if (isNaN(lat) || isNaN(lng)) return;

        closeModal();
        document.getElementById('popup-map-title').textContent = name || 'Business Location';
        var infoEl = document.getElementById('map-modal-info');
        infoEl.style.display = '';
        document.getElementById('map-modal-address').textContent = address || '';
        document.getElementById('map-modal-geocode').textContent = 'Coordinates: ' + lat.toFixed(6) + ', ' + lng.toFixed(6);
        document.getElementById('modal-backdrop').style.display = 'block';
        document.getElementById('map-modal').style.display = 'flex';

        setTimeout(function() {
            popupMap = L.map('popup-map').setView([lat, lng], 16);
            L.tileLayer(tileUrl, { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(popupMap);
            L.marker([lat, lng]).addTo(popupMap).bindPopup('<strong>' + escapeHtml(name) + '</strong><br>' + escapeHtml(address)).openPopup();
        }, 50);
    };

    // ---- Business detail modal ----
    var detailMap = null;
    function businessDetailImages(business, mediaId, mediaType) {
        var images = business.business_images || [];
        if (typeof images === 'string') {
            try { images = JSON.parse(images); } catch (error) { images = []; }
        }
        if (!Array.isArray(images)) images = [];

        var html = '';
        images.slice(0, 21).forEach(function(image, index) {
            if (!image || typeof image !== 'object' || !image.path) return;
            var params = new URLSearchParams({
                type: mediaType,
                id: String(mediaId),
                kind: 'image',
                index: String(index)
            });
            var alt = image.alt || business.name + ' image ' + (index + 1);
            html += '<a href="' + baseUrl + 'api/enrichment/media?' + params.toString() + '" target="_blank" rel="noopener">' +
                '<img src="' + baseUrl + 'api/enrichment/media?' + params.toString() + '" alt="' + escapeAttr(alt) + '" loading="lazy" referrerpolicy="no-referrer" onerror="this.parentNode.remove()"></a>';
        });
        return html;
    }

    window.showBusinessDetail = function(index) {
        var b = currentPageBusinesses[index];
        if (!b) return;
        closeModal();

        var title = b.name || b.ENTITYNAME || 'Business Details';
        document.getElementById('business-detail-title').textContent = title;

        var facts = '';
        var businessAddress = b.address || '';
        var mediaId = '';
        var mediaType = '';
        var logoUrl = '';
        if (selectedSource === 'companies-office') {
            mediaId = String(b.nzbn || '');
            mediaType = 'Companies Office';
            if (b.has_logo && mediaId) {
                logoUrl = baseUrl + 'api/businesses/logo?id=' + encodeURIComponent(mediaId) + '&type=' + encodeURIComponent(mediaType);
            }
            facts += detailFact('NZBN', String(b.nzbn || ''));
            facts += detailFact('Entity name', b.name || title);
            if (b.classification) {
                var classLabel = b.classification;
                if (b.classification_code) classLabel = b.classification_code + ' — ' + b.classification;
                facts += detailFact('Classification', classLabel);
            }
            facts += detailFact('Address', businessAddress);
            if (b.postcode) facts += detailFact('Postcode', b.postcode);
            if (b.directors && b.directors.length > 0) {
                facts += '<div class="business-detail-fact"><dt>Directors</dt><dd class="detail-directors">' + b.directors.map(function(d) {
                        var display = escapeHtml((d.first + ' ' + d.last).trim());
                        return '<span class="director-link" onclick="showDirector(\'' + escapeAttr(d.first) + '\',\'' + escapeAttr(d.last) + '\')">' + display + '</span>';
                    }).join(', ') + '</dd></div>';
            }
            if (b.summary) facts += detailFact('Description', b.summary);
        } else if (selectedSource === 'google-maps') {
            mediaId = String(b.id || '');
            mediaType = 'Google Maps';
            if (b.has_logo && mediaId) {
                logoUrl = baseUrl + 'api/businesses/logo?id=' + encodeURIComponent(mediaId) + '&type=' + encodeURIComponent(mediaType);
            }
            facts += detailFact('Google Maps ID', mediaId);
            if (b.linked_co_nzbn) facts += detailFact('NZBN', String(b.linked_co_nzbn));
            if (b.primary_industry) facts += detailFact('Industry', formatType(b.primary_industry));
            if (b.rating) facts += detailFact('Rating', b.rating.toFixed(1) + ' / 5.0');
            if (businessAddress) facts += detailFact('Address', businessAddress);
            if (b.phone) facts += detailFact('Phone', b.phone);
            if (b.summary && b.summary !== 'N/A') facts += detailFact('Description', b.summary);
        } else if (selectedSource === 'osm') {
            if (b.business_type) facts += detailFact('Type', formatType(b.business_type));
            if (b.lat && b.lon) facts += detailFact('Location', parseFloat(b.lat).toFixed(6) + ', ' + parseFloat(b.lon).toFixed(6));
        }

        var gallery = businessDetailImages(b, mediaId, mediaType);
        var html = '<div class="business-detail-layout"><div class="business-detail-main">' +
            '<section class="business-detail-section"><div class="business-detail-heading">';
        if (logoUrl) html += '<img class="business-detail-logo" src="' + escapeAttr(logoUrl) + '" alt="' + escapeAttr(title) + ' logo" referrerpolicy="no-referrer" onerror="this.remove()">';
        var faviconParams = mediaId ? new URLSearchParams({ type: mediaType, id: mediaId, kind: 'favicon' }).toString() : '';
        var sourceIcon = selectedSource === 'companies-office' ? srcCoIcon : selectedSource === 'google-maps' ? srcGmIcon : '';
        html += '<div class="business-detail-heading-content"><strong>' + sourceIcon +
            (faviconParams ? '<img class="business-detail-favicon" src="' + baseUrl + 'api/enrichment/media?' + faviconParams + '" alt="" referrerpolicy="no-referrer" onerror="this.remove()">' : '') +
            escapeHtml(title) + '</strong>' + renderSocialIcons(b) + '</div></div></section>' +
            '<section class="business-detail-section"><h4>Business information</h4><dl class="business-detail-facts">' + facts + '</dl></section>' +
            '<section class="business-detail-section"><h4>Business images</h4>';
        if (gallery) html += '<div class="business-detail-gallery">' + gallery + '</div>';
        else html += '<p class="business-detail-empty">No business images available.</p>';
        html += '</section></div><aside class="business-detail-aside">' +
            '<section class="business-detail-section"><h4>Location</h4>';
        if (businessAddress) html += '<p class="business-detail-empty" style="margin-bottom:10px">' + escapeHtml(businessAddress) + '</p>';
        var geoParts = typeof b.geocode === 'string' ? b.geocode.split(',') : [];
        var lat = parseFloat(geoParts[0]), lng = parseFloat(geoParts[1]);
        var hasGeo = geoParts.length >= 2 && Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180;
        if (hasGeo && window.L) html += '<div class="business-detail-map" id="detail-map-container"></div>';
        else if (hasGeo) html += '<p class="business-detail-empty">The map could not load for this location.</p>';
        else html += '<p class="business-detail-empty">No coordinates stored for this business.</p>';
        if (hasGeo) html += '<p class="business-detail-empty" style="margin-top:10px">Coordinates: ' + escapeHtml(lat.toFixed(6) + ', ' + lng.toFixed(6)) + '</p>';
        html += '</section></aside></div>';

        document.getElementById('business-detail-body').innerHTML = html;
        document.getElementById('modal-backdrop').style.display = 'block';
        document.getElementById('business-detail-modal').style.display = 'flex';

        if (hasGeo && window.L) {
            setTimeout(function() {
                var mapContainer = document.getElementById('detail-map-container');
                if (!mapContainer || document.getElementById('business-detail-modal').style.display === 'none') return;
                detailMap = L.map('detail-map-container').setView([lat, lng], 15);
                L.tileLayer(tileUrl, { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(detailMap);
                L.marker([lat, lng]).addTo(detailMap);
            }, 50);
        }
    };

    function detailFact(label, value) {
        return '<div class="business-detail-fact"><dt>' + escapeHtml(label) + '</dt><dd>' + escapeHtml(value || '') + '</dd></div>';
    }

    // ---- Geo hover tooltip ----
    function showGeoTooltip(cell, geocode) {
        clearGeoTooltip();
        geoTooltipTimer = setTimeout(function() {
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

            geoTooltipEl.style.top = top + 'px';
            geoTooltipEl.style.left = left + 'px';
            geoTooltipEl.style.display = 'block';

            setTimeout(function() {
                geoTooltipMap = L.map('geo-tooltip-map', {
                    zoomControl: false, attributionControl: false,
                    dragging: false, scrollWheelZoom: false, doubleClickZoom: false,
                    boxZoom: false, keyboard: false, touchZoom: false
                }).setView([lat, lng], 15);
                L.tileLayer(tileUrl, { maxZoom: 19 }).addTo(geoTooltipMap);
                L.marker([lat, lng]).addTo(geoTooltipMap);
            }, 10);
        }, 500);
    }

    function clearGeoTooltip() {
        if (geoTooltipTimer) { clearTimeout(geoTooltipTimer); geoTooltipTimer = null; }
        if (geoTooltipMap) { geoTooltipMap.remove(); geoTooltipMap = null; }
        if (geoTooltipEl) geoTooltipEl.style.display = 'none';
    }

    // Event delegation for address hover tooltips
    document.getElementById('biz-tbody').addEventListener('mouseover', function(e) {
        var link = e.target.closest('.address-link');
        if (link && link.dataset.geocode) {
            showGeoTooltip(link, link.dataset.geocode);
        }
    });
    document.getElementById('biz-tbody').addEventListener('mouseout', function(e) {
        var link = e.target.closest('.address-link');
        if (link) clearGeoTooltip();
    });

    // ---- Enrichment popup ----
    window.showEnrichment = function(type, id, name, extraData) {
        closeModal();
        var title, body;

        switch (type) {
            case 'download':
                title = 'Website Download';
                body = '<p>Website content has been downloaded for:</p>' +
                    '<p><strong>' + escapeHtml(name) + '</strong></p>' +
                    '<p style="color:var(--text-secondary)">ID: ' + escapeHtml(id) + '</p>';
                break;
            case 'description':
                title = 'Business Description';
                body = '<p><strong>' + escapeHtml(name) + '</strong></p>' +
                    '<div style="margin-top:8px;padding:12px;background:var(--light-bg);border-radius:8px;white-space:pre-wrap">' +
                    escapeHtml(extraData || 'No description available.') + '</div>';
                break;
            case 'logo':
                title = 'Business Logo';
                body = '<p><strong>' + escapeHtml(name) + '</strong></p>' +
                    '<img src="' + baseUrl + 'api/businesses/logo?nzbn=' + encodeURIComponent(id) + '" alt="Logo" onerror="this.outerHTML=\'<p style=color:#e74c3c>Failed to load logo.</p>\'" />';
                break;
            default:
                return;
        }

        document.getElementById('enrichment-title').textContent = title;
        document.getElementById('enrichment-body').innerHTML = body;
        document.getElementById('modal-backdrop').style.display = 'block';
        document.getElementById('enrichment-modal').style.display = 'flex';
    };

    // ---- Director lookup ----
    window.showDirector = function(first, last) {
        closeModal();
        var displayName = (first + ' ' + last).trim();
        document.getElementById('director-title').textContent = 'Businesses for: ' + displayName;
        document.getElementById('director-body').innerHTML = '<p style="color:var(--text-secondary)">Loading...</p>';
        document.getElementById('modal-backdrop').style.display = 'block';
        document.getElementById('director-modal').style.display = 'flex';

        fetch(baseUrl + 'api/businesses/director?first=' + encodeURIComponent(first) + '&last=' + encodeURIComponent(last))
            .then(function(r) { if (!r.ok) throw new Error('API Error: ' + r.status); return r.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.error || 'Failed');
                var body = document.getElementById('director-body');
                if (!data.businesses || data.businesses.length === 0) {
                    body.innerHTML = '<p style="color:var(--text-secondary)">No businesses found for this director.</p>';
                    return;
                }

                // Build comma-separated names for "filter all" search
                var allNames = data.businesses.map(function(b) { return b.name; });

                var html = '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">' +
                    '<p style="font-size:13px;color:var(--text-secondary);margin:0">' +
                    data.count + ' business(es) associated with <strong>' + escapeHtml(displayName) + '</strong></p>' +
                    '<button class="btn-director-filter" onclick="filterDirectorBusinesses(\'' + escapeAttr(first) + '\',\'' + escapeAttr(last) + '\')">' +
                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>' +
                    'Filter all on page</button></div>' +
                    '<table class="table"><thead><tr><th>Entity Name</th><th>NZBN</th><th>Address</th></tr></thead><tbody>';
                data.businesses.forEach(function(b) {
                    html += '<tr><td><span class="director-biz-link" onclick="searchFromDirector(\'' + escapeAttr(b.name) + '\')">' + escapeHtml(b.name) + '</span></td><td>' + escapeHtml(String(b.nzbn)) + '</td><td>' + escapeHtml(b.address) + '</td></tr>';
                });
                html += '</tbody></table>';
                body.innerHTML = html;
            })
            .catch(function(err) {
                document.getElementById('director-body').innerHTML = '<p style="color:#e74c3c">' + escapeHtml(err.message) + '</p>';
            });
    };

    // ---- Director search helpers ----
    window.searchFromDirector = function(name) {
        closeModal();
        document.getElementById('biz-search').value = name;
        searchTerm = name;
        currentPage = 1;
        loadData();
    };

    window.filterDirectorBusinesses = function(first, last) {
        closeModal();
        var searchVal = first + ' ' + last;
        document.getElementById('biz-search').value = searchVal;
        searchTerm = searchVal;
        currentPage = 1;
        loadData();
    };

    function showEmbeddedPage(url, openInNewTabUrl, title, openLabel) {
        closeModal();
        document.getElementById('search-title').textContent = title;
        var openLink = document.getElementById('search-open-new-tab');
        openLink.href = openInNewTabUrl;
        openLink.textContent = openLabel || 'Open in new tab';
        document.getElementById('search-fallback-link').href = openInNewTabUrl;
        document.getElementById('modal-backdrop').style.display = 'block';
        document.getElementById('search-modal').style.display = 'flex';
        document.getElementById('search-iframe').style.display = 'block';
        document.getElementById('search-fallback').style.display = 'none';
        document.getElementById('search-iframe').src = url;
    }

    // ---- Google search and website modals ----
    window.openSearch = function(service, companyName) {
        if (service !== 'google' || !companyName) return;
        var q = encodeURIComponent(companyName);
        showEmbeddedPage(
            'https://www.google.com/search?igu=1&q=' + q,
            'https://www.google.com/search?q=' + q,
            'Google: ' + companyName,
            'Open search in new tab'
        );
    };

    window.openWebsiteFromButton = function(button) {
        var url = normalizeExternalUrl(button.dataset.websiteUrl);
        if (!url) return;
        showEmbeddedPage(url, url, 'Website: ' + button.dataset.websiteName, 'Open website in new tab');
    };

    // ---- Find Contacts modal ----
    window.findContacts = function(id, name, type) {
        closeModal();
        document.getElementById('contacts-title').textContent = 'Find Contacts: ' + name;
        document.getElementById('contacts-body').innerHTML =
            '<div class="contacts-loading">' +
                '<span class="stat-loading"></span>' +
                '<span>Searching for contact information...</span>' +
                '<small>Scanning website pages and extracting contacts via AI. This may take 30\u201360 seconds.</small>' +
            '</div>';
        document.getElementById('modal-backdrop').style.display = 'block';
        document.getElementById('contacts-modal').style.display = 'flex';

        fetch(baseUrl + 'api/businesses/find-contacts', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, type: type })
        })
        .then(function(r) { if (!r.ok) throw new Error('API Error: ' + r.status); return r.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Failed to find contacts');

            var body = document.getElementById('contacts-body');
            var contacts = data.contacts || [];

            var meta = '<div class="contacts-meta">' +
                escapeHtml(data.business_name) + ' &mdash; ' +
                'Scanned ' + (data.pages_checked || 1) + ' page(s)' +
                '</div>';

            if (contacts.length === 0) {
                body.innerHTML = meta +
                    '<p style="text-align:center;padding:24px;color:var(--text-secondary)">' +
                    'No contact information found on this business\'s website.</p>';
                return;
            }

            var html = meta +
                '<table class="table"><thead><tr>' +
                '<th>Name</th><th>Role</th><th>Email</th><th>Phone</th>' +
                '</tr></thead><tbody>';

            contacts.forEach(function(c) {
                var emailCell = c.email
                    ? '<a href="mailto:' + escapeAttr(c.email) + '">' + escapeHtml(c.email) + '</a>'
                    : '<span class="no-geocode">-</span>';
                var phoneCell = c.phone
                    ? '<a href="tel:' + escapeAttr(c.phone) + '">' + escapeHtml(c.phone) + '</a>'
                    : '<span class="no-geocode">-</span>';

                html += '<tr>' +
                    '<td><strong>' + escapeHtml(c.name || '-') + '</strong></td>' +
                    '<td>' + escapeHtml(c.role || '-') + '</td>' +
                    '<td class="contact-email">' + emailCell + '</td>' +
                    '<td class="contact-phone">' + phoneCell + '</td>' +
                    '</tr>';
            });

            html += '</tbody></table>';
            body.innerHTML = html;
        })
        .catch(function(err) {
            document.getElementById('contacts-body').innerHTML =
                '<p style="text-align:center;padding:24px;color:#e74c3c">' +
                escapeHtml(err.message) + '</p>';
        });
    };

    // ============ MATCH BUSINESSES ============

    var matchThreshold = 60;
    var matchMaxDistance = 50;
    var matchNameWeight = 70;
    var matchData = null;
    var matchSelectedSet = new Set();
    var lastMatchClickIdx = null;
    var matchLinkFilter = 'all';
    var matchWordOverlap = false;
    var matchSkipCommon = false;
    var matchCheckboxListenerAttached = false;

    window.openMatchModal = function() {
        closeModal();
        document.getElementById('match-title').textContent = 'Match Businesses';
        document.getElementById('match-body').innerHTML =
            '<div style="text-align:center;padding:40px">' +
                '<span class="stat-loading"></span>' +
                '<p style="margin-top:12px;color:var(--text-secondary)">Matching Companies Office and Google Maps businesses by name &amp; location...</p>' +
                '<small style="color:var(--text-tertiary)">This may take a few seconds for large areas.</small>' +
            '</div>';
        document.getElementById('modal-backdrop').style.display = 'block';
        document.getElementById('match-modal').style.display = 'flex';

        var params = new URLSearchParams({
            map_id: mapFilterId,
            threshold: matchThreshold,
            max_distance: matchMaxDistance,
            name_weight: matchNameWeight
        });
        fetch(baseUrl + 'api/businesses/match?' + params.toString())
            .then(function(r) { if (!r.ok) throw new Error('API Error: ' + r.status); return r.json(); })
            .then(function(data) {
                if (!data.success) throw new Error(data.error || 'Match failed');
                matchData = data;
                renderMatchModal(data);
            })
            .catch(function(err) {
                document.getElementById('match-body').innerHTML =
                    '<p style="text-align:center;padding:24px;color:#e74c3c">' +
                    escapeHtml(err.message) + '</p>';
            });
    };

    function renderMatchModal(data) {
        var body = document.getElementById('match-body');
        var html = '';
        matchSelectedSet.clear();
        lastMatchClickIdx = null;
        document.getElementById('match-bulk-bar').style.display = 'none';

        // Controls bar
        html += '<div class="match-controls">' +
            '<label>Min Similarity:</label>' +
            '<input type="range" id="match-sim-slider" min="0" max="100" value="' + data.threshold + '" oninput="updateMatchSimLabel(this.value)">' +
            '<span class="match-control-val" id="match-sim-val">' + data.threshold + '%</span>' +
            '<label style="margin-left:12px">Max Distance:</label>' +
            '<input type="range" id="match-dist-slider" min="10" max="200" step="10" value="' + data.max_distance + '" oninput="updateMatchDistLabel(this.value)">' +
            '<span class="match-control-val" id="match-dist-val">' + data.max_distance + 'm</span>' +
            '<label style="margin-left:12px">Name Weight:</label>' +
            '<input type="range" id="match-nw-slider" min="0" max="100" step="5" value="' + data.name_weight + '" oninput="updateMatchNwLabel(this.value)">' +
            '<span class="match-control-val" id="match-nw-val">' + data.name_weight + '%</span>' +
            '<select class="match-link-filter" id="match-link-filter" onchange="matchLinkFilterChanged()">' +
                '<option value="all">All Matches</option>' +
                '<option value="linked">Linked Only</option>' +
                '<option value="unlinked">Unlinked Only</option>' +
            '</select>' +
            '<label style="margin-left:12px;display:flex;align-items:center;gap:4px;cursor:pointer" title="Only show matches where at least one meaningful word appears in both names">' +
                '<input type="checkbox" id="match-word-overlap" onchange="matchWordOverlapChanged()"' + (matchWordOverlap ? ' checked' : '') + '>' +
                'Word match' +
            '</label>' +
            '<label style="margin-left:4px;display:flex;align-items:center;gap:4px;cursor:pointer;' + (matchWordOverlap ? '' : 'opacity:0.4;pointer-events:none') + '" id="match-skip-common-label" title="Also ignore common generic business words like Solutions, Services, etc.">' +
                '<input type="checkbox" id="match-skip-common" onchange="matchSkipCommonChanged()"' + (matchSkipCommon ? ' checked' : '') + '>' +
                'Skip common' +
            '</label>' +
            '<button class="btn-rematch" onclick="reloadMatches()" style="margin-left:auto">Re-match</button>' +
            '<input type="text" class="match-filter" id="match-search" placeholder="Filter results by name..." oninput="filterMatchTable()">' +
        '</div>';

        // Stats
        html += '<div class="match-stats">' +
            '<span>Companies Office businesses: <strong>' + fmtNum(data.co_total) + '</strong></span>' +
            '<span>Google Maps businesses: <strong>' + fmtNum(data.gm_total) + '</strong></span>' +
            '<span>Matches found: <strong>' + fmtNum(data.match_count) + '</strong></span>' +
            '<span>Linked: <strong id="match-linked-count">' + fmtNum(data.linked_count || 0) + '</strong></span>' +
        '</div>';

        // Table
        html += '<table class="table match-table"><thead><tr>' +
            '<th class="match-cb-th"><input type="checkbox" class="match-cb-input" id="match-select-all" onclick="toggleMatchSelectAll()"></th>' +
            '<th>Companies Office Name</th>' +
            '<th>Google Maps Name</th>' +
            '<th>Industry</th>' +
            '<th>Similarity</th>' +
            '<th>Distance</th>' +
            '<th>Google Maps Phone</th>' +
            '<th class="match-act-th">Action</th>' +
        '</tr></thead><tbody id="match-tbody">';

        var visibleMatches = getFilteredMatches(data.matches);
        if (visibleMatches.length === 0) {
            html += '<tr><td colspan="8" style="text-align:center;padding:40px;color:var(--text-secondary)">' +
                'No matches found. Try lowering the similarity threshold or increasing the distance.</td></tr>';
        } else {
            visibleMatches.forEach(function(item) {
                html += renderMatchRow(item.match, item.idx);
            });
        }

        html += '</tbody></table>';
        body.innerHTML = html;

        // Restore link filter dropdown value
        document.getElementById('match-link-filter').value = matchLinkFilter;
        attachMatchTooltipListeners();
        attachMatchCheckboxListeners();
    }

    function getFilteredMatches(matches) {
        var term = '';
        var searchEl = document.getElementById('match-search');
        if (searchEl) term = (searchEl.value || '').toLowerCase();

        var result = [];
        matches.forEach(function(m, i) {
            // Link filter
            if (matchLinkFilter === 'linked' && !m.linked) return;
            if (matchLinkFilter === 'unlinked' && m.linked) return;
            // Word overlap filter — require at least one shared word between names
            if (matchWordOverlap && !hasWordOverlap(m.co_name, m.gm_name)) return;
            // Text filter
            if (term && m.co_name.toLowerCase().indexOf(term) === -1 &&
                m.gm_name.toLowerCase().indexOf(term) === -1) return;
            result.push({ match: m, idx: i });
        });
        return result;
    }

    var commonBusinessWords = [
        'solutions', 'services', 'consulting', 'consultants', 'management',
        'enterprises', 'industries', 'international', 'global', 'digital',
        'technology', 'technologies', 'systems', 'associates', 'partners',
        'professionals', 'specialists', 'experts', 'advisors', 'agency',
        'construction', 'engineering', 'design', 'trading', 'logistics',
        'transport', 'marketing', 'media', 'builders', 'contractors',
        'supplies', 'products', 'equipment', 'retail', 'wholesale',
        'distribution', 'resources', 'capital', 'finance', 'financial',
        'property', 'properties', 'developments', 'investments',
        'health', 'healthcare', 'medical', 'dental', 'legal',
        'accounting', 'education', 'training', 'hospitality', 'catering',
        'food', 'cafe', 'restaurant', 'cleaning', 'maintenance',
        'electrical', 'plumbing', 'building', 'landscaping', 'auto',
        'automotive', 'motor', 'security', 'insurance', 'network',
        'creative', 'studio', 'workshop', 'centre', 'center'
    ];

    function hasWordOverlap(nameA, nameB) {
        // Normalize: lowercase, strip common suffixes and punctuation, split into words
        var stopWords = ['limited', 'ltd', 'inc', 'co', 'the', 'and', 'of', 'nz', 'new', 'zealand', 'pty', 'llc', 'corporation', 'corp', 'trust', 'group'];
        var skipList = matchSkipCommon ? stopWords.concat(commonBusinessWords) : stopWords;
        function toWords(s) {
            return s.toLowerCase().replace(/[^a-z0-9\s]/g, '').split(/\s+/).filter(function(w) {
                return w.length > 1 && skipList.indexOf(w) === -1;
            });
        }
        var wordsA = toWords(nameA);
        var wordsB = toWords(nameB);
        for (var i = 0; i < wordsA.length; i++) {
            if (wordsB.indexOf(wordsA[i]) !== -1) return true;
        }
        return false;
    }

    function rerenderMatchRows() {
        if (!matchData || !matchData.matches) return;
        var tbody = document.getElementById('match-tbody');
        var visible = getFilteredMatches(matchData.matches);
        if (visible.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:20px;color:var(--text-secondary)">No matches for current filters.</td></tr>';
        } else {
            var html = '';
            visible.forEach(function(item) { html += renderMatchRow(item.match, item.idx); });
            tbody.innerHTML = html;
        }
        updateMatchBulkBar();
        // Update select-all checkbox state
        var selectAll = document.getElementById('match-select-all');
        if (selectAll) selectAll.checked = false;
    }

    function renderMatchRow(m, idx) {
        var simClass = m.similarity >= 85 ? 'sim-high' : (m.similarity >= 70 ? 'sim-medium' : 'sim-low');
        var distText = m.distance_m < 1000
            ? Math.round(m.distance_m) + 'm'
            : (m.distance_m / 1000).toFixed(1) + 'km';
        var rowClass = m.linked ? ' match-row-linked' : '';
        var checked = matchSelectedSet.has(idx) ? ' checked' : '';
        var actionBtn = m.linked
            ? '<button class="btn-unlink-sm" onclick="unlinkMatch(' + idx + ')">Unlink</button>'
            : '<button class="btn-link-sm" onclick="linkMatch(' + idx + ')">Link</button>';

        var nameSim = m.name_similarity != null ? m.name_similarity : m.similarity;
        var addrSim = m.addr_similarity != null ? m.addr_similarity : 0;
        var addrSpec = m.addr_specificity != null ? m.addr_specificity : 1;
        var simTitle = 'Name: ' + nameSim.toFixed(1) + '%';
        if (addrSim > 0) {
            simTitle += ' | Address: ' + addrSim.toFixed(1) + '%';
            if (addrSpec < 1) simTitle += ' (vague)';
        }
        simTitle += ' — hover for full breakdown';
        var simBreakdown = '<span class="sim-badge ' + simClass + '" title="' + simTitle + '">' + m.similarity.toFixed(1) + '%</span>';
        var subParts = [];
        subParts.push('<span style="font-size:10px;color:#888" title="Name similarity">N:' + nameSim.toFixed(0) + '%</span>');
        if (addrSim > 0) {
            var addrLabel = 'A:' + addrSim.toFixed(0) + '%';
            if (addrSpec < 1) addrLabel += '<span style="color:#d97706" title="Vague address (no street number)">!</span>';
            subParts.push('<span style="font-size:10px;color:#888" title="Address similarity">' + addrLabel + '</span>');
        }
        if (m.name_initials_sim > 0) {
            subParts.push('<span style="font-size:10px;color:#888" title="Initials/abbreviation match">I:' + m.name_initials_sim.toFixed(0) + '%</span>');
        }
        if (m.density_penalty != null && m.density_penalty < 1) {
            subParts.push('<span style="font-size:10px;color:#e67e22" title="Address density: ' + m.addr_density + ' businesses at this street (penalty: ' + (m.density_penalty * 100).toFixed(0) + '%)">D:' + m.addr_density + '</span>');
        }
        simBreakdown += '<br>' + subParts.join(' ');

        return '<tr data-match-idx="' + idx + '" class="' + rowClass + '">' +
            '<td class="match-cb-td"><input type="checkbox" class="match-cb-input" data-idx="' + idx + '"' + checked + '></td>' +
            '<td class="match-hover-co" data-hover="co"><strong>' + escapeHtml(m.co_name) + '</strong>' +
                '<br><span class="no-geocode" style="font-size:11px">' + escapeHtml(String(m.co_id)) + '</span></td>' +
            '<td class="match-hover-gm" data-hover="gm"><strong>' + escapeHtml(m.gm_name) + '</strong></td>' +
            '<td>' + (m.gm_industry ? '<span class="industry-badge">' + escapeHtml(formatType(m.gm_industry)) + '</span>' : '-') + '</td>' +
            '<td class="match-hover-sim" data-hover="sim">' + simBreakdown + '</td>' +
            '<td><span class="dist-display">' + distText + '</span></td>' +
            '<td>' + (m.gm_phone ? escapeHtml(m.gm_phone) : '-') + '</td>' +
            '<td class="match-act-td">' + actionBtn + '</td>' +
        '</tr>';
    }

    window.updateMatchSimLabel = function(val) {
        document.getElementById('match-sim-val').textContent = val + '%';
    };
    window.updateMatchDistLabel = function(val) {
        document.getElementById('match-dist-val').textContent = val + 'm';
    };
    window.updateMatchNwLabel = function(val) {
        document.getElementById('match-nw-val').textContent = val + '%';
    };

    window.reloadMatches = function() {
        clearMatchTooltip();
        matchSelectedSet.clear();
        lastMatchClickIdx = null;
        matchThreshold = parseInt(document.getElementById('match-sim-slider').value, 10);
        matchMaxDistance = parseInt(document.getElementById('match-dist-slider').value, 10);
        matchNameWeight = parseInt(document.getElementById('match-nw-slider').value, 10);
        matchData = null;
        openMatchModal();
    };

    window.filterMatchTable = function() {
        rerenderMatchRows();
    };

    window.matchWordOverlapChanged = function() {
        matchWordOverlap = document.getElementById('match-word-overlap').checked;
        var subLabel = document.getElementById('match-skip-common-label');
        if (subLabel) {
            subLabel.style.opacity = matchWordOverlap ? '' : '0.4';
            subLabel.style.pointerEvents = matchWordOverlap ? '' : 'none';
        }
        rerenderMatchRows();
    };

    window.matchSkipCommonChanged = function() {
        matchSkipCommon = document.getElementById('match-skip-common').checked;
        rerenderMatchRows();
    };

    window.matchLinkFilterChanged = function() {
        matchLinkFilter = document.getElementById('match-link-filter').value;
        rerenderMatchRows();
    };

    // ---- Single link/unlink ----

    window.linkMatch = function(idx) {
        var m = matchData.matches[idx];
        if (!m) return;
        fetch(baseUrl + 'api/businesses/link', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ pairs: [{ co_id: m.co_id, gm_id: m.gm_id }] })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Link failed');
            m.linked = true;
            linkedAllData = null; gmAllData = null; // invalidate caches
            updateLinkedCount(1);
            rerenderMatchRows();
            Notify.success('Linked ' + m.co_name + ' ↔ ' + m.gm_name);
        })
        .catch(function(err) { Notify.error(err.message); });
    };

    window.unlinkMatch = function(idx) {
        var m = matchData.matches[idx];
        if (!m) return;
        fetch(baseUrl + 'api/businesses/unlink', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ pairs: [{ co_id: m.co_id, gm_id: m.gm_id }] })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Unlink failed');
            m.linked = false;
            linkedAllData = null; gmAllData = null; // invalidate caches
            updateLinkedCount(-1);
            rerenderMatchRows();
            Notify.success('Unlinked ' + m.co_name + ' ↔ ' + m.gm_name);
        })
        .catch(function(err) { Notify.error(err.message); });
    };

    function updateLinkedCount(delta) {
        var el = document.getElementById('match-linked-count');
        if (!el) return;
        var current = parseInt(el.textContent.replace(/,/g, ''), 10) || 0;
        el.textContent = fmtNum(current + delta);
    }

    // ---- Bulk link/unlink ----

    window.bulkLinkMatches = function() {
        if (!matchData || matchSelectedSet.size === 0) return;
        var pairs = [];
        matchSelectedSet.forEach(function(idx) {
            var m = matchData.matches[idx];
            if (m && !m.linked) pairs.push({ co_id: m.co_id, gm_id: m.gm_id });
        });
        if (pairs.length === 0) { Notify.warning('No unlinked matches selected'); return; }

        fetch(baseUrl + 'api/businesses/link', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ pairs: pairs })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Bulk link failed');
            var count = 0;
            matchSelectedSet.forEach(function(idx) {
                var m = matchData.matches[idx];
                if (m && !m.linked) { m.linked = true; count++; }
            });
            matchSelectedSet.clear();
            linkedAllData = null; gmAllData = null;
            updateLinkedCount(count);
            rerenderMatchRows();
            Notify.success('Linked ' + data.linked + ' match' + (data.linked !== 1 ? 'es' : ''));
        })
        .catch(function(err) { Notify.error(err.message); });
    };

    window.bulkUnlinkMatches = function() {
        if (!matchData || matchSelectedSet.size === 0) return;
        var pairs = [];
        matchSelectedSet.forEach(function(idx) {
            var m = matchData.matches[idx];
            if (m && m.linked) pairs.push({ co_id: m.co_id, gm_id: m.gm_id });
        });
        if (pairs.length === 0) { Notify.warning('No linked matches selected'); return; }

        fetch(baseUrl + 'api/businesses/unlink', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ pairs: pairs })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) throw new Error(data.error || 'Bulk unlink failed');
            var count = 0;
            matchSelectedSet.forEach(function(idx) {
                var m = matchData.matches[idx];
                if (m && m.linked) { m.linked = false; count++; }
            });
            matchSelectedSet.clear();
            linkedAllData = null; gmAllData = null;
            updateLinkedCount(-count);
            rerenderMatchRows();
            Notify.success('Unlinked ' + data.unlinked + ' match' + (data.unlinked !== 1 ? 'es' : ''));
        })
        .catch(function(err) { Notify.error(err.message); });
    };

    // ---- Checkbox selection ----

    function updateMatchBulkBar() {
        var bar = document.getElementById('match-bulk-bar');
        if (!bar) return;
        if (matchSelectedSet.size === 0) {
            bar.style.display = 'none';
        } else {
            bar.style.display = '';
            document.getElementById('match-bulk-count').textContent =
                matchSelectedSet.size + ' selected';
        }
    }

    window.toggleMatchSelectAll = function() {
        var selectAll = document.getElementById('match-select-all');
        var checked = selectAll && selectAll.checked;
        var visible = getFilteredMatches(matchData.matches);

        if (checked) {
            visible.forEach(function(item) { matchSelectedSet.add(item.idx); });
        } else {
            visible.forEach(function(item) { matchSelectedSet.delete(item.idx); });
        }

        // Update individual checkboxes
        var cbs = document.querySelectorAll('#match-tbody .match-cb-input');
        cbs.forEach(function(cb) {
            var idx = parseInt(cb.dataset.idx, 10);
            cb.checked = matchSelectedSet.has(idx);
        });
        updateMatchBulkBar();
    };

    function attachMatchCheckboxListeners() {
        if (matchCheckboxListenerAttached) return;
        matchCheckboxListenerAttached = true;

        document.getElementById('match-body').addEventListener('click', function(e) {
            var cb = e.target.closest('#match-tbody .match-cb-input');
            if (!cb) return;
            var idx = parseInt(cb.dataset.idx, 10);
            if (isNaN(idx)) return;

            if (e.shiftKey && lastMatchClickIdx !== null) {
                // Shift-click: select range
                var start = Math.min(lastMatchClickIdx, idx);
                var end = Math.max(lastMatchClickIdx, idx);
                var targetState = cb.checked;

                // Get visible indices to only select visible rows in the range
                var visible = getFilteredMatches(matchData.matches);
                var visibleIdxs = visible.map(function(item) { return item.idx; });

                for (var i = start; i <= end; i++) {
                    if (visibleIdxs.indexOf(i) !== -1) {
                        if (targetState) matchSelectedSet.add(i);
                        else matchSelectedSet.delete(i);
                    }
                }

                // Update all checkbox visuals
                var cbs = document.querySelectorAll('#match-tbody .match-cb-input');
                cbs.forEach(function(box) {
                    var boxIdx = parseInt(box.dataset.idx, 10);
                    box.checked = matchSelectedSet.has(boxIdx);
                });
            } else {
                // Normal click
                if (cb.checked) matchSelectedSet.add(idx);
                else matchSelectedSet.delete(idx);
            }

            lastMatchClickIdx = idx;
            updateMatchBulkBar();
        });
    }

    // ============ MATCH HOVER TOOLTIPS ============

    var matchTooltipTimer = null;
    var matchTooltipMap = null;
    var matchTooltipSingleEl = document.getElementById('match-tooltip-single');
    var matchTooltipCompareEl = document.getElementById('match-tooltip-compare');

    function clearMatchTooltip() {
        if (matchTooltipTimer) { clearTimeout(matchTooltipTimer); matchTooltipTimer = null; }
        if (matchTooltipMap) { matchTooltipMap.remove(); matchTooltipMap = null; }
        matchTooltipSingleEl.style.display = 'none';
        matchTooltipCompareEl.style.display = 'none';
    }

    function positionMatchTooltip(cell, tooltipEl, tooltipW, tooltipH) {
        var rect = cell.getBoundingClientRect();
        var top = rect.top - tooltipH - 8;
        if (top < 10) top = rect.bottom + 8;
        if (top + tooltipH > window.innerHeight - 10) top = window.innerHeight - tooltipH - 10;
        var left = rect.left;
        if (left + tooltipW > window.innerWidth - 10) left = window.innerWidth - tooltipW - 10;
        if (left < 10) left = 10;
        tooltipEl.style.top = top + 'px';
        tooltipEl.style.left = left + 'px';
    }

    function showMatchSingleTooltip(cell, m, type) {
        clearMatchTooltip();
        matchTooltipTimer = setTimeout(function() {
            var lat = type === 'co' ? m.co_lat : m.gm_lat;
            var lng = type === 'co' ? m.co_lng : m.gm_lng;
            if (!lat || !lng) return;

            var html = '';
            if (type === 'co') {
                html += '<div class="mtt-name">' + escapeHtml(m.co_name) + '</div>';
                html += '<div class="mtt-row"><span class="mtt-label">NZBN</span><span class="mtt-value">' + escapeHtml(String(m.co_id)) + '</span></div>';
                if (m.co_address) html += '<div class="mtt-row"><span class="mtt-label">Address</span><span class="mtt-value">' + escapeHtml(m.co_address) + '</span></div>';
                if (normalizeExternalUrl(m.co_website)) html += '<div class="mtt-row"><span class="mtt-label">Website</span><span class="mtt-value">' + escapeHtml(m.co_website) + '</span></div>';
                if (m.co_classification) html += '<div class="mtt-row"><span class="mtt-label">Industry</span><span class="mtt-value">' + escapeHtml(m.co_classification) + '</span></div>';
                if (m.co_directors) html += '<div class="mtt-row"><span class="mtt-label">Directors</span><span class="mtt-value">' + escapeHtml(m.co_directors) + '</span></div>';
            } else {
                html += '<div class="mtt-name">' + escapeHtml(m.gm_name) + '</div>';
                if (m.gm_address) html += '<div class="mtt-row"><span class="mtt-label">Address</span><span class="mtt-value">' + escapeHtml(m.gm_address) + '</span></div>';
                if (normalizeExternalUrl(m.gm_website)) html += '<div class="mtt-row"><span class="mtt-label">Website</span><span class="mtt-value">' + escapeHtml(m.gm_website) + '</span></div>';
                if (m.gm_industry) html += '<div class="mtt-row"><span class="mtt-label">Industry</span><span class="mtt-value">' + escapeHtml(formatType(m.gm_industry)) + '</span></div>';
                if (m.gm_phone) html += '<div class="mtt-row"><span class="mtt-label">Phone</span><span class="mtt-value">' + escapeHtml(m.gm_phone) + '</span></div>';
                if (m.gm_rating) html += '<div class="mtt-row"><span class="mtt-label">Rating</span><span class="mtt-value">' + renderStars(m.gm_rating) + ' (' + m.gm_rating.toFixed(1) + ')</span></div>';
            }

            document.getElementById('match-tooltip-single-details').innerHTML = html;
            positionMatchTooltip(cell, matchTooltipSingleEl, 300, 340);
            matchTooltipSingleEl.style.display = 'block';

            setTimeout(function() {
                matchTooltipMap = L.map('match-tooltip-single-map', {
                    zoomControl: false, attributionControl: false,
                    dragging: false, scrollWheelZoom: false, doubleClickZoom: false,
                    boxZoom: false, keyboard: false, touchZoom: false
                }).setView([lat, lng], 16);
                L.tileLayer(tileUrl, { maxZoom: 19 }).addTo(matchTooltipMap);
                L.marker([lat, lng]).addTo(matchTooltipMap);
            }, 10);
        }, 200);
    }

    function showMatchCompareTooltip(cell, m) {
        clearMatchTooltip();
        matchTooltipTimer = setTimeout(function() {
            if (!m.co_lat || !m.co_lng || !m.gm_lat || !m.gm_lng) return;

            var fields = [
                { label: 'Name',      co: m.co_name,           gm: m.gm_name },
                { label: 'Address',   co: m.co_address,        gm: m.gm_address },
                { label: 'Website',   co: m.co_website,        gm: m.gm_website },
                { label: 'Industry',  co: m.co_classification, gm: m.gm_industry ? formatType(m.gm_industry) : '' },
                { label: 'Phone',     co: null,                gm: m.gm_phone },
                { label: 'Rating',    co: null,                gm: m.gm_rating ? m.gm_rating.toFixed(1) + '/5' : '' },
                { label: 'Directors', co: m.co_directors,      gm: null }
            ];

            var html = '<table class="mtt-compare-table">';
            html += '<thead><tr>' +
                '<th class="mtt-field-label">Field</th>' +
                '<th style="color:#3b82f6">Companies Office</th>' +
                '<th style="color:#ef4444">Google Maps</th>' +
                '<th class="mtt-field-sim">Match</th>' +
            '</tr></thead><tbody>';

            fields.forEach(function(f) {
                var coVal = f.co || '';
                var gmVal = f.gm || '';
                if (!coVal && !gmVal) return; // skip empty rows
                var sim = '';
                if (coVal && gmVal) {
                    var pct = textSimilarity(coVal, gmVal);
                    var simCls = pct >= 85 ? 'sim-high' : (pct >= 70 ? 'sim-medium' : 'sim-low');
                    sim = '<span class="sim-badge ' + simCls + '">' + Math.round(pct) + '%</span>';
                }
                html += '<tr>' +
                    '<td class="mtt-field-label">' + escapeHtml(f.label) + '</td>' +
                    '<td>' + escapeHtml(coVal) + '</td>' +
                    '<td>' + escapeHtml(gmVal) + '</td>' +
                    '<td class="mtt-field-sim">' + sim + '</td>' +
                '</tr>';
            });

            html += '</tbody></table>';

            // Score breakdown section
            html += '<div class="mtt-score-breakdown">';
            html += '<div class="mtt-sb-title">Score Breakdown</div>';

            // Name similarity group
            var nameChar = m.name_char_sim != null ? m.name_char_sim : 0;
            var nameToken = m.name_token_sim != null ? m.name_token_sim : 0;
            var nameInitials = m.name_initials_sim != null ? m.name_initials_sim : 0;
            var nameBest = m.name_similarity != null ? m.name_similarity : m.similarity;
            html += '<div class="mtt-sb-group"><div class="mtt-sb-group-label">Name Similarity</div>';
            html += '<div class="mtt-sb-row"><span class="mtt-sb-label">Character</span><span class="mtt-sb-val' + (nameChar >= nameToken && nameChar >= nameInitials ? ' mtt-sb-best' : '') + '">' + nameChar.toFixed(1) + '%</span></div>';
            html += '<div class="mtt-sb-row"><span class="mtt-sb-label">Token (Jaccard)</span><span class="mtt-sb-val' + (nameToken >= nameChar && nameToken >= nameInitials ? ' mtt-sb-best' : '') + '">' + nameToken.toFixed(1) + '%</span></div>';
            html += '<div class="mtt-sb-row"><span class="mtt-sb-label">Initials/Abbrev</span><span class="mtt-sb-val' + (nameInitials >= nameChar && nameInitials >= nameToken ? ' mtt-sb-best' : '') + '">' + nameInitials.toFixed(1) + '%</span></div>';
            html += '<div class="mtt-sb-row"><span class="mtt-sb-label"><strong>Best (used)</strong></span><span class="mtt-sb-val mtt-sb-best"><strong>' + nameBest.toFixed(1) + '%</strong></span></div>';
            html += '</div>';

            // Address similarity group
            var addrChar = m.addr_char_sim != null ? m.addr_char_sim : 0;
            var addrToken = m.addr_token_sim != null ? m.addr_token_sim : 0;
            var addrBest = m.addr_similarity != null ? m.addr_similarity : 0;
            var addrSpec = m.addr_specificity != null ? m.addr_specificity : 1;
            if (addrBest > 0 || addrChar > 0 || addrToken > 0) {
                html += '<div class="mtt-sb-group"><div class="mtt-sb-group-label">Address Similarity</div>';
                html += '<div class="mtt-sb-row"><span class="mtt-sb-label">Character</span><span class="mtt-sb-val' + (addrChar >= addrToken ? ' mtt-sb-best' : '') + '">' + addrChar.toFixed(1) + '%</span></div>';
                html += '<div class="mtt-sb-row"><span class="mtt-sb-label">Token (Jaccard)</span><span class="mtt-sb-val' + (addrToken >= addrChar ? ' mtt-sb-best' : '') + '">' + addrToken.toFixed(1) + '%</span></div>';
                html += '<div class="mtt-sb-row"><span class="mtt-sb-label"><strong>Best (used)</strong></span><span class="mtt-sb-val mtt-sb-best"><strong>' + addrBest.toFixed(1) + '%</strong></span></div>';
                html += '<div class="mtt-sb-row"><span class="mtt-sb-label">Specificity</span><span class="mtt-sb-val' + (addrSpec < 1 ? '' : ' mtt-sb-best') + '">' + (addrSpec * 100).toFixed(0) + '%' + (addrSpec < 1 ? ' (vague)' : '') + '</span></div>';
                html += '</div>';
            }

            // Distance
            var distText = m.distance_m < 1000 ? Math.round(m.distance_m) + 'm' : (m.distance_m / 1000).toFixed(1) + 'km';
            html += '<div class="mtt-sb-row"><span class="mtt-sb-label">Distance</span><span class="mtt-sb-val">' + distText + '</span></div>';

            // Final formula
            html += '<div class="mtt-sb-divider"></div>';
            var nw = matchNameWeight || 70;
            var aw = 100 - nw;
            if (addrBest > 0) {
                html += '<div class="mtt-sb-formula"><span>' + nw + '% name + ' + aw + '% addr &times; ' + (addrSpec < 1 ? addrSpec.toFixed(1) : '1') + ' spec</span><span class="mtt-sb-val">' + m.similarity.toFixed(1) + '%</span></div>';
            } else {
                html += '<div class="mtt-sb-formula"><span>100% name (no address data)</span><span class="mtt-sb-val">' + m.similarity.toFixed(1) + '%</span></div>';
            }
            html += '</div>';

            document.getElementById('match-tooltip-compare-body').innerHTML = html;
            positionMatchTooltip(cell, matchTooltipCompareEl, 600, 540);
            matchTooltipCompareEl.style.display = 'block';

            setTimeout(function() {
                matchTooltipMap = L.map('match-tooltip-compare-map', {
                    zoomControl: false, attributionControl: false,
                    dragging: false, scrollWheelZoom: false, doubleClickZoom: false,
                    boxZoom: false, keyboard: false, touchZoom: false
                });
                L.tileLayer(tileUrl, { maxZoom: 19 }).addTo(matchTooltipMap);

                var coIcon = L.divIcon({
                    className: '',
                    html: '<div style="width:12px;height:12px;border-radius:50%;background:#3b82f6;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,0.3)"></div>',
                    iconSize: [16, 16], iconAnchor: [8, 8]
                });
                var gmIcon = L.divIcon({
                    className: '',
                    html: '<div style="width:12px;height:12px;border-radius:50%;background:#ef4444;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,0.3)"></div>',
                    iconSize: [16, 16], iconAnchor: [8, 8]
                });
                L.marker([m.co_lat, m.co_lng], { icon: coIcon }).addTo(matchTooltipMap)
                    .bindTooltip('Companies Office', { permanent: true, direction: 'top', className: '', offset: [0, -8] });
                L.marker([m.gm_lat, m.gm_lng], { icon: gmIcon }).addTo(matchTooltipMap)
                    .bindTooltip('Google Maps', { permanent: true, direction: 'top', className: '', offset: [0, -8] });

                var bounds = L.latLngBounds(
                    [m.co_lat, m.co_lng],
                    [m.gm_lat, m.gm_lng]
                );
                matchTooltipMap.fitBounds(bounds, { padding: [30, 30], maxZoom: 17 });
            }, 10);
        }, 200);
    }

    // JS port of PHP similar_text() — longest common substring recursion
    function textSimilarity(a, b) {
        if (!a || !b) return 0;
        a = a.toLowerCase().trim();
        b = b.toLowerCase().trim();
        if (a === b) return 100;
        if (a.length === 0 || b.length === 0) return 0;
        var sum = textSimCount(a, b);
        return (sum * 2 / (a.length + b.length)) * 100;
    }

    function textSimCount(a, b) {
        if (!a || !b || a.length === 0 || b.length === 0) return 0;
        var longest = 0, longestI = 0, longestJ = 0;
        for (var i = 0; i < a.length; i++) {
            for (var j = 0; j < b.length; j++) {
                var len = 0;
                while (i + len < a.length && j + len < b.length && a[i + len] === b[j + len]) len++;
                if (len > longest) { longest = len; longestI = i; longestJ = j; }
            }
        }
        if (longest === 0) return 0;
        var sum = longest;
        if (longestI > 0 && longestJ > 0)
            sum += textSimCount(a.substring(0, longestI), b.substring(0, longestJ));
        if (longestI + longest < a.length && longestJ + longest < b.length)
            sum += textSimCount(a.substring(longestI + longest), b.substring(longestJ + longest));
        return sum;
    }

    // Event delegation for match hover tooltips
    var matchTbodyListenerAttached = false;
    function attachMatchTooltipListeners() {
        if (matchTbodyListenerAttached) return;
        matchTbodyListenerAttached = true;

        var currentHoverCell = null;
        document.getElementById('match-body').addEventListener('mouseover', function(e) {
            var td = e.target.closest('[data-hover]');
            if (!td) return;
            // Don't re-trigger if already hovering this same cell
            if (td === currentHoverCell) return;
            currentHoverCell = td;

            var tr = td.closest('tr[data-match-idx]');
            if (!tr || !matchData || !matchData.matches) return;
            var idx = parseInt(tr.dataset.matchIdx, 10);
            var m = matchData.matches[idx];
            if (!m) return;

            var hoverType = td.dataset.hover;
            if (hoverType === 'co') showMatchSingleTooltip(td, m, 'co');
            else if (hoverType === 'gm') showMatchSingleTooltip(td, m, 'gm');
            else if (hoverType === 'sim') showMatchCompareTooltip(td, m);
        });

        document.getElementById('match-body').addEventListener('mouseout', function(e) {
            var td = e.target.closest('[data-hover]');
            if (!td) return;
            // Don't clear if moving to a child element within the same cell
            var related = e.relatedTarget;
            if (related && td.contains(related)) return;
            currentHoverCell = null;
            clearMatchTooltip();
        });
    }

    // ---- Helpers ----
    function escapeHtml(text) {
        if (!text) return '';
        var m = { '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;' };
        return String(text).replace(/[&<>"']/g, function(c) { return m[c]; });
    }
    function escapeAttr(text) {
        return escapeHtml(text).replace(/\\/g, '\\\\');
    }

    // NO auto-load — user must select a map first
});
</script>
