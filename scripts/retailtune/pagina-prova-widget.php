<?php
/**
 * pagina-prova-widget.php — pagine di prova del widget store locator RetailTune, sugli stage e, con --produzione,
 * in produzione come pagine nascoste per la valutazione interna di KOS (15/12) (linea C).
 *
 * Crea (o aggiorna) due risorse nascoste, fuori dal menu e non ricercabili, figlie della pagina indicata:
 *   - prova-store-locator           mappa generale (nessun filtro, tutto modificabile)
 *   - prova-store-locator-filtri    pagina di tipologia (kosgroup.com: punti prelievo; anniazzurri.it: centri diurni)
 *   - prova-mappa-compatta          (16/12) widget in modalità «compact», pagina intera senza template (template 0, con
 *                                   noindex nel codice): è la mappa che la pagina dei risultati della ricerca mostra in
 *                                   un iframe sotto le schede, filtrata dall'indirizzo (?storeids=…). «Vedi tutte le
 *                                   strutture» porta alla mappa generale; i link verso altre pagine si aprono nella
 *                                   finestra principale. Solo la vista «Mappa» (16/12): elenco, scelta della vista
 *                                   e ricerca del widget nascosti.
 * Il contenuto è il codice del widget scritto a mano (prova provvisoria: l'elemento definitivo, in cache e comune
 * alle pagine, si fa dopo). La chiave del widget (pubblica, legata ai domini) sta nell'impostazione
 * retailtune.widget_apikey e il contenuto la legge con [[++retailtune.widget_apikey]].
 *
 * Uso (dalla cartella dell'archivio, sullo stage):
 *   php scripts/retailtune/pagina-prova-widget.php /www --sito=kosgroup.com --chiave=<chiave> [--scrivi]
 *   php scripts/retailtune/pagina-prova-widget.php /www --sito=kosgroup.com --togli --scrivi      cancella le due pagine
 * Sui cloud di produzione (c0095 kosgroup.com, c0072 anniazzurri.it) si ferma senza --produzione; sugli stage si
 * ferma con --produzione. In produzione le pagine prendono anche noindex (kosgroup.com: TV noindex; anniazzurri.it:
 * casella «Ricercabile» spenta, che dà noindex e uscita dalla sitemap). Cache: solo la pagina e la mappa del contesto.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$opt = []; $pos = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
$web = rtrim((string) ($pos[0] ?? ''), '/');
$sito = (string) ($opt['sito'] ?? '');
$scrivi = isset($opt['scrivi']);
$CONF = [
    'kosgroup.com' => ['padre' => ['it/strutture', 'it/strutture/', 'it/centri', 'it/centri/'],
        'filtri' => 'filters: { types: ["Ambulatori_e_medicina_specialistica"], attributes: { "2": ["3"] } }',
        'titolo_filtri' => 'Prova store locator: punti prelievo'],
    'anniazzurri.it' => ['padre' => ['residenze', 'residenze/'],
        'filtri' => 'filters: { attributes: { "9": ["74"] } }',
        'titolo_filtri' => 'Prova store locator: centri diurni',
        // template senza immagine di testata (solo menu e briciole), come le pagine di kosgroup.com (9/12)
        'template' => 'contatti'],
];
if ($web === '' || !is_file("$web/config.core.php") || !isset($CONF[$sito])) {
    fwrite(STDERR, "Uso: php pagina-prova-widget.php /www --sito=kosgroup.com|anniazzurri.it --chiave=<chiave> [--scrivi] | --togli --scrivi\n");
    exit(1);
}
require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modDocument, modSystemSetting, modTemplate};
use xPDO\xPDO;
$modx = modX::getInstance();
$modx->initialize('mgr');
$tvCollegata = static function (\MODX\Revolution\modX $modx, int $template): bool {
    $tv = $modx->getObject(\MODX\Revolution\modTemplateVar::class, ['name' => 'noindex']);
    return $tv && (bool) $modx->getObject(\MODX\Revolution\modTemplateVarTemplate::class, ['tmplvarid' => $tv->get('id'), 'templateid' => $template]);
};
// da riga di comando site_url è vuoto: lo stage si riconosce dall'utente del cloud (produzione c0095 e c0072)
$casa = (string) (getenv('HOME') ?: '');
if ($casa === '') { fwrite(STDERR, "FERMO: HOME vuota, non so se è uno stage.\n"); exit(1); }
$prod = (bool) preg_match('#/(c0095|c0072)(/|$)#', $casa);
if ($prod !== isset($opt['produzione'])) {
    fwrite(STDERR, $prod ? "FERMO: cloud di produzione ({$casa}): serve --produzione.\n" : "FERMO: --produzione su uno stage ({$casa}).\n"); exit(1);
}
$siteUrl = $prod ? "https://$sito/" : "https://stage.$sito/";
echo ($scrivi ? '== SCRITTURA' : '== PROVA (aggiungere --scrivi)') . " — $sito, $siteUrl\n";

$padre = null;
foreach ($CONF[$sito]['padre'] as $u) if ($padre = $modx->getObject(modResource::class, ['uri' => $u, 'deleted' => 0])) break;
if (!$padre) { fwrite(STDERR, "FERMO: pagina padre non trovata (" . implode(', ', $CONF[$sito]['padre']) . ")\n"); exit(1); }
echo "  padre: {$padre->get('id')} /{$padre->get('uri')} (template {$padre->get('template')}, contesto {$padre->get('context_key')})\n";
$tpl = (int) $padre->get('template');
if (!empty($CONF[$sito]['template'])) {
    $t = $modx->getObject(modTemplate::class, ['templatename' => $CONF[$sito]['template']]);
    if (!$t) { fwrite(STDERR, "FERMO: template «{$CONF[$sito]['template']}» non trovato\n"); exit(1); }
    $tpl = (int) $t->get('id');
    echo "  template delle pagine: $tpl {$CONF[$sito]['template']}\n";
}

// Altezza (9/12): il widget prende l'altezza intera della finestra e la testata fissa del sito ne copre la parte alta.
// La mappa occupa la finestra meno la testata, misurata dalla pagina (elementi fixed/sticky in alto, larghi almeno
// metà finestra) e messa nella variabile --altezza-testata. Finché il widget non rispetta l'altezza del contenitore
// (chiesto a RetailTune il 9/12) la regola punta alla classe interna .rt-map-list-container. Solo da 960 px in su,
// il punto in cui il widget affianca elenco e mappa: sotto, con le viste Elenco/Mappa separate, l'elenco deve
// scorrere con la pagina (con l'altezza fissa usciva dal contenitore e copriva il piè di pagina).
// Sotto i 960 px i dettagli sono un pannello fisso a tutto schermo (.rt-sidebar, z-index 1000) e la testata del sito
// (z-index 1020) copriva la barra «← Elenco»: il pannello va sopra la testata (9/12).
$altezza = "<style>\n"
    . "#rt-store-locator{min-height:520px}\n"
    . "@media (max-width:959.98px){#rt-store-locator .rt-sidebar{z-index:1100}}\n"
    . "@media (min-width:960px){#rt-store-locator .rt-map-list-container{height:calc(100svh - var(--altezza-testata, 140px));min-height:520px;max-height:860px}}\n"
    . "</style>\n"
    . "<script>\n(function () {\n"
    . " var cand = null, ora = -1;\n"
    . " function trova() { cand = [].filter.call(document.querySelectorAll('body *'), function (e) {\n"
    . "   var p = getComputedStyle(e).position; return (p === 'fixed' || p === 'sticky') && !e.closest('#rt-store-locator'); }); }\n"
    . " function misura() {\n"
    . "  if (!cand) trova();\n"
    . "  var h = 0;\n"
    . "  cand.forEach(function (e) {\n"
    . "   var cs = getComputedStyle(e), r = e.getBoundingClientRect();\n"
    . "   if (cs.display === 'none' || cs.visibility === 'hidden' || r.height === 0 || r.width < innerWidth / 2 || r.height > innerHeight * 0.4) return;\n"
    . "   if (cs.position === 'sticky' && cs.top === 'auto') return;\n"
    . "   var cima = cs.position === 'sticky' ? (parseFloat(cs.top) || 0) : r.top;\n"
    . "   if (cima < 0 || cima > 5 && cs.position === 'fixed') return;\n"
    . "   h = Math.max(h, cima + r.height);\n"
    . "  });\n"
    . "  h = Math.round(h);\n"
    . "  if (h !== ora) { ora = h; document.documentElement.style.setProperty('--altezza-testata', h + 'px'); }\n"
    . " }\n"
    . " var att = false;\n"
    . " function presto() { if (att) return; att = true; requestAnimationFrame(function () { att = false; misura(); }); }\n"
    . " addEventListener('resize', function () { cand = null; presto(); });\n"
    . " addEventListener('scroll', presto, { passive: true });\n"
    . " if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', misura); else misura();\n"
    . " addEventListener('load', function () { cand = null; misura(); });\n"
    . "})();\n</script>\n";

$codice = function (string $config) use ($sito, $altezza): string {
    return "<p>Pagina di prova del widget store locator RetailTune (pagina nascosta).</p>\n"
        . $altezza
        . "<div id=\"rt-store-locator\"></div>\n"
        . "<script>\n const retailtune = {\n  apiKey: \"[[++retailtune.widget_apikey]]\", lang: \"it\", anchorId: \"rt-store-locator\",\n"
        . "  assetHostname: \"https://mappe.$sito\"" . ($config ? ",\n  $config" : '') . "\n };\n</script>\n"
        . "<script src=\"https://mappe.$sito/dist/storelocator.bundle.js\" defer></script>\n";
};
// Cache (regola del 14/12): solo il file della pagina e, se cambiano gli indirizzi, la mappa del contesto.
$svuota = function (modResource $r, bool $indirizzi) use ($modx): void {
    $modx->cacheManager->delete($r->getCacheKey((string) $r->get('context_key')), [
        xPDO::OPT_CACHE_KEY => $modx->getOption('cache_resource_key', null, 'resource'),
        xPDO::OPT_CACHE_HANDLER => $modx->getOption('cache_resource_handler', null, $modx->getOption(xPDO::OPT_CACHE_HANDLER)),
        xPDO::OPT_CACHE_FORMAT => (int) $modx->getOption('cache_resource_format', null, $modx->getOption(xPDO::OPT_CACHE_FORMAT, null, 0)),
    ]);
    if ($indirizzi) $modx->cacheManager->refresh(['context_settings' => ['contexts' => [$r->get('context_key')]]]);
};
// indirizzo della mappa generale come lo calcola MODX (su anniazzurri.it le pagine non hanno il percorso del padre)
$gen = $modx->getObject(modResource::class, ['parent' => $padre->get('id'), 'alias' => 'prova-store-locator']);
if (!$gen) { $gen = $modx->newObject(modDocument::class); $gen->fromArray(['parent' => $padre->get('id'), 'context_key' => $padre->get('context_key')]); }
$generale = '/' . ($gen->get('uri') ?: $gen->getAliasPath('prova-store-locator'));
$compatta = "<!DOCTYPE html>\n<html lang=\"it\">\n<head>\n<meta charset=\"utf-8\">\n"
    . "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n"
    . "<meta name=\"robots\" content=\"noindex, nofollow\">\n<title>Mappa delle strutture</title>\n"
    // solo la mappa (Danilo, 16/12): le schede sono già nel riquadro dei risultati. Si sceglie la vista «Mappa» del
    // widget e si nascondono scelta della vista, elenco e ricerca; restano il numero di strutture e «Vedi tutte».
    . "<style>html,body{margin:0;font-family:system-ui,sans-serif}\n"
    . "#rt-store-locator .rt-view-switch,#rt-store-locator .rt-list-container,#rt-store-locator .rt-controls{display:none!important}</style>\n"
    . "</head>\n<body>\n"
    . "<div id=\"rt-store-locator\"></div>\n"
    // revisione Fable del 16/12: niente <base target=_top> (porterebbe fuori anche i link interni del widget); i soli
    // link verso un'altra pagina si aprono nella finestra principale. Il consenso è quello della pagina che contiene la
    // mappa: la pagina dei risultati mostra l'iframe solo con il consenso marketing di Cookiebot.
    . "<script>\n try { if (parent !== window && parent.Cookiebot) window.Cookiebot = parent.Cookiebot; } catch (e) {}\n"
    . " document.addEventListener('click', function (e) {\n"
    . "  var a = e.target.closest && e.target.closest('a[href]'); if (!a || a.target) return;\n"
    . "  if (!/^https?:$/.test(a.protocol) || (a.origin === location.origin && a.pathname === location.pathname)) return;\n"
    . "  a.target = '_top';\n }, true);\n"
    . " new MutationObserver(function (m, o) {\n"
    . "  var r = document.querySelector('#rt-store-locator .rt-view-switch__radio[value=\"map\"]');\n"
    . "  if (r) { o.disconnect(); if (!r.checked) r.click(); }\n"
    . " }).observe(document.documentElement, { childList: true, subtree: true });\n</script>\n"
    . "<script>\n const retailtune = {\n  apiKey: \"[[++retailtune.widget_apikey]]\", lang: \"it\", anchorId: \"rt-store-locator\",\n"
    . "  assetHostname: \"https://mappe.$sito\",\n  mode: \"compact\",\n  allStoresUrl: \"$generale\"\n };\n</script>\n"
    . "<script src=\"https://mappe.$sito/dist/storelocator.bundle.js\" defer></script>\n</body>\n</html>\n";
// [titolo, contenuto, template] (null = template delle altre pagine)
$pagine = [
    'prova-store-locator' => ['Prova store locator: mappa generale', $codice(''), null],
    'prova-store-locator-filtri' => [$CONF[$sito]['titolo_filtri'], $codice($CONF[$sito]['filtri']), null],
    'prova-mappa-compatta' => ['Prova store locator: mappa compatta', $compatta, 0],
];

if (isset($opt['togli'])) {
    foreach ($pagine as $alias => $_) {
        $r = $modx->getObject(modResource::class, ['parent' => $padre->get('id'), 'alias' => $alias]);
        echo $r ? "  - {$r->get('id')} /{$r->get('uri')}\n" : "  = $alias non c'è\n";
        if ($r && $scrivi) { $svuota($r, true); $r->remove(); }
    }
    exit(0);
}

$chiave = (string) ($opt['chiave'] ?? '');
$s = $modx->getObject(modSystemSetting::class, 'retailtune.widget_apikey');
$chiaveCambiata = false;
if ($chiave !== '' && (!$s || $s->get('value') !== $chiave)) {
    echo '  ' . ($s ? '~' : '+') . ' retailtune.widget_apikey = ' . substr($chiave, 0, 8) . "…\n";
    if ($scrivi) {
        if (!$s) {
            $s = $modx->newObject(modSystemSetting::class);
            $s->set('key', 'retailtune.widget_apikey'); $s->set('namespace', 'core'); $s->set('area', 'retailtune'); $s->set('xtype', 'textfield');
        }
        $s->set('value', $chiave);
        $s->save();
        $chiaveCambiata = true;
        // la mappa del contesto si rigenera dalla configurazione caricata all'avvio: va aggiornata anche lì
        $modx->setOption('retailtune.widget_apikey', $chiave);
    }
} elseif (!$s && $chiave === '') { fwrite(STDERR, "FERMO: manca --chiave=<chiave del widget>\n"); exit(1); }

foreach ($pagine as $alias => [$titolo, $contenuto, $tplPagina]) {
    $tplR = $tplPagina ?? $tpl;
    $r = $modx->getObject(modResource::class, ['parent' => $padre->get('id'), 'alias' => $alias]);
    // la pagina senza template ha il noindex nel codice: la TV non serve
    $noindexOk = !$prod || $sito !== 'kosgroup.com' || $tplR === 0 || ($r && (string) $r->getTVValue('noindex') === '1');
    if ($r && $noindexOk && $r->get('content') === $contenuto && $r->get('pagetitle') === $titolo && (int) $r->get('template') === $tplR) { echo "  = /{$r->get('uri')} già aggiornata\n"; continue; }
    echo '  ' . ($r ? '~' : '+') . " $alias ($titolo)\n";
    if (!$scrivi) continue;
    if (!$r) {
        $r = $modx->newObject(modDocument::class);
        $r->fromArray(['parent' => $padre->get('id'), 'alias' => $alias, 'context_key' => $padre->get('context_key'),
            'published' => 1, 'hidemenu' => 1, 'searchable' => 0,
            'richtext' => 0, 'cacheable' => 1, 'class_key' => modDocument::class]);
    }
    $r->set('template', $tplR);
    $r->set('pagetitle', $titolo);
    $r->set('content', $contenuto);
    $nuova = $r->isNew();
    $r->set('uri', $r->getAliasPath($alias));
    $r->save();
    if ($prod && $sito === 'kosgroup.com' && $tplR !== 0) {
        echo '    noindex: ' . ($tvCollegata($modx, (int) $r->get('template')) && $r->setTVValue('noindex', 1) ? 'sì' : 'TV «noindex» non collegata al template, FERMARSI e verificare') . "\n";
    }
    $svuota($r, $nuova);
    echo "    → {$r->get('id')} {$siteUrl}{$r->get('uri')}\n";
}
// Nuova chiave (15/12, prima installazione in produzione): senza svuotare le impostazioni di sistema le pagine
// uscivano con apiKey vuota. Si svuotano le impostazioni, la mappa del contesto e le due pagine.
if ($scrivi && $chiaveCambiata) {
    $modx->cacheManager->refresh(['system_settings' => [], 'context_settings' => ['contexts' => [$padre->get('context_key')]]]);
    foreach ($pagine as $alias => $_) {
        if ($r = $modx->getObject(modResource::class, ['parent' => $padre->get('id'), 'alias' => $alias])) $svuota($r, false);
    }
    echo "  cache: impostazioni di sistema, contesto e pagine della mappa svuotate\n";
}
