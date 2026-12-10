# Extra kos-video-youtube — sincronizzazione del canale YouTube con la sezione Video di kosgroup.com

Lavoro extra, fuori dal progetto SEO/GEO (avviato il 10/12/2026, Danilo). Commit con prefisso `Extra kos-video-youtube:`.

## Scopo

La sezione Video di kosgroup.com (`/it/news-e-media/video/<anno>/<alias>`, template `video`, 21 pagine al 10/12) oggi si
aggiorna a mano. La sincronizzazione legge il canale YouTube di KOS e prepara le pagine dei video nuovi.

## Regole (decise da Danilo il 10/12)

| Tema | Regola |
|---|---|
| Fonte | video pubblici del canale `kos.youtube_canale` (playlist dei caricamenti) |
| Esclusione | i video presenti nella playlist `kos.youtube_playlist_esclusi` non si importano. La playlist va creata su YouTube come **«Non in elenco»**: una playlist «Privata» non si legge con la sola chiave API |
| Pubblicazione | ogni video nuovo diventa una pagina **non pubblicata** (bozza) sotto Video/<anno> (cartella dell'anno creata se manca): la redazione la rivede e la pubblica dal pannello |
| Shorts | esclusi (durata fino a 3 minuti e indirizzo `youtube.com/shorts/<id>` valido); esclusi anche dirette, video programmati e video non incorporabili |
| Pagine già sul sito | mai modificate. Se il video non è più pubblico, non esiste più o finisce nella playlist di esclusione, la sincronizzazione lo **segnala** soltanto (registro del cron e registro di MODX) |
| Storico | il primo giro è solo una prova: elenco dei video del canale che non sono sul sito; quelli da non importare vanno nella playlist di esclusione, poi `--scrivi` |
| Sicurezza | oltre 10 video nuovi in un giro non si crea niente (`FERMO`), salvo `--forza` nel giro manuale |

Contenuto della bozza: `pagetitle` = titolo YouTube; `longtitle` = «<titolo> (video) | KOS» se sta in 65 caratteri,
altrimenti vuoto; `description` = prima frase della descrizione (massimo 155 caratteri); contenuto = descrizione YouTube
in paragrafi, senza link, hashtag e righe social; `introtext` vuoto (la redazione lo scrive: è l'H2 della pagina).
TV: `embedCode` = id del video, `videoData` = data di pubblicazione su YouTube (ora di Roma), `infoImage` =
miniatura YouTube ritagliata 980×551 in `/assets/img/video/<alias>.jpg` (sotto 200 KB, con le varianti WebP).
Impostazioni della pagina (template, cache, ricerca, editor) copiate dall'ultima pagina video pubblicata. Tag di
Tagger: nessuno (li mette la redazione). Il dato strutturato `VideoObject` lo emette già `kosSchema` (KOS-10) da queste TV.

## File

| File | Cosa fa |
|---|---|
| `files/core/components/kosvideoyoutube/Sincronizza.php` | libreria: API YouTube (canale, playlist, video), confronto con il sito, creazione delle bozze |
| `files/core/cron/kos-video-youtube.php` | giro pianificato (spento finché `kos.youtube_attiva` ≠ 1) |
| `installa.php` | copia i due file, crea le impostazioni mancanti, toglie la chiave dal codice di `syncYoutubeVideos` (prova, `--scrivi`, `--ripristina`) |
| `sincronizza.php` | giro manuale: prova (elenco), `--scrivi`, `--forza`, `--ripristina` (toglie le bozze di un giro, se ancora non pubblicate) |

## Impostazioni di sistema (area `kosvideoyoutube`)

- `kos.youtube_api_key` — chiave della YouTube Data API v3. **Mai nel codice.** L'installazione la prende dallo snippet
  `syncYoutubeVideos` (dove era scritta nel codice, segnalato nella baseline del 19/10) se l'impostazione è vuota, e lo
  snippet da allora la legge dall'impostazione. Da rigenerare con KOS, con restrizione alla sola YouTube Data API e agli
  IP dei cloud.
- `kos.youtube_canale` — `@KOSGroupIT`.
- `kos.youtube_playlist_esclusi` — id della playlist (es. `PL…`) dei video da non importare.
- `kos.youtube_attiva` — `0` finché non si accende il cron.

Quota dell'API: un giro costa pochi punti (1 per ogni 50 video letti) sui 10.000 giornalieri della chiave.

## Installazione e primo giro

Prima lo stage, poi la produzione; prima la prova, poi `--scrivi` (comandi pronti nella chat):

1. `php extra/kos-video-youtube/installa.php /www` (prova), poi `--scrivi`;
2. su YouTube: playlist «Non in elenco» per le esclusioni, id in `kos.youtube_playlist_esclusi` (dal pannello);
3. `php extra/kos-video-youtube/sincronizza.php /www`: elenco dei video del canale che non sono sul sito, scartati e da
   controllare. I video da non importare vanno nella playlist di esclusione; si rilancia la prova finché l'elenco è giusto;
4. `php extra/kos-video-youtube/sincronizza.php /www --scrivi` (con `--forza` se sono più di 10): bozze da rivedere;
5. cron (dal pannello di MODX Cloud o con `crontab -e`), una volta al giorno:
   `17 6 * * * php /www/core/cron/kos-video-youtube.php >> $HOME/kos-video-youtube.log 2>&1`, poi `kos.youtube_attiva` = 1.

Sullo stage la sincronizzazione crea bozze nel database dello stage: dopo un riallineamento dallo stage dalla
produzione si rilancia `installa.php`.

## Elementi toccati

- snippet `syncYoutubeVideos` (solo la riga della chiave);
- impostazioni `kos.youtube_*`;
- file `core/components/kosvideoyoutube/Sincronizza.php`, `core/cron/kos-video-youtube.php`;
- risorse nuove (bozze) sotto `/it/news-e-media/video/` e miniature in `/assets/img/video/`.

Template `video`, `head-video` e `kosSchema` sono del progetto e non si toccano.

## Rilasci

| Data | Ambiente | Esito | Ripristino |
|---|---|---|---|
