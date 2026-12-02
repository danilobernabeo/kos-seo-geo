# Extra aa-allegati-residenze

Documenti scaricabili delle residenze di anniazzurri.it (tabella «Documenti» della scheda): calendari mensili
«Eventi in RSA …», carte dei servizi e altri allegati che KOS manda di volta in volta.

## Come funziona la tabella

La tabella è generata dallo snippet `docList` dai file della cartella `/assets/doc/strutture/<alias della residenza>/`:
una riga per file, in ordine alfabetico, con il nome del file (senza estensione) come testo. Aggiungere o togliere un
documento vuol dire aggiungere o togliere un file; non si toccano risorse, TV né snippet.

## Script

    php extra/aa-allegati-residenze/allegati.php /www --cartella=<alias> --aggiungi=<file sul server> \
        --nome='<Nome del documento>.pdf' --togli='<nome1.pdf>|<nome2.pdf>'            prova
    ... --scrivi
    php extra/aa-allegati-residenze/allegati.php /www --ripristina <backup>/ripristino.json --scrivi

- Il file tolto non si cancella: va nel backup (`~/backup-kos-seo-geo/<data>-allegati-<alias>/`), da cui il ripristino lo
  rimette. Un file con lo stesso nome ma contenuto diverso viene sostituito, con la copia di prima nel backup.
- Svuota la cache della sola scheda (non serve lo scaldacache del sito).
- Il nome del file è il testo della riga: per i calendari «Eventi in RSA <mese> <anno>.pdf», come quelli già pubblicati.
- Prima del caricamento, nei PDF si sistemano i metadati (titolo «Eventi in RSA <mese> <anno> – Residenza Anni Azzurri
  <nome>», autore «Anni Azzurri», lingua it-IT, titolo mostrato dal browser): i PDF esportati da PowerPoint hanno
  «Presentazione standard di PowerPoint» e il nome di chi li ha preparati. Il contenuto non cambia. I PDF delle residenze
  non sono nella sitemap e sono serviti con `X-Robots-Tag: noindex` (verificato il 02/12): Google non li indicizza, il
  titolo serve al browser, ai lettori di schermo e agli assistenti AI.
- I PDF non vanno nel repository: si copiano sul server con `scp` dalla cartella Download.

## Rilasci

| Data | Ambiente | Residenza | Cosa | Ripristino |
|---|---|---|---|---|
| 02/12/2026 | stage AA | Santa Maria in Chienti | + Eventi in RSA dicembre 2026; − ottobre e novembre | backup sullo stage |
| 02/12/2026 | produzione AA | Santa Maria in Chienti (scheda 107) | + Eventi in RSA dicembre 2026 (metadati sistemati, 448.359 byte, `noindex`); − ottobre e novembre (404); tabella con 10 documenti | `php extra/aa-allegati-residenze/allegati.php /www --ripristina /paas/c0072/backup-kos-seo-geo/20261202-153304-allegati-residenza-anni-azzurri-santa-maria-in-chienti/ripristino.json --scrivi` |
