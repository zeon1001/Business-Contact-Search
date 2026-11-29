const assert = require('assert/strict'), {Element, sandbox} = require('./helpers/comparison-dom.cjs');
const candidates = [
    {token:'co',source_type:'companies_office',has_enriched_logo:true,fields:{name:'Example Limited',phone:'123',email:'same@example.com',description:'Enriched description'}},
    {token:'gm',source_type:'google_maps',has_enriched_logo:true,fields:{name:'Example',phone:'456',email:'same@example.com',website_url:'https://example.com',latitude:'-36.8',longitude:'174.7',opening_hours:'{"Mon":"9–5"}'}},
    {token:'gm-2',source_type:'google_maps',fields:{name:'Another match',phone:'789'}}
];
(async () => {
    const env = sandbox(); let state;
    const container = new Element(); container.clientWidth = 320;
    const managed = {name:'Example',description:'Manual description',phone:'',email:'',website_url:'',logo_path:null};
    const matrix = env.ManagedBusinessComparison.mount(container,{mode:'add',managed,matches:candidates,labels:{name:'Business name',phone:'Phone',email:'Email',description:'Description',website_url:'Website'},icons:{companies_office:'/co.svg',google_maps:'/gm.svg'},logoEndpoint:'/logo',onChange:value=>state=value});
    assert.equal(container.querySelectorAll('thead')[0].children[0].children.length,3); // one column per directory, not per candidate
    assert(container.textContent.includes('Managed business (your entries)')); assert(container.textContent.includes('Different value'));
    assert.deepEqual([...matrix.getUnresolved()].sort(),['email','logo_path','phone']); // identical values still need a source choice
    assert.equal(state.selections.website_url,'gm'); assert.equal(state.selections.geocode,'gm'); assert.equal(state.selections.opening_hours,'gm');
    assert(!Object.hasOwn(state.selections,'name')); assert(!Object.hasOwn(state.selections,'description')); assert.equal(matrix.validate(),false);
    assert.equal(container.style.values['--mb-managed-width'],'137px'); assert.equal(container.querySelectorAll('img').filter(img=>img.className==='mb-source-icon').length,2);
    const choose = async (field, token) => { const input = container.querySelectorAll('input').find(n=>n.name.endsWith('-'+field)&&n.value===token); assert(input,field+' '+token);input.checked=true;await input.fire('change'); };
    await choose('phone','co'); await choose('email','gm'); await choose('logo_path','gm'); assert.equal(matrix.validate(),true);
    await choose('description','co'); assert.equal(matrix.getSelections().description,'co');
    await choose('phone','gm'); assert.equal(container.querySelectorAll('input').find(n=>n.name.endsWith('-phone')&&n.value==='co').checked,false);
    matrix.updateManaged({...managed,phone:'Typed manually'},'phone'); assert(!Object.hasOwn(matrix.getSelections(),'phone')); assert(!matrix.getUnresolved().includes('phone'));
    const picker = container.querySelectorAll('select')[0]; picker.value='gm-2'; await picker.fire('change');
    assert.equal(matrix.getCandidates()['gm-2'].fields.name,'Another match'); assert(!matrix.getCandidates().gm); // new record resets invalid choices
    matrix.setBusy(true); assert(container.querySelectorAll('input').every(n=>n.disabled)); matrix.setBusy(false); matrix.destroy();
    console.log('PASS: directory-column matrix, icons, unique-source autofill, required choices including equal values, filled-field preservation, explicit overwrites, record pickers, responsive column widths, and busy controls.');
})().catch(error=>{console.error(error);process.exitCode=1;});
