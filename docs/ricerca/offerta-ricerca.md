# Nuova ricerca interna di kosgroup.com e anniazzurri.it: attività e quotazione

Gruppo KOS. 3/12/2026, Danilo Bernabeo.

## 1. Oggetto

Sostituzione della barra di ricerca Yext dei due siti con una ricerca basata su Google Vertex AI Search, ospitata nel
progetto Google Cloud di KOS Care, con la pagina dei risultati sui siti. Il funzionamento e il trattamento dei dati
sono descritti nella scheda per il DPO del 2/12/2026, concordata con il DPO.

## 2. Attività svolte (a mio carico)

La fase di prova e di verifica è a mio carico e non è compresa nella quotazione.

- Analisi delle ricerche fatte nella barra Yext negli ultimi 12 mesi (circa 25.700 su kosgroup.com, circa 640 su
  anniazzurri.it), classificate per tipo: luoghi, nomi di struttura, servizi, lavoro, informazioni pratiche.
- Configurazione del progetto Google Cloud: archivi delle pagine dei due siti in regione UE, quote, avviso di spesa.
- Prova comparativa con Yext su un campione di 720 ricerche reali: pagina attesa tra i primi tre risultati nel 94,7%
  dei casi su kosgroup.com e nell'88,2% su anniazzurri.it con la soluzione proposta, contro il 66,1% e il 30,7% di Yext.
- Protezione dei dati: regole di pulizia del testo, controlli con Google Sensitive Data Protection, scheda per il DPO
  e sue revisioni.

## 3. Attività da svolgere

| Attività | Contenuto |
| --- | --- |
| Servizio intermedio | Programma su Google Cloud Run (regione UE) che riceve la ricerca, toglie contatti e codici, interroga il motore e restituisce i risultati; limiti di utilizzo, registri senza testo, conteggi per regola |
| Pagina dei risultati | Pagina dei risultati su kosgroup.com e su anniazzurri.it, nello stile dei siti, con la barra di ricerca collegata; parametro della ricerca oscurato in Google Analytics |
| Residenze e nomi delle strutture | Schede delle residenze Anni Azzurri trovabili anche dalla ricerca di kosgroup.com; scheda della struttura al primo posto quando la ricerca ne contiene il nome, anche scritto male o con un marchio storico |
| Riconoscimento dei luoghi | Comuni, province e regioni dall'elenco ISTAT in vigore; strutture della zona o, se non ce ne sono, le più vicine, con la distanza; collegamento allo store locator RetailTune |
| Risposte generate dall'AI | Su entrambi i siti, solo per domande pratiche (ricovero, costi, moduli, contatti) e da un elenco chiuso di pagine; escluse sintomi, diagnosi, farmaci e terapie |
| Collaudo e messa online | Collaudo sugli ambienti di prova con il referente del progetto e le persone che indicherà, messa online, dismissione della barra Yext, avvio del controllo periodico sulla pulizia dei testi |

**Quotazione a corpo** per lo sviluppo e la messa online descritti sopra: **€ 3.000**, IVA esclusa.

## 4. Costi di utilizzo di Google Cloud

Sono a carico di KOS e fatturati da Google sul progetto. Vertex AI Search offre 10.000 ricerche al mese gratuite per
account; oltre, la ricerca sui siti con le risposte generate costa 4 dollari ogni 1.000 ricerche (listino di Google
al 3/12/2026). Con i volumi attuali dei due siti (circa 2.200 ricerche al mese) il costo atteso è nullo o di pochi
euro al mese. Sul progetto è attivo un avviso di spesa a 20 € al mese.

## 5. Tempi

- Pagina di prova sugli ambienti di test entro il 14/12/2026, con il via libera alla quotazione entro il 9/12.
- Sviluppo completo sugli ambienti di test entro il 18/12/2026.
- Collaudo del referente del progetto e delle persone che indicherà nella prima metà di gennaio 2027.
- Messa online a metà gennaio 2027, prima della dismissione di Yext a fine gennaio. La barra Yext resta attiva fino a
  quella data.
- Se lo store locator RetailTune non fosse ancora online, la ricerca va online lo stesso con l'elenco delle strutture
  per distanza, e il collegamento allo store locator si aggiunge dopo.

## 6. Cosa serve da KOS

1. Conferma della quotazione.
2. Accettazione del Cloud Data Processing Addendum nella console di Google Cloud (pagina «Privacy e sicurezza»).
3. Richiesta a Yext di cancellare lo storico delle ricerche (scheda per il DPO, punto 8.6).
4. Collaudo sugli ambienti di prova prima della messa online, con l'indicazione delle persone da coinvolgere.
