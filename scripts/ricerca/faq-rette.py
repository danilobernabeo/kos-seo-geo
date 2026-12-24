#!/usr/bin/env python3
"""FAQ sui costi nelle pagine regionali di anniazzurri.it (linea C, 23/12/2026).

Genera, dalla tabella estratta dalle carte dei servizi (scripts/ricerca/rette-carte.py) e dalle correzioni manuali
(anniazzurri/dati/rette/correzioni.json), la voce «Quanto costa una residenza Anni Azzurri in <regione>?» e la scrive
nei chunk statici faq-rsa-* (anniazzurri/elements/chunks/), fra i marcatori
<!-- rette:inizio --> … <!-- rette:fine -->, subito dopo la prima voce dell'accordion (che resta l'unica aperta).
Le voci preesistenti sulla retta (Lazio, «A quanto ammonta la retta mensile…») sono sostituite.
L'installazione sul sito resta quella degli elementi statici (anniazzurri/deploy/aa-faq-rette.json).

Uso: python3 scripts/ricerca/faq-rette.py [--tabella docs/ricerca/rette/rette-carte-AAAAMMGG.json] [--scrivi]
Senza --scrivi mostra solo il riepilogo per regione.
"""
import argparse
import glob
import html
import json
import os
import re
import sys

RADICE = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
CHUNK = os.path.join(RADICE, 'anniazzurri/elements/chunks')
CORREZIONI = os.path.join(RADICE, 'anniazzurri/dati/rette/correzioni.json')
ZONE = os.path.join(RADICE, 'servizi/ricerca/dati/pagine-zona.json')
RETTE = os.path.join(RADICE, 'servizi/ricerca/dati/rette.json')
INIZIO, FINE = '<!-- rette:inizio -->', '<!-- rette:fine -->'
VECCHIE = [r'A quanto ammonta la retta']  # voci sulla retta già presenti, da sostituire


def euro(x):
    s = f'{x:,.2f}'.replace(',', 'X').replace('.', ',').replace('X', '.')
    return (s[:-3] if s.endswith(',00') else s) + ' €'


def fascia(a, b, da=False):
    if abs(a - b) < 0.01:
        return f'a partire da {euro(a)}' if da else euro(a)
    return f'da {euro(a)} a {euro(b)}'


def singola(v):
    vals = []
    for s in v.get('supplementi', []):
        if re.search(r'singola', s, re.I) and not re.search(r'doppia uso|indeterminat|accreditat', s, re.I):
            vals += [float(m.replace('.', '').replace(',', '.')) for m in re.findall(r'€\s*([\d.]+(?:,\d{1,2})?)', s)]
    return min(vals) if vals else v.get('singola')


def residenze(tabella):
    corr = json.load(open(CORREZIONI, encoding='utf-8'))
    out = []
    for v in json.load(open(tabella, encoding='utf-8')):
        c = corr.get(v['url'], {})
        if c.get('escludi') or not v['nome'].startswith('Residenza'):
            continue
        v = {**v, **{k: x for k, x in c.items() if k != 'nota'}}
        v['singola'] = singola(v)
        if v.get('privato_min') is None and v.get('convenzionato_min') is None:
            print(f"SENZA CIFRE, esclusa: {v['nome']}", file=sys.stderr)
            continue
        out.append(v)
    return out


def voce(regione, vv, anno, n, stile='classico'):
    priv = [v for v in vv if v.get('privato_min') is not None]
    conv = [v for v in vv if v.get('convenzionato_min') is not None]
    sing = [v['singola'] for v in vv if v.get('singola')]
    righe = []
    if conv:
        a, b = min(v['convenzionato_min'] for v in conv), max(v['convenzionato_max'] for v in conv)
        righe.append(f'<li><strong>in convenzione</strong> con il Servizio Sanitario Regionale: {fascia(a, b)} al giorno '
                     f'a carico dell\'ospite; la quota sanitaria è coperta dal contributo regionale;</li>')
    # solo cifre giornaliere, come nelle carte (24/12, Danilo): il mensile compariva solo sul privato e dava un'idea sbagliata
    if priv:
        a, b = min(v['privato_min'] for v in priv), max(v['privato_max'] for v in priv)
        righe.append(f'<li><strong>in regime privato</strong>: {fascia(a, b)} al giorno;</li>')
    if sing:
        righe.append(f'<li>la camera singola ha un supplemento giornaliero a partire da {euro(min(sing))}.</li>')
    righe[-1] = re.sub(r';</li>$', '.</li>', righe[-1])
    contr = sorted({x for v in vv for x in v.get('servizi_a_contratto', [])})
    ammiss = [v['nome'].replace('Residenza Anni Azzurri ', '') for v in vv if v.get('convenzione_ufficio_ammissioni')]
    magg = sorted({int(v['maggiorazione_temporanei'].rstrip('%')) for v in vv if v.get('maggiorazione_temporanei')})
    note = []
    if contr:
        note.append(f'Alla retta in convenzione si aggiungono i servizi aggiuntivi a contratto previsti dalla normativa '
                    f'regionale ({fascia(contr[0], contr[-1])} al giorno).')
    if ammiss:
        note.append(f'In {"alcune residenze" if len(ammiss) > 1 else "una residenza"} ({html.escape(", ".join(ammiss), quote=False)}) '
                    f'la quota in convenzione è definita dall\'Ufficio Ammissioni.')
    if magg:
        note.append(f'Per i soggiorni temporanei e brevi può essere prevista una maggiorazione '
                    f'({str(magg[0]) + "%" if len(magg) == 1 else "dal " + str(magg[0]) + "% al " + str(magg[-1]) + "%"}).')
    note.append('Se il reddito non basta, si può chiedere un contributo al Comune in base all\'ISEE.')
    elenco = []
    for v in sorted(vv, key=lambda x: x['nome']):
        parti = []
        if v.get('convenzionato_min') is not None:
            parti.append(f"in convenzione {fascia(v['convenzionato_min'], v['convenzionato_max'], v.get('convenzionato_a_partire'))}")
        if v.get('privato_min') is not None:
            parti.append(f"privato{' (fuori regione)' if v.get('privato_fuori_regione') else ''} "
                         f"{fascia(v['privato_min'], v['privato_max'], v.get('privato_a_partire'))}")
        nota = f"; {html.escape(v['nota_retta'], quote=False)}" if v.get('nota_retta') else ''
        path = '/' + v['url'].split('anniazzurri.it/', 1)[1]
        nome = html.escape(v['nome'].replace('Residenza Anni Azzurri ', ''), quote=False)
        elenco.append(f'<li><a href="{path}">{nome}</a> ({html.escape(v["citta"], quote=False)}): {", ".join(parti)} al giorno{nota}</li>')
    prep = 'nel' if regione == 'Lazio' else 'nelle' if regione == 'Marche' else 'in'
    domanda = f'Quanto costa una residenza Anni Azzurri {prep} {regione}?'
    chi = (f'della nostra residenza {prep} {regione}, {html.escape(vv[0]["nome"], quote=False)}' if len(vv) == 1
           else f'delle nostre residenze {prep} {regione}')
    lista = '' if len(vv) == 1 else f'<p>Le rette delle singole residenze:</p><ul>{"".join(elenco)}</ul>'
    corpo = (f'<p>Le rette sono giornaliere e cambiano da residenza a residenza in base al tipo di camera e '
             f'all\'intensità di assistenza. Secondo le carte dei servizi {anno} {chi}:</p>'
             f'<ul>{"".join(righe)}</ul>'
             f'<p>{" ".join(note)}</p>'
             f'{lista}'
             f'<p>La retta comprende vitto, alloggio, assistenza sanitaria e socio-assistenziale e animazione '
             f'(<a href="/cosa-comprende-la-retta">cosa comprende la retta</a>); può non comprendere servizi come '
             f'parrucchiere, podologo e lavanderia dei capi personali. Tariffe aggiornate, supplementi e servizi '
             f'inclusi o esclusi sono nella carta dei servizi di ogni residenza.</p>')

    if stile == 'faq':
        return f'''{INIZIO}
        <div class="accordion-item">
          <h4 class="accordion-header" id="faqHeading-rette">
            <button class="accordion-button text-primary px-0 py-4 collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse-rette" aria-expanded="false" aria-controls="faqCollapse-rette">
              <span class="flex-grow-1 me-5">{domanda}</span>
              <span class="d-none d-md-inline text-brown fs-6 ms-3 me-2">
                <span class="show-less" data-testo="Guarda meno" aria-hidden="true"></span>
                <span class="show-more" data-testo="Guarda di più" aria-hidden="true"></span>
              </span>
            </button>
          </h4>
          <div id="faqCollapse-rette" class="accordion-collapse collapse" aria-labelledby="faqHeading-rette" data-bs-parent="#faqAccordion" role="region">
            <div class="accordion-body text-brown p-0 pb-4 col-12 col-lg-9">
              {corpo}
            </div>
          </div>
        </div>
        {FINE}'''
    return f'''{INIZIO}
          <div class="accordion-item">
            <div class="container">
              <div class="row">
                <div class="col-12">
                  <p class="h2 accordion-header" id="heading-rette">
                    <button class="accordion-button text-primary px-0 py-4 collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-rette" aria-expanded="false" aria-controls="collapse-rette">
                      <span class="accordion-button-text flex-1 pe-5">{domanda}</span>
                      <div class="accordion-button-helper mr-3 d-none d-md-block font-size-base text-brown">
                        <span class="show-less" data-testo="Guarda meno" aria-hidden="true"></span>
                        <span class="show-more" data-testo="Guarda di più" aria-hidden="true"></span>
                      </div>
                    </button>
                  </p>
                  <div id="collapse-rette" class="accordion-collapse collapse" aria-labelledby="heading-rette">
                    <div class="accordion-body text-brown p-0 pb-4 col-12 col-lg-9">
                      {corpo}
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          {FINE}'''


def inserisci(testo, blocco):
    if INIZIO in testo:
        return re.sub(re.escape(INIZIO) + r'.*?' + re.escape(FINE), lambda m: blocco, testo, flags=re.S)
    voci = [m.start() for m in re.finditer(r'\n[ \t]*<div class="accordion-item">', testo)]
    for k, s in enumerate(voci):  # sostituisce una voce preesistente sulla retta
        e = voci[k + 1] if k + 1 < len(voci) else s  # l'ultima voce non si sostituisce
        if any(re.search(p, testo[s:e]) for p in VECCHIE):
            if e > s:
                return testo[:s] + '\n          ' + blocco + testo[e:]
    if len(voci) < 2:
        raise SystemExit('FERMO: accordion non riconosciuto')
    return testo[:voci[1]] + '\n          ' + blocco + testo[voci[1]:]


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--tabella', default=sorted(glob.glob(os.path.join(RADICE, 'docs/ricerca/rette/rette-carte-*.json')))[-1])
    ap.add_argument('--anno', default='2026')
    ap.add_argument('--scrivi', action='store_true')
    a = ap.parse_args()
    per = {}
    for v in residenze(a.tabella):
        per.setdefault(v['regione'], []).append(v)
    # retta per il riquadro delle strutture nella ricerca (dati/rette.json del servizio)
    rette = {v['url']: {'privato': [v['privato_min'], v['privato_max']] if v.get('privato_min') is not None else None,
                        'convenzione': [v['convenzionato_min'], v['convenzionato_max']]
                        if v.get('convenzionato_min') is not None else None,
                        'carta': v['carta'], 'anno': a.anno, 'da': bool(v.get('privato_a_partire')),
                        'nota': v.get('nota_retta', ''), 'fuori_regione': bool(v.get('privato_fuori_regione'))}
             for vv in per.values() for v in vv}
    if a.scrivi:
        with open(RETTE, 'w', encoding='utf-8') as f:
            json.dump({'_nota': f'Rette giornaliere dalle carte dei servizi {a.anno} (scripts/ricerca/faq-rette.py), '
                                f'per il riquadro delle strutture.', **dict(sorted(rette.items()))},
                      f, ensure_ascii=False, indent=1)
            f.write('\n')
    print(f'{len(rette)} residenze con retta per il riquadro della ricerca')
    regioni = json.load(open(ZONE, encoding='utf-8'))['anniazzurri']['regioni']
    for regione, (url, _) in sorted(regioni.items()):
        vv = per.get(regione, [])
        nome = 'faq-' + url.rsplit('/', 1)[1]
        f = os.path.join(CHUNK, nome + '.html')
        if not vv or not os.path.exists(f):
            print(f'SALTATA {regione}: {"nessuna residenza con cifre" if not vv else "chunk assente " + nome}')
            continue
        vecchio = open(f, encoding='utf-8').read()
        blocco = voce(regione, vv, a.anno, len(vv), 'faq' if 'faqAccordion' in vecchio else 'classico')
        nuovo = inserisci(vecchio, blocco)
        print(f'{regione}: {len(vv)} residenze → {nome}')
        if a.scrivi:
            open(f, 'w', encoding='utf-8').write(nuovo)


if __name__ == '__main__':
    main()
