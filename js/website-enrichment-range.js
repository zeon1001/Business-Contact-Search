(function(){
    const parse=value=>Date.parse(value.replace(' ','T')+'Z');
    const sql=value=>new Date(value).toISOString();
    function create({containers,onChange}){
        let timeline=null,from=0,to=0,includeUndated=false,disabled=false;
        const views=containers.map((container,index)=>{
            container.innerHTML='<div class="we-range-title">Website download dates</div><div class="we-range-handles"><div class="we-range-track"></div><div class="we-range-fill"></div><input type="range" data-bound="from" aria-label="Earliest website download timestamp"><input type="range" data-bound="to" aria-label="Latest website download timestamp"></div><div class="we-range-values"><label>From <input type="datetime-local" step="1" data-date="from"></label><label>Through <input type="datetime-local" step="1" data-date="to"></label></div><p class="we-range-status" role="status"></p><label class="we-range-undated"><input type="checkbox"> Include archives without a download timestamp</label><button type="button" class="we-range-reset">All dated downloads</button>';
            const view={container,sliders:[...container.querySelectorAll('[data-bound]')],dates:[...container.querySelectorAll('[data-date]')],status:container.querySelector('.we-range-status'),undated:container.querySelector('.we-range-undated'),check:container.querySelector('[type=checkbox]'),reset:container.querySelector('.we-range-reset'),fill:container.querySelector('.we-range-fill')};
            view.sliders.forEach(input=>input.addEventListener('input',()=>{
                const value=Math.round(Number(input.value)/1000)*1000;
                if(input.dataset.bound==='from')from=Math.min(value,to);else to=Math.max(value,from);
                render();onChange(getFilters());
            }));
            view.dates.forEach(input=>input.addEventListener('change',()=>{
                const value=new Date(input.value).getTime();if(!Number.isFinite(value)){render();return;}
                if(input.dataset.date==='from')from=Math.min(Math.max(value,parse(timeline.earliest)),to);else to=Math.max(Math.min(value,parse(timeline.latest)),from);
                render();onChange(getFilters());
            }));
            view.check.addEventListener('change',()=>{includeUndated=view.check.checked;render();onChange(getFilters());});
            view.reset.addEventListener('click',()=>{from=parse(timeline.earliest);to=parse(timeline.latest);render();onChange(getFilters());});
            return view;
        });
        function getFilters(){
            if(!timeline)return null;
            if(!timeline.earliest)return {undated_only:'1'};
            return {download_from:sql(from),download_to:sql(to),...(includeUndated?{include_undated:'1'}:{})};
        }
        function localInput(value){const date=new Date(value);return new Date(value-date.getTimezoneOffset()*60000).toISOString().slice(0,19);}
        function render(){
            views.forEach(view=>{
                const dated=Boolean(timeline?.earliest),min=dated?parse(timeline.earliest):0,max=dated?parse(timeline.latest):0;
                view.sliders.forEach(input=>{input.min=min;input.max=Math.max(min+1,max);input.step='any';input.value=input.dataset.bound==='from'?from:to;input.disabled=disabled||!dated||min===max;input.setAttribute('aria-valuetext',dated?new Date(Number(input.value)).toLocaleString():'No dated downloads');});
                view.dates.forEach(input=>{input.value=dated?localInput(input.dataset.date==='from'?from:to):'';input.min=dated?localInput(min):'';input.max=dated?localInput(max):'';input.disabled=disabled||!dated;});
                view.fill.style.left=(max>min?100*(from-min)/(max-min):0)+'%';view.fill.style.right=(max>min?100*(max-to)/(max-min):0)+'%';
                view.check.checked=includeUndated;view.check.disabled=disabled||!dated;view.undated.hidden=!timeline?.undated;
                view.reset.disabled=disabled||!dated;
                view.status.textContent=!timeline?'Loading download dates…':dated?new Date(from).toLocaleString()+' — '+new Date(to).toLocaleString()+' (inclusive, local time). Each downloaded version counts separately.'+(timeline.undated&&!includeUndated?' Undated archives are excluded.':''):'No dated downloads. Statistics and enrichment use the available undated archives.';
            });
        }
        render();
        return {getFilters,setDisabled(value){disabled=value;render();},setTimeline(value){timeline=value;from=value.earliest?parse(value.earliest):0;to=value.latest?parse(value.latest):0;includeUndated=!value.earliest;render();onChange(getFilters());},error(message){views.forEach(view=>view.status.textContent=message);},};
    }
    window.WebsiteEnrichmentRange={create};
})();
