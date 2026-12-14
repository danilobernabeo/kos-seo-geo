<?php
/**
 * pagina-prova-ricerca.php — pagina dei risultati di prova della nuova ricerca interna, SOLO sugli stage (linea C).
 *
 * Crea (o aggiorna) la risorsa nascosta «prova-ricerca» (fuori dal menu, non ricercabile) che interroga il servizio
 * intermedio su Cloud Run (servizi/ricerca). La ricerca sta nel frammento dell'indirizzo (#q=…): il frammento non
 * arriva al server del sito né a Google Analytics, quindi il testo non finisce in nessun registro del sito.
 *
 *   php scripts/ricerca/pagina-prova-ricerca.php /www --sito=kosgroup.com --servizio=https://ricerca-….run.app [--scrivi]
 *   php scripts/ricerca/pagina-prova-ricerca.php /www --sito=kosgroup.com --togli --scrivi
 * Con --variante=schede crea la pagina separata «prova-ricerca-schede» (14/12): nel riquadro dei luoghi le schede con
 * indirizzo, telefono, orari di oggi e indicazioni, da confrontare con «prova-ricerca».
 * Si ferma sui cloud di produzione (c0095 kosgroup.com, c0072 anniazzurri.it).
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
    fwrite(STDERR, "Uso: php pagina-prova-ricerca.php /www --sito=kosgroup.com|anniazzurri.it --servizio=<url> [--scrivi] | --togli --scrivi\n");
    exit(1);
}
require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modDocument, modTemplate};
$modx = modX::getInstance();
$modx->initialize('mgr');
$casa = (string) (getenv('HOME') ?: '');
if ($casa === '' || preg_match('#/(c0095|c0072)(/|$)#', $casa)) { fwrite(STDERR, "FERMO: «{$casa}» non è uno stage.\n"); exit(1); }
echo ($scrivi ? '== SCRITTURA' : '== PROVA (aggiungere --scrivi)') . " — $sito, https://stage.$sito/\n";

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
    if ($r && $scrivi) { $r->remove(); $modx->cacheManager->refresh(); }
    exit(0);
}
$servizio = rtrim((string) ($opt['servizio'] ?? ''), '/');
if (!preg_match('#^https://[a-z0-9-]+\.europe-west8\.run\.app$#', $servizio)) { fwrite(STDERR, "FERMO: --servizio=https://….europe-west8.run.app\n"); exit(1); }

$contenuto = str_replace(['%SERVIZIO%', '%SITO%', '%COLORE%', '%SCHEDE%'], [$servizio, $CONF[$sito]['codice'], $CONF[$sito]['colore'], $variante === 'schede' ? '1' : '0'],
    (string) file_get_contents(__DIR__ . '/pagina-prova-ricerca.html'));
if (strpos($contenuto, '[[') !== false) { fwrite(STDERR, "FERMO: il contenuto contiene [[ (MODX lo eseguirebbe)\n"); exit(1); }
$titolo = $variante === 'schede' ? 'Prova ricerca nel sito (schede)' : 'Prova ricerca nel sito';
$uriAtteso = isset($CONF[$sito]['uri']) ? $CONF[$sito]['uri'] . ($variante === 'schede' ? '-schede' : '') : null;
if ($r && $r->get('content') === $contenuto && (int) $r->get('template') === $tpl && ($uriAtteso === null || $r->get('uri') === $uriAtteso)) { echo "  = /{$r->get('uri')} già aggiornata\n"; exit(0); }
echo '  ' . ($r ? '~' : '+') . " $alias\n";
if (!$scrivi) exit(0);
if (!$r) {
    $r = $modx->newObject(modDocument::class);
    $r->fromArray(['parent' => $padre->get('id'), 'alias' => $alias, 'context_key' => $padre->get('context_key'),
        'published' => 1, 'hidemenu' => 1, 'searchable' => 0, 'richtext' => 0, 'cacheable' => 1,
        'class_key' => modDocument::class]);
}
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
$modx->cacheManager->refresh();
echo "    → {$r->get('id')} https://stage.$sito/{$r->get('uri')}\n";
