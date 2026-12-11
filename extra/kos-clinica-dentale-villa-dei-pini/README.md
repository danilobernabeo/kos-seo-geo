# Clinica Dentale Villa dei Pini su kosgroup.com (fuori dal progetto SEO/GEO)

Lavoro extra: scheda nuova «Clinica Dentale Villa dei Pini» sotto Centri, `/it/centri/clinica-dentale-villa-dei-pini`,
con lo stesso template, le stesse TV e lo stesso schema di sezioni delle altre due cliniche dentali (Villalba, Porto
Potenza Picena). La scheda è la pagina di riferimento della clinica; la landing di campagna
`/it/landing/clinica-dentale-civitanova` resta per gli annunci, non indicizzata. Non è una voce d'audit e non compare
nella documentazione del progetto.

## Decisioni (Danilo, 25/11; registro decisioni)

| Tema | Decisione |
|---|---|
| Dato strutturato | `Dentist` `#localbusiness` con le TV `str.*`, `parentOrganization` come le altre due cliniche: la clinica ha una scheda Google propria («Clinica Dentale Villa dei Pini, Viale dei Pini 31», gruppo Poliambulatori, attiva da aprile 2025), anche se l'indirizzo è quello della Casa di Cura. `containedInPlace` verso Villa dei Pini dopo il 4/12, nella libreria comune |
| Telefono e orari | 345 6026346; lun-ven 8:30-19:00, sabato 8:30-13:00 (quelli della landing) nella scheda, nelle TV e nel dato strutturato |
| Alias | `clinica-dentale-villa-dei-pini`, anche per le cartelle delle immagini |
| Testata | a immagine unica come Porto Potenza (tratto `#intro-pagina-gallery` di quella scheda al posto della galleria). Foto reale di Villa dei Pini dalla galleria della risorsa 218 (`strutture/villa-dei-pini-civitanova/07.jpg`, la facciata con l'ingresso e l'insegna: il ritaglio centrato la tiene anche nel formato quadrato), con alt descrittivo dell'edificio (il chunk comune `imgSingola` della testata mette il titolo della pagina come alt: il suo markup si copia nella scheda con l'alt di `config.json`, il chunk non si tocca): `header/clinica-dentale-villa-dei-pini.jpg` e `-mobile.jpg` alle dimensioni di Porto Potenza; dalla stessa foto la card dell'elenco e la fascia prima del piè di pagina. La foto di testata della landing è generata o di repertorio: non si usa come foto della sede (lo script si ferma se compare). Le immagini si creano su stage e produzione se mancano; `--rifai-immagini` le ricrea (revisione del 25/11) |
| Équipe e `image` | foto di gruppo della landing (`equipe-gruppo-1080.jpg`, reale) copiata in `assets/img/strutture/clinica-dentale-villa-dei-pini/equipe-gruppo.jpg`, sopra le card, con alt, dimensioni e `loading="lazy"`; è anche `image` del dato strutturato e `og:image` (TV `infoImage`). Card dei 9 odontoiatri e direttori nell'ordine della landing; sotto, «Con loro lavorano:» igienista, assistenti alla poltrona, infermiera e front office |
| Prenotazione | barra delle schede (`barraPrenotazioneDBmedicoPrestazione`, Tom Select) con l'istanza di Villa dei Pini, limitata a Odontoiatria con la nuova proprietà `&branca` (2 prestazioni attese). Revisione del 01/12: barra subito dopo l'intestazione, prima dei contatti, e pulsante «Prenota online» con `scrollToAnchor` verso `#prenota-online`, come nella scheda di Villa dei Pini; nessuna richiamata nella scheda (né pulsante né rimando al modulo della landing). La landing resta com'è, con «Prenota online» verso la scheda |
| Landing | è di Danilo ed entra in questo pacchetto: `noindex, follow`, via il JSON-LD scritto a mano (`MedicalClinic` senza `@id`, doppione del nodo della scheda), prenotazione online attiva verso la scheda |
| News | la news dell'inaugurazione e i due approfondimenti dentali (sensibilità, sbiancamento, già sulla scheda di Porto Potenza) hanno l'id della scheda nella TV `idStruttura`: escono in «Le ultime news da …». Le 5 news orfane di Villa dei Pini sono già collegate dalla sua scheda (`contenutiStruttura` del 25/11) |
| Collegamenti | Villa dei Pini Civitanova (risorsa 218): voce «Clinica Dentale» negli approfondimenti della struttura, dopo «Diagnostica e Servizi Ambulatoriali», con il link `[[~id]]`. Elenco `/it/strutture/cliniche-dentali`: automatico (pdoMenu sulla TV `tipo_struttura`, copiata dal modello). Sitemap e menu come le altre cliniche (campi copiati da Villalba); nessuna versione inglese, quindi niente hreflang |

## Contenuto

| Percorso | Cosa |
|---|---|
| `config.json` | campi, TV, regole di costruzione del contenuto, testata, news, landing, llms.txt, immagini (`immagini`: da dove, dove, a che dimensioni) |
| `elementi/*.html` | testi della scheda: intestazione (H1 e indirizzo), contatti, pulsanti, La struttura, approfondimenti (come funziona e domande frequenti), trattamenti (dentro Aree di intervento), équipe, Come raggiungerci; voce per la scheda di Villa dei Pini |
| `installa.php` | installazione ripetibile: prova, `--scrivi`, `--prestazioni-stage` (solo stage), `--senza-sede` (non tocca la 218), `--rifai-immagini`, `--ripristina`, `--test` (senza MODX). La voce «Clinica Dentale» della 218, se c'è già, si aggiorna al testo di `elementi/vdp-voce.html`. Il blocco della mappa (div#mappa-map) si prende da Villalba con il nome della clinica sostituito: nessuna chiave di Google Maps nel repository |
| `verifica-barra.php` | sola lettura: la barra con e senza `&branca`, confronto byte per byte su tutte le schede |
| `ispeziona.php` | sola lettura: campi, TV, contenuti e template delle risorse coinvolte (`~/clinica-dentale-ispezione/`) |
| `collaudo.mjs` | collaudo sul sito servito (scheda, landing, Villa dei Pini, elenco, sitemap, llms.txt) |
| `baseline/` | copie pubbliche del 25/11 della landing e della scheda di Villalba (riferimento). Le copie esatte dal database sono nel backup di ogni `--scrivi` e in `~/clinica-dentale-ispezione/` |

Il progetto fornisce lo snippet `barraPrenotazioneDBmedicoPrestazione` con `&branca` (pacchetto
`kosgroup/deploy/kos-barra-branca-20261125.json`, elemento del progetto modificato con l'autorizzazione di Danilo):
va installato prima della scheda, che lo richiede.

### Come si costruisce la scheda

Il contenuto non è scritto da zero: `installa.php` parte dal contenuto **e dalle TV** della scheda di Villalba. Nel
database (prova sullo stage del 25/11) il contenuto ha intestazione, pulsanti, La struttura ed équipe, mentre contatti
(`contatti_struttura`), approfondimenti (`approfondimenti`), Come raggiungerci (`come_raggiungerci`) e foto del piè di
pagina (`bgCitazione`, chunk `box-citazione`) sono TV richiamate dal contenuto. Ogni regola cerca l'elemento in entrambi.
Le TV `idYext` (entità Yext di Villalba) e `idHubspot*` (modulo «Parla con noi» di Villalba) non si copiano; lo script si
ferma se il contenuto le richiama ancora. Stage o produzione si riconoscono dall'utente del cloud (`c0044` / `c0095`).
Passi:

1. sostituisce per intero gli elementi riconosciuti dall'apertura (`config.json` → `sostituzioni`): intestazione,
   contatti e pulsanti (due volte: barra laterale e versione mobile), La struttura, approfondimenti, équipe, Come
   raggiungerci; si ferma se un elemento non c'è o compare un numero di volte diverso;
2. aggiunge i nove trattamenti dentro «Aree di intervento» (le card restano quelle delle TV di mappatura dei servizi:
   per ora solo Odontoiatria) e la barra di prenotazione nel contenuto, prima di `[[$box-citazione]]`;
3. sostituisce l'alias e il nome di Villalba nel resto (galleria, piè di pagina) e rende in cache la galleria;
4. si ferma se nel contenuto restano parole di Villalba (indirizzo, telefono, persone, modulo «Parla con noi») o
   chiamate non in cache diverse dalla barra (ammessa: ha la sua cache interna, registro del 22/11);
5. risolve i link `[[~{{uri:…}}]]` dei frammenti con gli id del sito (registro del 25/11: link con `[[~id]]`).

TV: quelle di Villalba, tranne le `str.*`, l'indirizzo e `translationId` (da `config.json`), `istanza` e coordinate
(da Villa dei Pini) e le TV di mappatura dei servizi (solo Odontoiatria). Lo script si ferma se una TV copiata contiene
parole di Villalba.

## Dati da confermare con KOS

Risposte di KOS del 10/12 (Danilo), applicate nella revisione del 10/12:

| Domanda | Risposta | Dove |
|---|---|---|
| radiologia odontoiatrica in clinica | no: tolte l'ortopanoramica dalla prima visita e la TC Cone Beam (trattamenti, card dei servizi, TV di mappatura); anche nella landing | `elementi/approfondimenti.html`, `servizi.html`, `config.json` → `servizi_uri` |
| prima visita | gratuita; scritto solo nella risposta della FAQ, in forma informativa (niente titoli, grassetti, description o pulsanti), per le regole sulla pubblicità sanitaria | `elementi/approfondimenti.html` |
| convenzioni e assicurazioni | se ne riparla nel 2027: tolto il rimando nella FAQ sul pagamento | `elementi/approfondimenti.html` |
| accesso | dal cancello principale, Blocco C (Ingresso C), secondo piano con scale e ascensore, parcheggio gratuito esterno, accessibile in carrozzina | `elementi/mappa.html` («Dentro Villa dei Pini»), FAQ, «La struttura» |
| urgenze e bambini | bambini dai 3 anni; urgenze da non citare | FAQ, «La struttura» |
| foto | 4 foto di KOS (ingresso C e tre studi) più la foto di gruppo: galleria di testata a 5 foto come le altre schede, al posto della testata a immagine unica, nell'ordine esterno, tre studi, gruppo (Danilo, 10/12); foto di gruppo tolta dalla sezione équipe | `config.json` → `galleria`, `immagini`, `files/` |
| indicazioni stradali | uscita dell'A14 «Civitanova Marche-Macerata» (non «Civitanova Marche Sud»), su questa scheda e su Villa dei Pini | `elementi/mappa.html`, `extra/kos-schede-aggiornamenti/regole-20261210.json` |
| telefono e orari | 342 1819594; lunedì-venerdì 8:30-19:00 (sabato chiuso); anche nella landing | contatti, FAQ, «La struttura», TV `str.telefono`, `str.orari` |
| responsabile delle cliniche dentali | Paola Castricini (non più Andrea Rapanelli) | `elementi/contatti.html` |

Nessun dato aperto sulla pagina. Fuori dal sito: scheda Google e RetailTune hanno ancora il numero 345 6026346 e il
sabato (vedi sotto).

## Nota per KOS (scheda Google)

Nella scheda Google «Clinica Dentale Villa dei Pini» vanno messi gli stessi dati della pagina: telefono 342 1819594;
orari lunedì-venerdì 8:30-19:00 (sabato chiuso); sito `https://kosgroup.com/it/centri/clinica-dentale-villa-dei-pini`
(oggi il sito della scheda è `laclinicadentale.com`, senza canonical); link per gli appuntamenti
`https://kosgroup.com/it/centri/clinica-dentale-villa-dei-pini#prenota-online`; categoria principale «Clinica dentale».

## Rilasci

Calendario (Danilo, 25/11): il 25 e il 26/11 stage e collaudo; produzione venerdì 27/11 dopo l'invio della nota dello
sprint 4, oppure lunedì 30/11. Il 26/11 niente produzione. Il link dalla risorsa 218 (Villa dei Pini) va in produzione
solo prima del 30/11, quindi il 27/11 insieme alla scheda; se la scheda slitta al 30/11, si installa con `--senza-sede` e
il link si aggiunge dopo il 4/12 (stesso script, senza l'opzione). Da decidere con Danilo se anche lo snippet della barra
(tocca tutte le schede con la barra) può andare il 30/11: il rilascio della cache della barra del 22/11 indicava «entro il
26/11 oppure dopo il 4/12» per la verifica dello sprint 3 (KOS 11) dal 30/11 al 4/12.

Ordine, prima sullo stage poi in produzione, sempre prima la prova e poi `--scrivi` (comandi pronti nella chat):

1. barra, **prima di installarla**: `php extra/kos-clinica-dentale-villa-dei-pini/verifica-barra.php /www` confronta la
   versione installata con quella del repository (atteso IDENTICO su tutte le schede) e conta le prestazioni di
   Odontoiatria a Villa dei Pini (attese 2; se sono di più ci si ferma). Dopo l'installazione il confronto non dice più
   nulla: le due versioni coincidono. Poi `php scripts/deploy/installa-elementi.php /www kosgroup/deploy/kos-barra-branca-20261125.json`
   (prova, poi `--scrivi`);
2. scheda: `php extra/kos-clinica-dentale-villa-dei-pini/installa.php /www` (sullo stage `--prestazioni-stage`). La prova
   scrive il contenuto costruito in `~/clinica-dentale-contenuto.html`: è il primo controllo sul contenuto vero di
   Villalba (le prove in locale sono state fatte sull'HTML pubblico); può fermarsi su un elemento non riconosciuto;
3. peso delle immagini, anche delle varianti generate alla prima visita: aprire la scheda, poi
   `cd /www && find assets/img/header assets/img/strutture assets/img/bg-clinica-dentale-villa-dei-pini.jpg assets/cache-img -path '*clinica-dentale-villa-dei-pini*' -type f > ~/cdvdp-tetto.txt`
   e, dalla radice dell'archivio, `php scripts/immagini/tetto-peso.php /www ~/cdvdp-tetto.txt` (poi `--scrivi`);
4. collaudo: `node extra/kos-clinica-dentale-villa-dei-pini/collaudo.mjs --base=https://stage.kosgroup.com`
   (`--senza-sede` se la 218 non è stata toccata), poi la regressione delle schede (`scripts/collaudo/collaudo-kos-24.mjs`)
   e il confronto visivo di Villa dei Pini e delle due cliniche esistenti (`scripts/collaudo/collaudo-visivo.mjs`).
   Il collaudo è stato provato su Villalba in produzione (`--uri=it/centri/clinica-dentale-villalba`): controlli di
   struttura OK, KO attesi solo sui valori di Villa dei Pini.

Sullo stage le tabelle `kos_*` sono ferme al 18/10 e Odontoiatria (aggiunta in TuoTempo il 29/10) non ha prestazioni; in produzione sì (verifica di Danilo del 25/11). Sullo stage la scheda si installa con `--prestazioni-stage` (vale solo lì): la barra mostra «Nessuna prestazione disponibile» e il collaudo dà KO attesi sui due controlli della barra. In produzione il controllo delle 2 prestazioni resta.

In produzione lo script si ferma se restano segnaposto `[DA COMPLETARE]`; su entrambi gli ambienti se manca
un'immagine della scheda (testata, card dell'elenco, piè di pagina, foto di gruppo) e non la può creare, o se la scheda
rimanda ancora alla foto di testata della landing. Con la barra senza prestazioni
(stage) mancano anche l'H2 «Prenota online» e l'ancora `#prenota-online`: i link «Prenota online» della scheda e della
landing restano senza destinazione finché TuoTempo non ha le prestazioni.

La landing è stata costruita con il kit delle landing di Danilo (`CD_CONFIG` scritto dalla build): una nuova build
dal kit rimetterebbe `prenotaOnline` spento, il JSON-LD e niente `noindex`. Le stesse modifiche vanno portate nel
`config.json` e nel modello del kit, oppure si rilancia questo script dopo ogni ripubblicazione.

| Data | Ambiente | Cosa | Backup / ripristino |
|---|---|---|---|
| 01/12 | stage | testi della revisione del 01/12 con `--prestazioni-stage`; barra già con `&branca` (19 schede IDENTICO); collaudo OK 58, KO 5 attesi (barra senza prestazioni sullo stage, news dell'inaugurazione assente sullo stage) | backup dello script sullo stage |
| 01/12 | produzione | prima dell'invio della nota dello sprint 4 (registro del 1/12): scheda 1213 con il link dalla 218, news 1202, 1119, 957, landing 1189, `llms.txt`, 5 immagini (tutte sotto 200 KB); barra con 2 prestazioni (VISITA ODONTOIATRICA GRATUITA, VISITA MAXILLO FACCIALE); collaudo OK 70, KO 0, AVV 1 (`place_id`) | `/paas/c0095/backup-kos-seo-geo/20261201-014434-clinica-dentale/ripristino.json` |
| 01/12 | produzione | aggiornamento: trattamenti con le spunte standard (`lista-icone-check`, solo i nomi), foto del piè di pagina provvisoria di Villalba (TV `bgCitazione`); collaudo OK 76, KO 0, AVV 1 (`place_id`) | `/paas/c0095/backup-kos-seo-geo/20261201-015537-clinica-dentale/ripristino.json` |
| 01/12 | produzione | `str.place_id` ChIJmyvTCjFzMhMRZqcNTYumIyA (Place ID Finder, Danilo): `hasMap` nel dato strutturato; collaudo OK 77, KO 0, AVV 0 | `/paas/c0095/backup-kos-seo-geo/20261201-020943-clinica-dentale/ripristino.json` |
| 10/12 | stage | revisione del 10/12 (risposte di KOS, galleria a 5 foto con WebP) con `--prestazioni-stage`; landing e uscita A14 di Villa dei Pini con `extra/kos-schede-aggiornamenti/regole-20261210.json`; collaudo OK 93, KO 5 attesi (barra senza prestazioni sullo stage: H2, ancora, dati e posizione; news dell'inaugurazione assente sullo stage); controllo visivo della galleria | backup degli script sullo stage |
| 10/12 | stage | galleria nell'ordine esterno, tre studi, gruppo (le cinque foto sostituite, varianti WebP rigenerate); collaudo OK 93, KO 5 attesi come sopra | backup dello script sullo stage |
| 10/12 | produzione | **in deroga al calendario** (verifica dello sprint 4 fino all'11/12; Danilo, per telefono e orari sbagliati sul sito): revisione del 10/12 e galleria (esterno, studi, gruppo), landing e uscita A14 di Villa dei Pini | vedi le righe dei comandi nella chat; ripristino stampato da `installa.php` e da `aggiorna.php` |
| 10/12 | produzione | collaudo OK 102, KO 3: scheda assente da elenco e sitemap perché Danilo l'ha nascosta dal menu in attesa dell'ok di KOS alla pubblicazione (KO attesi finché resta nascosta). Da qui `installa.php` negli aggiornamenti non tocca più published, hidemenu e searchable | `aggiorna.php`: `/paas/c0095/backup-kos-seo-geo/20261210-081006-kos-schede/ripristino.json` |

## Ripristino

`installa.php` scrive `~/backup-kos-seo-geo/<data>-clinica-dentale/ripristino.json`:

    php extra/kos-clinica-dentale-villa-dei-pini/installa.php /www --ripristina ~/backup-kos-seo-geo/<data>-clinica-dentale/ripristino.json --scrivi

Toglie la scheda creata (con le sue TV), rimette contenuto della 218 e della landing (o il suo template), `idStruttura`
delle news, `llms.txt`, rimette le immagini ricreate con `--rifai-immagini` e cancella quelle create. Solo il `ripristino.json` della **prima** installazione toglie la
scheda: quelli dei rilanci successivi (aggiornamenti) la riportano allo stato precedente. Per tornare a prima di tutto,
si applicano i ripristini dal più recente al primo. La barra si ripristina con il `ripristino.json` stampato da
`installa-elementi.php`.

## Fuori da questo lavoro: difetti trovati nelle schede esistenti

Segnalati il 25/11, da correggere a parte (le schede esistenti non si toccano qui):

- Porto Potenza Picena: indirizzo «Via Aprutina, 217» nell'intestazione, «194» nel dato strutturato e nelle indicazioni;
- Porto Potenza Picena: il testo de «La struttura» parla di «Clinica Dentale Santo Stefano» e «Poliambulatorio Santo Stefano»;
- tutte e due: link «Perché lavorare in KOS» del riquadro KOSplayer con `href="//it/lavorare-in-kos/..."` (senza
  schema: il browser lo legge come dominio «it»); la scheda nuova lo eredita dal modello;
- tutte e due: immagine del piè di pagina con percorso relativo (`assets/img/...`) e icone dei mezzi pubblici
  (`assets/img/icona-mezzi.png`); la scheda nuova eredita il piè di pagina (nella mappa usa il percorso assoluto);
- indicazioni stradali di Villa dei Pini (riprese uguali nella scheda nuova): «A14, uscita Civitanova Marche Sud»;
  l'uscita dell'A14 si chiama «Civitanova Marche-Macerata» (Civitanova Sud è sulla SS16): confermato da KOS, corretto il
  10/12 su entrambe le schede;
- Villalba: nel dato strutturato (TV `str.orari`, da Yext) il giovedì apre alle «08:09», probabilmente 08:30.

## 11/12/2026 — card negli elenchi

Richiesta di Danilo: la card della clinica in `/it/strutture/cliniche-dentali` e `/it/centri` usa la foto 01 della galleria (Ingresso C), ritagliata quadrata 500×500 come le card delle altre cliniche (`files/assets/img/strutture/clinica-dentale-villa-dei-pini.jpg`, ritaglio x 372-1172 dell'originale 1200×800, 45.850 byte). Si applica con `aggiorna-card.php` (prova, `--scrivi`, `--ripristina`): file sostituito con backup, varianti WebP (prima mancavano: la card non era in `<picture>`), cache svuotata solo nelle pagine che la mostrano. In `config.json` la card ora viene dal pacchetto, così una reinstallazione non la riporta alla foto 07 di Villa dei Pini.
Rilascio card: stage e produzione l'11/12 (produzione 17:37, 5 pagine in cache svuotate; card in `<picture>` con WebP 480 e 500 negli elenchi, verificato). Ripristino produzione: `php extra/kos-clinica-dentale-villa-dei-pini/aggiorna-card.php /www --ripristina /paas/c0095/backup-kos-seo-geo/20261211-173754-card-clinica-dentale/ripristino.json --scrivi`. Nello stesso pacchetto la carta dei servizi di Matelica (`kosgroup/dati/pdf/carta-matelica-2026-12-11.json`), ripristino produzione `/paas/c0095/backup-kos-seo-geo/20261211-103753-pdf-sostituiti`.
