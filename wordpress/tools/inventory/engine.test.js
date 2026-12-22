// node wordpress/tools/inventory/engine.test.js : checks the stock maths on made-up numbers
'use strict';
const assert = require('assert'), E = require('./engine.js');
const D = (d, h) => Date.parse(d + 'T' + (h || '12:00') + ':00+02:00'), NOW = D('2027-01-20', '18:00');
const near = (a, b, m) => assert(Math.abs(a - b) < 0.0015, (m || '') + ' got ' + a + ', wanted ' + b);
const C = [{id: '1', pid: 1, name: 'A', group: 'sour', pack: 3}, {id: '2', pid: 2, name: 'B', group: 'sour', pack: 2}, {id: '3', pid: 3, name: 'C', group: 'sweet', pack: 1}, {id: 'new', pid: null, name: 'N', group: 'sweet', pack: 2}];
const P = [1, 2, 3].map(id => ({id, name: 'p' + id, on: true, pub: true})).concat({id: 50, name: 'mix', mix: true, on: true, pub: true});
const cnt = (c, kg, d, h, x) => Object.assign({id: 'c' + c + d, kind: 'count', at: D(d, h), session: d, lines: [{c, kg}]}, x);
const ord = (n, d, s, p, o) => Object.assign({n, d, t: D(d), s, p: p ? D(p[0], p[1]) : 0, l: {}}, o);
const base = o => Object.assign({candies: C, moves: [], batches: [], mixes: [{id: '50', bag: 500, rest: 'sour', parts: []}], packaging: [], web: [], settings: {}, shop: {at: NOW, products: P, off: {}}}, o);
const run = o => E.compute(base(o), NOW);
const T = [];
const test = (n, f) => T.push([n, f]);

test('only a fulfilled order changes a figure', () => {
  const R = run({moves: [cnt('1', 10, '2027-01-10')], web: [{orders: [ord(1, '2027-01-11', 'processing', ['2027-01-12'], {l: {1: 500}}), ord(2, '2027-01-19', 'processing', null, {l: {1: 300}})]}]});
  near(R.byId['1'].kg, 9.5); assert.equal(R.open.length, 1); near(R.pull['1'], 0.3); near(R.byId['1'].soldAll, 0.5);
  // collected by the courier but not marked Fulfilled: still not counted
  const Q = run({moves: [cnt('1', 10, '2027-01-10')], web: [{orders: [ord(1, '2027-01-11', 'processing', null, {l: {1: 500}, r: 'Collected_By_Pickup'})]}]}); near(Q.byId['1'].kg, 10); near(Q.byId['1'].soldAll, 0);
  // Completed and never marked: the orders page shows it as Fulfilled
  const Z = run({moves: [cnt('1', 10, '2027-01-10')], web: [{orders: [ord(1, '2027-01-11', 'completed', null, {l: {1: 500}, c: D('2027-01-14')})]}]}); near(Z.byId['1'].kg, 9.5);
});
test('packed before the count does not count twice; packed after an earlier order does', () => {
  const R = run({moves: [cnt('1', 10, '2027-01-10')], web: [{orders: [ord(1, '2027-01-09', 'completed', ['2027-01-10', '09:00'], {l: {1: 500}}), ord(2, '2027-01-09', 'completed', ['2027-01-10', '15:00'], {l: {1: 200}})]}]});
  near(R.byId['1'].kg, 9.8);
});
test('a failed order that was packed stays out until it is put back', () => {
  const w = [{orders: [ord(1, '2027-01-11', 'failed', ['2027-01-12'], {l: {1: 1000}, r: 'Return_assign_to_merchant'}), ord(2, '2027-01-11', 'cancelled', null, {l: {1: 1000}})]}], m = cnt('1', 10, '2027-01-10');
  let R = run({moves: [m], web: w}); near(R.byId['1'].kg, 9); assert.equal(R.back.length, 1);
  R = run({moves: [m, {id: 'back-1', kind: 'back', order: 1, to: 'shelf', at: D('2027-01-15')}], web: w}); near(R.byId['1'].kg, 10); assert(R.back[0].d);
  R = run({moves: [m, {id: 'back-1', kind: 'back', order: 1, to: 'waste', at: D('2027-01-15')}], web: w}); near(R.byId['1'].kg, 9);
});
test('a mix is shared over what is in stock in its group', () => {
  let R = run({moves: [cnt('1', 10, '2027-01-10'), cnt('2', 10, '2027-01-10'), cnt('3', 10, '2027-01-10')], web: [{orders: [ord(1, '2027-01-11', 'completed', ['2027-01-12'], {m: {50: 1000}})]}]});
  near(R.byId['1'].kg, 9.5); near(R.byId['2'].kg, 9.5); near(R.byId['3'].kg, 10);
  R = run({moves: [cnt('1', 10, '2027-01-10'), cnt('2', 0, '2027-01-10'), cnt('3', 10, '2027-01-10')], web: [{orders: [ord(1, '2027-01-11', 'completed', ['2027-01-12'], {m: {50: 1000}})]}]});
  near(R.byId['1'].kg, 9); near(R.byId['2'].kg, 0);
});
test('a set recipe is taken exactly', () => {
  const R = run({mixes: [{id: '50', bag: 500, sure: true, rest: 'sour', parts: [{c: '1', g: 300}, {c: '3', g: 200}]}], moves: [cnt('1', 10, '2027-01-10'), cnt('2', 10, '2027-01-10'), cnt('3', 10, '2027-01-10')], web: [{orders: [ord(1, '2027-01-11', 'completed', ['2027-01-12'], {m: {50: 1000}})]}]});
  near(R.byId['1'].kg, 9.4); near(R.byId['2'].kg, 10); near(R.byId['3'].kg, 9.6);
});
test('a new recipe leaves the bags before it alone', () => {
  const mixes = [{id: '50', bag: 500, sure: true, rest: 'sour', parts: [{c: '3', g: 500}], old: [{until: D('2027-01-14'), sure: true, rest: 'sour', parts: [{c: '1', g: 500}]}]}], w = [{orders: [ord(1, '2027-01-11', 'completed', ['2027-01-12'], {m: {50: 500}}), ord(2, '2027-01-15', 'completed', ['2027-01-15'], {m: {50: 500}})]}];
  const R = run({mixes, moves: [cnt('1', 10, '2027-01-10'), cnt('2', 10, '2027-01-10'), cnt('3', 10, '2027-01-10')], web: w});
  near(R.byId['1'].kg, 9.5); near(R.byId['3'].kg, 9.5);
});
test('batches in, gifts out, and the before and after', () => {
  const R = run({moves: [cnt('1', 2, '2027-01-10'), {id: 'rc', kind: 'in', batch: 'b', at: D('2027-01-12'), lines: [{c: '1', kg: 9}, {c: 'new', kg: 4}]}, {id: 'g', kind: 'out', reason: 'gift', at: D('2027-01-13'), lines: [{c: '1', kg: 0.5}]}]});
  near(R.byId['1'].kg, 10.5); near(R.byId['new'].kg, 4); assert.equal(R.byId['new'].known, true);
  const g = R.log.find(x => x.id === 'g'); near(g.lines[0].b, 11); near(g.lines[0].a, 10.5); near(g.b, 15); near(g.a, 14.5);
});
test('a second count measures what left without being written down', () => {
  const R = run({moves: [cnt('1', 40, '2027-01-01'), cnt('1', 12, '2027-01-19')], web: [{orders: [ord(1, '2027-01-05', 'completed', ['2027-01-06'], {l: {1: 25000}})]}]});
  near(R.byId['1'].last.exp, 15); near(R.byId['1'].last.diff, -3); near(R.totals.measured, 3 / 25); near(R.byId['1'].kg, 12);
});
test('days without stock do not lower the speed', () => {
  const o = []; for (let i = 1; i <= 9; i++) o.push(ord(i, '2027-01-0' + i, 'completed', ['2027-01-0' + i, '13:00'], {l: {1: 1000}}));
  const R = run({moves: [cnt('1', 9, '2026-12-31')], web: [{orders: o}]});
  near(R.byId['1'].kg, 0); assert(R.byId['1'].rate > 0.95 && R.byId['1'].rate < 1.05, 'rate ' + R.byId['1'].rate); assert.equal(R.byId['1'].status, 'out');
  assert(R.alerts.some(a => a.k === 'shop-on')); assert(R.alerts.some(a => a.k === 'missing'));
});
test('the next order is shared so that candies end together, in whole packs', () => {
  const o = []; for (let i = 1; i <= 19; i++) o.push(ord(i, '2027-01-' + String(i).padStart(2, '0'), 'completed', ['2027-01-' + String(i).padStart(2, '0'), '13:00'], {l: {1: 2000, 2: 1000, 3: 500}}));
  const R = run({moves: [cnt('1', 60, '2026-12-31'), cnt('2', 60, '2026-12-31'), cnt('3', 60, '2026-12-31')], web: [{orders: o}]});
  const p = E.plan(R, {kg: 200, arrive: '2027-02-10', pace: 3.5, loss: 0, growth: 0, season: {}, each: true});
  near(p.lines.reduce((t, l) => t + l.kg, 0), p.kg); assert(Math.abs(p.kg - 200) <= 3); for (const l of p.lines) near(l.kg / l.pack, Math.round(l.kg / l.pack));
  const ends = p.lines.filter(l => l.kg > l.pack).map(l => E.dnum(l.end)); assert(Math.max(...ends) - Math.min(...ends) <= 7, 'ends ' + ends);
});
test('landed cost: candy at its price, the rest by weight', () => {
  const b = E.landed({fx: 1.1, lines: [{c: '1', packs: 10, kg: 30, price: 10}, {c: '2', packs: 10, kg: 20, price: 20}], costs: [{name: 'Transport', usd: 500}, {name: 'Customs', usd: null}]});
  near(b.total, 830); near(b.per, 16.6); near(b.by['1'], 110 / 30 + 10); assert.deepEqual(b.open, ['Customs']);
});
test('packaging follows the orders', () => {
  const [p] = E.packs([{id: 'x', name: 'Bags', count: 100, at: D('2027-01-10'), per: 'mix', n: 1, low: 99}], [ord(1, '2027-01-11', 'completed', ['2027-01-12'], {m: {50: 1500}})], NOW);
  assert.equal(p.left, 97); assert.equal(p.low_now, true);
});
test('the specialist: a second way of working out the shelf agrees, and finds a slip', () => {
  const V = require('./review.js'), moves = [cnt('1', 1, '2027-01-02'), {id: 'b', kind: 'in', batch: 'b3', at: D('2027-01-05'), lines: [{c: '1', kg: 6}]}, {id: 'o', kind: 'out', reason: 'gift', at: D('2027-01-06'), lines: [{c: '1', kg: 0.5}]}];
  const os = [ord(1, '2027-01-03', 'completed', ['2027-01-03'], {l: {1: 2000}}), ord(2, '2027-01-08', 'completed', ['2027-01-08'], {l: {1: 300}, m: {50: 500}})], R = run({moves, web: [{orders: os}]}); R.byN = {1: os[0], 2: os[1]};
  const raw = os.map(o => ({n: o.n, g: Object.assign({}, o.l), at: o.p}));
  assert.deepEqual(V.recount(R, moves, raw), []); raw[1].g[1] = 800; assert.equal(V.recount(R, moves, raw).length, 1);
});
test('the specialist: the order point covers the trip, and a sold-out candy is named late', () => {
  const V = require('./review.js'), os = []; for (let i = 1; i <= 20; i++) os.push(ord(i, '2027-01-' + String(i).padStart(2, '0'), 'completed', ['2027-01-' + String(i).padStart(2, '0'), '10:00'], {l: {1: 500, 2: 500}}));
  const R = run({moves: [cnt('1', 60, '2026-12-31'), cnt('2', 9.5, '2026-12-31')], web: [{orders: os}], settings: {season: {}, growth: 0, loss: 0, since: '2027-01-01'}}), A = V.analyse(R, {batches: [], kg: 50}), r = Object.fromEntries(A.rows.map(x => [x.id, x]));
  assert(r['1'].point >= r['1'].rate * 17 - 0.01); assert(r['1'].by > '2027-02-01' && !r['1'].late); assert(r['2'].late); assert(r['2'].order > r['1'].order); assert.equal(A.orderBy, r['1'].by);
});

// 100 days of made-up orders: a rush after each batch, candy 1 wanted twice as much as 2 and 3, candy 3 sold out for the second half
const long = o => { o = Object.assign({days: 100, k: 6, floor: 0.3, tau: 14}, o); const os = [], z = E.dnum('2027-01-20') - o.days; let n = 1;
  for (let i = 0; i < o.days; i++) { const age = i % 60, kg = o.k * (o.floor + (1 - o.floor) * Math.exp(-age / o.tau)), d = E.dstr(z + i), has = i < 50 ? [1, 2, 3] : [1, 2], W = i < 50 ? 4 : 3; for (const c of has) os.push(ord(n++, d, 'completed', [d, '15:00'], {l: {[c]: Math.round(1000 * kg * (c === 1 ? 2 : 1) / W)}})); }
  const bt = [0, 60].map(i => ({id: 'b' + i, status: 'in', received: D(E.dstr(z + i), '09:00'), lines: []}));
  return Object.assign({web: [{orders: os}], batches: bt, moves: [cnt('1', 900, E.dstr(z)), cnt('2', 900, E.dstr(z)), cnt('3', 1, E.dstr(z)), {id: 'x', kind: 'in', at: D(E.dstr(z), '13:00'), lines: [{c: '3', kg: 0.01}]}], settings: {since: E.dstr(z), loss: 0}}, o.more); };
test('the forecast: a sold-out candy keeps its place, and the split adds up to all sales', () => {
  const b = long(), z = E.dnum('2027-01-20') - 100, off = {3: [[D(E.dstr(z + 50), '01:00'), null]]}; b.shop = {at: NOW, products: P, off}; b.moves = b.moves.filter(m => m.kind === 'count').map(m => m.lines[0].c === '3' ? Object.assign({}, m, {lines: [{c: '3', kg: 900}]}) : m);
  const R = run(b), p = R.fc.part; near(p['1'] + p['2'] + p['3'], 1); assert(Math.abs(p['1'] - 0.5) < 0.03 && Math.abs(p['3'] - 0.25) < 0.03, JSON.stringify(p));
});
test('the forecast: finds the rush and the fade, and beats the plain average on past dates', () => {
  const R = run(long({more: {}})), t = R.fc.test; assert(t && t.n > 5); assert(t.off < 0.25, 'off ' + t.off); assert(t.off < t.old);
  const tn = E.dnum('2027-01-20'); assert(R.fc.full(tn + 30, [tn + 30]) > 1.6 * R.fc.full(tn + 29), 'a delivery brings a rush');
});
test('the forecast: an order not fulfilled yet leaves its day out instead of counting it as a slow day', () => {
  const b = long(), a = run(b).fc.to; b.web[0].orders.push(ord(9999, '2027-01-18', 'processing', null, {l: {1: 5000}})); const R = run(b); assert.equal(a, '2027-01-19'); assert.equal(R.fc.to, '2027-01-17'); assert.equal(R.fc.orders, run(long()).fc.orders);
});
test('the forecast: one very large order does not lift the days around it', () => {
  const b = long(), a = run(long()).fc, x = b.web[0].orders; x.push(ord(9998, '2027-01-15', 'completed', ['2027-01-15', '16:00'], {l: {1: 20000}})); const f = run(b).fc, tn = E.dnum('2027-01-20'); near(f.full(tn + 5) - a.full(tn + 5), 20 / f.days, 'spread');
});
test('the next order: sent before the first best seller runs short, lands with stock left, ends together', () => {
  const b = long(); b.moves = [cnt('1', 60, '2027-01-19', '18:00'), cnt('2', 60, '2027-01-19', '18:00'), cnt('3', 60, '2027-01-19', '18:00')]; const R = run(b), F = R.fc; assert.equal(F.first.id, '1'); assert.equal(F.lead, 10);
  const left = F.run(F.arrive - E.dnum(R.today) + 1).left.pop(); assert(left['1'] > 0, 'still there when it lands'); const p = E.plan(R, {kg: F.kg, arrive: E.dstr(F.arrive)}); assert(Math.abs(p.kg - F.kg) <= 3);
  const e = p.lines.filter(l => l.packs > 0).map(l => E.dnum(l.end)); assert(Math.max(...e) - Math.min(...e) <= 5, 'ends ' + e); assert(Math.min(...e) >= F.arrive + 90, 'covers the 90 days');
});

test('the order plan: learns two weeks from the batch, then is ready before the order-by date; waiting costs more', () => {
  const m = () => [cnt('1', 40, '2027-01-19', '18:00'), cnt('2', 40, '2027-01-19', '18:00'), cnt('3', 40, '2027-01-19', '18:00')], way = {id: 'w', name: 'W', status: 'way', ordered: '2027-01-10', eta: '2027-01-25', lines: [{c: '1', kg: 150}, {c: '2', kg: 80}, {c: '3', kg: 80}]};
  const b = long(); b.moves = m(); b.batches.push(way); const R = run(b), p = R.fc.plan, z = E.dnum('2027-01-25'); assert.equal(p.stage, 'learning'); assert.equal(p.land, z); assert.equal(p.read, z + 14); assert.equal(p.ready, Math.max(z + 16, p.by - 9)); assert(p.ready < p.by);
  const q = R.fc.risk([p.by, p.by + 21]); assert(q[1].days > q[0].days && q[1].any >= q[0].any); assert(q[0].p['1'] < 0.5, 'risk ' + q[0].p['1']); assert.deepEqual(q, R.fc.risk([p.by, p.by + 21]));
  const s = long(); s.moves = [cnt('1', 9, '2027-01-19', '18:00'), cnt('2', 9, '2027-01-19', '18:00'), cnt('3', 9, '2027-01-19', '18:00')]; assert.equal(run(s).fc.plan.stage, 'ready');
});

test('the order date stays put once a best seller is at its order point, and does not slide to the next one', () => {
  const at = kg => { const b = long(); b.moves = [cnt('1', kg, '2027-01-19', '18:00'), cnt('2', 200, '2027-01-19', '18:00'), cnt('3', 200, '2027-01-19', '18:00')]; return run(b).fc; };
  const pt = at(200).rows['1'].point, F = at(pt * 0.95); assert.equal(F.by, E.dnum('2027-01-20')); assert.equal(F.first.id, '1'); assert.equal(F.late.length, 0);
});

let bad = 0; for (const [n, f] of T) try { f(); console.log('ok   ' + n); } catch (e) { bad++; console.log('FAIL ' + n + ': ' + e.message); }
console.log(bad ? bad + ' failed' : 'All ' + T.length + ' passed'); process.exit(bad ? 1 : 0);
