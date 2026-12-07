/**
 * Fika Books: where the money comes from and where it goes, in the FIKA sheet
 * (Extensions > Apps Script, its own file "Books.gs" next to any other script).
 * Tabs it makes (booksSetup, run once by hand):
 * - Money Out: every expense, typed in by hand (or added by Claude when you tell it). Status Paid / Due.
 * - Money In: money that is not a website order (sales outside the site, wholesale, events, money you put in, loans).
 * - Shop Sales: one row per day from the website, filled by the script (never type here).
 * - Money Summary: month by month: income, every cost by category, cash result and profit; where the money goes;
 *   what is still due; cash still with the courier. Formulas only, so it follows whatever you type.
 * Every night at about 01:00 Beirut the last 30 days of Shop Sales are rewritten from the shop (snippet "Fika: shop
 * money for the FIKA sheet", wordpress/snippets/fika-books.php), so orders delivered or cancelled later are right.
 * Menu "Fika Books" (top of the sheet): refresh now. If a night fails Google emails you; the next night fills the gap.
 * Paste the key from the shop in place of PASTE_KEY_HERE (never commit the real key).
 */

var BOOKS_URL = 'https://swedishfikalb.com/wp-json/fika/v1/books';
var BOOKS_KEY = 'PASTE_KEY_HERE';
var BOOKS_FIRST_DAY = '2026-08-01'; // first orders: 13 Aug 2026
var BOOKS_DAYS_REWRITTEN = 30;
var BOOKS_TZ = 'Asia/Beirut';
var BOOKS_OUT = 'Money Out', BOOKS_IN = 'Money In', BOOKS_SALES = 'Shop Sales', BOOKS_SUM = 'Money Summary';

// Money Out categories. The first two make up the landing cost of the candy; the last two are not costs.
var BOOKS_COSTS = ['Stock: candy', 'Stock: shipping & customs', 'Packaging & labels', 'Marketing & ads',
  'Delivery & courier', 'Website & software', 'Rent & utilities', 'Salaries & helpers', 'Bank & fees', 'Equipment',
  'Taxes & government', 'Other costs'];
var BOOKS_NOT_COSTS = ['Owner took out', 'Loan repaid'];
var BOOKS_IN_TYPES = ['Sale outside the website', 'Wholesale', 'Event / market', 'Supplier refund', 'Other income',
  'Owner put in', 'Loan received'];
var BOOKS_IN_NOT_INCOME = ['Owner put in', 'Loan received'];
var BOOKS_SALES_HEAD = ['Date', 'Orders', 'Sweets at full price ($)', 'Discounts ($)', 'Sweets sold ($)',
  'Delivery fees ($, the courier keeps)', 'Kg sold', 'Delivered orders', 'Delivered sweets ($)',
  'Still with the courier (orders)', 'Still with the courier ($)', 'Cancelled / refused (orders)',
  'Cancelled / refused ($)'];

function booksDay_(n) {
  return Utilities.formatDate(new Date(Date.now() - n * 864e5), BOOKS_TZ, 'yyyy-MM-dd');
}
function booksAddDays_(day, n) {
  return Utilities.formatDate(new Date(Utilities.parseDate(day, BOOKS_TZ, 'yyyy-MM-dd').getTime() + n * 864e5 + 432e5),
    BOOKS_TZ, 'yyyy-MM-dd');
}

// up to 3 tries, 20 s apart (the site's bot check can turn a request away)
function booksFetch_(from, to) {
  var res;
  for (var i = 0; i < 3; i++) {
    if (i) Utilities.sleep(20000);
    res = UrlFetchApp.fetch(BOOKS_URL + '?from=' + from + '&to=' + to, {
      headers: { 'X-Fika-Key': BOOKS_KEY },
      muteHttpExceptions: true
    });
    if (res.getResponseCode() === 200) return JSON.parse(res.getContentText()).rows;
    if (res.getResponseCode() === 401 || res.getResponseCode() === 403) break; // wrong key: trying again won't help
  }
  throw new Error('Shop answered ' + res.getResponseCode() + ': ' + res.getContentText().slice(0, 300));
}

// rewrite the days from..to (YYYY-MM-DD) on Shop Sales; other days stay as they are
function booksWriteDays_(from, to) {
  var rows = booksFetch_(from, to);
  var sh = SpreadsheetApp.getActive().getSheetByName(BOOKS_SALES);
  var n = BOOKS_SALES_HEAD.length, keep = [];
  if (sh.getLastRow() > 1) {
    sh.getRange(2, 1, sh.getLastRow() - 1, n).getValues().forEach(function (r) {
      if (r[0] === '') return;
      var d = Utilities.formatDate(r[0], BOOKS_TZ, 'yyyy-MM-dd');
      if (d < from || d > to) keep.push([d].concat(r.slice(1)));
    });
  }
  rows.forEach(function (r) {
    keep.push([r.date, r.orders, r.list, r.discounts, r.sweets, r.delivery, r.kg, r.delivered, r.delivered_sweets,
      r.open, r.open_sweets, r.lost, r.lost_sweets]);
  });
  keep.sort(function (a, b) { return a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : 0; });
  var out = keep.map(function (r) { return [Utilities.parseDate(r[0], BOOKS_TZ, 'yyyy-MM-dd')].concat(r.slice(1)); });
  if (sh.getLastRow() > 1) sh.getRange(2, 1, sh.getLastRow() - 1, n).clearContent();
  if (out.length) sh.getRange(2, 1, out.length, n).setValues(out);
}

function booksWriteAll_() {
  var day = BOOKS_FIRST_DAY, last = booksDay_(0);
  while (day <= last) {
    var end = booksAddDays_(day, 365);
    booksWriteDays_(day, end < last ? end : last);
    day = booksAddDays_(end, 1);
  }
}

function booksLocked_(fn) {
  var lock = LockService.getScriptLock();
  if (!lock.tryLock(60000)) return;
  try { fn(); } finally { lock.releaseLock(); }
}

// every night (trigger); today is included so the sheet is never a day behind
function booksNightly() {
  booksLocked_(function () { booksWriteDays_(booksDay_(BOOKS_DAYS_REWRITTEN), booksDay_(0)); });
}
function booksRefreshRecent() { booksNightly(); }
function booksRefreshAll() { booksLocked_(booksWriteAll_); }

function onOpen() {
  SpreadsheetApp.getUi().createMenu('Fika Books')
    .addItem('Refresh shop sales (last 30 days)', 'booksRefreshRecent')
    .addItem('Refresh all shop sales', 'booksRefreshAll')
    .addToUi();
}

function booksTab_(ss, name, head, widths) {
  var sh = ss.getSheetByName(name) || ss.insertSheet(name);
  sh.getRange(1, 1, 1, head.length).setValues([head]).setFontWeight('bold').setWrap(true);
  sh.setFrozenRows(1);
  widths.forEach(function (w, i) { sh.setColumnWidth(i + 1, w); });
  return sh;
}
function booksList_(sh, a1, list) {
  sh.getRange(a1).setDataValidation(SpreadsheetApp.newDataValidation().requireValueInList(list, true)
    .setAllowInvalid(false).build());
}

// run once by hand (running it again is safe: it never deletes what you typed)
function booksSetup() {
  var ss = SpreadsheetApp.getActive();

  // Money Out
  var out = booksTab_(ss, BOOKS_OUT, ['Date (paid, or due)', 'Status', 'Category', 'Paid to', 'What for',
    'Amount ($)', 'Paid with', 'Batch / project', 'Notes (other currency, receipt link...)'],
    [110, 70, 170, 150, 240, 90, 110, 110, 260]);
  booksList_(out, 'B2:B2000', ['Paid', 'Due']);
  booksList_(out, 'C2:C2000', BOOKS_COSTS.concat(BOOKS_NOT_COSTS));
  booksList_(out, 'G2:G2000', ['Cash', 'Bank transfer', 'Card', 'Whish / OMT', 'Other']);
  out.getRange('A2:A2000').setNumberFormat('dd mmm yyyy');
  out.getRange('F2:F2000').setNumberFormat('#,##0.00');
  if (out.getLastRow() < 2) {
    // batch 3, paid when it arrives (owner, 7 Dec 2026)
    out.getRange(2, 1, 3, 9).setValues([
      [Utilities.parseDate('2026-12-07', BOOKS_TZ, 'yyyy-MM-dd'), 'Due', 'Stock: candy', 'ERT', 'Extra BUBS 80 kg x $5.40', 432, '', 'Batch 3', 'Due when the batch arrives; set the date and Paid when paid'],
      [Utilities.parseDate('2026-12-07', BOOKS_TZ, 'yyyy-MM-dd'), 'Due', 'Stock: shipping & customs', '', 'Documents (EUR.1 etc.)', 300, '', 'Batch 3', 'Due when the batch arrives'],
      [Utilities.parseDate('2026-12-07', BOOKS_TZ, 'yyyy-MM-dd'), 'Due', 'Stock: shipping & customs', '', 'Transport 550 kg x $5', 2750, '', 'Batch 3', 'Due when the batch arrives']
    ]);
  }

  // Money In
  var inn = booksTab_(ss, BOOKS_IN, ['Date (received, or expected)', 'Status', 'Type', 'From', 'What for',
    'Amount ($)', 'Received how', 'Notes'], [110, 80, 170, 150, 240, 90, 110, 260]);
  booksList_(inn, 'B2:B2000', ['Received', 'Expected']);
  booksList_(inn, 'C2:C2000', BOOKS_IN_TYPES);
  booksList_(inn, 'G2:G2000', ['Cash', 'Bank transfer', 'Courier payout', 'Whish / OMT', 'Other']);
  inn.getRange('A2:A2000').setNumberFormat('dd mmm yyyy');
  inn.getRange('F2:F2000').setNumberFormat('#,##0.00');

  // Shop Sales
  var sales = booksTab_(ss, BOOKS_SALES, BOOKS_SALES_HEAD,
    [100, 60, 100, 90, 100, 110, 70, 80, 100, 100, 100, 100, 100]);
  sales.getRange('A2:A').setNumberFormat('dd mmm yyyy');
  sales.getRange('C2:F').setNumberFormat('#,##0.00');
  sales.getRange('G2:G').setNumberFormat('0.00');
  sales.getRange('I2:I').setNumberFormat('#,##0.00');
  sales.getRange('K2:K').setNumberFormat('#,##0.00');
  sales.getRange('M2:M').setNumberFormat('#,##0.00');
  booksWriteAll_();

  booksSummary_(ss);

  // the nightly run, about 01:00 Beirut
  ScriptApp.getProjectTriggers().forEach(function (t) {
    if (t.getHandlerFunction() === 'booksNightly') ScriptApp.deleteTrigger(t);
  });
  ScriptApp.newTrigger('booksNightly').timeBased().atHour(1).nearMinute(0).everyDays(1).inTimezone(BOOKS_TZ).create();
}

// column letter for a 1-based column number
function booksCol_(c) {
  var s = '';
  while (c) { var m = (c - 1) % 26; s = String.fromCharCode(65 + m) + s; c = (c - m - 1) / 26; }
  return s;
}

// Money Summary: everything is a formula on the other three tabs
function booksSummary_(ss) {
  var sh = ss.getSheetByName(BOOKS_SUM) || ss.insertSheet(BOOKS_SUM);
  var cost = sh.getRange('B3').getValue(); // keep the landing cost you set
  sh.clearContents();
  var O = "'" + BOOKS_OUT + "'!", I = "'" + BOOKS_IN + "'!", S = "'" + BOOKS_SALES + "'!";

  sh.getRange('A1').setValue('Fika money summary').setFontWeight('bold').setFontSize(14);
  sh.getRange('A2').setValue('Sales come from the website every night (Shop Sales). Costs and other income are what you type on Money Out and Money In; only Paid / Received rows count here, Due / Expected rows are listed below.');
  sh.getRange('A3:B3').setValues([['Candy landing cost per kg ($): candy + shipping + customs, divided by kg', cost === '' ? 16 : cost]]);
  sh.getRange('B3').setBackground('#fff2cc').setFontWeight('bold');

  // headline: this month, last month, since the start
  var H = 5;
  sh.getRange(H, 1, 1, 6).setValues([['', 'Income', 'Costs paid', 'Cash result', 'Profit', 'Profit margin']]).setFontWeight('bold');

  // month table
  var T = 11, first = 2026 * 12 + 7, last = 2027 * 12 + 11; // Aug 2026 .. Dec 2027
  var head = ['Month', 'Website sales', 'Other income', 'Income'].concat(BOOKS_COSTS)
    .concat(['Costs paid', 'Cash result', 'Kg sold', 'Candy cost of kg sold', 'Running costs', 'Profit', 'Profit margin',
      'Owner put in / loans', 'Owner took out / loans repaid']);
  sh.getRange(T - 1, 1).setValue('Month by month').setFontWeight('bold');
  sh.getRange(T, 1, 1, head.length).setValues([head]).setFontWeight('bold').setWrap(true);
  var c0 = 5, cN = c0 + BOOKS_COSTS.length - 1; // cost columns E..P
  var cCosts = cN + 1, cCash = cN + 2, cKg = cN + 3, cCandy = cN + 4, cRun = cN + 5, cProfit = cN + 6, cMargin = cN + 7,
    cPutIn = cN + 8, cTookOut = cN + 9;
  var L = booksCol_, months = last - first + 1;
  for (var k = 0; k < months; k++) {
    var r = T + 1 + k, y = Math.floor((first + k) / 12), m = (first + k) % 12 + 1;
    var inMonth = function (tab) {
      return ',' + tab + '$A:$A,">="&$A' + r + ',' + tab + '$A:$A,"<"&EDATE($A' + r + ',1)';
    };
    var f = [];
    f[1] = '=DATE(' + y + ',' + m + ',1)';
    f[2] = '=SUMIFS(' + S + '$E:$E' + inMonth(S) + ')';
    f[3] = '=SUMIFS(' + I + '$F:$F,' + I + '$B:$B,"Received"' + inMonth(I) + ')-SUMIFS(' + I + '$F:$F,' + I +
      '$B:$B,"Received",' + I + '$C:$C,"Owner put in"' + inMonth(I) + ')-SUMIFS(' + I + '$F:$F,' + I +
      '$B:$B,"Received",' + I + '$C:$C,"Loan received"' + inMonth(I) + ')';
    f[4] = '=B' + r + '+C' + r;
    for (var c = c0; c <= cN; c++) {
      f[c] = '=SUMIFS(' + O + '$F:$F,' + O + '$B:$B,"Paid",' + O + '$C:$C,' + L(c) + '$' + T + inMonth(O) + ')';
    }
    f[cCosts] = '=SUM(' + L(c0) + r + ':' + L(cN) + r + ')';
    f[cCash] = '=D' + r + '-' + L(cCosts) + r;
    f[cKg] = '=SUMIFS(' + S + '$G:$G' + inMonth(S) + ')';
    f[cCandy] = '=' + L(cKg) + r + '*$B$3';
    f[cRun] = '=' + L(cCosts) + r + '-' + L(c0) + r + '-' + L(c0 + 1) + r;
    f[cProfit] = '=D' + r + '-' + L(cCandy) + r + '-' + L(cRun) + r;
    f[cMargin] = '=IF(D' + r + '=0,"",' + L(cProfit) + r + '/D' + r + ')';
    f[cPutIn] = '=SUMIFS(' + I + '$F:$F,' + I + '$B:$B,"Received",' + I + '$C:$C,"Owner put in"' + inMonth(I) +
      ')+SUMIFS(' + I + '$F:$F,' + I + '$B:$B,"Received",' + I + '$C:$C,"Loan received"' + inMonth(I) + ')';
    f[cTookOut] = '=SUMIFS(' + O + '$F:$F,' + O + '$B:$B,"Paid",' + O + '$C:$C,"Owner took out"' + inMonth(O) +
      ')+SUMIFS(' + O + '$F:$F,' + O + '$B:$B,"Paid",' + O + '$C:$C,"Loan repaid"' + inMonth(O) + ')';
    for (c = 1; c < f.length; c++) sh.getRange(r, c).setFormula(f[c]);
  }
  var R1 = T + 1, RN = T + months, RT = RN + 1;
  sh.getRange(RT, 1).setValue('Since the start').setFontWeight('bold');
  for (c = 2; c <= cTookOut; c++) {
    if (c === cMargin) sh.getRange(RT, c).setFormula('=IF(D' + RT + '=0,"",' + L(cProfit) + RT + '/D' + RT + ')');
    else sh.getRange(RT, c).setFormula('=SUM(' + L(c) + R1 + ':' + L(c) + RN + ')');
  }
  sh.getRange(R1, 1, months, 1).setNumberFormat('mmm yyyy');
  sh.getRange(R1, 2, months + 1, cTookOut - 1).setNumberFormat('#,##0;-#,##0;"-"');
  sh.getRange(R1, cKg, months + 1, 1).setNumberFormat('#,##0.0');
  sh.getRange(R1, cMargin, months + 1, 1).setNumberFormat('0%');
  sh.getRange(RT, 1, 1, cTookOut).setFontWeight('bold');

  // headline rows read the month table
  var pick = function (col, row) { return '=INDEX(' + L(col) + R1 + ':' + L(col) + RN + ',MATCH(' + row + ',$A$' + R1 + ':$A$' + RN + ',0))'; };
  var heads = [['This month', 'DATE(YEAR(TODAY()),MONTH(TODAY()),1)'], ['Last month', 'EDATE(DATE(YEAR(TODAY()),MONTH(TODAY()),1),-1)']];
  heads.forEach(function (h, i) {
    var row = H + 1 + i;
    sh.getRange(row, 1).setValue(h[0]);
    [4, cCosts, cCash, cProfit, cMargin].forEach(function (col, j) {
      sh.getRange(row, 2 + j).setFormula('=IFERROR(' + pick(col, h[1]).slice(1) + ',0)');
    });
  });
  sh.getRange(H + 3, 1).setValue('Since the start');
  [4, cCosts, cCash, cProfit, cMargin].forEach(function (col, j) {
    sh.getRange(H + 3, 2 + j).setFormula('=' + L(col) + RT);
  });
  sh.getRange(H + 1, 2, 3, 4).setNumberFormat('#,##0;-#,##0;"-"');
  sh.getRange(H + 1, 6, 3, 1).setNumberFormat('0%');

  // where the money goes, since the start
  var W = RT + 3;
  sh.getRange(W - 1, 1).setValue('Where the money goes (costs paid since the start)').setFontWeight('bold');
  sh.getRange(W, 1, 1, 3).setValues([['Category', 'Paid ($)', 'Share']]).setFontWeight('bold');
  BOOKS_COSTS.forEach(function (cat, i) {
    var row = W + 1 + i;
    sh.getRange(row, 1).setValue(cat);
    sh.getRange(row, 2).setFormula('=' + L(c0 + i) + RT);
    sh.getRange(row, 3).setFormula('=IF(' + L(cCosts) + RT + '=0,"",B' + row + '/' + L(cCosts) + RT + ')');
  });
  sh.getRange(W + 1, 2, BOOKS_COSTS.length, 1).setNumberFormat('#,##0');
  sh.getRange(W + 1, 3, BOOKS_COSTS.length, 1).setNumberFormat('0%');

  // money not settled yet
  var D = W + BOOKS_COSTS.length + 3;
  sh.getRange(D - 1, 1).setValue('Not settled yet').setFontWeight('bold');
  sh.getRange(D, 1, 4, 1).setValues([['Still to pay (Money Out rows marked Due)'], ['Still to come in (Money In rows marked Expected)'],
    ['Website sweets still with the courier (not delivered yet)'], ['Cancelled / refused website orders, last 30 days ($)']]);
  sh.getRange(D, 2).setFormula('=SUMIFS(' + O + '$F:$F,' + O + '$B:$B,"Due")');
  sh.getRange(D + 1, 2).setFormula('=SUMIFS(' + I + '$F:$F,' + I + '$B:$B,"Expected")');
  sh.getRange(D + 2, 2).setFormula('=SUM(' + S + '$K:$K)');
  sh.getRange(D + 3, 2).setFormula('=SUMIFS(' + S + '$M:$M,' + S + '$A:$A,">="&(TODAY()-30))');
  sh.getRange(D, 2, 4, 1).setNumberFormat('#,##0.00');
  sh.getRange(D + 5, 1).setValue('Due payments (from Money Out)').setFontWeight('bold');
  sh.getRange(D + 6, 1).setFormula('=IFERROR(FILTER(' + O + 'A2:F,' + O + 'B2:B="Due"),"Nothing due")');
  sh.getRange(D + 6, 1, 50, 1).setNumberFormat('dd mmm yyyy');
  sh.getRange(D + 6, 6, 50, 1).setNumberFormat('#,##0.00');

  sh.setFrozenColumns(1);
  sh.setColumnWidth(1, 330);
  for (c = 2; c <= cTookOut; c++) sh.setColumnWidth(c, 95);
}
