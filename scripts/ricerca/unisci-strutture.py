#!/usr/bin/env python3
"""Unisce gli export di strutture-luoghi.php dei due siti nel file dati del servizio di ricerca (linea C).

  python3 scripts/ricerca/unisci-strutture.py <kosgroup.json> <anniazzurri.json> servizi/ricerca/dati/strutture.json

Tiene solo i campi che usa il servizio: sito, indirizzo della scheda, nome, città, sigla della provincia, coordinate e,
per le schede del riquadro dei luoghi, via, CAP, telefono, orari, orari speciali e place_id. Dati pubblici delle schede.
"""
import json
import sys

CAMPI = ('url', 'nome', 'citta', 'sp', 'lat', 'lon', 'via', 'cap', 'telefono', 'orari', 'orari_speciali', 'place_id',
         'codice', 'aree')


def main():
    if len(sys.argv) != 4:
        sys.exit(__doc__)
    uscita = []
    for sito, file in (('kosgroup', sys.argv[1]), ('anniazzurri', sys.argv[2])):
        voci = json.load(open(file, encoding='utf-8-sig'))
        for v in voci:
            uscita.append({'sito': sito, **{c: v.get(c, '') for c in CAMPI}})
        print(f'{sito}: {len(voci)} strutture, {sum(1 for v in voci if v.get("telefono"))} con telefono, '
              f'{sum(1 for v in voci if v.get("orari"))} con orari, {sum(1 for v in voci if v.get("aree"))} con aree')
    uscita.sort(key=lambda v: (v['sito'], v['url']))
    with open(sys.argv[3], 'w', encoding='utf-8') as f:
        json.dump(uscita, f, ensure_ascii=False, indent=1)
        f.write('\n')
    print(f'{len(uscita)} strutture -> {sys.argv[3]}')


if __name__ == '__main__':
    main()
