const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

class Element {
    constructor() { this.children = []; this.events = {}; }
    appendChild(child) { child.parent = this; this.children.push(child); }
    setAttribute() {}
    addEventListener(name, callback) { this.events[name] = callback; }
    remove() { this.parent.children = this.parent.children.filter(child => child !== this); }
}
const region = new Element();
let payload, ok = true, failure = false;
const context = {
    window: {location: {reload() {}}},
    document: {getElementById: () => region, createElement: () => new Element()},
    fetch: async () => {
        if (failure) throw new Error('Network unavailable');
        return {ok, json: async () => payload};
    }
};
vm.createContext(context);
vm.runInContext(fs.readFileSync('js/page-errors.js', 'utf8'), context);
context.PageErrors = context.window.PageErrors;
const {MapStats, PageErrors} = context.window;
const stats = {count: 0, total_km: 0, poi_count: 0};

(async () => {
    payload = {success: true, stats: {1: stats}};
    assert.equal((await MapStats.load('/', [1])).stats[1].total_km, 0);
    assert.equal(region.children.length, 0, 'zero is a valid result');

    payload = {success: true, stats: {1: {error: 'Database failed'}, 2: stats}};
    const partial = await MapStats.load('/', [1, 2]);
    assert(partial.stats[1].error);
    assert.equal(partial.stats[1].total_km, undefined, 'failure never becomes zero');
    assert.equal(region.children.length, 1);
    assert(region.children[0].children[0].textContent.includes('OpenStreetMap database'));
    payload = {success: true, stats: {2: stats}};
    await MapStats.load('/', [2]);
    assert.equal(region.children.length, 1, 'another successful map cannot hide a failed map');

    payload = {success: true, stats: {1: stats}};
    await MapStats.load('/', [1]);
    assert.equal(region.children.length, 0, 'recovery clears the error');
    payload = {success: true, stats: {}};
    assert((await MapStats.load('/', [3])).stats[3].error, 'missing stats are unavailable');
    payload = {success: true, stats: {3: {count: 2, total_km: null, poi_count: 1}}};
    assert((await MapStats.load('/', [3])).stats[3].error, 'malformed stats are unavailable');

    ok = false;
    payload = {success: false, error: 'Service unavailable'};
    await assert.rejects(MapStats.load('/', [3]));
    failure = true;
    await assert.rejects(MapStats.load('/', [3]));
    assert.equal(region.children.length, 1, 'repeated errors share one banner');

    let retries = 0;
    PageErrors.show('nominatim', '<script>unsafe</script>', async () => { retries++; });
    assert.equal(region.children.length, 2, 'independent services keep separate errors');
    const alert = region.children[1];
    assert.equal(alert.children[0].textContent, '<script>unsafe</script>');
    await alert.children[1].events.click();
    assert.equal(retries, 1);
    assert.equal(alert.children[1].disabled, false);
    PageErrors.clear('nominatim');
    assert.equal(region.children.length, 1);
    console.log('PASS: statistics success, partial failures, recovery, HTTP/network failures, safe banners, and retry.');
})().catch(error => { console.error(error); process.exitCode = 1; });
