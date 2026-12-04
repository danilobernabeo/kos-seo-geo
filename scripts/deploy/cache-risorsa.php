<?php
/**
 * cache-risorsa.php — mostra e svuota la cache di una sola risorsa MODX (tutti i file della risorsa nelle cartelle di
 * cache, qualunque sia il contesto), senza toccare il resto del sito.
 *
 *   php scripts/deploy/cache-risorsa.php /www <uri o id>              mostra
 *   php scripts/deploy/cache-risorsa.php /www <uri o id> --svuota     cancella i file di cache della risorsa
 *
 * Nato il 04/12: la cancellazione con getCacheKey() da riga di comando non svuotava la news di kosgroup.com.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$webroot = rtrim($argv[1] ?? '', '/');
$chi = trim((string) ($argv[2] ?? ''), '/');
$svuota = in_array('--svuota', $argv, true);
if ($webroot === '' || $chi === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php cache-risorsa.php /www <uri o id> [--svuota]\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource};
$modx = modX::getInstance();
$modx->initialize('mgr');
$r = ctype_digit($chi) ? $modx->getObject(modResource::class, (int) $chi) : $modx->getObject(modResource::class, ['uri:IN' => [$chi, "$chi/"], 'deleted' => 0]);
if (!$r) { echo "Risorsa $chi non trovata\n"; exit(2); }
$id = (int) $r->get('id');
echo "risorsa $id /{$r->get('uri')}, contesto {$r->get('context_key')}, cacheable {$r->get('cacheable')}\n";
echo 'cache_resource ' . var_export($modx->getOption('cache_resource'), true) . ', cache_resource_key ' . $modx->getOption('cache_resource_key', null, 'resource') . ', handler ' . ($modx->getOption('cache_resource_handler') ?: $modx->getOption('cache_handler') ?: 'predefinito') . "\n";
echo 'getCacheKey(contesto): ' . $r->getCacheKey((string) $r->get('context_key')) . "\n";
$file = glob(MODX_CORE_PATH . "cache/*/*/resources/$id.cache.php") ?: [];
$file = array_merge($file, glob(MODX_CORE_PATH . "cache/*/resources/$id.cache.php") ?: []);
if (!$file) echo "nessun file di cache per la risorsa $id (si rigenera alla prossima visita)\n";
foreach (array_unique($file) as $f) {
    echo '  ' . substr($f, strlen(MODX_CORE_PATH)) . '  ' . date('Y-m-d H:i:s', filemtime($f)) . '  ' . filesize($f) . " byte\n";
    if ($svuota) echo '    ' . (@unlink($f) ? 'cancellato' : 'NON cancellato') . "\n";
}
