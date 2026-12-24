import unittest
from risposte import domanda_pratica, leggi_risposta, PAGINE, corpo_risposta


class Pratiche(unittest.TestCase):
    SI = ['quanto costa la retta di una rsa?', 'lista d attesa rsa', 'accesso in rsa requisiti',
          'come entrare in rsa', 'quanto costa una rsa', 'cosa comprende la retta', 'documenti per ingresso in rsa',
          'come fare domanda di ricovero temporaneo', 'contatti anni azzurri',
          'come prenotare una visita', 'ritiro referti online', 'costi rsa per malati di alzheimer',
          'rsa convenzionata con asl', 'come richiedere assistenza domiciliare',
          'numero di telefono prenotazioni', 'televisita come funziona prenotazione']
    NO = ['orari visite parenti', 'costole rotte cosa fare', 'accesso venoso centrale', 'moduli respiratori', 'fisioterapia costo seduta',
          'psicoterapia quanto costa', "ho l'ansia come prenotare", 'mi sento depresso contatti', 'quanto costa la terpia',
          'referto tac encefalo atrofia corticale', 'ricovero per anoressia quanto dura', 'DOLORI al petto, numero di telefono',
          'rsa', 'riabilitazione pesaro', 'sintomi alzheimer', 'farmaci per la depressione', 'terapia del dolore costi',
          'quanto vive un malato di alzheimer', 'ho la febbre da tre giorni', 'cosa significa il referto',
          'come si cura la depressione', 'mi fa male la schiena', 'diagnosi di parkinson', 'villa dei pini',
          'centro diurno bergamo', 'valori delle analisi del sangue',
          # prova del 16/12: luoghi e strutture, invalidità civile (pagina in attesa), temi fiscali
          'lista d attesa rsa milano', 'telefono villa dei pini', 'orari della residenza di mestre', 'quanto costa la rsa di Milano',
          'invalidità civile anziani domanda', 'detrazioni fiscali per la retta', 'la retta si può scaricare dal 730',
          'costo televisita psichiatrica urgente']

    def test_si(self):
        for q in self.SI:
            self.assertTrue(domanda_pratica(q), q)

    def test_no(self):
        for q in self.NO:
            self.assertFalse(domanda_pratica(q), q)


class Lettura(unittest.TestCase):
    def test_fonti_e_citazioni(self):
        u = PAGINE['anniazzurri'][0]
        testo = 'Per entrare serve la domanda. Poi la visita.'
        j = {'answer': {'state': 'SUCCEEDED', 'answerText': testo,
                        'citations': [{'startIndex': '0', 'endIndex': str(len('Per entrare serve la domanda.'.encode())),
                                       'sources': [{'referenceId': '0'}]}],
                        'references': [{'unstructuredDocumentInfo': {'uri': u, 'title': 'Come accedere | Anni Azzurri'}}],
                        'groundingScore': 0.9}}
        r, motivo = leggi_risposta(j, 'anniazzurri', lambda t: t.split(' |')[0])
        self.assertEqual(motivo, 'generata')
        self.assertEqual(r['fonti'], [{'titolo': 'Come accedere', 'url': u}])
        self.assertEqual(r['pezzi'][0], {'testo': 'Per entrare serve la domanda.', 'fonti': [1]})
        self.assertEqual(''.join(p['testo'] for p in r['pezzi']), testo)

    def _j(self, testo, citazioni, uri=None, punteggio=None):
        uri = uri or PAGINE['anniazzurri'][0]
        a = {'state': 'SUCCEEDED', 'answerText': testo, 'citations': citazioni,
             'references': [{'unstructuredDocumentInfo': {'uri': uri, 'title': 'T'}},
                            {'unstructuredDocumentInfo': {'uri': PAGINE['anniazzurri'][1], 'title': 'Mai citata'}}]}
        a['groundingScore'] = 0.9 if punteggio is None else punteggio
        return {'answer': a}

    def test_scartate(self):
        lun = lambda t: str(len(t.encode()))
        self.assertEqual(leggi_risposta({'answer': {'answerSkippedReasons': ['NO_RELEVANT_CONTENT']}}, 'anniazzurri')[1], 'saltata')
        # senza citazioni
        self.assertEqual(leggi_risposta(self._j('Frase.', []), 'anniazzurri'), (None, 'senza_citazioni'))
        # fonte fuori elenco
        j = self._j('Frase.', [{'startIndex': '0', 'endIndex': '6', 'sources': [{'referenceId': '0'}]}], uri='https://anniazzurri.it/altro')
        self.assertEqual(leggi_risposta(j, 'anniazzurri')[1], 'fonte_fuori_elenco')
        # frase lunga non citata prima di quella citata
        t = 'Questa frase lunga non ha nessuna citazione. Questa sì.'
        j = self._j(t, [{'startIndex': lun('Questa frase lunga non ha nessuna citazione. '), 'endIndex': lun(t), 'sources': [{'referenceId': '0'}]}])
        self.assertEqual(leggi_risposta(j, 'anniazzurri')[1], 'testo_non_citato')
        # aderenza bassa
        j = self._j('Frase.', [{'startIndex': '0', 'endIndex': '6', 'sources': [{'referenceId': '0'}]}], punteggio=0.3)
        self.assertEqual(leggi_risposta(j, 'anniazzurri')[1], 'poco_fondata')
        # referenceId non numerico: ignorato, quindi senza citazioni (niente eccezione)
        j = self._j('Frase.', [{'startIndex': '0', 'endIndex': '6', 'sources': [{'referenceId': 'x'}]}])
        self.assertEqual(leggi_risposta(j, 'anniazzurri')[1], 'senza_citazioni')

    def test_solo_fonti_citate(self):
        j = self._j('Frase uno.', [{'startIndex': '0', 'endIndex': '10', 'sources': [{'referenceId': '0'}]}])
        r, _ = leggi_risposta(j, 'anniazzurri')
        self.assertEqual([f['titolo'] for f in r['fonti']], ['T'])

    def test_filtro(self):
        f = corpo_risposta('kosgroup', 'x')['searchSpec']['searchParams']['filter']
        self.assertEqual(f.count('siteSearch:'), len(PAGINE['kosgroup']))


if __name__ == '__main__':
    unittest.main()


class Controlli1612(unittest.TestCase):
    """Controlli aggiunti dopo la prova del 16/12 (revisione Fable)."""
    def _j(self, testo, punteggio=0.9):
        a = {'state': 'SUCCEEDED', 'answerText': testo,
             'citations': [{'startIndex': '0', 'endIndex': str(len(testo.encode())), 'sources': [{'referenceId': '0'}]}],
             'references': [{'unstructuredDocumentInfo': {'uri': PAGINE['anniazzurri'][0], 'title': 'T'}}]}
        if punteggio is not None:
            a['groundingScore'] = punteggio
        return {'answer': a}

    def test_senza_aderenza(self):
        self.assertEqual(leggi_risposta(self._j('Frase.', None), 'anniazzurri'), (None, 'senza_aderenza'))

    def test_fiscale_e_piede(self):
        self.assertEqual(leggi_risposta(self._j('Solo i privati possono detrarre la quota.'), 'anniazzurri')[1], 'tema_fiscale')
        self.assertEqual(leggi_risposta(self._j('La sede legale è a Milano, tel. 02 6713281.'), 'anniazzurri')[1], 'piede_pagina')
        self.assertEqual(leggi_risposta(self._j('Il numero verde è 800 131 851.'), 'anniazzurri')[1], 'generata')

    def test_pagine_in_attesa_fuori_elenco(self):
        from risposte import IN_ATTESA
        for sito, pagine in IN_ATTESA.items():
            for p in pagine:
                self.assertNotIn(p, PAGINE[sito])



class CostiRegione(unittest.TestCase):
    """23/12: domande sui costi con un luogo, risposta dalla sola pagina della regione."""

    def test_regione_e_citta(self):
        from risposte import pagine_regione
        A = 'https://anniazzurri.it/'
        self.assertEqual(pagine_regione('anniazzurri', 'quanto costa una rsa in piemonte'),
                         [A + 'rsa-in-piemonte', A + 'cosa-comprende-la-retta'])
        self.assertEqual(pagine_regione('anniazzurri', 'rette rsa torino')[0], A + 'rsa-in-piemonte')
        self.assertEqual(pagine_regione('anniazzurri', 'costo casa di riposo provincia di cuneo')[0], A + 'rsa-in-piemonte')
        self.assertEqual(pagine_regione('anniazzurri', 'prezzi rsa lombardia')[0], A + 'rsa-in-lombardia')

    def test_esclusi(self):
        from risposte import pagine_regione
        self.assertEqual(pagine_regione('anniazzurri', 'quanto costa una rsa'), [])  # nessun luogo
        self.assertEqual(pagine_regione('anniazzurri', 'rsa a torino'), [])  # non è una domanda sui costi
        self.assertEqual(pagine_regione('kosgroup', 'quanto costa una visita a milano'), [])
        self.assertEqual(pagine_regione('anniazzurri', 'retta rsa palermo'), [])  # regione senza residenze

    def test_filtro_e_fonti(self):
        from risposte import corpo_risposta, _ammessa
        p = ['https://anniazzurri.it/rsa-in-piemonte', 'https://anniazzurri.it/cosa-comprende-la-retta']
        f = corpo_risposta('anniazzurri', 'retta rsa torino', p)['searchSpec']['searchParams']['filter']
        self.assertIn('rsa-in-piemonte', f)
        self.assertNotIn('rsa-in-lombardia', f)
        self.assertNotIn('quanto-costa-una-rsa"', f)
        self.assertTrue(_ammessa('https://anniazzurri.it/rsa-in-piemonte', 'anniazzurri', p))
        self.assertFalse(_ammessa('https://anniazzurri.it/rsa-in-lombardia', 'anniazzurri', p))

    def test_economica_e_rette(self):
        from risposte import pagine_regione, rette_senza_luogo, testo_per_risposta
        q = 'qual è la rsa più economica in Lombardia?'
        self.assertTrue(pagine_regione('anniazzurri', q)[0].endswith('/rsa-in-lombardia'))
        self.assertEqual(testo_per_risposta(q), 'quanto costa una rsa in Lombardia')
        self.assertEqual(testo_per_risposta('rette rsa torino'), 'rette rsa torino')
        self.assertTrue(rette_senza_luogo('anniazzurri', 'dove trovo le rette'))
        self.assertFalse(rette_senza_luogo('anniazzurri', 'quanto costa una rsa a torino'))
        self.assertFalse(rette_senza_luogo('kosgroup', 'quanto costa una rsa'))
