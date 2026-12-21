# Extra kos-ospedale-maria-luigia — scheda dell'Ospedale Maria Luigia su kosgroup.com

Lavoro extra (fuori dal progetto SEO/GEO): scheda nuova «Ospedale Maria Luigia» sotto Centri,
`/it/centri/ospedale-maria-luigia`, clinica psichiatrica a Monticelli Terme (Parma), con il modello delle schede
psichiatriche (Villa Margherita Vicenza Psichiatria) e i testi del Word di KOS (`OML_pagina_sito_KOS.docx`, 21/12).

## Decisioni (Danilo, 21/12)

| Tema | Decisione |
|---|---|
| Testata | immagine unica (foto 1, edificio con la fontana), non galleria |
| Piè di pagina | foto 3 (edificio nuovo): la 2 è a bassa risoluzione e la 3 regge il ritaglio largo della fascia |
| Email | come nel Word: contatti `ospedalemarialuigia@kosgroup.com`, relazione per il ricovero a `ricoveri@ospedalemarialuigia.it` |
| Prenotazione | niente barra né pulsante «Prenota online» (non in TuoTempo) |
| Documenti | carta dei servizi (novembre 2020, quella in vigore), liste di attesa e soddisfazione 2025, scaricati da Danilo dal sito dell'ospedale; Trasparenza come link esterno |

| Pulsanti | niente moduli HubSpot per l'ospedale: «Chiama l'Ufficio Ricoveri» e «Scrivi all'Ufficio Ricoveri» al posto di «Parla con noi» e «Info Ricovero» |

## Modello e scelte

- Modello: **Villa dei Pini Firenze** (clinica psichiatrica pura, con le TV `str.*`), non Villa Margherita Vicenza
  (psichiatria e riabilitazione insieme, senza `str.*`). Dall'ispezione dello stage del 21/12: il contenuto ha testata,
  La struttura, Aree di intervento (chunk con `mapAreePsichiatria`), Documenti (chunk `documenti`, docList sulla cartella
  `assets/doc/strutture/<alias>`), Come accedere; contatti, approfondimenti, modale (équipe e prestazioni con
  `mapInterventiPsichiatria`) e Come raggiungerci sono TV.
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
