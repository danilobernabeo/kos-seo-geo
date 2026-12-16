"""Prove di orari.oggi e testo.senza_marchio (14/12/2026)."""
import datetime
import unittest

from orari import ROMA, oggi
from luoghi import telefono_leggibile
from testo import estratto_pulito, evidenzia, senza_marchio

LUN = datetime.datetime(2026, 12, 14, 10, 0, tzinfo=ROMA)
SAB = datetime.datetime(2026, 12, 19, 10, 0, tzinfo=ROMA)
DOM = datetime.datetime(2026, 12, 20, 10, 0, tzinfo=ROMA)
NATALE = datetime.datetime(2026, 12, 25, 10, 0, tzinfo=ROMA)


class Orari(unittest.TestCase):
    def test_normali(self):
        o = 'Mo-Fr 08:00-20:00\nSa 08:00-12:00'
        self.assertEqual(oggi(o, '', LUN), '8:00-20:00')
        self.assertEqual(oggi(o, '', SAB), '8:00-12:00')
        self.assertEqual(oggi(o, '', DOM), 'chiuso')

    def test_simbolo_a_capo_e_fasce(self):
        self.assertEqual(oggi('Mo-Fr 08:00-13:00,13:30-15:30 ⏎ Sa 09:00-12:00', '', LUN), '8:00-13:00, 13:30-15:30')
        self.assertEqual(oggi('Tu,Th,Fr 08:00-13:00', '', LUN), 'chiuso')

    def test_24_ore(self):
        self.assertEqual(oggi('Mo-Su 00:00-23:59', '', DOM), 'aperto 24 ore')

    def test_speciali(self):
        o = 'Mo-Fr 08:00-20:00'
        self.assertEqual(oggi(o, '2026-12-25 chiuso', NATALE), 'chiuso')
        self.assertEqual(oggi(o, '2026-12-24/2026-12-31 09:00-12:00', NATALE), '9:00-12:00')
        self.assertEqual(oggi(o, '2026-12-25 chiuso', LUN), '8:00-20:00')

    def test_senza_orari(self):
        self.assertEqual(oggi('', '', LUN), '')
        self.assertEqual(oggi('testo libero', '', LUN), '')


class Marchio(unittest.TestCase):
    def test_suffissi(self):
        self.assertEqual(senza_marchio('Riabilitazione del pavimento pelvico | KOS'), 'Riabilitazione del pavimento pelvico')
        self.assertEqual(senza_marchio('Chi siamo | Gruppo KOS'), 'Chi siamo')
        self.assertEqual(senza_marchio('Residenza Villa Reale - Anni Azzurri'), 'Residenza Villa Reale')
        self.assertEqual(senza_marchio('KOS'), 'KOS')
        self.assertEqual(senza_marchio('Gruppo KOS: chi siamo'), 'Gruppo KOS: chi siamo')



class Telefono(unittest.TestCase):
    def test_formati(self):
        self.assertEqual(telefono_leggibile('+390721437501'), '0721 437501')
        self.assertEqual(telefono_leggibile('+3902582871'), '02 582871')
        self.assertEqual(telefono_leggibile('+390558408721'), '055 8408721')
        self.assertEqual(telefono_leggibile('+39 342 1819594'), '342 1819594')
        self.assertEqual(telefono_leggibile('+4930123'), '+4930123')



class Estratti(unittest.TestCase):
    TITOLO = 'La Riabilitazione Urologica e del Pavimento Pelvico'
    DESC = "Scopri l'importanza della Riabilitazione Urologica & del Pavimento Pelvico con KOS."

    def test_frammenti_ripuliti(self):
        e = ('<b>Riabilitazione</b> del <b>Pavimento Pelvico</b> · Centro di <b>Riabilitazione</b> Santo Stefano di '
             'Ascoli Piceno · incontinenza urinaria · <b>riabilitazione</b> del <b>pavimento pelvico</b> ...')
        self.assertEqual(estratto_pulito(e, self.TITOLO, self.DESC, 'riabilitazione pavimento pelvico'),
                         'Centro di <b>Riabilitazione</b> Santo Stefano di Ascoli Piceno · incontinenza urinaria …')

    def test_troppo_poco_usa_description(self):
        e = '<b>Pavimento pelvico</b> · Riabilitazione del pavimento pelvico · <b>pavimento pelvico</b>'
        r = estratto_pulito(e, self.TITOLO, self.DESC, 'pavimento pelvico')
        self.assertIn('<b>Pavimento</b> <b>Pelvico</b>', r)
        self.assertIn('&amp;', r)

    def test_frase_normale_invariata(self):
        e = 'La <b>riabilitazione</b> del pavimento pelvico aiuta a recuperare il controllo...'
        self.assertEqual(estratto_pulito(e, self.TITOLO, self.DESC, 'riabilitazione'), e)

    def test_senza_estratto(self):
        self.assertEqual(estratto_pulito('', 'X', '<b>Test</b> cardiologia', 'cardiologia'),
                         '&lt;b&gt;Test&lt;/b&gt; <b>cardiologia</b>')
        self.assertEqual(evidenzia('Cardiologo a Milano', 'cardiologia'), '<b>Cardiologo</b> a Milano')


if __name__ == '__main__':
    unittest.main()


class GrassettiVuoti(unittest.TestCase):
    """16/12: niente grassetto su articoli e preposizioni dell'estratto di Vertex."""
    def test_vuote_senza_grassetto(self):
        from testo import senza_grassetti_vuoti
        self.assertEqual(senza_grassetti_vuoti('<b>costa</b> <b>una</b> <b>RSA</b>, <b>la</b> <b>casa di riposo</b> e <b>un</b> servizio'),
                         '<b>costa</b> una <b>RSA</b>, la <b>casa di riposo</b> e un servizio')
        self.assertEqual(senza_grassetti_vuoti('<b>quanto costa una</b> e <b>la casa di riposo</b>, <b>quanto costa una rsa</b>'),
                         '<b>quanto costa</b> una e la <b>casa di riposo</b>, <b>quanto costa una rsa</b>')
