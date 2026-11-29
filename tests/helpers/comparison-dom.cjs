const vm = require('vm'), fs = require('fs');
class Element {
    constructor(tag = 'div') {
        this.tagName = tag.toUpperCase(); this.children = []; this.events = {}; this.dataset = {}; this.value = ''; this.isConnected = true; this.clientWidth = 900;
        const classes = new Set(); this.classList = {add: key => classes.add(key), remove: key => classes.delete(key), toggle: (key, force) => { if (force === undefined ? !classes.has(key) : force) classes.add(key); else classes.delete(key); }};
        this.style = {values: {}, setProperty(key, value) {this.values[key] = value;}};
    }
    set textContent(value) { this.text = String(value); this.children = []; }
    get textContent() { return (this.text || '') + this.children.map(child => child.textContent).join(''); }
    append(...nodes) { this.children.push(...nodes); }
    replaceChildren(...nodes) { this.text = ''; this.children = nodes; }
    replaceWith() {}
    setAttribute(key, value) { this[key] = value; }
    removeAttribute(key) { delete this[key]; }
    addEventListener(event, fn) { (this.events[event] ||= []).push(fn); }
    async fire(event, data = {}) { for (const fn of this.events[event] || []) await fn({target: this, preventDefault() {}, ...data}); }
    click() { return this.fire('click'); }
    focus() { this.focused = true; }
    scrollIntoView() {}
    querySelectorAll(selector) { const tags = selector.toUpperCase().split(','); return this.children.flatMap(child => [...(tags.includes(child.tagName) ? [child] : []), ...child.querySelectorAll(selector)]); }
}
function sandbox(extra = {}) {
    const document = {createElement: tag => new Element(tag), createTextNode: text => { const n = new Element('#text'); n.textContent = text; return n; }};
    const value = {document, URL, console, ...extra}; value.window = value;
    vm.runInNewContext(fs.readFileSync('js/managed-business-comparison.js','utf8'), value); return value;
}
module.exports = {Element, sandbox, vm, fs};
