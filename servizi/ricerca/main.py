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
import html
import json
import re
import os
import sys
import threading
from concurrent.futures import ThreadPoolExecutor
import time
from datetime import date

import google.auth
import google.auth.transport.requests
import requests
from flask import Flask, jsonify, request

from crisi import e_crisi
import registro
from pulizia import pulisci
from luoghi import PIU_VICINE, RESIDENZE, aree_cercate, nome_struttura, nomi_nominati, nomina, ordine_struttura, struttura_nominata, pagine_di_zona, strutture_del_comune, strutture_vicine, unita_cercata, zona_della_ricerca
from risposte import corpo_risposta, domanda_pratica, leggi_risposta, pagine_regione, rette_senza_luogo, rinvio_pratico, testo_per_risposta
from testo import copertura, parole, traduci, normalizza, cerca_documenti, corta, in_titolo, nel_titolo_servizio, scorciatoia, senza_marchio, estratto_pulito

PROGETTO = os.environ.get('PROGETTO', 'kos-ricerca')
LOCALITA = os.environ.get('LOCALITA', 'eu')
APP = {'kosgroup': os.environ.get('APP_KOSGROUP', ''), 'anniazzurri': os.environ.get('APP_ANNIAZZURRI', '')}
ORIGINI = {o.strip().rstrip('/') for o in os.environ.get('ORIGINI', '').split(',') if o.strip()}
LIMITE_GIORNO = int(os.environ.get('LIMITE_GIORNO', '3000'))
# interruttore delle risposte generate per sito (revisione del 15/12): RISPOSTE=kosgroup,anniazzurri (predefinito),
# RISPOSTE=anniazzurri per una sola, RISPOSTE=no per spegnerle senza rilasciare il codice
RISPOSTE = {s.strip() for s in os.environ.get('RISPOSTE', 'kosgroup,anniazzurri').split(',') if s.strip()}
RISULTATI_PER_PAGINA = 10
PAGINE_MASSIME = 5
# Pulsanti di filtro (solo kosgroup.com, decisione del 10/12; anniazzurri.it resta senza): sezioni dell'albero delle
# risorse e loro pattern di indirizzo. Il filtro lo fa Vertex (siteSearch), quindi è completo e non limitato ai primi
# risultati. Sezioni verificate sull'albero di produzione il 10/12 (scripts/ricerca/sezioni-albero.php).
K = 'https://kosgroup.com/it/'
SEZIONI = {
    'kosgroup': [
        ('strutture', 'Strutture', [K + 'centri/*', K + 'strutture/*', 'https://anniazzurri.it/residenza-anni-azzurri-*',
                                    'https://anniazzurri.it/centro-diurno-*']),
        ('servizi', 'Servizi e cure', [K + 'servizi-e-cure/*']),
        ('medici', 'Medici', [K + 'chi-siamo/qualita-delle-cure/medici/*']),
        ('news', 'News', [K + 'news-e-media/news/*', K + 'news-e-media/comunicati-stampa/*',
                          K + 'news-e-media/eventi-e-convegni/*']),
        ('approfondimenti', 'Approfondimenti', [K + 'news-e-media/approfondimenti/*']),
        ('video', 'Video', [K + 'news-e-media/video/*']),
        ('convenzioni', 'Convenzioni', [K + 'convenzioni/*']),
        ('documenti', 'Documenti', ['https://kosgroup.com/assets/*']),
    ],
    'anniazzurri': [],
}
# Pesi delle sezioni (prova del 10/12 sulle 64 ricerche, variante scelta da Danilo): boost di Vertex (da -1 a 1) sui
# pattern di indirizzo, applicato solo a «Tutti». Servizi un po' più in alto, video e PDF un po' più in basso; gli
# approfondimenti restano neutri (per «ictus» o «infermiere» la risposta giusta è l'approfondimento). La penalità dei
# PDF non si applica alle ricerche di documenti. "pesi": "no" nella richiesta li toglie (solo per i confronti).
A = 'https://anniazzurri.it/'
PESI = {
    'kosgroup': [([K + 'servizi-e-cure/*'], 0.2), ([K + 'centri/*', K + 'strutture/*'], 0.1),
                 ([K + 'news-e-media/video/*'], -0.1), (['https://kosgroup.com/assets/*'], -0.2)],
    'anniazzurri': [([A + 'assets/*'], -0.4)],
}
PDF = ('https://kosgroup.com/assets/*', A + 'assets/*')
# per decidere quali pulsanti mostrare: sezioni presenti tra i primi risultati molto pertinenti di «Tutti»
RISULTATI_PER_SEZIONI = 25


def pdf_dopo(risultati):
    """I PDF dopo le pagine, a parità di ordine (valutazione del 10/12: «prenotare una visita» dava in cima il PDF di
    una sola struttura)."""
    return sorted(risultati, key=lambda r: r['url'].lower().endswith('.pdf'))


# Ricerche di notizie: per queste news ed eventi restano dove li mette Vertex
CHIEDE_NEWS = re.compile(r'\b(?:news|notizi|novita|event[oi]|convegn|congress|comunicat|stampa|premi[oa]?|inaugur|'
                         r'intervist|webinar|20\d\d)')
# pagine indice e home: come risultato non rispondono a nulla (revisione del 17/12: «News» in quattro ricerche)
INDICI = {'https://anniazzurri.it', 'https://anniazzurri.it/news', 'https://kosgroup.com', 'https://kosgroup.com/it',
          K + 'news-e-media', K + 'news-e-media/news', K + 'news-e-media/approfondimenti', K + 'news-e-media/video'}


def notizie_dopo(sito, q, risultati):
    """Revisione del 17/12 sera (problema 9): su kosgroup.com news, comunicati, eventi e video scendono sotto le altre
    pagine, salvo che la ricerca chieda notizie o che solo una news abbia le parole cercate («bobby solo»). Gli
    approfondimenti restano dove sono (per «ictus» la risposta giusta è spesso l'approfondimento). Su entrambi i siti
    tolte home e pagine indice."""
    if CHIEDE_NEWS.search(normalizza(q)):
        return risultati
    risultati = [r for r in risultati if r['url'].rstrip('/') not in INDICI] or risultati
    if sito != 'kosgroup':
        return risultati
    notizia = lambda r: sezione_di(r['url'], sito) in ('news', 'video')
    passa = lambda r: in_titolo(q, r['titolo'], r['url'], r.get('estratto', ''))
    altre_pertinenti = any(passa(r) for r in risultati if not notizia(r))
    # le news con le parole cercate restano dove sono (terza revisione del 17/12: «DNA: quando serve il ricovero»,
    # «Nuova risonanza magnetica»); scendono solo quelle che non le hanno, se altre pagine le hanno
    return sorted(risultati, key=lambda r: notizia(r) and not passa(r) and altre_pertinenti)


_REGIONALI = re.compile(r'^RSA e Case di Riposo (?:in|nel|nelle|a|in provincia di) ', re.I)


def meno_ripetizioni(q, risultati, massimo=2):
    """Quarta revisione (17/12 notte, «riempitivi»): tra i primi risultati al massimo due pagine dello stesso modello
    (PDF, pagine regionali delle RSA); le altre scendono in coda, nell'ordine di Vertex. Non
    per le ricerche di documenti."""
    if cerca_documenti(q):
        return risultati
    def modello(r):
        if r['url'].lower().split('?')[0].endswith('.pdf'):
            return 'pdf'
        m = _REGIONALI.match(r.get('titolo') or '')
        return m.group(0).lower() if m else ''
    visti, prima, dopo = {}, [], []
    for r in risultati:
        k = modello(r)
        if k:
            visti[k] = visti.get(k, 0) + 1
        (dopo if k and visti[k] > massimo else prima).append(r)
    return prima + dopo


def con_parole_prima(q, risultati):
    """Dentro una sezione, prima le pagine con le parole cercate nel titolo o nell'indirizzo."""
    return sorted(risultati, key=lambda r: not in_titolo(q, r['titolo'], r['url'], r.get('estratto', '')))


def sezione_di(url, sito):
    for chiave, _, pattern in SEZIONI.get(sito, []):
        if any(url.startswith(p.rstrip('*')) for p in pattern):
            return chiave
    return None
HOST = 'https://eu-discoveryengine.googleapis.com' if LOCALITA == 'eu' else 'https://discoveryengine.googleapis.com'

app = Flask(__name__)
_sessione = requests.Session()
_cred = None
_blocco = threading.Lock()
_contatore = {'giorno': None, 'n': 0}
_esecutore = ThreadPoolExecutor(max_workers=8)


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


LAVORO = re.compile(r' (?:lavor[oa]re? (?:con|in|come|per) |offerte di lavoro|lavoro (?:oss|infermier|come|a |in )|cercate (?:oss|infermier|personale|medici|fisioterapist)|assunzion|assumete|candidatur|curriculum|posizioni aperte)')


def senza_aggiunta(correzione, aggiunta, testo):
    """Correzione di Vertex senza le parole aggiunte per la zona (17/12): vuota se resta la ricerca della persona."""
    parole, togli = correzione.split(), aggiunta.split()
    if len(parole) >= len(togli) and [w.lower() for w in parole[-len(togli):]] == togli:
        parole = parole[:-len(togli)]
    c = ' '.join(parole)
    return '' if c.lower() == testo.lower() else c


def cerca_vertex(sito, testo, pagina, percorsi=(), quanti=RISULTATI_PER_PAGINA, soglia='', pesi=False):
    servizio = (f'{HOST}/v1/projects/{PROGETTO}/locations/{LOCALITA}/collections/default_collection/engines/'
                f'{APP[sito]}/servingConfigs/default_search:search')
    corpo = {'query': testo, 'pageSize': quanti, 'offset': (pagina - 1) * RISULTATI_PER_PAGINA,
             'languageCode': 'it', 'spellCorrectionSpec': {'mode': 'AUTO'},
             'contentSearchSpec': {'snippetSpec': {'returnSnippet': True}}}
    if soglia:
        corpo['relevanceThreshold'] = soglia
    if percorsi:
        corpo['filter'] = ' OR '.join(f'siteSearch:"{p}"' for p in percorsi)
    intestazioni = {'Authorization': 'Bearer ' + credenziali(), 'x-goog-user-project': PROGETTO}
    ignorati = False
    if pesi and PESI.get(sito):
        documenti = cerca_documenti(testo)
        corpo['boostSpec'] = {'conditionBoostSpecs': [
            {'condition': ' OR '.join(f'siteSearch:"{p}"' for p in pat), 'boost': b} for pat, b in PESI[sito]
            if not (documenti and set(pat) <= set(PDF))]}
        if not corpo['boostSpec']['conditionBoostSpecs']:
            del corpo['boostSpec']
    r = _sessione.post(servizio, json=corpo, timeout=10, headers=intestazioni)
    if r.status_code == 400 and 'boostSpec' in corpo:
        registra(severity='WARNING', evento='pesi_rifiutati', sito=sito, dettaglio=r.text[:200].replace(testo, '…'))
        del corpo['boostSpec']
        ignorati = True
        r = _sessione.post(servizio, json=corpo, timeout=10, headers=intestazioni)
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
        # se Vertex non dà un estratto, la description della pagina
        meta = ((d.get('pagemap') or {}).get('metatags') or [{}])[0]
        descrizione = meta.get('description') or meta.get('og:description') or ''
        titolo = senza_marchio(d.get('title', ''))
        # regole degli estratti (15/12): testo.estratto_pulito e README, «Estratti dei risultati»
        risultati.append({'titolo': titolo, 'url': d.get('link', ''),
                          'estratto': estratto_pulito(frammenti[0] if frammenti else '', titolo, descrizione, testo)})
    esito = {'risultati': risultati, 'totale': j.get('totalSize', 0), 'correzione': j.get('correctedQuery', '')}
    if ignorati:
        esito['pesi_ignorati'] = True
    return esito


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
    sezioni = {c: pat for c, _, pat in SEZIONI.get(sito, [])}
    sezione = dati.get('sezione') or ''
    if sezione and sezione not in sezioni:
        return jsonify(errore='sezione non valida'), 400
    percorsi = sezioni.get(sezione, [])
    pesi = dati.get('pesi') != 'no'
    originale = str(dati.get('q', ''))
    testo, regole = pulisci(originale)
    crisi = e_crisi(originale)
    esito = {'q': testo, 'tolto': bool(regole), 'crisi': crisi, 'pagina': pagina, 'sezione': sezione,
             'tutte_le_sezioni': [{'chiave': c, 'nome': n} for c, n, _ in SEZIONI.get(sito, [])],
             'risultati': [], 'totale': 0, 'correzione': ''}
    # alla prima pagina di «Tutti» si chiedono più risultati per sapere quali sezioni compaiono: la pagina mostra solo
    # quei pulsanti (elenco dei primi RISULTATI_PER_SEZIONI, non dell'intera ricerca)
    con_sezioni = bool(SEZIONI.get(sito)) and not sezione and pagina == 1
    if not testo:
        registra(evento='ricerca', sito=sito, regole=dict(regole), risultati=0, vuota=True)
        return jsonify(esito)
    # parole chiave inglesi tradotte per la ricerca; il testo mostrato resta quello della persona (17/12 notte)
    tradotto = traduci(testo)
    tradotta = tradotto != testo
    testo = tradotto
    if not entro_il_limite():
        registra(severity='WARNING', evento='limite_giornaliero', sito=sito)
        return jsonify(errore='servizio momentaneamente non disponibile'), 429
    t0 = time.time()
    # Luogo nominato (17/12): le pagine del sito parlano delle province, non dei singoli comuni; a Vertex si manda la
    # ricerca con il nome della provincia aggiunto («rsa pinerolo» → «rsa pinerolo torino»). Il testo mostrato, i
    # controlli sulle parole e la risposta generata usano sempre la ricerca della persona.
    zona_q = None if crisi else zona_della_ricerca(sito, testo)
    q_v = testo + ' ' + zona_q['aggiunta'] if zona_q and zona_q['aggiunta'] else testo
    try:
        # Soglia di pertinenza (prove del 10/12): il menu dei siti è indicizzato e fa trovare quasi ogni pagina per
        # parole come «riabilitazione»; la soglia toglie la coda, ma HIGH fa sparire i nomi propri («gambini»).
        # «Tutti»: senza soglia (l'ordine è già buono). Pulsanti: sezioni con almeno 2 risultati tra i primi 25 con
        # HIGH, o con uno tra i primi 5; se HIGH non dà nulla, sezioni dei primi 10 senza soglia. Le due chiamate
        # partono in parallelo. Sezione: HIGH, se vuota MEDIUM, se vuota senza soglia (così un pulsante nato dal
        # ripiego non apre mai una sezione vuota); solo se anche questa è vuota, «nessun risultato».
        # Pulsanti (valutazioni indipendenti del 10/12: la soglia HIGH non distingue le ricerche di navigazione, il
        # menu fa corrispondere ogni pagina): una sezione ha il pulsante se una sua pagina supera il controllo delle
        # parole (testo.in_titolo) tra i primi 25 risultati HIGH o tra i primi 5 di «Tutti» (unione: HIGH perde i
        # cognomi e a volte la prima news); se nessuna lo supera, lo stesso controllo sui primi 10 di «Tutti»;
        # altrimenti nessun pulsante. Il controllo usa la correzione ortografica di Vertex, quando c'è.
        # Pagina servizio in cima (terza valutazione, 10/12): per le ricerche di una o due parole, se il primo risultato
        # non è già una pagina con le parole nel titolo fuori da news/approfondimenti/video, sale al primo posto la
        # prima pagina «servizi-e-cure» con le parole nel titolo (parkinson, pavimento pelvico, visita fisiatrica).
        if con_sezioni:
            f_tutti = _esecutore.submit(cerca_vertex, sito, q_v, 1, (), RISULTATI_PER_PAGINA, '', pesi)
            f_alti = _esecutore.submit(cerca_vertex, sito, q_v, 1, (), RISULTATI_PER_SEZIONI, 'HIGH')
            esito.update(f_tutti.result())
            try:
                alti = f_alti.result()['risultati']
            except RuntimeError:
                alti = []
                registra(severity='WARNING', evento='pulsanti_senza_soglia', sito=sito)
            parole_q = esito.get('correzione') or testo
            passa = lambda r: in_titolo(parole_q, r['titolo'], r['url'], r.get('estratto', ''))
            presenti = {sezione_di(r['url'], sito) for r in alti + esito['risultati'][:5] if passa(r)}
            if not presenti:
                presenti = {sezione_di(r['url'], sito) for r in esito['risultati'] if passa(r)}
            esito['sezioni'] = [{'chiave': c, 'nome': n} for c, n, _ in SEZIONI[sito] if c in presenti]
            esito['pertinenti'] = bool(presenti)
            ris = esito['risultati']
            primo_ok = bool(ris) and sezione_di(ris[0]['url'], sito) not in ('news', 'approfondimenti', 'video') and \
                in_titolo(parole_q, ris[0]['titolo'], ris[0]['url'])
            if corta(parole_q) and not primo_ok:
                servizio = next((r for r in ris + alti if sezione_di(r['url'], sito) == 'servizi'
                                 and nel_titolo_servizio(parole_q, r['titolo'], r['url'])), None)
                if servizio:
                    u = servizio['url'].rstrip('/')
                    esito['risultati'] = ([servizio] + [x for x in ris if x['url'].rstrip('/') != u])[:RISULTATI_PER_PAGINA]
                    esito['servizio_in_cima'] = True
        elif sezione:
            for soglia in ('HIGH', 'MEDIUM', ''):
                r = cerca_vertex(sito, q_v, pagina, percorsi, RISULTATI_PER_PAGINA, soglia)
                if r['risultati']:
                    break
            r['risultati'] = con_parole_prima(r.get('correzione') or testo, r['risultati'])
            esito.update(r)
            esito['soglia'] = soglia if r['risultati'] else ''
        else:
            esito.update(cerca_vertex(sito, q_v, pagina, (), RISULTATI_PER_PAGINA, '', pesi))
        if q_v != testo and esito.get('correzione'):
            esito['correzione'] = senza_aggiunta(esito['correzione'], zona_q['aggiunta'], testo)
        if not sezione and not cerca_documenti(testo):
            esito['risultati'] = pdf_dopo(esito['risultati'])
        if not sezione and pagina == 1:
            esito['risultati'] = notizie_dopo(sito, esito.get('correzione') or testo, esito['risultati'])
            esito['risultati'] = meno_ripetizioni(testo, esito['risultati'])
        if not sezione:
            if pagina == 1:
                in_cima, sola_frase = scorciatoia(sito, testo)
                if in_cima:
                    url_cima = {u for u, _ in in_cima}
                    esito['risultati'] = [{'titolo': t, 'url': u, 'estratto': ''} for u, t in in_cima] + \
                        [x for x in esito['risultati'] if x['url'].rstrip('/') not in url_cima]
                    esito['risultati'] = esito['risultati'][:RISULTATI_PER_PAGINA]
                    esito['scorciatoia'] = True
                    # la scorciatoia ha già capito la ricerca: niente «Forse cercavi» («cercate infermieri», 17/12)
                    esito['correzione'] = ''
                    if sola_frase:
                        esito['sezioni'] = []
                # Struttura nominata (17/12, «rsa villa clarice»): i risultati che la nominano nel titolo o
                # nell'indirizzo salgono prima degli altri: la scheda, i suoi documenti (carta dei servizi, pieghevole),
                # poi news e altre pagine.
                # nome della struttura anche nella ricerca corretta da Vertex («villa margerita» → «villa margherita»)
                q_nomi = esito.get('correzione') or testo
                nomi = [] if in_cima else nomi_nominati(sito, q_nomi)
                # la correzione di Vertex può rovinare un nome giusto («pgr milano» → «pgt milano»): vale il testo
                # della persona, e il «Forse cercavi» sparisce (revisione del 17/12 sera)
                if not nomi and not in_cima and q_nomi != testo and unita_cercata(q_nomi) in ('', 'residenza'):
                    nomi = nomi_nominati(sito, testo)
                    if nomi:
                        q_nomi = testo
                        esito['correzione'] = ''
                if nomi:
                    ris = esito['risultati']
                    suoi = sorted((x for x in ris if nomina(nomi, x['titolo'], x['url'])),
                                  key=lambda x: ordine_struttura(x['url']))
                    if suoi:
                        esito['risultati'] = suoi + [x for x in ris if x not in suoi]
                        esito['struttura_in_cima'] = True
                # Pagine di zona (17/12, anniazzurri.it): con un luogo nominato e una ricerca di residenze (o del solo
                # luogo), la pagina della provincia e quella della regione salgono in cima; le pagine delle altre zone
                # scendono in fondo («rsa pinerolo»: Torino e Piemonte, non Genova ed Emilia-Romagna).
                # (non quando la ricerca nomina una struttura: «rsa santena» vuole la scheda e i documenti di Santena
                # prima delle pagine di Torino e del Piemonte)
                # ricerche di notizie ed eventi («sanremo in residenza 2026»): niente pagine di zona né riquadro
                notizie = bool(CHIEDE_NEWS.search(normalizza(testo)))
                if zona_q and not in_cima and not nomi and not notizie and \
                        (RESIDENZE in aree_cercate(testo) or zona_q['solo_luogo']):
                    mie, tutte = pagine_di_zona(sito, zona_q)
                    # le pagine di zona parlano di RSA: per hospice, centri diurni e appartamenti non salgono in cima
                    # («centro diurno milano»: prima il centro diurno e «I nostri centri diurni»)
                    if unita_cercata(testo) not in ('', 'residenza'):
                        mie = []
                    if tutte:
                        ris = esito['risultati']
                        per_url = {x['url'].rstrip('/'): x for x in ris}
                        # prima le strutture che stanno proprio nel comune cercato («casa di riposo carmagnola»)
                        nel_comune = strutture_del_comune(sito, zona_q['comune'], testo)
                        # nei capoluoghi («rsa a torino») la pagina della provincia resta prima: copre la città e
                        # l'area, e a Milano le strutture della città sarebbero molte
                        voce = lambda u, t: per_url.get(u) or {'titolo': t, 'url': u, 'estratto': ''}
                        capoluogo = zona_q['comune'] and zona_q['comune'] == zona_q['provincia']
                        prima = list(mie[:1]) if capoluogo else []
                        cima = [voce(u, t) for u, t in prima] + [voce(u, t) for u, t in nel_comune.items()] + \
                            [voce(u, t) for u, t in mie[len(prima):]]
                        url_mie = {u for u, _ in mie} | set(nel_comune)
                        resto = [x for x in ris if x['url'].rstrip('/') not in url_mie]
                        altre = [x for x in resto if x['url'].rstrip('/') in tutte]
                        esito['risultati'] = (cima + [x for x in resto if x['url'].rstrip('/') not in tutte] +
                                              altre)[:RISULTATI_PER_PAGINA]
                        esito['zona_in_cima'] = bool(cima)
                # Luogo nominato (offerta del 10/12): strutture della zona o le più vicine, sopra i risultati. Non per
                # le ricerche di crisi né per le scorciatoie di sola frase. Nel log solo il tipo di luogo.
                # niente riquadro per chi cerca lavoro («cercate infermieri a torino?»: le schede delle residenze non
                # rispondono, la pagina delle candidature sì; 17/12)
                if not crisi and not notizie and not (in_cima and sola_frase) and \
                        not LAVORO.search(' ' + normalizza(testo) + ' '):
                    # struttura cercata per nome (17/12): la sua scheda e la mappa su di lei, al posto della zona
                    luogo = (struttura_nominata(sito, q_nomi) if nomi else None) or \
                        strutture_vicine(sito, esito.get('correzione') or testo)
                    if luogo:
                        esito['luogo'] = luogo
                        # nessuna struttura del tipo cercato in zona (revisione del 17/12 sera, «ospedale provincia
                        # di fermo»): in testa ai risultati le schede delle stesse strutture proposte nel riquadro
                        # solo kosgroup.com: su anniazzurri.it le pagine di zona e regione rispondono meglio
                        # (terza revisione del 17/12, «rsa a sondrio»)
                        if sito == 'kosgroup' and luogo.get('tipo') != 'struttura' and not luogo.get('zona') and \
                                luogo.get('strutture'):
                            prime = luogo['strutture'][:PIU_VICINE]
                            url_p = {x['url'].rstrip('/') for x in prime}
                            per_url = {x['url'].rstrip('/'): x for x in esito['risultati']}
                            esito['risultati'] = ([per_url.get(x['url'].rstrip('/')) or
                                                   {'titolo': x['nome'], 'url': x['url'], 'estratto': ''} for x in prime] +
                                                  [x for x in esito['risultati'] if x['url'].rstrip('/') not in url_p]
                                                  )[:RISULTATI_PER_PAGINA]
                # Risposta generata (15/12, perimetro dell'offerta e del DPO: risposte.py): la pagina la chiede a
                # /risposta solo se qui è segnata come possibile, così i risultati non aspettano l'AI.
                if sito in RISPOSTE and not crisi and (
                        (domanda_pratica(testo) and (not esito.get('correzione') or domanda_pratica(esito['correzione'])))
                        or (pagine_regione(sito, testo) and (not esito.get('correzione') or pagine_regione(sito, esito['correzione'])))):
                    esito['risposta'] = True
                # rette senza un luogo (24/12): la pagina suggerisce come trovarle
                if not crisi and rette_senza_luogo(sito, testo):
                    esito['rette'] = True
                # riga di rinvio al contatto giusto se la sintesi manca (17/12)
                # ma non accanto a un riquadro, che dà già telefoni e orari (revisione del 17/12 sera: a14, k12, a12)
                rinvio = '' if crisi or esito.get('luogo') else rinvio_pratico(testo)
                if rinvio:
                    esito['rinvio'] = rinvio
                # Risultati deboli (terza valutazione, 10/12): ricerca di una o due parole, nessuna scorciatoia e
                # nessuno dei risultati (né dei 25 HIGH, per kosgroup) con le parole nel titolo, nell'indirizzo o
                # nell'estratto: la pagina avvisa che sono solo i risultati più vicini («unisalute», «medicina del
                # lavoro»). Non vale per le domande lunghe, dove le parole non stanno mai tutte nel titolo.
                q_d = esito.get('correzione') or testo
                # Dal 17/12 notte (quarta revisione: «bonus ristrutturazione casa 2027», «investor relations…») anche le
                # ricerche di 3-5 parole che non sono domande: deboli se nessun risultato copre almeno metà delle parole.
                n_p = len(parole(q_d))
                # non per i racconti in prima persona («mia madre non mangia più e non mi riconosce»): le pagine giuste
                # usano altre parole («genitore», «inappetenza»)
                racconto = re.search(r'\b(?:mia|mio|miei|mie|mi|non|ho|sono|abbiamo)\b', normalizza(q_d))
                media = 3 <= n_p <= 5 and not racconto and not domanda_pratica(q_d) and not rinvio_pratico(q_d) and \
                    not crisi and \
                    max((copertura(q_d, x['titolo'], x['url'], x.get('estratto', '')) for x in esito['risultati']),
                        default=0) < 0.5
                if not in_cima and not zona_q and esito['risultati'] and not esito.get('pertinenti') and (media or (
                        corta(q_d) and
                        not any(in_titolo(q_d, x['titolo'], x['url'], x.get('estratto', '')) for x in esito['risultati']))):
                    esito['deboli'] = True
                    # con i pesi una ricerca senza pagine pertinenti porterebbe in cima un servizio qualunque
                    # («unisalute» → «Assistenza stati vegetativi»): si ripete senza pesi
                    if pesi and PESI.get(sito):
                        r0 = cerca_vertex(sito, q_v, 1)
                        esito['risultati'] = r0['risultati'] if cerca_documenti(testo) else pdf_dopo(r0['risultati'])
    except Exception as e:  # noqa: BLE001 - nessun dettaglio verso il browser, nessun testo nei log
        registra(severity='ERROR', evento='errore_motore', sito=sito, tipo=type(e).__name__, dettaglio=str(e)[:40])
        return jsonify(errore='ricerca non disponibile'), 502
    esito.pop('pertinenti', None)
    # pagine delle strutture: nei risultati il nome della struttura, non il <title> scritto per Google (17/12)
    # la «correzione» di una ricerca tradotta dall'inglese è la traduzione: non è un «Forse cercavi» per la persona
    if tradotta:
        esito['correzione'] = ''
    for x in esito.get('risultati') or []:
        x['titolo'] = html.unescape(x.get('titolo') or '')
        n = nome_struttura(sito, x.get('url'))
        if n:
            x['titolo'] = n
    if registro.ATTIVO and not dati.get('misura'):
        registro.ricerca(_esecutore, credenziali(), sito=sito, testo=esito['q'], crisi=crisi, sezione=sezione,
                         pagina=pagina, esito=esito, ambiente='stage' if 'stage.' in origine else 'produzione')
    registra(evento='ricerca', sito=sito, regole=dict(regole), risultati=esito['totale'], pagina=pagina, sezione=sezione, soglia=esito.get('soglia', ''),
             deboli=bool(esito.get('deboli')), luogo=(esito.get('luogo') or {}).get('tipo', ''), pesi=pesi, crisi=crisi,
             risposta=bool(esito.get('risposta')), ms=round((time.time() - t0) * 1000))
    return jsonify(esito)


@app.route('/risposta', methods=['POST', 'OPTIONS'])
def risposta():
    """Risposta generata dall'AI per le domande pratiche, da un elenco chiuso di pagine (risposte.py). Si ripetono i
    controlli della ricerca (origine, pulizia, crisi, domanda pratica, limite): la pagina non può forzarla. Nei log
    solo l'esito e i tempi, mai il testo."""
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
    originale = str(dati.get('q', ''))[:200]
    testo, regole = pulisci(originale)
    # la correzione ortografica di Vertex arriva dalla pagina (da /cerca): deve passare la regola anche lei
    correzione, _ = pulisci(str(dati.get('correzione', ''))[:200])
    # costi con un luogo (23/12): risposta dalla sola pagina della regione; correzione con lo stesso luogo
    pagine = pagine_regione(sito, testo) if not domanda_pratica(testo) else []
    if pagine and correzione and pagine_regione(sito, correzione) != pagine:
        pagine = []
    if sito not in RISPOSTE or not testo or e_crisi(originale) or e_crisi(correzione) or \
            not (pagine or (domanda_pratica(testo) and (not correzione or domanda_pratica(correzione)))):
        registra(evento='risposta', sito=sito, esito='non_prevista')
        return jsonify(risposta=None)
    if not entro_il_limite():
        registra(severity='WARNING', evento='limite_giornaliero', sito=sito)
        return jsonify(errore='servizio momentaneamente non disponibile'), 429
    t0 = time.time()
    servizio = (f'{HOST}/v1/projects/{PROGETTO}/locations/{LOCALITA}/collections/default_collection/engines/'
                f'{APP[sito]}/servingConfigs/default_search:answer')
    try:
        r = _sessione.post(servizio, json=corpo_risposta(sito, testo_per_risposta(testo) if pagine else testo, pagine or None), timeout=25,
                           headers={'Authorization': 'Bearer ' + credenziali(), 'x-goog-user-project': PROGETTO})
        if r.status_code != 200:
            raise RuntimeError(f'vertex {r.status_code}')
        j = r.json()
        esito, motivo = leggi_risposta(j, sito, senza_marchio, pagine or None)
    except Exception as e:  # noqa: BLE001 - nel log solo il tipo e lo stato HTTP, mai messaggi che possano contenere testo
        registra(severity='ERROR', evento='errore_risposta', sito=sito, tipo=type(e).__name__,
                 dettaglio=str(e) if isinstance(e, RuntimeError) else '')
        return jsonify(errore='risposta non disponibile'), 502
    a = j.get('answer') or {}
    registra(evento='risposta', sito=sito, esito=motivo, motivi=[str(m)[:40] for m in (a.get('answerSkippedReasons') or [])][:3],
             aderenza=a.get('groundingScore'), fonti=len(esito['fonti']) if esito else 0,
             # percorsi delle pagine citate (pagine del sito, non testo dell'utente): quali pagine rispondono di più
             pagine=[f['url'].split('://', 1)[-1].split('/', 1)[-1] for f in esito['fonti']] if esito else [],
             ms=round((time.time() - t0) * 1000))
    return jsonify(risposta=esito)


@app.route('/clic', methods=['POST', 'OPTIONS'])
def clic():
    """Clic su un risultato (registro delle ricerche): la pagina lo invia con navigator.sendBeacon, in text/plain."""
    if request.method == 'OPTIONS':
        return ('', 204)
    origine = (request.headers.get('Origin') or '').rstrip('/')
    if ORIGINI and origine not in ORIGINI:
        return ('', 403)
    try:
        dati = json.loads(request.get_data(as_text=True)[:2000] or '{}')
        sito, posizione = dati.get('sito'), int(dati.get('posizione', 0))
    except (ValueError, TypeError):
        return ('', 400)
    if sito not in APP or not 1 <= posizione <= 60 or not registro.ATTIVO:
        return ('', 204)
    originale = str(dati.get('q', ''))[:200]
    testo, _ = pulisci(originale)
    url = str(dati.get('url', ''))
    if not re.match(r'^https://(?:[a-z0-9-]+\.)*(?:kosgroup\.com|anniazzurri\.it|staffroster\.com)/', url):
        url = ''
    registro.clic(_esecutore, credenziali(), sito=sito, testo=testo, crisi=e_crisi(originale), posizione=posizione,
                  url=url, ambiente='stage' if 'stage.' in origine else 'produzione')
    return ('', 204)


@app.route('/salute')
def salute():
    return jsonify(ok=True)


if __name__ == '__main__':
    app.run(host='0.0.0.0', port=int(os.environ.get('PORT', '8080')))
