import cv2, numpy as np, sys
from PIL import Image, ImageEnhance
def load(n):
    im=Image.open(f'../cutouts/{n}.png').convert('RGBA'); r,g,b,a=im.split()
    rgb=Image.merge('RGB',(r,g,b)); rgb=ImageEnhance.Color(rgb).enhance(1.10); rgb=ImageEnhance.Contrast(rgb).enhance(1.05)
    return Image.merge('RGBA',(*rgb.split(),a))
def layer(size,items,k=1.0,sh=1.0,shadows=((9,15,13,.26),(3,5,4,.30))):
    W,H=size; out=np.zeros((H,W,4),np.float32)   # premultiplied
    def over(top,at):
        ta=at[...,None]; out[...,:3]=top*ta+out[...,:3]*(1-ta); out[...,3]=at+out[...,3]*(1-at)
    for n,cx,cy,s,rot in items:
        im=load(n); s=s*0.5*k    # cut-outs are 2x the photo
        im=im.resize((max(1,round(im.width*s)),max(1,round(im.height*s))),Image.LANCZOS).rotate(rot,Image.BICUBIC,expand=True)
        L=Image.new('RGBA',(W,H),(0,0,0,0)); L.paste(im,(round(cx*k-im.width/2),round(cy*k-im.height/2)))
        a=np.asarray(L).astype(np.float32)/255; al=a[...,3]
        for dx,dy,sg,op in shadows:
            M=np.float32([[1,0,dx*k],[0,1,dy*k]]); b=cv2.GaussianBlur(cv2.warpAffine(al,M,(W,H)),(0,0),sg*k)*op*sh
            over(np.array([0.09,0.05,0.16],np.float32)[None,None]*np.ones((H,W,1),np.float32),b)
        over(a[...,:3],al)
    al=out[...,3:4]; rgb=np.where(al>0,out[...,:3]/np.maximum(al,1e-6),0)
    return Image.fromarray((np.dstack([rgb,al[...,0]]).clip(0,1)*255).round().astype(np.uint8),'RGBA')
CARD=[ # name, centre x, centre y (on 1120 x 706), size, turn
 ('fish_green',728,70,0.90,8),
 ('bubblegum2',898,166,1.08,10),
 ('raspberry',742,216,0.86,0),
 ('pear',1086,214,0.98,-14),
 ('rhubarb',1056,48,0.90,24),
 ('peach',838,372,0.98,-8),
 ('blackberry',985,318,0.88,0),
 ('raspberry_skull',1040,492,1.10,-10),
 ('blackberry',684,352,0.76,40),
 ('fish_orange',752,528,0.88,14),
 ('raspberry',918,628,0.90,60),
 ('pacifier',700,658,0.88,-8),
 ('fish_red',1086,694,0.92,14),
]
if __name__=='__main__':
    im=layer((1120,706),CARD); im.save('card-candies.png')
    for n,c in (('blue','#004AAD'),('pink','#F9BFD5'),('gold','#FCD34D')):
        b=Image.new('RGBA',(1120,706),c); b.alpha_composite(im); b.convert('RGB').save(f'try-{n}.png')
    s=Image.new('RGB',(1120*2+20,706*2+20),'#fdeaf2'); s.paste(Image.open('try-blue.png'),(0,0)); s.paste(Image.open('try-pink.png'),(1140,0)); s.paste(Image.open('try-gold.png'),(0,726)); s.save('try.png')
