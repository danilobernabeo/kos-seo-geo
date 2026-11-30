# Revisione indipendente della scansione Screaming Frog di kosgroup.com del 30/11/2026

Uso interno. Revisore: Fable, 30/11/2026 mattina. Materiale: esportazioni `2026.11.30.06.02.14` e `2026.11.26.05.48.42`,
nota `docs/verifiche/sf-kosgroup-20261130.md` (letta alla fine, dopo l'analisi), plugin `PercorsiAssoluti` prima e dopo il
commit d1aabcb, baseline `ObfuscateEmail`, registro delle decisioni dal 24/11.

Richieste al sito pubblico: 41 in tutto, mai più di una al secondo, nessuna allo stage (16 pagine campione, 24 letture
ripetute di `/it/mappa-del-sito`, 1 a `/it/centri/clinica-dentale-villa-dei-pini`). Prove del plugin in locale con PHP
(script in `/tmp/rev/php`, non nel repository).

Non ho modificato altri file, né fatto commit. Il docx di questo documento non è stato generato (va fatto con
`scripts/docs/md-in-docx.sh` nello stesso commit).

## Esito in breve

La correzione d1aabcb basta per il difetto dei `mailto:`, ma il difetto è più esteso di come lo descrive la nota: non
riguarda 84 pagine, riguarda **ogni link email di ogni pagina che ne ha (tutte le italiane), in circa una risposta su
dieci**. Alle 6:20 del 30/11 la
correzione non era ancora in produzione. Oltre a questo ho trovato quattro cose che la nota non riporta (title senza
marchio e orario sbagliato nella news nuova, Dietologia ancora prenotabile a San Martino, `dateModified` fermo sulle due
schede, pieghevoli nuovi in `noindex`) e alcuni punti in cui dissento.

## Anomalie in ordine di gravità

### 1. Link `mailto:` rotti: difetto intermittente su tutto il sito (alta)

**Cosa.** `href="/m&#97;ilto:..."`, cioè `https://kosgroup.com/mailto:...`, 404.

**Estensione reale.** `ObfuscateEmail` gira a ogni richiesta e codifica di nuovo, a caso, ogni carattere di `mailto:`
(circa 10% in chiaro, 45% decimale, 45% esadecimale: `kosgroup/baseline/plugins/ObfuscateEmail.php`). Il link si rompe
quando la «m» resta in chiaro e almeno un altro carattere è codificato: circa il 9-10% delle volte, per ogni link e per
ogni richiesta. Evidenze:

- scansione: 83 link rotti da 83 pagine (72 verso `ufficiostampa@` dal piè di pagina, 11 nei contenuti). Il link del
  piè di pagina è su tutte le 15 pagine italiane del campione (non sulla home inglese): 72 su 903 pagine italiane, 8,0%;
- prova in locale, catena `ObfuscateEmail` → `PercorsiAssoluti` del 26/11, 3.000 volte: 267 `mailto:` rotti (8,9%);
- sito pubblico, 30/11 ore 6:20, `/it/mappa-del-sito` letta 24 volte: 1 risposta con
  `href="/m&#97;&#x69;&#x6c;&#116;&#111;&#x3a;..."`, le altre 23 corrette.

Quindi le 83 pagine sono un campione casuale: un'altra scansione ne troverebbe altre 80-90 diverse. Dal 26/11 mattina
(rilascio del plugin) circa un clic su dieci su un indirizzo email, in qualunque pagina, ha portato a un 404.

**Causa.** Confermata quella indicata: il criterio «relativo» cercava lo schema sul valore grezzo. Gli altri URL
offuscati (`https://www.youtube.com/@KOSGroupIT`, `https://cdn.jsdelivr.net/npm/tom-select@2.3.1/...`) non erano
toccati nemmeno dalla versione vecchia, perché `ObfuscateEmail` non codifica mai i due punti e `https:` resta in chiaro:
0 alterazioni su 3.000 prove, e nella scansione gli unici 4xx interni sono i `mailto:`. Il difetto non ha toccato altro.

**La correzione basta?** Sì per questo difetto: con d1aabcb 0 `mailto:` rotti su 3.000 prove, 0 URL assoluti alterati;
provati anche maiuscole, `tel:` e `javascript:` con entità, entità con nome (`&colon;`), apici singoli, entità nel
primo carattere (non è un candidato, resta com'è). Costo invariato: 0,6-1,6 ms per pagina con `pcre.jit`, 7-16 ms senza.

**Tocca elementi in verifica?** No: plugin del progetto fuori dalle voci verificate, nessun head, CSS o template. Il
rilascio riduce le modifiche all'HTML, non le aumenta.

**Da fare.**

- Dopo il rilascio: 30 letture della stessa pagina (una al secondo) e ricerca di `href="/m` e `href="/&#`: attese 0.
  Una sola lettura per pagina non dimostra nulla, per lo stesso motivo per cui il collaudo del 26/11 non l'ha visto.
- Se il rilascio slitta: spegnere `kosseogeo.percorsi_assoluti` (con il `<base href>` le immagini funzionano comunque).
- Profilo `kos-completa`: nuova ricerca regex `href="/(?:[mailto:]|&#x?[0-9a-fA-F]+;){7}`. Oggi `link_relativi` e
  `doppio_slash` non vedono questo caso (il valore inizia con una sola barra).
- `scripts/collaudo/percorsi-assoluti.mjs`: aggiungere la prova ripetuta e il controllo «nessun `href` che decodificato
  inizia con `/schema:`».
- Più robusto, dopo l'11/12: far girare `PercorsiAssoluti` prima di `ObfuscateEmail` (priorità dell'evento), così lavora
  su valori non offuscati.

**Limiti che restano nel plugin** (non presenti oggi nelle 16 pagine campione, quindi non urgenti):

| Caso | Effetto | Esito della prova |
|---|---|---|
| `srcset` con un `data:` URI | la parte dopo la virgola prende una barra: `base64,/R0lGOD...`, immagine rotta | riprodotto, anche con d1aabcb |
| `srcset` con una virgola nel percorso (`w_300,h_200/a.jpg`) | percorso spezzato: `w_300,/h_200/a.jpg` | riprodotto |
| JavaScript negli attributi `on*` (`var src = 'assets/y'`) e testo dentro altri attributi (`title="... href = 'x'"`) | il valore viene riscritto | riprodotto |
| percorso relativo con `@` (`assets/img/logo@2x.png`) | offuscato per intero, non viene reso assoluto 9 volte su 10 (resta funzionante) | riprodotto |
| `imagesrcset`, `xlink:href`, `data-href`, `data-bg`, `<object data>`, `url()` negli stili | non coperti, restano relativi | nessuna occorrenza sul sito |

Proposta: nel ramo `srcset` non toccare i valori che contengono `data:` e dividere solo su virgola seguita da spazio.

### 2. News «Nuovi punti prelievi KOS a Cinisello Balsamo e Bollate» (media)

Pagina nuova del 27/11, con 1.241 link in entrata (riquadro delle ultime news su tutte le pagine). Tre difetti, la nota
riporta solo il primo:

- meta description vuota (`<meta name="description" content="">`); `og:description` e `description` del `NewsArticle`
  ci sono;
- title senza marchio: «Nuovi punti prelievi KOS a Cinisello Balsamo e Bollate», uguale all'H1, senza «| KOS» (le altre
  news lo hanno); anche `og:title`. È la terza pagina con title uguale all'H1 (il 26/11 erano due);
- orario del ritiro referti di Bollate: la news dice «dalle 8.00 alle 19.00», la scheda San Martino e il README del
  lavoro extra (conferma di KOS del 27/11) dicono 8:00-18:00. Cinisello è corretto (8.30-19.30).

Correzione: dal manager (descrizione, titolo SEO, orario). Contenuto, nessun elemento in verifica.

### 3. San Martino: Dietologia tolta dalle aree di intervento ma ancora prenotabile (media, decisione di KOS)

Il 26/11 KOS ha chiesto di togliere Cardiologia e Dietologia. Stato attuale della scheda:

- «Aree di intervento» e `availableService`: senza Cardiologia e Dietologia, con Senologia. Corretto.
- Barra di prenotazione e `hasOfferCatalog` (dati TuoTempo): «Dietologia (6 prestazioni)» c'è ancora. Cardiologia no.

La pagina e il suo JSON-LD dicono due cose diverse sulla stessa specialità. Da chiedere a KOS: o l'agenda TuoTempo va
chiusa, o Dietologia a Bollate esiste ancora. Nessuna modifica nostra.

### 4. `sitemap-pdf-noindex.xml` elenca un file di `/core/` (bassa, ma da fare subito)

`https://kosgroup.com/core/vendor/james-heinrich/phpthumb/images/phpThumb.com.pdf`, 403. È alla riga 429 di
`kosgroup/files/sitemap/sitemap-pdf-noindex.xml` (426 URL). Lo stesso file era nella sitemap di anniazzurri.it ed è
stato tolto: le precisazioni alla nota dello sprint 2 lo dichiarano all'agenzia. Su kosgroup.com è rimasto.

Correzione: togliere la riga dal file statico e ripubblicarlo. Non è head, CSS né template.

### 5. Clinica Dentale Villa dei Pini: non è in produzione (da allineare nei documenti)

`/it/centri/clinica-dentale-villa-dei-pini` risponde 404 e non compare nella scansione. L'indirizzo indicato nella
richiesta di revisione, `/it/centri/clinica-dentale-porto-potenza-picena`, è un'altra struttura: la Clinica Dentale di
Porto Potenza Picena, già presente il 26/11, `dateModified` 22/09/2026, Via Aprutina 194. Non c'è quindi nessuna scheda
nuova da verificare. Il registro (26/11, eccezione al calendario) dice che la clinica «si pubblica in produzione il
26/11»; il README del lavoro extra dice «il 26/11 niente produzione». Va corretto il registro e, se la nota dello
sprint 4 o altri documenti la danno per pubblicata, anche quelli. La news «Inaugurata la Clinica Dentale KOS a Villa dei
Pini» è pubblicata e non ha una scheda a cui puntare.

### 6. `dateModified` fermo sulle due schede modificate (bassa)

San Martino: `2026-11-24T08:50:21`, ma testo riscritto, équipe e sezione punto prelievi sono del 26-27/11. Centro
Medico Riabilitativo: `2026-11-10T11:28:53`, sezione del 27/11. Gli script scrivono senza aggiornare `editedon`. Il
README del lavoro extra prevedeva che la data cambiasse. Effetto: il segnale di aggiornamento non riflette due pagine
appena arricchite. Dopo l'11/12: aggiornare `editedon` negli script di contenuto.

### 7. Pieghevoli dei punti prelievi in `noindex` (bassa, da decidere)

`/assets/doc/punto-prelievi-centro-medico-riabilitativo-cinisello.pdf` e
`/assets/doc/punto-prelievi-poliambulatorio-san-martino-bollate.pdf` (1,6 MB, titolo e autore corretti, 2 link in
entrata ciascuno) rispondono con `X-Robots-Tag: noindex`. Gli altri pieghevoli delle stesse strutture sono
indicizzabili. Se è voluto, va scritto nel registro; se è l'effetto della regola predefinita sui PDF nuovi, va deciso.

### 8. Tempo di risposta: la parte calda è più lenta del 26/11 (da tenere d'occhio)

| | 26/11 | 30/11 |
|---|---|---|
| minimo | 0,080 s | 0,135 s |
| 10° percentile | 0,115 s | 0,167 s |
| mediana | 0,152 s | 0,191 s |
| 90° percentile | 0,984 s | 0,311 s |
| media | 0,398 s | 0,225 s |
| pagine oltre 1 s | 81 | 3 |

La coda è molto migliorata, il pavimento è salito di 40-50 ms. I valori di oggi sono quelli del 24/11 (minimo 0,133,
mediana 0,210). È la prima scansione completa con `PercorsiAssoluti` acceso, ma il plugin non spiega la differenza:
0,6 ms sulla pagina mediana con `pcre.jit`, 7-8 ms senza. Coerente con l'oscillazione dell'OPcache condivisa (registro
del 26/11: 70-90 ms). Da verificare sul cloud: `php -i | grep pcre.jit`.

### 9. Limiti del profilo di scansione (nessun effetto sul sito)

- `jsonld_tipi` non vede i tipi scritti come elenco (`["DiagnosticLab","MedicalBusiness"]`) e si ferma a 50 colonne:
  il cambio di `availableService` di San Martino non compare nel CSV. «JSON-LD invariato» non si può affermare dalla
  scansione: l'ho verificato sul sito (sotto).
- 426 «URL non indicizzabili nella sitemap» sono i PDF della sitemap dei PDF esclusi, voluti. Cerved potrebbe vederli
  come «Problema» di priorità media: conviene una riga di spiegazione pronta.

## Verificato come corretto

- **Un solo JSON-LD per pagina:** `jsonld_blocchi` = 1 su 922 pagine; confermato su 16 pagine scaricate, JSON valido,
  nessuna entità di offuscamento dentro il JSON-LD (la `@` è scritta `@`), né dentro `<style>` e `<script>`.
- **0 errori di dato strutturato;** avvisi solo facoltativi e noti.
- **JSON-LD delle due schede con la sezione punto prelievi**, confrontato con le copie del 26/11 in
  `extra/punti-prelievo/collaudo/`: Centro Medico Riabilitativo identico a meno dell'ordine degli elenchi; San Martino
  identico salvo `availableService` (fuori Cardiologia e Dietologia, dentro Senologia: richiesta di KOS del 26/11, non
  la sezione). Catalogo delle Offer: stesse categorie e stesse offerte, oggi anche nello stesso ordine.
- **Tipi e `@id`:** punti prelievi Biemme e Selemar `["DiagnosticLab","MedicalBusiness"]` con `#localbusiness`
  sull'URL canonico; San Martino e CMR `MedicalClinic`; Porto Potenza Picena e Villalba `Dentist`; `mainEntity`
  coerente su tutte le 63 schede; `#department` solo su Villa Margherita; nessun `@id` con `www`, barra finale o stage.
  News nuova: `NewsArticle` con `mentions` verso i due `#localbusiness`.
- **Briciole:** `jsonld_briciole` invariato su tutte le pagine comuni; visibili e `BreadcrumbList` uguali, nomi e
  indirizzi, su 14 pagine campione.
- **Canonical:** uguale all'indirizzo su 922 pagine; i 15 diversi sono i PDF doppi con header `Link`, come il 26/11.
- **Noindex:** nessuna pagina HTML; 369 → 428 sono 59 PDF (57 arrivano solo dalla sitemap, 2 sono i pieghevoli nuovi).
- **Title e description:** nessun title oltre 65, nessuna description oltre 160, nessun title duplicato o vuoto; una
  sola description vuota (anomalia 2); description duplicate solo tra pagine dello stesso elenco paginato (note).
- **H1:** uno per pagina, mai vuoto.
- **4xx e 3xx interni:** 12 URL in 4xx = 11 `mailto:` + phpThumb; 44 link verso redirect, tutti noti.
- **Immagini:** nessuna oltre 195 KB; `img_senza_alt` 0 su 922 pagine; 220 immagini con `alt` vuoto, le stesse del 26/11.
- **PDF:** 219 indicizzabili, tutti con titolo, nessun titolo «Microsoft»; nessun PDF comune cambiato di stato o titolo.
- **Ricerche nel codice:** `utm_`, `gclid`, `gad_source`, stage, `modx.dev`, `[[`, Yext, `href="http://`, CSS vecchi,
  `link_relativi`: 0. `doppio_slash`: 1 pagina (`/it/parla-con-noi`, script HubSpot). «Lorem ipsum»: 0, l'anomalia 1
  del 24/11 è chiusa (la nota non lo dice).
- **Nuovo rispetto al 26/11:** una pagina (la news), nessuna sparita; cambi solo su title e description di video e
  comunicati e su `dateModified` di 53 elenchi. La sorgente WebP in meno su 419 pagine è la foto della news Meyer,
  fuori da `<picture>`: spiegazione della nota confermata.
- **Link esterni:** stesso numero di 4xx; cambia solo l'indirizzo Hopkins (403, blocco dei robot).

## Dove dissento dalla nota

1. **«84 pagine».** Sono 83 link da 83 pagine (72 nel piè di pagina, non 73; l'ottantaquattresima riga è phpThumb), e
   soprattutto il numero non misura il difetto: è intermittente su tutte le pagine (anomalia 1). Così com'è scritta, la
   nota fa pensare a un elenco chiuso di pagine da ricontrollare.
2. **«Corretta la mattina del 30/11».** Alle 6:20 il difetto era ancora in produzione. Va scritto l'orario del rilascio
   e l'esito della prova ripetuta.
3. **Anomalia 4 «dopo l'11/12».** La farei subito: file statico, una riga, e per anniazzurri.it è già stata dichiarata
   risolta all'agenzia.
4. **Tempo di risposta.** La nota confronta solo la mediana (peggiorata) e cita il 90° percentile senza il valore del
   26/11 (0,98 s): mancano sia il miglioramento della coda sia il peggioramento del pavimento.
5. **«Clinica Dentale Porto Potenza Picena … coerente con la pagina».** Vero, ma non è la scheda toccata dal 26/11:
   sotto «Confermato» può far credere che la scheda nuova sia stata verificata.
6. **Mancano** nella nota: title senza marchio e orario di Bollate nella news, Dietologia a San Martino,
   `dateModified` fermo, pieghevoli in `noindex`, chiusura di «Lorem ipsum».
