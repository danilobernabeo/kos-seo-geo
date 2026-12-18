# Importatore notturno RetailTune → TV anagrafiche (linea C)

Uso interno. Ogni notte ogni sito legge la Stores API di RetailTune (`list.json.php`, `lang=it`) e aggiorna le TV `str.*`
delle schede struttura (nome, indirizzo, CAP, comune, provincia, telefono, email, coordinate, orari). Regole in
`files/core/components/kosretailtune/Importa.php` e in `docs/registro-decisioni.md` (4/12/2026): dalla messa online dello
store locator dati e orari si cambiano prima in RetailTune; fino ad allora (`retailtune.import_attivo` = 0) l'import
confronta e segnala soltanto. Fanno eccezione i campi tecnici `str.codice` (codice negozio) e `str.aree` (aree RetailTune
dal campo `type`), scritti ogni notte anche prima del passaggio (14/12): non compaiono sulle pagine e servono alla ricerca
nel sito e ai filtri della mappa. Le due TV si installano con `kosgroup/deploy/kos-rt-aree.json` e
`anniazzurri/deploy/aa-rt-aree.json`.

- Installazione e aggiornamento: `php shared/retailtune/installa.php /www --sito=<sito> [--scrivi] [--password-da-stdin] [--email=...]`.
- Prova a mano: `php /www/core/cron/retailtune-import.php --prova`.
- Crontab del cloud: `20 2 * * * php /www/core/cron/retailtune-import.php`.
- Ripristino dei valori: il manifest stampato a ogni scrittura, con `scripts/deploy/imposta-tv.php ... --scrivi --forza`.
- Cache (18/12): a ogni scrittura si svuotano solo i file in cache delle schede cambiate e delle pagine che contengono un
  valore sostituito (per esempio gli elenchi delle strutture), non tutto il sito.
- Ripristino dei file: `installa.php /www --ripristina=<backup> --scrivi`.
- Impostazioni: `retailtune.sito`, `retailtune.stores_user`, `retailtune.stores_password` (solo da stdin o dal pannello,
  mai nel repository), `retailtune.import_attivo`, `retailtune.report_email`.
- Stessa conversione, in Python, per le prove fuori dal server: `scripts/retailtune/rt-in-tv.py`.
