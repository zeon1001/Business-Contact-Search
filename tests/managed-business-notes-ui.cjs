// Run from the project root: node tests/managed-business-notes-ui.cjs
const fs = require('fs'), vm = require('vm'), assert = require('assert/strict');
const ids = {}, all = [];
class Element {
    constructor(tag = 'div') { this.tagName = tag.toUpperCase(); this.children = []; this.events = {}; this.dataset = {}; this.isConnected = true; this.classList = {add() {}, remove() {}}; all.push(this); }
    set textContent(value) { this.text = String(value); this.children = []; }
    get textContent() { return (this.text || '') + this.children.map(child => child.textContent).join(''); }
    append(...nodes) { this.children.push(...nodes); }
    replaceChildren(...nodes) { this.text = ''; this.children = nodes; }
    setAttribute(key, value) { this[key] = value; }
    addEventListener(event, fn) { (this.events[event] ||= []).push(fn); }
    async fire(event, input = {}) { for (const fn of this.events[event] || []) await fn(input); }
    querySelectorAll() { return all.filter(n => ['BUTTON','INPUT'].includes(n.tagName)); }
    showModal() { this.open = true; }
    close() { this.open = false; this.fire('close'); }
    focus() {}
    click() { return this.fire('click'); }
}
for (const id of ['dialog','title','dates','status','files','attachments','editor','dropzone','upload-limits','save','close','cancel']) ids['mb-note-' + id] = new Element(['files'].includes(id) ? 'input' : ['save','close','cancel'].includes(id) ? 'button' : 'div');
ids['mb-note-dialog'].dataset = {endpoint: '/notes', fileEndpoint: '/file'};
ids['mb-note-dropzone'].dataset.uploadLimits=JSON.stringify({enabled:true,file_bytes:104857600,request_bytes:104857600,max_files:100});
class FakeFormData {
    constructor() { this.entries = []; }
    append(key, value) { this.entries.push([key, value]); }
    get(key) { return this.entries.find(entry => entry[0] === key)?.[1]; }
    getAll(key) { return this.entries.filter(entry => entry[0] === key).map(entry => entry[1]); }
}
let editor;
class FakeQuill {
    constructor(root, options) { this.root = root; this.options = options; editor = this; }
    setContents(content) { this.content = JSON.parse(JSON.stringify(Array.isArray(content) ? {ops: content} : content)); }
    getContents() { return this.content; }
    enable(value) { this.enabled = value; }
    focus() {}
}
let note = {id: '5', revision: 1, content_delta: {ops: [{insert: 'Existing', attributes: {bold: true}}, {insert: '\n'}]}, plain_text: 'Existing', created_at: '2026-11-06 01:00:00.000000', updated_at: '2026-11-06 02:00:00.000000', attachments: [{id: '7', original_name: 'Report.pdf', extension: 'pdf', size_bytes: 1200, created_at: '2026-11-06 02:00:00.000000'}]};
let saved, lastAttempt, fail = false, removed = 0;
const fetch = async (url, options) => {
    if (options?.body) {
        const data = options.body;
        if (data.get('action') === 'remove_attachment') { removed++; note = {...note, attachments: []}; return {ok: true, json: async () => ({success: true, note})}; }
        lastAttempt = data;
        if (fail || (data.get('note_id') && String(data.get('revision')) !== String(note.revision))) return {ok: false, json: async () => ({success: false, error: 'Test conflict'})};
        saved = data; note = {...note, content_delta: JSON.parse(data.get('content_delta')), revision: note.revision + 1};
        return {ok: true, json: async () => ({success: true, note})};
    }
    return {ok: true, json: async () => url.includes('&note_id=') ? {success: true, note} : {success: true, notes: [{...note, preview: note.plain_text, attachment_count: note.attachments.length}]}};
};
const sandbox = {document: {getElementById: id => ids[id], createElement: tag => new Element(tag)}, fetch, FormData: FakeFormData, Quill: FakeQuill, console}; sandbox.window = sandbox;
vm.runInNewContext(fs.readFileSync('js/managed-business-notes.js','utf8'), sandbox);
(async () => {
    const container = new Element(); await sandbox.ManagedBusinessNotesUI.mount(container,'1');
    assert(container.textContent.includes('Notes (1)')); assert(container.textContent.includes('Existing')); assert(container.textContent.includes('Added')); assert(container.textContent.includes('Edited')); assert(container.textContent.includes('1 attachment'));
    await container.children[0].children[1].click(); assert.equal(ids['mb-note-dialog'].open,true); assert.equal(editor.options.theme,'snow'); assert(editor.options.formats.includes('list'));
    assert(ids['mb-note-upload-limits'].textContent.includes('100.0 MB per file'));assert(ids['mb-note-upload-limits'].textContent.includes('100 files per save'));assert(ids['mb-note-upload-limits'].textContent.includes('100.0 MB total request limit'));
    const drop=files=>ids['mb-note-dropzone'].fire('drop',{preventDefault(){},dataTransfer:{files}});
    await drop(Array.from({length:101},(_,i)=>({name:'file'+i,size:1})));assert(ids['mb-note-status'].textContent.includes('100 files per save'));
    await drop([{name:'A.zip',size:60*1048576},{name:'B.zip',size:60*1048576}]);assert(ids['mb-note-status'].textContent.includes('total request limit'));
    await drop([{name:'Exact-limit.zip',size:100*1048576}]);assert(ids['mb-note-status'].textContent.includes('upload overhead'));
    await drop(Array.from({length:25},(_,i)=>({name:'file'+i,size:1})));assert(ids['mb-note-attachments'].textContent.includes('file24'),'PHP count limit replaces old 20-file cap');
    for(let i=0;i<25;i++)await ids['mb-note-attachments'].children[0].children[2].click();
    await drop([{name:'Large.pdf',size:25*1048576}]);assert(ids['mb-note-attachments'].textContent.includes('Large.pdf'),'Files larger than old 20 MB limit are accepted');
    await ids['mb-note-attachments'].children[0].children[2].click();
    editor.setContents({ops: [{insert: 'New bold note', attributes: {bold: true}}, {insert: '\n', attributes: {list: 'bullet'}}]});
    const files = [{name: 'Board.pdf', size: 42}, {name: 'Plan.docx', size: 2500}];
    await ids['mb-note-dropzone'].fire('drop', {preventDefault() {}, dataTransfer: {files}});
    assert(ids['mb-note-attachments'].textContent.includes('Board.pdf')); assert(ids['mb-note-attachments'].textContent.includes('2.4 KB'));
    await ids['mb-note-save'].click(); assert.equal(saved.getAll('attachments[]').length,2); assert(JSON.parse(saved.get('content_delta')).ops[0].attributes.bold); assert.equal(saved.get('business_id'),'1'); assert.equal(ids['mb-note-dialog'].open,false);
    await container.children[2].children[0].click(); assert.equal(editor.getContents().ops[0].insert,'New bold note'); assert(ids['mb-note-attachments'].textContent.includes('Report.pdf')); assert(ids['mb-note-dates'].textContent.includes('Added'));
    editor.setContents({ops: [{insert: 'Unsaved change\n'}]});
    await ids['mb-note-attachments'].children[0].children[2].click(); assert.equal(removed,1); assert.equal(editor.getContents().ops[0].insert,'Unsaved change\n'); assert(ids['mb-note-attachments'].textContent.includes('No attachments'));
    fail = true; await ids['mb-note-save'].click(); assert.equal(ids['mb-note-dialog'].open,true); assert.equal(ids['mb-note-status'].textContent,'Test conflict'); assert.equal(editor.enabled,true);
    await ids['mb-note-dropzone'].fire('drop',{preventDefault() {}, dataTransfer: {files: [{name: 'Huge.zip', size: 104857601}]}}); assert(ids['mb-note-status'].textContent.includes('100.0 MB PHP file limit'));
    fail = false; await ids['mb-note-save'].click(); assert.equal(String(saved.get('revision')),String(note.revision - 1));
    note = {...note, attachments: [{id: '8', original_name: 'Second.pdf', extension: 'pdf', size_bytes: 500, created_at: note.created_at}]};
    await container.children[2].children[0].click(); const openedRevision = note.revision;
    editor.setContents({ops: [{insert: 'Draft while another user edits\n'}]});
    note = {...note, revision: note.revision + 1, content_delta: {ops: [{insert: 'Saved elsewhere\n'}]}};
    await ids['mb-note-attachments'].children[0].children[2].click();
    await ids['mb-note-save'].click(); assert.equal(String(lastAttempt.get('revision')),String(openedRevision)); assert.equal(ids['mb-note-status'].textContent,'Test conflict'); assert.equal(editor.getContents().ops[0].insert,'Draft while another user edits\n');
    console.log('PASS: note previews, timestamps, rich-text editing, multiple dropped files, original filenames/sizes, attachment deletion preserving drafts, revision submission, failed-save recovery, and upload limits.');
})().catch(error => { console.error(error); process.exitCode = 1; });
