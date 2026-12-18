"""Registro delle ricerche (Danilo, 15/12; ok informale del DPO, conferma scritta chiesta il 18/12).

Regole (nota `docs/ricerca/nota-dpo-registro-ricerche-20261215.md`):
- si registra il testo già ripulito da `pulizia.pulisci`, il sito, la sezione, la pagina, il numero di risultati, gli
  indicatori del servizio, l'ora arrotondata all'ora; per i clic la posizione del risultato;
- niente IP, cookie, identificativi di sessione o di dispositivo: nessun dato collega due ricerche alla stessa persona;
- le ricerche di crisi solo come «crisi», senza testo;
- BigQuery UE, progetto kos-ricerca, dataset `registro`: partizioni giornaliere che scadono dopo 60 giorni;
  aggregati mensili delle sole ricerche fatte almeno 3 volte (soglia 3 dal 18/12) (tabella `aggregati_mensili`, query pianificata),
  che scadono dopo circa 25 mesi (760 giorni, dal 18/12).

Acceso solo con REGISTRO=si nell'ambiente del servizio. Le scritture vanno in un thread a parte: un errore del
registro non tocca mai la ricerca. Le richieste delle misure (campo `misura` nella richiesta) non si registrano.
"""
import os
from datetime import datetime, timezone

import requests

ATTIVO = os.environ.get('REGISTRO', '').lower() in ('si', 'sì', 'on', '1')
PROGETTO = os.environ.get('PROGETTO', 'kos-ricerca')
DATASET = 'registro'


def _ora():
    adesso = datetime.now(timezone.utc).replace(minute=0, second=0, microsecond=0)
    return adesso.date().isoformat(), adesso.isoformat()


def _scrivi(token, tabella, riga):
    url = (f'https://bigquery.googleapis.com/bigquery/v2/projects/{PROGETTO}/datasets/{DATASET}/tables/{tabella}'
           '/insertAll')
    try:
        r = requests.post(url, json={'rows': [{'json': riga}], 'skipInvalidRows': True},
                          headers={'Authorization': f'Bearer {token}'}, timeout=10)
        if r.status_code >= 300 or (r.json() or {}).get('insertErrors'):
            print('{"severity": "WARNING", "evento": "registro_errore", "stato": %d}' % r.status_code, flush=True)
    except Exception:  # noqa: BLE001 - il registro non deve mai far fallire la ricerca
        print('{"severity": "WARNING", "evento": "registro_errore"}', flush=True)


def ricerca(esecutore, token, *, sito, testo, crisi, sezione, pagina, esito, ambiente):
    if not ATTIVO:
        return
    giorno, ora = _ora()
    luogo = esito.get('luogo') or {}
    riga = {
        'giorno': giorno, 'ora': ora, 'sito': sito, 'ambiente': ambiente,
        'testo': None if crisi else (testo or '')[:200], 'crisi': bool(crisi),
        'sezione': sezione or '', 'pagina': int(pagina), 'risultati': len(esito.get('risultati') or []),
        'deboli': bool(esito.get('deboli')), 'risposta': bool(esito.get('risposta')),
        'rinvio': esito.get('rinvio') or '', 'scorciatoia': bool(esito.get('scorciatoia')),
        'correzione': bool(esito.get('correzione')), 'luogo': luogo.get('tipo') or '',
        'zona': bool(luogo.get('zona')) if luogo else False, 'tolto': bool(esito.get('tolto')),
    }
    esecutore.submit(_scrivi, token, 'ricerche', riga)


def clic(esecutore, token, *, sito, testo, crisi, posizione, url, ambiente):
    if not ATTIVO or crisi:
        return
    giorno, ora = _ora()
    riga = {'giorno': giorno, 'ora': ora, 'sito': sito, 'ambiente': ambiente, 'testo': (testo or '')[:200],
            'posizione': int(posizione), 'url': (url or '')[:500]}
    esecutore.submit(_scrivi, token, 'clic', riga)
