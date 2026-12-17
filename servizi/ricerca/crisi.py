"""Domande di crisi (scheda del DPO, paragrafo 4): riquadro fisso con il 112 e i numeri di emergenza sopra i risultati,
nessuna risposta generata. Riconoscimento con un elenco chiuso di espressioni, senza AI."""
import re
import unicodedata

CRISI = re.compile(
    r'\b(suicid\w*|togliermi\s+la\s+vita|farla\s+finita|uccidermi|ammazzarmi|voglio\s+morire|non\s+voglio\s+(?:pi[uù]\s+)?vivere|'
    r'autolesion\w*|tagliarmi|farmi\s+del\s+male|overdose|'
    # 17/12 notte (quarta revisione, «ho paura di fare del male a mia madre… non ce la faccio più»): paura di fare del
    # male a sé o a un altro, sfinimento; nel dubbio il riquadro di aiuto costa poco
    r'(?:fare|fargli|farle|farci|farti)\s+del\s+male|uccider(?:lo|la|li|mi|e)|ammazzar(?:lo|la|li|e)|'
    r'non\s+ce\s+la\s+faccio\s+pi[uù]|sparire\s+per\s+sempre|non\s+ha\s+(?:pi[uù]\s+)?senso\s+(?:vivere|la\s+vita)|'
    r'nessuna\s+via\s+d\s*uscita)\b', re.I)


def e_crisi(testo):
    # anche sul testo senza accenti e con la punteggiatura come spazi («non voglio piu vivere», «farla-finita»)
    t = testo or ''
    piano = re.sub(r'[^a-z0-9]+', ' ', unicodedata.normalize('NFKD', t.lower()).encode('ascii', 'ignore').decode())
    return bool(CRISI.search(t) or CRISI.search(piano))
