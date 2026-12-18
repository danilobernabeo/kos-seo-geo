# Integrazione alla scheda privacy: registro delle ricerche

Danilo Bernabeo · 15 dicembre 2026

> Sostituita dall'integrazione del 18/12 (`nota-dpo-integrazione-20261218.md`), che aggiunge la scadenza degli aggregati, i clic e l'elenco di crisi.

Integra la scheda tecnica della nuova ricerca interna (25/11, aggiornata il 1/12) e la nota dell'11/12. Propone un cambiamento rispetto a quanto approvato: oggi il testo delle ricerche non viene salvato da nessuna parte; con questa proposta verrebbe conservato per 60 giorni, ripulito e senza nessun dato che identifichi chi cerca. Finché il DPO non si esprime, la registrazione resta spenta.

## 1. Perché serve

Dopo la messa online vogliamo regolare la ricerca sulle domande reali degli utenti, non solo sulle 64 ricerche di prova usate finora. Per farlo servono il testo delle ricerche e alcune informazioni sul risultato:

- quali sono le ricerche più frequenti e se il primo risultato è quello giusto;
- quali ricerche non trovano niente o trovano solo risultati deboli, cioè contenuti che mancano sui siti;
- su quale risultato si clicca, per capire quanto vengono usate le pagine successive alla prima.

Le statistiche di ricerca di Google restano spente: il registro è del progetto, sotto il nostro controllo.

## 2. Cosa si registra

Per ogni ricerca:

- il testo della ricerca, dopo la pulizia descritta al paragrafo 4;
- il sito (kosgroup.com o anniazzurri.it), la sezione e la pagina dei risultati;
- il numero di risultati e alcuni indicatori del servizio: risultati deboli, scorciatoia, pagina servizio in cima, tipo di luogo (comune, provincia, regione);
- l'ora, arrotondata all'ora.

Quando l'utente clicca un risultato, la pagina invia al servizio la ricerca e la posizione del risultato cliccato (primo, secondo…), con le stesse regole.

## 3. Cosa non si registra

- Indirizzo IP, browser, pagina di provenienza: continuano a essere esclusi dai log con il filtro già descritto nella scheda.
- Cookie, identificativi di sessione o di dispositivo: la ricerca non ne usa e non ne crea.
- Nessun dato collega due ricerche alla stessa persona.

## 4. Pulizia prima del salvataggio

- Il testo salvato è quello già ripulito dal servizio prima dell'invio a Vertex AI Search: indirizzi email, numeri di telefono, codici fiscali, date, età, codici alfanumerici (come numeri di pratica o di referto) e sequenze lunghe di cifre sono tolti.
- Le ricerche che fanno comparire il riquadro con i numeri di aiuto (ricerche di crisi) non vengono registrate nel testo: resta solo l'indicazione «crisi» con l'ora.

## 5. Dove e per quanto tempo

- **Dove:** una tabella BigQuery nel progetto Google Cloud `kos-ricerca`, con i dati conservati in Europa.
- **Dettaglio: 60 giorni.** La tabella è divisa per giorno e ogni giornata si cancella da sola dopo 60 giorni, senza interventi manuali. In ogni momento il registro contiene solo gli ultimi 60 giorni.
- **Perché 60:** coprono un ciclo di lavoro completo, cioè circa quattro settimane di osservazione, la regolazione e la verifica dopo la regolazione. Con 30 giorni il confronto tra prima e dopo si potrebbe fare solo sui conteggi aggregati: è possibile, se il DPO lo preferisce.
- **Aggregati:** una volta al mese, prima della cancellazione, si conservano solo le ricerche fatte almeno 5 volte nel mese, con il numero di volte e gli indicatori. Le ricerche rare, che sono quelle che potrebbero contenere riferimenti personali, non restano negli aggregati.

## 6. Chi accede

- Solo Danilo Bernabeo, con le credenziali del progetto `kos-ricerca`.
- I resoconti per KOS contengono solo dati aggregati: ricerche frequenti, ricerche senza risultato, posizioni cliccate.
- I dati non escono dal progetto e non vengono usati per altri scopi, né per addestrare modelli.

## 7. Punti per il DPO

1. Conferma della registrazione del testo delle ricerche con le regole dei paragrafi 2-4.
2. Conferma del periodo di conservazione del dettaglio: 60 giorni (in alternativa 30) e degli aggregati mensili con la soglia di 5 ricerche.
3. Se serve aggiornare l'informativa privacy dei due siti per citare il registro delle ricerche; se sì, preparo il testo da sottoporre.

## 8. Precisazione sulle risposte generate

Nelle prove abbiamo ampliato le pagine da cui l'AI può rispondere con alcune informazioni pratiche sulla vita in residenza: giornata tipo, pasti, assistenza notturna, differenza tra badante e assistente domiciliare. Per questo la descrizione del perimetro diventa «domande pratiche: ricovero, costi, moduli, contatti e servizi offerti nelle residenze». Le esclusioni restano invariate (sintomi, diagnosi, farmaci, terapie, situazioni personali, domande di crisi) e il trattamento dei dati non cambia.

