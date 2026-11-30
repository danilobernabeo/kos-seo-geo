<?php
/**
 * esporta.php — SOLA LETTURA (lavoro extra aa-tariffa-fisioterapia): fuso orario di PHP e di MODX, campi e template
 * della landing /cure-domiciliari-private-milano, contenuto grezzo salvato in ~/aa-tariffa-<data>.html.
 *
 * Uso (SSH, dalla cartella dell'archivio del repository):
 *   php extra/aa-tariffa-fisioterapia/esporta.php /www
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
echo "PHP prima di MODX: date_default_timezone_get() = " . date_default_timezone_get() . ', ora ' . date('c') . "\n";
$webroot = rtrim($argv[1] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php esporta.php /www\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modTemplate, modChunk, modSnippet};
$modx = modX::getInstance();
$modx->initialize('web');
echo "PHP dopo MODX:      date_default_timezone_get() = " . date_default_timezone_get() . ', ora ' . date('c') . "\n";
echo "MODX date_timezone = «" . $modx->getOption('date_timezone') . "», server_offset_time = «" . $modx->getOption('server_offset_time') . "»\n";
echo "ora Europe/Rome    = " . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('c') . "\n\n";
$r = $modx->getObject(modResource::class, ['uri:IN' => ['cure-domiciliari-private-milano', 'cure-domiciliari-private-milano/'], 'deleted' => 0]);
if (!$r) { echo "risorsa non trovata\n"; exit(2); }
$t = $modx->getObject(modTemplate::class, $r->get('template'));
printf("risorsa %d, uri %s, template %s (%d), pubblicata %d, ricercabile %d, in cache %d, editor %d, madre %d\nlongtitle «%s»\ndescription «%s»\n",
    $r->get('id'), $r->get('uri'), $t ? $t->get('templatename') : '-', $r->get('template'), $r->get('published'), $r->get('searchable'),
    $r->get('cacheable'), $r->get('richtext'), $r->get('parent'), $r->get('longtitle'), $r->get('description'));
$c = (string) $r->get('content');
printf("contenuto: %d byte, %d righe con CRLF, <style> nel contenuto: %d, nel template: %d\n", strlen($c), substr_count($c, "\r\n"),
    substr_count($c, '<style'), $t ? substr_count((string) $t->get('content'), '<style') : 0);
preg_match_all('/\[\[([!$~*+%-]?)([A-Za-z0-9_.\-]+)/', $c, $m, PREG_SET_ORDER);
echo 'tag MODX nel contenuto: ' . implode(' ', array_unique(array_map(fn($x) => $x[1] . $x[2], $m))) . "\n";
foreach (['tariffaPeriodo'] as $n) echo "snippet $n: " . ($modx->getObject(modSnippet::class, ['name' => $n]) ? 'ESISTE' : 'non esiste') . "\n";
foreach (['aa-tariffa-fisio-box', 'aa-tariffa-fisio-riga', 'aa-tariffa-fisio-faq'] as $n) echo "chunk $n: " . ($modx->getObject(modChunk::class, ['name' => $n]) ? 'ESISTE' : 'non esiste') . "\n";
$out = rtrim((string) (getenv('HOME') ?: '.'), '/') . '/aa-tariffa-' . date('Ymd-His') . '.html';
file_put_contents($out, $c);
if ($t) file_put_contents(preg_replace('/\.html$/', '-template.html', $out), (string) $t->get('content'));
echo "\ncontenuto salvato in $out (e il template accanto)\n";
