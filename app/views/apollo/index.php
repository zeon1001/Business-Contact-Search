<div class="card">
    <h1 class="card-header">Apollo.io Integration</h1>
    <p class="card-subtitle">Manage Apollo.io API connection and contact data synchronization</p>
</div>

<div class="grid grid-2">
    <div class="card">
        <h3 style="font-size: 18px; margin-bottom: 8px;">Connected Contacts</h3>
        <p style="font-size: 32px; font-weight: 700; color: var(--primary-color); margin-bottom: 8px;">--</p>
        <p style="font-size: 13px; color: var(--text-secondary);">From Apollo.io sync</p>
    </div>

    <div class="card">
        <h3 style="font-size: 18px; margin-bottom: 8px;">Last Sync</h3>
        <p style="font-size: 32px; font-weight: 700; color: var(--text-secondary); margin-bottom: 8px;">--</p>
        <p style="font-size: 13px; color: var(--text-secondary);">Never synced</p>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h3 class="card-header">API Configuration</h3>
        <p class="card-subtitle">Configure your Apollo.io API credentials</p>

        <div class="form-group">
            <label for="apollo-apikey">API Key</label>
            <input type="password" id="apollo-apikey" placeholder="Your Apollo.io API Key" value="">
            <small style="color: var(--text-secondary); display: block; margin-top: 4px;">
                <a href="https://app.apollo.io/settings/integrations/api" target="_blank" style="color: var(--primary-color); text-decoration: none;">Get your API key from Apollo.io</a>
            </small>
        </div>

        <div class="form-group">
            <label for="apollo-webhook">Webhook URL (optional)</label>
            <input type="url" id="apollo-webhook" placeholder="https://your-domain.com/webhooks/apollo">
        </div>

        <button class="btn btn-primary btn-block" onclick="testApolloConnection()">Test Connection</button>
        <button class="btn btn-secondary btn-block" onclick="saveApolloConfiguration()" style="margin-top: 8px;">Save Configuration</button>
    </div>

    <div class="card">
        <h3 class="card-header">API Limits</h3>
        <p class="card-subtitle">Current usage and rate limits</p>

        <div style="margin-bottom: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <span style="font-weight: 500;">API Requests (this month)</span>
                <span style="font-weight: 600;">-- / 10,000</span>
            </div>
            <div style="height: 8px; background: var(--light-bg); border-radius: 4px; overflow: hidden;">
                <div style="height: 100%; width: 0%; background: var(--primary-color);"></div>
            </div>
        </div>

        <div style="background: var(--light-bg); padding: 12px; border-radius: 8px; font-size: 13px;">
            <strong>Status:</strong> <span style="color: var(--text-secondary);">Ready to use</span>
        </div>
    </div>
</div>

<div class="card">
    <h3 class="card-header">Sync Operations</h3>

    <div style="display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap;">
        <button class="btn btn-primary" onclick="syncAllBusinesses()">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width: 16px; height: 16px;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Sync All Businesses
        </button>
        <button class="btn btn-secondary" onclick="viewSyncHistory()">Sync History</button>
        <button class="btn btn-secondary" onclick="exportContacts()">Export Contacts</button>
    </div>

    <h4 style="font-weight: 600; margin-bottom: 12px;">Sync Settings</h4>

    <div class="grid grid-2">
        <div class="form-group">
            <label for="sync-frequency">Auto-Sync Frequency</label>
            <select id="sync-frequency">
                <option value="never">Never (manual only)</option>
                <option value="daily">Daily</option>
                <option value="weekly">Weekly</option>
                <option value="monthly">Monthly</option>
            </select>
        </div>

        <div class="form-group">
            <label for="sync-time">Sync Time</label>
            <input type="time" id="sync-time" value="02:00">
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" id="sync-emails" checked>
                Sync Email Addresses
            </label>
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" id="sync-phones" checked>
                Sync Phone Numbers
            </label>
        </div>
    </div>

    <button class="btn btn-primary" onclick="saveApolloSyncSettings()">Save Settings</button>
</div>

<div class="card">
    <h3 class="card-header">Contact Records</h3>
    <p class="card-subtitle">View and manage contacts synced from Apollo.io</p>

    <div style="margin-bottom: 16px;">
        <input type="text" placeholder="Search contacts..." style="width: 100%;">
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Job Title</th>
                <th>Company</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Last Updated</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-secondary);">
                    No contacts synced yet. Configure Apollo.io API and run a sync to see contacts here.
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function testApolloConnection() {
    const apiKey = document.getElementById('apollo-apikey').value;

    if (!apiKey) {
        Notify.error('Please enter an API key before testing', 'Missing API Key');
        return;
    }

    Notify.info('Testing Apollo.io API connection...', 'Connection Test', 3000);
    // TODO: Implement actual API connection test
}

function saveApolloConfiguration() {
    const apiKey = document.getElementById('apollo-apikey').value;
    const webhook = document.getElementById('apollo-webhook').value;

    if (!apiKey) {
        Notify.error('API Key is required', 'Missing Information');
        return;
    }

    Notify.success('Apollo.io configuration saved successfully', 'Settings Updated', 3000);
    // TODO: Implement actual configuration save API call
}

function syncAllBusinesses() {
    Notify.info('Starting Apollo.io sync for all businesses...', 'Sync Started', 3000);
    // TODO: Implement actual sync API call
}

function viewSyncHistory() {
    Notify.info('Sync history viewer coming soon', 'Feature Preview', 0);
    // TODO: Implement sync history viewer
}

function exportContacts() {
    Notify.info('Contact export functionality coming soon', 'Feature Preview', 0);
    // TODO: Implement contact export functionality
}

function saveApolloSyncSettings() {
    const settings = {
        frequency: document.getElementById('sync-frequency').value,
        sync_time: document.getElementById('sync-time').value,
        sync_emails: document.getElementById('sync-emails').checked,
        sync_phones: document.getElementById('sync-phones').checked
    };

    Notify.success('Apollo.io sync settings saved successfully', 'Settings Updated', 3000);
    // TODO: Implement actual settings save API call
}
</script>
