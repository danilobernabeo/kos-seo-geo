# Scansione Screaming Frog completa di anniazzurri.it (29/11/2026)

Uso interno. Configurazione `aa-completa` (soglia immagini 195 KB), 7.747 URL (7.236 interni: 465 HTML, 6.371 immagini,
314 PDF), analisi della scansione eseguita prima delle esportazioni (Esportazione multipla: tutte le schede, esportazioni
di massa e report). Scansione salvata in `screaming-frog\anniazzurri\aa-20261129.dbseospider`, esportazioni in
`screaming-frog\anniazzurri\2026.11.29.18.56.22\` (fuori da git). Confronto con la scansione del 25/11
(`2026.11.25.23.08.55`), fatta mentre era in produzione la regressione del dato strutturato (anomalia 1 del 25/11,
corretta la notte del 25/11): le differenze del dato strutturato tra le due sono il ripristino.

## Esito in breve

Nessuna regressione e nessuna anomalia su elementi sotto verifica dal 30/11. 465 pagine HTML (460 con risposta 200,
5 redirect http→https), 453 indicizzabili, nessun 4xx/5xx interno, canonical uguale all'indirizzo su tutte le
indicizzabili, un solo blocco JSON-LD su tutte le pagine (escluse le 5 dei virtual tour, `noindex`), 0 errori di dato
strutturato, title entro 65 e description entro 160 caratteri, nessun duplicato di title, description o H1, un solo H1
per pagina, nessuna immagine sopra 200.000 byte (una sola sopra 195 KB: `Villa-Pineta_06-1080.jpg`, 199.910 byte), nessun
`<img>` senza attributo `alt`, nessun link relativo, nessun riferimento a stage, Yext, `gclid` o `gad_source`. Tempo di
risposta delle pagine HTML: mediana 0,25 s, 90° percentile 0,29 s.

Rispetto al 25/11: tornati `#localbusiness`, `#department`, `ItemList` delle 14 province, telefoni delle sedi e
`dateModified` non anteriore a `datePublished` (ripristino dell'anomalia 1); nuova la news Bollino RosaArgento
2027-2028; title, description, H1, canonical, meta robots e codici invariati su tutte le pagine presenti in entrambe.

## Anomalie

| # | Pagine | Cosa | Causa | Correzione | Perimetro |
|---|---|---|---|---|---|
| 1 | Sitemap | Il riepilogo non riporta più i problemi della sitemap (25/11: 216 URL non indicizzabili in sitemap, 167 non in sitemap, 2 orfani). Non scansionate le due landing presenti solo in sitemap (`/servizi-personalizzati`, `/riabilitazione-specializzata-post-ictus`) né i PDF della sitemap dei PDF esclusi (`noindex` 225 → 129) | Configurazione: lettura delle sitemap XML non attiva in questa scansione | Verificate a mano le due landing (200, indicizzabili, canonical giusto, un JSON-LD, un H1) e, da Fable, le 455 URL della sitemap (nessuna non indicizzabile dentro, nessuna indicizzabile fuori). Nelle configurazioni `aa-completa` e `kos-completa`: Spider › Crawl › «Crawl Linked XML Sitemaps» e «Auto Discover XML Sitemaps via robots.txt» attivi, più `sitemap-pdf-noindex.xml` nell'elenco delle sitemap del profilo (robots.txt dichiara solo `sitemap.xml`) | configurazione |
| 2 | 43 schede residenza e `/news/` | Card «Leggi di più» verso la news Bollino RosaArgento 2027-2028 (testo del link non descrittivo: 20 → 49 pagine nel riepilogo). Manca la scheda di Sant'Ambrogio, che è tra le 44 premiate | Sezione news in fondo alle schede, dalla selezione multipla della news; Sant'Ambrogio non selezionata | Aggiungere Sant'Ambrogio nella TV della news dal manager (contenuto); `aria-label` con il titolo sul link dopo l'11/12 | contenuto, bassa |
| 3 | Link esterni | 4xx esterni 13 → 25: 403 e 401 di siti che bloccano i robot (salute.gov.it, ondaosservatorio.it, piemontetu.it, sceltasociale.it, karger.com, wiley), anche dai PDF PARM 2025 delle residenze; 404 già noti su inps.it e bollinirosargento.it | Siti esterni | Come il 25/11: aggiornare inps e bollini; i 403 solo dopo una prova dal browser | contenuto, bassa |
| 4 | `/iscrizione-convegno-parkinson-realta-prospettive` | `BreadcrumbList` nel JSON-LD senza briciole visibili | Pagina di iscrizione con template senza briciole | Nessuna prima dell'11/12: pagina `noindex`, lavoro extra `aa-convegno-parkinson` | extra, bassa |

## Confermato

- Alt: i 235 `alt=""` sono decorativi (decisione del 24/11): copie della galleria del convegno 2025, foto del mosaico
  MUBA dentro pulsanti con `aria-label` («…: apri la galleria»), anteprime dei video dentro pulsanti etichettati,
  bandiera della versione inglese dentro un link con `aria-label`.
- Briciole visibili uguali al `BreadcrumbList` su tutte le pagine (le sole differenze sono spazi doppi e virgolette nei
  titoli di 6 news, artefatto dell'estrazione).
- Dato strutturato: avvisi solo facoltativi e già noti (23/11 e 25/11): `priceRange`, `image` e `dateModified` sulle
  `ScholarlyArticle` citate, `department` di tipo non `LocalBusiness`, orari mancanti su Il Poggione, Sestri Ponente e
  alloggi di Bergamo, `identifier` dell'autrice.
- 314 PDF: 167 indicizzabili, tutti con titolo; 147 non indicizzabili, di cui 122 con `noindex` come da regola e 25 con il solo canonical HTTP verso un PDF comune (correzione di Fable). Due PDF `noindex` sono ancora fuori dalla sitemap dei PDF esclusi: rigenerarla dopo l'11/12.
- Ricerche nel codice: `utm_` solo negli embed di Spotify di 7 news (noto); 4 pagine con link esterni in `http://` (noto,
  anomalia 5 del 25/11); 150 link `http://anniazzurri.it/...` dentro i PDF delle carte dei servizi (noto, fuori perimetro).

## Revisione indipendente

Fable, 29/11 sera (`docs/revisioni/screaming-frog-20261129-aa-revisione.md`): nessuna regressione sugli elementi in
verifica; dato strutturato uguale al 23/11 su tutte le 458 pagine comuni, salvo le due correzioni volute di AA 8.
Correzioni accolte in questa nota: righe 1 e 2, conteggio dei PDF. In più:

- tempo di risposta HTML in crescita (mediana 0,10 s il 18/11, 0,17 s il 25/11, 0,25 s il 29/11, file statici invariati):
  stessa causa probabile di kosgroup.com (OPcache della piattaforma condivisa, nota dello sprint 4), non dimostrata per
  anniazzurri.it; da rimisurare prima dell'invio della nota;
- due estrazioni personalizzate non restituiscono mai nulla (`jsonld_brand`, `email_offuscate`) e `jsonld_tipi` non vede i
  tipi a elenco: `brand`, `medicalSpecialty` ed email verificati a mano su 5 pagine, corretti; espressioni da rivedere
  dopo l'11/12;
- domande prevedibili in verifica, senza modifiche: gli `alt=""` decorativi e i 4 `provider` di RSA Aperta contro le 18
  residenze con la relativa carta dei servizi;
- non verificato dallo spider: il peso delle 82 foto del visore MUBA (caricate da JavaScript), coperto dal controllo del
  29/11 del lavoro extra.
