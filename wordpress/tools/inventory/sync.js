#!/usr/bin/env node
/*
 * Fika inventory: brings the shop's orders to the inventory page (an Artifact with its own small database).
 * It only READS the shop. It keeps kilograms per order and nothing about customers.
 *
 *   node wordpress/tools/inventory/sync.js --db <dir> --out <dir> [--all]
 *
 * --db   folder with the saved documents of the page (ArtifactData list with out_dir): meta/shop.json, web/<month>.json;
 *        with candies, moves, batches, mixes and packs there too it also writes meta/report (summary.js)
 * --out  folder for the new documents; the script prints the exact list of writes (only documents that changed)
 * --all  every order since the shop opened (first load); without it, orders since the start of the month before last
 * Needs WP_USER and WP_APP_PASSWORD in the environment.
 */
'use strict';
const fs = require('fs'), path = require('path');
const E = require('./engine.js');
const arg = n => { const i = process.argv.indexOf('--' + n); return i < 0 ? null : process.argv[i + 1]; };
const DB = arg('db'), OUT = arg('out') || 'out', ALL = process.argv.includes('--all');
const BASE = 'https://swedishfikalb.com/wp-json/wc/v3/';
const HEAD = {Authorization: 'Basic ' + Buffer.from(process.env.WP_USER + ':' + process.env.WP_APP_PASSWORD).toString('base64'), 'User-Agent': 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/126 Safari/537.36'};
const num = E.num;

async function get(ep, p, tries = 3) {
  const u = BASE + ep + '?' + new URLSearchParams(p);
  for (let i = 1; ; i++) {
    try { const r = await fetch(u, {headers: HEAD, signal: AbortSignal.timeout(60000)}); if (!r.ok) throw new Error('HTTP ' + r.status + ' on ' + ep); return {j: await r.json(), pages: +r.headers.get('x-wp-totalpages') || 1}; }
    catch (e) { if (i >= tries) throw e; await new Promise(s => setTimeout(s, 1500 * i)); }
  }
}
async function all(ep, p) {
  p = Object.assign({per_page: 100}, p);
  const a = await get(ep, Object.assign({page: 1}, p)), out = a.j;
  const rest = await Promise.all(Array.from({length: a.pages - 1}, (_, i) => get(ep, Object.assign({}, p, {page: i + 2}))));
  for (const r of rest) out.push(...r.j);
  return out;
}
const plain = s => String(s || '').replace(/&amp;/g, '&').replace(/&#0?38;/g, '&').replace(/&#8211;/g, '–').replace(/&#8217;/g, '’').replace(/<[^>]+>/g, '');
const ms = gmt => gmt ? Date.parse(gmt + 'Z') : 0;
const meta = (o, k) => { const m = (o.meta_data || []).find(x => x.key === k); return m ? m.value : ''; };
const saved = f => { try { const d = JSON.parse(fs.readFileSync(path.join(DB, f), 'utf8')); return d; } catch (e) { return null; } };
const same = (a, b) => E.flat(a) === E.flat(b); // the database may give keys back in another order

async function row(o, mixIds) {
  const back = {};
  if ((o.refunds || []).length) for (const r of (await get('orders/' + o.id + '/refunds', {per_page: 100})).j) for (const l of r.line_items || []) { const id = +meta(l, '_refunded_item_id'); back[id] = (back[id] || 0) + Math.abs(num(l.quantity)); }
  const l = {}, m = {}, x = {};
  for (const i of o.line_items || []) {
    const q = num(i.quantity) - (back[i.id] || 0), id = String(i.product_id);
    if (q <= 0) continue;
    if (meta(i, '_fika_taste')) x[id] = (x[id] || 0) + 50;
    else if (mixIds.has(id)) m[id] = (m[id] || 0) + 500 * q;
    else l[id] = (l[id] || 0) + 100 * q;
  }
  const mark = String(meta(o, '_fika_packed')), at = num(meta(o, '_fika_packed_at')) * 1000, t = ms(o.date_created_gmt), c = ms(o.date_completed_gmt);
  const p = mark === 'yes' ? (at || t + 12 * 36e5) : 0;
  const r = {n: +o.number || o.id, d: String(o.date_created).slice(0, 10), t, s: o.status, p, l};
  if (o.id !== r.n) r.id = o.id;
  if (c) r.c = c;
  if (meta(o, '_fika_rtd_status')) r.r = String(meta(o, '_fika_rtd_status'));
  if (Object.keys(m).length) r.m = m;
  if (Object.keys(x).length) r.x = x;
  if (mark === 'no') { r.p = 0; if (r.s === 'completed') r.s = 'processing'; }
  return r;
}

(async () => {
  if (!process.env.WP_USER || !process.env.WP_APP_PASSWORD) throw new Error('WP_USER / WP_APP_PASSWORD are not set');
  const now = Date.now(), today = E.dayOf(now), y = +today.slice(0, 4), mo = +today.slice(5, 7);
  const from = ALL ? '2026-08-01' : new Date(Date.UTC(y, mo - 3, 1)).toISOString().slice(0, 10);
  const [products, orders] = await Promise.all([
    all('products', {status: 'any', _fields: 'id,name,status,stock_status,catalog_visibility,categories,price,virtual'}),
    all('orders', {status: 'any', after: from + 'T00:00:00', _fields: 'id,number,status,date_created,date_created_gmt,date_completed_gmt,line_items,meta_data,refunds,customer_note'})
  ]);
  if (products.length < 10) throw new Error('Only ' + products.length + ' products came back: not writing anything');
  const isMix = p => (p.categories || []).some(c => c.slug === 'ready-mix');
  const mixIds = new Set(products.filter(isMix).map(p => String(p.id)).concat(['94', '95', '96', '1200', '1201']));
  const rows = []; let tests = 0;
  for (const o of orders) {
    if (/TEST ORDER/i.test(o.customer_note || '')) { tests++; continue; }
    if (/^(checkout-draft|auto-draft|trash|pending)$/.test(o.status)) continue;
    const r = await row(o, mixIds);
    if (!Object.keys(r.l).length && !r.m && !r.x) continue;
    rows.push(r);
  }
  const months = E.months(rows);
  const writes = [], notes = [];
  fs.mkdirSync(path.join(OUT, 'web'), {recursive: true}); fs.mkdirSync(path.join(OUT, 'meta'), {recursive: true});
  const versions = (() => { try { return JSON.parse(fs.readFileSync(path.join(DB, 'versions.json'), 'utf8')); } catch (e) { return {}; } })();
  const put = (col, id, doc) => { const f = path.resolve(OUT, col, id + '.json'); fs.writeFileSync(f, JSON.stringify(doc)); const w = {op: 'set', collection: col, doc_id: id, file_path: f}; const v = versions[col + '/' + id]; if (v) w.if_version = v; writes.push(w); };
  for (const k of Object.keys(months).sort()) {
    const list = months[k], old = DB ? saved('web/' + k + '.json') : null;
    if (old && old.orders && list.length < 0.8 * old.orders.length) throw new Error(k + ': ' + list.length + ' orders now, ' + old.orders.length + ' before. Too many are missing: not writing anything');
    if (old && same(old.orders, list)) continue;
    const was = new Map((old && old.orders || []).map(o => [o.n, E.flat(o)]));
    notes.push(k + ': ' + list.length + ' orders, ' + list.filter(o => was.get(o.n) !== E.flat(o)).length + ' new or changed');
    put('web', k, {month: k, orders: list});
  }
  const prev = (DB ? saved('meta/shop.json') : null) || {}, P = products.map(p => {
    const v = p.catalog_visibility !== 'hidden', on = p.status === 'publish' && v && p.stock_status === 'instock';
    const r = {id: p.id, name: plain(p.name), on, pub: p.status === 'publish', price: num(p.price)};
    if (isMix(p)) r.mix = true; if (p.virtual) r.gift = true;
    const g = (p.categories || []).map(c => c.slug); if (g.includes('sour')) r.group = 'sour'; else if (g.includes('sweet')) r.group = 'sweet';
    return r;
  }).sort((a, b) => a.id - b.id);
  const shop = {at: now, by: 'sync', products: P, off: E.offLines(prev.off, P, now)};
  put('meta', 'shop', shop);
  // with the page's other collections in --db too: a short stock report in words, for the agents that brief the owner
  const text = DB && require('./summary.js')(DB, {shop, web: Object.fromEntries(Object.entries(months).map(([k, l]) => [k, {id: k, month: k, orders: l}]))});
  if (text) put('meta', 'report', {at: now, text});
  fs.writeFileSync(path.resolve(OUT, 'writes.json'), JSON.stringify(writes, null, 1));
  const open = Object.values(months).flat().filter(o => E.orderState(o).st === 'open').length;
  console.log('Read ' + orders.length + ' orders since ' + from + (tests ? ' (' + tests + ' test orders left out)' : '') + ' and ' + products.length + ' products; ' + open + ' not fulfilled yet. ' + (notes.join('; ') || 'No order changed') + '.');
  console.log('WRITES\n' + JSON.stringify(writes));
})().catch(e => { console.error('SYNC FAILED: ' + e.message); process.exit(1); });
