# Anteprima della prima sincronizzazione RetailTune → Google: analisi

Documento interno per Danilo, 15/12/2026. Fonte: `kosgroup_anteprima_sync_20261215.xlsx` inviato da RetailTune il 15/12 (stato di Google al 14/12). Il dettaglio dei servizi è nel foglio `confronto-servizi-retailtune-20261215.xlsx` (non nel repository).

## 1. In sintesi

- L'anteprima è fatta bene: sono elencati solo i campi diversi, con le differenze di forma separate da quelle di contenuto. Gli attributi e le foto non cambiano alla prima sincronizzazione.
- I dati anagrafici sono quasi tutti giusti: dove RetailTune e Google non coincidono, RetailTune ha lo stesso valore del sito di produzione.
- Prima della sincronizzazione vanno corretti 5 punti in RetailTune (paragrafo 3) e decise 4 cose (paragrafo 6).
- Il punto più grosso sono i servizi: RetailTune ha scritto 591 servizi con la descrizione su 116 strutture. Il 98% trova riscontro nelle pagine del sito, ma vanno comunque approvati da KOS. Dei servizi importati da Yext, invece, la maggior parte non ha riscontro sul sito e qualcuno è sicuramente da togliere (paragrafo 5).

## 2. Campi che cambiano (foglio «Modifiche»)

123 profili, 251 campi: 233 di sola forma, 18 di contenuto.

**Di sola forma:**

| Campo | Righe | Cosa cambia |
|---|---|---|
| Sito web | 123 | parametri UTM aggiunti (paragrafo 6) |
| Indirizzo | 111 | «V.» → «Via», virgole, CAP al posto giusto |

**Di contenuto, valore di RetailTune confermato dal sito di produzione:**

| Struttura | Campo | Su Google | In RetailTune |
|---|---|---|---|
| Centro Medico Riabilitativo | Orari | lun-ven 7-20 | lun-ven 7-19 |
| Corte Orero | Orari | tutti i giorni 9-19 | tutti i giorni 8-20 |
| Punto Prelievi Salus Villalba | Telefono | 0733 193 0310 | 0733 184841 |

**Di contenuto, valore di RetailTune che va bene:**

| Struttura | Campo | Cosa succede |
|---|---|---|
| Il Poggione | Orari | si aggiungono gli orari 8-20 indicati da KOS |
| Sestri Ponente | Orari | si aggiungono gli orari 9:30-17:30 indicati da KOS |
| Cit Turin | Nome | da «RSA Casa di Riposo Anni Azzurri Cit Turin» (parole chiave nel nome, contro le linee guida di Google) a «Residenza Anni Azzurri Cit Turin» |
| Hospice San Giorgio a Colonica | Comune | da San Giorgio a Colonica (frazione) a Campi Bisenzio |
| Matelica, Conero, Dorica, Valdaso, Sanremo | Indirizzo | indirizzi ripuliti: su Google erano duplicati o abbreviati |

Nessun campo risulta modificato da Google (colonna «Google aveva modificato il campo» sempre vuota).

## 3. Da correggere in RetailTune prima della sincronizzazione

1. **Centro Medico Riabilitativo, descrizione:** RetailTune toglie «prelievi del sangue», ma il punto prelievi è appena stato aperto (lavoro extra punto prelievi). Va rimesso.
2. **Poliambulatorio Parco di Veio:**
   - la categoria `gynecologist_only` non è riconosciuta da Google: va usata «Ginecologo» (`gynecologist`);
   - la descrizione toglie «fisioterapia»: da confermare con KOS.
3. **Poliambulatorio San Martino:** il telefono aggiuntivo è uguale al principale e va tolto.
4. **Residenza Anni Azzurri Dorica:** RetailTune cambia la categoria «assisted_living_facility» in «retirement_home». Abbiamo concordato di rivedere le categorie dopo il passaggio: per ora resta quella di Google.
5. **Link di prenotazione che verrebbero tolti**, perché in RetailTune non c'è il campo `appointment_link`. Vanno aggiunti in RetailTune invece di toglierli:
   - Centro Ambulatoriale Santo Stefano Jesi (link TuoTempo funzionante);
   - Punto Prelievi Biemme (link TuoTempo);
   - profilo «Villalba» (link TuoTempo);
   - Clinica Dentale Porto Potenza Picena (pagina di richiesta prenotazione).

   Da verificare inoltre:
   - Myolab passa da `myolab.it/prenota-online` a TuoTempo;
   - Poliambulatorio Villa Pineta Modena: la categoria Ospedale non ammette il link di prenotazione;
   - il link di Fisioclinics viene tolto, ed è giusto perché la struttura è chiusa.

## 4. Link e attributi

Gli attributi di accessibilità, servizi e pagamenti sono uguali su Google e in RetailTune: alla prima sincronizzazione non cambia nulla. I link social restano quelli di Google, copiati in RetailTune. RetailTune ne segnala tre da controllare:
- KCA00_MIO: LinkedIn che punta a un'altra pagina;
- KCA00_SAS: LinkedIn senza https;
- FID00_FIS: il Facebook è quello di Villa dei Pini.

Restano anche da togliere i link Instagram «neuronifestival» sui 5 profili, già nella mail a KOS.

Link di prenotazione: 17 strutture con il link TuoTempo di RetailTune, di cui 11 nuove e 6 sostituite; 5 link tolti (paragrafo 3).

## 5. Servizi: confronto con il sito

**Metodo.** Per ogni struttura ho letto la scheda del sito di produzione con le sue sottopagine (per Villa Margherita Vicenza solo la pagina principale `/villamargherita`). Ho poi cercato nel testo le parole del nome di ogni servizio, con sinonimi per i servizi più frequenti: per esempio «sollievo» o «temporaneo» per i ricoveri di sollievo, «demenze» o «Alzheimer» per il nucleo demenze. È un controllo automatico: un servizio «trovato» ha almeno un riscontro nel testo, uno «non trovato» va guardato.

**Risultato** (706 servizi che sarebbero su Google dopo la sincronizzazione):

| Fonte | Trovati sul sito | Non trovati | Strutture senza scheda sul sito |
|---|---|---|---|
| Scritti da RetailTune | 578 | 13 | — |
| Importati da Yext | 23 | 81 | — |
| Già su Google, struttura non gestita da RetailTune | — | — | 11 |

**Scritti da RetailTune, non trovati sul sito (13):**

| Struttura | Servizi |
|---|---|
| Villa Pineta (residenza) | Nucleo alta complessità neurologica |
| Poliambulatorio San Martino | Cardiologia, Diagnostica ecografica, Urologia e andrologia |
| Residenze San Martino e Villaggio San Francesco | Visite ed esami |
| Poliambulatorio Villalba | Chirurgia maxillofacciale, Urologia e andrologia |
| Villa Margherita Vicenza | Disturbo ossessivo compulsivo, Disturbo post traumatico da stress, Psicosi, Elettromiografia, Parkinson e disordini del movimento |

Per Villa Margherita è probabile che i servizi ci siano nelle sottopagine, che non ho letto.

I testi di RetailTune sono brevi e descrittivi, per esempio: «Prelievi ed esami di laboratorio su sangue, urine e altri campioni biologici». Sono però testi sanitari pubblicati a nome di KOS su 116 schede, quindi serve l'approvazione di KOS. Le patologie psichiatriche nominate una per una (schizofrenia, psicosi, disturbi di personalità) sono quelle a cui fare più attenzione.

**Importati da Yext.** Con la seconda versione del file (colonne «Presente in RetailTune» e «Ora su Google») si vede che 99 di questi servizi sono **già oggi su Google**: la sincronizzazione li lascia come sono, non li aggiunge. Il problema quindi c'è già adesso e non nasce dal passaggio, ma la pulizia va fatta comunque:
- Villa Rosa Diagnostica, «Risonanza Magnetica (CHIUSA)»: è già su Google con «(CHIUSA)» nel nome. Va tolto subito, da Yext o dal profilo.
- Myolab: «hydrotherapy (servizio predefinito di Google)» e «Idroterapia» sono lo stesso servizio due volte.
- Poliambulatorio San Martino: 49 servizi importati, quasi tutti non presenti sul sito e molti in maiuscolo, presi dal nomenclatore delle prestazioni (plantari, ortesi, holter, «RICOSTRUZIONE UNGUEALE IN RESINA»…). Vanno ripuliti, scrivendoli normalmente e accorpandoli per branca.
- Poliambulatorio Santo Stefano, Centro Santo Stefano Cagli, Poliambulatorio Villalba: servizi generici non presenti sul sito (Medicina estetica, Oncologia, Anestesia, Medicina dello sport, Consulenza nutrizionale…). Da confermare con KOS che ci siano davvero.
- Villa dei Pini: 5 servizi che oggi non sono su Google e la sincronizzazione aggiungerebbe, tra cui gioco d'azzardo, alcol, disturbi alimentari e Alzheimer/Parkinson. Da confermare con KOS.
- Profilo «Villalba»: i servizi si chiamano come le unità (Clinica Dentale, Poliambulatorio, Residenza Anni Azzurri). Non sono servizi; la struttura non è gestita da RetailTune e quindi non viene toccata, ma il profilo va chiarito.

**Descrizioni oltre i 300 caratteri:** 3 servizi sparirebbero da Google, cioè «Attività riabilitative, terapie manuali…» e «Ottimizzare i tempi di ritorno allo sport» di Myolab e il servizio psichiatrico ospedaliero intensivo di Villa Rosa. Vanno accorciati.

**Proposta.** Mandare a KOS l'elenco dei 105 servizi da verificare (foglio allegato) e, per gli altri 600, un elenco per struttura da approvare in blocco. Fino all'approvazione, chiedere a RetailTune di non inviare i servizi alla prima sincronizzazione: l'anagrafica può partire comunque.

## 6. Da decidere

- **Indirizzo di Casorate:** RetailTune ha «Via Volontari del Sangue 1», Google «Via Anselmo Dall'Orto 99 / Largo Avis 1». È la conferma che ti eri riservato di avere dopo l'anteprima.
- **UTM del sito web:** RetailTune usa `utm_source=google&utm_medium=GMBSitelink&utm_campaign=GMBSitelink_<città>_<codice>`. Con `utm_medium=GMBSitelink` le visite dalle schede escono dal canale «Organic Search» di GA4. Proposta: `utm_source=google&utm_medium=organic&utm_campaign=gbp`, più eventualmente `&utm_content=<codice>`. Il tag canonico delle pagine resta senza parametri, quindi non ci sono effetti sull'indicizzazione.
- **`kos_referrer` dei link di prenotazione:** oggi è `store_locator` anche per Google. Proposta: `google-business-profile`, nello stile di `dato-strutturato` del dato strutturato. Servirà anche nel rapporto del funnel di prenotazione.
- **Foto** (le tre domande di RetailTune). È una scelta di marketing di KOS; il mio suggerimento:
  - copertina: quella indicata in Yext, perché 85 copertine su Google sono del 2017-2019;
  - logo: impostare quello indicato in Yext;
  - i 97 vecchi loghi caricati come foto aggiuntive: toglierli.

## 7. Profili esclusi

10 profili che la sincronizzazione non tocca:
- 5 chiusi: Villa Olga, Neomesia, Fisioclinics, Villamare, Villalba residenza; Fisioclinics perde solo il link di prenotazione;
- Beata Corte, venduta: in sospeso con KOS;
- La Margherita, chiusa temporaneamente;
- le cure domiciliari di Monza e Milano: servizi senza sede, giusto che restino fuori.

Da chiarire **Casa Sanfré**: su Google è aperta, in RetailTune non c'è.

## 8. Aggiornamento del 15/12 sera (mail di RetailTune)

- **Seconda versione del file:** cambia solo il foglio dei servizi, con tre colonne nuove. I 591 servizi scritti da RetailTune sono già caricati nella piattaforma e nessuno è oggi su Google.
- **Store locator nella produzione di RetailTune giovedì 17/12** (non pubblico sui siti: la messa online di store locator e ricerca, prima o dopo la pausa natalizia, la concorda Danilo con KOS):
  - il widget si aggiorna al bisogno ogni 5 minuti dopo le modifiche in piattaforma, le API ogni 15 minuti;
  - i 591 servizi per Google non compaiono nel widget (verifica del 15/12 sulle API del widget): il widget usa un elenco a parte di 92 voci di filtro senza descrizione («Visite specialistiche», «Tipi di riabilitazione», «Nuclei specialistici»…), collegate alle 128 strutture. Lo store locator quindi non pubblica testi da approvare.
- **Piattaforma rilasciata senza scrittura su Google:** KOS lavora su RetailTune per store locator e siti, ma Google resta aggiornato da Yext. Fino al collegamento in scrittura ogni modifica che deve arrivare su Google va fatta anche in Yext o direttamente sul profilo, altrimenti RetailTune e Google si allontanano. Va detto chiaramente al gruppo di lavoro, che aveva capito «da domani solo RetailTune».
- **Filtri del widget:** si potrà filtrare per `storeid`, per tipologia e per tutti i filtri. Con gli esempi di configurazione che RetailTune manda il 16/12, il link «Esplora sulla mappa» della ricerca potrà aprire la mappa sulle stesse strutture delle schede.

## 9. Prossimi passi

1. (Fatto) Nella call del 15/12 con RetailTune: punti 3, 5 e 6 e la proposta di non inviare i servizi alla prima sincronizzazione.
2. A KOS: approvazione dei servizi, foto, Casorate, Casa Sanfré, i servizi importati di San Martino e dei poliambulatori Santo Stefano.
3. Nuova anteprima di RetailTune con le correzioni, prima di fissare la data del passaggio.
