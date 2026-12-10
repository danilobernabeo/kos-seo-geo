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
    """Parole significative della ricerca (senza parole vuote), ridotte alle prime 5 lettere: «cardiologo» e
    «cardiologia» diventano «cardi»."""
    return [w[:5] for w in normalizza(q).split() if w not in VUOTE and len(w) >= 3]


def in_titolo(q, titolo, url):
    """Vero se tutte le parole significative della ricerca stanno nel titolo o nell'indirizzo della pagina."""
    p = parole(q)
    if not p:
        return False
    campo = ' ' + normalizza(titolo + ' ' + re.sub(r'^https?://[^/]+', '', url or '')) + ' '
    return all(re.search(r'\s' + re.escape(w), campo) for w in p)


# Scorciatoie per le ricerche di navigazione: la pagina giusta in cima; se la ricerca è solo la frase, niente
# pulsanti. Frasi confrontate sulle parole normalizzate.
K = 'https://kosgroup.com/it/'
SCORCIATOIE = {
    'kosgroup': [
        (['contatti', 'contattaci', 'contatto', 'contattare'], [(K + 'contattaci', 'Contattaci')]),
        (['lavora con noi', 'lavorare con voi', 'lavorare in kos', 'lavoro', 'offerte di lavoro', 'posizioni aperte',
          'candidatura', 'candidature', 'curriculum', 'cv'],
         [(K + 'lavorare-in-kos/posizioni-aperte', 'Posizioni aperte'), (K + 'lavorare-in-kos', 'Lavorare in KOS')]),
        (['prenota', 'prenotare', 'prenotazione', 'prenotazioni', 'prenota online', 'prenotare una visita'],
         [(K + 'prenota-online', 'Prenota online')]),
        (['referti', 'referto', 'ritiro referti', 'ritirare referti', 'ritiro referto'],
         [(K + 'ritiro-referti', 'Ritiro referti')]),
        (['codice etico', 'etica', 'compliance', 'whistleblowing', 'modello 231', '231'],
         [(K + 'chi-siamo/governance/etica-e-compliance', 'Etica e compliance')]),
        (['comunicati stampa', 'ufficio stampa', 'comunicato stampa'],
         [(K + 'news-e-media/comunicati-stampa', 'Comunicati stampa')]),
        (['privacy', 'informativa privacy'], [(K + 'privacy', 'Privacy')]),
        (['convenzioni', 'assicurazioni', 'fondi sanitari'], [(K + 'convenzioni', 'Convenzioni')]),
    ],
    'anniazzurri': [
        (['contatti', 'contattaci', 'contatto'], [('https://anniazzurri.it/contatti', 'Contatti')]),
        (['lavora con noi', 'lavoro', 'offerte di lavoro', 'candidatura', 'curriculum', 'cv'],
         [('https://anniazzurri.it/lavora-con-noi', 'Lavora con noi')]),
        (['domande frequenti', 'faq'], [('https://anniazzurri.it/domande-frequenti', 'Domande frequenti')]),
    ],
}


def scorciatoia(sito, q):
    """(pagine da mettere in cima, sola_frase) oppure ([], False)."""
    n = ' ' + normalizza(q) + ' '
    resto_vuoto = lambda frase: not [w for w in n.replace(' ' + frase + ' ', ' ').split() if w not in VUOTE]
    for frasi, pagine in SCORCIATOIE.get(sito, []):
        for f in sorted(frasi, key=len, reverse=True):
            if ' ' + f + ' ' in n:
                return pagine, resto_vuoto(f)
    return [], False
