# Extra kos-ospedale-maria-luigia — scheda dell'Ospedale Maria Luigia su kosgroup.com

Lavoro extra (fuori dal progetto SEO/GEO): scheda nuova «Ospedale Maria Luigia» sotto Centri,
`/it/centri/ospedale-maria-luigia`, clinica psichiatrica a Monticelli Terme (Parma), con il modello delle schede
psichiatriche (Villa Margherita Vicenza Psichiatria) e i testi del Word di KOS (`OML_pagina_sito_KOS.docx`, 21/12).

## Decisioni (Danilo, 21/12)

| Tema | Decisione |
|---|---|
| Testata | immagine unica (foto 1, edificio con la fontana), non galleria |
| Piè di pagina | foto 3 (edificio nuovo): la 2 è a bassa risoluzione e la 3 regge il ritaglio largo della fascia |
| Email | **dal 24/12 (richiesta di KOS): nessuna email nel box dei contatti né nel dato strutturato (`str.email` vuota: non si dichiara un dato che la pagina non mostra); resta solo `ricoveri@ospedalemarialuigia.it` in «Come accedere»**. Prima, dal 22/12 (Danilo): contatti e dato strutturato `info@ospedalemarialuigia.it`, pulsante «Scrivi all'Ufficio Ricoveri» e invio della relazione a `ricoveri@ospedalemarialuigia.it` (nel Word era `ospedalemarialuigia@kosgroup.com`) |
| Sito dell'ospedale | 22/12: ultima riga del box dei contatti (icona `assets/img/web.png`, disegnata come le altre: 48 × 48, stesso colore) e `str.sameAs` nel dato strutturato (stessa entità del `#localbusiness`) |
| Prenotazione | niente barra né pulsante «Prenota online» (non in TuoTempo) |
| Documenti | carta dei servizi (novembre 2020, quella in vigore), liste di attesa e soddisfazione 2025, scaricati da Danilo dal sito dell'ospedale; Trasparenza come link esterno |

| Visibilità | in approvazione di KOS (21/12): `riservata` in `config.json` → nascosta da menu, elenchi e sitemap, non ricercabile, `noindex, nofollow`, fuori da llms.txt e dalla news; raggiungibile solo dall'indirizzo. Per pubblicarla: `riservata` = false e `--scrivi` |
| Pulsanti | niente moduli HubSpot per l'ospedale: «Chiama l'Ufficio Ricoveri» e «Scrivi all'Ufficio Ricoveri» al posto di «Parla con noi» e «Info Ricovero» |

## Modello e scelte

- Modello: **Villa dei Pini Firenze** (clinica psichiatrica pura, con le TV `str.*`), non Villa Margherita Vicenza
  (psichiatria e riabilitazione insieme, senza `str.*`). Dall'ispezione dello stage del 21/12: il contenuto ha testata,
  La struttura, Aree di intervento (chunk con `mapAreePsichiatria`), Documenti (chunk `documenti`, docList sulla cartella
  `assets/doc/strutture/<alias>`), Come accedere; contatti, approfondimenti, modale (équipe e prestazioni con
  `mapInterventiPsichiatria`) e Come raggiungerci sono TV.
- `elementi/struttura.html`, `accedere.html` e `trasparenza.html` sono le parti da cui è stato composto
  `elementi/contenuto.html` (il 21/12, dal contenuto del modello): una modifica va fatta anche in `contenuto.html`.
- Contenuto in `elementi/contenuto.html` (dal modello, con testata a immagine unica, La struttura, Trasparenza dopo i
  documenti, Come accedere e pulsanti nuovi); TV in `config.json` ed `elementi/`. Nessuna TV del modello copiata.
- Dato strutturato: `str.tipo` = `Hospital` (ricovero ordinario, SPOI, 164 posti letto), `str.specialita` = `Psychiatric`;
  nessun `str.marchio` (non è Neomesia), nessun `str.codice` (non è in Yext).
- Immagini preparate qui da Danilo (foto 1 e 3) alle dimensioni delle altre schede: testata 900×400 e 400×400 (come
  Porto Potenza), card 400×400 (come Villa dei Pini Firenze), piè di pagina 1900×640 (come `bg-villa-dei-pini-firenze`).
- Aree di intervento e prestazioni: tutte le pagine del Word esistono su kosgroup.com (anche Mindfulness e
  Riabilitazione psichiatrica, senza link nel Word).

## Passi

1. `ispeziona.php` (sola lettura) sullo stage: fatto il 21/12.
2. `installa.php /www` (prova), poi `--scrivi`; sullo stage le coordinate possono mancare, in produzione no.
3. PDF con `scripts/pdf/sostituisci-pdf.php` e `pdf-metadati.php` (`kosgroup/dati/pdf/ospedale-maria-luigia-2026-12-21.json`).
4. Collaudo sullo stage, revisione indipendente, poi produzione.

## Revisione indipendente (Fable, 21/12) e correzioni

- La frase finale delle prestazioni era finita dentro la chiamata Wayfinder (`&includeDocs`): spostata dopo.
- Fedeltà al Word: description senza «164 posti letto accreditati» (gli accreditati sono 148); nessun orario nel dato
  strutturato (il Word ne dà solo uno, dell'Ufficio Ricoveri); la nota sull'ingresso da via Montepelato passa sotto
  «In automobile»; la nota su sonno e disturbo post traumatico torna sotto le Aree di intervento, come nel Word; tolto il
  numero del poliambulatorio aggiunto nell'approfondimento.
- `installa.php`: coordinate obbligatorie in produzione anche con `--forza`; in aggiornamento il backup salva tutti i
  campi che si riscrivono; si ferma se la cartella di backup non è scrivibile; cache anche delle 18 pagine dei servizi.
- Produzione: prima i PDF, poi la scheda (il chunk `documenti` ha una cache di 24 ore e non deve memorizzare l'elenco vuoto).
- Restano a KOS: le email (contatti e invio della relazione clinica a `ricoveri@ospedalemarialuigia.it`, come nel Word)
  al posto dei moduli HubSpot; `Hospital` motivato nel registro delle decisioni.

## Rilasci

| Data | Ambiente | Esito | Ripristino |
|---|---|---|---|
| 21/12 | stage (c0044) | scheda creata; PDF (carta dei servizi; liste di attesa e soddisfazione riscritte con qpdf per i metadati); verifica: title, H1, 11 aree, 7 prestazioni, 10 figure dell'équipe, 4 approfondimenti, 3 documenti, immagini 200, scheda nell'elenco delle cliniche psichiatriche, un solo `@graph` con `Hospital` `#localbusiness` | scheda: manifest nel backup di `installa.php`; PDF: `/paas/c0044/backup-kos-seo-geo/20261221-103610-pdf-sostituiti` e `…-103800-pdf-sostituiti` |
| 21/12 | produzione (c0095) | PDF (3, con metadati), poi scheda; poi riservata in attesa dell'ok di KOS (Danilo): pagina 200 con `noindex, nofollow`, fuori dall'elenco delle cliniche psichiatriche, dalla sitemap, da llms.txt e dalla news; contenuto completo (aree, prestazioni, équipe, 3 documenti), immagini e PDF 200, un solo `@graph` con `Hospital` e coordinate | manifest nel backup di `installa.php` (`~/backup-kos-seo-geo/…-ospedale-maria-luigia/`) |
| 22/12 | produzione (c0095) | email dell'ospedale (contatti e dato strutturato `info@`, pulsanti `ricoveri@`), link al sito nei contatti con l'icona `web.png`, `sameAs`; scheda ancora riservata (`noindex, nofollow`) | `--ripristina /paas/c0095/backup-kos-seo-geo/20261222-053102-ospedale-maria-luigia/ripristino.json --scrivi` |
| 23/12 | produzione | Danilo segnala che la pagina è tornata allo stato del 21/12 (email kosgroup.com, niente link al sito né `sameAs`): causa da verificare nel registro azioni del manager (un ripristino del 22/12 o un salvataggio da una versione vecchia). Pacchetto: tolto «Scrivi all'Ufficio Ricoveri» dalla barra laterale (resta la mail per la relazione in «Come accedere»), `riservata` = false (scheda pubblica: menu, elenco, sitemap, llms.txt, news); `installa.php` riscrive ora sempre visibilità e ricercabilità da config | `--ripristina /paas/c0095/backup-kos-seo-geo/20261223-115034-ospedale-maria-luigia/ripristino.json --scrivi` (torna alla scheda riservata con i dati del 21/12). Verificata sul sito pubblico: email, link e `sameAs` a posto, niente `noindex`, presente in elenco, Centri, sitemap, llms.txt e news |
| 24/12 | produzione (c0095) | tolta l'email `info@` dal box dei contatti e dal dato strutturato (richiesta di KOS) | `--ripristina /paas/c0095/backup-kos-seo-geo/20261224-020504-ospedale-maria-luigia/ripristino.json --scrivi` |
