#!/usr/bin/env python3
"""Profili Google di KOS e Anni Azzurri: categorie attuali e modifiche di Google in attesa. SOLA LETTURA.

API di Google Business Profile (progetto kos-analytics-482819, accesso approvato il 25/11/2026). Per ogni profilo dei
gruppi di sedi a cui l'account ha accesso legge nome, codice negozio, sito, categoria principale e aggiuntive (codice
gcid e nome), e se Google ha modifiche proprie sul profilo (metadata.hasGoogleUpdated); per questi chiama
getGoogleUpdated e riporta i campi che Google ha cambiato (diffMask) e quelli in attesa (pendingMask), con la sua
versione delle categorie.

Uscita: categorie-profili-AAAAMMGG.csv (una riga per profilo), differenze-google-AAAAMMGG.csv (una riga per campo
cambiato da Google, con il nostro valore e quello di Google: categorie, indirizzo, orari, telefoni, stato, posizione,
servizi; esclusi i campi interni relationshipData e metadata) e riepilogo a video. Nessun dato personale: solo dati
pubblici dei profili. Nessuna scrittura sui profili (solo GET).

Uso, in Cloud Shell con l'account che gestisce i profili:
  gcloud auth application-default login --scopes=https://www.googleapis.com/auth/business.manage,https://www.googleapis.com/auth/cloud-platform
  python3 categorie-profili.py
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
CAMPI = ('name,title,storeCode,websiteUri,categories,metadata,openInfo,storefrontAddress,regularHours,phoneNumbers,'
         'latlng,serviceItems')
INTERNI = {'metadata', 'relationshipData'}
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


def categorie(c):
    c = c or {}
    principale = c.get('primaryCategory') or {}
    aggiuntive = c.get('additionalCategories') or []
    return (principale.get('name', '').replace('categories/', ''), principale.get('displayName', ''),
            '; '.join(a.get('name', '').replace('categories/', '') for a in aggiuntive),
            '; '.join(a.get('displayName', '') for a in aggiuntive))


def _ora(t):
    return f"{t.get('hours', 0):02}:{t.get('minutes', 0):02}" if t else ''


def valore(loc, campo):
    """Valore leggibile di un campo della risorsa location, per il confronto con la versione di Google."""
    base = campo.split('.')[0]
    v = loc.get(base)
    if v is None:
        return ''
    if base == 'categories':
        p_cod, p_nome, a_cod, a_nome = categorie(v)
        return f'{p_nome} | {a_nome}'
    if base == 'storefrontAddress':
        return ', '.join(v.get('addressLines', [])) + f" - {v.get('postalCode', '')} {v.get('locality', '')} " \
            f"({v.get('administrativeArea', '')})"
    if base == 'regularHours':
        return '; '.join(f"{GIORNI.get(p.get('openDay'), p.get('openDay'))} {_ora(p.get('openTime'))}-"
                         f"{_ora(p.get('closeTime'))}" for p in v.get('periods', []))
    if base == 'phoneNumbers':
        return ' | '.join([v.get('primaryPhone', '')] + v.get('additionalPhones', []))
    if base == 'openInfo':
        return v.get('status', '')
    if base == 'latlng':
        return f"{v.get('latitude', '')}, {v.get('longitude', '')}"
    if base == 'serviceItems':
        nomi = []
        for x in v:
            if 'freeFormServiceItem' in x:
                nomi.append((x['freeFormServiceItem'].get('label') or {}).get('displayName', ''))
            elif 'structuredServiceItem' in x:
                nomi.append(x['structuredServiceItem'].get('serviceTypeId', '').replace('job_type_id:', ''))
        return '; '.join(sorted(n for n in nomi if n))
    return str(v)


def main():
    conti = list(pagine(CONTI, 'accounts', {'pageSize': 20}))
    gruppi = [a for a in conti if a.get('type') == 'LOCATION_GROUP']
    print(f'{len(conti)} conti, {len(gruppi)} gruppi di sedi: ' + ', '.join(a.get('accountName', '') for a in gruppi))
    visti, righe, differenze = set(), [], []
    for g in gruppi or conti:
        for loc in pagine(f'{INFO}/{g["name"]}/locations', 'locations', {'readMask': CAMPI, 'pageSize': 100}):
            if loc['name'] in visti:
                continue
            visti.add(loc['name'])
            meta = loc.get('metadata') or {}
            p_cod, p_nome, a_cod, a_nome = categorie(loc.get('categories'))
            riga = {'gruppo': g.get('accountName', ''), 'profilo': loc['name'], 'codice': loc.get('storeCode', ''),
                    'nome': loc.get('title', ''), 'sito': loc.get('websiteUri', ''),
                    'stato': (loc.get('openInfo') or {}).get('status', ''),
                    'principale': p_nome, 'principale_gcid': p_cod, 'aggiuntive': a_nome, 'aggiuntive_gcid': a_cod,
                    'google_ha_modificato': 'sì' if meta.get('hasGoogleUpdated') else '',
                    'campi_cambiati_da_google': '', 'campi_in_attesa': '', 'principale_google': '',
                    'aggiuntive_google': '', 'place_id': meta.get('placeId', '')}
            if meta.get('hasGoogleUpdated'):
                gu = chiama(f'{INFO}/{loc["name"]}:getGoogleUpdated', {'readMask': CAMPI})
                riga['campi_cambiati_da_google'] = gu.get('diffMask', '')
                riga['campi_in_attesa'] = gu.get('pendingMask', '')
                gp_cod, gp_nome, ga_cod, ga_nome = categorie((gu.get('location') or {}).get('categories'))
                riga['principale_google'], riga['aggiuntive_google'] = gp_nome, ga_nome
                for campo in (gu.get('diffMask') or '').split(','):
                    if campo and campo.split('.')[0] not in INTERNI:
                        differenze.append({'gruppo': g.get('accountName', ''), 'nome': loc.get('title', ''),
                                           'codice': loc.get('storeCode', ''), 'stato': riga['stato'], 'campo': campo,
                                           'nostro_valore': valore(loc, campo),
                                           'valore_google': valore(gu.get('location') or {}, campo)})
            righe.append(riga)
            time.sleep(0.2)
    uscita = f'categorie-profili-{datetime.date.today():%Y%m%d}.csv'
    with open(uscita, 'w', newline='', encoding='utf-8-sig') as f:
        w = csv.DictWriter(f, fieldnames=list(righe[0]), delimiter=';')
        w.writeheader()
        w.writerows(sorted(righe, key=lambda r: (r['gruppo'], r['nome'])))
    print(f'{len(righe)} profili -> {uscita}')
    uscita2 = f'differenze-google-{datetime.date.today():%Y%m%d}.csv'
    with open(uscita2, 'w', newline='', encoding='utf-8-sig') as f:
        w = csv.DictWriter(f, fieldnames=['gruppo', 'nome', 'codice', 'stato', 'campo', 'nostro_valore', 'valore_google'],
                           delimiter=';')
        w.writeheader()
        w.writerows(sorted(differenze, key=lambda r: (r['campo'] == 'categories', r['gruppo'], r['nome'])))
    print(f'{len(differenze)} campi cambiati da Google (esclusi quelli interni) -> {uscita2}')
    conta = {}
    for r in righe:
        conta[r['principale']] = conta.get(r['principale'], 0) + 1
    print('\nCategorie principali:')
    for k, n in sorted(conta.items(), key=lambda x: -x[1]):
        print(f'  {n:3}  {k}')
    toccati = [r for r in righe if r['google_ha_modificato']]
    print(f'\nProfili con modifiche di Google: {len(toccati)}')
    for r in toccati:
        print(f"  {r['nome'][:55]:55}  cambiati: {r['campi_cambiati_da_google'] or '-'}  in attesa: "
              f"{r['campi_in_attesa'] or '-'}")
    print('\nCampi diversi dalle categorie cambiati da Google:')
    for d in differenze:
        if d['campo'] != 'categories':
            print(f"  {d['nome'][:45]:45} {d['campo']}\n      nostro: {d['nostro_valore'][:150]}\n      Google: "
                  f"{d['valore_google'][:150]}")


if __name__ == '__main__':
    main()
