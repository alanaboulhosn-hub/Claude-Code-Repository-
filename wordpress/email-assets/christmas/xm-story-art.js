// Draws the Christmas email art (garland and story pictures) from xm-story-art.html: node xm-story-art.js (writes fika-email-xm-*.png here)
const { chromium } = require('playwright');
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1800, height: 400 }, deviceScaleFactor: 2 });
  const errs = []; p.on('pageerror', e => errs.push(e.message)); p.on('console', m => { if (m.type() === 'error') errs.push(m.text()); });
  await p.goto('file://' + __dirname + '/art.html', { waitUntil: 'networkidle' });
  await p.evaluate(() => document.fonts.ready);
  for (const id of ['garland', 's-bowl', 's-tomte', 's-tv', 's-almond', 's-heart', 's-door', 's-rhyme', 's-tree', 's-dice', 's-card']) {
    await p.locator('#' + id).screenshot({ path: __dirname + "/fika-email-xm-" + id + ".png", omitBackground: true });
  }
  // a contact sheet on white and on cream
  await p.addStyleTag({ content: 'body{background:#fff;width:1700px} .a{margin:8px}' });
  await p.screenshot({ path: __dirname + '/sheet.png', fullPage: true });
  console.log('errors', errs); await b.close();
})();
