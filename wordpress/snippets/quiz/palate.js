// What each candy tastes of: our tasting notes. Names, prices, labels and stock come from the shop itself.
export const flavors={Berries:[106,99,111,104,122,93,108,107,125,121],Peach:[109],Apple:[101],Melon:[117,113],Cherry:[116],Lemon:[118,122],'Mixed fruit':[103,102,112,118,119,115,100,92],Rhubarb:[105],Cola:[124,90],Pear:[123],Pineapple:[114],'Banana toffee':[110],Liquorice:[107],Bubblegum:[120]};
export const labels=id=>Object.keys(flavors).filter(f=>flavors[f].includes(id));
