import json,os,sys,urllib.request,base64,time
A='https://swedishfikalb.com/wp-json'; UA='Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/130 Safari/537.36'
auth=base64.b64encode((os.environ['WP_USER']+':'+os.environ['WP_APP_PASSWORD']).encode()).decode()
def call(m,p,b=None):
    r=urllib.request.Request(A+p,method=m,data=json.dumps(b).encode() if b is not None else None,headers={'User-Agent':UA,'Authorization':'Basic '+auth,'Content-Type':'application/json','Cache-Control':'no-cache'})
    try:
        with urllib.request.urlopen(r,timeout=90) as x: return x.status,json.loads(x.read() or b'null')
    except urllib.error.HTTPError as e: return e.code,e.read().decode()[:600]
def temp(file,name,route,out):
    s,d=call('POST','/code-snippets/v1/snippets',{'name':name,'code':open(file).read(),'scope':'global','active':True})
    if s!=200: print('create',s,d); return
    i=d['id']; print('temp snippet',i,'active',d.get('active'),d.get('code_error'))
    try:
        s,r=call('GET',route+('&' if '?' in route else '?')+'n=%d'%time.time()); print('route',s); json.dump(r,open(out,'w'),indent=1)
        if s!=200: print(r)
    finally:
        print('delete',call('DELETE','/code-snippets/v1/snippets/%d'%i)[0]); print('route after',call('GET',route)[0])
if __name__=='__main__': temp(*sys.argv[1:5])
