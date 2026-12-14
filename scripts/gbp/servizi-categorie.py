#!/usr/bin/env python3
"""Profili Google di KOS e Anni Azzurri: servizi predefiniti di Google per le categorie dei profili e servizi già
presenti sui profili. SOLA LETTURA.

Serve a stimare il lavoro di compilazione dei servizi delle schede (14/12/2026): per ogni categoria usata dai profili
(principale e aggiuntive) legge da Google i servizi predefiniti (categories.batchGet, view=FULL, lingua it, paese IT);
per ogni profilo conta i servizi già presenti (predefiniti e liberi) e quelli predefiniti disponibili.

Uscita:
- servizi-categorie-AAAAMMGG.csv: una riga per servizio predefinito di ogni categoria, con quanti profili usano la
  categoria;
- servizi-profili-AAAAMMGG.csv: una riga per profilo, con categorie, servizi presenti (predefiniti, liberi), servizi
  predefiniti disponibili non ancora usati, e l'elenco dei servizi presenti.
Nessuna scrittura sui profili, nessun dato personale.

In Cloud Shell, con lo stesso accesso di categorie-profili.py:
  python3 servizi-categorie.py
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


def pagine(url, chiave, parametri):
    parametri = dict(parametri)
    while True:
        j = chiama(url, parametri)
        yield from j.get(chiave, [])
        if not j.get('nextPageToken'):
            return
        parametri['pageToken'] = j['nextPageToken']


def main():
    profili, visti = [], set()
    for conto in pagine(CONTI, 'accounts', {'pageSize': 20}):
        for loc in pagine(f'{INFO}/{conto["name"]}/locations', 'locations',
                          {'readMask': 'name,title,storeCode,categories,serviceItems,openInfo', 'pageSize': 100}):
            if loc['name'] not in visti:
                visti.add(loc['name'])
                profili.append((conto.get('accountName', ''), loc))
    print(f'{len(profili)} profili letti.')

    uso = {}
    for _, loc in profili:
        c = loc.get('categories') or {}
        for cat in [c.get('primaryCategory')] + (c.get('additionalCategories') or []):
            if cat and cat.get('name'):
                uso.setdefault(cat['name'], set()).add(loc['name'])

    categorie = {}
    nomi = sorted(uso)
    for i in range(0, len(nomi), 20):
        j = chiama(f'{INFO}/categories:batchGet', [('names', n) for n in nomi[i:i + 20]] +
                   [('languageCode', 'it'), ('regionCode', 'IT'), ('view', 'FULL')])
        for cat in j.get('categories', []):
            categorie[cat['name']] = cat
        time.sleep(0.3)
    print(f'{len(nomi)} categorie usate dai profili, {sum(len(c.get("serviceTypes", [])) for c in categorie.values())} '
          'servizi predefiniti in tutto.')

    oggi = f'{datetime.date.today():%Y%m%d}'
    with open(f'servizi-categorie-{oggi}.csv', 'w', newline='', encoding='utf-8-sig') as f:
        w = csv.writer(f, delimiter=';')
        w.writerow(['categoria_gcid', 'categoria', 'profili_con_la_categoria', 'servizio_id', 'servizio'])
        for nome in nomi:
            cat = categorie.get(nome, {})
            servizi = cat.get('serviceTypes') or [{}]
            for s in servizi:
                w.writerow([nome.replace('categories/', ''), cat.get('displayName', ''), len(uso[nome]),
                            s.get('serviceTypeId', ''), s.get('displayName', '(nessun servizio predefinito)')])

    with open(f'servizi-profili-{oggi}.csv', 'w', newline='', encoding='utf-8-sig') as f:
        w = csv.writer(f, delimiter=';')
        w.writerow(['gruppo', 'nome', 'codice', 'stato', 'categorie', 'servizi_predefiniti_presenti',
                    'servizi_liberi_presenti', 'servizi_predefiniti_disponibili_non_usati', 'servizi_presenti'])
        for gruppo, loc in sorted(profili, key=lambda x: (x[0], x[1].get('title', ''))):
            c = loc.get('categories') or {}
            proprie = [x for x in [c.get('primaryCategory')] + (c.get('additionalCategories') or []) if x]
            disponibili = {s['serviceTypeId']: s.get('displayName', '') for x in proprie
                           for s in (categorie.get(x.get('name'), {}).get('serviceTypes') or [])}
            usati, liberi, elenco = set(), 0, []
            for s in loc.get('serviceItems') or []:
                if 'structuredServiceItem' in s:
                    sid = s['structuredServiceItem'].get('serviceTypeId', '')
                    usati.add(sid)
                    elenco.append(disponibili.get(sid, sid))
                elif 'freeFormServiceItem' in s:
                    liberi += 1
                    elenco.append('[libero] ' + ((s['freeFormServiceItem'].get('label') or {}).get('displayName', '')))
            w.writerow([gruppo, loc.get('title', ''), loc.get('storeCode', ''),
                        (loc.get('openInfo') or {}).get('status', ''),
                        ' | '.join(x.get('displayName', x.get('name', '')) for x in proprie),
                        len(usati), liberi, len(set(disponibili) - usati), ' | '.join(elenco)])
    print(f'Scritti servizi-categorie-{oggi}.csv e servizi-profili-{oggi}.csv')


if __name__ == '__main__':
    main()
