#!/usr/bin/env node
// Turns a short report (JSON) into a one or two page PDF in Fika's look, and into the documents the owner's private
// "Fika office" page shows. Used by the CFO agent every month and by the bookkeeper for the money review.
//   node wordpress/tools/office/report.js <report.json> --out <folder> [--id cfo-2026-12]
// It refuses a report that is too long (the owner wants them brief) and says what to shorten.
// No figures belong in this repository: keep the JSON and the results in the scratchpad.
const fs = require('fs'), path = require('path');

const LIMITS = { headline: 170, figures: [3, 6], label: 26, value: 14, change: 34, sections: [1, 5], sectionTitle: 40, rows: 7, rowLabel: 44, rowNote: 40, lines: 4, line: 170, actions: [1, 5], actionTitle: 60, action: 170, gaps: 4, gap: 170, pages: 2 };

function check(r) {
  const bad = [], L = LIMITS, s = (v) => typeof v === 'string' ? v.trim() : '';
  const text = (v, max, where, must) => { const t = s(v); if (!t && must) bad.push(where + ' is missing'); if (t.length > max) bad.push(`${where} has ${t.length} characters, at most ${max}: "${t.slice(0, 50)}..."`); if (/[*_#`]{2,}|\|/.test(t)) bad.push(where + ' holds markup; plain words only'); };
  const list = (v, min, max, where) => { const a = v == null ? [] : v; if (!Array.isArray(a)) { bad.push(where + ' must be a list'); return []; } if (a.length < min || a.length > max) bad.push(`${where}: ${a.length}, allowed ${min} to ${max}`); return a; };
  text(r.who, 40, 'who', true); text(r.kind, 40, 'kind', true); text(r.title, 60, 'title', true); text(r.period, 60, 'period', true); text(r.headline, L.headline, 'headline', true);
  if (!Number.isFinite(Date.parse(r.at))) bad.push('at must be a time like 2027-01-01T09:15:00Z');
  list(r.figures, ...L.figures, 'figures').forEach((f, i) => { text(f.label, L.label, `figure ${i + 1} label`, true); text(f.value, L.value, `figure ${i + 1} value`, true); text(f.change, L.change, `figure ${i + 1} change`); if (f.tone && !['up', 'down'].includes(f.tone)) bad.push(`figure ${i + 1} tone: "up" (good), "down" (bad) or leave it out`); });
  list(r.sections, ...L.sections, 'sections').forEach((x, i) => {
    text(x.title, L.sectionTitle, `section ${i + 1} title`, true); const rows = list(x.rows, 0, L.rows, `section ${i + 1} rows`), lines = list(x.lines, 0, L.lines, `section ${i + 1} lines`); if (!rows.length && !lines.length) bad.push(`section ${i + 1} is empty`);
    rows.forEach((y, k) => { text(y.label, L.rowLabel, `section ${i + 1} row ${k + 1} label`, true); text(y.value, L.value, `section ${i + 1} row ${k + 1} value`, true); text(y.note, L.rowNote, `section ${i + 1} row ${k + 1} note`); if (y.share != null && !(+y.share >= 0 && +y.share <= 100)) bad.push(`section ${i + 1} row ${k + 1} share must be 0 to 100`); }); lines.forEach((y, k) => text(y, L.line, `section ${i + 1} line ${k + 1}`, true));
  });
  list(r.actions, ...L.actions, 'actions').forEach((a, i) => { text(a.title, L.actionTitle, `action ${i + 1} title`, true); text(a.text, L.action, `action ${i + 1} text`, true); });
  list(r.gaps, 0, L.gaps, 'gaps').forEach((g, i) => text(g, L.gap, `gap ${i + 1}`, true));
  return bad;
}

const esc = (v) => String(v ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const b64 = (f) => fs.readFileSync(path.join(__dirname, f)).toString('base64');
const day = (iso) => new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Beirut', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(iso));

function page(r) {
  const section = (x) => `<section><h2>${esc(x.title)}</h2>${(x.rows || []).length ? `<table>${x.rows.map(y => `<tr><td>${esc(y.label)}${y.note ? `<small>${esc(y.note)}</small>` : ''}</td>${x.rows.some(z => z.share != null) ? `<td class="bar">${y.share != null ? `<i style="width:${Math.max(1, +y.share)}%"></i>` : ''}</td><td class="pc">${y.share != null ? Math.round(+y.share) + '%' : ''}</td>` : ''}<td class="n">${esc(y.value)}</td></tr>`).join('')}</table>` : ''}${(x.lines || []).length ? `<ul>${x.lines.map(l => `<li>${esc(l)}</li>`).join('')}</ul>` : ''}</section>`;
  return `<!doctype html><html lang="en"><head><meta charset="utf-8"><title>${esc(r.kind + ', ' + r.title)}</title><style>
${[400, 600, 700].map(w => `@font-face{font-family:Outfit;font-weight:${w};src:url(data:font/woff2;base64,${b64(`outfit-${w}.woff2`)}) format('woff2')}`).join('')}
@page{size:A4;margin:13mm 17mm 16mm}*{box-sizing:border-box}html{-webkit-print-color-adjust:exact;print-color-adjust:exact}
body{margin:0;font:400 10.2pt/1.38 Outfit,Arial,sans-serif;color:#14244a}h1,h2,p,ul,ol,dl,dd{margin:0;padding:0}
header{display:flex;justify-content:space-between;align-items:center;padding-bottom:5mm;border-bottom:.6mm solid #004aad}header img{height:12mm;display:block}header p{text-align:right;color:#5a6684;font-size:9.4pt;line-height:1.4}header b{color:#14244a;font-weight:600}
h1{font-size:25pt;font-weight:700;letter-spacing:-.02em;color:#004aad;margin-top:6mm;line-height:1.1}.lede{font-size:13.6pt;font-weight:600;line-height:1.34;margin-top:2.6mm;text-wrap:pretty}
dl{display:grid;grid-template-columns:repeat(${r.figures.length > 4 ? 3 : r.figures.length},1fr);gap:2.6mm;margin-top:5mm}dl div{background:#fdeaf2;border-radius:3mm;padding:3mm 3.6mm 3.2mm}dt{font-size:9pt;color:#5a6684}dd{font-size:16pt;font-weight:700;line-height:1.25}dd+dd{font-size:9pt;font-weight:600;color:#5a6684}dd.up{color:#17703a}dd.down{color:#b3252c}
section{margin-top:5.4mm}tr,li{break-inside:avoid}table,ul,ol,:is(tr,li):last-child:not(:first-child){break-before:avoid}:is(tr,li):first-child:not(:last-child){break-after:avoid}h2{font-size:12.4pt;font-weight:700;color:#004aad;margin-bottom:1.6mm;break-after:avoid}
table{width:100%;border-collapse:collapse}td{padding:1.25mm 0;border-top:.2mm solid #dbe2ef;vertical-align:middle}td small{display:block;color:#5a6684;font-size:8.8pt;line-height:1.25}.n{text-align:right;font-weight:600;font-variant-numeric:tabular-nums;white-space:nowrap;width:26mm}.bar{width:52mm;padding:0 0 0 4mm}.bar i{display:block;height:2.4mm;border-radius:1.2mm;background:#004aad}.pc{width:12mm;text-align:right;color:#5a6684;font-variant-numeric:tabular-nums}
ul{list-style:none}ul li{position:relative;padding:.9mm 0 .9mm 4.4mm;text-wrap:pretty}ul li::before{content:"";position:absolute;left:0;top:2.7mm;width:1.7mm;height:1.7mm;border-radius:50%;background:#fcd34d}table+ul{margin-top:1.6mm}
ol{list-style:none;counter-reset:n}ol li{counter-increment:n;position:relative;padding:1.6mm 0 1.6mm 9mm;border-top:.2mm solid #dbe2ef;break-inside:avoid}ol li::before{content:counter(n);position:absolute;left:0;top:1.8mm;width:5.8mm;height:5.8mm;border-radius:50%;background:#004aad;color:#fff;font-weight:700;font-size:9.4pt;display:grid;place-items:center}ol b{display:block;font-weight:700}
.two{display:grid;grid-template-columns:1fr 1fr;gap:0 9mm}.gaps li,.gaps{color:#5a6684}.gaps h2{color:#5a6684}
</style></head><body><header><img src="data:image/png;base64,${b64('fika-wordmark-blue.png')}" alt="Fika"><p><b>${esc(r.kind)}</b><br>${esc(day(r.at))}</p></header>
<h1>${esc(r.title)}</h1><p class="lede">${esc(r.headline)}</p>
<dl>${r.figures.map(f => `<div><dt>${esc(f.label)}</dt><dd>${esc(f.value)}</dd>${f.change ? `<dd class="${f.tone || ''}">${esc(f.change)}</dd>` : ''}</div>`).join('')}</dl>
${r.sections.map(section).join('')}
<section><h2>What needs your attention</h2><ol>${r.actions.map(a => `<li><b>${esc(a.title)}</b>${esc(a.text)}</li>`).join('')}</ol></section>
${(r.gaps || []).length ? `<section class="gaps"><h2>What could not be checked</h2><ul>${r.gaps.map(g => `<li>${esc(g)}</li>`).join('')}</ul></section>` : ''}</body></html>`;
}

const count = (d) => (d.toString('latin1').match(/\/Type\s*\/Page(?![a-zA-Z])/g) || []).length;
async function pdf(r) {
  const { chromium } = require('playwright'), b = await chromium.launch(); try {
    const p = await b.newPage(); await p.setContent(page(r), { waitUntil: 'load' }); await p.evaluate(() => document.fonts.ready);
    const print = (scale) => p.pdf({ scale, preferCSSPageSize: true, printBackground: true, displayHeaderFooter: true, headerTemplate: '<span></span>', footerTemplate: `<div style="width:100%;padding:0 17mm;font:7.5px Arial,sans-serif;color:#7a86a3;display:flex;justify-content:space-between"><span>Fika, ${esc(r.kind)}, ${esc(r.title)}. Private.</span><span><span class="pageNumber"></span> of <span class="totalPages"></span></span></div>`, tagged: true });
    const whole = await print(1), n = count(whole); if (n === 1) return whole;
    for (const s of [0.96, 0.92]) { const d = await print(s); if (count(d) < n) return d; }   // a little smaller when that saves a page
    return whole;
  } finally { await b.close(); }
}

async function main() {
  const [file, ...rest] = process.argv.slice(2), opt = (n) => { const i = rest.indexOf('--' + n); return i < 0 ? null : rest[i + 1]; }, out = opt('out'), id = opt('id');
  if (!file || !out) { console.error('Use: node wordpress/tools/office/report.js <report.json> --out <folder> [--id cfo-2026-12]'); process.exit(2); }
  let r; try { r = JSON.parse(fs.readFileSync(file, 'utf8')); } catch (e) { console.error('The report is not valid JSON: ' + e.message); process.exit(1); }
  const bad = check(r); if (bad.length) { console.error('TOO LONG OR NOT COMPLETE, shorten or fix this and run it again:\n- ' + bad.join('\n- ')); process.exit(1); }
  const data = await pdf(r), pages = count(data);
  if (pages > LIMITS.pages) { console.error(`TOO LONG: ${pages} pages, at most ${LIMITS.pages}. Leave out what matters least and run it again.`); process.exit(1); }
  const name = `Fika ${r.kind} ${r.title}.pdf`.replace(/[^\w .-]+/g, ' ').replace(/\s+/g, ' '), body = { name, data: data.toString('base64') };
  if (JSON.stringify(body).length > 240e3) { console.error(`The PDF is ${Math.round(data.length / 1024)} KB, too large for the office page.`); process.exit(1); }
  fs.mkdirSync(out, { recursive: true }); const to = (f) => path.resolve(out, f); fs.writeFileSync(to('report.pdf'), data); fs.writeFileSync(to('library.json'), JSON.stringify({ ...r, file: name, pages })); fs.writeFileSync(to('file.json'), JSON.stringify(body));
  const doc = id || `${r.who}-${String(r.at).slice(0, 10)}`; console.log(`OK, ${pages} page${pages > 1 ? 's' : ''}, ${Math.round(data.length / 1024)} KB: ${to('report.pdf')}\nSave ${to('file.json')} as files/${doc} and ${to('library.json')} as library/${doc}`);
}
if (require.main === module) main().catch(e => { console.error('The PDF could not be made: ' + e.message); process.exit(1); });
module.exports = { check, page, LIMITS };
