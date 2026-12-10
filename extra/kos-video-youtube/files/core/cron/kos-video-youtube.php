<?php
/**
 * kos-video-youtube.php — sincronizzazione pianificata del canale YouTube di KOS con la sezione Video di kosgroup.com
 * (lavoro extra kos-video-youtube). Crea le bozze dei video nuovi (mai pubblicate, mai modifiche alle pagine esistenti).
 * Crontab del cloud di kosgroup.com (una volta al giorno):
 *   17 6 * * * php /www/core/cron/kos-video-youtube.php >> $HOME/kos-video-youtube.log 2>&1
 * Spenta finché l'impostazione kos.youtube_attiva non vale 1. Manifest di ogni giro con bozze create in
 * ~/backup-kos-seo-geo/<data>-video-youtube/ripristino.json (ripristino con extra/kos-video-youtube/sincronizza.php).
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__, 2) . '/config.core.php';
require MODX_CORE_PATH . 'vendor/autoload.php';
require MODX_CORE_PATH . 'components/kosvideoyoutube/Sincronizza.php';
$modx = MODX\Revolution\modX::getInstance();
$modx->initialize('mgr');
$ora = (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')));
if ((string) $modx->getOption('kos.youtube_attiva', null, '0') !== '1') { echo $ora->format('c') . " spenta (kos.youtube_attiva)\n"; exit(0); }
$s = new KosVideoYoutube\Sincronizza($modx);
try {
    $r = $s->esegui(true);
} catch (Throwable $e) {
    $modx->log(1, '[kos-video-youtube] ' . $e->getMessage());
    echo $ora->format('c') . " errore: {$e->getMessage()}\n";
    exit(2);
}
$n = count($r['creati']['risorse']);
if ($n || $r['creati']['file'] || $r['creati']['cartelle']) {
    $bk = rtrim((string) (getenv('HOME') ?: sys_get_temp_dir()), '/') . '/backup-kos-seo-geo/' . $ora->format('Ymd-His') . '-video-youtube';
    @mkdir($bk, 0700, true);
    file_put_contents("$bk/ripristino.json", json_encode($r['creati'], JSON_PRETTY_PRINT));
    $s->righe[] = "manifest: $bk/ripristino.json";
}
echo $ora->format('c') . " $n bozze create" . ($r['fermo'] ? ' (FERMO)' : '') . "\n" . implode('', array_map(fn($x) => "  $x\n", $s->righe));
if ($n) $modx->log(2, "[kos-video-youtube] $n bozze di video create: da rivedere e pubblicare dal pannello");
if ($r['fermo'] || $r['piano']['segnalati']) $modx->log(2, '[kos-video-youtube] ' . ($r['fermo'] ?: count($r['piano']['segnalati']) . ' pagine video da controllare') . ' — vedi ~/kos-video-youtube.log');
exit(0);
