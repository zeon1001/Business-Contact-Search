/* Persistent, shared page errors for unavailable data and services. */
(function () {
    window.StatValue = {
        set(element, text, unavailable) {
            if (!element) return;
            element.textContent = text;
            element.classList.toggle('stat-unavailable', Boolean(unavailable));
        }
    };
    const errors = new Map();
    const failedMaps = new Set();
    window.PageErrors = {
        show(key, message, retry) {
            this.clear(key);
            const region = document.getElementById('page-errors');
            if (!region) return;
            const alert = document.createElement('div');
            alert.className = 'alert alert-danger page-error';
            alert.setAttribute('role', 'alert');
            const text = document.createElement('span');
            text.textContent = message;
            alert.appendChild(text);
            if (retry) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-secondary btn-sm';
                button.textContent = 'Retry';
                button.addEventListener('click', async function () {
                    button.disabled = true;
                    try { await retry(); } finally { button.disabled = false; }
                });
                alert.appendChild(button);
            }
            errors.set(key, alert);
            region.appendChild(alert);
        },
        clear(key) {
            const alert = errors.get(key);
            if (alert) alert.remove();
            errors.delete(key);
        }
    };

    window.MapStats = {
        async load(baseUrl, ids) {
            const key = 'osm-statistics';
            try {
                const response = await fetch(baseUrl + 'api/maps/osm-street-stats?ids=' + ids.join(','));
                const data = await response.json();
                if (!response.ok || !data.success || !data.stats) throw new Error('Statistics request failed');
                ids.forEach(function (id) {
                    const stats = data.stats[id];
                    if (!stats || stats.error || !['count', 'total_km', 'poi_count'].every(function (field) {
                        return typeof stats[field] === 'number' && Number.isFinite(stats[field]);
                    })) {
                        data.stats[id] = {error: 'Statistics unavailable'};
                        failedMaps.add(id);
                    } else {
                        failedMaps.delete(id);
                    }
                });
                if (failedMaps.size) this.showError(key);
                else window.PageErrors.clear(key);
                return data;
            } catch (error) {
                ids.forEach(id => failedMaps.add(id));
                this.showError(key);
                throw error;
            }
        },
        showError(key) {
            window.PageErrors.show(key,
                'Road and OpenStreetMap statistics could not be loaded. The OpenStreetMap database may be unavailable or the request failed. Check Configuration and retry.',
                function () { window.location.reload(); });
        }
    };
}());
