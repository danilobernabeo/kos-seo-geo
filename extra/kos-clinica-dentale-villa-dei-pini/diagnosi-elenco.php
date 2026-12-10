<?php
/**
 * diagnosi-elenco.php — SOLA LETTURA: perché la scheda non compare nell'elenco delle cliniche dentali e nella sitemap.
 * Confronta i campi e la TV tipo_struttura della scheda con le altre due cliniche e mostra le chiamate che generano
 * l'elenco e la sitemap (10/12).
 *
 *   php extra/kos-clinica-dentale-villa-dei-pini/diagnosi-elenco.php /www
 */
$webroot = rtrim($argv[1] ?? '/www', '/');
require $webroot . '/config.core.php';
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource};
$modx = modX::getInstance();
$modx->initialize('mgr');
$C = json_decode((string) file_get_contents(__DIR__ . '/config.json'), true);
$campi = ['id', 'published', 'deleted', 'hidemenu', 'searchable', 'cacheable', 'parent', 'context_key', 'class_key',
    'template', 'menuindex', 'pub_date', 'unpub_date', 'publishedon', 'editedon', 'show_in_tree', 'alias_visible',
    'uri_override', 'isfolder', 'content_type', 'type'];
$uris = ["it/centri/{$C['campi']['alias']}", 'it/centri/clinica-dentale-villalba', 'it/centri/clinica-dentale-porto-potenza-picena'];
foreach ($uris as $u) {
    $r = $modx->getObject(modResource::class, ['uri' => $u]);
    if (!$r) { echo "== $u: NON TROVATA\n"; continue; }
    echo "== $u\n";
    $riga = [];
    foreach ($campi as $k) $riga[] = "$k=" . var_export($r->get($k), true);
    echo '  ' . implode(', ', $riga) . "\n";
    echo '  TV tipo_struttura=' . var_export($r->getTVValue('tipo_struttura'), true) . ', gruppi=' .
        implode(',', array_map(fn($g) => $g->get('document_group'), $r->getMany('ResourceGroupResources'))) . "\n";
}
foreach ([$C['elenco_uri'], 'sitemap.xml', 'it/sitemap.xml'] as $u) {
    $r = $modx->getObject(modResource::class, ['uri' => $u]);
    if (!$r) continue;
    preg_match_all('/\[\[!?(?:pdoMenu|pdoResources|getResources|pdoSitemap|GoogleSitemap|Wayfinder|\$[\w.-]+)[^\]]*\]\]/s', (string) $r->get('content'), $m);
    echo "== chiamate in /$u (id {$r->get('id')}, template {$r->get('template')}):\n  " . (implode("\n  ", array_map(fn($x) => preg_replace('/\s+/', ' ', $x), $m[0])) ?: '(nessuna nel contenuto)') . "\n";
}
