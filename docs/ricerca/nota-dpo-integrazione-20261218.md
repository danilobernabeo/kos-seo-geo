# Integrazione alla scheda privacy del 2 dicembre: novità dopo il parere

_Danilo Bernabeo · 18 dicembre 2026_

Questa nota integra la scheda tecnica della nuova ricerca interna nella versione del 2 dicembre 2026, concordata con il DPO. Riunisce in un solo documento le integrazioni dell'11/12 e del 15/12 e le sostituisce, aggiornate allo stato del 18/12.

| Novità | Stato | Paragrafo |
|---|---|---|
| Strutture della zona sopra i risultati | in uso nella prova | 1 |
| Mappa delle strutture nei risultati | in uso nella prova; correzione di RetailTune del 17/12 | 2 |
| Perimetro delle risposte generate | già comunicato il 15/12 | 3 |
| Elenco delle espressioni di crisi ampliato | in uso nella prova, da prendere atto | 4 |
| Registro delle ricerche | predisposto, **spento** fino alla conferma | 5 |
| Trascrizione dei video YouTube | **bloccata** fino alla conferma | 6 |

Le novità dei paragrafi 1-4 non trattano dati personali in più rispetto alla scheda. Il registro del paragrafo 5 invece cambia una cosa approvata: il testo delle ricerche, oggi mai salvato, verrebbe conservato per 60 giorni, ripulito e senza alcun dato che identifichi chi cerca.

## 1. Strutture della zona sopra i risultati

- Quando la ricerca contiene un comune, una provincia, una regione o il nome di una struttura, il servizio mostra sopra i risultati le strutture della zona, con telefono e orari. Se non ce ne sono, mostra le più vicine con la distanza, entro 100 km.
- Il calcolo avviene nel servizio intermedio, su due elenchi pubblici: i comuni ISTAT e le sedi dei due siti.
- Nei registri tecnici del servizio resta solo il tipo di luogo (comune, provincia o regione), non il nome. Il testo della ricerca, che può contenere il luogo, entra solo nel registro del paragrafo 5, se confermato.

## 2. Mappa delle strutture nei risultati

- Sotto le schede delle strutture compare una mappa compatta dello store locator di RetailTune con le stesse strutture. La pagina passa alla mappa solo gli identificativi delle strutture da mostrare, mai il testo della ricerca. Il collegamento «Apri la mappa a tutto schermo» porta alla mappa completa.
- La mappa carica Google Maps solo dopo il consenso «Marketing» dato con il banner dei cookie. Senza consenso, un pulsante permette di attivarla; le schede con telefono e orari restano comunque visibili.
- RetailTune è già nominata responsabile del trattamento.
- **Correzione del 17/12.** Su nostra domanda RetailTune ha confermato che le statistiche del widget registravano l'indirizzo completo della pagina, compresi i parametri: quindi anche gli identificativi delle strutture ed eventualmente il testo cercato. Dal 17/12, su entrambi i siti e anche nella mappa compatta, il widget invia solo dominio e percorso della pagina. Restano registrate le interazioni con la mappa, come la struttura su cui si clicca, che servono per le statistiche.
- Per la messa online restano da aggiornare la dichiarazione dei cookie (Cookiebot) e l'indirizzo definitivo della mappa.

## 3. Perimetro delle risposte generate

Nelle prove abbiamo ampliato le pagine da cui l'AI può rispondere con alcune informazioni pratiche sulla vita in residenza: giornata tipo, pasti, assistenza notturna, differenza tra badante e assistente domiciliare. Per questo la descrizione del perimetro diventa «domande pratiche: ricovero, costi, moduli, contatti e servizi offerti nelle residenze».

Le esclusioni restano invariate (sintomi, diagnosi, farmaci, terapie, situazioni personali, domande di crisi) e il trattamento dei dati non cambia.

## 4. Elenco delle espressioni di crisi

La scheda prevede un elenco chiuso di espressioni che, quando compaiono in una ricerca, mostrano un riquadro fisso con il 112 e le linee di ascolto sopra i risultati, senza risposta generata. Nelle verifiche del 17/12 l'elenco si è rivelato troppo stretto: per esempio non riconosceva «ho paura di fare del male a mia madre, non dormo da settimane e non ce la faccio più».

L'elenco ora comprende anche:

- frasi in terza persona («mio padre dice che vuole morire»);
- pensieri di morte espressi in modo indiretto («vorrei non svegliarmi più», «sono un peso»);
- la paura di fare del male a un familiare;
- gesti già compiuti («ho preso troppe pastiglie apposta»);
- lo sfinimento («non ce la faccio più»).

Sono esclusi gli usi comuni delle stesse parole: «farla finita con il fumo», «non ce la faccio più a salire le scale», «morire a casa», «suicidio assistito».

L'elenco è stato provato su 150 frasi scritte da due revisori indipendenti prima di vedere l'elenco: tutte le 75 situazioni di crisi sono riconosciute. L'unico falso allarme è «overdose accidentale», dove il 112 è comunque pertinente. Il funzionamento resta quello approvato:

- elenco chiuso di espressioni;
- nessun uso dell'AI per riconoscere la crisi;
- nessuna risposta generata;
- nessuna registrazione del testo (paragrafo 5).

## 5. Registro delle ricerche

### Perché serve

Vogliamo regolare la ricerca sulle domande reali degli utenti, non solo sulle ricerche di prova usate finora (circa 160). Per farlo servono il testo delle ricerche e alcune informazioni sul risultato:

- quali sono le ricerche più frequenti e se il primo risultato è quello giusto;
- quali ricerche non trovano niente o trovano solo risultati deboli, cioè contenuti che mancano sui siti e che la redazione può scrivere;
- su quale risultato si clicca.

Vorremmo accenderlo già durante la prova con un gruppo ristretto di colleghi KOS. Le statistiche di ricerca di Google restano spente: il registro è del progetto, sotto il nostro controllo.

### Cosa si registra

Per ogni ricerca:

- il testo della ricerca, dopo la pulizia descritta sotto;
- il sito (kosgroup.com o anniazzurri.it), l'ambiente (sito di prova o pubblico), la sezione e la pagina dei risultati;
- il numero di risultati e alcuni indicatori del servizio: risultati deboli, risposta generata, riga «A chi chiedere», scorciatoia, correzione automatica, tipo di luogo;
- l'ora, arrotondata all'ora.

Quando l'utente clicca un risultato, la pagina invia al servizio la ricerca ripulita, la posizione del risultato cliccato (primo, secondo…) e il suo indirizzo, che è sempre una pagina dei due siti. L'invio non usa cookie e non blocca il clic.

### Cosa non si registra

- Indirizzo IP, browser, pagina di provenienza: continuano a essere esclusi dai log con il filtro già descritto nella scheda.
- Cookie, identificativi di sessione o di dispositivo: la ricerca non ne usa e non ne crea.
- Nessun dato collega due ricerche alla stessa persona.
- Le ricerche fatte da noi per misurare la qualità sono escluse.

### Pulizia prima del salvataggio

- Il testo salvato è quello già ripulito dal servizio prima dell'invio a Vertex AI Search. Sono tolti:
  - indirizzi email e numeri di telefono;
  - codici fiscali;
  - date ed età;
  - codici alfanumerici, come numeri di pratica o di referto;
  - sequenze lunghe di cifre.
- Le ricerche di crisi (paragrafo 4) non vengono registrate nel testo: resta solo l'indicazione «crisi» con l'ora. Per queste ricerche non si registrano nemmeno i clic.

### Dove e per quanto tempo

- **Dove:** il dataset BigQuery `registro` nel progetto Google Cloud `kos-ricerca`, con i dati conservati in Europa (regione UE).
- **Dettaglio: 60 giorni.** Le tabelle delle ricerche e dei clic sono divise per giorno, e ogni giornata si cancella da sola dopo 60 giorni, senza interventi manuali. In ogni momento il registro contiene solo gli ultimi 60 giorni.
- **Perché 60:** coprono un ciclo di lavoro completo, cioè circa quattro settimane di osservazione, la regolazione e la verifica dopo la regolazione. Con 30 giorni il confronto tra prima e dopo si potrebbe fare solo sui conteggi aggregati: è possibile, se il DPO lo preferisce.
- **Aggregati mensili: 25 mesi.** Una volta al mese, prima che il dettaglio scada, si conservano solo le ricerche del sito pubblico fatte almeno 3 volte nel mese, con il numero di volte e gli indicatori. Le ricerche rare, che sono quelle che potrebbero contenere riferimenti personali, non restano negli aggregati. Ogni mese di aggregati si cancella da solo dopo circa 25 mesi (760 giorni): bastano per confrontare lo stesso mese di due anni diversi.
- **Soglia: 3 ricerche al mese.** È più bassa dei 5 indicati il 15/12 perché i volumi di ricerca interna, soprattutto su anniazzurri.it, sono contenuti: con 5 resterebbero pochissime righe. Una ricerca deve comunque ripetersi almeno tre volte nello stesso mese, quindi le ricerche individuali non restano. Dopo il primo mese verificheremo la soglia sui volumi reali; ogni modifica sarà comunicata prima.

### Chi accede

- Solo Danilo Bernabeo, con le credenziali del progetto `kos-ricerca`. Il servizio di ricerca può scrivere solo nel dataset del registro.
- I resoconti per KOS contengono solo dati aggregati: ricerche frequenti, ricerche senza risultato, posizioni cliccate.
- I dati non escono dal progetto e non vengono usati per altri scopi, né per addestrare modelli.

## 6. Trascrizione dei video del canale YouTube di KOS

Un lavoro collegato alla sezione Video di kosgroup.com usa lo stesso progetto Google Cloud (`kos-ricerca`) per scrivere la trascrizione dei video. La trascrizione va pubblicata sotto ciascun video, per renderlo leggibile ai motori di ricerca e agli assistenti AI.

- **Servizio:** Gemini su Vertex AI, regione europea esplicita `europe-west3` (Francoforte). È il primo uso di Gemini nel progetto: la ricerca usa un servizio diverso (Vertex AI Search, regione UE).
- **Dati in ingresso:** solo l'indirizzo di video pubblici del canale YouTube di KOS; il video viene letto da Google. Nessun dato degli utenti dei siti.
- **Dati in uscita:** il testo della trascrizione, salvato come bozza nel sito e riletto dalla redazione prima della pubblicazione.
- **Persone nei video:** medici e personale di KOS, e in alcuni video pazienti che raccontano la propria esperienza. Per le testimonianze di pazienti la trascrizione è bloccata: si sblocca solo per i video con un consenso che copre anche la trascrizione e la pubblicazione del testo.
- **Accesso:** un account di servizio dedicato con il solo ruolo per usare i modelli; la chiave è un'impostazione riservata del sito, non nel codice.
- **Addestramento:** secondo i termini di Google Cloud, i dati inviati a Vertex AI non vengono usati per addestrare i modelli.
- **Costo:** meno di un centesimo per video, con un avviso di spesa sul progetto.
- **Modello:** in produzione si usa un modello Gemini in disponibilità generale, non in anteprima, perché i modelli in anteprima hanno condizioni d'uso proprie.

Finché il DPO non si esprime, sul sito di produzione non viene pubblicata nessuna trascrizione; le prove avvengono solo sull'ambiente di prova.

## 7. Punti per il DPO

1. **Mappa delle strutture (paragrafo 2):** conferma che la mappa nei risultati, con i soli identificativi delle strutture e la correzione di RetailTune del 17/12, non richiede modifiche alla valutazione.
2. **Elenco di crisi (paragrafo 4):** presa d'atto dell'ampliamento. Dopo la conferma aggiorno la scheda.
3. **Registro delle ricerche (paragrafo 5):** conferma della registrazione del testo delle ricerche e dei clic, anche durante la prova con i colleghi KOS.
4. **Conservazione del registro:**
   - dettaglio: 60 giorni (in alternativa 30);
   - aggregati mensili: soglia di 3 ricerche al mese e scadenza a 25 mesi.
5. **Informativa privacy:** se serve aggiornare l'informativa dei due siti per citare il registro delle ricerche. Se sì, preparo il testo da sottoporre.
6. **Trascrizione dei video (paragrafo 6):** conferma dell'uso di Gemini su Vertex AI in `europe-west3` per la trascrizione di video pubblici di KOS.
7. **Testimonianze dei pazienti:** il modulo di consenso usato per i video copre anche la trascrizione e la pubblicazione del testo? Se no, quei video restano esclusi, oppure serve un consenso aggiornato.
