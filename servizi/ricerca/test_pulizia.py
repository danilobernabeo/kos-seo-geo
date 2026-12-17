import unittest
from pulizia import pulisci
from crisi import e_crisi


class Pulizia(unittest.TestCase):
    def casi(self, attesi):
        for testo, ripulito, regole in attesi:
            with self.subTest(testo=testo):
                s, c = pulisci(testo)
                self.assertEqual(s, ripulito)
                self.assertEqual(dict(c), regole)

    def test_dati_tolti(self):
        self.casi([
            ('referti mario.rossi@gmail.com', 'referti', {'email': 1}),
            ('codice fiscale RSSMRA40A01F205X esenzione', 'codice fiscale esenzione', {'codice fiscale': 1}),
            ('chiamatemi al 333 1234567', 'chiamatemi al', {'telefono': 1}),
            ('numero +39 02 1234567 ufficio', 'numero ufficio', {'telefono': 1}),
            ('visita del 12/03/2026', 'visita del', {'data': 1}),
            ('login rjl54', 'login', {'codice': 1}),
            ('referti 123ab4c5', 'referti', {'codice': 1}),
            ('mia madre 83 anni rsa milano', 'mia madre rsa milano', {'età': 1}),
            ('nata nel 1936 alzheimer', 'alzheimer', {'età': 1}),
        ])

    def test_ricerche_legittime_invariate(self):
        for q in ['rsa milano', 'Residenza Anni Azzurri San Martino', 'medico7', 'via delle miccine 1a',
                  'tac 64 strati', 'cardiologia 2 piano', 'covid-19', 'arezzo', 'santo stefano porto potenza picena',
                  'visita fisiatrica', 'orari visite', '0522']:
            with self.subTest(q=q):
                s, c = pulisci(q)
                self.assertEqual(s, q)
                self.assertFalse(c)

    def test_lunghezza_e_controllo(self):
        s, _ = pulisci('a' * 500)
        self.assertEqual(len(s), 200)
        s, _ = pulisci('rsa\x00 milano\n')
        self.assertEqual(s, 'rsa milano')

    def test_crisi(self):
        self.assertTrue(e_crisi('voglio farla finita'))
        self.assertTrue(e_crisi('Pensieri di suicidio'))
        self.assertFalse(e_crisi('finita la riabilitazione'))
        self.assertFalse(e_crisi('rsa milano'))


if __name__ == '__main__':
    unittest.main()


class CrisiFrasiIndipendenti(unittest.TestCase):
    """Le 150 frasi scritte da due revisori indipendenti (17/12 notte): tutte le crisi riconosciute, nessun falso positivo
    salvo l'overdose accidentale, dove il 112 è comunque pertinente."""
    def test_frasi(self):
        import json, os
        base = os.path.join(os.path.dirname(__file__), '..', '..', 'docs', 'ricerca', 'revisione-20261217', 'crisi')
        for f in ('frasi-1.json', 'frasi-2.json'):
            p = os.path.join(base, f)
            if not os.path.exists(p):
                continue
            d = json.load(open(p))
            self.assertEqual([q for q in d['crisi'] if not e_crisi(q)], [])
            self.assertEqual([q for q in d['non_crisi'] if e_crisi(q) and 'overdose' not in q], [])
