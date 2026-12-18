# Radio Anni Azzurri: fattibilità del riascolto e incontro con il fornitore

Danilo Bernabeo · 17 dicembre 2026

## 1. In sintesi

Questo documento prepara l'incontro con newradio.it, il fornitore della trasmissione. Parte dalla consulenza del 16 dicembre e non la ripete. Spiega come funziona una web radio, che cosa si può costruire per rendere i contenuti riascoltabili, che cosa cambia per le licenze e che cosa chiedere al fornitore. Chiude con la prima versione consigliata, da validare dopo l'incontro.

- **Il riascolto è fattibile e dipende da una risposta:** se esistono i file delle rubriche (o una registrazione della diretta). **La diretta è già pronta per il nostro player:** il 18/12 abbiamo verificato che il flusso è in HTTPS e si ascolta da una pagina di anniazzurri.it. I dati «in onda» esistono, ma vanno letti dal nostro server o abilitati dal fornitore (§2).
- **Le puntate restano su Spreaker, la classificazione e il player sul sito.** Ipotesi di lavoro: piano Broadcaster, senza pubblicità. Il piano permette un programma per ogni rubrica, e le API di Spreaker elencano le puntate senza chiavi. Gli episodi pubblicati sul sito oggi sono però soprattutto interviste legate alle residenze (serie «Casa Anni Azzurri»): le rubriche vanno caricate.
- **Le licenze decidono che cosa si può riascoltare.** La licenza SCF per le web radio copre il flusso continuo ed esclude l'ascolto on demand, che richiede contratti aggiuntivi. Le rubriche parlate hanno pochi problemi di diritti; la musica riascoltabile ne ha molti. Le domande sono nel §4.
- **Sull'app conviene decidere con i dati.** Prima di un nuovo sviluppo serve sapere quanti ascoltavano dall'app e quanti dal browser del telefono, e che cosa è successo dopo la chiusura. Nel frattempo una web app installabile (PWA) può coprire gran parte del bisogno.
- **La prima versione consigliata è «Riascolta le rubriche»** (§7): la pagina della radio con la diretta e una scheda per ogni rubrica parlata, con le puntate da Spreaker in un nostro player. Non tocca la regia. La condizione decisiva è che esistano i file delle rubriche (domanda 6 al fornitore).

**Ipotesi di lavoro.** Non sappiamo ancora se le rubriche sono registrate prima o fatte in diretta, né chi gestisce la regia. Assumiamo che la regia sia del fornitore e che almeno una parte delle rubriche sia pre-registrata. L'account Spreaker è di KOS; ipotizziamo il piano Broadcaster senza pubblicità. KOS non ha indicato budget né tempi: costi e complessità sono indicati come basso, medio o alto, non come preventivo.

## 2. Come funziona una web radio

![Catena di una web radio](diagramma-catena.png)

### La catena della diretta

1. **Regia.** È lo studio, anche virtuale: microfoni, mixer e un **software di automazione** che manda in onda brani, jingle e rubriche secondo il **palinsesto**, cioè la scaletta di giorni e orari. Di notte e nei weekend il software va da solo. newradio.it distribuisce MB Studio, un software di automazione molto diffuso in Italia. Radio Anni Azzurri lo usa: lo dichiara il server del flusso.
2. **Encoder.** Trasforma l'audio in un flusso digitale compresso (MP3 o AAC) e lo invia al server. Spesso è dentro il software di regia.
3. **Server di streaming.** Riceve un flusso solo e lo moltiplica per tutti gli ascoltatori. I più comuni sono Icecast e Shoutcast: un indirizzo web unico che il player apre e ascolta. HLS è un'alternativa più moderna: il flusso viene diviso in piccoli file di pochi secondi, più robusti sulle reti mobili. Il server conta anche i collegamenti: da qui vengono i report del fornitore.
4. **Player.** È ciò che usa l'ascoltatore: la pagina web, un'app, uno smart speaker o un aggregatore come TuneIn. Oggi la pagina del sito apre un player in una finestra separata su `play5.newradio.it`.

Due condizioni servono perché un player funzioni dentro una pagina di anniazzurri.it:

- **Il flusso deve essere in HTTPS.** Una pagina sicura non può riprodurre un flusso HTTP: il browser lo blocca.
- **I dati devono essere leggibili dal nostro dominio.** Per il solo ascolto non serve altro. Per mostrare il titolo in onda, o per usare HLS su tutti i browser, il server del fornitore deve dare il permesso di lettura da un altro sito (si chiama CORS). In alternativa il nostro sito legge i dati e li ripubblica.

### Che cosa abbiamo verificato (18/12)

Abbiamo aperto il player attuale e letto le sue impostazioni.

- **Flusso:** server Icecast 2.4.2, MP3 a 128 kbps, in HTTPS su `https://nr3.newradio.it:18306/stream` (e in HTTP su un'altra porta). Un `<audio>` in una pagina di anniazzurri.it lo riproduce: il nostro player può stare sul sito da subito.
- **Regia:** MB Studio, dichiarato dal server.
- **Dati «in onda»:** il player del fornitore legge ogni 30 secondi `play5.newradio.it/stream/onairtxt/4206`, che risponde con il titolo del programma (il 18/12 «ANNI AZZURRI CHRISTMAS»). Le statistiche JSON di Icecast (`/status-json.xsl`) danno lo stesso titolo, un secondo campo («Night lounge», forse la fascia) e gli ascoltatori collegati in quel momento (25 durante la prova).
- **Limite:** nessuno dei due indirizzi permette la lettura da anniazzurri.it (manca il permesso CORS). Le soluzioni sono due: il fornitore lo abilita, oppure il nostro server legge i dati con una cache breve e li mostra in pagina.
- **Non ancora visto:** titolo del brano e copertina. Dipendono da come è configurato MB Studio.

### Da dove vengono i dati «in onda adesso»

- **Metadati del flusso.** La regia invia al server il titolo del brano o della rubrica. Icecast li espone in un indirizzo JSON (`/status-json.xsl`) che un player può leggere ogni pochi secondi. Contengono di solito «artista - titolo», a volte la rubrica, raramente la copertina.
- **API della regia.** Alcuni software pubblicano anche brano, rubrica, copertina e prossimi brani verso un sito o un indirizzo web. Secondo la scheda del prodotto, MB Studio può aggiornare un sito con la playlist corrente e un'immagine del brano o del programma.
- **«Dopo» non viene dal flusso.** Il flusso sa che cosa suona ora, non che cosa viene dopo. Il «dopo» si ricava dal palinsesto: esportato dalla regia, se il software lo permette, o scritto a mano dalla redazione.

### Come si ottengono contenuti riascoltabili

**Strada A: i file originali delle rubriche.** Se le rubriche sono registrate prima della messa in onda, i file esistono già. Basta caricarli sulla piattaforma dei podcast con un titolo, una descrizione e una rubrica. È la strada più pulita: audio di buona qualità e solo parlato, quindi pochi problemi di licenze musicali. Serve qualcuno che li carichi con regolarità.

**Strada B: registrare la diretta e tagliarla.** Un registratore (logger) salva tutta la diretta, 24 ore su 24. Un programma la taglia poi sulle fasce del palinsesto: per esempio «La dedica, martedì 10:00-10:15». Il risultato contiene anche la musica trasmessa. Si può toglierla se il registro della regia indica gli orari di inizio e fine di ogni brano. La pagina di MB Studio cita la conservazione dell'audio trasmesso nella versione PRO, per 90 o 180 giorni: le due cifre sono discordanti e vanno verificate.

**Il podcast.** Una piattaforma di hosting, per KOS Spreaker, conserva i file e pubblica un **feed RSS**: un indirizzo con l'elenco delle puntate che Spotify, Apple Podcasts e le altre app leggono in automatico. Spreaker ha anche delle **API**:

- l'elenco delle puntate di un programma è pubblico e non richiede chiavi;
- le statistiche richiedono l'autorizzazione del titolare dell'account;
- lo storico delle statistiche è di 12 mesi con Broadcaster (24 con Publisher);
- ogni puntata può avere delle etichette, e c'è un elenco per etichetta, che però cerca su tutto Spreaker, non solo nelle puntate di KOS.

Il sito usa già il widget di Spreaker su circa 50 pagine di residenze, con la serie «Casa Anni Azzurri», ma non ha un archivio delle puntate per rubrica.

**Il piano Broadcaster.** Costa 20 dollari al mese, più IVA, e permette programmi illimitati: uno per rubrica. Secondo il centro assistenza di Spreaker la pubblicità passa da un programma (Ad Exchange) che il podcaster attiva nella sezione Monetizzazione. La pagina non dice se è spento in partenza: va controllato nell'account.

### Dove stanno i file delle puntate

Il file audio di una puntata deve stare su un server. Le strade sono tre:

1. **Spreaker (o un altro servizio di podcast).** Pensa a file, banda, feed RSS e distribuzione su Spotify e Apple. Il nostro player legge l'audio direttamente dai server di Spreaker, senza peso su MODX Cloud. In cambio il riascolto dipende da Spreaker: se il servizio si ferma o l'account cambia, le puntate non si sentono, anche se le pagine restano.
2. **Il nostro sito.** File in MODX e feed RSS generato da noi: controllo completo e rimozione immediata, ma spazio, banda, statistiche e invio a Spotify e Apple a carico nostro.
3. **Il fornitore.** Possibile se archivia già la diretta, ma aumenta la dipendenza da un solo fornitore.

**Scelta: strada mista.** I file stanno su Spreaker; rubriche, classificazione, pagine e player stanno sul sito. Se un giorno si cambia hosting, cambiano solo gli indirizzi dei file, non le pagine.

**Possibile sviluppo: eventi in diretta su Spreaker.** Spreaker accetta dirette a tempo (con Broadcaster fino a 3 ore per sessione) che diventano poi puntate riascoltabili: utile per una tappa «on the road». Requisiti tecnici (invio dalla regia o da un software esterno) e licenze da verificare con Spreaker e con il fornitore. Non conviene per la diretta continua: servirebbe il piano Publisher (250 dollari al mese), senza registrazione.

## 3. Che cosa si può costruire

Costo e complessità sono stime qualitative, da confermare dopo l'incontro. «Sito» vuol dire che lo facciamo noi su anniazzurri.it; «fornitore» che serve newradio.it; «terzi» un altro servizio.

| Funzione | Chi la fa | Costo | Complessità | Rischio |
|---|---|---|---|---|
| Palinsesto pubblicato in automatico | fornitore (esportazione), sito (pagina) | basso | media | basso |
| «In onda adesso / dopo» | fornitore (CORS) o sito (lettura dal server), sito (player) | basso | bassa | basso |
| Archivio delle puntate per rubrica, con il nostro player | terzi (Spreaker), sito (schede, player) | basso | media | basso |
| Episodi generati dalla registrazione della diretta | fornitore (logger, taglio), terzi (caricamento) | medio | alta | alto |
| Podcast tematici automatici (per tema, ospite, residenza) | sito (classificazione, pagine), terzi (feed) | medio | media | alto |
| Trascrizioni e sintesi | terzi (trascrizione), sito (pagine) | medio | media | alto |
| Web app installabile (PWA) | sito | basso | media | medio |
| Partecipazione (dediche, vocali) | sito (modulo), KOS (redazione, DPO) | medio | media | alto |
| Statistiche d'ascolto utili | fornitore (server), terzi (Spreaker), sito (eventi del player) | basso | media | medio |

### Note sulle funzioni

- **Palinsesto e «in onda».** Sono la base della pagina. Con l'esportazione dalla regia il sito si aggiorna da solo; senza, la redazione modifica una tabella nel gestore del sito. «Adesso» viene dai metadati; senza metadati si mostra la rubrica prevista. Il «dopo» è affidabile solo se il palinsesto rispetta gli orari.
- **Archivio per rubrica.** È la funzione con il miglior rapporto tra valore e costo, se le puntate delle rubriche esistono. L'elenco viene dalle API pubbliche di Spreaker e si tiene in cache sul sito. Ogni rubrica è un programma Spreaker, possibile con il piano Broadcaster: chi carica una puntata sceglie la rubrica, e il sito la mostra nel posto giusto, senza etichette né tabelle. Il player è nostro: un `<audio>` HTML5 che legge l'indirizzo audio della puntata, con pulsanti grandi, passaggio alla puntata successiva e controlli nella schermata di blocco del telefono. Cambiando pagina l'ascolto si interrompe: un player che segue l'utente tra le pagine non è nella prima versione. Da provare sullo stage: indirizzo audio di ogni puntata (l'elenco potrebbe non contenerlo e richiedere una lettura per puntata), ascolto dal nostro dominio, conteggio negli ascolti di Spreaker. Le schede delle rubriche stanno sul sito, non solo su Spreaker: è ciò che rende i contenuti trovabili da Google e dai motori AI.
- **Episodi dalla diretta.** Il taglio automatico funziona bene solo se la diretta rispetta il palinsesto al minuto. Una rubrica che inizia con due minuti di ritardo produce un episodio tagliato male. Va prevista una revisione prima della pubblicazione, anche per le licenze se c'è musica. Se la Strada A è possibile, è da preferire.
- **Podcast tematici.** Per tema si possono fare con le etichette lette dalle nostre puntate Spreaker o con una classificazione nel sito, e non pongono problemi. Per residenza o per ospite invece toccano la privacy, perché associano una persona a una RSA. Vanno decisi con il DPO e i consensi del §6 della consulenza.
- **Trascrizioni.** Bloccate finché il DPO non risponde. In ogni caso solo per le rubriche editoriali, mai per le dediche.
- **Partecipazione.** Un modulo con consensi e regole può affiancare o sostituire WhatsApp. I vocali sono dati personali: vanno decisi tempi di conservazione e cancellazione.
- **PWA al posto dell'app nativa.** Una PWA è il sito stesso, installabile sul telefono senza passare dagli store. Non ha costi di pubblicazione e non rischia l'esclusione dallo store. Ha tre limiti:
  - su iPhone l'installazione è manuale (Condividi, poi «Aggiungi alla schermata Home»), un ostacolo per familiari anziani: va spiegata in pagina;
  - la riproduzione a schermo bloccato su iPhone va provata;
  - nessuno la trova cercando nello store.
- **Statistiche.** Il report attuale conta i collegamenti. Il sito misura solo chi ascolta dalla pagina, e solo con il consenso ai cookie. Servono ascoltatori unici, durata media e piattaforma (app, browser, residenze). Il fornitore li può ricavare dai registri del server; Spreaker dà gli ascolti del podcast; il sito può misurare play e durata dal player della pagina.

**Privacy di un archivio riascoltabile.** Valgono le regole della consulenza (§6), con più peso perché i contenuti restano online:

- nei riascolti delle dediche solo nomi di battesimo e nessun riferimento alla salute;
- voci e testimonianze di ospiti e familiari solo con il consenso;
- ogni puntata deve poter essere ritirata in fretta, su richiesta della famiglia o quando un ospite viene a mancare. Su Spotify e Apple Podcasts la rimozione non è immediata.

### L'app

L'app non è stata rinnovata per i costi di manutenzione e per la presenza discontinua sull'App Store. Una nuova app ha senso solo se gli ascoltatori usavano soprattutto quella dal telefono.

Il dato che abbiamo, 89,5% di collegamenti da mobile, non distingue l'app dal browser del telefono. Per decidere servono dal fornitore:

- i collegamenti mensili per piattaforma (app iOS, app Android, browser, residenze) da gennaio 2025 a dicembre 2026;
- l'andamento dopo la chiusura dell'app.

Con questi dati la regola è semplice:

- se gli ascolti da mobile sono passati al browser, basta la PWA;
- se sono crollati, si valuta un'app semplice (player, palinsesto, compleanni, dediche) in parallelo alla pagina, come suggeriva la consulenza del 16/12. La pagina serve comunque: è la base anche per l'app.

## 4. Licenze e diritti

Questa sezione non è un parere legale: indica che cosa cambia per ogni uso e che cosa chiedere. Le risposte vanno al legale di KOS.

**I soggetti.**

- **SIAE**, e per una parte del repertorio **LEA** (Soundreef): diritto d'autore di autori ed editori.
- **SCF**: diritti dei produttori discografici.
- **Nuovo IMAIE, ITSRIGHT** e altri: diritti degli artisti interpreti.

Di norma si tratta con SIAE (e LEA) per gli autori e con SCF per i produttori. Come viene coperta la quota degli artisti va chiesto al legale. Ogni licenza distingue l'uso: diretta, on demand, podcast.

**Che cosa dice SCF.**

- La licenza Web Radio autorizza la musica in un flusso continuo sul sito ed **esclude i contenuti on demand**.
- Per riascoltare i programmi in differita tramite il sito va integrata con una licenza Podcast. La pagina non dice se copre anche Spotify o Apple Podcasts.
- Distingue web radio amatoriali, istituzionali e commerciali. Tra le commerciali rientrano quelle abbinate a siti di aziende: va chiesto in quale categoria rientra Radio Anni Azzurri.
- Ordine di grandezza, solo SCF, IVA esclusa, dal tariffario 2024: una web radio commerciale con un canale ha un minimo garantito di 1.883 euro l'anno sotto le 100.000 pagine viste al mese; si paga il maggiore tra il minimo e una quota dei ricavi. In una radio con più canali ogni canale costa circa 1.130 euro: conta per i canali per decennio della consulenza. SIAE è a parte.

| Uso | Musica coinvolta | Che cosa cambia | Domanda |
|---|---|---|---|
| Diretta sul sito o in app | brani interi in flusso continuo | Licenza web radio (SIAE, SCF) | Le licenze coprono anche un player su anniazzurri.it, l'app e gli aggregatori? A chi sono intestate? |
| Diffusione nelle residenze | come la diretta | Uso diverso dallo streaming web | Le residenze hanno licenze per la musica nelle sale comuni? La radio rientra? |
| Riascolto delle rubriche parlate | nessuna, o sigle e sottofondi | Pochi problemi di diritti. Restano voci e consensi | Sigle, jingle e sottofondi sono di repertorio libero o tutelato? |
| Riascolto di tagli della diretta con musica | brani interi on demand | È l'uso più delicato: on demand, fuori dalla licenza web radio | Serve la licenza Podcast SCF? E SIAE? Si possono togliere i brani dai tagli? |
| Podcast su Spreaker, Spotify, Apple | come il riascolto | Distribuzione su piattaforme terze, con le loro regole sulla musica | Le puntate attuali contengono musica tutelata? Con quale licenza sono state pubblicate? |
| Canali tematici per decennio | brani interi in più flussi | Ogni flusso può essere un canale in più nella licenza | Quanto costa un canale in più? |

**Che cosa va chiesto a KOS:**

- chi detiene le licenze oggi (KOS o il fornitore) e per quali usi;
- se la radio è considerata commerciale per SCF;
- chi approva i contenuti riascoltabili;
- che cosa dice il contratto con newradio.it su licenze, archivio e proprietà dei contenuti.

**Al DPO**, tramite Danilo, vanno le domande su trascrizioni automatiche, vocali, residenze e ospiti nelle etichette.

## 5. Domande per l'incontro con il fornitore

Sono ordinate per priorità. Per ogni domanda è indicata la **risposta utile**, cioè il formato con cui la risposta si può usare subito. Le domande 1-7 sono quelle irrinunciabili; per la prima versione del riascolto la decisiva è la 6. Numeri di licenza, clausole ed esportazioni difficilmente sono disponibili al tavolo: conviene chiederli per iscritto con una data. La versione breve da stampare è in `domande-fornitore-radio-20261217.md`.

### Priorità 1: diretta e rubriche

1. **App e ascolti.** Perché l'app usciva e rientrava dall'App Store? Quanti collegamenti arrivavano dall'app e quanti dal browser, mese per mese, anche dopo la chiusura? Risposta utile: collegamenti mensili per piattaforma (app iOS, app Android, browser, residenze) da gennaio 2025 a dicembre 2026.
2. **Flusso.** Il flusso è già in HTTPS (`https://nr3.newradio.it:18306/stream`, Icecast, MP3 128 kbps): questo indirizzo è stabile o può cambiare? Quanti ascoltatori contemporanei permette il piano? Quanti secondi di ritardo ha rispetto alla regia? Risposta utile: conferma dell'indirizzo e del limite di ascoltatori.
3. **«In onda adesso».** I dati ci sono (`play5.newradio.it/stream/onairtxt/4206` e `/status-json.xsl`) ma non si possono leggere da anniazzurri.it: potete abilitare il permesso di lettura (CORS) per il nostro dominio? Che cosa indica il campo «Night lounge»? MB Studio può inviare anche brano, rubrica, copertina e prossimo programma? Risposta utile: conferma del CORS e un esempio dei dati completi.
4. **Regia.** Il server dichiara MB Studio. Chi lo gestisce: newradio.it, KOS o altri? Dove gira, e con quale versione (la PRO conserva l'audio trasmesso)? Risposta utile: versione del software e chi lo usa ogni giorno.
5. **Palinsesto.** Il palinsesto esiste in forma strutturata nella regia? Si può esportare in automatico (API, XML, CSV, JSON, iCal)? Con quale frequenza e chi lo aggiorna? Risposta utile: l'esportazione di una settimana.
6. **Rubriche.** Come nascono le rubriche: in diretta o registrate prima? Chi le produce? Esistono i file originali, in che formato, dove sono conservati? Risposta utile: l'elenco delle rubriche con modalità, durata e cadenza, e un file di esempio.
7. **Licenze.** Quali licenze detenete per Radio Anni Azzurri (SIAE, SCF, LEA, artisti interpreti), intestate a chi, per quali usi (sito, app, residenze, podcast, on demand) e con quale scadenza? Risposta utile, per iscritto: l'elenco con il numero di licenza e l'uso coperto.

### Priorità 2: riascolto e archivio

8. **Registrazione della diretta.** La diretta viene registrata oggi? Per quanti giorni, in che formato e qualità? Come si accede ai file (download, FTP, API)? Risposta utile: un'ora di registrazione di esempio e la durata di conservazione.
9. **Taglio automatico.** Potete tagliare la registrazione sulle fasce del palinsesto e consegnare un file per rubrica? Il registro della regia indica gli orari di inizio e fine di rubriche e brani, così da togliere la musica? Risposta utile: il registro di un giorno con gli orari.
10. **Contratto e proprietà.** Durata, scadenza, preavviso e canone attuale? Di chi sono le registrazioni, le rubriche, i jingle e l'archivio, e che cosa ci consegnate a fine contratto? Trattate dati degli ascoltatori (dediche, vocali, numeri WhatsApp, account dell'app), con quale ruolo? Risposta utile, per iscritto: le clausole del contratto e l'eventuale nomina a responsabile del trattamento.
11. **Podcast.** Su Spreaker c'è la serie «Casa Anni Azzurri», legata alle residenze. Ci sono anche le rubriche della radio? Chi carica oggi le puntate e da che cosa nascono? Contengono musica? Risposta utile: la procedura attuale, passo per passo.

### Priorità 3: statistiche, servizi, costi, continuità

12. **Statistiche.** Oltre ai collegamenti, potete dare ascoltatori unici, durata media, fasce orarie, piattaforma e provenienza? Sono esportabili e con quale storico? Risposta utile: l'esportazione CSV di un mese.
13. **Servizi aggiuntivi.** Che cosa sono la web app RadioLink e la skill per Alexa? Radio Anni Azzurri è su TuneIn e sugli altri aggregatori? Durante un evento la regia potrebbe inviare il segnale anche a Spreaker? Risposta utile: scheda del servizio, costo, esempio attivo.
14. **Costi.** Quanto costano: CORS sui dati «in onda», esportazione del palinsesto, registrazione e consegna dei file, taglio automatico, statistiche estese, una nuova app? Risposta utile: offerta voce per voce.
15. **Continuità.** Ci sono un livello di servizio garantito, un monitoraggio e un flusso di riserva? Come veniamo avvisati di un disservizio? Risposta utile: l'impegno scritto (SLA) e la pagina di stato.
16. **Piano di uscita.** Potremmo usare un nostro indirizzo per il flusso (per esempio un sottodominio di anniazzurri.it) così da non cambiare i link se si cambia fornitore? Che cosa serve per un passaggio ordinato? Risposta utile: i passi e i tempi.
17. **Referente.** Chi è il referente tecnico, ed entro quando possiamo avere le risposte scritte? Risposta utile: nome, contatto, data.

### Domande per KOS, prima o dopo l'incontro

- Chi ha le credenziali dell'account Spreaker e chi carica le puntate?
- Con il piano Broadcaster: chi crea un programma per ogni rubrica? L'Ad Exchange (sezione Monetizzazione) è spento, e nessun podcast ha spazi pubblicitari attivi?
- Quante persone lavorano alla redazione, e quante ore alla settimana?
- Chi approva i contenuti riascoltabili e le dediche?
- Licenze, contratto e privacy: le domande del §4.

## 6. Statistiche minime da avere dal primo giorno

- **Dal fornitore:** collegamenti, ascoltatori unici, durata media, piattaforma, mese per mese.
- **Da Spreaker:** ascolti per puntata e per rubrica.
- **Dal sito (GA4, con il consenso ai cookie):** play del player, durata dell'ascolto dalla pagina, puntate riascoltate, invii del modulo delle dediche.
- **Dalla redazione:** dediche ricevute e residenze che usano la radio.

## 7. Prima versione consigliata: «Riascolta le rubriche»

Da validare dopo l'incontro. Nessun rilascio è previsto in questa fase. È la soluzione più semplice che porta un valore evidente: per la prima volta le rubriche si possono riascoltare e sono trovabili sul sito.

**Che cosa costruiamo.**

1. **La pagina della radio**, `/radio-anni-azzurri`, rinnovata in due parti:
   - **Diretta**: il nostro player in pagina, senza avvio automatico, sul flusso HTTPS verificato il 18/12. Accanto, il titolo del programma in onda, letto dal nostro server con una cache breve (o direttamente, se il fornitore abilita il CORS). Palinsesto in una tabella scritta dalla redazione;
   - **Riascolta**: una scheda per rubrica, con descrizione, giorno della messa in onda e ultime 3-5 puntate.
2. **Una pagina per rubrica**, figlia della pagina della radio, con l'archivio completo delle puntate. Sono contenuti nuovi, trovabili da Google e dai motori AI.
3. **Un solo player per le puntate**, lo stesso modello in tutte le pagine (§3, archivio per rubrica). L'audio arriva da Spreaker. Cambiando pagina l'ascolto si interrompe.
4. **Le puntate dalle API pubbliche di Spreaker**, un programma per rubrica. Il sito le legge e le tiene in cache per un'ora, così le pagine restano veloci e non dipendono da Spreaker a ogni visita; se Spreaker non risponde resta l'ultimo elenco valido. Lettura in cache, senza chiamate non in cache nelle pagine. Non servono chiavi; eventuali chiavi future (per le statistiche) stanno nelle impostazioni di sistema di MODX, mai nel codice.

Ogni programma ha anche il suo feed RSS: se KOS lo vuole, con un invio iniziale per programma la rubrica si segue anche su Spotify o Apple Podcasts.

**Si parte dalle rubriche parlate senza voci o nomi di ospiti**, per esempio «Cucina con noi» e «L'angolo poetico» se confermato: niente musica on demand, quindi niente nodo delle licenze, salvo sigle e sottofondi da controllare. Le altre, compresi «L'età della memoria», le dediche e «Tanti auguri», dopo il parere del DPO: un riascolto sempre disponibile e indicizzato è un trattamento diverso dalla diretta. Al DPO va detto anche che il player collega il visitatore ai server di Spreaker, come già il widget delle residenze.

**Che cosa resta fuori dalla prima versione**, e si aggiunge dopo senza rifare nulla: «dopo», palinsesto automatico, titolo del brano e copertina, registrazione e taglio della diretta, podcast tematici, trascrizioni, app. La web app installabile (PWA) è la prima candidata per la fase 2: costa poco. Il suo file va servito su MODX Cloud, dove la configurazione del server si cambia solo dal pannello, e il collegamento va nell'head.

**Le condizioni.**

- **Esistono i file delle rubriche.** Se sono registrate prima, la redazione le carica su Spreaker. Se sono solo in diretta, serve la registrazione del fornitore (variante sotto) e la prima versione costa di più.
- **Qualcuno carica le puntate con regolarità.** È il vero costo continuativo, a carico di KOS o del fornitore: va deciso chi.

**Il lavoro.** Per noi: l'elenco in cache, il player in JavaScript, i modelli delle pagine e uno script di installazione ripetibile. Per KOS: creare i programmi su Spreaker e caricare le puntate.

**Dato strutturato** della radio e delle puntate: dalla libreria comune del sito, nell'unico grafo della pagina, mai scritto a mano.

### Varianti secondo il fornitore

| Che cosa offre il fornitore | Che cosa cambia |
|---|---|
| CORS abilitato e palinsesto esportabile | Il player legge «in onda» direttamente; si aggiungono con poco lavoro «dopo» e palinsesto automatico |
| CORS non abilitato | Il sito legge i dati dal server e li ripubblica con una cache breve: è la soluzione della prima versione |
| MB Studio invia brano e copertina | «In onda» mostra anche il brano e l'immagine |
| Registrazione e taglio automatico disponibili | Si aggiunge un passaggio: il file tagliato va alla redazione, che lo controlla e lo carica su Spreaker |
| File originali delle rubriche disponibili | Strada A: caricamento diretto su Spreaker, senza registrazione né taglio |

### Che cosa tocca sul sito, e il coordinamento

- La pagina `/radio-anni-azzurri` e il chunk `spotify-e-app-radio` sono oggi elementi del progetto SEO/GEO (pulsanti dell'app nascosti il 24/11). Vanno presi in carico con il coordinamento.
- I chunk dei widget Spreaker (`podcast-spreaker-casa-anni-azzurri`, `podcast-spreaker-news`) sono elementi del progetto: la prima versione usa un player nuovo, senza modificarli.
- Il dato strutturato della radio e delle puntate si aggiunge alla libreria comune: lo decide e lo fa il progetto.
- Il collegamento al file della PWA va nell'head, che è un elemento del progetto.
- Gli sviluppi si provano sullo stage con script ripetibili (prova, `--scrivi`, backup, ripristino) e rispettano il calendario degli sprint.

## 8. Prossimi passi

1. Incontro con il fornitore con le domande del §5 (versione breve stampabile).
2. Domande a KOS e al DPO (§4), tramite Danilo.
3. Se la risposta alla domanda 6 conferma i file delle rubriche: KOS attiva il piano Broadcaster, con l'Ad Exchange spento, e crea un programma Spreaker per rubrica.
4. Dopo le risposte: conferma della prima versione o scelta della variante, stima a corpo delle attività e piano dei rilasci, coordinato con il progetto SEO/GEO.

## Fonti

Consultate il 17/12/2026 (Spreaker: piani, pubblicità e dirette aggiunti la sera).

- Pagina della radio: [anniazzurri.it/radio-anni-azzurri](https://anniazzurri.it/radio-anni-azzurri) (link al player `play5.newradio.it/player/index/1206/popup`).
- Verifica del 18/12 con il browser: impostazioni del player (`play5.newradio.it/player/license/1206`), flusso e statistiche Icecast, prova di ascolto e di lettura dei dati da una pagina di anniazzurri.it.
- Fornitore: [newradio.it](https://newradio.it), servizi e listino «da»; [scheda di MB Studio](https://www.newradio.it/en/?p=1758) (registrazione nella versione PRO, aggiornamento del sito con la playlist).
- Spreaker: [API delle puntate](https://developers.spreaker.com/api/episodes/), [API delle etichette](https://developers.spreaker.com/api/tags/), [API delle statistiche](https://developers.spreaker.com/api/statistics), [statistiche per piano](https://help.spreaker.com/articles/3753302), [piani](https://www.spreaker.com/plans), [Ad Exchange](https://help.spreaker.com/it/articles/3753298-monetizzazione-di-spreaker-l-ad-exchange), [durata delle dirette](https://it_it.spreaker.com/help/premium-billing), [dirette da software esterno](https://it_it.spreaker.com/help/broadcasting/sambroadcaster) (pagina non raggiungibile nella seconda verifica).
- Icecast: [statistiche JSON](https://icecast.org/docs/icecast-trunk/server_stats).
- SCF: [licenze Web Radio e Podcast](https://www.scfitalia.it/utilizzatori/radio-tv-e-web/web.kl), [tariffario 2024](https://www.scfitalia.it/kdocs/2118539/tariffario_scf_broad_e_web_2024.pdf).
- Consulenza del 16/12: `extra/aa-radio/consulenza-radio-anni-azzurri-20261216.md`.
