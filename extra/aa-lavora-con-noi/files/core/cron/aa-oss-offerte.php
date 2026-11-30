<?php
/**
 * aa-oss-offerte.php — import giornaliero delle offerte OSS di anniazzurri.it (lavoro extra aa-lavora-con-noi).
 * Lanciato dal cron del cloud di anniazzurri.it ogni 4 ore, 30 minuti dopo /www/core/cron/update_jobs_arca24.php del
 * cloud di kosgroup.com (30 */4 * * *: alle 0:30, 4:30…; qui alle 1:00, 5:00…) (Danilo, 30/11). Crontab diversi:
 *   0 1-23/4 * * * php /www/core/cron/aa-oss-offerte.php
 * Stesso import di importa-offerte.php: scarica il feed Arca24, filtra le offerte OSS nelle RSA, aggiorna la tabella e
 * svuota la cache delle pagine OSS e di /lavora-con-noi solo se l'elenco è cambiato; con un errore lascia l'elenco di prima.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__, 2) . '/config.core.php';
require MODX_CORE_PATH . 'vendor/autoload.php';
require MODX_CORE_PATH . 'components/aalavoraconnoi/OssOfferte.php';
$modx = MODX\Revolution\modX::getInstance();
$modx->initialize('mgr');
try {
    $r = (new AaLavoraConNoi\OssOfferte($modx))->importa(true);
} catch (Throwable $e) {
    $modx->log(1, '[aa-lavora-con-noi] import pianificato: ' . $e->getMessage());
    fwrite(STDERR, date('c') . " errore: {$e->getMessage()}\n");
    exit(2);
}
echo date('c') . " {$r['esito']}" . (isset($r['offerte']) ? " — {$r['offerte']} offerte" : '') . (isset($r['messaggio']) ? " — {$r['messaggio']}" : '') . "\n";
if ($r['esito'] === 'errore') $modx->log(1, '[aa-lavora-con-noi] import pianificato: ' . ($r['messaggio'] ?? 'errore'));
exit($r['esito'] === 'errore' ? 2 : 0);
