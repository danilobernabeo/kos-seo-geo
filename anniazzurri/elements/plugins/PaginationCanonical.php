<?php
/**
 * PaginationCanonical — anniazzurri.it
 * Eventi: OnLoadWebDocument, OnWebPagePrerender
 *
 * Pagine con elenco paginato (pdoPage, parametro "page"; oggi solo /news/, risorsa 8, lavoro extra
 * aa-news-paginazione del 16/12/2026):
 *
 * OnLoadWebDocument (prima dell'elaborazione, anche con la pagina in cache)
 * - ?page=1 → 301 verso la pagina senza parametri (gli altri parametri, utm…, restano);
 * - ?page non valido (0, negativo, non numerico, zeri davanti, vuoto) o oltre l'ultima pagina → 404, mai 200
 *   (regola del progetto: nessuna risposta 200 a indirizzi inesistenti). L'ultima pagina si calcola con la stessa
 *   selezione dell'elenco: figli di 8 pubblicati, non nascosti, senza le esclusioni di buildWhereExclude, meno la
 *   notizia in testa, 9 per pagina.
 *
 * OnWebPagePrerender
 * - pagina 1: canonical sulla pagina senza parametri;
 * - pagina N > 1: canonical su se stessa con il solo "?page=N" (utm, gclid… mai nel canonical), mai verso la
 *   pagina 1 (le pagine successive restano indicizzabili, pratica raccomandata da Google); og:url uguale al canonical
 *   (stessa regola di kosgroup.com, MultiPaginationCanonical del 24/11);
 * - titolo "News - Pagina N | Anni Azzurri" dalla pagina 2;
 * - dalla pagina 2 la notizia in testa (fra <!-- news-top --> e <!-- /news-top -->) si toglie e il titolo
 *   dell'elenco diventa "Notizie e approfondimenti - pagina N di M" (classe h6).
 *
 * Base canonica dall'impostazione aa.canonical_base (stessa di aaSchema).
 */
$pagine = [
    8 => ['param' => 'page', 'titolo' => 'News - Pagina %d', 'per_pagina' => 9, 'in_testa' => 1],   // News
];

if (!$modx->resource) return;
$id = (int) $modx->resource->get('id');
if (!isset($pagine[$id])) return;
$conf = $pagine[$id];
$p = $conf['param'];

/** numero di pagine dell'elenco: stessa selezione del chunk news-list (pdoPage) */
$numeroPagine = function () use ($modx, $id, $conf): int {
    $where = json_decode((string) $modx->runSnippet('buildWhereExclude'), true) ?: [];
    $figli = $modx->getChildIds($id, 10, ['context' => $modx->resource->get('context_key')]);
    if (!$figli) return 1;
    $c = $modx->newQuery(MODX\Revolution\modResource::class);
    $c->where(['id:IN' => $figli, 'published' => 1, 'deleted' => 0, 'hidemenu' => 0]);
    if ($where) $c->where($where);
    $n = (int) $modx->getCount(MODX\Revolution\modResource::class, $c) - $conf['in_testa'];
    return max(1, (int) ceil($n / $conf['per_pagina']));
};

if ($modx->event->name === 'OnLoadWebDocument') {
    // per pdoPage restano solo il parametro di pagina e quello interno di MODX: altri parametri (fbclid, utm…) non
    // finiscono nei link di paginazione; l'indirizzo visto dal browser (e da Analytics) non cambia
    $alias = $modx->getOption('request_param_alias', null, 'q');
    $v = array_key_exists($p, $_GET) ? (is_string($_GET[$p]) ? $_GET[$p] : '') : null;
    if ($v === '1') {
        // 301 verso la pagina senza ?page, con gli altri parametri (utm…) ma senza quello interno di MODX («q»)
        $q = $_GET; unset($q[$p], $q[$alias]);
        $url = $modx->makeUrl($id, '', $q, 'abs');
        $modx->sendRedirect($url, ['responseCode' => 'HTTP/1.1 301 Moved Permanently']);
        return;
    }
    foreach (array_keys($_GET) as $k) if ($k !== $p && $k !== $alias) unset($_GET[$k], $_REQUEST[$k]);
    unset($_POST[$p]); unset($_REQUEST[$p]);
    if ($v === null) return;
    $_REQUEST[$p] = $_GET[$p];
    if (!preg_match('/^[1-9][0-9]{0,4}$/', $v) || (int) $v > $numeroPagine()) $modx->sendErrorPage();
    return;
}

if ($modx->event->name !== 'OnWebPagePrerender') return;

$n = isset($_GET[$p]) && is_string($_GET[$p]) && preg_match('/^[1-9][0-9]{0,4}$/', $_GET[$p]) ? (int) $_GET[$p] : 1;

$base = rtrim($modx->getOption('aa.canonical_base', null, 'https://anniazzurri.it'), '/');
$url  = $base . '/' . ltrim((string) $modx->resource->get('uri'), '/');
if ($n > 1) $url .= '?' . $p . '=' . $n;
$u = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');

$output = &$modx->resource->_output;

// un solo canonical: toglie quelli presenti e inserisce il nuovo prima di </head>
$output = preg_replace('/<link\b[^>]*\brel=["\']canonical["\'][^>]*>\s*/i', '', $output) ?? $output;
$output = preg_replace('/<\/head>/i', '<link rel="canonical" href="' . $u . '" />' . "\n</head>", $output, 1) ?? $output;
// og:url uguale al canonical
$output = preg_replace('/<meta\s+property=["\']og:url["\'][^>]*>/i', '<meta property="og:url" content="' . $u . '">', $output) ?? $output;

if ($n > 1) {
    $output = preg_replace_callback('/<title>(.*?)<\/title>/is', function ($m) use ($conf, $n) {
        $t = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
        // "Notizie, eventi… | Anni Azzurri" -> "News - Pagina 3 | Anni Azzurri"
        $pos = strrpos($t, ' | ');
        $nuovo = sprintf($conf['titolo'], $n) . ($pos === false ? '' : substr($t, $pos));
        return '<title>' . htmlspecialchars($nuovo, ENT_QUOTES, 'UTF-8') . '</title>';
    }, $output, 1) ?? $output;
    // meta description, og:title e og:description diverse dalla pagina 1
    $output = preg_replace_callback('/(<meta\s+(?:name="description"|property="og:(?:title|description)")\s+content=")([^"]*)(")/i',
        fn($m) => $m[1] . $m[2] . ' - Pagina ' . $n . $m[3], $output) ?? $output;
    $output = preg_replace('/<!-- news-top -->.*?<!-- \/news-top -->/s', '', $output, 1) ?? $output;
    $tot = (int) $modx->getPlaceholder('pageCount');
    // titolo dell'elenco: «Notizie e approfondimenti - pagina N di M», in corpo h6 (Danilo, 16/12)
    $output = preg_replace('/(<h2\b[^>]*class="[^"]*)\bh3\b([^"]*"[^>]*>)\s*<!-- titolo-elenco -->.*?<!-- \/titolo-elenco -->/s',
        '${1}h6${2}Notizie e approfondimenti - pagina ' . $n . ($tot ? ' di ' . $tot : ''), $output, 1) ?? $output;
}
return;
