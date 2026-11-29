(function () {
    const element = (tag, text, className) => { const n = document.createElement(tag); if (text !== undefined) n.textContent = text; if (className) n.className = className; return n; };
    function button(text, fn, className = 'btn btn-secondary') { const n = element('button', text, className); n.type = 'button'; n.addEventListener('click', fn); return n; }
    function safeUrl(value) { try { const url = new URL(value); return ['http:', 'https:'].includes(url.protocol) ? url.href : null; } catch (error) { return null; } }
    function managedValues(business) {
        const result = {...business};
        for (const key of ['additional_industries', 'opening_hours','business_images']) { try { result[key] = typeof result[key] === 'string' ? JSON.parse(result[key]) : result[key]; } catch (error) { result[key] = null; } }
        result.geocode = business.latitude !== null && business.latitude !== undefined && business.longitude !== null && business.longitude !== undefined ? {latitude: Number(business.latitude), longitude: Number(business.longitude)} : null;
        result.logo_path = business.logo_path || business.logo_url ? {logo: true, path: business.logo_path, url: business.logo_url} : null;
        result.favicon_path = business.favicon_path || business.favicon_url ? {path:business.favicon_path,url:safeUrl(business.favicon_url)} : null;
        return result;
    }
    function mount(container, business, options) {
        let busy = false, scanning = false, sequence = 0, matrix = null, currentBusiness = business, destroyed = false;
        const heading = element('div', undefined, 'mb-notes-heading'), status = element('p', '', 'mb-muted'), results = element('div');
        const scanButton = button('Rescan directories', scan, 'btn btn-primary'); heading.append(element('h3', 'Directory updates'), scanButton);
        const help = element('p', 'Compare your managed business with each directory. Different values are highlighted. Existing managed values stay selected until you choose a replacement.', 'mb-muted');
        status.setAttribute('role', 'status'); status.setAttribute('aria-live', 'polite');
        const actions = element('div', undefined, 'mb-rescan-actions'), count = element('span', 'No values selected');
        const applyButton = button('Apply selected changes', apply, 'btn btn-primary'); applyButton.disabled = true;
        actions.hidden = true; actions.append(count, applyButton); container.replaceChildren(heading, help, status, actions, results);
        function updateSelection(state) {
            const total = Object.keys(state.selections).length;
            count.textContent = state.unresolved.length ? 'Choose a directory for ' + state.unresolved.length + ' blank field' + (state.unresolved.length === 1 ? '' : 's') : total + ' field' + (total === 1 ? '' : 's') + ' selected';
            applyButton.disabled = busy || scanning || state.unresolved.length > 0 || !total;
        }
        async function request(body) {
            const response = await fetch(options.endpoint, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, body: JSON.stringify(body)});
            const data = await response.json(); if (!response.ok || !data.success) throw new Error(data.error || 'Directory request failed.'); return data;
        }
        async function scan() {
            if (busy || scanning || destroyed) return;
            scanning = true; const seq = ++sequence; matrix?.destroy(); matrix = null;
            results.replaceChildren(); actions.hidden = true; applyButton.disabled = true;
            scanButton.disabled = true; scanButton.replaceChildren(element('span', '', 'mb-spinner'), document.createTextNode(' Rescanning directories…'));
            status.textContent = 'Checking linked records, matching businesses, and enriched details…';
            try {
                const data = await request({action: 'rescan', id: String(business.id)});
                if (seq !== sequence || !container.isConnected || destroyed) return;
                currentBusiness = data.business;
                if (!window.ManagedBusinessComparison) throw new Error('The comparison table could not load. Refresh the page and try again.');
                scanning = false;
                if (data.matches.length) {
                    actions.hidden = false;
                    matrix = window.ManagedBusinessComparison.mount(results, {mode: 'rescan', managed: managedValues(currentBusiness), matches: data.matches, labels: options.labels, icons: options.icons, logoEndpoint: options.logoEndpoint,
                        managedLogoUrl: () => currentBusiness.logo_path ? options.logoEndpoint + '?business_id=' + encodeURIComponent(currentBusiness.id) : safeUrl(currentBusiness.logo_url), onChange: updateSelection});
                }
                status.textContent = (data.matches.length ? 'Choose values in the comparison table, then apply your selection.' : 'No matching directory records were found.') + ((data.warnings || []).length ? ' ' + data.warnings.join(' ') : '');
            } catch (error) { if (seq === sequence && container.isConnected && !destroyed) status.textContent = error.message; }
            finally { scanning = false; scanButton.disabled = false; scanButton.textContent = 'Rescan directories'; }
        }
        async function apply() {
            if (busy || scanning || !matrix || !matrix.validate() || !Object.keys(matrix.getSelections()).length) return;
            busy = true; options.onBusy?.(true); scanButton.disabled = true; matrix.setBusy(true); applyButton.disabled = true;
            status.textContent = 'Applying selected directory values and recording change history…';
            let data;
            try {
                data = await request({action: 'apply_rescan', id: String(business.id), selections: matrix.getSelections()});
                await options.onApplied(data.changed_fields);
            } catch (error) { status.textContent = data ? 'Changes were saved, but the view could not refresh. Reopen the business to see them.' : error.message; }
            finally { busy = false; options.onBusy?.(false); scanButton.disabled = false; matrix?.setBusy(false); }
        }
        return {destroy() { destroyed = true; sequence++; matrix?.destroy(); }};
    }
    window.ManagedBusinessRescanUI = {mount};
})();
