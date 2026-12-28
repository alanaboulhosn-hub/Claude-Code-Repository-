#!/usr/bin/env node
/*
 * Fika follow-up: the list of customers whose order was delivered in the last 14 days, for the private "Fika follow-up"
 * page (an Artifact with its own database), so the owner can ask them about the candies 2 to 5 days after delivery.
 * It only READS the shop. The output holds names and phone numbers: keep it out of git, print nothing from it.
 *
 *   node wordpress/tools/followup/sync.js --out <dir>      writes <dir>/feed.json (the document "feed/current")
 *
 * Delivery day: RT's live update when there is one. From an RT export we only know the parcel was delivered between the
 * last list that said otherwise (lo) and the list that said Delivered (hi): the day is then the order day + 3 (the usual
 * time in RT's live updates of 2-5 Nov), kept inside lo..hi. rt-lists.json holds the time of every list, so lo also moves
 * when a list brought no change for the parcel. The owner can correct it on the page.
 * Needs WP_USER and WP_APP_PASSWORD in the environment.
 */
'use strict';
const fs = require('fs'), path = require('path');
const DAYS = 14, USUAL = 3, LISTS = require('./rt-lists.json').map(Date.parse).sort((a, b) => a - b);
const BASE = 'https://swedishfikalb.com/wp-json/wc/v3/';
const HEAD = {Authorization: 'Basic ' + Buffer.from(process.env.WP_USER + ':' + process.env.WP_APP_PASSWORD).toString('base64'), 'User-Agent': 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/126 Safari/537.36'};

async function get(p) {
  for (let i = 1; ; i++) {
    try { const r = await fetch(BASE + 'orders?' + new URLSearchParams(p), {headers: HEAD, signal: AbortSignal.timeout(60000)}); if (!r.ok) throw new Error('HTTP ' + r.status); return {j: await r.json(), pages: +r.headers.get('x-wp-totalpages') || 1}; }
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
function build(orders, now) {
  const from = add(day(now), -DAYS), list = [], seen = {};
  let rt = LISTS[LISTS.length - 1] / 1000;
  orders = orders.filter(o => !/TEST ORDER/i.test(o.customer_note || '') && !/@example\.(com|org|net)$/i.test(o.billing.email || ''))
    .sort((a, b) => String(a.date_created).localeCompare(b.date_created) || a.id - b.id);
  for (const o of orders) {
    rt = Math.max(rt, +meta(o, '_fika_rtd_time') || 0);
    if (!/^(completed|processing)$/.test(o.status)) continue;
    const p = phone(o.billing.phone) || phone((o.shipping || {}).phone), k = p || (o.billing.email || '').toLowerCase() || 'o' + o.id;
    seen[k] = (seen[k] || 0) + 1;
    if (o.status !== 'completed') continue;
    const d = delivered(o);
    if (!d || d.hi < from) continue;
    const items = [...new Set(o.line_items.filter(i => +i.quantity > 0 && !/gift card/i.test(i.name)).map(i => plain(i.name)))];
    list.push({id: o.id, no: String(o.number), n: title(o.billing.first_name + ' ' + o.billing.last_name) || 'No name', p, d: String(o.date_created).slice(0, 10),
      t: +(+o.total).toFixed(2), c: title(o.billing.city), i: items, k: seen[k], day: d.day, lo: d.lo, hi: d.hi});
  }
  return {at: now, rt: rt * 1000, list};
}
module.exports = {build, delivered, phone, add};
if (require.main === module) (async () => {
  if (!process.env.WP_USER || !process.env.WP_APP_PASSWORD) throw new Error('WP_USER / WP_APP_PASSWORD are not set');
  const i = process.argv.indexOf('--out'), out = i < 0 ? null : process.argv[i + 1];
  if (!out) throw new Error('--out <dir> is missing');
  const q = {status: 'any', per_page: 100, _fields: 'id,number,status,date_created,date_created_gmt,date_completed_gmt,billing,shipping,total,line_items,meta_data,customer_note'};
  const a = await get({...q, page: 1}), all = a.j;
  for (const r of await Promise.all(Array.from({length: a.pages - 1}, (_, i) => get({...q, page: i + 2})))) all.push(...r.j);
  if (all.length < 800) throw new Error('Only ' + all.length + ' orders came back: not writing anything');
  const f = build([...new Map(all.map(o => [o.id, o])).values()], Date.now());
  fs.mkdirSync(out, {recursive: true}); fs.writeFileSync(path.join(out, 'feed.json'), JSON.stringify(f));
  console.log(all.length + ' orders read, ' + f.list.length + ' delivered in the last ' + DAYS + ' days, ' + f.list.filter(x => !x.p).length + ' without a phone number.');
})().catch(e => { console.error('FOLLOW-UP SYNC FAILED: ' + e.message); process.exit(1); });
