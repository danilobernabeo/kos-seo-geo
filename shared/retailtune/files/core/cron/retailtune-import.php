<?php
/**
 * retailtune-import.php — import notturno delle strutture da RetailTune nelle TV str.* (linea C). Stesso file sui due
 * cloud; il sito si legge dall'impostazione retailtune.sito. Crontab del cloud (una volta al giorno, di notte):
 *   20 2 * * * php /www/core/cron/retailtune-import.php
 * Senza opzioni: scrive solo se retailtune.import_attivo = 1 (dalla messa online dello store locator), altrimenti
 * confronta e basta. A mano: --prova (confronta, non scrive), --scrivi (scrive anche con import_attivo = 0).
 * I campi tecnici (str.codice, str.aree: codice negozio e aree RetailTune, 14/12) si scrivono sempre, salvo --prova.
 * Resoconto su stdout e, se ci sono differenze o errori, per email a retailtune.report_email.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
date_default_timezone_set('Europe/Rome');
require dirname(__DIR__, 2) . '/config.core.php';
require MODX_CORE_PATH . 'vendor/autoload.php';
require MODX_CORE_PATH . 'components/kosretailtune/Importa.php';
$modx = MODX\Revolution\modX::getInstance();
$modx->initialize('mgr');
$imp = new KosRetailTune\Importa($modx);
$a = array_slice($argv, 1);
$prova = in_array('--prova', $a, true);   // --prova vince su tutto: niente scritture
$scrivi = !$prova && (in_array('--scrivi', $a, true) || $imp->impostazione('retailtune.import_attivo') === '1');
try {
    $r = $imp->esegui($scrivi, !$prova);
} catch (Throwable $e) {
    $r = ['errore' => $e->getMessage(), 'cambi' => 0];
    $imp->righe[] = 'ERRORE: ' . $e->getMessage();
}
echo date('c') . "\n" . implode("\n", $imp->righe) . "\n";
if ($r['errore']) $modx->log(1, '[retailtune-import] ' . $r['errore']);
if ($r['errore'] || $r['cambi']) {
    $imp->invia('[' . $imp->impostazione('retailtune.sito', 'sito') . '] Import RetailTune: '
        . ($r['errore'] ? 'errore' : $r['cambi'] . ($scrivi ? ' valori aggiornati' : ' differenze da verificare')));
}
exit($r['errore'] ? 2 : 0);
