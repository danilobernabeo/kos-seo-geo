"""Servizio intermedio della ricerca interna di kosgroup.com e anniazzurri.it (linea C).

Il browser non chiama Google: manda la ricerca qui (POST, così il testo non finisce nei log delle richieste di Cloud
Run), il servizio toglie i dati personali riconoscibili (pulizia.py), interroga Vertex AI Search nella regione UE con
l'identità del servizio (nessuna chiave) e restituisce i risultati. Nei log solo sito, numero di risultati, tempi e
conteggi per regola: mai il testo, né originale né ripulito.

Variabili d'ambiente:
  PROGETTO         progetto Google Cloud (kos-ricerca)
  LOCALITA         località di Vertex AI Search (eu)
  APP_KOSGROUP     app di ricerca di kosgroup.com (comprende le schede delle residenze di anniazzurri.it)
  APP_ANNIAZZURRI  app di ricerca di anniazzurri.it
  ORIGINI          origini ammesse, separate da virgola (siti e stage)
  LIMITE_GIORNO    ricerche al giorno per istanza (con le istanze massime di Cloud Run dà il tetto complessivo)
"""
import json
import os
import re
import sys
import threading
import time
from datetime import date

import google.auth
import google.auth.transport.requests
import requests
from flask import Flask, jsonify, request

from crisi import e_crisi
from pulizia import pulisci

PROGETTO = os.environ.get('PROGETTO', 'kos-ricerca')
LOCALITA = os.environ.get('LOCALITA', 'eu')
APP = {'kosgroup': os.environ.get('APP_KOSGROUP', ''), 'anniazzurri': os.environ.get('APP_ANNIAZZURRI', '')}
ORIGINI = {o.strip().rstrip('/') for o in os.environ.get('ORIGINI', '').split(',') if o.strip()}
LIMITE_GIORNO = int(os.environ.get('LIMITE_GIORNO', '3000'))
RISULTATI_PER_PAGINA = 10
PAGINE_MASSIME = 5
# sezioni dei pulsanti di filtro: pattern di indirizzo dei due siti, al massimo 6, filtro fatto da Vertex (siteSearch)
PERCORSO = re.compile(r'^https://(kosgroup\.com|anniazzurri\.it)/[A-Za-z0-9/_.\-]*\*?$')
PERCORSI_MASSIMI = 6
HOST = 'https://eu-discoveryengine.googleapis.com' if LOCALITA == 'eu' else 'https://discoveryengine.googleapis.com'

app = Flask(__name__)
_sessione = requests.Session()
_cred = None
_blocco = threading.Lock()
_contatore = {'giorno': None, 'n': 0}


def registra(**campi):
    """Una riga JSON per Cloud Logging. Mai il testo della ricerca."""
    print(json.dumps({'severity': campi.pop('severity', 'INFO'), **campi}, ensure_ascii=False), file=sys.stdout,
          flush=True)


def credenziali():
    global _cred
    with _blocco:
        if _cred is None:
            _cred, _ = google.auth.default(scopes=['https://www.googleapis.com/auth/cloud-platform'])
        if not _cred.valid:
            _cred.refresh(google.auth.transport.requests.Request())
        return _cred.token


def entro_il_limite():
    with _blocco:
        oggi = date.today()
        if _contatore['giorno'] != oggi:
            _contatore.update(giorno=oggi, n=0)
        _contatore['n'] += 1
        return _contatore['n'] <= LIMITE_GIORNO


def intestazioni_cors(risposta):
    origine = (request.headers.get('Origin') or '').rstrip('/')
    if origine in ORIGINI:
        risposta.headers['Access-Control-Allow-Origin'] = origine
        risposta.headers['Vary'] = 'Origin'
        risposta.headers['Access-Control-Allow-Methods'] = 'POST, OPTIONS'
        risposta.headers['Access-Control-Allow-Headers'] = 'Content-Type'
        risposta.headers['Access-Control-Max-Age'] = '3600'
    risposta.headers['Cache-Control'] = 'no-store'
    risposta.headers['X-Content-Type-Options'] = 'nosniff'
    return risposta


app.after_request(intestazioni_cors)


def cerca_vertex(sito, testo, pagina, percorsi=()):
    servizio = (f'{HOST}/v1/projects/{PROGETTO}/locations/{LOCALITA}/collections/default_collection/engines/'
                f'{APP[sito]}/servingConfigs/default_search:search')
    corpo = {'query': testo, 'pageSize': RISULTATI_PER_PAGINA, 'offset': (pagina - 1) * RISULTATI_PER_PAGINA,
             'languageCode': 'it', 'spellCorrectionSpec': {'mode': 'AUTO'},
             'contentSearchSpec': {'snippetSpec': {'returnSnippet': True}}}
    if percorsi:
        corpo['filter'] = ' OR '.join(f'siteSearch:"{p}"' for p in percorsi)
    r = _sessione.post(servizio, json=corpo, timeout=10,
                       headers={'Authorization': 'Bearer ' + credenziali(), 'x-goog-user-project': PROGETTO})
    if r.status_code != 200:
        # il messaggio d'errore di Vertex non contiene il testo della ricerca, ma per sicurezza si registra solo lo stato
        raise RuntimeError(f'vertex {r.status_code}')
    j = r.json()
    risultati = []
    for x in j.get('results', []):
        d = x.get('document', {}).get('derivedStructData', {})
        # in derivedStructData i nomi dei campi sono in snake_case (snippet_status), non in camelCase
        frammenti = [s.get('snippet', '') for s in d.get('snippets', [])
                     if (s.get('snippet_status') or s.get('snippetStatus')) == 'SUCCESS' and s.get('snippet')]
        # se Vertex non dà un estratto (succede con la ricerca di base sui siti), la description della pagina
        meta = ((d.get('pagemap') or {}).get('metatags') or [{}])[0]
        descrizione = meta.get('description') or meta.get('og:description') or ''
        risultati.append({'titolo': d.get('title', ''), 'url': d.get('link', ''),
                          'estratto': frammenti[0] if frammenti else descrizione[:300]})
    return {'risultati': risultati, 'totale': j.get('totalSize', 0), 'correzione': j.get('correctedQuery', '')}


@app.route('/cerca', methods=['POST', 'OPTIONS'])
def cerca():
    if request.method == 'OPTIONS':
        return ('', 204)
    origine = (request.headers.get('Origin') or '').rstrip('/')
    if ORIGINI and origine not in ORIGINI:
        registra(severity='WARNING', evento='origine_rifiutata')
        return jsonify(errore='origine non ammessa'), 403
    dati = request.get_json(silent=True, force=True) or {}
    sito = dati.get('sito')
    if sito not in APP or not APP[sito]:
        return jsonify(errore='sito non valido'), 400
    try:
        pagina = max(1, min(PAGINE_MASSIME, int(dati.get('pagina', 1))))
    except (TypeError, ValueError):
        pagina = 1
    percorsi = dati.get('percorsi') or []
    if not isinstance(percorsi, list) or len(percorsi) > PERCORSI_MASSIMI or \
            not all(isinstance(p, str) and PERCORSO.match(p) for p in percorsi):
        return jsonify(errore='sezione non valida'), 400
    originale = str(dati.get('q', ''))
    testo, regole = pulisci(originale)
    crisi = e_crisi(originale)
    esito = {'q': testo, 'tolto': bool(regole), 'crisi': crisi, 'pagina': pagina,
             'risultati': [], 'totale': 0, 'correzione': ''}
    if not testo:
        registra(evento='ricerca', sito=sito, regole=dict(regole), risultati=0, vuota=True)
        return jsonify(esito)
    if not entro_il_limite():
        registra(severity='WARNING', evento='limite_giornaliero', sito=sito)
        return jsonify(errore='servizio momentaneamente non disponibile'), 429
    t0 = time.time()
    try:
        esito.update(cerca_vertex(sito, testo, pagina, percorsi))
    except Exception as e:  # noqa: BLE001 - nessun dettaglio verso il browser, nessun testo nei log
        registra(severity='ERROR', evento='errore_motore', sito=sito, tipo=type(e).__name__, dettaglio=str(e)[:40])
        return jsonify(errore='ricerca non disponibile'), 502
    registra(evento='ricerca', sito=sito, regole=dict(regole), risultati=esito['totale'], pagina=pagina, sezione=len(percorsi),
             crisi=crisi, ms=round((time.time() - t0) * 1000))
    return jsonify(esito)


@app.route('/salute')
def salute():
    return jsonify(ok=True)


if __name__ == '__main__':
    app.run(host='0.0.0.0', port=int(os.environ.get('PORT', '8080')))
