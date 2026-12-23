#!/usr/bin/env python3
"""Rette dalle carte dei servizi delle residenze Anni Azzurri (linea C, 23/12/2026). SOLA LETTURA di PDF pubblici.

Per ogni residenza di anniazzurri.it (servizi/ricerca/dati/strutture.json) apre la scheda, trova il PDF «Carta dei
servizi», ne estrae il capitolo 9 «Aspetti economici» e in particolare:
- 9.x «Tariffe giornaliere in vigore…»: testo grezzo, cifre in euro, supplemento per la camera singola;
- 9.x «La retta comprende» e «La retta non comprende»: testo, per capire se è uniforme fra le residenze.

Uscita (dati pubblici, nessun dato personale), nella cartella indicata (default docs/ricerca/rette/):
- rette-carte-AAAAMMGG.json: una voce per residenza;
- rette-carte-AAAAMMGG.md: tabella per controllo umano e riepilogo per regione.
Le cifre vanno sempre ricontrollate sulla tabella grezza: la classificazione privato/convenzionato è automatica.

Uso: python3 scripts/ricerca/rette-carte.py [--cartella docs/ricerca/rette]
"""
import argparse
import datetime
import html
import json
import os
import re
import statistics
import subprocess
import sys
import tempfile
import urllib.parse
import urllib.request

RADICE = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
STRUTTURE = os.path.join(RADICE, 'servizi/ricerca/dati/strutture.json')
COMUNI = os.path.join(RADICE, 'servizi/ricerca/dati/comuni.json')
UA = {'User-Agent': 'kos-seo-geo/rette-carte (verifica interna)'}
EURO = re.compile(r'€\s*(\d{1,3}(?:\.\d{3})*,\d{2}|\d+(?:,\d{1,2})?)')
TITOLO = re.compile(r'^\s*9\.(\d{1,2})\s+(\S.*?)\s*$')
INDICE = re.compile(r'\s\d{1,3}\s*$')  # righe dell'indice: finiscono con il numero di pagina


def scarica(url, dest=None):
    req = urllib.request.Request(url, headers=UA)
    with urllib.request.urlopen(req, timeout=60) as r:
        dati = r.read()
    if dest:
        open(dest, 'wb').write(dati)
    return dati


def link_carta(url_pagina):
    pagina = scarica(url_pagina).decode('utf-8', 'replace')
    for href, testo in re.findall(r'<a[^>]+href="([^"]+\.pdf)"[^>]*>(.*?)</a>', pagina, re.S | re.I):
        t = html.unescape(re.sub(r'<[^>]+>', ' ', testo)).lower()
        if 'carta' in t or 'carta' in urllib.parse.unquote(href).lower():
            return urllib.parse.urljoin(url_pagina, html.unescape(href))
    return ''


def euro(s):
    return float(s.replace('.', '').replace(',', '.'))


def sezioni_9(testo):
    """Sezioni 9.x del corpo (non dell'indice): {numero: (titolo, testo)}."""
    righe = testo.splitlines()
    inizi = []
    for i, r in enumerate(righe):
        m = TITOLO.match(r)
        if m and not INDICE.search(r):
            inizi.append((i, int(m.group(1)), m.group(2)))
    out = {}
    for k, (i, n, tit) in enumerate(inizi):
        fine = inizi[k + 1][0] if k + 1 < len(inizi) else min(len(righe), i + 80)
        # titolo su due righe («Tariffe giornaliere in vigore nell'anno» + «corrente»)
        corpo = '\n'.join(righe[i + 1:fine])
        if n not in out:
            out[n] = (tit, corpo)
    return out


def cerca(sez, *parole):
    for n, (tit, corpo) in sorted(sez.items()):
        if all(p in tit.lower() for p in parole):
            return n, tit, corpo
    return None, '', ''


def pulisci(s):
    s = re.sub(r'[ \t]+', ' ', s)
    return re.sub(r'\n\s*\n+', '\n', s).strip()


COL_CONV = re.compile(r'convenzion|accreditat', re.I)
COL_PRIV = re.compile(r'privat|solvent', re.I)
ESCLUDI = re.compile(r'supplement|singola|aggiuntiv|extra|cauzion|deposito|mensil|contratto\*?\s*€', re.I)
# righe di tariffe particolari, fuori dalle fasce ordinarie (revisione Fable del 23/12)
SPECIALI = re.compile(r'sollievo|temporane|riabilitaz|disabil', re.I)


def analizza(testo):
    sez = sezioni_9(testo)
    n_t, tit_t, tar = cerca(sez, 'tariff')
    if not n_t:  # alcune carte titolano «Rette» o «Retta giornaliera»
        for n, (tit, corpo) in sorted(sez.items()):
            if re.search(r'rett[ae]|tariff', tit, re.I) and 'comprende' not in tit.lower() and EURO.search(corpo):
                n_t, tit_t, tar = n, tit, corpo
                break
    n_c, _, comprende = cerca(sez, 'retta comprende')
    n_nc, _, non_comprende = cerca(sez, 'non comprende')
    righe = tar.splitlines()
    supplementi, convenz, privato, altro, speciali, contratto = [], [], [], [], [], []
    da_priv = da_conv = False
    col_conv, col_priv = [], []  # posizioni (colonna del testo) delle intestazioni
    prec = ''
    for r in righe:
        if not r.strip():
            continue
        valori = [(m.start(), euro(m.group(1))) for m in EURO.finditer(r)]
        if not valori:
            col_conv += [m.start() for m in COL_CONV.finditer(r)]
            col_priv += [m.start() for m in COL_PRIV.finditer(r)]
            prec = r
            continue
        if ESCLUDI.search(r) or re.search(r'aggiuntiv|supplement', prec, re.I):
            supplementi.append(pulisci(r))
            if not re.search(r'singola|supplement|mensil', r, re.I) and re.search(r'contratto|aggiuntiv', r + prec, re.I):
                contratto += [v for _, v in valori]
            prec = r
            continue
        etichetta = r[:valori[0][0]]
        if SPECIALI.search(etichetta) or (not etichetta.strip() and SPECIALI.search(prec)):
            speciali.append(pulisci(r) if etichetta.strip() else pulisci(prec) + ' ' + pulisci(r))
            prec = r
            continue
        for pos, val in valori:
            # colonna: intestazione più vicina; senza intestazioni, una parola nella riga stessa
            if col_conv or col_priv:
                dc = min((abs(pos - c) for c in col_conv), default=10 ** 6)
                dp = min((abs(pos - c) for c in col_priv), default=10 ** 6)
                (convenz if dc < dp else privato).append(val)
                if re.search(r'\bda\s*€\s*[\d.,]+(?![\d.,])(?!\s*a\s*€)', r[max(0, pos - 4):pos + 15]):
                    da_conv, da_priv = (True, da_priv) if dc < dp else (da_conv, True)
            elif COL_CONV.search(r):
                convenz.append(val)
            elif COL_PRIV.search(r):
                privato.append(val)
            else:
                altro.append(val)
        prec = r
    if not privato and not convenz:
        privato = altro  # nessuna intestazione: tariffa unica, di norma privata (da controllare)
    anno = re.findall(r'\b(20\d\d)\b', tit_t + ' ' + tar)
    magg = re.search(r'maggiorazione del (\d+\s*%)', tar, re.I)
    return {
        'sezione_tariffe': f'9.{n_t} {tit_t}' if n_t else '',
        'tariffe_testo': '\n'.join(r.rstrip() for r in righe if r.strip())[:2500],
        'privato_min': min(privato) if privato else None,
        'privato_max': max(privato) if privato else None,
        'convenzionato_min': min(convenz) if convenz else None,
        'convenzionato_max': max(convenz) if convenz else None,
        'senza_intestazione': bool(altro) and not (col_conv or col_priv),
        'privato_a_partire': da_priv, 'convenzionato_a_partire': da_conv,
        'privato_fuori_regione': bool(re.search(r'privat\w*\s+fuori\s+regione', tar, re.I)),
        'convenzione_ufficio_ammissioni': bool(re.search(r'ufficio\s+ammissioni', tar, re.I)),
        'servizi_a_contratto': sorted(set(contratto)),
        'tariffe_speciali': speciali,
        'maggiorazione_temporanei': magg.group(1).replace(' ', '') if magg else '',
        'supplementi': supplementi,
        'anni_citati': sorted(set(anno)),
        'comprende': pulisci(comprende)[:4000] if n_c else '',
        'non_comprende': pulisci(non_comprende)[:3000] if n_nc else '',
    }


def data_pdf(percorso):
    try:
        info = subprocess.run(['pdfinfo', percorso], capture_output=True, text=True, timeout=30).stdout
    except Exception:
        return ''
    m = re.search(r'(?:ModDate|CreationDate):\s+(.+)', info)
    return m.group(1).strip() if m else ''


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--cartella', default=os.path.join(RADICE, 'docs/ricerca/rette'))
    a = ap.parse_args()
    regioni = {c['sp']: c['r'] for c in json.load(open(COMUNI, encoding='utf-8'))}
    residenze = [s for s in json.load(open(STRUTTURE, encoding='utf-8')) if s.get('sito') == 'anniazzurri']
    voci = []
    with tempfile.TemporaryDirectory() as tmp:
        for s in residenze:
            v = {'nome': s['nome'], 'url': s['url'], 'citta': s.get('citta', ''), 'sp': s.get('sp', ''),
                 'regione': regioni.get(s.get('sp', ''), ''), 'carta': '', 'data_pdf': '', 'errore': ''}
            try:
                v['carta'] = link_carta(s['url'])
                if not v['carta']:
                    v['errore'] = 'nessuna carta dei servizi nella scheda'
                else:
                    pdf = os.path.join(tmp, 'c.pdf')
                    scarica(v['carta'], pdf)
                    v['data_pdf'] = data_pdf(pdf)
                    txt = subprocess.run(['pdftotext', '-layout', pdf, '-'], capture_output=True, text=True,
                                         timeout=120).stdout
                    v.update(analizza(txt))
                    if not v.get('sezione_tariffe'):
                        v['errore'] = 'paragrafo delle tariffe non trovato'
            except Exception as e:  # una carta illeggibile non ferma le altre
                v['errore'] = f'{type(e).__name__}: {e}'[:200]
            voci.append(v)
            print(f"{'OK ' if not v['errore'] else 'ERR'} {v['nome']}: "
                  f"{v.get('privato_min')}-{v.get('privato_max')} {v['errore']}", file=sys.stderr)
    os.makedirs(a.cartella, exist_ok=True)
    oggi = datetime.date.today().strftime('%Y%m%d')
    json.dump(voci, open(os.path.join(a.cartella, f'rette-carte-{oggi}.json'), 'w', encoding='utf-8'),
              ensure_ascii=False, indent=1)
    f = lambda x: '' if x is None else f'{x:,.2f}'.replace(',', 'X').replace('.', ',').replace('X', '.')
    md = [f'# Rette dalle carte dei servizi delle residenze Anni Azzurri ({datetime.date.today():%d/%m/%Y})', '',
          'Estrazione automatica dal capitolo 9 delle carte pubblicate (`scripts/ricerca/rette-carte.py`). '
          'Cifre giornaliere in euro; da ricontrollare sulla tabella grezza nel file JSON.', '',
          '| Residenza | Regione | Privato da | Privato a | Convenzione da | Convenzione a | Supplementi | Data del PDF | Senza intestazione | Nota |',
          '|---|---|---|---|---|---|---|---|---|---|']
    for v in sorted(voci, key=lambda x: (x['regione'], x['nome'])):
        md.append(f"| [{v['nome']}]({v['url']}) | {v['regione']} | {f(v.get('privato_min'))} | {f(v.get('privato_max'))} | "
                  f"{f(v.get('convenzionato_min'))} | {f(v.get('convenzionato_max'))} | "
                  f"{'; '.join(v.get('supplementi', []))[:120]} | {v.get('data_pdf', '')[4:]} | {'sì' if v.get('senza_intestazione') else ''} | {v['errore']} |")
    md += ['', '## Per regione (residenze, retta privata, cifre giornaliere)', '',
           '| Regione | Residenze con cifre | Da | A | Mediana |', '|---|---|---|---|---|']
    per = {}
    for v in voci:
        # solo residenze: centri diurni, hospice e appartamenti hanno tariffe di altra natura
        if v.get('privato_min') is not None and v['nome'].startswith('Residenza'):
            per.setdefault(v['regione'], []).append(v)
    for r, vv in sorted(per.items()):
        mins = [v['privato_min'] for v in vv]
        maxs = [v['privato_max'] for v in vv]
        md.append(f'| {r} | {len(vv)} | {f(min(mins))} | {f(max(maxs))} | {f(statistics.median(mins + maxs))} |')
    open(os.path.join(a.cartella, f'rette-carte-{oggi}.md'), 'w', encoding='utf-8').write('\n'.join(md) + '\n')
    print(f'{len(voci)} residenze, {sum(1 for v in voci if not v["errore"])} lette', file=sys.stderr)


if __name__ == '__main__':
    main()
