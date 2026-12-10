#!/usr/bin/env python3
"""Elenco dei comuni per il riconoscimento dei luoghi della ricerca (linea C).

Dall'elenco ISTAT dei comuni (xlsx, collegamento permanente) e dai confini comunali generalizzati (zip ISTAT,
WGS84 UTM32N) produce servizi/ricerca/dati/comuni.json: codice, nome, nome in altra lingua, sigla e nome della
provincia, regione, capoluogo, e un punto dentro il territorio comunale (polo d'inaccessibilità, non il baricentro,
che per alcuni comuni cade fuori). I comuni nati dopo la data dei confini (fusioni) prendono il punto dell'unione
dei comuni d'origine, indicati in FUSIONI.

Uso: python3 scripts/ricerca/comuni-istat.py Elenco-comuni-italiani.xlsx Limiti01012026_g.zip servizi/ricerca/dati/comuni.json
Richiede: pip install pyshp shapely pyproj openpyxl
"""
import io
import json
import sys
import zipfile

import openpyxl
import shapefile
from pyproj import Transformer
from shapely.geometry import shape
from shapely.ops import polylabel, unary_union

# comuni istituiti dopo la data dei confini: nome nuovo -> nomi dei comuni d'origine nei confini
FUSIONI = {'Castegnero Nanto': ('Castegnero', 'Nanto')}


def leggi_confini(percorso_zip):
    z = zipfile.ZipFile(percorso_zip)
    base = next(n[:-4] for n in z.namelist() if n.startswith('Com') and n.endswith('.shp'))
    return shapefile.Reader(shp=io.BytesIO(z.read(base + '.shp')), shx=io.BytesIO(z.read(base + '.shx')),
                            dbf=io.BytesIO(z.read(base + '.dbf')))


def punto(geometria, trasforma):
    if geometria.geom_type == 'MultiPolygon':
        geometria = max(geometria.geoms, key=lambda g: g.area)
    p = polylabel(geometria, tolerance=50)
    lon, lat = trasforma.transform(p.x, p.y)
    return round(lat, 5), round(lon, 5)


def main(elenco, confini, uscita):
    trasforma = Transformer.from_crs(32632, 4326, always_xy=True)
    forme, per_nome = {}, {}
    for sr in leggi_confini(confini).iterShapeRecords():
        g = shape(sr.shape.__geo_interface__)
        forme[sr.record['PRO_COM_T']] = g
        per_nome[sr.record['COMUNE']] = g
    righe = list(openpyxl.load_workbook(elenco, read_only=True).active.iter_rows(values_only=True))[1:]
    comuni, mancanti = [], []
    for r in righe:
        codice, nome = r[4], r[6]
        if codice in forme:
            g = forme[codice]
        elif nome in FUSIONI:
            g = unary_union([per_nome[n] for n in FUSIONI[nome]])
        else:
            mancanti.append(nome)
            continue
        lat, lon = punto(g, trasforma)
        comuni.append({'c': codice, 'n': nome, 'alt': r[7] or '', 'sp': r[14], 'p': r[11], 'r': r[10],
                       'cap': bool(r[13]), 'lat': lat, 'lon': lon})
    if mancanti:
        sys.exit(f'FERMO: comuni senza confini (aggiungerli a FUSIONI): {mancanti}')
    with open(uscita, 'w', encoding='utf-8') as f:
        json.dump(sorted(comuni, key=lambda c: c['c']), f, ensure_ascii=False, separators=(',', ':'))
    print(f'{len(comuni)} comuni -> {uscita}')


if __name__ == '__main__':
    main(*sys.argv[1:4])
