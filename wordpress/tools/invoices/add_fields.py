#!/usr/bin/env python3
"""Adds a box to type the invoice date into, on page 1 of every invoice PDF that make_invoice.py --fillable made.
Usage: python3 add_fields.py <folder>   (after node render_pdf.js <folder>; reads <folder>/fields.json)
office.py uses add_boxes() for a PDF with many invoices, each with its own box.
The box has no border or line: what is typed shows in Inter Medium 9 pt in the invoice's ink colour, like the other
values. It works in Adobe Acrobat Reader, Mac Preview and Chrome (type, then save); Acrobat uses the embedded Inter,
some other viewers may show their own font."""
import io, json, os, sys, zlib
from fontTools.subset import Options, Subsetter
from fontTools.ttLib import TTFont
from pypdf import PdfReader, PdfWriter
from pypdf.generic import (ArrayObject, BooleanObject, DictionaryObject, FloatObject, NameObject, NumberObject,
                           StreamObject, TextStringObject)
PX = 72 / 96                     # CSS pixels to PDF points
HERE = os.path.dirname(os.path.abspath(__file__))
N, A, D = NameObject, ArrayObject, DictionaryObject
_font = None


def _inter():
    """Inter Medium with the plain keyboard characters only (a date needs no more), and their widths."""
    global _font
    if not _font:
        tt = TTFont(os.path.join(HERE, 'fonts', 'inter-latin-500-normal.woff2'))
        o = Options(); o.layout_features = []; o.hinting = False; o.notdef_outline = True
        s = Subsetter(o); s.populate(unicodes=range(32, 127)); s.subset(tt); tt.flavor = None
        b = io.BytesIO(); tt.save(b)
        upm, cmap, hmtx = tt['head'].unitsPerEm, tt.getBestCmap(), tt['hmtx']
        _font = b.getvalue(), [int(hmtx[cmap[c]][0] * 1000 / upm) if c in cmap else 0 for c in range(32, 127)]
    return _font


def inter_font(w):
    ttf, widths = _inter()
    ff = StreamObject(); ff._data = zlib.compress(ttf, 9)
    ff[N('/Length1')] = NumberObject(len(ttf)); ff[N('/Filter')] = N('/FlateDecode')
    desc = D({N('/Type'): N('/FontDescriptor'), N('/FontName'): N('/Inter-Medium'), N('/Flags'): NumberObject(32),
              N('/FontBBox'): A([NumberObject(-400), NumberObject(-300), NumberObject(1300), NumberObject(1000)]),
              N('/ItalicAngle'): NumberObject(0), N('/Ascent'): NumberObject(969), N('/Descent'): NumberObject(-242),
              N('/CapHeight'): NumberObject(727), N('/StemV'): NumberObject(90), N('/FontFile2'): w._add_object(ff)})
    return w._add_object(D({N('/Type'): N('/Font'), N('/Subtype'): N('/TrueType'), N('/BaseFont'): N('/Inter-Medium'),
                            N('/FirstChar'): NumberObject(32), N('/LastChar'): NumberObject(126),
                            N('/Widths'): A([NumberObject(x) for x in widths]), N('/Encoding'): N('/WinAnsiEncoding'),
                            N('/FontDescriptor'): w._add_object(desc)}))


def add_boxes(w, boxes):
    """boxes: [{index: page number from 0, x, y, w, h in CSS pixels, name}]; every name only once in one PDF."""
    fields = A()
    for b in boxes:
        page = w.pages[b['index']]
        H = float(page.mediabox.height)
        x0, x1 = b['x'] * PX - 2, (b['x'] + b['w']) * PX   # viewers indent typed text about 2 pt: start 2 pt early so it lines up with INV-xxxx
        y1 = H - b['y'] * PX + 1.5                        # the box is the value's own line (same height as the other rows)
        y0 = H - (b['y'] + b['h']) * PX + 1.5
        ref = w._add_object(D({
            N('/Type'): N('/Annot'), N('/Subtype'): N('/Widget'), N('/FT'): N('/Tx'), N('/T'): TextStringObject(b['name']),
            N('/TU'): TextStringObject('Invoice date (DD/MM/YYYY)'),
            N('/Rect'): A([FloatObject(x0), FloatObject(y0), FloatObject(x1), FloatObject(y1)]),
            N('/F'): NumberObject(4), N('/Ff'): NumberObject(0), N('/MaxLen'): NumberObject(10),
            N('/DA'): TextStringObject('/Inter 9 Tf 0.086 0.129 0.243 rg'), N('/Q'): NumberObject(0),
            N('/MK'): D(), N('/P'): page.indirect_reference}))
        page[N('/Annots')] = A(list(page.get('/Annots', [])) + [ref])
        fields.append(ref)
    w._root_object[N('/AcroForm')] = D({
        N('/Fields'): fields, N('/NeedAppearances'): BooleanObject(True), N('/DA'): TextStringObject('/Inter 9 Tf 0 g'),
        N('/DR'): D({N('/Font'): D({N('/Inter'): inter_font(w)})})})


if __name__ == '__main__':
    d = sys.argv[1]
    boxes = json.load(open(os.path.join(d, 'fields.json')))
    for name, b in sorted(boxes.items()):
        path = os.path.join(d, name)
        w = PdfWriter(clone_from=PdfReader(path))
        add_boxes(w, [{**b, 'index': 0, 'name': 'invoice_date'}])
        with open(path, 'wb') as f:
            w.write(f)
    print('date box added to', len(boxes), 'PDF(s) in', d)
