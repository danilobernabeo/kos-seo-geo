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
| 1 | 84 pagine | Link email rotti: `https://kosgroup.com/mailto:...` (404). Email dell'ufficio stampa nel piè di pagina di 73 pagine e 11 email nei contenuti (Villa Pineta e una sua news, Villa dei Pini Civitanova, CMR, Parco di Veio, Pesaro, San Severino, Mede, Venerabile Marcucci, società trasparente, news della cardio-TAC del Cardinal Ferrari) | Plugin `PercorsiAssoluti` del 26/11: il sito offusca le email con entità casuali; quando la prima lettera resta in chiaro (`href="m&#97;ilto:..."`) il plugin non riconosceva lo schema e aggiungeva la barra. Il collaudo del 26/11 non l'ha visto perché dipende dal caso | Plugin corretto (schema cercato sul valore decodificato), commit d1aabcb, pacchetto `kos-n4-percorsi-assoluti-20261130`; prova del criterio `scripts/checks/test-percorsi-assoluti.php`; difetto riprodotto con la versione del 26/11, 0 differenze con la nuova su tre pagine reali. Rilascio la mattina del 30/11 | progetto (fuori perimetro, N4), alta |
| 2 | `/it/news-e-media/news/2026/nuovi-punti-prelievi-kos-a-cinisello-balsamo-e-bollate` | Meta description vuota (c'è solo l'`og:description`) | News pubblicata il 27/11 (lavoro extra) senza il campo descrizione | Campo «Descrizione» della risorsa dal manager (testo proposto a Danilo) | contenuto, media |
| 3 | `/it/centri/clinica-dentale-villa-dei-pini` | Risponde 404: la scheda della Clinica Dentale Villa dei Pini non è pubblicata | Pubblicazione rinviata | Da decidere con Danilo prima dell'invio della nota | extra |
| 4 | `sitemap-pdf-noindex.xml` | Elenca `/core/vendor/james-heinrich/phpthumb/images/phpThumb.com.pdf` (403) | Il generatore della sitemap dei PDF esclusi prende anche i PDF sotto `/core/` | Escludere `/core/` dal generatore dopo l'11/12 | progetto, bassa |
| 5 | Elenchi paginati | Description uguale tra le pagine 2-N dello stesso elenco | Paginazione: description dell'elenco ripetuta | Con il title «– Pagina N» già in piano dopo l'11/12 | progetto, bassa |
| 6 | `/it/parla-con-noi` | Un link a una risorsa con indirizzo che inizia con `//` | Landing orfana voluta | Dopo l'11/12 | contenuto, bassa |

## Confermato

- Schede toccate dal 26/11: San Martino e Centro Medico Riabilitativo con `MedicalClinic` `#localbusiness`, telefoni
  `+390238306561` e `+39029737941`, briciole uguali; un solo JSON-LD.
- Noti dal 24/11 e dal 26/11: le 3 pagine orfane volute (`/it/villa-dei-pini`, `/it/parla-con-noi`, `/villamargherita`);
  44 link verso redirect (`https://kosgroup.com/` → `/it` dai `href="#"` voluti, `http://www`, vecchia `/privacy/` e
  `/ritiro-referti` dentro i PDF); avvisi facoltativi di dato strutturato (`priceRange`, `geo`, orari, `department` di
  tipo non `LocalBusiness`, `creator` dei video).
- Clinica Dentale Porto Potenza Picena: `Dentist` con telefono `+3907331930310`, coerente con la pagina.

## Revisione indipendente

Fable, 30/11 mattina (`docs/revisioni/screaming-frog-20261130-kos-revisione.md`): in corso.
