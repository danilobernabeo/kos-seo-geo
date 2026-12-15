"""Risposte generate dall'AI (linea C, 15-16/12), nel perimetro approvato dal DPO e scritto nell'offerta:
- solo per domande pratiche (accesso e ricovero, costi e rette, documenti e moduli, contatti, orari, prenotazioni e
  referti), riconosciute da questa regola;
- mai per sintomi, diagnosi, farmaci, terapie e domande di crisi (per la crisi resta il riquadro con il 112);
- solo da un elenco chiuso di pagine per sito (PAGINE): Vertex genera la risposta dai risultati di quelle pagine, con
  il filtro siteSearch, e se nessuna è pertinente non risponde.
Nessun testo nei log, come per la ricerca.
"""
import re
import unicodedata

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
        'dimissioni-protette-cosa-sono-e-come-funzionano', 'invalidita-civile-per-anziani-come-fare-domanda',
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
        'mio-padre-non-riesce-piu-a-gestire-soldi-e-bollette-come-posso-aiutarlo', 'ingresso-in-rsa', 'la-vita-in-residenza',
        'una-giornata-tipo-in-rsa-cosa-aspettarsi', 'assistenza-notturna-in-rsa-come-funziona', 'menu-in-rsa-come-sono-gestiti-i-pasti',
        'quanto-durano-le-cure-domiciliari', 'badante-o-assistente-domiciliare-le-differenze',
        'anni-azzurri-lancia-il-nuovo-servizio-sportello-sociale-per-famiglie-e-caregiver')],
    'kosgroup': [K + p for p in (
        'prenota-online', 'ritiro-referti', 'contattaci', 'convenzioni', 'servizi-e-cure/televisite',
        'news-e-media/approfondimenti/come-richiedere-assistenza-domiciliare-per-anziani')],
}


# Pagine utili ma con contenuto legale o normativo: entrano nell'elenco solo dopo la validazione di KOS.
IN_ATTESA = {'anniazzurri': [A + p for p in (
    'retta-casa-di-riposo-i-figli-sono-obbligati-a-pagarla', 'residenza-anagrafica-in-rsa-si-puo-spostare',
    'legge-104-permessi-e-tutele-per-chi-assiste-un-familiare', 'quanto-costa-una-casa-di-riposo')]}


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
    r'ricoverare ', r'dimissioni protette', r'chi decide', r'requisiti (?:per|di accesso)', r'fare domanda', r'domanda di (?:ingresso|ricovero|accesso|invalidita|assistenza)',
    # costi
    r'cost[oi] ', r'costa(?:no)? ', r'quanto (?:si )?(?:paga|spende|viene)', r'prezz[oi] ', r'rett[ae] ', r'tariff[ae] ', r'pagament[oi] ',
    r'gratuit[oaie] ', r'convenzion[ei] ', r'convenzionat[oaie] ', r'assicurazion[ei] ', r'rimbors[oi] ', r'detrazion[ei] ', r'detraibil',
    r'ticket ', r'ssn ', r'ssr ', r'a carico (?:del|della|dell)', r'regime privat', r'solvent[ei] ', r'integrazione (?:della |delle )?rett',
    # documenti e moduli
    r'modul(?:o|i|istica) (?:per|di|d|da|della|del|ingresso|richiesta) ', r'modulistica', r'document(?:i|o|azione) (?:per|necessar|da|richiest|di ingresso)',
    r'documentazione ', r'certificat[oi] (?:per|di|medico per)', r'impegnativ[ae] ', r'invalidita civile', r'cartella clinica',
    r'(?:ritiro|ritirare|scaricare|consegna) (?:dei |del |i |il )?refert', r'referti online', r'referto online',
    # contatti, orari, prenotazioni
    r'contatti ', r'contattare ', r'contattarvi', r'telefono ', r'numero (?:di )?(?:telefono|verde)', r'e ?mail ', r'indirizzo email',
    r'orari[o]? ', r'prenota', r'televisit', r'come arrivare', r'dove si trova', r'parcheggi[o]? ', r'visite (?:dei |ai )?(?:parenti|familiari)',
    r'sportello ', r'assistenza domiciliare', r'cure domiciliari', r'adi ',
    # argomenti delle pagine aggiunte il 15/12 (vita in residenza, aspetti economici, cure domiciliari)
    r'isee ', r'aiuti economic', r'agevolazion', r'pasti ', r'menu ', r'visite (?:in|nelle|alla) (?:rsa|residenz)',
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
    r'dolor', r'febbre', r'mal di ', r'intervent', r'operazion', r'valori', r'cosa significa', r' e grave', r' e normale',
    r' e contagios', r'devo preoccup', r' mi fa(?:nno)? male',
    # esami e referti da interpretare
    r'refert[oi] (?:di |del |della |dell )?(?:tac|risonanz|esam|analis|ecograf|rx|radiograf|biopsi)', r'esam[ei] del sangue',
    r'colesterol', r'glicemi', r'emoglobin',
    # situazioni personali
    r' (?:ho|ha|abbiamo|hanno) (?:l |un |una |il |la |lo |i |gli |le |dei |delle |mal |problemi|difficolta)',
    r' soffr', r' mi sento', r' mi hanno', r' sono (?:depress|ansios|malat)',
    r'non ho (?:soldi|i soldi|abbastanza)', r'mi spett', r'ho diritto', r'devo pagare', r'sono obbligat', r'posso essere obbligat',
)))


def domanda_pratica(testo):
    """True se la ricerca è una domanda pratica fuori dalle esclusioni (la crisi si controlla prima, a parte)."""
    t = _norm(testo)
    if len(t.split()) < 2:
        return False
    return bool(_PRATICHE.search(t)) and not _ESCLUSE.search(t)


def filtro_pagine(sito):
    return ' OR '.join(f'siteSearch:"{u}"' for u in PAGINE.get(sito, []))


NOMI = {'anniazzurri': 'Anni Azzurri (residenze per anziani e cure domiciliari del Gruppo KOS)',
        'kosgroup': 'Gruppo KOS (riabilitazione, psichiatria, residenze per anziani, poliambulatori)'}


def preambolo(sito):
    return (
        f"Sei il servizio di ricerca del sito di {NOMI[sito]}. Rispondi in italiano, con un tono cortese e semplice, "
        "in non più di quattro frasi, usando solo le informazioni delle pagine fornite. "
        "Rispondi solo a domande pratiche: accesso e ricovero, costi e rette, documenti e moduli, contatti, orari, "
        "prenotazioni e referti. Non dare consigli medici, diagnosi, indicazioni su farmaci o terapie e non valutare "
        "il caso della persona: in quei casi invita a parlarne con il proprio medico o con la struttura. "
        "Non inventare cifre, prezzi, numeri di telefono, indirizzi o tempi: riportali solo se sono scritti nelle "
        "pagine. Per leggi, agevolazioni, importi e diritti riporta le condizioni scritte nella pagina, non dire se "
        "spettano al caso della persona e invita a verificare con INPS, patronato, CAF o Comune; non riportare importi "
        "di prestazioni pubbliche. Se le pagine non contengono la risposta, non rispondere.")


def corpo_risposta(sito, testo):
    """Richiesta al metodo answer di Vertex (servingConfigs/default_search:answer)."""
    return {
        'query': {'text': testo},
        'searchSpec': {'searchParams': {'maxReturnResults': 5, 'filter': filtro_pagine(sito)}},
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


def _ammessa(url, sito):
    u = (url or '').split('#')[0].split('?')[0].rstrip('/')
    return u in {p.rstrip('/') for p in PAGINE.get(sito, [])}


# Sotto questa aderenza complessiva (0-1) la risposta non si mostra; un tratto di testo senza citazione più lungo di
# SCOPERTO_MAX caratteri (non solo punteggiatura o congiunzioni) fa scartare la risposta intera.
ADERENZA_MIN = 0.6
SCOPERTO_MAX = 25


def leggi_risposta(j, sito, senza_marchio=lambda t: t):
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
    if punteggio is not None and float(punteggio) < ADERENZA_MIN:
        return None, 'poco_fondata'
    riferimenti = a.get('references') or []
    testo = a['answerText']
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
            if not _ammessa(url, sito):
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
