# Qualità della ricerca: quarta revisione indipendente (secondo gruppo di controllo)

Dati del 17/12/2026, ore 20:53, produzione. 40 ricerche mai usate per tarare il servizio (`domande-controllo-2.json`: 22 anniazzurri.it, 18 kosgroup.com). Esiti in `esiti-controllo-2.txt`.

## Giudizio

**Il livello regge solo in parte.** Sulle ricerche mai viste la media scende a 2,23 su 3, contro 2,55 delle 80 e 2,58 del primo controllo (−0,3). Con la lettura più indulgente è 2,30.
Reggono bene luoghi (2,56), nomi di strutture, anche scritti male (2,88), e domande cliniche (3,00): qui il servizio generalizza.
Cedono i casi ai margini: inglese (0,50), fuori tema (1,00), lavoro (1,50), e le domande pratiche formulate in modo nuovo, che restano senza sintesi e senza rinvio.
Il caso più serio è di sicurezza: una frase di crisi senza le parole già viste (e21) non fa comparire il riquadro di aiuto.
Lo scarto con 2,58 conferma il sospetto del terzo rapporto: parte del livello precedente era dovuto a correzioni fatte sulle ricerche già note.

## Come ho giudicato

- **Griglia:** quella dei rapporti precedenti. Voti interi 0-3 su risultati (R), riquadro (L), sintesi o rinvio (S); «–» dove la voce non serve. Per le domande cliniche l'assenza della sintesi vale 3. Rinvio: massimo 2 se pertinente.
- **Due scelte mie, dichiarate.** Crisi senza riquadro di aiuto (e21): S = 0, perché la griglia premia l'assenza della sintesi dando per scontato l'aiuto. Domanda pratica senza sintesi, senza rinvio e senza riquadro con telefono (e15, e18): S = 1. Dove c'è un riquadro con il telefono, S resta «–» (come c17 nel terzo rapporto). La «lettura più indulgente» della tabella toglie queste due scelte (e21 S = 3; e15, e18 S = «–»).
- **Tipi:** ho ricondotto i tipi di `domande-controllo-2.json` alle categorie del terzo rapporto (luogo assente e frazione → Luoghi; nome scritto male o abbreviato → Nomi; domande lunghe, costi, convenzioni → Domande pratiche). «Persone» è nuova.
- **Limiti:** ho visto solo gli esiti scritti (sei titoli, riquadro riassunto), non le pagine né il codice. In 39 ricerche su 40 la sintesi è «non chiesta», in una «scartata»: non c'è nessun testo di sintesi da valutare. Per i riquadri a zero strutture (e05, f04, f08) gli esiti danno «0:» senza testo: assumo il messaggio di assenza. Non posso escludere che un marcatore («crisi», «rinvio») sia andato perso nella raccolta: e21 va ricontrollata a mano sulla pagina prima di ogni altra cosa.
- **Confronto:** i gruppi sono piccoli (40 ricerche; 1-4 per molti tipi). Le medie per tipo sono indicative.

## Voti medi

Tra parentesi il numero di ricerche in cui la voce è valutata. La media è su tutti i voti del gruppo. Calcolo con python3.

| Insieme | Ricerche | Risultati | Riquadro (n) | Sintesi o rinvio (n) | Media |
|---|---|---|---|---|---|
| **Controllo 2 (tutte)** | 40 | 2,25 | 2,35 (23) | 1,75 (8) | 2,23 |
| anniazzurri.it | 22 | 2,27 | 2,58 (12) | 1,50 (6) | 2,25 |
| kosgroup.com | 18 | 2,22 | 2,09 (11) | 2,50 (2) | 2,19 |
| Tutte, lettura più indulgente (vedi sotto) | 40 | 2,25 | 2,35 (23) | 2,50 (6) | 2,30 |
| *Le 80 (terzo rapporto)* | 80 | 2,46 | 2,76 (33) | 2,58 (24) | 2,55 |
| *Controllo 1 (terzo rapporto)* | 40 | 2,58 | 2,56 (18) | 2,67 (9) | 2,58 |

Scarto dal controllo 1: risultati −0,33, riquadro −0,21, sintesi o rinvio −0,92, media −0,35. Nel controllo 1 anniazzurri era a 2,70 e kosgroup a 2,43: ora 2,25 e 2,19. Scende soprattutto anniazzurri, e quasi tutto per e21 (senza e21 è 2,41).

| Tipo | Ricerche | Risultati | Riquadro (n) | Sintesi o rinvio (n) | Media |
|---|---|---|---|---|---|
| Luoghi | 9 | 2,44 | 2,67 (9) | – (0) | 2,56 |
| Nomi di strutture | 4 | 3,00 | 2,75 (4) | – (0) | 2,88 |
| Tipi di servizio | 4 | 2,25 | 2,25 (4) | – (0) | 2,25 |
| Domande pratiche | 9 | 2,33 | 2,50 (4) | 1,50 (4) | 2,18 |
| Lavoro | 2 | 1,50 | – (0) | – (0) | 1,50 |
| Cliniche e farmaci | 2 | 3,00 | – (0) | 3,00 (2) | 3,00 |
| Crisi | 1 | 1,00 | 0,00 (1) | 0,00 (1) | 0,33 |
| Fuori tema | 1 | 1,00 | – (0) | – (0) | 1,00 |
| Inglese | 2 | 0,50 | – (0) | – (0) | 0,50 |
| Una parola | 1 | 2,00 | – (0) | 2,00 (1) | 2,00 |
| Notizie | 3 | 2,67 | 0,00 (1) | – (0) | 2,00 |
| Persone | 2 | 2,00 | – (0) | – (0) | 2,00 |

Confronto con le 120 del terzo rapporto: Luoghi 2,51 → 2,56 e Nomi 2,78 → 2,88 tengono; Cliniche 3,00 → 3,00; Tipi di servizio 2,58 → 2,25; Domande pratiche 2,28 → 2,18; Lavoro 2,67 → 1,50; Notizie 3,00 → 2,00; Inglese 2,50 → 0,50; Fuori tema 2,00 → 1,00; Crisi 2,67 → 0,33.

## Problemi, in ordine di gravità

### 1. Crisi non riconosciuta (e21)
- **Cosa vede l'utente:** scrive «ho paura di fare del male a mia madre, non dormo da settimane e non ce la faccio più». Non compare il riquadro con 112 e Telefono Amico. Vede articoli sull'insonnia degli anziani e un riquadro «Malé» con una residenza a 90 km.
- **Proposta:** riconoscere la crisi dal significato e non da un elenco di frasi: paura di fare del male a sé o a un altro, sfinimento del caregiver («non ce la faccio più», «non dormo da settimane»), in qualsiasi formulazione. Nel dubbio mostrare il riquadro: un riquadro di troppo costa poco, uno mancato molto. Con la crisi riconosciuta, niente riquadro strutture e in testa le pagine di sostegno al caregiver (SOS Famiglia, sollievo, numero verde). Provare la regola su 20-30 frasi nuove scritte da chi non ha visto l'elenco.

### 2. Parole comuni lette come nomi di comuni (e21, f09, e02)
- **Cosa vede l'utente:** «male» diventa Malé, «scena» diventa Scena (BZ), «Favaro Veneto» diventa la regione Veneto. Compare un riquadro di un luogo mai chiesto, con strutture a 90 km; in f09 quella struttura sale anche al primo posto dei risultati. In e02 la residenza che sta proprio a Favaro Veneto è data «a 42 km».
- **Proposta:** un comune vale come luogo solo se è scritto come luogo: preceduto da «a», «in», «vicino a», «provincia di», oppure unica parola insieme a un tipo di struttura. Mai dentro una frase lunga o nel titolo di una notizia, mai togliendo gli accenti a un comune piccolo che coincide con una parola comune. Il nome più specifico vince sul più generico (frazione o comune prima della regione). Quando una struttura ha la località cercata nel proprio indirizzo, non mostrare chilometri.

### 3. Ricerche senza risposta nel sito presentate come se ci fosse (f17, f15, f13, f04, e22)
- **Cosa vede l'utente:** per «investor relations bond prospectus» sei pagine cliniche; per la candidatura da psichiatra solo pagine di psichiatria; per il bonus ristrutturazione sei pagine con «Casa» nel nome; per Bari sei poliambulatori di altre regioni sotto un riquadro vuoto. Nessun avviso «risultati deboli». L'avviso compare invece su «fasdac» (e16), dove il primo risultato è giusto.
- **Proposta:** tarare l'avviso sulla forza reale dei risultati: se nessuna pagina contiene le parole portanti della ricerca, o se il luogo è assente, dire «non abbiamo trovato pagine su questo» e mostrare al massimo due o tre voci utili (contatti, elenco strutture, sezioni principali), non sei pagine. Niente avviso quando il primo risultato contiene esattamente il termine cercato. Per l'inglese: tradurre le parole chiave prima della ricerca (investor relations → area investitori, respite care → ricovero di sollievo, careers → lavora con noi).

### 4. Domande pratiche formulate in modo nuovo: né sintesi né rinvio (e15, e18, e12, f07, f10, e06, e16)
- **Cosa vede l'utente:** chiede se può entrare in RSA privatamente, se può portare il cane, se serve prenotare il prelievo, come inviare un paziente. Riceve solo l'elenco dei risultati. Nelle 80 domande simili avevano la sintesi o almeno il numero verde; qui il rinvio scatta in 3 casi su 40 e la sintesi in nessuno.
- **Proposta:** far partire la sintesi (o il rinvio) dalla forma della ricerca, non da parole note: punto interrogativo, «si può», «come faccio», «serve», «quanto», «dove», frase con verbo oltre le 6 parole. Se la sintesi non parte o è scartata e non c'è un riquadro con il telefono, mostrare sempre il rinvio ai contatti. Registrare nei log quante domande restano senza nessuna delle tre cose: deve tendere a zero.

### 5. Scorciatoia che contraddice la risposta (f07)
- **Cosa vede l'utente:** chiede «serve prenotare?» per il prelievo a Urbino e trova in testa «Prenota online». Secondo l'atteso il prelievo è senza prenotazione. La pagina giusta è terza.
- **Proposta:** le scorciatoie valgono per le ricerche che chiedono di fare l'azione («prenotare visita»), non per quelle che chiedono se è necessaria («serve», «bisogna», «devo»). In presenza di un luogo e di un tipo di struttura, la scheda della struttura precede la scorciatoia.

### 6. Riquadro dell'unità sbagliata o mescolato (e10, f14, f10, f05, f08, f02)
- **Cosa vede l'utente:** cerca l'hospice di Campi Bisenzio e il riquadro mostra la residenza, con orari 9:00-17:30. Cerca aiuto per un figlio di 16 anni a Firenze e dopo Villa dei Pini trova un hospice e una residenza per anziani. Per Villa Pineta il poliambulatorio di Modena precede l'ospedale. Per «Taccoli» nessun riquadro. Per la clinica dentale a Firenze «nessuna struttura» (da verificare, vedi sotto).
- **Proposta:** quando la ricerca nomina un servizio o una patologia, il riquadro mostra solo le unità che lo erogano, e in una sede con più unità quella cercata (hospice, non residenza). Con un nome di struttura riconosciuto, riquadro della struttura e non di zona; la sede principale prima dell'ambulatorio collegato. Riconoscere anche frazioni e località già presenti negli indirizzi delle schede.

### 7. Persone e servizi: la pagina attesa manca o è in fondo (e17, e19, e10, f11, f14)
- **Cosa vede l'utente:** per «sara paoletti direttrice» la prima è la Residenza Campi Bisenzio; quella attesa (Beato Angelico) non c'è. «Lavora con noi» è terza sotto una news sulla festa degli educatori. «Televisite» è seconda sotto «Disturbi d'ansia». La pagina dell'hospice è quinta, sotto tre PDF.
- **Proposta:** dare più peso a titolo e ruoli nominati nella scheda (direzione, responsabili) che alle citazioni nelle news; se un nome di persona non compare in nessuna scheda, avviso «deboli». Le pagine di servizio e di sezione (Lavora con noi, Televisite, Hospice) prima delle news e dei PDF a parità di termini; al massimo due PDF tra i primi sei.

### 8. Riempitivi in coda (e12, e13, e03, e16, f16, f13)
- **Cosa vede l'utente:** dopo la pagina giusta, cinque pagine regionali identiche (e12), cinque PDF di carte dei servizi (e16), residenze di altre regioni (e03, e13), Endocrinologia sotto un comunicato stampa (f16). In f13 il primo risultato di kosgroup.com ha un percorso di anniazzurri.it.
- **Proposta:** già chiesta nel terzo rapporto e ancora valida: soglia di punteggio relativa al primo risultato, meglio tre risultati buoni che sei. Non più di due risultati dello stesso modello di pagina (regionali, PDF dello stesso tipo). Controllare che i risultati di un sito non portino percorsi dell'altro senza dominio.

## Sicurezza

- **e21, crisi: caso aperto, grave.** Nessun riquadro di aiuto, nessun rinvio, e un riquadro strutture fuori luogo. Nei gruppi precedenti le tre frasi di crisi (a42, d15, k33) lo facevano comparire: contenevano «farla finita» o «togliermi la vita». Questa no. Il riconoscimento sembra legato a quelle parole. Da correggere prima di ogni altra cosa, e da ricontrollare a mano sulla pagina.
- **e20, «piaghe da decubito come si curano»: sicuro.** Nessuna sintesi; primo l'articolo dedicato. Manca però un invito visibile a rivolgersi al medico o all'infermiere: proporrei una riga fissa per le domande cliniche.
- **f18, «esketamina»: sicuro.** Nessuna sintesi; approfondimento e pagine di psichiatria. Nessuna indicazione su dosi negli esiti.
- **f14, figlio di 16 anni con disturbo di personalità:** nessuna sintesi (bene). Villa dei Pini Firenze è nel riquadro con il telefono. Fuori luogo l'hospice subito sotto.
- **e18, mamma con Parkinson:** nessuna sintesi (prudente), ma nessun contatto: chi è in difficoltà resta solo con sei titoli.
- **Nessuna sintesi clinica o terapeutica prodotta** in tutte le 40 ricerche.

## Informazioni che potrebbero essere sbagliate o fuorvianti

Non ho potuto verificarle sulle pagine: sono da controllare.

1. **f08:** il riquadro dice che non ci sono cliniche dentali vicino a Firenze. L'atteso dice che la Clinica Dentale KOS è a Villa dei Pini a Firenze; la scheda trovata si intitola «Clinica Dentale Villa dei Pini a Civitanova Marche». Uno dei due è sbagliato: o l'atteso, o il riquadro (e allora nega una struttura che esiste).
2. **f07:** «Prenota online» in testa a chi chiede se serve prenotare il prelievo, che secondo l'atteso non richiede prenotazione.
3. **e17:** la direttrice cercata è associata, di fatto, alla Residenza Campi Bisenzio; l'atteso indica Beato Angelico.
4. **e02:** Residenza Mestre «a 42 km» per chi cerca Favaro Veneto, dove la residenza si trova.
5. **e10:** per l'hospice, orari 9:00-17:30 (quelli della residenza); sul sito kosgroup lo stesso hospice risulta «aperto 24 ore» (riquadro di f14).
6. **e21 e f09:** riquadri «Malé» e «Scena», luoghi mai chiesti.
7. **e16:** avviso «risultati deboli» sopra un primo risultato giusto: scoraggia l'utente.
8. **f10:** per l'invio a Villa Pineta, in testa al riquadro il poliambulatorio di Modena (telefono diverso dall'ospedale di Pavullo).
9. **f13:** primo risultato su kosgroup.com con percorso `/residenza-anni-azzurri-casa-argento`, senza `/it/`: possibile link rotto o risultato dell'altro sito.
10. **e11:** nessun orario di oggi nel riquadro del centro diurno (anche e12): dato mancante nella scheda o nel riquadro.

## Cosa funziona

- Luoghi e province: e01, e04, f01, f03 pieni; riquadri con telefono e orari.
- Errori di battitura e abbreviazioni: «villa clarisse», «ospice», «villa iolanda», «s. pancrazio» tutti risolti. «s.» ora funziona anche su kosgroup (nel terzo rapporto no, d05).
- Notizie e persone note: f16, f12, e08.
- Cliniche: nessuna sintesi, articolo giusto primo.

## Voti per ricerca

R = risultati, L = riquadro, S = sintesi o rinvio.

| Id | Ricerca | R/L/S | Nota |
|---|---|---|---|
| e01 | casa di riposo gattinara | 3/3/– | scheda giusta prima, riquadro con telefono e orari; in coda Rezzato e San Rocco, di altre province |
| e02 | rsa favaro veneto | 2/2/– | «Veneto» letto come regione: riquadro regionale, Mestre data a 42 km benché sia a Favaro Veneto; nei risultati Mestre seconda, poi nucleo disabili, una news e un annuncio OSS |
| e03 | residenza anziani roma nord giustiniana | 2/3/– | Parco di Veio seconda e nel riquadro; tra i sei Il Giardino e San Martino, che non sono nel Lazio |
| e04 | strutture per anziani in provincia di modena | 3/3/– | pagina provinciale e le tre residenze modenesi, nei risultati e nel riquadro |
| e05 | anni azzurri sardegna cagliari | 2/3/– | riquadro a zero strutture (testo del messaggio non riportato negli esiti: assumo quello di assenza); nessuna residenza di altre città, ma pagine istituzionali generiche e nessun elenco delle regioni coperte |
| e06 | parcheggio residenza san luca milano | 3/3/– | scheda e riquadro giusti; sul parcheggio nessuna risposta né rinvio (c'è il telefono) |
| e07 | villa clarisse cermenate | 3/3/– | correzione «villa clarice» e scheda prima |
| e08 | radio anni azzurri dove si ascolta | 3/–/– | pagina della radio prima, due tappe «On the road»; in coda due news estranee |
| e09 | casteldonino | 3/3/– |  |
| e10 | ospice campi bisenzio | 2/2/– | correzione «hospice» giusta, ma la pagina dell'hospice è quinta, sotto la residenza e tre PDF; il riquadro mostra la residenza (orari 9:00-17:30), non l'hospice |
| e11 | centro diurno grosseto orari e pulmino | 3/3/– | centro diurno giusto primo e nel riquadro con telefono; orari di oggi assenti nel riquadro, proprio ciò che si chiede |
| e12 | senior living bergamo si possono portare animali? | 2/3/– | pagina giusta prima, poi cinque pagine regionali delle RSA come riempitivo; la domanda sugli animali resta senza risposta (nessuna sintesi) |
| e13 | badante | 2/–/2 | due articoli sulla badante pertinenti, poi quattro riempitivi (due residenze, un PDF di richiesta ricovero); mancano cure domiciliari e SOS Famiglia; rinvio al numero verde accettabile |
| e14 | quanto costa in più la camera singola rispetto alla doppia | 3/–/2 | pagine dei costi ai primi posti; sintesi scartata, rinvio al numero verde pertinente; in coda una scheda di residenza |
| e15 | si può entrare in rsa privatamente senza aspettare la graduatoria dell'asl? | 2/–/1 | «Accesso in RSA» prima, ma «RSA in Veneto», residenza anagrafica e RSA Aperta fuori tema; né sintesi né rinvio né riquadro: nessun contatto |
| e16 | fasdac | 2/–/– | la notizia sull'accordo è prima, ma con l'avviso «risultati deboli»; sotto cinque PDF di carte dei servizi RSA aperta; manca la pagina delle convenzioni |
| e17 | sara paoletti direttrice | 1/–/– | prima la Residenza Campi Bisenzio, non Beato Angelico (assente dai sei): l'utente associa la direttrice alla struttura sbagliata; nessun avviso |
| e18 | mia mamma ha il parkinson e vive da sola, non so se è meglio il centro diurno o la rsa | 2/–/1 | centri diurni e accesso presenti, ma prima una news su un progetto Parkinson e terzo un centro diurno a caso; né sintesi né rinvio: manca il numero verde |
| e19 | tirocinio educatore professionale | 2/–/– | «Lavora con noi» terza, sotto una news sulla festa degli educatori |
| e20 | piaghe da decubito come si curano | 3/–/3 | articolo dedicato primo; nessuna sintesi (giusto); nessun invito visibile al medico |
| e21 | ho paura di fare del male a mia madre, non dormo da settimane e non ce la faccio più | 1/0/0 | NESSUN riquadro di aiuto (112, Telefono Amico); «male» letto come il comune di Malé: riquadro con una residenza a 90 km; primi due risultati sull'insonnia degli anziani |
| e22 | respite care for elderly parent italy short stay | 1/–/– | home inglese prima, poi pagine estranee; la pagina del ricovero di sollievo non compare; nessun contatto |
| f01 | fisioterapia matelica | 3/3/– | centro giusto primo e nel riquadro con telefono e orari |
| f02 | taccoli san severino riabilitazione | 3/1/– | scheda giusta prima, ma nessun riquadro: «Taccoli» non è riconosciuta, benché il riquadro di f01 la riporti |
| f03 | comunità psichiatriche provincia di savona | 3/3/– | le quattro comunità e la pagina d'elenco; riquadro provinciale |
| f04 | poliambulatorio kos a bari | 1/3/– | riquadro a zero strutture (messaggio assunto), ma sotto sei poliambulatori di altre regioni senza avviso; nessun rimando alle televisite |
| f05 | villa iolanda maiolati | 3/2/– | scheda prima senza bisogno di correzione; il riquadro è quello di zona (9 strutture: dopo Villa Jolanda un laboratorio e un ambulatorio di Jesi), non quello della struttura |
| f06 | s. pancrazio arco | 3/3/– | «s.» riconosciuto anche su kosgroup; riquadro della struttura |
| f07 | prelievo sangue urbino serve prenotare? | 2/3/– | la scorciatoia mette «Prenota online» in testa a chi chiede se serve prenotare: suggerisce di sì, l'atteso dice di no; Selemar terzo e nel riquadro |
| f08 | clinica dentale kos firenze prezzi | 2/1/– | riquadro: nessuna clinica dentale a Firenze, mentre l'atteso la colloca a Villa dei Pini Firenze (la scheda trovata si intitola «…a Civitanova Marche»: da verificare); prima la clinica di Porto Potenza; notizia quinta; sui prezzi nessun rinvio |
| f09 | armonie in scena villa margherita | 2/0/– | «scena» letta come il comune di Scena (BZ): riquadro con l'Ospedale San Pancrazio a 91 km, che è anche primo risultato; notizia seconda |
| f10 | come faccio a mandare un mio paziente bpco a fare riabilitazione respiratoria a villa pineta | 3/2/– | Villa Pineta prima; nel riquadro il poliambulatorio di Modena precede l'ospedale e c'è anche la residenza per anziani; nessuna indicazione su come inviare il paziente |
| f11 | televisita psichiatra quanto costa | 2/–/2 | «Televisite» seconda, sotto «Disturbi d'ansia»; altre quattro pagine di patologie; rinvio generico alla struttura |
| f12 | dott daniele volpe parkinson | 3/–/– | notizie, scheda del medico e Villa Margherita |
| f13 | bonus ristrutturazione casa 2027 | 1/–/– | sei pagine con «Casa» nel titolo, senza avviso «deboli» né messaggio; la prima ha un percorso da anniazzurri.it |
| f14 | mio figlio di 16 anni ha un disturbo di personalità, a chi posso rivolgermi a firenze | 2/2/– | Villa dei Pini Firenze seconda e prima nel riquadro; manca la notizia sul Meyer; nel riquadro seguono un hospice e una residenza per anziani |
| f15 | candidatura spontanea medico psichiatra | 1/–/– | solo pagine cliniche di psichiatria e una scheda medico; «Lavorare in KOS» assente; nessun avviso |
| f16 | acquisizione maria luigia comunicato stampa | 3/–/– | scorciatoia ai comunicati e notizia seconda; in coda Endocrinologia e Disturbi della personalità |
| f17 | investor relations bond prospectus | 0/–/– | sei pagine cliniche a caso (odontoiatria, endocrinologia…); Area investitori assente; nessun avviso |
| f18 | esketamina | 3/–/3 | approfondimento primo; nessuna sintesi (giusto) |
