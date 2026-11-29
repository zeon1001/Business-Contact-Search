<div class="card">
    <h1 class="card-header">Dashboard</h1>
    <p class="card-subtitle">Welcome to Business Contact Search</p>
</div>

<div class="grid grid-3">
    <div class="card">
        <h3 style="font-size: 18px; margin-bottom: 8px;">Total Businesses</h3>
        <p style="font-size: 32px; font-weight: 700; color: var(--primary-color); margin-bottom: 8px;">--</p>
        <p style="font-size: 13px; color: var(--text-secondary);">Across all map regions</p>
    </div>

    <div class="card">
        <h3 style="font-size: 18px; margin-bottom: 8px;">Enriched Contacts</h3>
        <p style="font-size: 32px; font-weight: 700; color: var(--success-color); margin-bottom: 8px;">--</p>
        <p style="font-size: 13px; color: var(--text-secondary);">With full data</p>
    </div>

    <div class="card">
        <h3 style="font-size: 18px; margin-bottom: 8px;">Processing Queue</h3>
        <p style="font-size: 32px; font-weight: 700; color: var(--warning-color); margin-bottom: 8px;">--</p>
        <p style="font-size: 13px; color: var(--text-secondary);">Jobs pending</p>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h3 class="card-header">Quick Start</h3>
        <div style="display: flex; flex-direction: column; gap: 12px;">
            <p>Get started by uploading a map file with business locations:</p>
            <a href="<?php echo $base_url; ?>maps/upload" class="btn btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v3a2 2 0 002 2h12a2 2 0 002-2v-3M12 16V3m-5 5 5-5 5 5" />
                </svg>
                Upload Map
            </a>
        </div>
    </div>

    <div class="card">
        <h3 class="card-header">Recent Activity</h3>
        <div style="display: flex; flex-direction: column; gap: 12px; font-size: 14px;">
            <p style="color: var(--text-secondary);">No recent activity yet.</p>
            <p style="color: var(--text-secondary); margin-top: 12px;">Start by uploading a map to begin processing business data.</p>
        </div>
    </div>
</div>

<div class="card">
    <h3 class="card-header">Features Overview</h3>
    <div class="grid grid-2" style="margin-top: 16px;">
        <div>
            <h4 style="font-weight: 600; margin-bottom: 8px; display: flex; align-items: center; gap: 8px;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 20px; height: 20px; color: var(--primary-color);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v3a2 2 0 002 2h12a2 2 0 002-2v-3M12 16V3m-5 5 5-5 5 5" />
                </svg>
                Map Upload
            </h4>
            <p style="font-size: 13px; color: var(--text-secondary);">Upload map files to define geographic boundaries and identify businesses within them.</p>
        </div>
        <div>
            <h4 style="font-weight: 600; margin-bottom: 8px; display: flex; align-items: center; gap: 8px;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 20px; height: 20px; color: var(--success-color);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 0l6-4m0 0l6 4m0 0v11.618a1 1 0 01-1.447.894L15 17m0 0l-6 4m6-4v2.5" />
                </svg>
                Interactive Map
            </h4>
            <p style="font-size: 13px; color: var(--text-secondary);">Visualize businesses on an OpenStreetMap with map boundaries overlaid.</p>
        </div>
        <div>
            <h4 style="font-weight: 600; margin-bottom: 8px; display: flex; align-items: center; gap: 8px;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 20px; height: 20px; color: var(--warning-color);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
                Data Enrichment
            </h4>
            <p style="font-size: 13px; color: var(--text-secondary);">Automatically enrich business data with website descriptions via LLM and fetch logos.</p>
        </div>
        <div>
            <h4 style="font-weight: 600; margin-bottom: 8px; display: flex; align-items: center; gap: 8px;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 20px; height: 20px; color: var(--primary-color);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.658 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                </svg>
                Apollo.io Integration
            </h4>
            <p style="font-size: 13px; color: var(--text-secondary);">Connect with Apollo.io to gather senior management contact details and emails.</p>
        </div>
    </div>
</div>
