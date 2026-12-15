import unittest
from risposte import domanda_pratica, leggi_risposta, PAGINE, corpo_risposta


class Pratiche(unittest.TestCase):
    SI = ['quanto costa la retta di una rsa?', 'lista d attesa rsa milano', 'accesso in rsa requisiti', 'telefono villa dei pini',
          'come entrare in rsa', 'quanto costa una rsa', 'cosa comprende la retta', 'documenti per ingresso in rsa',
          'come fare domanda di ricovero temporaneo', 'orari visite parenti', 'contatti anni azzurri',
          'come prenotare una visita', 'ritiro referti online', 'costi rsa per malati di alzheimer',
          'rsa convenzionata con asl', 'come richiedere assistenza domiciliare', 'invalidità civile anziani domanda',
          'numero di telefono prenotazioni', 'televisita come funziona prenotazione']
    NO = ['costole rotte cosa fare', 'accesso venoso centrale', 'moduli respiratori', 'fisioterapia costo seduta',
          'psicoterapia quanto costa', "ho l'ansia come prenotare", 'mi sento depresso contatti', 'quanto costa la terpia',
          'referto tac encefalo atrofia corticale', 'ricovero per anoressia quanto dura', 'DOLORI al petto, numero di telefono',
          'rsa', 'riabilitazione pesaro', 'sintomi alzheimer', 'farmaci per la depressione', 'terapia del dolore costi',
          'quanto vive un malato di alzheimer', 'ho la febbre da tre giorni', 'cosa significa il referto',
          'come si cura la depressione', 'mi fa male la schiena', 'diagnosi di parkinson', 'villa dei pini',
          'centro diurno bergamo', 'valori delle analisi del sangue']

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
                        'references': [{'unstructuredDocumentInfo': {'uri': u, 'title': 'Come accedere | Anni Azzurri'}}]}}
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
        if punteggio is not None:
            a['groundingScore'] = punteggio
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
