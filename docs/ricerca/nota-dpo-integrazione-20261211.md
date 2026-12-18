# Integrazione alla scheda privacy: luoghi nella ricerca e trascrizione dei video

Danilo Bernabeo · 11 dicembre 2026

> Sostituita dall'integrazione del 18/12 (`nota-dpo-integrazione-20261218.md`), che riunisce le note dell'11/12 e del 15/12.

Integra la scheda tecnica della nuova ricerca interna (25/11, aggiornata il 1/12) con due novità nate dopo il parere. Nessuna delle due tratta dati personali degli utenti dei siti.

## 1. Ricerca interna: luoghi e collegamento alla mappa

- Quando la ricerca contiene un comune, una provincia o una regione, il servizio mostra sopra i risultati le strutture della zona o, se non ce ne sono, le tre più vicine con la distanza. Il calcolo avviene nel servizio intermedio, su due elenchi pubblici: i comuni ISTAT e le sedi dei due siti.
- Il nome del luogo non viene registrato: nei registri del servizio resta solo il tipo di luogo (comune, provincia o regione), come già avviene per le altre regole.
- Sotto l'elenco c'è un collegamento alla mappa delle strutture (store locator RetailTune) già filtrata sulla zona. Il collegamento porta nell'indirizzo solo la sigla della provincia o il nome della regione (per esempio `?province=MI`), mai il testo della ricerca. La scheda del 1/12 diceva che la ricerca non passa dati alla mappa: con questa modifica le passa solo il filtro geografico, che non è un dato personale.
- La mappa carica Google Maps solo dopo il consenso «Marketing» dato con il banner dei cookie (controllo sugli ambienti di prova dell'11/12: senza consenso nessuna richiesta verso Google, l'elenco delle strutture resta disponibile).

## 2. Trascrizione dei video del canale YouTube di KOS

Un lavoro collegato alla sezione Video di kosgroup.com usa lo stesso progetto Google Cloud (`kos-ricerca`) per scrivere la trascrizione dei video, da pubblicare sotto ciascun video per renderlo leggibile ai motori di ricerca e agli assistenti AI.

- **Servizio**: Gemini (modello `gemini-3.5-flash`) su Vertex AI, regione europea esplicita `europe-west3` (Francoforte). È il primo uso di Gemini nel progetto: la ricerca usa un servizio diverso (Vertex AI Search, regione UE).
- **Dati in ingresso**: solo l'indirizzo di video pubblici del canale YouTube di KOS; il video viene letto da Google. Nessun dato degli utenti dei siti.
- **Dati in uscita**: il testo della trascrizione, salvato come bozza nel sito e riletto dalla redazione prima della pubblicazione.
- **Persone nei video**: medici e personale di KOS, e in alcuni video pazienti che raccontano la propria esperienza. Per le testimonianze di pazienti la trascrizione è bloccata: si sblocca solo per i video con un consenso che copre anche la trascrizione e la pubblicazione del testo.
- **Accesso**: un account di servizio dedicato con il solo ruolo per usare i modelli; la chiave è un'impostazione riservata del sito, non nel codice.
- **Addestramento**: secondo i termini di Google Cloud, i dati inviati a Vertex AI non vengono usati per addestrare i modelli.
- **Costo**: meno di un centesimo per video, con un avviso di spesa sul progetto.

Finché il DPO non si esprime, sul sito di produzione non viene pubblicata nessuna trascrizione; le prove avvengono solo sull'ambiente di prova.

## 3. Punti per il DPO

1. Conferma che il collegamento alla mappa con il solo filtro geografico non richiede modifiche alla valutazione.
2. Conferma dell'uso di Gemini su Vertex AI in `europe-west3` per la trascrizione di video pubblici di KOS.
3. Testimonianze dei pazienti: il modulo di consenso usato per i video copre anche la trascrizione e la pubblicazione del testo? Se no, quei video restano esclusi, oppure serve un consenso aggiornato.
4. Da verificare prima della produzione: se il modello `gemini-3.5-flash` è in disponibilità generale o in anteprima. I modelli in anteprima hanno condizioni d'uso proprie e in quel caso si sceglie un modello in disponibilità generale.
