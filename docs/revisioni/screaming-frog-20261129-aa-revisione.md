# Screaming Frog 29/11/2026 · anniazzurri.it · revisione indipendente della nota

Uso interno. Revisione del 29/11/2026, ore 19:30 (Claude Fable 5.2), della nota `docs/verifiche/sf-anniazzurri-20261129.md` (versione delle 19:04). Ogni numero è ricalcolato con script propri sui CSV della scansione del 29/11 (13:38-18:55) e confrontato con le scansioni del 25/11 (durante la regressione) e del 23/11 (ultima prima della regressione). Richieste ad anniazzurri.it: 16 in tutto, tra le 19:07 e le 19:20, una al secondo, solo per confermare (robots.txt, le due sitemap, 13 pagine). Nessuna richiesta allo stage, nessun commit, nessun altro file modificato. Il docx non è stato generato (vincolo: un solo file nuovo).

## Riepilogo

1. **Nessuna regressione sugli elementi in verifica dal 30/11.** Il dato strutturato del 29/11 è uguale a quello del 23/11 su tutte le 458 pagine comuni, a parte le due correzioni volute di AA 8 (`/residenze`, iscrizione al convegno). Il ripristino dell'anomalia 1 del 25/11 è completo.
2. **La scansione non ha letto le sitemap** (configurazione). Le ho lette io: sono in ordine. Restano non ricontrollati in questa scansione 96 PDF `noindex` (A1).
3. **Tempo di risposta delle pagine HTML in crescita**: mediana 0,10 s il 18/11, 0,17 s il 25/11, 0,25 s il 29/11, con i file statici invariati. La nota riporta il numero senza il confronto (A2).
4. **Tre affermazioni della nota da correggere**: «44 schede» con la card della news Bollino (sono 43: manca Sant'Ambrogio, premiata); «147 PDF `noindex`» (sono 122, più 25 con canonical HTTP); la correzione proposta per le sitemap non basta per la sitemap dei PDF, che non è in `robots.txt`.
5. **Due estrazioni della scansione non restituiscono mai nulla** (`jsonld_brand`, `email_offuscate`): `brand` e la scheda contatti (AA 21) non sono coperti dai CSV. Li ho controllati a mano su 5 pagine: corretti (A5).
6. I nodi senza orari (Sestri Ponente, Il Poggione, appartamenti di Bergamo) e senza coordinate (gli 8 reparti) **non sono difetti nuovi**: stessi avvisi, pagina per pagina, del 23/11, e gli orari «dove presenti» sono dichiarati nella nota dello sprint 3.

## Anomalie

Nessuna è bloccante per l'avvio della verifica. Ordine di gravità.

| # | Gravità | Pagine | Cosa | Evidenza | Causa probabile | Correzione | Elemento in verifica dal 30/11? |
| --- | --- | --- | --- | --- | --- | --- | --- |
| A1 | Media (copertura) | Sitemap, 96 PDF, 2 landing | La scansione non ha letto né `sitemap.xml` né `sitemap-pdf-noindex.xml`. Non scansionati: le 2 landing presenti solo in sitemap e 96 PDF `noindex` raggiungibili solo dalla sitemap dei PDF (410 → 314 PDF; `noindex` 225 → 129). Nessun controllo di orfani, pagine non indicizzabili in sitemap, pagine fuori sitemap | `panoramica_della_scansione.csv`: «URL nella sitemap 0» (25/11: 670). `sitemap_tutti.csv` senza le due righe `text/xml` del 25/11. I 96 PDF spariti avevano tutti 0 link in entrata il 25/11 | Opzione «Crawl Linked XML Sitemaps» spenta nel profilo. Il profilo è stato toccato: anche la soglia delle immagini è passata da 200 a 195 KB. Il resto è invariato (stesse ricerche, stesse estrazioni, `srcset` letto) | Fatto da me al posto della scansione, vedi «Sitemap lette a mano». Nel profilo: riaccendere l'opzione **e** tenere `https://anniazzurri.it/sitemap-pdf-noindex.xml` nell'elenco «Crawl These Sitemaps»: `robots.txt` dichiara solo `sitemap.xml`, quindi la sola scoperta automatica non trova la sitemap dei PDF. Controllare lo stesso su `kos-completa` prima della prossima scansione | No. Resta scoperto solo `X-Robots-Tag` su 96 PDF (AA 3, sprint 2, già verificata) |
| A2 | Media (prestazioni) | Tutte le pagine HTML | Tempo di risposta mediano 0,248 s (25/11: 0,172; 18/11: 0,10). Distribuzione stretta (10° percentile 0,178, 90° 0,285): non è cache fredda (il 23/11, a cache fredda, era 1,1 s). Differenza per pagina rispetto al 25/11: mediana +0,070 s | `interni_html.csv` delle due scansioni. File statici invariati: JPEG 0,143 s in entrambe, WebP 0,144 e 0,143, CSS 0,134 e 0,150 | Lavoro PHP in più a ogni pagina in cache. Coerente con l'OPcache condivisa piena (registro, 24/11), non dimostrato. Da escludere: effetto dei rilasci del 25/11 notte (`aaSchema` delle schede, `schema-525`) | Nessuna modifica al sito. Misurare prima dell'invio della nota: `scripts/checks/misura-php.php` e phpinfo (memoria OPcache libera, riavvii), più 10 pagine con curl dal PC. Se confermato, una riga nella nota dello sprint 4, come già previsto il 24/11 | Non tocca un elemento, ma PageSpeed lo vede: TTFB e LCP di laboratorio durante la verifica di AA 4, 12-13 e 22 |
| A3 | Bassa (contenuto) | `/residenza-anni-azzurri-santambrogio` | La news Bollino RosaArgento 2027-2028 elenca 44 residenze premiate con link; la card della news è su 43 schede. Manca Sant'Ambrogio, che è nell'elenco | Link «Leggi di più» verso la news: 44 origini, cioè `/news/` e 43 schede. Pagina scaricata alle 19:20: nessuna card di news | Residenza non collegata alla news nella TV delle strutture | Collegarla dal manager (solo contenuto) | No (contenuto della scheda, non il template) |
| A4 | Bassa (contenuto) | Schede premiate (viste: San Luca, Sant'Ambrogio) | Il bollino in pagina è ancora `3-bollini-2025-26.png`, edizione precedente, accanto alla news dell'edizione 2027-2028. `src` relativo (`assets/img/…`, noto dal 22/11) | Sorgente delle due schede | Immagine dell'edizione 2025-2026 nel contenuto | Chiedere a KOS le immagini della nuova edizione; dopo l'11/12 | No, ma la sostituzione va fatta con file sotto 200.000 byte e con alt (AA 9, AA 17) |
| A5 | Bassa (strumento) | Tutte | Due estrazioni non restituiscono nulla in nessuna delle scansioni del 23, 25 e 29/11: `jsonld_brand` (la regex cerca `"name"` dentro `brand`, che è un riferimento `@id`) e `email_offuscate`. Inoltre `jsonld_tipi` non vede i tipi scritti come elenco (i 57 nodi `["MedicalBusiness","MedicalOrganization"]` non compaiono: i 44 `MedicalBusiness` contati sono voci degli `ItemList`), `jsonld_briciole` si ferma alle virgolette e non estrae l'indirizzo (`item`) | Colonne assenti da `estrazione_personalizzata_tutti.csv`; il sorgente di San Luca contiene «Turn on Javascript» una volta | Espressioni scritte prima della forma definitiva del grafo | Nel profilo, dopo l'11/12: `"brand":\s*\{\s*"@id":\s*"([^"]+)"`, `"medicalSpecialty":\s*\[?\s*"([^"]+)"`, `"@type":\s*\[([^\]]+)\]`, `"item":\s*"([^"]+)"`, conteggi di `"openingHoursSpecification"` e `"geo"`. Correggere la tabella di `docs/verifica-screaming-frog.md` | No. Verifica a mano su 5 pagine: vedi «Corretto» |
| A6 | Bassa (AA 9) | 235 immagini con `alt=""`, stesso elenco del 25/11 | Nessuna nuova e nessuna sparita. Dentro ci sono le 5 foto del mosaico MUBA, aggiornato oggi: foto di contenuto con `alt=""` in un pulsante con `aria-label` | `immagini_testo_alt_mancante.csv` delle due scansioni; sorgente della news MUBA | Scelta del 24/11 | Nessuna modifica ora. Preparare la risposta: uno strumento come Screaming Frog conta 235 «alt mancanti» e chi verifica AA 9 può chiederne conto | Sì, AA 9. Rischio di domanda, non difetto |
| A7 | Bassa (PDF) | 2 PDF | Ancora fuori da `sitemap-pdf-noindex.xml`: il modulo di San Rocco con l'apostrofo e la locandina di Il Poggione. Entrambi `noindex` | Sitemap scaricata: 216 indirizzi; i due sono nella scansione con `X-Robots-Tag` | Sitemap non rigenerata dal 25/11 (riga 10 di quella nota) | Rigenerarla dopo l'11/12 | No |
| A8 | Bassa (dato strutturato, noto) | 8 reparti; appartamenti di Bergamo | I nodi `#department` hanno indirizzo, telefono ed email ma non coordinate, orari, immagine. Gli appartamenti, unici `LocalBusiness`, mostrano 3 avvisi facoltativi (`geo`, orari, `priceRange`) e hanno come `name` il titolo generico «Soluzioni abitative per la terza età». Hospice San Giorgio: `streetAddress` «1 AC, Via delle Miccine» | Sorgenti delle due pagine; `report_errori_dati_strutturati.csv` | Dati delle TV; reparti senza scheda Google propria | Dopo l'11/12: coordinate della residenza che li ospita, nome proprio per gli appartamenti, indirizzo dell'hospice nella forma «Via…, numero» | Sì (schede e reparti): non toccare ora. Identico al 23/11 |
| A9 | Bassa (da chiarire) | `/rsa-aperta`, `/rsa-aperta-lombardia` | Il `Service` ha come `provider` 4 residenze (decisione del 17/11). Nella scansione 18 residenze lombarde hanno il PDF «Carta dei servizi RSA aperta» e la scheda di San Luca, che non è tra le 4, ha il riquadro e l'email di RSA Aperta | `canonical_tutti.csv` (18 PDF con canonical verso il PDF comune); sorgente di San Luca | Elenco preso dalla pagina `/rsa-aperta`, in attesa delle residenze da KOS (registro, 16/11) | Chiedere a KOS l'elenco; nessuna modifica durante la verifica | Sì (servizi senza sede). È dichiarato nella nota dello sprint 3: tenere pronta la motivazione |
| A10 | Bassa (noto) | News MUBA, `/albero-dei-ricordi` | Sotto «News» ma `WebPage` senza `Article` né `datePublished`. MUBA: `dateModified` fermo al 3/11 dopo l'aggiornamento di oggi | `estrazione_personalizzata_tutti.csv`; uguale al 23/11 | Template propri dei lavori extra; l'installazione non aggiorna la data | Dopo l'11/12 | No |
| A11 | Bassa (noto) | Link esterni | 12 indirizzi di salute.gov.it tornati 403 (200 il 25/11, 403 il 23/11): 140 delle 153 righe vengono dai PDF PARM 2025. `e-arm.org` non risponde (200 il 25/11). 404 invariati: inps.it, bollinirosargento.it | `errore_client_(4xx)_link_in_entrata.csv`, `codici_di_risposta_tutti.csv` | Blocchi dei robot a intermittenza | Solo i due 404 | No |

Minori, invariati dal 25/11: 19 pagine con `og:image` predefinita; `/azzurramente` senza `og:description`; una description di 56 caratteri (`/valori-ideali-pressione-arteriosa-negli-anziani`); 58 mappe incorporate con un a capo dentro l'indirizzo (`key=…%0D%0A`, i browser lo tolgono); 5 articoli con link alla landing `noindex` `/alzheimer-cura-e-assistenza`.

### Sitemap lette a mano (al posto della scansione)

| Controllo | Esito |
| --- | --- |
| `robots.txt` | 200; una sola riga `Sitemap:`, verso `sitemap.xml` |
| `sitemap.xml` | 455 indirizzi, nessun doppione, tutti nella forma canonica |
| Pagine in sitemap non indicizzabili | 0 |
| Pagine indicizzabili scansionate fuori sitemap | 0 su 453 (la news Bollino c'è, `lastmod` 27/11) |
| In sitemap ma non scansionate | Le 2 landing. Entrambe 200, senza `noindex`, canonical uguale all'indirizzo, 1 blocco JSON-LD, 1 H1, title 53 e 61 caratteri, description entro 160, briciole a 2 livelli uguali nel JSON-LD |
| «Ricercabile» | Coerente: le 2 pagine `noindex` scansionate non sono in sitemap. Le pagine `noindex` senza link (es. `/oss-in-lombardia-…`) non sono verificabili da questa scansione |
| `sitemap-pdf-noindex.xml` | 216 PDF; 120 scansionati oggi, tutti `noindex`; nessun PDF indicizzabile dentro; 96 non ricontrollati |

## Verificato come corretto

| Controllo | Esito |
| --- | --- |
| Blocchi JSON-LD | 455 pagine con 1 blocco; 5 con 0, i virtual tour (`noindex`, senza link) |
| Errori di dato strutturato | 0 errori schema.org e Google; avvisi su 109 pagine, le stesse del 23/11 con gli stessi conteggi |
| Ripristino dal 25/11 | Conteggi dei tipi uguali al 23/11: `ItemList` 14, `GeoCoordinates` 100, `OpeningHoursSpecification` 65, `Service` 5. Differenze con il 23/11 solo su `/residenze` e sull'iscrizione al convegno (AA 8) |
| `#localbusiness` | 57 schede, `@id` uguale a canonical + `#localbusiness`. Altrove solo come riferimento: 8 reparti verso la residenza, RSA Aperta verso le 4 residenze |
| `#department` | Solo sulle 8 pagine dei reparti (5 centri diurni, 2 hospice, appartamenti) e come riferimento sulle 8 residenze che li ospitano |
| Campi delle 57 schede | Telefono della sede e numero verde su 57; coordinate su 57; orari su 55 (mancano Sestri Ponente e Il Poggione, noto). A mano su San Luca, Sestri Ponente, Il Poggione: tipo `["MedicalBusiness","MedicalOrganization"]`, `medicalSpecialty` `Geriatric`, `brand` e `parentOrganization` verso `https://anniazzurri.it/#organization`, nessun `sameAs` verso kosgroup.com |
| Email (AA 21) | Sulle 5 pagine scaricate: email della sede in chiaro (`&#64;`), una sola email offuscata |
| Province e servizi | `ItemList` sulle 14 pagine provincia; `Service` su 5 pagine; SOS caregiver con `@id`, `url` e immagine del nuovo indirizzo |
| Briciole | Visibili uguali al JSON-LD su 452 pagine; 2 differenze sono virgolette troncate dalla regex; una è l'iscrizione al convegno. `/cure-intermedie`: `item` verso `/le-nostre-soluzioni`, non verso il contenitore con redirect. `/home-en` senza briciole e in `en` |
| Date | Nessuna prima del 2022 né futura; `dateModified` mai anteriore a `datePublished` (0 su 276 articoli; 17 il 25/11) |
| Canonical | Uguale all'indirizzo su 453 indicizzabili; nessuno con parametri |
| Title, description, H1 | Massimi 65 e 160; nessun duplicato; un H1 su 460 pagine; nessuna differenza con 25/11 e 23/11 sulle pagine comuni |
| Link interni | Nessun 4xx/5xx; i 5 redirect sono `http://` raggiunti solo da 150 link dentro i PDF |
| Immagini | 6.371; una sola sopra 195 KB, `Villa-Pineta_06-1080.jpg`, 199.910 byte (90 sotto il tetto). News Bollino: 11 file nuovi, tutti sotto soglia, `width`, `height` e alt presenti. `<img>` senza `alt`: 0 |
| PDF | 314: 167 indicizzabili, tutti con titolo; nessun PDF nuovo; i CV di `/assets/doc/cv/` non sono collegati da nessuna pagina |
| Ricerche nel codice | 0 link relativi, `gclid`, `gad_source`, stage, `modx.dev`, tag MODX, Yext, CDN delle icone; `utm_` solo negli embed Spotify di 7 news; `http://` su 4 pagine. Nessuna pagina `/oss-*` nuova: il lavoro `aa-lavora-con-noi` non è in produzione |
| Pagine nuove o sparite | Nuova solo la news Bollino (Article, date coerenti, 44 link alle residenze, 25 + 16 + 3 = 44) |

Non verificato da me: il peso delle 82 foto del visore MUBA, caricate da JavaScript e invisibili alla scansione. Vale il controllo del README dell'extra (362 immagini, massimo 193.995 byte).

## Dove dissento dalla nota

| Affermazione della nota | Esito | Motivo |
| --- | --- | --- |
| «Nessuna regressione e nessuna anomalia su elementi sotto verifica» | Confermata, con due riserve | A2 (tempo di risposta) è visibile a chi misura; A6 e A9 sono domande prevedibili |
| «Mediana 0,25 s, 90° percentile 0,29 s» | Incompleta | Manca il confronto: +0,07 s sul 25/11, +0,15 s sul 18/11, solo sull'HTML. È il dato più importante della scansione |
| Anomalia 1, correzione | Insufficiente | Le due opzioni indicate non bastano per `sitemap-pdf-noindex.xml`, assente da `robots.txt`: va nell'elenco delle sitemap del profilo. Da citare anche i 96 PDF non ricontrollati |
| Anomalia 2, «44 schede residenza» | Da correggere | 43 schede più `/news/`. La differenza è un rilievo: Sant'Ambrogio (A3) |
| «147 `noindex` come da regola» | Da correggere | 122 con `X-Robots-Tag: noindex`; 25 senza `noindex`, con canonical HTTP verso un PDF comune |
| «Differenze nei titoli di 6 news, artefatto» | Confermata | Con gli spazi normalizzati restano 2 |
| «Alt: i 235 sono decorativi» | Confermata nei numeri, riserva nel merito | Le 5 foto del mosaico MUBA sono foto di contenuto (A6) |
| Anomalia 3, anomalia 4 | Confermate | 25 indirizzi 4xx esterni; iscrizione al convegno `noindex` |
| Non detto nella nota | Da aggiungere | Profilo cambiato (soglia 195 KB), estrazioni vuote (A5), 2 PDF fuori dalla sitemap dei PDF (A7) |

## Priorità

- **Stasera o domattina, prima dell'invio della nota dello sprint 4:** misura di A2; correzione del testo della nota del 29/11 (tabella sopra); A3 dal manager.
- **Prima della prossima scansione:** profili `aa-completa` e `kos-completa` (A1).
- **Durante la verifica, senza toccare il sito:** risposte pronte per A6 e A9.
- **Dopo l'11/12:** A4, A5, A7, A8, A10.
