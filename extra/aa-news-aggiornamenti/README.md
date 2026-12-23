# Extra aa-news-aggiornamenti

Aggiunte a news già pubblicate di anniazzurri.it (didascalie, note, aggiornamenti in fondo all'articolo).

`aggiungi.php` aggiunge in fondo al contenuto della news un blocco di `elementi/`, fra i segni
`<!-- inizio <nome> -->` e `<!-- fine <nome> -->`: al rilancio lo aggiorna, con `--togli` lo toglie (il contenuto torna
identico). Backup e ripristino a ogni `--scrivi`; cache svuotata della sola pagina.

    php extra/aa-news-aggiornamenti/aggiungi.php /www --uri=<uri della news> --blocco=<file in elementi/>      prova
    ... --scrivi
    php extra/aa-news-aggiornamenti/aggiungi.php /www --ripristina <backup>/ripristino.json --scrivi

## Blocchi

| File | News | Contenuto |
|---|---|---|
| `bollino-rosaargento-foto.html` | `/bollino-rosaargento-2027-2028-premiate-le-residenze-anni-azzurri-del-gruppo-kos` (27/11) | «Nella foto, da sinistra:» con le otto persone della foto di apertura, in `<small>` (Danilo, 02/12) |

## Gallerie (`galleria.php`)

Galleria in fondo alla news come quella di Bagnolo (risorsa 480). Attenzione: a Bagnolo la griglia (`row g-2 py-4`,
`col-12 col-md-6`, `img-fluid rounded-5`) è scritta nel contenuto, non stampata da `NewsGallery` (che nessun template
richiama: il 14/12 la sola cartella non ha prodotto nulla). Quindi due passi: `galleria.php` carica le foto in
`assets/img/news/<id>/`, poi `aggiungi.php` aggiunge in fondo al contenuto il blocco della griglia
(`elementi/<news>-galleria.html`, src `/assets/img/news/[[*id]]/…`, con width/height e caricamento differito). `galleria.php` risolve l'id
dall'URI, confronta il template con quello della news di Bagnolo, copia la cartella del pacchetto (backup della
cartella se esiste già) e svuota la cache della sola news.

    php extra/aa-news-aggiornamenti/galleria.php /www --uri=<uri> --da=extra/aa-news-aggiornamenti/files/assets/img/news/<cartella>   prova
    ... --scrivi
    php extra/aa-news-aggiornamenti/galleria.php /www --ripristina=<backup> --scrivi

| Cartella | News | Foto |
|---|---|---|
| `parkinson-20261214` | `/malattia-di-parkinson-il-ruolo-della-riabilitazione-e-le-prospettive-di-cura` | 7 foto WhatsApp del convegno del 12/12 (Downloads `aggiornamento_20261214`), ordine: apertura, relazioni, tavolo, professioniste, foto di gruppo; verticali ritagliate a 3:4 e portate a 750×1000, la foto di gruppo orizzontale 1000×750; 70-129 KB. La 06 (quattro professioniste) viene da un originale di 529×600: ingrandita, meno nitida delle altre |

## News nuove in bozza (`nuova-news.php`)

Crea una news NON pubblicata da un JSON: campi, contenuto (`elementi/`), `newsImage`, immagine della news in
`assets/img/news/` e galleria copiata in `assets/img/news/<id>/` (griglia nel contenuto, come Bagnolo). Template,
genitore e impostazioni dalla news modello (Bagnolo); editor visuale spento sulla bozza (riscriverebbe la griglia).
Nessun file esistente sovrascritto; backup e ripristino; cache: solo la mappa del contesto (la bozza non è negli elenchi).

    php extra/aa-news-aggiornamenti/nuova-news.php /www extra/aa-news-aggiornamenti/<news>.json        prova
    ... --scrivi
    php extra/aa-news-aggiornamenti/nuova-news.php /www --ripristina <backup>/ripristino.json --scrivi

| JSON | News | Note |
|---|---|---|
| `fili-di-cura.json` | «Fili di Cura, il progetto solidale della Residenza Anni Azzurri Conero» (23/12) | testo dal Word di KOS (Downloads `newsaa`) con correzioni minime; foto di gruppo completa come immagine (16:9, 1366 × 768, 183 KB); in galleria le due foto quadrate (Fondazione Salesi 1000 px, Residenza Conero 920 px). Nella foto della Residenza compaiono tre ospiti (il testo parla di ospiti con Alzheimer): liberatorie da confermare con KOS prima della pubblicazione |

## Regole per `scripts/deploy/sostituisci-testo.php`

Inserimenti dentro il testo (non in fondo): sostituzioni esatte, con prova, backup e ripristino; lo script svuota tutta la
cache (dopo: scaldacache).

| File | News | Modifica |
|---|---|---|
| `grosseto-foto-20261202.json` | `/ripensare-la-vita-in-rsa-a-grosseto-un-confronto-tra-professionisti-istituzioni-e-famiglie` | foto verticale del riconoscimento a Stefano Faraldi (`/assets/img/news/grosseto-riconoscimento-faraldi.jpg`, 1000×1500, 175 KB, dall'originale 1365×2048 di 697 KB) a destra della sezione «Ripensare la quotidianità in RSA», didascalia dell'encomio di Fausto Turbanti (testo di KOS), larga `min(60%, 280px)` (foto e testo circa 470 px a 1600-1920 px; sul telefono centrata sopra il testo, circa 210 px), snippet `immagine`, didascalia; `clearfix` prima della sezione successiva; didascalia della foto di copertina («Nella foto, da sinistra: …», testo di KOS) come prima riga piccola del testo, subito sotto la foto. Editor visuale da spegnere sulla risorsa prima di applicare: toglie `<figure>`, la chiamata `immagine` e il `clearfix` (successo il 02/12) |

## Rilasci

| Data | Ambiente | News | Ripristino |
|---|---|---|---|
| 02/12/2026 | produzione AA | `/bollino-rosaargento-2027-2028-premiate-le-residenze-anni-azzurri-del-gruppo-kos` (risorsa 602): didascalia della foto in fondo (news assente sullo stage); controllo sulla pagina pubblica | `php extra/aa-news-aggiornamenti/aggiungi.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261202-164238-news-foto-didascalia/ripristino.json --scrivi` |
| 02/12/2026 | produzione AA | `/ripensare-la-vita-in-rsa-a-grosseto-un-confronto-tra-professionisti-istituzioni-e-famiglie`: didascalia della copertina sotto la foto, foto dell'encomio a destra della sezione «Ripensare la quotidianità in RSA» (variante WebP 800 caricata con DPR 2, 280×420 px a schermo), clearfix; editor visuale spento sulla risorsa da Danilo; controllo con Chrome. Prima applicazione tolta dal salvataggio con l'editor visuale | backup di `sostituisci-testo.php` in `/paas/c0072/backup-kos-seo-geo/<data>-testo/` |
