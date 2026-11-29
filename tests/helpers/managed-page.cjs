const {Element: Base, sandbox, vm, fs} = require('./comparison-dom.cjs');
function page() {
    const all = [], ids = {};
    class Element extends Base {
        constructor(tag) { super(tag); all.push(this); }
        get firstChild() { return this.children[0] || {textContent: this.text}; }
        querySelector(tag) { return tag === 'tbody' ? ids.tbody : null; }
        querySelectorAll(selector) { return this.tagName === 'FORM' ? all.filter(n => selector.toUpperCase().split(',').includes(n.tagName)) : super.querySelectorAll(selector); }
        showModal() { this.open = true; }
        close() { this.open = false; this.fire('close'); }
        reset() { for (const n of all) if (n.name && n.type !== 'radio') n.value = ''; }
        remove() {}
        dispatchEvent(event) { return this.fire(event.type,event); }
    }
    const source = fs.readFileSync('app/views/managed-businesses/index.php','utf8');
    for (const match of source.matchAll(/<([a-z]+)[^>]*\bid="([^"]+)"/g)) ids[match[2]] = new Element(match[1]);
    ids.tbody = new Element('tbody');
    const business = {id:'1',name:'Example',street_address:'1 Queen Street',phone:null,description:'Managed description',latitude:null,longitude:null,logo_path:'logos/copied.png',sources:[],field_state:[],enrichment_runs:[],field_history:[]};
    const state = {matches:[],saved:null,contactRequests:[],contacts:[],contactError:null,updates:[],updateError:null,managedContacts:[],managedContactRequests:[],managedContactError:null,memberships:[],membershipRequests:[],membershipError:null,today:'2026-11-16'};
    const fetch = async (url, options) => {
        const body = options?.body ? JSON.parse(options.body) : null;
        if(['save_membership','delete_membership'].includes(body?.action)||url.includes('&memberships=1')){
            state.membershipRequests.push(body||url);if(state.membershipError)throw new Error(state.membershipError);
            if(body?.action==='save_membership'){
                const values={...body.period,ends_on:body.period.ends_on||null},old=state.memberships.find(p=>p.id===body.membership_id);
                if(old)Object.assign(old,values,{revision:Number(old.revision)+1});else state.memberships.push({...values,id:String(state.memberships.length+1),revision:1});
            }
            if(body?.action==='delete_membership')state.memberships=state.memberships.filter(p=>p.id!==body.membership_id);
            const periods=state.memberships.map(p=>({...p,is_current:p.starts_on<=state.today&&(!p.ends_on||p.ends_on>=state.today)}));
            business.is_member=periods.some(p=>p.is_current);
            return {ok:true,json:async()=>({success:true,periods,is_member:business.is_member,today:state.today})};
        }
        if (['save_contact','delete_contact'].includes(body?.action) || url.includes('&managed_contacts=1')) {
            state.managedContactRequests.push(body || url);
            if(state.managedContactError)throw new Error(state.managedContactError);
            if(body?.action==='save_contact'){
                const old=state.managedContacts.find(c=>c.id===body.contact_id);
                if(old)Object.assign(old,body.contact,{revision:Number(old.revision)+1});
                else state.managedContacts.push({...body.contact,id:String(state.managedContacts.length+1),revision:1});
            }
            if(body?.action==='delete_contact')state.managedContacts=state.managedContacts.filter(c=>c.id!==body.contact_id);
            return {ok:true,json:async()=>({success:true,contacts:state.managedContacts})};
        }
        if(body?.action==='update'){
            state.updates.push(body);
            if(state.updateError)return {ok:false,json:async()=>({success:false,error:state.updateError})};
            Object.assign(business,body.fields);
            return {ok:true,json:async()=>({success:true,id:business.id,changed_fields:Object.keys(body.fields)})};
        }
        if (body?.action === 'search_contacts' || url.includes('&contacts=1')) {
            state.contactRequests.push(body || url);
            if(state.contactError)throw new Error(state.contactError);
            return {ok:true,json:async()=>({success:true,contacts:state.contacts,total:state.contacts.length,page:body?.page||1,can_save:true})};
        }
        const data = body?.action === 'lookup' ? {matches:state.matches,warnings:[]} : body?.action === 'create' ? (state.saved=body,{id:'1'}) : url.includes('?id=') ? {business} : {businesses:[business],total:1,page:1};
        return {ok:true,json:async()=>({success:true,...data})};
    };
    const env = sandbox({fetch,setTimeout,clearTimeout,Event,requestAnimationFrame:fn=>fn()});
    env.document = {getElementById:id=>ids[id]||all.find(n=>n.id===id),createElement:tag=>new Element(tag),createTextNode:text=>{const n=new Element('#text');n.textContent=text;return n;},querySelectorAll:()=>all.filter(n=>n.className==='mb-origin')};
    vm.runInNewContext(source.match(/<script>([\s\S]*?)<\/script>/)[1].replace(/<\?php[\s\S]*?\?>/g,'"stub"'),env);
    return {env,ids,state,all,business,inputs:()=>Object.fromEntries(all.filter(n=>n.name&&!n.name.startsWith('mb-comparison-')).map(n=>[n.name,n]))};
}
async function flush() { for (let i=0;i<4;i++) await new Promise(setImmediate); }
module.exports = {page,flush};
