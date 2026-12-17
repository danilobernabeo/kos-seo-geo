# Revisione UX/UI e accessibilità: pagina dei risultati della ricerca (17/12/2026)

Base: `ricerca-risultati.html` (righe citate), `guida.md`, screenshot 01-11 (solo desktop). Mobile, contrasti e misure sono stimati dal CSS, non provati su dispositivo né con screen reader.

## Giudizio

La pagina è sobria, leggibile e con buone basi (ricerca etichettata, focus visibile, stati `aria-pressed`/`aria-expanded`, consenso per la mappa, riduci movimento), e i testi sono chiari.
Non è però pronta per un pubblico anziano da mobile: la mappa alta 400 px sta sopra le schede, la sintesi fa saltare i risultati quando arriva, i target sono da 33 px e molti testi da 12-14 px.
Per WCAG 2.2 AA ci sono tre difetti da correggere prima della consegna: nessun annuncio a ricerca riuscita, focus perso su filtri e paginazione, numeri del riquadro di crisi non cliccabili.

## I 12 problemi principali (in ordine di impatto)

### 1. Alta: la mappa sta sopra le schede e occupa lo schermo del telefono
- **Dove:** righe 13-14, 223-224; screenshot 01, 07, 10.
- **Cosa succede:** l'ordine è titolo, mappa (440 px, 400 px sotto i 600 px), schede. Su un telefono telefono, orari e «Chiama» finiscono sotto la piega. La guida dice invece «Sotto le schede compare una mappa», e così il commento alla riga 12. Senza consenso (screenshot 01) i 440 px sono una mappa sfocata con l'invito del widget: due inviti diversi (quello della pagina, riga 270, e quello del widget) e nessun contenuto utile nel primo schermo.
- **Proposta:** mettere `<ul class="kr__schede">` prima di `#kr-mappa`. Sotto i 600 px mappa a 260-280 px, oppure chiusa dietro «Mostra la mappa». Usare un solo invito al consenso, quello compatto della pagina, e non caricare l'iframe finché il widget non ha il consenso. Verificare su telefono che la mappa non catturi lo scorrimento con un dito.

### 2. Alta: la sintesi «In breve» sposta i risultati quando arriva
- **Dove:** righe 40-45, 135-138, 158-162; screenshot 04 e 05.
- **Cosa succede:** durante l'attesa ci sono solo tre pallini da 8 px, senza testo: chi vede non capisce cosa si aspetta. Quando la sintesi arriva, il primo risultato scende di circa 190 px (da y=255 a y=441 negli screenshot), di più su mobile. Chi sta già leggendo o toccando un risultato rischia il tocco sbagliato; Safari su iPhone, per quanto mi risulta, non compensa lo scorrimento.
- **Proposta:** testo visibile accanto ai pallini («Sto preparando una risposta breve…»). Se all'arrivo l'utente ha già scorso oltre il riquadro o ha il focus nei risultati, compensare con `scrollBy(0, altezza)`; in alternativa riservare un'altezza minima di circa 150 px durante l'attesa.

### 3. Alta: nessun annuncio (né conferma visibile) a ricerca riuscita
- **Dove:** righe 84, 310-312, 331.
- **Cosa succede:** `#kr-stato` passa da «Ricerca in corso…» a stringa vuota per una ricerca normale a pagina 1. Lo screen reader non dice che i risultati sono arrivati né quanti sono (WCAG 4.1.3). Anche a vista manca una riga «Risultati per …». Il riquadro delle strutture non è annunciato.
- **Proposta:** stato sempre pieno, ad esempio «10 risultati per «rsa pinerolo». In testa 5 residenze in provincia di Torino.», usando `r.length` (non il totale stimato). Aggiungere un `<h2>` «Risultati», anche solo per screen reader, prima di `#kr-risultati`.

### 4. Alta: il focus da tastiera si perde su filtri e paginazione
- **Dove:** righe 115-121 (`barra.innerHTML = ''`), 320-321, 353-354.
- **Cosa succede:** a ogni clic su un filtro la barra viene ricostruita e il pulsante con il focus viene distrutto: il focus torna all'inizio della pagina (WCAG 2.4.3). «Successivi» a pagina 5 e «Precedenti» a pagina 1 si nascondono mentre hanno il focus. Dopo il cambio pagina lo scorrimento resta in fondo: si vedono gli ultimi risultati della nuova pagina.
- **Proposta:** aggiornare solo `aria-pressed` sui pulsanti esistenti (o rimettere il focus sul pulsante della stessa sezione). Dopo paginazione e filtro portare scorrimento e focus sull'`h2` «Risultati» (`tabindex="-1"`).

### 5. Alta: nel riquadro di crisi i numeri non si possono toccare
- **Dove:** riga 78.
- **Cosa succede:** «112» e «02 2327 2327» sono testo semplice. Da telefono, nel momento peggiore, bisogna ricopiare il numero.
- **Proposta:** `<a href="tel:112">` e `<a href="tel:+390223272327">` come pulsanti grandi (almeno 44 px). Ricontrollare l'orario di Telefono Amico prima della consegna: non l'ho verificato. `role="alert"` va bene.

### 6. Media: target tattili da 33-35 px e testi da 12-14 px
- **Dove:** righe 58 (pillole: 14 px, padding 5 px, circa 33 px di altezza), 28 (filtri, circa 35 px), 35 (citazioni `[1]` a 12 px), 11, 33, 38, 56, 66 (testi a 12-14 px).
- **Cosa succede:** si supera il minimo AA di 24 px (2.5.8), ma non l'obiettivo di 44 px. Indirizzo, telefono e orari, cioè i dati più cercati, sono a 14 px. Non c'è alcuna regola mobile a parte l'altezza della mappa.
- **Proposta:** `min-height:44px; display:inline-flex; align-items:center; padding:0 16px` per `.kr__azioni a`, `.kr__sezioni button` e il pulsante del consenso. `.kr__riga` a 16 px, URL e note ad almeno 14 px, etichetta AI a 13-14 px. Su mobile pillole a larghezza piena su tre colonne.

### 7. Media: estratti sporchi e PDF non segnalati
- **Dove:** righe 99-103, 315-316; screenshot 11, 03, 08, 09.
- **Cosa succede:** su kosgroup gli estratti iniziano con le briciole («Home|Servizi e cure|Riabilitazione|…») e continuano con frammenti di indirizzo. Su anniazzurri ci sono parole incollate («LombardiaMilano», «aperteTorino»), testi di servizio («Torna alle notizie», «icona …»). I PDF mostrano l'indirizzo con `%20` e nessuna indicazione che si apre un documento.
- **Proposta:** alla fonte, escludere briciole, menu e testi alternativi dall'indice (o usare la meta description quando l'estratto inizia con «Home|»). Lato pagina, come rete di sicurezza, togliere il prefisso `^Home\|[^.]*\.\s*`. Per i PDF: etichetta «PDF» accanto al titolo e `decodeURI` sull'indirizzo mostrato.

### 8. Media: errori e stati vuoti poco visibili, senza via d'uscita
- **Dove:** righe 61, 299-307, 346.
- **Cosa succede:** errore e «Nessun risultato» sono in grigio a 14 px, come una nota. In caso di errore la lista e il riquadro della ricerca precedente restano sotto il messaggio (il `catch` non li svuota). Non c'è un tempo massimo: «Ricerca in corso…» può restare per sempre. Nessuna alternativa offerta (numero verde, elenco delle strutture, contatti).
- **Proposta:** nel `catch` chiamare la pulizia della vista; `AbortController` a 10-12 secondi; messaggio a 16 px con bordo, più «Chiamaci al numero verde …» e link a «Tutte le residenze» o «Strutture». Lo stesso blocco di aiuto sotto «Nessun risultato».

### 9. Media: «Indicazioni», «Chiama», «Scheda» ripetuti e duplicati
- **Dove:** righe 175-184; screenshot 02, 11.
- **Cosa succede:** ogni scheda ha cinque link, due dei quali doppioni (nome e «Scheda»; numero e «Chiama»). Nell'elenco dei link dello screen reader compaiono tre-cinque «Chiama» identici. «Indicazioni» apre Google Maps in una nuova scheda senza avviso. «Scheda» è gergo interno.
- **Proposta:** `aria-label` con il nome («Chiama Residenza … Carmagnola, 011 9722540», «Indicazioni stradali per …, si apre in una nuova scheda»). Etichette visibili «Indicazioni stradali» con icona di apertura esterna e «Vedi la struttura». Togliere uno dei due doppioni dall'ordine di tabulazione, ad esempio il numero come testo su mobile dove c'è già «Chiama».

### 10. Media: `.kr button` vince sulle classi dei pulsanti secondari
- **Dove:** riga 23 contro righe 16, 17, 20; screenshot 02 e 11.
- **Cosa succede:** `.kr button` (specificità 0,1,1) batte `.kr__altre` e `.kr__salta` (0,1,0) e, per ordine, `.kr__mappa-consenso button`. «Mostra le altre 2» esce come pulsante pieno primario, più forte di «Chiama» e pari a «Cerca», invece della pillola chiara prevista. Lo stesso per «Mostra la mappa» dentro la riga del consenso.
- **Proposta:** `.kr .kr__altre`, `.kr .kr__salta`, `.kr .kr__mappa-consenso button`, oppure limitare la regola generale a `.kr form button`. Inoltre: all'apertura di «Mostra le altre» portare il focus sul primo nome aggiunto, perché le nuove schede compaiono prima del pulsante.

### 11. Media: gerarchia e rumore nel riquadro «In breve»
- **Dove:** righe 32-38, 155-160; screenshot 05.
- **Cosa succede:** il titolo (15 px, grigio) è più piccolo del testo. L'etichetta «Sintesi generata dall'AI» è a 12 px e ripete la nota finale. Con una sola fonte il testo porta quattro `[1]` identici. «AI» non è chiaro per tutti. Gli elenchi sono «•» con `<br>`, non liste.
- **Proposta:** titolo a 17-18 px come quello del riquadro strutture. Etichetta «Risposta automatica (intelligenza artificiale)» a 14 px. Con una sola fonte niente numeri nel testo, solo «Fonte: …» sotto. Nota finale a 14 px. Area di tocco delle citazioni più grande (padding 4-6 px).

### 12. Bassa: titoli, distanze e coerenza tra i due siti
- **Dove:** righe 195-218, 176, 311, 341; screenshot 01, 10, 11.
- **Cosa succede:**
  - «Le nostre residenze in provincia di Torino (5), le più vicine a Pinerolo»: il numero a metà frase si legge male e sotto si vedono tre schede.
  - Su kosgroup «Villa Adria 6 km» non dice da dove.
  - «ecco i risultati più vicini» (risultati deboli) si confonde con la distanza.
  - Su kosgroup il link del telefono è azzurro vivo, diverso dal colore del sito e dal contrasto incerto.
  - Scegliendo un filtro (anche «Strutture») il riquadro delle strutture sparisce.
  - La correzione automatica non offre «Cerca invece «…»».
- **Proposta:** «5 residenze in provincia di Torino, dalla più vicina a Pinerolo»; «a 6 km da Ancona»; «i risultati più simili»; `.kr__riga a{color:[[+colore]]}`; tenere il riquadro con il filtro «Strutture»; aggiungere il link alla ricerca originale.

## Rilievi minori

- Bordo del campo di ricerca `#b8c3cc` su bianco: circa 1,8:1, sotto il 3:1 richiesto (1.4.11). Usare `#7a8894` o più scuro.
- `list-style:none` sulle liste: aggiungere `role="list"` per VoiceOver.
- «Salta la mappa» compare anche quando c'è solo l'invito al consenso e, al focus, sposta la mappa: meglio posizionato in assoluto sopra la mappa.
- La mappa può sparire fino a 10 secondi dopo il caricamento (righe 282-289), con un altro salto di layout.
- «Apri la mappa a tutto schermo» porta a un'altra pagina: meglio «Vedi tutte sulla mappa».
- La nota sui dati personali tolti (riga 83) non è annunciata.
- Il titolo della scheda del browser non cambia con la ricerca.
- Con la ricerca per nome («rsa Villa Clarice») il primo risultato ripete la struttura del riquadro.

## 5 cose che funzionano

1. **Riquadro delle strutture:** nome, indirizzo, telefono, «Oggi: 8:00-20:00» e tre azioni dirette, con titolo in linguaggio naturale. È la risposta giusta a «rsa pinerolo».
2. **Basi di accessibilità curate:** `role="search"` con etichetta, focus visibile a 3 px (contrasto circa 3,6:1), `aria-pressed` sui filtri, `aria-expanded`/`aria-controls`, `title` sull'iframe, `aria-label` sulle citazioni, «Salta la mappa», riduci movimento rispettato.
3. **Sintesi onesta:** etichetta AI, fonti numerate e cliccabili, nota «verifica i dettagli nella pagina o chiedi alla struttura», annuncio `role="status"` all'arrivo; se la sintesi fallisce sparisce senza errore.
4. **Privacy per costruzione:** ricerca nel frammento dell'indirizzo, dati personali tolti con avviso chiaro, mappa di terzi solo con consenso, filtro sugli indirizzi ammessi.
5. **Testi e leggibilità di base:** frasi brevi, «tu» coerente con il sito, messaggi vuoti specifici, colonna da 860 px, corpo a 16 px (niente zoom automatico su iPhone nel campo), contrasti dei testi stimati sopra 5,8:1.
