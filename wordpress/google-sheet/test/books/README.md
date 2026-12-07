Offline test of the Fika Books snippet and sheet script (no live changes). In a scratch folder: copy these files,
the snippet as snippet.php (`<?php` first line), fika-books.gs as code.gs with PASTE_KEY_HERE replaced by 40 "k"s,
orders.json (wc/v3 orders, status any + undelivered, with line_items and refunds) and mixes.json (ids of the
ready-mix products). Customer data stays out of git.
- php harness.php orders.json 2026-08-01 2026-12-07 > rows.json   -> the rows the shop would answer, plus key checks
- echo '{"Sheet1":{}}' > st0.json; node run.js st0.json ch1.json "booksSetup()" 2026-12-07T10:00:00Z orders.json
- python3 apply.py ch1.json t1.xlsx (adds sample Money Out / Money In rows); ../recalc.sh t1.xlsx t1r.xlsx
- nightly: cp ch1.json st1.json; node run.js st1.json ch2.json "booksNightly();booksNightly()" <later ISO> orders2.json
Checked 7 Dec 2026: 763 orders, $17,224.71 sweets, 667.05 kg (same as the orders API and the live link); November
with the sample rows: income 4,276.16, costs 1,100, cash 3,176.16, profit 1,759.36; due 3,482; nightly twice = no
duplicate days, a cancelled order drops out. LibreOffice cannot evaluate the Due list (FILTER); check it in Google.
