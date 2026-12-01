<?php
/**
 * aa-fuso-orario.php — anniazzurri.it: fuso orario di MODX su Europe/Rome (oggi il sito gira in UTC e gli script da
 * riga di comando in America/Chicago, dal php.ini del cloud) e correzione delle date con il fuso scritto a mano.
 *
 *   1. impostazione di sistema `date_timezone` = Europe/Rome (MODX la applica all'avvio, sito e script);
 *   2. chunk con `:date=` e fuso fisso nel formato (es. head-albero-ricordi: `%Y-%m-%dT%H:%M:%S+0000`): il fuso fisso
 *      diventa `%z`, così l'ora scritta e il fuso dichiarato restano coerenti con qualunque fuso.
 * Il JSON-LD (aaSchema) converte già le date nell'istante giusto: non cambia. Prova sullo stage del 1/12/2026.
 *
 * Uso (dalla cartella del pacchetto):
 *   php scripts/deploy/aa-fuso-orario.php /www                 prova: valore attuale, elementi con fuso fisso
 *   php scripts/deploy/aa-fuso-orario.php /www --scrivi        applica (backup in ~/backup-kos-seo-geo/), svuota la cache
 *   php scripts/deploy/aa-fuso-orario.php /www --ripristina=<cartella> --scrivi
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$pos = []; $opt = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
$web = rtrim((string) ($pos[0] ?? ''), '/');
if (!is_file("$web/config.core.php")) { fwrite(STDERR, "Uso: php aa-fuso-orario.php /www [--scrivi]\n"); exit(1); }
$scrivi = isset($opt['scrivi']);
require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modChunk, modTemplate, modSystemSetting};
$modx = modX::getInstance();
$modx->initialize('mgr');
$FUSO = 'Europe/Rome';

if (isset($opt['ripristina'])) {
    $dir = rtrim((string) $opt['ripristina'], '/');
    $b = json_decode((string) @file_get_contents("$dir/backup.json"), true);
    if (!is_array($b)) { fwrite(STDERR, "backup.json mancante in $dir\n"); exit(1); }
    $s = $modx->getObject(modSystemSetting::class, ['key' => 'date_timezone']);
    echo "date_timezone torna a " . var_export($b['date_timezone'], true) . "\n";
    if ($scrivi && $s) { $s->set('value', (string) $b['date_timezone']); $s->save(); }
    foreach ($b['chunk'] as $nome => $testo) {
        echo "chunk $nome: torna alla versione salvata\n";
        if ($scrivi && ($c = $modx->getObject(modChunk::class, ['name' => $nome]))) { $c->set('snippet', $testo); $c->save(); }
    }
    if ($scrivi) $modx->cacheManager->refresh();
    echo $scrivi ? "Ripristinato, cache svuotata.\n" : "Prova: niente scritto.\n";
    exit(0);
}

$s = $modx->getObject(modSystemSetting::class, ['key' => 'date_timezone']);
if (!$s) { fwrite(STDERR, "Impostazione date_timezone assente.\n"); exit(1); }
$prima = (string) $s->get('value');
echo "date_timezone: " . var_export($prima, true) . " → '$FUSO'\n";

// Formati di data con fuso fisso: +0000, +00:00, +0100, Z dopo l'ora (dentro un modificatore :date=`...`)
$re = '/(:date=`[^`]*%H:%M(?::%S)?)(?:\+\d\d:?\d\d|Z)(`)/';
$nuovi = []; $altri = [];
foreach ($modx->getIterator(modChunk::class) as $c) {
    $t = (string) $c->get('snippet');
    if (!preg_match_all($re, $t, $m)) continue;
    $nuovi[$c->get('name')] = [$t, preg_replace($re, '$1%z$2', $t)];
    echo "chunk " . $c->get('name') . ": " . count($m[0]) . " formato/i con fuso fisso → %z\n";
}
foreach ($modx->getIterator(modTemplate::class) as $t) {
    if (preg_match($re, (string) $t->get('content'))) $altri[] = 'template ' . $t->get('templatename');
}
if ($altri) echo "ATTENZIONE, fuso fisso anche in (da correggere a parte): " . implode(', ', $altri) . "\n";
if (!$nuovi) echo "Nessun chunk con fuso fisso.\n";
if (!$scrivi) { echo "Prova: niente scritto. Rilancia con --scrivi.\n"; exit(0); }

$dir = getenv('HOME') . '/backup-kos-seo-geo/' . date('Ymd-His') . '-aa-fuso-orario';
@mkdir($dir, 0700, true);
file_put_contents("$dir/backup.json", json_encode(['data' => date('c'), 'date_timezone' => $prima,
    'chunk' => array_map(fn($x) => $x[0], $nuovi)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
foreach ($nuovi as $nome => [$vecchio, $nuovo]) {
    $c = $modx->getObject(modChunk::class, ['name' => $nome]);
    $c->set('snippet', $nuovo); $c->save();
}
$s->set('value', $FUSO); $s->save();
$modx->cacheManager->refresh();
echo "Scritto e cache svuotata. Ripristino:\n  php scripts/deploy/aa-fuso-orario.php /www --ripristina=$dir --scrivi\n";
