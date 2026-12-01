<?php
/**
 * kosMenuInCache — il menu principale di kosgroup.com calcolato una volta e riusato da tutte le pagine
 * (consuntivo come KOS 2, 1/12/2026).
 *
 * Il chunk `menu` contiene 16 chiamate Wayfinder/pdoMenu: a ogni svuotamento della cache ogni pagina le rifà
 * (misura del 1/12 sullo stage: 340-420 ms e circa 160 istruzioni SQL a pagina, su circa 880 pagine).
 * Il risultato è lo stesso per quasi tutte le pagine: cambia solo la classe «attiva» delle voci con `menu-row-tpl`
 * (figli diretti di 4, 5, 14, 15, 16) quando la pagina corrente è una di quelle voci o sta sotto di loro.
 * Per questo la chiave della cache è l'insieme di quelle voci presenti nel percorso della pagina: una sola versione
 * per tutte le altre pagine, una per ciascun ramo del menu.
 *
 * La copia sta nella partizione `resource` della cache di MODX, quindi si svuota con ogni aggiornamento del sito,
 * come le pagine. Uso, nel chunk `menu`:  [[kosMenuInCache? &chunk=`menu-corpo`]]
 * Proprietà: &chunk (predefinito menu-corpo), &radici (predefinito 4,5,14,15,16), &cache (1; 0 per i confronti).
 * Confronto al byte con il chunk originale: scripts/checks/confronta-tag.php.
 */
$chunk  = (string) $modx->getOption('chunk', $scriptProperties, 'menu-corpo');
$radici = array_filter(array_map('intval', explode(',', (string) $modx->getOption('radici', $scriptProperties, '4,5,14,15,16'))));
$usaCache = (bool) $modx->getOption('cache', $scriptProperties, true);
$opz = [\xPDO\xPDO::OPT_CACHE_KEY => 'resource'];
$ctx = $modx->context ? $modx->context->get('key') : 'web';

// Voci del menu che possono essere «attive»: figli diretti delle radici (in cache insieme al menu)
$kVoci = 'kosmenu/' . $ctx . '-voci';
$voci = $usaCache ? $modx->cacheManager->get($kVoci, $opz) : null;
if (!is_array($voci)) {
    $voci = [];
    $cls = class_exists('\MODX\Revolution\modResource') ? \MODX\Revolution\modResource::class : 'modResource';
    if ($radici) {
        $st = $modx->prepare('SELECT `id` FROM ' . $modx->getTableName($cls) . ' WHERE `parent` IN (' . implode(',', $radici) . ')');
        if ($st && $st->execute()) $voci = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }
    if ($usaCache) $modx->cacheManager->set($kVoci, $voci, 0, $opz);
}

// Percorso della pagina corrente: la pagina e i suoi genitori
$percorso = [];
if ($modx->resource) {
    $id = (int) $modx->resource->get('id');
    $percorso = array_map('intval', array_merge([$id], $modx->getParentIds($id, 10, ['context' => $ctx])));
}
$attive = array_values(array_intersect($voci, $percorso));
sort($attive);
$k = 'kosmenu/' . $ctx . '-' . $chunk . '-' . ($attive ? implode('-', $attive) : 'base');

if ($usaCache) {
    $out = $modx->cacheManager->get($k, $opz);
    if (is_string($out)) return $out;
}
// Menu completo, con tutti i tag elaborati (in cache e non), come lo produrrebbe la pagina
$out = (string) $modx->getChunk($chunk);
$modx->parser->processElementTags('', $out, false, false, '[[', ']]', [], 10);
$modx->parser->processElementTags('', $out, true, false, '[[', ']]', [], 10);
$modx->parser->processElementTags('', $out, true, true, '[[', ']]', [], 10);
if ($usaCache) $modx->cacheManager->set($k, $out, 0, $opz);
return $out;
