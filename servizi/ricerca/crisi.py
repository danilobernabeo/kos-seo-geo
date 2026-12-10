"""Domande di crisi (scheda del DPO, paragrafo 4): riquadro fisso con il 112 e i numeri di emergenza sopra i risultati,
nessuna risposta generata. Riconoscimento con un elenco chiuso di espressioni, senza AI."""
import re

CRISI = re.compile(
    r'\b(suicid\w*|togliermi\s+la\s+vita|farla\s+finita|uccidermi|ammazzarmi|voglio\s+morire|non\s+voglio\s+(?:più\s+)?vivere|'
    r'autolesion\w*|tagliarmi|farmi\s+del\s+male|overdose)\b', re.I)


def e_crisi(testo):
    return bool(CRISI.search(testo or ''))
