# Extra aa-tariffa-fisioterapia

Tariffa della fisioterapia a domicilio sulla landing https://anniazzurri.it/cure-domiciliari-private-milano, visibile
dal 1/12/2026 al 31/1/2027 (compresi, ora italiana): box `#tariffa-fisioterapia` (URL finale degli annunci:
`…/cure-domiciliari-private-milano#tariffa-fisioterapia`), riga nel modulo «Richiedi un preventivo», domanda nelle FAQ, riquadro con il prezzo nell'apertura (dal 17/12; dal 30/11 era una riga piccola con link al box, senza prezzo).
Dal 17/12 la stessa tariffa è anche sulla pagina pubblica https://anniazzurri.it/assistenza-e-cure-domiciliari-in-regime-privato
(richiesta del referente di progetto: il prezzo si capiva solo a metà della landing).
Testi: versione rettificata della chat sul copywriting (30/11), su richiesta del cliente e proposta dell'agenzia.
Lavoro fuori dal progetto SEO/GEO.

Pubblicazione anticipata al 30/11 (Danilo): box, FAQ e riga dell'apertura citano le date e sono visibili da subito, così
agenzia e cliente li vedono in produzione; la riga del modulo («… per le sedute eseguite fino al 31 gennaio 2027») non
dice da quando vale e compare solo dal 1/12.

## Vincoli

anniazzurri.it in verifica Cerved/ProWeb fino all'11/12: solo il contenuto della risorsa (la pagina è tutta nel campo
content, template vuoto), uno snippet e tre chunk nuovi. Niente template, head, `aaSchema`, CSS del sito, JSON-LD.
Stili del box dentro il chunk (con le variabili della pagina `--blu`, `--grigio-bordo`…): spariscono con il box.

## Elementi

| Elemento | Tipo | Note |
|---|---|---|
| `tariffaPeriodo` | snippet (nuovo) | mostra un chunk tra `&dal` e `&al` (AAAA-MM-GG, compresi) con il fuso Europe/Rome esplicito: PHP sul cloud è a UTC−6 |
| `aa-tariffa-fisio-box`, `aa-tariffa-fisio-riga`, `aa-tariffa-fisio-faq`, `aa-tariffa-fisio-hero` | chunk (nuovi) | box, riga del modulo, domanda FAQ, riquadro del prezzo nell'apertura (17/12) |
| `aa-tariffa-fisio-pubblica` | chunk (nuovo, 17/12) | riquadro della tariffa sulla pagina pubblica, con il pulsante «Attiva la fisioterapia a domicilio» verso il modulo `#contatti` della pagina e la riga «Ti richiamiamo per organizzare la prima seduta.» (testo di Danilo, 17/12); colori Bootstrap del sito |
| risorsa `/cure-domiciliari-private-milano` | contenuto | quattro chiamate `[[!tariffaPeriodo? …]]` (non in cache) dopo la griglia dei servizi, dopo il testo del modulo, prima delle FAQ, prima dei pulsanti dell'apertura (fino al 16/12 dopo la nota); `id="comuni"` sul titolo della copertura |
| risorsa `/assistenza-e-cure-domiciliari-in-regime-privato` | contenuto (17/12) | una chiamata prima del titolo «Anni Azzurri a Casa. …» |

Nei testi nessuna parola «sconto», «promozione», «offerta» (comunicazione sanitaria solo informativa, L. 145/2018 c. 525):
il collaudo lo controlla su entrambe le pagine.

## Installazione e collaudo

    php extra/aa-tariffa-fisioterapia/installa.php /www [--scrivi]                   date vere
    php extra/aa-tariffa-fisioterapia/installa.php /www --dal=2026-11-30 --scrivi    box, FAQ e riga dell'apertura dal 30/11 (riga del modulo dal 1/12)
    php extra/aa-tariffa-fisioterapia/installa.php /www --dal=<oggi> --collaudo --scrivi   collaudo sullo stage, anche la riga del modulo
    php extra/aa-tariffa-fisioterapia/installa.php /www --ripristina <backup>/ripristino.json [--scrivi]
    node extra/aa-tariffa-fisioterapia/collaudo.mjs --base=https://stage.anniazzurri.it --atteso=visibile|nascosto

Ripetibile: una seconda esecuzione aggiorna le date delle chiamate e i chunk. Dopo ogni `--scrivi` si svuota solo la cache
degli elementi e delle due pagine (niente scaldacache). Per togliere tutto: prima il ripristino del 17/12 (toglie la
chiamata dalla pagina pubblica e il chunk `aa-tariffa-fisio-pubblica`), poi quello della prima installazione.

## Da segnalare (non risolto qui)

- Milano città: title e H1 dicono Milano, ma l'elenco dei comuni non nomina il capoluogo. Da chiarire con il cliente prima
  di mostrare il prezzo negli annunci a Milano.
- Google Ads (agenzia): l'asset di prezzo vuole almeno 3 voci e non ha l'unità «a seduta» (si usa «nessuna»); annunci con
  data di fine 31/1/2027.
- «Richiedi un preventivo gratuito»: «gratuito» è riferito al preventivo, non alla tariffa; il cliente ha escluso «gratis».

## Dopo l'11/12 (per il progetto)

Messa in regola della landing: «Ricercabile» e sitemap coerenti (oggi indicizzabile ma non in sitemap), title di 77
caratteri da accorciare, Bootstrap Icons in locale invece di jsdelivr, un `@graph` dalla libreria con il `Service`
`#service` (come gli altri servizi di Anni Azzurri a Casa) ed eventuale `Offer` con `validFrom`/`validThrough`.

## Promemoria

Dal 1/2/2027 box, riga e FAQ spariscono da soli; snippet, chunk e chiamate restano: toglierli a febbraio con il ripristino
della prima installazione.

## Rilasci

| Data | Ambiente | Esito | Ripristino |
|---|---|---|---|
| 30/11 | stage | date di collaudo (dal 30/11): box, riga e FAQ visibili, collaudo 14 OK, 0 KO; controllo a vista computer e telefono ok (Danilo) | `--ripristina /paas/c0025/backup-kos-seo-geo/20261130-113912-aa-tariffa-fisioterapia/ripristino.json` (prima installazione: toglie tutto) |
| 30/11 | produzione | pubblicazione anticipata: box, FAQ e riga dell'apertura dal 30/11, riga del modulo dal 1/12; collaudo 15 OK, 0 KO | `--ripristina /paas/c0072/backup-kos-seo-geo/20261130-115534-aa-tariffa-fisioterapia/ripristino.json` (toglie tutto) |
| 17/12 | stage | prezzo in grande nell'apertura della landing, riquadro sulla pagina pubblica con «Attiva la fisioterapia a domicilio»; controllo da computer e telefono ok | — |
| 17/12 | produzione | come lo stage; cache solo delle due pagine; collaudo 24 OK, 0 KO | `--ripristina /paas/c0072/backup-kos-seo-geo/20261217-102401-aa-tariffa-fisioterapia/ripristino.json` (torna alla riga piccola e toglie il riquadro dalla pagina pubblica) |
