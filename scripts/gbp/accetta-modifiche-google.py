#!/usr/bin/env python3
"""Profili Google di KOS e Anni Azzurri: accetta le modifiche di Google rimaste sugli attributi. Senza --scrivi è una
PROVA: legge e basta.

Contesto (14/12/2026): KOS ha autorizzato ad accettare via API gli aggiornamenti di Google rimasti su attributi e
categorie, dopo aver gestito a mano gli altri. Le API non hanno un'azione «accetta»: si riscrive sul profilo il valore
proposto da Google per gli attributi che Google ha cambiato. Si lancia il giorno del passaggio a RetailTune, DOPO il
distacco di Yext e dopo che la prima sincronizzazione di RetailTune è pubblicata. Le categorie le scrive RetailTune:
lo script le segnala soltanto, come tutti gli altri campi cambiati da Google (orari, telefoni, indirizzo, stato,
servizi), che decide KOS. La lingua del profilo (languageCode) è immutabile nelle API: lo script segnala i profili non
in italiano (es. Centro Residenziale Santo Stefano Foligno), da correggere con l'assistenza di Google.

Regole (dalla revisione indipendente del 14/12):
- si saltano i profili con modifiche del gestore non ancora pubblicate (metadata.hasPendingEdits): gli attributi appena
  scritti da RetailTune non devono tornare indietro;
- si accettano solo attributi che il profilo può impostare (attributes.list), esclusi i link (uriValues: dati inseriti
  dagli utenti) e mai per cancellazione: un attributo che Google ha tolto si segnala soltanto;
- il corpo contiene solo nome e valore dell'attributo; i valori multipli si confrontano come insiemi;
- copia JSON prima e dopo, solo degli attributi scritti, in --cartella (predefinita: ~/gbp-backup-AAAAMMGG-HHMMSS);
  il ripristino riscrive solo quegli attributi;
- --escludi e --solo accettano id del profilo (locations/... o solo il numero) o codici negozio; se una chiave non trova
  nessun profilo lo script si ferma prima di scrivere;
- ripristino: rimette i valori di prima e toglie gli attributi aggiunti; un valore multiplo che lo script ha escluso
  (unsetValues) e che prima non era né scelto né escluso torna escluso, non «non specificato»;
- il CSV si scrive riga per riga; un errore su un profilo non ferma gli altri; codice d'uscita 1 se ci sono errori.

Uso, in Cloud Shell con l'account che gestisce i profili (stesso accesso di categorie-profili.py):
  gcloud auth application-default login --scopes=https://www.googleapis.com/auth/business.manage,https://www.googleapis.com/auth/cloud-platform
  python3 accetta-modifiche-google.py --escludi=<codice Beata Corte>             # prova: CSV da far vedere a KOS
  python3 accetta-modifiche-google.py --escludi=<codice Beata Corte> --scrivi    # scrittura
  python3 accetta-modifiche-google.py --ripristina=$HOME/gbp-backup-20261215-101500 --scrivi
Nessun dato personale: solo dati pubblici dei profili.
"""
import argparse
import csv
import datetime
import json
import os
import random
import sys
import time

import google.auth
import google.auth.transport.requests
import requests

PROGETTO = 'kos-analytics-482819'
CONTI = 'https://mybusinessaccountmanagement.googleapis.com/v1/accounts'
INFO = 'https://mybusinessbusinessinformation.googleapis.com/v1'
CAMPI = 'name,title,storeCode,languageCode,categories,metadata,openInfo,storefrontAddress,regularHours,phoneNumbers,' \
        'websiteUri,serviceItems'
INTERNI = {'metadata', 'relationshipData', 'name'}
ATTESI = 139

credenziali, _ = google.auth.default(scopes=['https://www.googleapis.com/auth/business.manage'])
sessione = requests.Session()


class ErroreApi(Exception):
    pass


def chiama(metodo, url, parametri=None, corpo=None):
    for tentativo in range(5):
        try:
            if not credenziali.valid:
                credenziali.refresh(google.auth.transport.requests.Request())
            r = sessione.request(metodo, url, params=parametri, json=corpo, timeout=30,
                                 headers={'Authorization': 'Bearer ' + credenziali.token,
                                          'x-goog-user-project': PROGETTO})
        except requests.RequestException as e:
            if tentativo == 4:
                raise ErroreApi(f'rete: {e}')
            time.sleep(2 ** tentativo + random.random())
            continue
        if r.status_code == 429 or r.status_code >= 500:
            time.sleep(2 ** tentativo + random.random())
            continue
        if r.status_code != 200:
            raise ErroreApi(f'{r.status_code}: {r.text[:300]}')
        return r.json() if r.content else {}
    raise ErroreApi(f'troppi tentativi su {url.split("?")[0]}')


def pagine(url, chiave, parametri=None):
    parametri = dict(parametri or {})
    while True:
        j = chiama('GET', url, parametri)
        yield from j.get(chiave, [])
        if not j.get('nextPageToken'):
            return
        parametri['pageToken'] = j['nextPageToken']


def tutti_i_profili():
    profili, visti = [], set()
    for conto in pagine(CONTI, 'accounts', {'pageSize': 20}):
        for loc in pagine(f'{INFO}/{conto["name"]}/locations', 'locations', {'readMask': CAMPI, 'pageSize': 100}):
            if loc['name'] not in visti:
                visti.add(loc['name'])
                profili.append((conto.get('accountName', ''), loc))
    return profili


def chiavi(loc):
    return {loc['name'], loc['name'].split('/')[-1], loc.get('storeCode', '')} - {''}


def per_nome(attributi):
    return {a['name']: a for a in (attributi or {}).get('attributes', [])}


def forma(a):
    """Valore confrontabile: liste come insiemi, senza nome e tipo."""
    if not a:
        return None
    v = {}
    if 'values' in a:
        v['values'] = sorted(json.dumps(x, sort_keys=True) for x in a['values'])
    if 'repeatedEnumValue' in a:
        r = a['repeatedEnumValue']
        v['set'] = sorted(r.get('setValues', []))
        v['unset'] = sorted(r.get('unsetValues', []))
    if 'uriValues' in a:
        v['uri'] = sorted(u.get('uri', '') for u in a['uriValues'])
    return v


def senza_prefisso(n):
    return (n or '').replace('attributes/', '')


def diversi(att, goo):
    """Vero se Google propone un valore diverso. Per i valori multipli contano solo i valori scelti (setValues) e un
    valore che Google esclude ma che oggi è scelto: gli unsetValues non restituiti da Google non contano."""
    if not att or not goo:
        return bool(att) != bool(goo)
    ra, rg = att.get('repeatedEnumValue'), goo.get('repeatedEnumValue')
    if ra is not None or rg is not None:
        ra, rg = ra or {}, rg or {}
        scelti = set(ra.get('setValues', []))
        return scelti != set(rg.get('setValues', [])) or bool(scelti & set(rg.get('unsetValues', [])))
    return forma(att) != forma(goo)


def solo_valore(a, prima=None):
    """Corpo dell'attributo: nome e valore. Per i valori multipli toglie esplicitamente quelli di prima non più scelti."""
    corpo = {'name': a['name']}
    if 'values' in a:
        corpo['values'] = a['values']
    if 'repeatedEnumValue' in a:
        nuovi = set(a['repeatedEnumValue'].get('setValues', []))
        via = set(a['repeatedEnumValue'].get('unsetValues', []))
        if prima and 'repeatedEnumValue' in prima:
            via |= set(prima['repeatedEnumValue'].get('setValues', [])) - nuovi
        corpo['repeatedEnumValue'] = {'setValues': sorted(nuovi), 'unsetValues': sorted(via - nuovi)}
    return corpo


def scrivi_attributi(nome, corpi, maschera=None):
    # un attributo nella maschera e assente dal corpo viene tolto (serve solo al ripristino)
    maschera = maschera or [c['name'] for c in corpi]
    chiama('PATCH', f'{INFO}/{nome}/attributes', {'attributeMask': ','.join(maschera)},
           {'name': f'{nome}/attributes', 'attributes': corpi})


def salva(cartella, sotto, nome, dati):
    os.makedirs(os.path.join(cartella, sotto), exist_ok=True)
    with open(os.path.join(cartella, sotto, nome.split('/')[-1] + '.json'), 'w', encoding='utf-8') as f:
        json.dump(dati, f, ensure_ascii=False, indent=1)


def ripristina(cartella, prova):
    errori = 0
    for file in sorted(os.listdir(os.path.join(cartella, 'prima'))):
        dati = json.load(open(os.path.join(cartella, 'prima', file), encoding='utf-8'))
        dopo = per_nome({'attributes': dati.get('scritti_dopo', [])})
        corpi = [solo_valore(a, dopo.get(a['name'])) for a in dati['attributi_prima']]
        maschera = sorted({c['name'] for c in corpi} | set(dopo))  # quelli aggiunti dallo script e assenti prima: tolti
        if not maschera:
            continue
        try:
            if not prova:
                scrivi_attributi(dati['profilo'], corpi, maschera)
            esito = 'prova' if prova else 'ripristinato'
        except ErroreApi as e:
            esito, errori = f'ERRORE {e}', errori + 1
        print(f"  {dati['nome'][:50]:50} {len(maschera)} attributi: {esito}")
    sys.exit(1 if errori else 0)


def main():
    p = argparse.ArgumentParser()
    p.add_argument('--scrivi', action='store_true')
    p.add_argument('--solo', default='')
    p.add_argument('--escludi', default='')
    p.add_argument('--cartella', default=os.path.expanduser(f'~/gbp-backup-{datetime.datetime.now():%Y%m%d-%H%M%S}'))
    p.add_argument('--ripristina', default='')
    a = p.parse_args()
    prova = not a.scrivi
    print('PROVA: nessuna scrittura sui profili.' if prova else 'SCRITTURA sui profili.')
    if a.ripristina:
        ripristina(a.ripristina, prova)

    profili = tutti_i_profili()
    print(f'{len(profili)} profili trovati (attesi circa {ATTESI}).')
    solo = {x.strip() for x in a.solo.split(',') if x.strip()}
    escludi = {x.strip() for x in a.escludi.split(',') if x.strip()}
    tutte = set().union(*(chiavi(l) for _, l in profili))
    mancanti = (solo | escludi) - tutte
    if mancanti:
        sys.exit(f'FERMO: nessun profilo per {", ".join(sorted(mancanti))} (usa id del profilo o codice negozio).')

    uscita = f'accetta-modifiche-google-{datetime.datetime.now():%Y%m%d-%H%M}{"-prova" if prova else ""}.csv'
    errori = scritti = 0
    with open(uscita, 'w', newline='', encoding='utf-8-sig') as f:
        w = csv.writer(f, delimiter=';')
        w.writerow(['gruppo', 'nome', 'codice', 'campo', 'valore_attuale', 'valore_google', 'esito'])

        for gruppo, loc in profili:
            k = chiavi(loc)
            if (solo and not k & solo) or k & escludi:
                continue
            nome, titolo, codice = loc['name'], loc.get('title', ''), loc.get('storeCode', '')

            def riga(campo, att='', goo='', esito=''):
                w.writerow([gruppo, titolo, codice, campo, att, goo, esito])

            meta = loc.get('metadata') or {}
            try:
                if loc.get('languageCode', 'it') != 'it':
                    riga('lingua', loc.get('languageCode'), 'it', 'solo segnalato: immutabile via API, assistenza Google')
                gu = chiama('GET', f'{INFO}/{nome}:getGoogleUpdated', {'readMask': CAMPI}) \
                    if meta.get('hasGoogleUpdated') else {}
                attesa = {c.split('.')[0] for c in (gu.get('pendingMask') or '').split(',') if c}
                for c in (gu.get('diffMask') or '').split(','):
                    if c and c.split('.')[0] not in INTERNI:
                        motivo = 'in attesa di pubblicazione' if c.split('.')[0] in attesa else (
                            'le scrive RetailTune' if c.startswith('categories') else 'decide KOS')
                        riga(c, '', '', 'solo segnalato: ' + motivo)
                if meta.get('hasPendingEdits'):
                    riga('attributi', '', '', 'saltati: modifiche del gestore non ancora pubblicate, rilanciare dopo')
                    continue
                attuali = per_nome(chiama('GET', f'{INFO}/{nome}/attributes'))
                google = per_nome(chiama('GET', f'{INFO}/{nome}/attributes:getGoogleUpdated'))
                metadati = list(pagine(f'{INFO}/attributes', 'attributeMetadata', {'parent': nome, 'pageSize': 200}))
                ammessi = {senza_prefisso(m.get('parent')) for m in metadati if not m.get('deprecated')}
                deprecati = {senza_prefisso(m.get('parent')) for m in metadati if m.get('deprecated')}
                da_scrivere = []
                for n in sorted(set(attuali) | set(google)):
                    if not diversi(attuali.get(n), google.get(n)):
                        continue
                    att = json.dumps(forma(attuali.get(n)), ensure_ascii=False)
                    goo = json.dumps(forma(google.get(n)), ensure_ascii=False)
                    if n not in google:
                        riga(n, att, goo, "solo segnalato: Google l'ha tolto (nessuna cancellazione)")
                    elif 'uriValues' in google[n] or 'uriValues' in (attuali.get(n) or {}):
                        riga(n, att, goo, 'solo segnalato: link, dato inserito dagli utenti')
                    elif senza_prefisso(n) in deprecati:
                        riga(n, att, goo, 'solo segnalato: attributo deprecato')
                    elif senza_prefisso(n) not in ammessi:
                        riga(n, att, goo, 'solo segnalato: attributo non impostabile dal gestore' +
                             ('' if ammessi else ' (ATTENZIONE: nessun attributo ammesso per il profilo)'))
                    elif 'repeatedEnumValue' in google[n] and not (google[n]['repeatedEnumValue'].get('setValues')
                                                                    or google[n]['repeatedEnumValue'].get('unsetValues')):
                        riga(n, att, goo, 'solo segnalato: valore multiplo vuoto')
                    else:
                        da_scrivere.append((n, att, goo))
                if not da_scrivere:
                    continue
                corpi = [solo_valore(google[n], attuali.get(n)) for n, _, _ in da_scrivere]
                if prova:
                    for n, att, goo in da_scrivere:
                        riga(n, att, goo, 'da accettare')
                    continue
                salva(a.cartella, 'prima', nome, {'profilo': nome, 'nome': titolo,
                                                  'attributi_prima': [attuali[n] for n, _, _ in da_scrivere
                                                                      if n in attuali],
                                                  'scritti_dopo': corpi})
                scrivi_attributi(nome, corpi)
                scritti += 1
                rilettura = per_nome(chiama('GET', f'{INFO}/{nome}/attributes'))
                salva(a.cartella, 'dopo', nome, {'profilo': nome,
                                                 'attributi': [rilettura.get(n) for n, _, _ in da_scrivere]})
                for n, att, goo in da_scrivere:
                    ok = not diversi(rilettura.get(n), google.get(n))
                    riga(n, att, goo, 'accettato' if ok else 'scritto, ma la rilettura è diversa: controllare')
            except ErroreApi as e:
                errori += 1
                riga('errore', '', '', f'ERRORE {e}')
            finally:
                f.flush()
                time.sleep(0.3)

    print(f'Righe in {uscita}. Profili scritti: {scritti}. Errori: {errori}.')
    if scritti:
        print(f'Copie: {a.cartella}/  ripristino: --ripristina={a.cartella} --scrivi')
    sys.exit(1 if errori else 0)


if __name__ == '__main__':
    main()
