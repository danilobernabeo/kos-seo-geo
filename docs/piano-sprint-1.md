# Piano di avvio: sprint 1 (linee A e B) e interfacciamento RetailTune (C1)

Avvio 19 ottobre 2026. Consegna sprint 1: venerdì 30 ottobre; verifica Cerved/ProWeb 2-6 novembre.
Scadenza RetailTune: specifiche dei widget, tipologie e attributi entro venerdì 23 ottobre (percorso critico della linea C: import preliminare entro 6 novembre, widget di test entro 16 novembre).

**Aggiornamento 22 ottobre:** la firma dei contratti arriva entro la settimana, avvio ufficiale non prima del 26 ottobre. Decisione di Danilo: le date di consegna degli sprint delle linee A e B restano dove possibile; il cronoprogramma dell'integrazione RetailTune (linea C) si rifà alla firma. Lo sprint 2 parte subito sullo stage (prima KOS 9 e 12-13, poi AA 1 e 6, KOS 2); in produzione dopo la firma. **Eccezione decisa il 22/10: KOS 9, 12 e 13 in produzione subito** (collaudo superato su stage e produzione, 0 errori nei validatori; coesistenza con il blocco Yext delle schede verificata senza conflitti, perché descrivono entità diverse). Dettaglio, evidenze e ripristino in `docs/kos-9-12-13.md`. Voce 24: il nodo `#localbusiness` si rilascia insieme alla rimozione dello script Yext dalle schede, mai prima (altrimenti la stessa struttura sarebbe descritta due volte); prima: archivio ed elenco dei difetti del JSON-LD Yext (`scripts/checks/yext-schema.php`), verifica dei campi visibili riempiti da Yext, conferma che la perdita delle statistiche Knowledge Tags fino alla migrazione è accettabile, dati della scheda (orari, telefono, email) verificati con KOS. Prima di toccare title e description: export di Search Console degli ultimi 16 mesi per entrambi i siti. **Interventi di Danilo su prestazioni, link e sitemap (8-22/10, fuori progetto, report in `docs/riferimenti/handoff-ttfb-20261022.md`):** KOS 2 (TTFB) — causa principale a livello di rete (SYN scartati per TIME_WAIT lato server, ticket aperto con MODX Cloud, ipotesi Cloud Edge); al progetto restano la parte applicativa (cache di `docList`, pagine a ~1 s a cache fredda, chiamate non in cache negli head) e la misura CrUX di novembre come evidenza. URL annidati: 404 su entrambi i siti (KOS a livello nginx), link interni tutti assoluti (0/860 KOS, 0/552 AA): i 404 da URL annidati del log AA si chiudono rilanciando il conteggio sulle righe dopo il 21/10. Sitemap AA rifatta con pdoSitemap (448 URL) e noindex legato a «Ricercabile»: da reinviare in Search Console. og:image corretta su tutte le pagine KOS e sulle 128 residenze AA (utile per AA 1). Dal 22/10 questi temi si guidano da questo progetto (l'altra chat è conclusa): consolidamento degli head KOS (hreflang, noindex, Canonical, CSS) nello stesso rilascio della voce 24 (JSON-LD delle landing); eventuale Cloud Edge solo dopo verifica dell'accesso dei crawler AI (KOS-6, AA-19 chiuse sullo stato attuale). **AA-6, scostamento deciso il 22/10:** la frase introduttiva sotto l'H1 delle residenze diventa paragrafo, non H2 come propone l'audit; voci dell'accordion H2. Da motivare nella nota di consegna dello sprint 2 (testo in `docs/aa-1-6.md`). **AA-17 Immagini pesanti (opzionale nell'audit): tutta la voce nello sprint 2, deciso il 22/10** insieme ad AA-1 (WebP e ridimensionamento con Imagick sul server, dettaglio in `docs/aa-1-6.md`).

Legenda: **[2 siti]** = si fa una volta e vale per entrambi; **[KOS]** = kosgroup.com; **[AA]** = anniazzurri.it; tra parentesi la voce dell'audit (KosGroup / Anni Azzurri).

## Fase 0 — Lunedì 19: avvio e richieste (bloccano il resto)

1. **[2 siti] Ambienti di prova su MODX Cloud.** Clonare le due istanze di produzione in due cloud di sviluppo, protetti da accesso e in noindex. Backup del database prima di ogni rilascio.
2. **[2 siti] Repository degli elementi MODX.** Esportare template, chunk, snippet, plugin e TV in un repository git (uno per sito o uno con due cartelle). Da qui si lavora anche con Claude Code. **Fatto il 19 ottobre:** stage creati e protetti (Basic Auth + `X-Robots-Tag: noindex`, accesso SSH `aa-stage`/`kos-stage`, vedi `docs/ambienti-di-prova.md`), repository `danilobernabeo/kos-seo-geo` con baseline degli elementi di produzione dei due siti (commit `c74a0f5`).
3. **[2 siti] Richieste da inviare oggi**, perché hanno tempi esterni:
   - all'IT (mail del 19 ottobre): CNAME `stage.anniazzurri.it` e `stage.kosgroup.com` verso i cloud di sviluppo MODX Cloud (domini di test per RetailTune, Google Maps, Cookiebot; protetti da password, robots disallow e X-Robots-Tag noindex), verifica CAA per Let's Encrypt, preavviso CNAME `mappe.*`, gestione DNS dei domini storici (polodiagnostico.it, neomesia.com, sstefano.it, myolab.it, casadicuravillapini.it);
   - verifiche sull'ambiente di prova: con Claude Code sul PC di Danilo o con script lanciati da lui (l'area di lavoro cloud non raggiunge né `.modx.dev` né `stage.*`, e il recupero web rispetta il robots.txt);
   - a KOS: controllo del DNS dei domini storici (redirect, voce 4 KOS); record CNAME `mappe.kosgroup.com` e `mappe.anniazzurri.it` appena RetailTune comunica il valore; approvazione categoria Cookiebot per Google Maps (proposta: marketing); chiave Google Maps con Maps JavaScript API e referrer dei domini di test e produzione;
   - all'agenzia: slide di riferimento sulle breadcrumb (voce 8 AA); strumento e IP usati per il test dei bot AI;
   - a MODX Cloud: rotazione di nginx_error.log (5 GB e 2,8 GB, mai ruotati) e attivazione dell'access log;
   - a Danilo/KOS: export dei chunk dei servizi delle residenze AA (normalizzazione per gli attributi RetailTune).

## Fase 1 — 19-23 ottobre: interfacciamento RetailTune (percorso critico)

4. **[2 siti] Elenco anomalie Yext da correggere** (KOS corregge entro il 30 ottobre; da quell'export si importano le TV e RetailTune). Fonte: export Yext del 15 ottobre, entrambi i marchi. Già emerse per KOS: campo CTA con URL `modx.dev` su 54 entità; doppione Villalba (`VPI00_VPM` / `Villalba`); Parco di Veio con nome e link della residenza AA; Punto Prelievi Delta senza sito web; tipologie di Corte Carcare, Corte Orero e Villa Margherita Vicenza; indirizzi (Clinica Dentale Porto Potenza Picena 217/194, Parco di Veio 41/43), 11 telefoni e 4 email diversi. **Aggiunte il 22/10 dall'analisi del JSON-LD Yext** (`docs/yext-schema-kos.md`, foglio `docs/evidenze/yext-schema-kosgroup-20261022/dati-da-verificare.csv`): 20 schede con lo stesso orario sette giorni su sette (08:00-20:00 su 11, tra cui comunità psichiatriche e Ospedale San Pancrazio), uguale anche sui profili Google perché alimentati da Yext: KOS conferma gli orari e chiarisce cosa rappresentano per le strutture residenziali (apertura, visite, accettazione); id «Temporary 1» e «Temporary 7» nella TV di Villa Pineta e Villa Armonia; 9 email assenti; brand «0» su Casa Varazze; destinazione di Villa Margherita Vicenza (due schede, una sola entità). Le correzioni fatte in Yext arrivano anche ai profili Google e all'import RetailTune. Analisi AA fatta il 19 ottobre (59 entità Yext / 64 pagine residenza e centro diurno, query `anniazzurri-residenze-yext.sql`):
   - **Villa Pineta (pagina 90)**: TV `data-yext-id` = `KCA08202` (entità KOS della clinica, telefono 0536 18031, quello della carta dei servizi). L'entità AA `102` è incompleta (tipologia ed email vuote, telefono 0536 1803620); TV `numTel` della CTA = 0536 42039. Su Yext: completare `102` e confermare i numeri; poi TV → `102`, così su RetailTune la residenza è un punto AA distinto dalla clinica. Non cambiare la TV prima.
   - **La Margherita (`KCA00_BTS`)**: URL Yext in 302 verso `/rsa-in-liguria` (pagina non più esistente; se chiusa, 302 da trasformare in 301 ed entità da chiudere su Yext, non importata in RetailTune). **Villalba (`KCA00_VLB`)**: URL Yext in 404; vedi anche doppione Villalba lato KOS. **Confermato da Danilo il 19 ottobre: La Margherita e Villalba non esistono più** → entità da chiudere su Yext, non importate in RetailTune; redirect 301 (non 302) dei due URL verso la pagina regionale.
   - **PGR Milano e Cinisello**: URL Yext `/polo-geriatrico-riabilitativo-*` in 301 verso `/residenza-anni-azzurri-pgr-*`: correggere su Yext con l'URL canonico.
   - **Centri diurni e hospice**: 4 centri diurni senza id Yext (San Giuseppe, La Limonaia, Maremma, San Rocco); Biancospino usa l'id di Il Giardino, Hospice Beati Coniugi Martin quello del PGR Milano. Proposta (19 ottobre, da confermare): punti separati su RetailTune con tipologie proprie "Centri diurni" e "Hospice", stesso indirizzo della residenza ospitante, link alla propria pagina; i 4 centri senza id Yext nascono direttamente su RetailTune (come Valdaso e Parco di Veio). Domanda a RetailTune: profili Google separati allo stesso indirizzo.
   - **Email direttore** diversa tra TV del sito e Yext su 25 residenze (in Yext anche domini vecchi `sstefano.it`, `villapineta.it`): KOS indica la fonte corretta.
   - Minori: spazi iniziali nell'email direttore in TV (5 pagine), doppio numero di telefono in TV su Casteldonino, email personale come email residenza su San Sisto 2, "Ducale 2 - 3" in Yext.
   - **Mestre (pagina 81)**: risorsa contenitore, URI `residenza-anni-azzurri-mestre/`; la forma senza slash risponde 301 verso quella con slash, contro la forma canonica. **Corretto da Danilo il 19 ottobre** (tolto "contenitore"; i figli non cambiano URI perché AA ha `use_alias_path` = 0). Da verificare: la forma con slash, indicizzata finora, deve rispondere 301 verso quella senza.
5. **[2 siti] Tipologie per RetailTune** (entro 23 ottobre): elenco unico per i due marchi con codice stabile, etichetta, tipo schema.org e corrispondenza con i valori Yext ("Centri riabilitazione" → "Centri di riabilitazione", "Laboratorio analisi" → "Punti prelievo"). KOS: 11 valori di `tipo_struttura`. AA: dal campo Yext "Tipologia di Struttura" e dal sito.
6. **[KOS] Attributi dei servizi**: gruppi Riabilitazione, Psichiatria, Visite ed esami dalle aree del sito, con la mappatura decisa sulle 72 coppie "da decidere" del file di mappatura. Attributo "Prenotazione online" (20 strutture tuotempo) e URL di prenotazione. Tecnologie fuori dai filtri (al più un attributo "Riabilitazione robotica e tecnologica").
7. **[AA] Attributi dei servizi**: normalizzazione dai chunk delle residenze (servizi offerti, ospiti accolti). Se l'export arriva tardi, si parte con tipologia e area geografica e i filtri per servizi entrano nella seconda fase prevista da RetailTune.
8. **[2 siti] Specifiche dei widget** (entro 23 ottobre), sul modello di configurazione RetailTune: filtri per pagina (mappa generale, pagine provincia AA, mappe per area KOS via `storeids`), domini di test, categoria Cookiebot, riferimenti di stile di ciascun sito, link dei punti (campo link = URL canonico della scheda). Decisioni da chiudere: Villa Margherita Vicenza (una entità, due pagine: link a `/it/villa-margherita` se esiste); sedi condivise a stesso indirizzo; Valdaso e Parco di Veio con id nuovo.
9. **[2 siti] Domande aperte a RetailTune** (nella stessa consegna): più tipologie per struttura, combinazione dei filtri, ricerca per parole chiave, URL di prenotazione verso Google, `storeids` da pagina.

## Fase 2 — 19-30 ottobre in parallelo: sprint 1

Interventi comuni (stessa piattaforma MODX Cloud, stessa logica):
10. **[2 siti] Accesso dei crawler AI (6 KOS / 19 AA)** — CHIUSA il 20/10: nessun blocco. robots.txt con il solo gruppo `*`; 18/18 richieste 200 con gli user agent di 9 bot, stessa pagina del browser (`scripts/checks/verifica-bot-ai.ps1`); nessuna sfida o ban di whackabot, limite o accesso negato sugli IP ufficiali di OpenAI, Anthropic e Perplexity nell'intero log degli errori (`scripts/checks/bot-ai-log.php`). Da chiedere all'agenzia strumento e IP del test; da segnalare a MODX Cloud syslog e cache SSL. Storico: verifica fatta il 18 ottobre (test user agent e log): nessun blocco di GPTBot e Bingbot. Da completare: ClaudeBot e PerplexityBot sugli intervalli IP pubblicati; nota di chiusura con le evidenze per Cerved/ProWeb (l'audit AA stesso segnala GPTBot e ClaudeBot come possibile falso negativo con codice 200).
11. **[2 siti] robots.txt**: rimozione del Crawl-delay per Bingbot (19 KOS), verifica dello stesso su AA; nessun blocco su PDF fino alla deindicizzazione.
12. **[2 siti] llms.txt (18 KOS)** — pubblicato il 19/10 su entrambi i siti con charset UTF-8 (regola web); bozze generate da `scripts/llms/genera-llms.py`, sintesi da validare con KOS: stessa struttura per i due siti (chi siamo, sezioni principali, strutture, contatti); contenuto da validare con KOS. Su AA non è voce d'audit ma è nel perimetro (B1).
13. **[2 siti] Cache delle risorse statiche (3 KOS; 14 AA)** — 19/10 in produzione: immagini 180 giorni, font 365 giorni (regole web in `<sito>/files/web-rules/`), verificato. 19/10 plugin `AssetVersion` (shared) collaudato sui due stage: `?v=<data del file>` automatico su tutti i CSS/JS locali, senza modificare i chunk. **FATTO il 20/10 in produzione**: plugin installato sui due siti, CSS/JS a 180 giorni (verificato `max-age=15552000`). Fatto insieme: AA La Margherita 302→301, Villalba 404→301 (`/rsa-nelle-marche`).: stessa regola web sui due cloud. Per AA anticipa una voce dello sprint 4: consentito, non penalizzato.
14. **[2 siti] favicon.ico e apple-touch-icon** — FATTO il 19/10 in produzione: copiate in `/www` le icone esistenti (AA: favicon.ico, apple-touch-icon.png e -precomposed da `/dist/assets/`; KOS: apple-touch-icon.png e -precomposed da `/assets/img/`, favicon.ico già presente e verificato con md5); 200 su tutti e sei gli URL. Verifica nel log degli errori a fine sprint (404 spariti). nella radice: ~56.000 richieste 404 su AA nelle ultime 200.000 righe di log; verificare anche KOS.
15. **[2 siti] Convenzione degli identificativi**: scheda di una pagina per l'agenzia (forme canoniche fissate il 15 ottobre: `https://kosgroup.com/#organization`, `https://anniazzurri.it/#organization`, entità sotto `/it` su KOS).
16. **[2 siti] Libreria unica del dato strutturato** (`aaSchema` non ancora installato: Danilo lo ha tenuto fermo per farlo con questo progetto; il file è nella chat "Dati strutturati autore per approfondimenti AA"): un solo snippet parametrico (base canonica per sito) che costruisce il `@graph`, partendo da quello già scritto per la firma degli approfondimenti AA (`aaSchema`). Nello sprint 1 escono: ente AA con `parentOrganization` e BreadcrumbList AA; il nodo ente di KOS e le breadcrumb KOS sono pronti con la stessa funzione ed escono nello sprint 2 come da calendario (o prima).

Interventi del singolo sito:
17. **[KOS] Redirect 301 dai domini storici (4)** — CHIUSA il 19/10 (già fatti prima dell'avvio, evidenza raccolta): polodiagnostico.it → `/it/strutture/poliambulatori`, neomesia.com → `/it/strutture/cliniche-psichiatriche`, sstefano.it → `/it/strutture/centri-riabilitazione`, myolab.it → `/it/centri/myolab`, casadicuravillapini.it → `/it/centri/villa-dei-pini-civitanova`; un solo 301 e 200 finale su https, https://www, http e percorsi interni. Link Yext: `neomesia.com/casa-sanfrè` → Casa Sampeyre, `polodiagnostico.it/fisioclinics` → Prenota online, `polodiagnostico.it/sanmartino` → Poliambulatorio San Martino. Casa Sanfré venduta (19/10): entità Yext `KCA00_SRF` da chiudere e non migrare, redirect verso Casa Sampeyre corretto. Aperto: neomesia.com, percorsi sconosciuti verso `/it/news-e-media` (proposta: cliniche psichiatriche, come gli altri domini).
17 bis. **[KOS] Pagina 404 (soft 404, fuori audit, emerso il 19 ottobre) — FATTO il 19 ottobre in produzione**: pagina id 1187 (`/it/pagina-non-trovata`), `error_page` = 1187; verificato 404 diretto su `/it/...` e `/...`, radice invariata (301 → `/it`, 200). Dettaglio: una pagina inesistente (`/it/pagina-che-non-esiste`) risponde 301 verso `/it` e poi 200, invece di 404. Causa: `error_page` = `site_start` = 253, la cartella `it`, che contiene `[[!FirstChildRedirect? &responseCode=`301`]]`; MODX serve la 253 come pagina d'errore e questa reindirizza. Intervento minimo, nello sprint e senza costi: pagina semplice "Pagina non trovata" sotto `/it` (template delle pagine interne, nascosta dai menu, non ricercabile, fuori sitemap, con link a home e strutture), `error_page` impostato sul suo id (per contesto se `/en` è un contesto separato); `site_start` resta 253. La versione completa è nella sezione "Fuori piano". Collaudo: `curl -sIL` su `/it/...`, `/...` e `/it/.../` deve dare 404 diretto, senza 301. anniazzurri.it è corretto (404 diretto).
18. **[AA] Titoli H1 mancanti (18)** — home: H1 fisso "RSA e case di riposo in Italia" (testo dell'agenzia) sotto il carosello in `heading-home2`, in produzione il 20/10 (verificato un solo H1: tolto dal contenuto della home un H1 nascosto `visually-hidden` aggiunto in precedenza). Resta la pagina `galleria-fotografica-convegno-anni-azzurri-2025`.: individuare template e pagine senza H1 e correggere nei template.
19. **[AA] Canonical duplicato (7)** — CHIUSA il 19/10: un solo canonical nell'HTML servito su 8 pagine di tipo diverso, assoluto, https, senza www, forma canonica (evidenza nella nota di consegna). Le news non hanno paginazione: plugin `PaginationCanonical` riscritto ma lasciato disattivato.: KOS lo indica come risolto, in attesa di conferma: verifica sul codice sorgente delle pagine e chiusura.
20. **[AA] Ente e percorsi di navigazione (8)** — 19/10 installato e collaudato sullo stage (`anniazzurri/deploy/aa-8.json`): un solo `@graph` per pagina, briciole JSON-LD identiche a quelle visibili e all'esempio della slide 35 (Vico Mercati), link delle briciole visibili a percorso assoluto. Collaudo completo il 19/10: validator.schema.org 0 errori e 0 avvisi; Rich Results Test valido senza problemi (Breadcrumb, Società, Attività locali = nodo Organization). Collegato il dato dello Sportello sociale (525, Service + FAQ, prima non incluso dalla sua head); telefono ente `800 131 851` (senza +39); `image` sull'ente. **IN PRODUZIONE il 20/10**, verificato con `scripts/checks/verifica-rilascio-sprint1.ps1` (tutto OK). Miglioria da proporre a KOS: logo PNG quadrato ≥112 px al posto dello SVG (`aa.org_logo`).: Organization di KOS Care + BreadcrumbList. Slide 34-35 dell'audit: oggi il markup contiene solo la pagina finale; deve includere tutti i livelli Home › Regione › Provincia › Residenza, con `name` = titolo della pagina e `item` = URL canonico. Esempio dell'agenzia per Vico Mercati: "Anni Azzurri" `https://anniazzurri.it/` › "Le RSA in Lombardia" `/rsa-in-lombardia` › "RSA in provincia di Monza e Brianza" `/rsa-in-provincia-di-monza-e-brianza` › "Residenza Anni Azzurri Vico Mercati". Gli URL di AA sono piatti: il percorso va ricostruito dai dati (query B1-B3 in `aa-gerarchia-breadcrumb.sql`), non da `getParentIds`; la funzione `$briciole` di `aaSchema` va adattata. Le briciole visibili devono avere lo stesso percorso.
    - **Origine del markup attuale (19 ottobre):** il footer di AA contiene tre blocchi JSON-LD scritti a mano su tutte le pagine: `Organization` (senza `@id`, senza `legalName`, logo `[[!++site_url]]/assets/logo-anni.svg` con doppia barra), `WebSite` (solo `url`) e `BreadcrumbList` con una sola voce costruita da `[[*pagetitle]]` e `[[++site_url]][[*alias]]`. Le briciole visibili le genera lo snippet `BreadCrumb` (albero MODX, `&exclude=2,4,48,54,55,68,78,85,93,97,98,100,109,156`).
    - **Intervento:** togliere i tre blocchi dal footer e sostituirli con un unico `@graph` emesso da `aaSchema` su tutte le pagine: `WebSite` (`https://anniazzurri.it/#website`, name, publisher → `#organization`, inLanguage), `Organization` completo (`#organization`, legalName, vatID, logo assoluto come ImageObject, `parentOrganization` → `https://kosgroup.com/#organization`, sameAs solo profili social), `BreadcrumbList` (`URL#breadcrumb`, tranne la home) con le stesse regole di `BreadCrumb`: esclusioni in un'impostazione di sistema condivisa (`aa.breadcrumb_exclude`), `pagetitle` per i livelli intermedi, `menutitle` o `pagetitle` per la pagina corrente, URL canonici assoluti. Un solo rilascio per i tre nodi, per non avere duplicati intermedi. Collaudo: confronto automatico briciole visibili / JSON-LD su un campione per template.
    - H1 (18 AA, slide 20): le pagine senza H1 sono la homepage e `galleria-fotografica-convegno-anni-azzurri-2025`; H1 proposti per la home: "RSA e case di riposo in Italia", "RSA Anni Azzurri", "Case di riposo Anni Azzurri", "Anni Azzurri" (da scegliere con KOS).
    - Canonical (7 AA, slide 17): due canonical, uno lato server e uno generato lato client; tenere il server, togliere quello client.
    - **Frammento dell'identificativo delle strutture: `#localbusiness`** (deciso il 20/10 su indicazione dell'agenzia, confermato dalle buone pratiche: nessuna forma prescritta, conta la coerenza). Default di `aaSchema` aggiornato nel repository; in produzione nessun effetto finché non escono i nodi delle strutture (sprint 3).

## Fase 3 — 26-30 ottobre: collaudo e rilascio

21. Collaudo sugli ambienti di prova: validatore schema.org e Rich Results Test, controllo di robots.txt, llms.txt, intestazioni di cache, redirect.
22. Rilascio in produzione (fuori orario di punta, backup prima), svuotamento cache MODX.
23. Nota di consegna dello sprint 1 per Cerved/ProWeb: interventi per voce d'audit, URL da verificare, evidenze (log bot). **Scritta il 20/10** (scheda condivisa «Nota di consegna dello sprint 1», copia in `docs/docx/nota-di-consegna-sprint-1.docx`); resta da approvare il testo di llms.txt.

## Fuori piano, a consuntivo (in attesa di approvazione di KOS)

- **[AA] Ottimizzazione dei profili Google (documento PWC «Local Ottimizzazioni e Linee Guida», 27/10).** Fuori dal
  perimetro delle linee A e B (Local non a perimetro), nessun effetto sulla penale. Analisi: su 30 domande a ChatGPT
  (Milano, Torino, Genova) Anni Azzurri compare in 4, Korian in 24; su Google Maps nessuna struttura AA nei primi 3 in 9
  ricerche (Korian 6), su Bing 2 su 9. Valutazione del 27/10:
  - **da evitare:** parole chiave nei nomi dei profili (vietato dalle regole Google, rischio di sospensione in blocco su
    60 sedi, in alcune proposte sparisce il marchio, contrario alla decisione di luglio di nomi coerenti tra profilo, H1 e
    dato strutturato; «RSA» solo dove la struttura è accreditata); modifiche su tutti i profili insieme; modifiche fatte
    direttamente su Google finché Yext sincronizza (si fanno in Yext);
  - **fattibile:** test della categoria principale «Casa di riposo» su 3-5 residenze di una città per 4-6 settimane, con
    «Casa di cura» secondaria dove ci sono non autosufficienti; categorie secondarie vere; nuove descrizioni dopo
    revisione (niente affermazioni sanitarie, «RSA» solo se accreditata); indirizzi, duplicati e reparti separati (dal
    confronto Google/Yext del 26/10); Bing Places rivendicati e sincronizzati;
  - **da rimandare o rivedere:** misura su ChatGPT da rifare con domande vere e ripetute (metodo della strategia AEO; i
    dati attuali come «prima»); programma recensioni con RetailTune (privacy sanitaria); nessuna modifica ai profili nelle
    due settimane del passaggio Yext → RetailTune; pagine provincia AA (AA-10, sprint 3) come risposta del sito alle
    ricerche per città.
  - Tempi proposti: novembre test di categoria e correzioni (in Yext, con le correzioni di KOS); dicembre misura,
    descrizioni e categorie secondarie; da gennaio recensioni e misura AEO periodica.

- **[KOS] Marchio « | KOS» aggiunto dal template** (proposta del 29/10; **30/10 Danilo: si fa, nel pacchetto degli head KOS con l'import dei title di KOS 21-23, con valutazione a parte; a fine progetto Danilo decide se rientra nel perimetro o va a consuntivo**). Oggi
  il title di kosgroup.com è il longtitle così com'è, con « | KOS» scritto a mano in ogni pagina (dimenticato o doppio
  in alcune, e `seoSchema` deve toglierlo per ricavare i nomi). Intervento: lo snippet comune `titoloPagina` già in uso su
  anniazzurri.it negli head KOS consolidati (`seo.titolo_marchio` = «KOS»), più la pulizia dei longtitle esistenti con
  `aggiorna-campi.php` (backup e ripristino). Da fare insieme all'import dei title di KOS 21-23, così i testi si
  scrivono una volta sola senza suffisso. Stima indicativa mezza giornata, collaudo compreso.
- **[AA] Paginazione delle news** (proposta del 19 ottobre, da quotare). Oggi la pagina News (risorsa 8, template `news`) non ha paginazione: `?page=2` restituisce la stessa pagina, e l'elenco mostra le ultime 256 notizie in un'unica pagina (limite alzato a mano da Danilo man mano che crescono). Motivi: peso e tempi della pagina, manutenzione del limite, scansione. Stima indicativa mezza giornata, collaudo compreso. Nel frattempo, a costo zero: `&limit=`0`` (tutte) per non dover più alzare il numero. Intervento: elenco con `pdoPage` (es. 12 per pagina), link di paginazione HTML veri (`/news/?page=N`, leggibili dai crawler anche se si aggiunge un "carica altri"), canonical di ogni pagina su se stessa e titolo con numero di pagina (plugin `PaginationCanonical` già riscritto nel repository, oggi disattivato), pagine oltre l'ultima in 404, esclusioni `soloStruttura` mantenute. Non avviare prima dell'approvazione.
- **[2 siti] Pagina 404 secondo le buone pratiche** (proposta del 19 ottobre; mail al referente a cura di Danilo; stima indicativa una giornata per i due siti, collaudo compreso). Parte dalla pagina minima del punto 17 bis. Contenuto: status 404 diretto senza redirect, layout del sito, messaggio chiaro e campo di ricerca; link utili per sito (KOS: aree di cura e ricerca strutture; AA: regioni, province, "trova la residenza"); suggerimenti calcolati dall'alias richiesto (snippet in `shared/`); `noindex`, nessun canonical né dato strutturato, esclusa da sitemap e ricerca interna; registro dei 404 (plugin `OnPageNotFound` con URL, referrer e conteggio, oppure evento GA4) per trovare link rotti e redirect da creare. Su anniazzurri.it oggi la pagina d'errore è la home (status corretto, esperienza no). Non avviare prima dell'approvazione.
- **[AA, dopo il progetto: dal 1° gennaio 2027, da decidere] Immagini delle news per schermi ad alta densità** (proposta del 24 ottobre). Oggi la foto della news si prepara a 980×551 (misura di visualizzazione della testata dell'articolo): sugli schermi Retina è meno nitida del possibile. Intervento: foto caricate al doppio (1960×1102, JPG di qualità alta, senza ricompressione esterna); nel template dell'articolo (`interna-articolo`, `albero-dei-ricordi`, `interna-speaker-per-un-giorno`) larghezza massima di visualizzazione fissata a 980 px e `sizes` coerente, così la pagina resta identica e il browser sceglie la variante 2x dal `srcset` (la libreria genera già le varianti fino alla larghezza del file). Da valutare anche per le card dell'elenco e per `og:image` (1200×630 consigliato dai social). Stima indicativa mezza giornata, collaudo compreso; le foto già pubblicate restano a 980 senza effetti negativi. Non avviare prima dell'approvazione.
- **[AA] og:image con immagine di ripiego** (segnalazione dell'agenzia, fuori perimetro e non quotata; fatto sullo stage il 24/10 su richiesta di Danilo). Stessa soluzione già in uso su kosgroup.com: snippet comune `ogImage` (`shared/snippets/ogImage.php`, in cache) che usa l'immagine della pagina solo se il file esiste, altrimenti `assets/img/anni-azzurri-condivisione-social.jpg`, con larghezza, altezza e tipo letti dal file (prima fissi a 980×551 sulle news). 26 head e il template `convegnoAA` (`scripts/og/converti-og-image.py`, pacchetto `anniazzurri/deploy/aa-og-image.json`). Caso emerso: la pagina News (template `news`, head `head-news`) usciva con `og:image` vuoto. In produzione prima del pacchetto markup AA-1/6, che contiene 5 degli stessi head. Il nuovo snippet è compatibile con quello di kosgroup.com: su KOS si sostituisce nel consolidamento degli head. **Deciso il 24/10:** su kosgroup.com lo snippet comune (con dimensioni lette dal file e controllo di esistenza anche per `infoImage`) entra nel consolidamento degli head, non prima.

- **[AA] `/rsa-aperta` e `/rsa-aperta-lombardia` quasi uguali, ciascuna canonica di sé stessa (trovato il 17/11):** unire o
  rendere canonica una sola delle due (il dato strutturato le tratta già come un solo servizio). Stima 0,1.
- **[AA] Script di terzi e font (registrato il 16/11, dal riscontro di Cerved/ProWeb sullo sprint 1: «restano solo le
  segnalazioni relative ai file esterni»).** Fonte: `docs/revisioni/screaming-frog-20261115-aa-generale.md` (voce 3 e
  tabella «Script inutili o doppi»). Interventi: togliere highlight.js (su tutte le pagine, mai usato) e il secondo
  Flickity (unpkg e cdnjs su 57 schede e 41 altre pagine), `defer` sugli altri script, widget Spreaker solo dove serve
  (321 pagine); Open Sans servito dal nostro dominio invece che da `fonts.googleapis.com` (BaseTemplate, recruiting,
  convegnoAA). Non rientrano qui: lo script Knowledge Tags delle schede (già nel perimetro, sprint 3, decisione del 6/11)
  e la ricerca Yext Answers (`yext-scripts`), che si sostituisce con la linea C (prova Vertex, preventivo a parte il
  26/11). Stima indicativa: 0,5 script, 0,3 font. Per kosgroup.com le stesse voci sono la 12 e la 28 delle migliorie del
  15/11.
- **[KOS] Migliorie dalla scansione Screaming Frog del 15/11** (27 interventi, tutti fuori perimetro per decisione di Danilo del 15/11; stima indicativa: alta priorità circa 4 giornate, media circa 12, bassa circa 9): elenco, numeri e dipendenze in `docs/migliorie-kosgroup-20261115.md`. Non avviare prima dell'approvazione.

- **[KOS] Elenco delle residenze Anni Azzurri aggiornato da anniazzurri.it** (proposta di Danilo del 25/11, fuori perimetro, dopo il 4/12). Oggi l'elenco su kosgroup.com (snippet `getRSAStructures`) legge `assets/js/rsa.js`, aggiornato a mano (ultimo il 25/11, dopo la chiusura di Villalba e la vendita di Villa Olga). Intervento: su anniazzurri.it un endpoint JSON in cache con le sole residenze pubblicate e ricercabili (nome, indirizzo, URL canonico, immagine), letto dalle TV della voce 24, cioè la stessa fonte dell'indice della nuova ricerca (linea C) e del feed RetailTune, non dall'HTML delle pagine; su kosgroup.com uno script ripetibile che lo legge, lo controlla (formato, numero minimo di voci, nessun URL di stage) e riscrive `rsa.js` solo se valido, conservando la copia precedente. Lancio pianificato se MODX Cloud lo consente, altrimenti rinnovo dalla cache di MODX al primo accesso dopo la scadenza (una volta al giorno). L'elenco resta HTML generato lato server. Da rivedere insieme: lo snippet `writeCsvRsa` (CSV per Yext con il dominio di sviluppo `7ydxba3m.modx.dev` scritto nel codice), da togliere con la dismissione di Yext se non più usato. Stima indicativa mezza giornata, collaudo compreso.
- **[AA] Chat HubSpot prima del consenso Cookiebot** (segnalato il 9/12, fuori perimetro per decisione di Danilo del 9/12; **dopo l'11/12**, fine delle verifiche di Cerved/ProWeb). Sullo stage di anniazzurri.it, con il banner Cookiebot aperto e nessuna scelta, la chat HubSpot è già attiva (bolla e messaggio di benvenuto). Da verificare in produzione: quali cookie e archiviazioni imposta HubSpot prima del consenso, se il codice di HubSpot è legato alle categorie di Cookiebot (GTM o impostazioni di consenso di HubSpot) e come convive con il test della chat AA-4 (analisi il 19/12). Solo controllo e proposta; nessuna modifica prima dell'approvazione.

- **[KOS] WebP: due difetti di `ImmaginiDifferite` (26/11, dopo l'11/12).** (1) La cache del plugin (`kosseogeo/webp2`) dipende solo dalla data dell'originale: se si rigenerano le varianti senza toccare l'originale, resta il risultato vecchio finché non si svuota a mano. Chiave con la data della variante più grande. (2) Regola del 10%: se la WebP più grande non pesa almeno il 10% in meno dell'originale si scartano TUTTE le varianti, anche quelle piccole che sui telefoni pesano molto meno (news Villa dei Pini e Meyer: JPG 197 KB, WebP 1365 px 188 KB, ma 480 px 28 KB e 800 px 72 KB). Correzione: scartare solo le larghezze che non convengono e usare l'originale come candidato più grande. Nel frattempo: chi ricomprime un originale rigenera anche le varianti (`--varianti` o `--solo-varianti`) e svuota `core/cache/kosseogeo/webp2`.
- **[KOS] Percorsi relativi delle immagini e dei file: pulizia alla fonte** (26/11, dopo l'11/12, facoltativa). Dal 26-27/11 il plugin `PercorsiAssoluti` corregge l'HTML in uscita. Alla fonte restano: valori delle TV immagine senza barra (la sorgente «Filesystem» non viene applicata all'uscita: `scripts/checks/tv-uscita.php`), chunk e template con percorsi scritti a mano, `listingComunicati` con `/` scritto a mano, immagini nei testi TinyMCE. Utile solo se un giorno si toglie `<base href>`. Nel profilo `kos-completa`: ricerca di `href="//` e `src="assets/`.
- **[AA] Landing `/cure-domiciliari-private-milano` (risorsa 537) da mettere in regola, dopo l'11/12** (30/11, dal lavoro extra `aa-tariffa-fisioterapia`): template a sé, senza head del sito. «Ricercabile» e sitemap coerenti (oggi indicizzabile ma fuori sitemap); title di 77 caratteri; Bootstrap Icons in locale invece che da jsdelivr (come AA 12); un `@graph` dalla libreria con il `Service` `#service` di Anni Azzurri a Casa ed eventuale `Offer` con `validFrom`/`validThrough` finché c'è la tariffa.
- ~~**[AA] Pagine OSS regionali nella sitemap**~~ **fatto il 30/11 in eccezione (463 URL, vedi registro)** (30/11, dal controllo della produzione di `aa-lavora-con-noi`): la chiamata `pdoSitemap` della risorsa `sitemap.xml` esclude il template 35 (`oss-landing`), che oggi ospita le 8 pagine `/oss-<regione>` rifatte per la ricerca, oltre alle landing pubblicitarie `ip-pdv`, `ip-pog2`, `ip-con`, `ip-emi`, `ip-marene`, `assunzione-colf-badanti`, `assunzione-assistenti-infermieristici`. Correzione: togliere 35 da `template:NOT IN` e aggiungere quei 7 uri a `uri:NOT IN`. Elemento in verifica fino all'11/12: dopo, salvo eccezione decisa da Danilo. Le pagine sono indicizzabili e raggiungibili da `/lavora-con-noi`, quindi nessun danno nell'attesa.
- **[AA] Fuso orario di PHP e MODX su anniazzurri.it, dopo l'11/12** (30/11): `date_default_timezone_get()` = America/Chicago, il sistema è su CET; le date scritte da MODX (pubblicazione, modifica, pubblicazione programmata) sono 7 ore indietro, e nel JSON-LD escono con `+01:00` (es. `dateModified` della news MUBA). kosgroup.com è corretto. Correzione: `date_timezone` = Europe/Rome nelle impostazioni di sistema (e nel php.ini del cloud se serve), poi controllo di `dateModified`, `<lastmod>` e degli snippet a data (countdown, calendario convegni, `tariffaPeriodo`). Cambia date nel dato strutturato: non durante la verifica. Prova del 1/12 (`scripts/checks/fuso-orario.php`, sola lettura): il fuso viene da `/etc/php.ini` del cloud (`date.timezone = America/Chicago`); `date_timezone` di MODX è vuota, `server_offset_time` 0; sistema e MariaDB su CET; nessuna pubblicazione o scadenza programmata nel futuro. Correzione proposta: `date_timezone` = `Europe/Rome` nelle impostazioni di sistema MODX (MODX la applica all'avvio, anche negli script e nel cron che lo inizializzano), prima sullo stage. **Aggiornamento del 1/12 pomeriggio:** sul sito (web) il fuso è UTC, Chicago vale solo per gli script da riga di comando; il JSON-LD converte già nell'istante giusto e non cambia; `article:published_time` cambia solo forma (stesso istante); `head-albero-ricordi` ha `+0000` scritto nel formato e con Europe/Rome diventerebbe sbagliato di 1-2 ore. Script `scripts/deploy/aa-fuso-orario.php` (impostazione + `%z` al posto del fuso fisso nei chunk, prova, backup, ripristino): **provato sullo stage il 1/12**, tre pagine controllate (JSON-LD e date visibili identici, albero `2026-09-21T10:04:00+0200` = istante corretto). In produzione dal 14/12 (chunk dell'head) con lo stesso comando, poi scalda-cache.
- **[AA] Febbraio 2027: togliere la tariffa della fisioterapia** (snippet `tariffaPeriodo`, 4 chunk, chiamate nel contenuto) con il ripristino `/paas/c0072/backup-kos-seo-geo/20261130-115534-aa-tariffa-fisioterapia/ripristino.json`; il box sparisce da solo dal 1/2.
- **[AA] `/landing/` (risorsa 200) fuori dalle briciole, dopo l'11/12** (richiesta di `aa-lavora-con-noi` del 29/11): le 7 landing `ip-*` e `assunzione-*` avevano «Anni Azzurri › landing › …» nel BreadcrumbList, con `/landing/` che risponde 404. Correzione: `,200` in fondo a `aa.breadcrumb_exclude` (oggi `2,4,48,54,55,68,78,85,93,97,98,100,109,156,561,595`). Provata sullo stage il 1/12: «landing» sparita dalle landing, pagine OSS invariate («Lavora con noi»). In produzione dal 14/12 (cambia il JSON-LD delle 7 landing, fuori sitemap).
- ~~**[KOS] Pagine a freddo: menu in cache e `listaStrutture` con le sole TV usate**~~ **in produzione il 1/12 in eccezione (vedi registro)** (1/12, a consuntivo come KOS 2, con `getMedici`). Profilazione sullo stage (`scripts/checks/profila-pagina.php`): il chunk `menu` (16 chiamate Wayfinder/pdoMenu) costa 340-420 ms e circa 160 istruzioni SQL su ogni pagina dopo ogni svuotamento della cache; nelle pagine di trattamenti e servizi `listaStrutture` costa circa 730 ms perché `getResources` elabora tutte le TV delle strutture. Intervento con `scripts/deploy/kos-menu-in-cache.php` sul contenuto attuale del database (la baseline dei file non coincide al byte): `menu` → `menu-corpo` invariato e snippet `kosMenuInCache` (una versione in cache per le pagine normali e una per ramo con voce attiva, partizione `resource`); `&includeTVList`/`&processTVList` con `indirizzo_struttura,regione`. Prova sullo stage del 1/12: 253 pagine, `listaStrutture` su 38, 0 differenze al byte.
- **[KOS] Altezza della galleria in testa alle schede, dopo l'11/12** (controllo del 1/12 su tutte le 63 schede `/it/centri/` a 390-1920 px): l'altezza segue la proporzione della prima foto. Il Centro Medico Riabilitativo oggi è allineato (prima foto 1200×800); sono più alte (362 px invece di 322 a 1366, 378 invece di 336 a 1920, 275 invece di 244 a 1024) le 8 schede con la prima foto 4:3: Ospedale San Pancrazio, Punto Prelievi Gamma, Punto Prelievi Selemar, Villa dei Pini Firenze, Villa Fastiggi, Villa Margherita Benevento, Villa Rosa, Villa Rosa Diagnostica. Mobile e tablet (390, 768) uguali ovunque. Correzione provata iniettando la regola sulle pagine di produzione: `.gallery-struttura > .gallery-foto:first-child img { aspect-ratio: 3/2; }` (selettore discendente, perché le foto con varianti WebP sono dentro `<picture style="display:contents">` e le regole esistenti `> .gallery-foto > img` non le raggiungono): tutte a 322/336/244, nessun cambiamento sulle schede già 3:2. In `style.css` e `kos.min.css`, con rigenerazione del CSS critico (KOS 15), quindi dopo la verifica.
- ~~**[KOS] Snippet `getMedici` con una sola query per tutte le TV**~~ **in produzione il 1/12 in eccezione, con `getMediciStrutturaOrdered` (vedi registro)** (30/11, a consuntivo come KOS 2): **Pronta il 1/12** (`kosgroup/elements/snippets/getMedici.php`, manifesto `kosgroup/deploy/kos-getmedici-20261201.json`): confronto con `scripts/checks/confronta-snippet.php` su stage e produzione, HTML identico al byte (produzione 69.207 byte, sha1 `201dd2c6…`), da 449 a 4 istruzioni SQL e da 305-326 ms a 3 ms per generare l'elenco. Rilascio dal 14/12 con `installa-elementi.php` (manifesto con `getMedici` e `getMediciStrutturaOrdered`); prima di installare, rilanciare i confronti (i medici cambiano). Confronti validi solo contro lo snippet del database (`scripts/checks/confronta-tag.php` con `kosgroup/dati/confronto/tag-*.html`): il primo confronto del 1/12 tra due file era falsato dagli a capo CRLF che `git archive` aggiunge su Windows (ora normalizzati dagli strumenti). Esito del 1/12 sullo stage contro il database: `getMedici` identico (68.697 byte, da 458 a 4 istruzioni SQL, da 424 a 9 ms); `getMediciStrutturaOrdered` identico su tutte le 64 schede `/it/centri/` (in totale da 10.097 a 618 istruzioni SQL e da 8,7 a 0,5 s). la pagina dei medici (`/it/chi-siamo/qualita-delle-cure/medici`) ha mediana 239 ms ma p75 682 ms, perché dopo ogni svuotamento della cache rigenera l'elenco di circa 170 medici leggendo le TV una a una; stessa tecnica della barra di prenotazione. Circa 110 visite al giorno: non urgente. A metà dicembre, CrUX di novembre: TTFB mobile lento atteso ben sotto il 24% di settembre (con la rilettura dei Core Web Vitals prevista nella nota dello sprint 4).
- **[2 siti] Immagini pesanti non usate: pulizia dopo l'11/12, facoltativa** (29/11, a consuntivo se KOS la vuole). Il controllo del 29/11 ha trovato in produzione molti file oltre 200 KB non usati dalle pagine della sitemap (immagini del vecchio tema in `/assets/img/` e `/dist/assets/`, varianti vecchie in `/assets/cache-img/`). Nessun effetto sull'audit, che pesa solo ciò che le pagine scaricano: si fa per ordine, non per la verifica. Prima di toccarli, cercare ogni nome nel database (contenuti, TV, chunk, template, anche risorse non pubblicate), nei fogli di stile e negli script, nelle pagine fuori sitemap (landing `noindex`, virtual tour) e nei PDF; considerare newsletter MailUp e condivisioni social che puntano a immagini del sito (log di accesso non attivi su MODX Cloud). Spostare, non cancellare: cartella di quarantena fuori dal webroot con script ripetibile e ripristino, cancellazione dopo 30-60 giorni senza segnalazioni. Varianti in `cache-img`: solo dopo la correzione della cache WebP di ImmaginiDifferite (oggi la cache non sa se una variante è stata cancellata). Esclusi i CV di `/assets/doc/cv/`: tema privacy separato, con KOS e il DPO.
- **[KOS] Punto prelievi di San Martino e Centro Medico Riabilitativo: seguiti dopo l'11/12** (27/11, dal lavoro extra `punti-prelievo`, pubblicato il 27/11).
  - Dato strutturato: `Service` «Punto prelievi» con `provider` verso il `#localbusiness` della scheda, `hoursAvailable` lun-ven 7:00-9:30, aggiunto dalla libreria comune (nessun JSON-LD nei contenuti). Nella stessa occasione: ordine stabile delle `Offer` del catalogo TuoTempo (oggi cambia a ogni rigenerazione della cache e sporca i confronti prima/dopo).
  - Le due strutture nell'elenco `/it/strutture/punti-prelievo` (oggi: Biemme, Delta, Gamma, Salus Villalba, Selemar, Villa Azzurra): verificare come è costruito l'elenco prima di toccarlo, cambia il dato strutturato della pagina.
  - Orari dei prelievi nei profili Google: nella tabella delle correzioni per RetailTune (orari speciali o «altri orari» per servizio, se previsti).
  - GTM di kosgroup.com: tag GA4 per `punto_prelievi_impression|click|dismiss` (fuori dal perimetro SEO/GEO, a consuntivo se lo chiede KOS).
  - Cookiebot: dichiarare `kosPuntoPrelieviVisto` (sessionStorage) e `kosPuntoPrelieviStato` (localStorage) come necessari (preferenza di visualizzazione scelta dall'utente) alla prossima scansione.
  - 26/01/2027: togliere lo slide-in con `extra/punti-prelievo/installa.php` (il codice scade da solo, ma resta nel contenuto). Se KOS lo vuole su altre schede, diventa un componente comune.
  - Orari del ritiro referti nel blocco «Orari Poliambulatorio» (8:00-20:00): corretti, riguardano gli esami del poliambulatorio; quelli della sezione riguardano solo i prelievi (Danilo, 27/11). Nessuna modifica a TV `str.*` né al dato strutturato.
  - Da chiedere a KOS (27/11): l'équipe di San Martino nella scheda è più corta dell'elenco del pieghevole (mancano Diabetologo, Fisioterapista, Oculista, Otorinolaringoiatra, Psichiatra, Psicologo, Nutrizionista, Senologo); Dietologia ancora nel widget TuoTempo di San Martino (configurazione TuoTempo, non del sito); autorizzazione sanitaria assente nel pieghevole di Cinisello. La news sui nuovi punti prelievi (non pubblicata, lavoro extra) ha gli orari del ritiro referti invertiti tra Bollate e Cinisello.
- **[KOS] Sincronizzazione video YouTube: punti per il progetto** (10/12, dal lavoro extra `kos-video-youtube`, sviluppo; dettagli nel suo README). (1) **Template `video`**: una riga nuova `[[*videoTrascrizione]]` dopo `[[*content]]`, già scritta anche in `kosgroup/elements/templates/video.html` (pacchetto `kos-ttfb-2`): un rilancio del pacchetto prima dell'installazione dell'extra la porta in produzione senza effetti (TV assente = vuota); la TV `videoTrascrizione` (area di testo) la crea l'extra. (2) **Proposta da decidere qui**: `transcript` nel `VideoObject` di `kosSchema` dalla TV (testo senza HTML), per i motori AI. (3) **Progetto Google Cloud `kos-ricerca`** (linea C ricerca): l'extra vi usa Vertex AI (Gemini, `europe-west8`) e la YouTube Data API con un client OAuth e un account di servizio propri; costi modesti (una chiamata a Gemini per video), da considerare nel budget e negli avvisi del progetto; dati trattati: solo l'audio dei video pubblici di KOS. (4) Chiave YouTube fuori dallo snippet `syncYoutubeVideos` (vedi «Segreti scritti nel codice»). **Aggiornamento 11/12**: le trascrizioni possono passare a Gemini su Vertex con l'indirizzo del video YouTube pubblico (`fileData.fileUri`, uno per richiesta, opzione indicata come «Preview» nella console), senza sottotitoli: in quel caso il client OAuth non serve. Da decidere qui: account di servizio separato per i video (ruolo «Vertex AI User», etichetta `uso=video`) o riuso di quello della barra di ricerca; OAuth dedicato solo se si vogliono i sottotitoli di YouTube o una playlist di esclusione privata. Da verificare alla prima prova se `europe-west8` accetta gli indirizzi YouTube. Stage: 105 bozze create l'11/12 (nessuna pubblicata).
- **[KOS] Mappa «KOS nel mondo» e home con le librerie attuali di Google Maps** (25/11, fuori perimetro, dopo il 4/12). `@googlemaps/markerclusterer` al posto della vecchia MarkerClusterer (copia locale corretta il 25/11), `AdvancedMarkerElement` al posto di `google.maps.Marker` (deprecato dal 21/02/2024), caricamento con `loading=async`; serve un Map ID e lo stile «aubergine» ricreato come stile su cloud nella console Google di KOS. Insieme: tipo `application/manifest+json` per `site.webmanifest`. Stima indicativa mezza giornata, collaudo compreso.

- **[KOS, da fare dopo la voce 24, da valutare se a consuntivo] Pagine delle condizioni come entità mediche** (proposta del 25 ottobre). Oggi la condizione trattata (es. «Disturbi d'ansia») compare nel nodo della struttura come `knowsAbout` → `MedicalCondition` con l'URL della pagina: schema.org non ha una proprietà «condizione trattata» per le strutture. Passo complementare: le pagine di «Servizi e cure» del ramo Psichiatria (12 condizioni) e Riabilitazione (es. Parkinson) diventano `MedicalWebPage` con `about` → `MedicalCondition` (`@id` `{URL}#condition`, già previsto dalla convenzione con `frag_patologia`), nome, eventuali sinonimi (`alternateName`), `possibleTreatment` verso le pagine dei trattamenti e le strutture che la trattano lette al contrario dalle associazioni delle schede (`mentions` o `relevantSpecialty` più l'elenco delle strutture con `@id` `#localbusiness`). Così il legame condizione ↔ struttura è descritto da entrambi i lati, come sul sito. Prerequisiti: associazioni confermate da KOS, tabella `srv.schema` approvata. Stima indicativa mezza giornata nella libreria comune più il collaudo; utile anche ad anniazzurri.it (patologie nelle residenze) con la stessa funzione.

## Dati in BigQuery (`kos-analytics-482819`, località `europe-west3`) — stato al 24 ottobre

| Fonte | Stato |
|---|---|
| GA4 kosgroup.com | attivo dal 30/12/2025 (`analytics_333083624`), giornaliero; contiene anche traffico degli ambienti `*.modx.dev` (da escludere). Esportazione dei dati utente disattivata il 24/10 (non usata da nessuna vista; minimizzazione): le tabelle `pseudonymous_users_*` 30/12/2025-23/10/2026 restano, da decidere se cancellarle |
| GA4 anniazzurri.it | collegamento creato il 24/10: solo eventi, giornaliero, senza dati utente; dati dal giorno successivo |
| Google Ads | attivo (`google_ads_kos`, account 8545219698) |
| Search Console dei due siti | esportazione collettiva già attiva da marzo 2025 verso il progetto dell'agenzia (`import-gsc`, `europe-west6`, una sola esportazione per proprietà): chiesto l'accesso in lettura ai due dataset per una copia giornaliera pianificata in `europe-west3` (`searchconsole_aa`, `searchconsole_kos`). Storico scaricato via API il 27/10 (`scripts/gsc/storico-search-console.py`, client OAuth del progetto, API Search Console abilitata): `searchconsole_aa` e `searchconsole_kos`, 14/6/2025-23/10/2026 (497 giorni; tabelle `storico_site_totali`, `storico_site_impression`, `storico_url_impression`). L'accesso ai dataset dell'agenzia serve per i giorni dal 24/10 in poi |
| Tabelle di corrispondenza | `kos_lookup` (campagne, aree, URL) |

## Rilascio dello sprint 2 (deciso il 24/10)

Danilo vuole chiudere le lavorazioni presto per dedicarsi a RetailTune e alla dismissione di Yext. **Aggiornamento
24/10: l'agenzia sposta la prima verifica (sprint 1) alla settimana 9-14 novembre.** Finestra di rilascio dello sprint 2:
dal 26/10 al 6/11, cioè prima che inizi la verifica, così Cerved/ProWeb controllano lo stato finale. **Da evitare 9-14/11**:
i pacchetti dello sprint 2 toccano elementi consegnati con lo sprint 1 (footer, `head-sportello-sociale`, `convegnoAA`,
`heading-home2`), e la consegna dello sprint 2 del 13/11 cade nella stessa settimana: tutto va pubblicato prima. Prima del
rilascio: esportazione fresca dei contenuti e rigenerazione dei pacchetti; dopo: collaudo visivo e validatori sulle
voci dello sprint 1. Il dato CrUX di novembre rifletterà il rilascio in proporzione ai giorni (evidenza piena a dicembre).
Analisi del consolidamento degli head KOS: `docs/kos-head-consolidamento.md`.
**Deciso il 25/10:** gli head KOS (pronti sullo stage, controllo 0 errori, tempo di risposta invariato) escono nella
finestra da soli; la voce 24 (nodo `#localbusiness`, rimozione dello script Yext e dei JSON-LD delle landing) dopo l'import
delle TV anagrafiche dall'export Yext corretto, previo confronto a tre sito/Yext/profili Google (export Google a cura di
Danilo). Pacchetti `kos-24` (preparazione, spento) e `kos-24-attivazione`; dettaglio in `docs/kos-24.md`.
**26/10:** head KOS **in produzione** (`kos-head`, 14 elementi; controllo in produzione su 65 pagine: 0 errori, 7 avvisi
attesi: description vuota su 2 landing, script Yext sulle 3 schede del campione fino alla voce 24). Calendario
aggiornato: AA libreria e og:image 26/10 sera; AA-17, varianti, markup e modulo di iscrizione 27/10; contenuti AA (dopo
esportazione fresca), alt news, regole web AA, `kos-2-8-documenti` (prima sullo stage) e preparazione `kos-24` 28/10;
29/10 nessun rilascio (consegna sprint 1 il 30/10); voce 24 attivazione 2-6/11.
**26/10 sera:** AA libreria immagini (`aa-1-17-libreria`) e og:image (`aa-og-image`) **in produzione**; verificati og:image
della pagina News (prima vuota, ora immagine di ripiego 1200×630), di una residenza (foto con dimensioni) e il CSS
`kos-seo-geo.css` (200). Misura LCP mobile KOS (65 pagine, `scripts/collaudo/misura-lcp.mjs`): TTFB mediano 396 ms, LCP
oltre 2,5 s su 64 pagine per le immagini (sfondo `bg-pattern.jpg` 218 KB e 2733 px elemento LCP su 31 pagine, immagini
fuori schermo senza caricamento differito, testate sovradimensionate; banner Cookiebot elemento LCP su 11 pagine).
Proposta KOS-2: ottimizzazione dei soli file (50 immagini, 14,4 MB, `kosgroup/dati/kos-2-immagini-pesanti.txt`) con
`ottimizza-immagini.php`; conversione a `<picture>` (73 chunk, 5 template) dopo la verifica di novembre. Sullo stage il 26/10
(14,1 → 5,8 MB, −59%; backup `immagini-20261026-144615`); collaudo visivo stage/produzione a 390 e 1366 px su 65 pagine:
tutte le pagine con immagini sostituite sotto lo 0,5% di pixel diversi (home, storia, management, governance, strutture,
lavorare in KOS, Villa dei Pini); le 12 combinazioni segnalate dipendono da contenuti diversi tra stage e produzione
(privacy più lunga in produzione, probabilmente per la dichiarazione dei cookie di Cookiebot che compare solo sul dominio autorizzato; carosello e mappa). **In produzione il 26/10 sera.** Misura del «dopo»
(stesse 65 pagine, 1 caricamento per pagina, indicativa): LCP mediano mobile 7,8 → 4,3 s (−45%), immagini non WebP
scaricate 73,8 → 37,6 MB; es. «La nostra storia» 16,9 → 8,9 s, home 13,2 → 6,7 s, governance 7-9 → 3,5 s, Prenota
online 5,2 → 2,6 s. Restano lenti: Villa dei Pini Civitanova (21 s: 99 immagini della galleria fuori schermo senza
caricamento differito, foto 01.jpg 210 KB), le pagine con il banner Cookiebot come elemento LCP (11), Settimana del
Cervello. Leve successive: caricamento differito delle immagini fuori schermo e conversione a `<picture>`; studio di
Cookiebot (precaricamento dello script). **Misura completa del 27/10 sera** (3 caricamenti per pagina, mediana): LCP mediano
4,4 s, nessuna pagina peggiorata; 595 caricamenti di immagini fuori schermo senza caricamento differito (circa 13,5 MB, un
terzo dei byte di immagini); `bg-pattern.jpg` (26 KB) ancora elemento LCP su 31 pagine perché sfondo CSS scoperto tardi;
rimasti fuori dal primo giro `sfondo-tit-img-cda.png` 859 KB, `sfondo-tit-img-collegio.png` 847 KB, `sfondo-tit-img.png`
441 KB, `home-img.jpg` 298 KB (LCP di `/it/strutture` e `/it/servizi-e-cure`), banner `chi-siamo/*-banner.jpg` da 2049 px.
Piano KOS-2: **A** secondo giro di ottimizzazione di questi file (28/10); **B** `loading="lazy"` sulle immagini fuori
schermo (gallerie delle strutture, footer, icone) e preload di `bg-pattern` negli head, collaudo sullo stage e produzione
dal 2/11; **C** `<picture>`/WebP con lo snippet comune `immagine` nello sprint 2. **A in produzione il 28/10** (`kosgroup/dati/kos-2-immagini-giro-2.txt`,
`--obiettivo=100`): 29 file, 4,1 → 3,3 MB (−19%; `home-img.jpg` 297 → 188 KB a 818×1080, `intro-pagina-imgs-*` 110 → 18 KB);
corretto in `Immagini.php` il caso di una riduzione più pesante dell'originale (banner da 2049 px: originale tenuto).
Collaudo visivo stage/produzione a 390 e 1366 px: pagine con le immagini cambiate sotto lo 0,15%. Backup
`/paas/c0095/backup-kos-seo-geo/immagini-20261028-050407` (ripristino con `ottimizza-immagini.php /www --ripristina <cartella> --scrivi`). **B pronto il 1/11** (pacchetto `kos-2b-lazy`): plugin comune `ImmaginiDifferite` (OnWebPagePrerender) che aggiunge `loading="lazy" decoding="async"` alle immagini dopo la testata e dopo le prime 3 raster (escluse quelle con loading o fetchpriority già scritti, i caroselli, i pixel di tracciamento) e il preload di `bg-pattern.jpg` solo sulle pagine con un elemento di classe `bg-pattern` (la classe sta nei contenuti, non nei template); `galleryStruttura` con la prima foto in `fetchpriority="high"` e le altre lazy; `fetchpriority` sull'immagine di testata di `informativo` e `tecnologie`. Interruttore `kosseogeo.img_differita` = 0. Collaudo con `scripts/collaudo/conta-lazy.mjs` e `confronta-lcp.mjs`.
**27/10 mattina, AA in produzione:** AA-17 (101 immagini dell'audit, 51,4 → 13,2 MB, −74%), varianti WebP (1.613
immagini, 4.442 larghezze), markup `aa-1-6-markup` (235 elementi), modulo di iscrizione, contenuti (152 risorse) e alt
delle news. Ispezione in produzione (101 pagine, 50 template): 0 sfondi di contenuto, 0 titoli «Guarda di più/meno», un
H1 per pagina salvo la pagina dei risultati Yext (`/cerca`, template `yext-search`, sostituita con la nuova ricerca);
H2 ripetuti dentro la stessa pagina solo su una landing Minerva. Restano immagini senza alt nelle landing RSA e OSS
(da verificare con la voce Alt Text). Ricevuti i contenuti anticipati da mercoledì: la prova li ha trovati tutti
invariati dopo l'esportazione (nessun FERMO). Backup e ripristino: contenuti tabella `modx_site_content_bak_20261027_0210`,
`~/backup-kos-seo-geo/20261027-021007-contenuti`; alt delle news tabella `modx_site_content_bak_20261027_0221`,
`~/backup-kos-seo-geo/20261027-022144-contenuti` (`aggiorna-contenuti.php /www --ripristina <cartella> --scrivi`). Regole web AA in produzione il 27/10 (`aa-icone-apple.conf`,
`aa-3-pdf-redirect.conf` con 97 redirect dei PDF): verificati 301 del PDF rinominato di Villa Pineta, 200 dell'icona
Apple con misura e della home. **KOS-2/KOS-8 documenti in produzione il 27/10** (`kos-2-8-documenti`: cache di `docList` nei 6
chunk, `listLda`; regole web `kos-8-cartelle-documenti.conf`): collaudo sullo stage con gli stessi PDF della produzione
(Villa dei Pini Civitanova 5, storico liste d'attesa Villa San Giuseppe 20, Villa Margherita Benevento 10), cartella di
Villa Sant'Alessandro da 403 a 301 verso la scheda.
**Collaudo KOS-2 B sullo stage (1/11).** Pacchetti `kos-10-article` e `kos-2b-lazy` installati sullo stage. Misura su 20
pagine (mobile, `conta-lazy.mjs` e `misura-lcp.mjs`, produzione contro stage): immagini fuori schermo scaricate al
caricamento 494 → 82, byte di immagini 15,8 → 6,7 MB, LCP mediano 4,5 → 3,3 s (Villa dei Pini Civitanova 21,4 → 8,1 s,
la nostra storia 9,7 → 3,2 s); nessun KO (nessun elemento LCP in lazy, nessuna immagine che non compare). Tre pagine
risultavano più lente dello stesso URL in produzione (visione-valori-missione, cura-delle-persone, news-e-media): prova A/B
sullo stage sulle stesse 5 pagine: con KOS-2 B 5,5 / 4,4 / 3,9 s; senza precaricamento 6,8 / 5,4 / 6,4 s; con il plugin
spento 8,8 / 7,5 / 7,7 s. Il pacchetto migliora ogni pagina rispetto allo stage senza pacchetto: la differenza con la
produzione dipende dall'ambiente (lo stage è più lento sulle stesse pagine), quindi i confronti vanno fatti nello stesso
ambiente. Correzioni dopo il primo giro: precaricamento solo se lo sfondo precede la prima immagine del contenuto; prime 5
foto della galleria con `loading="eager"` (griglia desktop). Script di collaudo: `$env:AUTH` con la sola password e stop
sulle pagine non servite (il primo giro dello stage era stato misurato sulla pagina 401).
**KOS 10 e KOS-2 B in produzione il 1/11 alle 18:53** (backup c0095 `20261101-115310` e `20261101-115318`). KOS 10
verificato dal sito: 399 pagine della sitemap sotto news, approfondimenti, eventi e video, tutte 200, un solo JSON-LD,
234 `Article`, 144 `NewsArticle`, 21 `VideoObject`, nessun campo obbligatorio mancante; 8 articoli senza immagine (validi,
immagine consigliata). Test dei risultati multimediali di Google sullo stage: Articoli, Breadcrumb e Società validi, nessun
avviso. Misura «dopo» di KOS-2 B in produzione (20 pagine, mobile, stesso script e stesse pagine del «prima» delle 16:00):
LCP mediano 4,5 → 2,9 s (−35%), immagini fuori schermo scaricate al caricamento 494 → 82, byte di immagini 15,8 → 6,8 MB;
es. Villa dei Pini Civitanova 21,4 → 8,5 s, la nostra storia 9,7 → 2,8 s, il management 4,0 → 1,5 s, sostenibilità
4,6 → 2,6 s. Da ricontrollare con più misure: cura-delle-persone 2,4 → 3,9 s (l'elemento LCP passa dallo sfondo a una foto)
e news-e-media 2,8 → 3,4 s.

**KOS-2 C (WebP) in produzione il 5/11 alle 17:49** (pacchetto `kosgroup/deploy/kos-2c-webp.json`, commit 8e8a0f1; backup
c0095 `/paas/c0095/backup-kos-seo-geo/20261105-104828/`, ripristino immediato con `kos-2c-webp-spento.json`, che porta
`kosseogeo.img_webp` a 0). Varianti WebP delle immagini di `assets/img` oltre 30 KB, solo WebP (gli originali restano
invariati): 4.768 larghezze, 190 MB in `assets/cache-img`. Il plugin `ImmaginiDifferite` racchiude le `<img>` in
`<picture style="display:contents">` con una `<source>` WebP, e aggiunge la sorgente WebP ai `<picture>` del sito (testate
desktop/mobile); caroselli compresi (`img_webp_caroselli` = 1). Regole dal collaudo visivo sullo stage (40 schermate, stage
contro produzione, WebP acceso e spento): `sizes` uguale alla larghezza del file (le varianti ridotte solo per `img-fluid`,
`w-100` o width/height espliciti), altrimenti cambia l'impaginazione (il management, Villa dei Pini Firenze); niente WebP
se non pesa almeno il 10% in meno del JPG (es. `home-img.jpg`, la prima foto della galleria di Civitanova: 245 KB in WebP
contro 212 in JPG); `picture>source{display:none}` nell'head, perché nei contenitori flex le `<source>` aggiungevano il gap
(+16 px per scheda nel management); regole CSS del tema con «> img» ripetute per «> picture > img»
(`kosseogeo.img_webp_css`). Collaudo finale `kos2c-finale-2`: nessuna differenza dovuta al WebP (restano home, strutture,
Villa dei Pini Civitanova e KOS Academy, diverse già con il WebP spento per contenuti cambiati in produzione). Misura sullo
stage (20 pagine mobile, 4G lenta): byte di immagini 7,1 → 5,7 MB (−20%), non WebP 6,5 → 3,3 MB; LCP mediano 3,7 → 3,4 s,
indicativo (rete di casa variabile). Verifica in produzione: 7 pagine con lo stile e le sorgenti WebP (home 21, Civitanova
52), file WebP 200 `image/webp`, schede del management alte come prima. Misura in produzione dopo KOS-2 C (5/11 alle 20:47, stesse 20
pagine e stesso script della misura «dopo» di KOS-2 B del 1/11): byte di immagini 6,8 → 5,2 MB (−23%), immagini non WebP
2,8 MB; LCP mediano 2,9 → 2,9 s (invariato: su 9 pagine su 20 l'elemento LCP è lo sfondo CSS `bg-pattern.jpg`, già
precaricato con KOS-2 B); TTFB mediano 369 ms. Su adel-chehida l'elemento LCP è il testo del banner Cookiebot (7,5 s, prima
visita senza consenso): il banner arriva tardi perché è caricato da Google Tag Manager; da valutare dopo la consegna
(fuori dalle voci dell'audit). Migliorie per dopo la consegna (stesso perimetro
KOS-2): larghezze ridotte per la galleria delle schede (la prima foto, che è l'LCP, scenderebbe da 212 a 138 KB su
mobile; serve offrire solo le varianti più leggere del JPG e il JPG per gli schermi grandi), `home-img.jpg` ridimensionata.

## Verifica dello sprint 1 prima della consegna (deciso il 28/10)

Per evitare che il controllo di Cerved/ProWeb (9-14/11) trovi mancanze: (1) script di verifica ripetibile
(`scripts/collaudo/verifica-sprint-1.mjs`, lanciato dal PC di Danilo sulla produzione dei due siti) con un controllo per voce
dello sprint 1 su tutte le pagine della sitemap dove possibile, esito superato/non superato con comando e output come
evidenza per la nota di consegna; (2) revisione indipendente: un agente che riceve solo gli audit dell'agenzia e l'output
dello script (non il piano né le nostre conclusioni) e segnala cosa l'agenzia verificherebbe e dove le evidenze non bastano.
Calendario: 29/10 script e revisione; 30/10 correzioni piccole o note esplicite nella consegna; 6/11 seconda esecuzione
prima della verifica.

**Esito del 29/10.** Prima esecuzione (mattina, 1.310 pagine): KOS tutto superato; AA con 4 controlli non superati
(`/news/` con `@id` senza barra, Sportello con due blocchi, 6 pagine con `BreadcrumbList` senza briciole visibili, tag HTML nel
nome di Guido Hassan). Revisione indipendente (agente con i soli audit ed Excel): aggiunti al controllo il DOM renderizzato,
le pagine interne dei domini storici, il refuso «casadicuravillalpini.it» dell'audit, `llms.txt` su www, i bot dell'Excel AA con
tempi ripetuti; da fare a mano Bing Webmaster Tools (controllo scansione) e schermate di Rich Results Test e PageSpeed.
Correzioni in produzione il 29/10 (deroga alla regola del giorno prima della consegna, decisa da Danilo: modifiche piccole e
collaudate): pacchetti `aa-8-correzioni` (aaSchema, briciole visibili su 3 template, Sportello nel grafo) e `aa-20-title`
(titoli senza tag HTML); backup in produzione `~/backup-kos-seo-geo/20261029-050825` (`aa-20-title`) e `20261029-050826` (`aa-8-correzioni`), ripristino con `installa-elementi.php /www <cartella>/ripristino.json --scrivi`, prima il secondo. Seconda esecuzione: tutte le voci superate. Restano: blocco LocalBusiness di Yext nel DOM renderizzato
delle schede struttura (KOS 24 e AA sprint 3; il Rich Results Test su Vico Mercati rileva un solo Breadcrumb), H1 doppi delle
pagine dei convegni AA (lavori extra) e di un evento KOS, due blocchi JSON-LD in un approfondimento KOS. Nota di consegna
aggiornata. Esecuzione del 30/10 (9:35, prima dell'invio): stessi residui; nuovo KO su Residenza San Lorenzo (risorsa 64) senza JSON-LD: cache della pagina scritta alle 03:06:49, due secondi dopo lo svuotamento della cache del rilascio extra aa-news-muba, con l'uscita di `aaSchema` vuota (snippet corretto se eseguito: `scripts/checks/aa-schema-risorsa.php`). Cancellato il file di cache della risorsa, pagina verificata con un solo `@graph` e briciole uguali a quelle visibili. Da fare: controllo delle pagine in cache senza JSON-LD alla fine di ogni installer che svuota la cache. Tolto lo stesso giorno anche il secondo blocco dell'approfondimento KOS «Salute mentale…»: era la TV `schemaJsonLd` del template `informativo` (stampata tra `</head>` e `<body>`), svuotata da Danilo; ora un solo `@graph`. Nel consolidamento degli head KOS: togliere `[[*schemaJsonLd]]` dal template e portare l'eventuale FAQPage nella libreria comune come nodo di pagina. Corretti anche i doppi H1: evento KOS «La gestione della persona con demenza» (H1 del contenuto portato a H2, stessa classe); i 7 convegni AA erano falsi positivi (H1 commentato nel template `interna-menu-form-registrazione`, ignorato dai motori): commento tolto con il pacchetto `aa-18-commenti` (produzione 30/10, backup `20261030-052126`) e script di verifica corretto (H1 e canonical contati senza i commenti HTML). Verifica completa finale del 30/10 alle 11:22 (dopo il rilascio): 48 OK, 2 INFO, 2 KO, cioè solo il blocco Yext nel DOM renderizzato delle schede struttura; 861 + 449 pagine con un solo JSON-LD, un solo canonical e un solo H1. Rapporto conservato da Danilo come contro-prova; nota di consegna aggiornata (data 30/10, paragrafo della verifica). Terza esecuzione il 6/11.

## Title, description e H1 (AA-20, KOS 21-23, sprint 2) — deciso il 27/10

Fonte dei testi: i fogli dell'agenzia. AA: `202607_PWC_AnniAzzurri_Ottimizzazioni_Meta_Tag_v2_Ant.xlsx` (88 URL con
title e description suggeriti; H1 suggeriti non applicati, decisione di luglio). Incongruenze e migliorie si segnalano e
si discutono, non si applicano di nostra iniziativa. Per le voci degli audit senza testo proposto (AA: circa 100 pagine,
soprattutto articoli, segnalate nell'audit di aprile ma fuori dagli 88 URL; KOS: 78 title, 301 description, 20 H1 del
dettaglio di settembre, che non contiene testi suggeriti) prepariamo noi una **proposta da validare** con regole
semplici (accorciare il testo esistente, aggiungere il nome della pagina o della struttura dove manca, distinguere i
duplicati), da mandare all'agenzia con una data di validazione. Prima: stato attuale degli URL degli audit
(`scripts/checks/meta-stato.php`, elenchi in `anniazzurri/dati/aa-20/` e `kosgroup/dati/kos-21-23/`) per separare le voci
già risolte (evidenza per la nota di consegna) e quelle che dipendono dal template (suffissi doppi), da correggere senza
toccare i testi; dati di Search Console degli ultimi 16 mesi in BigQuery (`searchconsole_aa`, `searchconsole_kos`,
scaricati il 27/10 con `scripts/gsc/storico-search-console.py`) come riscontro per le segnalazioni.

**Template AA-20 in produzione il 27/10 sera** (pacchetto `aa-20-title`, snippet comune `titoloPagina` in 26 head e
nel template `convegnoAA`, impostazione `seo.titolo_marchio`): longtitle se compilato, mai un longtitle che è il nome di
una cartella (sulle landing indica la cartella di foto e documenti, quindi `head-landing` lo ignora sempre); marchio
« | Anni Azzurri» una volta sola e non aggiunto se già nel testo; «- MODX Revolution» tolto dalla galleria del convegno.
Anteprima prima del rilascio (`scripts/checks/aa-20-titoli-anteprima.php`): 89 title cambiati su 521 pagine, nessuno
peggiorato; stage e produzione con lo stesso esito. Ripristino: `installa-elementi.php /www
~/backup-kos-seo-geo/20261027-151018/ripristino.json --scrivi`. Da decidere nell'import dei testi (fuori dall'audit):
longtitle «Servizi e cure» su `/la-nostra-equipe`, title di `/ladi`, pagetitle `oss-toscana`, « | KOS» nel longtitle
della news del premio AGIRE. L'import dei testi nei campi longtitle e description deve escludere le landing e i
longtitle che sono nomi di cartella.

**Testi AA-20 in produzione il 28/10** (giro 1, `scripts/deploy/aggiorna-campi.php`, `anniazzurri/dati/aa-20/campi-giro-1.json`):
90 pagine, 83 title dell'agenzia nel longtitle (senza « | Anni Azzurri», aggiunto da `titoloPagina`) e 80 description;
non applicati i 6 title di residenza oltre 65 caratteri (in attesa di una versione più corta dall'agenzia), Villa Olga e la
riga esterna quotalo.it; applicate le 3 correzioni fuori audit approvate il 27/10. Backup: tabella
`modx_site_content_bak_20261028_0526` e `~/backup-kos-seo-geo/20261028-052604-campi` (`aggiorna-campi.php /www --ripristina
<cartella> --scrivi`). Con lo stesso rilascio gli head AA hanno `:esc` su description, og:description e og:title: le virgolette
dritte nel testo chiudevano l'attributo `content` (es. news del premio AGIRE); backup `~/backup-kos-seo-geo/20261028-052652`.
Restano: proposte da validare (circa 90 pagine), i 6 title lunghi, la verifica dell'accreditamento RSA delle residenze con «RSA»
nel title, e in `aaSchema` il `name` della pagina da un longtitle-alias (`/sportello-sociale`), da correggere con la regola
di `titoloPagina` al prossimo rilascio dello snippet.

**AA-20 giro 3 in produzione il 5/11** (`anniazzurri/dati/aa-20/campi-giro-3.json`): i 6 title di residenza oltre 65 caratteri,
riscritti dal progetto e validati da Danilo (nome, «RSA», comune e provincia; il comune resta perché porta la maggior parte dei
clic: Search Console 2026, es. Il Giardino «bagnolo» 374 clic, Villa dei Ciliegi «valsamoggia» 586). Ducale 1, Ducale 2-3 e Villa
Pineta restano con «RSA»: in Emilia-Romagna CRA è il nome regionale delle ex RSA, e le ricerche usano RSA (Ducale 1: 51 clic da
ricerche con «rsa», 0 con «cra»). Verifica dal sito: 6/6 pagine 200, title 53-63 caratteri con il marchio una volta, `name` della
WebPage uguale al longtitle, un solo JSON-LD. Backup: stage tabella `modx_site_content_bak_20261105_0317` e
`/paas/c0025/backup-kos-seo-geo/20261105-031723-campi`; produzione `modx_site_content_bak_20261105_0318` e
`/paas/c0072/backup-kos-seo-geo/20261105-031835-campi` (`aggiorna-campi.php /www --ripristina <cartella> --scrivi`).

**AA-20 giro 4 e KOS-21/22 giro 2 in produzione il 6/11 alle 7:24** (`anniazzurri/dati/aa-20/campi-giro-4.json`,
`kosgroup/dati/kos-21-23/campi-giro-2.json`): title oltre 65 e description oltre 160 caratteri trovati dalla verifica del 5/11
su pagine fuori dagli elenchi dell'audit (news, approfondimenti, eventi), più due correzioni (virgoletta orfana in «Io non sono
il Parkinson», marchio doppio nel welfare) e una description troncata (Poliambulatorio Valdaso). Proposte del progetto validate
da Danilo; 48 pagine AA e 19 KOS. Title lasciati invariati su 6 pagine con molto traffico e posizioni alte, dove il testo
nuovo avrebbe tolto parole delle query principali (Search Console 23/7-23/10): creatinina alta (1.198 clic, «valori»),
vaccino pneumococco (677), legge 104 (327, «novità»), assistenza domiciliare (198), sensi di colpa (129), afasia e disartria KOS
(157); lo Sportello Sociale tiene il title (69 caratteri) perché il longtitle è un alias di cartella. La verifica contava
`&rsquo;` come 7 caratteri: 7 description KOS segnalate erano già entro 160 (script corretto il 5/11). Verifica dal sito:
67/67 pagine con title e description attesi. Backup: tabella `modx_site_content_bak_20261106_0024` su entrambi i siti,
`/paas/c0072/backup-kos-seo-geo/20261106-002403-campi` e `/paas/c0095/backup-kos-seo-geo/20261106-002429-campi`.

**AA-20 giro 2, pagine fuori audit (1/11).** 92 pagine (77 articoli, 15 pagine di sezione) segnalate per title o
description lunghi, mancanti o duplicati, oltre gli URL dell'agenzia. Proposte del 27/10 ricontrollate sul sito il 1/11:
tutte 200, description invariate; 21 title serviti cambiati solo per la regola del suffisso di `titoloPagina` (31/10).
Criteri delle description (buone pratiche SEO/GEO, non solo accorciamento): argomento e soggetto in apertura; nomi propri
(residenza, città, persone, enti) quando presenti nel testo originale, perché sono le entità che motori e assistenti AI
abbinano alle ricerche; frase autonoma che riassume la pagina senza rimandi («Scopri», «Leggi in questo articolo» tolti
in 5 casi); nessun fatto aggiunto rispetto al testo della pagina; 110-140 caratteri, sotto la soglia di troncamento
(audit: massimo 150). 10 description scritte dove mancavano. **Description validate da Danilo il 1/11 (65)**; title (65)
in attesa. Foglio `anniazzurri/dati/aa-20/aa-20-giro-2-2026-11-01.xlsx` (fuori git), generato da
`scripts/docs/aa-20-giro-2.py` con `giro-2-validazione.json`; campi in `anniazzurri/dati/aa-20/campi-giro-2.json`.
Da questo giro `aggiorna-campi.php` conserva `editedon`/`editedby` quando cambiano solo title, description e simili:
la data di modifica (dateModified nel dato strutturato) resta quella dell'ultima modifica del contenuto.
**Description del giro 2 in produzione il 1/11** (stage alle 16:11, produzione alle 16:13): 65 risorse, nessun problema.
Backup produzione: tabella `modx_site_content_bak_20261101_0913` e `/paas/c0072/backup-kos-seo-geo/20261101-091318-campi`
(ripristino: `aggiorna-campi.php /www --ripristina <cartella> --scrivi`). Verifica dal sito: 65/65 pagine 200, description
uguale al testo approvato, og:description allineata, un solo JSON-LD per pagina. **Title del giro 2 (65) validati da Danilo il 1/11** con gli stessi criteri. Eccezione: risorsa 367
`/alloggi-protetti`, il cui testo KOS ha chiesto di aggiornare (Anni Azzurri Senior Living, sette bilocali per anziani
autosufficienti accanto alla RSA San Sisto 2): sul template `rsa` il longtitle è un alias di cartella, quindi il title viene
dal pagetitle, che diventa «Appartamenti per anziani autosufficienti a Bergamo» (title servito di 65 caratteri, anche H1
e briciole); description di 150 caratteri che apre con il nome del servizio «Anni Azzurri Senior Living». Scelta dai dati di
Search Console (giu. 2025-ott. 2026, anniazzurri.it): «appartamenti / mini appartamenti per anziani autosufficienti» circa
31.400 impressioni, «senior living» circa 4.600 (339 «senior living bergamo»), «alloggi protetti» circa 5.500, «soluzioni
abitative» 92. Nessun nodo struttura oggi sulla pagina: con le schede AA (sprint 3) sarà
`LocalBusiness` (soluzione abitativa non sanitaria, convenzione del progetto).
**In produzione il 1/11 (16:50)**: title del giro 2 (65) e testi della 367; poi alias della 367 da `alloggi-protetti` a
`appartamenti-anziani-bergamo` (scelto dai dati di Search Console: l'indirizzo generico «soluzioni-abitative-per-la-terza-eta»
non è cercato e non dice dove), con foto di testata e cartella dei documenti copiate col nuovo nome (il template `rsa` le
legge da `[[*alias]]`), chunk `cdsList` aggiornato (pacchetto `aa-senior-living`) e due 301 nelle regole web
(`anniazzurri/files/web-rules/aa-senior-living.conf`). Verifica dal sito: 65/65 title attesi e un solo JSON-LD; nuova pagina
200 con title, H1, description, canonical, og:url, og:image e briciole nuove, @id con il nuovo indirizzo; vecchio indirizzo e
vecchio PDF in 301; carta degli alloggi indicizzabile (nessun X-Robots-Tag). La sitemap (pdoSitemap in cache per un'ora) si
aggiorna da sola. Da fare tra qualche giorno: togliere dal server `assets/img/rsa/alloggi-protetti.jpg` e la cartella
`assets/doc/strutture/alloggi-protetti/` (i 301 restano); aggiornare l'eccezione della sezione PDF al nuovo percorso alla
prossima rigenerazione.

**KOS 21-23 in produzione il 3/11.** Decisione di Danilo del 3/11: proposte validate dal progetto con gli stessi criteri
SEO/GEO di AA-20 giro 2 (l'audit di settembre non contiene testi suggeriti); KOS e agenzia ricevono l'esito, non una
richiesta di validazione. Prima dell'import: le 10 proposte segnate «da verificare» lette sulle pagine in produzione (6
corrette perché nate da metadati sbagliati: L.A.M.P.O., OSSigeno puro di Anni Azzurri, simbolo OSS 2025 «Nazionale»,
ambulatorio cardio-metabolico, riabilitazione urologica senza diatermia, Fiocchetto Lilla con le tre strutture) e le 89
description dei medici confrontate con le schede (specializzazione, struttura, aree di interesse; corretta Sofia Fortuna).
Decisi da Danilo: introtext della riabilitazione cardiologica corretto (era il sommario di un altro articolo); pagina dei
tirocini 2023 (risorsa 482, annuncio scaduto con email personale) tolta da «Ricercabile», quindi dalla sitemap; il noindex
arriva con il consolidamento degli head KOS (`head-informativo` non stampa il meta robots, la TV `noindex` vale solo per il
template 6). Import: 339 risorse (310 description, 82 title con « | KOS» nel longtitle, 4 pagetitle, 1 introtext).
Correzioni emerse dal collaudo: `aggiorna-campi.php` non blocca più il longtitle usato solo come titolo negli head
(`<title>`, og:title); la home inglese servita da `/en` è la risorsa 990 (uri `en`), non la cartella 385 (uri `en/`,
senza template) abbinata dal CSV del 27/10 (`scripts/checks/home-contesti.php`; sullo stage 385 riportata com'era).
Stage: backup tabella `modx_site_content_bak_20261103_0352` e `/paas/c0044/backup-kos-seo-geo/20261103-035219-campi`.
Produzione (3/11, 13:03): backup tabella `modx_site_content_bak_20261103_0503` e `/paas/c0095/backup-kos-seo-geo/20261103-050302-campi` (ripristino: `aggiorna-campi.php /www --ripristina <cartella> --scrivi`). Verifica dal sito servito con `scripts/collaudo/verifica-meta.mjs`
(stesso file JSON dell'import): stage e produzione 339/339 pagine 200, 82/82 title, 310/310 description, 4/4 H1 e ultima voce
del `BreadcrumbList`, introtext presente, un solo « | KOS» nel title su tutte (esiti in `scripts/collaudo/kos2123-*`, sul PC
di Danilo). H1 scritti nel contenuto (5, non 9: elenco nel foglio delle proposte) modificati a mano da Danilo in produzione il 5/11 e
verificati dal sito (un solo H1, 200, un solo JSON-LD): 37 «Formazione KOS Academy», 513 «Informativa sulla privacy», 24 «Le
residenze per anziani del Gruppo KOS», 234 «Villa Margherita Vicenza - Psichiatria», 233 «Villa Margherita Vicenza -
Riabilitazione» (forma breve decisa da Danilo: la categoria è già nella riga sotto il titolo). Resta la mail di esito a KOS e all'agenzia.

## Dismissione di Yext Knowledge Tags dalle schede e sprint 3 (deciso il 6/11)

**Decisione di Danilo (6/11):** lo script Yext Knowledge Tags si toglie dalle schede struttura dei due siti appena i dati
dell'export Yext del 6/11 sono importati nelle TV anagrafiche, senza aspettare RetailTune. Accettata la perdita delle
statistiche Knowledge Tags. Restano Yext Answers (ricerca su home e strutture, finché non c'è il sostituto) e la
sincronizzazione Yext verso Google, Bing e Apple (fino al passaggio a RetailTune). Dalla dismissione i contatti del sito si
aggiornano sulle TV dal manager (e in Yext per i profili), finché la sincronizzazione RetailTune non aggiorna le TV.

**Stato del 6/11.** Export Yext del 6/11 uguale a quello del 25/10 entità per entità (in più `POLOVEIO`, Poliambulatorio
Parco di Veio; Fisioclinics segnata chiusa): le correzioni in Yext dei punti aperti del 2/11 non sono state fatte (54
entità con la CTA verso lo stage `modx.dev`, indirizzi abbreviati, orari 7/7 sulle residenze). TV dall'export
(`scripts/yext/strutture-in-tv.py`, ora valido anche per anniazzurri.it): 58 schede KOS
(`kosgroup/dati/voce-24/strutture-yext-2026-11-06.json`) e 57 residenze AA (`anniazzurri/dati/schede/`, La Margherita
esclusa: chiusa ma aperta in Yext; residenze `MedicalBusiness`+`MedicalOrganization` con `Geriatric`, Villa Pineta senza
tipologia né email in Yext). Confronto con le schede KOS pubblicate: 56/58 con telefono, email e CAP uguali; diversi
Punto Prelievi Salus Villalba (telefono 0733 184841 sul sito, 0733 1930310 in Yext) e Punto Prelievi Selemar (email
selemar@ sul sito, polodiagnosticourbino@ in Yext). Su anniazzurri.it il box contatti mostra già i dati Yext.

**Verifica del 6/11:** il `sameAs` YouTube dell'ente KOS esce codificato in entità HTML dal plugin ObfuscateEmail
(«www.youtube.com/@KOSGroupIT» scambiato per un'email), quindi non è un URL valido; correzione nella libreria comune
(«@» degli indirizzi scritta `\u0040`, commit 8f1b648), in produzione con KOS 24.

**KOS 24 in produzione il 6/11 (anticipato rispetto alla sequenza del mattino):** stage e produzione tra le 9:40 e le
10:25 con `kos-24.json` (libreria con la correzione del `sameAs`), TV delle 58 schede (832 valori) e delle 5 landing
(10 valori), `kos-24-attivazione.json`. Collaudo `scripts/collaudo/collaudo-kos-24.mjs`: 63/63 OK su stage e produzione.
Verifica generale KOS delle 10:43: OK 38, INFO 6, ATTENZIONE 1 (title di afasia/disartria lasciato apposta), 0 KO; i 2 KO
del 5/11 (rendering Yext, secondo JSON-LD sulle schede) chiusi; 865/865 pagine con un solo JSON-LD. Evidenze in
`docs/evidenze/kos-24-20261106/`. Su kosgroup.com Yext Knowledge Tags è dismesso.

**Sequenza:**
- 9/11: AA, TV anagrafiche e box contatti lato server sullo stage.
- 13/11: KOS 24 e correzione del `sameAs` nella nota dello sprint 2.
- Dal 16/11: AA in produzione (schede 2, 5, 11, 21, pagine provincia AA 10): `aaSchema` è in verifica 9-14/11.
- **Aggiornamento 10/11: lo sprint 3 si consegna venerdì 13/11** (deciso da Danilo): verifiche la mattina del 13 (collaudi AA 57, KOS 150 e 63, verifica generale, revisione indipendente), poi nota di consegna e invio; bozza della nota l'11-12/11, nessun rilascio il 12/11. Nella nota: AA-4 con le prime misure reali (CLS p75 desktop home 0,157 → 0,096 il 9/11), KOS-11 Villa Margherita Vicenza e Argentieri in attesa di KOS, chat HubSpot a carico di KOS.
- Sprint 3 (consegna 27/11): alt KOS 7 e AA 9 (proposte dal 9/11, in produzione 12-13/11, solo contenuti), AA 4
  stabilità visiva (misura e correzione sullo stage, rilascio 23-26/11), KOS 11 medici (parte tecnica sullo stage, dati da
  IT/TuoTempo entro il 20/11, da sollecitare), verifica completa il 26/11. KOS 10 già in produzione dal 1/11.

**Schede residenza AA sullo stage (8/11, sprint 3, voci AA-2/5/11/21).** Pacchetti `anniazzurri/deploy/aa-schede.json`
(18 TV `str.*` sul template `rsa`, fax compreso; snippet `aaContatto`; `aaSchema` con il nodo `#localbusiness`) e
`aa-schede-attivazione.json` (`aa.struttura_attiva` = 1; `contactBox` e le varianti di Rezzato, Casteldonino, San Lorenzo,
Villaggio San Francesco con i dati dal server; script Yext tolto da `head-rsa`). TV da
`anniazzurri/dati/schede/strutture-yext-2026-11-06.json` (`strutture-in-tv.py --fax --correzioni`), markup Yext nei
contenuti convertito con `scripts/deploy/aa-yext-contenuti.php` (circa 40 pagine). Email della residenza tra i marcatori
`<!-- emo-exclude -->` (EMO offusca anche `&#64;`), email del direttore ancora offuscata. Collaudo
`collaudo-kos-24.mjs --sito=aa`: 57/57 OK. Confronto Yext/sito (fotografia `scripts/checks/aa-schede-anagrafica.php`):
email `@sstefano.it` → `@anniazzurri.it` (Dorica, Santa Maria in Chienti, confermato da Danilo), indirizzi di Conero,
Dorica e Santa Maria scritti per esteso, Villa Pineta come residenza; da confermare con KOS il 9/11: email di Abitare il
Tempo, San Martino, Casa Serena, San Faustino; telefoni di Navigli (02 833051 / 02 803051), Villa Pineta e Santa Maria in
Chienti; email di Villa Pineta. Produzione dal 16/11 (dopo la verifica dello sprint 1 su `aaSchema` e `head-rsa`).
Risposte di KOS del 9/11: Villa Pineta 0536 18031 e anziani.villapineta@kosgroup.com (TV aggiornate sullo stage il 9/11,
pacchetto `anniazzurri/dati/schede/contatti-kos-2026-11-09.json`); le altre residenze restano con i dati del sito.

**Orari multipli e orari di visita (proposta del 10/11, AA-21 e linea C).** Sulle 58 schede KOS, 15 hanno la sezione
«Orari» e 8 più di un blocco (Villa dei Pini Civitanova 4: accettazione, accettazione prelievi, ufficio informazioni,
ritiro referti; Cardinal Ferrari, Poliambulatorio Santo Stefano e i 5 punti prelievo 2); su anniazzurri.it nessuna
residenza indica orari di visita, che sono però cercati (112 ricerche sul sito, 35 formulazioni). Proposta:
- RetailTune prevede un blocco di orari principale più fino a tre aggiuntivi, ciascuno con etichetta e testo libero
  (es. «Su appuntamento»); esempio peggiore: Villa dei Pini Civitanova;
- gli orari arrivano da RetailTune via API e finiscono nelle TV della scheda (`str.orari` principale, nuove TV per i
  blocchi aggiuntivi, es. `str.orari_visite`): una sola fonte per widget, pagina, profilo Google e dato strutturato;
- nella pagina, lato server: blocchi con etichetta nel riquadro contatti («Accoglienza e informazioni», «Visite») e
  domanda frequente «Quali sono gli orari di visita?» generata dalla stessa TV (leggibile dalla ricerca del sito, da
  Google e dai motori AI, a differenza del widget);
- nel dato strutturato solo l'orario principale (`openingHoursSpecification`); eventuali reparti con orari propri in
  seguito come `#department`.
Dati da raccogliere con KOS nella giornata di lavoro in presenza del 19/11: per ogni struttura orario principale
(accoglienza e informazioni) ed eventuali orari di visita, prelievi e ritiro referti; chi li aggiorna.
Aggiornamento 10/11: RetailTune gestisce gli orari aggiuntivi come attributi personalizzati (il blocco istituzionale
resta quello per Google); proposta di chiavi `orari_N_etichetta` / `orari_N_testo` (N 2-4) più `orari_1_etichetta` per
il blocco principale, da confermare in call il 13/11. Nell'integrazione: snippet comune (`shared/`) che genera il box
«Orari» delle schede dalle TV (blocco principale strutturato con gli orari speciali, blocchi aggiuntivi in testo); il box
oggi è scritto a mano nel contenuto di 15 schede KOS e va tolto con uno script con backup.

**Pagine provincia AA (AA-10, stage 8/11).** `aaSchema` emette sulle pagine con template `provincia` un `ItemList`
(`{URL}#itemlist`, mainEntity della pagina) delle residenze figlie, nel formato del carosello di attività locali di
Google (beta, solo SEE): voci `MedicalBusiness` con un solo tipo, `name`, `url`, `image` (anche dalla galleria della
scheda), `priceRange` breve («Da 108,50 €», sotto i 12 caratteri). Rich Results Test su Genova: 15 elementi validi; il
test non ha una voce «Caroselli» per questa beta. `priceRange` presente sulle 24 schede che indicano la retta: le altre 33
non riportano importi (verifica sulle pagine di produzione dell'8/11), l'avviso non critico resta. Da scrivere nella nota
dello sprint 3: markup conforme al carosello, comparsa non garantita; l'ente Anni Azzurri compare sempre tra le «Attività
locali» del test (comportamento di Google, anche sulla home in produzione). Produzione con le schede dal 16/11.

**Tag MODX dentro commenti HTML (AA-2, KOS-2), in produzione l'8/11.** Pacchetti `aa-2-commenti` (`header-209`:
`[[!switchCta-landing-badante]]` non in cache; `footer-rsa-landing`, `footer-ap-landing`: `[[$tariffa-agevolata-landing]]`)
e `kos-2-commenti` (`box-info-check-up-prevenzione`, `box-info-checkup`: `[[$kosplayer-banner-small]]`), disattivati con
`[[- ]]`. Verifica: pagine 200, nessun commento con tag o markup nel sorgente (landing 209 AA, tre pagine check-up KOS).
`commenti-modx.php` sulle 14 pagine provincia: 0 pagine, già pulite (verificato anche in produzione).

**Sprint 3 in produzione l'8/11 sera** (anticipato: la verifica di Cerved/ProWeb sugli elementi dello sprint 2 parte il
9/11, quindi trova già lo stato definitivo). Snapshot MODX Cloud dei due cloud prima del rilascio; script
`rilascio-20261116.sh` (prova di ogni passo prima della scrittura). AA: TV `str.*`, `aaContatto`, `aaSchema` (schede e
pagine provincia), import delle TV, conversione del markup Yext in 37 schede, attivazione, CSS AA-4, gallerie delle news;
collaudo 57/57; controllo con Claude in Chrome di Genova (ItemList di 6 voci) e Rezzato. KOS: `kos-11` e `kos-7-alt`;
collaudo professionisti 150/150 (91 `IndividualPhysician`, 59 `Person`) e schede/landing 63/63; testi alternativi
verificati (galleria, banner dei check-up, testate, elenchi). Testi alternativi nei contenuti dei due siti e TV `modale`
KOS in produzione nello stesso pomeriggio. Evidenze in `docs/evidenze/sprint3-20261108/`. Restano: correzioni di
email e telefoni AA dalle risposte di KOS (solo TV, `imposta-tv.php`), nodo di Villa Margherita Vicenza, riallineamento
degli stage dalla produzione, nota di consegna dello sprint 3.

**AA 4 stabilità visiva, misura e correzione l'8/11** (dettaglio in `docs/aa-4.md`): dati reali dal tag Web Vitals
(dal 1/11): CLS p75 desktop 0,157 sulla home, 0,077 sulle altre pagine; mobile 0. Cause: sulla home i caroselli Flickity
impilati prima dell'avvio e la barra di ricerca Yext (0,236 a 575 ms, è lo spostamento del video dell'agenzia); su tutte le
pagine desktop l'apertura automatica della chat HubSpot dopo circa 10 s (85% delle visite sopra 0,1 fuori dalla home).
Correzione CSS nel pacchetto `aa-4-cls` (verificata al pixel a 1366 e 390 px). La chat è un'impostazione di HubSpot: da
proporre a KOS.

**KOS 11 professionisti, parte tecnica pronta l'8/11** (dettaglio in `docs/kos-11.md`): nella libreria comune, sulle 150
pagine pubblicate del template `medici`, `IndividualPhysician` `#medico` (specialità dal ruolo, `address` e
`practicesAt` della sede con scheda) per i medici, `Person` `#person` (`jobTitle`, `worksFor`) per gli altri
professionisti e per i medici senza una sede con scheda. Classificazione al 29/10: 100 medici, 50 altri professionisti.
Pacchetto `kos-11` sullo stage l'8/11: collaudo 150/150 (91 `IndividualPhysician`, 59 `Person`), Rich Results Test valido
su Stefano Albanelli (solo `priceRange` facoltativo). Da decidere con KOS il nodo di Villa Margherita Vicenza (233: 7 medici
ora `Person`, 29 professionisti in tutto). Produzione dopo la
verifica dello sprint 2 (dal 16/11). I dati IT/TuoTempo servono solo per l'abbinamento alle risorse di prenotazione.

## Sostituzione della ricerca Yext (linea C, deciso il 27/10)

Analisi nella chat «Sostituzione barra di ricerca Yext» (26/10): Yext Answers su entrambi i siti (KOS circa 2.150
ricerche al mese, AA 53); scelta tra **Meilisearch** e **Vertex AI Search** con una prova comparativa sulle query reali
dei CSV a 12 mesi. Il lavoro resta nel progetto (cartella `docs/ricerca/` e script nel repository); la prova si svolge
nella chat dedicata. Integrazioni decise il 27/10: terza variante Meilisearch con embedding Google in regione EU (per le
frasi di AA); chiave Meilisearch limitata agli indici della prova e con scadenza, progetto Google Cloud dedicato da
cancellare a fine prova; strutture indicizzate dalle TV della voce 24 dopo l'import (non da `strutture.txt`, non
aggiornato); query ripulite da email, numeri e frasi personali prima dell'invio ai servizi esterni. La prova non tocca i
siti: può svolgersi anche durante la verifica dell'agenzia.

| Quando | Attività | Da Danilo |
|---|---|---|
| 29-30/10 | Preparazione senza credenziali: set di query ripulito con risultati attesi, comuni → coordinate, sinonimi, esportazione dei contenuti in sola lettura | — |
| 2/11 | Creazione degli account (Meilisearch quel giorno: prova gratuita di 14 giorni) | Account Meilisearch (Parigi o Francoforte), progetto Google Cloud dedicato |
| 3-6/11 | Indicizzazione dopo l'import della voce 24, primo giro automatico, pagina di confronto affiancato | 30 minuti di giudizio |
| 9-13/11 | Messa a punto alla pari, secondo giro, giudizio umano sulle frasi AA | Un'ora di giudizio |
| 16/11 | Rapporto e decisione (scade la prova Meilisearch) | Decisione |

Sviluppo dal 17-18/11 (5-8 settimane): metà gennaio senza margine rispetto alla scadenza Yext di fine gennaio. Da
chiedere subito a Yext il costo di una proroga di 1-2 mesi per la sola ricerca, da usare solo se serve.

## Da verificare lunedì 26 ottobre (emerso dal collaudo del 24/10)

- **[AA] Pagina `/melograno-argento-vivo` (risorsa 489)**: copia della scheda Melograno (risorsa 35) con in più un box sul servizio Argento Vivo; pubblicata e ricercabile, stesso title e H1 della scheda, nessun link interno. Danilo chiede ai responsabili se era una pagina da pubblicare (box da portare nella scheda vera) o una prova abbandonata. Se prova: non pubblicata o eliminata, 301 verso `/residenza-anni-azzurri-melograno` nelle regole web (`location = /melograno-argento-vivo`), chunk `melograno-argento-vivo` e `comfort-melograno-argento-vivo` inutilizzati. Controllare anche se la residenza compare due volte negli elenchi per regione e provincia. Foto del direttore mancante già sistemata il 24/10 (copia di `dir-residenza-anni-azzurri-melograno.jpg`).
- **[AA] Direttori con nomi diversi tra scheda e landing** (7 residenze: Il Giardino, Mestre, Parco Sempione, Sant'Anna, Sant'Ambrogio, Santena, Tonengo) e «Direttore» al posto di «Direttrice» (Campi Bisenzio, Beato Angelico, Santa Maria in Chienti, San Rocco): da segnalare a KOS; dopo la correzione si rigenera il pacchetto dei contenuti e l'alt delle foto si allinea.
- **[AA] Link a PDF rotti nel sito (AA-3, scansione del 24/10)**: questionari di ammissione ASL-MB socio-anagrafico e sanitario (pagina Documentazione, risorsa 167), Carta dei servizi di La Margherita (chunk `cdsList`), informativa privacy del modulo `registrationFormKAfree` (`/assets/files/formazione/informativa-convegni-Kos-Care.pdf`; verificare se il modulo è ancora in uso e quale informativa usare: il modulo attuale `ecmIscrizione` usa `/assets/doc/KOS-Care_GDPR_Informativa.pdf`). Chiedere i documenti alle strutture o togliere i link.
- **[2 siti] Traffico degli ambienti di sviluppo in GA4** (BigQuery, 24/10): eventi da 7 host `*.modx.dev` da gennaio, perché le copie dei siti contengono lo stesso Tag Manager. Condizione «Page Hostname» sui tag di misura nei contenitori GTM dei due siti (lasciare `app.tuotempo.com`, prenotazioni); nelle analisi BigQuery escludere gli host `modx.dev`. **25/10:** confermato da Danilo; anche il 24/10 GA4 AA ha 80 eventi dallo stage `tcm7b0i8.modx.dev` (collaudi). Metodo: in ciascun contenitore attivare la variabile «Page Hostname», creare l'attivatore di blocco «Escludi ambienti di sviluppo» (Evento personalizzato, nome evento `.*` come espressione regolare, condizione Page Hostname corrisponde a `\.modx\.dev$`) e aggiungerlo come eccezione a tutti i tag di misura e marketing (tag Google GA4, eventi GA4, Google Ads, altri pixel); verifica in Anteprima sullo stage e sulla produzione, poi pubblicazione. `ossigenopuro.anniazzurri.it` (minisito per gli OSS, moduli di contatto e invio CV) usa lo stesso contenitore AA ed è traffico valido: si tiene, distinto per host nelle analisi.
- **[KOS] `7ydxba3m.modx.dev` = indirizzo tecnico MODX Cloud della produzione kosgroup.com**, raggiungibile e visitato dai crawler (2.089 utenti in GA4 da gennaio): **risolto il 24/10** con un 301 verso `https://kosgroup.com$request_uri` all'inizio delle regole web di produzione (in `kosgroup/files/web-rules/web-rules.conf`). Indirizzo tecnico AA (`z6naauhv.modx.dev`): già reindirizzato a `anniazzurri.it` dalla regola generica sugli host (verificato il 24/10). Da fare: verificare chi usa gli altri cloud di sviluppo con traffico in GA4 (`c28rmnd0`, `2q20ekw7`, `h94ms727`, `lussyiah`, `nnzdgwzr`) e proteggerli con password o spegnerli.
- **[AA] Widget di accessibilità e chat su `/azzurramente`** (solo in produzione): coprono il titolo «Cos'è AzzurraMente»; da segnalare a chi gestisce i widget.

## Indicazioni dalla strategia AEO/GEO (22 ottobre, `claude/strategia-aeo-geo.md`)

Dentro il perimetro, da applicare negli sprint:
- **Tipo delle residenze**: `NursingHome` non esiste su schema.org (verificato su 30.1). **Deciso il 29/10** (vedi sotto): `["MedicalBusiness", "MedicalOrganization"]` con `Geriatric`.
- **Medici KOS (voce 11, sprint 3)**: `IndividualPhysician` con `practicesAt` verso il `#localbusiness` della struttura.
- **Collaudo di ogni sprint**: controllare anche la pagina servita senza consenso Cookiebot (testi, contatti, dato strutturato presenti); un solo `@graph` valido, H1, canonical, sitemap su un campione per template (estendere `verifica-rilascio-*.ps1`).
- **Title e description AA (voce 20, sprint 2)**: prima dell'import, controllare in Search Console la ripartizione delle query tra «RSA», «casa di riposo», «residenza per anziani» e usare i termini più cercati; testi generati o importati sempre rivisti.
- **Schede struttura (sprint 2 KOS, sprint 3 AA)**: togliere lo script Yext che inietta il dato; le schede devono differire nella sostanza (servizi, nuclei, contatti), non solo nel nome.
- **Articoli (voce 10 KOS, sprint 3)**: `MedicalWebPage` con `lastReviewed`/`reviewedBy` solo dove c'è un revisore reale; autore = ente finché KOS non ha firme; data visibile coerente con `dateModified`.
- **FAQ**: il risultato FAQ di Google non è più mostrato (maggio 2026): FAQ come testo visibile, markup facoltativo.

Fuori perimetro, da proporre (non nei documenti condivisi): baseline di misura entro fine novembre (Search Console, Bing AI Performance, canale AI in GA4, set di prompt ripetuti), IndexNow alla pubblicazione, domanda «come ci ha conosciuto?» nei moduli, profili Google dopo RetailTune (vedi analisi del documento PWC Local del 22/10: niente parole chiave nei nomi; test di categoria su un campione; programma recensioni).

## Decisioni dall'analisi multi-sede (29/10, chat «Grafo dati strutturati KOS»)

La gestione strategica resta in questo progetto; la chat «Grafo dati strutturati KOS» è operativa per lo stadio 7
(schede Google) e la sua specifica rimanda a `docs/kos-24.md` e alle convenzioni del `CLAUDE.md` per il dato
strutturato, senza ridefinirlo. Le scelte di modellazione le decide il progetto in base a schema.org e Google; quando la
forma differisce dall'esempio dell'audit, la nota di consegna lo motiva in una riga con la fonte.

Decise, nel perimetro:
1. **Valore del grafo** (posizione verso KOS e agenzia): il dato strutturato non serve a comparire nelle risposte AI di
   Google (guida Google del 16/09/2026); serve ai risultati arricchiti e al pannello informativo (documentato), alla
   coerenza tra sito, schede Google e directory e alla qualità dei dati (verificabile da noi). Plausibile ma non
   dimostrato per gli altri motori AI; da non promettere: presenza in AI Overview «grazie allo schema», percentuali di
   traffico AI, punteggi di visibilità AI.
2. **Residenze AA (sprint 3)**: `["MedicalBusiness", "MedicalOrganization"]` con `medicalSpecialty` `Geriatric`;
   `LocalBusiness` solo per unità socio-assistenziali pure (alloggi protetti, casa di riposo). Verifica del 29/10
   sulle carte dei servizi (`scripts/checks/aa-carte-servizi.php`, tabella in
   `anniazzurri/dati/accreditamento-residenze-2026-10-29.xlsx`): tutte le 57 residenze aperte sono autorizzate come unità
   socio-sanitarie (RSA, CRA, Residenza Protetta), quindi il tipo è lo stesso per tutte; l'accreditamento (31 sì,
   7 parziale, 2 in corso, 1 no, 16 non esplicito nella carta, su 57 pagine) non cambia il tipo. Nota di consegna: l'audit
   (slide 30) chiede un LocalBusiness, e `MedicalBusiness` lo è.
3. **Servizi senza sede propria** (RSA Aperta, assistenza domiciliare, AA sprint 3): `Service` con `provider` verso
   il `#localbusiness` che li eroga e `areaServed`; nessun nodo struttura, nessuna scheda Google.
4. **Niente indirizzo, niente nodo struttura**: già nella libreria (25/10), ora scritto nelle convenzioni.
5. **Professionisti KOS (voce 11, sprint 3)**: medici `IndividualPhysician` con `practicesAt`, altri professionisti `Person` con
   `jobTitle` e `worksFor` verso `#localbusiness` (corretto dopo la revisione del 29/10: `practicesAt` vale solo per i medici). Nota di consegna: l'esempio dell'audit (slide 27) usa `Physician`
   con `worksFor` e `#physician`; `IndividualPhysician` ne è il sottotipo per il singolo medico. Abbinamento alle
   risorse TuoTempo con il codice del gestionale interno (campo Consumerid di TuoTempo), non con il codice fiscale;
   widget di prenotazione per medico sulle pagine abbinate. Confronto pagine/risorse del 29/10 in
   `kosgroup/dati/medici/` (77 abbinate, 13 da confermare, 74 senza risorsa, circa 170 risorse senza pagina).

Decise, da fare con interventi già previsti:
6. **UTM sul link delle schede Google**: da proporre a KOS e applicare al cambio di alimentazione delle schede dopo
   Yext (non prima: oggi le schede le scrive Yext).
7. **Stato di indicizzazione delle pagine struttura** in Search Console: nel controllo del 6/11, dopo l'import della
   voce 24.
8. **Categorie Google delle residenze** (deciso il 29/10, sostituisce il test PWC su un campione): stessa
   categoria per tutte le residenze aperte, «Casa di riposo» principale come i concorrenti, aggiuntive solo per servizi
   reali, via «Geriatra» e «Servizio di salute mentale»; da validare con PWC sui codici delle categorie, dopo la finestra
   di passaggio Yext → RetailTune e a passi. Dettaglio e misura in `docs/specifica-grafo-kos.md`.

Rimandate: registro delle modifiche alle schede Google e specifica dello stadio 7 (quando è deciso chi alimenta le
schede dopo Yext); Villa Margherita Vicenza come un nodo con `department` o due nodi collegati (con la voce 24).
Non adottate: `branchCode` (finché non c'è un codice sede stabile in un archivio unico).

Fuori perimetro, da proporre a consuntivo (non nei documenti condivisi): controllo mensile a campione dell'esattezza di
nome, indirizzo e telefono delle sedi nelle risposte dei motori AI; censimento delle directory sanitarie (micuro,
qsalute, elenchi regionali) e controllo della voce Wikidata del gruppo.

## Preparazione per lo sprint 2 (da avviare nella settimana del 26)
- Script di import dei dati anagrafici dall'export Yext corretto nelle TV dei due siti (import 2-6 novembre), con report delle differenze su KOS.
- Creazione delle TV anagrafiche su AA.
- **[AA] Title e description (20) e H2 (6), sprint 2**: fonte dei testi `202607_PWC_AnniAzzurri_Ottimizzazioni_Meta_Tag_v2_Ant.xlsx` (stato al 7/7/2026): 88 URL (22 regioni e province, 58 residenze, 8 pagine editoriali) con title, H1 e description attuali e suggeriti. Decisione di luglio: H1 suggeriti non applicati (nomi coerenti con GBP; H1 solo dove mancavano, fatto nello sprint 1); title e description importati con script. Da verificare prima: che sia la versione validata richiesta nel calendario, 6 title suggeriti oltre 65 caratteri, pagine cambiate dopo luglio; le pagine dell'audit fuori dagli 88 URL (title/description lunghi, mancanti, duplicati) vanno coperte a parte. Su alcuni articoli il title attuale ripete «| Anni Azzurri | Anni Azzurri»: probabile suffisso aggiunto dal template a un longtitle che lo contiene già, da correggere nel template.
- **Segreti scritti nel codice** (emersi dalla baseline del 19 ottobre, sostituiti con segnaposto nel repository): chiave YouTube Data API in `syncYoutubeVideos` e token Arca24 in `arca24Import` (KOS), chiave di cifratura in `countContact` (AA). Quando questi snippet diventano statici, i valori vanno spostati in impostazioni di sistema; valutare con KOS la rigenerazione della chiave YouTube. **Chiave YouTube (10/12):** il lavoro extra `kos-video-youtube` la sposta nell'impostazione `kos.youtube_api_key` (lo snippet legge da lì, solo la riga della chiave cambia); rigenerazione con KOS ancora da fare.
- Attività già registrate per lo sprint 2: cache di `docList`, codifica URL in `listLda`, redirect cartelle documenti (KOS); immagini e PDF mancanti (AA).

## Stage sui domini di terzo livello (30/10, da fare da Danilo nei prossimi giorni)

`stage.anniazzurri.it` e `stage.kosgroup.com` sono attivi. Danilo li associa ai cloud di sviluppo come dominio principale al posto
di `tcm7b0i8.modx.dev` e `b0k2gmat.modx.dev`. Prima del cambio: certificato Let's Encrypt emesso; dopo: senza password 401 con
`X-Robots-Tag` (le regole di protezione valgono per ogni host). Il dominio di terzo livello non evita i filtri in GTM, li rende
necessari: Cookiebot può accettare i sottodomini e il cookie `_ga` su `.anniazzurri.it` / `.kosgroup.com` è condiviso con la
produzione. Proposta: ID di misurazione GA4 da una tabella di ricerca su `{{Page Hostname}}` (stage → proprietà di test o vuoto)
e un solo attivatore di eccezione «Stage» sui tag di conversione (Ads, Meta). Dopo il cambio, Claude aggiorna
`docs/ambienti-di-prova.md` e gli esempi degli script di collaudo (`--stage`, `--base`).

## Proposta fuori piano: automazione dei PDF caricati (8/11, a consuntivo, dopo il 27/11)

Richiesta di Danilo: a regime, uno script che controlli i PDF nuovi o sostituiti e ne scriva i metadati. Proposta: l'indicizzazione
resta alle regole web per nome file; lo script segnala i casi a rischio (carta dei servizi riconosciuta dalla copertina ma con
un nome escluso). Metadati scritti in automatico solo per tipi con regola certa (carte dei servizi, pieghevoli, locandine con
titolo dalla pagina che le richiama); per gli altri proposta via email. Riscrittura solo dei file cambiati rispetto all'ultimo
manifest; backup, PDF/A mantenuto, PDF firmati o cifrati saltati, rapporto per email. Innesco: plugin MODX sull'upload del
manager più giro notturno (da verificare la pianificazione su MODX Cloud, altrimenti scheduler esterno via SSH). Base:
`controllo-pdf-nuovi.php`. Stima circa un giorno. Non è una voce d'audit: fuori dai documenti condivisi.

## Da valutare: sameAs verso le pagine MioDottore delle strutture (25/11, dopo la correzione iniziale)

Possibile valore per le risposte generative: il `sameAs` dichiarerebbe che pagina MioDottore e scheda di kosgroup.com sono
la stessa struttura, collegando all'entità KOS recensioni e prestazioni che i motori generativi leggono comunque. Non è un
link e non incide sul posizionamento. Oggi no: nomi, telefoni e siti non coincidono, alcune pagine sono di un'altra entità
(Polo Geriatrico, Villa Rosa Diagnostica) e non sappiamo chi gestisce l'account. Da rivalutare dopo la correzione iniziale
(opzione D dell'analisi MioDottore), come deroga alla convenzione «mai directory di terzi», solo per schede struttura con
pagina gestita da KOS, stessa entità, nome, indirizzo e telefono uguali al sito, e controllo trimestrale dell'URL. Per i
medici nessun `sameAs` (profilo del professionista, spesso con studi di altri gruppi). Fuori dai documenti per KOS: l'analisi
lascia solo la domanda 5 a KOS.

## Da fare appena finita la verifica di Cerved/ProWeb (dopo l'11/12)

- **[AA] Link «Vai al contenuto principale» sempre visibile** (segnalato il 10/12, accessibilità; perimetro da decidere con
  Danilo). Il link di salto del chunk `menu-sticky` (`a.skip-link`) non ha stile né sullo stage né in produzione e
  compare sempre in alto a sinistra. Correzione: regola in `kos-seo-geo.css` che lo nasconde visivamente e lo mostra
  quando riceve il fuoco (tasto Tab), sopra la testata fissa; verifica da tastiera sullo stage, poi produzione.
- **[KOS, AA] `data-nosnippet` su menu e piè di pagina in produzione** (linea C ricerca, già sugli stage dal 10/12):
  pacchetti `kos-nosnippet-menu`, `aa-nosnippet-menu` e `nosnippet-chunk.php --chunk=menu-corpo` su `kos-prod`;
  poi richiesta di indicizzazione di alcune pagine chiave in Search Console e controllo degli estratti della ricerca.

