# Nuova ricerca interna dei siti: scheda tecnica per la valutazione privacy

Gruppo KOS, kosgroup.com e anniazzurri.it. 25/11/2026, aggiornata il 1/12/2026 con le precisioni chieste nella call del
27/11, Danilo Bernabeo. Parere richiesto entro il 4/12/2026.

## 1. Scopo

La ricerca interna dei due siti, oggi fornita da Yext, va sostituita entro fine gennaio 2027. La soluzione proposta usa
Google Vertex AI Search nel progetto Google Cloud di KOS: usa l'account Google Cloud che KOS ha già, senza nuovi
contratti né canoni. Questa scheda descrive il sistema che andrebbe in produzione,
i dati che tratta e le misure previste, più i dati trattati nella fase di test appena conclusa. La decisione sulla
soluzione è prevista per il 4/12/2026.

## 2. Come funziona

```
1. Browser ──► Sito (MODX Cloud)        apre la pagina dei risultati, es. /it/cerca?q=…
                                        (il sito restituisce la pagina vuota e non salva la ricerca)
2. Browser ──► Servizio intermedio      la pagina invia il testo della ricerca
               programma di KOS su Cloud Run, regione UE
               toglie contatti e codici ──► Vertex AI Search (regione UE, solo pagine pubbliche dei siti)
3. Servizio intermedio ──► Browser      restituisce i risultati, che la pagina mostra all'utente
```

- L'utente scrive una ricerca nella barra del sito e si apre la pagina dei risultati, che all'inizio non
  mostra nulla: il sito non interroga il motore di ricerca. È la pagina, nel browser dell'utente, a inviare il
  testo a un **servizio intermedio**: un programma scritto da me per KOS, ospitato su Google Cloud Run (regione UE) nel
  progetto di KOS. Il testo originale passa da qui solo per il tempo dell'elaborazione e non viene salvato: viaggia nel corpo della richiesta, che i log di
  Cloud Run non registrano. I dati tecnici della richiesta (indirizzo IP, browser, pagina di provenienza) sono esclusi
  dai log con un filtro (paragrafo 4).
- Il servizio intermedio toglie dal testo: email, numeri di telefono, codici fiscali, codici alfanumerici (es. codici di
  accesso ai referti o di prenotazione), età e date, poi inoltra la ricerca a Vertex AI Search e restituisce i risultati
  alla pagina. Il funzionamento della pulizia è descritto più in dettaglio qui sotto.
- **L'indice contiene solo contenuti pubblici dei siti**: pagine e PDF indicizzabili e collegati, letti dalle sitemap.
  Nessun dato di pazienti, ospiti o dipendenti entra nell'indice.
- L'unico dato dell'utente che entra nel sistema è il **testo della ricerca**, già ripulito. Il contenuto sanitario resta,
  perché è la ricerca stessa (es. «riabilitazione parkinson»).

### La pulizia del testo nel servizio intermedio

Funzionamento del servizio Cloud Run:

- **Nessuna intelligenza artificiale nella pulizia.** Il servizio applica regole fisse scritte da me per KOS
  (espressioni regolari): riconoscono la forma di un dato (un indirizzo email, un numero di telefono, un codice fiscale,
  un codice con lettere e cifre, un'età, una data) e lo tolgono dal testo prima che parta la ricerca. Le regole fanno
  sempre la stessa cosa sullo stesso testo, si possono leggere e verificare, e le decide KOS: Google non aggiunge
  filtri propri e Cloud Run si limita a eseguire il programma.
- **I nomi di persona non vengono tolti.** Una regola fissa non distingue in modo affidabile il nome di una persona da
  quello di una struttura, di un luogo o di un medico con una pagina pubblica sul sito (es. «San Martino»), che sono
  ricerche legittime e frequenti. Il nome eventualmente scritto dall'utente arriva quindi al motore di ricerca, ma non
  viene conservato: le statistiche di ricerca di Google sono spente e i log non contengono il testo (paragrafo 4).
- **Cosa resta registrato.** Il testo della ricerca, originale o ripulito, non viene salvato da nessuna parte. Il
  servizio registra soltanto quante volte scatta ciascuna regola (es. «email tolte: 3»), senza il testo, come metrica di
  Google Cloud. I log dell'applicazione (tempi, numero di risultati, conteggi) si conservano 30 giorni; le metriche, che
  sono solo numeri, circa due anni; il registro delle attività amministrative del progetto (chi ha modificato la
  configurazione, non le ricerche) 400 giorni, come previsto da Google Cloud.
- **Controllo periodico dopo l'avvio.** Per verificare che le regole funzionino, un campione delle ricerche già ripulite
  viene controllato con Google Sensitive Data Protection, in regione UE, che usa anche il riconoscimento automatico
  dei nomi tramite AI. Il controllo non modifica le ricerche e il testo non viene salvato: si registrano solo i conteggi
  per tipo di dato, escludendo i nomi delle strutture e dei professionisti che hanno una pagina pubblica sul sito. Se i
  conteggi mostrano dati sfuggiti alle regole, le regole si correggono.

## 3. Componenti e ambienti

| Componente | Dove | Note |
| --- | --- | --- |
| Siti kosgroup.com e anniazzurri.it | MODX Cloud (hosting attuale) | Pagina dei risultati; nessun dato della ricerca salvato |
| Servizio intermedio | Google Cloud Run, regione UE, progetto `kos-ricerca` | Pulizia del testo, limite giornaliero di ricerche; log senza il testo delle ricerche e senza indirizzo IP |
| Vertex AI Search (Discovery Engine) | Regione UE, stesso progetto | Un indice per sito; statistiche di ricerca di Google spente; campionamento di input e risposte da parte di Google non consentito; nessun addestramento sui dati |
| Credenziali | Account di servizio dedicato | Nessuna chiave da custodire: il servizio intermedio usa un'identità tecnica dedicata, con il solo permesso di fare ricerche; nessuna credenziale nel codice dei siti |
| Statistiche del sito (GA4) | Account GA4 di KOS, già in uso | Evento di ricerca con il numero di risultati, **senza il testo**: il testo è oscurato anche nell'indirizzo della pagina dei risultati (paragrafo 4) |

Il progetto Google Cloud `kos-ricerca` è sull'account Google di KOS marketing.kos2019@gmail.com («KOS group») ed è
collegato all'account di fatturazione «Kos Care». Accesso alla console: io ed eventualmente gli amministratori che mi
indicherà KOS.

## 4. Misure sui dati

- **Minimizzazione**: pulizia del testo nel servizio intermedio prima di Google; nessun identificativo dell'utente
  inviato al motore di ricerca (nessun cookie, nessun account, nessun evento utente).
- **Nessuna conservazione del testo da parte mia o di KOS**: i log del servizio intermedio registrano tempo e numero di
  risultati, non il testo. Il registro automatico delle richieste di Cloud Run conterrebbe indirizzo IP, browser e
  pagina di provenienza dell'utente: un filtro di esclusione dei log lo scarta, quindi questi dati non vengono
  conservati. Le statistiche di ricerca di Google, che conserverebbero il testo, sono spente sulle app di
  produzione: si spengono solo alla creazione dell'app, quindi le app di produzione nascono così. I log di Google Cloud
  registrano la richiesta con il testo oscurato (verificato il 16/11).
- **Statistiche del sito (GA4)**: la pagina dei risultati ha il testo della ricerca nell'indirizzo (es.
  `/it/cerca?q=…`), che GA4 riceverebbe con ogni visualizzazione di pagina. Nello stream GA4 di ciascun sito il
  parametro della ricerca è oscurato (funzione «Oscura dati») e la rilevazione automatica delle ricerche nel sito della
  misurazione avanzata è spenta; verifica in DebugView prima della messa in produzione. GA4 riceve solo l'evento di
  ricerca con il numero di risultati.
- **Risposte generate dall'AI**: su anniazzurri.it e su kosgroup.com, solo per domande pratiche (ricovero, costi,
  moduli, contatti e servizi offerti nelle residenze; precisazione del 16/12), da un elenco chiuso di pagine, escluse le domande su sintomi, diagnosi, farmaci e terapie.
- **Domande di crisi** (es. autolesionismo): riquadro fisso con il 112 e i numeri di emergenza sopra i risultati, nessuna
  risposta generata.
- **«Vicino a me»**: posizione dal browser solo con il consenso dell'utente, usata per ordinare i risultati e non
  salvata; nessuna posizione ricavata dall'indirizzo IP.

La mappa delle strutture (store locator RetailTune) è un componente separato, con la sua documentazione già inviata da
RetailTune: la ricerca interna non le passa dati.

## 5. Inquadramento

KOS è titolare del trattamento; Google opera come responsabile secondo il Cloud Data Processing Addendum di Google
Cloud, con le clausole contrattuali tipo, confermato nella console prima della messa in produzione (paragrafo 8, punto 1).

**Perché Google, dal punto di vista della privacy.** Prima di proporre Vertex AI Search ho valutato anche altri servizi
di ricerca. Rispetto a questi, la soluzione Google ha alcuni vantaggi per la protezione dei dati:

- **Nessun nuovo fornitore.** Google è già un fornitore di KOS (account Google Cloud e GA4 già in uso): non si aggiunge
  un altro responsabile del trattamento, con un altro contratto e altri sub-responsabili da valutare.
- **Tutto nel progetto di KOS.** Indice, servizio intermedio e credenziali stanno nel progetto Google Cloud di KOS, su
  server di Google in regione UE: KOS ne controlla accessi e configurazione. Con un servizio di ricerca pronto, i dati
  stanno sulla piattaforma del fornitore, configurata da lui.
- **Il testo viene ripulito prima di arrivare al motore.** Il servizio intermedio è un programma di KOS e gira nello stesso
  progetto: toglie contatti e codici prima della ricerca. I servizi pronti di norma ricevono la ricerca direttamente dal
  browser dell'utente, così com'è scritta.
- **Dati nell'UE.** Indice e servizio intermedio sono in regione UE.
- **Conservazione del testo sotto il nostro controllo.** Le statistiche di ricerca si possono spegnere e i log di Google
  Cloud oscurano il testo (verificato nella prova). Negli altri servizi lo storico delle ricerche è una funzione del
  prodotto: è così che nomi e codici sono finiti nello storico di Yext (paragrafo 8, punto 5).
- **Nessun addestramento sui dati**, per impegno contrattuale di Google, e nessun identificativo dell'utente inviato al
  motore di ricerca.
- **Controllo automatico dei dati personali** con Google Sensitive Data Protection, nella stessa infrastruttura e in
  regione UE, già usato nella prova.

## 6. Dati trattati nella fase di test (12-18/11/2026)

Per la prova ho usato le ricerche reali degli ultimi 12 mesi, esportate da Yext e ripulite dai dati personali
(kosgroup.com 2.668 ricerche distinte, anniazzurri.it 320), con un secondo controllo automatico di Google Sensitive
Data Protection (regione UE) prima di ogni invio. Nulla è stato pubblicato sui siti. La prova ha confermato che la
nuova ricerca trova la pagina giusta più spesso di quella attuale.

Il 16/11, prima che le regole di pulizia fossero completate, sono arrivate a Vertex 88 ricerche con nomi di persona e
5 con codici di accesso ai referti scritti dagli utenti nella barra. Lo stesso giorno le regole sono state corrette e
le app di ricerca che le avevano ricevute sono state eliminate e ricreate con le statistiche spente. Per i dati
delle risorse eliminate Google documenta la cancellazione entro circa 180 giorni, compresi i backup (paragrafo 8, punto 4). L'app di prova di anniazzurri.it, che ha ricevuto solo
ricerche già ripulite, ha le statistiche attive; in produzione sarà sostituita da un'app nuova con le statistiche
spente.

I testi della prova (esportazione Yext e set ripulito) sono conservati sul mio PC, in una cartella
fuori dal repository del codice, con disco cifrato (BitLocker, XTS-AES 128, protezione attiva; verifica del 18/11), e
saranno **cancellati l'11/12/2026**, salvo diversa indicazione. In alternativa, se preferite che restino su
infrastruttura KOS, possono essere spostati in un bucket Cloud Storage in regione UE nel progetto di KOS, con accesso
limitato.

## 7. Attivazione in produzione: cosa serve

- **Già fatto**: progetto `kos-ricerca`, fatturazione attiva, indici nella regione UE (`eu`), che per Google garantisce
  la conservazione dei dati nell'UE.
- **Nella console, pagina «Privacy e sicurezza»** (proprietario del progetto): accettazione del Cloud Data Processing
  Addendum (pulsante «Leggi e accetta»), da parte di KOS. È l'unica operazione necessaria. La dichiarazione GDPR,
  il rappresentante locale e l'autorità di controllo riguardano solo chi ha l'indirizzo di fatturazione fuori da
  Europa, Medio Oriente e Africa (il pulsante «Certifica se applicabile» infatti è disattivato). I contatti del
  responsabile della protezione dei dati sono facoltativi: Google li chiede «se applicabile» e non servono per
  attivare il servizio; se lo ritenete utile si possono aggiungere in qualunque momento.
- **Alla messa in produzione**: servizio intermedio su Cloud Run in regione UE (proposta Milano, `europe-west8`), con
  la sua identità tecnica dedicata, senza chiavi; filtro di esclusione dei log delle richieste; app di ricerca nuove
  create con le statistiche spente; limite giornaliero di ricerche e avviso di budget; nei due stream GA4 parametro
  della ricerca oscurato e ricerca nel sito della misurazione avanzata spenta, con verifica in DebugView.
- **Dati e addestramento**: Google non usa i dati per addestrare o rifinire i modelli senza autorizzazione del cliente
  (condizioni specifiche dei servizi, sezione 17).

## 8. Punti per il DPO

1. Termini sulla protezione dei dati di Google Cloud. Prima della messa in produzione, il proprietario del progetto
   conferma nella console (Privacy e sicurezza) i termini sul trattamento dei dati di Google Cloud. È un'operazione di
   pochi minuti, che preparo io; la conferma resta a KOS. Nessun altro dato è richiesto (paragrafo 7).
2. Società di riferimento. Salvo diversa indicazione, viene indicata KOS Care quale società del gruppo titolare per la
   ricerca di kosgroup.com e per quella di anniazzurri.it (il progetto Google Cloud è già intestato e fatturato a Kos
   Care).
3. Conferma della conservazione dei testi della prova fino all'11/12 (PC con disco cifrato o bucket UE, paragrafo 6).
4. Conservazione dei registri delle app eliminate. Secondo la documentazione di Google Cloud («Data deletion on Google
   Cloud»), i dati delle risorse eliminate vengono cancellati entro un massimo di circa 180 giorni, compresi i backup:
   per le app eliminate il 16/11/2026, entro metà maggio 2027. La verifica sugli archivi dati con la funzione di
   eliminazione delle user events (2/12/2026) ha restituito un errore interno del servizio; resta valida la
   cancellazione documentata.
5. Per KOS, fuori dalla nuova ricerca: gli stessi codici di accesso ai referti sono anche nello storico delle ricerche di
   Yext, perché gli utenti li scrivono nella barra di ricerca attuale.
   Nell'esportazione Yext di kosgroup.com degli ultimi 12 mesi: 122 ricerche distinte con nomi di persona (191 ricerche),
   quasi sempre il solo cognome o nome e cognome; 29 con codici alfanumerici (46 ricerche), tra cui i 5 codici di
   accesso ai referti. Su anniazzurri.it 3 ricerche con nomi di persona. Esempi in forma mascherata (X = lettera,
   9 = cifra; nessun testo originale esce dall'archivio della prova): «login XXX99», «referti … 999XX9X9»,
   «XXXXX:XXX999», «[cognome]», «[nome] [cognome]». Per lo stesso motivo il testo delle ricerche Yext arriva
   probabilmente anche in GA4, nell'indirizzo delle pagine dei risultati attuali: si può verificare con un conteggio
   aggregato, senza leggere i testi, e oscurare subito il parametro nello stream GA4, senza aspettare la nuova ricerca.
6. Si propone che KOS chieda formalmente a Yext, come titolare del trattamento, di cancellare lo storico delle ricerche
   e qualsiasi registro che possa contenere dati personali degli utenti, comprese le copie di backup nei tempi previsti
   dal contratto, e di darne conferma scritta. La richiesta si può fare al termine del contratto (art. 28, par. 3,
   lett. g del GDPR) oppure già ora per lo storico esistente, che contiene anche codici di accesso ai referti.
