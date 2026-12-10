"""Pulizia del testo della ricerca prima che parta verso il motore (scheda del DPO, «La pulizia del testo nel servizio
intermedio»).

Regole fisse, senza intelligenza artificiale: riconoscono la forma di un dato e lo tolgono dal testo. Sono le stesse
regole usate per ripulire le ricerche della prova (scripts/ricerca/pulisci-ricerche.py), applicate qui togliendo il
dato invece di escludere la ricerca. I nomi di persona non si toccano (non distinguibili dai nomi di strutture, luoghi
e medici con una pagina pubblica). Restituisce il testo ripulito e i conteggi per regola, mai il testo tolto.
"""
import re
from collections import Counter

# l'ordine conta: email e codice fiscale prima di telefono e codice, che ne prenderebbero pezzi
REGOLE = [
    ('email', re.compile(r'\S+@\S+|\b[\w.+-]+\s*(?:chiocciola|at)\s*(?:gmail|libero|hotmail|yahoo|alice|virgilio|tiscali|outlook|icloud|live)\b[\w.]*', re.I)),
    ('codice fiscale', re.compile(r'\b[a-z]{6}\s?\d{2}[a-z]\d{2}\s?[a-z]\d{3}[a-z]\b', re.I)),
    ('telefono', re.compile(r'(?:(?:\+|\b00)39[\s.-]?)?(?:\b3\d{2}[\s.-]?\d{3}[\s.-]?\d{3,4}\b|\b0\d{1,3}[\s.-]?\d{5,8}\b)|\b\d{8,}\b')),
    ('data', re.compile(r'\b\d{1,2}[/.-]\d{1,2}[/.-]\d{2,4}\b')),
    # parola di 5 caratteri o più con lettere e almeno due cifre (codici di accesso ai referti, di prenotazione, di
    # pratica: «login rjl54»); una cifra sola non basta («medico7»)
    ('codice', re.compile(r'\b(?=[a-z0-9]*[a-z])(?=(?:[a-z]*\d){2})[a-z0-9]{5,}\b', re.I)),
    ('età', re.compile(r'\b(?:di\s+|ha\s+)?\d{2,3}\s*anni\b|\bclasse\s*(?:19|20)\d\d\b|\bnat[oa]\s+nel\s+(?:19|20)\d\d\b', re.I)),
]

LUNGHEZZA_MASSIMA = 200


def pulisci(testo):
    """Restituisce (testo ripulito, Counter delle regole scattate)."""
    conta = Counter()
    s = (testo or '')[:LUNGHEZZA_MASSIMA]
    s = re.sub(r'[\x00-\x1f\x7f]', ' ', s)
    for nome, rx in REGOLE:
        s, n = rx.subn(' ', s)
        if n:
            conta[nome] += n
    s = re.sub(r'\s{2,}', ' ', s).strip(' ,.;:-')
    return s, conta
