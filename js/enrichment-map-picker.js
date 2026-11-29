(function(){
    function geometry(map){
        const polygons=Array.isArray(map.polygons)&&map.polygons.length?map.polygons:(Array.isArray(map.polygon)?[[map.polygon]]:[]);
        return polygons.map(rings=>Array.isArray(rings)?rings.map(ring=>Array.isArray(ring)?ring.filter(point=>Array.isArray(point)&&point.length>=2&&Number.isFinite(point[0])&&Number.isFinite(point[1])&&Math.abs(point[0])<=90&&Math.abs(point[1])<=180):[]).filter(ring=>ring.length>=3):[]).filter(rings=>rings.length);
    }
    function outlinePaths(polygons){
        if(!polygons.length)return [];
        const origin=polygons[0][0][0][1],project=point=>{
            const longitude=origin+((point[1]-origin+540)%360-180),latitude=Math.max(-85,Math.min(85,point[0]))*Math.PI/180;
            return [longitude*Math.PI/180,Math.log(Math.tan(Math.PI/4+latitude/2))];
        };
        let minX=Infinity,maxX=-Infinity,minY=Infinity,maxY=-Infinity;
        const projected=polygons.map(rings=>rings.map(ring=>ring.map(point=>{const p=project(point);minX=Math.min(minX,p[0]);maxX=Math.max(maxX,p[0]);minY=Math.min(minY,p[1]);maxY=Math.max(maxY,p[1]);return p;})));
        const scale=Math.min(140/Math.max(maxX-minX,1e-8),92/Math.max(maxY-minY,1e-8)),centerX=(minX+maxX)/2,centerY=(minY+maxY)/2;
        return projected.map(rings=>rings.map(ring=>ring.map((point,index)=>(index?'L':'M')+(80+(point[0]-centerX)*scale).toFixed(2)+' '+(56-(point[1]-centerY)*scale).toFixed(2)).join(' ')+' Z').join(' '));
    }
    // Share names, area calculations and one-at-a-time count requests across both dialogs.
    function createStore(baseUrl){
        let maps=null,listRequest=null,areaRequest=null,detailsStarted=false,busy=false,pending=[];
        const listeners=new Set();
        const emit=()=>listeners.forEach(listener=>listener(maps||[]));
        async function json(url){const response=await fetch(url);const data=await response.json();if(!response.ok||!data.success)throw Error(data.error||'Map information unavailable.');return data;}
        async function countNext(){
            if(busy)return;busy=true;
            try{while(pending.length){
                const map=pending.shift();
                try{const data=await json(baseUrl+'api/maps/stats?id='+encodeURIComponent(map.id));map.area_sqkm=data.area_sqkm;map.business_count=data.business_count;map.gm_business_count=data.gm_business_count;map.count_error=false;map.area_error=false;}
                catch(error){map.count_error=true;}
                emit();
            }}finally{busy=false;}
        }
        function loadAreas(){
            if(areaRequest)return;
            areaRequest=json(baseUrl+'api/maps/stats?summary=1').then(data=>{
                (data.maps||[]).forEach(full=>{const map=maps.find(item=>String(item.id)===String(full.id));if(map){map.area_sqkm=full.area_sqkm;map.polygon=full.polygon;map.polygons=full.polygons;map.area_error=false;map.geometry_error=false;}});emit();
            }).catch(()=>{maps.forEach(map=>{map.geometry_error=true;if(map.area_sqkm==null)map.area_error=true;});emit();}).finally(()=>{areaRequest=null;});
        }
        function details(){
            if(detailsStarted)return;detailsStarted=true;
            // Area calculations do not wait for the much more expensive spatial counts.
            loadAreas();
            pending=maps.slice();countNext();
        }
        return {
            subscribe(listener){listeners.add(listener);if(maps)listener(maps);},
            async load(){
                if(!maps){
                    if(!listRequest)listRequest=json(baseUrl+'api/maps/list').then(data=>{maps=(data.maps||[]).map(map=>({id:map.id,name:map.name}));emit();return maps;}).finally(()=>{listRequest=null;});
                    await listRequest;
                }
                details();return maps;
            },
            prioritize(id){const index=pending.findIndex(map=>String(map.id)===String(id));if(index>0)pending.unshift(pending.splice(index,1)[0]);},
            retry(){if(!maps)return this.load();pending.push(...maps.filter(map=>map.count_error&&!pending.includes(map)));maps.forEach(map=>{map.count_error=false;});if(maps.some(map=>map.area_error||map.geometry_error))loadAreas();countNext();emit();return Promise.resolve(maps);}
        };
    }
    const stores=new Map();
    function create({select,baseUrl,getSource,onMaps,tileUrl=''}){
        if(!stores.has(baseUrl))stores.set(baseUrl,createStore(baseUrl));const store=stores.get(baseUrl);
        const prefix=select.id.replace('-filter-map',''),wrapper=document.createElement('details');wrapper.className='enrichment-map-picker';
        wrapper.innerHTML='<summary aria-label="Select map area"><span class="emp-selected">Choose a map area</span><span aria-hidden="true">▾</span></summary><div class="emp-panel"><input type="search" class="emp-search" placeholder="Find a map area…" aria-label="Find a map area"><p class="emp-status" role="status">Loading map areas…</p><div class="emp-cards"></div><button type="button" class="emp-retry" hidden>Retry loading details</button></div>';
        select.hidden=true;select.insertAdjacentElement('afterend',wrapper);
        const summary=wrapper.querySelector('summary'),selected=wrapper.querySelector('.emp-selected'),search=wrapper.querySelector('.emp-search'),status=wrapper.querySelector('.emp-status'),cards=wrapper.querySelector('.emp-cards'),retry=wrapper.querySelector('.emp-retry');
        let maps=[],rows=new Map(),loaded=false;
        function choose(id){select.value=String(id);store.prioritize(id);select.dispatchEvent(new Event('change',{bubbles:true}));wrapper.open=false;summary.focus();}
        function build(data){
            if(loaded)return;loaded=true;
            const original=select.value;select.replaceChildren();const blank=document.createElement('option');blank.value='';blank.textContent='-- Choose a map --';select.appendChild(blank);
            const clear=document.createElement('button');clear.type='button';clear.className='emp-clear';clear.textContent='Clear map selection';clear.addEventListener('click',()=>choose(''));cards.appendChild(clear);
            data.forEach(map=>{
                const option=document.createElement('option');option.value=String(map.id);option.textContent=map.name;select.appendChild(option);
                const card=document.createElement('button');card.type='button';card.className='emp-card';
                card.innerHTML='<span class="emp-preview" role="img"><svg class="emp-outline" viewBox="0 0 160 112" aria-hidden="true"></svg><span class="emp-preview-map"></span><span class="emp-preview-status">Loading outline…</span><span class="emp-attribution" hidden>© OpenStreetMap</span></span><span class="emp-info"><strong class="emp-name"></strong><span class="emp-metadata"><span class="emp-area"></span><span class="emp-count"></span></span></span>';
                card.querySelector('.emp-name').textContent=map.name;card.addEventListener('click',()=>choose(map.id));cards.appendChild(card);
                card.querySelector('.emp-preview').setAttribute('aria-label','Map area outline: '+map.name);
                rows.set(String(map.id),{card,area:card.querySelector('.emp-area'),count:card.querySelector('.emp-count'),preview:card.querySelector('.emp-preview'),outline:card.querySelector('.emp-outline'),canvas:card.querySelector('.emp-preview-map'),message:card.querySelector('.emp-preview-status'),attribution:card.querySelector('.emp-attribution')});
            });select.value=original;
        }
        function previews(force=false){
            if(!wrapper.open)return;
            maps.forEach(map=>{
                const row=rows.get(String(map.id));if(row.card.hidden)return;
                if(row.miniMap){if(force){row.miniMap.invalidateSize();row.miniMap.fitBounds(row.bounds,{padding:[10,10],animate:false,maxZoom:17});}return;}
                const polygons=geometry(map);
                if(!polygons.length){row.message.textContent=map.area_error||map.geometry_error?'Outline unavailable':map.polygon||map.polygons?'No valid KML boundary':'Loading outline…';return;}
                if(!row.outline.childElementCount){
                    outlinePaths(polygons).forEach(d=>{const path=document.createElementNS('http://www.w3.org/2000/svg','path');path.setAttribute('d',d);path.setAttribute('fill-rule','evenodd');row.outline.appendChild(path);});row.message.hidden=true;
                }
                if(row.mapAttempted||!window.L?.map||!tileUrl)return;row.mapAttempted=true;
                try{
                    row.miniMap=window.L.map(row.canvas,{zoomControl:false,attributionControl:false,dragging:false,scrollWheelZoom:false,doubleClickZoom:false,boxZoom:false,keyboard:false,touchZoom:false});
                    const polygon=window.L.polygon(polygons,{color:'#6366f1',weight:2,opacity:.95,fillColor:'#6366f1',fillOpacity:.18,interactive:false}).addTo(row.miniMap);
                    row.bounds=polygon.getBounds();
                    const tiles=window.L.tileLayer(tileUrl,{maxZoom:19});
                    tiles.on('tileload',()=>{row.canvas.classList.add('has-tiles');row.outline.style.visibility='hidden';row.attribution.hidden=false;});
                    // Failed tile images never replace the working vector outline with broken icons.
                    tiles.on('tileerror',event=>{if(event.tile)event.tile.style.visibility='hidden';});
                    tiles.addTo(row.miniMap);row.miniMap.invalidateSize();row.miniMap.fitBounds(row.bounds,{padding:[10,10],animate:false,maxZoom:17});
                }catch(error){if(row.miniMap){row.miniMap.remove();row.miniMap=null;}row.canvas.classList.remove('has-tiles');row.outline.style.visibility='';row.attribution.hidden=true;}
            });
        }
        function setStat(element,value,loading,error){element.textContent=value??(error?'Unavailable':loading);element.classList.toggle('emp-loading',value==null&&!error);}
        function refresh(){
            const source=getSource()==='Google Maps'?'gm_business_count':'business_count';let visible=0;
            maps.forEach(map=>{
                const row=rows.get(String(map.id));row.card.hidden=!map.name.toLowerCase().includes(search.value.trim().toLowerCase());if(!row.card.hidden)visible++;
                row.card.setAttribute('aria-pressed',String(select.value===String(map.id)));
                setStat(row.area,map.area_sqkm!=null?Number(map.area_sqkm).toLocaleString(undefined,{maximumFractionDigits:2})+' km²':null,'Calculating area…',map.area_error);
                setStat(row.count,map[source]!=null?Number(map[source]).toLocaleString()+' businesses':null,'Counting businesses…',map.count_error);
            });
            const map=maps.find(item=>String(item.id)===select.value);selected.textContent=map?map.name:'Choose a map area';summary.setAttribute('aria-label','Select map area: '+selected.textContent);
            status.textContent=!loaded?'Loading map areas…':!maps.length?'No saved map areas.':!visible?'No matching areas.':'Choose an area now. Details update in the background.';
            retry.hidden=!maps.some(map=>map.count_error||map.area_error||map.geometry_error);
            const info=document.getElementById(prefix+'-map-info');if(info){info.style.display=map?'block':'none';if(map){
                setStat(document.getElementById(prefix+'-map-area'),map.area_sqkm!=null?Number(map.area_sqkm).toLocaleString()+' km²':null,'Calculating…',map.area_error);
                setStat(document.getElementById(prefix+'-map-businesses'),map[source]!=null?Number(map[source]).toLocaleString():null,'Counting…',map.count_error);
            }}
            requestAnimationFrame(()=>previews());
        }
        store.subscribe(data=>{maps=data;build(data);refresh();onMaps(data);});
        search.addEventListener('input',()=>{refresh();requestAnimationFrame(()=>previews(true));});select.addEventListener('change',refresh);
        wrapper.addEventListener('keydown',event=>{if(event.key==='Escape'&&wrapper.open){event.preventDefault();event.stopPropagation();wrapper.open=false;summary.focus();}});
        wrapper.addEventListener('toggle',()=>{if(wrapper.open){store.prioritize(select.value);load();requestAnimationFrame(()=>previews(true));}});
        if(window.ResizeObserver)new ResizeObserver(()=>{if(wrapper.open)requestAnimationFrame(()=>previews(true));}).observe(wrapper);
        retry.addEventListener('click',()=>{status.textContent='Retrying…';(loaded?store.retry():load()).catch(()=>{status.textContent='Could not load map areas. Please retry.';retry.hidden=false;});});
        async function load(){try{await store.load();refresh();}catch(error){status.textContent='Could not load map areas. Please retry.';retry.hidden=false;}}
        return {load,refresh};
    }
    window.EnrichmentMapPicker={create,createStore,geometry,outlinePaths};
})();
