from compose import layer
from PIL import Image
M=[('fish_green',152,86,0.78,8),('bubblegum2',346,146,0.95,10),('raspberry',84,190,0.80,0),('peach',196,262,0.90,-8),('pear',384,322,0.86,-14),
   ('blackberry',72,356,0.80,20),('fish_orange',150,462,0.78,14),('raspberry_skull',338,474,0.90,-10),('raspberry',206,546,0.72,60),('blackberry',270,366,0.66,0)]
im=layer((460,600),M,shadows=((3,6,4,.34),)); im.save('mail-candies-full.png')
im.quantize(colors=256,method=Image.Quantize.FASTOCTREE,dither=Image.Dither.FLOYDSTEINBERG).save('mail.png',optimize=True)
import os; print(os.path.getsize('mail.png')//1024,'KB')
