#!/usr/bin/env python3
"""Campi dei profili Google cambiati da Google (linea C, 18/12/2026). SOLA LETTURA.

Per ogni profilo dei gruppi di sedi segnala i campi in cui la versione mostrata da Google («aggiornamento di Google»,
da segnalazioni degli utenti o da fonti di Google) differisce da quella inviata dal gestore (Yext o modifica diretta):
- metadata.hasGoogleUpdated = profili con aggiornamenti di Google;
- locations.getGoogleUpdated = versione di Google, con diffMask (campi diversi) e pendingMask (modifiche del gestore
  ancora in revisione da parte di Google);
- locations.get = versione del gestore, per il confronto.

Uso, in Cloud Shell, con le stesse credenziali di confronto-rt-gbp.py:
  python3 aggiornamenti-google.py
Uscita: aggiornamenti-google-AAAAMMGG.csv (profilo, codice, campo, stato, valore del gestore, valore di Google) e
riepilogo a video. Solo dati pubblici delle strutture.
"""
import csv
import datetime
import sys
import time

import google.auth
import google.auth.transport.requests
import requests

PROGETTO = 'kos-analytics-482819'
CONTI = 'https://mybusinessaccountmanagement.googleapis.com/v1/accounts'
INFO = 'https://mybusinessbusinessinformation.googleapis.com/v1'
CAMPI = 'name,title,storeCode,websiteUri,openInfo,storefrontAddress,regularHours,specialHours,phoneNumbers,latlng,' \
        'categories,profile,metadata'
IGNORA = {'metadata', 'relationshipData'}
GIORNI = {'MONDAY': 'lun', 'TUESDAY': 'mar', 'WEDNESDAY': 'mer', 'THURSDAY': 'gio', 'FRIDAY': 'ven',
          'SATURDAY': 'sab', 'SUNDAY': 'dom'}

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


def _ora(t):
    return f"{(t or {}).get('hours', 0):02}:{(t or {}).get('minutes', 0):02}"


def valore(loc, campo):
    """Valore leggibile del campo (percorso puntato, es. storefrontAddress.locality)."""
    parti = campo.split('.')
    v = loc
    for p in parti:
        v = v.get(p) if isinstance(v, dict) else None
        if v is None:
            return ''
    base = parti[0]
    if base == 'regularHours' and isinstance(v, dict):
        return '; '.join(f"{GIORNI.get(p.get('openDay'), p.get('openDay'))} {_ora(p.get('openTime'))}-"
                         f"{_ora(p.get('closeTime'))}" for p in v.get('periods', [])) or '(nessun orario)'
    if base == 'storefrontAddress' and isinstance(v, dict):
        return ', '.join(v.get('addressLines', [])) + f" - {v.get('postalCode', '')} {v.get('locality', '')} " \
            f"({v.get('administrativeArea', '')})"
    if base == 'phoneNumbers' and isinstance(v, dict):
        return ' | '.join([v.get('primaryPhone', '')] + v.get('additionalPhones', []))
    if base == 'categories' and isinstance(v, dict):
        return ' | '.join([(v.get('primaryCategory') or {}).get('displayName', '')] +
                          [a.get('displayName', '') for a in v.get('additionalCategories', [])])
    if base == 'latlng' and isinstance(v, dict):
        return f"{v.get('latitude', '')}, {v.get('longitude', '')}"
    if isinstance(v, (dict, list)):
        return str(v)[:300]
    return str(v)


def campi(mask):
    return [c.strip() for c in (mask or '').split(',') if c.strip()]


def main():
    conti = list(pagine(CONTI, 'accounts', {'pageSize': 20}))
    gruppi = [a for a in conti if a.get('type') == 'LOCATION_GROUP']
    profili, visti = [], {}
    for g in gruppi or conti:
        for loc in pagine(f'{INFO}/{g["name"]}/locations', 'locations', {'readMask': CAMPI, 'pageSize': 100}):
            if loc.get('name') not in visti:
                visti[loc.get('name')] = g.get('accountName', '')
                profili.append(loc)
    segnalati = [l for l in profili if (l.get('metadata') or {}).get('hasGoogleUpdated')]
    righe = []
    for loc in segnalati:
        g = chiama(f"{INFO}/{loc['name']}:getGoogleUpdated", {'readMask': CAMPI})
        versione_google = g.get('location') or {}
        # metadata e relationshipData cambiano per ragioni interne di Google: non sono dati del profilo
        diff = [c for c in campi(g.get('diffMask')) if c.split('.')[0] not in IGNORA]
        attesa = {c for c in campi(g.get('pendingMask')) if c.split('.')[0] not in IGNORA}
        for c in diff:
            righe.append({'profilo': loc.get('title', ''), 'codice': loc.get('storeCode', ''),
                          'gruppo': visti.get(loc['name'], ''), 'campo': c,
                          'stato': 'modifica del gestore in revisione' if c in attesa else 'cambiato da Google',
                          'gestore': valore(loc, c), 'google': valore(versione_google, c)})
        for c in sorted(attesa - set(diff)):
            righe.append({'profilo': loc.get('title', ''), 'codice': loc.get('storeCode', ''),
                          'gruppo': visti.get(loc['name'], ''), 'campo': c,
                          'stato': 'modifica del gestore in revisione', 'gestore': valore(loc, c),
                          'google': valore(versione_google, c)})
    out = f"aggiornamenti-google-{datetime.date.today():%Y%m%d}.csv"
    with open(out, 'w', newline='', encoding='utf-8') as f:
        w = csv.DictWriter(f, fieldnames=['profilo', 'codice', 'gruppo', 'campo', 'stato', 'gestore', 'google'])
        w.writeheader()
        w.writerows(righe)
    print(f'Profili letti: {len(profili)}; con aggiornamenti di Google: {len(segnalati)}; campi: {len(righe)}')
    for r in righe:
        print(f"  {r['profilo']} ({r['codice'] or 'senza codice'}, {r['gruppo']}) — {r['campo']} [{r['stato']}]\n"
              f"      gestore: {r['gestore']}\n      Google:  {r['google']}")
    print(f'File: {out}')


if __name__ == '__main__':
    main()
