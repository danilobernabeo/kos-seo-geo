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
