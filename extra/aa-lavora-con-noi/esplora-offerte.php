<?php
/**
 * esplora-offerte.php — sola lettura: descrive le offerte Arca24 già importate su kosgroup.com (tabella kos_jobs),
 * per definire il filtro OSS delle pagine regionali di anniazzurri.it (lavoro extra aa-lavora-con-noi).
 * Non scrive nulla, non chiama Arca24.
 *
 * Uso (SSH su kos-prod, dalla cartella dell'archivio del repository):
 *   php extra/aa-lavora-con-noi/esplora-offerte.php /www
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR, "Solo da riga di comando.\n"); exit(1); }
$webroot = rtrim($argv[1] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php esplora-offerte.php /www\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\modX;
$modx = modX::getInstance();
$modx->initialize('mgr');

$q = fn(string $sql) => $modx->query($sql)->fetchAll(PDO::FETCH_ASSOC);
$oss = "(title LIKE '%Operatore Socio Sanitario%' OR title LIKE '%Operatore Socio-Sanitario%' OR BINARY title REGEXP '(^|[^A-Za-z])OSS([^A-Za-z]|$)')";

echo "== kos_jobs: " . $q("SELECT COUNT(*) n FROM kos_jobs")[0]['n'] . " offerte\n";
echo "\n== per employer\n";
foreach ($q("SELECT employer, COUNT(*) n FROM kos_jobs GROUP BY employer ORDER BY n DESC") as $r) echo "  {$r['n']}\t{$r['employer']}\n";
echo "\n== per custom_sector (valori esatti; filtro: Rsa)\n";
foreach ($q("SELECT custom_sector, COUNT(*) n, SUM($oss) oss FROM kos_jobs GROUP BY custom_sector ORDER BY n DESC") as $r) echo "  {$r['n']}\t(OSS {$r['oss']})\t[{$r['custom_sector']}]\n";
echo "\n== per region (valori esatti, tra parentesi quadre)\n";
foreach ($q("SELECT region, COUNT(*) n, SUM($oss) oss FROM kos_jobs GROUP BY region ORDER BY region") as $r) echo "  {$r['n']}\t(OSS {$r['oss']})\t[{$r['region']}]\n";
echo "\n== titoli con «OSS» o «Operatore Socio Sanitario» (filtro proposto)\n";
foreach ($q("SELECT title, COUNT(*) n FROM kos_jobs WHERE $oss GROUP BY title ORDER BY n DESC") as $r) echo "  {$r['n']}\t{$r['title']}\n";
echo "\n== titoli con «oss» o «socio» esclusi dal filtro (da controllare)\n";
foreach ($q("SELECT title, COUNT(*) n FROM kos_jobs WHERE NOT $oss AND (title LIKE '%oss%' OR title LIKE '%socio%') GROUP BY title ORDER BY n DESC") as $r) echo "  {$r['n']}\t{$r['title']}\n";
echo "\n== offerte OSS (tutti i settori, per vedere cosa toglie il filtro Rsa): settore, employer, regione, città, retribuzione, data, host dell'URL\n";
foreach ($q("SELECT custom_sector, employer, region, city, net_salary, date, url, role, custom_profile FROM kos_jobs WHERE $oss ORDER BY custom_sector, region, city") as $r)
    printf("  %s | %s | %s | %s | stip: %s | %s | %s | role: %s | profile: %s\n", $r['custom_sector'], $r['employer'], $r['region'], $r['city'],
        $r['net_salary'] === null || $r['net_salary'] === '' ? '-' : $r['net_salary'], $r['date'], parse_url((string) $r['url'], PHP_URL_HOST), $r['role'], $r['custom_profile']);
echo "\n== offerte del filtro completo (OSS e custom_sector = Rsa) per regione\n";
foreach ($q("SELECT region, COUNT(*) n FROM kos_jobs WHERE $oss AND custom_sector = 'Rsa' GROUP BY region ORDER BY region") as $r) echo "  {$r['n']}\t[{$r['region']}]\n";
echo "\n== retribuzione (net_salary) presente: " . $q("SELECT COUNT(*) n FROM kos_jobs WHERE net_salary IS NOT NULL AND net_salary <> '' AND net_salary <> '0'")[0]['n'] . " offerte su tutte\n";
