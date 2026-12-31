# RT's daily list

The export and the order files hold customer details: work in a folder outside the repository, never commit them.

1. `python3 get.py` downloads all orders to `orders.json`.
2. `python3 -I plan.py export.xlsx orders.json plan.json` is the dry run: it prints what would change.
3. Check that the live snippet 94 is the same as `fika-rtd.php`.
4. `python3 apply.py plan.json "YYYY-MM-DD HH:MM:SS"` applies it (time of the export, Beirut). Every line must say MATCH.
5. Loyalty audit, site check, then the new list time in `../followup/rt-lists.json` and `../followup/sync.js`.
