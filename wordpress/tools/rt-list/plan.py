# dry run: RT export -> what fika_rtd_apply would change. python3 -I plan.py export.xlsx orders.json plan.json
import sys, json, re, openpyxl, collections
ST = {'Pending':('Parcel created','processing'),'Pickup_Assign':('Pickup assigned','processing'),'Pickup_Failed':('Pickup failed','processing'),
'Collected_By_Driver':('Picked up by driver','processing'),'Collected_By_Pickup':('Collected by pickup','processing'),'Received_Warehouse':('At RT warehouse','processing'),
'Transfer_to_hub':('On the way to hub','processing'),'Received_by_hub':('At RT hub','processing'),'Delivery_Man_Assign':('Delivery man assigned','processing'),
'Delivery_Re_Schedule':('Delivery rescheduled','processing'),'Return_to_warehouse':('Return to warehouse','processing'),'Delivered':('Delivered','completed'),
'Delivered_failed':('Delivery failed','failed'),'Return_assign_to_merchant':('Return received by merchant','failed'),'Return_Assign_To_Driver':('Return assigned to driver','processing'),'Cancel':('Cancelled by RT','failed')}
flat = lambda t: re.sub('[^a-z]', '', str(t).lower())
def slug(t):
    if flat(t) in ('cancelled','canceled','parcelcancel','cancelparcel'): return 'Cancel'
    for s,(lab,_) in ST.items():
        if flat(s)==flat(t) or flat(lab)==flat(t): return s
    return str(t)
rows = list(openpyxl.load_workbook(sys.argv[1], read_only=True).active.iter_rows(values_only=True))[1:]
orders = json.load(open(sys.argv[2]))
meta = lambda o,k: next((m['value'] for m in o['meta_data'] if m['key']==k), '')
by_tr = {meta(o,'_fika_rtd_tracking'): o for o in orders if meta(o,'_fika_rtd_tracking')}
num = lambda o: meta(o,'_fika_order_number') or o['number']
HAND = {'1545','1757'}  # owner marked these by hand; leave alone (notes 30 Nov / 2 Dec)
plan=[]; unmatched=0; cash=[]
for r in rows:
    tr, st, c = r[2], r[6], r[7]
    o = by_tr.get(tr)
    if not o: unmatched+=1; continue
    s = slug(st); cur_rt = meta(o,'_fika_rtd_status'); n = str(num(o))
    to = ST.get(s,('', 'processing'))[1]
    if s == cur_rt: continue
    if n in HAND or o['status'] in ('cancelled','refunded'):
        plan.append({'id':o['id'],'n':n,'tracking':tr,'slug':s,'skip':'left alone ('+o['status']+', '+('owner set by hand' if n in HAND else 'cancelled here')+')','from_rt':cur_rt}); continue
    plan.append({'id':o['id'],'n':n,'tracking':tr,'slug':s,'from_rt':cur_rt,'status_from':o['status'],'status_to':to if to!=o['status'] else o['status']})
    if c is not None and abs(float(c)-float(o['total']))>0.009: cash.append((n,float(c),float(o['total'])))
json.dump(plan, open(sys.argv[3],'w'), indent=1)
print('rows',len(rows),'matched',len(rows)-unmatched,'not website',unmatched)
ch=[p for p in plan if 'skip' not in p and p['status_from']!=p['status_to']]; step=[p for p in plan if 'skip' not in p and p['status_from']==p['status_to']]
print('status changes',len(ch)); [print(' #'+p['n'],p['status_from'],'->',p['status_to'],'('+ST.get(p['slug'],(p['slug'],))[0]+')') for p in sorted(ch,key=lambda p:int(p['n']))]
print('RT step only',len(step)); [print(' #'+p['n'],p['status_from'],':',ST.get(p['from_rt'],(p['from_rt'],))[0] if p['from_rt'] else '-','->',ST.get(p['slug'],(p['slug'],))[0]) for p in sorted(step,key=lambda p:int(p['n']))]
print('left alone'); [print(' #'+p['n'],p['skip'],'RT:',p['slug']) for p in plan if 'skip' in p]
print('cash differs (RT vs order) on changed orders:',cash)
# open website orders with no parcel in the export
trs={r[2] for r in rows}
print('open orders not in the export:',sorted(str(num(o)) for o in orders if o['status'] in('processing','on-hold') and meta(o,'_fika_rtd_tracking') not in trs))
