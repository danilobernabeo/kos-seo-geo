# News «Creiamo insieme le forme del nostro Natale: il progetto Anni Azzurri e MUBA» (fuori dal progetto SEO/GEO)

Lavoro extra su anniazzurri.it: news sul progetto con MUBA – Museo dei Bambini Milano e REMIDA Milano. L'impianto è
quello classico delle news (template `interna-articolo`), con la grafica del totem «Un Natale alla portata di tutti»:

- fondo azzurro `#99dde3` su tutta la pagina;
- cerchi bianchi semitrasparenti e, accanto al testo, le sagome vettoriali (albero, stella, raggi, onda), estratte
  dal PDF Illustrator del totem senza le foto delle decorazioni;
- galleria: mosaico di 5 foto con la griglia della home (versione ridotta, come nelle pagine interne, sotto i
  1200 px) e visore a tutto schermo con tutte le foto, divise per residenza;
- video di racconto del progetto («Il Natale prende forma, insieme», canale Gruppo KOS, 22/12) tra «Un Natale alla
  portata di tutti» e la galleria, con lo stesso meccanismo dei tutorial; anteprima `video-racconto.webp`, la copertina
  ufficiale di YouTube (1280 × 720) salvata da Danilo;
- tre videotutorial con anteprima e pulsante play (l'anteprima riprende la parte bassa del totem: la decorazione
  fotografica appesa al filo, palla bianca e palline, in una cornice blu scura): il video si apre in una finestra sopra la pagina, uno alla volta;
  YouTube (`youtube-nocookie.com`) si carica solo al clic e si ferma alla chiusura della finestra.

Non è una voce d'audit e non compare nella documentazione del progetto.

## Indirizzo fisso

La news deve stare su `https://anniazzurri.it/il-natale-prende-nuova-forma-anni-azzurri-muba`: è la destinazione del
QR code stampato sul totem (`https://bit.ly/3TQ9ymn?r=qr`, che reindirizza qui con i parametri
`utm_source=totem&utm_medium=qr_code&utm_campaign=muba`). L'alias non va cambiato, e la pagina deve rispondere anche
con quei parametri. Lo script si ferma se l'alias è già usato da un'altra risorsa.

## Contenuto

| Percorso | Cosa |
|---|---|
| `elementi/templates/interna-articolo-muba.html` | copia di `interna-articolo` (versione del repository) con: classe `news-muba-page` sul body, cerchi decorativi, testo a tutta larghezza (le righe sono limitate dal CSS), visore della galleria e finestra dei video, testata con ripiego |
| `elementi/snippets/newsMubaRisorse.php` | registra CSS e JS solo su questa pagina (il chunk `head-news`, comune a tutte le news, non si tocca) |
| `elementi/snippets/newsMubaImmagine.php` | testata: usa lo snippet `immagine` del progetto se c'è, altrimenti un `<img>` semplice (produzione prima del rilascio della libreria immagini) |
| `elementi/contenuto.html` | contenuto della news, dal docx; link a MUBA e alle residenze di Milano (`/rsa-a-milano-e-provincia`) |
| `files/assets/news-muba/` | `news-muba.css`, `news-muba.js`, sagome SVG (`albero-stella`, `raggi`, `onda`), anteprime dei video (`video-albero`, `video-stella`, `video-pallina`, WebP 1280 × 720), `logo-muba.svg`, testata dell'agenzia (`testata.jpg`, 980 × 551, senza metadati), testata di prova e segnaposto (non più usate), `foto/` (generata da `prepara-foto.py`) |
| `foto.json` | gruppi (residenze, con nome e link), foto grande e iniziali del mosaico, foto fuori dal sorteggio, testi alternativi |
| `prepara-foto.py` | da `foto-sorgenti/` alle immagini di `foto/` e al blocco della galleria in `contenuto.html` (vedi sotto) |
| `foto-sorgenti/` | originali, una cartella per residenza; **fuori da git** (`.gitignore`): pesanti e con la posizione GPS |
| `anteprima/costruisci.py` | anteprima locale senza MODX (Bootstrap 5.1.3 al posto del CSS del sito) |
| `anteprima/anteprime-video.py` | rigenera le tre anteprime dei video dal PDF Illustrator del totem (decorazioni scontornate; posizione e tipo delle palline in `VAR`) |
| `installa.php` | installazione con prova, pubblicazione separata, aggiornamento e ripristino |

Title e description seguono le regole del progetto (AA-20): `longtitle` «Anziani e bambini creano il Natale con
MUBA» (43 caratteri; il title è longtitle + « | Anni Azzurri», 58), `description` di 153 caratteri (massimo 155).
Il `pagetitle` lungo resta come titolo visibile della news. `--aggiorna` riallinea anche longtitle e description.

La news nasce con il campo «Editor visuale» spento (`richtext` = 0), così l'editor del manager non riscrive i pulsanti
della galleria e dei video.

## Da completare prima della pubblicazione

- **Testata** (TV `newsImage`): `testata.jpg`, dell'agenzia (29/10), **980 × 551 px** come le altre news; originale
  in `foto-sorgenti/Testata/`, fuori da git. `--aggiorna` riallinea anche la TV. La testata è anche l'immagine
  dell'elenco delle news e della condivisione social.
- **Foto della galleria**: oggi 100 in 6 gruppi: Navigli 27 (7 più 8 da WhatsApp del 29/10, 1200 × 1600, più 12 del laboratorio al MUBA del 18/11, cartella `RSA Navigli 2`), San Luca 7, San Rocco 19 (7 più 3 ingrandimenti scattati
  lì, più 9 del 18/11, cartella `RSA San Rocco 2`; una con una banda nera in basso già nell'originale, tagliata con `ritagli`), San Faustino e PGR Milano 21 (evento unico con gli ospiti delle due strutture insieme, non distinguibili: un
  gruppo solo, con il link a entrambe le pagine; 3 scatti quasi doppi esclusi in `escluse`), Mirasole 8 (Noverasco di Opera, 5/11:
  foto da telefono senza data di scatto, quindi in ordine di nome; 6 verticali, rotazione EXIF applicata), Sant'Ambrogio 18 (3/12 al MUBA: 15 della fotocamera e 3 da WhatsApp senza data, in ordine di nome, che coincide con l'orario; intervista TGR, totem e alberi decorati in `fuori_mosaico` perché senza ospiti; tutte orizzontali tranne il totem, quindi su smartphone non entrano nel mosaico). Ne arriveranno altre.
  Liberatorie presenti (per Sant'Ambrogio, con i bambini in primo piano, confermate da Danilo il 4/12). San Luca è a 1200 × 1600: se ci sono gli originali dal telefono, meglio quelli. Testi
  alternativi in `foto.json`; nel primo gruppo di foto al tavolo ci sono solo operatrici della residenza; nelle foto
  di San Faustino e PGR alcune persone indossano la maglietta del MUBA: i testi dicono «operatore/operatrice».

## Galleria: come si aggiornano le foto

1. Originali in `foto-sorgenti/<cartella>/`, così come arrivano (rotazione, misure e metadati li sistema lo script).
2. Una residenza nuova: si aggiunge in `foto.json` → `gruppi` (etichetta del pulsante del visore, `etichetta_mosaico` per la targhetta blu sulle foto del mosaico — «Residenza …», «Residenze …» se il gruppo riunisce più strutture, deciso il 30/10 —, nome, luogo, slug, cartelle,
   `collegamenti`: uno per struttura, con nome e indirizzo). L'ordine dei gruppi è quello dell'elenco. La frase del
   mosaico (`mosaico.invito`, oggi «Oltre 50 ospiti, un solo laboratorio», dal testo del 29/10) si cambia a mano. Scatti doppi: nome del file in
   `escluse`. Con un gruppo in più va rimisurato sullo stage il punto (oggi 1200 px, con il titolo del visore nascosto fino a 1439) da cui i pulsanti sostituiscono il menu. Misura del 5/11 («Tutte» + 5 gruppi, carattere del sito): pulsanti 906 px, su una riga da 996 px senza titolo e da circa 1220 con il titolo (in anteprima, con il carattere di ripiego, solo 810 px: la misura vale solo sullo stage). Prima era 992 / 1199, con 5 pulsanti. Misura del 4/12 in produzione («Tutte» + 6 gruppi, con Sant'Ambrogio): pulsanti 1103 px, riga da circa 1185 px senza titolo e da circa 1410 con il titolo: soglie 1200 / 1439 in `news-muba.css`.
3. Testi alternativi in `foto.json` → `alt`, con il nome del file come chiave (lo script avvisa di quelli mancanti).
4. `python prepara-foto.py` (serve Pillow). Prepara solo le foto nuove o cambiate (`--forza` le rifà tutte), porta
   ogni file sotto 194.000 byte (97% del tetto di 200.000, a gradini di qualità come `tetto-peso.php`, dal 29/11), toglie
   quelle che non servono più e riscrive il blocco fra `<!-- galleria:inizio -->` e `<!-- galleria:fine -->` in
   `contenuto.html`. Quel blocco non si modifica a mano.
5. Commit, archivio e `installa.php --aggiorna` come sotto.

Regole del mosaico: la foto grande è fissa (`mosaico.grande`, orizzontale); le altre quattro caselle (due
orizzontali, due verticali; da smartphone e tablet solo le verticali) partono dalle `iniziali` e a ogni visita
pescano a caso tra le foto del formato giusto, preferendo residenze diverse. Le foto di `fuori_mosaico` (gli
ingrandimenti, troppo simili alla foto grande) restano solo nel visore. Dentro una residenza l'ordine è quello di
scatto, se tutte le foto hanno la data; altrimenti quello dei nomi dei file.

Per ogni foto lo script scrive in `foto/`: `-1600.jpg` e `-1600.webp` (visore), `-800.webp` (mosaico e smartphone),
`-q.webp` (miniatura quadrata). Niente snippet `immagine` per la galleria: con 61 foto genererebbe centinaia di
varianti in una sola richiesta, al primo rinnovo della cache.

- **REMIDA Milano**: senza link, finché non c'è una pagina ufficiale da collegare.

## Rilascio

Prima sullo stage, per la bozza. Dalla radice del repository, in PowerShell:

```powershell
git add extra/aa-news-muba
git commit -m "Extra aa-news-muba: news Anni Azzurri e MUBA con grafica del totem"
git archive -o $env:TEMP\muba.tar HEAD extra/aa-news-muba
scp $env:TEMP\muba.tar aa-stage:
Start-Sleep 20
ssh aa-stage "rm -rf ~/muba && mkdir ~/muba && tar xf ~/muba.tar -C ~/muba && cd ~/muba/extra/aa-news-muba && php installa.php /www"
Start-Sleep 20
ssh aa-stage "cd ~/muba/extra/aa-news-muba && php installa.php /www --scrivi --pubblica"
```

La prova mostra genitore, TV del template e, come confronto, le impostazioni e le TV della news più recente.

**Aggiornamenti** (foto vere, testata, correzioni di testo o grafica): si cambiano i file del pacchetto, si rifanno
commit e archivio e si lancia `php installa.php /www --aggiorna`, poi con `--scrivi`. Riallinea file, template,
snippet, contenuto e riassunto della news, con backup e comando di ripristino. Le modifiche fatte dal manager al
contenuto si perdono: restano nel backup.

**Produzione**: gli stessi comandi sul cloud di produzione (`aa-prod`), ad approvazione. Per farla vedere prima del
lancio: `php installa.php /www --scrivi --pubblica --nascosta`. La news è pubblicata e l'indirizzo del QR code
funziona, ma è fuori da menu ed elenchi delle news («Nascondi dai menu»), fuori dalla sitemap e in `noindex`
(«Ricercabile» spenta). Al lancio: `php installa.php /www --mostra --scrivi` (riaccende le due caselle e porta la data
di pubblicazione ad adesso, così la news va in cima all'elenco); `--nascosta --scrivi` la rinasconde.
Dal manager si ottiene lo stesso con tre campi: «Ricercabile» acceso (via il noindex, dentro la sitemap), «Nascondi dai
menu» spento (gli elenchi delle news, getResources, escludono le risorse nascoste) e data di pubblicazione aggiornata
(gli elenchi sono ordinati per data). Solo «Ricercabile» non basta: la news resterebbe fuori da home e `/news/`.

Ripristino: il comando è stampato alla fine di ogni scrittura
(`php installa.php /www --ripristina ~/backup-kos-seo-geo/<data>-news-muba/ripristino.json --scrivi`).

## Verifiche dopo l'installazione

- Fondo azzurro su tutta la pagina, sagome a destra del primo blocco di testo e dei videotutorial (da 992 px in su),
  onde fra le sezioni; su smartphone restano cerchi e onde.
- Mosaico: griglia della home da 1200 px, sotto foto grande + due verticali + frase; ricaricando cambiano le
  caselle piccole (mai due volte la stessa foto, mai la grande).
- Visore: clic su una casella (si apre su quella foto) o su «Guarda tutte» (dalla prima); frecce, tasti
  sinistra/destra, scorrimento con il dito, miniature; pulsanti per residenza da 1200 px (titolo del visore nascosto fino a 1439), menu sotto; contatore e
  link alla residenza; Esc chiude e il focus torna dove si era.
- Video: niente richieste a YouTube prima del clic (pannello Rete del browser); al clic si apre la finestra e parte
  il video; chiudendo (X, Esc, clic fuori) l'audio si ferma e il focus torna sul pulsante; aprendo un altro video
  parte solo quello.
- Elenco delle news e condivisione: la news compare con la testata.

## Rilasci

| Data | Ambiente | Esito | Ripristino |
|---|---|---|---|
| 27/10/2026 | stage (c0025) | installata **non pubblicata** (news 592, template 66 con le 11 TV di `interna-articolo`), foto e testata segnaposto | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261027-095552-news-muba/ripristino.json --scrivi` |
| 27/10/2026 | stage (c0025) | `--aggiorna`: mosaico e visore con 24 foto in 3 residenze (news pubblicata sullo stage) | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261027-123458-news-muba-agg/ripristino.json --scrivi` |
| 27/10/2026 | stage (c0025) | `--aggiorna`: testata di prova (Foto generica 3, TV `newsImage`), testi delle foto corretti (operatrici); verificata con Chrome da 360 a 1920 px | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261027-124644-news-muba-agg/ripristino.json --scrivi` |
| 27/10/2026 | stage (c0025) | `--aggiorna`: longtitle (43 caratteri) e description (153) nei limiti AA-20 | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261027-142704-news-muba-agg/ripristino.json --scrivi` |
| 28/10/2026 | stage (c0025) | `--aggiorna`: 21 foto di San Faustino e PGR Milano (45 in tutto), didascalia con due link, frase «Cinque residenze»; verificato con Chrome da 390 a 1920 px | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261028-111309-news-muba-agg/ripristino.json --scrivi` |
| 28/10/2026 | produzione (c0072) | installata e pubblicata **nascosta** (news 589, template 66 con 11 TV, 191 file): fuori da menu, elenchi e sitemap, `noindex, follow`; verificato sul sito pubblico (indirizzo del QR anche con i parametri utm, 180 file delle foto, assente da home, `/news/` e sitemap). Al lancio: `--mostra --scrivi` | `php installa.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261028-112111-news-muba/ripristino.json --scrivi` |
| 28/10/2026 | produzione (c0072) | `--aggiorna`: TV `newsArticle` = «News», pulsante «Guarda tutte le 45 foto»; news sempre nascosta (verificato: `noindex`, assente da home e `/news/`) | `php installa.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261028-113949-news-muba-agg/ripristino.json --scrivi` |
| 29/10/2026 | produzione (c0072) | `--aggiorna`: testi del Word 29/10, introtext e description (145), frase del mosaico, testata dell'agenzia, anteprime dei video con cornice blu; news sempre nascosta (verificato: `noindex`, assente da home e `/news/`; da 390 a 1920 px) | `php installa.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261029-073135-news-muba-agg/ripristino.json --scrivi` |
| 29/10/2026 | produzione (c0072) | `--aggiorna`: 8 foto in più di RSA Navigli (53 in tutto); news sempre nascosta (verificato: 32 file, visore, `noindex`, assente da home e `/news/`) | `php installa.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261029-121231-news-muba-agg/ripristino.json --scrivi` |
| 29/10/2026 | produzione (c0072) | `--aggiorna`: invito «Prova anche tu a casa!» e pulsanti «Guarda il videotutorial»; news sempre nascosta (verificato: finestra del video, `noindex`, assente da home e `/news/`; 390 e 1280 px) | `php installa.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261029-125328-news-muba-agg/ripristino.json --scrivi` |
| 29/10/2026 | produzione (c0072) | `--aggiorna`: link «Aprilo su YouTube ↗»; news sempre nascosta (verificato: link e pulsanti, `noindex`, assente da home e `/news/`) | `php installa.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261029-135246-news-muba-agg/ripristino.json --scrivi` |
| 30/10/2026 | produzione (c0072) | `--aggiorna`: targhette del mosaico «Residenza …» / «Residenze …»; news sempre nascosta (verificato: targhette e filtri a 390 e 1440 px, `noindex`, assente da home e `/news/`) | `php installa.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261030-030647-news-muba-agg/ripristino.json --scrivi` |
| 29/10/2026 | stage (c0025) | `--aggiorna`: anteprime dei video in stile totem con cornice blu, decorazioni appese tolte | (percorso non annotato) |
| 29/10/2026 | stage (c0025) | `--aggiorna`: testi del Word 29/10 (7 residenze, oltre 50 ospiti), introtext e description (145), frase del mosaico «Oltre 50 ospiti», testata dell'agenzia (`testata.jpg`); verificato con Chrome da 390 a 1280 px | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261029-072504-news-muba-agg/ripristino.json --scrivi` |
| 29/10/2026 | stage (c0025) | `--aggiorna`: 8 foto in più di RSA Navigli (53 in tutto, Navigli 15); verificato con Chrome (32 file, filtro e visore) | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261029-120920-news-muba-agg/ripristino.json --scrivi` |
| 29/10/2026 | stage (c0025) | `--aggiorna`: invito «Prova anche tu a casa!» sopra i videotutorial e pulsante «Guarda il videotutorial» sotto ciascuno (stessa finestra del play); verificato con Chrome da 390 a 1920 px | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261029-125021-news-muba-agg/ripristino.json --scrivi` |
| 29/10/2026 | stage (c0025) | `--aggiorna`: link «Aprilo su YouTube ↗» (con «si apre in una nuova scheda» per i lettori di schermo) al posto di «oppure su YouTube» | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261029-130652-news-muba-agg/ripristino.json --scrivi` |
| 30/10/2026 | stage (c0025) | `--aggiorna`: targhette del mosaico «Residenza …» / «Residenze San Faustino e PGR Milano» (`etichetta_mosaico`), filtri del visore invariati; verificato con Chrome da 390 a 1920 px (la più lunga va su 3 righe solo nelle caselle piccole, sempre dentro la foto) | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261030-030408-news-muba-agg/ripristino.json --scrivi` |
| 05/11/2026 | stage (c0025) | `--aggiorna`: gruppo Residenza Mirasole (8 foto, 61 in 5 gruppi, 32 file); a 992 e 1200 px i 6 pulsanti del visore andavano a capo (906 px con il carattere del sito) | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261105-093246-news-muba-agg/ripristino.json --scrivi` |
| 05/11/2026 | stage (c0025) | `--aggiorna`: pulsanti del visore da 1024 px, titolo nascosto fino a 1279 (solo `news-muba.css`); verificato con Chrome a 390, 768, 992, 1000, 1023, 1024, 1100, 1199, 1200, 1279, 1280 e 1920 px: una riga sola, filtro «Mirasole (8)» con link alla residenza, mosaico, nessuno scorrimento orizzontale | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261105-093452-news-muba-agg/ripristino.json --scrivi` |
| 05/11/2026 | produzione (c0072) | `--aggiorna`: gruppo Mirasole (61 foto) e soglia dei pulsanti a 1024 / 1279 px in un solo rilascio; contenuto in produzione identico al rilascio del 30/10 prima di sovrascriverlo. News già visibile (lanciata il 3/11: in home, `/news/` e senza `noindex`), stato invariato. Verificato con Chrome da 390 a 1920 px, anche con i parametri utm del QR: 8 file Mirasole 200, filtro, didascalia e link, mosaico, nessuno scorrimento orizzontale; home, `/news/` e 7 residenze di Milano con un solo JSON-LD dopo lo svuotamento della cache | `php installa.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261105-093758-news-muba-agg/ripristino.json --scrivi` |
| 29/11/2026 | stage (c0025) | `--aggiorna`: 21 foto nuove del 18/11 (Navigli 27, San Rocco 19, 82 in tutto), testi alternativi, ritaglio di XC4A9045, 51 varianti già pubblicate ricompresse sotto 194.000 byte | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261129-031443-news-muba-agg/ripristino.json --scrivi` |
| 29/11/2026 | produzione (c0072) | `--aggiorna` come sullo stage, in eccezione al calendario (registro del 29/11); verificato sul sito pubblico: 362 immagini della pagina tutte 200 e sotto 200.000 byte (la più pesante 193.995), 82 foto nel visore tutte con testo alternativo, 31 `<img>` tutti con `alt`, «Guarda tutte le 82 foto» | `php installa.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261129-031715-news-muba-agg/ripristino.json --scrivi` |
| 04/12/2026 | stage (c0025) | `--aggiorna`: gruppo Sant'Ambrogio (18 foto, 100 in 6 gruppi), pulsanti del visore da 1200 px e titolo da 1440; verificato con Chrome: 400 immagini 200 e sotto 200.000 byte (la più pesante 193.995), 100 testi alternativi, pulsanti su una riga a 1200, 1280, 1439 e 1440 px, menu fino a 1199 | `php installa.php /www --ripristina /paas/c0025/backup-kos-seo-geo/20261204-163724-news-muba-agg/ripristino.json --scrivi` |
| 04/12/2026 | produzione (c0072) | `--aggiorna` come sullo stage; verificato sul sito pubblico: 100 foto in 6 gruppi, 400 immagini tutte 200 e sotto 200.000 byte (la più pesante 193.995), 100 testi alternativi, CSS con le soglie 1200 / 1439, news indicizzabile (senza `noindex`) | `php installa.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261204-094254-news-muba-agg/ripristino.json --scrivi` (cartella con l'ora di PHP, America/Chicago) |
| 22/12/2026 | stage (c0025) | `--aggiorna`: video di racconto «Il Natale prende forma, insieme» prima della galleria; verificato con Chrome: anteprima caricata, YouTube assente prima del clic, finestra e riproduzione al clic, chiusura con Esc | |
| 22/12/2026 | produzione (c0072) | `--aggiorna` come sullo stage; verificato sul sito pubblico: blocco nell'ordine giusto, nessun iframe prima del clic, anteprima e CSS 200, indirizzo del QR code 200 | |

TV `newsArticle` («Tipo articolo», etichetta sopra il titolo nelle card delle news): «News» (deciso il 28/10),
in `$TV_NEWS` di `installa.php`; `--aggiorna` la riallinea. `soloStruttura` vuota va bene: il valore predefinito è 0, «Ovunque».

## Vincolo sul peso delle immagini (dal progetto, voce AA-17)

Ogni immagine pubblicata (tutte le varianti: `-1600.jpg`, `-1600.webp`, `-800.webp`, `-q.webp`, anteprime dei video)
deve pesare **meno di 200 kB decimali, cioè 200.000 byte** (la misura della scheda Rete di Chrome e dell'audit; non
204.800). Dopo ogni generazione o aggiornamento della galleria:

1. controllare i pesi in `foto/` (ad esempio `find files/assets/news-muba -type f -size +194000c`); dal 29/11
   `prepara-foto.py` li porta da sé sotto 194.000 byte (il 29/11 ha ricompresso così anche le 51 varianti già nel
   pacchetto sopra soglia: le foto pubblicate prima del 18/11 erano state preparate con il tetto vecchio di 1024 kB);
2. se un file supera la soglia, ricomprimerlo nello stesso file, stesse dimensioni, con
   `php scripts/immagini/tetto-peso.php` (obiettivo 97% di 200.000 byte), oppure abbassare la qualità nello script
   della galleria per quella foto;
3. ricontrollare sul cloud dopo il rilascio, perché la verifica dell'agenzia misura i file pubblicati.

Le foto nuove hanno anche il testo alternativo come le altre: descrittivo nel visore, vuoto per le miniature che
duplicano una foto grande già descritta.

## Immagini ricompresse dal progetto (17/11/2026)

Le foto della galleria sopra 200 KB (`assets/news-muba/foto/san-luca-05-1600.*`, `san-rocco-06-1600.jpg`, `san-rocco-10-1600.jpg`) sono state ricompresse negli stessi file da `scripts/immagini/tetto-peso.php` (voce AA-17 del progetto): stesse dimensioni, nessun elemento di questo lavoro toccato. Backup in `~/backup-kos-seo-geo/tetto-<data>/` sul cloud.
