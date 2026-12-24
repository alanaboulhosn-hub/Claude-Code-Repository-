// catalog: the candies as the shop has them right now (GET /wp-json/fika/v1/quiz/data), passed in when the quiz opens
import {catalog} from './data.js';
import {suits} from './palate.js';
export const onShelf=p=>p.stock;
export const product = id => catalog.find(p=>p.id===id);
export const money = cents => '$'+(cents/100).toFixed(2);
export const wt = n => n>=10?n/10+' kg':n*100+' g';
export const ready = p=>p.kind==='ready-mix';
export const price = list=>money(list.reduce((v,i)=>v+product(i).price,0));
export const count = (list,id)=>list.filter(x=>x===id).length;
export const diets={'gelatin-free':'Gelatin-free','gluten-free':'Gluten-free',vegan:'Vegan'};
export const note={109:'Sugary peach slices',99:'Sugar-coated strawberry',106:'Chewy forest berries',103:'Fruity sugar rings',102:'Tropical gummies',101:'Sugared apple',104:'Chewy strawberry',105:'Chewy rhubarb',91:'Soft and sweet',93:'Sugared raspberry',117:'Tangy melon slices',116:'Tart cherry gummies',113:'Sour watermelon',111:'Tangy strawberry',112:'Mixed fruit with a kick',118:'Zesty lemon and fruit',122:'Lemon and raspberry',124:'Sour cola foam',108:'Soft berry foam',123:'Soft pear foam',119:'Sour mixed fruit',125:'Sour blue raspberry',115:'Swedish fish with a kick',110:'Banana and toffee foam',107:'Raspberry and salty liquorice',114:'Sour pineapple',100:'Classic fruity fish',90:'Fizzy cola',92:'Fizzy fruit',120:'Sour bubblegum',121:'Mini berry ovals'};
export const sweets=[109,122,106,113,103,116,99,117,101,118,102,111,105,112,104,93,91,124,108,123,119,125,115,110,107,114,100,90,92,120,121].map(product);
export const valid=(bag,items)=>items.every(id=>product(id)&&onShelf(product(id))&&count(bag,id)+count(items,id)<=product(id).max);
// A new customer's answers. skip: candies they swapped away. chosen: candies they swapped in themselves.
// texture and flavor: a key from palate.js, or 'any'.
export const blank=()=>({taste:'',texture:'',flavor:'',rules:['gelatin-free'],skip:[],chosen:[]});
export const free=(bag,id)=>product(id).max-count(bag,id);
export const may=(p,rules,skip,bag)=>onShelf(p)&&free(bag,p.id)>0&&!skip.includes(p.id)&&rules.every(r=>p.tags.includes(r));

// HOW SURE WE ARE that someone will like a candy. The shop works it out from its own orders (fika_quiz_learn in the
// PHP): how often a candy is in a bag when it is on sale, for bags of everything, only sweet and only sour. Replaying
// real orders, this predicts a bag far better than asking for flavours does. As log odds; higher is surer.
export const odds=(id,taste='both')=>(product(id).odds?.[{both:0,sweet:1,sour:2}[taste]]??-200-10*sweets.findIndex(p=>p.id===id))/100;
// what of their answers a candy has: 3 = their flavour, 2 = their texture, 5 = both
export const fits=(a,id)=>(suits('flavor',a.flavor,id)?3:0)+(suits('texture',a.texture,id)?2:0);
export const offer=(a,bag=[],skip=[])=>sweets.filter(p=>(a.taste==='both'||p.kind===a.taste)&&may(p,a.rules,skip,bag)).map(p=>p.id);
// Surest first: what they told us leads, and between two that fit equally well, what the shop's customers pick most. What
// they swapped in themselves is surest of all.
export function ranked(a,bag=[]){
 const sure=id=>10*fits(a,id)+odds(id,a.taste),ids=offer(a,bag,a.skip).sort((x,y)=>sure(y)-sure(x));
 // they asked for both, so the last two to go are one sweet and one sour
 if(a.taste==='both'&&ids.length>1){
  const other=ids.findIndex(id=>product(id).kind!==product(ids[0]).kind);
  if(other>1)ids.splice(1,0,...ids.splice(other,1));
 }
 return lead(ids,a.chosen);
}
// the candies that fit every answer, or the nearest to it: they get a double scoop
export function closest(a,ids){
 const best=Math.max(0,...ids.map(id=>fits(a,id)));
 return best?ids.filter(id=>fits(a,id)===best):[];
}
export const lead=(ids,chosen)=>[...chosen.filter(id=>ids.includes(id)),...ids.filter(id=>!chosen.includes(id))];

// THE MIX AS A LADDER: one step for every 100 g, and a mix of n steps is always the first n. So a smaller mix is the same
// mix without the candies we are least sure of, and going back up brings back the same ones.
// ids: surest first. start: the steps we suggest. Up to there it holds 100 g of each candy, the way people fill a bag, and
// 200 g of up to two of top (closest); with fewer candies than steps more of the surest get 200 g. Above it: the next
// surest candies, then another 100 g of each.
export const most=30;
export function ladder(ids,start,bag=[],chosen=[],top=[]){
 const got=new Map(),give=id=>got.set(id,(got.get(id)||0)+1),more=id=>(got.get(id)||0)<free(bag,id);
 const twice=top.filter(id=>free(bag,id)>1).slice(0,2),first=ids.slice(0,start-twice.length),own=id=>chosen.includes(id);
 first.forEach(give);
 let left=start-first.length;
 for(const id of [...twice,...first.filter(i=>!own(i)),...first.filter(own)])if(left&&got.get(id)===1&&more(id)){give(id);left--;}
 const steps=first.flatMap(id=>Array(got.get(id)).fill(id)),size=steps.length;
 for(let n=1;steps.length<most&&ids.some(more);n++)for(const id of ids)if((got.get(id)||0)<n&&more(id)){give(id);steps.push(id);}
 return {ids,steps:steps.slice(0,most),size};
}
