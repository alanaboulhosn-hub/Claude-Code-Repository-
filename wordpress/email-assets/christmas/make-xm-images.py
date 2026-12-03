#!/usr/bin/env python3
"""Christmas versions of the email pictures (used only while the Christmas look is on, snippet 346).
Blue Fika lettering -> Christmas red; the footer's blue band -> pine, its pink lettering -> cream.
Sizes stay the same as the originals, so the emails' layout does not move. The logo gets the Santa hat (drawn by
hat-logo.js afterwards). Run from wordpress/email-assets: python3 christmas/make-xm-images.py"""
from PIL import Image
import colorsys, pathlib, glob
D = pathlib.Path(__file__).parent
BLUE = (0, 74, 173); RED = (179, 32, 44); PINE = (29, 90, 66); PINK = (253, 234, 242); CREAM = (251, 244, 232)

def is_blue(r, g, b):
    h, s, v = colorsys.rgb_to_hsv(r / 255, g / 255, b / 255)
    return 0.55 < h < 0.70 and s > 0.35

def blue_to(img, new):
    """blue pixels (any lightness, as anti-aliased edges are) take the new colour, keeping their shading"""
    im = img.convert('RGBA'); px = im.load()
    for y in range(im.size[1]):
        for x in range(im.size[0]):
            r, g, b, a = px[x, y]
            if a and is_blue(r, g, b):
                # how dark the pixel is relative to the Fika blue: 1 = the blue itself, 0 = white
                t = min(1, max(0, (1 - (r + g + b) / 765) / (1 - sum(BLUE) / 765)))
                px[x, y] = tuple(round(255 - (255 - c) * t) for c in new) + (a,)
    return im

def two_tone(img, a0, a1, b0, b1):
    """images in two colours (a0 band, a1 lettering, with blends between): a0 -> b0, a1 -> b1"""
    im = img.convert('RGBA'); px = im.load()
    d = [a1[i] - a0[i] for i in range(3)]; dd = sum(x * x for x in d)
    for y in range(im.size[1]):
        for x in range(im.size[0]):
            r, g, b, a = px[x, y]
            if not a:
                continue
            t = max(0, min(1, sum((c - a0[i]) * d[i] for i, c in enumerate((r, g, b))) / dd))
            px[x, y] = tuple(round(b0[i] + (b1[i] - b0[i]) * t) for i in range(3)) + (a,)
    return im

out = D
for f in ['fika-email-foot-top.png', 'fika-email-foot-bottom.png', 'fika-email-foot-wa.png', 'fika-email-foot-mail.png', 'fika-email-foot-ig.png']:
    im = Image.open(f)
    if f == 'fika-email-foot-top.png':  # the white above the wave stays white
        orig = im.convert('RGBA'); op = orig.load()
        im = two_tone(orig, BLUE, PINK, PINE, CREAM); rp = im.load()
        for y in range(orig.size[1]):
            for x in range(orig.size[0]):
                r, g, b, a = op[x, y]
                if r > 245 and g > 245 and b > 245:
                    rp[x, y] = (r, g, b, a)
    else:
        im = two_tone(im, BLUE, PINK, PINE, CREAM)
    im.convert(Image.open(f).mode).save(out / f.replace('fika-email-', 'fika-email-xm-'))
for f in sorted(glob.glob('fika-email-h-*.png')) + sorted(glob.glob('fika-email-r-*.png')) + ['fika-email-logo.png']:
    blue_to(Image.open(f), RED).save(out / f.replace('fika-email-', 'fika-email-xm-').replace('xm-logo', 'xm-logo-base'))
print('done')
