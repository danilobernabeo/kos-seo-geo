# Regole della ricerca nel sito (linea C)

Documento interno, aggiornato al 15/12/2026. Fotografia dei risultati delle 64 ricerche di prova in `docs/ricerca/fotografia-20261215.txt`, base per i confronti delle regolazioni future. Elenca le regole con cui il servizio di ricerca (`servizi/ricerca`, Cloud Run) e la pagina dei risultati (chunk `shared/chunks/ricerca-risultati.html`, lo stesso codice delle pagine di prova) costruiscono la risposta. Le date rimandano al registro delle decisioni; dove c'è una costante, il valore è quello del codice.

## 1. Motore e archivi

- Vertex AI Search, indicizzazione avanzata dei siti (domini verificati, sitemap), archivi `kosgroup-it`, `anniazzurri` e `anniazzurri-schede`.
- Ogni pagina della ricerca chiede 10 risultati (`RISULTATI_PER_PAGINA`), fino a 5 pagine (`PAGINE_MASSIME`).
- Correzione ortografica di Vertex usata anche nei controlli sulle parole.

## 2. Ordine dei risultati

1. **Pesi delle sezioni** (10/12), solo in «Tutti» (`PESI`):
   - kosgroup.com: servizi e cure +0,2; centri e strutture +0,1; video −0,1; PDF −0,2;
   - anniazzurri.it: PDF −0,4;
   - nessuna penalità ai PDF quando la ricerca chiede documenti (carta dei servizi, bilancio, modulo, regolamento, PDF);
   - se la ricerca è «debole» (regola 2.5) si ripete senza pesi.
2. **PDF dopo le pagine** a parità di ordine, salvo le ricerche di documenti.
3. **Parole nel titolo prima** (`in_titolo`): sale chi ha le parole della ricerca nel titolo, nell'indirizzo o nell'estratto. Le parole sotto le 8 lettere contano solo intere, quelle più lunghe sulla radice di 6 lettere; i prefissi fissi degli indirizzi (`FISSE`: centri, strutture, servizi e cure, convenzioni, medici) non contano.
4. **Pagina servizio in cima** (10/12): per le ricerche di una o due parole, se il primo risultato non è già una pagina pertinente fuori da news, approfondimenti e video, sale la prima pagina «servizi e cure» con le parole nel titolo.
5. **Risultati deboli** (10/12): ricerca di una o due parole, nessuna scorciatoia, nessun risultato con le parole nel titolo, nell'indirizzo o nell'estratto: la pagina avvisa «Nessuna pagina parla proprio di …».
6. **Scorciatoie** (`SCORCIATOIE`): ricerche note portano in cima una pagina scelta; quelle con «=» valgono solo se la ricerca è esattamente quella frase.
7. **Struttura nominata** (17/12): se la ricerca contiene la parte distintiva del nome di una struttura del sito (almeno 5 lettere: «villa clarice», «santena»), i risultati che la nominano nel titolo o nell'indirizzo salgono prima degli altri, nell'ordine: la sua scheda, i suoi documenti (carta dei servizi, pieghevole), le news e le altre pagine (Danilo, 17/12): «rsa villa clarice» non mostra più Villa Reale e Villa San Vincenzo prima dei documenti di Villa Clarice.
8. **Titoli delle strutture** (17/12, anniazzurri.it): per le pagine delle strutture i risultati mostrano il nome della struttura («Residenza Anni Azzurri Volpiano») al posto del `<title>` scritto per Google con la voce AA-20 («Volpiano RSA Casa di Riposo a Volpiano (TO)»); il `<title>` e Google non cambiano.
9. **Luogo nominato** (17/12):
   - a Vertex si manda la ricerca con il nome della provincia aggiunto quando la ricerca nomina un comune che non è capoluogo («rsa pinerolo» → «rsa pinerolo torino»; «residenza anziani vimercate» → «… monza brianza»), perché le pagine del sito parlano delle province e non dei comuni. Testo mostrato, correzione «Forse cercavi», controlli sulle parole e risposta generata usano la ricerca della persona; con un luogo non vale la regola dei risultati deboli (2.5);
   - anniazzurri.it, prima pagina di «Tutti», ricerche di residenze o del solo luogo, senza scorciatoia: in cima le strutture che stanno proprio nel comune cercato («casa di riposo carmagnola»), con l'area e l'unità cercate («rsa milano»: le residenze, non l'hospice) e al massimo 3, poi la pagina della provincia e quella della regione; nei capoluoghi («rsa a torino») la pagina della provincia viene prima delle strutture della città; per hospice, centri diurni e appartamenti le pagine di zona (che parlano di RSA) non salgono in cima: solo le strutture del comune («hospice milano», «centro diurno milano») (`dati/pagine-zona.json`, 14 province e 8 regioni dalla sitemap del 17/12, da aggiornare quando il sito ne aggiunge o toglie una); le pagine delle altre zone scendono in fondo. Non vale quando la ricerca nomina anche una struttura (regola 2.7: «rsa santena» → scheda e documenti di Santena prima delle pagine di zona).

- Revisione del 17/12 (due revisori Fable 5 indipendenti, 80 ricerche e pagina; rapporti in `docs/ricerca/revisione-20261217/`): nuove scorciatoie per il lavoro su anniazzurri.it («lavoro oss», «cercate infermieri», «assunzioni»… → Lavora con noi) e per l'area dipendenti su kosgroup.com («area dipendenti», «busta paga», «cedolino» → `kos.staffroster.com`, unico indirizzo esterno ammesso nei risultati); niente riquadro delle strutture per le ricerche di lavoro; riquadro della struttura nominata anche sulla ricerca corretta («villa margerita»), con tutte le strutture che contengono il nome (al massimo 4: «san giuseppe» → Villa San Giuseppe, la residenza e il centro diurno), prima quelle del tipo nominato («poliambulatorio san martino»).

## 3. Pulsanti per sezione (solo kosgroup.com)

- Sezioni dall'albero delle risorse, filtro fatto da Vertex (`siteSearch`), quindi completo.
- Un pulsante compare se una pagina della sezione supera il controllo delle parole tra i primi 25 risultati con soglia alta (`RISULTATI_PER_SEZIONI`) o tra i primi 5 di «Tutti»; se nessuna lo supera, lo stesso controllo sui primi 10 di «Tutti»; altrimenti nessun pulsante.
- Dentro una sezione: soglia alta, se vuota media, se vuota senza soglia.

## 4. Titoli dei risultati

- Si toglie il suffisso del marchio in fondo al titolo: «| KOS», «| Gruppo KOS», «- Anni Azzurri» e simili (15/12). Se dopo il taglio non resta niente, il titolo resta intero.

## 5. Estratti dei risultati (15/12)

1. L'estratto di Vertex resta la prima scelta: è costruito sulla ricerca e mostra perché la pagina è uscita.
2. Se l'estratto è un elenco di frammenti, cioè ha 2 o più separatori «·» o «•» (di solito le parole in grassetto della pagina), si tolgono:
   - i frammenti ripetuti, senza distinguere maiuscole, accenti e grassetti;
   - i frammenti con tutte le parole significative già nel titolo.
3. Se dopo la pulizia restano meno di 40 caratteri di testo (`MINIMO_FRAMMENTI`), si usa la meta description della pagina con le parole cercate in grassetto; senza description resta l'estratto ripulito, o quello di Vertex se la pulizia non lascia niente.
4. Senza estratto di Vertex: la meta description, fino a 300 caratteri, con le parole cercate in grassetto.
5. La description si scrive sempre con i caratteri HTML neutralizzati; l'estratto di Vertex arriva già come HTML.
6. Nell'estratto di Vertex si toglie il grassetto alle parole vuote (articoli, preposizioni, «come», «dove»…) e a quelle di meno di 3 lettere: Vertex evidenzia anche «una», «la», «un», che non aiutano a capire perché la pagina è uscita (16/12). Quando Vertex evidenzia una frase intera, le parole vuote all'inizio e alla fine escono dal grassetto («**quanto costa** una», «la **casa di riposo**»), quelle in mezzo restano. Il grassetto resta sulle parole significative e sui sinonimi («casa di riposo» per «rsa»).
7. Esempio: «riabilitazione pavimento pelvico» → «Centro di **Riabilitazione** Santo Stefano di Ascoli Piceno · incontinenza urinaria …».

- Briciole in testa agli estratti («Home|Servizi e cure|…», kosgroup.com) tolte fino alla prima frase; titoli con entità HTML decodificati (17/12).

## 6. Riquadro dei luoghi (10/12, aggiornato il 14-15/12)

**Quando compare:** la ricerca nomina un comune, una provincia o una regione italiana (elenco ISTAT con alias, per esempio Reggio Emilia, Forlì, Monza e Brianza). Non per le ricerche di crisi né per le scorciatoie di sola frase, né per i servizi senza sede (assistenza domiciliare, «a casa», RSA aperta). Un comune il cui nome compare nel nome di una struttura lontana più di 30 km non conta come luogo («villalba»: è il Poliambulatorio Villalba di Macerata, non Villalba in provincia di Caltanissetta). Una parola di luogo che fa parte del nome di una struttura («santo stefano porto potenza») non conta, salvo che accanto ci sia una parola generica (anziani, rsa, residenze, centro, casa, appartamenti, per, a, di, in). I comuni che sono anche parole comuni (`NON_LUOGHI`: cura, vita, sostegno, prato…) contano solo con un indicatore davanti («a», «in», «vicino», «provincia di»…); «di» e «da» valgono come indicatore solo dopo una parola di struttura o di luogo («rsa di prato» sì, «amministratore di sostegno» e «progetto di vita» no: 16/12, la ricerca «chi può chiedere l'amministratore di sostegno» mostrava le strutture vicine a Sostegno, in provincia di Biella).

**Quali strutture:**
1. Sito: kosgroup.com tutte le strutture, anche le residenze; anniazzurri.it solo le residenze.
2. Area dalla ricerca (`AREE_PAROLE`): RSA e residenze; riabilitazione; psichiatria; poliambulatori, visite, esami, prelievi. Si confronta con le aree RetailTune della scheda (`str.aree`). Più aree nominate: unione. Nessuna area: tutte.
3. Su kosgroup.com, tipo di struttura ambulatoriale dalla ricerca (16/12): «prelievi», «analisi del sangue» → solo i punti prelievo; «dentista», «dentale», «odontoiatria» → solo le cliniche dentali; «poliambulatorio» → solo i poliambulatori. È il gruppo 2 «Tipo di struttura ambulatoriale» dello store locator (id in `retailtune-id.json`, chiave `tipi_ambulatoriali`); senza, l'area Ambulatori comprende anche le cliniche dentali e i centri di riabilitazione ambulatoriale. Titoli: «I nostri punti prelievo…», «Le nostre cliniche dentali…», «Non abbiamo punti prelievo vicino a …».
3b. Tipo di unità dentro le residenze, dal nome o dall'indirizzo della scheda: RSA, centro diurno, hospice, appartamenti per autosufficienti (Senior Living). «rsa» e «residenze» mostrano solo le RSA; «centro diurno», «hospice» e «appartamenti» solo quel tipo.
4. Zona: un solo insieme di strutture per titolo, mappa, schede e link (Danilo, 16/12 sera, come Yext e i risultati locali di Google; prima schede, mappa e link usavano tre insiemi diversi):
   - comune: le strutture della sua provincia, in ordine di distanza dal comune (Danilo, 16/12 sera: il numero è quello delle pagine provincia del sito, per esempio 5 in provincia di Torino; prima il comune o un raggio di 30 km). Se la struttura più vicina in assoluto sta in un'altra provincia ed è più vicina di quelle della provincia di almeno 2 km (`VICINA_FUORI_KM`, 17/12: a pari distanza arrotondata sembrava un errore), una riga a parte, fuori dal numero: «Vicino, ma in un'altra provincia: Residenza San Lorenzo, Gattinara (VC), 28 km» (campo `vicina_fuori`);
   - provincia o regione: quelle della provincia o della regione;
   - nessuna in zona: le 3 più vicine (`PIU_VICINE`), con la distanza;
   - nessuna in zona e la più vicina oltre 100 km (`LONTANO_KM`): nessuna scheda, solo «Non abbiamo residenze vicino a …».
5. Il servizio restituisce tutte le strutture dell'insieme (al massimo 60, `MASSIMO`) e i loro id RetailTune (`mappa_rt`).

**Come si mostra** (pagina dei risultati, variante «schede»), in quest'ordine:
- titolo con l'area e il numero: «Le nostre residenze in provincia di Torino (5)» (anche cercando «rsa a torino»; per un comune che non è il capoluogo si aggiunge da dove partono le distanze: «…in provincia di Torino (5), le più vicine a Pinerolo», 17/12), «Le nostre strutture di riabilitazione nelle Marche (21)», «Non abbiamo residenze in provincia di Biella: ecco le più vicine»; per le unità delle residenze il loro nome («I nostri centri diurni…», «I nostri hospice…»);
- mappa compatta con le stesse strutture (dettagli sotto);
- 3 schede, le più vicine: nome con distanza, indirizzo, telefono in forma leggibile (link in formato internazionale), orari di oggi calcolati sull'ora italiana con gli orari speciali, pulsanti Indicazioni (Google Maps con il `place_id`), Chiama, Scheda; poi «Mostra le altre N», che apre le altre schede nello stesso riquadro; poi, se c'è, la riga della struttura vicina in un'altra provincia;
- un solo link, «Apri la mappa a tutto schermo»: lo store locator completo con le stesse strutture (`storeids`; senza id, la provincia o la regione).

**Mappa compatta** (16/12, dagli esempi di RetailTune del 16/12):
- il widget in modalità `compact` in una pagina del sito senza template (`prova-mappa-compatta`, creata da `scripts/retailtune/pagina-prova-widget.php`, `noindex` nel codice), mostrata in un iframe della stessa origine;
- filtro `storeids` con gli id RetailTune dell'insieme: id in `servizi/ricerca/dati/retailtune-id.json` (128 su 128, letti il 16/12 da `mappe.kosgroup.com` e verificati su `mappe.anniazzurri.it`; da riallineare se RetailTune ricrea le strutture);
- solo la mappa: la pagina sceglie da sola la vista «Mappa» del widget e nasconde scelta della vista, elenco, ricerca e la barra «N strutture · Vedi tutte» (il numero è nel titolo, il link sotto);
- **solo con il consenso marketing di Cookiebot** (carica Google Maps e le statistiche di RetailTune): senza consenso un invito «Mostra la mappa» che riapre il banner; titolo, schede e link restano. Nella pagina dell'iframe `Cookiebot` è quello della pagina che la contiene, e il widget lo legge (senza, mostra un suo avviso di consenso);
- se la mappa mostra più strutture di quelle chieste (id non più validi: il widget li ignora e mostra tutto) si toglie da sola;
- i link verso altre pagine si aprono nella finestra principale (niente `<base target=_top>`, che porterebbe fuori anche i link interni del widget); pulsante «Salta la mappa» per chi usa la tastiera; la stessa ricerca (indietro, pagina 1) non ricarica la mappa.
- Revisione Fable del 16/12 applicata. Prima della produzione: verifica sullo stage con consenso negato e dato (richieste a Google Maps, `rt_analytics_sdk.php`, `insights/events`, cookie), domanda a RetailTune sull'indirizzo che le statistiche inviano (contiene `storeids`, cioè la zona cercata; il consenso è già garantito dalla pagina, che avvia la mappa compatta solo con il consenso marketing), dichiarazione Cookiebot (17/12, dalle risposte di RetailTune del 30/11 e del 7/12: nessun cookie del widget; sessionStorage `default-position`, `user-position`, `user-position-usage-consent`; `SERVERID` tecnico di bilanciamento, di prima parte solo su `mappe.kosgroup.com` e `mappe.anniazzurri.it`, di terze parti e scartato dai browser su `developers.retailtune.com` e `api.retailtune.com`; Google Maps senza cookie, da indicare tra i servizi di terze parti dell'informativa) e passaggio dal DPO; alias definitivo al posto di `prova-…`.

**Limiti noti:**
- altezza fissa della mappa (440 px, 400 su telefono) finché il widget non rispetta l'altezza del contenitore (chiesto a RetailTune il 9/12);
- le aree vengono da RetailTune (il Centro Medico Riabilitativo risulta solo «Ambulatori»);
- «aperto ora» non c'è: per ora solo gli orari di oggi.

- Struttura cercata per nome (17/12, `struttura_nominata`): al posto della zona, il riquadro mostra la scheda della struttura (telefono, orari, indicazioni, scheda) e la mappa compatta con solo lei; titolo «Residenza Anni Azzurri Villa Clarice · Cermenate (CO)», senza distanze. Se il nome è di più strutture (al massimo 4) le loro schede, «Le nostre strutture «…» (2)»; se è condiviso da più di 4 strutture, anche come parte di un nome più lungo («santo stefano» su kosgroup.com), nessun riquadro.

## 7. Barra e pagina dei risultati (15/12, sullo stage)

- Barra (chunk `ricerca-barra`, richiamato da `head-ricerca`): al posto della barra Yext Answers, negli stessi contenitori (`.search-form` sulle pagine 1, 3, 4, 983 di kosgroup.com, `.search_form` nelle pagine con `head-home` e `head-home2` di anniazzurri.it), con lo stesso aspetto (riquadro bianco, bordo grigio, lente a destra) e il carattere del sito. Testo segnaposto: «Cerca una specialità o una struttura» (kosgroup.com; in inglese sulla home inglese, con i risultati sui contenuti italiani), «Descrivi la tua necessità» (anniazzurri.it). Etichetta per i lettori di schermo e pulsante con nome.
- L'invio porta alla pagina dei risultati con la ricerca nel frammento (`#q=…`): il testo non arriva al server né a Google Analytics. Senza testo non parte.
- Pagina dei risultati: le pagine di Yext, `kosgroup.com/it/risultati` e `anniazzurri.it/cerca`, con il chunk `ricerca-risultati` al posto del codice Yext (`scripts/ricerca/pagina-risultati.php`, con backup e ripristino). `noindex` e fuori dalle sitemap (kosgroup.com: TV `noindex`; casella «Ricercabile» spenta su entrambi). Titolo della pagina (H1) «Cerca nel sito»: le due pagine non ne avevano. Titolo della scheda del browser su kosgroup.com «Risultati della ricerca | KOS» (titolo lungo della pagina, dallo stesso script, 16/12: prima era solo «risultati»); su anniazzurri.it resta «Cerca | Anni Azzurri».
- Tracciamento (verifica del 15/12 sulla pagina di prova di anniazzurri.it, con il consenso dato): GTM registra il cambio di indirizzo (`gtm.historyChange-v2`) ma GA4 e il pixel di Facebook ricevono l'indirizzo senza frammento, quindi senza la ricerca. All'invio del modulo partono però l'evento `form_submit` e una conversione di Google Ads (tag AW-366918822): la conversione veniva dal tag «Modulo contatti» con l'attivatore «Invio modulo» senza filtri (anche con la barra Yext). Corretto il 15/12 nel container GTM-THMLNFX: attivatore di blocco «Eccezione - Ricerca nel sito» (verifica convalida spenta, `Form Element` corrisponde a `form[role=search], form.yxt-SearchBar-form`; la seconda parte va tolta alla dismissione di Yext). Nel container di kosgroup.com (GTM-5HCR54JT v71) gli attivatori dei moduli sono tutti filtrati per `Form ID`: nessuna conversione dalle ricerche. Stesso esito su kosgroup.com (stage, GTM lato server): nessun indirizzo con la ricerca, ma all'invio partono le chiamate `form-data` di Google Ads: le manda il tag Google AW-366918822 (stesso su entrambi i siti) con la raccolta automatica dei dati forniti dagli utenti. Da spegnere o limitare ai moduli di contatto nelle impostazioni del tag Google in Google Ads (rinviato da Danilo); i moduli HubSpot hanno già i tag «User-provided Data Event» espliciti. Microsoft Clarity registra la sessione: dal 17/12 il contenitore della pagina dei risultati e il modulo della barra hanno `data-clarity-mask="True"` (Clarity maschera campo, titoli dei risultati e sintesi qualunque sia l'impostazione del progetto); da verificare in una registrazione che il testo sia mascherato e se l'indirizzo registrato contiene il frammento `#q=`.
- Vecchi indirizzi della ricerca Yext (`?query=…`) e invii con `?q=`: la pagina sposta la ricerca nel frammento e ripulisce l'indirizzo.
- Indirizzo del servizio nell'impostazione `ricerca.servizio`. Collegamento alla mappa dal parametro `&mappa` (sullo stage le pagine di prova dello store locator; al cambio la pagina definitiva).
- Installazione: manifest `kosgroup/deploy/linea-c-ricerca.json` e `anniazzurri/deploy/linea-c-ricerca.json`, poi `pagina-risultati.php`. In produzione solo il giorno del cambio della ricerca; i chunk Yext (`head-ricerca-yext`, `yextSearchBar`, `yext-scripts`, `yext-search-bar`) restano inutilizzati fino alla dismissione di Yext.

## 8. Risposte generate dall'AI (15-16/12, sullo stage)

Perimetro dell'offerta e della scheda del DPO: solo domande pratiche (ricovero, costi, moduli, contatti e, dal 16/12, servizi offerti nelle residenze), da un elenco chiuso di pagine, mai sintomi, diagnosi, farmaci e terapie. Codice in `servizi/ricerca/risposte.py`.

- **Quando.** Il servizio segna la risposta come possibile (`risposta: true` in `/cerca`) solo alla prima pagina di «Tutti», fuori dalle ricerche di crisi, se la ricerca è una domanda pratica:
  - riconosciute come pratiche: accesso e ricovero, costi, rette e convenzioni, documenti e moduli, contatti, orari, prenotazioni, referti, assistenza domiciliare;
  - escluse anche se pratiche: sintomi, diagnosi, farmaci, terapie, prognosi, interventi, interpretazione di valori o referti, situazioni personali («ho la…», «mi fa male»). Le esclusioni prevalgono: «quanto costa la terapia…» non ha risposta.

  I nomi delle malattie da soli non escludono: «costi RSA per malati di Alzheimer» è una domanda pratica.

  Escluse anche (prova del 16/12):
  - le ricerche con un luogo o una struttura («quanto costa la RSA di Milano», «orari della residenza di Mestre»): i risultati mostrano già le schede, e una risposta tratta da pagine generali non deve sembrare valida per quel luogo. Contano regioni, province, capoluoghi e comuni introdotti da «a», «in», «vicino a»…, più la parte distintiva del nome delle strutture;
  - i temi fiscali (detrazioni, deduzioni, 730, IRPEF, tasse), finché l'ufficio legale di KOS non valida le pagine;
  - psichiatria e urgenze, vicine alle domande di crisi.
- **Come.** La pagina chiede la risposta a `/risposta` dopo aver mostrato i risultati, quindi i risultati non aspettano l'AI. `/risposta` ripete tutti i controlli: origine, pulizia dei dati personali, crisi, domanda pratica e tetto giornaliero.
- **Da dove.** Metodo `answer` di Vertex, filtrato (`siteSearch`) sull'elenco chiuso delle pagine:
  - anniazzurri.it, 28 pagine: come accedere, documentazione, pratiche burocratiche, ingresso in residenza (giornata tipo, pasti, assistenza notturna), costi e rette, convenzioni, tipi di ricovero, dimissioni protette, gestione del denaro di un genitore anziano, cure domiciliari (anche durata e differenza con la badante), Sportello Sociale, contatti;
  - kosgroup.com, 5 pagine: prenota online, ritiro referti, contattaci, convenzioni, come richiedere l'assistenza domiciliare.

  Scelta del 15/12: verifica delle 1.146 pagine delle sitemap con il criterio «più informazioni pratiche possibile, dentro il perimetro», poi revisione strategica indipendente (Fable). Dopo la revisione:
  - **tolte** quattro pagine con importi e norme sbagliati o datati, che l'AI ripeterebbe: aiuti economici, perdita dell'accompagnamento, legge 104 del 2023, calcolatore «Posso permettermelo?» (che nel testo dà «TOTALE € 0»);
  - **sospesa** `quanto-costa-una-casa-di-riposo`, con la cifra media del 2023, finché non viene aggiornata;
  - **in attesa di validazione legale di KOS** (`IN_ATTESA`): retta e obbligo dei figli, residenza anagrafica in RSA, legge 104 del 2026;
  - **tolte dopo la prova del 16/12** (`IN_ATTESA`): invalidità civile (la pagina descrive la procedura sperimentale, superata dalla riforma in vigore ovunque dal 1/1/2027), la vita in residenza (regole delle visite del periodo Covid), le televisite di kosgroup.com (servizio di psichiatria a distanza, vicino alle domande di crisi, con il nome di una dipendente nella pagina: da decidere con il DPO e KOS).

  Escluse apposta anche le notizie superate (green pass 2023), le pagine di valutazione del caso, quelle emotive e i testi clinici.
- **Leggi, importi, diritti.** Le istruzioni al modello chiedono di riportare le condizioni scritte nella pagina, di non dire se una prestazione spetta al caso della persona, di rimandare a INPS, patronato, CAF o Comune e di non riportare importi di prestazioni pubbliche. Le domande in prima persona su soldi e diritti («non ho soldi», «mi spetta», «ho diritto», «devo pagare») sono escluse dalla regola.
- **Interruttore.** L'impostazione `RISPOSTE` del servizio accende le risposte per sito (`kosgroup,anniazzurri`); con `RISPOSTE=no` si spengono senza rilasciare il codice.
- **Solo testo fondato** (revisione indipendente del 15/12): la risposta si mostra solo se Vertex la cita sulle pagine dell'elenco. Si scarta, e nel registro del servizio si annota il motivo, se:
  - non ha citazioni;
  - una fonte è fuori elenco;
  - un tratto di testo non citato supera i 25 caratteri;
  - l'aderenza complessiva alle fonti è sotto 0,6 o manca;
  - il testo parla di temi fiscali (detrazioni, deduzioni, 730, IRPEF), qualunque sia la domanda;
  - il testo riporta dati del piè di pagina (sede legale, fax, capitale sociale, partita IVA), che Vertex legge insieme alla pagina.

  Si elencano solo le pagine citate.
- **Istruzioni al modello.** In italiano, al massimo quattro frasi, solo dalle pagine fornite, niente consigli medici né valutazioni del caso, niente cifre, telefoni o indirizzi non scritti nelle pagine. Dal 16/12 anche:
  - forma impersonale («è possibile»), senza saluti, senza «Gentile utente», senza «noi» e senza dare del tu o del lei;
  - niente nomi di persone né dati del piè di pagina;
  - se la pagina limita un servizio, un numero o un orario a una zona, a un periodo o a una data, o indica giorni di chiusura, la condizione va riportata insieme al dato (per esempio l'assistenza domiciliare privata solo a Milano e provincia); se le eccezioni o le chiusure sono più d'una vanno riportate tutte (prova sullo stage del 16/12: alla domanda sul 24 dicembre la risposta diceva che «negli altri giorni del periodo natalizio» il numero verde era attivo, mentre è chiuso anche il 25 e il 31).
- **Filtri di Google attivi:**
  - domande manipolatorie, non di ricerca di una risposta, tentativi di aggirare le istruzioni, contenuti poco pertinenti;
  - controllo di aderenza alle fonti al livello alto;
  - filtro di sicurezza sui contenuti.

  Modello: canale «stable» di Google (si aggiorna con il canale; la versione si può fissare se serve).
- **Correzioni ortografiche e crisi:** anche la correzione ortografica di Vertex deve passare la regola delle domande pratiche. Le ricerche di crisi si riconoscono anche senza accenti («non voglio piu vivere»).
- **Nella pagina.** Riquadro «In breve» con l'etichetta «Sintesi generata dall'AI» accanto al titolo (dal 16/12, decisione di Danilo: prima il titolo era «Risposta generata dall'AI»; l'indicazione dell'AI resta in testa, prima del testo, per la trasparenza verso chi legge e per l'articolo 50 dell'AI Act), sopra le strutture vicine e i risultati, con:
  - i numeri delle fonti nel testo, con il nome per i lettori di schermo;
  - l'elenco delle pagine citate;
  - la dicitura «Sintesi generata automaticamente dalle pagine indicate: verifica i dettagli nella pagina o chiedi alla struttura».

  Mentre la sintesi si prepara (2-3 secondi) compaiono solo tre pallini che pulsano, centrati, senza riquadro né titolo (fermi con «riduci movimento»; per i lettori di schermo «Sintesi in preparazione»). Il riquadro «In breve» con l'etichetta compare solo quando la sintesi arriva; se non arriva spariscono i pallini (17/12, prima: riquadro compatto con «In breve» già in attesa, 16/12).

  Il testo del modello entra come testo, mai come HTML. Una richiesta sola per ricerca: tornando indietro si riusa. Un avviso per i lettori di schermo segnala la risposta.
- **Registro del servizio.** Solo l'esito («generata», «saltata» con i motivi di Google, «senza_citazioni», «testo_non_citato», «fonte_fuori_elenco», «poco_fondata», «senza_aderenza», «tema_fiscale», «piede_pagina», «non_prevista»), l'aderenza, il numero e i percorsi delle pagine citate (pagine del sito, non testo dell'utente) e i tempi, mai il testo.
- **Costi.** Si pagano solo le risposte delle domande pratiche, dentro il tetto giornaliero della ricerca.
- **Quota di Google.** Al massimo 10 risposte al minuto per progetto (voce «LLM query requests … per minute»); oltre, Google rifiuta (`vertex 429`, `errore_risposta` nel registro del servizio) e il riquadro non compare. Chiesto l'aumento a 60 il 15/12, approvato il 16/12.
- **Prova del 16/12** (`scripts/ricerca/prova-risposte.py`, 49 domande fisse scritte da noi, `scripts/ricerca/domande-prova-risposte.json`):
  - livello di aderenza di Google alto e basso danno quasi sempre lo stesso testo; resta l'alto, più prudente (con il basso la domanda sul telefono riportava anche i numeri regionali);
  - 30 risposte mostrate su 37 domande arrivate a Vertex, circa 3 secondi;
  - confronto con le pagine (revisione Fable): risposte fedeli, ma i problemi stanno nelle pagine (contenuti datati), nel piè di pagina e nelle condizioni omesse (zona, date, chiusure), da cui le regole aggiunte sopra;
  - seconda prova (59 domande, ognuna ripetuta 3 volte, dopo le correzioni): esiti identici nelle tre ripetizioni e aderenza stabile al millesimo; 27 risposte mostrate; scartate quella con i dati del piè di pagina (contatti di kosgroup.com) e una con un'aggiunta fiscale non richiesta; il numero verde ora esce con le chiusure delle feste, l'assistenza domiciliare privata con la sua zona; nessuna risposta con «Gentile utente» o con il «noi». Il filtro `siteSearch` di Vertex prende anche le sottopagine (per esempio le singole convenzioni sotto `/it/convenzioni`): il controllo sulle fonti le scarta. Dopo la prova: istruzione «rispondi solo a quello che la domanda chiede» (l'invito a INPS e CAF solo per domande su leggi e diritti) ed esclusione di psichiatria e urgenze.

- Orari e regole delle visite dei familiari esclusi dalla sintesi (17/12): dipendono dalla residenza e nessuna pagina generale li regola; la sintesi su «orari visite parenti» generalizzava da un articolo.
- Pagina (17/12, revisione UX): annuncio per i lettori di schermo del numero di risultati; numeri del riquadro di crisi cliccabili (`tel:`); nomi accessibili di «Indicazioni», «Chiama», «Scheda» con il nome della struttura; etichetta «PDF» e indirizzo leggibile nei risultati; pulsanti secondari non più pieni; target da 44 px e testo delle schede a 16 px su mobile.

- Decisioni di Danilo dopo la revisione (17/12): mappa compatta sotto le schede (e sotto la riga della struttura vicina fuori provincia), alta 280 px su mobile, «Salta la mappa» porta al titolo «Risultati»; riga di rinvio al contatto giusto (anniazzurri.it: numero verde e Contatti; kosgroup.com: Contatti e Prenota online) per le domande pratiche senza sintesi (`rinvio` del servizio, non per le domande cliniche): compare al posto dei pallini quando la sintesi viene scartata, o subito se la sintesi non è prevista; attesa con i soli pallini, senza testo (Danilo: un testo che poi sparisce ripropone il problema) e scorrimento compensato se la persona ha già fatto scorrere oltre il riquadro; tipo «ospedale» riconosciuto su kosgroup.com (gruppo RetailTune più strutture «Ospedale …»: «ospedale provincia di fermo» → «Non abbiamo ospedali in provincia di Fermo: ecco i più vicini»); focus sul titolo «Risultati» dopo filtri e paginazione.
- Seconda revisione indipendente (17/12 sera, `revisione-20261217/rapporto-qualita-2.md`): media da 2,36 a 2,45 su 3, lavoro da 1,4 a 2,5, riquadro dei nomi di strutture da 2,3 a 2,7; pronta per i tester interni. Corretti subito: la riga di rinvio non compare accanto a un riquadro (che dà già telefoni e orari); «ecco i più vicini» solo entro 100 km (`LONTANO_KM`), al singolare se è una. Restano per dopo la prova: varianti dei nomi di luogo e di struttura («san remo», «milan», «biarela»), news sopra le pagine di servizio.
- Terza revisione (17/12 notte, `revisione-20261217/rapporto-qualita-3.md`, 120 ricerche: le 80 più 40 di controllo scritte da un agente che non ha visto il codice; versione nuova provata su una revisione Cloud Run con tag `prova`, senza traffico, prima della produzione): media 2,47 → 2,56, riquadro 2,38 → 2,69; 9 ricerche migliorano, 1 peggiora (corretta). Modifiche: su kosgroup.com news, eventi e video senza le parole cercate scendono sotto le pagine che le hanno (le news con le parole restano dove sono); tolte home e pagine indice dai risultati; varianti dei luoghi («san remo», nomi inglesi delle città principali); nomi delle strutture con «s.» e iniziali puntate («s. sisto», «franchiolo»); se la correzione di Vertex rovina il nome di una struttura vale il testo della persona («pgr milano»); niente riquadro né pagine di zona per le ricerche di notizie ed eventi («sanremo in residenza 2026»); su kosgroup.com, con il tipo assente in zona, le schede proposte nel riquadro in testa ai risultati; città con preposizioni minuscole; rinvio con testo per intento (contatti, visite, ricovero, disdetta, fiscale), senza orario del numero verde. Limite dichiarato dal revisore: le ricerche di controllo sono state viste durante le correzioni, quindi prima della messa online serve un nuovo gruppo mai visto.
- Quarta revisione (17/12 notte, `revisione-20261217/rapporto-qualita-4.md`): 40 ricerche mai viste, media 2,23. Corretti: riconoscimento della crisi (prima mancava «ho paura di fare del male a mia madre… non ce la faccio più»): l'elenco chiuso copre ora terza persona, ideazione passiva, danno a un familiare, gesti compiuti e sfinimento, ed esclude gli usi comuni («farla finita con il fumo», «non ce la faccio più a salire le scale», «morire a casa», «suicidio assistito»); provato su 150 frasi scritte da due revisori indipendenti prima di vedere il codice (75 crisi su 75, un solo falso positivo: overdose accidentale, dove il 112 è comunque pertinente; frasi in `revisione-20261217/crisi/`). Da comunicare al DPO: l'elenco è più ampio di quello della scheda. Inoltre «male» e «scena» non sono luoghi; località delle strutture che non sono comuni («Favaro Veneto»); riga di rinvio anche dalla forma della domanda («si può», «serve», «non so se è meglio»); «serve prenotare?» senza la scorciatoia a Prenota online.
- Seguito della quarta revisione (17/12 notte, provato su 160 ricerche con la revisione `prova`; esiti in `revisione-20261217/esiti-6-*.txt`): avviso «risultati deboli» anche per le ricerche di 3-5 parole che non sono domande né racconti in prima persona, se nessun risultato copre metà delle parole; ricerche in inglese tradotte nelle parole chiave prima di cercare (testo mostrato invariato, nessun «Forse cercavi» con la traduzione); se la ricerca nomina un'unità (hospice, centro diurno, appartamenti) il nome di una struttura conta solo se è di quell'unità («ospice campi bisenzio» → l'hospice, non la residenza); al massimo due PDF e due pagine regionali delle RSA tra i primi risultati (non per le ricerche di documenti); «candidatura spontanea» → Posizioni aperte.

## 9. Dati del servizio

- `dati/comuni.json`: 7.894 comuni ISTAT con un punto interno a ogni territorio (`scripts/ricerca/comuni-istat.py`).
- `dati/strutture.json`: export delle TV `str.*` dei due siti (`scripts/ricerca/strutture-luoghi.php`, unione con `unisci-strutture.py`): nome, indirizzo, coordinate, telefono, orari, orari speciali, `place_id`, codice negozio e aree RetailTune. Va rifatto quando cambiano le schede. Fino al passaggio a RetailTune si esporta dagli stage, dove l'importazione RetailTune scrive le TV ogni notte: in produzione le TV `str.*` sono ancora quelle precedenti (confronto del 15/12: 11 schede senza dati, tra cui hospice, centri diurni, Senior Living, Mede e Casorate, e indirizzi nel formato vecchio). Gli indirizzi delle schede nel file sono già quelli di produzione. Con `--tecnici-da` l'unione prende codice e aree da un file precedente, se mancano nell'export.

## 10. Dove gira la prova

- Stage: `stage.kosgroup.com/it/prova-ricerca`, `/it/prova-ricerca-schede`; `stage.anniazzurri.it/prova-ricerca`, `/prova-ricerca-schede`.
- Produzione (dal 15/12, per la valutazione interna di KOS): solo la variante con le schede, `kosgroup.com/it/prova-ricerca-schede` e `anniazzurri.it/prova-ricerca-schede`, con le pagine della mappa `kosgroup.com/it/strutture/prova-store-locator` e `anniazzurri.it/prova-store-locator`. Pagine nascoste: fuori dal menu e dalla sitemap, con `noindex` (kosgroup.com: TV `noindex`; anniazzurri.it: casella «Ricercabile» spenta). Gli script vogliono `--produzione` sui cloud di produzione e la rifiutano sugli stage.
- Aggiornamento del 17/12 (in attesa delle condizioni sotto): le pagine nascoste di produzione passano alla versione corrente della pagina dei risultati (sintesi «In breve», strutture per provincia, tipi ambulatoriali), senza mappa compatta; dal 17/12 anche con la mappa compatta (ok informale del DPO, RetailTune già responsabile del trattamento, domanda sull'indirizzo negli eventi inviata), con `pagina-prova-widget.php --produzione` per la pagina `prova-mappa-compatta` e `pagina-prova-ricerca.php --compatta=… --produzione`. Restano per la messa online: dichiarazione Cookiebot, alias definitivo, risposta di RetailTune sugli eventi. Le sintesi AI su entrambi i siti sono nell'ultima versione della scheda del DPO, accettata dal DPO (Danilo, 17/12). Prima del rilascio: ok del referente KOS che citi le sintesi (anche in risposta alla mail con la guida), conferma dell'Addendum Google Cloud (DPA), verifica di Clarity sulle pagine di prova. Le sintesi non si spengono per origine: `RISPOSTE=no` le spegne anche sugli stage. Guida per i tester: `docs/ricerca/guida-prova-ricerca-20261217.md`.
- App di Vertex, tutte con le statistiche di Google spente (impegno con il DPO): `ricerca-kosgroup-schede-aa` per kosgroup.com e, dal 15/12, `ricerca-anniazzurri-prod` per anniazzurri.it (stesso archivio `anniazzurri` della vecchia `ricerca-anniazzurri`, che le aveva attive).
- Il servizio risponde solo ai siti in `ORIGINI`: i due stage e, dal 15/12, `https://kosgroup.com` e `https://anniazzurri.it`. Il tetto di ricerche al giorno resta `LIMITE_GIORNO` per istanza; la registrazione delle ricerche è spenta finché il DPO non risponde.
- Mappa senza consenso marketing: il widget RetailTune non carica Google Maps finché non c'è il consenso (correzione di RetailTune dopo la richiesta del 9/12).
