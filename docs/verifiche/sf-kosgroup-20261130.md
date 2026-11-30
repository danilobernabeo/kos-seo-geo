# Scansione Screaming Frog completa di kosgroup.com (30/11/2026)

Uso interno. Profilo `kos-completa` (sitemap XML lette, compresa `sitemap-pdf-noindex.xml`; immagini dei `srcset`; soglia
immagini 195 KB), lanciata la sera del 29/11 e finita il 30/11 alle 6. 8.895 URL (5.921 interni: 938 HTML, 4.237
immagini, 662 PDF). Analisi della scansione prima delle esportazioni (Esportazione multipla: schede, esportazioni di massa,
report). Scansione salvata in `screaming-frog\kosgroup\kos-20261130.dbseospider`, esportazioni in
`screaming-frog\kosgroup\2026.11.30.06.02.14\` (fuori da git). Confronto con la scansione del 26/11
(`2026.11.26.05.48.42`).

## Esito in breve

Una regressione nostra, corretta la mattina del 30/11 (anomalia 1). Per il resto nessuna regressione: 922 pagine HTML con
risposta 200, tutte indicizzabili, un solo blocco JSON-LD su tutte, 0 errori di dato strutturato, canonical uguale
all'indirizzo, title entro 65 e description entro 160 caratteri, nessun title duplicato, un solo H1 per pagina, nessuna
immagine sopra 195 KB, nessun `<img>` senza `alt`, nessun link relativo. Tempo di risposta delle pagine HTML: mediana
0,19 s (26/11: 0,15 s), 90° percentile 0,31 s.

Rispetto al 26/11: nuova la news dei nuovi punti prelievi; title e description nuovi per gli elenchi video e comunicati
stampa (con le pagine 2-5); `dateModified` aggiornato sui 53 elenchi toccati il 26/11; una sorgente WebP in meno su circa
400 pagine (la foto della news Meyer nel riquadro delle ultime news, senza WebP per la regola del 10%, decisione del 26/11);
noindex 369 → 428 (PDF della `sitemap-pdf-noindex.xml`, letta in questa scansione).

## Anomalie

| # | Pagine | Cosa | Causa | Correzione | Perimetro |
|---|---|---|---|---|---|
| 1 | Tutte le pagine con email (nella scansione: 83 link da 83 pagine) | Link email rotti a intermittenza: `https://kosgroup.com/mailto:...` (404), circa una risposta su dieci per ogni link email, perché `ObfuscateEmail` ricodifica a caso a ogni richiesta (Fable). Nella scansione: email dell'ufficio stampa nel piè di pagina di 72 pagine e 11 email nei contenuti (Villa Pineta e una sua news, Villa dei Pini Civitanova, CMR, Parco di Veio, Pesaro, San Severino, Mede, Venerabile Marcucci, società trasparente, news della cardio-TAC del Cardinal Ferrari) | Plugin `PercorsiAssoluti` del 26/11: il sito offusca le email con entità casuali; quando la prima lettera resta in chiaro (`href="m&#97;ilto:..."`) il plugin non riconosceva lo schema e aggiungeva la barra. Il collaudo del 26/11 non l'ha visto perché dipende dal caso | Plugin corretto (schema cercato sul valore decodificato), commit d1aabcb, pacchetto `kos-n4-percorsi-assoluti-20261130`; prova del criterio `scripts/checks/test-percorsi-assoluti.php`; difetto riprodotto con la versione del 26/11, 0 differenze con la nuova su tre pagine reali; Fable: 0 rotti su 3.000 prove in locale contro 267 con la versione del 26/11. In produzione il 30/11 alle 6:45; verifica: 40 letture ripetute di due pagine, 0 link rotti | progetto (fuori perimetro, N4), alta |
| 2 | `/it/news-e-media/news/2026/nuovi-punti-prelievi-kos-a-cinisello-balsamo-e-bollate` | Meta description vuota (c'è solo l'`og:description`); title senza «\| KOS»; ritiro referti di Bollate alle 19:00 invece che alle 18:00 (Fable) | News pubblicata il 27/11 (lavoro extra) con campi incompleti e orari del ritiro referti invertiti tra le due sedi | Campi della risorsa e testo dal manager (description proposta a Danilo) | contenuto, media |
| 3 | `/it/centri/clinica-dentale-villa-dei-pini` | Risponde 404: la scheda della Clinica Dentale Villa dei Pini non è pubblicata | Pubblicazione rinviata | Da decidere con Danilo prima dell'invio della nota | extra |
| 4 | `sitemap-pdf-noindex.xml` | Elenca `/core/vendor/james-heinrich/phpthumb/images/phpThumb.com.pdf` (403) | File generato il 5/11, prima che il generatore escludesse i file di sistema (correzione già applicata ad anniazzurri.it) | Tolta la riga dal file statico il 30/11 (Fable: non aspettare l'11/12) | progetto, bassa |
| 5 | Elenchi paginati | Description uguale tra le pagine 2-N dello stesso elenco | Paginazione: description dell'elenco ripetuta | Con il title «– Pagina N» già in piano dopo l'11/12 | progetto, bassa |
| 6 | `/it/parla-con-noi` | Un link a una risorsa con indirizzo che inizia con `//` | Landing orfana voluta | Dopo l'11/12 | contenuto, bassa |

## Confermato

- Schede toccate dal 26/11: San Martino e Centro Medico Riabilitativo con `MedicalClinic` `#localbusiness`, telefoni
  `+390238306561` e `+39029737941`, briciole uguali; un solo JSON-LD.
- Noti dal 24/11 e dal 26/11: le 3 pagine orfane volute (`/it/villa-dei-pini`, `/it/parla-con-noi`, `/villamargherita`);
  44 link verso redirect (`https://kosgroup.com/` → `/it` dai `href="#"` voluti, `http://www`, vecchia `/privacy/` e
  `/ritiro-referti` dentro i PDF); avvisi facoltativi di dato strutturato (`priceRange`, `geo`, orari, `department` di
  tipo non `LocalBusiness`, `creator` dei video).
- Clinica Dentale Porto Potenza Picena (struttura già esistente, diversa dalla Clinica Dentale Villa dei Pini): `Dentist`
  con telefono `+3907331930310`, coerente con la pagina.
- JSON-LD delle due schede con la sezione punto prelievi uguale alle copie del 26/11, salvo l'ordine delle `Offer` e
  `availableService` di San Martino (servizi cambiati su richiesta di KOS il 26/11) (Fable).

## Da chiedere o decidere

- San Martino: Dietologia tolta dalle aree di intervento ma ancora prenotabile nella barra e nel catalogo TuoTempo
  (`hasOfferCatalog`, 6 prestazioni): configurazione TuoTempo, già tra le domande per KOS.
- I due pieghevoli nuovi di San Martino e Cinisello sono `noindex` (regola dei PDF di kosgroup.com): su anniazzurri.it i
  pieghevoli sono indicizzabili; decidere dopo l'11/12 (regola web).
- `dateModified` fermo sulle due schede modificate il 26-27/11 (le modifiche sono passate da script senza aggiornare
  `editedon`): dopo l'11/12.
- `PercorsiAssoluti`: `srcset` con `data:` o con una virgola nel percorso verrebbero corrotti; oggi non ce ne sono sul
  sito (Fable). Da gestire con la prossima modifica del plugin.

## Revisione indipendente

Fable, 30/11 mattina (`docs/revisioni/screaming-frog-20261130-kos-revisione.md`): conferma la correzione dei `mailto:` e
che il difetto non ha toccato altro (`https:` resta sempre in chiaro; gli unici 4xx interni sono i `mailto:` e phpThumb);
un solo JSON-LD su 922 pagine, 0 errori, tipi e `@id` conformi, briciole, canonical, noindex, title, description, H1,
immagini, PDF, ricerche nel codice a zero. Correzioni accolte: righe 1, 2 e 4, sezione «Da chiedere o decidere».
Tempo di risposta: il minimo è salito di 40-50 ms (0,135 s contro 0,080 s) mentre la coda è molto migliorata; il plugin
pesa meno di 8 ms e non lo spiega (stessa tendenza di anniazzurri.it, piattaforma condivisa).
