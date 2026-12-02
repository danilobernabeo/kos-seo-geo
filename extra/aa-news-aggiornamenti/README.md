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

## Rilasci

| Data | Ambiente | News | Ripristino |
|---|---|---|---|
