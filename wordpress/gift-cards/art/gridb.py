import cv2, numpy as np
img=cv2.imread('/home/user/Claude-Code-Repository-/wordpress/pages/media/fika-hero-candies-phone.jpg')
L=[('peach',(945,420,1158,626)),('pear2',(985,1028,1182,1215)),('fish_orange',(895,808,1188,1026)),('fish_red',(1330,830,1600,1090)),('raspberry2',(350,253,485,380)),('blackberry',(1230,714,1362,842)),('rhubarb',(690,700,905,850)),('fish_green',(1565,245,1855,435))]
tiles=[]
for n,(x0,y0,x1,y1) in L:
    S=3; p=cv2.resize(img[y0:y1,x0:x1],None,fx=S,fy=S,interpolation=cv2.INTER_CUBIC)
    for x in range((x0//20+1)*20,x1,20):
        c=(90,90,90) if x%100 else (0,0,0); cv2.line(p,((x-x0)*S,0),((x-x0)*S,p.shape[0]),c,1 if x%100 else 2)
        if x%40==0: cv2.putText(p,str(x),((x-x0)*S+2,12),0,0.42,(0,0,0),1,cv2.LINE_AA)
    for y in range((y0//20+1)*20,y1,20):
        c=(90,90,90) if y%100 else (0,0,0); cv2.line(p,(0,(y-y0)*S),(p.shape[1],(y-y0)*S),c,1 if y%100 else 2)
        if y%40==0: cv2.putText(p,str(y),(2,(y-y0)*S-2),0,0.42,(0,0,0),1,cv2.LINE_AA)
    t=np.full((820,960,3),255,np.uint8); t[:min(820,p.shape[0]),:min(960,p.shape[1])]=p[:820,:960]; cv2.putText(t,n,(10,810),0,0.8,(0,0,255),2); tiles.append(t)
cv2.imwrite('grid3.png',np.vstack([np.hstack(tiles[:2]),np.hstack(tiles[2:4])]))
cv2.imwrite('grid4.png',np.vstack([np.hstack(tiles[4:6]),np.hstack(tiles[6:8])]))
