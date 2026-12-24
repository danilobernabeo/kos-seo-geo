"""Risposte generate dall'AI (linea C, 15-16/12), nel perimetro approvato dal DPO e scritto nell'offerta:
- solo per domande pratiche (accesso e ricovero, costi e rette, documenti e moduli, contatti, orari, prenotazioni e
  referti), riconosciute da questa regola;
- mai per sintomi, diagnosi, farmaci, terapie e domande di crisi (per la crisi resta il riquadro con il 112);
- solo da un elenco chiuso di pagine per sito (PAGINE): Vertex genera la risposta dai risultati di quelle pagine, con
  il filtro siteSearch, e se nessuna è pertinente non risponde.
Nessun testo nei log, come per la ricerca.
"""
import re
import json
import unicodedata
from pathlib import Path

A = 'https://anniazzurri.it/'
K = 'https://kosgroup.com/it/'
# Elenco chiuso delle pagine da cui l'AI può rispondere (confermato da Danilo il 15/12). Indirizzi
# esatti delle pagine di produzione; nel filtro di Vertex ogni indirizzo è un siteSearch.
PAGINE = {
    'anniazzurri': [A + p for p in (
        'come-accedere', 'accesso-in-rsa-chi-puo-richiederlo-e-come-funziona', 'chi-decide-il-ricovero-in-una-casa-di-riposo',
        'documentazione', 'le-pratiche-burocratiche', 'come-scegliere',
        'quanto-costa-una-rsa', 'cosa-comprende-la-retta', 'le-convenzioni',
        'ricovero-residenziale-temporaneo', 'ricovero-post-dimissioni-ospedaliere', 'ricovero-residenziale-di-lungodegenza',
        'dimissioni-protette-cosa-sono-e-come-funzionano',
        'cure-e-assistenza-domiciliare', 'come-richiedere-assistenza-domiciliare-per-anziani',
        'assistenza-e-cure-domiciliari-gratuite-con-il-servizio-sanitario',
        'assistenza-e-cure-domiciliari-in-regime-privato', 'sos-caregiver-orientamento-per-assistenza-anziani',
        'contatti',
        # aggiunte del 15/12 (verifica delle 1.146 pagine delle sitemap, confermate da Danilo): costi e aiuti, pratiche e
        # diritti, ingresso e vita in residenza, cure domiciliari, Sportello Sociale. Escluse apposta le notizie
        # superate (green pass 2023), le pagine di valutazione del caso e quelle emotive.
        # Revisione strategica del 15/12 (Fable): tolte aiuti-economici, chi-va-in-casa-di-riposo-perde-indennita-di-
        # accompagnamento, cosa-dice-la-legge-104-… e posso-permettermelo (importi e norme sbagliati o datati, calcolatore
        # con «TOTALE € 0»); sospesa quanto-costa-una-casa-di-riposo (cifra del 2023); in attesa della validazione legale
        # di KOS retta-casa-di-riposo-i-figli-…, residenza-anagrafica-in-rsa-… e legge-104-permessi-e-tutele-… (IN_ATTESA).
        'aspetto-economico',
        'mio-padre-non-riesce-piu-a-gestire-soldi-e-bollette-come-posso-aiutarlo', 'ingresso-in-rsa',
        'una-giornata-tipo-in-rsa-cosa-aspettarsi', 'assistenza-notturna-in-rsa-come-funziona', 'menu-in-rsa-come-sono-gestiti-i-pasti',
        'quanto-durano-le-cure-domiciliari', 'badante-o-assistente-domiciliare-le-differenze',
        'anni-azzurri-lancia-il-nuovo-servizio-sportello-sociale-per-famiglie-e-caregiver')],
        # Pagine regionali (23/12, revisione Fable): NON nell'elenco. domanda_pratica() esclude le ricerche che nominano
        # una regione, quindi servirebbero solo alle domande generiche, dove Vertex prenderebbe le cifre di una regione
        # qualsiasi. Da riprendere con un filtro sulla sola pagina della regione nominata.
    'kosgroup': [K + p for p in (
        'prenota-online', 'ritiro-referti', 'contattaci', 'convenzioni',
        'news-e-media/approfondimenti/come-richiedere-assistenza-domiciliare-per-anziani')],
}


# Pagine utili ma con contenuto legale o normativo: entrano nell'elenco solo dopo la validazione di KOS.
IN_ATTESA = {'anniazzurri': [A + p for p in (
    'retta-casa-di-riposo-i-figli-sono-obbligati-a-pagarla', 'residenza-anagrafica-in-rsa-si-puo-spostare',
    'legge-104-permessi-e-tutele-per-chi-assiste-un-familiare', 'quanto-costa-una-casa-di-riposo',
    # prova del 16/12 e revisione Fable: invalidita-civile superata dalla riforma in vigore ovunque dal 1/1/2027 (da
    # aggiornare); la-vita-in-residenza con le regole delle visite del periodo Covid (da aggiornare)
    'invalidita-civile-per-anziani-come-fare-domanda', 'la-vita-in-residenza')],
    # servizio di psichiatria a distanza, vicino alle domande di crisi, con il nome di una dipendente nella pagina:
    # fuori finché il DPO e KOS non decidono (16/12)
    'kosgroup': [K + 'servizi-e-cure/televisite']}


def _norm(t):
    t = unicodedata.normalize('NFKD', (t or '').lower()).encode('ascii', 'ignore').decode()
    return ' ' + re.sub(r"[^a-z0-9]+", ' ', t).strip() + ' '


# Domande pratiche (revisione indipendente del 15/12): parole intere o radici lunghe, per non prendere «costole»,
# «costipazione», «accesso venoso», «moduli respiratori». Testo normalizzato: minuscolo, senza accenti, spazi.
_PRATICHE = re.compile(r' (?:' + '|'.join((
    # accesso e ricovero
    r'come (?:si )?(?:entra|entrare|accede|accedere|ricovera|ricoverare|inserisce|inserire|iscrive|iscrivere|richiede|richiedere|chiede|chiedere|fa domanda|fare domanda)',
    r'accesso (?:in|alla|alle|al|ai|a|nelle|nella|nei) (?:rsa|residenz|struttur|casa|case|centr|cure|riabilit|servizi)',
    r'accedere (?:a|al|alla|alle|in) ', r'ammission[ei] ', r'ingresso (?:in|alla|nella|nelle) (?:rsa|residenz|struttur|casa|case)',
    r'inseriment[oi] (?:in|nella|nelle) ', r'list[ae] d attesa', r'ricover[oi] (?:in|temporane|di sollievo|post|residenzial|di lungodegenza)',
    r'ricoverare ', r'dimissioni protette', r'chi decide', r'requisiti (?:per|di accesso)', r'fare domanda', r'domanda di (?:ingresso|ricovero|accesso|assistenza)',
    # costi
    r'cost[oi] ', r'costa(?:no)? ', r'quanto (?:si )?(?:paga|spende|viene)', r'prezz[oi] ', r'rett[ae] ', r'tariff[ae] ', r'pagament[oi] ',
    r'gratuit[oaie] ', r'convenzion[ei] ', r'convenzionat[oaie] ', r'assicurazion[ei] ', r'rimbors[oi] ', r'detrazion[ei] ', r'detraibil',
    r'ticket ', r'ssn ', r'ssr ', r'a carico (?:del|della|dell)', r'regime privat', r'solvent[ei] ', r'integrazione (?:della |delle )?rett',
    # documenti e moduli
    r'modul(?:o|i|istica) (?:per|di|d|da|della|del|ingresso|richiesta) ', r'modulistica', r'document(?:i|o|azione) (?:per|necessar|da|richiest|di ingresso)',
    r'documentazione ', r'(?:quali|che) document', r'document[io] (?:serv|occorr|bisogn)', r'certificat[oi] (?:per|di|medico per)', r'impegnativ[ae] ', r'cartella clinica',
    r'(?:ritiro|ritirare|scaricare|consegna) (?:dei |del |i |il )?refert', r'referti online', r'referto online',
    # contatti, orari, prenotazioni
    r'contatti ', r'contattare ', r'contattarvi', r'telefono ', r'numero (?:di )?(?:telefono|verde)', r'e ?mail ', r'indirizzo email',
    r'orari[o]? ', r'prenota', r'televisit', r'come arrivare', r'dove si trova', r'parcheggi[o]? ', r'visite (?:dei |ai )?(?:parenti|familiari)',
    r'sportello ', r'assistenza domiciliare', r'cure domiciliari', r'adi ',
    # argomenti delle pagine aggiunte il 15/12 (vita in residenza, aspetti economici, cure domiciliari)
    r'aiuti economic', r'agevolazion', r'pasti ', r'menu ', r'visite (?:in|nelle|alla) (?:rsa|residenz)',
    r'giornata tipo', r'cosa aspettarsi (?:in|da una) (?:rsa|residenz)', r'assistenza notturna', r'vita in (?:rsa|residenza)', r'badante ', r'amministratore di sostegno',
    r'quanto dur(?:a|ano) (?:le |la |il )?(?:cure domiciliari|assistenza domiciliare|ricovero (?:temporaneo|di sollievo))',
)) + r')')

# Esclusioni (offerta e DPO): sintomi, diagnosi, farmaci, terapie (anche dentro la parola: fisioterapia, psicoterapia,
# chemioterapia), prognosi, interventi, esami e referti da interpretare, situazioni personali. Prevalgono sulle
# pratiche: «quanto costa la psicoterapia» non ha risposta generata. I nomi delle malattie da soli non escludono
# («costi RSA per malati di Alzheimer»), ma con «quanto dura», «cosa aspettarsi» e simili sì.
_ESCLUSE = re.compile('|'.join((
    r'sintom', r'diagnos', r'farmac', r'medicin[ae]? ', r'medicinal', r'pastigl', r'compress', r'dosaggi', r'dosi ', r'posologi',
    r'effetti collateral', r'antidepress', r'psicofarmac', r'ansiolitic', r'antibiotic', r'vaccin', r'integrator', r'vitamin',
    r'terapi', r'terpia', r'tera?pia', r' cur[ae] (?:per|del|dell|della|delle|dei) ', r' come (?:si )?cura', r'curare', r'guari', r'rimedi',
    r'prognos', r'aspettativa di vita', r'quanto vive', r'quanto dura(?!(?:no)? (?:le |la |il )?(?:cure domiciliari|assistenza domiciliare|ricovero (?:temporaneo|di sollievo)))',
    r'cosa aspettars(?!i (?:in|da una) (?:rsa|residenz))', r'cosa succede', r'si muore',
    # orari e regole delle visite dei familiari: dipendono dalla residenza, nessuna pagina generale li regola (17/12)
    r'visit[ae] (?:a |ai |dei |delle |degli )?(?:parenti|familiari|ospiti|anzian)', r'orari[o]? (?:di |delle |per le )?visit',
    r'quando (?:si )?(?:puo|possono|posso) (?:andare a )?(?:visitare|trovare)',
    r'dolor', r'febbre', r'mal di ', r'intervent', r'operazion', r'valori', r'cosa significa', r' e grave', r' e normale',
    r' e contagios', r'devo preoccup', r' mi fa(?:nno)? male',
    # esami e referti da interpretare
    r'refert[oi] (?:di |del |della |dell )?(?:tac|risonanz|esam|analis|ecograf|rx|radiograf|biopsi)', r'esam[ei] del sangue',
    r'colesterol', r'glicemi', r'emoglobin',
    # situazioni personali
    r' (?:ho|ha|abbiamo|hanno) (?:l |un |una |il |la |lo |i |gli |le |dei |delle |mal |problemi|difficolta)',
    r' soffr', r' mi sento', r' mi hanno', r' sono (?:depress|ansios|malat)',
    r'non ho (?:soldi|i soldi|abbastanza)', r'mi spett', r'ho diritto', r'devo pagare', r'sono obbligat', r'posso essere obbligat',
    # temi fiscali (prova del 16/12): fuori finché l'ufficio legale di KOS non valida le pagine
    r'detra', r'deduc', r' 730 ', r'fiscal', r' tasse ', r'irpef', r'dichiarazione dei redditi', r'commercialist',
    # psichiatria e urgenze (seconda prova del 16/12): vicine alle domande di crisi, nessuna risposta generata
    r'psichiatr', r'urgen',
)))

# Nel testo generato (prova del 16/12, revisione Fable): un tema fiscale o un dato del piè di pagina (sede legale, fax,
# capitale sociale, partita IVA) fa scartare la risposta, qualunque sia la domanda.
_TESTO_FISCALE = re.compile(r'detra|deduc|\b730\b|fiscal|irpef', re.I)
_TESTO_PIEDE = re.compile(r'sede legale|\bfax\b|capitale sociale|partita iva|p\. ?iva|codice fiscale|via durini', re.I)


def luogo_o_struttura(testo):
    """True se la ricerca nomina un comune, una provincia, una regione o una struttura: i risultati mostrano già le
    schede, e una risposta generata da pagine generali non deve sembrare valida per quel luogo (prova del 16/12)."""
    from luoghi import trova_luogo  # import tardivo: luoghi carica i dati dei comuni
    t = _norm(testo)
    luogo = trova_luogo(testo)
    if luogo:
        tipo, nome, voci = luogo
        # un comune conta se è capoluogo o se è introdotto da «a», «in», «vicino»...: «amministratore di sostegno» non
        # è Sostegno (BI)
        if tipo != 'comune' or any(v.get('cap') for v in voci) or \
                re.search(r' (?:a|ad|in|vicino a|presso|zona|comune di|provincia di) ' + re.escape(_norm(nome).strip()) + ' ', t):
            return True
    return any(f' {n} ' in t for n in _nomi_strutture())


_NOMI_STRUTTURE = None


def _nomi_strutture():
    """Parte distintiva dei nomi delle strutture («villa reale», «mestre»), senza «residenza anni azzurri», «rsa»..."""
    global _NOMI_STRUTTURE
    if _NOMI_STRUTTURE is None:
        from luoghi import _FRASI_STRUTTURE
        generico = re.compile(r'^(?:residenza anni azzurri|anni azzurri|residenza|rsa|centro diurno|poliambulatorio|'
                              r'casa di cura|centro|istituto|ospedale|clinica|punto prelievi)\s+')
        _NOMI_STRUTTURE = {n for n in (generico.sub('', f).strip() for f in _FRASI_STRUTTURE)
                           if len(n) >= 5 and n not in {'anni azzurri', 'gruppo kos', 'kos'}}
    return _NOMI_STRUTTURE


# Rinvio (17/12, revisione indipendente): per le domande pratiche senza sintesi (scartata, esclusa o fuori perimetro)
# la pagina mostra una riga con il contatto giusto, così l'attesa non finisce nel nulla. Non per le domande cliniche.
_PRATICHE_ALTRE = re.compile(r' (?:cosa (?:devo |bisogna )?portare|disdir|disdett|annullare (?:la |una |l )?(?:visita|prenotazion|appuntament)|'
                             r'spostare (?:la |una |l )?(?:visita|prenotazion|appuntament)|lista d attesa|liste d attesa|tempi d attesa|'
                             r'quanto tempo ci vuole|quanto si aspetta|posto (?:libero|disponibile)|posti (?:liberi|disponibili))')
# forma di domanda pratica (quarta revisione, 17/12 notte: «si può entrare in rsa privatamente…», «si possono portare
# animali?», «serve prenotare?», «non so se è meglio il centro diurno o la rsa»)
_FORMA_DOMANDA = re.compile(r' (?:si puo|si possono|posso|possiamo|come faccio|come fare|serve|servono|bisogna|occorre|'
                            r'devo|e possibile|e meglio|non so se|meglio (?:il|la|lo|un|una)|a chi (?:posso|devo|mi)|'
                            r'chi (?:devo|posso) (?:chiamare|contattare)) ')
_CLINICHE = re.compile(r'sintom|diagnos|farmac|medicin|terapi|dolor|mal di |cura |curare|guari|rimedi|dosaggi|effetti collateral')


# tipo di rinvio (revisione del 17/12 sera): un testo per intento, non lo stesso numero verde per tutto
_RINVII = (('visite', re.compile(r'visit[ae] (?:a |ai |dei |delle |degli )?(?:parenti|familiari|ospiti|anzian)|orari[o]? (?:di |delle |per le )?visit|'
                                 r'(?:posso|possono|puo|si puo) (?:andare a )?(?:visitare|trovare)')),
           ('fiscale', re.compile(r'730|detra|dedu|fiscal|agenzia delle entrate|certificazione (?:delle )?spese')),
           ('disdetta', re.compile(r'disdir|disdett|annullare|spostare')),
           ('ricovero', re.compile(r'cosa (?:devo |bisogna )?portare')))


def rinvio_pratico(testo):
    """Tipo di rinvio per una domanda pratica ('visite', 'fiscale', 'disdetta', 'ricovero' o 'contatti'), '' se non serve."""
    t = ' ' + _norm(testo) + ' '
    if not (_PRATICHE.search(t) or _PRATICHE_ALTRE.search(t) or _FORMA_DOMANDA.search(t)) or _CLINICHE.search(t):
        return ''
    return next((k for k, r in _RINVII if r.search(t)), 'contatti')


def domanda_pratica(testo):
    """True se la ricerca è una domanda pratica fuori dalle esclusioni e senza un luogo o una struttura (la crisi si
    controlla prima, a parte)."""
    t = _norm(testo)
    if len(t.split()) < 2:
        return False
    return bool(_PRATICHE.search(t)) and not _ESCLUSE.search(t) and not luogo_o_struttura(testo)


# Domande sui costi che nominano un luogo (23/12, Danilo: la risposta breve è molto apprezzata dal gruppo di lavoro):
# la risposta si compone dalla sola pagina regionale della regione del luogo (FAQ «Quanto costa una residenza Anni
# Azzurri in <regione>?», generata dalle carte dei servizi) e da «Cosa comprende la retta», mai dalle altre regioni.
_COSTI = re.compile(r' (?:cost[oi]|costa(?:no)?|prezz[oi]|rett[ae]|tariff[ae]|quanto (?:si )?(?:paga|spende|viene)) ')


_STRUTTURA_GENERICA = re.compile(r' (?:rsa|residenz[ae]|cas[ae] di riposo|struttur[ae]|rett[ae]) ')


def rette_senza_luogo(sito, testo):
    """«dove trovo le rette», «quanto costa una rsa» (24/12, call center): la pagina suggerisce di aggiungere il luogo e
    ricorda la carta dei servizi."""
    t = _norm(testo)
    return sito == 'anniazzurri' and bool(_COSTI.search(t) and _STRUTTURA_GENERICA.search(t)) and \
        not _ESCLUSE.search(t) and not luogo_o_struttura(testo)


def testo_per_risposta(testo):
    """Testo da mandare a Vertex. «la più economica» diventa la domanda sui costi della zona: la classifica la fa il
    riquadro sulle cifre delle carte, non l'AI."""
    from luoghi import cerca_economica, trova_luogo
    if not cerca_economica(testo):
        return testo
    luogo = trova_luogo(testo)
    if not luogo:
        return testo
    dove = {'provincia': 'in provincia di ', 'regione': 'in ', 'comune': 'a '}[luogo[0]] + luogo[1]
    return 'quanto costa una rsa ' + dove


def _pagine_regionali(sito):
    try:
        d = json.loads((Path(__file__).parent / 'dati' / 'pagine-zona.json').read_text(encoding='utf-8'))
        return {r: v[0] for r, v in d.get(sito, {}).get('regioni', {}).items()}
    except (OSError, ValueError, KeyError):
        return {}


def pagine_regione(sito, testo):
    """Pagine per la risposta a una domanda sui costi con un comune, una provincia o una regione (non una struttura):
    [pagina regionale, cosa comprende la retta]; [] negli altri casi."""
    if sito != 'anniazzurri':
        return []
    from luoghi import cerca_economica, trova_luogo  # import tardivo: luoghi carica i dati dei comuni
    t = _norm(testo)
    if len(t.split()) < 2 or not (_COSTI.search(t) or cerca_economica(testo)) or _ESCLUSE.search(t) or any(f' {n} ' in t for n in _nomi_strutture()):
        return []
    luogo = trova_luogo(testo)
    if not luogo:
        return []
    tipo, nome, voci = luogo
    if tipo == 'comune' and not any(v.get('cap') for v in voci) and not \
            re.search(r' (?:a|ad|in|vicino a|presso|zona|comune di|provincia di) ' + re.escape(_norm(nome).strip()) + ' ', t):
        return []
    regioni = {v.get('r') for v in voci if v.get('r')}
    url = _pagine_regionali(sito).get(regioni.pop()) if len(regioni) == 1 else None
    return [url, A + 'cosa-comprende-la-retta'] if url else []


def filtro_pagine(sito, pagine=None):
    return ' OR '.join(f'siteSearch:"{u}"' for u in (pagine or PAGINE.get(sito, [])))


NOMI = {'anniazzurri': 'Anni Azzurri (residenze per anziani e cure domiciliari del Gruppo KOS)',
        'kosgroup': 'Gruppo KOS (riabilitazione, psichiatria, residenze per anziani, poliambulatori)'}


def preambolo(sito):
    return (
        f"Sei il servizio di ricerca del sito di {NOMI[sito]}. Rispondi in italiano, con un tono cortese e semplice, "
        "in non più di quattro frasi, usando solo le informazioni delle pagine fornite. "
        "Scrivi in forma impersonale (per esempio «è possibile», «si può»): niente saluti iniziali, niente «Gentile "
        "utente», niente prima persona plurale («il nostro», «vi invitiamo»), non dare del tu né del lei. "
        "Non riportare nomi di persone né i dati del piè di pagina (sede legale, fax, capitale sociale, partita IVA). "
        "Se la pagina limita un servizio, un numero o un orario a una zona, a un periodo o a una data, oppure indica "
        "giorni di chiusura, riporta sempre quella condizione insieme al dato; se elenca più eccezioni o chiusure, "
        "riportale tutte, senza dire che negli altri giorni il servizio è attivo. "
        "Rispondi solo a domande pratiche: accesso e ricovero, costi e rette, documenti e moduli, contatti, orari, "
        "prenotazioni e referti. Non dare consigli medici, diagnosi, indicazioni su farmaci o terapie e non valutare "
        "il caso della persona: in quei casi invita a parlarne con il proprio medico o con la struttura. "
        "Non inventare cifre, prezzi, numeri di telefono, indirizzi o tempi: riportali solo se sono scritti nelle "
        "pagine. Le rette e le regole di accesso valgono per la regione o la residenza indicata nella pagina: riporta "
        "sempre la regione o la residenza insieme alla cifra, e se la domanda non nomina una regione spiega che il costo "
        "dipende dalla regione e dalla residenza. Solo se la domanda riguarda leggi, agevolazioni, importi o diritti: riporta le condizioni scritte nella "
        "pagina, non dire se spettano al caso della persona e invita a verificare con INPS, patronato, CAF o Comune; "
        "non riportare importi di prestazioni pubbliche. Rispondi solo a quello che la domanda chiede, senza aggiungere "
        "frasi su altri argomenti. Se le pagine non contengono la risposta, non rispondere.")


def corpo_risposta(sito, testo, pagine=None):
    """Richiesta al metodo answer di Vertex (servingConfigs/default_search:answer); pagine: elenco ristretto (costi
    con un luogo, pagine_regione)."""
    return {
        'query': {'text': testo},
        'searchSpec': {'searchParams': {'maxReturnResults': 5, 'filter': filtro_pagine(sito, pagine)}},
        'answerGenerationSpec': {
            'modelSpec': {'modelVersion': 'stable'},
            'promptSpec': {'preamble': preambolo(sito)},
            'includeCitations': True,
            'answerLanguageCode': 'it',
            'ignoreAdversarialQuery': True,
            'ignoreNonAnswerSeekingQuery': True,
            'ignoreJailBreakingQuery': True,
            'ignoreLowRelevantContent': True,
        },
        # aderenza alle fonti: filtro alto di Google e punteggio per affermazione (letto in leggi_risposta)
        'groundingSpec': {'filteringLevel': 'FILTERING_LEVEL_HIGH', 'includeGroundingSupports': True},
        'safetySpec': {'enable': True},
        'queryUnderstandingSpec': {'queryRephraserSpec': {'disable': True}},
    }


def _ammessa(url, sito, pagine=None):
    u = (url or '').split('#')[0].split('?')[0].rstrip('/')
    return u in {p.rstrip('/') for p in (pagine or PAGINE.get(sito, []))}


# Sotto questa aderenza complessiva (0-1) la risposta non si mostra; un tratto di testo senza citazione più lungo di
# SCOPERTO_MAX caratteri (non solo punteggiatura o congiunzioni) fa scartare la risposta intera.
ADERENZA_MIN = 0.6
SCOPERTO_MAX = 25


def leggi_risposta(j, sito, senza_marchio=lambda t: t, pagine=None):
    """Dalla risposta di Vertex al formato della pagina. Restituisce (risposta, motivo): risposta None con il motivo
    (registrato nel log, mai testo) se Vertex non ha risposto o se la risposta non è del tutto fondata sulle pagine
    dell'elenco: senza citazioni, con una fonte fuori elenco, con tratti lunghi non citati o con aderenza bassa.
    Le fonti mostrate sono solo quelle citate, numerate nell'ordine di comparsa."""
    a = (j or {}).get('answer') or {}
    if a.get('answerSkippedReasons'):
        return None, 'saltata'
    if a.get('state') not in (None, 'SUCCEEDED') or not a.get('answerText'):
        return None, 'vuota'
    punteggio = a.get('groundingScore')
    if punteggio is None:
        return None, 'senza_aderenza'
    if float(punteggio) < ADERENZA_MIN:
        return None, 'poco_fondata'
    riferimenti = a.get('references') or []
    testo = a['answerText']
    if _TESTO_FISCALE.search(testo):
        return None, 'tema_fiscale'
    if _TESTO_PIEDE.search(testo):
        return None, 'piede_pagina'
    b = testo.encode('utf-8')
    tratti = []
    for c in a.get('citations') or []:
        try:
            inizio, fine = int(c.get('startIndex', 0) or 0), int(c.get('endIndex', 0) or 0)
        except (TypeError, ValueError):
            continue
        rif = []
        for x in c.get('sources') or []:
            try:
                k = int(x.get('referenceId'))
            except (TypeError, ValueError):
                continue
            if 0 <= k < len(riferimenti):
                rif.append(k)
        if 0 <= inizio < fine <= len(b) and rif:
            tratti.append((inizio, fine, rif))
    if not tratti:
        return None, 'senza_citazioni'
    fonti, numero = [], {}
    pezzi, prima = [], 0
    for inizio, fine, rif in sorted(tratti):
        inizio = max(inizio, prima)
        scoperto = b[prima:inizio].decode('utf-8', 'ignore')
        if len(re.sub(r'[\W_]+', '', scoperto)) > SCOPERTO_MAX:
            return None, 'testo_non_citato'
        numeri = []
        for k in rif:
            info = riferimenti[k].get('unstructuredDocumentInfo') or (riferimenti[k].get('chunkInfo') or {}).get('documentMetadata') or {}
            url = info.get('uri', '')
            if not _ammessa(url, sito, pagine):
                return None, 'fonte_fuori_elenco'
            if url not in numero:
                fonti.append({'titolo': senza_marchio(info.get('title', '')) or url, 'url': url})
                numero[url] = len(fonti)
            if numero[url] not in numeri:
                numeri.append(numero[url])
        if fine > inizio:
            pezzi.append({'testo': scoperto + b[inizio:fine].decode('utf-8', 'ignore'), 'fonti': numeri})
        elif pezzi:  # stessa fine di un tratto già letto: si aggiungono solo i numeri
            pezzi[-1]['fonti'] += [n for n in numeri if n not in pezzi[-1]['fonti']]
        prima = max(prima, fine)
    coda = b[prima:].decode('utf-8', 'ignore')
    if len(re.sub(r'[\W_]+', '', coda)) > SCOPERTO_MAX:
        return None, 'testo_non_citato'
    if coda:
        pezzi.append({'testo': coda, 'fonti': []})
    return {'pezzi': pezzi, 'fonti': fonti}, 'generata'
