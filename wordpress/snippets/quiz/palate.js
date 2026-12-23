// Editorial tasting notes. Taste and product labels come from catalog.js.
// A rating of 1 is a fruity tang, 2 is a sharper finish.
export const flavors={Berries:[106,99,111,104,122,93,108,107,125,121],Peach:[109],Apple:[101],Melon:[117,113],Cherry:[116],Lemon:[118,122],'Mixed fruit':[103,102,112,118,119,115,100,92],Rhubarb:[105],Cola:[124,90],Pear:[123],Pineapple:[114],'Banana toffee':[110],Liquorice:[107],Bubblegum:[120]};
export const labels=id=>Object.keys(flavors).filter(f=>flavors[f].includes(id));
export const textures={Soft:[91,103,109,117,122,124,108,123,119,110,120,121],Chewy:[91,93,99,101,102,104,105,106,109,111,112,113,116,118,125,115,107,114,100,90,92],'Filled center':[104,105,111],'Sugar-coated':[93,99,101,103,109,111,112,116,117,124,119,125,115,114,90,92,120]};
export const finish={111:1,112:2,113:1,116:2,117:2,118:1,122:1,124:1,123:1,119:1,125:1,115:1,114:2,90:1,92:1,120:1};
export const names=['','Fruity tang','Big pucker'];
export const hasBite=(id,b)=>textures[b]?.includes(id);
const pairings={
 Berries:['Cherry','Rhubarb','Peach','Lemon','Apple','Melon'],
 Cherry:['Berries','Apple','Rhubarb','Peach','Mixed fruit','Cola'],
 Apple:['Peach','Cherry','Rhubarb','Berries','Lemon','Pear'],
 Peach:['Apple','Melon','Berries','Mixed fruit','Cherry','Pear'],
 Lemon:['Berries','Mixed fruit','Melon','Apple','Peach','Cola'],
 Melon:['Peach','Mixed fruit','Lemon','Berries','Apple','Pineapple'],
 'Mixed fruit':['Melon','Lemon','Peach','Apple','Berries','Pineapple'],
 Rhubarb:['Berries','Apple','Cherry','Peach','Lemon','Pear'],
 Cola:['Cherry','Lemon','Berries','Mixed fruit','Peach','Bubblegum'],
 Pear:['Apple','Peach','Berries','Rhubarb','Lemon','Melon'],
 Pineapple:['Mixed fruit','Melon','Peach','Lemon','Berries','Banana toffee'],
 'Banana toffee':['Berries','Peach','Pear','Cola','Mixed fruit','Melon'],
 Liquorice:['Berries','Cherry','Lemon','Cola','Apple','Mixed fruit'],
 Bubblegum:['Mixed fruit','Berries','Cola','Melon','Lemon','Peach']
};
// Rank a discovery against the full preference set. Lead flavor has twice the influence.
export function affinity(a,id){
 const target=labels(id);
 if(!a.likes.length||!target.length)return 0;
 let total=0,weight=0;
 for(const f of a.likes){
  const w=a.star===f?2:1;
  total+=w*target.reduce((v,t)=>{const i=pairings[f].indexOf(t);return v+(i<0?0:6-i)},0)/target.length;
  weight+=w;
 }
 return Math.round(10*total/weight);
}
