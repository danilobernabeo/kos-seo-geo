# Extra kos-video-youtube — sincronizzazione del canale YouTube con la sezione Video di kosgroup.com

Lavoro extra, fuori dal progetto SEO/GEO (avviato il 10/12/2026, Danilo). Commit con prefisso `Extra kos-video-youtube:`.

## Scopo

La sezione Video di kosgroup.com (`/it/news-e-media/video/<anno>/<alias>`, template `video`, 21 pagine al 10/12) oggi si
aggiorna a mano. La sincronizzazione legge il canale YouTube di KOS e prepara le pagine dei video nuovi.

## Regole (decise da Danilo il 10/12; selezione cambiata il 13/12)

| Tema | Regola |
|---|---|
| Selezione (13/12) | **scelta esplicita della redazione, da YouTube**: solo i video della playlist **«Sito kosgroup.com»** («Non in elenco», id in `kos.youtube_playlist_sito`) diventano bozze. La redazione aggiunge o toglie i video da YouTube Studio, senza usare il pannello di MODX. La playlist si legge con la chiave API: il giro notturno non usa OAuth. Le vecchie esclusioni (`kos.youtube_playlist_esclusi`, `kos.youtube_video_esclusi`) non esistono più: `installa.php` le toglie e il ripristino le rimette |
| Categorie | come nel documento v1.4: dalle **altre** playlist del video (la playlist del sito non conta, vale come «-») ai tag Tagger del gruppo 1 (quelli mostrati in elenco). Tabella `kos.youtube_playlist_categorie` («Playlist = Categoria», una per riga, «-» = nessuna); senza riga vale la categoria del sito con lo stesso nome della playlist. Solo categorie esistenti (le nuove si creano in Tagger); più playlist = più categorie; nessuna = senza categoria |
| Pubblicazione | ogni video nuovo diventa una pagina **non pubblicata** (bozza) sotto Video/<anno> (cartella dell'anno creata se manca): la redazione la rivede e la pubblica dal pannello |
| Shorts | esclusi (durata fino a 3 minuti e indirizzo `youtube.com/shorts/<id>` valido); esclusi anche dirette, video programmati e video non incorporabili |
| Pagine già sul sito | mai modificate. Se il video viene **tolto dalla playlist del sito**, non è più pubblico o non esiste più, la sincronizzazione lo **segnala** soltanto (registro del cron e registro di MODX, una riga per pagina); la pagina si toglie a mano, se va tolta |
| Storico | playlist creata e popolata una volta sola (13/12) con `playlist-sito.mjs`, dai video che hanno già una pagina sul sito (bozze dell'11/12, già al netto dei 24 esclusi dalla redazione, e pagine pubblicate) |
| Testimonianze | riconosciute da Gemini dal video (come prima); trascrizione non pubblicata senza consenso; se la pagina non ha testo, descrizione generica scritta **dal solo titolo** (13/12) |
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
- **Cosa resta di una testimonianza senza consenso** (verifica del 14/12, per la nota al DPO): **niente del racconto**.
  Tutti i video della playlist vanno a Gemini; per le testimonianze l'analisi serve solo a riconoscerle. La risposta di
  Gemini arriva in memoria (`Trascrizioni::http()`, cURL con `CURLOPT_RETURNTRANSFER`, nessun file temporaneo) e viene
  ridotta in `Trascrizioni::conConsenso()`, subito dopo `rielabora()`: trascrizione, descrizione, description,
  introduzione e nomi o termini «da controllare» vengono **scartati**; restano solo il riconoscimento (`testimonianza`)
  e la frase generica scritta dal titolo. Quindi: TV `videoTrascrizione` non scritta; nessuna riga di trascrizione nei
  registri (cron, MODX, output a riga di comando: solo id, indirizzo e la frase generica); in
  `~/video-trascrizioni-esiti.json` solo `id video → "testimonianza"`; nell'elenco per la redazione solo titolo, indirizzo
  e nota, senza «da controllare» né numero di paragrafi; i backup di ripristino contengono solo i testi precedenti della
  pagina. Fino al 13/12 l'elenco per la redazione riportava anche i «da controllare» delle testimonianze: i file dello
  stage e le copie locali sono stati cancellati o ripuliti il 14/12.
- **Produzione (17/12, Danilo):** ok di KOS alla pubblicazione, che copre anche l'invio a Gemini; stessa chiave
  `kos.vertex_account` dello stage; trascrizioni anche sulle 21 pagine già pubblicate. Testimonianze: solo descrizione
  generica anche con le liberatorie (privacy e irreversibilità, non valore SEO; registro delle decisioni del 17/12).
  Il vincolo qui sotto è superato.
- **Vincoli del progetto (11/12, aggiornato il 16/12)**: la nota al DPO è stata mandata (`docs/ricerca/nota-dpo-integrazione-20261211.md`)
  e dice «finché il DPO non si esprime, sul sito di produzione non viene pubblicata nessuna trascrizione; le prove
  avvengono solo sull'ambiente di prova»: in produzione `kos.vertex_account` resta **vuota** fino alla risposta scritta
  del DPO (anche le descrizioni generiche delle testimonianze sono scritte da Gemini). Aperti nella nota: consenso delle
  testimonianze (punto 3), modello in disponibilità generale o anteprima (punto 4). Sullo stage si procede. Etichetta `uso=video` su tutte le chiamate (il progetto aggiungerà un avviso di spesa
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

3. Client OAuth **App desktop** `playlist-sito-kosgroup`, usato il 13/12 da `playlist-sito.mjs` per creare e popolare la
   playlist (permesso `youtube`, di scrittura; token solo in memoria). **Eliminato il 14/12** (decisione del progetto:
   scrive sul canale e il giro notturno non lo usa); la schermata di consenso «Esterna» in test resta, con l'account gmail
   del gestore del canale tra gli utenti di prova. `playlist-sito.mjs` resta nel repository per un nuovo popolamento: in
   quel caso si ricrea un client App desktop (Google Auth Platform → Client → Crea client) e lo si elimina dopo l'uso.

Facoltativo, solo per sottotitoli o playlist del sito «Privata» (oggi non serve: il giro notturno usa la sola chiave API).
Per ricrearlo: client App desktop come al punto 3 e un permesso il più ristretto possibile. Attenzione: per leggere una
playlist «Privata» basta **`youtube.readonly`**; per **scaricare i sottotitoli** (`captions.download`) YouTube richiede
invece **`youtube.force-ssl`**, che è un permesso di gestione (oggi in `autorizza.mjs`). Quindi: playlist privata →
`youtube.readonly`; sottotitoli → `youtube.force-ssl`, solo se decisi.

4. Schermata di consenso OAuth: con una schermata **«Esterna» in modalità test il token scade dopo 7 giorni**; per un uso
   continuativo serve una schermata **«Interna»**, con l'account del canale nel Google Workspace di KOS (nessuna verifica,
   il token non scade), oppure l'app pubblicata «In produzione».
5. Credenziali → lo stesso client: id e segreto nelle impostazioni `kos.youtube_oauth_client_id` e
   `kos.youtube_oauth_client_secret`.
6. Sul PC: `node extra/kos-video-youtube/autorizza.mjs` con `$env:YT_CLIENT_ID` e `$env:YT_CLIENT_SECRET`; entra chi
   gestisce il canale KOS (proprietario o gestore dell'account Brand); il token stampato va in `kos.youtube_oauth_refresh`.

## File

| File | Cosa fa |
|---|---|
| `files/core/components/kosvideoyoutube/Sincronizza.php` | libreria: API YouTube (canale, playlist, video), confronto con il sito, creazione delle bozze, giro delle trascrizioni |
| `files/core/components/kosvideoyoutube/Trascrizioni.php` | Gemini su Vertex dal video YouTube (sottotitoli via OAuth facoltativi), blocco HTML della trascrizione |
| `autorizza.mjs` | facoltativo: token del proprietario del canale per i sottotitoli |
| `playlist-sito.mjs` | una tantum, sul PC: crea la playlist «Sito kosgroup.com» («Non in elenco») e la popola dall'elenco di `--elenco-sito` (prova, `--scrivi`; quota: si ferma prima del limite e si rilancia il giorno dopo; controllo finale con la chiave API) |
| `files/core/cron/kos-video-youtube.php` | giro pianificato (spento finché `kos.youtube_attiva` ≠ 1) |
| `installa.php` | copia i file, crea le impostazioni mancanti, la TV `videoTrascrizione` e la riga nel template `video`, toglie la chiave dal codice di `syncYoutubeVideos` (prova, `--scrivi`, `--ripristina`) |
| `sincronizza.php` | giro manuale: prova, `--scrivi`, `--forza`, `--elenco` (CSV con «nella playlist del sito sì/no»), `--elenco-sito`, `--verifica-sito`, `--trascrizioni`, `--descrizioni-neutre`, `--aggiorna-testi`, `--mappa`, `--sonda-vertex`, `--ripristina` |

## Impostazioni di sistema (area `kosvideoyoutube`)

- `kos.youtube_api_key` — chiave della YouTube Data API v3. **Mai nel codice.** L'installazione la prende dallo snippet
  `syncYoutubeVideos` (dove era scritta nel codice, segnalato nella baseline del 19/10) se l'impostazione è vuota, e lo
  snippet da allora la legge dall'impostazione. Da rigenerare con KOS, con restrizione alla sola YouTube Data API e agli
  IP dei cloud.
- `kos.youtube_canale` — `@KOSGroupIT`.
- `kos.youtube_playlist_sito` — id (`PL…`) della playlist «Sito kosgroup.com», «Non in elenco»: i video da pubblicare.
- `kos.youtube_attiva` — `0` finché non si accende il cron.
- `kos.youtube_oauth_client_id`, `kos.youtube_oauth_client_secret`, `kos.youtube_oauth_refresh` — facoltative: accesso
  come proprietario del canale per i sottotitoli (segreti: mai nel codice).
- `kos.youtube_trascrizione_consenso` — id dei video con testimonianze per cui KOS ha confermato il consenso.
- `kos.vertex_account` (JSON della chiave dell'account di servizio, segreto), `kos.vertex_progetto` (`kos-ricerca`),
  `kos.vertex_regione` (`europe-west3`), `kos.vertex_modello` (`gemini-3.5-flash`).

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
2. playlist del sito (una volta sola, 13/12): `sincronizza.php /www --elenco-sito` sullo stage → `video-sito-AAAAMMGG.txt`;
   sul PC `node extra/kos-video-youtube/playlist-sito.mjs video-sito-AAAAMMGG.txt` (prova), poi `--scrivi` (prima di
   scrivere si avvisa chi gestisce il canale KOS); l'id stampato va in `kos.youtube_playlist_sito` (stage e produzione);
3. `sincronizza.php /www --verifica-sito` (ogni pagina e bozza ha il video nella playlist) e `sincronizza.php /www`
   (prova: nessuna bozza nuova attesa);
4. da lì in poi la redazione aggiunge i video alla playlist da YouTube Studio; il giro (`--scrivi`, o il cron) crea le
   bozze; `--elenco` dà il CSV di tutti i video del canale con «nella playlist del sito sì/no»;
5. cron (dal pannello di MODX Cloud o con `crontab -e`), una volta al giorno:
   `20 6 * * * php /www/core/cron/kos-video-youtube.php >> /paas/c0095/kos-video-youtube.log 2>&1`, poi `kos.youtube_attiva` = 1.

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
| 14/12/2026 | — | testimonianze: tutto ciò che viene dal racconto scartato in `conConsenso()` (prima l'elenco per la redazione riportava i «da controllare»); `installa.php` controlla l'id della playlist del sito sull'API (formato `PL…` e lettura con la chiave); client OAuth `playlist-sito-kosgroup` da eliminare (Danilo) | — |
| 13/12/2026 | stage (c0044) + canale YouTube | selezione per playlist del sito: reinstallazione (aggiunge `kos.youtube_playlist_sito`, toglie le due impostazioni di esclusione); `--elenco-sito` 126 video (105 bozze, 21 pubblicate); playlist «Sito kosgroup.com» creata da Danilo con `playlist-sito.mjs` (client OAuth «App desktop» `playlist-sito-kosgroup` in `kos-ricerca`, schermata «Esterna» in test con l'account gmail del gestore del canale tra gli utenti di prova): id `PLVKe4soLCpVk`, «Non in elenco», 126 video (un inserimento ha dato 409 e un ritardo di lettura, poi a posto). Verifica: playlist 126 = pagine 126, «nuovi: 0» | `kos.youtube_playlist_sito` vuota e `installa.php --ripristina` (rimette le esclusioni); la playlist si toglie da YouTube Studio |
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

## Strutture citate nel video (16/12)

Decisione di Danilo: in fondo al testo della pagina video un paragrafo «Struttura/Strutture citate nel video: …» con
i link alle schede: `[[~id]]` per le strutture di kosgroup.com (`/it/centri/<alias>`, lette dal database), link
esterno per le 57 residenze di anniazzurri.it (`strutture-aa.json`, dalla Stores API RetailTune del 4/12).

- **Fonti:** titolo e descrizione YouTube, con un riconoscimento per nome prudente (nome intero, anche con «di/a/in»
  e la città della TV `str.citta`; senza attraversare la punteggiatura; almeno una parola maiuscola; per le residenze
  serve «Residenza», «RSA» o «Anni Azzurri» davanti; esclusi i nomi generici, uguali tra loro o che sono l'inizio di
  un altro nome, come «Villa Rosa» / «Villa Rosa Diagnostica», che restano a Gemini),
  più Gemini su testo soltanto (titolo, descrizione, trascrizione già fatta; nessun nuovo invio del video), che
  sceglie i codici dal catalogo. Testimonianze senza consenso: a Gemini solo titolo e descrizione.
- **Dove:** bozze e video nuovi (creazione e giro delle trascrizioni); le pagine pubblicate non si toccano.
- **Forma:** `<p class="strutture-citate">` fra `<!-- inizio strutture -->` e `<!-- fine strutture -->` (riconosciuto
  anche dalla classe se l'editor toglie i commenti); al massimo 6 strutture; le strutture già collegate nel testo
  (link della descrizione YouTube) non si ripetono; senza strutture il paragrafo non c'è.
- **Bozze esistenti:** `sincronizza.php /www --strutture [--id=<risorsa>]` (prova) e `--scrivi`, con backup e
  ripristino; svuota la cache delle sole bozze toccate.
- **Gemini non risponde:** si usa il solo riconoscimento dal testo e il paragrafo esistente non perde strutture.
  `--aggiorna-testi` rifà il testo e rimette lo stesso paragrafo, senza le strutture che il testo nuovo collega già.
- **Revisione indipendente (16/12, Fable):** corretti prima del rilascio i link sbagliati per nomi che sono l'inizio di
  altri, i falsi positivi da accenti e punteggiatura («casa, però» → Casa Pero), la perdita del paragrafo con Gemini
  in errore, la città mancante nel catalogo, il paragrafo doppio senza marcatori, il confronto parziale degli URL e il
  limite di 6. Privacy verificata: il racconto delle testimonianze senza consenso non arriva a Gemini in nessun percorso.
  Resta noto: un paragrafo cancellato a mano da una bozza ricompare al successivo `--strutture`; la prova di
  `--strutture` interroga YouTube e Gemini (sola lettura).
- **Prova sullo stage (16/12, 07:21):** 43 bozze con strutture. Corretti dopo la prova: un 429 di Vertex (quota al
  minuto) ora si ritenta fino a 4 volte con attese crescenti; Gemini aveva aggiunto la Residenza Anni Azzurri Villa
  Pineta a un video dell'ospedale Villa Pineta: una residenza proposta da Gemini si scarta solo se una struttura
  kosgroup.com ha lo stesso nome e il testo non dice «Residenza/RSA/Anni Azzurri <nome>» (la prima versione del
  filtro, più stretta, toglieva anche «PGR di Milano» e il Centro diurno di Grosseto).
- **Nomi che sono l'inizio di un altro (Danilo, 16/12):** se titolo o descrizione contengono le parole in più del
  nome lungo, vale la struttura dal nome lungo («Villa Rosa … diagnostica» → Villa Rosa Diagnostica, non Villa Rosa;
  i video sulla stimolazione magnetica transcranica restano a Villa Rosa).
- **Scrittura sullo stage (16/12, 07:49):** 44 bozze con il paragrafo. Verifica in anteprima: link interni risolti in `/it/centri/…` (200), link a anniazzurri.it validi (200), nessun `[[~` residuo. Ripristino: `php extra/kos-video-youtube/sincronizza.php /www --ripristina /paas/c0044/backup-kos-seo-geo/20261216-074925-video-strutture/ripristino.json --scrivi`
- **Crontab di produzione (verifica del 16/12):** il cloud è sull'ora italiana (`date` → CET). Già presente
  `0 18 * * * php /www/core/cron/sync-youtube.php`: esegue lo snippet `syncYoutubeVideos` (cache del carosello
  «Parola ai nostri esperti», 5 playlist di specialità), non crea pagine e resta com'è. La nostra riga va alle 6:20,
  dopo i sync di TuoTempo delle 6:00-6:15.
- **Prova del giro pianificato sullo stage (16/12, 07:59):** `kos.youtube_attiva` = 1, `php /www/core/cron/kos-video-youtube.php` → «0 bozze create», playlist del sito 126 video, sul sito 126, nuovi 0, scartati 0, da controllare 0; trascrizioni: nessuna mancante. Impostazione riportata a 0.
- **Revisione indipendente del piano di produzione (16/12, Fable):** oggi solo installazione, playlist del sito, bozze dalla
  descrizione YouTube e cron con `kos.vertex_account` vuota; Gemini in produzione dopo la risposta scritta del DPO, con una
  chiave nuova per la produzione, gli esiti dello stage copiati prima (testimonianze già riconosciute), le trascrizioni a
  lotti sulle sole bozze e le 21 pagine già pubblicate solo dopo la rilettura della redazione (la nota promette «salvato
  come bozza e riletto»). `installa.php` non svuota più tutta la cache: impostazioni, elementi e le sole pagine video.

## Produzione (23/12/2026)

- Installazione (c0095): file, impostazioni, TV, riga nel template, chiave tolta da `syncYoutubeVideos`. La prima
  scrittura si è fermata sullo svuotamento della cache delle pagine video (iteratore xPDO senza criteri dopo
  `refresh()`): sostituito da una query diretta e rilanciato. `kos.vertex_account` copiata dallo stage con
  `copia-impostazione.php` (valore mai mostrato; impronte confrontate).
- Prova: playlist 128 video (due in più dello stage: «Il nostro 2026», 17/12, e il video MUBA, 22/12), sul sito 21,
  nuovi 107; FERMO per la soglia, poi `--scrivi --forza`: **107 bozze create** (circa 30 minuti, con le descrizioni
  scritte da Gemini dove YouTube non ne ha). Ripristino:
  `php extra/kos-video-youtube/sincronizza.php /www --ripristina /paas/c0095/backup-kos-seo-geo/20261223-071759-video-youtube/ripristino.json --scrivi`
- **Link ad anniazzurri.it nelle descrizioni (23/12):** sulla bozza del video MUBA restava «Scopri di più su» senza
  seguito: il link ad anniazzurri.it era tolto (si tenevano solo quelli a kosgroup.com) e l'invito si toglieva solo se
  finiva con i due punti. Ora i link a pagine di anniazzurri.it (sito del gruppo) restano, come link esterno con il
  testo «anniazzurri.it» (stesso criterio del paragrafo delle strutture); gli altri link si tolgono insieme all'invito
  anche senza i due punti («… su», «… qui», «… al link»). Le bozze già create con il testo di allora si rifanno con
  `--aggiorna-testi` (solo bozze con il testo non modificato dalla redazione).
- Produzione, 23/12: trascrizioni (giro manuale: 11 scritte, 15 senza parlato, 21 testimonianze con la sola descrizione;
  le altre già trascritte alla creazione delle bozze; ripristino `/paas/c0095/backup-kos-seo-geo/20261223-075742-video-youtube/ripristino.json`);
  `--aggiorna-testi`: 4 bozze con i link ad anniazzurri.it (ripristino `/paas/c0095/backup-kos-seo-geo/20261223-091034-video-testi/ripristino.json`).
  Cron ancora spento (`kos.youtube_attiva` = 0) finché la redazione non rivede la playlist del sito, che contiene quasi
  tutto il canale (caricata il 13/12 dalla selezione di allora) e riceve anche video aggiunti al caricamento (MUBA, «Il nostro 2026»).

