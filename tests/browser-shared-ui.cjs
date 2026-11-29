// Start a headless Chromium browser on port 18795, then run with Node.
// Uses source templates with page scripts removed: no app configuration or database access.
const fs = require('node:fs');
const path = require('node:path');
const {pathToFileURL} = require('node:url');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const read = name => fs.readFileSync(name, 'utf8');
const pause = ms => new Promise(resolve => setTimeout(resolve, ms));
const output = path.resolve('.ui-audit');
fs.mkdirSync(output, {recursive: true});
const layout = read('app/views/layouts/main.php');
const stripPHP = text => text.replace(/<\?php[\s\S]*?\?>/g, '');
const shell = stripPHP(layout.slice(layout.indexOf('<body>'), layout.indexOf('<main class="main-content">')));
const routes = ['dashboard', 'maps/upload', 'maps/manage', 'businesses', 'managed-businesses',
    'directory-lists', 'directory-contacts', 'enrichment', 'settings', 'settings/database-ddl', 'system-info', 'map'];

function fixture(route) {
    const file = 'app/views/' + route + (route.includes('/') ? '.php' : '/index.php');
    const source = read(file);
    // Parse every page script, including handlers converted to async confirmations.
    for (const match of source.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/g)) {
        new vm.Script(match[1].replace(/<\?php[\s\S]*?\?>/g, 'null'), {filename: file});
    }
    const pageStyles = [...source.matchAll(/<style>([\s\S]*?)<\/style>/g)].map(m => m[1]).join('\n');
    let content = stripPHP(source.replace(/<script\b[^>]*>[\s\S]*?<\/script>/g, '').replace(/<style>[\s\S]*?<\/style>/g, ''));
    if (route === 'maps/manage' || route === 'directory-lists') {
        const prefix = route === 'maps/manage' ? 'map' : 'list';
        content += `<div class="${prefix}s-grid"><div class="${prefix}-card"><div class="${prefix}-card-preview"></div><div class="${prefix}-card-body">Example area</div></div></div>`;
    }
    const extra = route === 'managed-businesses' ? read('css/managed-businesses.css') : route === 'enrichment' ? read('css/website-enrichment.css') : '';
    const html = '<!doctype html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">' +
        '<style>' + read('css/style.css') + extra + pageStyles + read('css/ui.css') + '</style></head>' + shell +
        '<main class="main-content">' + content + '</main></div><script>' + read('js/ui.js') + '</script></body></html>';
    const target = path.join(output, route.replaceAll('/', '-') + '.html');
    fs.writeFileSync(target, html);
    return pathToFileURL(target).href;
}

(async () => {
    const tabs = await (await fetch('http://127.0.0.1:18795/json/list')).json();
    const socket = new WebSocket(tabs.find(tab => tab.type === 'page').webSocketDebuggerUrl);
    await new Promise((resolve, reject) => { socket.onopen = resolve; socket.onerror = reject; });
    let sequence = 0;
    const waiting = new Map();
    socket.onmessage = event => {
        const data = JSON.parse(event.data), item = waiting.get(data.id);
        if (item) { waiting.delete(data.id); data.error ? item.reject(Error(data.error.message)) : item.resolve(data.result); }
    };
    const command = (method, params = {}) => new Promise((resolve, reject) => {
        const id = ++sequence; waiting.set(id, {resolve, reject}); socket.send(JSON.stringify({id, method, params}));
    });
    const evaluate = async expression => {
        const data = await command('Runtime.evaluate', {expression, returnByValue: true, awaitPromise: true});
        if (data.exceptionDetails) throw Error(data.exceptionDetails.text + ': ' + data.exceptionDetails.exception?.description);
        return data.result.value;
    };
    try {
        await command('Page.enable');
        for (const route of routes) {
            const url = fixture(route);
            for (const width of [320, 390, 900, 1440]) {
                await command('Emulation.setDeviceMetricsOverride', {width, height: 900, deviceScaleFactor: 1, mobile: false});
                await command('Page.navigate', {url});
                for (let i = 0; i < 50; i++) {
                    if (await evaluate('location.href === ' + JSON.stringify(url) + ' && !!window.AppUI')) break;
                    await pause(30);
                }
                const result = await evaluate(`(() => {
                    const overflow = [...document.querySelectorAll('.main-content *')].filter(el => {
                        const r = el.getBoundingClientRect();
                        return r.width && r.right > innerWidth + 1 && !el.closest('.table-scroll,.mb-scroll,.dc-table-wrap,.modal-overlay,.ce-modal-overlay,dialog');
                    }).slice(0, 6).map(el => el.tagName + '.' + el.className);
                    return {width:innerWidth, pageOverflow:document.documentElement.scrollWidth > innerWidth + 1, overflow};
                })()`);
                assert(!result.pageOverflow, route + ' at ' + width + ': ' + JSON.stringify(result));
                if (route === 'directory-contacts') {
                    const panel = await evaluate(`(() => {
                        document.getElementById('ce-modal').classList.add('active');
                        const panel=document.querySelector('.ce-modal-panel'), r=panel.getBoundingClientRect();
                        const close=panel.querySelector('.ce-modal-close');
                        return {inside:r.left>=0 && r.right<=innerWidth, radius:getComputedStyle(panel).borderRadius,
                            titleSize:getComputedStyle(panel.querySelector('h2')).fontSize, close:!!close.querySelector('svg'), label:close.getAttribute('aria-label')};
                    })()`);
                    assert(panel.inside && panel.radius === '16px' && panel.titleSize === '18px' && panel.close && panel.label, JSON.stringify(panel));
                }
                if (width === 390 && ['directory-contacts', 'managed-businesses', 'maps/manage'].includes(route)) {
                    const shot = await command('Page.captureScreenshot', {format: 'png', captureBeyondViewport: false});
                    fs.writeFileSync(path.join(output, route.replaceAll('/', '-') + '-390.png'), Buffer.from(shot.data, 'base64'));
                }
            }
            console.log('PASS: ' + route + ' at 320, 390, 900 and 1440px');
        }
        // A confirmation must wait for a decision, escape message HTML, reject duplicate
        // actions, support Escape/cancel, and restore keyboard focus after it closes.
        await evaluate(`document.body.insertAdjacentHTML('beforeend','<button id="qa-trigger">Action</button>');
            document.getElementById('qa-trigger').focus();
            window.qaAnswer='pending'; AppUI.confirm('<img src=x onerror=alert(1)>', {title:'Delete backup',confirmLabel:'Delete backup',destructive:true}).then(value=>window.qaAnswer=value); void 0;`);
        await pause(30);
        assert.deepEqual(await evaluate(`({answer:qaAnswer, safe:!document.querySelector('.ui-confirm-dialog .modal-body img'),
            focus:document.activeElement.hasAttribute('data-cancel'), destructive:document.querySelector('[data-confirm]').classList.contains('btn-danger')})`),
            {answer:'pending', safe:true, focus:true, destructive:true});
        assert.equal(await evaluate('AppUI.confirm("Duplicate action")'), false);
        await command('Input.dispatchKeyEvent', {type:'keyDown', key:'Escape', code:'Escape', windowsVirtualKeyCode:27});
        await pause(30);
        assert.equal(await evaluate('qaAnswer'), false);
        assert.equal(await evaluate('document.activeElement.id'), 'qa-trigger');
        await evaluate('window.qaAnswer="pending"; AppUI.confirm("Proceed?").then(value=>window.qaAnswer=value); void 0;');
        await pause(30);
        await evaluate('document.querySelector("[data-confirm]").click()');
        assert.equal(await evaluate('qaAnswer'), true);
        console.log('PASS: confirmation decisions, safe text, duplicate protection, Escape, focus restoration and confirmation action');
    } finally {
        await command('Browser.close'); socket.close();
    }
})().catch(error => {console.error(error); process.exitCode = 1;});
