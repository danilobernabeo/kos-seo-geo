<?php
/**
 * Import pianificato delle offerte OSS (lavoro extra aa-lavora-con-noi). Su MODX Cloud non c'è cron: lo chiama
 * un'azione pianificata esterna (GitHub Actions, .github/workflows/aa-oss-offerte.yml) con la chiave nell'intestazione
 *   POST /assets/components/aalavoraconnoi/importa.php   X-Chiave: <impostazione aa.lcn_import_chiave>
 * Risponde in JSON. Al massimo un import ogni 5 minuti. Nessun dato personale: solo titolo, città e link delle offerte.
 */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
$fine = function (int $stato, array $corpo) { http_response_code($stato); echo json_encode($corpo, JSON_UNESCAPED_UNICODE); exit; };
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $fine(405, ['esito' => 'errore', 'messaggio' => 'solo POST']);

$base = dirname(__DIR__, 3);
require $base . '/config.core.php';
require MODX_CORE_PATH . 'vendor/autoload.php';
require MODX_CORE_PATH . 'components/aalavoraconnoi/OssOfferte.php';
$modx = MODX\Revolution\modX::getInstance();
$modx->initialize('web');

$chiave = (string) $modx->getOption('aa.lcn_import_chiave');
$data = (string) ($_SERVER['HTTP_X_CHIAVE'] ?? '');
if (strlen($chiave) < 32 || !hash_equals($chiave, $data)) $fine(403, ['esito' => 'errore', 'messaggio' => 'chiave non valida']);

$blocco = MODX_CORE_PATH . 'cache/aa-oss-offerte.lock';
if (is_file($blocco) && time() - filemtime($blocco) < 300) $fine(429, ['esito' => 'attendere', 'messaggio' => 'ultimo import meno di 5 minuti fa']);
touch($blocco);

try {
    $imp = new AaLavoraConNoi\OssOfferte($modx);
    $r = $imp->importa(true);
    $fine($r['esito'] === 'errore' ? 502 : 200, $r);
} catch (Throwable $e) {
    $modx->log(1, '[aa-lavora-con-noi] import: ' . $e->getMessage());
    $fine(500, ['esito' => 'errore', 'messaggio' => 'errore interno, vedi il log di MODX']);
}
