# Diagnostica Villa Rosa: analisi e restyling tecnico di villarosadiagnostica.it (fuori dal progetto SEO/GEO)

Lavoro esterno al progetto, commissionato a parte dal referente marketing di Danilo. Riguarda il sito
indipendente https://villarosadiagnostica.it (MODX Cloud, sviluppato e gestito da Danilo). Usa gli strumenti
del repository, ma non è una voce d'audit e non compare nella documentazione del progetto. Si applicano le
regole del dato strutturato del progetto (un solo `@graph`, `@id` stabili, `parentOrganization` verso
KOS S.p.A., mai `sameAs` tra entità diverse).

## Scopo

Partendo dai dati, arrivare a una proposta completa di restyling tecnico e di contenuti, in vista
dell'apertura della nuova palazzina della diagnostica (7/1/2027). La proposta deve rendere il sito più
efficace per l'utenza locale di Modena: ricerca su Google e nella mappa, assistenti AI, prenotazione e
contatto.

## Contesto (dal piano marketing «DIAGNOSTICA VILLA ROSA_piano apertura 2027», gennaio 2027)

- **Nuova sede.** Il polo diagnostico si sposta in una nuova palazzina adiacente alla vecchia (Via Fratelli
  Rosselli / via Asiago, Modena; la sede attuale è in Via Fratelli Rosselli 83, confermato da Danilo il 22/11), con ingresso indipendente e nuovo indirizzo. Una risonanza resta attiva
  nella vecchia sede. Il cantiere chiude il 30/11/2026 e l'apertura è prevista per il 7/1/2027.
- **Offerta.**
  - Novità: risonanza magnetica (Siemens 1,5 T, esami neurologici, muscoloscheletrici e «body») e TAC.
  - Già presenti: OPT e TC Cone Beam, RX, ecografie, ecocolordoppler ed elettromiografie.
  - Nuova offerta ambulatoriale.
  - Attività in convenzione SSN e privata.
  - Prenotazione online su TuoTempo, oltre a telefono e sportello.
- **Nome.** «Diagnostica Villa Rosa». Il dominio villarosadiagnostica.it resta lo stesso: secondo l'agenzia
  arrivano circa 1.640 visite organiche al mese (settembre 2026).
- **Punti di attenzione:**
  - «Villa Rosa» è associata alla psichiatria (c'è anche la clinica psichiatrica Villa Rosa di KOS).
  - Il pubblico percepito è oltre i 60 anni, mentre l'età media in città è di 48.
  - A Sassuolo c'è un omonimo che non fa parte del gruppo, il Centro Medico Kos.
- **Concorrenti indicati:** Hesperia (Gruppo Garofalo), Affidea Modena Medica, Ospedale Fogliani.
- **Calendario marketing:**
  - metà dicembre: mail ai contatti;
  - 7/1: apertura;
  - fine gennaio: inaugurazione;
  - fine gennaio-febbraio: campagne digitali e pubblicità tradizionale;
  - marzo-maggio: incontri con i medici di base e open day.

## Contenuto della cartella

| Percorso | Cosa |
|---|---|
| `piano-analisi.md` | piano dettagliato delle analisi, con le fonti, i metodi, i risultati attesi e le decisioni che ne dipendono |
| `analisi-consolidata.md` | documento di analisi che riunisce le fasi 1-3, la marca e la prima lettura TuoTempo (26/11), con le decisioni aperte |
| `versione-marketing.md` | versione per il referente marketing (5 pagine, formato KOS, firmata Danilo): solo ipotesi a parole, decisioni con alternative, pro e contro, senza raccomandazione; il docx è in `docx/` e non va condivisa senza passare dalla chat principale |
| `proposta-restyling-sintetica.md` | proposta sintetica dell'11/12 per il referente marketing: tre blocchi (apertura, prenotazione e novità, immagine leggera) a corpo, opzione testi a parte; importi inseriti da Danilo. Stima interna 6,5 giornate più 1 per i testi |
| `sintesi-fase-1-abc.md` | fase 1: sito, contenuti, misurazione (analisi A, B, C) |
| `sintesi-fase-2.md` | fase 2: traffico, funnel di prenotazione, misurazione, verifiche tecniche (21/11/2026) |
| `sintesi-marca-tre-pagine.md` | la marca «villa rosa» divisa tra sito, scheda su kosgroup.com e clinica psichiatrica |
| `piano-tecnico.md` | piano tecnico delle fasi A e B (dati della sede, head, redirect, dato strutturato con la libreria comune estesa, prestazioni, prenotazione), rivisto da Fable il 19/12; docx in `docx/` |
| `controllo-sito.php` | fotografia del sito in sola lettura (ambiente, pacchetti, elementi, pagine via HTTP, indirizzi tecnici, log), per MODX 2 e 3: confronto produzione/stage per il via libera all'aggiornamento a MODX 3.2.5 |
| `sql/` | interrogazioni BigQuery riproducibili |
| `docx/` | versione Word dei documenti |
| `dati/` | estrazioni e risultati delle analisi (senza dati personali) |

## Decisioni

| Data | Decisione | Fonte |
|---|---|---|
| 20/11/2026 | Progetto a parte per il referente marketing. Analisi completa e dettagliata, senza limite di tempo | Danilo |
| 20/11/2026 | Il dominio resta villarosadiagnostica.it, con il nuovo nome «Diagnostica Villa Rosa» | piano marketing |
| 20/11/2026 | Il marchio resta KOS. L'immagine grafica può differire, entro i limiti del marchio | Danilo |
| 20/11/2026 | GA4 e Search Console del sito vanno in BigQuery nel progetto `kos-analytics-482819`, località europe-west3, sigla `vrd`, seguendo `docs/riferimenti/google-cloud-kos.md` (per Search Console verificare prima se l'agenzia ha già l'esportazione in blocco) | questa chat |
| 20/11/2026 | Una sola scheda Google: niente scheda a parte per la risonanza che resta nella vecchia sede (tema ancora aperto lato struttura) | Danilo |
| 20/11/2026 | Prenotazioni (web e telefono) dal backend di TuoTempo, consultato da Danilo con il massimo dettaglio. Nel repository solo dati aggregati, senza dati personali | Danilo |
| 20/11/2026 | Foto e testi della nuova sede disponibili dopo la metà di dicembre: le pagine per il 7/1 si preparano con modelli e contenuti provvisori | Danilo |
| 20/11/2026 | Prezzi e tempi di attesa da chiedere alla struttura. Numero di telefono dedicato al sito difficile, Danilo chiede comunque | Danilo |

| 21/11/2026 | Flussi BigQuery attivi: GA4 (proprietà 317279845, dataset `analytics_317279845` atteso con la prima esportazione), Search Console in blocco `searchconsole_gsc_vrd` (dal 20/11), storici `searchconsole_vrd` (8/7/2025-19/11/2026) e `ga4storico_vrd` (1/6/2022-19/11/2026). Eccezione al nome: `searchconsole_gsc_vrd` | Danilo, questa chat |
| 21/11/2026 | Dominio `villarosa.it` (posta attiva, sito morto): decisione dopo la risposta del referente marketing | Danilo |
| 21/11/2026 | Le conclusioni sul calo di traffico restano ipotesi finché mancano le schermate dei risultati di Google, il registro del manager MODX e la verifica del consenso | Chat principale |
| 22/11/2026 | Indirizzo della sede attuale: Via Fratelli Rosselli 83 (il «Rossetti» era un errore) | Danilo |
| 22/11/2026 | Modifica a `scripts/ga4/storico-ga4.py` (opzione `--tabelle`, 5 tabelle opzionali) approvata; lo script resta del progetto principale, modifiche future da coordinare prima del commit | Chat principale |
| 22/11/2026 | Richiesta dati TuoTempo: tabella provenienza solo per provincia e senza prestazione; CSV fuori dal repository, solo tabelle elaborate; nessun passaggio con il DPO, Danilo informa il referente marketing | Chat principale |
| 22/11/2026 | La scelta della pagina principale per le query generiche (scheda kosgroup, sito Diagnostica o ruoli distinti) è di KOS/marketing: la proposta presenta le alternative. Richieste a Danilo al minimo fino al 26/11 (sprint 4) | Chat principale |
| 26/11/2026 | La proposta per il marketing presenta le alternative e il consiglio di Danilo per ciascuna (pagina di riferimento: il sito; prenotazione dal sito con il sistema comune sulla scheda kosgroup; profilo e campagna di marca verso il sito dal 7/1; un solo responsabile del profilo il 7/1; nuova grafica a fine gennaio). Le decisioni tecniche le prende Danilo, sviluppatore del sito dal 2017 | Danilo, chat principale |
| 26/11/2026 | Quotazione a corpo, con un solo importo e le attività riepilogate, come ultimo paragrafo della proposta (niente documento separato, fatturazione in due rate); stima minima 13 giornate più 0,5 di opzione (`quotazione-stima-interna.md`); importi inseriti da Danilo | Danilo |
| 26/11/2026 | Nuova immagine grafica del sito inclusa nella proposta e nella quotazione (fase 2, online per l'inaugurazione di fine gennaio); proposta grafica il 12/1, approvazione entro il 19/1, nei limiti del marchio KOS | Danilo |
| 26/11/2026 | Revisione della chat principale su `analisi-consolidata.md`: nome «Diagnostica Villa Rosa» già deciso (resta l'allineamento del titolo della scheda kosgroup); ente giuridico da verificare (società e partita IVA), non una scelta; il sito usa lo stesso `@id` della scheda kosgroup (`#localbusiness`); ipotesi principale sul calo di marca: campagna Ads di marca dal 18/11/2025; paragrafo 9 diviso in «da fare comunque» e «dipende dalle decisioni»; cambio di indirizzo del 7/1 come vincolo; versione per il marketing | Chat principale |
| 26/11/2026 | Prenotazione (decisione tecnica di Danilo): «Prenota online» con il widget generale; pagine d'esame e dei professionisti con widget filtrato se ci sono più combinazioni prestazione/professionista, pulsante diretto se una sola (scelta automatica dai dati TuoTempo); widget generale sulla scheda kosgroup; stesso componente dei widget di kosgroup.com; dati da un elenco esportato da kosgroup (stessa sincronizzazione) o dalle API TuoTempo; widget caricato in basso o al clic; nomi delle agende da controllare; evento `click_tuotempo` con esame o professionista | Danilo, chat principale |
| 11/12/2026 | Proposta riscritta in forma sintetica dopo le perplessità sul prezzo: blocchi A (apertura), B (prenotazione e novità), C (velocità) e immagine in versione leggera (home, testata, colori e caratteri, un giro di revisione), testi come opzione a parte; profilo Google e portali fuori (passaggio RetailTune), assistenza a consumo; prenotazione aggiunta al sito, quella di kosgroup.com resta. Stima 6,5 giornate più 1 | Danilo |
| 19/12/2026 | Approvata anche l'opzione testi e 2,5 giornate in più: tutte le attività del piano incluse (anche dato strutturato dei medici, redirect di diagnosticavillarosa.it e villarosa.it, pagina 404, accessibilità, PDF del gruppo, pagine delle prestazioni specialistiche) | Danilo |
| 19/12/2026 | MODX da 2.8.9 a 3.2.5: prima lo stage, poi la produzione dopo il controllo con `controllo-sito.php`; si usa la libreria comune del repository. Fable aveva sconsigliato l'aggiornamento prima del 7/1: produzione aggiornata come passo a sé, lontano dall'apertura | Danilo |
| 19/12/2026 | Prenotazione con il widget TuoTempo della scheda kosgroup: nessuna modifica su TuoTempo. Yext e RetailTune li aggiorna Danilo con i valori del sito | Danilo |
| 19/12/2026 | Dati della nuova sede dal flyer A5 del 19/12: Via Asiago 45, 41125 Modena, parcheggio interno; telefono unico 059 306335 (diagnostica e ambulatori); email diagnostica.villarosa@kosgroup.com; app MyKOS; Direzione Sanitaria Maria Paola Barbieri; il QR «prenota online» punta alla home `https://villarosadiagnostica.it/` (non va cambiata né reindirizzata). Orari da avere; da confermare il 21/12: un solo telefono anche per la TMS, riattivazione di RX e Cone Beam | flyer, Danilo |
| 19/12/2026 | Test dei risultati avanzati di Google sulla home dello stage: Attività locali e Società valide; unico avviso non critico `priceRange` mancante, lasciato così (prezzi da concordare con la struttura, regole della comunicazione sanitaria) | Danilo |
| 18/12/2026 | Proposta sintetica riscritta in forma descrittiva per un lettore non tecnico (Danilo): ogni attività con il perché e il beneficio, attività grafiche e tecniche valorizzate, dati concreti dall'analisi (orari incoerenti, cinque email, home da telefono in circa 9 secondi); stesso perimetro e stessi tempi dell'11/12, due importi separati (a corpo e opzione testi) | Danilo |

## Rilasci e ripristino

Ambienti (19/12/2026): stage `https://lii5g1ya.modx.dev` (utente `c0046`, alias `vrd-stage`), produzione
`https://villarosadiagnostica.it` (utente `c0254`, alias `vrd-prod`), chiave `~/.ssh/modxcloud-2026`. Stage e produzione in MODX 3.2.5
(produzione aggiornata il 19/12).

Protezione dello stage (19/12/2026): Basic Auth utente `kos` (stessa password degli altri stage, `$env:AUTH`), file
`/www/core/.htpasswd`, regole web in cima: `add_header X-Robots-Tag "noindex, nofollow" always;`,
`auth_basic "Ambiente di prova Diagnostica Villa Rosa";`, `auth_basic_user_file /c0046/www/core/.htpasswd;`. Verifica:
401 senza credenziali, 200 con, `.htpasswd` 403. Con PHP 8.5 il comando di `docs/ambienti-di-prova.md` fallisce
(«You can use -r only once»): l'impronta si genera passando la password da `$env:AUTH` sull'ingresso standard di ssh,
senza argomenti a `php -r`. Gli script che leggono lo stage via HTTP vogliono `VRD_AUTH=kos:$env:AUTH`.

Confronto MODX 2.8.9 (produzione) / 3.2.5 (stage) del 19/12 con `controllo-sito.php`: 42 pagine 200, title, description,
H1 e testo identici; elementi identici; nessun errore nei log. Unica differenza: il link alla home diventa
`https://lii5g1ya.modx.dev/` invece di `/` (si risolve con i link assoluti). Da provare nel manager: TinyMCE 4.3.4.
Produzione aggiornata da Danilo il 19/12 a MODX 3.2.5 con PHP 8.5.14 (come lo stage). Controllo dopo l'aggiornamento:
42 pagine 200, title, description, H1, testo, link ed elementi identici allo stage, nessun errore nei log; la pagina
`sitemap` (id 43) differisce solo per il dominio. TinyMCE 4.3.4 funziona nel manager: resta finché non serve cambiarlo.
In produzione restano registrate le versioni vecchie di getResources e GoogleSiteMap (sullo stage tolte): nessun effetto.

Fase A (19/12, sullo stage prima della produzione), nell'ordine:

1. `scripts/deploy/installa-elementi.php /www extra/villa-rosa-diagnostica/deploy/fase-a.json`: impostazioni `vrd.*`
   (libreria e dati della sede), `site_name`, `link_tag_scheme` = abs; chunk `header` (head unico), `header-menu`,
   `footer`, `attivita-menu`, `prestazioni-menu`, `footer-script` (`[[vrdSchema]]`); template `home`, template nuovo
   `medico`; snippet `vrdSchema` (`shared/snippets/seoSchema.php`, `&prefisso=vrd`); `robots.txt`.
2. `installa-elementi.php … deploy/fase-a-tv.json`: TV `titoloSeo` (tutti i template) e `ruolo` (template `medico`).
3. `extra/villa-rosa-diagnostica/aggiorna-risorse.php /www … deploy/risorse-fase-a.json`: 16 medici sul template
   `medico`, risorse 29 e 62 non pubblicate, 3 non ricercabile, 43 `sitemap.xml` (XML, `&showHidden`), link della 20,
   dati della sede nella 19 come impostazioni.
4. `scripts/deploy/imposta-tv.php /www … deploy/tv-ruolo.json`: ruolo dei medici dal `longtitle`.
5. `installa-elementi.php … deploy/fase-a-2.json`: link assoluti nel chunk `medici` e nei PDF del piè di pagina,
   `noindex` sul `BaseTemplate` (pagina 3).
6. `installa-elementi.php … deploy/fase-a-3.json`: home senza slider Revolution, testata fissa (chunk `home-testata`)
   con il rendering della nuova sede dal flyer (taglio per computer e per telefono, JPEG e WebP in `img/home/`),
   riquadro «Prenota online» al posto dell'email (`vrd.prenota_url`, per ora la scheda kosgroup), H2 al posto del
   secondo H1; su tutte le pagine script in `defer`, via CSS e JS dello slider, `theme-shop.css` e il font
   «Shadows Into Light», `preconnect` a Google Fonts, foglio `css/vrd.css`. Testi della testata in `vrd.testata_*`
   (cambiano il 7/1 con i dati della sede). Stage 19/12, backup `20261219-022258`.

Stage, 19/12: passi 1-5 applicati (backup `20261219-010623`, `-010636`, `-010740-vrd-risorse`). Controllo: 42 pagine 200,
canonical, og e un solo `@graph` su tutte (home: WebPage, WebSite, MedicalClinic con l'@id della scheda kosgroup; medici:
IndividualPhysician con `practicesAt`), nessun link relativo, `sitemap.xml` 200, nessun errore del sito nel registro.
Regole web: `files/web-rules/redirect-fase-a.conf` aggiunto sullo stage sotto la protezione (19/12, applicato dopo circa
un minuto): `/index.php` 301 verso `/`, `/index.php?id=20` 200 (nessun loop), `/ecocolordoppler`,
`/stimolazione-magnetica-transcranica-(tms)` e `/sitemap` in 301 verso le pagine giuste. In produzione
`files/web-rules/produzione.conf` con il rilascio della fase A; ripristino con `produzione-baseline.conf`.

Ripristino: i `ripristino.json` stampati da ciascuno script, in ordine inverso. Il cambio di sede del 7/1 è un manifest
di sole impostazioni come `deploy/sede-attuale.json` (con i valori nuovi). Valgono le regole del repository: installazione con script ripetibili (prova,
`--scrivi`, backup, ripristino), prima sul cloud di sviluppo e poi in produzione. Niente rilasci in
produzione il giorno prima di una consegna di sprint del progetto né durante le settimane di verifica di
Cerved/ProWeb.
