#!/usr/bin/env python3
"""Profili Google: imposta il codice negozio (storeCode) su profili che non ce l'hanno. Senza --scrivi è una PROVA
(validateOnly: Google controlla la richiesta senza applicarla).

Uso (14/12/2026): Santo Stefano Mede e Casorate hanno un profilo Google senza codice negozio; RetailTune li collega
tramite il codice (KOS122 e KOS121). Il profilo si indica con una parte del nome, che deve trovarne uno solo, oppure con
l'id (locations/...). Lo script si ferma se il profilo ha già un codice diverso, salvo --forza.

In Cloud Shell, con lo stesso accesso di categorie-profili.py:
  python3 imposta-codice-negozio.py "Santo Stefano Mede=KOS122" "Santo Stefano Casorate=KOS121"
  python3 imposta-codice-negozio.py "Santo Stefano Mede=KOS122" "Santo Stefano Casorate=KOS121" --scrivi
Nessun dato personale.
"""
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


def chiama(metodo, url, parametri=None, corpo=None):
    for tentativo in range(5):
        if not credenziali.valid:
            credenziali.refresh(google.auth.transport.requests.Request())
        r = sessione.request(metodo, url, params=parametri, json=corpo, timeout=30,
                             headers={'Authorization': 'Bearer ' + credenziali.token, 'x-goog-user-project': PROGETTO})
        if r.status_code == 429 or r.status_code >= 500:
            time.sleep(2 ** tentativo)
            continue
        if r.status_code != 200:
            sys.exit(f'FERMO: {r.status_code} su {url.split("?")[0]}: {r.text[:400]}')
        return r.json() if r.content else {}
    sys.exit('FERMO: troppi tentativi')


def pagine(url, chiave, parametri):
    parametri = dict(parametri)
    while True:
        j = chiama('GET', url, parametri)
        yield from j.get(chiave, [])
        if not j.get('nextPageToken'):
            return
        parametri['pageToken'] = j['nextPageToken']


def main():
    argomenti = [a for a in sys.argv[1:] if not a.startswith('--')]
    scrivi, forza = '--scrivi' in sys.argv, '--forza' in sys.argv
    richieste = [a.rsplit('=', 1) for a in argomenti if '=' in a]
    if not richieste or len(richieste) != len(argomenti):
        sys.exit(__doc__)
    print('SCRITTURA' if scrivi else 'PROVA (validateOnly): nessuna modifica')
    profili, visti = [], set()
    for conto in pagine(CONTI, 'accounts', {'pageSize': 20}):
        for loc in pagine(f'{INFO}/{conto["name"]}/locations', 'locations',
                          {'readMask': 'name,title,storeCode,storefrontAddress', 'pageSize': 100}):
            if loc['name'] not in visti:
                visti.add(loc['name'])
                profili.append(loc)
    print(f'{len(profili)} profili letti.')
    codici = {p.get('storeCode') for p in profili if p.get('storeCode')}
    piano = []
    for chiave, codice in richieste:
        trovati = [p for p in profili if p['name'] == chiave or p['name'].endswith('/' + chiave)
                   or chiave.lower() in p.get('title', '').lower()]
        if len(trovati) != 1:
            sys.exit(f'FERMO: «{chiave}» trova {len(trovati)} profili: ' +
                     '; '.join(f'{p.get("title")} ({p["name"]}, codice {p.get("storeCode") or "-"})' for p in trovati))
        p = trovati[0]
        if codice in codici and p.get('storeCode') != codice:
            sys.exit(f'FERMO: il codice {codice} è già usato da un altro profilo.')
        if p.get('storeCode') and p['storeCode'] != codice and not forza:
            sys.exit(f'FERMO: {p["title"]} ha già il codice {p["storeCode"]} (usa --forza per cambiarlo).')
        indirizzo = ', '.join((p.get('storefrontAddress') or {}).get('addressLines', []))
        piano.append((p, codice, indirizzo))
    for p, codice, indirizzo in piano:
        prima = p.get('storeCode') or '-'
        if prima == codice:
            print(f'  {p["title"]} ({p["name"]}): già {codice}, niente da fare')
            continue
        parametri = {'updateMask': 'storeCode'}
        if not scrivi:
            parametri['validateOnly'] = 'true'
        chiama('PATCH', f'{INFO}/{p["name"]}', parametri, {'storeCode': codice})
        esito = 'richiesta valida' if not scrivi else 'scritto'
        if scrivi:
            dopo = chiama('GET', f'{INFO}/{p["name"]}', {'readMask': 'storeCode'}).get('storeCode', '-')
            esito += f', riletto: {dopo}'
        print(f'  {p["title"]} ({p["name"]}, {indirizzo}): codice {prima} -> {codice}: {esito}')


if __name__ == '__main__':
    main()
