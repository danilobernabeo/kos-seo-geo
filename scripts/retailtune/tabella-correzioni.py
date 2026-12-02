# Excel delle correzioni per RetailTune da risultato.json (confronto-sito.py) e clinica.json; 2/12/2026.
import json
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.utils import get_column_letter
r=json.load(open('risultato.json')); cl=json.load(open('site/clinica.json'))
F='Arial'; H=PatternFill('solid',fgColor='1F5C6E'); HF=Font(name=F,bold=True,color='FFFFFF',size=10); NF=Font(name=F,size=10); BF=Font(name=F,size=10,bold=True)
thin=Side(style='thin',color='D0D7DB'); BD=Border(bottom=thin)
GIALLO=PatternFill('solid',fgColor='FFF4CC')
wb=Workbook()
def foglio(ws,intest,righe,larg):
    ws.append(intest)
    for c in ws[1]: c.font=HF; c.fill=H; c.alignment=Alignment(wrap_text=True,vertical='center')
    for rr in righe: ws.append(rr)
    for row in ws.iter_rows(min_row=2):
        for c in row: c.font=NF; c.alignment=Alignment(wrap_text=True,vertical='top'); c.border=BD
    for i,w in enumerate(larg,1): ws.column_dimensions[get_column_letter(i)].width=w
    ws.freeze_panes='A2'; ws.auto_filter.ref=ws.dimensions
# Leggimi
ws=wb.active; ws.title='Leggimi'
testo=[('Gruppo KOS · Store locator: correzioni ai dati delle strutture',True),
('Confronto tra i dati RetailTune letti dall\'API il 2/12/2026 (list.json.php, 128 strutture) e le schede delle strutture su kosgroup.com e anniazzurri.it (dato strutturato delle pagine pubblicate, stesso giorno).',False),
('Il valore corretto è quello delle schede del sito, che KOS mantiene. Le coordinate del sito coincidono con quelle dei profili Google (verificato sulle quattro differenze maggiori).',False),
('',False),
('Fogli',True),
('Collegamenti: per ogni codice RetailTune, il link alla pagina della struttura (campo link) e, per anniazzurri.it, il link «Richiedi informazioni» (campo info_request_link: modulo «Vuoi essere ricontattato?» della scheda; per centri diurni e hospice la pagina Contatti). Colonna Esito: OK, da aggiungere, doppione.',False),
('Correzioni dati: solo i campi diversi dal sito (nome, indirizzo, CAP, comune, telefono, email, coordinate oltre 150 m, orari).',False),
('Nuova struttura: Clinica Dentale Villa dei Pini (Civitanova Marche), da aggiungere con status open. La scheda sul sito è pubblicata ma non ancora nel menu: il link si può inserire subito.',False),
('',False),
('Righe evidenziate in giallo: dati da confermare con KOS prima di applicarli.',False),
('Danilo Bernabeo · 2/12/2026',False)]
for i,(t,b) in enumerate(testo,1):
    c=ws.cell(row=i,column=1,value=t); c.font=Font(name=F,size=12 if i==1 else 10,bold=b,color='1F5C6E' if i==1 else '000000'); c.alignment=Alignment(wrap_text=True,vertical='top')
ws.column_dimensions['A'].width=110
# Collegamenti
EXTRA={'KOS123':'hospice-beati-coniugi-martin','KOS124':'hospice-san-giorgio-a-colonica','KOS125':'centro-diurno-anni-azzurri-la-limonaia','KOS126':'centro-diurno-anni-azzurri-la-maremma','KOS127':'centro-diurno-integrato-anni-azzurri-san-rocco','KOS128':'centro-diurno-alzheimer-san-giuseppe','KOS129':'centro-diurno-integrato-anni-azzurri-biancospino','KOS130':'appartamenti-anziani-bergamo'}
for c in r['coll']:
    if c['codice'] in EXTRA:
        c['link']='https://anniazzurri.it/'+EXTRA[c['codice']]; c['esito']='da aggiungere'
        c['info']=c['link']+'#contatti' if c['codice']=='KOS130' else 'https://anniazzurri.it/contatti'
        c['nota']='Pagina del servizio (centro diurno, hospice o alloggi): «Vuoi essere ricontattato?» porta a /contatti.' if c['codice']!='KOS130' else 'Pagina di Anni Azzurri Senior Living, con il modulo nella pagina.'
rows=[]; gialli=[]
for c in r['coll']:
    esito=c['esito']; nota=''; link=c['link'] or ''; info=c['info'] or ''
    if c['codice']=='Villalba': esito='doppione'; nota='Stessa struttura di VPI00_VPM (Poliambulatorio Villalba): da eliminare.'; link=''; info=''
    elif esito=='senza scheda sui siti': esito='in attesa di KOS'; nota='Nessuna scheda sui siti: KOS indica se la struttura va mostrata e verso quale pagina.'
    elif c['codice']=='VMA00_OAR': nota='Una struttura con due schede sul sito (riabilitazione e psichiatria): resta la pagina generale di Villa Margherita.'
    elif c.get('nota'): nota=c['nota']
    elif esito=='da aggiungere': nota='Scheda esistente sul sito, link mancante.'
    rows.append([c['codice'],c['nome'],c['link_rt'],link,esito,info,nota])
    if esito=='in attesa di KOS': gialli.append(len(rows)+1)
ws=wb.create_sheet('Collegamenti'); foglio(ws,['Codice','Nome (RetailTune)','link attuale','link corretto','Esito','info_request_link','Note'],rows,[13,38,48,48,16,52,48])
for i in gialli:
    for c in ws[i]: c.fill=GIALLO
# Correzioni
rows=[]; gialli=[]
NOTE={('Punto Prelievi Salus Villalba','Telefono'):'Da confermare con KOS: il numero di RetailTune è quello del Poliambulatorio Villalba.',
      ('Residenza Anni Azzurri Villa Pineta','Telefono'):'Numero indicato sul sito (lo 0536 1803620 è quello del vecchio profilo).',
      ('Poliambulatorio Valdaso','Orari'):'Orario del sito e del pieghevole della struttura.'}
for x in sorted(r['righe'],key=lambda x:(x['nome'],x['campo'])):
    if x['codice']=='Villalba': continue
    nota=x['nota'] or NOTE.get((x['nome'],x['campo']),'')
    if x['campo']=='Email' and not x['rt']: nota='Email assente in RetailTune.'
    if x['campo']=='Email' and ',' in (x['rt'] or ''): nota='Sul sito un solo indirizzo.'
    if x['campo']=='Coordinate' and not nota.startswith('distanza'): pass
    rows.append([x['codice'],x['nome'],x['campo'],x['rt'] or '(vuoto)',x['sito'],nota])
    if (x['nome'],x['campo'])==('Punto Prelievi Salus Villalba','Telefono'): gialli.append(len(rows)+1)
ws=wb.create_sheet('Correzioni dati'); foglio(ws,['Codice','Nome','Campo','Valore RetailTune','Valore corretto (sito)','Note'],rows,[13,40,12,46,46,50])
for i in gialli:
    for c in ws[i]: c.fill=GIALLO
# Nuova struttura
a=cl['address']; g=cl['geo']
nuova=[['Nome',cl['name']],['Tipologia','Ambulatori e medicina specialistica (odontoiatria)'],['Indirizzo',a['streetAddress']],['CAP',a['postalCode']],['Comune',a['addressLocality']],['Provincia',a['addressRegion']],
['Telefono','345 6026346'],['Coordinate',f"{g['latitude']}, {g['longitude']}"],['Orari','lun-ven 08:30-19:00; sab 08:30-13:00; dom chiuso'],
['Servizi','Odontoiatria; chirurgia maxillofacciale; TC Cone Beam; prevenzione e igiene orale; odontoiatria conservativa ed endodonzia; parodontologia; chirurgia orale; implantologia; protesi fissa e mobile; ortodonzia fissa, mobile e invisibile; odontoiatria estetica; odontoiatria pediatrica (dalla scheda del sito)'],
['link','https://kosgroup.com/it/centri/clinica-dentale-villa-dei-pini'],['Status','open'],
['Note','Dentro la Casa di Cura Villa dei Pini (Viale dei Pini 31). Il profilo Google risulta «chiuso definitivamente» e senza codice negozio: lo riapre chi lo gestisce, poi si inserisce il codice assegnato da voi.']]
ws=wb.create_sheet('Nuova struttura'); foglio(ws,['Campo','Valore'],nuova,[18,100])
wb.save('out/kos-store-locator-correzioni-20261202.xlsx')
print('ok', len(r['coll']), len(rows))
