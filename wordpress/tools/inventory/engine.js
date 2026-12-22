/*
 * Fika inventory: the stock maths, shared by the inventory page (inlined there) and the command-line tools.
 * No figures and no customer data live here. Weights are kilograms, times are milliseconds.
 *
 * How the stock of a candy is worked out:
 *   the latest count is the anchor; everything that happened after it moves the level.
 *   - a website order leaves the shelf when it is marked Fulfilled in WP Admin; until then it changes nothing
 *   - a Ready Mix takes its recipe; without a recipe the bag is shared equally over the candies of its group in stock
 *   - batches checked in, gifts, samples, sales outside the website and damaged candy are written down in the app
 *   - a bag that came back counts again only when somebody says it is back on the shelf
 */
(function (root) {
'use strict';
const DAY = 864e5, HOUR = 36e5, ZERO = 0.02;
const r3 = n => Math.round(n * 1000) / 1000;
const num = v => { const n = +v; return Number.isFinite(n) ? n : 0; };
const zone = new Intl.DateTimeFormat('en-CA', {timeZone: 'Asia/Beirut', year: 'numeric', month: '2-digit', day: '2-digit'});
const dayCache = new Map();
function dayOf(ms) { const k = Math.floor(ms / HOUR); let d = dayCache.get(k); if (!d) { d = zone.format(k * HOUR); dayCache.set(k, d); } return d; }
const dnum = d => Math.round(Date.UTC(+d.slice(0, 4), +d.slice(5, 7) - 1, +d.slice(8, 10)) / DAY);
const dstr = n => new Date(n * DAY).toISOString().slice(0, 10);
const noon = d => dnum(d) * DAY + 10 * HOUR;
const nice = d => new Date(dnum(d) * DAY).toLocaleDateString('en-GB', {day: 'numeric', month: 'long', timeZone: 'UTC'});
const kgs = n => { const a = Math.abs(n); return (a >= 100 ? n.toFixed(0) : a >= 10 ? n.toFixed(1) : n.toFixed(2)).replace(/\.0+$/, '').replace(/(\.\d)0$/, '$1') + ' kg'; };
const list = (a, max) => { const m = max || 4; const s = a.slice(0, m); const rest = a.length - s.length; if (rest > 0) return s.join(', ') + ' and ' + rest + ' more'; return s.length < 2 ? s.join('') : s.slice(0, -1).join(', ') + ' and ' + s[s.length - 1]; };

const DEFAULTS = {count_days: 7, low_days: 10, loss: 0.10, growth: 0.10, order_days: 17, lead_air: 10, lead_sea: 70, landed: 16, retail: 28, pace: 0, season: {}, cover_days: 90, tubs: [{id: 'plastic', name: 'Plastic tub', kg: 0.11}, {id: 'glass', name: 'Glass tub', kg: 0.2}], since: '2026-09-28', bb_days: 30};
const settingsOf = s => Object.assign({}, DEFAULTS, s || {});

// where an order stands for the shelf. Owner, 22 Dec 2026: only orders marked Fulfilled on the WP Admin orders page change
// any figure. As on that page, an order never marked either way counts as Fulfilled once it is Completed.
function orderState(o) {
  let p = num(o.p);
  if (!p && o.s === 'completed') p = o.r ? num(o.t) + DAY : num(o.c) || num(o.t);
  if (p) return {st: /^(failed|cancelled|undelivered|refunded)$/.test(o.s) ? 'back' : 'gone', at: p};
  if (o.s === 'processing' || o.s === 'on-hold' || o.s === 'completed') return {st: 'open', at: num(o.t)};
  return {st: 'none', at: num(o.t)};
}
const orderKg = o => { let g = 0; for (const k of ['l', 'm', 'x']) for (const v of Object.values(o[k] || {})) g += num(v); return g / 1000; };

function compute(input, now) {
  now = now || Date.now();
  const S = settingsOf(input.settings), shop = input.shop || {}, today = dayOf(now), tn = dnum(today);
  const C = (input.candies || []).map(c => Object.assign({}, c)), byId = {}, byPid = {};
  for (const c of C) { byId[c.id] = c; if (c.pid) byPid[c.pid] = c; }
  const mixes = {}; for (const m of input.mixes || []) mixes[m.id] = m;
  const products = {}; for (const p of shop.products || []) products[p.id] = p;
  const off = shop.off || {};
  const isOff = (c, at) => (off[c.pid] || []).some(x => at >= x[0] && (!x[1] || at < x[1]));

  const seen = {}, orders = [];
  for (const w of input.web || []) for (const o of w.orders || []) if (!seen[o.n]) { seen[o.n] = 1; orders.push(o); }
  const decisions = {}; for (const m of input.moves || []) if (m.kind === 'back') decisions[m.order] = m;

  const ev = [], open = [], back = [], alloc = {};
  let firstFull = 0;
  for (const m of input.moves || []) {
    const at = num(m.at);
    if (!at || m.kind === 'back') continue;
    if (m.kind === 'count' && !m.src && (!firstFull || at < firstFull)) firstFull = at;
    if (m.L) { for (const [c, l] of Object.entries(m.L)) if (l) ev.push({at: num(l.at) || at, pr: 2, type: 'count', ref: Object.assign({}, m, {lines: [Object.assign({c}, l)]}), id: m.id + '/' + c}); continue; }
    ev.push({at, pr: m.kind === 'count' ? 2 : 1, type: m.kind, ref: m, id: m.id});
  }
  for (const o of orders) {
    const x = orderState(o);
    o.st = x.st;
    if (x.st === 'none') continue;
    ev.push({at: x.st === 'open' ? now + 1 : x.at, pr: 0, type: x.st === 'open' ? 'open' : 'web', ref: o, id: 'o' + o.n});
    if (x.st === 'open') open.push(o);
    if (x.st === 'back') {
      const d = decisions[o.n];
      back.push({o, at: x.at, d: d || null});
      if (d && d.to === 'shelf') ev.push({at: num(d.at), pr: 1, type: 'back', ref: o, id: 'back-' + o.n, dec: d});
    }
  }
  ev.sort((a, b) => a.at - b.at || a.pr - b.pr || (a.id < b.id ? -1 : 1));

  const bal = {}, st = {};
  for (const c of C) { bal[c.id] = 0; st[c.id] = {known: false, ev: [], useSince: 0, last: null, zeros: [], peak: 0, diffs: [], got: 0, first: 0}; }
  const known = () => { let t = 0; for (const c of C) if (st[c.id].known) t += Math.max(0, bal[c.id]); return t; };
  const log = [];
  let unmatched = 0;

  // recipes change: mix.old keeps the earlier ones, each with the moment it ended
  const recipe = (m, at) => { if (!m) return {}; const o = (m.old || []).filter(x => at < num(x.until)).sort((a, b) => num(a.until) - num(b.until))[0]; return o ? Object.assign({bag: m.bag}, o) : m; };

  // grams of each candy in one order, with the Ready Mixes opened up into their candies
  function share(o, at, final) {
    const out = {}, parts = {l: 0, m: 0, x: 0};
    const add = (id, g) => { out[id] = (out[id] || 0) + g; };
    for (const k of ['l', 'x']) for (const [pid, g] of Object.entries(o[k] || {})) { const c = byPid[pid]; if (c) { add(c.id, num(g)); parts[k] += num(g); } else unmatched += num(g) / 1000; }
    for (const [mid, gram] of Object.entries(o.m || {})) {
      const m = recipe(mixes[mid], at), bag = num(m.bag) || 500, bags = num(gram) / bag;
      parts.m += num(gram);
      let left = bag;
      // a candy of the recipe that was not there is replaced by the rest of the group (a guessed recipe never forces one)
      const has = c => c && (st[c.id].known ? bal[c.id] > ZERO || (m.sure && !isOff(c, at)) : c.pid && (!firstFull || at < firstFull) && !isOff(c, at));
      for (const p of m.parts || []) if (has(byId[p.c])) { const g = Math.min(left, num(p.g)); add(p.c, g * bags); left -= g; }
      if (left > 0.5) {
        const grp = m.rest || 'all';
        const can = C.filter(c => c.mix !== false && c.pid && (grp === 'all' || c.group === grp) && !(m.parts || []).some(p => p.c === c.id));
        let inn = can.filter(c => !isOff(c, at) && (!st[c.id].known || bal[c.id] > ZERO) && (st[c.id].known || st[c.id].got > 0 || !firstFull || at < firstFull));
        if (!inn.length) inn = can;
        for (const c of inn) add(c.id, left * bags / inn.length);
      }
    }
    if (final) alloc[o.n] = {g: out, parts};
    return out;
  }
  function step(id, delta, e, extra) {
    const s = st[id]; if (!s) return null;
    const b = bal[id];
    bal[id] = b + delta;
    if (e.type === 'open') return null;
    const row = Object.assign({at: e.at, type: e.type, id: e.id, d: r3(delta), b: s.known ? r3(b) : null, a: s.known ? r3(bal[id]) : null}, extra || {});
    s.ev.push(row);
    if (s.known) { track(s, b, bal[id], e.at); if (delta < 0) s.useSince -= delta; }
    return row;
  }
  function track(s, b, a, at) {
    if (a > ZERO) { const z = s.zeros[s.zeros.length - 1]; if (z && !z[1]) z[1] = at; }
    else if (!s.zeros.length || s.zeros[s.zeros.length - 1][1]) s.zeros.push([at, null]);
    if (a > s.peak) s.peak = a;
  }

  for (const e of ev) {
    const before = known(), lines = [];
    if (e.type === 'web' || e.type === 'open') {
      const g = share(e.ref, Math.min(e.at, now), true);
      for (const id in g) {
        if (e.type !== 'open') { const row = step(id, -g[id] / 1000, e); if (row) lines.push({c: id, d: row.d, b: row.b, a: row.a}); }
      }
      if (e.type === 'open') continue;
    } else if (e.type === 'back') {
      const g = (alloc[e.ref.n] || {g: share(e.ref, e.at, true)}).g;
      for (const id in g) { const row = step(id, g[id] / 1000, e); if (row) lines.push({c: id, d: row.d, b: row.b, a: row.a}); }
    } else for (const l of e.ref.lines || []) {
      const s = st[l.c]; if (!s) continue;
      const kg = num(l.kg);
      if (e.type === 'count') {
        const exp = s.known ? bal[l.c] : null, prev = s.known ? s.useSince : 0, b = bal[l.c];
        const diff = exp == null ? null : r3(kg - exp);
        s.last = {at: e.at, kg, exp: exp == null ? null : r3(exp), diff, src: e.ref.src || '', use: r3(prev), session: e.ref.session || ''};
        if (diff != null) s.diffs.push(s.last);
        s.known = true; bal[l.c] = kg; s.useSince = 0; s.peak = Math.max(kg, e.at > now - 120 * DAY ? s.peak : 0);
        track(s, b, kg, e.at);
        const row = {at: e.at, type: 'count', id: e.id, d: diff, b: exp == null ? null : r3(exp), a: r3(kg)};
        s.ev.push(row); lines.push({c: l.c, d: row.d, b: row.b, a: row.a});
      } else {
        const sign = e.type === 'in' ? 1 : -1;
        if (sign > 0 && !s.known) { s.known = true; bal[l.c] = Math.max(0, bal[l.c] > 0 ? bal[l.c] : 0); }
        if (sign > 0 && e.ref.batch) { s.got += kg; if (!s.first) s.first = e.at; if (bal[l.c] < 0) bal[l.c] = 0; s.peak = 0; }
        const row = step(l.c, sign * kg, e);
        if (row) lines.push({c: l.c, d: row.d, b: row.b, a: row.a});
      }
    }
    const after = known();
    log.push({at: e.at, type: e.type, id: e.id, ref: e.ref, dec: e.dec, lines, b: r3(before), a: r3(after), d: r3(lines.reduce((t, l) => t + num(l.d), 0))});
  }

  // demand: what sold, by the day it was ordered
  const use = {}, tot = {};
  for (const c of C) use[c.id] = {};
  const T = d => tot[d] || (tot[d] = {l: 0, m: 0, x: 0, o: 0, n: 0});
  for (const o of orders) {
    if (o.st !== 'gone') continue;
    const a = alloc[o.n]; if (!a) continue;
    const d = o.d || dayOf(num(o.t)), t = T(d);
    t.l += a.parts.l / 1000; t.m += a.parts.m / 1000; t.x += a.parts.x / 1000; t.n++;
    for (const id in a.g) use[id][d] = (use[id][d] || 0) + a.g[id] / 1000;
  }
  for (const m of input.moves || []) if (m.kind === 'out' && m.reason !== 'damaged' && m.reason !== 'correction') for (const l of m.lines || []) if (use[l.c]) {
    const d = dayOf(num(m.at)); T(d).o += num(l.kg); use[l.c][d] = (use[l.c][d] || 0) + num(l.kg);
  }
  const sum = (o, a, b) => { let s = 0; for (let i = a; i <= b; i++) s += num(o[dstr(i)]); return s; };
  const tday = i => { const t = tot[dstr(i)]; return t ? t.l + t.m + t.x + t.o : 0; };
  const tsum = (a, b) => { let s = 0; for (let i = a; i <= b; i++) s += tday(i); return s; };
  const firstDay = Object.keys(tot).sort()[0] || today, fn = dnum(firstDay);

  // batches on the way, and the last one that landed
  const way = (input.batches || []).filter(b => ['ordered', 'paid', 'way', 'landed'].includes(b.status)).sort((a, b) => String(a.eta || '9').localeCompare(String(b.eta || '9')));
  let since = S.since; for (const b of input.batches || []) if (b.status === 'in' && b.received && dayOf(num(b.received)) > since) since = dayOf(num(b.received));
  const onWay = {}, etaOf = {};
  for (const b of way) for (const l of b.lines || []) { onWay[l.c] = (onWay[l.c] || 0) + num(l.kg); if (!etaOf[l.c] && b.eta) etaOf[l.c] = b.eta; }

  const sn = dnum(since), span = Math.max(1, tn - sn);
  const pace14 = tsum(tn - 14, tn - 1) / 14, pace7 = tsum(tn - 7, tn - 1) / 7, paceBatch = span >= 14 ? tsum(sn, tn - 1) / span : tsum(tn - 60, tn - 1) / 60;
  const pace = num(S.pace) || Math.max(pace14, paceBatch);

  // how much more leaves than is written down: measured from counts, and hinted at by candies that ran out early
  let mu = 0, md = 0, su = 0, sd = 0;
  for (const c of C) for (const d of st[c.id].diffs) { if (d.src === 'shop') { su += d.use; sd -= d.diff; } else if (d.at > now - 120 * DAY) { mu += d.use; md -= d.diff; } }
  const measured = mu >= 20 ? Math.min(0.6, Math.max(0, md / mu)) : null;
  const loss = measured == null ? num(S.loss) : measured;
  const hint = measured == null ? Math.max(loss, su >= 10 ? Math.min(0.6, Math.max(0, sd / su)) : 0) : measured;

  let kg = 0, low = 0, value = 0;
  for (const c of C) {
    const s = st[c.id], b = bal[c.id];
    c.raw = r3(b); c.known = s.known; c.kg = s.known ? r3(Math.max(0, b)) : 0;
    c.last = s.last; c.ev = s.ev; c.peak = s.peak; c.useSince = r3(s.useSince); c.diffs = s.diffs;
    const old = s.last ? (now - s.last.at) / DAY : 999;
    c.low = old > 10 && c.kg > 0 ? r3(Math.max(0, c.kg - hint * s.useSince)) : c.kg;
    c.onWay = r3(onWay[c.id] || 0); c.eta = etaOf[c.id] || null;
    // days the candy could be bought
    const zs = c.outs = s.zeros.concat(off[c.pid] || []), out = i => zs.some(z => { const n = i * DAY + 10 * HOUR; return n >= z[0] && (!z[1] || n < z[1]); });
    const ud = Object.keys(use[c.id]).sort(), f = ud.length ? dnum(ud[0]) : (s.first ? dnum(dayOf(s.first)) : null);
    let n14 = 0, u14 = 0, n45 = 0, u45 = 0, shT = 0, shU = 0, shN = 0;
    if (f != null) for (let i = tn - 1; i >= f && (n45 < 45 || shN < 75); i--) {
      if (out(i)) continue;
      const u = num(use[c.id][dstr(i)]);
      if (n14 < 14) { n14++; u14 += u; }
      if (n45 < 45) { n45++; u45 += u; }
      if (shN < 75) { shN++; shU += u; shT += tday(i); }
    }
    c.rate = n14 < 5 ? (n45 ? u45 / Math.max(n45, 7) : 0) : 0.6 * u14 / n14 + 0.4 * u45 / n45;
    c.share = shT > 0 ? shU / shT : 0; c.shareDays = shN;
    c.daily = c.rate * (1 + loss);
    c.days = c.kg <= ZERO ? 0 : c.daily > 0.001 ? c.kg / c.daily : null;
    c.runOut = c.days ? now + Math.min(c.days, 720) * DAY : null;
    c.sold30 = r3(sum(use[c.id], tn - 29, tn)); c.soldAll = r3(sum(use[c.id], fn, tn));
    const z = s.zeros[s.zeros.length - 1]; c.outSince = c.known && c.kg <= ZERO && z ? z[0] : null;
    c.cost = num(c.cost) || num(S.landed); c.value = c.kg * c.cost;
    const p = c.pid ? products[c.pid] : null;
    c.shop = !c.pid ? 'none' : !p ? 'gone' : p.on ? 'on' : 'off';
    c.spark = []; for (let i = tn - 29; i <= tn; i++) c.spark.push(r3(num(use[c.id][dstr(i)])));
    if (c.archived) c.status = 'archived';
    else if (!c.known) c.status = c.onWay ? 'coming' : 'new';
    else if (c.raw < -0.15) c.status = 'check';
    else if (c.kg <= ZERO || (c.shop === 'off' && c.kg < 0.5)) c.status = 'out';
    else if (c.days != null && c.days <= num(S.low_days)) c.status = 'low';
    else if (c.days == null || c.days > 150) c.status = 'slow';
    else c.status = 'ok';
    if (!c.archived) { kg += c.kg; low += c.low; value += c.value; }
  }
  // best sellers carry 70% of the demand
  const act = C.filter(c => !c.archived);
  const shares = act.filter(c => c.share > 0).sort((a, b) => b.share - a.share), stot = shares.reduce((t, c) => t + c.share, 0) || 1;
  let acc = 0; shares.forEach((c, i) => { c.rank = i + 1; c.part = c.share / stot; c.tier = acc < 0.7 ? 'A' : acc < 0.9 ? 'B' : 'C'; acc += c.part; });

  const coming = way.reduce((t, b) => t + (b.lines || []).reduce((q, l) => q + num(l.kg), 0), 0);
  const totals = {kg: r3(kg), low: r3(low), onWay: r3(coming), value, retail: kg * num(S.retail), pace14, pace7, paceBatch, pace, loss, measured, hint, since};
  const perDay = Math.max(pace, 0.01) * (1 + loss);
  totals.point = pace * 1.1 * num(S.order_days);
  totals.pointNow = pace14 * 1.1 * num(S.order_days);
  const nextEta = way[0] && way[0].eta ? Math.max(tn, dnum(way[0].eta)) : null;
  // the shelf empties at today's pace until the batch lands, then sells at the planned pace
  let level = kg, dn = tn;
  if (nextEta != null) { level = Math.max(0, kg - pace14 * (1 + loss) * (nextEta - tn)) + coming; dn = nextEta; }
  const paceAfter = nextEta != null ? perDay : Math.max(pace14, 0.01) * (1 + loss);
  totals.orderBy = level > totals.point ? dstr(Math.round(dn + (level - totals.point) / paceAfter)) : today;
  totals.runOut = dstr(Math.round(dn + level / paceAfter));
  totals.shelfDays = pace14 > 0.01 ? kg / (pace14 * (1 + loss)) : null;

  const days = []; for (let i = tn - 59; i <= tn; i++) { const t = tot[dstr(i)] || {l: 0, m: 0, x: 0, o: 0, n: 0}; days.push({d: dstr(i), l: r3(t.l + t.x), m: r3(t.m), o: r3(t.o), n: t.n}); }
  open.sort((a, b) => a.t - b.t);
  const pull = {}; for (const o of open) for (const [id, g] of Object.entries((alloc[o.n] || {g: {}}).g)) pull[id] = (pull[id] || 0) + g / 1000;
  const lastFull = lastFullCount(input, C);
  const res = {now, today, S, candies: C, byId, byPid, mixes, products, totals, orders, open, back: back.filter(b => b.at > (firstFull || 0)).sort((a, b) => b.at - a.at), pull, log, days, way, lastFull, alloc, shopAt: num(shop.at), unmatched: r3(unmatched), use, tot};
  // real days from order to shelf of the last three batches: slow payments and flights included
  res.leads = (input.batches || []).filter(b => b.ordered && b.status !== 'plan' && (b.received || b.eta)).map(b => dnum(b.received ? dayOf(num(b.received)) : b.eta) - dnum(b.ordered)).filter(d => d > 0 && d < 120).slice(-3);
  const D = res.fc = demand(res, input); if (D) apply(res, D);
  res.alerts = alerts(res, input);
  return res;
}

/*
 * The demand forecast. Built only from orders marked Fulfilled (and candy taken out by hand), all of them since the first day.
 *
 * How much in total: the average of two readings, both corrected for how much of what people want was on the shelf that day.
 *   life   sales rush when a batch lands and fade after it: level * (floor + (1 - floor) * e^(-days since the batch / tau)),
 *          fitted on every day so far (recent days weigh more), then moved to the level of the last three weeks
 *   level  the recent daily average, each day counting half as much as the one 21 days later
 *   shelf  a day with a share A of the wanted candies on sale sells A^0.5 of a full shelf: part of the buyers take another candy
 * Orders of 5 kg or more are no pattern: they are spread over the whole history instead of lifting the days around them.
 *
 * Which candy: the weight of a candy says how it sells against the others that were on the shelf on the same days, so a candy
 * is not marked down for days it was sold out, nor up for days when little else was there. Ready Mixes go by their recipe.
 *
 * Chosen in December 2026 by forecasting past dates with only what was known then (see selfTest): four weeks ahead it is off by
 * about a third, the earlier way (average since the batch, +10% a month, December x 1.5) by two thirds and always too high.
 */
const BIG_KG = 5, HL = 21, FIT_HL = 60, SHELF = 0.5, Z = {A: 1.65, B: 1.65, C: 1.65}; // owner, 22 Dec 2026: no candy may run short, so small sellers get the same reserve
function demand(R, input) {
  const tn = dnum(R.today), gone = R.orders.filter(o => o.st === 'gone' && o.d);
  if (gone.length < 50) return null;
  const T0 = Math.min(...gone.map(o => dnum(o.d)));
  // an order that is not fulfilled yet is not counted, so the days it belongs to are not complete yet
  const fresh = R.open.map(o => dnum(o.d || dayOf(num(o.t)))).filter(i => i >= tn - 4), T1 = Math.min(tn - 1, ...fresh.map(i => i - 1));
  if (T1 - T0 < 28) return null;
  const y = [], N = T1 - T0 + 1, ix = i => i - T0; for (let k = 0; k < N; k++) y.push(0);
  const loose = {}, mixDay = {}; let bigKg = 0;
  for (const o of gone) {
    const k = ix(dnum(o.d)), kg = orderKg(o); if (k >= N) continue;
    if (kg >= BIG_KG) { bigKg += kg; continue; }
    y[k] += kg;
    for (const f of ['l', 'x']) for (const [p, g] of Object.entries(o[f] || {})) { const c = R.byPid[p]; if (c) { const q = loose[c.id] || (loose[c.id] = {}); q[k] = (q[k] || 0) + num(g) / 1000; } }
    for (const [m, g] of Object.entries(o.m || {})) { const q = mixDay[m] || (mixDay[m] = {}); q[k] = (q[k] || 0) + num(g) / 1000; }
  }
  for (const d in R.tot) { const k = ix(dnum(d)); if (k >= 0 && k < N) { const o = num(R.tot[d].o); if (o >= BIG_KG) bigKg += o; else y[k] += o; } }
  const act = R.candies.filter(c => !c.archived), sold = act.filter(c => loose[c.id] || c.share > 0), first = {};
  for (const c of sold) { const u = Object.keys(R.use[c.id]).sort()[0]; first[c.id] = u ? ix(dnum(u)) : 1e9; }
  const av = (c, k) => first[c.id] <= k && !(c.outs || []).some(z => { const m = (k + T0) * DAY + 10 * HOUR; return m >= z[0] && (!z[1] || m < z[1]); });
  const on = y.map((_, k) => sold.filter(c => av(c, k)));

  // weights, found by going round until sold = expected for every candy; a pull of 0.3 kg towards the average steadies the small ones
  const w = {}, L = (c, k) => num((loose[c.id] || {})[k]); for (const c of sold) w[c.id] = 1;
  const days = y.map((_, k) => { const s = sold.filter(c => av(c, k) || L(c, k) > 0); return {k, s, t: s.reduce((q, c) => q + L(c, k), 0), h: Math.pow(0.5, (N - 1 - k) / 120)}; }).filter(d => d.t > 0);
  for (let it = 0; it < 120; it++) {
    const den = {}; for (const d of days) { const W = d.s.reduce((q, c) => q + w[c.id], 0); for (const c of d.s) den[c.id] = (den[c.id] || 0) + d.h * d.t / W; }
    for (const c of sold) { let u = 0; for (const d of days) u += d.h * L(c, d.k); w[c.id] = den[c.id] ? (u + 0.3) / (den[c.id] + 0.3) : 0; }
    const live = sold.filter(c => w[c.id] > 0), m = live.reduce((q, c) => q + w[c.id], 0) / (live.length || 1); for (const c of sold) w[c.id] /= m;
  }
  const S = sold.reduce((q, c) => q + w[c.id], 0) || 1;
  const A = y.map((_, k) => Math.max(0.05, on[k].reduce((q, c) => q + w[c.id], 0) / S));

  // batches that filled the shelf: each one brings a rush
  const rows = b => (b.lines || []).reduce((q, l) => q + (l.got == null ? num(l.kg) : num(l.got)), 0), fills = b => !(b.lines || []).length || rows(b) >= 150;
  const past = [...new Set([T0, dnum(R.S.since)].concat((input.batches || []).filter(b => b.status === 'in' && b.received && fills(b)).map(b => dnum(dayOf(num(b.received)))))) ].filter(i => i >= T0 && i <= tn).filter((x, i, a) => !a.some(z => z < x && x - z < 7)).sort((a, b) => a - b);
  const coming = R.way.filter(fills).map(b => Math.max(tn + 1, dnum(b.eta || R.today)));

  // the total, as seen from the end of day t (an index); returns kg for a day and a share of the shelf
  const lift = 1 + num(input.lift) / 100;
  function model(t) {
    const age = (i, list) => { let r = -1e9; for (const x of list) if (x <= i && x > r) r = x; return i - r; }, pastT = past.filter(x => ix(x) <= t);
    const ages = []; for (let k = 0; k <= t; k++) ages.push(age(k + T0, pastT));
    let best = null;
    for (const tau of [5, 7, 10, 14, 20, 28]) for (const fl of [0.03, 0.06, 0.1, 0.15, 0.2, 0.3, 0.4]) {
      let n = 0, d = 0; const m = []; for (let k = 0; k <= t; k++) { const h = Math.pow(0.5, (t - k) / FIT_HL); m[k] = (fl + (1 - fl) * Math.exp(-ages[k] / tau)) * Math.pow(A[k], SHELF); n += h * y[k]; d += h * m[k]; }
      const K = n / d; if (!(K > 0)) continue;
      let ll = 0; for (let k = 0; k <= t; k++) { const u = K * m[k]; ll += Math.pow(0.5, (t - k) / FIT_HL) * (u - y[k] * Math.log(u)); }
      if (!best || ll < best.ll) best = {ll, K, tau, fl, m};
    }
    if (!best) return () => 0;
    let o = 0, e = 0; for (let k = Math.max(0, t - 20); k <= t; k++) { o += y[k]; e += best.K * best.m[k]; }
    const adj = (o + 6) / (e + 6); let a = 0, b = 0; for (let k = 0; k <= t; k++) { const h = Math.pow(0.5, (t - k) / HL); a += h * y[k]; b += h * Math.pow(A[k], SHELF); }
    const level = a / b;
    return (i, share, list) => { const s = Math.pow(Math.min(1, Math.max(0, share)), SHELF), g = age(i, list || pastT); return s * (0.5 * level + 0.5 * best.K * (best.fl + (1 - best.fl) * Math.exp(-g / best.tau)) * (1 + (adj - 1) * Math.exp(-(i - T0 - t) / 28))); };
  }
  const F = model(N - 1), extra = bigKg / N;

  // Ready Mixes: their part of everything, and the candies in each
  const mixes = Object.values(R.products).filter(p => p.mix && p.on).map(p => p.id), mk = {}; let mt = 0, tt = 0;
  for (let k = 0; k < N; k++) { const h = Math.pow(0.5, (N - 1 - k) / 45); tt += h * y[k]; for (const m of mixes) { const g = h * num((mixDay[m] || {})[k]); mk[m] = (mk[m] || 0) + g; mt += g; } }
  const mx = tt ? mt / tt : 0;
  const all = {}, comes = act.reduce((q, c) => q + c.onWay, 0);
  // a candy that never sold: its part of the batch on the way is the best guess there is
  for (const c of act) all[c.id] = w[c.id] > 0 ? w[c.id] : c.guess || c.onWay ? S * (num(c.guess) || c.onWay / (comes || 1)) : 0;
  const isNew = c => !(w[c.id] > 0);
  // how one kilogram sold is made up, with the candies in `has` on the shelf
  function parts(has) {
    const q = {}, W = has.reduce((s, c) => s + all[c.id], 0); if (!W) return q;
    let left = mx;
    for (const m of mixes) {
      const r = R.mixes[m] || {}, bag = num(r.bag) || 500, g = mt ? mx * mk[m] / mt : 0; if (!g) continue; let l = bag;
      for (const p of r.parts || []) if (has.some(c => c.id === p.c)) { const z = Math.min(l, num(p.g)); q[p.c] = (q[p.c] || 0) + g * z / bag; l -= z; }
      const grp = r.rest || 'all', inn = l > 0.5 ? has.filter(c => c.mix !== false && (grp === 'all' || c.group === grp) && !(r.parts || []).some(p => p.c === c.id)) : [];
      for (const c of inn) q[c.id] = (q[c.id] || 0) + g * l / bag / inn.length;
      left -= g * (inn.length || l <= 0.5 ? 1 : 1 - l / bag);
    }
    for (const c of has) q[c.id] = (q[c.id] || 0) + (1 - mx + Math.max(0, left)) * all[c.id] / W;
    return q;
  }
  const D = {part: parts(act.filter(c => all[c.id] > 0)), weight: all, isNew, mix: mx, fills: past.concat(coming), loss: R.totals.loss, days: N, orders: gone.length, extra, onNow: A[N - 1], from: dstr(T0), to: dstr(T1)};
  const shareOf = has => has.reduce((q, c) => q + all[c.id], 0) / S;
  // kilograms that leave on day i with a full shelf; `more`: days on which another batch lands
  D.full = (i, more) => (F(i, 1, more ? D.fills.concat(more) : D.fills) + extra) * lift * (1 + D.loss);
  // day by day from today: what sells, what runs out, what the batches on the way (and `more` = [{at, kg: {candy: kg}}]) bring
  // v, for the simulation: g = all sales times this, f = one candy's place times this, s = its shelf times this, late = days the batches are late
  D.run = (n, more, noway, v) => {
    v = v || {}; const late = num(v.late);
    const kg = {}, arr = {}, out = {end: {}, gap: {}, gapDays: {}, tot: [], left: [], lost: 0, sold: {}}; for (const c of act) kg[c.id] = c.kg * (v.s ? v.s[c.id] : 1);
    const put = (at, id, k) => { const i = Math.max(tn, at); (arr[i] = arr[i] || {})[id] = num((arr[i] || {})[id]) + k; };
    if (!noway) for (const b of R.way) for (const l of b.lines || []) put(Math.max(tn + 1, dnum(b.eta || R.today) + late), l.c, num(l.kg));
    for (const m of more || []) for (const id in m.kg) put(m.at, id, m.kg[id]);
    const list = (noway ? past : late ? past.concat(coming.map(i => i + late)) : D.fills).concat((more || []).map(m => m.at)), last = {}; for (const i in arr) for (const id in arr[i]) last[id] = Math.max(num(last[id]), +i);
    for (let i = tn; i < tn + n; i++) {
      if (arr[i]) for (const id in arr[i]) kg[id] = num(kg[id]) + arr[i][id];
      out.left.push(Object.assign({}, kg));
      const has = act.filter(c => kg[c.id] > 0.02 && all[c.id] > 0), t = has.length ? (F(i, shareOf(has), list) + extra) * lift * (1 + D.loss) * (v.g || 1) : 0, q = parts(has); if (v.f) { let z = 0; for (const id in q) z += (q[id] *= v.f[id]); for (const id in q) q[id] /= z || 1; }
      for (const c of act) if (all[c.id] > 0 && !(kg[c.id] > 0.02)) { if (num(last[c.id]) > i) { if (!out.gap[c.id]) out.gap[c.id] = i; out.gapDays[c.id] = num(out.gapDays[c.id]) + 1; } else if (!out.end[c.id]) out.end[c.id] = i; }
      let s = 0; for (const c of has) { const u = Math.min(kg[c.id], num(q[c.id]) * t); kg[c.id] -= u; s += u; out.sold[c.id] = num(out.sold[c.id]) + u; }
      out.tot.push(s); out.lost += Math.max(0, D.full(i) - s);
    }
    return out;
  };
  // the coming months played through many times: sales higher or lower than forecast (as wrong as the forecast proved on past
  // dates), candies that sell better or worse than their place, a shelf between the low and the high figure, a late batch, and an
  // order that takes anything from the quickest to the longest time. sends = days the order could be sent.
  // Gives for each of them, per candy, how often it is empty before that order lands and for how many days, counted from the
  // moment the batch on the way is due (what is empty until then cannot be changed any more)
  D.risk = (sends, o) => {
    o = o || {}; const n = o.n || 300, from = Math.max(tn, ...coming), out = sends.map(s => ({send: s, p: {}, d: {}, days: 0, any: 0})); let sd = 7; // the same luck on every run of the script
    const u = () => { sd = (sd * 16807) % 2147483647; return sd / 2147483647; }, g = () => Math.sqrt(-2 * Math.log(u())) * Math.cos(2 * Math.PI * u());
    const C = act.filter(c => all[c.id] > 0), last = Math.max(...sends) + D.lead - tn + 1, t = D.test ? Math.max(0.2, D.test.sd) : 0.4;
    for (let k = 0; k < n; k++) {
      const v = {g: Math.exp(t * g()), f: {}, s: {}, late: coming.length ? Math.floor(u() * 6) : 0}, low = u(), lead = Math.round(D.quick + u() * (D.lead - D.quick));
      for (const c of act) { v.f[c.id] = Math.exp((isNew(c) || c.shareDays < 30 ? 0.45 : 0.22) * g()); v.s[c.id] = c.kg > 0 ? 1 - low * (1 - c.low / c.kg) : 1; }
      const L = D.run(last, null, false, v).left;
      for (const r of out) { let any = 0; const end = Math.min(last, r.send + lead - tn); for (const c of C) { let e = 0; for (let i = from - tn + v.late; i < end; i++) if (!(L[i][c.id] > 0.02)) e++; if (e) { r.p[c.id] = num(r.p[c.id]) + 1 / n; r.d[c.id] = num(r.d[c.id]) + e / n; any++; } } r.any += any / n; }
    }
    for (const r of out) for (const id in r.d) r.days += r.d[id];
    return out;
  };
  // forecasts made again for past dates, knowing only the days before them, against what really sold
  D.selfTest = h => {
    let e = 0, bias = 0, sum = 0, n = 0, old = 0, sq = 0;
    for (let t = 21; t + h < N; t += 3) {
      if (past.some(p => ix(p) > t && ix(p) <= t + h)) continue;
      const G = model(t); let p = 0, a = 0, q = 0; const r = past.filter(x => ix(x) <= t).pop(), k0 = ix(r), k1 = Math.min(k0, t - 13);
      let ob = 0, o14 = 0; for (let k = k0; k <= t; k++) ob += y[k]; for (let k = k1; k <= t; k++) if (k > t - 14) o14 += y[k];
      const pace = Math.max(o14 / 14, t - k0 >= 13 ? ob / (t - k0 + 1) : 0);
      for (let k = t + 1; k <= t + h; k++) { a += y[k]; p += G(k + T0, A[t]); q += pace * Math.pow(1.1, (k - t) / 30.4) * (dstr(k + T0).slice(5, 7) === '12' ? 1.5 : 1); }
      if (!a) continue; n++; e += Math.abs(p - a); old += Math.abs(q - a); bias += p - a; sum += a; sq += Math.pow(Math.log(a / p), 2);
    }
    return n ? {n, days: h, off: e / sum, bias: bias / sum, old: old / sum, sd: Math.sqrt(sq / n)} : null;
  };
  return D;
}

// order point, order-by date and size of the next order from the forecast; the candy cards use the same figures
function apply(R, D) {
  const S = R.S, tn = dnum(R.today), C = R.candies.filter(c => !c.archived), t = R.totals;
  const free = D.run(400, null, true), way = D.run(400);
  for (const c of C) {
    if (!(D.weight[c.id] > 0)) continue;
    const e = free.end[c.id]; c.days = c.kg <= ZERO ? 0 : e ? Math.max(0.5, e - tn) : null; c.runOut = c.days ? R.now + c.days * DAY : null;
    c.need = D.part[c.id] * D.full(tn); if (c.kg > ZERO) { const n = Math.max(1, Math.min(14, Math.floor(c.days == null ? 14 : c.days))); let s = 0; for (let i = 0; i < n; i++) s += free.left[i][c.id] - free.left[i + 1][c.id]; c.fday = s / n / (1 + D.loss); } else c.fday = c.need / (1 + D.loss);
    c.part = D.part[c.id]; if (['low', 'ok', 'slow'].includes(c.status)) c.status = c.days != null && c.days <= num(S.low_days) ? 'low' : c.days == null || c.days > 150 ? 'slow' : 'ok';
  }
  const ranked = C.filter(c => D.part[c.id] > 0 && !D.isNew(c)).sort((a, b) => b.part - a.part), all = ranked.reduce((q, c) => q + c.part, 0) || 1; let acc = 0;
  for (const c of C) { delete c.rank; delete c.tier; } ranked.forEach((c, i) => { c.rank = i + 1; c.tier = acc < 0.7 ? 'A' : acc < 0.9 ? 'B' : 'C'; acc += c.part / all; });
  D.way = way;
  D.lead = Math.max(num(S.lead_air) || 10, ...R.leads); D.quick = Math.min(num(S.lead_air) || 10, D.lead);
  D.test = D.selfTest(28); D.test56 = D.selfTest(56);
  const err = Math.min(0.6, Math.max(0.25, Math.sqrt(Math.pow(D.test ? D.test.sd : 0.4, 2) + 0.04))); D.err = err;
  const each = {}, xs = {}; for (const o of R.orders) if (o.st === 'gone' && orderKg(o) < BIG_KG) for (const [id, g] of Object.entries((R.alloc[o.n] || {g: {}}).g)) { const x = xs[id] || (xs[id] = [0, 0]); x[0] += g / 1000; x[1] += g * g / 1e6; }
  for (const c of C) each[c.id] = xs[c.id] && xs[c.id][0] ? xs[c.id][1] / xs[c.id][0] : 0.12;
  const cum = [0]; for (let i = 0; i < 800; i++) cum.push(cum[i] + D.full(tn + i)); const span = (i, n) => cum[Math.min(800, i - tn + n)] - cum[Math.min(800, i - tn)];
  // what must be there when the order is sent: what sells until it lands, plus enough for a forecast that proves too low
  D.point = (c, i, lead) => { const m = num(D.part[c.id]) * span(i, lead); return m + (Z[c.tier] || 1.28) * Math.sqrt(Math.pow(err * m, 2) + m * each[c.id]); };
  D.rows = {};
  for (const c of C) {
    if (!(D.part[c.id] > 0)) continue;
    const when = lead => { for (let i = tn; i < tn + 399; i++) { let pipe = num(way.left[i - tn][c.id]); for (const b of R.way) if (Math.max(tn + 1, dnum(b.eta || R.today)) > i) for (const l of b.lines || []) if (l.c === c.id) pipe += num(l.kg); if (pipe <= D.point(c, i, lead)) return i; } return null; };
    const by = when(D.lead), q = when(D.quick);
    D.rows[c.id] = {by, quick: q, point: r3(D.point(c, by == null ? tn : by, D.lead)), late: by != null && by <= tn && c.onWay <= 0.1 && c.kg <= D.part[c.id] * span(tn, D.quick), end: way.end[c.id] || null, gap: way.gap[c.id] || null, gapDays: num(way.gapDays[c.id])};
  }
  // the order goes when the first best seller reaches its order point, or when candies that make up 15% of what sells have
  // reached theirs, whichever comes first
  const trig = k => {
    const L = C.filter(c => D.rows[c.id] && !D.rows[c.id].late && !D.isNew(c) && D.rows[c.id][k] != null).sort((a, b) => D.rows[a.id][k] - D.rows[b.id][k]); let q = 0;
    for (const c of L) { q += D.part[c.id]; if (c.tier === 'A' || q >= 0.15) return {c, i: D.rows[c.id][k], many: c.tier !== 'A'}; } return null; };
  const a = trig('by'), b = trig('quick');
  D.first = a ? a.c : null; D.many = !!a && a.many; D.by = a ? a.i : tn + 399; D.last = b ? b.i : null; D.late = ranked.filter(c => D.rows[c.id].late);
  D.arrive = D.by + D.lead;
  // size: every candy on the shelf until the order after this one can be there
  D.size = r => { const arr = r || D.arrive, cv = num(S.cover_days) || 90; let lm = 0; for (let i = arr + cv - Math.min(cv, D.lead); i < arr + cv; i++) lm += D.full(i, [arr]);
    const spare = c => { const m = D.part[c.id] * lm; return (Z[c.tier] || 1.28) * Math.sqrt(Math.pow(err * m, 2) + m * each[c.id]); };
    const w = D.run(Math.min(720, arr - tn + 1)), left = w.left[w.left.length - 1]; let q = 0, n = 0; for (let i = arr; i < arr + cv; i++) n += D.full(i, [arr]); for (const c of C) if (D.part[c.id] > 0) q += Math.max(0, D.part[c.id] * n + spare(c) - num(left[c.id])); return Math.round(q); };
  D.kg = D.size();
  // the order plan (owner, 22 Dec 2026: no order yet, learn from this batch first): two weeks of sales after the batch lands are
  // read, and the plan is ready for the owner two days later, or nine days before the order-by date when there is time to learn more
  { const next = R.way.filter(b => D.fills.includes(Math.max(tn + 1, dnum(b.eta || R.today))))[0], land = next ? Math.max(tn + 1, dnum(next.eta || R.today)) : Math.max(...D.fills.filter(i => i <= tn));
    const read = land + 14, ready = Math.min(Math.max(read + 2, D.by - 9), Math.max(tn, D.by - 2)); D.plan = {land, landed: !next, name: next ? next.name : '', read: Math.min(read, ready), ready, by: D.by, stage: tn >= ready ? 'ready' : tn >= read ? 'draft' : 'learning'}; }
  // expected to run out before the next order can be there, even when it is sent on the day above
  D.short = ranked.filter(c => !D.rows[c.id].late && D.rows[c.id].end && D.rows[c.id].end < D.arrive);
  const at = Math.min(399, D.by - tn), pipe = i => Object.values(way.left[i]).reduce((q, x) => q + x, 0) + (R.way.reduce((q, b) => q + (Math.max(tn + 1, dnum(b.eta || R.today)) > tn + i ? (b.lines || []).reduce((z, l) => z + num(l.kg), 0) : 0), 0));
  t.orderBy = dstr(D.by); t.point = pipe(at); t.lastBy = D.last == null ? null : dstr(D.last);
  const mean = (x, n) => { let s = 0; for (let i = 0; i < n; i++) s += way.tot[x + i]; return s / n / (1 + D.loss); };
  t.next14 = mean(0, 14); t.next28 = mean(0, 28); const land = R.way[0] ? Math.max(tn + 1, dnum(R.way[0].eta || R.today)) - tn : 0; t.before = land > 1 && land < 300 ? mean(0, land) : null; t.after28 = land && land < 300 ? mean(land, 28) : null; t.after90 = land && land < 300 ? mean(land, 90) : null;
  const wide = Math.exp(D.test ? Math.max(0.3, D.test.sd) : 0.4); D.low = 1 / wide; D.high = wide; t.pace = t.next28; const e = Object.values(way.left).findIndex(l => Object.values(l).reduce((q, x) => q + x, 0) < 0.5); t.runOut = dstr(tn + (e < 0 ? 399 : e));
}

// the last count that covered (nearly) every candy
function lastFullCount(input, C) {
  const by = {};
  for (const m of input.moves || []) if (m.kind === 'count' && !m.src) {
    const id = m.session || m.id, b = by[id] || (by[id] = {id, at: 0, set: new Set()});
    for (const l of m.L ? Object.entries(m.L).filter(x => x[1]).map(x => ({c: x[0], at: x[1].at})) : m.lines || []) { b.set.add(l.c); b.at = Math.max(b.at, num(l.at) || num(m.at)); }
  }
  const need = 0.75 * C.filter(c => !c.archived && c.known).length;
  return Object.values(by).filter(b => b.set.size >= need).sort((a, b) => b.at - a.at)[0] || null;
}

function packs(items, orders, now) {
  return (items || []).map(p => {
    let n = 0; const at = num(p.at);
    for (const o of orders || []) {
      const s = orderState(o); if (s.st !== 'gone' && s.st !== 'back' || s.at <= at) continue;
      const mixBags = id => Object.entries(o.m || {}).reduce((t, [k, g]) => t + (!id || k === id ? num(g) / 500 : 0), 0);
      if (p.per === 'order') n++; else if (p.per === 'mix') n += mixBags(); else if (/^mix:/.test(p.per || '')) n += mixBags(p.per.slice(4)); else if (p.per === 'candy') n += Object.keys(o.l || {}).length + Object.keys(o.x || {}).length;
    }
    const used = n * (num(p.n) || 1), days = at ? Math.max(1, (now - at) / DAY) : 1, left = Math.round(num(p.count) - used), rate = used / days;
    return Object.assign({}, p, {left, used, rate, days: rate > 0 ? left / rate : null, low_now: left <= num(p.low)});
  });
}

const dayN = d => { const n = Math.max(0, Math.round(d)); return n + (n === 1 ? ' day' : ' days'); };
function alerts(R, input) {
  const A = [], S = R.S, now = R.now, C = R.candies.filter(c => !c.archived), t = R.totals;
  const push = (k, sev, title, text, act, extra) => A.push(Object.assign({k, sev, title, text, act: act || ''}, extra || {}));
  const nm = c => c.name;
  const age = R.lastFull ? Math.floor((now - R.lastFull.at) / DAY) : null;
  if (!R.shopAt) push('sync', 1, 'Website orders are not in yet', 'The stock stays still until the first update from the shop.', 'sync');
  else if (now - R.shopAt > 30 * HOUR) push('sync', 1, 'Website orders are ' + Math.round((now - R.shopAt) / HOUR) + ' hours old', 'Orders placed since then have not left the shelf in these figures.', 'sync');
  if (age == null) push('count', 1, 'Count the shelf once to start', 'Every figure here grows from a count.', 'count');
  else if (age >= num(S.count_days)) push('count', age > 14 ? 1 : 2, 'Count the shelf', 'The last full count was ' + nice(dayOf(R.lastFull.at)) + ', ' + age + ' days ago. Until you count, these figures are an estimate.', 'count');
  for (const b of R.way) {
    if (!b.eta) continue; const d = dnum(b.eta) - dnum(R.today), k = (b.lines || []).reduce((q, l) => q + num(l.kg), 0);
    if (d < 0) push('batch-' + b.id, 1, 'Has ' + b.name + ' landed?', kgs(k) + ' was due ' + nice(b.eta) + '. Check it in when it is on the shelf, or change the date.', 'checkin', {b: b.id});
    else if (d <= 10) push('batch-' + b.id, 2, b.name + ' lands ' + (d === 0 ? 'today' : d === 1 ? 'tomorrow' : 'in about ' + d + ' days'), kgs(k) + ' of candy. Count the shelf before you unpack it, then check it in.', 'batch', {b: b.id});
  }
  const pend = R.back.filter(b => !b.d);
  if (pend.length) push('back', 2, pend.length + (pend.length === 1 ? ' bag' : ' bags') + ' came back', kgs(pend.reduce((q, b) => q + orderKg(b.o), 0)) + ' left the shelf and was not delivered. Say if it went back in the boxes.', 'back');
  const onEmpty = C.filter(c => c.known && c.shop === 'on' && c.kg <= 0.1);
  if (onEmpty.length) push('shop-on', 1, 'On sale, but the shelf should be empty', list(onEmpty.map(nm)) + '. Check the box, then take ' + (onEmpty.length === 1 ? 'it' : 'them') + ' off the shop or count again.', 'candies:mismatch');
  const offFull = C.filter(c => c.known && c.shop === 'off' && c.kg >= 0.5 && !c.keepoff);
  if (offFull.length) push('shop-off', 2, offFull.length + (offFull.length === 1 ? ' candy is' : ' candies are') + ' on the shelf but not on the shop', list(offFull.map(c => c.name + ' (' + kgs(c.kg) + ')')) + '. Put ' + (offFull.length === 1 ? 'it' : 'them') + ' back on sale.', 'candies:mismatch');
  const neg = C.filter(c => c.status === 'check');
  if (neg.length) push('neg', 2, 'Sold more than was counted', list(neg.map(nm)) + ': more has left than the last count and deliveries show. Count ' + (neg.length === 1 ? 'it' : 'them') + '.', 'candies:check');
  const lowc = C.filter(c => c.status === 'low').sort((a, b) => a.days - b.days);
  if (lowc.length) push('low', 2, lowc.length + (lowc.length === 1 ? ' candy is' : ' candies are') + ' running low', list(lowc.map(c => c.name + ' (' + dayN(c.days) + ')'), 5), 'candies:low');
  const outs = C.filter(c => c.status === 'out'), none = outs.filter(c => !c.onWay && c.tier && c.tier !== 'C');
  if (outs.length) push('out', 3, outs.length + (outs.length === 1 ? ' candy is' : ' candies are') + ' sold out', 'When they were on the shelf they made up ' + Math.round(100 * outs.reduce((q, c) => q + num(c.part), 0)) + '% of what sells. ' + kgs(outs.reduce((q, c) => q + c.onWay, 0)) + ' of them is on the way.', 'candies:out');
  if (none.length) push('missing', R.fc && R.fc.plan.stage === 'learning' ? 3 : 1, 'Sold out and not in the next batch', (R.fc && R.fc.plan.stage === 'learning' ? 'First in line in the order plan, ready about ' + nice(dstr(R.fc.plan.ready)) + ': ' : '') + list(none.sort((a, b) => a.rank - b.rank).map(c => c.name + (c.rank <= 5 ? ' (best seller number ' + c.rank + ')' : ''))) + '.', 'plan');
  const od = dnum(t.orderBy) - dnum(R.today), planned = (input.batches || []).some(b => b.status === 'plan');
  if (od <= 14 && R.candies.length && t.kg > 0) push('order', od <= 0 ? 1 : 2, od <= 0 ? 'Time to order the next batch' : 'Order the next batch by ' + nice(t.orderBy), 'The shelf and what is on the way reach the order point of ' + kgs(t.point) + (od <= 0 ? ' now' : ' then') + '.' + (planned ? ' You have a plan saved.' : ''), 'plan');
  const newp = Object.values(R.products).filter(p => !p.mix && !p.gift && p.pub && !R.byPid[p.id]);
  if (newp.length) push('newp', 2, 'New on the shop, not in the inventory', list(newp.map(p => p.name)) + '. Add ' + (newp.length === 1 ? 'it' : 'them') + ' so orders leave the shelf.', 'newp');
  const nop = C.filter(c => !c.pid && (c.onWay || c.kg > 0));
  if (nop.length) push('nop', 3, nop.length + (nop.length === 1 ? ' new candy needs' : ' new candies need') + ' a page on the shop', list(nop.map(nm), 5) + '. ' + (nop.length === 1 ? 'It is' : 'They are') + ' coming, but nobody can order ' + (nop.length === 1 ? 'it' : 'them') + ' yet.', 'candies:nop');
  for (const b of input.batches || []) if (b.status === 'in') {
    const soon = (b.lines || []).filter(l => l.bb && R.byId[l.c] && R.byId[l.c].kg > 0.1 && dnum(l.bb) - dnum(R.today) <= num(S.bb_days) + (R.byId[l.c].days == null ? 60 : Math.min(60, R.byId[l.c].days)) && num(b.received) >= Math.max(...(input.batches || []).filter(x => x.status === 'in' && (x.lines || []).some(q => q.c === l.c)).map(x => num(x.received))));
    if (soon.length) push('bb-' + b.id, 2, 'Best before is close', list(soon.map(l => R.byId[l.c].name + ' (' + nice(l.bb) + ')')) + '. Sell these first.', 'candies:all');
  }
  const guess = Object.values(R.products).filter(p => p.mix && p.on && !(R.mixes[p.id] && R.mixes[p.id].sure));
  if (guess.length) push('mix', 3, 'Ready Mix recipes are a guess', list(guess.map(p => p.name)) + '. Enter the grams once and every bag sold takes exactly that.', 'setup:mixes');
  const pk = packs(input.packaging, R.orders, now).filter(p => p.low_now && p.count != null);
  if (pk.length) push('pack-low', 2, 'Packaging is running low', list(pk.map(p => p.name + ' (' + p.left + ' left)')), 'packaging');
  return A.sort((a, b) => a.sev - b.sev);
}

// Share a number of kilograms so that every candy runs out on about the same day
function plan(R, o) {
  if (R.fc && o.pace == null) return planFc(R, o);
  const S = R.S, tn = dnum(R.today), arr = dnum(o.arrive), loss = o.loss == null ? R.totals.loss : o.loss, growth = o.growth == null ? num(S.growth) : o.growth, season = o.season || S.season || {}, pace = num(o.pace) || R.totals.pace;
  const f = i => (1 + loss) * Math.pow(1 + growth, Math.max(0, i - tn) / 30.4) * (num(season[+dstr(i).slice(5, 7)]) || 1);
  const skip = new Set(o.skip || []), over = o.over || {};
  // a candy that never sold yet: the share it was given in the batch on the way is the best guess of what it will sell
  const stot = R.candies.reduce((t, c) => t + num(c.share), 0) || 1, coming = R.candies.reduce((t, c) => t + c.onWay, 0), guess = c => stot * (num(c.guess) || (coming ? c.onWay / coming : 0) || 0.01);
  const L = R.candies.filter(c => !c.archived && !skip.has(c.id) && (c.share > 0 || c.guess || c.onWay || over[c.id] != null)).map(c => ({c, w: c.share > 0 ? c.share : guess(c)}));
  const W = L.reduce((t, x) => t + x.w, 0) || 1;
  for (const x of L) {
    x.rate = x.w / W * pace; x.pack = num(x.c.pack) || 1;
    let s = x.c.kg;
    for (let i = tn; i < arr; i++) { for (const b of R.way) if (dnum(b.eta || R.today) === i || (i === tn && dnum(b.eta || R.today) < tn)) for (const l of b.lines || []) if (l.c === x.c.id) s += num(l.kg); s = Math.max(0, s - x.rate * f(i)); }
    x.left = s;
  }
  const fixed = L.filter(x => over[x.c.id] != null), free = L.filter(x => over[x.c.id] == null);
  let K = Math.max(0, num(o.kg)); for (const x of fixed) { x.kg = num(over[x.c.id]); x.packs = Math.round(x.kg / x.pack); x.kg = x.packs * x.pack; K -= x.kg; }
  const need = F => free.reduce((t, x) => t + Math.max(o.each ? x.pack : 0, x.rate * F - x.left), 0);
  let a = 0, b = 3000; for (let i = 0; i < 60; i++) { const m = (a + b) / 2; if (need(m) > K) b = m; else a = m; }
  const F = (a + b) / 2;
  for (const x of free) { x.want = Math.max(0, x.rate * F - x.left); x.packs = Math.max(o.each ? 1 : 0, Math.floor(x.want / x.pack)); x.kg = x.packs * x.pack; }
  let left = K - free.reduce((t, x) => t + x.kg, 0), guard = 0;
  while (left > 0 && guard++ < 2000) { const c = free.filter(x => x.pack <= left + x.pack / 2 && x.rate > 0).sort((p, q) => (p.left + p.kg) / p.rate - (q.left + q.kg) / q.rate)[0]; if (!c) break; c.packs++; c.kg = c.packs * c.pack; left -= c.pack; }
  const endOf = (kg, rate) => { if (rate <= 0) return null; let s = kg, i = arr; while (s > 0 && i < arr + 720) { s -= rate * f(i); i++; } return dstr(i); };
  for (const x of L) { x.kg = r3(x.kg); x.end = endOf(x.left + x.kg, x.rate); }
  const kg = L.reduce((t, x) => t + x.kg, 0);
  let s = L.reduce((t, x) => t + x.left + x.kg, 0), i = arr; while (s > 0 && i < arr + 720) { s -= pace * f(i); i++; }
  return {lines: L.sort((p, q) => q.kg - p.kg || p.c.name.localeCompare(q.c.name)), kg: r3(kg), packs: L.reduce((t, x) => t + x.packs, 0), end: dstr(i), arrive: o.arrive, leftAtArrival: r3(L.reduce((t, x) => t + x.left, 0))};
}

// the same from the forecast: o.lift = percent more or less than the forecast, for what the figures cannot know (ads, a holiday)
function planFc(R, o) {
  const D = R.fc, tn = dnum(R.today), arr = Math.max(tn + 1, dnum(o.arrive)), up = 1 + num(o.lift) / 100, skip = new Set(o.skip || []), over = o.over || {}, w = D.run(Math.min(720, arr - tn + 1)), left = w.left[w.left.length - 1], day = {};
  const T = i => day[i] == null ? (day[i] = D.full(i, [arr]) * up) : day[i];
  const L = R.candies.filter(c => !c.archived && !skip.has(c.id) && (D.part[c.id] > 0 || over[c.id] != null)).map(c => ({c, rate: num(D.part[c.id]), pack: num(c.pack) || 1, left: num(left[c.id]), packs: 0, kg: 0}));
  let K = Math.max(0, num(o.kg)); const free = []; for (const x of L) if (over[x.c.id] != null) { x.packs = Math.round(num(over[x.c.id]) / x.pack); x.kg = x.packs * x.pack; K -= x.kg; } else free.push(x);
  if (o.each) for (const x of free) { x.packs = 1; x.kg = x.pack; K -= x.pack; }
  // box by box to the candy that would run out first
  for (let g = 0; g < 4000 && K > 0; g++) { const x = free.filter(x => x.rate > 0 && x.pack <= K + x.pack / 2).sort((p, q) => (p.left + p.kg) / p.rate - (q.left + q.kg) / q.rate)[0]; if (!x) break; x.packs++; x.kg = x.packs * x.pack; K -= x.pack; }
  const until = (kg, r) => { let s = kg, i = arr; while (s > 0 && i < arr + 720) { s -= r * T(i); i++; } return dstr(i); };
  for (const x of L) { x.kg = r3(x.kg); x.end = x.rate > 0 ? until(x.left + x.kg, x.rate) : null; }
  const kg = L.reduce((t, x) => t + x.kg, 0), l0 = L.reduce((t, x) => t + x.left, 0), P = L.reduce((t, x) => t + x.rate, 0);
  return {lines: L.sort((p, q) => q.kg - p.kg || p.c.name.localeCompare(q.c.name)), kg: r3(kg), packs: L.reduce((t, x) => t + x.packs, 0), end: until(l0 + kg, P), arrive: o.arrive, leftAtArrival: r3(l0)};
}

// all-in cost of a batch, shared over its candies: candy at its own price, everything else by weight
function landed(b) {
  const fx = num(b.fx) || 1, w = l => l.got == null ? num(l.kg) : num(l.got), kg = (b.lines || []).reduce((t, l) => t + w(l), 0) || num(b.kg), candy = (b.lines || []).reduce((t, l) => t + num(l.price) * num(l.packs) * fx, 0), other = (b.costs || []).reduce((t, c) => t + num(c.usd), 0), open = (b.costs || []).filter(c => c.usd == null || c.usd === '').map(c => c.name);
  const per = kg ? (candy + other) / kg : 0, by = {};
  for (const l of b.lines || []) by[l.c] = w(l) ? num(l.price) * num(l.packs) * fx / w(l) + other / kg : 0;
  return {kg: r3(kg), candy, other, total: candy + other, per, by, open};
}

// the shop's answer (orders since a day, and the products) laid over what is saved: months as documents, and when each candy went off or on
function months(orders) { const m = {}; for (const o of orders) (m[o.d.slice(0, 7)] = m[o.d.slice(0, 7)] || []).push(o); for (const k in m) m[k].sort((a, b) => a.n - b.n); return m; }
function offLines(prev, products, now) {
  const off = JSON.parse(JSON.stringify(prev || {}));
  for (const p of products) {
    const l = off[p.id] || (off[p.id] = []), z = l[l.length - 1];
    if (!p.on && (!z || z[1])) l.push([now, null]); else if (p.on && z && !z[1]) z[1] = now;
    if (!l.length) delete off[p.id];
  }
  return off;
}
const flat = v => Array.isArray(v) ? '[' + v.map(flat).join(',') + ']' : v && typeof v === 'object' ? '{' + Object.keys(v).sort().map(k => k + ':' + flat(v[k])).join(',') + '}' : JSON.stringify(v);

const api = {compute, months, offLines, flat, num, r3, dayN, plan, landed, packs, orderState, orderKg, dayOf, dnum, dstr, nice, kgs, list, settingsOf, DEFAULTS, DAY};
if (typeof module !== 'undefined' && module.exports) module.exports = api; else root.FikaStock = api;
})(typeof globalThis !== 'undefined' ? globalThis : this);
