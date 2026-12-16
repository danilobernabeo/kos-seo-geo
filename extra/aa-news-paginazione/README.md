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
