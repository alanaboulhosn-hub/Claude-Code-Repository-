// The taste quiz on the shop: opens in a panel over the page, from the button at the bottom left.
// boot(data) runs once, on the first click. Everything lives in a shadow root, so the page's styles and the quiz's
// never touch. data: {css,pics,candies,me,saved,preview,in,account,own,api,nonce} (see fika-quiz.php).
import {missingSide,missingLikes,role,options,sensory,isPair} from './mix.js';
import {onShelf,product,money,wt,ready,price,weight,count,diets,flavors,note,sweets,blank,matches,inTaste,eligible,valid,plan,swaps} from './mix.js';
import {textures,finish,names,labels,hasBite} from './palate.js';
import {madeUp,leanings,lastBag,timesHad,freshTaste,learn,nextMix,nextSwaps,soldOut} from './next.js';
import {SITE} from './data.js';
const PICS=SITE.pics;
const host=document.createElement('div');host.id='fkqz';
const root=host.attachShadow({mode:'open'});
root.innerHTML=`<style>${SITE.css}</style><div class="veil" data-do="shut"></div>
<section class="quiz" role="dialog" aria-modal="true" aria-label="Find my mix">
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
const spare='<span class="bin">'+cell('empty')+'</span>';
const tag=(t,sub='')=>`<b class="tag">${t}${sub?'<small>'+sub+'</small>':''}</b>`;
// bins in rows of cols, empty compartments make up the last row
const tray=(bins,cols,label,cl='')=>{
 const n=bins.length,fill=c=>(c-n%c)%c,big=cols===3&&n>9,s3=fill(cols),s4=big?fill(4):s3; // over nine: four across on a computer
 const rest=Array.from({length:Math.max(s3,s4)},(_,i)=>i>=s3?spare.replace('bin','bin only4'):i>=s4?spare.replace('bin','bin only3'):spare).join('');
 return `<div class="tray c${cols} ${big?'c4x':''} ${cl}" role="group" aria-label="${label}">${bins.join('')}${rest}</div>`;
};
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
let step=1,a=blank(),mix=[],bag=[],added=false,timer;
let part=1,mine=startTaste(),nmix=[],nadded=false,allRows=false;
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
 if(!SITE.preview)try{window.fikaTrack?.('AddToCart',{value:ids.reduce((v,id)=>v+product(id).price,0)/100,currency:'USD',content_name:'Find my mix',content_ids:unique(ids).map(String)})}catch{}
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
function taste(){
 const tell={sweet:'Soft, fruity and mellow',sour:'Give me that zing',both:'Sweet with a sour kick'};
 return {ask:title('Sweet or sour?','Tell us what you like and we’ll pick your first Fika mix.'),
 stage:tray(['sweet','both','sour'].map(k=>bin('taste',k,a.taste===k,tastes[k],mixCells[k].map(i=>cell(i)).join(''),tell[k],'row')),3,'Taste'),
 more:a.taste==='both'?part2('How should we split it?',`<div class="splits" role="group" aria-label="How should we split it?">${[['sweet',[109,106,122]],['even',[109,122]],['sour',[109,122,116]]].map(([k,ids])=>`<button ${action('balance',k,a.balance===k)}><span class="strip">${ids.map(i=>cell(i)).join('')}</span>${k==='even'?'Half & half':balanceNames[k]}</button>`).join('')}</div>`):SITE.in?'':`<p class="info">Ordered before? <a href="${SITE.account}">Log in</a> and we’ll start from your last bag.</p>`};
}
const listWords=items=>new Intl.ListFormat('en').format(items);
const splitText=ids=>{
 const n=ids.filter(i=>product(i).kind==='sweet').length;
 return [n?wt(n)+' sweet':'',ids.length>n?wt(ids.length-n)+' sour':''].filter(Boolean).join(' + ');
};
const group=(legend,key,values,current,name=legend)=>part2(legend,`<div class="tags" role="group" aria-label="${name}">${values.map(([v,l])=>tagbtn(key,v,current===v,l)).join('')}</div>`);
const balanceNames={sweet:'Mostly sweet',even:'About half & half',sour:'Mostly sour'};
const missing=()=>missingSide(a);
const tasteText=()=>a.taste==='both'?balanceNames[a.balance]:tastes[a.taste];
function favorite(){
 const side=missing();
 const bins=Object.entries(flavors).map(([name,ids])=>{const id=ids.find(i=>inTaste(a,product(i))&&onShelf(product(i)));return id?bin('flavor',name,a.likes.includes(name),name,cell(id)):''}).filter(Boolean);
 bins.push(bin('flavor','',!a.likes.length,'Surprise me',cell(a.taste==='both'?'mix-both':'mix-'+a.taste)));
 return {ask:title('Favourite flavours?','Pick up to three, or let us surprise you.'),stage:tray(bins,3,'Favourite flavours',bins.length>9?'many':''),
 more:(a.likes.length>1?group('Which should stand out?','star',[['','All equal'],...a.likes.map(f=>[f,f])],a.star,'Lead flavour'):'')+
 (side?part2('One more thing',tagbtn('side',side,a.pairSide===side,'Choose my '+side+' sweets for me'),`Your picks are all ${side==='sour'?'sweet':'sour'}. Pick a ${side} flavour too, or let Fika pair it.`):'')};
}
const whyNot=p=>{
 const miss=a.rules.filter(r=>!p.tags.includes(r)).map(r=>diets[r].toLowerCase());
 if(miss.length)return p.name+' isn’t labelled '+listWords(miss)+'.';
 const out=a.avoid.filter(f=>flavors[f].includes(p.id));
 return out.length?p.name+' has '+listWords(out).toLowerCase()+' in it.':p.name+' is at its limit in your bag.';
};
function rules(){
 const unavailable=missingLikes(a,bag);
 const allowed=Object.keys(flavors).filter(f=>!a.likes.includes(f)&&flavors[f].some(i=>inTaste(a,product(i))&&onShelf(product(i))));
 const all=sweets.filter(p=>onShelf(p)&&inTaste(a,p)),fits=eligible(a,bag),open=id=>fits.some(p=>p.id===id);
 const cols=all.length>8?6:4;
 return {ask:title('Anything to avoid?','We start with gelatin-free sweets. Tick any other labels you need.')+
 `<div class="checks3" role="group" aria-label="Required labels">${Object.entries(diets).map(([key,name],i)=>checkrow('diet',key,a.rules.includes(key),name,['Skip sweets made with gelatin','Only sweets labelled gluten-free','Only sweets labelled vegan'][i])).join('')}</div>`,
 stage:`<p class="count"><b>${fits.length} of ${all.length}</b> sweets fit. Tap one to leave it out.</p>`+tray(all.map(p=>`<button class="bin ${open(p.id)?'':'off'}" ${action(open(p.id)||a.skip.includes(p.id)?'leave':'whynot',p.id,a.skip.includes(p.id))} aria-label="${open(p.id)?'Leave out '+p.name:p.name+', left out'}">${cell(p.id)}</button>`),cols,'Sweets that fit','small')+
 `<p class="under">${btn('avoid','Choose from a list'+(a.skip.length?' ('+a.skip.length+' left out)':''),'link exclude')}</p>`,
 more:(allowed.length?part2('Any flavours to leave out?',`<div class="tags" role="group" aria-label="Exclude flavours">${allowed.map(f=>tagbtn('omit',f,a.avoid.includes(f),f,'out')).join('')}</div>`):'')+
 `<p class="info">${!a.rules.some(d=>d==='vegan'||d==='gelatin-free')?'<b>Some picks may contain pork gelatin.</b> ':''}We go by Fika’s product labels. For allergies, check with ${ext('https://wa.me/96179411565','Fika')} before ordering.</p>
 ${unavailable.length?`<p class="missing">We can’t include ${listWords(unavailable)} with these choices. Edit them or ${btn('jump','change flavours','link',2)}.</p>`:''}`};
}
function sensations(){
 const {bites,askKick}=sensory(a,bag);
 const sample={Soft:109,Chewy:106,'Filled center':104,'Sugar-coated':99};
 const pool=eligible(a,bag).filter(p=>role({...a,extra:false},p.id));
 const bins=bites.map(b=>{
  const ids=pool.filter(p=>hasBite(p.id,b)).map(p=>p.id);
  const id=ids.includes(sample[b])?sample[b]:ids.find(i=>!Object.values(sample).includes(i))||ids[0];
  return bin('bite',b,a.bite===b,b.replace('center','centre'),cell(id))});
 return {ask:title(bites.length?'Pick your bite':'How sour?','Choose what you’d like more of. Your flavours come first.'),
 stage:bins.length?tray(bins,2,'Texture'):tray([cell(122),cell(112)].map(c=>'<span class="bin">'+c+'</span>'),2,'Sour sweets'),
 more:(bins.length?`<div class="part">${tagbtn('bite','',!a.bite,'Any texture')}</div>`:'')+(askKick?group('How much of a sour kick?','kick',[[1,names[1]],[0,'Either'],[2,names[2]]],a.kick):'')};
}
function sizes(){
 const rows=options(a,bag),chosen=rows.find(row=>row.size===a.size);
 const extra=chosen.plus?.find(id=>isPair(a,id));
 const current=a.extra?chosen.plus:chosen.strict;
 const paired=current?.filter(id=>isPair(a,id))||[];
 return {ask:title('How much candy?','We fill it scoop by scoop, 100 g at a time.'),
 stage:`<div class="shelf3" role="group" aria-label="Bag size">${rows.map(({size,strict,plus})=>{
 const ids=size===a.size&&a.extra&&plus?plus:strict||plus;
 return `<button class="size${size}" ${action('size',size,size===a.size)} ${ids?'':'disabled'}><img src="${PICS}paperbag.webp" alt="" draggable="false">${tag(wt(size),ids?price(ids):'Not available')}<span class="split">${!ids?'Over the limit':!strict?'With a pairing':splitText(ids).replace(' + ',',<br>')}</span></button>`;
 }).join('')}</div>`,
 more:`${extra?`<div class="part pairing">${tray(['<span class="bin">'+cell(extra)+'</span>'],1,'Suggestion')}<div><h2>${chosen.strict?'Try something new?':'One more scoop needed'}</h2>
 <p class="hint">${chosen.strict?'Swap one scoop for':'We can fill '+wt(a.size-1)+' with your picks. Add 100 g of'} ${product(extra).name}. Same price.</p>
 ${checkrow('extra','',a.extra,'Add this scoop')}</div></div>`:''}
 ${a.pairSide&&paired.length?`<p class="info">Our ${a.pairSide} pairing includes ${listWords(unique(paired).map(id=>product(id).name))}.</p>`:''}
 ${rows.some(r=>!r.strict&&!r.plus)?'<p class="info">Some sizes go over the quantity limits for these picks.</p>':''}`};
}
const backLink=(k,v)=>`<button class="backlink" ${action(k,v)}><svg viewBox="0 0 8 12" aria-hidden="true"><path d="M6.500 1.500 2 6l4.500 4.500" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>Back</button>`;
function quiz(){
 if(step===6)return result();
 const skip=step===3&&!sensory(a,bag).ask;
 const label=step===5?'See my mix':step===4||skip?'Choose bag size':'Next';
 const short=step>=3&&!sensory(a,bag).ask;
 const v=[taste,favorite,rules,sensations,sizes][step-1]();
 return sheet({...v,cl:'q'+step,back:step>1?backLink('back'):'',count:'Question '+(short&&step===5?4:step)+' of '+(short?4:5),
 go:btn('next',label,'primary wide')+(step===1?'<div class="small">'+(me?btn('person','Start from my last bag','link','returning'):'')+btn('own','I’ll pick my own','link')+'</div>':'')});
}

const pork=p=>p.tags.includes('pork-gelatin')?'<span class="pork">Pork gelatin</span>':'';
const line=(p,sub)=>`${photo(p.id)}<span class="desc"><b>${p.name}</b><span>${sub}</span>${pork(p)}</span>`;
const unique=ids=>Array.from(new Set(ids));
// compartments for a finished mix: one per candy, with a small card in the space left over
function mixTray(ids,label,mark=()=>''){
 const list=unique(ids),m=list.length,c=m===1?1:m===2||m===4?2:3;
 const bins=list.map(id=>`<span class="bin ${mark(id)?'isnew':''}">${cell(id)}${tag(wt(count(ids,id)),mark(id))}</span>`);
 if(m%c)bins.push(`<span class="bin">${cell('empty')}<span class="card"><i>Fika</i>${weight(ids)}</span></span>`);
 return tray(bins,c,label,'mix m'+m);
}
function mixRow(id,ids,sub,swap){
 const p=product(id);
 return `<div class="mixrow"><div><b>${p.name}</b><span>${sub}</span>${pork(p)}</div><b class="g">${wt(count(ids,id))}</b>${swap||'<i></i>'}</div>`;
}
function why(id){
 const parts=[],hit=matches(a,id);
 if(isPair(a,id))parts.push('Paired with '+(a.star||listWords(a.likes)).toLowerCase());
 else if(hit.length){
  parts.push(labels(id).join(' + '));
  if(a.star&&hit.includes(a.star))parts.push('Your favourite');
 }else parts.push(note[id]);
 if(a.bite&&hasBite(id,a.bite))parts.push(a.bite.replace('center','centre'));
 if(a.kick&&finish[id]===a.kick)parts.push(names[a.kick]);
 return parts.join(' · ');
}
const textureWords={'Soft':'a soft bite',Chewy:'a chewy bite','Filled center':'a soft centre','Sugar-coated':'a sugar coating'};
const tangWords=['','a gentle tang','a sharp finish'];
function story(){
 const hits=f=>mix.filter(i=>flavors[f].includes(i)).length;
 const lead=a.star||a.likes[0],other=a.likes.filter(f=>f!==lead);
 const qty=lead?hits(lead):0;
 const leadIds=lead?unique(mix.filter(id=>flavors[lead].includes(id))):[];
 const add=mix.filter(i=>isPair(a,i));
 const text=[];
 const soft=mix.filter(i=>a.bite&&hasBite(i,a.bite));
 const tang=mix.filter(i=>a.kick&&finish[i]===a.kick);
 const both=soft.some(id=>tang.includes(id));
 const side=lead&&['sweet','sour'].find(s=>flavors[lead].filter(id=>onShelf(product(id))).every(id=>product(id).kind===s));
 const constrained=a.star&&a.taste==='both'&&side&&other.some(f=>hits(f)>=qty)&&mix.filter(i=>product(i).kind===side).length===qty;
 if(constrained){
  text.push(lead+' only comes in '+side+', so we gave it all '+wt(qty)+' of your '+side+' portion.');
 }else if(a.star&&leadIds.length===1&&qty<mix.length&&qty>=Math.max(...other.map(hits))){
  const traits=[soft.includes(leadIds[0])&&textureWords[a.bite],tang.includes(leadIds[0])&&tangWords[a.kick]].filter(Boolean);
  text.push('You put '+lead.toLowerCase()+' first, so we picked '+wt(qty)+' of '+product(leadIds[0]).name+'.');
  if(traits.length)text.push('It has '+listWords(traits)+'.');
  else if(!add.length&&other.length===1&&!mix.some(i=>matches(a,i).length>1))text.push('That leaves '+wt(mix.length-qty)+' for '+other[0].toLowerCase()+'.');
 }else if(a.star){
  text.push('Your favourite, '+lead.toLowerCase()+', features in '+wt(qty)+' of this mix.');
 }else if(a.likes.length===1){
  if(unique(mix).length===1)text.push('You chose '+lead.toLowerCase()+', so the whole '+weight(mix)+' is '+product(mix[0]).name+'.');
  else if(a.extra&&leadIds.length===1&&finish[leadIds[0]]&&finish[add[0]]){
   const contrast=finish[add[0]]-finish[leadIds[0]];
   const line=contrast<0?'adds a gentler tang':contrast>0?'adds a sharper kick':'keeps the same sour kick';
   text.push('We kept '+wt(qty)+' of '+product(leadIds[0]).name+'. Your scoop of '+product(add[0]).name+' '+line+'.');
  }
  else if(add.length)text.push('We paired '+wt(qty)+' of '+lead.toLowerCase()+' candy with '+wt(add.length)+' of '+listWords(unique(add).map(id=>product(id).name))+'.');
  else text.push('Every scoop includes '+lead.toLowerCase()+'.');
 }else if(a.likes.length>1){
  const separate=mix.every(id=>matches(a,id).length<2);
  if(separate)text.push('We picked '+listWords(a.likes.map(f=>wt(hits(f))+' of '+f.toLowerCase()))+'.');
  else text.push('We included '+listWords(a.likes.map(f=>f.toLowerCase()))+' with a two-flavour scoop.');
 }else text.push('You left the flavours open, so we picked '+(unique(mix).length===1?product(mix[0]).name:'a range of '+(a.taste==='both'?'sweet and sour':a.taste)+' favourites')+'.');
 if(a.bite&&!soft.length)text.push('This mix couldn’t include '+textureWords[a.bite]+'.');
 if(a.kick&&!tang.length)text.push('This mix couldn’t include '+tangWords[a.kick]+'.');
 if(soft.length&&tang.length&&!both)text.push('Different sweets give you '+textureWords[a.bite]+' and '+tangWords[a.kick]+'.');
 else if(text.length===1){
  if(both)text.push('You get '+textureWords[a.bite]+' and '+tangWords[a.kick]+'.');
  else if(soft.length)text.push('We chose '+wt(soft.length)+' with '+textureWords[a.bite]+'.');
  else if(tang.length)text.push('We chose '+wt(tang.length)+' with '+tangWords[a.kick]+'.');
 }
 return text.join(' ');
}
function result(){
 const choices=unique(mix).sort((x,y)=>count(mix,y)-count(mix,x)),order=choices.flatMap(id=>Array(count(mix,id)).fill(id));
 const rows=choices.map(id=>{
  const p=product(id),index=mix.indexOf(id),can=!added&&swaps(a,bag,mix,index).length;
  return mixRow(id,mix,why(id),can?`<button class="link swap" ${action('swap',index)} aria-label="Swap 100 g of ${p.name}">Swap</button>`:'');
 }).join('');
 return sheet({cl:'q6 done',back:backLink('jump',5),count:'Picked for you',ask:title('Your Fika mix',story()),stage:mixTray(order,'Your mix'),
 more:`<div class="receipt">${rows}<div class="mixrow sum"><div><b>${weight(mix)}</b><span>${splitText(mix)}${a.rules.length?' · '+a.rules.map(r=>diets[r]).join(', '):''}</span></div><b class="g">${price(mix)}</b></div></div>`,
 go:btn(added?'bag':'addMix',added?'View bag':'Add mix to bag · '+price(mix),'primary wide')+`<div class="small">${added?btn('shut','Keep shopping','link'):btn('edit','Fine-tune my mix','link')}${btn('reset','Start over','link')}</div>`});
}
function edit(){
 const rows=[[1,'Taste',tasteText()],[2,'Flavours',(listWords(a.likes)||'Surprise me')+(a.star?' · '+a.star+' first':'')],
 [3,'Filters',[...a.rules.map(k=>diets[k]),...a.avoid.map(f=>'No '+f),...a.skip.map(i=>'No '+product(i).name)].join(' · ')||'No filters']];
 if(sensory(a,bag).ask)rows.push([4,'Texture & tang',[a.bite.replace('center','centre'),names[a.kick]].filter(Boolean).join(' · ')||'Any']);
 rows.push([5,'Size & pairing',wt(a.size)+(a.extra?' · With a pairing':'')]);
 panel('Fine-tune my mix','<p class="hint">Change an answer to recalculate your mix.</p><div class="scroll">'+rows.map(([i,t,v])=>`<button class="line" ${action('jump',i)}><span class="desc"><b>${t}</b><span>${v}</span></span><b>Edit</b></button>`).join('')+'</div>');
}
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
 return {count:'Step 1 of 3',ask:title('How was your mix?','Tell us about your '+who.orders.at(-1).day+' bag. Your next mix learns from it.'),
 stage:`<div class="rating">${list.map(rateRow).join('')}${list.length<all.length?`<p class="under">${btn('allrows','Show the other '+(all.length-list.length),'link')}</p>`:''}</div>`,
 go:btn('part',n?'See my taste':'Skip for now',n?'primary wide':'secondary wide',2)+'<div class="small">'+btn('person','Start from scratch instead','link','quiz')+'</div>'};
}
function tasteStep(){
 const t=learned(),only=t.lean==='sweet'||t.lean==='sour';
 const shown=t.picks.slice(0,6);
 const open=Object.keys(flavors).filter(f=>flavors[f].some(i=>onShelf(product(i))&&(!only||product(i).kind===t.lean))||t.likes.includes(f));
 const bags=who.orders.length>1?'your bags tell':'your bag tells';
 return {count:'Step 2 of 3',back:backLink('part',1),
 ask:title('Your taste so far',shown.length?nthOrder(who.orders.length)+'. This is what '+bags+' us. Change anything that’s off.':'You’ve had our '+product(t.mixes[0]).name+'. Tell us which flavours you like and we’ll pick candy by candy.'),
 stage:shown.length?`<p class="count"><b>Your favourites.</b> Tap one to leave it out of your next mix.</p>`+tray(shown.map(({id})=>{
  const p=product(id),on=t.favourites.some(f=>f.id===id);
  return bin('keep',id,on,p.name.replace('BUBS ',''),cell(id),onShelf(p)?'':'Sold out now','fav')}),3,'Your favourites'):tray([['mix-sweet'],['mix-both'],['mix-sour']].map(([c])=>'<span class="bin">'+cell(c)+'</span>'),3,'Sweets'),
 more:part2('Sweet or sour?',`<div class="scale" role="group" aria-label="Sweet or sour?">${Object.entries(leanings).map(([k,l])=>`<button ${action('lean',k,t.lean===k)}><i></i><span>${l}</span></button>`).join('')}</div>`)+
 part2('Flavours you like',`<div class="tags" role="group" aria-label="Flavours you like">${open.map(f=>tagbtn('nlike',f,t.likes.includes(f),f)).join('')}</div>`,'Up to three. We use these to find you something new.')+
 part2('Only sweets labelled',`<div class="checks3 flat" role="group" aria-label="Required labels">${Object.entries(diets).map(([k,name])=>checkrow('nrule',k,t.rules.includes(k),name)).join('')}</div>
 <p class="info">${t.rules.some(d=>d==='vegan'||d==='gelatin-free')?'':'<b>Some picks may contain pork gelatin.</b> '}For allergies, check with ${ext('https://wa.me/96179411565','Fika')} before ordering.</p>`),
 go:btn('part','See my next mix','primary wide',3)};
}
const isLoved=(t,id)=>t.favourites.some(f=>f.id===id);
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
 return t.likes.length?labels(id)[0]+', goes with '+t.likes[0].toLowerCase():note[id];
}
function nextStory(t){
 const loved=nmix.filter(id=>isLoved(t,id)).length,fresh=nmix.filter(id=>!t.known.includes(id)).length;
 if(!t.picks.length)return 'We picked '+wt(5)+' to match your answers. Rate them when they arrive and your next mix gets closer.';
 if(!loved)return 'None of your favourites are free to pick right now, so this one is all new to you.';
 return wt(loved)+' of your favourites'+(fresh?' and '+wt(fresh)+' of something new.':'. There’s nothing new on the shelf that fits right now.');
}
function nextStep(){
 const t=learned(),gone=soldOut(t),ids=unique(nmix),isNew=id=>t.picks.length&&!t.known.includes(id);
 const first=t.mixes[0],again=first&&mine.rated[first]!=='no'&&onShelf(product(first));
 return {cl:'done',count:'Step 3 of 3',back:backLink('part',2),ask:title('Your next mix',nextStory(t)),stage:mixTray(nmix,'Your next mix',id=>isNew(id)?'New to you':''),
 more:`<div class="receipt">${ids.map(id=>{const p=product(id),i=nmix.indexOf(id);
  return mixRow(id,nmix,because(t,id),!nadded&&nextSwaps(t,mine,bag,nmix,i).length?`<button class="link swap" ${action('nswap',i)} aria-label="Swap 100 g of ${p.name}">Swap</button>`:'')}).join('')}
 <div class="mixrow sum"><div><b>${weight(nmix)}</b><span>${splitText(nmix)}${t.rules.length?' · '+t.rules.map(r=>diets[r]).join(', '):''}</span></div><b class="g">${price(nmix)}</b></div></div>
 ${gone.length?`<p class="info">${listWords(gone.map(id=>product(id).name))} ${gone.length>1?'are':'is'} sold out right now. We’ve remembered ${gone.length>1?'them':'it'} for a later mix.</p>`:''}
 ${again?`<p class="info">Happy with the same again? ${btn('add','Add '+product(first).name+' · '+money(product(first).price),'link',first)}</p>`:''}`,
 go:btn(nadded?'bag':'nadd',nadded?'View bag':'Add mix to bag · '+price(nmix),'primary wide')+`<div class="small">${nadded?btn('shut','Keep shopping','link'):btn('part','Change my taste','link',2)}</div>`};
}
function back(){
 const v=[rateStep,tasteStep,nextStep][part-1]();
 return sheet({...v,cl:'back b'+part+' '+(v.cl||'')});
}
function goPart(n){
 if(n===3){
  const m=nextMix(learned(),mine,bag);
  if(!m)return problem('These choices won’t fill a 500 g bag. Allow another label, or bring back a favourite.');
  nmix=m;nadded=false;
 }
 part=n;render();
}
function restart(){part=1;mine=startTaste();nmix=[];nadded=false;allRows=false;}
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
 if(move){scroller.scrollTop=0;main.focus({preventScroll:true})}
}
function reset(){a=blank();step=1;mix=[];added=false;}
// swap and leave-out lists, over the quiz
const dlg={box:$('.dlg'),from:null,
 get isOpen(){return !this.box.hidden},
 open(){if(!this.isOpen){this.from=root.activeElement;this.box.hidden=$('.veil2').hidden=false;scroller.inert=true;}this.box.focus({preventScroll:true});},
 close(){
  if(!this.isOpen)return;
  this.box.hidden=$('.veil2').hidden=true;scroller.inert=false;
  if(this.box.classList.contains('avoid')&&page==='quiz'&&step===3){render(false);$('.exclude')?.focus({preventScroll:true});}
  else if(this.from?.isConnected)this.from.focus({preventScroll:true});
 }};
function toast(t){$('.toast').textContent=t;clearTimeout(timer);timer=setTimeout(()=>$('.toast').textContent='',2500);}
function panel(t,html,cl=''){
 dlg.box.className='dlg '+cl;
 dlg.box.innerHTML=`<div class="dlg-top"><h2 id="dlg-title">${t}</h2><button class="icon" aria-label="Close" data-do="close">${icon('close')}</button></div>`+html;
 dlg.open();
}
function avoid(){
 panel('Leave these out',`<p class="hint">Select sweets you don’t want in the bag.</p><div class="scroll">${sweets.filter(p=>onShelf(p)&&inTaste(a,p)).map(p=>`<button class="line" ${action('skip',p.id,a.skip.includes(p.id))}>${line(p,note[p.id])}${tick}</button>`).join('')}</div><div class="dlg-end">${btn('close','Done','primary wide')}</div>`,'avoid');
}
function swap(i){
 panel('Swap a scoop',`<p class="hint">Replace 100 g of ${product(mix[i]).name}. The price stays the same.</p>
 <div class="scroll">${swaps(a,bag,mix,i).map(p=>`<button class="line" ${action('replace',i+','+p.id)}>${line(p,why(p.id)+(mix.includes(p.id)?' · In your mix':''))}<span class="link">Choose</span></button>`).join('')}</div>`);
}
function toggle(list,v){if(list.includes(v))list.splice(list.indexOf(v),1);else list.push(v);}
function problem(text){
 $('.error').textContent=text;$('.error').scrollIntoView({block:'nearest'});
}
function next(){
 if(step===1&&!a.taste)return problem('Pick sweet, sour or both to get started.');
 if(step===2&&missing()&&a.pairSide!==missing())return problem('Pick a '+missing()+' flavour or let Fika choose that part of your mix.');
 if(step===2&&a.likes.length&&!missing()&&!a.skip.length&&!a.avoid.length&&options(a,bag).every(r=>!r.strict&&!r.plus)){
  const g=eligible(a,bag).filter(p=>matches(a,p.id).length).reduce((v,p)=>v+Math.min(10,p.max-count(bag,p.id)),0);
  if(g)return problem('We can only put '+wt(g)+' of '+listWords(a.likes).toLowerCase()+' in one order. Pick another flavour to go with it.');
 }
 if(step===3){
  if(missingLikes(a,bag).length)return problem('Please review the missing flavours above.');
  const rows=options(a,bag),selected=rows.find(r=>r.size===a.size);
  const best=rows.find(r=>r.strict)||rows.find(r=>r.plus);
  if(!best)return problem('These choices won’t fill a bag. Review your labels, exclusions, flavour choices or the sweets already in your bag.');
  if(!selected.strict&&!(a.extra&&selected.plus)){a.size=best.size;a.extra=false;}
  const {bites,askKick,ask}=sensory(a,bag);
  if(!bites.includes(a.bite))a.bite='';
  if(!askKick)a.kick=0;
  if(!ask)step++;
 }
 if(step===5){
  mix=plan(a,bag);
  if(!mix)return problem('Choose a different size or include the suggested pairing.');
 }
 step++;render();
}
function update(k,v){
 if(k==='taste'&&a.taste!==v){
  a.taste=v;
  a.likes=a.likes.filter(f=>flavors[f].some(i=>inTaste(a,product(i))));
  a.pairSide='';
 }
 if(k==='balance')a.balance=v;
 if(k==='flavor'&&!v)a.likes=[],a.pairSide='';
 else if(k==='flavor'){
  if(a.avoid.includes(v)&&!a.likes.includes(v)){
   $('.error').innerHTML='You excluded '+v.toLowerCase()+'. '+btn('allow','Remove that exclusion','link',v);
   $('.error').scrollIntoView({block:'nearest'});return;
  }
  if(!a.likes.includes(v)&&a.likes.length>=3)return problem('Choose up to three. Tap a selected flavour to make room.');
  toggle(a.likes,v);
  a.pairSide='';
 }
 if(k==='star')a.star=v;
 if(k==='side')a.pairSide=a.pairSide?'':v;
 if(k==='diet')toggle(a.rules,v);
 if(k==='leave')toggle(a.skip,Number(v));
 if(k==='omit')toggle(a.avoid,v);
 if(k==='bite')a.bite=a.bite===v?'':v;
 if(k==='kick')a.kick=Number(v);
 if(k==='size')a.size=Number(v);
 if(!a.likes.includes(a.star)||a.likes.length<2)a.star='';
 a.extra=k==='extra'&&!a.extra;
 render(false);root.querySelectorAll('button[data-do="'+k+'"]').forEach(el=>{if(el.dataset.key===v)el.focus({preventScroll:true})});
}

root.addEventListener('click',e=>{
 const b=e.target.closest('[data-do]');
 if(!b)return;
 const k=b.dataset.do,v=b.dataset.key,id=Number(v);
 if(['taste','balance','flavor','star','side','diet','omit','bite','kick','size','extra','leave'].includes(k)){update(k,v);return}
 if(['rate','keep','lean','nlike','nrule'].includes(k)){tweak(k,v);return}
 switch(k){
  case 'shut':shut();break;
  case 'own':if(location.pathname===new URL(SITE.own,location.href).pathname)shut();else visit(SITE.own);break;
  case 'person':page=v;if(v==='quiz')reset();else restart();render();break;
  case 'allrows':allRows=true;render(false);break;
  case 'part':goPart(id);break;
  case 'nadd':if(add(nmix)){nadded=true;render(false);openBag();}break;
  case 'nswap':{const t=learned();panel('Swap a scoop',`<p class="hint">Replace 100 g of ${product(nmix[id]).name}. The price stays the same.</p><div class="scroll">${nextSwaps(t,mine,bag,nmix,id).map(p=>`<button class="line" ${action('nreplace',id+','+p.id)}>${line(p,(t.picks.length&&!t.known.includes(p.id)?'<em class="fresh">New to you</em> ':'')+because(t,p.id)+(nmix.includes(p.id)?' · In your mix':''))}<span class="link">Choose</span></button>`).join('')}</div>`);break;}
  case 'nreplace':{const [i,p]=v.split(',').map(Number);nmix[i]=p;dlg.close();render(false);toast('Scoop swapped');break;}
  case 'allow':a.avoid=a.avoid.filter(f=>f!==v);a.extra=false;render(false);toast(v+' is available to pick again.');break;
  case 'edit':edit();break;
  case 'jump':dlg.close();step=id;render();break;
  case 'back':step=step===5&&!sensory(a,bag).ask?3:Math.max(1,step-1);render();break;
  case 'next':next();break;
  case 'reset':reset();render();break;
  case 'swap':swap(id);break;
  case 'replace':{const [i,p]=v.split(',').map(Number);mix[i]=p;dlg.close();render(false);toast('Scoop swapped');break;}
  case 'whynot':toast(whyNot(product(id)));break;
  case 'avoid':avoid();break;
  case 'skip':a.extra=false;toggle(a.skip,id);b.setAttribute('aria-pressed',a.skip.includes(id));break;
  case 'addMix':if(add(mix)){added=true;render(false);openBag();}break;
  case 'close':dlg.close();break;
  case 'bag':openBag();break;
  case 'add':if(add([id]))openBag();break;
 }
});

// ---- opening and closing ----
let isOpen=false,opener=null,held=[];
export function open(from){
 if(isOpen)return;
 isOpen=true;opener=from||null;
 syncBag();
 // pick up where they left off, unless that mix is already in the bag or no longer fits
 if(page==='quiz'){if(added)reset();else if(step===6&&!valid(bag,mix))step=3;else if(step===5)a.extra=false;}
 else if(nadded)restart();else if(part===3&&!valid(bag,nmix))part=2;
 // the shop's fish cursor
 host.style.setProperty('--cur',getComputedStyle(document.body).cursor);
 if(from)host.style.setProperty('--curp',getComputedStyle(from).cursor);
 document.body.append(host);
 held=[...document.body.children].filter(el=>el!==host&&!el.inert&&!/^(SCRIPT|STYLE|LINK)$/.test(el.tagName));
 held.forEach(el=>el.inert=true);
 document.documentElement.classList.add('fkqz-on');
 history.pushState({fikaQuiz:1},''); // the phone's Back button closes the quiz, not the page
 render();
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
