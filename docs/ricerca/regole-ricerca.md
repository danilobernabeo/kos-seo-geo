# Regole della ricerca nel sito (linea C)

Documento interno, aggiornato al 15/12/2026. Fotografia dei risultati delle 64 ricerche di prova in `docs/ricerca/fotografia-20261215.txt`, base per i confronti delle regolazioni future. Elenca le regole con cui il servizio di ricerca (`servizi/ricerca`, Cloud Run) e la pagina di prova (`scripts/ricerca/pagina-prova-ricerca.html`) costruiscono la risposta. Le date rimandano al registro delle decisioni; dove c'è una costante, il valore è quello del codice.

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
6. Esempio: «riabilitazione pavimento pelvico» → «Centro di **Riabilitazione** Santo Stefano di Ascoli Piceno · incontinenza urinaria …».

## 6. Riquadro dei luoghi (10/12, aggiornato il 14-15/12)

**Quando compare:** la ricerca nomina un comune, una provincia o una regione italiana (elenco ISTAT con alias, per esempio Reggio Emilia, Forlì, Monza e Brianza). Non per le ricerche di crisi né per le scorciatoie di sola frase, né per i servizi senza sede (assistenza domiciliare, «a casa», RSA aperta). Un comune il cui nome compare nel nome di una struttura lontana più di 30 km non conta come luogo («villalba»: è il Poliambulatorio Villalba di Macerata, non Villalba in provincia di Caltanissetta). Una parola di luogo che fa parte del nome di una struttura («santo stefano porto potenza») non conta, salvo che accanto ci sia una parola generica (anziani, rsa, residenze, centro, casa, appartamenti, per, a, di, in).

**Quali strutture:**
1. Sito: kosgroup.com tutte le strutture, anche le residenze; anniazzurri.it solo le residenze.
2. Area dalla ricerca (`AREE_PAROLE`): RSA e residenze; riabilitazione; psichiatria; poliambulatori, visite, esami, prelievi. Si confronta con le aree RetailTune della scheda (`str.aree`). Più aree nominate: unione. Nessuna area: tutte.
3. Tipo di unità dentro le residenze, dal nome o dall'indirizzo della scheda: RSA, centro diurno, hospice, appartamenti per autosufficienti (Senior Living). «rsa» e «residenze» mostrano solo le RSA; «centro diurno», «hospice» e «appartamenti» solo quel tipo.
4. Zona:
   - comune: strutture entro 30 km (`RAGGIO_KM`), per distanza;
   - provincia o regione: quelle della provincia o della regione;
   - nessuna in zona: le 3 più vicine (`PIU_VICINE`), con la distanza;
   - nessuna in zona e la più vicina oltre 100 km (`LONTANO_KM`): nessuna scheda, solo «Non abbiamo residenze vicino a …».
5. Il servizio restituisce al massimo 6 strutture (`MASSIMO`).

**Come si mostra** (pagina `prova-ricerca-schede`):
- titolo con il nome dell'area: «Le nostre strutture di riabilitazione in Lombardia», «Le nostre residenze a Milano e dintorni»;
- 3 schede: nome con distanza, indirizzo, telefono in forma leggibile (link in formato internazionale), orari di oggi calcolati sull'ora italiana con gli orari speciali, pulsanti Indicazioni (Google Maps con il `place_id`), Chiama, Scheda;
- un solo link alla mappa, senza conteggi: «Esplora sulla mappa le … nella provincia di …», «… in Lombardia» oppure «… tutte le …» se nella zona non ce ne sono. Il riquadro conta per distanza, la mappa filtra per provincia o regione; su kosgroup.com anche per area (`types`).

**Limiti noti:**
- il filtro `storeids` del widget nell'indirizzo non funziona (14/12): domanda a RetailTune;
- le aree vengono da RetailTune (il Centro Medico Riabilitativo risulta solo «Ambulatori»);
- «aperto ora» non c'è: per ora solo gli orari di oggi.

## 7. Dati del servizio

- `dati/comuni.json`: 7.894 comuni ISTAT con un punto interno a ogni territorio (`scripts/ricerca/comuni-istat.py`).
- `dati/strutture.json`: export delle TV `str.*` dei due siti (`scripts/ricerca/strutture-luoghi.php`, unione con `unisci-strutture.py`): nome, indirizzo, coordinate, telefono, orari, orari speciali, `place_id`, codice negozio e aree RetailTune. Va rifatto quando cambiano le schede. Fino al passaggio a RetailTune si esporta dagli stage, dove l'importazione RetailTune scrive le TV ogni notte: in produzione le TV `str.*` sono ancora quelle precedenti (confronto del 15/12: 11 schede senza dati, tra cui hospice, centri diurni, Senior Living, Mede e Casorate, e indirizzi nel formato vecchio). Gli indirizzi delle schede nel file sono già quelli di produzione. Con `--tecnici-da` l'unione prende codice e aree da un file precedente, se mancano nell'export.

## 8. Dove gira la prova

- Stage: `stage.kosgroup.com/it/prova-ricerca`, `/it/prova-ricerca-schede`; `stage.anniazzurri.it/prova-ricerca`, `/prova-ricerca-schede`.
- Produzione (dal 15/12, per la valutazione interna di KOS): solo la variante con le schede, `kosgroup.com/it/prova-ricerca-schede` e `anniazzurri.it/prova-ricerca-schede`, con le pagine della mappa `kosgroup.com/it/strutture/prova-store-locator` e `anniazzurri.it/prova-store-locator`. Pagine nascoste: fuori dal menu e dalla sitemap, con `noindex` (kosgroup.com: TV `noindex`; anniazzurri.it: casella «Ricercabile» spenta). Gli script vogliono `--produzione` sui cloud di produzione e la rifiutano sugli stage.
- App di Vertex, tutte con le statistiche di Google spente (impegno con il DPO): `ricerca-kosgroup-schede-aa` per kosgroup.com e, dal 15/12, `ricerca-anniazzurri-prod` per anniazzurri.it (stesso archivio `anniazzurri` della vecchia `ricerca-anniazzurri`, che le aveva attive).
- Il servizio risponde solo ai siti in `ORIGINI`: i due stage e, dal 15/12, `https://kosgroup.com` e `https://anniazzurri.it`. Il tetto di ricerche al giorno resta `LIMITE_GIORNO` per istanza; la registrazione delle ricerche è spenta finché il DPO non risponde.
- Mappa senza consenso marketing: il widget RetailTune non carica Google Maps finché non c'è il consenso (correzione di RetailTune dopo la richiesta del 9/12).
