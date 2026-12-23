// Returning customers: what their past mixes say about their taste, and their next mix.
import {product,onShelf,sweets,ready,may,odds,lead} from './mix.js';
import {labels} from './palate.js';
// A customer is {orders:[{day,items}]}, oldest order first. items: [candy, scoops of 100 g], or one Ready Mix bag.
// Only for the owner's private preview, so the version for returning customers can be seen without an account:
export const madeUp={orders:[
  {day:'24 September',items:[[124,2],[122,1],[116,1],[113,1]]},
  {day:'2 November',items:[[124,1],[122,1],[116,1],[111,1],[103,1]]},
  {day:'29 November',items:[[122,1],[116,1],[117,1],[118,1],[109,1]]}]};
export const leanings={sweet:'Sweet only',msweet:'Mostly sweet',even:'Half & half',msour:'Mostly sour',sour:'Sour only'};
// how much of the mix is sweet
const shareOf={msweet:[.6,.85],even:[.4,.6],msour:[.15,.4]};
export const lastBag=c=>[...c.orders.at(-1).items].sort((x,y)=>y[1]-x[1]).map(i=>i[0]);
export const timesHad=(c,id)=>c.orders.filter(o=>o.items.some(i=>i[0]===id)).length;
// s.rated {id:'love'|'fine'|'no'}, s.keep {id:true|false}, s.likes, s.lean and s.rules are null until the customer changes them
export const freshTaste=()=>({rated:{},keep:{},likes:null,lean:'',rules:null});
export function learn(c,s){
 const had=new Map();
 for(const o of c.orders)for(const [id,n] of o.items)had.set(id,(had.get(id)||0)+1+(n-1)*.5);
 const picks=[...had].filter(([id])=>!ready(product(id))).map(([id,base])=>({id,
  score:base+(s.rated[id]==='love'?4:s.rated[id]==='fine'?-1.5:0)})).sort((x,y)=>y.score-x.score);
 const fine=picks.filter(p=>s.rated[p.id]!=='no');
 const w=p=>Math.max(p.score,.2),sum=k=>k.reduce((v,p)=>v+w(p),0);
 let lean='even';
 const mixes=[...had.keys()].filter(id=>ready(product(id)));
 if(fine.length){
  const share=sum(fine.filter(p=>product(p.id).kind==='sweet'))/sum(fine);
  lean=share===1?'sweet':share===0?'sour':share>=.6?'msweet':share<=.4?'msour':'even';
 }else if(mixes.length)lean={96:'sweet',95:'sour',94:'even'}[mixes[0]]||'even';
 const tally={};
 for(const p of fine)for(const f of labels(p.id))tally[f]=(tally[f]||0)+w(p)/labels(p.id).length;
 const likes=Object.keys(tally).sort((x,y)=>tally[y]-tally[x]).slice(0,3);
 // Pork gelatin is only suggested to someone who has chosen it before, unless they change the label themselves.
 const pork=picks.some(p=>product(p.id).tags.includes('pork-gelatin'));
 const kept=p=>s.keep[p.id]??s.rated[p.id]!=='fine';
 return {known:[...had.keys()],mixes,picks:fine,favourites:fine.filter(kept),lean:s.lean||lean,likes:s.likes||likes,rules:s.rules||(pork?[]:['gelatin-free'])};
}
// The amount to suggest: the shop's (just over the average order), or just over their own average if they order more.
const scoops=o=>o.items.reduce((v,[id,n])=>v+n*(ready(product(id))?5:1),0);
export const usual=(c,start)=>Math.min(30,Math.max(start,Math.ceil(c.orders.reduce((v,o)=>v+scoops(o),0)/c.orders.length*1.05)));
// Every candy they could get, surest first. own: {skip,chosen}, what they swapped in this mix.
// What everyone buys most, moved up by what they told us (loved it) and by what they buy again and again. Having had a
// candy once says little; having it in most of their bags says a lot (checked against the shop's repeat orders).
export function nextRank(t,s,c,start,own,bag=[]){
 const only=t.lean==='sweet'||t.lean==='sour'?t.lean:'';
 const pool=sweets.filter(p=>may(p,t.rules,own.skip,bag)&&s.rated[p.id]!=='no'&&s.keep[p.id]!==false&&(!only||p.kind===only));
 const known=id=>t.known.includes(id),orders=c.orders.length;
 const score=new Map(pool.map(({id})=>{
  const n=timesHad(c,id);
  return [id,odds(id,only||'both')+(n?.8:0)+(n>1?.8*n/orders:0)+({love:3,fine:-1.2}[s.rated[id]]||0)+(s.keep[id]?2:0)+(labels(id).some(f=>t.likes.includes(f))?(s.likes?1:.3):0)];
 }));
 let tilt=0,ids;
 const sweet=id=>product(id).kind==='sweet',sworn=id=>s.rated[id]==='love'||s.keep[id];
 for(let i=0;i<40;i++){
  const at=id=>score.get(id)+(sworn(id)?50:sweet(id)?tilt:0); // what they said they love comes first
  ids=[...score.keys()].sort((x,y)=>at(y)-at(x));
  const want=shareOf[t.lean],top=ids.slice(0,start),share=top.filter(sweet).length/top.length;
  if(!want||!top.length||share>=want[0]&&share<=want[1])break;
  tilt+=share<want[0]?.25:-.25;
 }
 // always something to discover: at least three candies they have not had, the first to go
 if(t.picks.length){
  const top=ids.slice(0,start),rest=ids.slice(start),out=[];
  const fresh=rest.filter(id=>!known(id)).slice(0,Math.max(0,3-top.filter(id=>!known(id)).length));
  for(const f of fresh){ // each takes the place of the least sure one they had, a sweet for a sweet if possible
   const spare=id=>known(id)&&!sworn(id),like=top.findLastIndex(id=>spare(id)&&sweet(id)===sweet(f)),i=like<0?top.findLastIndex(spare):like;
   if(i>=0)out.unshift(...top.splice(i,1));
  }
  const come=top.length<start?fresh.slice(0,start-top.length):[];
  ids=[...top,...come,...out,...rest.filter(id=>!come.includes(id))];
 }
 return lead(ids,own.chosen);
}
export const soldOut=t=>t.favourites.filter(f=>!onShelf(product(f.id))).map(f=>f.id);
