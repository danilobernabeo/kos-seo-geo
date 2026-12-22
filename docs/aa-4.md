# AA 4 · Stabilità visiva (CLS)

Voce dell'audit Anni Azzurri (aprile 2026, slide 57-58, priorità alta): CLS desktop «da migliorare»; nel video
dell'agenzia quasi tutti gli elementi della pagina si spostano pochi secondi dopo il caricamento.

## Misura dell'8/11

Fonti: tag Web Vitals dei visitatori reali (GA4 → BigQuery, `analytics_250584060`, dal 1/11, con l'elemento che si
sposta in `debug_target`) e misura in Chrome sulle pagine di produzione (PerformanceObserver, 1920×1031).

| Pagine | Dispositivo | Visite | CLS p75 | Visite con CLS > 0,1 | di cui per la chat HubSpot |
| --- | --- | --- | --- | --- | --- |
| Home | desktop | 287 | 0,157 | 61,0% | 20,9% |
| Home | mobile | 131 | 0,001 | 13,7% | 1,5% |
| Altre pagine | desktop | 6.065 | 0,077 | 18,7% | 17,5% |
| Altre pagine | mobile | 9.301 | 0 | 2,5% | 1,0% |

Le cause sono due.

1. **Home: caroselli Flickity e barra di ricerca Yext.** Lo script di Flickity è in fondo alla pagina: finché non
   parte, le quattro slide della testata sono impilate (2.835 px invece di 567 a 1920×1031) e all'avvio tutta la pagina
   risale. In più la barra di ricerca Yext Answers viene scritta da JavaScript e allunga la sezione «Siamo qui per
   aiutarti» di 58 px. Spostamento misurato: 0,236 a 575 ms. È lo spostamento del video dell'agenzia.
2. **Tutte le pagine, desktop: finestra della chat HubSpot.** Circa 10 secondi dopo il caricamento la chat si apre
   da sola con il messaggio di benvenuto: il riquadro passa da 100×96 a 448×804 px e conta come spostamento (0,068 a
   1920×1031, di più sugli schermi più bassi). È la causa dell'85% delle visite desktop sopra 0,1 fuori dalla home.

Le schede residenza non hanno spostamenti propri (0,001 su Villa Reale).

## Correzione (in produzione dall'8/11 sera)

Pacchetto `anniazzurri/deploy/aa-4-cls.json`, solo CSS, in `/dist/css/custom.css` e `/dist/css/kos-seo-geo.css`
(sorgente `anniazzurri/files/css/kos-seo-geo.css`):

- prima che Flickity si avvii le celle dei caroselli stanno affiancate, quindi il carosello occupa già l'altezza
  finale (quella della cella più alta, come Flickity; nelle gallerie con `adaptiveHeight` quella della prima cella);
- 58 px riservati alla barra di ricerca Yext della home, da togliere con la sostituzione della ricerca (linea C).

Verifica prima del rilascio (Chrome, home di produzione con il CSS applicato e JavaScript spento, confrontata con la
pagina dopo l'avvio): posizioni delle sezioni identiche al pixel a 1366×768 e 390×844; senza il CSS la seconda sezione
parte a 2.539 px invece di 724.

## Carosello della home: celle di altezza diversa (12/11)

Flickity dà al riquadro l'altezza della cella più alta misurata all'avvio, ma ogni slide è alta quanto il suo testo:
le slide con meno testo restavano più basse e sotto si vedeva una striscia vuota. Misura in produzione il 12/11:
telefono 375×812 celle da 365 a 397 px in un riquadro da 376 (misurato prima del caricamento del font); 1366×768 celle
da 422 a 512 px in un riquadro da 512. Correzione in `kos-seo-geo.css` (pacchetto `aa-4-cls`): ogni cella occupa almeno
tutto il riquadro (`min-height: 100%`, flex) e l'immagine la riempie; il testo resta in alto (`align-items: flex-start`),
alla stessa altezza di prima: centrato nella cella allungata cambiava posizione da una slide all'altra (prima prova sullo
stage, 12/11). Nel chunk le immagini delle slide successive alla prima hanno `&differita=`0``: con il caricamento
differito la seconda slide compariva senza immagine. La regola sta anche in `custom.css`, l'unico CSS caricato dalla home.
Occhiello e titolo alla stessa altezza in tutte le slide (blocco di testo in alto, sul desktop a `max(81px, 14vh)`):
centrato, si spostava con la lunghezza del titolo (1920: occhiello da 136 a 163 px; dopo, 144 in tutte). Provata nel browser sulla produzione: tutte le
celle 397 px sul telefono e 512 a 1366. Nessun effetto sul CLS: l'altezza del riquadro non cambia.

## Chat HubSpot: misura dell'11/11

Prova nel browser sulla produzione (home e Villa Reale), più dati dei visitatori reali dall'1 al 9/11 (BigQuery).

Comportamento attuale (chatflow «mostra il benvenuto, poi apri la chat al trigger»):
- dopo 1-2,5 s compare il fumetto di benvenuto (da 100×96 a 282×253 px);
- dopo 8-9,5 s si apre la finestra intera, 448 px di larghezza e fino a 804 di altezza;
- si riapre a ogni pagina finché il visitatore non la chiude. Chiusa, resta chiusa per 24 ore (cookie
  `hs-messages-hide-welcome-message`).

| Schermo | CLS dalla chat | Altezza coperta | Area coperta |
| --- | --- | --- | --- |
| 1920×1080 (calcolo) | – | 74% | 17% |
| 1366×768 | 0,123 (fumetto 0,009, finestra 0,114) | 96% | 31% |
| 743×1027 (finestra stretta) | 0,276 | 78% | 47% |

A 1366×768 la finestra copre le voci di menu «SOS Famiglia», «Tariffe e convenzioni» e «Chi siamo», oltre alla
colonna destra del contenuto. Senza la chat il CLS è 0,004 sulla home e 0 sulla scheda.

Impostazioni della chatflow «KOS_Welcome Chatbot» (verificate da Danilo in HubSpot l'11/11), con un trigger comune a
tutti i dispositivi, «tempo sulla pagina» di 7 s:
- desktop e tablet: «Mostra il messaggio di benvenuto, quindi apri il widget della chat al momento dell'attivazione»;
- mobile: «Mostra solo l'utilità di avvio della chat quando si verifica la condizione di attivazione», cioè solo il
  pulsante, senza fumetto.

Volumi (pannello della chatflow):
- luglio-settembre 2026: 859 conversazioni avviate, 496 completate (58%);
- ottobre: 191 avviate, 111 completate (58%).

Mobile: HubSpot prevede solo il fumetto o il solo pulsante, nessuna apertura automatica (guida della chatflow). La prova da mobile non è conclusiva, perché la chiusura del test desktop resta valida 24 ore. Lo confermano
però i dati reali: la chat è l'elemento che si sposta nell'1% delle pagine viste da mobile, contro il 61-65% da
desktop.

Dati reali da desktop (pagine diverse dalla home), 9/11:
- p75 0,076;
- 17,3% delle visite sopra 0,1, di cui 16,1 punti per la chat;
- spostamento mediano dovuto alla chat 0,06.

Home da desktop, 9/11 (55 visite):
- p75 0,096;
- 23,6% delle visite sopra 0,1, di cui 21,8 punti per la chat.

## Chat HubSpot (da proporre a KOS)

L'apertura automatica è un'impostazione del chatflow in HubSpot, non del sito. Proposta: sul desktop mostrare il
messaggio di benvenuto come fumetto accanto al pulsante, senza aprire la finestra della conversazione, oppure aprirla
solo dopo un'interazione (scorrimento). Chi gestisce HubSpot per Anni Azzurri decide: cambia il comportamento della chat
visto dai visitatori.

## Collaudo

Dopo il rilascio: CLS dei visitatori reali dal tag Web Vitals (query sopra, per giorno) e misura in Chrome sulla home.
Il dato CrUX dell'origine si aggiorna sui 28 giorni precedenti.

## Test A/B dell'apertura automatica (12/11-13/12)

Via libera del referente l'11/11. Strumento: tag `scripts/collaudo/monitor/gtm-chat-hubspot/` (GA4, BigQuery, Clarity).

| Fase | Periodo | Impostazione da computer (HubSpot, stato predefinito Desktop) |
|---|---|---|
| A | dalla pubblicazione del tag (12/11) al 20/11 | attuale: «Mostra il messaggio di benvenuto, quindi apri il widget della chat al momento dell'attivazione» (7 s) |
| B | 21/11-6/12 | «Mostra l'utilità di avvio della chat al caricamento della pagina, quindi mostra il messaggio di benvenuto quando si verifica la condizione di attivazione» |
| A | 15/12-21/12 (riscontro di Cerved/ProWeb arrivato il 14/12; spostata due volte, vedi sotto) | di nuovo l'attuale |

A e B hanno 16 giorni ciascuna e la fase B sta in mezzo alle due A: l'andamento del periodo (avvicinamento a dicembre,
ponte del 7-8/12, che cade in A) si divide fra le due impostazioni. Il telefono, che non cambia, fa da controllo.
Cambi: venerdì 20/11 sera o sabato 21/11 mattina (A→B), lunedì 7/12 mattina (B→A); annotare l'ora esatta qui sotto.
Analisi il 14/12.

**Regola di decisione** (fissata prima del test):
- contatti totali da computer (moduli, telefono, email, conversazioni) per 100 sessioni stabili in B rispetto ad A,
  calo entro il 15% al netto della variazione da telefono: B diventa l'impostazione definitiva;
- calo oltre il 15%: si prova l'apertura automatica dopo lo scorrimento del 50% della pagina;
- conversazioni in chat in calo ma contatti totali stabili: nessuna perdita, B resta;
- indicatori del disturbo (chiusure entro 5 s senza uso, ritorni rapidi in Clarity, interazione e letture fino in
  fondo in GA4) a supporto della decisione.

| Evento | Data e ora |
|---|---|
| Pubblicazione del tag (inizio A) | 12/11/2026 07:24, versione 78 del container GTM-THMLNFX |
| Cambio A→B | 21/11/2026 09:20, chatflow «KOS_Welcome Chatbot» pubblicato da Danilo (desktop: «Mostra l’utilità di avvio della chat al caricamento della pagina, quindi mostra il messaggio di benvenuto quando si verifica la condizione di attivazione»; mobile e attivazione a 7 s invariati) |
| Prove sul sito, fase B | 21/11/2026 9:45-10:20: il fumetto non compare (vedi sotto) |
| Attivazione tolta per prova | 21/11/2026 10:18 circa, «Tempo sulla pagina» senza spunta (anche sul telefono: pulsante subito) |
| Attivazione ripristinata | 21/11/2026 10:20, «Tempo sulla pagina» 7 s, opzione desktop invariata |
| Cambio B→A | **non avvenuto** (verifica del 22/12 in BigQuery): dal 15/12 al 20/12 da computer 0-2 aperture automatiche al giorno, contro 450-630 al giorno nella fase A di novembre; la fase B è proseguita fino al 21/12 |

### Fase B effettiva: solo pulsante (21/11)

Con l'opzione B il fumetto di benvenuto non compare sul sito, anche se l'anteprima di HubSpot lo mostra. Prove del 21/11
sulla produzione (scheda di Mestre, 1024×768 e 1440×900, nuovo visitatore con i cookie HubSpot cancellati, con e senza
clic sulla pagina; Danilo in incognito):
- configurazione ricevuta dal widget (`livechat-public/v1/message/public`, `mobile=false`): `popOpenWelcomeMessage: true`,
  `popOpenWidget: false`, `displayOnTimeDelay` 7 s, messaggio «Benvenuto sul nostro Sito Anni Azzurri.», bot
  `AVAILABLE` e `online`, nessun orario d'ufficio: la pubblicazione delle 9:20 è arrivata e la disponibilità del
  personale non c'entra;
- dopo 10-16 s il riquadro della chat resta 92×92 px e la finestra di HubSpot non chiede di ingrandirsi;
- stesso risultato senza attivazione (`displayOnTimeDelay` disattivato, 10:18-10:20), che secondo HubSpot fa partire il
  fumetto subito: il difetto non è nell'attivazione a tempo;
- il tag del test (`gtm-chat-hubspot`) ascolta soltanto gli eventi della chat; nessun cookie `hs-messages-hide-welcome-message`.

Decisione (Danilo, 21/11): l'opzione resta questa e la fase B, dalle 9:20, è di fatto **«solo pulsante»** sul computer.
È la prova più severa: se i contatti da computer tengono senza fumetto, terranno anche con il fumetto. La regola di
decisione resta invariata e si legge come confronto fra apertura automatica (A) e solo pulsante (B). Se HubSpot
corregge il difetto durante il test, nulla cambia fino al 6/12, per non mescolare due varianti nella stessa fase.
Danilo segnala il difetto al referente HubSpot (lunedì 23/11). I minuti 10:18-10:20 senza attivazione anche sul telefono
sono trascurabili per il gruppo di controllo.

Nota (22/11): lo sprint 4 (CSS e JS dei due siti) va in produzione entro il 26/11, durante la fase B. Cambia la velocità del sito allo stesso modo su computer e telefono: la regola di decisione, che confronta le fasi al netto della variazione da telefono, ne tiene conto. Rilascio in produzione: 22/11/2026 alle 17:22 (pacchetti `kos-15-25-css` e `aa-13-22-css`, backup c0072 `20261122-102222`).

### Fumetto di benvenuto di nuovo funzionante (23/11)

Il 23/11 alle 9:12 Danilo segnala che sul computer la chat si presenta chiusa con il fumetto di benvenuto, cioè la
variante B come decisa in origine. Verificato alle 9:15 sulla scheda di Mestre (1024 px, nuovo visitatore): fumetto
«Benvenuto sul nostro Sito Anni Azzurri.» accanto al pulsante, finestra della chat chiusa. Nessuna modifica nostra né in
HubSpot dalle 10:20 del 21/11: secondo Danilo non una correzione di HubSpot (domenica, segnalazione non ancora inviata) ma un ritardo di aggiornamento della configurazione o della cache lato HubSpot, concluso in un momento non rilevabile dai dati (il tag
`chat_hubspot` registra aperture e conversazioni, non la comparsa del fumetto).

Deciso da Danilo il 23/11: fase B = dal 23/11 alle 9:12 al 6/12 (fumetto); i giorni dal 21/11
alle 9:20 al 23/11 alle 9:12 (solo pulsante, con fine incerta) restano fuori dal confronto principale e si riportano a
parte. Il rilascio dello sprint 4 del 22/11 cade in quei giorni esclusi.
Nella query (`chat-hubspot-bigquery.sql`) i giorni esclusi escono come fase `B-solo-pulsante`. Segnalazione al referente HubSpot non più necessaria.

### Dati al 6/12 (fasi A 12-21/11 e B 23/11-6/12, BigQuery il 7/12)

| Dispositivo | Fase | Sessioni | Contatti per 100 sessioni | di cui conversazioni in chat | CLS p75 | Pagine con CLS > 0,1 (di cui chat) |
|---|---|---|---|---|---|---|
| computer | A | 5.459 | 5,46 | 1,08 (59) | 0,077 | 20,4% (18,5%) |
| computer | B | 7.153 | 3,90 | 0,21 (15) | 0,013 | 1,4% (0,3%) |
| telefono | A | 15.735 | 3,38 | 0,04 | 0 | 2,2% |
| telefono | B | 20.464 | 3,58 | 0,03 | 0 | 1,4% |

Da computer i contatti calano del 29% (33% al netto del telefono, che cresce del 6%): oltre la soglia del 15% della
regola di decisione. Il calo viene dalle conversazioni in chat (-80%) e dai clic sul telefono (1,94 → 1,16 ogni 100
sessioni); moduli ed email stabili o in crescita. Il CLS da computer passa da 0,077 a 0,013 (p75) e le pagine sopra
0,1 dal 20,4% all'1,4%. Valori `metric_value` del tag Web Vitals in millesimi.

### Seconda fase A spostata (decisione del 7/12)

Danilo, 7/12: il cambio B→A previsto per il 7/12 non si fa durante la verifica di Cerved/ProWeb (30/11-11/12), perché
con l'apertura automatica il CLS da computer torna a peggiorare su una voce già consegnata. B resta fino all'11/12; la
seconda fase A va dal **12/12 mattina al 18/12** (una settimana, per separare la stagionalità dall'effetto della chat:
conversazioni e clic sul telefono devono risalire insieme se il calo è della chat). Analisi il **19/12**, poi la scelta
fra CLS e conversazioni si porta a KOS con i numeri. Dopo la fase A si torna all'impostazione decisa.

### Seconda fase A spostata di nuovo (decisione del 12/12)

Danilo, 12/12: il riscontro di Cerved/ProWeb sulla verifica dello sprint 4 non è ancora arrivato (la settimana di
valutazione è teoricamente quella del 14/12). Finché non arriva, l'impostazione da computer resta quella della fase B
(fumetto, senza apertura automatica): con l'apertura automatica il CLS da computer peggiora su una voce consegnata e
in valutazione. Nuovo calendario:

- fase B fino al giorno del riscontro dell'agenzia;
- fase A dalla mattina successiva, per 7 giorni pieni;
- analisi il giorno dopo la fine della fase A (es. riscontro il 14/12 → fase A 15-21/12, analisi il 22/12).

Se la fase A cade a ridosso di Natale, l'analisi ne tiene conto: il telefono, che non cambia, resta il controllo della
stagionalità. Nella query `b_a` e `fine` sono segnaposti (31/12 e 8/1) finché non si conosce l'ora del cambio: fino ad
allora tutti i giorni dopo il 23/11 contano come fase B.

Aggiornamento del 14/12: il riscontro di Cerved/ProWeb sullo sprint 4 è arrivato il 14/12 (voci 13 e 22 di anniazzurri.it OK). Fase A dal 15/12 mattina al 21/12, analisi il 22/12 (promemoria spostato). L'ora esatta del cambio in HubSpot va annotata qui e in `b_a` della query.

### Esito al 22/12: seconda fase A non fatta (BigQuery il 22/12, dati fino al 20/12)

Il cambio B→A previsto per il 15/12 non risulta: nessuna apertura automatica della chat da computer dopo il 6/12
(0-3 al giorno, come in tutta la fase B; in fase A erano 450-630 al giorno). `b_a` della query resta un segnaposto.
Al posto della seconda A, il confronto usa la fase B divisa in due metà, con il telefono come controllo.

| Dispositivo | Periodo | Sessioni | Contatti per 100 sessioni | senza telefono | Conversazioni per 100 | Clic sul telefono per 100 | CLS p75 | Pagine con CLS > 0,1 |
|---|---|---|---|---|---|---|---|---|
| computer | A 12-21/11 | 5.459 | 5,46 | 3,52 | 1,08 (59) | 1,94 | 0,077 | 19,5% |
| computer | B 23/11-6/12 | 7.357 | 3,83 | 2,70 | 0,20 (15) | 1,13 | 0,013 | 1,4% |
| computer | B 7-20/12 | 6.456 | 5,50 | 3,35 | 0,17 (11) | 2,15 | 0,013 | 1,5% |
| telefono | A 12-21/11 | 15.735 | 3,38 | 1,68 | 0,04 | 1,70 | 0 | 2,2% |
| telefono | B 23/11-6/12 | 21.884 | 3,56 | 1,59 | 0,03 | 1,97 | 0 | 1,4% |
| telefono | B 7-20/12 | 20.499 | 3,55 | 1,76 | 0,03 | 1,79 | 0 | 1,2% |

Lettura:
- nella seconda metà della fase B i contatti da computer tornano al livello della fase A (5,50 contro 5,46; al netto
  del telefono, che cresce del 5%, -4%): dentro la soglia del 15% della regola di decisione, quindi **B resta**;
- senza i clic sul telefono il calo è del 5% (3,35 contro 3,52): moduli ed email compensano;
- le conversazioni in chat restano basse (-84%) e non risalgono; i clic sul telefono invece risalgono (2,15 ogni 100
  sessioni, sopra la fase A), quindi la ripresa dei contatti non viene dalla chat;
- il CLS da computer resta 0,013 (p75) con l'1,5% delle pagine sopra 0,1, contro 0,077 e 19,5% in fase A;
- limite: senza la seconda fase A la stagionalità è controllata solo dal telefono; il calo di fine novembre e la
  ripresa di dicembre non hanno una causa accertata (domanda prima delle feste, altre modifiche del sito).

Proposta da portare a KOS: tenere l'impostazione B (solo pulsante e messaggio di benvenuto da computer), già attiva.
HubSpot non va toccato.
