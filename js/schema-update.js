(function () {
    const $ = id => document.getElementById(id);
    const button = $('schema-update-button'), dialog = $('schema-update-dialog');
    if (!button || !dialog) return;
    let running = false;
    const element = (tag, text) => { const node = document.createElement(tag); node.textContent = text; return node; };

    async function checkSchema() {
        if (running) return;
        running = true;
        const status = $('schema-update-status'), results = $('schema-update-results');
        button.disabled = true;
        $('schema-update-retry').hidden = true;
        $('schema-update-close').disabled = $('schema-update-done').disabled = true;
        results.replaceChildren();
        status.className = '';
        const spinner = element('span', '');
        spinner.className = 'schema-update-spinner'; spinner.setAttribute('aria-hidden', 'true');
        status.replaceChildren(spinner, document.createTextNode(' Checking schema and adding missing items…'));
        results.setAttribute('aria-busy', 'true');
        if (!dialog.open) dialog.showModal();
        try {
            const response = await fetch(button.dataset.endpoint, {
                method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const data = await response.json();
            const changes = data.changes || [], errors = data.errors || [];
            if (changes.length) {
                results.append(element('h3', 'Added to the database'));
                const list = element('ul', '');
                for (const change of changes) list.append(element('li', change.table + ' — ' + change.item));
                results.append(list);
            }
            if (errors.length) {
                results.append(element('h3', 'Could not complete'));
                const list = element('ul', '');
                for (const error of errors) list.append(element('li', error.table + ': ' + error.items.join(', ') + ' — ' + error.error));
                results.append(list);
            }
            if (!response.ok || !data.success) {
                status.textContent = data.error || 'Some schema updates could not be completed. Completed additions have been saved; you can run the check again.';
                status.className = 'schema-update-error';
            } else {
                status.textContent = changes.length
                    ? 'Schema updated. Added ' + changes.length + ' missing items across ' + data.checked_tables + ' checked tables.'
                    : 'Schema is up to date. Checked ' + data.checked_tables + ' tables; nothing was missing.';
                status.className = 'schema-update-success';
            }
        } catch (error) {
            status.textContent = 'The schema check could not finish. ' + error.message + ' You can retry; completed additions are preserved.';
            status.className = 'schema-update-error';
        } finally {
            running = false; button.disabled = false;
            $('schema-update-retry').hidden = false;
            $('schema-update-close').disabled = $('schema-update-done').disabled = false;
            results.removeAttribute('aria-busy');
            $('schema-update-done').focus();
        }
    }

    button.addEventListener('click', checkSchema);
    $('schema-update-retry').addEventListener('click', checkSchema);
    $('schema-update-close').addEventListener('click', () => { if (!running) dialog.close(); });
    $('schema-update-done').addEventListener('click', () => { if (!running) dialog.close(); });
    dialog.addEventListener('cancel', event => { if (running) event.preventDefault(); });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog || running) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
    });
})();
