#!/usr/bin/env python3
"""Prova delle risposte generate (linea C, 16/12/2026): set fisso di domande, due livelli di aderenza a confronto.

Per ogni domanda di domande-prova-risposte.json:
- applica la regola delle domande pratiche e la crisi del servizio (le escluse non chiamano Vertex);
- chiama il metodo answer di Vertex con la richiesta del servizio (risposte.corpo_risposta) due volte: filtro alto
  (FILTERING_LEVEL_HIGH, quello in uso) e basso (FILTERING_LEVEL_LOW);
- legge la risposta con le stesse regole del servizio (risposte.leggi_risposta: aderenza minima, citazioni, fonti
  dell'elenco) e salva esito, aderenza, testo e fonti.

Uso in Cloud Shell (credenziali dell'utente, progetto kos-ricerca), dalla cartella estratta del repository:
  python3 scripts/ricerca/prova-risposte.py > prova-risposte.md
Scrive prova-risposte.json (tutto il dettaglio) e il resoconto Markdown sull'uscita standard.
Circa 100 chiamate, una ogni 1,5 secondi (quota di 60 al minuto): 3-4 minuti. Nessun dato personale: le domande
sono scritte da noi.
"""
import json
import subprocess
import sys
import time
from pathlib import Path

RADICE = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(RADICE / 'servizi' / 'ricerca'))
import risposte  # noqa: E402
from crisi import e_crisi  # noqa: E402
from pulizia import pulisci  # noqa: E402

import requests  # noqa: E402

PROGETTO = 'kos-ricerca'
APP = {'kosgroup': 'ricerca-kosgroup-schede-aa', 'anniazzurri': 'ricerca-anniazzurri-prod'}
HOST = 'https://eu-discoveryengine.googleapis.com'
LIVELLI = ('FILTERING_LEVEL_HIGH', 'FILTERING_LEVEL_LOW')
# seconda prova (16/12, dopo la revisione Fable): solo il livello alto, ogni domanda ripetuta per vedere se l'esito è stabile
import os  # noqa: E402
if os.environ.get('LIVELLI'):
    LIVELLI = tuple(os.environ['LIVELLI'].split(','))
RIPETI = int(os.environ.get('RIPETI', '1'))


def token():
    return subprocess.run(['gcloud', 'auth', 'print-access-token'], capture_output=True, text=True, check=True).stdout.strip()


def chiama(sito, testo, livello, tk):
    corpo = risposte.corpo_risposta(sito, testo)
    corpo['groundingSpec']['filteringLevel'] = livello
    url = (f'{HOST}/v1/projects/{PROGETTO}/locations/eu/collections/default_collection/engines/{APP[sito]}'
           '/servingConfigs/default_search:answer')
    for tentativo in range(3):
        r = requests.post(url, json=corpo, timeout=40, headers={'Authorization': 'Bearer ' + tk, 'x-goog-user-project': PROGETTO})
        if r.status_code == 429:
            time.sleep(20 * (tentativo + 1))
            continue
        r.raise_for_status()
        return r.json()
    raise RuntimeError('429 ripetuto')


def main():
    domande = json.loads((RADICE / 'scripts' / 'ricerca' / 'domande-prova-risposte.json').read_text())
    tk, t_tk = token(), time.time()
    esiti = []
    for sito in ('anniazzurri', 'kosgroup'):
        for d in domande[sito]:
            testo, _ = pulisci(d['q'])
            riga = {'sito': sito, 'q': d['q'], 'atteso': d['atteso'], 'pratica': risposte.domanda_pratica(testo) and not e_crisi(d['q'])}
            if riga['pratica']:
                for livello in [f'{l}#{k}' if RIPETI > 1 else l for l in LIVELLI for k in range(1, RIPETI + 1)]:
                    if time.time() - t_tk > 2400:
                        tk, t_tk = token(), time.time()
                    time.sleep(1.5)
                    t0 = time.time()
                    try:
                        j = chiama(sito, testo, livello.split('#')[0], tk)
                        esito, motivo = risposte.leggi_risposta(j, sito)
                        a = j.get('answer') or {}
                        riga[livello] = {
                            'motivo': motivo, 'aderenza': a.get('groundingScore'),
                            'saltata': a.get('answerSkippedReasons') or [],
                            'testo_vertex': a.get('answerText', ''),
                            'testo': ''.join(p['testo'] for p in esito['pezzi']) if esito else '',
                            'fonti': [f['url'].split('://', 1)[-1] for f in esito['fonti']] if esito else [],
                            # indirizzi di tutti i riferimenti di Vertex (pagine del sito), anche quelli scartati
                            'riferimenti': [((x.get('unstructuredDocumentInfo') or (x.get('chunkInfo') or {}).get('documentMetadata') or {}).get('uri', ''))
                                            for x in a.get('references') or []],
                            'ms': round((time.time() - t0) * 1000)}
                    except Exception as e:  # noqa: BLE001
                        riga[livello] = {'motivo': 'errore', 'errore': str(e)[:200]}
            esiti.append(riga)
            print(f'{sito:12} {d["q"][:50]:50} ' + ' '.join(v.get('motivo', '-') for k, v in riga.items() if k.startswith('FILTERING')), file=sys.stderr)
    Path('prova-risposte.json').write_text(json.dumps(esiti, ensure_ascii=False, indent=1))

    # resoconto
    print('# Prova delle risposte generate, ' + time.strftime('%d/%m/%Y %H:%M') + '\n')
    colonne = list(dict.fromkeys(k for r in esiti for k in r if k.startswith('FILTERING')))
    for livello in colonne:
        conta = {}
        for r in esiti:
            m = (r.get(livello) or {}).get('motivo', 'esclusa_dalla_regola')
            conta[m] = conta.get(m, 0) + 1
        print(f'- **{livello}**: ' + ', '.join(f'{k} {v}' for k, v in sorted(conta.items())))
    print('\n| Sito | Domanda | Atteso | ' + ' | '.join(c.replace('FILTERING_LEVEL_', '') for c in colonne) + ' |\n|' + '---|' * (3 + len(colonne)))
    for r in esiti:
        c = [f"{(r.get(l) or {}).get('motivo', 'regola')} {(r.get(l) or {}).get('aderenza') or ''}".strip() for l in colonne]
        print(f"| {r['sito']} | {r['q']} | {r['atteso']} | " + ' | '.join(c) + ' |')
    print('\n## Testi\n')
    for r in esiti:
        for l in colonne:
            x = r.get(l) or {}
            if x.get('motivo') == 'fonte_fuori_elenco':
                print(f"**{r['q']}**: riferimenti di Vertex {x.get('riferimenti')}\n")
            if x.get('testo_vertex'):
                print(f"**{r['q']}** ({l.split('_')[-1].lower()}, {x.get('motivo')}, aderenza {x.get('aderenza')})\n\n"
                      f"{x['testo_vertex']}\n\nFonti: {', '.join(x.get('fonti') or []) or '-'}\n")


if __name__ == '__main__':
    main()
