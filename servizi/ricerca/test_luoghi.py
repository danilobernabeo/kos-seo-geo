import unittest

from luoghi import strutture_vicine, trova_luogo


class Luoghi(unittest.TestCase):
    def test_comune(self):
        r = strutture_vicine('kosgroup', 'riabilitazione pesaro')
        self.assertEqual((r['tipo'], r['nome'], r['zona']), ('comune', 'Pesaro', True))

    def test_forma_breve_e_omonimi(self):
        self.assertTrue(strutture_vicine('kosgroup', 'civitanova')['nome'].startswith('Civitanova Marche'))

    def test_provincia_regione(self):
        self.assertEqual(trova_luogo('residenze in provincia di cuneo')[0], 'provincia')
        # 16/12: nomi comuni con «di» davanti non sono luoghi, dopo una parola di struttura sì
        self.assertIsNone(trova_luogo("chi può chiedere l'amministratore di sostegno"))
        self.assertIsNone(trova_luogo('progetto di vita'))
        self.assertEqual(trova_luogo('rsa di prato')[1], 'Prato')
        self.assertEqual(trova_luogo('rsa toscana')[0], 'regione')

    def test_non_luoghi(self):
        for q in ('lavoro', 'medicina del lavoro', 'villa pineta', 'santo stefano porto potenza', 'cardiologia'):
            self.assertIsNone(trova_luogo(q), q)

    def test_lontane(self):
        # nessuna residenza in zona ma entro 100 km: le 3 più vicine
        r = strutture_vicine('anniazzurri', 'rsa provincia di verona')
        self.assertFalse(r['zona'])
        self.assertFalse(r['lontano'])
        self.assertEqual(len(r['strutture']), 3)

    def test_troppo_lontane(self):
        # oltre 100 km niente schede (14/12)
        r = strutture_vicine('anniazzurri', 'rsa lecce')
        self.assertTrue(r['lontano'])
        self.assertEqual(r['strutture'], [])

    def test_unita_residenze(self):
        r = strutture_vicine('anniazzurri', 'residenze anziani toscana')
        self.assertTrue(all('hospice' not in s['nome'].lower() and 'centro diurno' not in s['nome'].lower()
                            for s in r['strutture']))
        r = strutture_vicine('anniazzurri', 'rsa lombardia')
        self.assertTrue(all('senior living' not in s['nome'].lower() for s in r['strutture']))
        r = strutture_vicine('anniazzurri', 'appartamenti per anziani bergamo')
        self.assertEqual([s['nome'] for s in r['strutture']], ['Anni Azzurri Senior Living'])
        r = strutture_vicine('anniazzurri', 'centro diurno firenze')
        self.assertTrue(r['strutture'] and all('centro diurno' in s['nome'].lower() for s in r['strutture']))
        # l'unità cercata torna alla pagina per il titolo del riquadro («centri diurni», non «residenze»)
        self.assertEqual(r['unita'], 'centro_diurno')
        self.assertEqual(strutture_vicine('anniazzurri', 'rsa torino')['unita'], 'residenza')
        self.assertEqual(strutture_vicine('kosgroup', 'riabilitazione pesaro')['unita'], '')

    def test_nome_di_struttura_e_servizi_senza_sede(self):
        self.assertIsNone(strutture_vicine('kosgroup', 'villalba'))
        self.assertIsNone(strutture_vicine('anniazzurri', 'assistenza domiciliare milano'))
        self.assertIsNotNone(strutture_vicine('kosgroup', 'riabilitazione pesaro'))
        self.assertIsNotNone(strutture_vicine('anniazzurri', 'casa sanremo'))

    def test_area(self):
        r = strutture_vicine('kosgroup', 'riabilitazione lombardia')
        self.assertEqual(r['aree'], ['Riabilitazione'])
        self.assertTrue(all('anniazzurri.it' not in s['url'] for s in r['strutture']))
        r = strutture_vicine('kosgroup', 'rsa milano')
        self.assertTrue(all('anniazzurri.it' in s['url'] for s in r['strutture']))

    def test_solo_residenze_su_anniazzurri(self):
        r = strutture_vicine('anniazzurri', 'rsa milano')
        self.assertTrue(all('anniazzurri.it' in s['url'] for s in r['strutture']))



class MappaCompatta(unittest.TestCase):
    """16/12: id RetailTune della zona per la mappa compatta dei risultati."""
    def test_id_della_zona(self):
        r = strutture_vicine('anniazzurri', 'rsa a milano')
        self.assertTrue(r['mappa_rt'])
        self.assertEqual(len(r['mappa_rt']), r['totale_zona'])
        self.assertEqual(r['strutture'][0]['rt'], r['mappa_rt'][0])

    def test_un_solo_insieme(self):
        # comune: le strutture della provincia, in ordine di distanza (16/12 sera)
        r = strutture_vicine('anniazzurri', 'rsa a torino')
        self.assertTrue(all(s['sp'] == 'TO' for s in r['strutture']))
        self.assertEqual(len(r['strutture']), len(r['mappa_rt']))
        r = strutture_vicine('anniazzurri', 'rsa a milano')
        self.assertEqual(r['strutture'][0]['citta'], 'Milano')
        # la più vicina fuori provincia, segnalata a parte
        r = strutture_vicine('anniazzurri', 'rsa a novara')
        self.assertTrue(all(s['sp'] == 'NO' for s in r['strutture']))
        self.assertEqual((r['vicina_fuori'] or {}).get('sp'), 'VC')

    def test_tipo_ambulatoriale(self):
        # kosgroup.com: «punto prelievi» solo i punti prelievo, «dentista» solo le cliniche dentali (16/12)
        r = strutture_vicine('kosgroup', 'punto prelievi pesaro')
        self.assertEqual(r['unita'], 'punti_prelievo')
        self.assertTrue(all('Cagli' not in s['nome'] for s in r['strutture']))
        r = strutture_vicine('kosgroup', 'dentista macerata')
        self.assertTrue(r['strutture'] and all('Dentale' in s['nome'] for s in r['strutture']))



class Zona1712(unittest.TestCase):
    """Risultati orientati dal luogo (17/12)."""

    def test_aggiunta_provincia(self):
        from luoghi import zona_della_ricerca
        self.assertEqual(zona_della_ricerca('anniazzurri', 'rsa pinerolo')['aggiunta'], 'torino')
        self.assertEqual(zona_della_ricerca('anniazzurri', 'rsa a torino')['aggiunta'], '')          # capoluogo
        self.assertEqual(zona_della_ricerca('anniazzurri', 'residenza anziani monza')['aggiunta'], '')
        self.assertEqual(zona_della_ricerca('anniazzurri', 'residenza anziani vimercate')['aggiunta'], 'monza brianza')
        self.assertIsNone(zona_della_ricerca('anniazzurri', 'quanto costa una rsa'))

    def test_pagine_di_zona(self):
        from luoghi import pagine_di_zona, zona_della_ricerca
        mie, tutte = pagine_di_zona('anniazzurri', zona_della_ricerca('anniazzurri', 'rsa pinerolo'))
        self.assertEqual([u for u, _ in mie], ['https://anniazzurri.it/rsa-in-provincia-di-torino',
                                               'https://anniazzurri.it/rsa-in-piemonte'])
        self.assertIn('https://anniazzurri.it/rsa-in-provincia-di-genova', tutte)
        mie, _ = pagine_di_zona('anniazzurri', zona_della_ricerca('anniazzurri', 'rsa in piemonte'))
        self.assertEqual([u for u, _ in mie], ['https://anniazzurri.it/rsa-in-piemonte'])
        self.assertEqual(pagine_di_zona('kosgroup', zona_della_ricerca('kosgroup', 'riabilitazione fano')), ([], set()))

    def test_correzione_senza_aggiunta(self):
        try:
            from main import senza_aggiunta
        except ImportError:  # dipendenze del servizio (flask, google-auth) non installate
            self.skipTest('main non importabile qui')
        self.assertEqual(senza_aggiunta('rsa pinerolo torino', 'torino', 'rsa pinerolo'), '')
        self.assertEqual(senza_aggiunta('rsa pinerolo torino', 'torino', 'rsa pinerlo'), 'rsa pinerolo')

    def test_strutture_del_comune(self):
        from luoghi import strutture_del_comune
        self.assertEqual(len(strutture_del_comune('anniazzurri', 'Carmagnola')), 1)
        self.assertEqual(strutture_del_comune('anniazzurri', 'Pinerolo'), {})
        milano = strutture_del_comune('anniazzurri', 'Milano', 'rsa milano')
        self.assertEqual(len(milano), 3)
        self.assertFalse(any('Hospice' in n for n in milano.values()))
        self.assertTrue(all('Hospice' in n for n in strutture_del_comune('anniazzurri', 'Milano', 'hospice milano').values()))

    def test_struttura_nominata(self):
        from luoghi import nomi_nominati, nomina
        self.assertEqual(nomi_nominati('anniazzurri', 'rsa Villa Clarice'), {'villa clarice'})
        self.assertEqual(nomi_nominati('anniazzurri', 'rsa a torino'), set())
        self.assertTrue(nomina({'villa clarice'}, 'Carta dei servizi – Residenza Anni Azzurri Villa Clarice', ''))
        self.assertTrue(nomina({'villa clarice'}, '', 'https://anniazzurri.it/s/residenza-anni-azzurri-villa-clarice/Pieghevole%20informativo.pdf'))
        self.assertFalse(nomina({'villa clarice'}, 'Residenza Anni Azzurri Villa Reale - Monza', ''))
        from luoghi import ordine_struttura
        self.assertEqual([ordine_struttura(u) for u in ('https://anniazzurri.it/residenza-anni-azzurri-villa-clarice',
                          'https://anniazzurri.it/s/x/Carta%20dei%20servizi.pdf', 'https://anniazzurri.it/valzer-e-samba-alla-rsa-villa-clarice')], [0, 1, 2])

    def test_riquadro_struttura_nominata(self):
        from luoghi import struttura_nominata
        r = struttura_nominata('anniazzurri', 'rsa Villa Clarice')
        self.assertEqual(r['tipo'], 'struttura')
        self.assertEqual([x['nome'] for x in r['strutture']], ['Residenza Anni Azzurri Villa Clarice'])
        self.assertTrue(r['mappa_rt'])
        self.assertIsNone(struttura_nominata('anniazzurri', 'quanto costa una rsa'))
        self.assertIsNone(struttura_nominata('kosgroup', 'santo stefano'))   # troppe strutture con quel nome

    def test_nome_struttura(self):
        from luoghi import nome_struttura
        self.assertEqual(nome_struttura('anniazzurri', 'https://anniazzurri.it/residenza-anni-azzurri-volpiano'),
                         'Residenza Anni Azzurri Volpiano')
        self.assertIsNone(nome_struttura('anniazzurri', 'https://anniazzurri.it/quanto-costa-una-rsa'))
        self.assertIsNone(nome_struttura('kosgroup', 'https://anniazzurri.it/residenza-anni-azzurri-volpiano'))

    def test_vicina_fuori_con_scarto(self):
        r = strutture_vicine('anniazzurri', 'rsa pinerolo')
        # Scarnafigi (CN) e Carmagnola (TO) sono entrambe a circa 28 km: niente riga «in un'altra provincia»
        self.assertIsNone(r['vicina_fuori'])
        r = strutture_vicine('anniazzurri', 'rsa a novara')
        self.assertTrue(r['vicina_fuori'])



class SegnalazioniCallCenter(unittest.TestCase):
    """24/12: prime segnalazioni del call center di Anni Azzurri."""

    def test_parole_comuni(self):
        for q in ('dove trovo le rette', 'dove trovo la modulistica', 'mio padre non è in grado di camminare',
                  "quanto conta l'isee", 'camera al terzo piano', 'documenti a norma di legge', 'torno a casa dopo il ricovero',
                  'indice di massa corporea', 'rsa in campagna', 'zone in cui operate', 'anziani non in grado di mangiare da soli'):
            self.assertIsNone(trova_luogo(q), q)

    def test_restano_luoghi(self):
        for q, n in (('rsa a trovo', 'Trovo'), ('trovo', 'Trovo'), ('rsa grado', 'Grado'), ('rsa in provincia di potenza', 'Potenza'),
                     ('casa di riposo massa', 'Massa'), ('rsa crema', 'Crema'), ('dove trovo una rsa a torino', 'Torino')):
            self.assertEqual((trova_luogo(q) or (0, None))[1], n, q)

    def test_piu_economica(self):
        r = strutture_vicine('anniazzurri', 'qual è la rsa più economica in Lombardia?')
        self.assertTrue(r['per_retta'])
        m = [min(s['retta'][k][0] for k in ('privato', 'convenzione') if s['retta'][k]) for s in r['strutture'] if s['retta']]
        self.assertEqual(m, sorted(m))
        self.assertIsNone(r['strutture'][-1]['retta'])
        self.assertFalse(strutture_vicine('anniazzurri', 'rsa in Lombardia')['per_retta'])
        for q, atteso in (('quanto costa una rsa in piemonte', True), ('rette rsa provincia di cuneo', True),
                          ('quanto costa una rsa a torino', False), ('rsa economica a torino', True)):
            self.assertEqual(strutture_vicine('anniazzurri', q)['per_retta'], atteso, q)
        # a parità di quota in convenzione, la retta privata più bassa: Cit Turin (da 109 €) in fondo
        t = [x['nome'].split('Azzurri ')[-1] for x in strutture_vicine('anniazzurri', 'rsa economica a torino')['strutture']]
        self.assertEqual((t[0], t[-1]), ('Montanaro', 'Cit Turin'))

if __name__ == '__main__':
    unittest.main()


class Revisione1712Sera(unittest.TestCase):
    def test_piu_vicine_entro_lontano_km(self):
        r = strutture_vicine('kosgroup', 'ospedale provincia di fermo')
        self.assertTrue(r and r['strutture'])
        self.assertTrue(all(x['km'] <= 100 for x in r['strutture']))



class Revisione1712Notte(unittest.TestCase):
    def test_varianti_luoghi(self):
        from luoghi import trova_luogo
        self.assertEqual(trova_luogo('rsa san remo')[1], 'Sanremo')
        self.assertEqual(trova_luogo('nursing home near milan prices')[1], 'Milano')

    def test_citta_leggibile(self):
        from luoghi import citta_leggibile
        self.assertEqual(citta_leggibile('San Benedetto Del Tronto'), 'San Benedetto del Tronto')
        self.assertEqual(citta_leggibile("Quarto D'Altino"), "Quarto d'Altino")

    def test_notizie_dopo(self):
        import main
        K = main.K
        r = [{'titolo': 'Nuovi punti prelievi KOS a Bollate', 'url': K + 'news-e-media/news/2026/nuovi-punti-bollate'},
             {'titolo': 'Poliambulatorio San Martino', 'url': K + 'centri/poliambulatorio-san-martino', 'estratto': 'Bollate'},
             {'titolo': 'News', 'url': K + 'news-e-media/news'}]
        o = main.notizie_dopo('kosgroup', 'poliambulatorio bollate', r)
        self.assertEqual([x['titolo'] for x in o], ['Poliambulatorio San Martino', 'Nuovi punti prelievi KOS a Bollate'])
        # news con le parole cercate: resta al suo posto
        r3 = [{'titolo': 'DNA: quando serve il ricovero', 'url': K + 'news-e-media/news/2025/dna-ricovero'},
              {'titolo': 'Disturbi alimentari e ricovero', 'url': K + 'servizi-e-cure/psichiatria/dna'}]
        self.assertEqual(main.notizie_dopo('kosgroup', 'ricovero', r3), r3)
        # ricerca di notizie: ordine invariato
        self.assertEqual(main.notizie_dopo('kosgroup', 'news bollate', r), r)
        # solo la news ha le parole: resta in cima
        r2 = [{'titolo': 'Bobby Solo in visita', 'url': K + 'news-e-media/news/2026/bobby'},
              {'titolo': 'Odontoiatria', 'url': K + 'servizi-e-cure/odontoiatria'}]
        self.assertEqual(main.notizie_dopo('kosgroup', 'bobby solo', r2)[0]['titolo'], 'Bobby Solo in visita')


class NomiVarianti(unittest.TestCase):
    def test_iniziali_e_san(self):
        from luoghi import nomi_nominati
        self.assertEqual(nomi_nominati('anniazzurri', 's. sisto'), {'san sisto'})
        self.assertEqual(nomi_nominati('anniazzurri', 'franchiolo'), {'franchiolo'})
        self.assertEqual(nomi_nominati('anniazzurri', 'pgr milano'), {'pgr milano'})


class QuartaRevisione(unittest.TestCase):
    def test_crisi_nuove(self):
        from crisi import e_crisi
        self.assertTrue(e_crisi('ho paura di fare del male a mia madre, non dormo da settimane e non ce la faccio più'))
        self.assertFalse(e_crisi('male alla schiena'))

    def test_parole_non_luoghi(self):
        from luoghi import trova_luogo
        self.assertIsNone(trova_luogo('armonie in scena villa margherita'))
        self.assertIsNone(trova_luogo('ho paura di fare del male a mia madre'))

    def test_rinvio_forma(self):
        from risposte import rinvio_pratico
        self.assertEqual(rinvio_pratico('senior living bergamo si possono portare animali?'), 'contatti')
        self.assertEqual(rinvio_pratico('piaghe da decubito come si curano'), '')

    def test_serve_prenotare(self):
        from testo import scorciatoia
        self.assertEqual(scorciatoia('kosgroup', 'prelievo sangue urbino serve prenotare?'), ([], False))


class LocalitaStrutture(unittest.TestCase):
    def test_frazione_della_struttura(self):
        from luoghi import trova_luogo, strutture_vicine
        self.assertEqual(trova_luogo('rsa favaro veneto')[1], 'Favaro Veneto')
        self.assertEqual(trova_luogo('rsa veneto')[0], 'regione')
        r = strutture_vicine('anniazzurri', 'rsa favaro veneto')
        self.assertEqual(r['strutture'][0]['nome'], 'Residenza Anni Azzurri Mestre')


class QuartaRevisioneSeguito(unittest.TestCase):
    def test_hospice_non_la_residenza(self):
        from luoghi import nomi_nominati, strutture_vicine
        self.assertEqual(nomi_nominati('anniazzurri', 'hospice campi bisenzio'), set())
        self.assertEqual(nomi_nominati('anniazzurri', 'centro diurno san rocco'), {'san rocco'})
        self.assertEqual(strutture_vicine('anniazzurri', 'hospice campi bisenzio')['strutture'][0]['nome'],
                         'Hospice San Giorgio a Colonica')

    def test_inglese(self):
        from testo import traduci
        self.assertEqual(traduci('stroke rehabilitation center italy'), 'ictus riabilitazione')
        self.assertEqual(traduci('rsa milano'), 'rsa milano')

    def test_ripetizioni(self):
        import main
        r = [{'titolo': t, 'url': u} for t, u in (('a', 'x/1.pdf'), ('b', 'x/2.pdf'), ('c', 'x/3.pdf'), ('d', 'x/4'))]
        self.assertEqual([x['url'] for x in main.meno_ripetizioni('fasdac', r)], ['x/1.pdf', 'x/2.pdf', 'x/4', 'x/3.pdf'])
