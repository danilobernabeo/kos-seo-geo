# Extra kos-news-aggiornamenti

Modifiche di testo a news già pubblicate di kosgroup.com, con `scripts/deploy/sostituisci-testo.php` (sostituzioni
esatte, prova, backup, ripristino; svuota tutta la cache: dopo, scaldacache).

    php scripts/deploy/sostituisci-testo.php /www extra/kos-news-aggiornamenti/<regole>.json            prova
    php scripts/deploy/sostituisci-testo.php /www extra/kos-news-aggiornamenti/<regole>.json --scrivi
    php scripts/deploy/sostituisci-testo.php /www --ripristina=<backup>/ripristino.json --scrivi

## Regole

| File | News | Modifica |
|---|---|---|
| `cardinal-ferrari-ricerca-20261202.json` | `/it/news-e-media/news/2026/l-attivita-di-ricerca-del-centro-cardinal-ferrari-kos` | «Le linee di ricerca»: da otto a dieci (introduzione) e punti 9 «Gestione della spasticità e delle complicanze muscolo-scheletriche associate» e 10 «Riabilitazione in età evolutiva» in fondo, con lo stesso markup dei punti 1-8 (Danilo, 02/12) |

## Rilasci

| Data | Ambiente | News | Ripristino |
|---|---|---|---|
