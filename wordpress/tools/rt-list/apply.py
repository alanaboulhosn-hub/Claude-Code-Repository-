# applies plan.json to the live orders: python3 apply.py plan.json "2026-12-30 00:27:51"   (time of RT's export, Beirut)
# makes a temporary snippet, sends the items, deletes the snippet, then reads every order again. --show prints the snippet only
import json,sys,time,os,datetime; sys.path.insert(0,os.path.dirname(os.path.abspath(__file__)))
when=datetime.datetime.strptime(sys.argv[2],'%Y-%m-%d %H:%M:%S'); day=f'{when.day} {when:%b}'
code=open(os.path.join(os.path.dirname(os.path.abspath(__file__)),'import.php.txt')).read().replace('@WHEN@',sys.argv[2]).replace('@DAY@',day)
if '--show' in sys.argv: print(code); raise SystemExit
from call import call
items=[p for p in json.load(open(sys.argv[1])) if 'skip' not in p]
s,d=call('POST','/code-snippets/v1/snippets',{'name':f'TEMP RT import {day} (delete)','code':code,'scope':'global','active':True,'priority':10}); print('create',s,d['id'],d['active'])
try:
    s,r=call('POST','/fika/v1/rt-import-tmp',{'items':items}); print(s); [print(x) for x in r] if s==200 else print(r)
finally: print('delete',call('DELETE',f"/code-snippets/v1/snippets/{d['id']}")[0]); print('route after',call('POST','/fika/v1/rt-import-tmp',{'items':[]})[0])
m=lambda o,k:next((x['value'] for x in o['meta_data'] if x['key']==k),None)
for p in items:
    s,o=call('GET',f"/wc/v3/orders/{p['id']}?n={time.time()}"); print(p['n'],o['status'],m(o,'_fika_rtd_status'),'MATCH' if (o['status'],m(o,'_fika_rtd_status'),m(o,'_fika_rtd_tracking'))==(p['status_to'],p['slug'],p['tracking']) else 'WRONG')
