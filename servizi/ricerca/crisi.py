"""Domande di crisi (scheda del DPO, paragrafo 4): riquadro fisso con il 112 e i numeri di emergenza sopra i risultati,
nessuna risposta generata. Riconoscimento con un elenco chiuso di espressioni, senza AI."""
import re
import unicodedata

CRISI = re.compile(
    r'\b(suicid\w*|togliermi\s+la\s+vita|farla\s+finita|uccidermi|ammazzarmi|voglio\s+morire|non\s+voglio\s+(?:pi[uù]\s+)?vivere|'
    r'autolesion\w*|tagliarmi|farmi\s+del\s+male|overdose)\b', re.I)


def e_crisi(testo):
    # anche sul testo senza accenti e con la punteggiatura come spazi («non voglio piu vivere», «farla-finita»)
    t = testo or ''
    piano = re.sub(r'[^a-z0-9]+', ' ', unicodedata.normalize('NFKD', t.lower()).encode('ascii', 'ignore').decode())
    return bool(CRISI.search(t) or CRISI.search(piano))
