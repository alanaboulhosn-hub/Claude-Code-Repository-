import cv2, numpy as np
img=cv2.imread('/home/user/Claude-Code-Repository-/wordpress/pages/media/fika-hero-candies-phone.jpg')
L=[('pacifier2',(686,845,1000,1072)),('pacifier',(775,530,1052,800)),('bubblegum',(1035,232,1295,462)),('raspberry_skull',(455,905,680,1170)),('raspberry_skull3',(1432,1025,1692,1285)),('bubblegum2',(1295,232,1515,492))]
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
cv2.imwrite('grid1.png',np.vstack([np.hstack(tiles[:2])]))
cv2.imwrite('grid2.png',np.vstack([np.hstack(tiles[2:4]),np.hstack(tiles[4:6])]))
