#!/usr/bin/env node
/*
 * Fika inventory: the Inventory Specialist's daily check. It double-checks the page against the shop's raw orders, reads the
 * order pattern of every candy, and works out an order point, an order-by date and a quantity for each one.
 *
 *   node wordpress/tools/inventory/review.js --db <dir> --out <dir> [--kg 454]      checks, prints, writes <out>/review.json
 *   node wordpress/tools/inventory/review.js --db <dir> --out <dir> --save notes.json   adds the agent's words, prints WRITES
 *
 * --db  folder with the page's saved documents (one ArtifactData list with out_dir per collection) and versions.json
 * --kg  size of the next order; without it, what the forecast says is needed
 * notes.json = {"headline": "...", "notes": ["...", ...]}
 * Only READS the shop (WP_USER, WP_APP_PASSWORD). Order numbers and kilograms only, nothing about customers.
 *
 * Demand, order points, dates and quantities come from the forecast in engine.js (demand, apply), which is tested here on past
 * dates every day. What follows is only used while there are too few orders for a forecast.
 *
 * How the order point of a candy is worked out (kilograms on the shelf + on the way):
 *   what it will sell while an order is travelling + a safety stock. The safety stock is the larger of the planned spare days
 *   (settings order_days - lead_air) and what a bad run of large orders takes (95% sure, from the size of its own orders).
 */
'use strict';
const fs = require('fs'), path = require('path'), E = require('./engine.js'), report = require('./summary.js');
const {num, r3, dnum, dstr, nice, kgs, dayOf, DAY} = E;
const read = (DB, c) => { try { return fs.readdirSync(path.join(DB, c)).filter(f => f.endsWith('.json')).map(f => Object.assign({}, JSON.parse(fs.readFileSync(path.join(DB, c, f), 'utf8')), {id: f.slice(0, -5)})); } catch (e) { return []; } };
const BIG = 5; // kilograms: an order this large is not a pattern

// the page's level of every candy, worked out again a second way: last count + deliveries - taken out - fulfilled orders
function recount(R, moves, raw) {
  const bad = [];
  for (const c of R.candies) {
    if (!c.known || c.archived) continue;
    const T = [];
    for (const m of moves) for (const l of m.kind === 'back' ? [] : m.L ? Object.entries(m.L).filter(x => x[1]).map(([k, v]) => Object.assign({c: k}, v)) : m.lines || []) if (l.c === c.id) T.push({k: m.kind, o: m.kind === 'count' ? 2 : 1, at: num(l.at) || num(m.at), kg: num(l.kg), batch: m.batch});
    for (const o of raw) {
      if (!o.at) continue;
      const a = R.alloc[o.n], s = R.byN[o.n] || {}, page = a ? num(a.g[c.id]) : 0;
      // loose candy from the raw order; the share of a Ready Mix is a recipe, so it is taken from the page
      const mix = a ? page - num((s.l || {})[c.pid]) - num((s.x || {})[c.pid]) : 0;
      T.push({k: 'order', o: 0, at: o.at, kg: (num(o.g[c.pid]) + Math.max(0, mix)) / 1000});
    }
    for (const m of moves) if (m.kind === 'back' && m.to === 'shelf' && R.alloc[m.order]) T.push({k: 'in', o: 1, at: num(m.at), kg: num(R.alloc[m.order].g[c.id]) / 1000});
    let kg = 0;
    for (const t of T.sort((x, y) => x.at - y.at || x.o - y.o)) if (t.k === 'count') kg = t.kg; else if (t.k === 'in') kg = (t.batch ? Math.max(0, kg) : kg) + t.kg; else kg -= t.kg;
    if (Math.abs(kg - c.raw) > 0.011) bad.push({name: c.name, page: c.raw, recount: r3(kg)});
  }
  return bad;
}

function analyseFc(R, opt) {
  const D = R.fc, tn = dnum(R.today), t = R.totals, day = i => i == null ? null : dstr(i), size = num(opt.kg) || D.kg, arrive = dstr(D.arrive), plan = E.plan(R, {arrive, kg: size}), q = {}; for (const l of plan.lines) q[l.c.id] = l;
  const seen = (c, a, b) => { let u = 0, s = 0, n = 0; for (let i = a; i <= b; i++) { const m = i * DAY + 10 * 36e5; if ((c.outs || []).some(z => m >= z[0] && (!z[1] || m < z[1]))) continue; n++; u += num(R.use[c.id][dstr(i)]); const x = R.tot[dstr(i)]; s += x ? x.l + x.m + x.x + x.o : 0; } return {n, u, share: s ? u / s : 0}; };
  const rows = R.candies.filter(c => D.rows[c.id]).map(c => {
    const r = D.rows[c.id], l = q[c.id], w1 = seen(c, tn - 28, tn - 1), w0 = seen(c, tn - 63, tn - 29);
    return {id: c.id, name: c.name, tier: c.tier || '-', rank: c.rank || null, kg: c.kg, way: c.onWay, rate: r3(c.need / (1 + D.loss)), part: Math.round(1000 * D.part[c.id]) / 10, sold30: c.sold30, change: w1.n >= 14 && w0.n >= 14 && w1.u + w0.u >= 1.5 && w0.share > 0 ? Math.round(100 * (w1.share / w0.share - 1)) : null, point: r.point, by: day(r.by), quick: day(r.quick), end: day(r.end), gap: day(r.gap), gapDays: r.gapDays, late: r.late, sure: !D.isNew(c), order: l ? r3(l.kg) : 0, lasts: l ? l.end : null, pack: num(c.pack) || 1};
  }).sort((a, b) => (a.rank || 99) - (b.rank || 99));
  const mid = rows.map(r => r.change).filter(x => x != null).sort((a, b) => a - b), m = mid.length ? mid[Math.floor(mid.length / 2)] : 0; for (const r of rows) if (r.change != null) r.change = Math.round(((1 + r.change / 100) / (1 + m / 100) - 1) * 100);
  // what waiting costs: the coming months played through for a few days on which the order could go
  const pl = D.plan, days = [...new Set([pl.ready - 7, pl.ready, pl.ready + 7, D.by, D.by + 7, D.by + 14].filter(i => i >= tn))].sort((a, b) => a - b), risk = D.risk(days), at = risk.find(r => r.send === D.by) || risk[0], ar = risk.find(r => r.send === pl.ready) || at;
  for (const r of rows) { r.risk = Math.round(100 * num(ar.p[r.id])); r.riskBy = Math.round(100 * num(at.p[r.id])); r.dry = Math.round(num(ar.d[r.id])); const c = R.byId[r.id]; r.seen = c.shareDays; }
  const steps = {stage: pl.stage, landed: pl.landed, land: day(pl.land), read: day(pl.read), ready: day(pl.ready), by: day(D.by), name: pl.name, sends: risk.map(r => ({d: day(r.send), candies: Math.round(10 * r.any) / 10, days: Math.round(r.days)}))};
  const big = R.orders.filter(o => o.st === 'gone' && E.orderKg(o) >= BIG).map(o => ({n: o.n, d: o.d, kg: E.orderKg(o)})).slice(-5);
  return {rows, late: D.late.map(c => c.name), short: D.short.map(c => ({name: c.name, end: day(D.rows[c.id].end)})), big, lead: D.lead, slow: D.lead, quick: D.quick, size, orderBy: t.orderBy, first: D.first ? D.first.name : '', lastBy: t.lastBy, arrive, end: plan.end, left: plan.leftAtArrival, planKg: plan.kg, steps};
}

function analyse(R, opt) {
  if (R.fc) return analyseFc(R, opt);
  const S = R.S, t = R.totals, tn = dnum(R.today), C = R.candies.filter(c => !c.archived), lead = num(S.lead_air) || 10, spare = Math.max(0, num(S.order_days) - lead);
  const f = i => (1 + t.loss) * Math.pow(1 + num(S.growth), Math.max(0, i - tn) / 30.4) * (num((S.season || {})[+dstr(i).slice(5, 7)]) || 1);
  const lastB = (opt.batches || []).filter(b => (b.lines || []).length && b.status !== 'plan').sort((a, b) => String(b.ordered || b.eta).localeCompare(String(a.ordered || a.eta)))[0];
  const size = num(opt.kg) || (lastB ? Math.round(lastB.lines.reduce((q, l) => q + num(l.kg), 0)) : 450);
  // the longest real time from order to shelf, so a slow payment or flight is not forgotten
  const real = (opt.batches || []).filter(b => b.ordered && (b.received || b.eta)).map(b => dnum(b.received ? dayOf(num(b.received)) : b.eta) - dnum(b.ordered)).filter(d => d > 0).slice(-3), slow = Math.max(lead, ...real);
  // demand of each candy at the planned pace: the same split the order planner uses
  const first = E.plan(R, {arrive: dstr(tn + lead), kg: size, each: true}), rate = {}; for (const l of first.lines) rate[l.c.id] = l.rate;
  // sizes of the orders each candy is in
  const xs = {}, big = [];
  for (const o of R.orders) if (o.st === 'gone') { if (E.orderKg(o) >= BIG) { big.push({n: o.n, d: o.d, kg: E.orderKg(o)}); continue; } for (const [id, g] of Object.entries((R.alloc[o.n] || {g: {}}).g)) { const x = xs[id] || (xs[id] = [0, 0]); x[0] += g / 1000; x[1] += g * g / 1e6; } }
  const total = i => { const q = R.tot[dstr(i)]; return q ? q.l + q.m + q.x + q.o : 0; };
  const win = (c, a, b) => { let u = 0, s = 0, n = 0; for (let i = a; i <= b; i++) { const m = i * DAY + 10 * 36e5; if ((c.outs || []).some(z => m >= z[0] && (!z[1] || m < z[1]))) continue; n++; u += num(R.use[c.id][dstr(i)]); s += total(i); } return {n, u, share: s ? u / s : 0}; };
  const rows = C.map(c => {
    const d = num(rate[c.id]), v = xs[c.id], each = v && v[0] ? v[1] / v[0] : 0.12, need = (from, days) => { let q = 0; for (let i = 0; i < days; i++) q += d * f(from + i); return q; };
    const guard = (from, days) => { const m = need(from, days); return Math.max(need(from + days, spare), 1.65 * Math.sqrt(m * each)); };
    const arr = {}; for (const b of R.way) for (const l of b.lines || []) if (l.c === c.id) { const i = Math.max(tn + 1, dnum(b.eta || R.today)); arr[i] = (arr[i] || 0) + num(l.kg); }
    let kg = c.kg, pipe = c.kg + c.onWay, by = null, bySlow = null, end = null, gap = null, gapDays = 0;
    for (let i = tn; i < tn + 400; i++) {
      kg += num(arr[i]);
      if (d > 0 && by == null && pipe <= need(i, lead) + guard(i, lead)) by = i;
      if (d > 0 && bySlow == null && pipe <= need(i, slow) + guard(i, slow)) bySlow = i;
      const later = Object.keys(arr).some(k => +k > i);
      if (kg <= 0.02) { if (later) { if (gap == null) gap = i; gapDays++; } else if (end == null) end = i; }
      const u = d * f(i); kg = Math.max(0, kg - u); pipe = Math.max(0, pipe - u);
      if (end != null && by != null && bySlow != null) break;
    }
    const w1 = win(c, tn - 21, tn - 1), w0 = win(c, tn - 42, tn - 22), ch = w1.n >= 7 && w0.n >= 7 && w1.u + w0.u >= 1 && w0.share > 0 ? w1.share / w0.share - 1 : null;
    // at the order-by day (or today): the level that says "order now"
    const at = by == null ? tn : by;
    return {id: c.id, name: c.name, tier: c.tier || '-', rank: c.rank || null, kg: c.kg, way: c.onWay, rate: r3(d), sold14: r3(win(c, tn - 14, tn - 1).u), sold30: c.sold30, change: ch == null ? null : Math.round(ch * 100), point: r3(need(at, lead) + guard(at, lead)), slowPoint: r3(need(at, slow) + guard(at, slow)), by: by == null ? null : dstr(by), bySlow: bySlow == null ? null : dstr(bySlow), end: end == null ? null : dstr(end), gap: gap == null ? null : dstr(gap), gapDays, sure: !!c.known && c.share > 0, pack: num(c.pack) || 1};
  }).sort((a, b) => (a.rank || 99) - (b.rank || 99));
  // the mix of candies on sale changes, so a candy's share is compared with how the shares of all the others moved
  const mid = rows.map(r => r.change).filter(x => x != null).sort((a, b) => a - b), m = mid.length ? mid[Math.floor(mid.length / 2)] : 0; for (const r of rows) if (r.change != null) r.change = Math.round(((1 + r.change / 100) / (1 + m / 100) - 1) * 100);
  // one shipment carries every candy: order when the first best seller reaches its point. A candy already past it with nothing
  // coming cannot be saved by the date any more: it is named as late instead
  for (const r of rows) r.late = r.by != null && r.by <= R.today && r.way <= 0.1;
  const late = rows.filter(r => r.late).map(r => r.name);
  const live = rows.filter(r => r.tier === 'A' && !r.late && r.by), pick = k => live.slice().filter(r => r[k]).sort((a, b) => a[k].localeCompare(b[k]))[0];
  const a = pick('by'), b = pick('bySlow'), orderBy = a ? a.by : t.orderBy, arrive = dstr(dnum(orderBy) + lead);
  const plan = E.plan(R, {arrive, kg: size, each: true}), q = {}; for (const l of plan.lines) q[l.c.id] = l;
  for (const r of rows) { const l = q[r.id]; r.order = l ? r3(l.kg) : 0; r.lasts = l ? l.end : null; }
  return {rows, late, big: big.slice(-5), lead, slow, spare, size, orderBy, first: a ? a.name : '', orderBySlow: b ? b.bySlow : null, firstSlow: b ? b.name : '', arrive, end: plan.end, planKg: plan.kg};
}

// what is expected in the 28 days after the batch on the way lands: day by day in total, and per candy
function curve(R) { const l = R.fc.plan.land - dnum(R.today); let s = 0; return R.fc.way.tot.slice(l, l + 28).map(x => r3(s += x / (1 + R.fc.loss))); }
function landing(R) { const l = R.fc.plan.land - dnum(R.today), a = R.fc.run(l).sold, b = R.fc.run(l + 28).sold, q = {}; for (const id in b) q[id] = r3((num(b[id]) - num(a[id])) / (1 + R.fc.loss)); return q; }
// kilograms of each candy expected to sell in the next 14 days
function next14(R) { const L = R.fc.run(14), q = {}; for (const id in L.sold) if (L.sold[id] > 0.001) q[id] = r3(L.sold[id] / (1 + R.fc.loss)); return q; }
// how good was the forecast of two weeks ago
function forecast(hist, R) {
  const tn = dnum(R.today), h = (hist || []).filter(x => tn - dnum(x.d) >= 14).sort((a, b) => b.d.localeCompare(a.d))[0];
  if (!h) return null;
  const n = tn - dnum(h.d); let want = 0, got = 0; const off = [];
  if (h.v === 2) { // kilograms expected in the 14 days after it, sold-out candies and deliveries included
    const a = dnum(h.d); for (const id of Object.keys(R.byId)) { const e = num(h.r[id]); let u = 0; for (let i = a; i < a + 14; i++) u += num((R.use[id] || {})[dstr(i)]); want += e; got += u; if (Math.abs(u - e) > 1 && Math.abs(u - e) > 0.5 * e) off.push({name: R.byId[id].name, expected: r3(e), sold: r3(u)}); }
    return {since: h.d, until: dstr(a + 14), expected: r3(want), sold: r3(got), off};
  }
  for (const [id, r] of Object.entries(h.r || {})) { const c = R.byId[id]; if (!c || c.kg <= 0.02) continue; let u = 0; for (let i = tn - n; i < tn; i++) u += num((R.use[id] || {})[dstr(i)]); want += r * n; got += u; if (Math.abs(u - r * n) > 1 && Math.abs(u - r * n) > 0.5 * r * n) off.push({name: c.name, expected: r3(r * n), sold: r3(u)}); }
  return {since: h.d, expected: r3(want), sold: r3(got), off};
}

async function rawOrders(after) {
  const H = {Authorization: 'Basic ' + Buffer.from(process.env.WP_USER + ':' + process.env.WP_APP_PASSWORD).toString('base64'), 'User-Agent': 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/126 Safari/537.36'};
  const page = async p => { for (let i = 1; ; i++) try { const r = await fetch('https://swedishfikalb.com/wp-json/wc/v3/orders?' + new URLSearchParams({per_page: 100, page: p, status: 'any', after, _fields: 'id,number,status,date_created_gmt,date_completed_gmt,date_modified_gmt,line_items,meta_data,refunds,customer_note'}), {headers: H, signal: AbortSignal.timeout(60000)}); if (!r.ok) throw new Error('HTTP ' + r.status); return {j: await r.json(), n: +r.headers.get('x-wp-totalpages') || 1}; } catch (e) { if (i > 2) throw e; await new Promise(s => setTimeout(s, 1500 * i)); } };
  const a = await page(1), rest = await Promise.all(Array.from({length: a.n - 1}, (_, i) => page(i + 2)));
  return a.j.concat(...rest.map(r => r.j));
}

(async () => {
  if (require.main !== module) return;
  const arg = n => { const i = process.argv.indexOf('--' + n); return i < 0 ? null : process.argv[i + 1]; }, DB = arg('db'), OUT = path.resolve(arg('out') || 'out'), file = path.join(OUT, 'review.json');
  fs.mkdirSync(path.join(OUT, 'meta'), {recursive: true});
  const meta = Object.fromEntries(read(DB, 'meta').map(d => [d.id, d]));
  if (arg('save')) {
    const v = JSON.parse(fs.readFileSync(file, 'utf8')), n = JSON.parse(fs.readFileSync(arg('save'), 'utf8')), cut = (s, m) => String(s || '').replace(/\s+/g, ' ').trim().slice(0, m);
    v.headline = cut(n.headline, 240); v.notes = (n.notes || []).slice(0, 6).map(x => cut(x, 320));
    if (!v.headline) throw new Error('notes.json needs a headline');
    fs.mkdirSync(path.join(DB, 'meta'), {recursive: true}); fs.writeFileSync(path.join(DB, 'meta', 'review.json'), JSON.stringify(v));
    const ver = (() => { try { return JSON.parse(fs.readFileSync(path.join(DB, 'versions.json'), 'utf8')); } catch (e) { return {}; } })();
    const W = [['review', v], ['report', {at: Date.now(), text: report(DB)}]].map(([id, d]) => { const p = path.join(OUT, 'meta', id + '.json'); fs.writeFileSync(p, JSON.stringify(d)); const w = {op: 'set', collection: 'meta', doc_id: id, file_path: p}; if (ver['meta/' + id]) w.if_version = ver['meta/' + id]; return w; });
    return console.log('WRITES\n' + JSON.stringify(W));
  }
  const candies = read(DB, 'candies'), moves = read(DB, 'moves'), batches = read(DB, 'batches'), web = read(DB, 'web'), shop = meta.shop || {};
  if (!candies.length || !web.length) throw new Error('No candies or orders in ' + DB);
  const now = Date.now(), R = E.compute({candies, moves, batches, mixes: read(DB, 'mixes'), packaging: read(DB, 'packs'), web, settings: meta.settings || {}, shop}, now);
  R.byN = {}; const dup = []; for (const w of web) for (const o of w.orders || []) { if (R.byN[o.n]) dup.push(o.n); R.byN[o.n] = o; }
  // every order since the first day: the forecast learns from all of them
  const J = (await rawOrders('2026-08-01T00:00:00')).filter(o => !/TEST ORDER/i.test(o.customer_note || '') && !/^(checkout-draft|auto-draft|trash|pending)$/.test(o.status));
  const checks = [], ck = (ok, name, text) => checks.push({ok: !!ok, name, text}), M = (o, k) => { const m = (o.meta_data || []).find(x => x.key === k); return m ? m.value : ''; };
  const raw = [], diff = [], price = [], waiting = [], sent = [], mixId = new Set(Object.values(R.products).filter(p => p.mix).map(p => String(p.id)));
  let moved = 0;
  for (const o of J) {
    const g = {}, t = Date.parse(o.date_created_gmt + 'Z'), done = o.date_completed_gmt ? Date.parse(o.date_completed_gmt + 'Z') : 0, mark = String(M(o, '_fika_packed')), n = +o.number || o.id; let loose = 0, mix = 0, odd = false;
    for (const i of o.line_items || []) {
      const taste = (i.meta_data || []).some(m => m.key === '_fika_taste' && m.value), p = R.products[i.product_id], q = num(i.quantity);
      if (taste) { g[i.product_id] = num(g[i.product_id]) + 50; loose += 50; } else if (mixId.has(String(i.product_id))) mix += 500 * q; else { g[i.product_id] = num(g[i.product_id]) + 100 * q; loose += 100 * q; }
      // the price paid says the same as the quantity: $2.80 for 100 g, $14 for a 500 g mix
      if (t > now - 45 * DAY && !taste && p && p.price && num(i.subtotal) && Math.abs(num(i.subtotal) - p.price * q) > 0.02 * p.price * q) odd = true;
    }
    if (!loose && !mix) continue;
    const isDone = mark === 'yes' || (mark !== 'no' && o.status === 'completed'), at = !isDone ? 0 : mark === 'yes' ? num(M(o, '_fika_packed_at')) * 1000 || t + DAY / 2 : M(o, '_fika_rtd_status') ? t + DAY : done || t;
    raw.push({n, g, at}); if (odd) price.push(n);
    if (Date.parse(o.date_modified_gmt + 'Z') > num(shop.at) - 12e4) { moved++; } else if (!(o.refunds || []).length) {
      const s = R.byN[n], kg = (loose + mix) / 1000;
      if (!s) diff.push('#' + n + ' is missing'); else if (Math.abs(E.orderKg(s) - kg) > 0.001) diff.push('#' + n + ' is ' + E.orderKg(s) + ' kg on the page and ' + kg + ' in the shop'); else if ((E.orderState(s).st === 'open') !== !isDone && s.st !== 'none') diff.push('#' + n + ' is ' + (isDone ? 'Fulfilled' : 'not Fulfilled') + ' in the shop, the page says otherwise');
    }
    if (!isDone && /^(processing|on-hold)$/.test(o.status)) { const r = String(M(o, '_fika_rtd_status')); if (/Collected|Deliver|Return/i.test(r)) sent.push(n); else if (now - t > 3 * DAY) waiting.push(n); }
  }
  const age = (now - num(shop.at)) / 36e5; ck(age < 20, 'Orders are fresh', 'Website orders were read ' + (age < 1 ? 'less than an hour' : Math.round(age) + ' hours') + ' ago.');
  ck(!diff.length && !dup.length, 'Orders match the shop', diff.length || dup.length ? diff.slice(0, 6).concat(dup.map(n => '#' + n + ' is there twice')).join('; ') + '.' : raw.length + ' orders checked one by one, kilograms and Fulfilled mark.' + (moved ? ' ' + moved + ' changed since the last read and come with the next one.' : ''));
  // an order refunded in part, or changed since the page last read the shop, is taken as the page has it
  const soft = new Set(J.filter(j => (j.refunds || []).length || Date.parse(j.date_modified_gmt + 'Z') > num(shop.at) - 12e4).map(j => +j.number || j.id));
  const bad = recount(R, moves, raw.map(o => { const p = R.byN[o.n]; if (!soft.has(o.n)) return o; if (!p) return {n: o.n, g: {}, at: 0}; const g = Object.assign({}, p.l); for (const k in p.x || {}) g[k] = num(g[k]) + p.x[k]; const q = E.orderState(p); return {n: o.n, g, at: q.st === 'open' || q.st === 'none' ? 0 : q.at}; }));
  ck(!bad.length, 'Shelf worked out twice', bad.length ? bad.slice(0, 6).map(b => b.name + ': page ' + b.page + ' kg, recount ' + b.recount + ' kg').join('; ') + '.' : 'Every candy gives the same kilograms both ways.');
  ck(!price.length, 'Price agrees with the grams', price.length ? 'Look at orders ' + price.slice(-8).map(n => '#' + n).join(', ') + ': the price is not the usual one for the weight.' : 'In every order of the last 45 days the price paid fits the weight.');
  ck(!sent.length, 'Fulfilled marks', sent.length ? 'The courier has ' + sent.map(n => '#' + n).join(', ') + ', still marked Unfulfilled, so not counted.' : 'No bag has left without being marked Fulfilled.');
  if (waiting.length) ck(false, 'Orders waiting', waiting.map(n => '#' + n).join(', ') + ' not fulfilled after 3 days.');
  const neg = R.candies.filter(c => c.known && c.raw < -0.15); ck(!neg.length, 'Nothing below zero', neg.length ? neg.map(c => c.name + ' ' + c.raw + ' kg').join('; ') + ': more was sold than was counted.' : 'No candy sold more than it had.');
  const ld = R.lastFull ? Math.floor((now - R.lastFull.at) / DAY) : null; ck(ld != null && ld <= 14, 'A recent count', ld == null ? 'The shelf was never counted in full.' : 'The last full count is ' + ld + ' days old.');
  const gm = Object.values(R.products).filter(p => p.mix && p.on && !(R.mixes[p.id] && R.mixes[p.id].sure)); ck(!gm.length, 'Mix recipes', gm.length ? gm.map(p => p.name).join(', ') + ': no exact recipe yet, so their candies are shared out by estimate.' : 'Every mix on sale has its recipe.');
  for (const b of batches.filter(b => b.status === 'in' && num(b.received) > now - 30 * DAY)) { const sh = (b.lines || []).filter(l => l.got != null && Math.abs(num(l.got) - num(l.kg)) > 0.05); if (sh.length) ck(false, b.name + ' against the invoice', sh.map(l => (R.byId[l.c] || {name: l.c}).name + ' ' + l.got + ' of ' + l.kg + ' kg').join('; ')); }
  const A = analyse(R, {batches, kg: arg('kg')}), old = meta.review || {}, fc = forecast(old.hist, R);
  const hist = (old.hist || []).filter(h => h.d !== R.today && dnum(R.today) - dnum(h.d) < 125).concat(R.fc ? {v: 2, d: R.today, kg: R.totals.kg, r: next14(R), order: {by: R.totals.orderBy, kg: R.fc.kg}, land: R.totals.after28 == null ? null : {eta: R.way[0].eta, before: r3(R.totals.before), first28: r3(28 * R.totals.after28), first90: r3(90 * R.totals.after90), curve: curve(R), r28: landing(R)}} : {d: R.today, kg: R.totals.kg, r: Object.fromEntries(R.candies.filter(c => c.kg > 0.02).map(c => [c.id, r3(c.rate)]))});
  const t = R.totals, V = {at: now, checks, kg: t.kg, pace14: r3(t.pace14), pace: r3(t.pace), lead: A.lead, slow: A.slow, size: A.size, orderBy: A.orderBy, orderBySlow: A.orderBySlow, late: A.late, short: A.short || [], quick: A.quick || null, lastBy: A.lastBy || null, arrive: A.arrive, left: A.left == null ? null : A.left, next: R.fc ? {days: R.fc.days, orders: R.fc.orders, before: t.before == null ? null : r3(t.before), d14: r3(t.next14), d28: r3(t.next28), after28: t.after28 == null ? null : r3(t.after28), after90: t.after90 == null ? null : r3(t.after90), low: r3(R.fc.low), high: r3(R.fc.high), mix: r3(R.fc.mix), test: R.fc.test, test56: R.fc.test56} : null, first: A.first, end: A.end, rows: A.rows, forecast: fc, hist};
  // only the last forecast before a delivery is needed per candy and per day
  for (const h of hist.slice(0, -1)) if (h.land && hist.some(x => x.d > h.d && x.land)) { delete h.land.curve; delete h.land.r28; } V.steps = A.steps || null;
  fs.writeFileSync(file, JSON.stringify(V));
  const d = x => x ? nice(x) : '-', L = [];
  L.push('CHECKS'); for (const c of checks) L.push((c.ok ? 'OK    ' : 'LOOK  ') + c.name + ': ' + c.text);
  L.push('', 'SHELF ' + kgs(t.kg) + (t.kg - t.low > 1 ? ' (estimate, could be ' + kgs(t.low) + ')' : '') + ', on the way ' + kgs(t.onWay) + '. Sold a day: last 14 days ' + kgs(t.pace14) + ', last 7 days ' + kgs(t.pace7) + ', since the last batch ' + kgs(t.paceBatch) + '.' + (R.fc ? '' : ' Planning pace ' + kgs(t.pace) + '.'));
  const D = R.fc; if (D) {
    const p = x => Math.round(100 * x) + '%', T = D.test, land = R.way[0] && R.way[0].eta;
    L.push('FORECAST, from ' + D.orders + ' fulfilled orders between ' + nice(D.from) + ' and ' + nice(D.to) + ' (days with an unfulfilled order are left for later): ' + (t.before == null ? 'next 14 days ' + kgs(t.next14) + ' a day, next 28 days ' + kgs(t.next28) + ' a day' : 'until ' + R.way[0].name + ' lands ' + kgs(t.before) + ' a day') + (t.after28 == null ? '' : '; first 28 days after ' + R.way[0].name + ' lands (' + nice(land || R.today) + ') ' + kgs(t.after28) + ' a day, about ' + Math.round(28 * t.after28) + ' kg, between ' + Math.round(28 * t.after28 * D.low) + ' and ' + Math.round(28 * t.after28 * D.high) + '; first 90 days ' + kgs(t.after90) + ' a day') + '. ' + p(D.onNow) + ' of what people want is on the shelf now. Ready Mixes are ' + p(D.mix) + ' of sales.');
    if (T) L.push('HOW GOOD IT IS: made again for ' + T.n + ' past dates, four weeks ahead it was off by ' + p(T.off) + ' (' + (T.bias > 0 ? 'too high' : 'too low') + ' by ' + p(Math.abs(T.bias)) + ' on average); the earlier way was off by ' + p(T.old) + '.' + (D.test56 ? ' Eight weeks ahead: ' + p(D.test56.off) + ' (' + D.test56.n + ' dates).' : '') + ' Only ' + D.fills.filter(i => i <= dnum(R.today)).length + ' batches have landed so far, so the rush after a delivery is the least certain part.');
  }
  if (A.steps) { const s = A.steps; L.push('ORDER PLAN, stage ' + s.stage.toUpperCase() + ': ' + (s.landed ? 'the batch landed ' : s.name + ' lands ') + d(s.land) + ', two weeks of its sales are read on ' + d(s.read) + ', the plan is ready for the owner on ' + d(s.ready) + ', order-by date ' + d(s.by) + '.');
    L.push('WHAT WAITING COSTS (300 runs of the coming months, sales, stock and delivery time varied): ' + s.sends.map(x => 'sent ' + d(x.d) + ', ' + x.candies + ' candies empty at some point before it lands, ' + x.days + ' candy-days in all').join('; ') + '.'); }
  if (A.big.length) L.push('Orders of ' + BIG + ' kg or more inside these figures: ' + A.big.map(b => '#' + b.n + ' ' + kgs(b.kg) + ' on ' + nice(b.d)).join(', '));
  if (D) {
    L.push('NEXT ORDER: about ' + A.size + ' kg, sent by ' + d(A.orderBy) + ' (' + (A.first || 'none') + (D.many ? ' is the candy with which 15% of what sells has reached its order point)' : ' is the first best seller at its order point)') + ', on the shelf ' + d(A.arrive) + ' if it takes ' + A.lead + ' days like the slowest recent batch. If it only takes ' + A.quick + ' days it can wait until ' + d(A.lastBy) + '. About ' + kgs(A.left) + ' would be left when it lands; with it everything lasts until about ' + d(A.end) + '.');
    if (A.short.length) L.push('LIKELY TO RUN OUT BEFORE THAT ORDER CAN LAND: ' + A.short.map(x => x.name + ' ' + d(x.end)).join(', '));
  } else L.push('NEXT ORDER: ' + A.size + ' kg by ' + d(A.orderBy) + ' (first best seller at its order point: ' + (A.first || 'none') + ') with ' + A.lead + ' days from order to shelf; by ' + d(A.orderBySlow) + ' (' + A.firstSlow + ') if it takes ' + A.slow + ' days, the longest recent one. It would last until about ' + d(A.end) + '.');
  if (A.late.length) L.push('CANNOT BE SAVED BY THE NEXT ORDER (nothing coming, empty before even a quick one lands): ' + A.late.join(', '));
  L.push(fc ? 'FORECAST MADE ON ' + nice(fc.since) + ': expected ' + kgs(fc.expected) + ', sold ' + kgs(fc.sold) + '. ' + (fc.off.map(o => o.name + ' expected ' + o.expected + ', sold ' + o.sold).join('; ') || 'No candy far off.') : 'LIVE CHECK: no forecast is 14 days old yet.');
  // sales since the last delivery against what was forecast on the last day before it landed
  if (D) { const l = D.fills.filter(i => i <= dnum(R.today)).pop(), h = hist.filter(x => x.land && dnum(x.d) < l && l - dnum(x.land.eta) < 15).pop(), n = dnum(R.today) - l; if (h && n > 0 && n < 100) { let u = 0; for (let i = l; i < l + n; i++) { const x = R.tot[dstr(i)]; if (x) u += x.l + x.m + x.x + x.o; } for (const b of R.orders) if (b.st === 'gone' && E.orderKg(b) >= BIG && dnum(b.d) >= l) u -= E.orderKg(b); L.push('SINCE THE BATCH LANDED (' + nice(dstr(l)) + ', ' + n + ' days): sold ' + kgs(u) + ' without very large orders; on ' + nice(h.d) + ' the forecast was ' + kgs(h.land.first28) + ' for the first 28 days and ' + kgs(h.land.first90) + ' for 90.');
      if (h.land.curve && h.land.curve.length) {
        const T = h.land.curve, e = T[Math.min(n, T.length) - 1], part = e / T[T.length - 1]; L.push('  For ' + Math.min(n, 28) + ' days that was ' + kgs(e) + ': sales are at ' + Math.round(100 * u / e) + '% of the forecast.');
        if (n >= 7 && n <= 28) { const q = R.candies.map(c => { const x = num(h.land.r28[c.id]) * part, a = E.r3(Array.from({length: n}, (_, i) => num(R.use[c.id][dstr(l + i)])).reduce((s, y) => s + y, 0)), up = u / e; return {c, x, a, k: x * up ? a / (x * up) : 0}; }).filter(z => Math.abs(z.a - z.x * u / e) > 0.6 && (z.k > 1.4 || z.k < 0.6)).sort((x, y) => y.k - x.k); L.push('  Against the other candies: ' + (q.map(z => z.c.name + ' ' + kgs(z.a) + ' sold, ' + kgs(z.x * u / e) + ' would fit its place').join('; ') || 'none far from its place') + '.'); }
      }
    } }
  L.push('', 'rank | candy | shelf kg | coming kg | g/day wanted when on the shelf | sold 30 d kg | demand vs the other candies, recent weeks against the weeks before | order point kg | order by | latest if delivery is quick | runs out | empty before the batch lands | next order kg | chance it is empty before an order sent on the plan day lands, days | days of sales seen');
  for (const r of A.rows) L.push([r.rank || '-', r.name + (r.sure ? '' : ' (little data)'), r.kg, r.way, Math.round(r.rate * 1000), r.sold30, r.change == null ? '-' : (r.change > 0 ? '+' : '') + r.change + '%', r.point, d(r.by), d(D ? r.quick : r.bySlow), d(r.end), r.gapDays ? r.gapDays + ' days from ' + d(r.gap) : '-', r.order, r.risk == null ? '-' : r.risk + '%, ' + r.dry + ' days', r.seen == null ? '-' : r.seen].join(' | '));
  console.log(L.join('\n'));
})().catch(e => { console.error('REVIEW FAILED: ' + e.message); process.exit(1); });
module.exports = {recount, analyse, forecast};
