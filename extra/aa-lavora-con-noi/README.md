# «Lavora con noi» e pagine OSS regionali di anniazzurri.it (fuori dal progetto SEO/GEO)

Lavoro extra: sezione «Lavora con noi» orientata al recruiting OSS (SEO/GEO). Pagine: `/lavora-con-noi`, le sei pagine
regionali esistenti (`/oss-piemonte`, `/oss-lombardia`, `/oss-toscana`, `/oss-veneto`, `/oss-emilia-romagna`,
`/oss-liguria`) e due nuove (`/oss-marche`, `/oss-lazio`), con le posizioni aperte da Arca24.

Stato: produzione il 30/11 **in eccezione** al calendario (decisione di Danilo, vedi registro); stage collaudato 282 OK, 0 KO. Import dal cron del cloud ogni 4 ore, 30 minuti dopo quello di kosgroup.com (30/11).

## Materiali (`materiali/`)

Esempi grafici dell'agenzia, indicativi (si mantengono funzionalità, collegamenti alle candidature e moduli del sito):

| Cartella | Cosa |
|---|---|
| `Anni_Azzurri_Lavora_con_Noi_Esempio_Grafico/` | `index.html` di `/lavora-con-noi`, `immagini-regioni/` (8 WebP, una per regione) |
| `OSS_Lombardia_Pagina_Esempio_Grafico/` | `index.html` della pagina regionale tipo, immagini delle sezioni (JPG e WebP), `kos-seo-geo.css`, `LEGGIMI.txt` |

Non copiati: `app.css`, `bootstrap-icons.css`, `www-player.css` (copie dei CSS del sito e di YouTube), loghi e icone già
presenti sul sito.

Testi: `testi ricerca personale.docx` (originale) e `testi-ricerca-personale.md` (conversione con pandoc, per i diff).
Brief dell'agenzia (29/11): `materiali/brief-agenzia.md`.

### Riscontro su brief e testi (29/11)

- Meta: tutti entro i limiti. `/lavora-con-noi` title 58, description 141; pagine regionali title 46-54
  (Emilia-Romagna 54), description 137-145 («nelle Marche», «nel Lazio»).
- Residenze nominate nel docx: le 57 schede residenza della sitemap, nessuna in più o in meno, più il Centro Diurno
  Maremma (Toscana). Il brief per la Lombardia elenca 4 province, il docx 5 (c'è anche Como): vale il database.
- Il docx contiene: per `/lavora-con-noi` figure professionali e testo OSS per regione; per ogni regione intro, province
  con residenze, 3 FAQ. Non contiene: «Cosa offriamo», «Requisiti», «Come candidarsi», testimonianze, numeri, processo
  di selezione (si riprendono dalle pagine attuali), testo per l'H3 «Scopri le opportunità di lavoro nel Gruppo KOS».
- Le province nel docx sono prosa con i nomi delle residenze scritti a mano: elenco e link vengono dal database, la prosa
  dell'agenzia resta come testo della provincia, con un controllo che segnala nomi non più presenti o residenze nuove.
- Le FAQ citano la mappa: serve su tutte le pagine (oggi `/oss-toscana` non ce l'ha).

## Risposte di Danilo (29/11)

1. Cron: c'è quello del cloud (kosgroup.com: `30 */4 * * * php /www/core/cron/update_jobs_arca24.php`, Danilo 30/11); l'import di anniazzurri.it gira ogni 4 ore, 30 minuti dopo, nel crontab del cloud di anniazzurri.it (vedi «Offerte (import)»). La prima versione con chiamata HTTP da GitHub Actions è stata tolta.
2. Token: lo stesso usato per le offerte KOS Care (feed di kosgroup.com), in un'impostazione di sistema di anniazzurri.it.
3. Filtro: `title` contiene «Operatore Socio Sanitario» oppure «OSS», `custom_sector` = «Rsa» e `region` della pagina.
4. Testimonianze: liberatorie presenti per tutte.
5. Numeri: forniti da Anni Azzurri.
6. Retribuzione: dove il feed la riporta si mostra; dove manca, segnaposto (Danilo chiede a HR). Nessun segnaposto in produzione.
7. Modulo: destinatario invariato (mail del personale).
8. Marche e Lazio: confermate, una pagina per regione.

`esplora-offerte.php` (sola lettura, su kos-prod) descrive la tabella `kos_jobs`: valori di `custom_sector`, `region` ed `employer`, titoli
presi ed esclusi dal filtro OSS, presenza di `net_salary`.

### Offerte Arca24 al 29/11 (`materiali/esplora-offerte-20261129.txt`)

- 76 offerte; con il filtro completo (OSS e `custom_sector` = Rsa) 23: Piemonte 11, Liguria 5, Veneto 3,
  Emilia-Romagna 2, Toscana 2. **Lombardia, Marche, Lazio: 0** (la Lombardia non ha offerte di nessun settore).
- Valori di `region` uguali ai nomi delle pagine (`Emilia-Romagna` con il trattino). `employer` è il nome del selezionatore,
  non la società: non serve al filtro.
- `net_salary` = «EUR 1200 -» su tutte le 76 offerte, anche per «Coordinatore OSS»: sembra un valore predefinito, non una
  retribuzione dell'offerta. Da confermare con HR prima di mostrarlo.
- `city` non basta per collegare l'offerta alla residenza: capoluogo al posto del comune (Reggio Emilia per Bagnolo in
  Piano, Rovigo per Villadose), due residenze nella stessa città (Genova, Grosseto), comune senza residenza (San Benigno
  Canavese), grafie da normalizzare («Quarto D`Altino», «Favale Di Malvaro»). Si mostra la città, senza link alla residenza.
- Titoli presi dal filtro: «Operatore Socio Sanitario (OSS)», «Operatore socio sanitario», «.../ADB», «.../ASA/OSA_ con
  alloggio», «Coordinatore OSS». Nessun titolo escluso da controllare. `custom_profile` coincide con il ruolo.

## Cosa tocca

Nessun elemento del progetto viene modificato (template `oss-landing`, `head-oss-landing`, `footer-script`, `aaSchema`,
`numeri-landing`, `campagna-oss-*` restano come sono; i `campagna-oss-*` e `mappa_landing_oss_*` non sono più richiamati
dalle pagine rifatte).

| Elemento | Tipo | Note |
|---|---|---|
| `aaLavoraConNoi` | snippet (nuovo, in cache) | offerte, residenze per provincia, province senza testo, mappa |
| `schema-<id>` delle pagine OSS | chunk (nuovi, generati) | FAQPage e ItemList delle residenze, uniti da `aaSchema` nell'unico `@graph` |
| `/oss-<regione>` (6 esistenti, `/oss-marche` e `/oss-lazio` nuove) | risorse | contenuto da `elementi/pagina-regione.html` + `regioni.json`; pagetitle, longtitle, description, TV `regione`, `data-yext-id`; editor visuale spento |
| `<prefisso>aa_oss_offerte` | tabella (nuova) | offerte OSS filtrate, riempita dall'import |
| `aa.lcn_arca24_token` | impostazione (nuova, area aa-lavora-con-noi) | token del feed (da incollare nel pannello) |
| `core/components/aalavoraconnoi/OssOfferte.php` | file | libreria dell'import |
| `core/cron/aa-oss-offerte.php` | file | import ogni 4 ore, lanciato dal cron del cloud: `0 1-23/4 * * * php /www/core/cron/aa-oss-offerte.php` |
| `/lavora-con-noi` (risorsa 124) | risorsa | `--lavora-con-noi`: titoli del brief (H1, H2, H3), meta title e description, immagine OSSigeno con dimensioni, intestazione dell'informativa non più titolo; dopo il video KOSplayers sezione tra i segni `aa-lavora-con-noi:inizio/fine` (figure professionali dal docx, Gruppo KOS, elenco delle 8 regioni con link alla pagina OSS, numero di offerte aperte e province dal database, senza immagini); percorsi rapidi sotto l'apertura (posizioni aperte, OSS per regione, stage); video KOSplayers al clic al posto del chunk `playlist-kosplayers` (con Cookiebot l'iframe lasciava un riquadro vuoto). Immagini, impaginazione e resto del contenuto invariati |
| `elementi/video-facciata.html` | modello | video al clic (pagine OSS e `/lavora-con-noi`) in una finestra sopra la pagina (`<dialog>`, dal 30/11): con il consenso marketing di Cookiebot parte da `youtube-nocookie`, senza consenso la finestra lo chiede (banner di Cookiebot) e offre il link a YouTube; Esc, pulsante o clic fuori chiudono e fermano il video; senza JavaScript resta il link |
| `/assets/img/lavora-con-noi/video-kosplayers.jpg`, `video-testimonianze-oss.jpg` | file | anteprime dei video, fotogrammi di YouTube salvati sul sito (978×550 senza sottotitoli, 1280×720; 67 KB); persone con liberatoria (Danilo, 29/11) |
| `/assets/components/aalavoraconnoi/aa-lavora-con-noi.css` | file | stili delle pagine (mappa e video ripresi dai chunk attuali), caricato dal contenuto: nessun cambio all'head |

Il blocco del modulo di candidatura (`#contatti`, FormIt, destinatari, pagina di ringraziamento 267) si riprende
identico dalla pagina; per `/oss-marche` e `/oss-lazio` da `/oss-piemonte`.

## Installazione

Sempre prima la prova, poi `--scrivi`; prima lo stage, poi la produzione (dopo l'11/12).

    php extra/aa-lavora-con-noi/installa.php /www --regioni=piemonte [--scrivi]
    php extra/aa-lavora-con-noi/installa.php /www --regioni=tutte [--scrivi]
    php extra/aa-lavora-con-noi/installa.php /www --ripristina <backup>/ripristino.json [--scrivi]
    php extra/aa-lavora-con-noi/installa.php --test --regioni=piemonte      contenuto generato, senza MODX

Ripetibile: aggiorna snippet, file, contenuti e chunk; ogni esecuzione con `--scrivi` ha il suo backup in
`~/backup-kos-seo-geo/<data>-aa-lavora-con-noi/`. Il ripristino lascia la tabella delle offerte (dati pubblici).
Dopo l'installazione, nel pannello: Impostazioni di sistema → area aa-lavora-con-noi → `aa.lcn_arca24_token` = token del
feed Arca24 (lo stesso dello snippet `arca24Import` di kosgroup.com: non va nel repository).

## Offerte (import)

    php extra/aa-lavora-con-noi/importa-offerte.php /www [--scrivi]

Filtro: titolo con «Operatore Socio Sanitario» o «OSS», `custom_sector` = Rsa, regione delle pagine. L'elenco si sostituisce
solo se il feed risponde con un elenco valido; se cambia, si svuota la cache delle sole pagine OSS (offerta chiusa = sparisce
al giro dopo, nessun link rotto). Senza offerte la pagina mostra un messaggio con il link al modulo.
Pianificazione: crontab del cloud di anniazzurri.it (diverso da quello di kosgroup.com), ogni 4 ore alle 1:00, 5:00, 9:00…,
cioè 30 minuti dopo `update_jobs_arca24.php` di kosgroup.com (`30 */4 * * *`), così i due siti mostrano lo stesso elenco.
I due cloud devono avere lo stesso fuso orario (controllo con `date` su entrambi):

    0 1-23/4 * * * php /www/core/cron/aa-oss-offerte.php >> /paas/c0072/aa-oss-offerte.log 2>&1

Un'offerta chiusa può restare visibile fino al giro successivo (al massimo 4 ore); il link porta comunque alla pagina dell'offerta
su Arca24. Esito di ogni giro nel registro di MODX (riga «[aa-lavora-con-noi] import offerte OSS»).

Controllo in sola lettura (crontab, file installati, tabella, feed di adesso confrontato con le pagine, cache, registri):

    php extra/aa-lavora-con-noi/verifica-cron.php /www

Il registro di MODX contiene solo gli errori (l'esito positivo è a livello INFO e non viene scritto): per avere traccia
di ogni giro, nel crontab l'uscita del comando va in un file, `>> /paas/c0072/aa-oss-offerte.log 2>&1` (una riga ogni 4 ore).

## Collaudo

    node extra/aa-lavora-con-noi/collaudo.mjs --base=https://stage.anniazzurri.it --regioni=piemonte

Più `scripts/collaudo/pesi-immagini-pagine.py` sulle pagine pubblicate (tetto 200.000 byte).

## Prima e dopo l'11/12

Fino all'11/12 tutto solo sullo stage. In produzione dopo l'11/12: le pagine usano il foglio di stile nuovo e i chunk
`schema-<id>` (letti da `aaSchema`). `/oss-liguria` per ultima, con i dati di Search Console salvati prima.

## Da confermare

- Retribuzione: frase di HR («La retribuzione lorda mensile prevista … è indicativamente compresa tra € … e € …, in base
  all'inquadramento previsto dal CCNL e all'esperienza maturata.») con le cifre degli annunci OSS aperti della regione,
  altrimenti di tutte le regioni (oggi € 1.200-1.600: campo `net_salary` del feed, sul portale Arca24 «Salario lordo
  mensile»); tabella vuota: la frase di luglio con 1.400-1.500 (Danilo, 30/11). Nella tabella `kos_jobs` di kosgroup.com
  lo stesso campo risulta troncato a «EUR 1200 -».
- Contratto: il feed ha `custom_contract` (somministrazione, tempo determinato, tempo indeterminato), mentre «Cosa offriamo»
  dice «Assunzione a tempo indeterminato» per tutti.
- Numeri: forniti da Anni Azzurri; «61 Residenze» contro le 57 schede pubblicate.
- Briciole: le pagine OSS sono figlie di `/landing/` (404), che compare nel `BreadcrumbList` («Anni Azzurri > landing >
  oss-piemonte»). Proposta: spostarle sotto `/lavora-con-noi` con l'URI bloccato, oppure escludere la cartella dalle briciole.

## Rilasci

| Data | Ambiente | Esito | Ripristino |
|---|---|---|---|
| 29/11 | stage | `/oss-piemonte` (prova), poi tutte le regioni e `/lavora-con-noi`; import 23 offerte; collaudo 271 OK, 0 KO, 8 AVV (logo del template senza dimensioni) | `--ripristina /paas/c0025/backup-kos-seo-geo/20261129-104415-aa-lavora-con-noi/ripristino.json` (ultima esecuzione; le precedenti in `20261129-102411-…` e `20261129-094725-…`) |
| 29/11 | stage | percorsi rapidi sotto l'apertura, offerte per regione in `/lavora-con-noi`, video al clic con anteprima (KOSplayers e testimonianze OSS); collaudo 282 OK, 0 KO, 8 AVV (logo del template) | `--ripristina /paas/c0025/backup-kos-seo-geo/20261129-162400-aa-lavora-con-noi/ripristino.json` |
| 30/11 | stage | correzione del video nelle pagine OSS (anteprima dentro `.video-wrapper`, niente riquadro bianco) | `--ripristina /paas/c0025/backup-kos-seo-geo/20261129-232156-aa-lavora-con-noi/ripristino.json` |
| 30/11 | stage | import dal cron del cloud (`core/cron/aa-oss-offerte.php`, prova a mano: invariato, 23 offerte); tolti `importa.php` e `aa.lcn_import_chiave`; icone dei numeri non deformate | `--ripristina /paas/c0025/backup-kos-seo-geo/20261130-034915-aa-lavora-con-noi/ripristino.json` |
| 30/11 | produzione | in eccezione al calendario: 8 pagine OSS (Marche e Lazio nuove) e `/lavora-con-noi`; token, primo import 23 offerte; collaudo dall'esterno senza KO (offerte non raggiungibili dal collaudo esterno: rete) | ultima esecuzione `--ripristina /paas/c0072/backup-kos-seo-geo/20261130-080155-aa-lavora-con-noi/ripristino.json` (torna alla prima installazione); per togliere tutto, il backup precedente della stessa mattina in `/paas/c0072/backup-kos-seo-geo/` |
| 30/11 | produzione | retribuzione con la frase di HR e le cifre degli annunci (€ 1.200-1.600), «Gestisci il consenso» che chiude la finestra del video; collaudo 290 OK, 0 KO, 8 AVV (logo del template) | `--ripristina /paas/c0072/backup-kos-seo-geo/20261130-095404-aa-lavora-con-noi/ripristino.json` |
| 30/11 | produzione | briciole visibili nelle pagine OSS (`[[$breadcrumb-stripe]]` nel contenuto), uguali al BreadcrumbList; collaudo 271 OK, 0 KO, 8 AVV (logo del template) | `--ripristina /paas/c0072/backup-kos-seo-geo/20261130-101401-aa-lavora-con-noi/ripristino.json` |
| 01/12 | produzione | verifica del cron (`verifica-cron.php`): crontab presente, file uguali al repository, feed di Arca24 = tabella (23 offerte OSS: Piemonte 11, Liguria 5, Veneto 3, Emilia-Romagna 2, Toscana 2), nessun errore; crontab con l'uscita in `/paas/c0072/aa-oss-offerte.log`, primo giro registrato alle 17:00 (`2026-12-01T10:00:05-06:00 invariato — 23 offerte`, ora di PHP) | nessuna modifica alle pagine |
| 02/12 | correzione | `OssOfferte::svuotaCache()` cancellava la cache in `mgr/resources/<id>` (contesto del cron) invece di `web/resources/<id>`: a un cambio dell'elenco la tabella si aggiornava ma le pagine restavano in cache con le offerte vecchie (mai successo: esiti sempre «invariato» dal 30/11). Ora usa il contesto della risorsa. Stesso errore trovato sullo stage in `aa-avviso-festivita` | `OssOfferte.php` copiato in produzione il 02/12 (`php -l` senza errori; versione di prima in `~/OssOfferte.php.prima-20261202`) |

## Richieste al progetto (29/11)

- Contenuti delle pagine OSS e di `/lavora-con-noi` nel pacchetto AA-1/AA-6: riscritti dal lavoro extra (sullo stage), con le stesse regole (`immagine`, `kos-sfondo`, percorsi assoluti). Le copie di `anniazzurri/dati/aa-6-contenuti/` (124, 266-270, 286, 405) non vanno riapplicate dopo il rilascio.
- `aaSchema`: oggi legge i nodi propri della pagina dal chunk `schema-<id>` (scritto dall'installazione). Proposta per dopo l'11/12: nodi passati da uno snippet in cache con un segnaposto, per non avere JSON-LD in un chunk.
- `/landing/` (risorsa 200, 404) nelle briciole delle landing `ip-*`, `assunzione-*`: escluderla con `aa.breadcrumb_exclude` o spostarle come le OSS.
- Template `oss-landing`: logo del footer senza width/height.
- Sitemap: `/oss-marche` e `/oss-lazio` nuove (ricercabili); `/lavora-con-noi` e le OSS restano ricercabili.
- GTM: eventuale evento sui clic delle offerte (link esterni a lavoraconnoi.kosgroup.com) e sul modulo.
- Cookiebot: il video YouTube delle testimonianze (già presente) e Google Maps (già presente) invariati.
- Fuso orario: PHP sul cloud di anniazzurri.it (stage) lavora a UTC−6 (03:49 alle 10:49 italiane del 30/11), mentre la shell di kosgroup.com è su CET: date di MODX, nomi dei backup e date dei moduli sfasati di 7 ore; orologio di sistema e crontab su CET su entrambi i cloud (verificato il 30/11: `date` su aa-prod, aa-stage, kos-prod), quindi `0 1-23/4` resta 30 minuti dopo kosgroup.com; da verificare il fuso di PHP/MODX (`date.timezone` di PHP o impostazione di sistema MODX `date_timezone`).
- Privacy: pagine `report-*` (template `recruiting`) pubblicate e ricercabili; modulo OSS con copia nascosta a un indirizzo Gmail personale; CV in `/assets/doc/cv/` (voce del 29/11 del registro).
