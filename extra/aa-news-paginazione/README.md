# Extra aa-news-paginazione — paginazione della pagina News di anniazzurri.it

**Scopo.** `/news/` (risorsa 8) elencava tutte le notizie in una sola pagina (282 card, 524 KB di HTML, 16/12/2026) e
`?page=2` dava la stessa pagina con 200. Decisione di Danilo (16/12, motivazione SEO/GEO): paginazione con indirizzi
veri, perché Google non clicca i bottoni e i crawler AI non eseguono JavaScript. Proposta fuori piano: non va nella
documentazione condivisa con KOS o con l'agenzia.

## Come funziona

- **Notizia in testa:** come prima (template `news`, `getResources` `&limit=1`), fra `<!-- news-top -->` e
  `<!-- /news-top -->`; dalla pagina 2 il plugin la toglie.
- **Elenco:** chunk `news-list` con `[[!pdoPage]]` (`pdoResources`, 12 per pagina, `&offset=1` per non ripetere né
  saltare la notizia in testa, stesse esclusioni `buildWhereExclude`, ordine `publishedon` più `id` decrescenti anche
  nella notizia in testa, così due notizie con la stessa data non si scambiano), `&cache=1` (cache di pdoTools per
  pagina), `&strictMode=0` (redirect ed errori li gestisce il plugin), card nel chunk nuovo `news-list-item-pagina`
  (copia di `news-list-item` con la prima riga senza `loading="lazy"`; `news-list-item` resta invariato perché lo usano
  anche i template `rsa` e `interna-articolo`).
- **Link di paginazione:** HTML servito, `<nav aria-label="Paginazione">`, numeri (5 attorno alla corrente, «…» oltre),
  «« precedente» e «successiva »», pagina corrente con `aria-current="page"`, link assoluti `/news/?page=N`
  (`&scheme=abs`), pagina 1 senza parametro.
- **Plugin `PaginationCanonical`** (attivato; eventi `OnLoadWebDocument` e `OnWebPagePrerender`):
  - `?page=1` → 301 verso `/news/` (su kosgroup.com oggi 302, segnato da correggere);
  - `?page` non valido (0, `abc`, vuoto, zeri davanti) od oltre l'ultima pagina → 404 (pagina d'errore del sito);
  - canonical: pagina 1 sulla pagina senza parametri, pagina N su se stessa con il solo `?page=N`; `og:url` uguale al
    canonical (regola di kosgroup.com, `MultiPaginationCanonical`, 12/11 e 24/11);
  - titolo «News - Pagina N | Anni Azzurri» e titolo dell'elenco «Notizie - pagina N di M» dalla pagina 2.
- **Cache e TTFB:** la pagina resta in cache; l'unica chiamata non in cache è `pdoPage` nel corpo (non negli head né
  nei menu), con la cache di pdoTools per pagina: la pagina 2 non può servire la pagina 1 perché la cache di pdoTools
  dipende dall'offset. Stessa scelta degli elenchi di kosgroup.com (`[[!pdoPage]]`).
- **Dato strutturato:** invariato (un solo `@graph` da `aaSchema`); niente di aggiunto per le pagine 2+.
- **Sitemap:** invariata, le pagine `?page=N` non ci entrano (pdoSitemap elenca risorse).

## Elementi

| Elemento | Tipo | Proprietà |
|---|---|---|
| `news` | template | del progetto, temporaneamente di questo lavoro (`docs/elementi-sotto-progetto.md`) |
| `news-list` | chunk | come sopra |
| `news-list-item-pagina` | chunk nuovo | di questo lavoro, poi del progetto |
| `PaginationCanonical` | plugin | come sopra |

Controllato il 16/12: `aa-news-aggiornamenti` e `aa-news-muba` non toccano questi elementi. I file sono quelli di
`anniazzurri/elements/` (una sola versione, restituita al progetto a fine lavoro).

## Installazione

`scripts/deploy/installa-elementi.php` con `extra/aa-news-paginazione/manifest.json` (prova, `--scrivi`, backup e
ripristino dello script); cache svuotata solo per la risorsa 8 (regola del 14/12). Collaudo:
`python3 extra/aa-news-paginazione/collaudo.py https://anniazzurri.it` (sola lettura; sullo stage lo stesso controllo dal
browser, per la Basic Auth).

## Rilasci

| Data | Ambiente | Cosa | Ripristino |
|---|---|---|---|
| 16/12/2026 08:41 | stage (c0025) | template `news`, chunk `news-list`, chunk nuovo `news-list-item-pagina`, plugin `PaginationCanonical` attivo con `OnLoadWebDocument` | `php scripts/deploy/installa-elementi.php /www /paas/c0025/backup-kos-seo-geo/20261216-084107/ripristino.json --scrivi` (rimette template, chunk e plugin disattivato; il chunk nuovo e l'evento restano, inerti) |

**Collaudo sullo stage (16/12, dal browser):** pagina 1: 1 in testa + 12 card, canonical e `og:url`
`https://anniazzurri.it/news/`, nav con 1-5 e «successiva»; pagine 2-23: 12 card (l'ultima 4), nessuna in testa,
canonical e `og:url` con il solo `?page=N`, titolo «News - Pagina N | Anni Azzurri», titolo dell'elenco «Notizie -
pagina N di 23»; 269 notizie in 23 pagine, **0 doppioni**; `?page=24` → 404; `?page=0`, `abc`, `02`, vuoto, `999` → 404;
`?page=1` (anche con `utm_source`) → redirect; un solo JSON-LD; sitemap senza `?page=`. Confronto con l'elenco di
produzione (283 notizie con la vecchia pagina): differenze solo per notizie che lo stage non ha ancora (14) o che in
produzione sono nascoste (1, fuori anche dalla sitemap di produzione): esclusioni invariate. Peso HTML pagina 1:
**524 KB → 68 KB** (pagine successive 64-66 KB). Tempo alla prima risposta sullo stage: pagina 1 150-190 ms, pagina 2
e 15 160-220 ms (prima richiesta 216 ms, poi dalla cache di pdoTools). Corretto dopo il collaudo: la prima riga senza
`loading="lazy"` era sbagliata (`idx` di pdoTools conta anche l'offset: 2..13 in pagina 1, 14..25 in pagina 2):
ora `(idx-2) mod 12 < 3`.
Corretto dopo il controllo con curl (16/12): il 301 di `?page=1` portava anche il parametro interno di MODX (`Location: /news/?q=news%2F&utm_source=x`); ora si toglie `request_param_alias`.

**Revisione indipendente (16/12, Fable) e correzioni:** `&showHidden=0` e `&showUnpublished=0` espliciti (elenco e
conteggio del plugin con la stessa selezione); `&cache=0` (la cache di pdoTools non si svuota alla pubblicazione di una
notizia e non dava vantaggio misurabile); per la risorsa 8 il plugin lascia a pdoPage solo `page` e il parametro interno
di MODX (altri parametri, fbclid o utm, non entrano nei link di paginazione; un `page` in POST si ignora); sostituzioni
con ripiego se una regex fallisce; dalle pagine 2 meta description, `og:title` e `og:description` con « - Pagina N»;
`aria-label` sui link. Annotato: il JSON-LD (`CollectionPage` di aaSchema) resta con `url` `/news/` anche sulle pagine
2+, senza `ItemList`; la notizia in testa si toglie dalla pagina 2 cercando i commenti `<!-- news-top -->` (un
minificatore che togliesse i commenti la farebbe ricomparire: `collaudo.py` lo controlla).

**Grafica (Danilo, 16/12):** come la paginazione di kosgroup.com (quadrati 48×48 senza bordo, frecce a chevron, freccia
disattivata grigia sulla prima e sull'ultima pagina), colori Anni Azzurri (`--bs-primary` #003b77 per testo, pagina
corrente e passaggio del mouse). Stile nel chunk `news-list` (blocco `<style>` con selettori sotto `.news-page
[stripe-news] .aa-paginazione`), per non toccare `custom.css` e `kos-seo-geo.css` del progetto.

**Collaudo sullo stage dopo le correzioni (16/12, 09:01, dal browser):** pagina 1 con 1 in testa + 12 (prima riga senza
`lazy`), pagine 2-23 senza testa, ultima con 3 card, `?page=24` → 404, **267 notizie, 0 doppioni** (2 in meno di
prima: le notizie nascoste, ora escluse anche dall'elenco come dalla notizia in testa e dal conteggio); description e
`og:title` « - Pagina N» dalla 2; con `?page=2&fbclid=ZZ` il parametro non entra nei link; `?page=1&utm_source=x` →
301 `Location: /news/?utm_source=x` (curl di Danilo). Tempo alla prima risposta senza la cache di pdoTools: 200-270 ms
contro 165-200 ms di una pagina interamente in cache (home, una news): circa +50 ms. Ripristino dello stage:
`php scripts/deploy/installa-elementi.php /www /paas/c0025/backup-kos-seo-geo/20261216-090118/ripristino.json --scrivi`.

**Modifiche di Danilo prima della produzione (16/12, 11:12):** 9 notizie per pagina (multiplo di 3; anche nel conteggio del
plugin e nella regola della prima riga senza `lazy`: `(idx-2) mod 9 < 3`); dalla pagina 2 il titolo dell'elenco è
«Notizie e approfondimenti - pagina N di M» con la classe `h6` al posto di `h3`; pagina corrente e passaggio del mouse
con lo sfondo del footer, `#003b77`. Il resto del README (12 per pagina, «Notizie - pagina N di M») descrive la versione
collaudata prima di queste modifiche.

**Collaudo dopo le modifiche (16/12, 11:15):** pagina 1 con 1 in testa + 9 (prima riga senza `lazy`, titolo «Altre notizie» h3); pagine 2-30 con 9 card (l'ultima 6), titolo «Notizie e approfondimenti - pagina N di 30» in `h6`, canonical `?page=N`, titolo «News - Pagina N | Anni Azzurri»; `?page=31` → 404; 267 notizie, 0 doppioni; `?page=0`, `abc`, `999` → 404. Ripristino dello stage: `php scripts/deploy/installa-elementi.php /www /paas/c0025/backup-kos-seo-geo/20261216-111426/ripristino.json --scrivi`.

**Controllo indipendente sullo stage prima della produzione (16/12, 11:20, dal browser di Danilo):** 30 pagine, **268 notizie** (1 in testa + 9 + 28×9 + 6: il «267» del collaudo delle 11:15 era un errore di conteggio, l'ultima pagina ha davvero 6 card), 0 doppioni, nessuna notizia in testa dalla pagina 2, un solo canonical e `og:url` corretti su ogni pagina, titolo, description e titolo dell'elenco `h6` «pagina N di 30» corretti, un solo JSON-LD, prime 3 immagini senza `lazy` su ogni pagina; `?page=1` (anche con `utm_source`) redirect; `?page=0`, `abc`, `31`, `999`, `02`, vuoto → 404; `fbclid` non entra nei link; sitemap senza `?page=`; grafica della paginazione corretta. Pronto per la produzione.

| 16/12/2026 11:22 | **produzione** (c0072) | come lo stage dopo le modifiche delle 11:12 (9 per pagina) | `php scripts/deploy/installa-elementi.php /www /paas/c0072/backup-kos-seo-geo/20261216-042214/ripristino.json --scrivi` (rimette template, chunk e plugin disattivato) |

**Collaudo in produzione (16/12, `collaudo.py https://anniazzurri.it`): TUTTO OK.** Pagina 1: 1 in testa + 9, 69 KB
(prima 524 KB); 32 pagine, l'ultima servita è la 32 e `?page=33` dà 404; **283 notizie, 0 doppioni, insieme identico
all'elenco della vecchia pagina** (nessuna notizia persa né aggiunta); canonical e `og:url` corretti su pagina 1, 2-30;
titolo «News - Pagina N | Anni Azzurri»; description « - Pagina N»; titolo dell'elenco `h6` «Notizie e
approfondimenti - pagina 2 di 32»; `?page=1` → 301 `/news/`; `?page=0`, `abc`, `02`, vuoto, `999` → 404; sitemap senza
`?page=`. Tempi misurati dal container: `/news/` e `?page=2` come la home (stessa rete, 530-710 ms).

**Chiusura (16/12):** template `news`, chunk `news-list`, `news-list-item-pagina` e plugin `PaginationCanonical`
restituiti al progetto (`docs/elementi-sotto-progetto.md`). Facoltativo non fatto: il bottone «Carica altre notizie»
progressivo sopra i link.
