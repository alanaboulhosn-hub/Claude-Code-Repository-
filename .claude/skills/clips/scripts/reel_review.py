#!/usr/bin/env python3
"""Measure a Reel for review: the facts a reviewer cannot get from watching once.

  python3 reel_review.py measure REEL.mp4 OUTDIR

Writes into OUTDIR:
  facts.json        length, size, sound, cuts, average shot length, and a timeline in half seconds:
                    motion (how much the picture changes), loudness (dB), and a cut marker
  hook.jpg          the first 3 seconds, a frame every 0.25 s (what a thumb sees before it decides)
  sheet-N.jpg       the whole reel, a frame every 0.5 s with timestamps (for the beat map)
  last.jpg          the last 3 seconds, a frame every 0.25 s (the payoff and the loop back to the start)
  first-last.jpg    the first and last frame side by side (does the end flow back into the start?)
  timeline.png      motion, loudness and cuts drawn over time: flat stretches are where attention drops

Speech: use ../fika-video-edit/scripts/fika_video.py transcribe REEL.mp4 OUT.words.json for the words.
Needs ffmpeg and Pillow.
"""
import json
import math
import os
import re
import subprocess
import sys

from PIL import Image, ImageDraw, ImageFont


def run(cmd):
    return subprocess.run(cmd, capture_output=True, text=True)


def probe(path):
    d = json.loads(run(['ffprobe', '-v', 'error', '-print_format', 'json', '-show_format', '-show_streams', path]).stdout)
    v = next((s for s in d['streams'] if s['codec_type'] == 'video'), None)
    a = next((s for s in d['streams'] if s['codec_type'] == 'audio'), None)
    w, h = (v['width'], v['height']) if v else (0, 0)
    rot = 0
    for sd in (v or {}).get('side_data_list', []) or []:
        rot = int(sd.get('rotation', rot))
    if abs(rot) in (90, 270):
        w, h = h, w
    return {'duration': round(float(d['format'].get('duration', 0)), 2), 'width': w, 'height': h, 'audio': bool(a)}


def frames(src, times, size=270):
    """One frame per time, as PIL images (portrait thumbnails)."""
    out = []
    for t in times:
        r = subprocess.run(['ffmpeg', '-v', 'error', '-ss', f'{t:.3f}', '-i', src, '-frames:v', '1', '-vf', f'scale={size}:-2',
                            '-f', 'image2pipe', '-vcodec', 'png', '-'], capture_output=True)
        if r.stdout:
            from io import BytesIO
            out.append((t, Image.open(BytesIO(r.stdout)).convert('RGB')))
    return out


def sheet(items, path, cols=6, label=True):
    if not items:
        return
    w, h = items[0][1].size
    rows = math.ceil(len(items) / cols)
    im = Image.new('RGB', (cols * w, rows * (h + (22 if label else 0))), 'white')
    dr = ImageDraw.Draw(im)
    try:
        font = ImageFont.truetype('DejaVuSans-Bold.ttf', 16)
    except OSError:
        font = ImageFont.load_default()
    for i, (t, f) in enumerate(items):
        x, y = (i % cols) * w, (i // cols) * (h + (22 if label else 0))
        im.paste(f, (x, y))
        if label:
            dr.text((x + 6, y + h + 2), f'{t:.2f}s', fill='black', font=font)
    im.save(path, quality=85)


def measure(src, out):
    os.makedirs(out, exist_ok=True)
    info = probe(src)
    dur = info['duration']
    step = 0.5
    n = max(1, int(math.ceil(dur / step)))

    # motion: the scene score of every frame (0 = still, 1 = a whole new picture), averaged per half second
    r = run(['ffmpeg', '-hide_banner', '-i', src, '-vf', "select='gte(scene,0)',metadata=print", '-an', '-f', 'null', '-'])
    pts = [float(x) for x in re.findall(r'pts_time:([0-9.]+)', r.stderr)]
    sc = [float(x) for x in re.findall(r'lavfi\.scene_score=([0-9.]+)', r.stderr)]
    motion = [[] for _ in range(n)]
    cuts = []
    for t, s in zip(pts, sc):
        i = min(n - 1, int(t / step))
        motion[i].append(s)
        # a cut: a big jump in the picture (0.18 holds for phone footage and for screen recordings, whose app frame
        # dampens the score), not in the first 0.2 s, and not right after another cut
        if s >= 0.18 and t >= 0.2 and (not cuts or t - cuts[-1] > 0.25):
            cuts.append(round(t, 2))
    motion = [round(sum(m) / len(m), 3) if m else 0 for m in motion]

    # loudness per half second (RMS dB), from the sound track
    loud = [None] * n
    if info['audio']:
        r = run(['ffmpeg', '-hide_banner', '-i', src, '-af', f'asetnsamples=n={int(44100 * step)},astats=metadata=1:reset=1,'
                 'ametadata=print:key=lavfi.astats.Overall.RMS_level', '-ar', '44100', '-vn', '-f', 'null', '-'])
        ts = [float(x) for x in re.findall(r'pts_time:([0-9.]+)', r.stderr)]
        vs = re.findall(r'RMS_level=(-?[0-9.]+|-inf)', r.stderr)
        for t, v in zip(ts, vs):
            i = min(n - 1, int(t / step))
            loud[i] = -90.0 if v == '-inf' else round(float(v), 1)

    shots = [0.0] + cuts + [dur]
    lens = [round(b - a, 2) for a, b in zip(shots, shots[1:]) if b - a > 0.05]
    facts = dict(info, cuts=cuts, shots=len(lens), avg_shot_s=round(sum(lens) / len(lens), 2) if lens else dur,
                 longest_shot_s=max(lens) if lens else dur, first_cut_s=cuts[0] if cuts else None,
                 timeline=[{'t': round(i * step, 1), 'motion': motion[i], 'db': loud[i],
                            'cut': any(i * step <= c < (i + 1) * step for c in cuts)} for i in range(n)])
    with open(os.path.join(out, 'facts.json'), 'w') as f:
        json.dump(facts, f, indent=1)

    q = 0.25
    sheet(frames(src, [i * q for i in range(int(min(3.0, dur) / q) + 1) if i * q < dur]), os.path.join(out, 'hook.jpg'), cols=7)
    allt = [i * step for i in range(n)]
    for k in range(0, len(allt), 36):
        sheet(frames(src, allt[k:k + 36], 200), os.path.join(out, f'sheet-{k // 36 + 1}.jpg'), cols=9)
    st = max(0.0, dur - 3.0)
    sheet(frames(src, [st + i * q for i in range(int((dur - st) / q)) if st + i * q < dur - 0.05]), os.path.join(out, 'last.jpg'), cols=7)
    fl = frames(src, [0.0, max(0.0, dur - 0.08)], 360)
    sheet(fl, os.path.join(out, 'first-last.jpg'), cols=2)

    # timeline picture: motion (blue), loudness (pink), cuts (grey lines)
    W, H, pad = 1200, 360, 40
    im = Image.new('RGB', (W, H), 'white')
    dr = ImageDraw.Draw(im)
    x = lambda t: pad + (W - 2 * pad) * t / max(dur, 0.01)
    for c in cuts:
        dr.line([(x(c), pad), (x(c), H - pad)], fill=(200, 200, 200), width=1)
    mm = max(motion) or 1
    dr.line([(x(i * step + step / 2), H - pad - (H - 2 * pad) * m / mm) for i, m in enumerate(motion)], fill=(0, 74, 173), width=3)
    ld = [(i, v) for i, v in enumerate(loud) if v is not None and v > -80]
    if len(ld) > 1:
        lo, hi = min(v for _, v in ld), max(v for _, v in ld)
        dr.line([(x(i * step + step / 2), H - pad - (H - 2 * pad) * (v - lo) / ((hi - lo) or 1)) for i, v in ld], fill=(214, 51, 108), width=3)
    for s in range(0, int(dur) + 1):
        dr.text((x(s) - 4, H - pad + 8), f'{s}s', fill='black')
    dr.text((pad, 10), 'blue = picture change   pink = loudness   grey = cuts', fill='black')
    im.save(os.path.join(out, 'timeline.png'))

    print(json.dumps({k: v for k, v in facts.items() if k != 'timeline'}, indent=1))
    print('wrote', out)


if __name__ == '__main__':
    a = sys.argv
    if len(a) >= 4 and a[1] == 'measure':
        measure(a[2], a[3])
    else:
        print(__doc__)
