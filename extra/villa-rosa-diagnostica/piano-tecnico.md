# Diagnostica Villa Rosa: piano tecnico del restyling (fasi A e B)

_Interno · 19 dicembre 2026 · base: produzione MODX 3.2.5, baseline del 19/12 · rivisto da Fable il 19/12_

## Calendario

| Quando | Cosa |
|---|---|
| 21-30/12 | sviluppo e collaudo sullo stage (`vrd-stage`) |
| entro il 29/12 | orari ufficiali, conferme del 21/12 (telefono unico anche per la TMS, RX e Cone Beam riattivati), testi delle pagine nuove alla Direzione Sanitaria |
| prima del 4/1 | scheda kosgroup allineata dal progetto principale: nome «Diagnostica Villa Rosa», tipo, `url` verso il sito (vedi A3) |
| 4-5/1 | **fase A in produzione con l'indirizzo attuale**, più prenotazione e pagine nuove già pronte ma non pubblicate o `noindex`; nella home l'avviso «dal 7 gennaio ci trovate in Via Asiago 45» al posto dell'avviso RX |
| 7/1 mattina | solo il cambio: script dei valori della sede, pubblicazione delle pagine nuove approvate, scheda kosgroup (TV `str.*`), Yext e RetailTune (Danilo) |
| 12-30/1 | nuova immagine (fase C), con briciole visibili e TinyMCE Rich Text Editor |

Il progetto principale ha chiuso il 18/12: nessun vincolo di sprint o di verifica di Cerved sulle date.

## A1. Dati della sede in un punto solo

Oggi indirizzo, telefoni, email e orari sono scritti a mano in 8 punti: chunk `header-menu`, `header-prenotazione`,
`footer`, `attivita-menu`, `prestazioni-menu`, template `home`, risorse 19 (Informazioni utili) e 63 (TMS). Diventano le
stesse impostazioni di sistema che legge la libreria del dato strutturato (una sola fonte per pagina e JSON-LD),
richiamate con `[[++vrd.…]]` (in cache):

| Impostazione | Oggi | Dal 7/1 |
|---|---|---|
| `vrd.org_name` | Diagnostica Villa Rosa | uguale |
| `vrd.org_street`, `vrd.org_zip`, `vrd.org_city`, `vrd.org_provincia` | Via F.lli Rosselli 83, 41125, Modena, MO | Via Asiago 45, 41125, Modena, MO |
| `vrd.org_phone` (+39059306335) e `vrd.telefono_testo` (059 306335) | numero diagnostica | uguale (numero unico, flyer) |
| `vrd.org_email` | diagnostica.villarosa@kosgroup.com | uguale |
| `vrd.org_orari` (`Mo-Fr 07:30-19:30`, `Sa 07:30-19:00`) e `vrd.orari_testo` | attuali | da confermare |
| `vrd.org_geo` (lat,lng), `vrd.org_mappa` (link Google Maps) | sede attuale | nuova sede (spillo del flyer, confronto con RetailTune) |

Il secondo telefono (059 303034) e le email `@villarosa.it` escono dal sito con la fase A. Il link Maps della pagina 19
diventa `vrd.org_mappa`. Una risonanza resta nella vecchia sede: la pagina Nuova sede e la 19 dicono dove si fa cosa
(testo della struttura).

Script `imposta-sede.php` con prova, `--scrivi`, backup e ripristino, e due insiemi di valori (`sede-attuale.json`,
`sede-nuova.json`). Il cambio del 7/1 tocca la testata di tutte le pagine: si svuotano la cache delle risorse (42 pagine)
e quella delle impostazioni (`system_settings`, `context_settings/web`), poi scaldacache e controllo «Rosselli» = 0 sulle
pagine. Motivazione dello svuotamento totale delle pagine: il dato cambiato è in testata e piè di pagina di tutte.

## A2. Head, link, file tecnici, redirect

- **Head unico.** I template d'uso includono già il chunk `header` (non `BaseTemplate`, usato dalla sola 3): lì vanno
  title (`longtitle` se c'è, altrimenti `pagetitle - Diagnostica Villa Rosa`), description, canonical, `og:`, robots da
  «Ricercabile» (`noindex, follow`). `<base href>` resta (grafica con percorsi relativi), in cache (`[[++site_url]]`).
- **Medici.** Template `medico` dedicato (copia di `interna`) per le 16 pagine figlie della 22 e TV `ruolo` scritta da
  script dal `longtitle` («Radiologo»): il `longtitle` torna libero per il title, `tpl-home-medici-row` legge la TV.
- **Link interni assoluti.** `link_tag_scheme` = `abs`: `[[~id]]` produce `/uri`.
- **robots.txt** statico con la riga `Sitemap:`; **sitemap.xml** dalla risorsa 43 (GoogleSiteMap già installato): alias
  `sitemap.xml`, tipo XML. GoogleSiteMap esclude le pagine nascoste dal menu: la 49 `/prenota-online` esce dal menu
  nascosto con la fase B. La 3 `/prestazioni/` (pagina vuota) diventa non ricercabile.
- **Pagina 404** propria (oggi `error_page` = home), `noindex`, con i collegamenti principali.
- **Regole web della produzione:**
  - `/index.php` → `/` solo sulla richiesta esatta (`if ($request_uri = /index.php)`), per non entrare in loop con la
    riscrittura interna di MODX;
  - doppioni: `location = /ecocolordoppler` → `/ecocolordoppler-vascolare`;
    `location = "/stimolazione-magnetica-transcranica-(tms)"` → `/stimolazione-magnetica-transcranica` (location esatta
    per le parentesi); risorse 29 e 62 non pubblicate e link corretti (template `home` e risorsa 20); il testo lungo della 62
    confluisce nella 63 con la revisione dei testi;
  - `/sitemap` → `/sitemap.xml`;
  - domini `diagnosticavillarosa.it` (quando registrato) e `villarosa.it` (web) in 301 verso
    `https://villarosadiagnostica.it/`, se puntano a questo cloud.
- Gli indirizzi delle pagine restano gli stessi (anche `/attività-ambulatoriali-specialistiche` con l'accento).

## A3. Dato strutturato

Libreria comune `shared/snippets/seoSchema.php` installata come snippet `vrdSchema` con `&prefisso=vrd`, un solo `@graph`
emesso dal chunk `footer-script`; tutte le impostazioni `vrd.*` valorizzate (i predefiniti della libreria sono di Anni
Azzurri: nome, logo, Via Durini, `breadcrumb_exclude`). Nodi:

- **Struttura** = nodo dell'ente del sito: `@id` `https://kosgroup.com/it/centri/villa-rosa-diagnostica#localbusiness`
  (deciso il 26/11), tipo `MedicalClinic` (come la scheda), `url` `https://villarosadiagnostica.it/` (sito come pagina di
  riferimento, 26/11), indirizzo, telefono, email, orari, coordinate, `hasMap`; `parentOrganization` verso
  `https://kosgroup.com/#organization` (KOS S.p.A., come la scheda). KOS Care S.r.l. (gestore secondo la pagina Società
  trasparente) sarebbe più preciso, ma è una scelta di progetto per tutte le strutture.
- **WebSite** `https://villarosadiagnostica.it/#website`, publisher la struttura; **WebPage** per ogni pagina (la
  struttura come `about` solo in home, come fa la libreria).
- **Medici**: `IndividualPhysician` `{URL}#medico`, specialità dal ruolo, `address` e `practicesAt` verso la struttura.
- **Briciole**: il sito non le mostra, quindi niente `BreadcrumbList` fino alla fase C (`vrd.breadcrumb_templates` con
  un nome di template inesistente: nessuna modifica alla libreria).

**Estensione della libreria (retrocompatibile, da coordinare con il progetto principale):**

- nodo dell'ente: `org_tipo` (tipi, default `Organization`), `org_orari` (sintassi di `str.orari`), `org_geo`,
  `org_mappa`, `org_email`, `org_provincia`; `org_legal` / `org_vat` = `-` per non emettere ragione sociale e partita IVA;
- medici: `medico_sede_ente` = 1 → senza TV della struttura il medico opera nel nodo dell'ente (indirizzo e telefono
  dall'ente).

Senza queste impostazioni l'output su kosgroup.com e anniazzurri.it resta identico al byte (verifica: JSON-LD di un
campione di pagine dei due siti generato prima e dopo con lo stesso database). La libreria non si reinstalla sui due siti
per questo lavoro.

**Da fare sulla scheda kosgroup dal progetto principale** (stesso `@id`, quindi stessi fatti): prima del 4/1 nome
«Diagnostica Villa Rosa», `url` del nodo verso il sito (oggi la libreria emette l'URL della scheda: serve
un'impostazione o una TV di override), avviso RX tolto, link al sito; il 7/1 indirizzo e coordinate (TV `str.*` a mano:
l'importatore RetailTune è in sola segnalazione). Il tipo resta `MedicalClinic` su entrambi.

## A4. Prestazioni e misura

- Testata: fuori i CSS non usati (`theme-shop`, `theme-blog`, `rs-plugin` fuori dalla home), font con `display=swap`,
  immagini della home e dei medici ridimensionate e in WebP con `width`/`height` (CLS 0,31 oggi). Obiettivo: LCP della
  home sotto 2,5 s e CLS sotto 0,1 su PageSpeed mobile.
- GTM `GTM-P5XL4PT`: eventi `click_telefono`, `click_email`, `click_tuotempo` (come su kosgroup.com). Il consenso non si
  tocca (parere del DPO).

## B. Prenotazione e pagine nuove (pronte il 4-5/1, pubblicate il 7/1)

- Pagina 49 `/prenota-online` (con un errore JavaScript oggi) con il widget TuoTempo della scheda kosgroup; voce di menu
  «Prenota online» verso questa pagina; pulsante per esame dalle TV `branca` e `istanzaPortale`; prenotazione in
  evidenza nella home (il QR del flyer porta lì).
- Pagine nuove: Risonanza magnetica 1,5 T (aggiornamento della 10), TAC, Nuova sede, prestazioni specialistiche
  dell'elenco del flyer. Pubblicate solo con i testi approvati dalla Direzione Sanitaria; altrimenti `noindex`.
- Title e description delle 42 pagine per la ricerca locale (Modena e provincia), revisione dei testi delle pagine
  d'esame, nome «Diagnostica Villa Rosa» ovunque, link all'app MyKOS al posto di «MyPoloDiagnostico».

## Collaudo

`controllo-sito.php` prima e dopo ogni rilascio (pagine, link relativi, JSON-LD, robots, 301); validatore schema.org
e Rich Results Test su un campione; PageSpeed mobile su home, risonanza, medico, prenota-online; prova di ripristino
sullo stage prima della produzione; dopo il cambio del 7/1 «Rosselli» = 0 su tutte le pagine.
