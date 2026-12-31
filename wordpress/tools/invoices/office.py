#!/usr/bin/env python3
"""The invoices of the owner's private "Fika office" page: one for every order that is marked Fulfilled (WooCommerce
"completed") and was placed on or after the first day in the index. Numbers run on without gaps; an invoice is never
deleted, and only gets another number when the owner asks for it. The shop is only read. Customer data: everything this writes stays out of git.

  python3 wordpress/tools/invoices/office.py --office saved.jsonl --work <scratch folder>
      --office       the file db_list made of the page's collection "invoices" (as_file: true)
      --orders f     use this file of REST orders instead of asking the shop
      --name 1860="Full Name"    print this name (a missing or made-up one); several are possible, like the next three
      --hold 1860="why"          no invoice for this order for now;  --free 1860  lets it through again
      --no-email 1825            leave the email off this invoice
      --redo         print everything again (after a change of the template)
      --renumber 792   only when the owner asks: the same invoices in the same order, numbered from here on, printed again
      first run:     --from 2026-12-01 --first 795 --own "first last"  (orders in an owner's name get no invoice)

It writes <work>/calls.json: the database calls to make, in this order, and says what is new, what changed and what waits.
Every PDF gets a new document id, so only the month documents and the index need their version."""
import argparse, base64, datetime, hashlib, json, os, re, shutil, subprocess, sys, time
try:
    import fontTools, brotli, pypdf   # noqa: F401
except ImportError:
    pip = [sys.executable, '-m', 'pip', 'install', '-q', 'fonttools', 'brotli', 'pypdf']
    if subprocess.run(pip).returncode and subprocess.run(pip + ['--break-system-packages']).returncode:
        sys.exit('fonttools, brotli and pypdf are missing and could not be installed.')
HERE = os.path.dirname(os.path.abspath(__file__)); sys.path.insert(0, HERE)
import make_invoice as M
from add_fields import add_boxes
from pypdf import PdfReader, PdfWriter
M.FILLABLE = M.BLANK_DATE = True

PART, CALL = 240_000, 880_000          # letters of base64 a document, bytes of documents a call (limits: 256 KiB, 960 KiB)
MONTHS = 'January February March April May June July August September October November December'.split()
nice_month = lambda m: f'{MONTHS[int(m[5:]) - 1]} {m[:4]}'
inv = lambda n: f'INV-{n:04d}'
usd = lambda x: f'${x:,.2f}'
now = lambda: datetime.datetime.now(datetime.timezone.utc).strftime('%Y-%m-%dT%H:%M:%SZ')


def shop(first_day):
    """Every order placed since the day before first_day, any status."""
    since = (datetime.date.fromisoformat(first_day) - datetime.timedelta(1)).isoformat() + 'T00:00:00'
    ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131 Safari/537.36'
    out, page = [], 1
    while True:
        url = f'https://swedishfikalb.com/wp-json/wc/v3/orders?per_page=100&status=any&orderby=id&order=asc&after={since}&page={page}'
        for k in range(5):     # the host's robot check answers with a page now and then
            r = subprocess.run(['curl', '-s', '-m', '60', '-A', ua, '-u', os.environ['WP_USER'] + ':' + os.environ['WP_APP_PASSWORD'], url],
                               capture_output=True, text=True).stdout
            try:
                got = json.loads(r)
                if isinstance(got, list):
                    break
            except ValueError:
                pass
            time.sleep(4)
        else:
            sys.exit('The shop did not answer with orders. Nothing was changed; try again later.')
        out += got
        if len(got) < 100:
            return out
        page += 1


def pairs(values):
    out = {}
    for v in values or []:
        k, _, t = v.partition('=')
        if not k.strip('# ').isdigit() or not t.strip():
            sys.exit(f'"{v}" is not order number = text')
        out[k.strip('# ')] = t.strip()
    return out


def bill(o, ix):
    """What is printed for this order, with the corrections kept in the index."""
    d, no = M.invoice_data(o), str(o['number'])
    if no in ix['names']:
        d['name'] = ix['names'][no]
    if no in ix['noEmail']:
        d['email'] = ''
    if not re.search(r'[^\W\d_]{2}', d['name']):
        d['problems'].append('no name on the order')
    keep = [d[k] for k in ('name', 'street', 'city', 'phone', 'email', 'rows', 'tot', 'total', 'grams')]
    d['mark'] = hashlib.sha1(json.dumps(keep, ensure_ascii=False, sort_keys=True).encode()).hexdigest()[:8]
    return d


def layout(folder):
    """check_invoices.js over a folder: {INV-0001: first problem}"""
    r = subprocess.run(['node', os.path.join(HERE, 'check_invoices.js'), folder], capture_output=True, text=True)
    if 'invoice(s) checked' not in r.stdout:
        sys.exit('The layout check did not run: ' + (r.stderr or r.stdout)[-400:])
    bad = {}
    for f, why in re.findall(r'^FAIL (INV-\d+)\.html: (.*)$', r.stdout, re.M):
        bad.setdefault(f, why)
    return bad


def fresh(path):
    shutil.rmtree(path, ignore_errors=True); os.makedirs(path); return path


def html(folder, n, d):
    d['inv'] = inv(n)
    with open(os.path.join(folder, d['inv'] + '.html'), 'w', encoding='utf-8') as f:
        f.write(M.render(d))


def pdf(reader, idx, boxes, title):
    """These pages as one PDF, each invoice with its box for the date."""
    w = PdfWriter()
    for i in idx:
        w.add_page(reader.pages[i])
    add_boxes(w, boxes); w.add_metadata({'/Title': title, '/Author': M.COMPANY['name']})
    w.compress_identical_objects()     # each PDF keeps only what its own pages use
    import io
    b = io.BytesIO(); w.write(b); return b.getvalue()


def main():
    a = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    a.add_argument('--office'); a.add_argument('--work', required=True); a.add_argument('--orders')
    for k in ('--name', '--hold', '--free', '--no-email', '--own'):
        a.add_argument(k, action='append')
    a.add_argument('--redo', action='store_true'); a.add_argument('--from', dest='start'); a.add_argument('--first', type=int); a.add_argument('--renumber', type=int)
    a = a.parse_args()
    work = os.path.abspath(a.work); os.makedirs(work, exist_ok=True)
    if subprocess.run(['git', '-C', work, 'rev-parse', '--is-inside-work-tree'], capture_output=True).returncode == 0:
        sys.exit('The work folder lies inside a git repository, and invoices hold customer data. Choose a folder outside it.')

    # 1. what the office has
    saved = {}
    for line in open(a.office, encoding='utf-8') if a.office else []:
        if line.strip().startswith('{'):
            x = json.loads(line)
            if 'id' in x and 'data' in x:
                saved[x['id'].split('/')[-1]] = x
    same = lambda d: json.dumps({k: v for k, v in (d or {}).items() if k != 'at'}, sort_keys=True)
    before = {k: same(v['data']) for k, v in saved.items()}      # as it is in the office now, to see what has to be written
    if 'index' in saved:
        if a.start or a.first:
            sys.exit('--from and --first are for the very first run: the office has invoices already.')
        ix = saved['index']['data']
    elif a.start and a.first and not saved:
        ix = {'from': a.start, 'next': a.first}
    else:
        sys.exit('There is no index in that file, so the next number is not known. Save the collection "invoices" again (db_list, as_file).')
    for k, v in (('names', {}), ('hold', {}), ('noEmail', []), ('own', []), ('auto', {})):
        ix.setdefault(k, v)
    ix['names'].update(pairs(a.name)); ix['hold'].update(pairs(a.hold))
    for no in [x.strip('# ') for x in a.free or []] + list(pairs(a.name)):
        ix['hold'].pop(no, None)
    ix['noEmail'] = sorted(set(ix['noEmail']) | {x.strip('# ') for x in a.no_email or []}); ix['own'] = sorted(set(ix['own']) | {x.lower() for x in a.own or []})
    months = {k: v['data'] for k, v in saved.items() if re.fullmatch(r'\d{4}-\d\d', k)}
    rows = {r['o']: r for m in months.values() for r in m['rows']}
    nums = sorted(r['n'] for r in rows.values())
    if nums and (nums != list(range(nums[0], nums[-1] + 1)) or nums[-1] + 1 != ix['next'] or len(set(nums)) != ix.get('count')):
        sys.exit(f'The numbers in the office do not add up ({len(nums)} invoices, {nums[0]} to {nums[-1]}, next {ix["next"]}, count {ix.get("count")}). Nothing was changed: show this to the owner.')
    if a.renumber:
        if a.renumber < 1 or not nums:
            sys.exit('There is nothing to number again, or the number is not a sound one.')
        for i, r in enumerate(sorted(rows.values(), key=lambda r: r['n'])):
            r['n'] = a.renumber + i
        ix['next'] = a.renumber + len(nums); a.redo = True

    # 2. what the shop has
    orders = json.load(open(a.orders)) if a.orders else shop(ix['from'])
    placed = lambda o: M.local(o['date_created_gmt']).strftime('%Y-%m-%d')
    test = lambda o: bool(re.search(r'@example\.(com|org|net)$', (o['billing'].get('email') or '').lower()))
    orders = sorted([o for o in orders if placed(o) >= ix['from'] and not test(o)], key=lambda o: (o['date_created_gmt'], o['id']))
    by = {str(o['number']): o for o in orders}
    people = lambda o: [set(re.findall(r'\w+', f"{o[k].get('first_name') or ''} {o[k].get('last_name') or ''}".lower())) for k in ('billing', 'shipping')]
    own = lambda o: any(set(n.split()) <= p for n in ix['own'] for p in people(o))
    done = [o for o in orders if o['status'] == 'completed']
    bills, ix['auto'], fresh_ones, mine = {}, {}, [], []
    for o in done:
        no = str(o['number'])
        if no in rows:
            bills[no] = bill(o, ix); continue
        if own(o):
            mine.append(no); continue
        if no in ix['hold']:
            continue
        d = bills[no] = bill(o, ix)
        if d['problems']:
            ix['auto'][no] = '; '.join(d['problems'])[:200]
        else:
            fresh_ones.append(no)
    if fresh_ones:      # a layout fault keeps an order back before it gets a number
        t = fresh(os.path.join(work, 'new'))
        for i, no in enumerate(fresh_ones):
            html(t, 9000 + i, bills[no])
        for f, why in layout(t).items():
            no = fresh_ones[int(f[4:]) - 9000]; ix['auto'][no] = 'does not fit the page: ' + why[:160]
        fresh_ones = [no for no in fresh_ones if no not in ix['auto']]

    # 3. numbers, changes, what to look at
    build, new, changed, check = set(), [], [], []
    for no in fresh_ones:
        o, d, n = by[no], bills[no], ix['next']; ix['next'] += 1; m = placed(o)[:7]
        r = rows[no] = {'n': n, 'o': no, 'c': d['name'], 't': d['total'], 'd': placed(o), 'h': d['mark']}
        months.setdefault(m, {'rows': []})['rows'].append(r); build.add(m); new.append(r)
    for no, r in rows.items():
        o = by.get(no); m = r['d'][:7]
        if not o or o['status'] != 'completed':
            check.append({'n': r['n'], 'o': no, 'why': f'the order is no longer marked Fulfilled (now: {o["status"]})' if o else 'the order is no longer in the shop'}); continue
        d = bills[no]
        if d['problems']:
            check.append({'n': r['n'], 'o': no, 'why': '; '.join(d['problems'])[:200]})
        if d['mark'] != r['h']:
            changed.append((r, usd(r['t']) + ' is now ' + usd(d['total']) if d['total'] != r['t'] else 'the name, address or lines'))
            r.update(c=d['name'], t=d['total'], h=d['mark']); build.add(m)
            if r.get('f'):
                trash.append(r.pop('f'))
    if a.redo:
        for m, x in months.items():
            build.add(m)
            for r in x['rows']:
                if r.get('f'):
                    trash.append(r.pop('f'))

    # 4. the PDFs
    stamp = datetime.datetime.now(datetime.timezone.utc).strftime('%y%m%d%H%M%S'); docs = fresh(os.path.join(work, 'docs')); files, last = [], []
    def put(where, path, data, version=None):
        p = os.path.join(docs, path.replace('/', '_') + '.json')
        with open(p, 'w', encoding='utf-8') as f:
            json.dump(data, f, ensure_ascii=False, separators=(',', ':'))
        where.append({'op': 'set', 'path': path, 'file_path': p, **({'ifVersion': version} if version else {})})
    for m in sorted(build):
        x = months[m]; x['rows'].sort(key=lambda r: r['n']); t = fresh(os.path.join(work, m)); lost = []
        for r in x['rows']:
            o = by.get(r['o'])
            if o:
                html(t, r['n'], bills.get(r['o']) or bill(o, ix))
            else:
                lost.append(r['n'])
        bad = layout(t)
        if bad:
            sys.exit('A changed invoice does not fit the page any more: ' + str(bad) + '. Nothing was changed.')
        book = os.path.join(work, m + '.pdf')
        subprocess.run(['node', os.path.join(HERE, 'book.js'), t, book], check=True, stdout=subprocess.DEVNULL)
        info = json.load(open(book[:-4] + '.json')); rd = PdfReader(book)
        if len(rd.pages) != len(info['pages']) or len(info['boxes']) != len(x['rows']) - len(lost):
            sys.exit(f'{m}: {len(rd.pages)} pages printed, {len(info["pages"])} expected. Nothing was changed.')
        for i, p in enumerate(info['pages']):     # every page carries the invoice it should
            if p['inv'] not in rd.pages[i].extract_text():
                sys.exit(f'{m}: page {i + 1} is not {p["inv"]}. Nothing was changed.')
        box = {b['inv']: b for b in info['boxes']}
        for r in x['rows']:
            if r.get('f') or r['n'] in lost:
                continue
            idx = [i for i, p in enumerate(info['pages']) if p['inv'] == inv(r['n'])]
            data = pdf(rd, idx, [{**box[inv(r['n'])], 'index': 0, 'name': 'invoice_date'}], 'Invoice ' + inv(r['n']))
            r['f'] = f'inv-{r["n"]:04d}-{stamp}'; b64 = base64.b64encode(data).decode()
            if len(b64) > PART:
                sys.exit(f'{inv(r["n"])} is too large to save ({len(b64)} letters).')
            open(os.path.join(work, inv(r['n']) + '.pdf'), 'wb').write(data); put(files, 'files/' + r['f'], {'name': inv(r['n']) + '.pdf', 'data': b64})
        data = pdf(rd, range(len(rd.pages)), [{**b, 'name': 'invoice_date_' + b['inv'][4:]} for b in info['boxes']], 'Invoices ' + nice_month(m))
        open(book, 'wb').write(data); b64 = base64.b64encode(data).decode(); cuts = [b64[i:i + PART] for i in range(0, len(b64), PART)]
        trash.extend((x.get('file') or {}).get('parts', []))
        x['file'] = {'name': f'Invoices {nice_month(m)}.pdf', 'pages': len(rd.pages), 'size': len(data), 'parts': [f'invoices-{m}-{stamp}-{i + 1}' for i in range(len(cuts))]}
        for i, c in enumerate(cuts):
            put(files, 'files/' + x['file']['parts'][i], {'name': x['file']['name'], 'part': i + 1, 'of': len(cuts), 'data': c})

    # 5. the month documents and the index
    total = lambda l: round(sum(r['t'] for r in l), 2)
    for m, x in sorted(months.items()):
        r = x['rows']
        x.update(who='invoices', month=m, count=len(r), total=total(r), first=r[0]['n'], last=r[-1]['n'],
                 open=sum(1 for o in orders if placed(o)[:7] == m and o['status'] in ('processing', 'on-hold')))
        if same(x) != before.get(m):
            x['at'] = now() if m in build else x.get('at') or now(); put(last, 'invoices/' + m, x, saved.get(m, {}).get('version'))
    wait = [{'o': k, 'why': v} for k, v in {**ix['hold'], **ix['auto']}.items() if k in by and by[k]['status'] == 'completed' and k not in rows]
    ix.update(who='invoices', count=len(rows), total=total(rows.values()), months=sorted(months), wait=wait, check=check)
    if same(ix) != before.get('index'):
        ix['at'] = now(); put(last, 'invoices/index', ix, saved.get('index', {}).get('version'))
    got = sorted(r['n'] for r in rows.values())
    assert not got or got == list(range(got[0], ix['next'])), 'numbers have a gap'

    calls, cur, size = [], [], 0
    for f in files + ([None] if files else []) + last:
        if f is None:      # the PDFs first, then what points to them, together
            calls.append(cur) if cur else None; cur, size = [], 0; continue
        s = os.path.getsize(f['file_path'])
        if cur and (size + s > CALL or len(cur) >= 45):
            calls.append(cur); cur, size = [], 0
        cur.append(f); size += s
    calls.append(cur) if cur else None
    calls = [{'tool': 'db_write_files', 'files': c} for c in calls]
    trash_ops = [{'op': 'delete', 'path': 'files/' + i, 'ifVersion': 1} for i in trash]
    calls += [{'tool': 'db_write', 'ops': trash_ops[i:i + 45]} for i in range(0, len(trash_ops), 45)]
    json.dump(calls, open(os.path.join(work, 'calls.json'), 'w'), indent=1)

    # 6. in words
    say = lambda r: f'{inv(r["n"])} (#{r["o"]}, {usd(r["t"])})'
    print(f'Orders placed since {ix["from"]}: {len(orders)}, of them {len(done)} marked Fulfilled.')
    print('New: ' + (', '.join(map(say, new)) if new else 'none'))
    if a.renumber:
        print(f'Numbered again from {inv(a.renumber)} on, in the same order. The old PDFs are deleted at the end of the calls.')
    for r, why in changed:
        print(f'Changed: {say(r)}: {why}. Printed again under the same number.')
    for w in wait:
        print(f'Waiting: order #{w["o"]}: {w["why"]}')
    for c in check:
        print(f'To check: {inv(c["n"])} (#{c["o"]}): {c["why"]}')
    if mine:
        print('No invoice, an owner\'s own order: ' + ', '.join('#' + n for n in mine))
    for m, x in sorted(months.items()):
        print(f'{nice_month(m)}: {x["count"]} invoices, {inv(x["first"])} to {inv(x["last"])}, {usd(x["total"])}; {x["open"]} orders of that month not fulfilled yet')
    print(f'All: {len(rows)} invoices, {usd(ix["total"])}. Next number: {inv(ix["next"])}.')
    print(f'To save: {len(calls)} call(s) in {os.path.join(work, "calls.json")}' if calls else 'Nothing to save.')


trash = []      # documents in files/ that nothing points to any more
if __name__ == '__main__':
    main()
