"""Candy cane cursor for the Fika Christmas look: normal (40 / 80 px) and, over links and buttons, tilted with a gold
sparkle (44 / 88 px). The top of the hook, top left, is the click point (5, 4)."""
import math
from PIL import Image, ImageDraw, ImageFilter


def cane_points(u):
    # the hook: a half circle from the shaft's top curling to the left and down, then the straight shaft
    cx, cy, r = 30 * u, 26 * u, 14 * u
    pts = []
    for i in range(0, 41):
        a = math.pi * (1.0 - i / 40.0) * -1  # from 180 deg (left) over the top to 0 deg (right)
        a = math.pi + math.pi * i / 40.0     # 180 -> 360 deg: left, over the top, to the right
        pts.append((cx + r * math.cos(a), cy + r * math.sin(a)))
    pts.insert(0, (cx - r, cy + 10 * u))     # the hook's tip hangs down a little on the left
    top = pts[-1]
    for i in range(1, 41):                   # the shaft, slanting down to the right
        t = i / 40.0
        pts.append((top[0] + 30 * u * t, top[1] + 58 * u * t))
    return pts


def cane(size, lit, tilt):
    S = 8
    W = size * S
    u = W / 100 * (.86 if tilt else 1)
    pts = cane_points(u)
    wid = int(11 * u)
    shape = Image.new('L', (W, W), 0)
    sd = ImageDraw.Draw(shape)
    sd.line(pts, fill=255, width=wid, joint='curve')
    for p in (pts[0], pts[-1]):
        sd.ellipse([p[0] - wid / 2, p[1] - wid / 2, p[0] + wid / 2, p[1] + wid / 2], fill=255)
    im = Image.new('RGBA', (W, W), (0, 0, 0, 0))
    outline = shape.filter(ImageFilter.MaxFilter(int(7 * u) | 1))
    im.paste((255, 255, 255, 255), (0, 0), outline)                      # white sticker outline, for dark pages
    dark = shape.filter(ImageFilter.MaxFilter(int(2.6 * u) | 1))
    im.paste((120, 18, 26, 255), (0, 0), dark)                            # a thin dark red edge
    body = Image.new('RGBA', (W, W), (255, 250, 243, 255))
    stripes = Image.new('L', (W, W), 0)
    stp = ImageDraw.Draw(stripes)
    # red stripes: short diagonal bands along the cane
    seg = 0.0
    for i in range(1, len(pts)):
        x0, y0 = pts[i - 1]
        x1, y1 = pts[i]
        L = math.hypot(x1 - x0, y1 - y0)
        if int(seg / (7 * u)) % 2 == 0:
            stp.line([pts[i - 1], pts[i]], fill=255, width=wid + 2)
        seg += L
    red = Image.new('RGBA', (W, W), (200, 32, 44, 255))
    body.paste(red, (0, 0), stripes)
    im.paste(body, (0, 0), shape)
    # a soft shine along the cane
    shine = Image.new('L', (W, W), 0)
    ImageDraw.Draw(shine).line([(p[0] - 2.2 * u, p[1] - 1.6 * u) for p in pts[5:-6]], fill=90, width=max(1, int(2.4 * u)))
    im.paste((255, 255, 255, 255), (0, 0), Image.composite(shine, Image.new('L', (W, W), 0), shape))
    if lit:
        g = Image.new('RGBA', (W, W), (0, 0, 0, 0))
        d = ImageDraw.Draw(g)
        sx, sy, k = 70 * u, 18 * u, 9 * u
        d.polygon([(sx, sy - k), (sx + k * .28, sy - k * .28), (sx + k, sy), (sx + k * .28, sy + k * .28), (sx, sy + k), (sx - k * .28, sy + k * .28), (sx - k, sy), (sx - k * .28, sy - k * .28)], fill=(244, 196, 74, 255))
        glow = Image.new('RGBA', (W, W), (0, 0, 0, 0))
        ImageDraw.Draw(glow).ellipse([sx - 2 * k, sy - 2 * k, sx + 2 * k, sy + 2 * k], fill=(255, 220, 120, 110))
        im = Image.alpha_composite(Image.alpha_composite(im, glow.filter(ImageFilter.GaussianBlur(5 * u))), g)
    if tilt:
        im = im.rotate(12, resample=Image.BICUBIC, center=(16 * u, 12 * u))
    return im.resize((size, size), Image.LANCZOS)


if __name__ == '__main__':
    for name, sz, lit, tilt in [('cane-40', 40, False, False), ('cane-80', 80, False, False), ('cane-lit-44', 44, True, True), ('cane-lit-88', 88, True, True)]:
        cane(sz, lit, tilt).save(name + '.png', optimize=True)
