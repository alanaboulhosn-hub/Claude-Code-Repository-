// the Christmas email logo: the red wordmark (make-xm-images.py) with the website's Santa hat on the F
const { chromium } = require('playwright');
(async () => {
  const b = await chromium.launch();
  const p = await (await b.newContext({ viewport: { width: 708, height: 192 }, deviceScaleFactor: 1 })).newPage();
  await p.goto('file://' + __dirname + '/xmlogo.html'); await p.waitForTimeout(300);
  await p.locator('#h').screenshot({ path: __dirname + '/fika-email-xm-logo.png', omitBackground: true });
  await b.close();
})();
