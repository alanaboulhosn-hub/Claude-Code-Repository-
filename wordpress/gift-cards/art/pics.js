const { chromium } = require('playwright'), fs = require('fs');
const S = __dirname + '/../../snippets/gift-cards/', art = 'data:image/webp;base64,' + fs.readFileSync(__dirname + '/../fika-gift-card-candies.webp').toString('base64');
const F = '/home/user/fika-ios-app/assets/fonts/', font = (n, f, w) => `@font-face{font-family:'${n}';font-weight:${w || 400};src:url(data:font/ttf;base64,${fs.readFileSync(F + f).toString('base64')})}`;
const css = fs.readFileSync(S + 'page.css', 'utf8'), logo = fs.readFileSync(S + 'logo.svg', 'utf8');
const fonts = font('Outfit', 'Outfit400.ttf', 400) + font('Outfit', 'Outfit500.ttf', 500) + font('Outfit', 'Outfit600.ttf', 600) + font('Bebas Neue', 'BebasNeue.ttf');
const card = (tone, v, to, from) => `<div class="fgc-cw"><div class="fgc-card is-${tone}"><img class="fgc-art" src="${art}">${logo}<div class="fgc-face"><span class="fgc-k">Gift card</span><span class="fgc-v">${v}</span><span class="fgc-n">For <b>${to}</b></span><span class="fgc-n">From <b>${from}</b></span></div></div></div>`;
const page = (w, h, inner) => `<!doctype html><style>${fonts}${css} body{margin:0;width:${w}px;height:${h}px;background:#fdeaf2;display:flex;align-items:center;justify-content:center}</style>${inner}`;
(async () => {
  const b = await chromium.launch();
  const shot = async (html, w, h, out, opt = {}) => { const p = await b.newPage({ viewport: { width: w, height: h }, deviceScaleFactor: opt.k || 1 }); await p.setContent(html); await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(150); await p.screenshot({ path: out, ...(opt.o || {}) }); await p.close(); };
  await shot(page(1200, 630, `<div style="width:800px">${card('blue', '$25', 'you', 'a friend')}</div>`), 1200, 630, 'share.jpg', { o: { type: 'jpeg', quality: 88 } });
  await shot(page(800, 800, `<div style="width:690px">${card('blue', '$25', 'you', 'a friend')}</div>`), 800, 800, 'square.jpg', { o: { type: 'jpeg', quality: 88 } });
  for (const [n, c] of [['white', '#ffffff'], ['blue', '#004aad']]) await shot(`<style>body{margin:0;color:${c}} svg{display:block;width:92px;height:auto}</style>${logo}`, 92, 46, `logo-${n}.png`, { k: 3, o: { omitBackground: true } });
  await b.close();
})();
