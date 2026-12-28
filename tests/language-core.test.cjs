const test=require('node:test'),assert=require('node:assert/strict');
const {createLanguagePolicy,createLatestRequest}=require('../orwebcraft-plantnet-search/language-core');
const locales=require('./languages.json');
const name='Olea europaea';
const article=(language='he',overrides={})=>({name,language,url:'https://'+language+'.wikipedia.org/wiki/Olea_europaea',title:'Olive tree',...overrides});
test('all 68 supported choices and browser language normalization',()=>{
  assert.equal(locales.length,68);
  for(const [code,label] of locales){const p=createLanguagePolicy(locales,[code+'-XX']);assert.equal(p.resolve('auto'),code);assert.equal(p.label('auto'),label.trim());assert.equal(p.host(code),code+'.wikipedia.org');}
  for(const [pref,expected] of [['iw-IL','he'],['in-ID','id'],['nb-NO','no'],['nn-NO','no'],['fil-PH','tl'],['zh-Hant-TW','zh'],['pt_BR','pt']])assert.equal(createLanguagePolicy(locales,[pref]).browser,expected);
  assert.equal(createLanguagePolicy(locales,['xx','ar-EG','en']).browser,'ar');
  assert.equal(createLanguagePolicy(locales,['unknown']).browser,'en');
  assert.equal(createLanguagePolicy(locales,['he']).resolve('malicious.example'),'en');
});
test('selected-language search and explicit English fallback',()=>{
  const p=createLanguagePolicy(locales,['he-IL']);
  const w=p.wikipedia(name,'auto',article('en'));
  assert.equal(w.primary.language,'he');assert.equal(w.primary.kind,'search');assert.equal(w.fallback.language,'en');assert.equal(w.title,'');
  const l=p.wikipedia(name,'auto',article('he',{title:'זית אירופי'}));
  assert.equal(l.primary.kind,'article');assert.equal(l.title,'זית אירופי');assert.equal(l.fallback,null);
  assert.equal(p.wikipedia(name,'en',article('en')).primary.kind,'article');
});
test('reject mismatched species, locale, and unsafe URLs',()=>{
  const p=createLanguagePolicy(locales,['he']);
  for(const record of [article('he',{name:'Quercus robur'}),article('ar'),article('he',{url:'http://he.wikipedia.org/wiki/Olea'}),article('he',{url:'https://he.wikipedia.org.evil.test/wiki/Olea'}),article('he',{url:'https://name@he.wikipedia.org/wiki/Olea'}),article('he',{url:'https://he.wikipedia.org:444/wiki/Olea'}),article('he',{url:'https://he.wikipedia.org/wiki/Special:Search'})]){
    const w=p.wikipedia(name,'he',record);assert.equal(w.primary.kind,'search');assert.equal(w.fallback,null);
  }
});
test('name provenance and Unicode-aware duplicate suppression',()=>{
  const p=createLanguagePolicy(locales,['fr']);
  const item={name,full:name+' L.',source:'Trefle',names:[name,'Olive tree','Olivier','Olivier',name+' L.']};
  const r=p.sourcedNames(item,'fr',{namePreference:'fr',preferredName:'Olivier',wiki:p.wikipedia(name,'fr',article('fr',{title:'OLIVIER'}))});
  assert.deepEqual(r,[{text:'Olivier',source:'iNaturalist',kind:'preferred'},{text:'Olive tree',source:'Trefle',kind:'catalog'}]);
  assert.deepEqual(p.sourcedNames(item,'he',{namePreference:'fr',preferredName:'Not selected',wiki:p.wikipedia(name,'he',article('en'))}).map(x=>x.text),['Olive tree','Olivier']);
});
test('request identity and cancel remain correct when transport ignores abort',()=>{
  const gate=createLatestRequest(),old=gate.begin(),next=gate.begin();
  assert.equal(old.signal.aborted,true);assert.equal(old.isCurrent(),false);assert.equal(next.isCurrent(),true);
  gate.release(old);assert.equal(next.isCurrent(),true);gate.cancel();assert.equal(next.signal.aborted,true);assert.equal(next.isCurrent(),false);
});
