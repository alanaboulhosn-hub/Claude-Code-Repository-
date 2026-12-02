#!/usr/bin/env python3
"""Adds a box to type the invoice date into, on page 1 of every invoice PDF that make_invoice.py --fillable made.
Usage: python3 add_fields.py <folder>   (after node render_pdf.js <folder>; reads <folder>/fields.json)
The box has no border or line: what is typed shows in Inter Medium 9 pt in the invoice's ink colour, like the other
values. It works in Adobe Acrobat Reader, Mac Preview and Chrome (type, then save); Acrobat uses the embedded Inter,
some other viewers may show their own font."""
import io, json, os, sys
from fontTools.ttLib import TTFont
from pypdf import PdfReader, PdfWriter
from pypdf.generic import (ArrayObject, BooleanObject, DictionaryObject, FloatObject, NameObject, NumberObject,
                           TextStringObject)
PX = 72 / 96                     # CSS pixels to PDF points
HERE = os.path.dirname(os.path.abspath(__file__))
_tt = TTFont(os.path.join(HERE, 'fonts', 'inter-latin-500-normal.woff2')); _tt.flavor = None
_buf = io.BytesIO(); _tt.save(_buf); TTF = _buf.getvalue()
_upm = _tt['head'].unitsPerEm; _cmap = _tt.getBestCmap(); _hmtx = _tt['hmtx']
WIDTHS = [int(_hmtx[_cmap[c]][0] * 1000 / _upm) if c in _cmap else 0 for c in range(32, 256)]
from pypdf.generic import StreamObject
def inter_font(w):
    ff = StreamObject(); ff._data = TTF; ff[NameObject('/Length1')] = NumberObject(len(TTF))
    desc = DictionaryObject({NameObject('/Type'): NameObject('/FontDescriptor'), NameObject('/FontName'): NameObject('/Inter-Medium'),
        NameObject('/Flags'): NumberObject(32), NameObject('/FontBBox'): ArrayObject([NumberObject(-400), NumberObject(-300), NumberObject(1300), NumberObject(1000)]),
        NameObject('/ItalicAngle'): NumberObject(0), NameObject('/Ascent'): NumberObject(969), NameObject('/Descent'): NumberObject(-242),
        NameObject('/CapHeight'): NumberObject(727), NameObject('/StemV'): NumberObject(90), NameObject('/FontFile2'): w._add_object(ff)})
    return w._add_object(DictionaryObject({NameObject('/Type'): NameObject('/Font'), NameObject('/Subtype'): NameObject('/TrueType'),
        NameObject('/BaseFont'): NameObject('/Inter-Medium'), NameObject('/FirstChar'): NumberObject(32), NameObject('/LastChar'): NumberObject(255),
        NameObject('/Widths'): ArrayObject([NumberObject(x) for x in WIDTHS]), NameObject('/Encoding'): NameObject('/WinAnsiEncoding'),
        NameObject('/FontDescriptor'): w._add_object(desc)}))
d = sys.argv[1]
boxes = json.load(open(os.path.join(d, 'fields.json')))
n = 0
for name, b in sorted(boxes.items()):
    path = os.path.join(d, name)
    w = PdfWriter(clone_from=PdfReader(path))
    page = w.pages[0]
    H = float(page.mediabox.height)
    x0, x1 = b['x'] * PX - 2, (b['x'] + b['w']) * PX   # viewers indent typed text about 2 pt: start 2 pt early so it lines up with INV-xxxx
    y1 = H - b['y'] * PX + 1.5                        # the box is the value's own line (same height as the other rows)
    y0 = H - (b['y'] + b['h']) * PX + 1.5
    dr = DictionaryObject({NameObject('/Font'): DictionaryObject({NameObject('/Inter'): inter_font(w)})})
    field = DictionaryObject({
        NameObject('/Type'): NameObject('/Annot'), NameObject('/Subtype'): NameObject('/Widget'),
        NameObject('/FT'): NameObject('/Tx'), NameObject('/T'): TextStringObject('invoice_date'),
        NameObject('/TU'): TextStringObject('Invoice date (DD/MM/YYYY)'),
        NameObject('/Rect'): ArrayObject([FloatObject(x0), FloatObject(y0), FloatObject(x1), FloatObject(y1)]),
        NameObject('/F'): NumberObject(4), NameObject('/Ff'): NumberObject(0), NameObject('/MaxLen'): NumberObject(10),
        NameObject('/DA'): TextStringObject('/Inter 9 Tf 0.086 0.129 0.243 rg'), NameObject('/Q'): NumberObject(0),
        NameObject('/MK'): DictionaryObject(), NameObject('/P'): page.indirect_reference,
    })
    ref = w._add_object(field)
    page[NameObject('/Annots')] = ArrayObject(list(page.get('/Annots', [])) + [ref])
    w._root_object[NameObject('/AcroForm')] = DictionaryObject({
        NameObject('/Fields'): ArrayObject([ref]), NameObject('/NeedAppearances'): BooleanObject(True),
        NameObject('/DA'): TextStringObject('/Inter 9 Tf 0 g'), NameObject('/DR'): dr})
    with open(path, 'wb') as f:
        w.write(f)
    n += 1
print('date box added to', n, 'PDF(s) in', d)
