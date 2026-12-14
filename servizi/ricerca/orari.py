"""Orari di oggi di una struttura, per le schede del riquadro dei luoghi (linea C, 14/12/2026).

Stessi formati delle TV str.* (e dello snippet seoSchema):
- str.orari, una riga per gruppo di giorni: «Mo-Fr 08:00-20:00», «Sa 08:00-12:00», «Mo,We 09:00-13:00,14:00-18:00»;
- str.orari_speciali, una riga per data o periodo: «2026-12-25 chiuso», «2026-12-24 08:00-12:00»,
  «2026-08-10/2026-08-21 chiuso».
Un giorno senza righe negli orari normali è chiuso solo se la struttura ha orari per altri giorni; senza orari, nessuna
indicazione. Gli orari speciali vincono su quelli normali.
"""
import datetime
import re
from zoneinfo import ZoneInfo

ROMA = ZoneInfo('Europe/Rome')
GIORNI = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su']
_FASCIA = r'\d{1,2}:\d{2}\s*-\s*\d{1,2}:\d{2}'
_RIGA = re.compile(rf'^([A-Za-z,\- ]+?)\s+({_FASCIA}(?:\s*,\s*{_FASCIA})*)$')
_SPECIALE = re.compile(rf'^(\d{{4}}-\d{{2}}-\d{{2}})(?:/(\d{{4}}-\d{{2}}-\d{{2}}))?\s+(chiuso|closed|({_FASCIA}))$', re.I)


def _righe(testo):
    return [r.strip() for r in re.split(r'[\r\n⏎]+', testo or '') if r.strip()]


def _fasce(testo):
    out = []
    for f in re.split(r'\s*,\s*', testo):
        da, a = (x.strip() for x in f.split('-'))
        out.append((da.zfill(5), a.zfill(5)))
    return out


def _giorni(testo):
    giorni = set()
    for parte in re.split(r'\s*,\s*', testo.strip()):
        estremi = [x.strip().capitalize() for x in parte.split('-')]
        if any(e not in GIORNI for e in estremi):
            continue
        a = GIORNI.index(estremi[0])
        b = GIORNI.index(estremi[-1])
        if b >= a:
            giorni.update(range(a, b + 1))
    return giorni


def _testo(fasce):
    if fasce == [('00:00', '23:59')] or fasce == [('00:00', '24:00')]:
        return 'aperto 24 ore'
    return ', '.join(f'{int(da[:2])}:{da[3:]}-{int(a[:2])}:{a[3:]}' for da, a in fasce)


def oggi(orari, speciali='', adesso=None):
    """Testo per «Oggi: …» («8:00-20:00», «chiuso», «aperto 24 ore») oppure '' se non si sa."""
    adesso = adesso or datetime.datetime.now(ROMA)
    data = adesso.date()
    for r in _righe(speciali):
        m = _SPECIALE.match(r)
        if not m:
            continue
        inizio = datetime.date.fromisoformat(m.group(1))
        fine = datetime.date.fromisoformat(m.group(2) or m.group(1))
        if inizio <= data <= fine:
            return 'chiuso' if not m.group(4) else _testo(_fasce(m.group(4)))
    fasce_oggi, trovate = [], False
    for r in _righe(orari):
        m = _RIGA.match(r)
        if not m:
            continue
        trovate = True
        if adesso.weekday() in _giorni(m.group(1)):
            fasce_oggi += _fasce(m.group(2))
    if fasce_oggi:
        return _testo(sorted(fasce_oggi))
    return 'chiuso' if trovate else ''
