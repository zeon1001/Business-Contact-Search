const fs = require('fs'), vm = require('vm'), assert = require('assert/strict');
const source = fs.readFileSync('app/views/system-info/index.php', 'utf8');
const script = source.match(/<script>([\s\S]*?)<\/script>/)[1].replace(/<\?php[\s\S]*?\?>/g, '/app/');
new vm.Script(script);
const populate = source.match(/    function populateStorageInfo\(storage\) \{[\s\S]*?\n    \}/)[0];
const elements = {};
const context = { document: { getElementById(id) { return elements[id] ||= { textContent: '' }; } } };
vm.createContext(context);
vm.runInContext(populate, context);
const categories = {};
for (const key of ['downloaded_websites', 'business_images', 'note_attachments', 'database_backups', 'schema_exports']) {
    categories[key] = { file_count: 1234, size_human: '2 MB', complete: true };
}
categories.business_images = { file_count: 1, size_human: '3 KB', complete: false };
categories.note_attachments = { file_count: 0, size_human: '0 B', complete: true };
context.populateStorageInfo({app_size_human: '4 MB', data_path: '/data/downloads', categories});
assert.equal(elements['storage-data-size'].textContent, '2 MB');
assert.match(elements['storage-data-count'].textContent, /1.?234 files/);
assert.equal(elements['storage-data-path'].textContent, '/data/downloads');
assert.equal(elements['storage-business_images-size'].textContent, '3 KB');
assert.match(elements['storage-business_images-count'].textContent, /^1 file \(partial;/);
assert.equal(elements['storage-note_attachments-count'].textContent, '0 files');
context.populateStorageInfo({app_size_human: '4 MB', app_complete: false});
assert.equal(elements['storage-business_images-size'].textContent, 'Unavailable');
assert.equal(elements['storage-app-size'].textContent, '4 MB (partial)');
console.log('PASS: page script syntax, storage sizes, counts, singular/plural, empty storage, and partial/unavailable results.');
