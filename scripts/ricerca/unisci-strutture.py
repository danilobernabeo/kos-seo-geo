#!/usr/bin/env python3
"""Unisce gli export di strutture-luoghi.php dei due siti nel file dati del servizio di ricerca (linea C).

  python3 scripts/ricerca/unisci-strutture.py <kosgroup.json> <anniazzurri.json> servizi/ricerca/dati/strutture.json \
      [--tecnici-da=servizi/ricerca/dati/strutture.json]

Con --tecnici-da i campi tecnici vuoti (codice e aree RetailTune) si prendono, per indirizzo della scheda, da un file
già unito: serve finché le TV str.codice e str.aree ci sono solo sugli stage e l'export viene dalla produzione (15/12).

Tiene solo i campi che usa il servizio: sito, indirizzo della scheda, nome, città, sigla della provincia, coordinate e,
per le schede del riquadro dei luoghi, via, CAP, telefono, orari, orari speciali e place_id. Dati pubblici delle schede.
"""
import json
import sys

CAMPI = ('url', 'nome', 'citta', 'sp', 'lat', 'lon', 'via', 'cap', 'telefono', 'orari', 'orari_speciali', 'place_id',
         'codice', 'aree')


TECNICI = ('codice', 'aree')


def main():
    opz = [a for a in sys.argv[1:] if a.startswith('--')]
    arg = [a for a in sys.argv[1:] if not a.startswith('--')]
    if len(arg) != 3 or any(not o.startswith('--tecnici-da=') for o in opz):
        sys.exit(__doc__)
    tecnici = {}
    for o in opz:
        tecnici = {v['url']: v for v in json.load(open(o.split('=', 1)[1], encoding='utf-8'))}
    uscita = []
    presi = 0
    for sito, file in (('kosgroup', arg[0]), ('anniazzurri', arg[1])):
        voci = json.load(open(file, encoding='utf-8-sig'))
        for v in voci:
            voce = {'sito': sito, **{c: v.get(c, '') for c in CAMPI}}
            vecchia = tecnici.get(voce['url'])
            if vecchia and any(not voce[c] and vecchia.get(c) for c in TECNICI):
                presi += 1
                for c in TECNICI:
                    voce[c] = voce[c] or vecchia.get(c, '')
            uscita.append(voce)
        print(f'{sito}: {len(voci)} strutture, {sum(1 for v in voci if v.get("telefono"))} con telefono, '
              f'{sum(1 for v in voci if v.get("orari"))} con orari, {sum(1 for v in voci if v.get("aree"))} con aree')
    if tecnici:
        senza = [v['url'] for v in uscita if not v['aree']]
        print(f'campi tecnici presi dal file precedente: {presi}; ancora senza aree: {len(senza)}')
        for u in senza:
            print('  ', u)
    uscita.sort(key=lambda v: (v['sito'], v['url']))
    with open(arg[2], 'w', encoding='utf-8') as f:
        json.dump(uscita, f, ensure_ascii=False, indent=1)
        f.write('\n')
    print(f'{len(uscita)} strutture -> {arg[2]}')


if __name__ == '__main__':
    main()
