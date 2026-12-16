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


if __name__ == '__main__':
    unittest.main()
