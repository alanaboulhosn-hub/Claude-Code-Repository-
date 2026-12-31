// One PDF for many invoices: every INV-*.html in a folder, in number order, printed together so that they share their
// fonts (41 invoices are about 300 KB instead of 6 MB). It looks like the single PDFs of render_pdf.js.
// Usage: node book.js <folder> <out.pdf>   writes <out>.json too: {pages:[{inv, page, of}], boxes:[{inv, index, x, y, w, h}]}
const fs = require('fs'), path = require('path');
const { chromium } = require('playwright');

(async () => {
  const dir = path.resolve(process.argv[2]), out = path.resolve(process.argv[3]);
  const files = fs.readdirSync(dir).filter(f => /^INV-\d+\.html$/.test(f)).sort((a, b) => parseInt(a.slice(4)) - parseInt(b.slice(4)));
  if (!files.length) throw new Error('no INV-*.html in ' + dir);
  const read = files.map(f => fs.readFileSync(path.join(dir, f), 'utf8'));
  const part = (s, re) => (s.match(re) || [, ''])[1], company = part(read[0], /name="fika-company" content="([^"]*)"/);
  const css = `@page{size:A4;margin:0}@page :first{margin:0}
.sheet{position:relative;width:100%;height:297mm;overflow:hidden;break-after:page}.sheet:last-child{break-after:auto}
.sheet.next{padding-top:14mm}.sheet .cont{break-before:auto}
.foot{position:absolute;left:14mm;right:14mm;top:288.5mm;display:flex;justify-content:space-between;gap:6mm;font:400 6.8pt/1.3 'Fika Inter',sans-serif;color:#7a86a1}`;
  const html = `<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Invoices</title><style>${part(read[0], /<style>([\s\S]*?)<\/style>/)}${css}</style></head><body>`
    + read.map((s, i) => `<section class="sheet" data-inv="${files[i].slice(0, -5)}">${part(s, /<body>([\s\S]*)<\/body>/)}</section>`).join('') + '</body></html>';
  const tmp = out.replace(/\.pdf$/, '') + '.html'; fs.writeFileSync(tmp, html);
  const browser = await chromium.launch(), page = await browser.newPage({ viewport: { width: 793, height: 1123 } });
  await page.emulateMedia({ media: 'print' }); await page.goto('file://' + tmp, { waitUntil: 'load' }); await page.evaluate(() => document.fonts.ready);
  const info = await page.evaluate((company) => {
    const H = 283 * 96 / 25.4 - 6, pages = [], boxes = [];
    for (const s of [...document.querySelectorAll('.sheet')]) {
      // an invoice longer than page 1: its last lines (at least 3) go to page 2 with the totals, after a "continued" line
      const t = s.querySelector('table.items'), tpl = s.querySelector('template'), main = s.querySelector('.main'), top = s.getBoundingClientRect().top, all = [s];
      if (main.getBoundingClientRect().bottom - top > H) {
        const rows = [...t.tBodies[0].rows], fit = rows.filter(r => r.getBoundingClientRect().bottom - top <= H).length, k = Math.min(rows.length - 1, Math.max(3, rows.length - fit));
        if (k < 1) throw new Error(s.dataset.inv + ' does not fit on a page');
        const next = document.createElement('section'), m = document.createElement('main'), cont = document.createElement('div'), t2 = t.cloneNode(true);
        next.className = 'sheet next'; m.className = 'main'; cont.className = 'cont'; cont.innerHTML = tpl.innerHTML;
        [...t2.tBodies[0].rows].slice(0, rows.length - k).forEach(r => r.remove()); rows.slice(rows.length - k).forEach(r => r.remove());
        m.append(cont, t2, s.querySelector('.summary')); next.append(m); s.after(next); all.push(next);
        if (m.getBoundingClientRect().bottom - next.getBoundingClientRect().top > H) throw new Error(s.dataset.inv + ' needs more than two pages');
      }
      all.forEach((p, i) => { const f = document.createElement('div'); f.className = 'foot'; f.append(Object.assign(document.createElement('span'), { textContent: company + ' · Invoice ' + s.dataset.inv }), Object.assign(document.createElement('span'), { textContent: `Page ${i + 1} of ${all.length}` })); p.append(f); pages.push({ inv: s.dataset.inv, page: i + 1, of: all.length }); });
      const e = s.querySelector('#datefill'), r = e && e.getBoundingClientRect(); if (r) boxes.push({ inv: s.dataset.inv, index: pages.length - all.length, x: r.left, y: r.top - s.getBoundingClientRect().top, w: r.width, h: r.height });
    }
    return { pages, boxes };
  }, company.replace(/&amp;/g, '&'));
  await page.pdf({ path: out, format: 'A4', printBackground: true, preferCSSPageSize: true });
  await browser.close(); fs.unlinkSync(tmp); fs.writeFileSync(out.replace(/\.pdf$/, '') + '.json', JSON.stringify(info));
  console.log(`${files.length} invoice(s) on ${info.pages.length} page(s): ${path.basename(out)}, ${Math.round(fs.statSync(out).size / 1024)} KB`);
})().catch(e => { console.error(String(e.message || e)); process.exit(1); });
