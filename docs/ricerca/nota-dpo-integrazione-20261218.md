# Integrazione alla scheda privacy: registro delle ricerche ed elenco di crisi

_Danilo Bernabeo · 18 dicembre 2026_

Questa nota integra la scheda tecnica della nuova ricerca interna (25/11, aggiornata il 1/12) e la nota dell'11/12. Sostituisce l'integrazione del 15/12 sul registro delle ricerche: il contenuto è lo stesso, con alcune modifiche. Gli aggregati mensili ora hanno una scadenza e una soglia di 3 ricerche invece di 5, sono precisati i clic e c'è un paragrafo nuovo sull'elenco delle espressioni di crisi.

Rispetto a quanto approvato cambiano due cose:

- il testo delle ricerche, oggi mai salvato, verrebbe conservato per 60 giorni, ripulito e senza alcun dato che identifichi chi cerca;
- l'elenco delle espressioni che fanno comparire il riquadro di crisi è più ampio.

Il registro è già predisposto ma resta spento fino alla conferma scritta del DPO.

## 1. Perché serve il registro

Vogliamo regolare la ricerca sulle domande reali degli utenti, non solo sulle ricerche di prova usate finora (circa 160). Per farlo servono il testo delle ricerche e alcune informazioni sul risultato:

- quali sono le ricerche più frequenti e se il primo risultato è quello giusto;
- quali ricerche non trovano niente o trovano solo risultati deboli, cioè contenuti che mancano sui siti e che la redazione può scrivere;
- su quale risultato si clicca.

Vorremmo accenderlo già durante la prova con un gruppo ristretto di colleghi KOS. Le statistiche di ricerca di Google restano spente: il registro è del progetto, sotto il nostro controllo.

## 2. Cosa si registra

Per ogni ricerca:

- il testo della ricerca, dopo la pulizia descritta al paragrafo 4;
- il sito (kosgroup.com o anniazzurri.it), l'ambiente (sito di prova o pubblico), la sezione e la pagina dei risultati;
- il numero di risultati e alcuni indicatori del servizio: risultati deboli, risposta generata, riga «A chi chiedere», scorciatoia, correzione automatica, tipo di luogo;
- l'ora, arrotondata all'ora.

Quando l'utente clicca un risultato, la pagina invia al servizio la ricerca ripulita, la posizione del risultato cliccato (primo, secondo…) e il suo indirizzo, che è sempre una pagina dei due siti. L'invio non usa cookie e non blocca il clic.

## 3. Cosa non si registra

- Indirizzo IP, browser, pagina di provenienza: continuano a essere esclusi dai log con il filtro già descritto nella scheda.
- Cookie, identificativi di sessione o di dispositivo: la ricerca non ne usa e non ne crea.
- Nessun dato collega due ricerche alla stessa persona.
- Le ricerche fatte da noi per misurare la qualità sono escluse.

## 4. Pulizia prima del salvataggio

- Il testo salvato è quello già ripulito dal servizio prima dell'invio a Vertex AI Search. Sono tolti:
  - indirizzi email e numeri di telefono;
  - codici fiscali;
  - date ed età;
  - codici alfanumerici, come numeri di pratica o di referto;
  - sequenze lunghe di cifre.
- Le ricerche che fanno comparire il riquadro con i numeri di aiuto (ricerche di crisi) non vengono registrate nel testo: resta solo l'indicazione «crisi» con l'ora. Per queste ricerche non si registrano nemmeno i clic.

## 5. Dove e per quanto tempo

- **Dove:** il dataset BigQuery `registro` nel progetto Google Cloud `kos-ricerca`, con i dati conservati in Europa (regione UE).
- **Dettaglio: 60 giorni.** Le tabelle delle ricerche e dei clic sono divise per giorno, e ogni giornata si cancella da sola dopo 60 giorni, senza interventi manuali. In ogni momento il registro contiene solo gli ultimi 60 giorni.
- **Perché 60:** coprono un ciclo di lavoro completo, cioè circa quattro settimane di osservazione, la regolazione e la verifica dopo la regolazione. Con 30 giorni il confronto tra prima e dopo si potrebbe fare solo sui conteggi aggregati: è possibile, se il DPO lo preferisce.
- **Aggregati mensili: 25 mesi.** Una volta al mese, prima che il dettaglio scada, si conservano solo le ricerche del sito pubblico fatte almeno 3 volte nel mese, con il numero di volte e gli indicatori. Le ricerche rare, che sono quelle che potrebbero contenere riferimenti personali, non restano negli aggregati. Ogni mese di aggregati si cancella da solo dopo circa 25 mesi (760 giorni): bastano per confrontare lo stesso mese di due anni diversi.
- **Soglia: 3 ricerche al mese.** È più bassa dei 5 indicati il 15/12 perché i volumi di ricerca interna, soprattutto su anniazzurri.it, sono contenuti: con 5 resterebbero pochissime righe. Una ricerca deve comunque ripetersi almeno tre volte nello stesso mese, quindi le ricerche individuali non restano. Dopo il primo mese verificheremo la soglia sui volumi reali; ogni modifica sarà comunicata prima.

## 6. Chi accede

- Solo Danilo Bernabeo, con le credenziali del progetto `kos-ricerca`. Il servizio di ricerca può scrivere solo nel dataset del registro.
- I resoconti per KOS contengono solo dati aggregati: ricerche frequenti, ricerche senza risultato, posizioni cliccate.
- I dati non escono dal progetto e non vengono usati per altri scopi, né per addestrare modelli.

## 7. Elenco delle espressioni di crisi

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
- nessuna registrazione del testo (paragrafo 4).

## 8. Punti per il DPO

1. Conferma della registrazione del testo delle ricerche e dei clic, con le regole dei paragrafi 2-4, anche durante la prova con i colleghi KOS.
2. Conferma dei periodi di conservazione:
   - dettaglio: 60 giorni (in alternativa 30);
   - aggregati mensili: soglia di 3 ricerche al mese e scadenza a 25 mesi.
3. Presa d'atto dell'ampliamento dell'elenco delle espressioni di crisi (paragrafo 7). Dopo la conferma aggiorno la scheda.
4. Se serve aggiornare l'informativa privacy dei due siti per citare il registro delle ricerche. Se sì, preparo il testo da sottoporre.

## 9. Precisazione sulle risposte generate (già comunicata il 15/12)

Nelle prove abbiamo ampliato le pagine da cui l'AI può rispondere con alcune informazioni pratiche sulla vita in residenza: giornata tipo, pasti, assistenza notturna, differenza tra badante e assistente domiciliare. Per questo la descrizione del perimetro diventa «domande pratiche: ricovero, costi, moduli, contatti e servizi offerti nelle residenze».

Le esclusioni restano invariate (sintomi, diagnosi, farmaci, terapie, situazioni personali, domande di crisi) e il trattamento dei dati non cambia.
