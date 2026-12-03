# Extra aa-avviso-festivita

Avviso sugli orari del Numero Verde durante le festività 2026-27 nella pagina `/contatti` di anniazzurri.it, subito
sotto la frase «Compila i tuoi dati … numero verde 800 131 851 dal lunedì al venerdì dalle 9.00 alle 17.00» e sopra il
form di HubSpot.

Testo di KOS (02/12), con le date esplicite al posto di «dei giorni festivi» (confermato da Danilo il 02/12): i festivi
che cadono nei giorni di servizio (lunedì-venerdì) sono il 25 dicembre, il 1° e il 6 gennaio; il 26 dicembre è sabato. Il 03/12 KOS ha aggiunto il 24 e il 31 dicembre (chiusura: 7, 8, 24, 25 e 31 dicembre, 1° e 6 gennaio).
Riquadro `bg-ice` con bordo sinistro `border-primary` (classi del tema; niente `.card`: nella sezione del form il tema allunga le card all'altezza della scheda blu, visto sullo stage il 02/12), titolo H3 sotto l'H2 «Vuoi essere
ricontattato?», `role="note"`.

## Elementi toccati

Solo il contenuto della risorsa `/contatti`, fra i segni `<!-- inizio avviso-festivita -->` e
`<!-- fine avviso-festivita -->`. Cache svuotata della sola pagina.

## Uso

    php extra/aa-avviso-festivita/installa.php /www                 prova
    php extra/aa-avviso-festivita/installa.php /www --scrivi        inserisce o aggiorna (testo in elementi/avviso.html)
    php extra/aa-avviso-festivita/installa.php /www --togli --scrivi   toglie l'avviso
    php extra/aa-avviso-festivita/installa.php /www --ripristina <backup>/ripristino.json --scrivi

**Da togliere il 7 gennaio 2027** con `--togli` (promemoria nella chat del 02/12). Dopo `--togli` il contenuto torna
identico a prima (provato in locale).

## Rilasci

| Data | Ambiente | Cosa | Ripristino |
|---|---|---|---|
| 02/12/2026 | stage AA | avviso inserito, poi aggiornato senza `.card` (la card del tema si allungava e copriva i primi campi del form); cache svuotata con `--svuota` dopo la correzione della chiave di cache | backup sullo stage |
| 02/12/2026 | produzione AA | avviso inserito (risorsa 9); controllo con Chrome a form caricato: un solo avviso, alto quanto il testo (678-912 px), il form parte subito dopo con «Nome» e «Cognome» | `php extra/aa-avviso-festivita/installa.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261202-155803-aa-avviso-festivita/ripristino.json --scrivi` |
| 03/12/2026 | produzione AA | avviso aggiornato con il 24 e il 31 dicembre («7, 8, 24, 25 e 31 dicembre e del 1° e 6 gennaio»); stage aggiornato prima; controllo sulla pagina pubblica | `php extra/aa-avviso-festivita/installa.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261203-173600-aa-avviso-festivita/ripristino.json --scrivi` |
