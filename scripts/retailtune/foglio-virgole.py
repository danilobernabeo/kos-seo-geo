# Foglio per RetailTune: indirizzi con la virgola prima del civico, da uniformare al formato postale (8/12/2026).
# Uso: python3 scripts/retailtune/foglio-virgole.py <strutture-it.json> <uscita.xlsx>
# Valori attuali = quelli delle schede (strutture-rt-20261204.json, uguali a RetailTune dopo l'espansione delle
# abbreviazioni); esclusi gli indirizzi corretti da RetailTune il 7/12 (Villalba, Selemar, Campi Bisenzio).
import json, re, sys
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
api, out = sys.argv[1:3]
st = {(s['link'] or '').rstrip('/'): s for s in (x['store'] for x in json.load(open(api, encoding='utf-8')))}
righe = []
for f, base in (('kosgroup/dati/retailtune/strutture-rt-20261204.json', 'https://kosgroup.com/'),
                ('anniazzurri/dati/schede/strutture-rt-20261204.json', 'https://anniazzurri.it/')):
    for r in json.load(open(f, encoding='utf-8'))['risorse']:
        v = r['tv'].get('str.via', '')
        s = st.get(base + r['uri'].strip('/'))
        if not s or 'Jacopo Robusti' in v or re.match(r'^\d', v):
            continue
        nuovo, nota = v, ''
        if re.search(r'\bkm\b', v):
            continue   # «Strada Statale 16 Flaminia km 293, 326/A»: la virgola separa il km dal civico
        nuovo = re.sub(r',\s*(\d)', r' \1', v)
        nuovo = re.sub(r'\bf\.lli\b', 'Fratelli', nuovo, flags=re.I)
        nuovo = re.sub(r'(\d+)([a-zA-Z])$', lambda m: f'{m.group(1)}/{m.group(2).upper()}', nuovo)   # 53a -> 53/A
        if 'Gabrielangelo' in nuovo:
            nota = ''   # forma degli stradari e di Google Maps (cognome prima del nome): si lascia (verifica dell'8/12)
        if nuovo != v or nota:
            righe.append([s['id'], s['name'].strip(), v, nuovo, nota])
righe.sort(key=lambda r: r[1])
wb = Workbook(); ws = wb.active; ws.title = 'Indirizzi'
ws.append(['Codice', 'Nome (RetailTune)', 'Indirizzo attuale (address_1)', 'Indirizzo corretto', 'Note'])
F = 'Arial'
for c in ws[1]:
    c.font = Font(name=F, bold=True, color='FFFFFF', size=10); c.fill = PatternFill('solid', fgColor='1F5C6E')
for rr in righe: ws.append(rr)
for row in ws.iter_rows(min_row=2):
    for c in row: c.font = Font(name=F, size=10); c.border = Border(bottom=Side(style='thin', color='D0D7DB'))
for col, w in zip('ABCDE', (12, 46, 40, 40, 50)): ws.column_dimensions[col].width = w
ws.freeze_panes = 'A2'
n = wb.create_sheet('Leggimi', 0)
for i, t in enumerate(['Gruppo KOS · Store locator: indirizzi da uniformare',
                       f'{len(righe)} indirizzi con la virgola prima del numero civico: per uniformità con gli altri e con lo standard di Poste Italiane (civico dopo la via, senza punteggiatura) vanno scritti senza virgola, come nella colonna «Indirizzo corretto». Corrette anche l\'abbreviazione «f.lli» e la lettera del civico («53a» → «53/A», come per la Residenza Valdaso). La virgola resta solo in «Strada Statale 16 Flaminia km 293, 326/A» (Residenza Conero), dove separa il chilometro dal civico.',
                       'Danilo Bernabeo · 8/12/2026'], 1):
    c = n.cell(row=i, column=1, value=t); c.font = Font(name=F, size=12 if i == 1 else 10, bold=i == 1); c.alignment = Alignment(wrap_text=True)
n.column_dimensions['A'].width = 110
wb.save(out); print(len(righe), out)
for r in righe: print(r)
