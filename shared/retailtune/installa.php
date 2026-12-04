<?php
/**
 * installa.php — importatore notturno RetailTune → TV str.* (linea C), stesso pacchetto sui due cloud.
 *
 * Uso (SSH sul cloud, dalla cartella dell'archivio del repository):
 *   php shared/retailtune/installa.php /www --sito=kosgroup.com              prova: mostra cosa farebbe
 *   php shared/retailtune/installa.php /www --sito=kosgroup.com --scrivi     installa (ripetibile)
 *   ... --scrivi --password-da-stdin   la password della Stores API arriva da stdin (da PowerShell:
 *        $env:RT_KOS | ssh <alias> "..."), mai sulla riga di comando né nei file; non viene stampata
 *   ... --email=indirizzo[,indirizzo]  destinatari del resoconto (retailtune.report_email)
 *   php shared/retailtune/installa.php /www --ripristina=<cartella di backup> --scrivi   rimette i file di prima
 *
 * Cosa fa: copia files/core/components/kosretailtune/Importa.php e files/core/cron/retailtune-import.php in /www/core
 * (backup dei file diversi già presenti); crea le impostazioni retailtune.sito, retailtune.stores_user
 * (kosgroup_endpoint_user), retailtune.stores_password (vuota se non passata), retailtune.import_attivo (0: solo
 * confronto fino alla messa online dello store locator), retailtune.report_email. Valori già presenti non si toccano,
 * salvo sito, password ed email passati esplicitamente. Il crontab del cloud si imposta dal pannello (riga nel file cron).
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR, "Solo da riga di comando.\n"); exit(1); }
$opt = []; $pos = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
$web = rtrim((string) ($pos[0] ?? ''), '/');
$scrivi = isset($opt['scrivi']);
if ($web === '' || !is_file("$web/config.core.php")) { fwrite(STDERR, "Uso: php installa.php /www --sito=kosgroup.com|anniazzurri.it [--scrivi]\n"); exit(1); }
$FILES = ['core/components/kosretailtune/Importa.php', 'core/cron/retailtune-import.php'];
$SRC = __DIR__ . '/files';
echo ($scrivi ? '== INSTALLAZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . "\n";

if (isset($opt['ripristina'])) {
    $bk = rtrim((string) $opt['ripristina'], '/');
    foreach ($FILES as $f) {
        if (is_file("$bk/$f")) { echo "  ~ $f dal backup\n"; if ($scrivi) copy("$bk/$f", "$web/$f"); }
        elseif (is_file("$bk/$f.nuovo")) { echo "  - $f (non c'era): tolto\n"; if ($scrivi) unlink("$web/$f"); }
    }
    echo "== Impostazioni retailtune.* lasciate (con import_attivo = 0 non scrivono nulla).\n";
    exit(0);
}
$sito = (string) ($opt['sito'] ?? '');
if (!in_array($sito, ['kosgroup.com', 'anniazzurri.it'], true)) { fwrite(STDERR, "--sito=kosgroup.com oppure --sito=anniazzurri.it\n"); exit(1); }
$pw = null;
if (isset($opt['password-da-stdin'])) {
    $pw = trim((string) stream_get_contents(STDIN));
    if ($pw === '') { fwrite(STDERR, "Nessuna password su stdin.\n"); exit(1); }
}

$bk = rtrim((string) (getenv('HOME') ?: '.'), '/') . '/backup-kos-seo-geo/' . date('Ymd-His') . '-retailtune-installa';
foreach ($FILES as $f) {
    $nuovo = (string) file_get_contents("$SRC/$f");
    $dest = "$web/$f";
    if (is_file($dest) && file_get_contents($dest) === $nuovo) { echo "  = $f già aggiornato\n"; continue; }
    echo '  ' . (is_file($dest) ? '~' : '+') . " $f\n";
    if (!$scrivi) continue;
    @mkdir(dirname("$bk/$f"), 0775, true);
    if (is_file($dest)) copy($dest, "$bk/$f"); else touch("$bk/$f.nuovo");
    @mkdir(dirname($dest), 0775, true);
    file_put_contents($dest, $nuovo);
}

require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modSystemSetting};
$modx = modX::getInstance();
$modx->initialize('mgr');
$imp = [
    'retailtune.sito' => [$sito, 'textfield', true],
    'retailtune.stores_user' => ['kosgroup_endpoint_user', 'textfield', false],
    'retailtune.stores_password' => [$pw ?? '', 'text-password', $pw !== null],
    'retailtune.import_attivo' => ['0', 'combo-boolean', false],
    'retailtune.report_email' => [(string) ($opt['email'] ?? ''), 'textfield', isset($opt['email'])],
];
$cambi = false;
foreach ($imp as $k => [$val, $xtype, $forza]) {
    $s = $modx->getObject(modSystemSetting::class, $k);
    $mostra = $k === 'retailtune.stores_password' ? ($val === '' ? '(vuota)' : '(impostata, non mostrata)') : ($val === '' ? '(vuota)' : $val);
    if ($s && (!$forza || (string) $s->get('value') === $val)) {
        echo "  = $k presente" . ($k === 'retailtune.stores_password' ? ((string) $s->get('value') === '' ? ' (vuota)' : ' (valorizzata)') : ': ' . $s->get('value')) . "\n";
        continue;
    }
    echo '  ' . ($s ? '~' : '+') . " $k = $mostra\n";
    if (!$scrivi) continue;
    if (!$s) {
        $s = $modx->newObject(modSystemSetting::class);
        $s->set('key', $k); $s->set('namespace', 'core'); $s->set('area', 'retailtune'); $s->set('xtype', $xtype);
    }
    $s->set('value', $val);
    $s->save();
    $cambi = true;
}
if ($scrivi && $cambi) $modx->cacheManager->refresh(['system_settings' => []]);
echo $scrivi ? "== Fatto. Backup dei file: $bk (per --ripristina)\n" : "== Fine prova.\n";
echo "Prova dell'import: php /www/core/cron/retailtune-import.php --prova\n";
