const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const elements = new Map();
function element(id) {
    if (!elements.has(id)) {
        const classes = new Set();
        elements.set(id, {value:'', textContent:'', innerHTML:'', dataset:{},
            classList:{add:c=>classes.add(c), remove:c=>classes.delete(c), contains:c=>classes.has(c), toggle(c,on){ if(on) classes.add(c); else classes.delete(c); }},
            addEventListener(){}, querySelectorAll(){return [];} });
    }
    return elements.get(id);
}
const group = {layers:[], clearLayers(){this.layers=[];}, remove(){}, addTo(){return this;}, addLayer(m){this.layers.push(m);}, eachLayer(fn){this.layers.forEach(fn);}};
const pending = [];
const context = {
    console, Map, Set, localStorage:{getItem(){return null;},setItem(){}}, window:{},
    document:{getElementById:element, querySelectorAll(){return [];}, addEventListener(event, fn){if(event==='DOMContentLoaded') this.ready=fn;}},
    Notify:{warning(){},error(){},success(){}},
    fetch(url){if(url.endsWith('api/maps/list')) return new Promise(()=>{}); return new Promise(resolve=>pending.push({url,resolve}));},
    L:{map(){return {setView(){return this;},removeLayer(){context.heatPoints=[];},fitBounds(){}};},tileLayer(){return {addTo(){}};},layerGroup(){return group;},
        circleMarker(ll, options){return {options, element:element(Symbol()), getElement(){return this.element;},closePopup(){},getLatLng(){return {lat:ll[0],lng:ll[1]};},bindPopup(fn){this.popup=fn;}};},
        polygon(){return {addTo(){return this;},bindPopup(){},getBounds(){return [];}};},
        heatLayer(points){context.heatPoints=points;return {addTo(){return this;}};}}
};
let script=fs.readFileSync('app/views/map/index.php','utf8').split('<script>')[1].split('</script>')[0];
script=script.replace(/<\?php[\s\S]*?\?>/g,'0');
const end=script.lastIndexOf('});');
script=script.slice(0,end)+`globalThis.testMap={renderLocations,loadMapData,applyBicFilter,getHeatPointsForCurrentFilter,applyDisplayMode,
    set(source,mode='markers',id=1){selectedSource=source;displayMode=mode;selectedMapId=id;}, reset:window.resetMapView};\n`+script.slice(end);
vm.runInNewContext(script,context);
context.document.ready();
const api=context.testMap;
const businesses=Array.from({length:2001},(_,id)=>({id:String(id),name:'Business '+id,lat:-36,lon:174,bic_code:id%2?'A':'B'}));
businesses[0].name='<unsafe>';businesses[0].description='<img src=x onerror=alert(1)>';
businesses[0].favicon_url='api/enrichment/media?kind=favicon';
businesses[0].images=[{url:'api/enrichment/media?kind=image',alt:'Office'}];
api.set('companies-office');api.renderLocations({businesses},'companies-office');
assert.equal(group.layers.length,1);
assert.equal(group.layers[0].businesses.length,2001);
assert.match(element('map-plot-count').textContent,/2,001 businesses at 1 location/);
let popup=group.layers[0].popup();
assert(popup.includes('&lt;unsafe&gt;'));
assert(popup.includes('&lt;img src=x onerror=alert(1)&gt;'));
assert(popup.includes('popup-favicon') && popup.includes('popup-photo'));
element('bic-filter').value='A';api.applyBicFilter();
assert.match(element('map-plot-count').textContent,/1,000 businesses/);
assert(!group.layers[0].popup().includes('&lt;unsafe&gt;'));
assert.equal(api.getHeatPointsForCurrentFilter().length,1000);
api.set('companies-office','heatmap');api.applyDisplayMode();assert.equal(context.heatPoints.length,1000);
element('bic-filter').value='Z';api.applyBicFilter();assert(group.layers[0].element.classList.contains('bic-hidden'));
api.applyDisplayMode();assert.equal(context.heatPoints.length,0);

async function flush(){await new Promise(resolve=>setImmediate(resolve));}
(async()=>{
    element('bic-filter').value='';
    api.set('companies-office');api.loadMapData();
    api.set('google-maps');api.loadMapData();
    pending[1].resolve({ok:true,json:async()=>({success:true,businesses:[{id:'gm',name:'Google business',lat:-37,lon:175}],name:'New map'})});
    await flush();
    pending[0].resolve({ok:true,json:async()=>({success:true,businesses,name:'Old map'})});
    await flush();assert.equal(group.layers[0].businesses[0].id,'gm');
    api.loadMapData();api.reset();
    pending[2].resolve({ok:true,json:async()=>({success:true,businesses,name:'Reset map'})});
    await flush();assert.equal(group.layers.length,0);
    api.set('osm');api.renderLocations({pois:[{name:'Shop',lat:-36,lon:174},{name:'School',lat:-36,lon:174}]},'osm');
    assert.equal(group.layers[0].businesses.length,2);
    api.set('companies-office');
    const multi={id:'both',name:'Two industries',lat:-36,lon:174,bic_code:'A',bic_codes:['A','B']};
    api.renderLocations({businesses:[multi,multi]},'companies-office');
    assert.equal(group.layers[0].businesses.length,1);
    element('bic-filter').value='B';api.applyBicFilter();
    assert.equal(api.getHeatPointsForCurrentFilter().length,1);
    console.log('PASS: 2,001 colocated businesses, popup media/escaping, industry filters, heat maps, source races, reset, and OSM.');
})().catch(error=>{console.error(error);process.exitCode=1;});
