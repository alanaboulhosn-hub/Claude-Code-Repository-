---
name: fika-reel-review
description: Analyse, rate and improve Fika's Instagram Reels (and Stories or video ads) against the owner's structure - a triple hook (written, visual, audio) that sparks emotion or curiosity, a body of nested hook loops with rising peaks, and a payoff that is anticipated all the way through and never disappoints. Use whenever the owner sends a Reel, a draft, a script, a storyboard or an idea for one and wants it reviewed, scored, rated, critiqued, "is this good?", "will this work?", "what should I change?", or before posting; also to review the owner's posted Reels with their Instagram numbers, and to plan a Reel's structure before filming. Use fika-video-edit to make the changes.
---

# Fika Reel review (hook, nested loops, payoff)

Fika is a Swedish pick-and-mix shop in Lebanon (swedishfikalb.com). The owner posts Reels and wants each one to keep
people watching to the end and leave them wanting the candy. This skill is how a Reel is judged: the same structure,
the same scores, the same kind of advice every time, so reviews can be compared and the owner learns what works.

**The structure the owner wants (their words, 20 Dec 2026):**
1. **Hook** - ideally all three types at once: **written** (words on screen), **visual** (what the eye sees first),
   **audio** (the first sound). It should spark an **emotion** or **curiosity** in the first second.
2. **Body** - a continuous chain of **nested hook loops**: each small climax answers something and opens the next
   question, so the emotion keeps rising and nobody feels the moment to leave.
3. **Payoff** - what the viewer was waiting for since the hook. Everything builds anticipation for it, and it must
   **not disappoint**: it lands at the end, it is clearly visible, and it is at least as good as promised.

## What you can and cannot judge

You see a Reel through still frames and measurements and know what is said through a transcript. You cannot feel
the music or the timing the way a person does, and you cannot predict views. So:
- Judge **structure** (is each part there, at the right time, clear on a phone with the sound off and on) with
  confidence; judge **feel** (is the song right, is it funny) carefully, and say so.
- Never invent numbers (retention %, "this will get 50k views"). With the owner's Instagram numbers, use them.
- Say how sure you are when it matters: "the frames show...", "from the transcript...", "I can't hear whether...".

## How to review a Reel

1. **Get the video file.** Instagram links cannot be downloaded here: ask the owner to send the file (or a screen
   recording). Also ask, only if not given: what the Reel is for (new followers, an offer, a product, a story), the
   caption, and, for a posted Reel, its numbers (see "With Instagram numbers").
2. **Measure it:** `python3 scripts/reel_review.py measure REEL.mp4 WORKDIR/review`
   It prints the facts (length, cuts, average shot length) and writes `hook.jpg` (the first 3 s, every 0.25 s),
   `sheet-N.jpg` (the whole Reel, every 0.5 s), `last.jpg` (the last 3 s), `first-last.jpg` and `timeline.png`
   (picture change in blue, loudness in pink, cuts in grey). **Look at every image.**
3. **Get the words:** `python3 ../fika-video-edit/scripts/fika_video.py transcribe REEL.mp4 WORKDIR/review/words.json`
   (if the speech model is blocked, follow fika-video-edit's "When the speech model is missing"). Read the on-screen
   text from the frames yourself.
4. **Map the beats** (template below): every hook, loop opening, peak, re-hook and the payoff, with its time.
5. **Score it** with `references/rubric.md` (12 criteria, 100 points). Score from what you saw, citing times.
6. **Write the review** in the format below, then **add a line to `reviews/log.md`**.
7. If the owner wants the changes made, hand the fixes to **fika-video-edit** (its plan.json), then measure and
   score the new version and show both scores.

## The framework in detail

### 1. Hook (0 to 3 s; the first 1 s decides)

A viewer decides in about one second whether to stop scrolling. The hook must make them feel something or need to
know something, before they can think.

| Hook | Strong | Weak |
|---|---|---|
| **Written** | On screen from the first frame; at most 7-8 words; readable in ~1.5 s; opens a question or makes a promise ("Peeling my favourite fruit", "The candy Sweden won't stop eating", "Guess the flavour"); inside the safe area (not the top 250 px or bottom 350 px of 1920); high contrast | Appears late, a long sentence, a logo or shop name, a plain label ("New candy"), covered by Instagram's buttons |
| **Visual** | Movement in frame 1 (pouring, tearing, a hand reaching); a close-up of texture or colour; something odd or unfinished (a wrapped object, a half-open bag, a "wrong" combination); a face with an expression; the payoff teased but not shown | A still or empty frame; a wide room shot; a logo or intro card; the phone being set down; the payoff fully shown at once |
| **Audio** | A sound with meaning in the first 0.5 s: a crinkle, a crunch, a pour, a fizz, a spoken first line ("You've been eating this wrong"), a recognisable song's strongest beat | Silence, room noise, a slow musical intro, "Hi guys, so today..." |

**The three must agree**: the words, the picture and the sound point at the same question. All three working
together is the target; two strong ones beat three weak ones.

**Emotion or curiosity** - name which one the hook triggers, and how:
- *Curiosity*: an open question (what's inside? which one wins? what does it taste like?), something hidden or
  unfinished, an unexpected twist on the familiar (the foil "fruit" that is an iced coffee), a number or a ranking.
- *Desire*: sensory close-ups (sugar crystals, glossy gummies, the squish), the satisfying sound.
- *Delight / surprise*: something playful or absurd, a reveal that breaks the pattern.
- *Belonging / identity*: "if you grew up with...", Swedish fika culture, Beirut life, a gift for someone.
- *Tension / stakes*: a challenge, a guess, a countdown, "will it fit in one bag?".
If you cannot name the emotion or question in one short sentence, the hook is weak.

### 2. Body: nested hook loops (rising peaks)

A loop = **open** a small question → **build** for a moment → **pay it off** with a small peak → and in the same
beat **open the next** question. The big question from the hook stays open over all of them (the outer loop); the
small loops sit inside it. Each peak should be a little stronger than the one before.

- **Cadence:** a new loop, re-hook or change every **~2-4 s** (a new angle, a new candy, a sound, a text line, a
  reveal, a reaction). This is about **new information**, not fast cutting: Fika's style is calm (shots of about
  2.5-6 s, see fika-video-edit), so loops come from what happens in the shot (a pour, a reveal, a new word on
  screen), not from more cuts.
- **Dead air:** any stretch of **~3 s or more** with no new information (flat blue *and* flat pink on
  `timeline.png`, no new words) is where people leave. Name each one with its times.
- **Rising stakes:** later peaks bigger than earlier ones (more candy, a better close-up, the final reveal near).
  A body whose best moment comes early "spends" the payoff.
- **Never close the outer loop early.** If the hook asked "what's inside?", the body may show glimpses but not the
  full answer before the payoff.
- **Sound off:** about 8 in 10 people watch without sound: every loop must also work in pictures and on-screen
  text (captions for speech, short text for the beats).

### 3. Payoff

- **Matches the promise:** exactly what the hook asked or promised, not something else.
- **Meets or beats expectation:** clearly shown, close, well lit, held long enough to enjoy (about 1-2 s), ideally
  with a final sensory peak (the bite, the crunch, the full bag, the reaction).
- **Placed late:** in the last ~15-25 % of the Reel; nothing long after it (a long end card or goodbye loses people
  and lowers the watch-through).
- **Loops back:** the last frame flows into the first (`first-last.jpg`) so the Reel replays smoothly; replays count.
- **Earns the next step** without breaking the mood: a soft prompt fitting Fika's voice ("Mix your own, link in
  bio"), or a question that invites comments. No hard sell over the payoff.
- **Disappointment warning signs:** the payoff is smaller than the hook implied, hidden behind text, shown too far
  away, cut off before it lands, or it is a logo/end card instead of the thing.

### Fika fit (check every time)

- Words on screen in the owner's voice: calm and sure, British spelling, no exclamation marks, no emojis in Fika's
  own voice, kilograms and grams (never "kilos").
- 9:16 (1080 x 1920), captions bold white with a dark outline, nothing important in Instagram's button areas.
- The candy is the star: close, colourful, in focus. Hands and real moments over staged ones.
- Honest: offers and prices on screen must match the shop; no promises the shop does not make.

## Beat map (fill in for every review)

```
time    layer        what happens                                  opens / closes        strength 1-5
0.0     hook-visual  foil-wrapped cup, knife cuts in               opens OUTER: what is it?   5
0.0     hook-text    "peeling my favourite fruit"                  opens OUTER (contradiction) 5
0.0     hook-audio   foil crinkle                                  supports                    4
1.0     loop 1       glimpse of coffee through the tear            closes "what is it?" (part) / opens "how much?"  4
...
9.0     payoff       full cup, sip                                 closes OUTER                 ?
```
Then one line: **the outer loop** (the question the whole Reel answers) and whether it stays open until the payoff.

## The review (always this format)

1. **Verdict** - one line: the score, the band (rubric), and the single biggest strength and weakness.
2. **Scorecard** - the 12 criteria from `references/rubric.md`, each with points and one line of evidence (with
   times). Total out of 100.
3. **Beat map** - as above, short.
4. **Top 3 fixes**, most impact first. Each: what, where (time), why (which part of the structure it fixes), and
   exactly how (new on-screen words in the owner's voice, which shot to move, where to cut, what sound to use).
5. **Hook rewrites** - 3 alternative hooks, each with its written, visual and audio part.
6. **If re-cut** - the new order of shots with times, ready for fika-video-edit's plan.json.
Keep it short enough to read on a phone: tables, short lines, no essays.

## Planning a Reel before filming

When the owner shares an idea or script instead of a video: write the beat map as a plan (hook in all three
layers, 3-5 loops with rising peaks, the payoff and how it loops back), a shot list to film (with the close-ups and
sounds to capture), and score the plan with the rubric, marking criteria that can only be judged on the footage.

## With Instagram numbers

Ask for: views, average watch time, the retention graph (screenshot), how many watched past 3 seconds ("skip
rate" / 3-second hold), likes, comments, shares, saves, follows from the Reel. Use them to check the review:
- A sharp drop in the first 3 s → the hook; a drop at a time on the graph → find that time on the beat map.
- Watch time near or above the length (replays) → the payoff and loop-back work.
- Shares and saves are the strongest signals of a payoff worth having; comments show curiosity or emotion.
Write the numbers into `reviews/log.md` next to the score, so the rubric can be checked against what really
happens on Fika's account. When a pattern shows up over several Reels (for example, sound-led hooks keep people
longer), note it under "What works for Fika" in `references/rubric.md`.

## Files

- `scripts/reel_review.py` - `measure`: facts, cuts, timeline, hook / whole / last frames.
- `references/rubric.md` - the 12 criteria, points and what each score means; bands; what works for Fika.
- `reviews/log.md` - one line per review (date, Reel, score, band, numbers when known).
- Making changes: `../fika-video-edit/SKILL.md`.
