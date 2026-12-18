# Extra aa-radio: nuova Radio Anni Azzurri (consulenza)

Scopo: consulenza per il gruppo di lavoro KOS sul rifacimento della pagina e del progetto Radio Anni Azzurri
(richiesta di Danilo, 16/12/2026, fase di brainstorming). Nessun elemento del sito toccato.

- `consulenza-radio-anni-azzurri-20261216.md`: analisi della pagina attuale, delle grandi radio italiane, dei casi
  analoghi (radio per anziani e demenza, gruppi di RSA), evidenze, proposta, rischi e domande per KOS.
  Docx in formato KOS: `docs/docx/consulenza-radio-anni-azzurri-20261216.docx`.
- Fonti: due ricerche indipendenti (agenti) del 16/12, revisione indipendente Fable prima della consegna.
- `prompt-chat-radio-20261217.md`: prompt per la chat dedicata (17/12). Esigenza di Danilo: rendere riascoltabili
  e classificati i contenuti prodotti (rubriche, puntate, podcast, eventi) in una pagina/web app accanto alla
  diretta; obiettivi relazione con le famiglie, notorietà, contatti. Fase 1 delegata alla chat: fattibilità,
  funzionamento di una web radio, licenze, domande per l'incontro con il fornitore, architettura minima.
- `fattibilita-radio-anni-azzurri-20261217.md` (fase 1, 17/12): come funziona una web radio (diagramma
  `diagramma-catena.png`, generato da `diagramma-catena.py`), mappa delle funzioni con costo, complessità e rischio,
  licenze per uso, domande per l'incontro con newradio.it, prima versione consigliata «Riascolta le rubriche» (Spreaker Broadcaster, un programma per rubrica, player nostro) e varianti. Aggiornato la sera del 17/12 (hosting dei file, piano e pubblicità Spreaker, eventi in diretta), seconda revisione Fable.
  Docx in formato KOS: `docs/docx/fattibilita-radio-anni-azzurri-20261217.docx`.
- `domande-fornitore-radio-20261217.md`: versione breve stampabile delle domande (al tavolo / per iscritto).
  Docx: `docs/docx/domande-fornitore-radio-20261217.docx`.
- Rigenerazione dei docx: il Markdown principale va passato a `scripts/docs/impagina-kos.js` con la riga dell'immagine
  sostituita da `&#91;embedded content&#93;` e gli argomenti `extra/aa-radio/diagramma-catena.png 640x398`
  (`SOTTOTITOLO="Radio Anni Azzurri · Fase 1: fattibilità e incontro con il fornitore"`,
  `INTESTAZIONE="Documento riservato - destinato a Gruppo KOS."`). In `impagina-kos.js` aggiunte le larghezze delle
  tabelle con intestazione «Funzione», «Uso» e «Che cosa offre il fornitore».
- Elementi del sito: nessuno toccato. Per gli sviluppi successivi servono il coordinamento sulla pagina
  `/radio-anni-azzurri` (164) e sul chunk `spotify-e-app-radio` (elementi del progetto dal 24/11), sul dato strutturato
  (libreria comune) e sull'head (PWA).
- Verifica del 18/12 (browser): flusso Icecast 2.4.2 MP3 128 kbps in HTTPS (`https://nr3.newradio.it:18306/stream`),
  riproducibile da anniazzurri.it; regia MB Studio; dati «in onda» in `play5.newradio.it/stream/onairtxt/4206` e
  `status-json.xsl`, senza CORS per anniazzurri.it (lettura dal nostro server con cache breve, o CORS dal fornitore).
  Documento e domande aggiornati.
