# Extra kos-schede-aggiornamenti

Correzioni puntuali di testo nelle schede delle strutture di kosgroup.com (`/it/centri/...`): box contatti (TV
`contatti_struttura`), contenuto, orari. Non è una voce d'audit e non compare nella documentazione del progetto.

Le correzioni stanno in un file di regole per richiesta (`regole-AAAAMMGG.json`) e si applicano con `aggiorna.php`
(stessa logica di `extra/punti-prelievo/aggiorna-orari.php`): ogni regola è un'espressione regolare che deve trovare il
testo attuale **una volta sola** nel contenuto o nelle TV della risorsa (escluse le `str.*` del dato strutturato); se
trova invece lo stato finale («fatto») dice «già fatto», altrimenti si ferma. Backup e ripristino a ogni `--scrivi`;
svuota la cache delle sole risorse toccate (niente scaldacache).

    php extra/kos-schede-aggiornamenti/aggiorna.php /www --dati=extra/kos-schede-aggiornamenti/regole-AAAAMMGG.json            prova
    php extra/kos-schede-aggiornamenti/aggiorna.php /www --dati=extra/kos-schede-aggiornamenti/regole-AAAAMMGG.json --scrivi
    php extra/kos-schede-aggiornamenti/aggiorna.php /www --ripristina <backup>/ripristino.json --scrivi

I PDF delle schede (`/assets/doc/strutture/<alias>/`, elencati dallo snippet `docList`) si sostituiscono o si tolgono
con gli strumenti del progetto, `scripts/pdf/sostituisci-pdf.php` e poi `scripts/pdf/pdf-metadati.php`, con un file
di abbinamento in `kosgroup/dati/pdf/`; gli originali arrivano da KOS e non vanno in git.

## Richieste

| Data | Regole / abbinamento | Modifiche |
|---|---|---|
| 04/12/2026 | `regole-20261204.json` | **Santo Stefano Casorate**: «Direttore di Struttura: Eti Maria Giulia Di Vincenzo» nel box contatti dopo il telefono, con il markup delle altre schede (e `</ul>` di chiusura, che mancava). **Villa Margherita Benevento**: «Direttore di Strutttura» → «Struttura». **Villa Margherita Vicenza – Psichiatria**: telefono 0444 1585888 → 0444 1585150 nel box contatti e nei quattro paragrafi di accesso (Accoglienza, Terapia Psichiatrica, Segreteria e Accoglienza DNA), orari dalle 8:00-12:00 alle **10:00-13:00** (come nelle nuove carte dei servizi e nel pieghevole). Danilo, 04/12. |
| 04/12/2026 | `kosgroup/dati/pdf/villa-margherita-vicenza-psichiatria-2026-12-04.json` | Villa Margherita Vicenza – Psichiatria: carte dei servizi CTRP e SRP (dicembre 2026) e pieghevole sostituiti allo stesso percorso, titolo, oggetto, autore e lingua scritti; tolto `Fiocchetto Lilla 2026.pdf`. File da `Downloads\VMV` di Danilo. |

## Rilasci

| Data | Ambiente | Esito | Ripristino |
|---|---|---|---|
