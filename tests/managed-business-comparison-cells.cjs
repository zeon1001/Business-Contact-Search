const assert = require('assert/strict'), {Element, sandbox} = require('./helpers/comparison-dom.cjs');
(async () => {
    const env = sandbox(), container = new Element();
    const images = [{path:'data/website-media/aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa.png',source_url:'https://example.com/office.png',alt:'Office'}];
    const matches = ['co','gm'].map((token,index) => ({token,source_type:index ? 'google_maps' : 'companies_office',fields:{phone:index ? '456' : '123',business_images:JSON.stringify(images)}}));
    const matrix = env.ManagedBusinessComparison.mount(container,{mode:'add',managed:{phone:'Manual'},matches,labels:{phone:'Phone'},logoEndpoint:'/media'});
    function cell(field, token) {
        return container.querySelectorAll('th,td').find(n => n.children.some(child => child.tagName === 'LABEL' && child.children.some(input => input.name?.endsWith('-'+field) && input.value === token)));
    }
    await cell('phone','gm').fire('click');
    assert.equal(matrix.getSelections().phone,'gm');
    await cell('phone','co').fire('click',{target:new Element('span')});
    assert.equal(matrix.getSelections().phone,'co');
    await cell('phone','').fire('click');
    assert.equal(matrix.getSelections().phone,undefined);
    const source = cell('business_images','gm'), preview = source.querySelectorAll('img')[0];
    assert.equal(preview.src,'/media?kind=image&candidate=gm&index=0');
    assert.equal(preview.alt,'Office');
    assert(!source.textContent.includes(images[0].path));
    assert(!source.textContent.includes(images[0].source_url));
    await source.fire('click',{target:preview});
    assert.equal(matrix.getSelections().business_images,'gm');
    matrix.setBusy(true);
    await cell('business_images','co').fire('click');
    assert.equal(matrix.getSelections().business_images,'gm');
    matrix.setBusy(false);
    await cell('phone','co').fire('click',{target:{closest:() => ({tagName:'INPUT'})}});
    assert.equal(matrix.getSelections().phone,undefined); // native input/label changes select via change, once
    matrix.updateManaged({phone:'Manual',business_images:images});
    assert.equal(cell('business_images','').querySelectorAll('img')[0].src,'/media?kind=image&candidate=co&index=0');
    matrix.destroy();
    const savedContainer = new Element();
    env.ManagedBusinessComparison.mount(savedContainer,{mode:'rescan',managed:{id:'42',business_images:images},matches:[],labels:{},logoEndpoint:'/media'});
    assert.equal(savedContainer.querySelectorAll('img')[0].src,'/media?kind=image&business_id=42&index=0');
    console.log('PASS: whole-cell selection, image-click selection, managed-value retention, busy guards, native controls, and downloaded previews in source/add/rescan columns.');
})().catch(error => {console.error(error);process.exitCode=1;});
