#!/usr/bin/env node
/*
 * Fika inventory: a short stock report in plain words, for the agents that brief the owner (Team Lead, CFO report).
 *   node wordpress/tools/inventory/summary.js --db <dir>
 * --db  folder with the page's saved documents, one ArtifactData list with out_dir per collection:
 *       candies, moves, batches, mixes, packs, web, meta
 * sync.js uses it too and saves the text in the page's database as meta/report, so an agent reads one document.
 * Same maths as the page (engine.js). Prints kilograms only, nothing about customers. Reads nothing online.
 */
'use strict';
const fs = require('fs'), path = require('path'), E = require('./engine.js');
// DB: the folder; fresh: newer web months {'2026-12': doc} and meta/shop that are not in the folder yet
function report(DB, fresh) {
fresh = fresh || {};
const read = c => { try { return fs.readdirSync(path.join(DB, c)).filter(f => f.endsWith('.json')).map(f => Object.assign({}, JSON.parse(fs.readFileSync(path.join(DB, c, f), 'utf8')), {id: f.slice(0, -5)})); } catch (e) { return []; } };
const meta = Object.fromEntries(read('meta').map(d => [d.id, d])), candies = read('candies');
if (!candies.length) return '';
const web = read('web').filter(d => !(fresh.web || {})[d.id]).concat(Object.values(fresh.web || {})), shop = fresh.shop || meta.shop || {};
const R = E.compute({candies, moves: read('moves'), batches: read('batches'), mixes: read('mixes'), packaging: read('packs'), web, settings: meta.settings || {}, shop}, Date.now());
const t = R.totals, k = E.kgs, C = R.candies.filter(c => !c.archived), out = [];
out.push('STOCK ' + R.today + ': ' + k(t.kg) + ' on the shelf' + (t.kg - t.low > 1 ? ' (an estimate, could be as low as ' + k(t.low) + ')' : '') + '. Only orders marked Fulfilled are counted; ' + R.open.length + ' not fulfilled yet are left out. Website orders read ' + (R.shopAt ? Math.round((R.now - R.shopAt) / 36e5) + ' hours ago' : 'never') + '. Last full count: ' + (R.lastFull ? E.nice(E.dayOf(R.lastFull.at)) : 'never') + '.');
out.push('PACE: ' + t.pace14.toFixed(2) + ' kg a day over 14 days, ' + t.paceBatch.toFixed(2) + ' kg a day since the last batch landed.' + (R.fc ? '' : ' Order point ' + k(t.point) + ', reached about ' + E.nice(t.orderBy) + '.'));
if (R.fc) out.push('FORECAST (from every fulfilled order so far): ' + (t.before == null ? t.next14.toFixed(2) + ' kg a day over the next 14 days' : t.before.toFixed(2) + ' kg a day until the next batch lands') + (t.after28 == null ? '' : ', ' + t.after28.toFixed(2) + ' kg a day in the 28 days after the next batch lands') + '. Next order: about ' + R.fc.kg + ' kg, sent by ' + E.nice(t.orderBy) + ' if delivery takes ' + R.fc.lead + ' days' + (t.lastBy ? ', by ' + E.nice(t.lastBy) + ' if it takes ' + R.fc.quick : '') + '.' + (R.fc.plan.stage === 'learning' ? ' The owner decided on 22 December not to order yet: the plan learns from the batch first and is ready about ' + E.nice(E.dstr(R.fc.plan.ready)) + '.' : ' Order plan: ' + (R.fc.plan.stage === 'ready' ? 'ready for the owner' : 'draft') + '.'));
for (const b of R.way) out.push('ON THE WAY: ' + b.name + ', ' + k(E.landed(b).kg) + (b.eta ? ', on the shelf about ' + E.nice(b.eta) : ''));
const low = C.filter(c => c.status === 'low' || c.status === 'check').sort((a, b) => a.days - b.days), gone = C.filter(c => c.status === 'out');
out.push('RUNNING LOW: ' + (low.map(c => c.name + ' ' + k(c.kg) + ', ' + E.dayN(c.days || 0)).join('; ') || 'none'));
out.push('SOLD OUT: ' + (gone.map(c => c.name + (c.onWay ? ' (' + k(c.onWay) + ' coming)' : ' (nothing coming)')).join('; ') || 'none'));
out.push('NEEDS THE OWNER:'); for (const a of R.alerts) out.push('- [' + (a.sev === 1 ? 'now' : a.sev === 2 ? 'soon' : 'when possible') + '] ' + a.title + ': ' + a.text);
const v = meta.review; // what the Inventory Specialist agent found on its last run (review.js)
if (v && v.at && R.now - v.at < 3 * E.DAY) {
  out.push('INVENTORY SPECIALIST, ' + E.nice(E.dayOf(v.at)) + ': ' + (v.headline || ''));
  for (const n of v.notes || []) out.push('- ' + n);
}
return out.join('\n');
}
module.exports = report;
if (require.main === module) {
  const i = process.argv.indexOf('--db'), t = i < 0 ? '' : report(process.argv[i + 1]);
  if (!t) { console.error('No candies there: list the collections into that folder first'); process.exit(1); }
  console.log(t);
}
