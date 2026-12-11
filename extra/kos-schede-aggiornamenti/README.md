# Extra kos-schede-aggiornamenti

Correzioni puntuali di testo nelle schede delle strutture di kosgroup.com (`/it/centri/...`): box contatti (TV
`contatti_struttura`), contenuto, orari. Non è una voce d'audit e non compare nella documentazione del progetto.

Le correzioni stanno in un file di regole per richiesta (`regole-AAAAMMGG.json`) e si applicano con `aggiorna.php`
(stessa logica di `extra/punti-prelievo/aggiorna-orari.php`): ogni regola è un'espressione regolare che deve trovare il
testo attuale **una volta sola** nel contenuto o nelle TV della risorsa (escluse le `str.*` del dato strutturato); se
trova invece lo stato finale («fatto») dice «già fatto», altrimenti si ferma. Backup e ripristino a ogni `--scrivi`;
svuota la cache delle sole risorse toccate (niente scaldacache).

    php extra/kos-schede-aggiornamenti/aggiorna.php /www --dati=extra/kos-schede-aggiornamenti/regole-AAAAMMGG.json            prova
    php extra/kos-schede-aggiornamenti/aggiorna.php /www --dati=extra/kos-schede-aggiornamenti/regole-AAAAMMGG.json --scrivi
    php extra/kos-schede-aggiornamenti/aggiorna.php /www --ripristina <backup>/ripristino.json --scrivi

I PDF delle schede (`/assets/doc/strutture/<alias>/`, elencati dallo snippet `docList`) si sostituiscono o si tolgono
con gli strumenti del progetto, `scripts/pdf/sostituisci-pdf.php` e poi `scripts/pdf/pdf-metadati.php`, con un file
di abbinamento in `kosgroup/dati/pdf/`; gli originali arrivano da KOS e non vanno in git.

## Richieste

| Data | Regole / abbinamento | Modifiche |
|---|---|---|
| 04/12/2026 | `regole-20261204.json` | **Santo Stefano Casorate**: «Direttore di Struttura: Eti Maria Giulia Di Vincenzo» nel box contatti dopo il telefono, con il markup delle altre schede (e `</ul>` di chiusura, che mancava). **Villa Margherita Benevento**: «Direttore di Strutttura» → «Struttura». **Villa Margherita Vicenza – Psichiatria**: telefono 0444 1585888 → 0444 1585150 nel box contatti e nei quattro paragrafi di accesso (Accoglienza, Terapia Psichiatrica, Segreteria e Accoglienza DNA), orari dalle 8:00-12:00 alle **10:00-13:00** (come nelle nuove carte dei servizi e nel pieghevole). Danilo, 04/12. |
| 04/12/2026 | `kosgroup/dati/pdf/villa-margherita-vicenza-psichiatria-2026-12-04.json` | Villa Margherita Vicenza – Psichiatria: carte dei servizi CTRP e SRP (dicembre 2026) e pieghevole sostituiti allo stesso percorso, titolo, oggetto, autore e lingua scritti; tolto `Fiocchetto Lilla 2026.pdf`. File da `Downloads\VMV` di Danilo. |
| 09/12/2026 | `kosgroup/dati/pdf/villa-margherita-vicenza-psichiatria-2026-12-09.json` | Carta dei servizi SRP corretta da KOS (4.1: «Tel. 0444 1585150», prima senza lo 0; confronto del testo: nessun'altra differenza), stesso percorso e metadati. File dai Download di Danilo. |
| 10/12/2026 | `regole-20261210.json` | Clinica Dentale Villa dei Pini (risposte di KOS): **Villa dei Pini Civitanova** «uscita Civitanova Marche Sud» dell'A14 → «Civitanova Marche-Macerata»; **landing** `/it/landing/clinica-dentale-civitanova` (noindex): telefono 342 1819594 ovunque, via il sabato dagli orari, via l'ortopanoramica. La scheda della clinica si aggiorna con il suo `installa.php`. Nuove opzioni dello script: `tutte` (tutte le occorrenze) e ricerca anche in description, introtext e longtitle. |

## Rilasci

| Data | Ambiente | Esito | Ripristino |
|---|---|---|---|
| 04/12/2026 | stage (c0044) | PDF sostituiti (3) e tolto Fiocchetto Lilla (404), metadati scritti, 7 modifiche di testo; verificato con Chrome: box contatti delle tre schede, 0444 1585150 (8 volte, contatti doppi desktop/mobile), orari 10:00-13:00 (4), nessun 1585888 né «Strutttura», dimensioni dei PDF aggiornate in `docList` | PDF: `php scripts/pdf/sostituisci-pdf.php /www --ripristina=/paas/c0044/backup-kos-seo-geo/20261204-111921-pdf-sostituiti --scrivi`; metadati: `/paas/c0044/backup-pdf-metadati-20261204`; testi: `php extra/kos-schede-aggiornamenti/aggiorna.php /www --ripristina /paas/c0044/backup-kos-seo-geo/20261204-181933-kos-schede/ripristino.json --scrivi` |
| 04/12/2026 | produzione (c0095) | come sullo stage; verificato sul sito pubblico: box contatti delle tre schede (Casorate con il nuovo direttore, l'email resta commentata), 0444 1585150 (8), 10:00-13:00 (4), nessun 1585888 né «Strutttura», tre PDF nuovi con titolo (76, 80 e 8 pagine) e dimensioni aggiornate nella tabella, Fiocchetto Lilla 404 e fuori dalla tabella | testi: `php extra/kos-schede-aggiornamenti/aggiorna.php /www --ripristina /paas/c0095/backup-kos-seo-geo/20261204-182643-kos-schede/ripristino.json --scrivi`; PDF e metadati: cartelle `*-pdf-sostituiti` e `backup-pdf-metadati-20261204` del 04/12 in `/paas/c0095` (comandi stampati dagli script) |
| 09/12/2026 | stage (c0044) | carta SRP corretta: il file pubblicato inizia con i byte esatti del PDF di KOS (SHA-256 del prefisso) più i metadati, 1.465.442 byte come la prova locale; tabella aggiornata (1431 KB) | PDF: `php scripts/pdf/sostituisci-pdf.php /www --ripristina=/paas/c0044/backup-kos-seo-geo/20261209-031438-pdf-sostituiti --scrivi`; metadati: `/paas/c0044/backup-pdf-metadati-20261209` |
| 09/12/2026 | produzione (c0095) | carta SRP corretta, verificata sul sito pubblico: stesso file dello stage (1.465.442 byte, prefisso identico al PDF di KOS), titolo e oggetto, 80 pagine, «Tel. 0444 1585150» al 4.1, tabella 1431 KB | cartelle `*-pdf-sostituiti` e `backup-pdf-metadati-20261209` del 09/12 in `/paas/c0095` (comandi stampati dagli script) |

## 11/12/2026 — aggiornamento10

Richiesta di KOS: FIDIA orari (lunedì-venerdì 8:00-20:00, sabato 8:00-12:00, anche in `str.orari`); email di San Martino e Valdaso su @kosgroup.com (box contatti e `str.email`). Regole: `regole-20261211.json`. PDF dello stesso invio: `kosgroup/dati/pdf/aggiornamento10-2026-12-11.json` (6, nuovo il Customer Satisfaction 2025 di Matelica) e `anniazzurri/dati/pdf/aggiornamento10-2026-12-11.json` (Castagnola, Minerva, pieghevole Quarto d'Altino).

Rilasci dell'11/12 (stage e produzione, verificati sui siti pubblici: orari FIDIA e email nel testo e nel JSON-LD, 9 PDF con titolo, Matelica in tabella).
- Testi, ripristino: stage `/paas/c0044/backup-kos-seo-geo/20261211-111014-kos-schede/ripristino.json`; produzione `/paas/c0095/backup-kos-seo-geo/20261211-111610-kos-schede/ripristino.json` (`aggiorna.php /www --ripristina <file> --scrivi`).
- PDF anniazzurri.it, ripristino: stage `/paas/c0025/backup-kos-seo-geo/20261211-041122-pdf-sostituiti`, produzione `/paas/c0072/backup-kos-seo-geo/20261211-041711-pdf-sostituiti` (`sostituisci-pdf.php /www --ripristina=<cartella> --scrivi`); metadati in `backup-pdf-metadati-20261211`.
- PDF kosgroup.com, ripristino in produzione: `/paas/c0095/backup-kos-seo-geo/20261211-041610-pdf-sostituiti` (`sostituisci-pdf.php /www --ripristina=<cartella> --scrivi`: rimuove anche il file nuovo di Matelica). Stage: cartella `20261211-*-pdf-sostituiti` in `/paas/c0044/backup-kos-seo-geo`.
- San Martino: KOS conferma l'11/12 l'orario 8:00-20:00 del pieghevole → `regole-20261211-san-martino.json` (scheda e `str.orari`; annulla il 7:00-19:00 del 02/12). In produzione l'11/12 alle 14:49, verificato sulla pagina pubblica; ripristino: `/paas/c0095/backup-kos-seo-geo/20261211-144921-kos-schede/ripristino.json`.

## 11/12/2026 — Luigi Chiaramoni (Villa dei Pini)

Cognome corretto da «Chiaramonti» a «Chiaramoni» (richiesta di KOS): `regole-20261211-chiaramoni.json` cambia titolo, testi e alias della risorsa 600 (`/it/chi-siamo/qualita-delle-cure/medici/luigi-chiaramoni`) e svuota la cache delle sole pagine che lo citano più la mappa degli URI; il 301 dal vecchio indirizzo è in `kosgroup/files/web-rules/medico-chiaramoni-20261211.conf`. `aggiorna.php` ora gestisce anche `campi` (pagetitle, alias…) e `svuota_cache_con`. La foto resta `luigi-chiaramonti.jpg`. Lo snippet di importazione `ImportVDPDoctors` (baseline) ha ancora il nome vecchio: non va rilanciato.
Rilascio Chiaramoni dell'11/12: stage (verificato con il 301) e produzione alle 16:07 (pagina, équipe, elenco medici e sitemap verificati; ripristino `/paas/c0095/backup-kos-seo-geo/20261211-160709-kos-schede/ripristino.json`). 301 in produzione attivo dalle 16:12 (verificato). Il ripristino rimette titolo, testi e alias: in quel caso va tolta anche la regola web del 301.
