// catalog: the candies as the shop has them right now (GET /wp-json/fika/v1/quiz/data), passed in when the quiz opens
import {catalog} from './data.js';
export const onShelf=p=>p.stock;
export const product = id => catalog.find(p=>p.id===id);
export const money = cents => '$'+(cents/100).toFixed(2);
export const wt = n => n>=10?n/10+' kg':n*100+' g';
export const ready = p=>p.kind==='ready-mix';
export const price = list=>money(list.reduce((v,i)=>v+product(i).price,0));
export const weight = list=>wt(list.reduce((v,i)=>v+(ready(product(i))?5:1),0));
export const count = (list,id)=>list.filter(x=>x===id).length;
export const diets={'gelatin-free':'Gelatin-free','gluten-free':'Gluten-free',vegan:'Vegan'};
export const note={109:'Sugary peach slices',99:'Sugar-coated strawberry',106:'Chewy forest berries',103:'Fruity sugar rings',102:'Tropical gummies',101:'Sugared apple',104:'Chewy strawberry',105:'Chewy rhubarb',91:'Soft and sweet',93:'Sugared raspberry',117:'Tangy melon slices',116:'Tart cherry gummies',113:'Sour watermelon',111:'Tangy strawberry',112:'Mixed fruit with a kick',118:'Zesty lemon and fruit',122:'Lemon and raspberry',124:'Sour cola foam',108:'Soft berry foam',123:'Soft pear foam',119:'Sour mixed fruit',125:'Sour blue raspberry',115:'Swedish fish with a kick',110:'Banana and toffee foam',107:'Raspberry and salty liquorice',114:'Sour pineapple',100:'Classic fruity fish',90:'Fizzy cola',92:'Fizzy fruit',120:'Sour bubblegum',121:'Mini berry ovals'};
export const sweets=[109,122,106,113,103,116,99,117,101,118,102,111,105,112,104,93,91,124,108,123,119,125,115,110,107,114,100,90,92,120,121].map(product);
import {flavors,labels,finish,textures,hasBite,affinity} from './palate.js';
export {flavors};
export const blank=()=>({taste:'',balance:'even',likes:[],star:'',avoid:[],rules:['gelatin-free'],skip:[],size:5,bite:'',kick:0,pairSide:'',extra:false});
export const matches=(a,id)=>a.likes.filter(f=>flavors[f].includes(id));
export const inTaste=(a,p)=>a.taste==='both'||p.kind===a.taste;
export const valid=(bag,items)=>items.every(id=>product(id)&&onShelf(product(id))&&count(bag,id)+count(items,id)<=product(id).max);
export const eligible=(a,bag=[])=>sweets.filter(p=>onShelf(p)&&inTaste(a,p)&&a.rules.every(r=>p.tags.includes(r))&&!a.skip.includes(p.id)
 &&!a.avoid.some(f=>flavors[f].includes(p.id))&&count(bag,p.id)<p.max);
export const missingSide=a=>{
 if(a.taste!=='both'||!a.likes.length)return '';
 return ['sweet','sour'].find(side=>!a.likes.some(f=>flavors[f].some(id=>product(id).kind===side&&onShelf(product(id)))))||'';
};
export const missingLikes=(a,bag)=>a.likes.filter(f=>!eligible(a,bag).some(p=>flavors[f].includes(p.id)));
export const isPair=(a,id)=>a.likes.length>0&&!matches(a,id).length;
export function role(a,id){
 if(!isPair(a,id))return 'direct';
 if(!affinity(a,id))return '';
 if(a.pairSide)return a.pairSide===product(id).kind&&a.pairSide===missingSide(a)?'side':'';
 return a.extra?'extra':'';
}
export function sensory(a,bag){
 const pool=eligible(a,bag).filter(p=>role({...a,extra:false},p.id));
 const bites=Object.keys(textures).filter(b=>pool.some(p=>hasBite(p.id,b))&&pool.some(p=>!hasBite(p.id,b)));
 const askKick=[1,2].every(k=>pool.some(p=>finish[p.id]===k));
 return {bites,askKick,ask:!!bites.length||askKick};
}
export function splits(a){
 if(a.taste==='sweet')return [a.size];
 if(a.taste==='sour')return [0];
 if(a.balance==='even')return [...new Set([Math.floor(a.size/2),Math.ceil(a.size/2)])];
 return [Math.round(a.size*(a.balance==='sweet'?2:1)/3)];
}
// Score individual products with diminishing returns for repeats. Respect explicit
// flavors before sensory preferences, then use variety to break close calls.
function value(a,p,n,kind){
 const paired=kind!=='direct',id=p.id;
 const bite=a.bite&&hasBite(id,a.bite)?22:0;
 const tang=a.kick&&a.kick===finish[id]?26:0;
 const blend=!paired&&a.likes.length&&labels(id).some(f=>!a.likes.includes(f));
 const fit=(paired?affinity(a,id):0)+bite+tang-(blend?14:0)-(p.tags.includes('pork-gelatin')?9:0);
 return n*fit+12-n*(n-1)*1.6;
}
function distribution(a,portions){
 if(portions.length<2)return 0;
 // Each unit is half a scoop so a dual-flavor product is never counted twice.
 const total=portions.reduce((v,n)=>v+n,0)/2;
 const lead=a.likes.indexOf(a.star),k=portions.length;
 const target=lead<0?total/k:Math.max(total/k,Math.min(Math.ceil(total*.6),total-k+1));
 const other=lead<0?target:(total-target)/(k-1);
 const error=portions.reduce((v,n,i)=>v+(n/2-(i===lead?target:other))**2,0);
 return -Math.round(error*100);
}
const shares=(a,id)=>{
 const hit=matches(a,id);
 return a.likes.map(f=>hit.includes(f)?2/hit.length:0);
};
function candidates(a,bag){
 return eligible(a,bag).map(p=>({p,kind:role(a,p.id),unit:shares(a,p.id),limit:p.max-count(bag,p.id)})).filter(x=>x.kind);
}
function acceptable(a,split,extra,parts){
 return splits(a).includes(split)&&extra===Number(a.extra)&&parts.every(n=>n>0);
}
// Bounded dynamic programming. For each combination of amount, sweet scoops,
// discovery count and flavor shares, retain the best feasible partial bag.
// Future options depend only on that state because each SKU is visited once.
export function plan(a,bag=[]){
 if(a.likes.length>3||!a.taste||a.extra&&(!a.likes.length||a.pairSide))return null;
 const s=splits(a),maxSweet=Math.max(...s),maxSour=a.size-Math.min(...s);
 const empty={ids:[],sweet:0,extra:0,parts:a.likes.map(()=>0),score:0};
 const states=new Map([[0,empty]]);
 for(const {p,kind,unit,limit} of candidates(a,bag)){
  const sweet=p.kind==='sweet',bonus=kind==='extra';
  for(const old of [...states.values()]){
   const max=Math.min(a.size-old.ids.length,limit,bonus?1-old.extra:Infinity,sweet?maxSweet-old.sweet:maxSour-(old.ids.length-old.sweet));
   for(let n=1;n<=max;n++){
    const total=old.ids.length+n,ns=old.sweet+(sweet?n:0),extra=old.extra+(bonus?n:0);
    const parts=old.parts.map((v,i)=>v+unit[i]*n);
    const key=parts.reduce((v,f)=>v*32+f,(total*12+ns)*2+extra);
    const score=old.score+value(a,p,n,kind);
    if(!states.has(key)||states.get(key).score<score-1e-7){
     states.set(key,{ids:old.ids.concat(Array(n).fill(p.id)),sweet:ns,extra,parts,score});
    }
   }
  }
 }
 let best=null,top=-Infinity;
 for(const {ids,sweet,extra,parts,score} of states.values()){
  if(ids.length!==a.size||!acceptable(a,sweet,extra,parts))continue;
  const rank=score+distribution(a,parts);
  if(rank>top+1e-7){top=rank;best=ids}
 }
 return best;
}
// Score a complete list independently so manual swaps obey the same constraints.
export function scoreBag(a,bag,ids){
 if(ids.length!==a.size||!valid(bag,ids))return -Infinity;
 let sweet=0,extra=0,score=0;
 const parts=a.likes.map(()=>0),pool=candidates(a,bag);
 for(const id of new Set(ids)){
  const row=pool.find(c=>c.p.id===id);
  if(!row)return -Infinity;
  const {p,unit,kind}=row,n=count(ids,id);
  if(p.kind==='sweet')sweet+=n;
  if(kind==='extra')extra+=n;
  unit.forEach((v,i)=>parts[i]+=n*v);
  score+=value(a,p,n,kind);
 }
 return acceptable(a,sweet,extra,parts)?score+distribution(a,parts):-Infinity;
}
export function swaps(a,bag,ids,index){
 return eligible(a,bag).filter(p=>p.id!==ids[index])
 .map(p=>({p,score:scoreBag(a,bag,ids.with(index,p.id))}))
 .filter(x=>Number.isFinite(x.score)).sort((x,y)=>y.score-x.score).map(x=>x.p);
}
export function options(a,bag){
 return [3,5,10].map(size=>{
   const strict=plan({...a,extra:false,size},bag);
   const plus=a.likes.length&&!a.pairSide?plan({...a,extra:true,size},bag):null;
   return {size,strict,plus};
 });
}
