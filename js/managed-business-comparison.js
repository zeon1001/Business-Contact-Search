(function () {
    const names = {companies_office: 'Companies Office', google_maps: 'Google Maps', openstreetmap: 'OpenStreetMap'};
    const jsonFields = ['additional_industries', 'opening_hours', 'business_images'];
    let nextId = 0;
    const node = (tag, text, className) => {
        const n = document.createElement(tag);
        if (text !== undefined) n.textContent = text;
        if (className) n.className = className;
        return n;
    };
    function blank(value) { return value === null || value === undefined || value === '' || (typeof value === 'object' && Object.keys(value).length === 0); }
    function canonical(value) {
        if (Array.isArray(value)) return value.map(canonical);
        if (value && typeof value === 'object') return Object.fromEntries(Object.keys(value).sort().map(k => [k, canonical(value[k])]));
        return typeof value === 'string' ? value.trim() : value;
    }
    function equal(a, b) { return blank(a) && blank(b) || JSON.stringify(canonical(a)) === JSON.stringify(canonical(b)); }
    function values(candidate, labels) {
        const result = {};
        for (const [field, value] of Object.entries(candidate.fields || {})) {
            if (field === 'website_url' && /^(?:https?:\/\/)?no\s+website\/?$/i.test(String(value).trim())) continue;
            if (!labels[field] || ['notes', 'latitude', 'longitude', 'logo_path'].includes(field) || blank(value)) continue;
            if (jsonFields.includes(field)) {
                try { const parsed = typeof value === 'string' ? JSON.parse(value) : value; if (parsed && typeof parsed === 'object') result[field] = parsed; } catch (error) {}
            } else if (typeof value === 'string' || typeof value === 'number') result[field] = String(value).trim();
        }
        const lat = candidate.fields?.latitude, lon = candidate.fields?.longitude;
        if (!blank(lat) && !blank(lon) && Number.isFinite(Number(lat)) && Number.isFinite(Number(lon)) && Math.abs(Number(lat)) <= 90 && Math.abs(Number(lon)) <= 180) result.geocode = {latitude: Number(lat), longitude: Number(lon)};
        if (candidate.has_enriched_logo) result.logo_path = {logo: true, token: candidate.token, hash: candidate.logo_hash || null};
        if (candidate.has_enriched_favicon) result.favicon_path = {logo:true,token:candidate.token};
        return result;
    }
    function image(url, alt) {
        const img = node('img'); img.src = url; img.alt = alt; img.className = 'mb-comparison-logo'; img.referrerPolicy = 'no-referrer';
        img.addEventListener('error', () => img.replaceWith(node('span', 'Image unavailable', 'mb-muted'))); return img;
    }
    function mount(container, options) {
        const id = 'mb-comparison-' + (++nextId);
        const labels = {...options.labels, logo_path: 'Company logo', favicon_path:'Downloaded favicon', favicon_url:'Favicon URL', business_images:'Business images', geocode: 'Map coordinates', additional_industries: 'Additional industries', opening_hours: 'Opening hours'};
        let managed = {...options.managed}, rows = [], controls = [], busy = false, choices = {}, automatic = new Set(), destroyed = false;
        const cleared = new Set((managed.field_state || []).filter(state => state.origin === 'manual' && state.refresh_policy === 'manual_only' && blank(managed[state.field_name])).map(state => state.field_name));
        const groups = [...new Set(options.matches.map(c => c.source_type))].map(type => ({type, matches: options.matches.filter(c => c.source_type === type)}));
        const active = Object.fromEntries(groups.map(group => [group.type, group.matches[0]]));
        container.classList.add('mb-comparison');
        const notice = node('p', '', 'mb-comparison-notice'); notice.setAttribute('role', 'status'); notice.setAttribute('aria-live', 'polite');
        const hint = node('p', 'Managed values stay on the left. Choose a directory value on the right to use it. Scroll sideways to compare sources on smaller screens.', 'mb-comparison-hint');
        const viewport = node('div', undefined, 'mb-comparison-viewport'); viewport.tabIndex = 0; viewport.setAttribute('role', 'region'); viewport.setAttribute('aria-label', 'Managed business and directory comparison');
        container.replaceChildren(notice, hint, viewport);
        function sourceName(type) { return names[type] || type; }
        function resize() {
            if (destroyed) return;
            const width = Math.min(container.clientWidth || window.innerWidth || 1000, viewport.clientWidth || Infinity);
            const left = width < 600 ? Math.max(110, Math.min(176, Math.floor(width * .43))) : Math.min(300, Math.max(220, Math.floor(width / (groups.length + 1))));
            const source = width < 600 ? Math.max(110, width - left - 2) : Math.max(240, Math.floor((width - left) / Math.max(1, groups.length)));
            container.style.setProperty('--mb-managed-width', left + 'px'); container.style.setProperty('--mb-directory-width', source + 'px');
            container.style.setProperty('--mb-comparison-width', (left + source * groups.length) + 'px');
        }
        function different(candidate, field, value) {
            if (options.mode === 'rescan') return Boolean(candidate.differences?.[field]);
            if (['logo_path','favicon_path'].includes(field)) return managed[field]?.token !== candidate.token;
            return !equal(managed[field], value);
        }
        function selections() {
            const selected = {};
            for (const row of rows) {
                const choice = row.sources.find(source => source.candidate.token === choices[row.field]);
                if (choice && (options.mode === 'add' || different(choice.candidate, row.field, choice.value))) selected[row.field] = choice.candidate.token;
            }
            return selected;
        }
        function unresolved() { return rows.filter(row => !cleared.has(row.field) && blank(managed[row.field]) && row.sources.length > 1 && !row.sources.some(source => source.candidate.token === choices[row.field])); }
        function update() {
            const pending = unresolved();
            for (const control of controls) {
                control.input.checked = choices[control.field] === control.token;
                control.cell.classList.toggle('is-selected', control.input.checked);
                control.input.disabled = busy;
                control.cell.setAttribute('aria-disabled', String(busy));
            }
            for (const row of rows) {
                const needsChoice = pending.includes(row);
                row.element.classList.toggle('needs-choice', needsChoice);
                row.prompt.hidden = !needsChoice;
                for (const badge of row.autoBadges) badge.hidden = !automatic.has(row.field) || choices[row.field] !== badge.dataset.token;
            }
            notice.classList.toggle('has-conflicts', pending.length > 0);
            notice.textContent = pending.length ? 'Choose a directory for ' + pending.map(row => labels[row.field] || row.field).join(', ') + '. Multiple directories provide these blank fields. Choose one for each before continuing.' : 'Blank fields with one available directory are preselected. Existing managed values are kept unless you select a replacement.';
            options.onChange?.({selections: selections(), unresolved: pending.map(row => row.field), automatic: [...automatic]});
        }
        function showValue(field, value, candidate) {
            if (blank(value)) return node('span', candidate ? 'Not available' : 'Not provided', 'mb-muted');
            if (field === 'logo_path') {
                const url = candidate ? options.logoEndpoint + '?candidate=' + encodeURIComponent(candidate.token) : options.managedLogoUrl?.();
                return url ? image(url, candidate ? sourceName(candidate.source_type) + ' logo' : 'Managed business logo') : node('span', 'Selected logo', 'mb-muted');
            }
            if (field === 'favicon_path') {
                const url = candidate ? options.logoEndpoint+'?kind=favicon&candidate='+encodeURIComponent(candidate.token) : value.token ? options.logoEndpoint+'?kind=favicon&candidate='+encodeURIComponent(value.token) : value.url || (value.path ? options.logoEndpoint+'?kind=favicon&business_id='+encodeURIComponent(options.managed.id) : null);
                return url ? image(url,'Business favicon') : node('span','Selected favicon');
            }
            if (field === 'business_images') {
                const list = node('div', undefined, 'mb-comparison-images');
                if (!Array.isArray(value)) return list;
                value.forEach((entry, index) => {
                    try {
                        let previewUrl = null;
                        if (entry.path) {
                            if (candidate) previewUrl = options.logoEndpoint + '?kind=image&candidate=' + encodeURIComponent(candidate.token) + '&index=' + index;
                            else if (options.managed.id) previewUrl = options.logoEndpoint + '?kind=image&business_id=' + encodeURIComponent(options.managed.id) + '&index=' + index;
                            else {
                                // In the add form, selected media still belongs to a lookup candidate.
                                for (const match of options.matches) {
                                    let images = match.fields?.business_images;
                                    try { if (typeof images === 'string') images = JSON.parse(images); } catch (error) { continue; }
                                    const found = Array.isArray(images) ? images.findIndex(img => img.path === entry.path && img.source_url === entry.source_url) : -1;
                                    if (found >= 0) { previewUrl = options.logoEndpoint + '?kind=image&candidate=' + encodeURIComponent(match.token) + '&index=' + found; break; }
                                }
                            }
                        }
                        if (!previewUrl) { list.append(node('span', 'Saved image unavailable', 'mb-muted')); return; }
                        const figure = node('figure'), preview = image(previewUrl, entry.alt || 'Business image ' + (index + 1));
                        preview.className = 'mb-comparison-photo'; preview.loading = 'lazy';
                        figure.append(preview);
                        list.append(figure);
                    } catch (error) {}
                });
                return list;
            }
            if (field === 'geocode') return node('div', 'Latitude: ' + value.latitude + '\nLongitude: ' + value.longitude, 'mb-comparison-value');
            if (typeof value === 'object') {
                const text = Array.isArray(value) ? value.map(entry => typeof entry === 'object' ? JSON.stringify(entry) : entry).join('\n') : Object.entries(value).map(([key, entry]) => key + ': ' + (typeof entry === 'object' ? JSON.stringify(entry) : entry)).join('\n');
                return node('div', text, 'mb-comparison-value');
            }
            return node('div', String(value), 'mb-comparison-value');
        }
        function radio(cell, field, token, text) {
            const label = node('label', undefined, 'mb-comparison-choice'), input = node('input');
            input.type = 'radio'; input.name = id + '-' + field; input.value = token;
            input.setAttribute('aria-label', text + ' for ' + (labels[field] || field));
            function select() { if (busy || destroyed) return; choices[field] = token; automatic.delete(field); update(); }
            input.addEventListener('change', () => { if (input.checked) select(); });
            cell.classList.add('mb-comparison-selectable');
            cell.addEventListener('click', event => {
                // Let native radio/label activation and other controls handle their own clicks.
                if (busy || destroyed || event.target.closest?.('input,label,a,button,select,textarea')) return;
                select(); input.focus();
            });
            label.append(input, node('span', text)); cell.append(label); controls.push({input, cell, field, token});
        }
        function render(resetField) {
            if (resetField) { if (blank(managed[resetField])) cleared.add(resetField); else cleared.delete(resetField); }
            const oldChoices = choices; choices = {}; controls = []; rows = [];
            const snapshots = groups.map(group => ({group, candidate: active[group.type], values: values(active[group.type], labels)}));
            const fields = ['name','legal_name','unit_suite','street_address','address_line_2','suburb','city','region','postcode','country_code','phone','email','website_url','description','industry_name','industry_code','additional_industries','opening_hours','geocode','logo_path','favicon_path','business_images'].filter(field => !blank(managed[field]) || snapshots.some(source => !blank(source.values[field])));
            const table = node('table', undefined, 'mb-comparison-table');
            const columns = node('colgroup'); columns.append(node('col', undefined, 'mb-comparison-managed-col')); groups.forEach(() => columns.append(node('col', undefined, 'mb-comparison-source-col'))); table.append(columns);
            const head = node('thead'), header = node('tr'), managedHead = node('th'); managedHead.scope = 'col'; managedHead.className = 'mb-comparison-managed'; managedHead.append(node('strong', options.mode === 'add' ? 'Managed business (your entries)' : 'Managed business'), node('span', 'Keep a value here or choose a source →', 'mb-comparison-subtitle')); header.append(managedHead);
            for (const {group, candidate} of snapshots) {
                const cell = node('th'); cell.scope = 'col';
                const title = node('div', undefined, 'mb-comparison-source-title');
                if (options.icons?.[group.type]) { const icon = node('img'); icon.src = options.icons[group.type]; icon.alt = ''; icon.className = 'mb-source-icon'; title.append(icon); }
                else title.append(node('span', sourceName(group.type).slice(0, 2).toUpperCase(), 'mb-source-icon mb-source-icon-fallback'));
                title.append(node('span', sourceName(group.type))); cell.append(title);
                if (group.matches.length > 1) {
                    const picker = node('select'); picker.setAttribute('aria-label', 'Choose a business from ' + sourceName(group.type));
                    for (const match of group.matches) { const option = node('option', (match.fields.name || match.source_record_id) + (match.fields.street_address ? ' — ' + match.fields.street_address : '')); option.value = match.token; option.selected = match.token === candidate.token; picker.append(option); }
                    picker.value = candidate.token;
                    picker.addEventListener('change', () => { if (busy) return; active[group.type] = group.matches.find(match => match.token === picker.value); render(); }); cell.append(picker);
                } else cell.append(node('span', candidate.fields.name || candidate.source_record_id, 'mb-comparison-subtitle'));
                cell.append(node('span', [candidate.fields.street_address, candidate.fields.city].filter(Boolean).join(', '), 'mb-comparison-address'));
                if (candidate.linked_match) cell.append(node('span', 'Linked source', 'mb-comparison-badge is-same'));
                header.append(cell);
            }
            head.append(header); table.append(head); const body = node('tbody');
            for (const field of fields) {
                const sources = snapshots.filter(source => !blank(source.values[field])).map(source => ({candidate: source.candidate, value: source.values[field]}));
                const existingChoice = resetField === field ? undefined : oldChoices[field];
                if (cleared.has(field) && !existingChoice) { choices[field] = ''; automatic.delete(field); }
                else if (existingChoice === '' && (!blank(managed[field]) || sources.length <= 1) || sources.some(source => source.candidate.token === existingChoice)) choices[field] = existingChoice;
                else if (!blank(managed[field])) { choices[field] = ''; automatic.delete(field); }
                else if (sources.length === 1) { choices[field] = sources[0].candidate.token; automatic.add(field); }
                else if (sources.length === 0) choices[field] = '';
                const row = node('tr'), saved = node('th'); saved.scope = 'row'; saved.className = 'mb-comparison-managed';
                saved.append(node('strong', labels[field] || field, 'mb-comparison-field'), showValue(field, managed[field]));
                if (cleared.has(field) || !blank(managed[field]) || sources.length <= 1) radio(saved, field, '', blank(managed[field]) ? 'Leave blank' : 'Keep managed value');
                const prompt = node('p', 'Choose one of ' + sources.length + ' directories', 'mb-comparison-required'); saved.append(prompt); row.append(saved);
                const autoBadges = [];
                for (const source of snapshots) {
                    const cell = node('td'), value = source.values[field];
                    if (!blank(value)) {
                        const isDifferent = different(source.candidate, field, value), isEmpty = blank(managed[field]);
                        cell.className = isEmpty ? 'is-available' : isDifferent ? 'is-different' : 'is-same';
                        cell.append(node('span', isEmpty ? 'Available' : isDifferent ? 'Different value' : 'Same value', 'mb-comparison-badge ' + (isEmpty ? 'is-available' : isDifferent ? 'is-different' : 'is-same')));
                        cell.append(showValue(field, value, source.candidate)); radio(cell, field, source.candidate.token, 'Use ' + sourceName(source.candidate.source_type));
                        const badge = node('span', 'Auto-selected', 'mb-comparison-auto'); badge.dataset.token = source.candidate.token; autoBadges.push(badge); cell.append(badge);
                    } else cell.append(node('span', 'Not available', 'mb-muted'));
                    row.append(cell);
                }
                rows.push({field, sources, element: row, prompt, autoBadges}); body.append(row);
            }
            table.append(body); viewport.replaceChildren(table); resize(); update();
        }
        render();
        const observer = window.ResizeObserver ? new ResizeObserver(resize) : null; observer?.observe(container);
        return {
            getSelections: selections,
            getCandidates: () => Object.fromEntries(Object.values(active).map(candidate => [candidate.token, candidate])),
            getUnresolved: () => unresolved().map(row => row.field),
            validate() { update(); const pending = unresolved(); if (pending.length) { pending[0].element.scrollIntoView?.({block: 'nearest', inline: 'nearest'}); controls.find(control => control.field === pending[0].field && control.token)?.input.focus(); } return !pending.length; },
            updateManaged(value, field) { managed = {...value}; render(field); },
            setBusy(value) { busy = value; container.querySelectorAll('select').forEach(select => select.disabled = value); update(); },
            destroy() { destroyed = true; observer?.disconnect(); }
        };
    }
    window.ManagedBusinessComparison = {mount, values, blank};
})();
