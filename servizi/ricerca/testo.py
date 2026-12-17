"""Confronti sul testo per correggere i risultati di Vertex (valutazione indipendente del 10/12).

Il menu dei siti è indicizzato: per Vertex quasi ogni pagina contiene «riabilitazione», «cardiologia», «lavora con noi».
Il controllo delle parole guarda solo titolo e indirizzo della pagina, dove il menu non c'è.
"""
import re
import unicodedata

VUOTE = set('''a ad al alla alle allo agli ai all che chi ci come con cosa d da dal dalla dalle dei del della delle dello
degli di e ed gli i il in la le lo nel nella nelle nei negli o per quale quali quando su sul sulla sui tra fra un una uno
qual quale mi si ti vi ne non piu più mio mia miei mie suo sua dove posso possono devo voglio vorrei informazioni info'''.split())


def normalizza(s):
    s = unicodedata.normalize('NFKD', str(s or '').lower())
    s = ''.join(c for c in s if not unicodedata.combining(c))
    return re.sub(r'[^a-z0-9]+', ' ', s).strip()


def parole(q):
    """Parole significative della ricerca (senza parole vuote, almeno 3 lettere). Le parole lunghe (8 lettere o più)
    si confrontano sulla radice di 6 lettere («cardiologo» e «cardiologia» → «cardio»); le altre per intero, così
    «villalba» non diventa «villa» e «infermiere» non trova «inferiore»."""
    out = []
    for w in normalizza(q).split():
        if w in VUOTE or len(w) < 3:
            continue
        out.append((w[:6], True) if len(w) >= 8 else (w, False))
    return out


# parti fisse degli indirizzi delle sezioni: non contano come parole della pagina («servizi», «medici», «news»...)
FISSE = re.compile(r'^/?(it/)?(centri|strutture|servizi-e-cure|convenzioni|chi-siamo/qualita-delle-cure/medici|'
                   r'news-e-media/(news|approfondimenti|video|comunicati-stampa|eventi-e-convegni)(/\d{4})?|'
                   r'assets/doc/strutture)/')


def _campo(testo):
    return ' ' + normalizza(testo) + ' '


def _contiene(campo, parola):
    w, radice = parola
    return re.search(r'\s' + re.escape(w) + ('' if radice else r'\s'), campo) is not None


def copertura(q, titolo, url, estratto=''):
    """Quota delle parole significative della ricerca presenti in titolo, indirizzo o estratto (0-1)."""
    p = parole(q)
    if not p:
        return 0
    percorso = FISSE.sub('', re.sub(r'^https?://[^/]+', '', url or ''))
    tutto = _campo(titolo + ' ' + percorso + ' ' + re.sub(r'<[^>]*>', ' ', estratto or ''))
    return sum(1 for w in p if _contiene(tutto, w)) / len(p)


def in_titolo(q, titolo, url, estratto=''):
    """Vero se la pagina risponde alle parole della ricerca guardando dove il menu non c'è: tutte le parole nel titolo
    o nell'indirizzo (senza le parti fisse della sezione); per le ricerche di più parole basta che almeno una stia nel
    titolo o nell'indirizzo e tutte nel titolo, nell'indirizzo o nell'estratto («psichiatria vicenza»)."""
    p = parole(q)
    if not p:
        return False
    percorso = FISSE.sub('', re.sub(r'^https?://[^/]+', '', url or ''))
    alto = _campo(titolo + ' ' + percorso)
    if all(_contiene(alto, w) for w in p):
        return True
    if len(p) >= 2 and any(_contiene(alto, w) for w in p):
        tutto = _campo(titolo + ' ' + percorso + ' ' + re.sub(r'<[^>]*>', ' ', estratto or ''))
        return all(_contiene(tutto, w) for w in p)
    return False


# parole generiche che non devono stare nel titolo di una pagina servizio per portarla in cima
# («visita fisiatrica» → pagina «Fisiatria»)
GENERICHE = {'visita', 'visite', 'esame', 'esami', 'cura', 'cure', 'terapia', 'terapie', 'trattamento', 'trattamenti',
             'servizio', 'servizi', 'centro', 'centri', 'prestazione', 'prestazioni'}


def nel_titolo_servizio(q, titolo, url):
    """Vero se tutte le parole non generiche della ricerca stanno nel titolo o nell'indirizzo della pagina servizio."""
    p = [w for w in parole(q) if w[0] not in GENERICHE]
    if not p:
        return False
    alto = _campo(titolo + ' ' + FISSE.sub('', re.sub(r'^https?://[^/]+', '', url or '')))
    return all(_contiene(alto, w) for w in p)


def corta(q):
    """Ricerca di una o due parole significative."""
    return 0 < len(parole(q)) <= 2


# ricerche di documenti: i PDF restano dove li mette Vertex
DOCUMENTI = re.compile(r'\b(carta dei servizi|carte dei servizi|bilanci?o?|modul[oi]|relazion[ei]|pdf|regolament[oi]|'
                       r'brochure|pieghevol[ei]|guida|documento|documenti|modello 231)\b')


def cerca_documenti(q):
    return bool(DOCUMENTI.search(normalizza(q)))


# Scorciatoie per le ricerche di navigazione: la pagina giusta in cima; se la ricerca è solo la frase, niente
# pulsanti. Frasi confrontate sulle parole normalizzate.
K = 'https://kosgroup.com/it/'
SCORCIATOIE = {
    'kosgroup': [
        (['contatti', 'contattaci', '=contatto', '=contattare'], [(K + 'contattaci', 'Contattaci')]),
        (['lavora con noi', 'lavorare con voi', 'lavorare in kos', '=lavoro', 'offerte di lavoro', 'posizioni aperte',
          '=candidatura', '=candidature', '=curriculum', '=cv', 'inviare curriculum', 'invio curriculum',
          'candidatura spontanea', 'candidature spontanee'],
         [(K + 'lavorare-in-kos/posizioni-aperte', 'Posizioni aperte'), (K + 'lavorare-in-kos', 'Lavorare in KOS')]),
        (['prenota', 'prenotare', 'prenotazione', 'prenotazioni', 'prenota online', 'prenotare una visita'],
         [(K + 'prenota-online', 'Prenota online')]),
        (['referti', 'referto', 'ritiro referti', 'ritirare referti', 'ritiro referto'],
         [(K + 'ritiro-referti', 'Ritiro referti')]),
        (['codice etico', '=etica', '=compliance', 'whistleblowing', 'modello 231', '=231'],
         [(K + 'chi-siamo/governance/etica-e-compliance', 'Etica e compliance')]),
        (['comunicati stampa', 'ufficio stampa', 'comunicato stampa'],
         [(K + 'news-e-media/comunicati-stampa', 'Comunicati stampa')]),
        (['=privacy', 'informativa privacy'], [(K + 'privacy', 'Privacy')]),
        (['convenzioni', 'assicurazioni', 'fondi sanitari'], [(K + 'convenzioni', 'Convenzioni')]),
        # area riservata ai dipendenti (link esterno del menu, 17/12: «area dipendenti busta paga» dava pagine a caso)
        (['area dipendenti', 'busta paga', 'buste paga', 'cedolino', 'cedolini', '=dipendenti', 'staffroster',
          'area riservata dipendenti', 'portale dipendenti'],
         [('https://kos.staffroster.com/page/Login', 'Area dipendenti')]),
    ],
    'anniazzurri': [
        (['contatti', 'contattaci', 'contatto'], [('https://anniazzurri.it/contatti', 'Contatti')]),
        (['lavora con noi', '=lavoro', 'offerte di lavoro', '=candidatura', '=curriculum', '=cv', 'lavoro oss',
          'lavoro infermiere', 'lavoro infermieri', 'cercate oss', 'cercate infermieri', 'cercate personale', 'assunzioni',
          'assumete', 'lavorare con voi', 'inviare curriculum', 'invio curriculum'],
         [('https://anniazzurri.it/lavora-con-noi', 'Lavora con noi')]),
        (['domande frequenti', 'faq'], [('https://anniazzurri.it/domande-frequenti', 'Domande frequenti')]),
    ],
}


def scorciatoia(sito, q):
    """(pagine da mettere in cima, sola_frase) oppure ([], False). Le frasi con «=» valgono solo come ricerca intera
    («lavoro» sì, «medicina del lavoro» no)."""
    n = ' ' + normalizza(q) + ' '
    # chi chiede se serve prenotare non vuole il modulo di prenotazione (quarta revisione, 17/12 notte)
    if re.search(r' (?:serve|servono|bisogna|occorre|devo|e necessari[ao]|obbligatori[ao]) (?:\w+ )?prenot', n):
        return [], False
    resto_vuoto = lambda frase: not [w for w in n.replace(' ' + frase + ' ', ' ').split() if w not in VUOTE]
    for frasi, pagine in SCORCIATOIE.get(sito, []):
        for f in sorted(frasi, key=len, reverse=True):
            intera = f.startswith('=')
            f = f.lstrip('=')
            if ' ' + f + ' ' in n and (not intera or resto_vuoto(f)):
                return pagine, resto_vuoto(f)
    return [], False


# suffisso del marchio in fondo al titolo delle pagine («… | KOS», «… | Gruppo KOS», «… - Anni Azzurri»): nei risultati
# della ricerca nel sito è ridondante (14/12). Si toglie solo se resta un titolo.
_MARCHIO = re.compile(r'\s*[|\-–—]\s*(?:Gruppo\s+)?(?:KOS(?:\s+Group)?|Anni\s+Azzurri)\s*$', re.I)


def senza_marchio(titolo):
    pulito = _MARCHIO.sub('', titolo or '').strip()
    return pulito or (titolo or '')


# --- Estratti dei risultati (15/12) ----------------------------------------------------------------------------------
# Regole (riportate in README, «Estratti dei risultati»):
# 1. l'estratto di Vertex resta la prima scelta: è costruito sulla ricerca e mostra perché la pagina è uscita;
# 2. se è un elenco di frammenti (2 o più separatori «·» o «•», di solito le parole in grassetto della pagina), si
#    tolgono i frammenti ripetuti (senza distinguere maiuscole, accenti e grassetti) e quelli con tutte le parole
#    significative già nel titolo;
# 3. se dopo la pulizia resta meno di MINIMO_FRAMMENTI caratteri di testo, si usa la meta description della pagina,
#    con le parole cercate in grassetto; senza description resta l'estratto ripulito (o quello di Vertex, se vuoto);
# 4. senza estratto di Vertex: la meta description, troncata a 300 caratteri, con le parole cercate in grassetto;
# 5. la description si scrive sempre con i caratteri HTML neutralizzati (l'estratto di Vertex arriva già come HTML).
SEPARATORI = re.compile(r'\s*(?:·|•|&middot;|&bull;|&#183;|&#8226;)\s*')
MINIMO_FRAMMENTI = 40


def _solo_testo(html):
    return re.sub(r'<[^>]+>', '', html or '').replace('&nbsp;', ' ').strip()


def evidenzia(testo, q, massimo=300):
    """Testo semplice -> HTML con le parole della ricerca in <b> (stesso criterio di parole(): radice per le lunghe)."""
    import html as _html
    t = (testo or '')[:massimo]
    sicuro = _html.escape(t)
    for radice, lunga in parole(q):
        modello = r'\b(' + re.escape(radice) + (r'\w*' if lunga else '') + r')\b'
        sicuro = re.sub(modello, r'<b>\1</b>', sicuro, flags=re.I)
    return sicuro


def senza_grassetti_vuoti(html):
    """Toglie il grassetto di Vertex dalle parole vuote (articoli, preposizioni: «una», «la», «di»…) e dalle parole di
    meno di 3 lettere; resta sulle parole significative («costa», «rsa», «casa di riposo»). Segnalazione del 16/12."""
    vuota = lambda w: (lambda n: not n or n in VUOTE or len(n) < 3)(normalizza(w))

    def sostituisci(m):
        # Vertex evidenzia anche frasi («quanto costa una», «la casa di riposo»): le parole vuote all'inizio e alla
        # fine della frase escono dal grassetto, quelle in mezzo restano («casa di riposo»)
        pezzi = re.split(r'(\s+)', m.group(1))
        parole_i = [i for i, p in enumerate(pezzi) if p.strip()]
        piene = [i for i in parole_i if not vuota(pezzi[i])]
        if not piene:
            return m.group(1)
        a, z = piene[0], piene[-1]
        return ''.join(pezzi[:a]) + '<b>' + ''.join(pezzi[a:z + 1]) + '</b>' + ''.join(pezzi[z + 1:])
    return re.sub(r'<b>([^<]*)</b>', sostituisci, html or '')


def estratto_pulito(estratto, titolo, descrizione, q):
    if not estratto:
        return evidenzia(descrizione, q) if descrizione else ''
    estratto = senza_grassetti_vuoti(estratto)
    # briciole della pagina in testa all'estratto («Home|Servizi e cure|Riabilitazione|Riabilitazione neurologica. …»,
    # kosgroup.com, 17/12): si tolgono fino alla prima frase
    if _solo_testo(estratto).lstrip().startswith('Home|'):
        senza = re.sub(r'^\s*Home\|(?:[^|]*\|)*[^.|]*\.\s*', '', estratto, count=1)
        if _solo_testo(senza).strip():
            estratto = senza
    if len(SEPARATORI.findall(estratto)) < 2:
        return estratto
    puntini = bool(re.search(r'(?:\.\.\.|…)\s*$', _solo_testo(estratto)))
    titolo_n = normalizza(titolo)
    visti, tenuti = set(), []
    for f in SEPARATORI.split(estratto):
        f = re.sub(r'\s*(?:\.\.\.|…)\s*$', '', f).strip()
        n = normalizza(_solo_testo(f))
        # «già nel titolo»: tutte le parole significative del frammento compaiono nel titolo
        if not n or n in visti or set(n.split()) - VUOTE <= set(titolo_n.split()):
            continue
        visti.add(n)
        tenuti.append(f)
    testo = sum(len(_solo_testo(f)) for f in tenuti)
    if testo < MINIMO_FRAMMENTI and descrizione:
        return evidenzia(descrizione, q)
    if not tenuti:
        return estratto
    return ' · '.join(tenuti) + (' …' if puntini else '')



# Ricerche in inglese (quarta revisione, 17/12 notte: «respite care for elderly parent italy short stay», «investor
# relations bond prospectus», «stroke rehabilitation center italy»): i siti sono in italiano, quindi le parole chiave
# si traducono prima di cercare. Si traduce solo se la ricerca è chiaramente inglese (almeno due parole dell'elenco o
# una parola inglese di servizio come «for», «near», «the»).
_INGLESE = [  # dalle frasi più lunghe
    ('investor relations', 'area investitori'), ('nursing homes', 'rsa'), ('nursing home', 'rsa'),
    ('care homes', 'case di riposo'), ('care home', 'casa di riposo'), ('retirement home', 'casa di riposo'),
    ('respite care', 'ricovero di sollievo'), ('short stay', 'ricovero temporaneo'), ('day care', 'centro diurno'),
    ('home care', 'assistenza domiciliare'), ('blood test', 'prelievo'), ('eating disorders', 'disturbi alimentari'),
    ('elderly', 'anziani'), ('rehabilitation', 'riabilitazione'), ('rehab', 'riabilitazione'), ('stroke', 'ictus'),
    ('hospital', 'ospedale'), ('clinic', 'clinica'), ('psychiatric', 'psichiatria'), ('psychiatry', 'psichiatria'),
    ('dementia', 'demenza'), ('prices', 'costi'), ('price', 'costi'), ('costs', 'costi'), ('cost', 'costi'),
    ('fees', 'costi'), ('investors', 'investitori'), ('bond', 'prestito obbligazionario'), ('bonds', 'prestito obbligazionario'),
    ('prospectus', ''), ('careers', 'lavora con noi'), ('jobs', 'lavora con noi'), ('job', 'lavora con noi'),
    ('physiotherapy', 'fisioterapia'), ('dentist', 'dentista'), ('dental', 'dentale'), ('parent', ''), ('italy', ''),
    ('center', ''), ('centre', ''), ('near', ''), ('for', ''), ('the', ''), ('of', ''), ('in', ''), ('and', ''),
    ('with', ''), ('best', ''),
]
_SEGNALI_INGLESI = {'for', 'near', 'the', 'of', 'and', 'with'}


def traduci(q):
    """La ricerca con le parole chiave in italiano, se è in inglese; altrimenti com'è."""
    n = ' ' + normalizza(q) + ' '
    parole = set(n.split())
    chiavi = [(e, i) for e, i in _INGLESE if f' {e} ' in n]
    utili = [e for e, i in chiavi if i]
    # basta anche una sola espressione inglese di più parole («nursing home milan», «home care»)
    if not (len(utili) >= 2 or (utili and parole & _SEGNALI_INGLESI) or any(' ' in e for e in utili)):
        return q
    for e, i in chiavi:
        n = n.replace(f' {e} ', f' {i} ' if i else ' ')
    return ' '.join(n.split()) or q
