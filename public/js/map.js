/**
 * Business Contact Search - Map JavaScript
 * Uses Leaflet.js for interactive mapping
 */

// Map configuration
const MapConfig = {
    defaultLat: 40.7128,
    defaultLng: -74.0060,
    defaultZoom: 12,
    tileProvider: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'
};

// Initialize map when document is ready
document.addEventListener('DOMContentLoaded', function() {
    initializeMap();
});

function initializeMap() {
    try {
        // Check if Leaflet is loaded
        if (typeof L === 'undefined') {
            console.error('Leaflet.js is not loaded');
            return;
        }

        // Initialize map
        const map = L.map('map').setView(
            [MapConfig.defaultLat, MapConfig.defaultLng],
            MapConfig.defaultZoom
        );

        // Add tile layer
        L.tileLayer(MapConfig.tileProvider, {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);

        // Add example marker
        const exampleMarker = L.circleMarker(
            [MapConfig.defaultLat, MapConfig.defaultLng],
            {
                radius: 8,
                fillColor: '#3b82f6',
                color: '#1e40af',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.8
            }
        ).addTo(map);

        exampleMarker.bindPopup('Sample Business Location<br><strong>Loading data...</strong>');

        // Store map instance globally for use in other functions
        window.businessMap = map;

    } catch (error) {
        console.error('Error initializing map:', error);
    }
}

// Function to add business markers to the map
function addBusinessMarker(lat, lng, businessName, enriched = false) {
    if (!window.businessMap) return;

    const color = enriched ? '#10b981' : '#3b82f6';
    const markerColor = enriched ? '#059669' : '#1e40af';

    const marker = L.circleMarker(
        [lat, lng],
        {
            radius: 8,
            fillColor: color,
            color: markerColor,
            weight: 2,
            opacity: 1,
            fillOpacity: 0.8
        }
    ).addTo(window.businessMap);

    marker.bindPopup(`
        <strong>${businessName}</strong><br>
        <small>${enriched ? 'Enriched' : 'Pending enrichment'}</small>
    `);

    return marker;
}

// Function to add KML polygon to the map
function addKMLLayer(kmlData) {
    if (!window.businessMap) return;

    // This is a placeholder - real implementation would parse KML
    console.log('Adding KML layer:', kmlData);
}

// Function to reset map view
function resetMapView() {
    if (!window.businessMap) return;

    window.businessMap.setView(
        [MapConfig.defaultLat, MapConfig.defaultLng],
        MapConfig.defaultZoom
    );
}

// Event handlers
document.addEventListener('DOMContentLoaded', function() {
    const resetButton = document.querySelector('button');
    if (resetButton && resetButton.textContent.includes('Reset View')) {
        resetButton.addEventListener('click', resetMapView);
    }
});
