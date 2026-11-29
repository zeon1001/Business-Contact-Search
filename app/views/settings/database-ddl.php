<div class="card">
    <h1 class="card-header">Database DDL</h1>
    <p>Opening this page exports the current database structure for AI tools and developers.</p>
    <p>Exports are saved in <code>database/schema-exports/</code>. Each SQL filename contains a UTC timestamp. <code>latest.json</code> identifies the latest completed export.</p>
    <p>Includes table columns, indexes, constraints, views, triggers, routines and events visible to the configured database account. Table rows are excluded.</p>
    <p id="ddl-status" role="status" aria-live="polite">Exporting database DDL...</p>
    <pre id="ddl-result" style="white-space:pre-wrap;overflow-wrap:anywhere" hidden></pre>
    <button type="button" class="btn btn-primary" id="ddl-export" disabled>Export again</button>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var status = document.getElementById('ddl-status');
    var result = document.getElementById('ddl-result');
    var button = document.getElementById('ddl-export');
    function exportSchema() {
        button.disabled = true;
        result.hidden = true;
        status.textContent = 'Exporting database DDL...';
        fetch(<?php echo json_encode($base_url . 'api/system/schema-export'); ?>, {method: 'POST', cache: 'no-store'})
            .then(function(response) {
                return response.json().then(function(data) {
                    if (!response.ok || !data.success) throw new Error(data.error || 'Export failed');
                    return data.export;
                });
            })
            .then(function(data) {
                status.textContent = 'Database DDL exported successfully.';
                result.textContent = 'File: ' + data.path + '\nCompleted (UTC): ' + data.completed_at + '\nSize: ' + data.bytes.toLocaleString() + ' bytes\nObjects: ' + JSON.stringify(data.objects);
                result.hidden = false;
            })
            .catch(function(error) { status.textContent = 'Export failed: ' + error.message; })
            .finally(function() { button.disabled = false; });
    }
    button.addEventListener('click', exportSchema);
    exportSchema();
});
</script>
