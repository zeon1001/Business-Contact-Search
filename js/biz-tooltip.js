/**
 * Shared business hover tooltip with OSM map.
 *
 * Usage:
 *   1. Include css/biz-tooltip.css and js/biz-tooltip.js on the page
 *   2. Call BizTooltip.init(baseUrl, tileUrl) once on DOMContentLoaded
 *   3. Add data-biz-nzbn="..." or data-biz-gm="..." to any element that should show the tooltip on hover
 *   4. Attach via delegation: BizTooltip.bindContainer(containerEl)
 *      or manually: element.addEventListener('mouseenter', function() { BizTooltip.show(nzbn, this); })
 */
var BizTooltip = (function() {
    var el, mapDiv, bodyDiv;
    var leafletMap = null;
    var showTimer = null;
    var currentKey = null;
    var cache = {};
    var baseUrl = '';
    var tileUrl = '';

    function escapeHtml(text) {
        if (!text && text !== 0) return '';
        var map = {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'};
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    function createEl() {
        el = document.createElement('div');
        el.className = 'biz-tt-overlay';
        el.innerHTML = '<div class="biz-tt-map" id="biz-tt-map"></div><div class="biz-tt-body" id="biz-tt-body"></div>';
        document.body.appendChild(el);
        mapDiv = el.querySelector('#biz-tt-map');
        bodyDiv = el.querySelector('#biz-tt-body');
    }

    function position(anchor) {
        var rect = anchor.getBoundingClientRect();
        var tipW = 320, tipH = el.offsetHeight || 360;

        var left = rect.left;
        var top = rect.top - tipH - 8;
        if (top < 8) top = rect.bottom + 8;
        if (left + tipW > window.innerWidth - 8) left = window.innerWidth - tipW - 8;
        if (left < 8) left = 8;

        el.style.left = left + 'px';
        el.style.top = top + 'px';
    }

    function destroyMap() {
        if (leafletMap) { leafletMap.remove(); leafletMap = null; }
    }

    function renderMap(geocode) {
        destroyMap();
        if (!geocode) {
            mapDiv.innerHTML = '<div class="biz-tt-no-geo">No location data</div>';
            return;
        }
        mapDiv.innerHTML = '';
        var parts = geocode.split(',');
        var lat = parseFloat(parts[0]), lng = parseFloat(parts[1]);
        if (isNaN(lat) || isNaN(lng)) {
            mapDiv.innerHTML = '<div class="biz-tt-no-geo">Invalid coordinates</div>';
            return;
        }

        leafletMap = L.map(mapDiv, {
            zoomControl: false, attributionControl: false,
            dragging: false, scrollWheelZoom: false,
            doubleClickZoom: false, boxZoom: false,
            keyboard: false, touchZoom: false
        }).setView([lat, lng], 16);
        L.tileLayer(tileUrl, { maxZoom: 19 }).addTo(leafletMap);
        L.marker([lat, lng]).addTo(leafletMap);
    }

    function renderBody(biz) {
        var html = '<div class="biz-tt-header">';
        if (biz.has_logo) {
            var logoUrl;
            if (biz.gm_id) {
                logoUrl = baseUrl + 'api/businesses/logo?id=' + encodeURIComponent(biz.gm_id) + '&type=Google%20Maps';
            } else {
                logoUrl = baseUrl + 'api/businesses/logo?nzbn=' + encodeURIComponent(biz.nzbn) + '&type=Companies%20Office';
            }
            html += '<img class="biz-tt-logo" src="' + logoUrl + '" alt="">';
        } else {
            html += '<div class="biz-tt-logo-placeholder">' + escapeHtml((biz.name || '?').charAt(0).toUpperCase()) + '</div>';
        }
        html += '<div class="biz-tt-name">' + escapeHtml(biz.name) + '</div></div>';

        html += '<div class="biz-tt-rows">';
        if (biz.address) {
            var addr = biz.address;
            if (biz.postcode) addr += ' ' + biz.postcode;
            html += '<div class="biz-tt-row">' +
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>' +
                '<span class="biz-tt-row-value">' + escapeHtml(addr) + '</span></div>';
        }
        if (biz.classification) {
            html += '<div class="biz-tt-row">' +
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>' +
                '<span class="biz-tt-row-value">' + escapeHtml(biz.classification) + '</span></div>';
        }
        if (biz.website) {
            html += '<div class="biz-tt-row">' +
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>' +
                '<span class="biz-tt-row-value">' + escapeHtml(biz.website) + '</span></div>';
        }
        if (biz.phone) {
            html += '<div class="biz-tt-row">' +
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>' +
                '<span class="biz-tt-row-value">' + escapeHtml(biz.phone) + '</span></div>';
        }
        if (biz.directors) {
            html += '<div class="biz-tt-row">' +
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>' +
                '<span class="biz-tt-row-value">' + escapeHtml(biz.directors) + '</span></div>';
        }
        if (biz.rating) {
            html += '<div class="biz-tt-row">' +
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>' +
                '<span class="biz-tt-row-value">' + escapeHtml(biz.rating) + '</span></div>';
        }
        html += '</div>';

        if (biz.summary) {
            html += '<div class="biz-tt-summary">' + escapeHtml(biz.summary) + '</div>';
        }

        bodyDiv.innerHTML = html;
    }

    return {
        init: function(bu, tu) {
            baseUrl = bu;
            tileUrl = tu;
            createEl();
        },

        /**
         * Show tooltip for a business.
         * @param {string} id - NZBN or Google Maps entity ID
         * @param {Element} anchor - element to position tooltip near
         * @param {string} [type] - 'gm' for Google Maps, otherwise Companies Office
         */
        show: function(id, anchor, type) {
            if (!id || !el) return;
            clearTimeout(showTimer);
            var cacheKey = (type === 'gm' ? 'gm:' : 'co:') + id;

            showTimer = setTimeout(function() {
                currentKey = cacheKey;

                if (cache[cacheKey]) {
                    var biz = cache[cacheKey];
                    if (!biz) return; // null = no data
                    renderBody(biz);
                    el.style.display = 'block';
                    position(anchor);
                    renderMap(biz.geocode);
                    return;
                }

                // Show loading state immediately
                bodyDiv.innerHTML = '<div style="padding:8px;color:var(--text-secondary);font-size:12px">Loading...</div>';
                mapDiv.innerHTML = '<div class="biz-tt-no-geo"><span class="stat-loading"></span></div>';
                el.style.display = 'block';
                position(anchor);

                var url = type === 'gm'
                    ? baseUrl + 'api/businesses/tooltip?gm_id=' + encodeURIComponent(id)
                    : baseUrl + 'api/businesses/tooltip?nzbn=' + encodeURIComponent(id);

                fetch(url)
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (!data.success || !data.business) {
                            cache[cacheKey] = null;
                            el.style.display = 'none';
                            return;
                        }
                        cache[cacheKey] = data.business;
                        if (currentKey !== cacheKey) return; // user moved away
                        renderBody(data.business);
                        position(anchor);
                        renderMap(data.business.geocode);
                    })
                    .catch(function() {
                        cache[cacheKey] = null;
                        el.style.display = 'none';
                    });
            }, 400);
        },

        hide: function() {
            clearTimeout(showTimer);
            currentKey = null;
            if (el) el.style.display = 'none';
            destroyMap();
        },

        /**
         * Bind hover events via delegation on a container.
         * Looks for elements with [data-biz-nzbn] or [data-biz-gm] inside the container.
         */
        bindContainer: function(container) {
            if (!container) return;
            container.addEventListener('mouseover', function(e) {
                var target = e.target.closest('[data-biz-nzbn]') || e.target.closest('[data-biz-gm]');
                if (target) {
                    if (target.dataset.bizGm) {
                        BizTooltip.show(target.dataset.bizGm, target, 'gm');
                    } else {
                        BizTooltip.show(target.dataset.bizNzbn, target);
                    }
                }
            });
            container.addEventListener('mouseout', function(e) {
                var target = e.target.closest('[data-biz-nzbn]') || e.target.closest('[data-biz-gm]');
                if (target) {
                    BizTooltip.hide();
                }
            });
        }
    };
})();
