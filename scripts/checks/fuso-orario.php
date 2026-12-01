<?php
/**
 * SOLA LETTURA — fuso orario di PHP e MODX su un sito: da dove viene, che ore segna, e quali risorse hanno una
 * pubblicazione o una scadenza programmata nel futuro (sono quelle da ricontrollare quando si corregge il fuso:
 * MODX salva istanti assoluti, ma nel pannello l'ora inserita è letta nel fuso di PHP).
 *
 * Uso: php scripts/checks/fuso-orario.php /www
 */
declare(strict_types=1);
$webroot = rtrim($argv[1] ?? '', '/');
if (!is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php fuso-orario.php /www\n"); exit(1); }
$tzIni = ini_get('date.timezone');
$tzPrima = date_default_timezone_get();
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource};
$modx = modX::getInstance();
$modx->initialize('web');

echo "== PHP\n";
echo "  php.ini date.timezone (CLI): " . var_export($tzIni, true) . "\n";
echo "  fuso prima di MODX:          $tzPrima\n";
echo "  fuso dopo MODX:              " . date_default_timezone_get() . "\n";
echo "  TZ dell'ambiente:            " . var_export(getenv('TZ'), true) . "\n";
echo "  php.ini caricato:            " . var_export(php_ini_loaded_file(), true) . "\n";
foreach (array_filter(array_map('trim', explode(',', (string) php_ini_scanned_files()))) as $x) {
    $c = (string) @file_get_contents($x);
    if (preg_match('/^\s*date\.timezone\s*=.*$/mi', $c, $m)) echo "  $x: " . trim($m[0]) . "\n";
}
echo "  ora PHP:                     " . date('Y-m-d H:i:s T P') . "\n";
echo "  ora Europe/Rome:             " . (new DateTime('now', new DateTimeZone('Europe/Rome')))->format('Y-m-d H:i:s T P') . "\n";
echo "  ora di sistema (date):       " . trim((string) @shell_exec('date')) . "\n";

echo "== MODX\n";
foreach (['date_timezone', 'server_offset_time', 'manager_date_format', 'manager_time_format'] as $k) {
    echo sprintf("  %-22s %s\n", $k, var_export($modx->getOption($k), true));
}

echo "== Database\n";
$st = $modx->query("SELECT @@global.time_zone g, @@session.time_zone s, NOW() n, UTC_TIMESTAMP() u");
if ($st) { $r = $st->fetch(PDO::FETCH_ASSOC); echo "  time_zone globale {$r['g']}, sessione {$r['s']}, NOW() {$r['n']}, UTC {$r['u']}\n"; }

echo "== Risorse con data programmata nel futuro (pub_date / unpub_date)\n";
$ora = time();
$n = 0;
foreach ($modx->getIterator(modResource::class, ['pub_date:>' => $ora, 'OR:unpub_date:>' => $ora]) as $r) {
    $n++;
    $f = fn($t) => $t ? date('Y-m-d H:i', (int) $t) . ' (PHP) = ' . (new DateTime('@' . (int) $t))->setTimezone(new DateTimeZone('Europe/Rome'))->format('Y-m-d H:i') . ' Roma' : '-';
    printf("  %5d /%s\n        pub %s\n        unpub %s\n", $r->get('id'), $r->get('uri'), $f($r->get('pub_date')), $f($r->get('unpub_date')));
}
echo "  totale: $n\n";

echo "== Ultime 5 modifiche (editedon, valore grezzo del database)\n";
$st = $modx->query('SELECT id, uri, editedon FROM ' . $modx->getTableName(modResource::class) . ' ORDER BY editedon DESC LIMIT 5');
foreach ($st ? $st->fetchAll(PDO::FETCH_ASSOC) : [] as $r) {
    $v = $r['editedon'];
    $t = ctype_digit((string) $v) ? (int) $v : null;
    printf("  %5d grezzo %-20s %s  /%s\n", $r['id'], $v, $t === null ? '(non è un timestamp)' :
        date('Y-m-d H:i', $t) . ' PHP = ' . (new DateTime('@' . $t))->setTimezone(new DateTimeZone('Europe/Rome'))->format('Y-m-d H:i') . ' Roma', $r['uri']);
}
