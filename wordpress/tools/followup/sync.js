#!/usr/bin/env node
/*
 * Fika follow-up: the two lists behind the private "Fika follow-up" page (an Artifact with its own database).
 * It only READS the shop. The output holds names and phone numbers: keep it out of git, print nothing from it.
 *
 *   node wordpress/tools/followup/sync.js --out <dir>      writes <dir>/feed.json (the document "feed/current")
 *                                                          and    <dir>/once.json (the document "feed/once")
 *
 * feed.json, "Just delivered": orders delivered in the last 14 days, to ask about the candies 2 to 5 days after delivery.
 * once.json, "Didn't come back": everyone who ordered on one single day (list) and everyone who ordered again (came).
 *   One person = all orders that share a phone number, an e-mail address or a customer account; only Completed and
 *   Processing orders count. id = the person's first order, the key of their answers in both parts of the page.
 *   again = a later order of theirs that never arrived (Failed: the parcel came back) or was cancelled.
 *
 * Delivery day: RT's live update when there is one. From an RT export we only know the parcel was delivered between the
 * last list that said otherwise (lo) and the list that said Delivered (hi): the day is then the order day + 3 (the usual
 * time in RT's live updates of 2-5 Nov), kept inside lo..hi. rt-lists.json holds the time of every list, so lo also moves
 * when a list brought no change for the parcel. The owner can correct it on the page.
 * Member (mb: 1): the person has a Fika Club account. Their orders carry it, or an account uses the same e-mail address or
 * phone number (they ordered as a guest). Accounts are only made by the customers themselves.
 * Needs WP_USER and WP_APP_PASSWORD in the environment.
 */
'use strict';
const fs = require('fs'), path = require('path');
const DAYS = 14, USUAL = 3, MAX = 250 * 1024, LISTS = require('./rt-lists.json').map(Date.parse).sort((a, b) => a - b);
const BASE = 'https://swedishfikalb.com/wp-json/wc/v3/';
const HEAD = {Authorization: 'Basic ' + Buffer.from(process.env.WP_USER + ':' + process.env.WP_APP_PASSWORD).toString('base64'), 'User-Agent': 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/126 Safari/537.36'};

async function get(p, what = 'orders') {
  for (let i = 1; ; i++) {
    try { const r = await fetch(BASE + what + '?' + new URLSearchParams(p), {headers: HEAD, signal: AbortSignal.timeout(60000)}); if (!r.ok) throw new Error('HTTP ' + r.status); return {j: await r.json(), pages: +r.headers.get('x-wp-totalpages') || 1}; }
    catch (e) { if (i >= 3) throw e; await new Promise(s => setTimeout(s, 1500 * i)); }
  }
}
const day = ms => new Intl.DateTimeFormat('en-CA', {timeZone: 'Asia/Beirut', year: 'numeric', month: '2-digit', day: '2-digit'}).format(new Date(ms));
const add = (d, n) => new Date(Date.parse(d + 'T00:00:00Z') + n * 864e5).toISOString().slice(0, 10);
const clamp = (d, lo, hi) => d > hi ? hi : d < lo ? lo : d;
const meta = (o, k) => { const m = (o.meta_data || []).find(x => x.key === k); return m ? m.value : ''; };
const plain = s => String(s || '').replace(/&amp;|&#0?38;/g, '&').replace(/&#8211;/g, '–').replace(/&#8217;|&#0?39;/g, '’').replace(/<[^>]+>/g, '').replace(/\s+/g, ' ').trim();
const title = s => { s = plain(s); return (s === s.toUpperCase() && s.length > 3 ? s.toLowerCase() : s).replace(/(^|[\s(-])[^\s(]/g, c => c.toUpperCase()); };
function phone(x) {
  let d = String(x || '').replace(/\D/g, '').replace(/^00/, '');
  if (d.startsWith('961')) return '961' + d.slice(3).replace(/^0+/, '');
  const l = d.replace(/^0+/, '');
  return l.length === 7 || l.length === 8 ? '961' + l : d;
}
// {day, lo, hi} of the delivery
function delivered(o, lists = LISTS) {
  const od = String(o.date_created).slice(0, 10), h = Object.values(meta(o, '_fika_rtd_history') || {}).sort((a, b) => a.time - b.time);
  const e = h.filter(x => x.slug === 'Delivered').pop();
  if (e && !/export/i.test(e.note || '')) { const d = day(e.time * 1000); return {day: d, lo: d, hi: d}; }
  const hi = e ? day(e.time * 1000) : o.date_completed_gmt ? day(Date.parse(o.date_completed_gmt + 'Z')) : '';
  if (!hi) return null;
  const before = h.filter(x => x.slug !== 'Delivered' && (!e || x.time < e.time)).pop();
  // the last list from before that one: the order existed and the parcel was not delivered yet
  const made = o.date_created_gmt ? Date.parse(o.date_created_gmt + 'Z') : Date.parse(od + 'T23:59:59Z');
  const list = e ? lists.filter(t => t > made && t < e.time * 1000 - 36e5).pop() : 0;
  const known = [od, before ? day(before.time * 1000) : od, list ? day(list) : od].sort()[2];
  const lo = clamp(add(known, 1), od, hi);
  return {day: clamp(add(od, USUAL), lo, hi), lo, hi};
}
const od = o => String(o.date_created).slice(0, 10), tel = o => phone(o.billing.phone) || phone((o.shipping || {}).phone);
const name = o => title(o.billing.first_name + ' ' + o.billing.last_name) || 'No name', town = o => title(String(o.billing.city || (o.shipping || {}).city || '').replace(/^[\s,.-]+|[\s,.-]+$/g, '').replace(/,(?=\S)/g, ', '));
const items = o => [...new Set(o.line_items.filter(i => +i.quantity > 0 && !/gift card/i.test(i.name)).map(i => plain(i.name)))];
const good = o => /^(completed|processing)$/.test(o.status);
// no test orders, oldest first
const clean = orders => orders.filter(o => !/TEST ORDER/i.test(o.customer_note || '') && !/@example\.(com|org|net)$/i.test(o.billing.email || ''))
  .sort((a, b) => String(a.date_created).localeCompare(b.date_created) || a.id - b.id);
// one person = every order that shares a phone number, an e-mail address or a customer account
function keys(o) {
  const p = tel(o), e = (o.billing.email || '').trim().toLowerCase(), k = [];
  if (p) k.push('p' + p);
  if (e && !/swedishfikalb|noemail/.test(e)) k.push('e' + e);
  if (o.customer_id) k.push('c' + o.customer_id);
  return k.length ? k : ['o' + o.id];
}
function people(orders) {
  const up = {}, top = x => { up[x] = up[x] || x; while (up[x] !== x) x = up[x] = up[up[x]]; return x; };
  const real = orders.filter(good), all = new Map(), lost = new Map();
  for (const o of real) { const [a, ...rest] = keys(o); for (const b of rest) up[top(a)] = top(b); top(a); }
  for (const o of real) { const t = top(keys(o)[0]); if (!all.has(t)) all.set(t, []); all.get(t).push(o); }
  for (const o of orders) if (/^(failed|cancelled)$/.test(o.status)) for (const t of new Set(keys(o).filter(k => up[k]).map(top))) { if (!lost.has(t)) lost.set(t, []); lost.get(t).push(o); }
  return [...all].map(([t, orders]) => ({orders, days: [...new Set(orders.map(od))], lost: lost.get(t) || []}));
}
// the keys of every customer account, in the form of keys()
const members = accounts => new Set(accounts.flatMap(a => keys({customer_id: a.id, billing: {phone: (a.billing || {}).phone, email: a.email}})));
const member = (g, clubs) => g.orders.some(o => keys(o).some(k => clubs.has(k)));
function build(orders, now, clubs = new Set()) {
  const from = add(day(now), -DAYS), list = [], nth = new Map(), first = new Map(), club = new Set();
  let rt = LISTS[LISTS.length - 1] / 1000;
  orders = clean(orders);
  for (const g of people(orders)) { const m = member(g, clubs); g.orders.forEach((o, i) => { nth.set(o.id, i + 1); first.set(o.id, g.orders[0].id); if (m) club.add(o.id); }); }
  for (const o of orders) {
    rt = Math.max(rt, +meta(o, '_fika_rtd_time') || 0);
    if (o.status !== 'completed') continue;
    const d = delivered(o);
    if (!d || d.hi < from) continue;
    const r = {id: o.id, no: String(o.number), n: name(o), p: tel(o), d: od(o), t: +(+o.total).toFixed(2), c: town(o), i: items(o), k: nth.get(o.id), day: d.day, lo: d.lo, hi: d.hi};
    if (first.get(o.id) !== o.id) r.f = first.get(o.id);
    if (club.has(o.id)) r.mb = 1;
    list.push(r);
  }
  return {at: now, rt: rt * 1000, list};
}
function once(orders, now, clubs = new Set()) {
  const names = [], list = [], came = [], code = n => { let i = names.indexOf(n); if (i < 0) i = names.push(n) - 1; return i; };
  const groups = people(clean(orders)), same = {}, flat = o => name(o).toLowerCase().replace(/[^\p{L}]/gu, '');
  for (const g of groups) for (const n of new Set(g.orders.map(flat))) (same[n] = same[n] || []).push(g);
  for (const g of groups) {
    const o = g.orders[0], r = {id: o.id, no: String(o.number), n: name(o), p: tel(o), d: od(o)};
    if (member(g, clubs)) r.mb = 1;
    if (g.days.length > 1) { came.push({...r, b: g.days[1], m: g.days.length}); continue; }
    Object.assign(r, {t: +g.orders.reduce((s, x) => s + +x.total, 0).toFixed(2), c: town(o), i: [...new Set(g.orders.flatMap(items))].map(code)});
    if (g.orders.some(x => x.status !== 'completed')) r.w = 1;
    const again = g.lost.filter(x => od(x) > r.d).pop();
    if (again) r.again = {d: od(again), t: +(+again.total).toFixed(2), s: again.status};
    const twin = / /.test(r.n) && flat(o).length > 5 && same[flat(o)].find(x => x !== g);
    if (/^961[78]\d{6}$/.test(r.p)) r.x = 'A digit is missing from this number';
    else if (twin) r.x = 'Another customer has the same name (order #' + twin.orders[0].number + '), so this may be one person who came back';
    list.push(r);
  }
  return {at: now, names, list, came};
}
module.exports = {build, once, people, members, delivered, phone, add};
if (require.main === module) (async () => {
  if (!process.env.WP_USER || !process.env.WP_APP_PASSWORD) throw new Error('WP_USER / WP_APP_PASSWORD are not set');
  const i = process.argv.indexOf('--out'), out = i < 0 ? null : process.argv[i + 1];
  if (!out) throw new Error('--out <dir> is missing');
  const q = {status: 'any', per_page: 100, _fields: 'id,number,status,date_created,date_created_gmt,date_completed_gmt,billing,shipping,total,line_items,meta_data,customer_note,customer_id'};
  const a = await get({...q, page: 1}), all = a.j;
  for (const r of await Promise.all(Array.from({length: a.pages - 1}, (_, i) => get({...q, page: i + 2})))) all.push(...r.j);
  if (all.length < 800) throw new Error('Only ' + all.length + ' orders came back: not writing anything');
  const u = {role: 'customer', per_page: 100, _fields: 'id,email,billing'}, b = await get({...u, page: 1}, 'customers'), accounts = b.j;
  for (const r of await Promise.all(Array.from({length: b.pages - 1}, (_, i) => get({...u, page: i + 2}, 'customers')))) accounts.push(...r.j);
  if (accounts.length < 200) throw new Error('Only ' + accounts.length + ' accounts came back: not writing anything');
  const clubs = members(accounts);
  const orders = [...new Map(all.map(o => [o.id, o])).values()], now = Date.now(), f = build(orders, now, clubs), c = once(orders, now, clubs);
  const F = JSON.stringify(f), C = JSON.stringify(c), big = Math.max(Buffer.byteLength(F), Buffer.byteLength(C));
  if (big > MAX) throw new Error('A document is ' + Math.round(big / 1024) + ' KB, over the limit of the page\'s database: split it before writing');
  fs.mkdirSync(out, {recursive: true}); fs.writeFileSync(path.join(out, 'feed.json'), F); fs.writeFileSync(path.join(out, 'once.json'), C);
  console.log(orders.length + ' orders read. Just delivered: ' + f.list.length + ' in the last ' + DAYS + ' days, ' + f.list.filter(x => !x.p).length + ' without a phone number. Ordered once: '
    + c.list.length + ' people, ' + c.list.filter(x => x.again).length + ' with a later order that never arrived. Came back: ' + c.came.length + '. Members: ' + [f.list, c.list, c.came].map(l => l.filter(x => x.mb).length).join(', ') + ' of these. ' + Math.round(Buffer.byteLength(C) / 1024) + ' KB.');
})().catch(e => { console.error('FOLLOW-UP SYNC FAILED: ' + e.message); process.exit(1); });
