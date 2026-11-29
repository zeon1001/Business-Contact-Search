const assert=require('assert/strict'),{Element,sandbox}=require('./helpers/comparison-dom.cjs');
const env=sandbox(),labels={website_url:'Website'};
for(const value of ['No Website',' no website ','NO WEBSITE','https://No Website']){
    assert.equal(env.ManagedBusinessComparison.values({fields:{website_url:value}},labels).website_url,undefined);
}
const matches=[{token:'co',source_type:'companies_office',fields:{website_url:'example.com'}},{token:'gm',source_type:'google_maps',fields:{website_url:'other.example.com'}}];
const matrix=env.ManagedBusinessComparison.mount(new Element(),{mode:'add',managed:{website_url:'manual.example.com'},matches,labels});
matrix.updateManaged({website_url:''},'website_url');assert.equal(matrix.validate(),true);assert.equal(Object.keys(matrix.getSelections()).length,0,'A manual clear must not repopulate');
const persisted=env.ManagedBusinessComparison.mount(new Element(),{mode:'rescan',managed:{website_url:null,field_state:[{field_name:'website_url',origin:'manual',refresh_policy:'manual_only'}]},matches,labels});
assert.equal(persisted.validate(),true);assert.equal(Object.keys(persisted.getSelections()).length,0,'Persisted manual blanks must stay blank');
console.log('PASS: website placeholders excluded and manual blanks preserved across comparison updates and rescans.');
