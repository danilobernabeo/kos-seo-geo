# Ospedale Maria Luigia: verifica tecnica del sito

Scansione di ospedalemarialuigia.it del 16 dicembre 2026, letta insieme al report SEO di dicembre 2026 («SEO e sviluppo dell'autorità online del sito ospedalemarialuigia.it»).

## Perché e come

Il report di dicembre racconta bene il traffico, la concorrenza e il peso dell'AI Overview. Non dice però in che stato tecnico è il sito, cioè cosa leggono Google e gli assistenti AI quando scaricano le pagine. Per questo ho fatto una scansione completa con uno strumento software dedicato.

- **Data e durata:** 16/12/2026, dalle 16:47 alle 18:56.
- **Cosa ha letto:** 7.204 indirizzi. Di questi, 4.250 sono del sito: 442 pagine HTML (430 rispondono 200), 3.731 immagini e 49 PDF.
- **Cosa ha estratto da ogni pagina:** il dato strutturato JSON-LD, le date, l'autore, i tag di misurazione e il testo.
- **Dove sono i file:** gli export completi (circa 1 GB, con il sorgente di ogni pagina) sono salvati sul mio PC.

Il JSON-LD, l'autore visibile e le date sono stati controllati anche a mano su un campione di 50 pagine, scelto tra le più visitate secondo il report più altre a caso. Prima della consegna il documento è stato verificato sui dati grezzi da un revisore indipendente.

Limiti:

- non ho accesso a Search Console né a Google Analytics del sito, quindi non posso collegare i problemi tecnici all'andamento dei click;
- non ho misurato la velocità (PageSpeed) né l'accessibilità;
- non ho letto il robots.txt, e il confronto completo tra sitemap e scansione non è stato eseguito;
- non ho verificato che i vecchi indirizzi AMP, tolti a luglio, rimandino alle pagine attuali: nella scansione non compaiono.

## In sintesi

1. **Il sito è sano nelle fondamenta.**
   - Nessun link interno rotto.
   - Pagine leggere (25 KB compressi di mediana) e risposta del server in circa mezzo secondo.
   - Il dato strutturato c'è su tutte le pagine, con lo stesso grafo coerente.
2. **Le date degli articoli non dicono quando il contenuto è cambiato davvero.**
   - 91 dei 198 articoli del blog risultano pubblicati nel 2026, 48 negli ultimi 90 giorni. Il report indica 1-2 articoli nuovi a bimestre e dichiara un sistema di ripubblicazione automatica degli articoli vecchi.
   - Tutti i 198 articoli hanno una data di modifica nel 2026, anche le news del 2013-2015, e la «revisione della Direzione Sanitaria» dichiarata nel dato strutturato coincide sempre con la modifica.
   - Google elenca il cambio di data senza modifiche sostanziali tra le pratiche da evitare. L'effetto sul sito non è misurabile senza Search Console, ma per un sito sanitario è la scelta che rivedrei per prima.
3. **70 articoli del blog sono firmati «Ospedale Maria Luigia» e non da un professionista.** Circa 60 sono clinici, tra cui alcune delle pagine più viste (disturbo borderline, disturbo narcisistico, depressione maggiore) e due di quelle che hanno perso più click (disintossicazione da cocaina e da benzodiazepine).
4. **L'elenco dei medici (`/medici/`) è chiuso ai motori di ricerca** dal robots.txt. È proprio la parte del sito che renderebbe verificabili gli autori.
5. **Archivi e area formazione disperdono la scansione.**
   - 153 archivi (categorie, tag, autori) e 22 pagine dell'area formazione sono indicizzabili senza H1.
   - Le pagine successive degli archivi si raggiungono solo con un pulsante JavaScript, che Google non segue.
6. **Molti «errori» del rapporto automatico non sono veri problemi** (sezione 5). In particolare i 375 link esterni rotti sono quasi tutti riviste scientifiche che rispondono 403 ai programmi di scansione.

## 1. Cosa funziona

- **Codici di risposta:** nessun 4xx interno. 11 pagine reindirizzate con un solo passaggio. Il dominio senza www rimanda a quello con www.
- **Indicizzabilità:** 425 pagine HTML indicizzabili su 442.
- **Peso e risposta:** 25 KB trasferiti di mediana per pagina. Tempo di risposta mediano 0,55 secondi, massimo 1,2.
- **Contenuto:**
  - bibliografia presente in 126 pagine e domande frequenti in 88;
  - articoli di buona lunghezza: mediana di circa 2.000 parole (metà degli articoli tra 1.300 e 2.400).
- **Dato strutturato:**
  - un unico grafo JSON-LD per pagina, con `Hospital`, `WebSite`, `MedicalWebPage`, `Article`, `Person` per gli autori (con ORCID dove c'è) e `BreadcrumbList`;
  - `FAQPage` su 88 pagine e `MedicalCondition` su 113;
  - la convalida dello strumento di scansione non segnala errori, solo avvisi.
- **Consenso e misurazione:**
  - Cookiebot è attivo, con la modalità di consenso di Google impostata prima del tag di Analytics (caricato direttamente, senza Tag Manager);
  - nel campione non ci sono pixel pubblicitari (Meta, Clarity, Hotjar), coerente con un sito di salute mentale.
- **Autorevolezza:**
  - pagina «Ricerca, pubblicazioni e tesi di laurea»;
  - autori con pagina dedicata;
  - nel piè di pagina sono riportati la società (Maria Luigia S.r.l. a socio unico, direzione e coordinamento di KOS S.p.A.), l'autorizzazione sanitaria e il direttore sanitario.

## 2. Da correggere

### 2.1 Date di pubblicazione e revisione (priorità alta)

**Cosa ho visto.**

- **Articoli datati 2026:** 91 dei 198 articoli del blog hanno `datePublished` nel 2026, 48 negli ultimi 90 giorni. Sono ridatate al 2026 anche 18 pagine istituzionali, tra cui «Chi siamo», «Dove siamo» e una pagina di ringraziamento dei moduli.
- **Orari di pubblicazione:** 85 delle 91 date del 2026 cadono in due finestre di pochi minuti dell'ora (:29-:33 e :44-:51), spesso a coppie a pochi secondi di distanza. È la traccia di una procedura automatica, non di pubblicazioni redazionali.
- **Esempio:** «Attacchi di panico: sintomi, cause e cosa fare» risulta pubblicato il 12/12/2026, con quella data in vista sotto il titolo. L'immagine principale è del 2021.
- **Modifiche in blocco:** tutti i 198 articoli hanno `dateModified` nel 2026, comprese news del 2013-2015. 43 risultano modificati lo stesso giorno, il 22/09/2026.
- **Revisione:**
  - su tutti i 198 articoli il dato strutturato dichiara la revisione della «Direzione Sanitaria Ospedale Maria Luigia»;
  - `lastReviewed` è uguale a `dateModified` in 19 casi su 19 nel campione;
  - ogni modifica, anche in blocco, figura quindi come revisione clinica.
- **Data mostrata:** sulla pagina si vede una sola data, senza dire se è di pubblicazione o di aggiornamento.

Il report dichiara apertamente la ripubblicazione automatica come scelta di mantenimento, accanto ad aggiornamenti reali di testo e bibliografia. Senza le revisioni di WordPress non si può distinguere, articolo per articolo, un aggiornamento vero da una ripubblicazione.

**Perché conta.**

- Nella guida sui contenuti utili, tra le domande che indicano contenuti pensati per i motori di ricerca, Google chiede: «State cambiando la data delle pagine per farle sembrare recenti, quando il contenuto non è cambiato in modo sostanziale?» (traduzione nostra).
- Nelle indicazioni sulle date Google suggerisce di mostrare in modo visibile «Pubblicato» o «Ultimo aggiornamento» e di tenerle coerenti con il dato strutturato.
- La strategia del report punta sull'autorevolezza. Per un sito sanitario le date e la revisione clinica sono i segnali di fiducia più facili da verificare, per i lettori e per i sistemi automatici: conviene che dicano il vero.

**Proposta.**

- Sospendere la ripubblicazione automatica che cambia `datePublished`. La ricondivisione sui social si può fare senza toccare la data dell'articolo.
- Mostrare sotto il titolo «Pubblicato il … · Aggiornato il …» e cambiare `dateModified` solo per modifiche sostanziali del testo o della bibliografia.
- Valorizzare `lastReviewed` solo quando c'è stata una revisione clinica, indicando se possibile il professionista che l'ha fatta.
- Ricostruire le date originali dove sono state sovrascritte, in quest'ordine:
  - un eventuale campo del sistema di ripubblicazione;
  - i backup del database;
  - l'archivio storico del web.

  L'impegno si stima dopo questa verifica.

### 2.2 Articoli senza un professionista come autore (priorità alta, lavoro editoriale)

**Cosa ho visto.**

- **Quanti sono:** 70 articoli su 198 hanno come autore l'ospedale, sia nel JSON-LD (`author` → `#organization`) sia nella pagina («Autore: Ospedale Maria Luigia»). Circa 60 sono clinici; gli altri sono news, congressi e tirocini. Lo strumento di scansione lo segnala come avviso su 69 pagine.
- **Quali:** tra questi ci sono pagine centrali per l'ospedale:
  - disturbo borderline e disturbo narcisistico di personalità, depressione maggiore, «Cosa sono i disturbi di personalità», tra le pagine più viste a novembre secondo il report;
  - disintossicazione da cocaina e da benzodiazepine, due delle tre pagine che secondo il report hanno perso più click;
  - ricovero per depressione, ricovero per disturbi alimentari, depressione resistente e rTMS.
- **Le interviste:** anche alcune interviste che nel titolo nominano un medico sono attribuite all'ospedale.
- **I nodi degli autori:**
  - dove l'autore è una persona, il nodo `Person` ha solo nome, indirizzo e, per un autore, ORCID e ResearchGate;
  - mancano la professione (`jobTitle`) e il legame con l'ospedale (`worksFor`);
  - il titolo è scritto dentro il nome («dott.ssa …»).

Non è dimostrato che la firma abbia a che fare con il calo di quelle pagine.

**Perché conta.** Google invita ad aggiungere «informazioni accurate sugli autori, per esempio la firma, nei contenuti in cui i lettori se la aspettano» (traduzione nostra). Su un articolo che spiega come si cura un disturbo, il lettore si chiede chi l'ha scritto. La firma non è un fattore di posizionamento diretto, ma è il modo con cui l'autorevolezza descritta nel report diventa verificabile.

**Proposta.**

- Assegnare a ogni articolo clinico il professionista che l'ha scritto o rivisto, partendo dalle pagine più viste e da quelle in calo. Dove non è possibile, «Redazione Ospedale Maria Luigia» con un revisore clinico nominato.
- Nodo autore `Person` collegato alla sua scheda sul sito, con:
  - `honorificPrefix` per il titolo;
  - `jobTitle`;
  - `worksFor` verso l'ospedale;
  - `sameAs` verso ORCID o l'albo.

### 2.3 Elenco dei medici chiuso ai motori (priorità alta, da verificare)

**Cosa ho visto.** Gli indirizzi sotto `/medici/` risultano bloccati dal robots.txt: l'elenco filtrato per professione e almeno una scheda individuale. L'elenco è collegato da 9 pagine.

**Perché conta.** Le schede dei professionisti sono la prova più diretta dell'esperienza clinica che sta dietro agli articoli. Se i motori non possono leggerle, non possono collegarle agli autori.

**Proposta.**

- Capire perché `/medici/` è escluso. Verifica del 18/12: il robots.txt, gestito con l'editor di Yoast, contiene per tutti i crawler (`User-agent: *`, quindi anche quelli degli assistenti AI) la sola regola `Disallow: /medici/`, aggiunta a mano: la regola di Yoast non la prevede. Il blocco impedisce la lettura delle schede, non necessariamente la loro presenza nell'indice se sono collegate da altre pagine.
- Se non c'è un motivo, aprire le schede, che possono avere un nodo `IndividualPhysician` collegato all'ospedale, e collegarle dalle pagine autore.

### 2.4 Direttive e canonical (priorità media, poche ore)

- **Pagina di servizio con `nofollow`:** `/dipendenze-patologiche/riabilitazione-alcologica-maria-luigia/` ha `index, nofollow` e nessun canonical, quindi i suoi link non vengono seguiti.
- **Pagina con `noindex`:** `/psicologia-applicata/gestire-i-capricci-dei-bambini/`, da confermare se voluto.
- **Canonical:**
  - tre articoli rispondono anche sotto una seconda categoria, con canonical verso l'altra (per esempio `/disturbi-dell-umore/insonnia-e-depressione/`);
  - un tag ha canonical verso un indirizzo che a sua volta fa redirect.
- **Link interni verso redirect:** 10 delle 11 pagine reindirizzate sono ancora raggiunte da link interni, alcuni a un clic dalla home. I link vanno corretti alla fonte.

### 2.5 Archivi, area formazione e paginazione (priorità media)

**Cosa ho visto.**

- **Senza H1:** 153 archivi indicizzabili (21 categorie, 69 tag, 16 autori, 47 pagine successive) e 22 pagine dell'area formazione. Sugli articoli l'H1 c'è sempre.
- **Senza meta description:** 192 pagine. Sono 138 archivi, 32 pagine dell'area formazione e 22 pagine istituzionali, tra cui «Contattaci», «Chi siamo» e «Informazioni per i medici».
- **Pagine dei tag:** 69 tag indicizzabili, alcuni con 2 soli link in entrata e testo quasi tutto di navigazione.
- **Area formazione:**
  - 20 pagine dei docenti dei corsi («conductors») sono archivi indicizzabili con poco testo;
  - gli eventi sono marcati come articolo medico per pazienti invece che come `Event` o `Course`;
  - tre eventi sono duplicati con suffisso `-2`.
- **Paginazione:**
  - le pagine successive degli archivi sono dichiarate solo con `<link rel="next">` e caricate con il pulsante «Leggi di più»;
  - Google non usa più `rel="next"` e segue solo i link `<a href>`: gli articoli più vecchi si raggiungono solo dai link interni e dalla sitemap;
  - l'archivio autore più lungo arriva a 14 livelli di profondità, e 37 articoli sono a 4 o più clic dalla home.

**Proposta.**

- H1 e descrizione per le categorie: possono diventare pagine d'ingresso per area clinica, con un testo introduttivo.
- Tag: tenere indicizzabili solo quelli con un senso editoriale proprio, gli altri `noindex, follow` o accorpati.
- Pagine dei docenti `noindex, follow`; eventi accorpati e marcati con il tipo corretto, se l'area formazione resta.
- Sotto il pulsante «Leggi di più» aggiungere link numerati `<a href=".../page/2/">`, anche discreti.
- Descrizione sulle pagine istituzionali più visitate, a partire da «Contattaci».

### 2.6 Sitemap e pagine non collegate (priorità media)

- **Pagine non collegate:** 39 indirizzi presenti nella sitemap non sono collegati da nessuna pagina del sito: 20 pagine dei docenti, 11 eventi, la sala congressi, 2 pagine di ringraziamento dei moduli, un'informativa e 4 locandine PDF.
- **Pagine di ringraziamento:** le due pagine «Grazie per averci contattato» sono indicizzabili, con lo stesso titolo. Vanno in `noindex`.
- **Confronto completo:** è da rifare scaricando le sitemap una per una. La sitemap deve contenere solo pagine indicizzabili e canoniche.

### 2.7 Un secondo documento HTML nella colonna laterale (priorità bassa, 15 minuti)

Il widget «Cerchi un professionista ambulatoriale?» della colonna laterale contiene una pagina HTML completa (`<html>`, `<head>`, `<style>`, `<body>`). Per questo lo strumento di scansione segnala «più tag `<head>`» e «più tag `<body>`» su 372 pagine.

Il blocco sta a fondo pagina, dopo title, canonical, dato strutturato e testo, e i browser lo ignorano. È igiene del codice, non un problema di posizionamento.

Si corregge lasciando nel widget solo il link e spostando lo stile nel CSS del tema.

## 3. Dato strutturato

La struttura è buona, ma il contenuto di alcuni campi no. Le osservazioni che contano:

- **Identità dell'ente.**
  - Il nodo `Hospital` non ha `legalName` (Maria Luigia S.r.l.) né `vatID` (IT00323020347), che pure sono nel piè di pagina.
  - Il legame con il gruppo va dichiarato con `parentOrganization` verso la società controllante, dopo averla verificata in visura. Su kosgroup.com le società del gruppo hanno già un identificativo stabile, a cui l'ospedale può collegarsi.
- **Tipi delle pagine.** Pagine istituzionali (informative, cookie, ringraziamenti) ed eventi sono marcati come `Article` e `MedicalWebPage` per pazienti. Vanno marcati con il tipo che corrisponde al contenuto.
- **Condizioni mediche.** Il nodo `MedicalCondition` riporta la categoria generica in inglese invece della condizione trattata: per esempio «Anxiety Disorder» sulla pagina degli attacchi di panico. È più utile il nome specifico, con il codice ICD se disponibile.
- **Poliambulatorio.** Il poliambulatorio, con il suo telefono, non ha un nodo proprio: potrebbe essere un `MedicalClinic` collegato all'ospedale.
- **Titoli e briciole.** Quasi tutti gli articoli hanno l'H1 scritto in maiuscolo nel codice, e lo stesso testo finisce nell'ultimo livello delle briciole. Meglio il maiuscolo da CSS e il titolo normale nel codice.
- **Autori incompleti.** Due pagine, tra cui «Ricerca, pubblicazioni e tesi di laurea», hanno come autore un utente con il solo nome di battesimo.
- **Avvisi di Google.** Gli avvisi su `priceRange` e `openingHoursSpecification` (425 pagine) riguardano le schede di attività locale e non sono essenziali per un ospedale. Gli orari del centralino, se ci sono, vanno comunque indicati.

## 4. Altre osservazioni minori

- **Immagini:**
  - 264 immagini superano i 200 KB;
  - 1.280 immagini risultano senza testo alternativo, probabilmente in gran parte con l'attributo vuoto, che è corretto per le decorative: va controllato sulle immagini principali degli articoli;
  - 1.798 non hanno le dimensioni nel codice.
- **Titoli:**
  - 64 titoli superano i 65 caratteri;
  - i titoli ripetuti sono quelli delle pagine successive degli archivi autore, degli eventi duplicati e delle due pagine di ringraziamento.
- **Intestazioni di sicurezza:** sulle pagine mancano HSTS, Referrer-Policy e Content-Security-Policy. Non incidono sul posizionamento, ma per un ospedale sono buona pratica e si attivano dal server.
- **Ricerca propria poco collegata:** gli articoli sullo studio di efficacia sulla depressione nell'anziano e sull'interocezione ricevono pochi link interni (2-4 il primo). Sono pubblicati con tre indirizzi diversi ciascuno. Sono proprio i contenuti su cui il report fonda la strategia di autorevolezza.

## 5. Falsi positivi del rapporto automatico

- **375 link esterni «4xx»:** 373 sono risposte 403 di editori scientifici che bloccano i programmi di scansione:
  - Wiley 84;
  - Taylor & Francis 43;
  - Sage 40;
  - Psychiatry Online 20;
  - ResearchGate 19;
  - Oxford 17, e altri.

  I link verificati come rotti sono 2 (un 404 e un 410).
- **1.732 link esterni con redirect:** sono soprattutto DOI e indirizzi degli editori che rimandano alla versione corrente. Non serve intervenire.
- **«Leggibilità molto difficile» su 420 pagine:** l'indice Flesch è tarato sull'inglese e penalizza i testi clinici.
- **«H2 multiplo» e «H2 duplicato»:** sono effetti del tema e non sono problemi.

## 6. Collegamento con il report di dicembre

Il report attribuisce gran parte del calo dei click all'AI Overview, e i dati che porta lo sostengono: posizioni stabili, CTR dimezzato, il sito citato nelle risposte AI in 43 casi su 44. Nella scansione non c'è nulla che contraddica questa lettura, e non trovo un problema tecnico che da solo spieghi un calo di quella portata.

La scansione aggiunge due elementi utili alle proposte del report:

- **le pagine che hanno perso posizioni** (disturbi alimentari, disintossicazione da cocaina e da benzodiazepine) sono in aree YMYL e almeno due sono firmate dall'ospedale. Nell'aggiornarle conviene partire da firma e revisione clinica nominate;
- **la strategia di autorevolezza** (ricerca propria, pubblicazioni, E-E-A-T) si regge meglio se date, revisione e autori sono verificabili. La ripubblicazione automatica è una scelta da rivedere alla luce di questa strategia.

Con l'accesso a Search Console si può misurare in un giorno se le pagine ripubblicate rendono più o meno di quelle con la data originale.

## 7. Proposte in ordine

| # | Intervento | Impegno | Chi |
|---|---|---|---|
| 1 | Sospendere la ripubblicazione automatica; date «Pubblicato/Aggiornato» visibili; `lastReviewed` solo con revisione vera | 1-2 giorni | Sviluppo e redazione |
| 2 | Autore nominato sui circa 60 articoli clinici firmati dall'ospedale, a lotti, partendo dalle pagine più viste e da quelle in calo | A lotti | Direzione sanitaria e redazione |
| 3 | Verificare robots.txt e aprire le schede dei medici; nodi autore completi | 1 giorno | Sviluppo |
| 4 | `nofollow`, canonical e link interni verso redirect | Poche ore | Sviluppo |
| 5 | Ricostruire le date originali degli articoli ripubblicati | Da stimare dopo la verifica delle fonti | Sviluppo |
| 6 | Ente nel dato strutturato (`legalName`, `vatID`, `parentOrganization`) e tipi corretti per pagine istituzionali ed eventi | 1 giorno | Sviluppo |
| 7 | Categorie con H1 e descrizione; revisione dei tag; `noindex` su docenti e ringraziamenti; link numerati sotto «Leggi di più» | 2-3 giorni | Sviluppo e redazione |
| 8 | Widget laterale, immagini pesanti, testi alternativi principali, intestazioni di sicurezza | 1-2 giorni | Sviluppo e hosting |

Per completare la verifica servono l'accesso in lettura a Search Console e Google Analytics e la conferma di chi gestisce lo sviluppo del sito.

## Fonti

- Scansione completa di ospedalemarialuigia.it del 16/12/2026, con Screaming Frog SEO Spider, strumento software dedicato all'analisi tecnica dei siti.
- Report «SEO e sviluppo dell'autorità online del sito ospedalemarialuigia.it», dicembre 2026.
- Google Search Central, [Creating helpful, reliable, people-first content](https://developers.google.com/search/docs/fundamentals/creating-helpful-content), aggiornata il 05/10/2026, consultata il 16/12/2026.
- Google Search Central, [Influence your byline dates in Google Search](https://developers.google.com/search/docs/appearance/publication-dates), consultata il 16/12/2026.
- Google Search Central, [Pagination, incremental page loading, and their impact on Google Search](https://developers.google.com/search/docs/specialty/ecommerce/pagination-and-incremental-page-loading), consultata il 16/12/2026.
