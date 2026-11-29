(function(){
    const date=value=>new Date(value.replace(' ','T').replace(/(\.\d{3})\d+$/,'$1')+'Z');
    function create(options){
        const $=id=>document.getElementById(id),slider=$('dl-refresh-slider');let sequence=0,data=null,selection={ready:false,count:0,cutoff:null};
        function invalidate(){sequence++;data=null;selection={ready:false,count:0,cutoff:null};slider.disabled=true;options.onChange(selection);}
        function update(){
            if(!data)return;
            const index=Number(slider.value),buckets=data.buckets;let count=data.undated,cutoff;
            for(let i=0;i<index&&i<buckets.length;i++)count+=buckets[i].count;
            if(index>0&&buckets.length)cutoff=buckets[Math.min(index,buckets.length)-1].cutoff;
            else if(data.earliest)cutoff=new Date(date(data.earliest).getTime()-1000).toISOString();
            else cutoff=data.server_now;
            selection={ready:true,count,cutoff};
            slider.setAttribute('aria-valuetext',count.toLocaleString()+' websites, on or before '+date(cutoff.replace('T',' ').replace('Z','')).toLocaleString());
            $('dl-refresh-selected-date').textContent=data.total?'Refresh downloads on or before '+date(cutoff.replace('T',' ').replace('Z','')).toLocaleString():'No downloaded websites match these filters.';
            $('dl-refresh-count').textContent=count.toLocaleString()+' website'+(count===1?'':'s')+' will be re-downloaded';
            $('dl-refresh-undated').textContent=data.undated?data.undated.toLocaleString()+' downloaded websites have no date and are included.':'';
            options.onChange(selection);
        }
        slider.addEventListener('input',update);
        return {invalidate,getSelection:()=>selection,async load(){
            invalidate();const seq=sequence;$('dl-refresh-selected-date').textContent='Reading website download dates…';
            try{
                const response=await options.loadTimeline();if(seq!==sequence)return;
                data={...response.timeline,server_now:response.server_now};slider.min=0;slider.max=Math.max(1,data.buckets.length);slider.step=1;slider.value=data.buckets.length;slider.disabled=data.buckets.length===0;
                $('dl-refresh-earliest').textContent=data.earliest?date(data.earliest).toLocaleDateString():'No dated downloads';$('dl-refresh-latest').textContent=data.latest?date(data.latest).toLocaleDateString():'';
                $('dl-refresh-scale').textContent=data.buckets.length?'Scale: '+data.scale+' intervals, based on the matching download dates.':'';update();
            }catch(error){if(seq!==sequence)return;invalidate();$('dl-refresh-selected-date').textContent=error.message;$('dl-refresh-count').textContent='Could not load the refresh count.';}
        }};
    }
    window.WebsiteRefreshSlider={create};
})();
