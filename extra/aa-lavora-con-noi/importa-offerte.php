<?php
/**
 * importa-offerte.php — import delle offerte OSS da riga di comando (stage, prove, emergenze).
 * L'import pianificato è /core/cron/aa-oss-offerte.php, nel cron del cloud (0 1-23/4 * * *: ogni 4 ore, 30 minuti dopo kosgroup.com).
 *
 * Uso (SSH, dalla cartella dell'archivio del repository):
 *   php extra/aa-lavora-con-noi/importa-offerte.php /www            prova: scarica, filtra, confronta, non scrive
 *   php extra/aa-lavora-con-noi/importa-offerte.php /www --scrivi   aggiorna la tabella e la cache delle pagine OSS
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$webroot = rtrim($argv[1] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php importa-offerte.php /www [--scrivi]\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
require __DIR__ . '/files/core/components/aalavoraconnoi/OssOfferte.php';   // la versione dell'archivio, anche se quella installata è più vecchia
$modx = MODX\Revolution\modX::getInstance();
$modx->initialize('mgr');
$scrivi = in_array('--scrivi', $argv, true);
$imp = new AaLavoraConNoi\OssOfferte($modx);
$imp->creaTabella();
echo '   token: ' . (strlen($imp->token()) ? strlen($imp->token()) . ' caratteri' : 'VUOTO (impostazione aa.lcn_arca24_token)') . "\n";
$r = $imp->importa($scrivi);
echo ($scrivi ? '== IMPORT' : '== PROVA (aggiungere --scrivi)') . ": {$r['esito']}" . (isset($r['messaggio']) ? " — {$r['messaggio']}" : '') . "\n";
if (isset($r['feed'])) echo "   feed {$r['feed']} offerte, OSS nelle RSA delle regioni: {$r['offerte']}\n";
foreach ($r['per_regione'] ?? [] as $reg => $n) echo "   $n\t$reg\n";
foreach ($r['elenco'] ?? [] as $o) echo "   - {$o['regione']} | {$o['citta']} | {$o['titolo']} | " . ($o['data_pubblicazione'] ?? '-') . "\n";
if (isset($r['cache_svuotata'])) echo "   cache svuotata per {$r['cache_svuotata']} pagine OSS\n";
exit($r['esito'] === 'errore' ? 2 : 0);
