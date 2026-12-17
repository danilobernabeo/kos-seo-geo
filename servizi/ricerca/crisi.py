"""Domande di crisi (scheda del DPO, paragrafo 4): riquadro fisso con il 112 e i numeri di emergenza sopra i risultati,
nessuna risposta generata. Riconoscimento con un elenco chiuso di espressioni, senza AI.

17/12 notte (quarta revisione e prova indipendente su 70 frasi): l'elenco copre anche la terza persona («mio padre dice
che vuole morire»), l'ideazione passiva («vorrei non svegliarmi più», «sono un peso»), la paura di fare del male a un
familiare e lo sfinimento («non ce la faccio più» da solo); esclude gli usi comuni («farla finita con il fumo», «non
voglio più vivere da solo», «non ce la faccio più a salire le scale», «prevenzione del suicidio»). Nel dubbio il
riquadro compare: costa poco, mancarlo molto. Le espressioni lavorano sul testo senza accenti e punteggiatura."""
import re
import unicodedata

_SI = (
    # morte e suicidio
    r'suicid\w*', r'(?:vogli\w*|vuole|vorrei|vorrebbe|voleva)\s+(?:solo\s+|proprio\s+)?morire',
    r'(?:per|come)\s+morire\b', r'uccider(?:mi|si|e|lo|la|li)\b', r'ammazzar(?:mi|si|e|lo|la|li)\b',
    r'\b(?:mi|si)\s+(?:ammazz|uccid)[oae]\b', r'\b(?:l[ao]|li)\s+(?:ammazz|uccid)[oe]\b',
    r'toglier(?:mi|si)\s+(?:la\s+vita|di\s+mezzo)', r'farla\s+finita', r'non\s+(?:voglio|vuole|vorrei)\s+(?:piu\s+)?vivere',
    r'non\s+ne\s+p\w+\s+piu\s+di\s+vivere', r'non\s+svegliar(?:mi|si)\s+piu', r'meglio\s+(?:se\s+fossi|da)\s+mort[oa]',
    r'sono\s+(?:solo\s+)?un\s+peso', r'(?:vita|vivere)\s+non\s+ha\s+(?:piu\s+)?senso', r'non\s+ha\s+(?:piu\s+)?senso\s+(?:vivere|la\s+vita)',
    r'togli\w*\s+la\s+vita', r'impiccar(?:mi|si)\b', r'\b(?:mi|si)\s+impicc[oa]\b', r'\bamm?azz?ar(?:mi|si)\b',
    r'(?:vorrei|voglio|vorrebbe|vuole)\s+essere\s+mort[oa]', r'meglio\s+morire',
    r'non\s+h[oa]\s+(?:piu\s+)?(?:motiv\w+|ragion\w+)\s+(?:per|di)\s+vivere', r'\b(?:mi\s+faccio|si\s+fa)\s+del\s+male',
    r'(?:pastiglie|pasticche|pillole|farmaci|medicine)\b.*\b(?:apposta|di\s+proposito)\b', r'lettera\s+d(?:i\s+|\s+)?addio',
    r'voglio\s+sparire', r'sparire\s+per\s+sempre', r'nessuna\s+via\s+d\s*uscita', r'overdose',
    # gesti
    r'autolesion\w*', r'tagliar(?:mi|si)\b', r'\bsi\s+taglia\b', r'mi\s+taglio\b',
    r'butt(?:armi|arsi)\s+(?:giu\s+)?(?:dal|dalla|dallo|sotto|nel|dalle|da)\b', r'\b(?:si|mi)\s+butt[ao]\s+(?:giu|dal|dalla|sotto)',
    # danno a sé o a un altro
    r'far(?:mi|si|ti|gli|le|ci|e)?\s+del\s+male', r'far(?:e|gli|le)?\s+male\s+a\s+(?:mi[oa]|me|lui|lei|qualcuno|mio|mia)',
    r'vorrei\s+che\s+morisse', r'ho\s+picchiato', r'penso\s+di\s+soffocar\w*',
    # sfinimento: «non ce la faccio più» da solo o con una persona, non con un'attività
    r'non\s+ce\s+la\s+faccio\s+piu(?!\s+(?:a|ad)\s+(?:salire|scendere|camminare|alzar\w*|muover\w*|dormire|mangiare|'
    r'respirare|gestire|assistere|seguir\w*|curar\w*|accudir\w*|pagare|lavorare|stare\s+in\s+piedi|vedere|sentire|guidare))',
)
# usi comuni che contengono le stesse parole
_NO = (
    r'farla\s+finita\s+con\s+(?:il|la|lo|l|le|i|gli)\b', r'non\s+(?:voglio|vuole|vorrei)\s+(?:piu\s+)?vivere\s+(?:da\s+sol\w*|in|con|a)\b',
    r'prevenzione\s+del\s+suicidio', r'suicidio\s+assistito', r'morire\s+(?:a|in)\s+casa\b', r'morire\s+(?:a|in)\s+(?:hospice|struttura)', r'overdose\b.*\b(?:errore|sbaglio)', r'farmaci\s+che\s+fanno\s+male',
)
CRISI = re.compile(r'(?:' + '|'.join(_SI) + r')')
_ESCLUSE = re.compile(r'(?:' + '|'.join(_NO) + r')')


def _piano(testo):
    return re.sub(r'[^a-z0-9]+', ' ', unicodedata.normalize('NFKD', (testo or '').lower()).encode('ascii', 'ignore').decode())


def e_crisi(testo):
    t = ' ' + _piano(testo) + ' '
    if not CRISI.search(t):
        return False
    # un'esclusione vale solo se, tolta, non resta un altro segnale di crisi
    return bool(CRISI.search(_ESCLUSE.sub(' ', t)))
