import json,os,subprocess,base64,concurrent.futures as c,time
UA="Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131 Safari/537.36"
def g(p):
    for k in range(5):
        r=subprocess.run(['curl','-s','-A',UA,'-u',os.environ['WP_USER']+':'+os.environ['WP_APP_PASSWORD'],f'https://swedishfikalb.com/wp-json/wc/v3/orders?per_page=100&page={p}&status=any'],capture_output=True,text=True).stdout
        try:
            d=json.loads(r)
            if isinstance(d,list): return d
        except Exception: pass
        time.sleep(3)
    raise SystemExit(f'page {p} failed')
with c.ThreadPoolExecutor(3) as x: o=[a for l in x.map(g,range(1,11)) for a in l]
json.dump(o,open('orders.json','w')); print(len(o),len({a['id'] for a in o}))
