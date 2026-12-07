import sys, json, datetime, openpyxl
wb = openpyxl.Workbook(); wb.active.title='Sheet1'
ch = json.load(open(sys.argv[1]))
for t, cells in ch.items():
    ws = wb[t] if t in wb.sheetnames else wb.create_sheet(t)
    for coord, (val, form) in cells.items():
        if form: ws[coord] = form
        elif isinstance(val, dict) and '$date' in val: ws[coord] = datetime.datetime.strptime(val['$date'], '%Y-%m-%dT%H:%M')
        else: ws[coord] = None if val == '' else val
d=datetime.datetime
o=wb['Money Out']
for i,row in enumerate([[d(2026,11,5),'Paid','Marketing & ads','Meta','ads',100],[d(2026,11,20),'Paid','Stock: candy','ERT','batch',1000],[d(2026,11,21),'Paid','Owner took out','','',200],[d(2026,12,1),'Paid','Packaging & labels','','bags',40]]):
    for j,v in enumerate(row): o.cell(5+i,1+j,v)
n=wb['Money In']
for i,row in enumerate([[d(2026,11,10),'Received','Wholesale','x','',300],[d(2026,11,11),'Received','Owner put in','','',500],[d(2026,12,20),'Expected','Event / market','','',50]]):
    for j,v in enumerate(row): n.cell(2+i,1+j,v)
wb.save(sys.argv[2])
