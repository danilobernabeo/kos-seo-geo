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
        self.assertEqual(trova_luogo('rsa toscana')[0], 'regione')

    def test_non_luoghi(self):
        for q in ('lavoro', 'medicina del lavoro', 'villa pineta', 'santo stefano porto potenza', 'cardiologia'):
            self.assertIsNone(trova_luogo(q), q)

    def test_lontane(self):
        r = strutture_vicine('anniazzurri', 'rsa lecce')
        self.assertFalse(r['zona'])
        self.assertEqual(len(r['strutture']), 3)

    def test_solo_residenze_su_anniazzurri(self):
        r = strutture_vicine('anniazzurri', 'rsa milano')
        self.assertTrue(all('anniazzurri.it' in s['url'] for s in r['strutture']))


if __name__ == '__main__':
    unittest.main()
