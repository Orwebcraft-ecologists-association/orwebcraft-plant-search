const fs=require('fs'),vm=require('vm'),assert=require('assert/strict'),path=require('path');
class Element {
  constructor(tag='div') {this.tag=tag;this.children=[];this.hidden=false;this.disabled=false;this.textContent='';this.handlers={};this.dataset={};this.classList={toggle(){}};this.isConnected=true;this.value='';this.checked=false}
  append(...items){items.forEach(x=>x.parent=this);this.children.push(...items)}
  replaceChildren(...items){this.children.forEach(x=>x.isConnected=false);this.children=items}
  addEventListener(name,fn){this.handlers[name]=fn}
  setAttribute(){}
  replaceWith(element){if(this.parent){const i=this.parent.children.indexOf(this);this.parent.children[i]=element;element.parent=this.parent;}}
  querySelectorAll(){return []}
  get options(){return this.children}
  getBoundingClientRect(){return {top:500,bottom:540}}
  emit(name){this.handlers[name]?.({preventDefault(){}})}
}
const roles=Object.fromEntries(['search','project','lang','source','browse','search-help','status','results','more','size','auto','pagination','progress'].map(k=>[k,new Element(k)]));
roles.search.elements={q:new Element('input')};
const localeList=JSON.parse(fs.readFileSync(path.join(__dirname,'languages.json'),'utf8')); roles.lang.children=[{value:"auto",textContent:"Browser language (automatic)"},...localeList.map(([value,textContent])=>({value,textContent}))];
roles.source.value='inaturalist';roles.project.value='all';roles.lang.value='en';roles.size.value='50';roles.auto.checked=true;roles.more.hidden=true;roles.pagination.hidden=true;
const root=new Element();root.dataset.endpoint='https://example.test/wp-json/owpn/v1/';root.querySelector=sel=>roles[sel.match(/data-role="([^"]+)"/)?.[1]]||null;
root.querySelectorAll=sel=>sel==='button'?[roles.browse,roles.more]:[];
const eventHandlers={};let now=5000;let failNext=false;let trefleMissing=false;let trefleLimited=false;let calls=[];let wikiRequests=[];let wikiLangs=[];let wikiResponseLanguage=null;let triggerFallback=false;let observedPhotoCallback;let heldLang=null,heldResolve,heldSignal,heldWikiLang=null,heldWikiResolve,heldPhotoLang=null,heldPhotoResolve,heldPhotoSignal;
const context={navigator:{languages:JSON.parse(process.env.TEST_LOCALES||'["he-IL","en-US"]'),language:JSON.parse(process.env.TEST_LOCALES||'["he-IL","en-US"]')[0]},document:{readyState:'complete',hidden:false,querySelectorAll:()=>[root],createElement:tag=>new Element(tag)},window:{innerHeight:800,requestAnimationFrame:fn=>fn(),addEventListener:(event,fn)=>eventHandlers[event]=fn},IntersectionObserver:class{constructor(fn){observedPhotoCallback=fn}observe(){}unobserve(){}},URL,URLSearchParams,FormData,AbortController,Date:class extends Date{static now(){return now}},Intl,console,fetch:async (url,opts)=>{
  const path=url.split('/').pop();const params=Object.fromEntries(opts.body);calls.push({path,...params});
  if(path==='photo'){if(params.lang===heldPhotoLang){heldPhotoLang=null;heldPhotoSignal=opts.signal;await new Promise(resolve=>heldPhotoResolve=resolve);}return {ok:true,json:async()=>({images:[],preferredName:'Mock local common name',namePreference:params.lang})}};
  if(path==='projects')return {ok:true,json:async()=>[]};
  if(path==='wiki'){const items=JSON.parse(params.entries);wikiRequests.push(items.length);wikiLangs.push(params.lang);
    const language=wikiResponseLanguage||params.lang;if(params.lang===heldWikiLang){heldWikiLang=null;await new Promise(resolve=>heldWikiResolve=resolve);}return {ok:true,json:async()=>({items:items.map(item=>({name:item.name,language,title:'Localized article for '+item.name,url:'https://'+language+'.wikipedia.org/wiki/'+encodeURIComponent(item.name)}))})}}
  if(path==='trefle'&&trefleMissing)return {ok:false,json:async()=>({message:'Trefle is not connected yet.'})};
  if(path==='inaturalist'||path==='search'||path==='trefle'){
    if(params.lang===heldLang){heldLang=null;heldSignal=opts.signal;await new Promise(resolve=>heldResolve=resolve);}
    if(failNext){failNext=false;return {ok:false,json:async()=>({message:'Mock rate limit'})}}
    const size=Number(params.size),page=Number(params.page),first=path==='inaturalist'?Number(params.after):(page-1)*size;
    const items=Array.from({length:size},(_,i)=>({name:'Plant '+(first+i+1),photoToken:'mock',source:path==='trefle'?'Trefle':path,names:path==='trefle'?['English common name']:[],plantnet:'https://identify.plantnet.org/species/'+(first+i+1),trefleId:path==='trefle'?first+i+1:undefined,trefle:path==='trefle'?'https://trefle.io/explore/species/plant-'+(first+i+1):'',inaturalist:path==='inaturalist'?'https://www.inaturalist.org/taxa/'+(first+i+1):''}));
    return {ok:true,json:async()=>({items,more:!(path==='trefle'&&trefleLimited),limited:path==='trefle'&&trefleLimited,languageFallback:path==='search'&&triggerFallback,total:path==='inaturalist'?285852:path==='trefle'?450000:undefined,nextCursor:first+size})};
  }
  throw Error('unexpected endpoint '+path);
}};
vm.createContext(context);
vm.runInContext(fs.readFileSync(path.join(__dirname,'../orwebcraft-plantnet-search/language-core/language-core-1.6.0-beta.1.js'),'utf8'),context);
vm.runInContext(fs.readFileSync(path.join(__dirname,'../orwebcraft-plantnet-search/plant-search-1.6.0-beta.1.js'),'utf8'),context);
const settle=async()=>{for(let i=0;i<6;i++)await new Promise(resolve=>setImmediate(resolve));};
const scroll=async()=>{now+=2000;eventHandlers.scroll();await settle()};
(async()=>{
  await settle(); assert.equal(roles.lang.value,"auto");assert.equal(calls.find(c=>c.path==="inaturalist").lang,process.env.TEST_EXPECTED||"he");assert.equal(calls.find(c=>c.path==="projects").lang,process.env.TEST_EXPECTED||"he");assert.match(roles.lang.children[0].textContent,/Browser language/);assert(wikiLangs.includes(process.env.TEST_EXPECTED||"he")); assert.equal(roles.results.children.length,50);assert.match(roles.status.textContent,/50 of 285,852/);assert.equal(calls.find(c=>c.path==='inaturalist').size,'50');
  await scroll();assert.equal(roles.results.children.length,100);assert.equal(calls.filter(c=>c.path==='inaturalist').at(-1).after,'50');
  roles.auto.checked=false;await scroll();assert.equal(roles.results.children.length,100);
  roles.more.emit('click');await settle();assert.equal(roles.results.children.length,150);
  roles.source.value='plantnet';roles.source.emit('change');await settle();assert.equal(roles.results.children.length,50);assert.equal(calls.filter(c=>c.path==='search').at(-1).page,'1');
  roles.size.value='100';roles.size.emit('change');await settle();assert.equal(roles.results.children.length,100);assert.equal(calls.filter(c=>c.path==='search').at(-1).size,'100');
  roles.auto.checked=true;await scroll();assert.equal(roles.results.children.length,200);assert.equal(calls.filter(c=>c.path==='search').at(-1).page,'2');
  failNext=true;await scroll();assert.equal(roles.results.children.length,200);assert.match(roles.status.textContent,/Automatic loading paused/);
  const before=calls.filter(c=>c.path==='search').length;await scroll();assert.equal(calls.filter(c=>c.path==='search').length,before);
  roles.more.emit('click');await settle();assert.equal(roles.results.children.length,300);assert.equal(calls.filter(c=>c.path==='search').at(-1).page,'3');
  roles.size.value='20';roles.size.emit('change');await settle();assert.equal(roles.results.children.length,20);
  roles.search.elements.q.value='olive';roles.browse.emit('click');await settle();assert.equal(roles.search.elements.q.value,'');assert.equal(calls.filter(c=>c.path==='search').at(-1).q,'');
  trefleMissing=true;roles.source.value='trefle';roles.source.emit('change');await settle();assert.match(roles.status.textContent,/Trefle is not connected/);assert.equal(roles.results.children.length,0);
  trefleMissing=false;roles.browse.emit('click');await settle();assert.equal(roles.results.children.length,20);assert.match(roles.status.textContent,/20 of 450,000 Trefle/);
  assert.equal(calls.filter(c=>c.path==='trefle').at(-1).page,'1');
  roles.size.value='50';roles.size.emit('change');await settle();assert.equal(roles.results.children.length,50);assert.equal(calls.filter(c=>c.path==='trefle').at(-1).size,'50');
  await scroll();assert.equal(roles.results.children.length,100);assert.equal(calls.filter(c=>c.path==='trefle').at(-1).page,'2');
  roles.size.value='100';roles.size.emit('change');await settle();assert.equal(roles.results.children.length,100);
  roles.search.elements.q.value='olive';roles.search.emit('submit');await settle();assert.equal(calls.filter(c=>c.path==='trefle').at(-1).q,'olive');assert.equal(calls.filter(c=>c.path==='trefle').at(-1).page,'1');
  trefleLimited=true;roles.more.emit('click');await settle();assert.match(roles.status.textContent,/Trefle paging limit reached/);assert.equal(roles.more.hidden,true);
  roles.source.value='inaturalist';roles.source.emit('change');await settle();assert.equal(roles.results.children.length,100);
  const links=el=>[...(el.href?[el.href]:[]),...(el.children||[]).flatMap(links)];
  assert.equal(localeList.length,68);
  roles.lang.value='de';roles.lang.emit('change');await settle();assert.equal(calls.filter(c=>c.path==='inaturalist').at(-1).lang,'de');assert(wikiLangs.includes('de'));assert(links(roles.results.children[0]).some(x=>x.startsWith('https://de.wikipedia.org/')));
  roles.lang.value='ja';roles.lang.emit('change');await settle();assert(links(roles.results.children[0]).some(x=>x.startsWith('https://ja.wikipedia.org/')));
  wikiResponseLanguage='en';roles.lang.value='he';roles.lang.emit('change');await settle();assert(links(roles.results.children[0]).some(x=>x.startsWith('https://en.wikipedia.org/')));assert(links(roles.results.children[0]).some(x=>x.startsWith('https://he.wikipedia.org/')));
  wikiResponseLanguage='xx';roles.lang.value='ar';roles.lang.emit('change');await settle();assert(links(roles.results.children[0]).some(x=>x.startsWith('https://ar.wikipedia.org/')));assert(!links(roles.results.children[0]).some(x=>x.startsWith('https://xx.wikipedia.org/')));
  wikiResponseLanguage=null;triggerFallback=true;roles.source.value='plantnet';roles.source.emit('change');await settle();assert.match(roles.status.textContent,/Pl@ntNet common names use English/);
  trefleLimited=false;roles.source.value='trefle';roles.source.emit('change');await settle();roles.lang.value='ru';roles.lang.emit('change');await settle();assert.equal(calls.filter(c=>c.path==='trefle').at(-1).lang,'ru');assert(links(roles.results.children[0]).some(x=>x.startsWith('https://ru.wikipedia.org/')));
  roles.lang.value="auto";roles.lang.emit("change");await settle();assert.equal(calls.filter(c=>c.path==="trefle").at(-1).lang,process.env.TEST_EXPECTED||"he");const card=roles.results.children[0]; const walk=el=>[el,...(el.children||[]).flatMap(walk)]; assert(walk(card).some(x=>x.textContent.startsWith('Wikipedia title: Localized article'))); const photo=walk(card).find(x=>x.owpnPhotoJob); assert(photo); observedPhotoCallback([{isIntersecting:true,target:photo}]); await settle(); if ((process.env.TEST_EXPECTED||'he')!=='en'){assert(walk(card).some(x=>x.textContent==='iNaturalist name: Mock local common name'));assert.equal(calls.filter(c=>c.path==='photo').at(-1).lang,process.env.TEST_EXPECTED||'he');} assert(wikiRequests.every(n=>n<=20));
  heldLang='fr';roles.lang.value='fr';roles.lang.emit('change');await settle();assert(heldResolve);assert.equal(roles.lang.disabled,false);
  roles.lang.value='de';roles.lang.emit('change');await settle();assert(heldSignal.aborted);const latest=roles.results.children[0];assert(links(latest).some(x=>x.startsWith('https://de.wikipedia.org/')));
  heldResolve();await settle();assert.equal(roles.results.children[0],latest);assert(!links(latest).some(x=>x.startsWith('https://fr.wikipedia.org/')));
  heldWikiLang='fr';roles.lang.value='fr';roles.lang.emit('change');await settle();assert(heldWikiResolve);
  roles.lang.value='ar';roles.lang.emit('change');await settle();const current=roles.results.children[0];assert(links(current).some(x=>x.startsWith('https://ar.wikipedia.org/')));
  heldWikiResolve();await settle();assert.equal(roles.results.children[0],current);assert(!links(current).some(x=>x.startsWith('https://fr.wikipedia.org/')));
  heldPhotoLang='ar';const oldSlot=walk(current).find(x=>x.owpnPhotoJob);assert(oldSlot);observedPhotoCallback([{isIntersecting:true,target:oldSlot}]);await settle();assert(heldPhotoResolve);
  roles.lang.value='he';roles.lang.emit('change');await settle();assert(heldPhotoSignal.aborted);const newCard=roles.results.children[0];
  heldPhotoResolve();await settle();assert(!walk(current).some(x=>x.textContent==='iNaturalist name: Mock local common name'));assert.equal(roles.results.children[0],newCard);
  console.log('PASS: stale catalog, Wikipedia and photo/name responses ignored; language remains available while catalog loads.');
  console.log('PASS: 68 language choices, language changes, Wikipedia locale routing, English fallback, untrusted locale rejection; three catalogs, Trefle missing-token handling, search, paging and cap; sizes 20/50/100; cursor/page pagination; auto-scroll; disabled auto; failed-request pause and manual retry; Browse all reset; Wikipedia batches <=20.');
})().catch(e=>{console.error(e);process.exitCode=1});
