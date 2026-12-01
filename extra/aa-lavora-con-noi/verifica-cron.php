<?php
/**
 * verifica-cron.php — controllo in sola lettura dell'import pianificato delle offerte OSS (lavoro extra aa-lavora-con-noi).
 *
 *   php extra/aa-lavora-con-noi/verifica-cron.php /www
 *
 * Non scrive niente. Mostra:
 *   1. orologio di sistema e di PHP, riga del crontab;
 *   2. file del cron installati, confrontati con quelli dell'archivio;
 *   3. contenuto della tabella delle offerte (per regione, data dell'ultimo cambio);
 *   4. feed Arca24 di adesso confrontato con la tabella (offerte nuove e chiuse): «invariato» = le pagine sono aggiornate;
 *   5. cache delle pagine OSS e di /lavora-con-noi (svuotata dopo l'ultimo cambio?);
 *   6. ultime righe del registro di MODX e del registro del cron (se c'è) che riguardano l'import.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$webroot = rtrim($argv[1] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php verifica-cron.php /www\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
require __DIR__ . '/files/core/components/aalavoraconnoi/OssOfferte.php';
$modx = MODX\Revolution\modX::getInstance();
$modx->initialize('mgr');
$imp = new AaLavoraConNoi\OssOfferte($modx);
$t = $imp->tabella();

echo "== 1. Orologio e crontab\n";
echo '   sistema: ' . trim((string) shell_exec('date')) . "\n";
echo '   PHP:     ' . date('Y-m-d H:i:s T') . ' (' . date_default_timezone_get() . ")\n";
$cron = (string) shell_exec('crontab -l 2>&1');
$righe = array_values(array_filter(explode("\n", $cron), fn($r) => str_contains($r, 'aa-oss-offerte')));
echo $righe ? implode('', array_map(fn($r) => "   crontab: $r\n", $righe)) : "   crontab: NESSUNA riga con aa-oss-offerte\n" . preg_replace('/^/m', '            ', trim($cron)) . "\n";

echo "\n== 2. File del cron\n";
foreach (['core/cron/aa-oss-offerte.php', 'core/components/aalavoraconnoi/OssOfferte.php'] as $f) {
    $inst = "$webroot/$f"; $arch = __DIR__ . "/files/$f";
    if (!is_file($inst)) { echo "   MANCA /$f\n"; continue; }
    echo '   /' . $f . ': ' . (md5_file($inst) === md5_file($arch) ? 'uguale al repository' : 'DIVERSO dal repository')
        . ', modificato il ' . date('Y-m-d H:i', filemtime($inst)) . "\n";
}

echo "\n== 3. Tabella $t\n";
$st = $modx->query("SELECT regione, COUNT(*) n, MAX(importata_il) ultimo FROM `$t` GROUP BY regione ORDER BY regione");
$tot = 0; $ultimo = '';
foreach ($st ? $st->fetchAll(PDO::FETCH_ASSOC) : [] as $r) {
    echo sprintf("   %-16s %3d  (importate il %s)\n", $r['regione'], $r['n'], $r['ultimo']);
    $tot += $r['n']; $ultimo = max($ultimo, (string) $r['ultimo']);
}
echo "   totale $tot; ultimo cambio dell'elenco: " . ($ultimo ?: '—') . " (ora di PHP)\n";

echo "\n== 4. Feed Arca24 di adesso e tabella\n";
$r = $imp->importa(false);
echo "   esito: {$r['esito']}" . ($r['esito'] === 'invariato' ? ' (le pagine mostrano già l\'elenco del feed)' : '') . (isset($r['messaggio']) ? " — {$r['messaggio']}" : '') . "\n";
if (isset($r['feed'])) {
    echo "   feed {$r['feed']} offerte, OSS nelle RSA delle regioni: {$r['offerte']}\n";
    foreach ($r['per_regione'] as $reg => $n) echo sprintf("     %-16s %3d\n", $reg, $n);
    $ora = array_column($imp->attuali(), null, 'id'); $feed = array_column($r['elenco'] ?? [], null, 'id');
    foreach (array_diff_key($feed, $ora) as $id => $o) echo "   + nuova nel feed, non ancora sulle pagine: $id {$o['regione']} {$o['citta']} — {$o['titolo']}\n";
    foreach (array_diff_key($ora, $feed) as $id => $o) echo "   - chiusa nel feed, ancora sulle pagine: $id {$o['regione']} {$o['citta']} — {$o['titolo']}\n";
}

echo "\n== 5. Cache delle pagine\n";
$dir = MODX_CORE_PATH . 'cache/' . $modx->getOption('cache_resource_key', null, 'resource') . '/web/resources/';
foreach ($imp->pagineOss() as $id) {
    $res = $modx->getObject(MODX\Revolution\modResource::class, $id);
    $f = $dir . $id . '.cache.php';
    echo sprintf("   %5d /%-28s %s\n", $id, $res ? $res->get('uri') : '?', is_file($f) ? 'in cache dal ' . date('Y-m-d H:i', filemtime($f)) : 'non in cache (si rigenera alla prima visita)');
}

echo "\n== 6. Registri\n";
$log = MODX_CORE_PATH . 'cache/logs/error.log';
$trovate = is_file($log) ? array_slice(array_values(array_filter(file($log, FILE_IGNORE_NEW_LINES) ?: [], fn($l) => str_contains($l, 'aa-lavora-con-noi'))), -5) : [];
echo $trovate ? implode('', array_map(fn($l) => '   ' . mb_substr($l, 0, 220) . "\n", $trovate)) : "   registro di MODX: nessuna riga dell'import (gli esiti positivi sono a livello INFO e non vengono scritti)\n";
$home = rtrim((string) (getenv('HOME') ?: ''), '/');
foreach (["$home/aa-oss-offerte.log", '/log/aa-oss-offerte.log'] as $f) {
    if (!is_file($f)) continue;
    $l = array_slice(file($f, FILE_IGNORE_NEW_LINES) ?: [], -8);
    echo "   $f (ultimi giri):\n" . implode('', array_map(fn($x) => "     $x\n", $l));
}
