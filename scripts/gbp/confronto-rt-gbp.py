#!/usr/bin/env python3
"""Confronto RetailTune ↔ profili Google (linea C, 18/12/2026). SOLA LETTURA su entrambi i lati.

Prima di attivare l'import RetailTune in produzione (e finché i profili Google restano su Yext), confronta per ogni
struttura i dati della Stores API di RetailTune con quelli del profilo Google: nome, indirizzo, CAP, comune, telefono,
orari, sito, stato, posizione. Segnala solo le differenze vere: maiuscole, punteggiatura, virgola prima del civico,
abbreviazioni («V.le», «f.lli») e +39 non contano; coordinate diverse solo oltre 150 m.

Abbinamento: codice negozio del profilo Google = id della struttura in RetailTune; per i profili senza codice negozio,
id numerico del profilo (locations/<id>) = id in RetailTune.

Uso, in Cloud Shell con l'account che gestisce i profili (lo stesso di categorie-profili.py):
  gcloud auth application-default login --scopes=https://www.googleapis.com/auth/business.manage,https://www.googleapis.com/auth/cloud-platform
  python3 confronto-rt-gbp.py
La password della Stores API si legge da RT_KOS se impostata, altrimenti viene chiesta senza mostrarla. Non va scritta
in file né in chat.

Uscita: differenze-rt-gbp-AAAAMMGG.csv (una riga per campo diverso: struttura, codice, campo, RetailTune, Google) e
riepilogo a video. Solo dati pubblici delle strutture.
"""
import csv
import datetime
import getpass
import math
import os
import re
import sys
import time
import unicodedata

import google.auth
import google.auth.transport.requests
import requests

PROGETTO = 'kos-analytics-482819'
CONTI = 'https://mybusinessaccountmanagement.googleapis.com/v1/accounts'
INFO = 'https://mybusinessbusinessinformation.googleapis.com/v1'
CAMPI = 'name,title,storeCode,websiteUri,openInfo,storefrontAddress,regularHours,phoneNumbers,latlng'
RT_API = 'https://stores-kosgroup.retailtune.com/endpoint/pdp/list.json.php'
RT_UTENTE = 'kosgroup_endpoint_user'
SCARTA = {'Villalba'}  # contenitore della scheda Google di VPI00_VPM (RetailTune, 4/12)
GIORNI = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']
GIT = dict(zip(GIORNI, ['lun', 'mar', 'mer', 'gio', 'ven', 'sab', 'dom']))
GOOGLE_GIORNI = dict(zip(['MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY', 'SUNDAY'], GIORNI))
ABBR = [(r'\bv\.?\s*le\b', 'viale'), (r'\bp\.?\s*zza\b', 'piazza'), (r'\bp\.?\s*za\b', 'piazza'), (r'\bc\.?\s*so\b', 'corso'),
        (r'\bl\.?\s*go\b', 'largo'), (r'\bloc\.?\b', 'localita'), (r'\bfraz\.?\b', 'frazione'), (r'\bf\.?\s*lli\b', 'fratelli'),
        (r'\bs\.?\s*n\.?\s*c\.?\b', 'snc'), (r'\bstr\.\s*', 'strada '), (r'\bv\.\s*', 'via '), (r'\bs\.\s*', 'san ')]

credenziali, _ = google.auth.default(scopes=['https://www.googleapis.com/auth/business.manage'])
sessione = requests.Session()


def chiama(url, parametri=None):
    for tentativo in range(5):
        if not credenziali.valid:
            credenziali.refresh(google.auth.transport.requests.Request())
        r = sessione.get(url, params=parametri, timeout=30,
                         headers={'Authorization': 'Bearer ' + credenziali.token, 'x-goog-user-project': PROGETTO})
        if r.status_code == 429 or r.status_code >= 500:
            time.sleep(2 ** tentativo)
            continue
        if r.status_code != 200:
            sys.exit(f'FERMO: {r.status_code} su {url.split("?")[0]}: {r.text[:300]}')
        return r.json()
    sys.exit(f'FERMO: troppi tentativi su {url}')


def pagine(url, chiave, parametri=None):
    parametri = dict(parametri or {})
    while True:
        j = chiama(url, parametri)
        yield from j.get(chiave, [])
        if not j.get('nextPageToken'):
            return
        parametri['pageToken'] = j['nextPageToken']


def piano(s):
    s = unicodedata.normalize('NFKD', (s or '').lower()).encode('ascii', 'ignore').decode()
    for a, b in ABBR:
        s = re.sub(a, b, s)
    return re.sub(r'[^a-z0-9]', '', s)


def tel(t):
    t = re.sub(r'\D', '', t or '')
    if t.startswith('0039'):
        t = t[4:]
    elif t.startswith('39') and t[2:3] in ('0', '3') and len(t) >= 11:
        t = t[2:]
    return t


def sito(u):
    u = re.sub(r'^https?://(www\.)?', '', (u or '').strip().lower()).split('#')[0]
    u = re.sub(r'[?&](utm_[a-z]+|y_source)=[^&]*', '', u).rstrip('?&')
    return u.rstrip('/')


def ora(t):
    t = (t or '')[:5]
    return '24:00' if t in ('23:59', '00:00') else t


def ore_rt(h):
    d = {}
    for g in GIORNI:
        x = (h or {}).get(g) or {}
        iv = []
        if x and not x.get('close'):
            for a, b in (('morningOpen', 'morningClose'), ('eveningOpen', 'eveningClose')):
                if x.get(a) and x.get(b):
                    iv.append(((x[a] or '')[:5], ora(x[b])))
        d[g] = sorted(iv)
    return d


def ore_google(rh):
    d = {g: [] for g in GIORNI}
    for p in (rh or {}).get('periods', []):
        g = GOOGLE_GIORNI.get(p.get('openDay'))
        if not g:
            continue
        a, b = p.get('openTime') or {}, p.get('closeTime') or {}
        ap = f"{a.get('hours', 0):02}:{a.get('minutes', 0):02}"
        cl = f"{b.get('hours', 0):02}:{b.get('minutes', 0):02}"
        if p.get('closeDay') != p.get('openDay') and cl == '00:00':
            cl = '24:00'
        d[g].append((ap, ora(cl)))
    return {g: sorted(v) for g, v in d.items()}


def fmt_ore(d):
    if not any(d.values()):
        return '(nessun orario)'
    return '; '.join(f"{GIT[g]} {', '.join(f'{a}-{b}' for a, b in d[g]) or 'chiuso'}" for g in GIORNI)


def distanza(a, b, c, d):
    return math.hypot((a - c) * 111.0, (b - d) * 111.0 * math.cos(math.radians(a)))


def scarica_rt():
    pw = os.environ.get('RT_KOS') or getpass.getpass('Password della Stores API di RetailTune (non viene mostrata): ')
    r = requests.post(RT_API, data={'lang': 'it'}, auth=(RT_UTENTE, pw), timeout=60)
    if r.status_code != 200:
        sys.exit(f'FERMO: RetailTune risponde {r.status_code}')
    st = [x.get('store') for x in r.json() if isinstance(x, dict) and isinstance(x.get('store'), dict)]
    if len(st) < 100:
        sys.exit(f'FERMO: solo {len(st)} strutture da RetailTune')
    return st


def main():
    rt = {str(s.get('id')): s for s in scarica_rt() if str(s.get('id')) not in SCARTA}
    conti = list(pagine(CONTI, 'accounts', {'pageSize': 20}))
    gruppi = [a for a in conti if a.get('type') == 'LOCATION_GROUP']
    profili, visti = [], set()
    for g in gruppi or conti:
        for loc in pagine(f'{INFO}/{g["name"]}/locations', 'locations', {'readMask': CAMPI, 'pageSize': 100}):
            if loc.get('name') not in visti:  # una sede può stare in più gruppi
                visti.add(loc.get('name'))
                profili.append(loc)
    righe, abbinati, senza = [], set(), []
    for loc in profili:
        cod = loc.get('storeCode') or ''
        num = loc.get('name', '').split('/')[-1]
        s = rt.get(cod) or rt.get(num)
        if not s:
            if (loc.get('openInfo') or {}).get('status') == 'OPEN':
                senza.append(f"{loc.get('title', '')} ({cod or num})")
            continue
        chiave = str(s.get('id'))
        abbinati.add(chiave)
        nome = loc.get('title', '')

        def diff(campo, v_rt, v_g):
            righe.append({'struttura': nome, 'codice': chiave, 'campo': campo, 'retailtune': v_rt, 'google': v_g})

        if piano(s.get('name')) != piano(nome):
            diff('nome', s.get('name', ''), nome)
        ind = loc.get('storefrontAddress') or {}
        via_g = ', '.join(ind.get('addressLines', []))
        if piano(s.get('address_1')) != piano(via_g):
            diff('indirizzo', s.get('address_1', ''), via_g)
        if (s.get('zipcode') or '').strip() != (ind.get('postalCode') or '').strip():
            diff('CAP', s.get('zipcode', ''), ind.get('postalCode', ''))
        if piano(s.get('city')) != piano(ind.get('locality')):
            diff('comune', s.get('city', ''), ind.get('locality', ''))
        tg = (loc.get('phoneNumbers') or {}).get('primaryPhone', '')
        if tel(s.get('phone')) != tel(tg):
            diff('telefono', s.get('phone', ''), tg)
        o_rt, o_g = ore_rt(s.get('hours')), ore_google(loc.get('regularHours'))
        if o_rt != o_g:
            diff('orari', fmt_ore(o_rt), fmt_ore(o_g))
        if sito(s.get('link')) != sito(loc.get('websiteUri')):
            diff('sito', s.get('link', ''), loc.get('websiteUri', ''))
        stato_g = (loc.get('openInfo') or {}).get('status', '')
        if (s.get('status') == 'open') != (stato_g == 'OPEN'):
            diff('stato', s.get('status', ''), stato_g)
        ll = loc.get('latlng') or {}
        try:
            km = distanza(float(s.get('lat')), float(s.get('lon')), float(ll['latitude']), float(ll['longitude']))
            if km > 0.15:
                diff('posizione', f"{s.get('lat')}, {s.get('lon')}", f"{ll['latitude']}, {ll['longitude']} ({km * 1000:.0f} m)")
        except (TypeError, ValueError, KeyError):
            pass
    solo_rt = [f"{s.get('name', '')} ({k})" for k, s in rt.items() if k not in abbinati and s.get('status') == 'open']
    oggi = datetime.date.today().strftime('%Y%m%d')
    out = f'differenze-rt-gbp-{oggi}.csv'
    with open(out, 'w', newline='', encoding='utf-8') as f:
        w = csv.DictWriter(f, fieldnames=['struttura', 'codice', 'campo', 'retailtune', 'google'])
        w.writeheader()
        w.writerows(righe)
    print(f'Profili Google letti: {len(profili)}; strutture RetailTune: {len(rt)}; abbinate: {len(abbinati)}')
    per_campo = {}
    for r in righe:
        per_campo[r['campo']] = per_campo.get(r['campo'], 0) + 1
    print(f'Differenze vere: {len(righe)} ' + (str(per_campo) if per_campo else ''))
    for r in righe:
        print(f"  {r['struttura']} ({r['codice']}) — {r['campo']}:\n      RetailTune: {r['retailtune']}\n      Google:     {r['google']}")
    if solo_rt:
        print('Strutture aperte in RetailTune senza profilo Google abbinato: ' + '; '.join(solo_rt))
    if senza:
        print('Profili Google aperti senza struttura in RetailTune: ' + '; '.join(senza))
    print(f'File: {out}')


if __name__ == '__main__':
    main()
