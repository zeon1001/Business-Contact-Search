<div class="card">
    <h1 class="card-header">Upload KML File</h1>
    <p class="card-subtitle">Upload a KML (Keyhole Markup Language) file to define geographic areas and identify businesses within them.</p>
</div>

<div class="grid grid-2">
    <div class="card">
        <h3 class="card-header">Upload KML</h3>

        <form id="kml-upload-form" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="kml-name">Project Name</label>
                <input type="text" id="kml-name" name="project_name" required placeholder="e.g., Downtown District Expansion">
            </div>

            <div class="form-group">
                <label for="kml-file">Select KML File</label>
                <div class="upload-area" id="upload-area">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <div class="upload-text">Drag & drop your KML file here</div>
                    <div class="upload-subtext">or click to browse (Max 10MB)</div>
                    <input type="file" id="kml-file" name="kml_file" accept=".kml" style="display: none;" required>
                </div>
            </div>

            <div class="form-group">
                <label for="kml-description">Description (optional)</label>
                <textarea id="kml-description" name="description" placeholder="Add notes about this KML file..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Upload & Process</button>
        </form>
    </div>

    <div class="card">
        <h3 class="card-header">Upload Instructions</h3>
        <div style="font-size: 14px; line-height: 1.8;">
            <h4 style="font-weight: 600; margin: 16px 0 8px;">What is KML?</h4>
            <p>KML (Keyhole Markup Language) is an XML format for representing geographic data. It's commonly used in Google Earth and other mapping applications.</p>

            <h4 style="font-weight: 600; margin: 16px 0 8px;">How to prepare your KML file:</h4>
            <ol style="margin-left: 20px; color: var(--text-secondary);">
                <li>Create polygons in Google Earth or your preferred GIS tool</li>
                <li>Export the map as a KML file (.kml extension)</li>
                <li>Ensure coordinates are in WGS84 (standard)</li>
                <li>File size should not exceed 10MB</li>
            </ol>

            <h4 style="font-weight: 600; margin: 16px 0 8px;">What happens next:</h4>
            <ol style="margin-left: 20px; color: var(--text-secondary);">
                <li>Your KML file will be parsed and boundaries extracted</li>
                <li>All businesses with geocoded addresses within the boundaries will be identified</li>
                <li>Processing queues will be created for data enrichment</li>
                <li>You'll receive a summary report with results</li>
            </ol>

            <div style="background-color: var(--light-bg); padding: 12px; border-radius: 8px; margin-top: 16px; border-left: 4px solid var(--primary-color);">
                <strong>💡 Tip:</strong> You can upload multiple KML files for different regions or projects.
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const uploadArea = document.getElementById('upload-area');
    const fileInput = document.getElementById('kml-file');
    const form = document.getElementById('kml-upload-form');

    // Click to browse
    uploadArea.addEventListener('click', function() {
        fileInput.click();
    });

    // Drag and drop
    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        uploadArea.style.borderColor = 'var(--primary-color)';
        uploadArea.style.backgroundColor = 'rgba(99, 102, 241, 0.05)';
    });

    uploadArea.addEventListener('dragleave', function() {
        uploadArea.style.borderColor = 'var(--border-color)';
        uploadArea.style.backgroundColor = 'var(--light-bg)';
    });

    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        uploadArea.style.borderColor = 'var(--border-color)';
        uploadArea.style.backgroundColor = 'var(--light-bg)';

        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            updateFileName();
        }
    });

    fileInput.addEventListener('change', updateFileName);

    function updateFileName() {
        if (fileInput.files.length > 0) {
            const fileName = fileInput.files[0].name;
            uploadArea.innerHTML = `
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="color: var(--success-color);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="upload-text">${fileName}</div>
                <div class="upload-subtext">Ready to upload</div>
            `;
        }
    }

    // Form submission with Notify
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const projectName = document.getElementById('kml-name').value;
        const file = fileInput.files[0];
        const description = document.getElementById('kml-description').value;

        if (!file) {
            Notify.error('Please select a KML file to upload', 'No File Selected');
            return;
        }

        if (file.size > 10 * 1024 * 1024) {
            Notify.error('File size exceeds 10MB limit', 'File Too Large');
            return;
        }

        // Note: Form submission endpoint not yet implemented
        Notify.info('KML file upload functionality coming soon', 'Feature Preview', 0);
    });
});
</script>
