#!/usr/bin/env python3
"""
Linea C — dalla Stores API di RetailTune (list.json.php, lang=it) ai valori delle TV anagrafiche str.* delle schede
struttura dei due siti, nel formato di scripts/deploy/imposta-tv.php (prova, poi --scrivi --forza). Prima prova
dell'import sullo stage, con il file scaricato da Danilo; l'importatore notturno sul server userà le stesse regole.

Uso (da una cartella di lavoro, con il JSON dell'API fuori dal repository):
    python3 scripts/retailtune/rt-in-tv.py strutture-it-AAAAMMGG.json [--sito-json site/sito.json]

Produce:
    kosgroup/dati/retailtune/strutture-rt-AAAAMMGG.json       (schede kosgroup.com)
    anniazzurri/dati/schede/strutture-rt-AAAAMMGG.json        (schede anniazzurri.it, con il fax)
    kosgroup/dati/retailtune/report-rt-AAAAMMGG.md            (scelte e differenze, entrambi i siti)

Regole (docs/registro-decisioni.md, 4/12/2026):
  - abbinamento codice → scheda dal campo `link` (URL canonico); il codice «Villalba» (contenitore della scheda Google)
    si scarta; strutture con `status` diverso da open non si importano;
  - campi importati: nome, via (address_1, abbreviazioni scritte per esteso; address_2 non importata, segnalata), CAP,
    comune, provincia, telefono (+39), email, coordinate, orari, orari speciali;
  - fax NON importato: il 4/12 nel campo fax di 45 residenze c'è il numero verde 800 131851 (segnalato);
  - coordinate: con --sito-json si tengono quelle della scheda se distano meno di 150 m (soglia del confronto del 2/12:
    le coordinate del sito coincidono con i profili Google);
  - un campo vuoto in RetailTune non svuota la TV: si segnala;
  - non si importano tipo e specialità schema.org, marchio, sameAs, prenotazione, servizi, place_id: li decide il progetto;
  - con --sito-json (JSON-LD delle schede, da schede-dal-sito.py) si importano solo le schede che hanno già il nodo
    struttura (le altre non hanno le TV str.*) e il report separa le differenze di sola forma da quelle di sostanza.
"""
import argparse
import collections
import json
import math
import os
import re

QUI = os.path.dirname(os.path.abspath(__file__))
RADICE = os.path.normpath(os.path.join(QUI, '..', '..'))
SCARTA = {'Villalba': 'contenitore della scheda Google di VPI00_VPM: non compare nel widget (RetailTune, 4/12)'}
GIORNI = [('mon', 'Mo'), ('tue', 'Tu'), ('wed', 'We'), ('thu', 'Th'), ('fri', 'Fr'), ('sat', 'Sa'), ('sun', 'Su')]
ABBREV = [(r'^V\.\s*le\s+', 'Viale '), (r'^V\.le\s+', 'Viale '), (r'^P\.?\s*zza\s+', 'Piazza '), (r'^P\.za\s+', 'Piazza '),
          (r'^C\.so\s+', 'Corso '), (r'^L\.go\s+', 'Largo '), (r'^Loc\.\s*', 'Località '), (r'^Fraz\.\s*', 'Frazione '),
          (r'^Str\.\s*', 'Strada '), (r'^V\.\s*', 'Via ')]   # prima le forme lunghe: «V.le» non diventa «Via le»


def via_estesa(v):
    v = re.sub(r'\s+', ' ', (v or '').strip())
    for pat, rep in ABBREV:
        n = re.sub(pat, rep, v)
        if n != v:
            return n
    return v


def telefono(t):
    t = re.sub(r'\D', '', t or '')
    if t.startswith('0039'):
        t = t[4:]
    elif t.startswith('39') and t[2:3] in ('0', '3') and len(t) >= 11:
        t = t[2:]
    return '+39' + t if t else ''


def orari(h):
    """hours di RetailTune → righe «Mo-Fr 08:30-19:00» (giorni consecutivi uguali uniti), come strutture-in-tv.py."""
    g = []
    for k, cod in GIORNI:
        x = (h or {}).get(k) or {}
        f = []
        if x and not x.get('close'):
            for a, b in (('morningOpen', 'morningClose'), ('eveningOpen', 'eveningClose')):
                if x.get(a) and x.get(b):
                    f.append(f"{x[a][:5]}-{'23:59' if x[b][:5] == '00:00' else x[b][:5]}")
        g.append((cod, ','.join(f)))
    out, i = [], 0
    while i < len(g):
        j = i
        while j + 1 < len(g) and g[j + 1][1] == g[i][1]:
            j += 1
        if g[i][1]:
            out.append(f'{g[i][0]}{"-" + g[j][0] if j > i else ""} {g[i][1]}')
        i = j + 1
    return '\n'.join(out)


def speciali(sp):
    out = []
    for x in sp or []:
        d = (x.get('date') or x.get('day') or '')[:10] if isinstance(x, dict) else ''
        if not re.fullmatch(r'\d{4}-\d{2}-\d{2}', d):
            continue
        if x.get('close') or not x.get('morningOpen'):
            out.append(f'{d} chiuso')
        else:
            out.append(f"{d} {x['morningOpen'][:5]}-{(x.get('eveningClose') or x.get('morningClose') or '')[:5]}")
    return '\n'.join(out)


def forma(campo, v):
    """Valore normalizzato per distinguere le differenze di sola forma (maiuscole, punteggiatura, abbreviazioni)."""
    v = (v or '').lower()
    if campo == 'str.via':
        v = via_estesa(v.title()).lower()
    for a, b in (('à', 'a'), ('è', 'e'), ('é', 'e'), ('ì', 'i'), ('ò', 'o'), ('ù', 'u')):
        v = v.replace(a, b)
    return re.sub(r'[^a-z0-9]', '', v)


def dal_sito(n):
    """Valori attuali delle TV ricavati dal JSON-LD della scheda (stessa fonte del confronto del 2/12)."""
    a = n.get('address') or {}
    g = n.get('geo') or {}
    gg = {'Monday': 'Mo', 'Tuesday': 'Tu', 'Wednesday': 'We', 'Thursday': 'Th', 'Friday': 'Fr', 'Saturday': 'Sa',
          'Sunday': 'Su'}
    per = {c: [] for _, c in GIORNI}
    for o in n.get('openingHoursSpecification') or []:
        ds = o.get('dayOfWeek')
        for x in ds if isinstance(ds, list) else [ds]:
            c = gg.get(str(x).split('/')[-1])
            if c and o.get('opens') and o.get('closes'):
                per[c].append(f"{o['opens'][:5]}-{o['closes'][:5]}")
    h = {k: {} for k, _ in GIORNI}
    for k, c in GIORNI:
        iv = sorted(set(per[c]))
        if iv:
            h[k] = {'morningOpen': iv[0][:5], 'morningClose': iv[0][6:]}
            if len(iv) > 1:
                h[k].update(eveningOpen=iv[1][:5], eveningClose=iv[1][6:])
    return {'str.nome': n.get('name', ''), 'str.via': a.get('streetAddress', ''), 'str.cap': a.get('postalCode', ''),
            'str.citta': a.get('addressLocality', ''), 'str.provincia': a.get('addressRegion', ''),
            'str.telefono': n.get('telephone', ''), 'str.email': n.get('email', ''), 'str.fax': n.get('faxNumber', ''),
            'str.lat': str(g.get('latitude', '')), 'str.lng': str(g.get('longitude', '')), 'str.orari': orari(h)}


def main():
    a = argparse.ArgumentParser()
    a.add_argument('api')
    a.add_argument('--sito-json')
    a.add_argument('--scheda', action='append', help='JSON-LD di una scheda in più (nodo con _pagina)')
    o = a.parse_args()
    data = re.search(r'(\d{8})', os.path.basename(o.api))
    data = data.group(1) if data else 'oggi'
    rt = [x['store'] for x in json.load(open(o.api, encoding='utf-8'))]
    sito = {}
    if o.sito_json:
        sito = {n['_pagina'].rstrip('/'): n for n in json.load(open(o.sito_json, encoding='utf-8'))}
        for extra in o.scheda or []:   # schede pubblicate dopo l'estrazione di sito.json (es. clinica.json)
            n = json.load(open(extra, encoding='utf-8'))
            sito[n['_pagina'].rstrip('/')] = n

    per_sito = {'kosgroup.com': [], 'anniazzurri.it': []}
    note = collections.defaultdict(list)
    diff = collections.defaultdict(list)
    senza_nodo, per_uri = [], collections.defaultdict(list)
    fax_rt, coord_tenute = collections.Counter(), []
    for s in sorted(rt, key=lambda s: s['name']):
        cod, nome = s['id'], s['name'].strip()
        N = lambda t: note[f'{nome} ({cod})'].append(t)
        if cod in SCARTA:
            N('scartata: ' + SCARTA[cod])
            continue
        if s.get('status') != 'open':
            N(f"status «{s.get('status')}»: non importata")
            continue
        m = re.match(r'https://(kosgroup\.com|anniazzurri\.it)/(.+?)/?$', s.get('link') or '')
        if not m:
            N(f"link «{s.get('link')}» non è una scheda dei due siti: non importata")
            continue
        host, uri = m.group(1), m.group(2)
        url = f'https://{host}/{uri}'
        if sito and url not in sito:
            senza_nodo.append(f'{cod} {nome} → /{uri}')
            continue
        per_uri[url].append(cod)
        if s.get('address_2'):
            N(f"seconda riga dell'indirizzo non importata: «{s['address_2']}»")
        tv = {'str.nome': nome, 'str.via': via_estesa(s.get('address_1')), 'str.cap': (s.get('zipcode') or '').strip(),
              'str.citta': (s.get('city') or '').strip(), 'str.provincia': (s.get('province') or '').strip().upper(),
              'str.telefono': telefono(s.get('phone')), 'str.email': (s.get('email') or '').strip().lower(),
              'str.lat': (s.get('lat') or '').strip(), 'str.lng': (s.get('lon') or '').strip(),
              'str.orari': orari(s.get('hours')), 'str.orari_speciali': speciali(s.get('special'))}
        fax = telefono(s.get('fax'))
        if host == 'anniazzurri.it' and fax:
            fax_rt[fax] += 1
        if ',' in tv['str.email']:
            N(f"più email ({tv['str.email']}): importata la prima")
            tv['str.email'] = tv['str.email'].split(',')[0].strip()
        for k in [k for k, v in tv.items() if v == '' and k != 'str.orari_speciali']:
            N(f'{k} vuoto in RetailTune: la TV resta com\'è')
            del tv[k]
        if sito:
            att = dal_sito(sito[url])
            try:
                la, lo = float(att['str.lat']), float(att['str.lng'])
                dd = math.hypot((la - float(tv['str.lat'])) * 111, (lo - float(tv['str.lng'])) * 111 * math.cos(math.radians(la)))
                if dd < 0.15:
                    del tv['str.lat'], tv['str.lng']
                    if dd > 0.0005:
                        coord_tenute.append(f'/{uri}: {dd * 1000:.0f} m')
            except (ValueError, KeyError):
                pass
            for k, v in tv.items():
                if k not in att or (k == 'str.fax' and not att[k]):
                    continue
                vv = att[k]
                if k in ('str.lat', 'str.lng'):
                    try:
                        if abs(float(vv) - float(v)) < 1e-6:
                            continue
                    except ValueError:
                        pass
                if vv == v:
                    continue
                tipo = 'forma' if forma(k, vv) == forma(k, v) else 'sostanza'
                diff[tipo].append(f'/{uri} {k}: «{vv}» → «{v}»'.replace('\n', ' ⏎ '))
        per_sito[host].append({'uri': uri, 'tv': tv})

    doppi = {u: c for u, c in per_uri.items() if len(c) > 1}
    for host in per_sito:
        per_sito[host] = [r for r in per_sito[host] if f'https://{host}/{r["uri"]}' not in doppi]
    uscite = {'kosgroup.com': os.path.join(RADICE, 'kosgroup', 'dati', 'retailtune'),
              'anniazzurri.it': os.path.join(RADICE, 'anniazzurri', 'dati', 'schede')}
    for host, ris in per_sito.items():
        os.makedirs(uscite[host], exist_ok=True)
        with open(os.path.join(uscite[host], f'strutture-rt-{data}.json'), 'w', encoding='utf-8') as f:
            json.dump({'nome': f'Linea C: TV anagrafiche str.* dalla Stores API RetailTune del {data} ({len(ris)} schede {host})',
                       'risorse': ris}, f, ensure_ascii=False, indent=1)
    fr = os.path.join(uscite['kosgroup.com'], f'report-rt-{data}.md')
    with open(fr, 'w', encoding='utf-8') as f:
        f.write(f'# Import delle TV anagrafiche dalla Stores API RetailTune ({data})\n\nUso interno. Codici nell\'API: '
                f'{len(rt)}; schede da importare: kosgroup.com {len(per_sito["kosgroup.com"])}, anniazzurri.it '
                f'{len(per_sito["anniazzurri.it"])}. Si applicano con `scripts/deploy/imposta-tv.php` (prova, poi '
                '`--scrivi --forza`).\n\n')
        if doppi:
            f.write('## Più codici sulla stessa scheda (non importati)\n\n' + ''.join(f'- {u}: {", ".join(c)}\n' for u, c in doppi.items()) + '\n')
        if senza_nodo:
            f.write(f'## Schede senza TV anagrafiche (nessun nodo struttura nel JSON-LD): {len(senza_nodo)}\n\n'
                    + ''.join(f'- {x}\n' for x in senza_nodo) + '\n')
        if sito:
            for tipo, tit in (('sostanza', 'Differenze di sostanza rispetto alle schede'),
                              ('forma', 'Differenze di sola forma (maiuscole, punteggiatura, abbreviazioni)')):
                f.write(f'## {tit}: {len(diff[tipo])}\n\n' + ''.join(f'- {x}\n' for x in diff[tipo]) + '\n')
        if fax_rt:
            f.write('## Fax in RetailTune (non importato)\n\n' + ''.join(f'- {k}: {v} residenze\n' for k, v in fax_rt.most_common()) + '\n')
        if coord_tenute:
            f.write(f'## Coordinate della scheda tenute (RetailTune a meno di 150 m): {len(coord_tenute)}\n\n'
                    + ''.join(f'- {x}\n' for x in coord_tenute) + '\n')
        f.write('## Note per codice\n\n')
        for k in sorted(note):
            f.write(f'- **{k}**\n' + ''.join(f'  - {n}\n' for n in note[k]))
    print({h: len(r) for h, r in per_sito.items()}, 'senza nodo', len(senza_nodo), 'doppi', len(doppi),
          {k: len(v) for k, v in diff.items()}, '→', fr)


if __name__ == '__main__':
    main()
