<?php
/**
 * pagina-prova-ricerca.php — pagina dei risultati di prova della nuova ricerca interna, sugli stage e, con --produzione,
 * in produzione come pagina nascosta per la valutazione interna di KOS (15/12) (linea C).
 *
 * Crea (o aggiorna) la risorsa nascosta «prova-ricerca» (fuori dal menu, non ricercabile) che interroga il servizio
 * intermedio su Cloud Run (servizi/ricerca). La ricerca sta nel frammento dell'indirizzo (#q=…): il frammento non
 * arriva al server del sito né a Google Analytics, quindi il testo non finisce in nessun registro del sito.
 *
 *   php scripts/ricerca/pagina-prova-ricerca.php /www --sito=kosgroup.com --servizio=https://ricerca-….run.app [--scrivi]
 *   php scripts/ricerca/pagina-prova-ricerca.php /www --sito=kosgroup.com --togli --scrivi
 * Con --variante=schede crea la pagina separata «prova-ricerca-schede» (14/12): nel riquadro dei luoghi le schede con
 * indirizzo, telefono, orari di oggi e indicazioni, da confrontare con «prova-ricerca».
 * Sui cloud di produzione (c0095 kosgroup.com, c0072 anniazzurri.it) si ferma senza --produzione; sugli stage si
 * ferma con --produzione. In produzione la pagina prende anche noindex (kosgroup.com: TV noindex; anniazzurri.it:
 * casella «Ricercabile» spenta). Cache: solo la pagina e la mappa del contesto.
 * --compatta=/percorso (17/12): pagina con la mappa compatta RetailTune nei risultati, solo sugli stage; senza, niente mappa
 * compatta (schede e link alla mappa restano). In produzione dal 17/12, solo sulla pagina di prova nascosta.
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
$variante = (string) ($opt['variante'] ?? '');
if (!in_array($variante, ['', 'schede'], true)) { fwrite(STDERR, "FERMO: --variante=schede oppure niente\n"); exit(1); }
$CONF = [
    // padre /it (template 6 della home): il template si prende da /it/strutture, pagina interna con testata semplice
    'kosgroup.com' => ['padre' => ['it', 'it/'], 'codice' => 'kosgroup', 'template' => null,
        'template_da' => ['it/strutture', 'it/strutture/'],
        // la home (risorsa 1) ha indirizzo «it» ma alias lungo: senza indirizzo fisso MODX costruirebbe
        // «it/per-la-cura-della-persona-…/prova-ricerca» (verificato sullo stage il 10/12)
        'uri' => 'it/prova-ricerca',
        'colore' => '#115974'],
    'anniazzurri.it' => ['padre' => ['residenze', 'residenze/'], 'codice' => 'anniazzurri', 'template' => 'contatti',
        'colore' => '#115974'],
];
if ($web === '' || !is_file("$web/config.core.php") || !isset($CONF[$sito])) {
    fwrite(STDERR, "Uso: php pagina-prova-ricerca.php /www --sito=kosgroup.com|anniazzurri.it --servizio=<url> [--variante=schede] [--compatta=/percorso] [--produzione] [--scrivi] | --togli --scrivi\n");
    exit(1);
}
require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modDocument, modTemplate};
use xPDO\xPDO;
$modx = modX::getInstance();
$modx->initialize('mgr');
$tvCollegata = static function (\MODX\Revolution\modX $modx, int $template): bool {
    $tv = $modx->getObject(\MODX\Revolution\modTemplateVar::class, ['name' => 'noindex']);
    return $tv && (bool) $modx->getObject(\MODX\Revolution\modTemplateVarTemplate::class, ['tmplvarid' => $tv->get('id'), 'templateid' => $template]);
};
$casa = (string) (getenv('HOME') ?: '');
if ($casa === '') { fwrite(STDERR, "FERMO: HOME vuota, non so se è uno stage.\n"); exit(1); }
$prod = (bool) preg_match('#/(c0095|c0072)(/|$)#', $casa);
if ($prod !== isset($opt['produzione'])) {
    fwrite(STDERR, $prod ? "FERMO: cloud di produzione ({$casa}): serve --produzione.\n" : "FERMO: --produzione su uno stage ({$casa}).\n"); exit(1);
}
$base = $prod ? "https://$sito/" : "https://stage.$sito/";
echo ($scrivi ? '== SCRITTURA' : '== PROVA (aggiungere --scrivi)') . " — $sito, $base\n";
// Cache (regola del 14/12): solo il file della pagina e, se cambiano gli indirizzi, la mappa del contesto.
$svuota = function (modResource $r, bool $indirizzi) use ($modx): void {
    $modx->cacheManager->delete($r->getCacheKey((string) $r->get('context_key')), [
        xPDO::OPT_CACHE_KEY => $modx->getOption('cache_resource_key', null, 'resource'),
        xPDO::OPT_CACHE_HANDLER => $modx->getOption('cache_resource_handler', null, $modx->getOption(xPDO::OPT_CACHE_HANDLER)),
        xPDO::OPT_CACHE_FORMAT => (int) $modx->getOption('cache_resource_format', null, $modx->getOption(xPDO::OPT_CACHE_FORMAT, null, 0)),
    ]);
    if ($indirizzi) $modx->cacheManager->refresh(['context_settings' => ['contexts' => [$r->get('context_key')]]]);
};

$padre = null;
foreach ($CONF[$sito]['padre'] as $u) if ($padre = $modx->getObject(modResource::class, ['uri' => $u, 'deleted' => 0])) break;
if (!$padre) { fwrite(STDERR, "FERMO: pagina padre non trovata (" . implode(', ', $CONF[$sito]['padre']) . ")\n"); exit(1); }
echo "  padre: {$padre->get('id')} /{$padre->get('uri')} (template {$padre->get('template')})\n";
$tpl = (int) $padre->get('template');
foreach ($CONF[$sito]['template_da'] ?? [] as $u) {
    if ($m = $modx->getObject(modResource::class, ['uri' => $u, 'deleted' => 0])) { $tpl = (int) $m->get('template'); break; }
}
if ($CONF[$sito]['template']) {
    $t = $modx->getObject(modTemplate::class, ['templatename' => $CONF[$sito]['template']]);
    if (!$t) { fwrite(STDERR, "FERMO: template «{$CONF[$sito]['template']}» non trovato\n"); exit(1); }
    $tpl = (int) $t->get('id');
}
echo "  template: $tpl\n";
$alias = $variante === 'schede' ? 'prova-ricerca-schede' : 'prova-ricerca';
$r = $modx->getObject(modResource::class, ['parent' => $padre->get('id'), 'alias' => $alias]);

if (isset($opt['togli'])) {
    echo $r ? "  - {$r->get('id')} /{$r->get('uri')}\n" : "  = $alias non c'è\n";
    if ($r && $scrivi) { $svuota($r, true); $r->remove(); }
    exit(0);
}
$servizio = rtrim((string) ($opt['servizio'] ?? ''), '/');
// anche l'indirizzo della revisione con tag di Cloud Run (prova---ricerca-….a.run.app), per collaudare sullo stage (23/12)
if (!preg_match('#^https://(?:[a-z0-9-]+\.europe-west8\.run\.app|prova---ricerca-[a-z0-9]+-oc\.a\.run\.app)$#', $servizio)) { fwrite(STDERR, "FERMO: --servizio=https://….europe-west8.run.app o https://prova---ricerca-….a.run.app\n"); exit(1); }

// stesso codice della pagina dei risultati definitiva (chunk shared/chunks/ricerca-risultati.html), con i valori scritti
// al posto dei segnaposto MODX: la pagina di prova non dipende dall'impostazione ricerca.servizio
$chunk = (string) file_get_contents(dirname(__DIR__, 2) . '/shared/chunks/ricerca-risultati.html');
$chunk = preg_replace('/\[\[-.*?\]\]\s*/s', '', $chunk);
$mappa = $sito === 'kosgroup.com' ? '/it/strutture/prova-store-locator' : '/prova-store-locator';
// mappa compatta nei risultati (16/12): solo con --compatta=<indirizzo della pagina prova-mappa-compatta>; in produzione
// ammessa dal 17/12 sulla pagina di prova nascosta (ok informale del DPO, RetailTune responsabile del trattamento)
$compatta = (string) ($opt['compatta'] ?? '');
if ($compatta !== '' && !preg_match('#^/[a-z0-9/-]+$#', $compatta)) { fwrite(STDERR, "FERMO: --compatta=/percorso/della/pagina\n"); exit(1); }
$contenuto = str_replace(['[[++ricerca.servizio]]', '[[+sito]]', '[[+colore]]', '[[+schede]]', '[[+mappa]]', '[[+compatta]]', '[[+avviso]]'],
    [$servizio, $CONF[$sito]['codice'], $CONF[$sito]['colore'], $variante === 'schede' ? '1' : '0', $mappa, $compatta,
     '<p class="kr__avviso">Pagina di prova della nuova ricerca nel sito.</p>'], $chunk);
if (strpos($contenuto, '[[') !== false) { fwrite(STDERR, "FERMO: il contenuto contiene [[ (MODX lo eseguirebbe)\n"); exit(1); }
$titolo = $variante === 'schede' ? 'Prova ricerca nel sito (schede)' : 'Prova ricerca nel sito';
$uriAtteso = isset($CONF[$sito]['uri']) ? $CONF[$sito]['uri'] . ($variante === 'schede' ? '-schede' : '') : null;
$noindexOk = !$prod || $sito !== 'kosgroup.com' || ($r && (string) $r->getTVValue('noindex') === '1');
if ($r && $noindexOk && $r->get('content') === $contenuto && (int) $r->get('template') === $tpl && ($uriAtteso === null || $r->get('uri') === $uriAtteso)) { echo "  = /{$r->get('uri')} già aggiornata\n"; exit(0); }
echo '  ' . ($r ? '~' : '+') . " $alias\n";
if (!$scrivi) exit(0);
if (!$r) {
    $r = $modx->newObject(modDocument::class);
    $r->fromArray(['parent' => $padre->get('id'), 'alias' => $alias, 'context_key' => $padre->get('context_key'),
        'published' => 1, 'hidemenu' => 1, 'searchable' => 0, 'richtext' => 0, 'cacheable' => 1,
        'class_key' => modDocument::class]);
}
$nuova = $r->isNew();
$uriPrima = (string) $r->get('uri');
$r->set('template', $tpl);
$r->set('pagetitle', $titolo);
$r->set('content', $contenuto);
if ($uriAtteso !== null) {
    $r->set('uri', $uriAtteso);
    $r->set('uri_override', 1);
} else {
    $r->set('uri', $r->getAliasPath($alias));
}
$r->save();
if ($prod && $sito === 'kosgroup.com') {
    echo '    noindex: ' . ($tvCollegata($modx, (int) $r->get('template')) && $r->setTVValue('noindex', 1) ? 'sì' : 'TV «noindex» non collegata al template, FERMARSI e verificare') . "\n";
}
$svuota($r, $nuova || $uriPrima !== (string) $r->get('uri'));
echo "    → {$r->get('id')} $base{$r->get('uri')}\n";
