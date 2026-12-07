# Excel per RetailTune con le foto delle strutture e gli indirizzi per esteso; 7/12/2026.
# Uso: python3 scripts/retailtune/foglio-foto-indirizzi.py <strutture-it.json> <foto-kos.tsv> <foto-aa.tsv> <uscita.xlsx> [sito.json ...]
# (sito.json: JSON-LD delle schede da schede-dal-sito.py; l'indirizzo per esteso è quello della scheda, altrimenti
# l'espansione delle abbreviazioni). Mai foto di persone (es. l'équipe della Clinica Dentale): solo la struttura.
# Foto: anniazzurri.it = immagine dell'intestazione (og:image, assets/img/rsa/<alias>.jpg); kosgroup.com = prima foto
# della galleria; schede KOS senza galleria: nessuna foto (l'intestazione è la foto del comune, 900x400).
import csv, json, os, re, sys
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.utils import get_column_letter
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from importlib import import_module
via_estesa = import_module('rt-in-tv').via_estesa

api, tk, ta, out = sys.argv[1:5]
via_sito = {}
for fj in sys.argv[5:]:
    d = json.load(open(fj, encoding='utf-8'))
    for n in d if isinstance(d, list) else [d]:
        a = (n.get('address') or {}).get('streetAddress')
        if a: via_sito[n['_pagina'].rstrip('/')] = a
st = [x['store'] for x in json.load(open(api, encoding='utf-8'))]
foto = {}
for f, base in ((tk, 'https://kosgroup.com/'), (ta, 'https://anniazzurri.it/')):
    for r in csv.DictReader(open(f, encoding='utf-8'), delimiter='\t'):
        foto[base + r['uri'].strip('/')] = r

F = 'Arial'; H = PatternFill('solid', fgColor='1F5C6E'); HF = Font(name=F, bold=True, color='FFFFFF', size=10); NF = Font(name=F, size=10)
BD = Border(bottom=Side(style='thin', color='D0D7DB')); GIALLO = PatternFill('solid', fgColor='FFF4CC')
wb = Workbook()

def foglio(ws, intest, righe, larg, evidenzia=None):
    ws.append(intest)
    for c in ws[1]: c.font = HF; c.fill = H; c.alignment = Alignment(wrap_text=True, vertical='center')
    for rr in righe: ws.append(rr)
    for row in ws.iter_rows(min_row=2):
        for c in row: c.font = NF; c.alignment = Alignment(wrap_text=True, vertical='top'); c.border = BD
        if evidenzia and evidenzia(row):
            for c in row: c.fill = GIALLO
    for i, w in enumerate(larg, 1): ws.column_dimensions[get_column_letter(i)].width = w
    ws.freeze_panes = 'A2'; ws.auto_filter.ref = ws.dimensions

righe_foto, righe_ind = [], []
for s in sorted(st, key=lambda s: s['name']):
    cod, nome, link = s['id'], s['name'].strip(), (s.get('link') or '').rstrip('/')
    if cod == 'Villalba':
        continue
    r = foto.get(link)
    url = dim = ''; nota = ''
    if r is None:
        nota = 'pagina generale, senza foto propria' if link else 'senza link'
    elif 'anniazzurri.it' in link:
        url, dim = r['og'], r['og_dim']
    elif r.get('gallery'):
        url, dim = r['gallery'], r['gallery_dim']
    else:
        nota = 'nessuna foto della struttura sul sito: immagine predefinita'
    if url and 'x' in dim:
        w, h = map(int, dim.split('x'))
        if w < 1000:
            nota = f'foto piccola ({w} px di larghezza): se possibile ve ne mandiamo una più grande'
        if w / h > 2.5:
            nota = (nota + '; ' if nota else '') + 'foto molto larga: su smartphone il ritaglio taglia i lati'
        elif False:
            nota = 'foto molto larga: su smartphone il ritaglio taglia i lati'
    righe_foto.append([cod, nome, link, url, dim.replace('x', ' × ') if url else '', nota])
    a1 = (s.get('address_1') or '').strip()
    est = via_sito.get(link) or via_estesa(a1)
    if est != a1 and re.sub(r'\s+', ' ', est) != re.sub(r'\s+', ' ', a1).replace(' ,', ','):
        righe_ind.append([cod, nome, a1, est])

ws = wb.active; ws.title = 'Leggimi'
n_foto = sum(1 for r in righe_foto if r[3])
testo = [('Gruppo KOS · Store locator: foto delle strutture e indirizzi per esteso', True),
         ('Dati RetailTune letti dalla Stores API il 4/12/2026; foto dalle schede pubblicate su kosgroup.com e anniazzurri.it il 7/12/2026.', False),
         ('', False),
         ('Fogli', True),
         (f'Foto: per ogni struttura l\'indirizzo di una foto della sua scheda sul sito ({n_foto} strutture), da caricare come prima foto aggiuntiva. Anni Azzurri: immagine di intestazione della scheda; KOS: prima foto della galleria. Le foto sono orizzontali e adatte al riquadro del widget (larghezza 100%, altezza fino a 270 px, ritaglio al centro). Le righe evidenziate hanno una nota; senza foto resta l\'immagine predefinita, che chiediamo sia neutra (marchio o illustrazione) e non la foto di un edificio.', False),
         (f'Indirizzi: le {len(righe_ind)} strutture con l\'indirizzo abbreviato («V.», «V.le», «P.za»...), con la forma per esteso usata sui siti.', False),
         ('', False),
         ('Danilo Bernabeo · 7/12/2026', False)]
for i, (t, b) in enumerate(testo, 1):
    c = ws.cell(row=i, column=1, value=t); c.font = Font(name=F, size=12 if i == 1 else 10, bold=b, color='1F5C6E' if i == 1 else '000000'); c.alignment = Alignment(wrap_text=True, vertical='top')
ws.column_dimensions['A'].width = 110
foglio(wb.create_sheet('Foto'), ['Codice', 'Nome (RetailTune)', 'Scheda sul sito', 'Foto', 'Dimensioni (px)', 'Note'],
       righe_foto, [11, 40, 52, 70, 14, 46], evidenzia=lambda row: bool(row[5].value))
foglio(wb.create_sheet('Indirizzi'), ['Codice', 'Nome (RetailTune)', 'Indirizzo attuale (address_1)', 'Indirizzo per esteso'],
       righe_ind, [11, 44, 40, 44])
wb.save(out)
print('foto', n_foto, 'senza', len(righe_foto) - n_foto, 'indirizzi', len(righe_ind), '→', out)
