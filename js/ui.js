/* Shared dialog presentation and accessible asynchronous confirmations. */
(() => {
    'use strict';
    const closeIcon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';
    const closeSelector = '.modal-close, .ce-modal-close, .mb-close, .schema-update-close';

    function decorate(root) {
        const buttons = [...root.querySelectorAll(closeSelector)];
        if (root.matches?.(closeSelector)) buttons.push(root);
        for (const button of buttons) {
            if (button.dataset.uiClose) continue;
            button.dataset.uiClose = 'true';
            button.type = 'button';
            if (!button.hasAttribute('aria-label')) button.setAttribute('aria-label', 'Close dialog');
            button.innerHTML = closeIcon;
        }
    }
    decorate(document);
    new MutationObserver(records => {
        for (const record of records) for (const node of record.addedNodes) {
            if (node.nodeType === 1) decorate(node);
        }
    }).observe(document.body, {childList: true, subtree: true});

    // Ignore duplicate actions while a confirmation is awaiting a decision.
    let confirming = false;
    function confirm(message, {title = 'Confirm action', confirmLabel = 'Continue', destructive = false} = {}) {
        if (confirming) return Promise.resolve(false);
        confirming = true;
        const next = new Promise(resolve => {
            const previousFocus = document.activeElement;
            const dialog = document.createElement('dialog');
            dialog.className = 'schema-update-dialog ui-confirm-dialog';
            dialog.setAttribute('aria-labelledby', 'ui-confirm-title');
            dialog.setAttribute('aria-describedby', 'ui-confirm-message');
            dialog.innerHTML = '<div class="modal-header"><h2 id="ui-confirm-title"></h2><button type="button" class="modal-close" aria-label="Close confirmation"></button></div><div class="modal-body"><p id="ui-confirm-message"></p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-cancel>Cancel</button><button type="button" class="btn" data-confirm></button></div>';
            dialog.querySelector('h2').textContent = title;
            dialog.querySelector('p').textContent = message;
            const accept = dialog.querySelector('[data-confirm]');
            accept.textContent = confirmLabel;
            accept.classList.add(destructive ? 'btn-danger' : 'btn-primary');
            const finish = accepted => { dialog.close(); dialog.remove(); if (previousFocus?.isConnected) previousFocus.focus(); resolve(accepted); };
            dialog.querySelector('[data-cancel]').onclick = () => finish(false);
            dialog.querySelector('.modal-close').onclick = () => finish(false);
            accept.onclick = () => finish(true);
            dialog.addEventListener('cancel', event => { event.preventDefault(); finish(false); });
            document.body.append(dialog);
            decorate(dialog);
            dialog.showModal();
            dialog.querySelector('[data-cancel]').focus();
        });
        return next.finally(() => { confirming = false; });
    }
    window.AppUI = {confirm};
})();
