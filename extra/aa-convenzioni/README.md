# Extra aa-convenzioni

Aggiornamento dell'elenco delle convenzioni della pagina `/le-convenzioni` di anniazzurri.it, con le voci in ordine
alfabetico crescente (senza accenti né maiuscole: «AMATI.M» dopo «Allianz Health», «L'Oréal» prima di «Lions»).

Fonte: «aggiornamento convenzioni sito anni azzurri.docx» (Danilo, 02/12/2026): in rosso le modifiche, in rosso
barrato le voci da togliere, in blu le voci nuove.

## Elementi toccati

Solo il contenuto della risorsa `/le-convenzioni`, e solo i paragrafi dell'elenco, fra «Gli Enti con cui sono
convenzionate le RSA Anni Azzurri sono:» e il riquadro «Hai bisogno di informazioni più dettagliate?». Testi
introduttivi, template, head e dato strutturato non si toccano. La voce Fasdac conserva il suo paragrafo (riquadro
azzurro con il link «Leggi di più»).

## Modifiche del 02/12

- Nuove: Allianz Health; ASP Ambito 9 Servizi alla Persona (Regione Marche); Bonatti SpA; Valtellina SpA;
  Associazione Italiana Celiachia Marche APS (nel documento in nero, ma assente dalla pagina pubblicata: da confermare).
- Modificate: APE - Associazione Pensionati Cariplo e Gruppo Intesa Sanpaolo; Agoal - Dipendenti e Pensionati Intesa
  Sanpaolo; Banco BPM Assicurazioni (refuso «Asssicurazioni»); L'Oréal; Lions Club Cinisello Balsamo; MyAssistance;
  We Care (RSA Sestri Ponente); Barilla - CRAL (spazio prima del trattino, come nel documento).
- Tolta: Guardia di Finanza.
- Totale: 42 voci (erano 38).

## Uso

    php extra/aa-convenzioni/installa.php /www              prova: confronto voce per voce
    php extra/aa-convenzioni/installa.php /www --scrivi
    php extra/aa-convenzioni/installa.php /www --ripristina <backup>/ripristino.json --scrivi

L'elenco sta in `convenzioni.json` (`voci` in ordine alfabetico, `prima` = testo attuale quando la voce cambia nome,
`rimosse`). Lo script si ferma se sulla pagina c'è una voce che non compare né in `voci` né in `rimosse` (una convenzione
aggiunta dal pannello non si perde) o se `voci` non è in ordine alfabetico. Ripetibile: dopo un riallineamento dello
stage si rilancia. Per aggiornamenti futuri si modifica `convenzioni.json` e si rilancia.

## Rilasci

| Data | Ambiente | Cosa | Ripristino |
|---|---|---|---|
| 02/12 | stage | elenco aggiornato (42 voci) | backup dello script sullo stage |
| 02/12 | produzione | elenco aggiornato: 42 voci in ordine alfabetico (29 invariate, 8 modificate, 5 nuove, 1 tolta); controllo sulla pagina pubblica: Guardia di Finanza assente, voci nuove presenti, ordine corretto | `--ripristina /paas/c0072/backup-kos-seo-geo/20261202-072243-aa-convenzioni/ripristino.json --scrivi` |
