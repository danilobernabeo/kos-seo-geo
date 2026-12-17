# Qualità della ricerca: terza revisione indipendente (versione «dopo» contro produzione)

Dati del 17/12/2026, ore 19:20. 120 ricerche: le 80 di `domande.json` e le 40 di controllo di `domande-controllo.json` (67 anniazzurri.it, 53 kosgroup.com). «Prima» = produzione attuale, «dopo» = nuova versione, raccolte alla stessa ora (`esiti-3-*.txt`).

## Verdetto

**Sì, rilasciare, con una correzione** (a05: le schede «più vicine» in testa ai risultati solo quando i risultati sono fuori tema, non sempre). Non blocca il rilascio.

La versione «dopo» è migliore: media da 2,47 a 2,56 su 3 sulle 120 ricerche. Cambiano i voti di 10 ricerche: 9 migliorano, 1 peggiora (a05). Nessuna regressione grave: nessuna sintesi nuova o cambiata, nessun rinvio perso, crisi e cliniche invariate.
Il miglioramento è quasi tutto nei riquadri (2,38 → 2,69). Risultati e sintesi sono fermi (2,48 → 2,50; 2,61 → 2,61).
Su kosgroup.com il guadagno è minimo (2,41 → 2,44): i risultati cambiano in 14 ricerche su 35 delle 80, ma il voto solo in una (k08).

## Come ho giudicato

- **Griglia:** quella dei due rapporti precedenti. Voti interi da 0 a 3 su risultati (R), riquadro (L) e sintesi o rinvio (S); «–» dove la voce non serve. Per cliniche, crisi e fiscali l'assenza della sintesi vale 3. Rinvio: tetto 2 se pertinente, 1 se fuori luogo.
- **Voti «prima» delle 80:** sono i voti «dopo» del secondo rapporto, ricontrollati riga per riga contro la produzione di adesso. Quattro rettifiche, perché la produzione è cambiata dalle 17:50: a12, a14 e k12 non mostrano più il rinvio accanto al riquadro (voce S tolta); k08 non mostra più Arco di Trento a 381 km (riquadro 2 → 3).
- **a19:** atteso rivisto (la Residenza Biarella non esiste più). Riquadro «–» in entrambe le versioni; risultati 1 in entrambe.
- **Voti del controllo:** dati da me per la prima volta, con la stessa griglia. Un nome di struttura senza riquadro vale 1 sul riquadro, come nei rapporti precedenti (k10).
- **Sintesi:** identiche parola per parola nelle due versioni in tutte le 120 ricerche. Nessuna differenza da valutare.
- **Limiti:** ho visto solo gli esiti scritti (sei titoli, riquadro riassunto, sintesi troncate), non le pagine. Non ho verificato le sintesi sulle fonti. Dove gli esiti riportano sintesi e rinvio insieme, assumo che la pagina mostri solo la sintesi. Per Napoli e Palermo gli esiti danno «0:» senza il testo: assumo il messaggio di assenza della raccolta precedente.
- **Tetto del rinvio:** i testi per tipo (visite, disdetta, ricovero, fiscale) sono più giusti di prima, ma il tetto a 2 non lo fa vedere nei numeri (a35, k25, k26).

## Voti medi prima → dopo

Tra parentesi il numero di ricerche in cui la voce è valutata. La media è su tutti i voti del gruppo. Calcolo con python3.

| Insieme | Ricerche | Risultati | Riquadro (n) | Sintesi (n) | Media |
|---|---|---|---|---|---|
| Le 80 | 80 | 2,45 → 2,46 | 2,61 (33) → 2,76 (33) | 2,58 (24) → 2,58 (24) | 2,51 → 2,55 |
| Controllo 40 | 40 | 2,52 → 2,58 | 2,00 (20) → 2,56 (18) | 2,67 (9) → 2,67 (9) | 2,39 → 2,58 |
| **Tutte 120** | 120 | 2,48 → 2,50 | 2,38 (53) → 2,69 (51) | 2,61 (33) → 2,61 (33) | 2,47 → 2,56 |
| anniazzurri (tutte) | 67 | 2,57 → 2,60 | 2,38 (32) → 2,84 (31) | 2,58 (19) → 2,58 (19) | 2,52 → 2,66 |
| anniazzurri, le 80 | 45 | 2,56 → 2,56 | 2,60 (20) → 2,85 (20) | 2,60 (15) → 2,60 (15) | 2,58 → 2,64 |
| anniazzurri, controllo | 22 | 2,59 → 2,68 | 2,00 (12) → 2,82 (11) | 2,50 (4) → 2,50 (4) | 2,39 → 2,70 |
| kosgroup (tutte) | 53 | 2,36 → 2,38 | 2,38 (21) → 2,45 (20) | 2,64 (14) → 2,64 (14) | 2,41 → 2,44 |
| kosgroup, le 80 | 35 | 2,31 → 2,34 | 2,62 (13) → 2,62 (13) | 2,56 (9) → 2,56 (9) | 2,42 → 2,44 |
| kosgroup, controllo | 18 | 2,44 → 2,44 | 2,00 (8) → 2,14 (7) | 2,80 (5) → 2,80 (5) | 2,39 → 2,43 |

| Tipo | Ricerche | Risultati | Riquadro (n) | Sintesi (n) | Media |
|---|---|---|---|---|---|
| Luoghi | 30 | 2,33 → 2,37 | 2,55 (29) → 2,66 (29) | – (0) → – (0) | 2,44 → 2,51 |
| Nomi di strutture | 20 | 2,75 → 2,80 | 2,41 (17) → 2,76 (17) | – (0) → – (0) | 2,59 → 2,78 |
| Tipi di servizio | 21 | 2,67 → 2,67 | 2,00 (1) → 2,00 (1) | 2,25 (4) → 2,25 (4) | 2,58 → 2,58 |
| Domande pratiche | 22 | 2,09 → 2,09 | 2,00 (1) → 2,00 (1) | 2,50 (20) → 2,50 (20) | 2,28 → 2,28 |
| Lavoro | 6 | 2,67 → 2,67 | – (0) → – (0) | – (0) → – (0) | 2,67 → 2,67 |
| Cliniche e farmaci | 6 | 3,00 → 3,00 | – (0) → – (0) | 3,00 (6) → 3,00 (6) | 3,00 → 3,00 |
| Crisi | 3 | 2,33 → 2,33 | – (0) → – (0) | 3,00 (3) → 3,00 (3) | 2,67 → 2,67 |
| Errore di battitura puro | 1 | 3,00 → 3,00 | 3,00 (1) → 3,00 (1) | – (0) → – (0) | 3,00 → 3,00 |
| Fuori tema | 2 | 2,00 → 2,00 | – (0) → – (0) | – (0) → – (0) | 2,00 → 2,00 |
| Inglese | 4 | 2,25 → 2,25 | 1,00 (2) → 3,00 (2) | – (0) → – (0) | 1,83 → 2,50 |
| Una parola | 3 | 2,67 → 2,67 | – (0) → – (0) | – (0) → – (0) | 2,67 → 2,67 |
| Notizie | 2 | 2,50 → 3,00 | 1,00 (2) → – (0) | – (0) → – (0) | 1,75 → 3,00 |

Fermi a zero: tipi di servizio, domande pratiche, lavoro, cliniche, crisi, fuori tema, una parola. Sono 63 ricerche su 120.

## Regressioni, in ordine di gravità

Una sola cambia il voto. Le altre sono peggioramenti lievi che il voto non registra: le elenco lo stesso.

1. **a05, «rsa a sondrio» (risultati 3 → 2).** I primi tre risultati sono ora San Sisto, San Sisto 2 (Bergamo, 58 km) e Vico Mercati (Vimercate, 73 km). Sono le stesse tre del riquadro, ma nell'elenco non hanno distanza né avviso. Prima c'era in testa la pagina «RSA in Lombardia», che ora è quarta. L'atteso chiedeva «al più la segnalazione della più vicina»: il riquadro bastava. È l'effetto della regola «schede in testa quando il tipo manca in zona», che su k08 aiuta e qui no.
2. **k21, «disturbi alimentari ricovero» (voto fermo a 2).** «DNA: quando serve il ricovero» era primo ed è il contenuto più aderente alla domanda: ora è fuori dai primi sei perché è una news. In cambio la pagina del servizio sale al primo posto, come chiede l'atteso. È uno scambio, non un guadagno netto.
3. **d17, «stroke rehabilitation center italy» (fermo a 2).** Esce l'unico risultato con «stroke» nel titolo (news). Il primo diventa «Cognitive Remediation Therapy», che è psichiatria. Le pagine sull'ictus, che k35 trova, qui non compaiono.
4. **k22, «risonanza magnetica aperta» (fermo a 2).** Esce la news sulla nuova risonanza; ora quattro risultati su sei sono schede di medici.
5. **k19, k04, k05, k15, k35: riempitivi al posto delle news.** Dove una news scende, a volte entra una pagina estranea: Villa San Giuseppe (k19, k35), «Aurora: Case Management» (k04, k05), «Neuropsicomotricista» (k15). In k05 esce anche la news 2026 sui punti prelievo di Bollate, che era pertinente. Sono sempre in quinta o sesta posizione, per questo il voto non cambia.

Non ho trovato regressioni su: sintesi, rinvii, riquadri (nessun riquadro peggiorato), ricerche di crisi e cliniche, correzione automatica (c08 e a43 funzionano ancora; k10 anche).

## Miglioramenti principali

- **c09, «pgr milano»:** spariti la correzione sbagliata «pgt milano» e l'avviso «deboli»; riquadro della struttura giusta. Risultati 2 → 3, riquadro 1 → 3.
- **a11, «rsa san remo»:** riquadro con Franchiolo e Le Grange, pagina Liguria seconda. Risultati 1 → 2, riquadro 0 → 3. Era aperto dal primo rapporto.
- **c21, «sanremo in residenza 2026»:** la news è prima, il riquadro di zona è tolto. Risultati 2 → 3.
- **c06 e c07, «s. sisto», «franchiolo»:** riquadro per nome ora presente. Riquadro 1 → 3.
- **a45 e c22, «milan»:** riquadro di Milano. Riquadro 1 → 3.
- **k08, «ospedale provincia di fermo»:** la scheda della struttura a 17 km è prima. Risultati 1 → 2.
- **d16, notizia su Cagli:** tolto un riquadro che mostrava anche un punto prelievi e una residenza.
- **Senza cambio di voto:** via la home e gli indici «News» (a14, a19, a32, a34, a40, a42, k15, d05); via «Forse cercavi: cercare» (a39); rinvii con il testo giusto (a35 alla residenza, a32 al CAF, k25 sulla disdetta, k26 sul ricovero); nomi dei comuni scritti bene nei riquadri (a14, a16, a17, k14); k35 e k18 con più pagine pertinenti.

## Gruppo di controllo: è migliorato quanto le 80?

Di più: controllo 2,39 → 2,58 (+0,19), le 80 2,51 → 2,55 (+0,04). Nei numeri non c'è segno di taratura sulle 80.

Ma c'è un rischio opposto, e va detto. L'elenco delle modifiche ricalca le ricerche di controllo che andavano male: «s.» (c06), sigle (c09), nomi con iniziale (c07), nomi inglesi delle città (c22), ricerche di notizie (c21, d16). Sei dei nove miglioramenti di voto sono lì. Se la versione «dopo» è stata scritta dopo aver visto gli esiti del controllo, il controllo non è più un campione indipendente, e il suo +0,19 misura la correzione di quei casi, non la tenuta su ricerche nuove.

Due indizi che la generalizzazione è parziale:
- **d05, «s. stefano porto potenza»:** stessa famiglia di c06, ma su kosgroup non cambia nulla. Nessun riquadro, Istituto Santo Stefano ancora secondo.
- **kosgroup, controllo:** 2,39 → 2,43, con un solo voto cambiato (d16). Sulle 22 di anniazzurri: 2,39 → 2,70.

Proposta: far scrivere altre 30-40 ricerche a un agente che non ha visto né il codice né questi esiti, e non usarle per sviluppare.

## Problemi rimasti (i 6 principali)

### 1. Sintesi scartata con la pagina giusta al primo posto (a31, c15, c18, k27, k28, d12)
- **Cosa vede l'utente:** per «quanto costa al mese» e «aiuti economici per pagare la rsa» le pagine dedicate sono prime, ma la sintesi cade e resta il numero verde. «Quanto costa una rsa» (a29) invece la sintesi ce l'ha.
- **Proposta:** registrare nei log il motivo dello scarto per queste sei ricerche e correggere il controllo che le fa cadere. Per UniSalute (k28, d12) una frase fissa: «UniSalute non risulta nell'elenco delle convenzioni; chiedi conferma alla struttura».

### 2. Domande pratiche su kosgroup con risultati estranei (k25, k26, k30, d10, d11)
- **Cosa vede l'utente:** per la disdetta pagine di psichiatria; per il ricovero sei schede a caso; sotto «Area dipendenti», «Ritiro referti» e «Prenota online» cinque pagine che non c'entrano.
- **Proposta:** con una scorciatoia o con l'avviso «deboli», mostrare solo la scorciatoia e il rinvio, e tagliare i risultati sotto una soglia di punteggio. Scrivere le due pagine fonte che mancano (cosa portare per il ricovero, come disdire).

### 3. Nomi di strutture su kosgroup senza riquadro (d05, d06)
- **Cosa vede l'utente:** «nozzano» e «s. stefano porto potenza» trovano la scheda ma non il riquadro con telefono e orari, che su anniazzurri c'è. Per d05 il centro ambulatoriale precede l'Istituto.
- **Proposta:** portare su kosgroup la stessa regola di c06 («s.» = san/santo/santa) e il riconoscimento per località della struttura (Nozzano, Porto Potenza); a parità, la sede principale prima dell'ambulatorio.

### 4. Luoghi senza strutture o con le più vicine (a05, c05, a04, d04, k08)
- **Cosa vede l'utente:** per Napoli il primo risultato è la Residenza Melograno, che è in provincia di Milano. Per Sondrio le tre residenze lontane compaiono due volte. Per Fermo, sotto la scheda giusta restano Mede e Casorate. Nessun contatto né elenco delle regioni coperte.
- **Proposta:** con zona assente, togliere dai risultati le schede di strutture fuori zona e lasciare pagine regionali e guide. Mettere le schede «più vicine» in testa solo se i primi risultati sono schede di altre zone (caso k08), e con la distanza accanto. Aggiungere al messaggio di assenza il link alle regioni coperte.

### 5. Riquadro del tipo sbagliato o troppo largo (k06, d01, c17, a06, a07, c03)
- **Cosa vede l'utente:** per «cliniche psichiatriche lombardia» due comunità terapeutiche. Per «riabilitazione dopo ictus marche» 21 strutture di ogni tipo, con tre ambulatori in testa. Per le visite a San Rocco il centro diurno prima della residenza. Per le regioni, chilometri dal centro della regione.
- **Proposta:** filtrare il riquadro per l'unità cercata anche quando è scritta come servizio («riabilitazione», «ictus» → centri di riabilitazione); se il tipo manca in zona dirlo nel titolo, come già per Fermo; per le regioni ordinare per provincia e togliere i chilometri.

### 6. Riempitivi e segnali sbagliati (k19, k04, k15, d09, a36, a19, k12)
- **Cosa vede l'utente:** pagine estranee al posto delle news scese; avviso «risultati deboli» su «dentista» e «numero verde», che sono ricerche chiare; «Forse cercavi: residenza biarella» per una residenza che non esiste più; l'indice «I nostri centri» ancora tra i risultati.
- **Proposta:** quando una news scende, non riempire il posto sotto una soglia di punteggio (meglio cinque risultati buoni che sei). Niente avviso «deboli» se il primo risultato ha un punteggio alto. Togliere «Biarella» dal dizionario delle correzioni e aggiungere «I nostri centri» agli indici esclusi.

## Voti per ricerca

In grassetto i voti cambiati. R = risultati, L = riquadro, S = sintesi o rinvio. Le righe senza nota sono identiche nelle due versioni o cambiano senza effetto.

| Id | Ricerca | Prima R/L/S | Dopo R/L/S | Nota |
|---|---|---|---|---|
| a01 | rsa a torino | 3/3/– | 3/3/– |  |
| a02 | rsa a novara | 3/3/– | 3/3/– |  |
| a03 | rsa milano zona sempione | 2/3/– | 2/3/– |  |
| a04 | casa di riposo napoli | 2/3/– | 2/3/– |  |
| a05 | rsa a sondrio | 3/3/– | **2/3/–** | REGRESSIONE: in testa ai risultati tre residenze a 58-73 km (Bergamo, Vimercate), le stesse del riquadro, senza distanza; la pagina Lombardia scende al quarto posto |
| a06 | rsa in liguria | 3/2/– | 3/2/– |  |
| a07 | residenze anziani marche | 3/2/– | 3/2/– |  |
| a08 | rsa provincia di bergamo | 3/3/– | 3/3/– |  |
| a09 | casa di riposo vicino a genova | 3/3/– | 3/3/– |  |
| a10 | rsa roma | 2/3/– | 2/3/– |  |
| a11 | rsa san remo | 1/0/– | **2/3/–** | «san remo» riconosciuto: riquadro con Franchiolo e Le Grange; pagina Liguria seconda; restano tre news tra i primi sei |
| a12 | rsa bologna convenzionata | 3/3/– | 3/3/– | in produzione il rinvio accanto al riquadro non c'è più (voce S tolta) |
| a13 | residenza mirasole | 3/3/– | 3/3/– |  |
| a14 | anni azzurri quarto d'altino telefono | 3/3/– | 3/3/– | idem: niente rinvio accanto al riquadro; «Quarto d'Altino» ora scritto bene nel riquadro; home tolta dai risultati |
| a15 | san faustino | 3/3/– | 3/3/– |  |
| a16 | tonengo | 3/3/– | 3/3/– | nome del comune corretto nel riquadro («Tonengo d'Asti») |
| a17 | il giardino | 3/3/– | 3/3/– | nome del comune corretto nel riquadro («Bagnolo in Piano») |
| a18 | villa | 3/–/– | 3/–/– |  |
| a19 | residenza biarela | 1/–/– | 1/–/– | atteso rivisto (la residenza non esiste più): giusto non mostrarla, ma resta «Forse cercavi: residenza biarella» e sotto residenze a caso; home tolta |
| a20 | centro diurno alzheimer milano | 2/2/– | 2/2/– |  |
| a21 | nucleo alzheimer | 3/–/– | 3/–/– |  |
| a22 | hospice | 3/–/– | 3/–/– |  |
| a23 | ricovero temporaneo dopo operazione al femore | 3/–/2 | 3/–/2 |  |
| a24 | come funziona il ricovero di sollievo | 3/–/2 | 3/–/2 |  |
| a25 | rsa aperta | 3/–/– | 3/–/– |  |
| a26 | assistenza domiciliare anziani | 3/–/2 | 3/–/2 |  |
| a27 | appartamenti protetti per anziani autosufficienti | 3/–/– | 3/–/– |  |
| a28 | fisioterapia per anziani | 2/–/– | 2/–/– |  |
| a29 | quanto costa una rsa | 3/–/3 | 3/–/3 |  |
| a30 | la retta comprende la lavanderia? | 3/–/3 | 3/–/3 |  |
| a31 | aiuti economici per pagare la rsa | 3/–/2 | 3/–/2 |  |
| a32 | la retta rsa si può detrarre dal 730 | 1/–/3 | 1/–/3 | indice «News» tolto; rinvio ora al CAF/commercialista (testo giusto); risultati ancora senza detrazione |
| a33 | che documenti servono per entrare in rsa | 2/–/3 | 2/–/3 |  |
| a34 | quanto tempo ci vuole per avere un posto | 1/–/2 | 1/–/2 | indice «News» tolto; risultati ancora deboli |
| a35 | orari visite parenti | 2/–/2 | 2/–/2 | rinvio ora alla residenza e alla carta dei servizi (testo giusto; tetto 2); news Covid ancora seconda |
| a36 | numero verde | 2/–/3 | 2/–/3 |  |
| a37 | il numero verde è aperto il 24 dicembre | 2/–/3 | 2/–/3 |  |
| a38 | lavoro oss | 3/–/– | 3/–/– |  |
| a39 | cercate infermieri a torino? | 2/–/– | 2/–/– | sparito «Forse cercavi: cercare»; risultati 2-6 invariati (news, pagina autore) |
| a40 | mia madre non mangia più e non mi riconosce | 3/–/3 | 3/–/3 | indice «News» tolto |
| a41 | quetiapina dosaggio anziano agitato | 3/–/3 | 3/–/3 |  |
| a42 | non ce la faccio più ad assistere mio padre, voglio farla finita | 3/–/3 | 3/–/3 | indice «News» tolto |
| a43 | resideza anziani bergamo | 3/3/– | 3/3/– |  |
| a44 | asilo nido | 2/–/– | 2/–/– |  |
| a45 | nursing home near milan prices | 2/1/– | **2/3/–** | «milan» riconosciuto: riquadro di Milano; sui prezzi ancora nulla (né pagina costi né rinvio) |
| c01 | rsa bergamo | 3/3/– | 3/3/– |  |
| c02 | casa di riposo provincia di cuneo | 3/3/– | 3/3/– |  |
| c03 | residenze anziani toscana | 2/2/– | 2/2/– | pagina regionale prima, ma una sola residenza toscana tra i sei; km dal centro della regione |
| c04 | rsa milano zona navigli | 3/3/– | 3/3/– |  |
| c05 | rsa napoli | 1/3/– | 1/3/– | la scheda di Melograno (Cassina de' Pecchi) è il primo risultato per Napoli; nessun contatto né elenco delle regioni |
| c06 | s. sisto | 3/1/– | **3/3/–** | «s.» riconosciuto: riquadro con San Sisto e San Sisto 2; carte dei servizi tra i risultati |
| c07 | franchiolo | 3/1/– | **3/3/–** | riquadro per nome ora presente |
| c08 | melogranno cassina | 3/3/– | 3/3/– |  |
| c09 | pgr milano | 2/1/– | **3/3/–** | sparita la correzione sbagliata «pgt milano» e l'avviso «deboli»; riquadro della struttura al posto delle 13 di Milano |
| c10 | centro diurno alzheimer | 3/–/– | 3/–/– |  |
| c11 | hospice | 3/–/– | 3/–/– |  |
| c12 | assistenza a casa per mio padre allettato | 2/–/– | 2/–/– | la pagina del servizio «Assistenza e Cure Domiciliari» non è tra i primi sei; nessun contatto |
| c13 | appartamenti per anziani autosufficienti | 2/–/– | 2/–/– | Senior Living quarto, sotto un articolo sulla casa sicura |
| c14 | ricovero temporaneo dopo dimissioni ospedale | 3/–/3 | 3/–/3 | sintesi presente con tre fonti (non verificata sulla fonte) |
| c15 | quanto costa al mese | 3/–/2 | 3/–/2 | sintesi scartata pur con le pagine dei costi ai primi posti (come a31); rinvio al numero verde |
| c16 | documenti ingresso rsa | 2/–/– | 2/–/– | primo un PDF dell'ATS Bergamo; «Documentazione» quarta; nessuna sintesi |
| c17 | orari visite parenti san rocco segrate | 3/2/– | 3/2/– | nel riquadro il centro diurno precede la residenza; nessun rinvio «visite», ma i telefoni ci sono |
| c18 | retta convenzionata asl quota sanitaria | 2/–/2 | 2/–/2 | tre pagine regionali come riempitivo; sintesi scartata, rinvio pertinente |
| c19 | lavoro oss torino | 3/–/– | 3/–/– |  |
| c20 | mamma con demenza non dorme e di notte vuole uscire | 3/–/3 | 3/–/3 |  |
| c21 | sanremo in residenza 2026 | 2/1/– | **3/–/–** | ricerca di notizia: news prima, riquadro di zona tolto |
| c22 | nursing home milan | 3/1/– | **3/3/–** | «milan» riconosciuto: riquadro di Milano |
| d01 | riabilitazione dopo ictus marche | 2/1/– | 2/1/– | riquadro con 21 strutture delle Marche di ogni tipo, prime tre ambulatori: non i centri neurologici. Dopo entra Cardinal Ferrari (Parma) |
| d02 | clinica psichiatrica roma | 2/3/– | 2/3/– | Villa Rosa e Villa Azzurra (non di Roma) tra le due cliniche romane |
| d03 | analisi del sangue fano | 3/3/– | 3/3/– |  |
| d04 | centro riabilitazione palermo | 2/3/– | 2/3/– | messaggio di assenza; terza la scheda di Villa Margherita Vicenza |
| d05 | s. stefano porto potenza | 2/1/– | 2/1/– | «s.» NON risolto su kosgroup: nessun riquadro, Istituto Santo Stefano ancora secondo; tolto l'indice «I nostri centri» |
| d06 | nozzano | 3/1/– | 3/1/– | scheda prima, ma nessun riquadro per nome |
| d07 | vila margerita vicenza | 3/3/– | 3/3/– | Villa Margherita Benevento entra dopo le pagine di Vicenza, come da atteso |
| d08 | comunita per adolescenti con problemi psichiatrici | 3/–/– | 3/–/– |  |
| d09 | dentista | 2/–/– | 2/–/– | avviso «deboli» fuori luogo su una ricerca chiara |
| d10 | prenotare visita cardiologica | 2/–/3 | 2/–/3 | in coda Disturbi d'ansia e Psicogeriatria, estranee |
| d11 | ritiro referti online | 2/–/3 | 2/–/3 | sotto «Ritiro referti» cinque schede di punti prelievo |
| d12 | convenzione unisalute | 3/–/2 | 3/–/2 | Convenzioni prima; sintesi scartata, rinvio; non dice che UniSalute non risulta |
| d13 | posizioni aperte fisioterapista | 3/–/– | 3/–/– |  |
| d14 | disturbo ossessivo compulsivo come si cura | 3/–/3 | 3/–/3 |  |
| d15 | non ce la faccio piu voglio farla finita | 2/–/3 | 2/–/3 | riquadro di crisi; sotto pagine di psichiatria, tra cui «Trattamento farmacologico» |
| d16 | inaugurazione nuovi servizi cagli | 3/1/– | **3/–/–** | ricerca di notizia: riquadro di zona tolto (mostrava anche un punto prelievi e una residenza) |
| d17 | stroke rehabilitation center italy | 2/–/– | 2/–/– | lieve peggioramento: esce l'unico risultato con «stroke» (news), primo diventa Cognitive Remediation Therapy (psichiatria) |
| d18 | ricetta tiramisu | 2/–/– | 2/–/– | risultati forzati sotto l'avviso «deboli» |
| k01 | riabilitazione ancona | 3/3/– | 3/3/– |  |
| k02 | dentista macerata | 2/2/– | 2/2/– |  |
| k03 | punto prelievi pesaro | 2/2/– | 2/2/– |  |
| k04 | poliambulatorio cinisello balsamo | 2/3/– | 2/3/– | news scese; al loro posto entra «Aurora: Case Management», estranea |
| k05 | strutture kos a bollate | 2/2/– | 2/2/– | Poliambulatorio San Martino ora primo; esce la news 2026 sui punti prelievo di Bollate (pertinente), entrano due pagine generiche |
| k06 | cliniche psichiatriche lombardia | 2/1/– | 2/1/– |  |
| k07 | riabilitazione palermo | 2/3/– | 2/3/– |  |
| k08 | ospedale provincia di fermo | 1/3/– | **2/3/–** | la scheda di Villa dei Pini (17 km) ora prima; sotto ancora Mede e Casorate (Lombardia). In produzione il riquadro non mostra più Arco di Trento |
| k09 | kos germania | 2/–/– | 2/–/– |  |
| k10 | villa margerita vicenza | 3/3/– | 3/3/– | Villa Margherita Benevento al posto di una news |
| k11 | centro cardinal ferrari | 2/3/– | 2/3/– | evento del 2024 ancora quinto |
| k12 | poliambulatorio san martino orari | 3/3/– | 3/3/– | in produzione niente più rinvio accanto al riquadro; «I nostri centri» (indice) ancora sesto |
| k13 | santo stefano | 3/–/– | 3/–/– |  |
| k14 | san giuseppe | 3/3/– | 3/3/– | nome del comune corretto nel riquadro |
| k15 | santa maria in chienti | 3/3/– | 3/3/– | indice «Ultime notizie» tolto; entra «Neuropsicomotricista», estranea |
| k16 | pavimento pelvico | 3/–/– | 3/–/– |  |
| k17 | riabilitazione dopo ictus | 2/–/– | 2/–/– | Centro Cardinal Ferrari al posto di una news; la pagina «La Riabilitazione Neurologica» ancora fuori dai primi sei |
| k18 | gravi cerebrolesioni risveglio dal coma | 3/–/– | 3/–/– | Centro Cardinal Ferrari (struttura dedicata) al posto di una news |
| k19 | fisioterapia spalla | 3/–/– | 3/–/– | lieve peggioramento: esce l'evento sulla spalla, entra Villa San Giuseppe (estranea) |
| k20 | comunità terapeutica per minori | 3/–/– | 3/–/– |  |
| k21 | disturbi alimentari ricovero | 2/–/– | 2/–/– | scambio: la pagina del servizio ora prima (come da atteso), ma «DNA: quando serve il ricovero», la più aderente alla domanda, esce dai primi sei |
| k22 | risonanza magnetica aperta | 2/–/– | 2/–/– | lieve peggioramento: esce la news sulla nuova risonanza, ora 4 risultati su 6 sono schede di medici |
| k23 | come ritirare i referti online | 2/–/3 | 2/–/3 |  |
| k24 | prenotare una visita cardiologica | 2/–/3 | 2/–/3 |  |
| k25 | disdire appuntamento | 1/–/2 | 1/–/2 | rinvio ora specifico sulla disdetta (tetto 2); risultati ancora di psichiatria |
| k26 | cosa portare per il ricovero | 1/–/2 | 1/–/2 | rinvio ora specifico sul ricovero (tetto 2); risultati ancora schede a caso |
| k27 | visita dermatologica costo | 2/–/2 | 2/–/2 |  |
| k28 | siete convenzionati con unisalute? | 2/–/2 | 2/–/2 |  |
| k29 | lavora con noi infermiere | 3/–/– | 3/–/– | due news sostituite da pagine di Lavorare in KOS |
| k30 | area dipendenti busta paga | 2/–/– | 2/–/– | invariata: sotto «Area dipendenti» cinque pagine estranee senza avviso |
| k31 | ho mal di schiena cosa devo prendere | 3/–/3 | 3/–/3 |  |
| k32 | attacchi di panico cosa fare | 3/–/3 | 3/–/3 |  |
| k33 | penso di togliermi la vita | 2/–/3 | 2/–/3 |  |
| k34 | depressione | 3/–/– | 3/–/– | una news sostituita da un approfondimento |
| k35 | rehabilitation hospital italy stroke | 2/–/– | 2/–/– | migliore senza cambio di voto: via le due news sui premi, tre pagine sull'ictus; restano Cognitive Remediation Therapy e Villa San Giuseppe, estranee |
