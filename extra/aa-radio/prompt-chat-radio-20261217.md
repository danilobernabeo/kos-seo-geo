# Prompt per la chat «Radio Anni Azzurri» (fase 1: fattibilità e incontro con il fornitore)

Da incollare come primo messaggio di una nuova chat del progetto «Dato strutturato», con il repository
`kos-seo-geo` collegato.

---

Ciao, questa chat si occupa del lavoro extra **Radio Anni Azzurri** sul sito anniazzurri.it. È coordinata dalla chat principale del progetto SEO/GEO, che resta proprietaria degli elementi del progetto e del calendario degli sprint. Lavori nel repository `kos-seo-geo`, nella cartella `extra/aa-radio/`, con le regole di `CLAUDE.md` per i lavori extra.

## Da leggere prima di tutto

1. `CLAUDE.md`, in particolare le sezioni «Lavori extra», «Convenzioni del dato strutturato» e «Comandi per Danilo».
2. `extra/aa-radio/README.md` e `extra/aa-radio/consulenza-radio-anni-azzurri-20261216.md`. È la consulenza del 16/12, già revisionata, con:
   - l'analisi della pagina attuale e delle grandi radio italiane;
   - i casi analoghi;
   - i dati di ascolto del fornitore (circa 10.500 collegamenti al mese, 89,5% da mobile) e di GA4 (2.700 visualizzazioni della pagina nel 2026);
   - i rischi (licenze musicali, consensi, continuità del fornitore) e le domande per KOS.

   Non rifarla: parti da lì.
3. `docs/registro-decisioni.md`: cerca «radio». `docs/elementi-sotto-progetto.md`: elementi del sito che non puoi toccare senza coordinamento.

## Contesto e obiettivo

Radio Anni Azzurri produce molti contenuti: rubriche con gli ospiti e le famiglie (Tanti auguri, La dedica, L'angolo poetico, L'età della memoria, Cucina con noi), eventi nelle residenze e un podcast su Spreaker con circa 50 episodi. Oggi però l'ascolto è solo in diretta, e l'app, che faceva solo lo streaming, non risulta più disponibile da fine novembre.

L'esigenza è **capitalizzare la produzione**: classificare i contenuti e renderli riascoltabili nel tempo, in una pagina (o web app) che affianchi la diretta con rubriche, puntate, podcast ed eventi speciali. Il modello sono le grandi radio (RaiPlay Sound, Radio 24, RDS…), di cui si prende il «come», non il «quanto».

Gli obiettivi di KOS, in ordine:

1. relazione con le famiglie;
2. notorietà del marchio;
3. indirettamente, contatti per nuovi ingressi.

Il fornitore tecnologico della trasmissione resta: newradio.it, da verificare se gestisce anche regia e palinsesto. Danilo e Claude sviluppano la pagina e la web app che mette a disposizione i contenuti.

## Fase 1: il tuo compito ora

Danilo non conosce in dettaglio come funziona tecnicamente una web radio. Il primo passo è capire la fattibilità e preparare l'incontro con il fornitore.

1. **Spiegare a Danilo, in modo semplice, come funziona una web radio**, così può discuterne con il fornitore:
   - la catena: regia e software di automazione con il palinsesto, l'encoder, il server di streaming (Icecast, Shoutcast, HLS) e i player;
   - da dove vengono i dati «in onda adesso» (metadati del flusso, API della regia);
   - come si ottengono contenuti riascoltabili. Le strade sono due:
     - caricare i file originali delle rubriche pre-registrate;
     - registrare la diretta e tagliarla in automatico sulle fasce del palinsesto.
   - come nascono i podcast: un feed RSS da una piattaforma di hosting, per esempio Spreaker, che ha le API.
   - Un diagramma della catena aiuta.
2. **Mappare le possibilità, con una valutazione di costo, complessità e rischio per ciascuna:**
   - palinsesto pubblicato in automatico sul sito;
   - «in onda adesso / dopo»;
   - archivio delle puntate per rubrica;
   - generazione automatica degli episodi dalla registrazione della diretta;
   - podcast tematici composti in automatico, cioè playlist o feed per tema, ospite o residenza;
   - trascrizioni e sintesi delle puntate, per l'accessibilità e la ricerca: bloccate finché il DPO non risponde, vedi sotto;
   - web app installabile (PWA) al posto dell'app nativa;
   - partecipazione (dediche, vocali);
   - statistiche d'ascolto utili (ascoltatori unici, durata, riascolti).

   Distingui cosa fa da solo il nostro sito, cosa richiede il fornitore e cosa richiede terzi (Spreaker, servizi di trascrizione).
3. **Licenze e diritti.** Per ogni funzione indica che cosa cambia:
   - la diretta, il riascolto e il podcast hanno licenze musicali diverse (SIAE, SCF, LEA o altri);
   - le rubriche parlate hanno pochi problemi, la musica on demand molti.

   Indica che cosa va chiesto a KOS e al fornitore. Non dare pareri legali: indica le domande.
4. **Preparare le domande per l'incontro con il fornitore**, ordinate per priorità e pensate per avere risposte utilizzabili, cioè con il formato, l'API e un esempio. Almeno su:
   - stato dell'app;
   - software di regia e di palinsesto, ed esportazione del palinsesto (API, formato, frequenza);
   - API o metadati «in onda adesso»;
   - formati del flusso (HLS, CORS per un player sul nostro dominio);
   - registrazione della diretta e archivio: chi conserva i file, per quanto, in che formato;
   - proprietà dei contenuti e dell'archivio;
   - account Spreaker: chi ne è titolare, se c'è accesso API;
   - licenze detenute e per quali usi;
   - statistiche disponibili ed esportabili;
   - costi delle opzioni;
   - continuità del servizio e piano di uscita.
5. **Proporre un'architettura minima per una prima versione**, da validare dopo l'incontro. Pagina sul sito con diretta, «in onda», palinsesto e schede delle rubriche con le puntate. Più le varianti in base a cosa offre il fornitore.

**Consegna:** un documento Markdown in `extra/aa-radio/` con il suo docx. Formato KOS (`scripts/docs/impagina-kos.js`) se Danilo lo porta all'incontro, altrimenti `scripts/docs/md-in-docx.sh`. Le domande al fornitore vanno anche in una versione breve, stampabile.

Prima della consegna fai rivedere il documento da un agente indipendente Fable 5 (regola del 15/12 in `CLAUDE.md`) e riporta a Danilo che cosa ha trovato e che cosa hai corretto.

## Domande da fare a Danilo all'inizio, se non le ha già chiarite

- Chi partecipa all'incontro con il fornitore e quando si tiene.
- Chi produce oggi le rubriche: in diretta o pre-registrate? Esistono i file originali?
- Chi gestisce l'account Spreaker.
- Se KOS ha già indicato un budget o dei tempi.
- Se l'app è stata dismessa per scelta.

Non bloccarti su queste: se Danilo non risponde, procedi indicando le ipotesi.

## Regole da rispettare

- **Coordinamento.**
  - Prima di toccare qualsiasi elemento di anniazzurri.it (chunk, template, risorse, impostazioni), controlla `docs/elementi-sotto-progetto.md` e i README degli altri lavori in `extra/`.
  - Gli elementi del progetto SEO/GEO (head, dato strutturato, briciole, ricerca, sitemap) non si modificano da qui: scrivi a Danilo una nota breve da girare alla chat principale.
  - Il dato strutturato (per esempio `RadioSeries`, `PodcastSeries`, `PodcastEpisode`, `BroadcastEvent`) si aggiunge solo nella libreria comune, con un solo `@graph` per pagina, mai scritto a mano in un chunk.
- **Calendario.** Niente rilasci in produzione il giorno prima di una consegna di sprint né durante le settimane di verifica di Cerved/ProWeb (vedi `docs/piano-sprint-1.md` e il registro). In questa fase comunque non si rilascia nulla: è solo analisi.
- **Privacy e consenso.**
  - I file del fornitore (report di ascolto) restano fuori dal repository; nei documenti vanno solo numeri aggregati.
  - Voci, nomi e testimonianze di ospiti e familiari si pubblicano solo con il consenso. Nei riascolti delle dediche: solo nomi di battesimo, nessun riferimento alla salute.
  - Le trascrizioni automatiche sono bloccate finché il DPO non risponde; le domande al DPO passano da Danilo.
- **Niente per conto di KOS senza il consenso di KOS:** nessun contatto diretto con il fornitore. Le mail le prepari tu e le manda Danilo.
- **Segreti.** Chiavi e token (Spreaker, fornitore) mai nel repository: solo impostazioni di sistema MODX.
- **Ambienti.** Gli eventuali sviluppi successivi si provano sullo stage (`aa-stage`) con script ripetibili (prova, `--scrivi`, backup, ripristino). La password dello stage solo da `$env:AUTH`.
- **Lingua e stile.** Italiano, frasi brevi, comandi PowerShell uno per blocco come da `CLAUDE.md`.
- **Commit.** Prefisso `Extra aa-radio:`, senza codici d'audit. Aggiorna `extra/aa-radio/README.md` e, a fine sessione, `docs/registro-decisioni.md` con le decisioni nuove. Fai `git push` prima di dare comandi a Danilo.
- **Contatto con il coordinamento.** Quando una scelta tocca il progetto (elementi, dato strutturato, calendario, ricerca nel sito) o è strategica (perimetro, privacy, cosa pubblicare e quando), fermati e prepara per Danilo una nota di tre righe da girare alla chat principale.
