# Confronto tra list.json.php di RetailTune (strutture-it-AAAAMMGG.json) e il JSON-LD delle schede (sito.json da schede-dal-sito.py). Uso da una cartella di lavoro fuori dal repository; 2/12/2026.
import json,re,math,difflib,collections
rt=[x['store'] for x in json.load(open('strutture-it-20261202.json'))]
si=json.load(open('site/sito.json'))
byurl={n['_pagina'].rstrip('/'):n for n in si}
DAY={'Monday':'mon','Tuesday':'tue','Wednesday':'wed','Thursday':'thu','Friday':'fri','Saturday':'sat','Sunday':'sun'}
GIORNI=['mon','tue','wed','thu','fri','sat','sun']; GIT={'mon':'lun','tue':'mar','wed':'mer','thu':'gio','fri':'ven','sat':'sab','sun':'dom'}
def tel(t):
    t=re.sub(r'\D','',t or '')
    if t.startswith('0039'): t=t[4:]
    elif t.startswith('39') and t[2:3] in ('0','3') and len(t)>=9: t=t[2:]
    return t
ABBR=[(r'\bv\.\s*le\b','viale'),(r'\bv\.?le\b','viale'),(r'\bv\.\s*','via '),(r'\bp\.?zza\b','piazza'),(r'\bp\.?za\b','piazza'),(r'\bc\.?so\b','corso'),(r'\bl\.?go\b','largo'),(r'\bloc\.?\b','localita'),(r'\bfraz\.?\b','frazione'),(r'\bs\.?n\.?c\.?\b','snc'),(r'\bstr\.\s*','strada ')]
def via(s):
    s=(s or '').lower()
    s=s.replace('à','a').replace('è','e').replace('é','e').replace('ì','i').replace('ò','o').replace('ù','u')
    for a,b in ABBR: s=re.sub(a,b,s)
    return re.sub(r'[^a-z0-9]','',s)
def ore_sito(n):
    d={g:[] for g in GIORNI}
    for o in n.get('openingHoursSpecification') or []:
        days=o.get('dayOfWeek'); days=days if isinstance(days,list) else [days]
        for x in days:
            k=DAY.get(str(x).split('/')[-1])
            if k and o.get('opens') and o.get('closes'): d[k].append((o['opens'][:5],o['closes'][:5]))
    for g in d: d[g]=sorted(set(d[g]))
    return d
def ore_rt(s):
    h=s.get('hours') or {}; d={}
    for g in GIORNI:
        x=h.get(g) or {}
        if not x or x.get('close'): d[g]=[]; continue
        iv=[]
        if x.get('morningOpen') and x.get('morningClose'): iv.append((x['morningOpen'][:5],x['morningClose'][:5]))
        if x.get('eveningOpen') and x.get('eveningClose'): iv.append((x['eveningOpen'][:5],x['eveningClose'][:5]))
        d[g]=sorted(iv)
    return d
def fmt_ore(d):
    out=[];prev=None
    for g in GIORNI:
        v=', '.join(f'{a}-{b}' for a,b in d[g]) or 'chiuso'
        out.append(f'{GIT[g]} {v}')
    return '; '.join(out)
def dist(a,b,c,d): return math.hypot((a-c)*111.2,(b-d)*111.2*math.cos(math.radians(a)))
# abbinamento: prima per link, poi per coordinate
pag={}; doppi=collections.defaultdict(list)
for s in rt:
    u=(s.get('link') or '').rstrip('/')
    if u in byurl: pag[s['id']]=byurl[u]
liberi=[n for n in si if n['_pagina'].rstrip('/') not in {(s.get('link') or '').rstrip('/') for s in rt}]
for s in rt:
    if s['id'] in pag: continue
    best=None
    for n in liberi:
        g=n.get('geo') or {}
        try: d=dist(float(s['lat']),float(s['lon']),float(g['latitude']),float(g['longitude']))
        except: continue
        sim=difflib.SequenceMatcher(None,s['name'].lower(),n['name'].lower()).ratio()
        if sim>0.75 and (best is None or d<best[0]): best=(d,n)
    if best and best[0]<5: pag[s['id']]=best[1]; continue
    for n in liberi:                                   # schede senza coordinate: nome identico
        if n['name'].strip().lower()==s['name'].strip().lower(): pag[s['id']]=n; break
righe=[]; coll=[]
for s in rt:
    n=pag.get(s['id']); codice=s['id']; nome=s['name']
    if not n:
        coll.append(dict(codice=codice,nome=nome,link_rt=s.get('link') or '',link=None,info=None,esito='senza scheda sui siti')); continue
    url=n['_pagina']; aa='anniazzurri.it' in url
    tipi=n.get('@type'); tipi=tipi if isinstance(tipi,list) else [tipi]
    resid=aa and 'MedicalBusiness' in tipi or (aa and 'LocalBusiness' in tipi)
    link_rt=(s.get('link') or '').rstrip('/')
    esito='OK' if link_rt==url.rstrip('/') else ('da aggiungere' if not link_rt else 'da correggere')
    if codice=='VMA00_OAR': esito='OK'; url=s['link']   # una struttura, due schede (riabilitazione, psichiatria): resta la pagina generale
    coll.append(dict(codice=codice,nome=nome,link_rt=s.get('link') or '',link=url,info=(url+'#contatti') if aa else '',esito=esito))
    def add(campo,v_rt,v_si,nota=''): righe.append(dict(codice=codice,nome=nome,scheda=url,campo=campo,rt=v_rt,sito=v_si,nota=nota))
    if n.get('name','').strip()!=s['name'].strip(): add('Nome',s['name'],n['name'])
    a=n.get('address') or {}
    if via(a.get('streetAddress'))!=via(s.get('address_1')): add('Indirizzo',s.get('address_1'),a.get('streetAddress'))
    if re.sub(r'\D','',a.get('postalCode') or '')!=re.sub(r'\D','',s.get('zipcode') or ''): add('CAP',s.get('zipcode'),a.get('postalCode'))
    if via(a.get('addressLocality'))!=via(s.get('city')): add('Comune',s.get('city'),a.get('addressLocality'))
    if (a.get('addressRegion') or '').upper()!=(s.get('province') or '').upper(): add('Provincia',s.get('province'),a.get('addressRegion'))
    if n.get('telephone') and tel(n.get('telephone'))!=tel(s.get('phone')): add('Telefono',s.get('phone'),n.get('telephone'))
    if n.get('email') and n['email'].lower()!=(s.get('email') or '').lower(): add('Email',s.get('email'),n['email'])
    g=n.get('geo') or {}
    try:
        d=dist(float(s['lat']),float(s['lon']),float(g['latitude']),float(g['longitude']))
        if d>0.15: add('Coordinate',f"{s['lat']}, {s['lon']}",f"{g['latitude']}, {g['longitude']}",f'distanza {d*1000:.0f} m' if d<1 else f'distanza {d:.1f} km')
    except Exception: pass
    if n.get('openingHoursSpecification'):
        os_,or_=ore_sito(n),ore_rt(s)
        if os_!=or_: add('Orari',fmt_ore(or_),fmt_ore(os_))
json.dump(dict(righe=righe,coll=coll),open('risultato.json','w'),ensure_ascii=False,indent=1)
print('strutture RT',len(rt),'abbinate',len(pag))
print(collections.Counter(c['esito'] for c in coll))
print(collections.Counter(r['campo'] for r in righe))
dup=collections.Counter(id(n) for n in pag.values()); print('schede con piu codici', sum(1 for v in dup.values() if v>1))
nonab=[n['_pagina'] for n in si if all(n is not v for v in pag.values())]; print('schede senza codice RT', len(nonab)); [print(' ',x) for x in nonab]
