# Extra kos-video-youtube — sincronizzazione del canale YouTube con la sezione Video di kosgroup.com

Lavoro extra, fuori dal progetto SEO/GEO (avviato il 10/12/2026, Danilo). Commit con prefisso `Extra kos-video-youtube:`.

## Scopo

La sezione Video di kosgroup.com (`/it/news-e-media/video/<anno>/<alias>`, template `video`, 21 pagine al 10/12) oggi si
aggiorna a mano. La sincronizzazione legge il canale YouTube di KOS e prepara le pagine dei video nuovi.

## Regole (decise da Danilo il 10/12)

| Tema | Regola |
|---|---|
| Fonte | video pubblici del canale `kos.youtube_canale` (playlist dei caricamenti) |
| Esclusione | come nel documento al gruppo di lavoro (v1.4): **playlist «Escludi dal sito»** e **elenco di esclusione per id** (`kos.youtube_video_esclusi`, per lo storico all'avvio). In `kos.youtube_playlist_esclusi` uno o più id di playlist separati da virgole, anche **intere playlist del canale**. Una playlist **Privata** si legge solo con l'accesso del proprietario (impostazioni `kos.youtube_oauth_*`, le stesse delle trascrizioni); finché non c'è, la playlist va resa «Non in elenco» |
| Categorie | come nel documento v1.4: dalle playlist del video ai tag Tagger del gruppo 1 (quelli mostrati in elenco). Tabella `kos.youtube_playlist_categorie` («Playlist = Categoria», una per riga, «-» = nessuna); senza riga vale la categoria del sito con lo stesso nome della playlist. Solo categorie esistenti (le nuove si creano in Tagger); più playlist = più categorie; nessuna = senza categoria |
| Pubblicazione | ogni video nuovo diventa una pagina **non pubblicata** (bozza) sotto Video/<anno> (cartella dell'anno creata se manca): la redazione la rivede e la pubblica dal pannello |
| Shorts | esclusi (durata fino a 3 minuti e indirizzo `youtube.com/shorts/<id>` valido); esclusi anche dirette, video programmati e video non incorporabili |
| Pagine già sul sito | mai modificate. Se il video non è più pubblico, non esiste più o finisce nella playlist di esclusione, la sincronizzazione lo **segnala** soltanto (registro del cron e registro di MODX) |
| Storico | il primo giro è solo una prova: elenco dei video del canale che non sono sul sito; quelli da non importare vanno nella playlist di esclusione, poi `--scrivi` |
| Sicurezza | oltre 10 video nuovi in un giro non si crea niente (`FERMO`), salvo `--forza` nel giro manuale |
| Trascrizione | **su tutte le pagine video**, nuove ed esistenti, per SEO/GEO (Danilo, 10/12): blocco richiudibile «Trascrizione del video» dopo il testo della pagina, dai sottotitoli italiani di YouTube ripuliti da Gemini su Vertex AI |
| Video senza descrizione | la redazione non ha tempo di scriverle: per le bozze dei video senza descrizione su YouTube, testo della pagina, `description` e `introtext` li scrive Gemini dalla trascrizione (solo fatti detti nel video). Danilo raccomanda a KOS di mettere sempre la descrizione quando pubblica un video nuovo |

Contenuto della bozza: `pagetitle` = titolo YouTube; `longtitle` = «<titolo> (video) | KOS» se sta in 65 caratteri,
altrimenti vuoto; `description` = prima frase della descrizione (massimo 155 caratteri); contenuto = descrizione YouTube
in paragrafi, senza link, hashtag e righe social; `introtext` vuoto (la redazione lo scrive: è l'H2 della pagina).
TV: `embedCode` = id del video, `videoData` = data di pubblicazione su YouTube (ora di Roma), `infoImage` =
miniatura YouTube ritagliata 980×551 in `/assets/img/video/<alias>.jpg` (sotto 200 KB, con le varianti WebP).
Impostazioni della pagina (template, cache, ricerca, editor) copiate dall'ultima pagina video pubblicata. Categorie: dalle playlist (sopra). Il dato strutturato `VideoObject` lo emette già `kosSchema` (KOS-10) da queste TV.

## Trascrizioni

- **Fonte (dall'11/12, decisione del progetto)**: Gemini su Vertex riceve l'indirizzo del video YouTube pubblico
  (`fileData.fileUri`, uno per richiesta) e trascrive l'audio. **Nessun OAuth.** Risoluzione bassa
  (`MEDIA_RESOLUTION_LOW`) e un fotogramma ogni 10 secondi (`fps` 0,1): conta il parlato, il costo resta minimo. Solo
  video pubblici del canale KOS; i video di altri canali incorporati nelle pagine non si trascrivono. Niente download
  dell'audio con strumenti esterni (vietato dalle condizioni di YouTube).
- **Trascrizione letterale** (progetto, 11/12): solo punteggiatura, maiuscole e paragrafi; nessun riassunto, parafrasi o
  correzione del parlato; esitazioni omesse; `[incomprensibile]` dove non si capisce; video senza parlato: niente
  trascrizione. Rilettura nella bozza e con l'elenco per la redazione (sotto).
- **Gemini** (Vertex AI, progetto `kos-ricerca`, regione `kos.vertex_regione` = **`europe-west3` Francoforte** (sonda dell'11/12: a Milano, Belgio, Paesi Bassi e
  Parigi nessun modello Flash risponde per questo progetto; a Francoforte `gemini-3.5-flash` risponde e accetta i video
  YouTube; mai `global`); modello `kos.vertex_modello` = **`gemini-3.5-flash`**; sonda: `sincronizza.php /www --sonda-vertex`,
  temperatura 0,1, risposta JSON, etichetta `uso=video`): trascrizione, più descrizione, `description` (≤ 155) e
  introduzione per le pagine senza testo; nomi e termini da controllare per la redazione.
- **Testimonianze di pazienti** (progetto, 11/12, per la nota al DPO): Gemini segnala se nel video un paziente, un ospite o
  un familiare racconta la propria storia (`testimonianza`). In quel caso trascrizione e testi generati **non si scrivono**
  e la pagina va nell'elenco per la redazione con la nota «serve il consenso»; si pubblicano solo per i video il cui id è
  in `kos.youtube_trascrizione_consenso` (consenso confermato da KOS).
- **Vincoli del progetto (11/12)**: niente trascrizioni in produzione finché la nota al DPO non è mandata (la scrive il
  progetto); sullo stage si procede. Etichetta `uso=video` su tutte le chiamate (il progetto aggiungerà un avviso di spesa
  filtrato). Prima prova: confrontare almeno una trascrizione con l'audio (letterale, non riassunto) e annotare la regione
  usata.
- **Chiave dell'account `video-trascrizioni`**: creata l'11/12/2026 (stage). Quando va in produzione annotare qui la data;
  rotazione ogni sei mesi; il file JSON si cancella dal PC dopo averlo incollato. La Agent Platform API in `kos-ricerca`
  è stata attivata l'11/12 per questo lavoro (primo uso di Gemini nel progetto; la ricerca usa solo Discovery Engine).
- **Sottotitoli (facoltativi)**: se un giorno si configura l'OAuth del proprietario del canale (`kos.youtube_oauth_*`),
  si usa prima la traccia italiana dei sottotitoli, con il controllo di fedeltà del ±25% di parole; altrimenti il video.
- **Pagina**: TV `videoTrascrizione` (area di testo, senza editor visuale, che toglierebbe `<details>`), mostrata dal
  template `video` con `[[*videoTrascrizione]]` dopo `[[*content]]` (riga coordinata con il progetto: stessa modifica in
  `kosgroup/elements/templates/video.html`). Il blocco dice «Trascrizione automatica dall'audio del video».
  Testo con caratteri speciali e tag MODX neutralizzati.
- **Pagine esistenti**: si compila solo la TV; testo, `description` e `introtext` solo se vuoti. Il cron ne fa al massimo 5
  al giorno (prima le bozze nuove); a mano:
  `sincronizza.php /www --trascrizioni --max=25 --scrivi`, una pagina con `--id=<risorsa>`, di nuovo con `--rifai`.
- **Revisione** (Danilo, 10/12, su proposta del progetto: sono contenuti sanitari): la trascrizione va online subito, ma ogni
  trascrizione nuova finisce in `~/video-trascrizioni-da-rivedere.csv` sul cloud (data, pagina, titolo, stato, se Gemini ha
  scritto anche i testi della pagina, **nomi e termini medici da controllare** indicati da Gemini, indirizzo, link al
  pannello, colonna «Controllata»), da girare alla redazione per un controllo a campione. Scaricarlo con
  `scp kos-prod:video-trascrizioni-da-rivedere.csv .`; le righe si aggiungono a ogni giro.
- **Proposta (progetto, da coordinare)**: proprietà `transcript` del `VideoObject` in `kosSchema` dalla TV
  `videoTrascrizione` (testo senza HTML), per i motori AI.

### Configurazione su Google Cloud (una tantum, progetto `kos-ricerca`)

1. API: **YouTube Data API v3** (chiave già in `kos.youtube_api_key`) e **Vertex AI API** (già attiva per la ricerca).
2. Account di servizio **`video-trascrizioni`** (deciso dal progetto l'11/12, separato da quello della ricerca) con il solo
   ruolo **Agent Platform User** (`roles/aiplatform.user`, il vecchio «Vertex AI User»); chiave JSON incollata in `kos.vertex_account` (stage e produzione), poi cancellata dal PC.
   La nota al DPO (a cura del progetto) cita questo secondo uso, comprese le testimonianze dei pazienti nei video.

Facoltativo, solo per sottotitoli o playlist di esclusione «Privata» (oggi non serve):

3. Schermata di consenso OAuth: tipo **Interno** se l'account del canale è nel Google Workspace di KOS (nessuna verifica,
   il token non scade); se è esterno, l'app va pubblicata («In produzione»): in «Test» il token scade dopo 7 giorni.
4. Credenziali → client OAuth di tipo **App desktop**: id e segreto nelle impostazioni `kos.youtube_oauth_client_id` e
   `kos.youtube_oauth_client_secret`.
5. Sul PC: `node extra/kos-video-youtube/autorizza.mjs` con `$env:YT_CLIENT_ID` e `$env:YT_CLIENT_SECRET`; entra chi
   gestisce il canale KOS (proprietario o gestore dell'account Brand); il token stampato va in `kos.youtube_oauth_refresh`.

## File

| File | Cosa fa |
|---|---|
| `files/core/components/kosvideoyoutube/Sincronizza.php` | libreria: API YouTube (canale, playlist, video), confronto con il sito, creazione delle bozze, giro delle trascrizioni |
| `files/core/components/kosvideoyoutube/Trascrizioni.php` | Gemini su Vertex dal video YouTube (sottotitoli via OAuth facoltativi), blocco HTML della trascrizione |
| `autorizza.mjs` | facoltativo: token del proprietario del canale per i sottotitoli |
| `files/core/cron/kos-video-youtube.php` | giro pianificato (spento finché `kos.youtube_attiva` ≠ 1) |
| `installa.php` | copia i file, crea le impostazioni mancanti, la TV `videoTrascrizione` e la riga nel template `video`, toglie la chiave dal codice di `syncYoutubeVideos` (prova, `--scrivi`, `--ripristina`) |
| `sincronizza.php` | giro manuale: prova (elenco), `--scrivi`, `--forza`, `--trascrizioni`, `--ripristina` (toglie le bozze di un giro se ancora non pubblicate, rimette i testi delle pagine trascritte) |

## Impostazioni di sistema (area `kosvideoyoutube`)

- `kos.youtube_api_key` — chiave della YouTube Data API v3. **Mai nel codice.** L'installazione la prende dallo snippet
  `syncYoutubeVideos` (dove era scritta nel codice, segnalato nella baseline del 19/10) se l'impostazione è vuota, e lo
  snippet da allora la legge dall'impostazione. Da rigenerare con KOS, con restrizione alla sola YouTube Data API e agli
  IP dei cloud.
- `kos.youtube_canale` — `@KOSGroupIT`.
- `kos.youtube_playlist_esclusi` — id della playlist (es. `PL…`) dei video da non importare.
- `kos.youtube_attiva` — `0` finché non si accende il cron.
- `kos.youtube_oauth_client_id`, `kos.youtube_oauth_client_secret`, `kos.youtube_oauth_refresh` — accesso come
  proprietario del canale per i sottotitoli (segreti: mai nel codice).
- `kos.vertex_account` (JSON della chiave dell'account di servizio, segreto), `kos.vertex_progetto` (`kos-ricerca`),
  `kos.vertex_regione` (`europe-west8`), `kos.vertex_modello` (`gemini-2.5-flash`).

Quota dell'API: un giro costa pochi punti (1 per ogni 50 video letti) sui 10.000 giornalieri della chiave.

## Vincoli concordati con il progetto (10/12)

- Il template `video` è del progetto: la riga `[[*videoTrascrizione]]` va in **produzione solo dopo l'11/12** (fine delle
  verifiche di Cerved/ProWeb) e **non il giorno prima della consegna** della settimana 14-18/12. Lo stesso vale per il
  primo giro delle trascrizioni sulle pagine esistenti (può compilare `description` e `introtext` vuoti).
- `transcript` nel `VideoObject`: lo aggiunge il progetto in `kosSchema` dopo l'11/12, dalla stessa TV, testo senza HTML.
- Google Cloud `kos-ricerca`: client OAuth e account di servizio propri; le chiamate a Gemini portano l'etichetta
  `uso=video` (costi distinti dalla ricerca); l'avviso di spesa di 20 €/mese vale per tutto il progetto. Il progetto
  aggiunge alla nota per il DPO una riga su questo uso (Gemini in UE, solo video pubblici di KOS, nessun addestramento).

## Installazione e primo giro

La sincronizzazione dei video funziona da subito con la sola chiave API; le trascrizioni partono quando sono compilate le
impostazioni OAuth e Vertex (fino ad allora il giro dice quali mancano e crea le bozze senza trascrizione).

Prima lo stage, poi la produzione; prima la prova, poi `--scrivi` (comandi pronti nella chat):

1. `php extra/kos-video-youtube/installa.php /www` (prova), poi `--scrivi`;
2. su YouTube: playlist «Non in elenco» per le esclusioni, id in `kos.youtube_playlist_esclusi` (dal pannello);
3. `php extra/kos-video-youtube/sincronizza.php /www --elenco`: CSV di tutti i video del canale per la redazione
   (stato rispetto al sito, playlist di appartenenza, durata, descrizione sì/no, link, colonna «Importare (sì/no)»).
   I video da non importare vanno nella playlist di esclusione (o si esclude la loro playlist intera); poi
   `sincronizza.php /www` (prova) finché l'elenco dei nuovi è quello scelto;
4. `php extra/kos-video-youtube/sincronizza.php /www --scrivi` (con `--forza` se sono più di 10): bozze da rivedere;
5. cron (dal pannello di MODX Cloud o con `crontab -e`), una volta al giorno:
   `17 6 * * * php /www/core/cron/kos-video-youtube.php >> $HOME/kos-video-youtube.log 2>&1`, poi `kos.youtube_attiva` = 1.

Sullo stage la sincronizzazione crea bozze nel database dello stage: dopo un riallineamento dallo stage dalla
produzione si rilancia `installa.php`.

## Elementi toccati

- snippet `syncYoutubeVideos` (solo la riga della chiave);
- impostazioni `kos.youtube_*`, `kos.vertex_*`;
- TV `videoTrascrizione` e, nel template `video` (del progetto), la sola riga `[[*videoTrascrizione]]`, coordinata;
- file `core/components/kosvideoyoutube/`, `core/cron/kos-video-youtube.php`;
- risorse nuove (bozze) sotto `/it/news-e-media/video/`, miniature in `/assets/img/video/`, TV `videoTrascrizione`
  delle pagine video.

`head-video` e `kosSchema` sono del progetto e non si toccano.

## Rilasci

| Data | Ambiente | Esito | Ripristino |
|---|---|---|---|
| 10/12/2026 | stage (c0044) | installazione: 3 file, 11 impostazioni (la chiave API presa dallo snippet `syncYoutubeVideos`, che ora legge dall'impostazione), TV `videoTrascrizione`, riga nel template `video`; cache svuotata | `php extra/kos-video-youtube/installa.php /www --ripristina /paas/c0044/backup-kos-seo-geo/20261210-200521-video-youtube-installa/ripristino.json --scrivi` |

## Avvio sullo stage (11/12/2026)

Esclusioni della redazione in `esclusioni-avvio-20261211.md` (24 id in `kos.youtube_video_esclusi`). Reinstallazione (ripristino `/paas/c0044/backup-kos-seo-geo/20261211-162220-video-youtube-installa/ripristino.json`) e `sincronizza.php --scrivi --forza`: 105 bozze (id 1201-1306, cartella 2026 id 1268), ripristino `/paas/c0044/backup-kos-seo-geo/20261211-162409-video-youtube/ripristino.json`. Verificate a campione: embed, miniatura, VideoObject con data e miniatura. Corretti dopo il giro (valgono dalla produzione): indirizzi tagliati che finivano con articoli o preposizioni; description tagliata dopo «Dott.».

### Prima prova delle trascrizioni (stage, 11/12/2026)

Sonda: a Francoforte risponde solo `gemini-3.5-flash` (accetta i video YouTube); impostazioni dello stage portate a `europe-west3` / `gemini-3.5-flash`. Bozze: 1277 «Cataratta» (1:53) trascritta, 4 paragrafi, circa 210 parole (circa 110 al minuto, compatibile con un parlato intero e non con un riassunto; registro orale conservato: «ormai è affetto», «Cioè, se un paziente era miope…»); 1285 «Una giornata da OSS» trascritta con testi generati; 1202 EKSO senza parlato, niente trascrizione; 1271 «La storia di Michela» riconosciuta come testimonianza, NON scritta. Ripristino: `/paas/c0044/backup-kos-seo-geo/20261211-171918-video-youtube/` e `20261211-171933-video-youtube/` (`ripristino.json`). Il confronto con l'audio lo fa Danilo ascoltando il video (Claude non ascolta l'audio).

### Trascrizioni sullo stage (11/12/2026, sera)

Tutte le 126 pagine video dello stage passate (105 bozze + 21 pubblicate): 92 trascritte, 21 testimonianze bloccate in attesa del consenso, 13 senza parlato (7 clip di Robotica, Settimana del cervello 2024, KOS Academy, Nonni per Tutti, HomeCare Academy, reparto del San Pancrazio, Giornata dell'infermiere). Esiti registrati in `~/video-trascrizioni-esiti.json`. Elenco unico per la redazione: `video-trascrizioni-da-rivedere-redazione.csv` (113 righe, consegnato a Danilo). Corretto: le pagine video si leggono dal database (la mappa delle risorse in cache non conteneva le bozze appena create: rischio di doppioni al giro successivo); prova dopo la correzione «sul sito: 126; nuovi: 0». `nohup` non esiste su MODX Cloud: in background `(trap '' HUP; php ... > log 2>&1 < /dev/null &)`.
13/12: le bozze dell'importazione delle 17:45 davano 404 anche in anteprima (mappa degli indirizzi del contesto non rigenerata dopo creazione e ripristino). Ora la sincronizzazione la rigenera da sola (CLI, cron, ripristino); per lo stage `sincronizza.php /www --mappa`: anteprime verificate a 200, bozze ancora fuori da elenco e sitemap.
13/12: i link della descrizione YouTube a pagine di kosgroup.com restano nel testo come link `[[~id]]` (indipendenti dall'alias; con `link_tag_scheme` = abs MODX li scrive `/it/...`: `<a href="[[~id]]">titolo della pagina</a>`, parametri utm tolti; solo pagine pubblicate); gli altri link si tolgono insieme all'invito rimasto senza destinazione («Scopri di più:», «Info:»). Per le bozze già create: `sincronizza.php /www --aggiorna-testi [--scrivi]` (solo bozze con il testo ancora come all'importazione; ripristino con `--ripristina`).
13/12: il database di MODX è utf8 a 3 byte, quindi emoji e lettere «stilizzate» Unicode delle descrizioni YouTube (𝐭𝐞𝐫𝐚𝐩𝐢𝐚) diventavano «????». Ora le lettere stilizzate tornano normali (NFKC solo su quel blocco) ed emoji e caratteri fuori dal piano base si tolgono (`Trascrizioni::bmp`, su descrizioni, titoli e trascrizioni). `--aggiorna-testi` sistema anche le bozze già create (testo e description, solo se non modificati).
13/12, stage: `--aggiorna-testi --scrivi` su 24 + 7 bozze (ripristini `/paas/c0044/backup-kos-seo-geo/20261213-074212-video-testi/` e `20261213-074646-video-testi/`). Verifica su tutte le 126 pagine video: nessun «????»; link `[[~id]]` risolti (HomeCare Academy → /it/servizi-e-cure/homecare-academy, 200).
13/12: testimonianze bloccate con la pagina **senza testo** (nessuna descrizione su YouTube): Gemini scrive solo una descrizione generica (`neutra`, 1-2 frasi: tema, struttura o servizio, tipo di contenuto; niente nomi di pazienti o familiari, malattie, diagnosi, terapie, età, citazioni, niente oltre il titolo) e la `description`; la trascrizione resta fuori. Nell'elenco della redazione con la nota «descrizione generica, da rileggere». Per le pagine esistenti: `sincronizza.php /www --descrizioni-neutre --max=50 [--scrivi]`. Da segnalare al progetto per la nota al DPO.
