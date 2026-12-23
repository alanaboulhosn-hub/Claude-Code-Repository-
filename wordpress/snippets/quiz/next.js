// Returning customers: what their past mixes say about their taste, and their next mix.
import {product,count,onShelf,sweets,ready} from './mix.js';
import {affinity,labels} from './palate.js';
// A customer is {orders:[{day,items}]}, oldest order first. items: [candy, scoops of 100 g], or one Ready Mix bag.
// Only for the owner's private preview, so the version for returning customers can be seen without an account:
export const madeUp={orders:[
  {day:'24 September',items:[[124,2],[122,1],[116,1],[113,1]]},
  {day:'2 November',items:[[124,1],[122,1],[116,1],[111,1],[103,1]]},
  {day:'29 November',items:[[122,1],[116,1],[117,1],[118,1],[109,1]]}]};
export const leanings={sweet:'Sweet only',msweet:'Mostly sweet',even:'Half & half',msour:'Mostly sour',sour:'Sour only'};
const sweetScoops={sweet:[5],msweet:[4],even:[2,3],msour:[1],sour:[0]};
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
export function allowed(t,s,bag=[]){
 const only=t.lean==='sweet'||t.lean==='sour';
 return sweets.filter(p=>onShelf(p)&&s.rated[p.id]!=='no'&&s.keep[p.id]!==false&&count(bag,p.id)<p.max
  &&t.rules.every(r=>p.tags.includes(r))&&(!only||p.kind===t.lean));
}
const isBubs=id=>product(id).name.startsWith('BUBS');
// how well a candy they have not had fits: their flavours first, then what goes with them, then the brand they buy
export function fit(t,id){
 const hit=labels(id).filter(f=>t.likes.includes(f)).length;
 const flavour=hit?7:affinity({likes:t.likes,star:''},id)/12;
 // salty liquorice divides people, so it is only a surprise for someone who likes liquorice
 if(labels(id).includes('Liquorice')&&!t.likes.includes('Liquorice'))return -8;
 return flavour+(isBubs(id)&&t.favourites.some(f=>isBubs(f.id))?1:0);
}
const combos=(list,k)=>k===0?[[]]:list.flatMap((x,i)=>combos(list.slice(i+1),k-1).map(r=>[x,...r]));
// 500 g: three scoops they love and two new ones. Fewer favourites on the shelf means more new ones, and the reverse.
export function nextMix(t,s,bag=[]){
 const pool=allowed(t,s,bag),open=new Set(pool.map(p=>p.id));
 const favs=t.favourites.filter(f=>open.has(f.id)).slice(0,9);
 const fresh=pool.filter(p=>!t.known.includes(p.id)).map(p=>({id:p.id,score:fit(t,p.id)})).sort((x,y)=>y.score-x.score).slice(0,14);
 const goal=sweetScoops[t.lean];
 for(const loved of [3,2,4,1,5,0]){
  let best=null,top=-Infinity;
  for(const set of combos(favs,Math.min(loved,favs.length))){
   const ids=set.map(f=>f.id);
   for(const f of set)if(ids.length<loved&&product(f.id).max-count(bag,f.id)>1)ids.push(f.id);
   if(ids.length!==loved)continue;
   const base=set.reduce((v,f)=>v+f.score,0);
   for(const extra of combos(fresh,5-loved)){
    const all=ids.concat(extra.map(e=>e.id)),sweet=all.filter(id=>product(id).kind==='sweet').length;
    const off=Math.min(...goal.map(g=>Math.abs(g-sweet)));
    const same=extra.filter((e,i)=>extra.slice(0,i).some(o=>labels(o.id).some(f=>labels(e.id).includes(f)))).length;
    const score=base+extra.reduce((v,e)=>v+e.score,0)-off*5-same*2;
    if(score>top+1e-7){top=score;best=all}
   }
  }
  if(best)return best;
 }
 return null;
}
export const soldOut=t=>t.favourites.filter(f=>!onShelf(product(f.id))).map(f=>f.id);
export function nextSwaps(t,s,bag,ids,index){
 const rest=ids.toSpliced(index,1);
 return allowed(t,s,bag).filter(p=>p.id!==ids[index]&&count(bag,p.id)+count(rest,p.id)<p.max)
  .sort((x,y)=>rank(y.id)-rank(x.id));
 function rank(id){const f=t.favourites.find(p=>p.id===id);return (ids.includes(id)?-20:0)+(f?8+f.score:fit(t,id))}
}
