// What each candy tastes of: our tasting notes. Names, prices, labels and stock come from the shop itself.
export const flavors={Berries:[106,99,111,104,122,93,108,107,125,121],Peach:[109],Apple:[101],Melon:[117,113],Cherry:[116],Lemon:[118,122],'Mixed fruit':[103,102,112,118,119,115,100,92],Rhubarb:[105],Cola:[124,90],Pear:[123],Pineapple:[114],'Banana toffee':[110],Liquorice:[107],Bubblegum:[120]};
export const labels=id=>Object.keys(flavors).filter(f=>flavors[f].includes(id));
// THE QUESTIONS for new customers, after sweet or sour. Every candy has one texture; its flavour can be in two groups when
// its name says so (Lemon Raspberry). An answer is only offered while a candy for it is on the shelf.
export const textures={
 soft:{name:'Soft',tell:'Light and pillowy',is:[109,122,103,117,91,108,110,119,120,121,123,124]},
 chewy:{name:'Chewy',tell:'Something to bite into',is:[106,118,102,112,100,107]},
 sugar:{name:'Sugar-coated',tell:'A sparkly crunch first',is:[116,99,113,101,93,90,92,114,115,125]},
 filled:{name:'Filled',tell:'A soft centre inside',is:[104,111,105]}
};
// a group without a name of its own is called after its first two flavours on the shelf: Peach & apple
const groups={
 berry:{name:'Berries',has:{strawberry:[99,111,104],cherry:[116],raspberry:[122,93,107,125],'forest berries':[106,108,121]}},
 orchard:{tell:'Ripe and mellow',has:{peach:[109],apple:[101],rhubarb:[105],pear:[123]}},
 fresh:{tell:'Fresh and zesty',has:{melon:[113,117],lemon:[118,122],pineapple:[114]}},
 tutti:{name:'Tutti frutti',tell:'A little of every fruit',has:{'mixed fruit':[103,112,102,118,117,119,115,100,92],cola:[124,90],bubblegum:[120],'banana toffee':[110]}}
};
const upper=t=>t.charAt(0).toUpperCase()+t.slice(1);
// the answers to a question, from the candies they can have: {key,name,tell,ids}
export function answers(q,ids){
 if(q==='texture')return Object.entries(textures).map(([key,t])=>({key,name:t.name,tell:t.tell,ids:t.is.filter(i=>ids.includes(i))})).filter(t=>t.ids.length);
 return Object.entries(groups).map(([key,g])=>{
  const here=Object.entries(g.has).map(([f,l])=>[f,l.filter(i=>ids.includes(i))]).filter(([,l])=>l.length),words=here.map(([f])=>f),rest=g.name?words:words.slice(2);
  // one candy of each flavour first, so the tray shows them all
  const mixed=[0,1,2,3].flatMap(n=>here.map(([,l])=>l[n])).filter((i,n,all)=>i&&all.indexOf(i)===n);
  return {key,name:g.name||upper(words.slice(0,2).join(' & ')),tell:rest.length>(g.name?1:0)?(g.name?upper(rest.slice(0,3).join(', ')):'And '+rest.join(', ')):g.tell,ids:mixed};
 }).filter(g=>g.ids.length);
}
export const suits=(q,key,id)=>q==='texture'?!!textures[key]?.is.includes(id):Object.values(groups[key]?.has||{}).some(l=>l.includes(id));
