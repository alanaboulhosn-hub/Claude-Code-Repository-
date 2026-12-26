// The taste quiz on the shop: opens in a panel over the page, from the button at the bottom left.
// boot(data) runs once, on the first click. Everything lives in a shadow root, so the page's styles and the quiz's
// never touch. data: {css,pics,candies,me,saved,preview,in,account,own,api,nonce} (see fika-quiz.php).
import {onShelf,product,money,wt,ready,price,count,diets,note,blank,valid,ranked,ladder,odds,fits,offer,closest} from './mix.js';
import {flavors,labels,answers} from './palate.js';
import {madeUp,leanings,lastBag,timesHad,freshTaste,learn,nextRank,usual,soldOut} from './next.js';
import {SITE} from './data.js';
const PICS=SITE.pics;
const host=document.createElement('div');host.id='fkqz';
const root=host.attachShadow({mode:'open'});
root.innerHTML=`<style>${SITE.css}</style><div class="veil" data-do="shut"></div>
<section class="quiz" role="dialog" aria-modal="true" aria-label="Help me choose">
${SITE.preview?'<div class="prev"></div>':''}
<div class="frame"><div class="scroller"><main tabindex="-1"></main></div>
<button class="shut" data-do="shut" aria-label="Close"></button>
<div class="veil2" data-do="close" hidden></div><section class="dlg" role="dialog" aria-modal="true" aria-labelledby="dlg-title" tabindex="-1" hidden></section>
<div class="toast" role="status"></div></div></section>`;
const $=sel=>root.querySelector(sel);
const main=$('main'),scroller=$('.scroller');
const paths={
 bag:'M4 8h16l1 13H3L4 8zM8 9V6a4 4 0 1 1 8 0v3',
 person:'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M3 21c0-5 4-8 9-8s9 3 9 8',
 truck:'M2 17V5h12v12h-4m-4 0H2m12 0h1m4 0h3v-5l-3-4h-5m4 0v4h4M10 17a2 2 0 1 1-4 0 2 2 0 1 1 4 0m9 0a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
 shine:'M10 2Q9 11 2 12q7 1 8 10 1-9 8-10-7-1-8-10ZM19 2v6m-3-3h6',
 menu:'M3 6h18M3 12h18M3 18h13',check:'m5 12 5 5 10-10',close:'m5 5 14 14M5 19 19 5',plus:'M4 12h16m-8-8v16',minus:'M4 12h16',
 swap:'M20 10a8 8 0 0 0-14-3L4 9m0-5v5h5M4 14a8 8 0 0 0 14 3l2-2m0 5v-5h-5',
 plant:'M12 21c0-9 7-13 7-13m-7 8c-2-9 4-12 10-13 0 8-1 13-10 13zm-1 1C3 17 3 12 2 8c4 0 8 2 9 9z',
 wheat:'m2 2 20 20M4 20l6-6m6-6 3-3m-5 1q0-4 7-4-1 7-5 7m-4 7c-5 2-8 0-8-6 3 0 5 1 5 4m-1 3q2 5 9 3',
 heart:'M12 21 4 13C-3 6 6-2 12 6c6-8 15 0 8 7z'
};
const icon=k=>`<svg class="ic" viewBox="0 0 24 24" fill="none" aria-hidden="true" stroke="currentColor" stroke-width="${k==='check'?3:1.8}" stroke-linejoin="round" stroke-linecap="round"><path d="${paths[k]}"/></svg>`;
const photo=(id,c='')=>`<img class="photo ${c}" src="${product(id).img}" alt="" draggable="false">`;
const cell=(id,c='')=>`<img class="cell ${c}" src="${PICS}${id}.webp" alt="" draggable="false">`;
const tag=(t,sub='')=>`<b class="tag">${t}${sub?'<small>'+sub+'</small>':''}</b>`;
const tray=(bins,cols,label,cl='')=>`<div class="tray c${cols} ${cl}" role="group" aria-label="${label}">${bins.join('')}</div>`;
const bin=(key,val,sel,name,pics,sub='',cl='')=>`<button class="bin ${cl}" ${action(key,val,sel)}>${pics}${tag(name,sub)}</button>`;
const tagbtn=(key,value,sel,label,cl='')=>`<button class="tagbtn ${cl}" ${action(key,value,sel)}>${label}</button>`;
const checkrow=(key,value,sel,t,sub='')=>`<button class="checkrow" ${action(key,value,sel)}>${tick}<span><b>${t}</b>${sub?`<span>${sub}</span>`:''}</span></button>`;
const part2=(t,inner,hint='')=>`<div class="part"><h2>${t}</h2>${hint?`<p class="hint">${hint}</p>`:''}${inner}</div>`;
// one page of the quiz: words and controls on the left, the tray on the right; one column on a phone
const sheet=({cl='',back='',count='',ask,stage='',more='',go=''})=>`<section class="counter ${cl}"><div class="page">
 <div class="top">${back}<span>${count}</span></div><div class="ask">${ask}</div><div class="stage">${stage}</div><div class="more">${more}</div><div class="go"><div role="alert" class="error"></div>${go}</div></div></section>`;
const tick=`<span class="tick">${icon('check')}</span>`;
const action=(key,value='',active)=>`data-do="${key}" data-key="${value}" ${active!=null?'aria-pressed="'+active+'"':''}`;
const btn=(k,txt,cl='primary',v)=>`<button class="${cl}" ${action(k,v)}>${txt}</button>`;
const ext=(url,txt,rest='')=>`<a href="${url}" target="_blank" rel="noopener" ${rest}>${txt}</a>`;
$('.shut').innerHTML=icon('close');
const tastes={sweet:'Sweet only',sour:'Sour only',both:'A bit of both'};
// me: the logged-in customer's own delivered orders. who: whose bags the returning version uses.
const me=SITE.me&&SITE.me.orders.length?SITE.me:null;
let who=me||madeUp,page=me?'returning':'quiz';
let step=1,a=blank(),bag=[],added=false,timer;
let part=1,mine=startTaste(),own={skip:[],chosen:[]},allRows=false;
// plan: the ladder of candies, surest first (mix.js). size: how many 100 g of it they want.
let plan=null,size=0,moved=false;
const mix=()=>plan.steps.slice(0,size);
// what they told us before (saved with their account)
function startTaste(){
 const t=freshTaste(),s=me&&who===me&&SITE.saved;
 return s?{...t,...s,rated:{...s.rated},keep:{...s.keep}}:t;
}
let saving;
function keepTaste(){
 if(!me||who!==me)return;
 clearTimeout(saving);
 saving=setTimeout(()=>fetch(SITE.api+'/taste',{method:'POST',credentials:'same-origin',keepalive:true,headers:{'Content-Type':'application/json','X-WP-Nonce':SITE.nonce},body:JSON.stringify(mine)}).catch(()=>{}),700);
}

// ---- the shop's own bag (localStorage, shared with every shop page) ----
const KEY='fika_bag_v1';
function shopBag(){
 try{const s=JSON.parse(localStorage.getItem(KEY)||'null');if(s)return {bag:s.bag||{},meta:s.meta||{}}}catch{}
 return {bag:{},meta:{}};
}
// the shop bag as the quiz counts it: one entry per 100 g, or per Ready Mix bag
function syncBag(){
 bag=[];
 for(const [k,g] of Object.entries(shopBag().bag)){
  const m=/^(r?)w(\d+)$/.exec(k),p=m&&product(Number(m[2]));
  if(p)for(let n=Math.round(g/(m[1]?500:100));n>0;n--)bag.push(p.id);
 }
}
function add(ids){
 syncBag();
 if(!valid(bag,ids)){toast('That would go over the limit for one of these sweets.');return false;}
 const s=shopBag();
 for(const id of ids){
  const p=product(id),big=ready(p),k=(big?'rw':'w')+id;
  s.bag[k]=(Number(s.bag[k])||0)+(big?500:100);s.meta[k]={name:p.shop,price:p.price/(big?500:100)};
 }
 try{localStorage.setItem(KEY,JSON.stringify(s))}catch{toast('Your browser didn’t let us save the bag.');return false;}
 syncBag();
 window.dispatchEvent(new CustomEvent('fikabag',{detail:'quiz'}));
 if(!SITE.preview)try{window.fikaTrack?.('AddToCart',{value:ids.reduce((v,id)=>v+product(id).price,0)/100,currency:'USD',content_name:'Help me choose',content_ids:unique(ids).map(String)})}catch{}
 return true;
}
// another page of the shop (in the private preview, with its key)
const visit=url=>{const u=new URL(url,location.href);if(SITE.k)u.searchParams.set('fika_quiz_preview',SITE.k);location.href=u};
// the shop's bag drawer, or the bag page where there is no drawer
function openBag(){
 const link=document.querySelector('.fika-cart');
 if(document.getElementById('mxDrawer')&&link){shut();link.click();}
 else visit(SITE.own+'?bag=open');
}

const title=(t,sub)=>`<h1>${t}</h1><p class="intro">${sub}</p>`;
const mixCells={sweet:[109,106,99],sour:[122,112,116],both:[103,'mix-both',113]};
// ---- three questions, one tap each ----
const tell={sweet:'Soft, fruity and mellow',sour:'Give me that zing',both:'Sweet with a sour kick'};
const options=q=>q==='taste'?['sweet','both','sour'].map(key=>({key,name:tastes[key],tell:tell[key],ids:mixCells[key]})):answers(q,offer(a,bag));
const asked={taste:['Sweet or sour?','Three quick taps and we’ll fill your bag.'],texture:['Which texture?','What do you like to bite into?'],flavor:['Which flavour?','Last one, then your mix is ready.']};
// a question with one answer left on the shelf is not worth asking
const DONE=9;
const asks=()=>['taste','texture','flavor'].filter(q=>q==='taste'||!a.taste||options(q).length>1);
function question(){
 const q=asks()[step-1],all=options(q),n=Math.max(3,all.length);
 return sheet({cl:'q',back:step>1?backLink('back'):'',count:'Question '+step+' of '+asks().length,ask:title(...asked[q]),
 stage:tray(all.map(o=>bin(q,o.key,a[q]===o.key,o.name,Array.from({length:n},(_,i)=>cell(o.ids[i%o.ids.length])).join(''),o.tell,'row')),n,asked[q][0]),
 more:step>1||SITE.in?'':`<p class="info">Ordered before? <a href="${SITE.account}">Log in</a> and we’ll start from your last bag.</p>`,
 go:'<div class="small">'+(step>1?btn(q,'I like them all','link','any'):(me?btn('person','Start from my last bag','link','returning'):'')+btn('own','I’ll pick my own','link'))+'</div>'});
}
// one tap: the next question, or the mix
function choose(q,v){
 if(a[q]!==v){a={...a,[q]:v,skip:[],chosen:[]};moved=false;}
 if(!offer(a,bag).length)return problem('There’s nothing on the shelf for that right now. Try another one.');
 const list=asks();
 for(const k of ['texture','flavor'])if(!list.includes(k)||a[k]!=='any'&&!options(k).some(o=>o.key===a[k]))a[k]=''; // sold out for this taste: ask again
 const next=list[list.indexOf(q)+1];
 if(!next&&!fill())return problem('There’s nothing on the shelf for that right now. Try another one.');
 step=next?list.indexOf(next)+1:DONE;render();
}
const listWords=items=>new Intl.ListFormat('en').format(items);
const backLink=(k,v)=>`<button class="backlink" ${action(k,v)}><svg viewBox="0 0 8 12" aria-hidden="true"><path d="M6.500 1.500 2 6l4.500 4.500" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>Back</button>`;
const pork=p=>p.tags.includes('pork-gelatin')?'<span class="pork">Pork gelatin</span>':'';
const line=(p,sub)=>`${photo(p.id)}<span class="desc"><b>${p.name}</b><span>${sub}</span>${pork(p)}</span>`;
const unique=ids=>Array.from(new Set(ids));

// ---- the mix, and how much of it ----
// the candies on show: the ones we suggest, and more of them once they ask for more
const onShow=()=>unique(plan.steps.slice(0,Math.max(size,plan.size)));
function mixTray(isNew){
 const list=onShow(),rest=(4-list.length%4)%4;
 const bins=list.map(id=>`<span class="bin ${isNew(id)?'isnew':''}" data-id="${id}">${cell('empty','under')}${cell(id)}<b class="tag"></b></span>`);
 for(let i=0;i<rest;i++)bins.push(`<span class="bin">${cell('empty')}${i===rest-1?'<span class="card"><i>Fika</i><span></span></span>':''}</span>`);
 return tray(bins,4,'Your mix','mix');
}
const receipt=sub=>`<div class="receipt">${onShow().map(id=>{const p=product(id);
 return `<div class="mixrow" data-id="${id}"><div><b>${p.name}</b><span>${sub(id)}</span>${pork(p)}</div><b class="g"></b><button class="link swap" ${action('swap',id)} aria-label="Swap ${p.name}">Swap</button></div>`}).join('')}</div>`;
// the slider and the box to type in
const at=n=>plan.steps.length>1?(n-1)/(plan.steps.length-1):0;
const amount=()=>{
 const max=plan.steps.length,pick=at(plan.size);
 return `<div class="amount"><label for="kg">How much candy?</label><span class="kg"><input id="kg" type="text" inputmode="decimal" autocomplete="off" enterkeyhint="done" aria-describedby="kgs"><span id="kgs">kg</span></span>
 <div class="slide"><input type="range" min="1" max="${max}" step="1" aria-label="How much candy?" ${max>1?'':'disabled'}><i style="--at:${pick}"></i></div>
 <div class="ends" aria-hidden="true"><span>100 g</span>${pick>.17&&pick<.8?`<span class="ours" style="--at:${pick}">Our pick</span>`:''}<span>${wt(max)}</span></div>
 <p class="note" role="status"></p></div>`;
};
const short=id=>product(id).name.replace('BUBS ','').replace(' (Mini)','');
const names=ids=>short(ids[0])+(ids.length>1?' and '+(ids.length-1)+' more':'');
let subOf=()=>'',newTo=()=>false,shown=0;
// put the amount on the page: which candies are in, their weights, the price. Runs on every move of the slider.
function paint(typing=false){
 if(!plan||!main.querySelector('.amount'))return;
 const ids=mix(),show=onShow();
 if(show.length!==shown){shown=show.length;main.querySelector('.stage').innerHTML=mixTray(newTo);main.querySelector('.receipt').outerHTML=receipt(subOf);}
 for(const id of show){
  const n=count(ids,id),b=main.querySelector(`.bin[data-id="${id}"]`),row=main.querySelector(`.mixrow[data-id="${id}"]`);
  b.classList.toggle('out',!n);
  const t=n?[n>1?wt(n):'',newTo(id)?'<small>New</small>':''].join(''):'';
  if(b.lastChild.innerHTML!==t)b.lastChild.innerHTML=t;
  row.hidden=!n;row.querySelector('.g').textContent=wt(n);
  row.querySelector('.swap').hidden=!swaps(id).length;
 }
 const card=main.querySelector('.card span');if(card)card.textContent=wt(size);
 const range=main.querySelector('[type=range]'),box=main.querySelector('#kg');
 range.value=size;range.style.setProperty('--at',at(size));range.setAttribute('aria-valuetext',wt(size)+', '+price(ids));
 if(!typing)box.value=size/10;
 main.querySelector('.go .primary').textContent='Add '+wt(size)+' to bag · '+price(ids);
 const now=unique(ids),was=unique(plan.steps.slice(0,plan.size)),out=was.filter(id=>!now.includes(id)),more=now.filter(id=>!was.includes(id));
 main.querySelector('.note').textContent=out.length?'Taken out: '+names(out.reverse())+'.':more.length?'Added: '+names(more)+'.':size<plan.size?'Less '+short(ids.at(-1))+'.':size>plan.size?'More of your surest picks.':'Want less? Our least sure picks go first.';
}
function resize(n,typing){
 n=Math.max(1,Math.min(plan.steps.length,n));
 if(n!==size){size=n;moved=true;}
 paint(typing);
}
// "1.2", "1,2 kg", "800 g" and "800" all work; to the nearest 100 g
function typed(text){
 const m=/^\s*(\d*[.,]?\d+|\d+[.,]?)\s*(kg|kilo\w*|g|gr|gram\w*)?\s*$/i.exec(text);
 if(!m)return 0;
 const v=parseFloat(m[1].replace(',','.')),grams=m[2]?/^g/i.test(m[2]):v>=50;
 return Math.round(grams?v/100:v*10);
}
// candies that could take another one's place: the surest that are not in the mix
const swaps=id=>{const ids=mix();return plan.ids.filter(i=>i!==id&&!ids.includes(i));};
function swap(id){
 panel('Swap '+product(id).name,`<p class="hint">Pick what you’d like instead. It’ll be the last to go if you make your mix smaller.</p>
 <div class="scroll">${swaps(id).map(i=>`<button class="line" ${action('replace',id+','+i)}>${line(product(i),(newTo(i)?'<em class="fresh">New to you</em> ':'')+subOf(i))}<span class="link">Choose</span></button>`).join('')}</div>
 ${unique(mix()).length>1?`<div class="dlg-end">${btn('leave','Just take it out','link',id)}</div>`:''}`);
}
// work out the mix again; an amount they chose themselves is kept
function fill(){
 const back=page==='returning',t=back&&learned();
 const start=back?usual(who,SITE.start):SITE.start,ids=back?nextRank(t,mine,who,start,own,bag):ranked(a,bag);
 if(!ids.length)return false;
 plan=ladder(ids,start,bag,(back?own:a).chosen,back?[]:closest(a,ids));
 size=moved?Math.max(1,Math.min(size,plan.steps.length)):plan.size;shown=onShow().length;
 newTo=back?id=>t.picks.length>0&&!t.known.includes(id):()=>false;
 const picked=(back?own:a).chosen;
 const liked=back?[]:[...ids].sort((x,y)=>odds(y,a.taste)-odds(x,a.taste)).slice(0,5);
 const why=id=>({5:'Your flavour and texture',3:'Your flavour',2:'Your texture'})[fits(a,id)]||(liked.includes(id)?'Customer favourite':'');
 subOf=id=>picked.includes(id)?'You swapped this in':back?because(t,id):(why(id)?`<em class="why">${why(id)}</em> · `:'')+note[id];
 return true;
}
const listHead=(extra='')=>`<div class="head"><h2>In your mix</h2>${extra||'<span>Best match first</span>'}</div>`;
const allergy=rules=>`<p class="info">${rules.some(d=>d==='vegan'||d==='gelatin-free')?'':'<b>Some picks may contain pork gelatin.</b> '}We go by Fika’s product labels. For allergies, check with ${ext('https://wa.me/96179411565','Fika')} before ordering.</p>`;
function result(){
 const kind={sweet:'Sweet',sour:'Sour',both:'Sweet and sour'}[a.taste],said=['texture','flavor'].flatMap(q=>options(q).filter(o=>o.key===a[q]).map(o=>o.name.toLowerCase().replace('&','and')));
 return sheet({cl:'done',back:backLink('back'),count:'Picked for you',ask:title('Your Fika mix',said.length?[kind,...said].join(', ')+'. Your best matches come first.':'The '+kind.toLowerCase()+' candies our customers choose most.'),stage:mixTray(newTo),
 more:listHead()+receipt(subOf)+part2('Only sweets labelled',`<div class="tags" role="group" aria-label="Required labels">${Object.entries(diets).map(([k,name])=>tagbtn('diet',k,a.rules.includes(k),name)).join('')}</div>`)+allergy(a.rules),
 go:'<div class="fill">'+amount()+btn('addMix','','primary wide')+'</div>'});
}
const quiz=()=>step===DONE?result():question();

// ---- returning customers ----
const rateWords={love:['heart','Loved it'],fine:['check','Fine'],no:['close','Not again']};
const learned=()=>learn(who,mine);
const nthOrder=n=>n===1?'You’ve ordered once':n===2?'You’ve ordered twice':'You’ve ordered '+n+' times';
function rateRow(id){
 const p=product(id);
 return `<div class="rate">${ready(p)?`<span class="bin whole">${cell({96:'mix-sweet',95:'mix-sour',94:'mix-both'}[id])}</span>`:'<span class="bin">'+cell(id)+'</span>'}<div class="say"><b>${p.name}</b><span>${ready(p)?'500 g Ready Mix':note[id]}</span>${pork(p)}
 <div class="seg" role="group" aria-label="${p.name}">${Object.entries(rateWords).map(([k,[,t]])=>`<button class="${k}" ${action('rate',id+','+k,mine.rated[id]===k)}>${t}</button>`).join('')}</div></div></div>`;
}
function rateStep(){
 const all=lastBag(who),list=all.length>9&&!allRows?all.slice(0,8):all; // a big bag: the eight they had most of first
 const n=all.filter(id=>mine.rated[id]).length;
 return {count:'Your last bag',ask:title('How was your mix?','Tell us about your '+who.orders.at(-1).day+' bag. Your next mix learns from it.'),
 stage:`<div class="rating">${list.map(rateRow).join('')}${list.length<all.length?`<p class="under">${btn('allrows','Show the other '+(all.length-list.length),'link')}</p>`:''}</div>`,
 go:btn('part',n?'See my next mix':'Skip to my next mix',n?'primary wide':'secondary wide',3)+'<div class="small">'+btn('person','Start from scratch instead','link','quiz')+'</div>'};
}
function tasteStep(){
 const t=learned(),only=t.lean==='sweet'||t.lean==='sour';
 const best=t.picks.slice(0,6);
 const open=Object.keys(flavors).filter(f=>flavors[f].some(i=>onShelf(product(i))&&(!only||product(i).kind===t.lean))||t.likes.includes(f));
 const bags=who.orders.length>1?'your bags tell':'your bag tells';
 return {count:'Your taste',back:backLink('part',3),
 ask:title('Your taste so far',best.length?nthOrder(who.orders.length)+'. This is what '+bags+' us. Change anything that’s off.':'You’ve had our '+product(t.mixes[0]).name+'. Tell us which flavours you like and we’ll pick candy by candy.'),
 stage:best.length?`<p class="count"><b>Your favourites.</b> Tap one to leave it out of your next mix.</p>`+tray(best.map(({id})=>{
  const p=product(id),on=t.favourites.some(f=>f.id===id);
  return bin('keep',id,on,p.name.replace('BUBS ',''),cell(id),onShelf(p)?'':'Sold out now','fav')}),3,'Your favourites'):tray([['mix-sweet'],['mix-both'],['mix-sour']].map(([c])=>'<span class="bin">'+cell(c)+'</span>'),3,'Sweets'),
 more:part2('Sweet or sour?',`<div class="scale" role="group" aria-label="Sweet or sour?">${Object.entries(leanings).map(([k,l])=>`<button ${action('lean',k,t.lean===k)}><i></i><span>${l}</span></button>`).join('')}</div>`)+
 part2('Flavours you like',`<div class="tags" role="group" aria-label="Flavours you like">${open.map(f=>tagbtn('nlike',f,t.likes.includes(f),f)).join('')}</div>`,'Up to three. We use these to find you something new.')+
 part2('Only sweets labelled',`<div class="checks3 flat" role="group" aria-label="Required labels">${Object.entries(diets).map(([k,name])=>checkrow('nrule',k,t.rules.includes(k),name)).join('')}</div>
 ${allergy(t.rules)}`),
 go:btn('part','See my next mix','primary wide',3)};
}
function because(t,id){
 if(mine.rated[id]==='love')return 'You loved it';
 if(t.known.includes(id)){
  const n=timesHad(who,id),all=who.orders.length;
  return all>1&&n>1?(n===all?'In all '+all+' of your mixes':'In '+n+' of your '+all+' mixes'):lastBag(who).includes(id)?'In your last mix':'You’ve had it before';
 }
 const hit=labels(id).filter(f=>t.likes.includes(f));
 if(hit.length){
  const twin=t.favourites.find(f=>labels(f.id).some(l=>hit.includes(l)));
  return hit[0]+(twin?', like '+product(twin.id).name:', a flavour you like');
 }
 return note[id];
}
function nextStep(){
 const t=learned(),gone=soldOut(t),first=t.mixes[0],again=first&&mine.rated[first]!=='no'&&onShelf(product(first));
 return {cl:'done',count:'Picked for you',back:backLink('part',1),ask:title('Your next mix',t.picks.length?'What you like, and something new to try.':'What our customers choose most. Rate it when it arrives and your next mix gets closer.'),stage:mixTray(newTo),
 more:listHead(btn('part','Change my taste','link',2))+receipt(subOf)+`
 ${gone.length?`<p class="info">${listWords(gone.map(id=>product(id).name))} ${gone.length>1?'are':'is'} sold out right now. We’ve remembered ${gone.length>1?'them':'it'} for a later mix.</p>`:''}
 ${again?`<p class="info">Happy with the same again? ${btn('add','Add '+product(first).name+' · '+money(product(first).price),'link',first)}</p>`:''}`,
 go:'<div class="fill">'+amount()+btn('nadd','','primary wide')+'</div>'};
}
function back(){
 const v=[rateStep,tasteStep,nextStep][part-1]();
 return sheet({...v,cl:'back b'+part+' '+(v.cl||'')});
}
function goPart(n){
 if(n===3&&!fill())return problem('No sweets on the shelf fit these choices. Allow another label, or bring back a favourite.');
 part=n;render();
}
function restart(){part=1;mine=startTaste();own={skip:[],chosen:[]};plan=null;moved=added=allRows=false;}
function tweak(k,v){
 const t=learned();
 if(k==='rate'){const [id,w]=v.split(',');if(mine.rated[id]===w)delete mine.rated[id];else mine.rated[id]=w;delete mine.keep[id];}
 if(k==='keep')mine.keep[v]=!t.favourites.some(f=>f.id===Number(v));
 if(k==='lean')mine.lean=v;
 if(k==='nlike'){
  if(!t.likes.includes(v)&&t.likes.length>=3)return problem('Choose up to three. Tap a chosen flavour to make room.');
  mine.likes=[...t.likes];toggle(mine.likes,v);
 }
 if(k==='nrule'){mine.rules=[...t.rules];toggle(mine.rules,v);}
 keepTaste();render(false);$(`main [data-do="${k}"][data-key="${v}"]`)?.focus({preventScroll:true});
}

function preview(){
 if(!SITE.preview)return;
 $('.prev').innerHTML=`<b>Preview. Customers can’t see this yet.</b><span class="shelf" role="group" aria-label="Which customer">${[['quiz','New customer'],['returning',me?'Returning (you)':'Returning (made up)']].map(([v,t])=>`<button ${action('person',v,v===page)}>${t}</button>`).join('')}</span>`;
}
function render(move=true){
 main.classList.toggle('enter',move);
 preview();
 main.innerHTML=(page==='quiz'?quiz:back)();
 paint();
 if(move){scroller.scrollTop=0;main.focus({preventScroll:true})}
}
function reset(){a=blank();step=1;plan=null;moved=added=false;}
// swap and leave-out lists, over the quiz
const dlg={box:$('.dlg'),from:null,
 get isOpen(){return !this.box.hidden},
 open(){if(!this.isOpen){this.from=root.activeElement;this.box.hidden=$('.veil2').hidden=false;scroller.inert=true;}this.box.focus({preventScroll:true});},
 close(){
  if(!this.isOpen)return;
  this.box.hidden=$('.veil2').hidden=true;scroller.inert=false;
  if(this.from?.isConnected)this.from.focus({preventScroll:true});
 }};
function toast(t){$('.toast').textContent=t;clearTimeout(timer);timer=setTimeout(()=>$('.toast').textContent='',2500);}
function panel(t,html,cl=''){
 dlg.box.className='dlg '+cl;
 dlg.box.innerHTML=`<div class="dlg-top"><h2 id="dlg-title">${t}</h2><button class="icon" aria-label="Close" data-do="close">${icon('close')}</button></div>`+html;
 dlg.open();
}
function toggle(list,v){if(list.includes(v))list.splice(list.indexOf(v),1);else list.push(v);}
function problem(text){
 $('.error').textContent=text;$('.error').scrollIntoView({block:'nearest'});
}
function diet(k){
 toggle(a.rules,k);
 if(!fill()){toggle(a.rules,k);fill();return toast('No sweets on the shelf fit all of those.');}
 render(false);$(`main [data-do="diet"][data-key="${k}"]`)?.focus({preventScroll:true});
}
function change(old,next){
 const s=page==='quiz'?a:own,n=count(mix(),old);
 s.skip.push(old);s.chosen=s.chosen.filter(i=>i!==old);
 if(next)s.chosen.push(next);else{size=Math.max(1,size-n);moved=true;}
 if(!fill()){s.skip.pop();fill();}
 dlg.close();render(false);toast(next?product(next).name+' is in':product(old).name+' is out');
}

root.addEventListener('click',e=>{
 const b=e.target.closest('[data-do]');
 if(!b)return;
 const k=b.dataset.do,v=b.dataset.key,id=Number(v);
 if(['rate','keep','lean','nlike','nrule'].includes(k)){tweak(k,v);return}
 switch(k){
  case 'shut':shut();break;
  case 'taste':case 'texture':case 'flavor':choose(k,v);break;
  case 'diet':diet(v);break;
  case 'own':if(location.pathname===new URL(SITE.own,location.href).pathname)shut();else visit(SITE.own);break;
  case 'person':page=v;if(v==='quiz')reset();else restart();render();break;
  case 'allrows':allRows=true;render(false);break;
  case 'part':goPart(id);break;
  case 'back':step=step===DONE?asks().length:Math.max(1,step-1);render();break;
  case 'swap':swap(id);break;
  case 'replace':change(...v.split(',').map(Number));break;
  case 'leave':change(id);break;
  case 'addMix':case 'nadd':if(add(mix())){added=true;openBag();}break;
  case 'close':dlg.close();break;
  case 'bag':openBag();break;
  case 'add':if(add([id]))openBag();break;
 }
});

root.addEventListener('input',e=>{
 if(e.target.type==='range')resize(Number(e.target.value));
 else if(e.target.id==='kg'){const n=typed(e.target.value);if(n>0&&n<=plan.steps.length)resize(n,true);}
});
root.addEventListener('change',e=>{
 if(e.target.id!=='kg')return;
 const n=typed(e.target.value),max=plan.steps.length;
 if(n>max)toast(max<30?wt(max)+' is all we have for this mix.':wt(max)+' is the most in one mix.');
 resize(n>0?n:size);
});
root.addEventListener('focusin',e=>{if(e.target.id==='kg')e.target.select()});
root.addEventListener('keydown',e=>{if(e.target.id==='kg'&&e.key==='Enter')e.target.blur()});

// ---- opening and closing ----
let isOpen=false,opener=null,held=[];
export function open(from){
 if(isOpen)return;
 isOpen=true;opener=from||null;
 syncBag();
 // pick up where they left off, unless that mix is in the bag already
 if(added)page==='quiz'?reset():restart();
 else if(plan&&(page==='quiz'?step===DONE:part===3)&&!fill()){step=1;part=1;}
 // the shop's fish cursor
 host.style.setProperty('--cur',getComputedStyle(document.body).cursor);
 if(from)host.style.setProperty('--curp',getComputedStyle(from).cursor);
 document.body.append(host);
 held=[...document.body.children].filter(el=>el!==host&&!el.inert&&!/^(SCRIPT|STYLE|LINK)$/.test(el.tagName));
 held.forEach(el=>el.inert=true);
 document.documentElement.classList.add('fkqz-on');
 history.pushState({fikaQuiz:1},''); // the phone's Back button closes the quiz, not the page
 render();
 // the pictures of the next questions and the mix, so they are there when tapped
 for(const id of ['empty',...offer({taste:'both',rules:a.rules})])new Image().src=PICS+id+'.webp';
}
function hide(){
 if(!isOpen)return;
 isOpen=false;dlg.close();
 held.forEach(el=>el.inert=false);held=[];
 document.documentElement.classList.remove('fkqz-on');
 host.remove();opener?.focus({preventScroll:true});
}
function shut(){hide();if(history.state?.fikaQuiz)history.back();}
window.addEventListener('popstate',hide);
document.addEventListener('keydown',e=>{
 if(!isOpen||e.key!=='Escape')return;
 e.preventDefault();e.stopImmediatePropagation();
 if(dlg.isOpen)dlg.close();else shut();
},true);
