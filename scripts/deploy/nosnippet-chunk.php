<?php
/**
 * nosnippet-chunk.php — aggiunge data-nosnippet agli elementi esterni di menu e piè di pagina nei chunk che stanno nel
 * DATABASE (non statici), applicato al contenuto attuale (linea C ricerca, 10/12). Oggi serve per `menu-corpo` di
 * kosgroup.com: il corpo del menu spostato dal chunk `menu` da kos-menu-in-cache.php (1/12), diverso dalla baseline.
 * Gli altri chunk di menu e piè di pagina passano da installa-elementi.php (pacchetti *-nosnippet-menu).
 *
 *   php scripts/deploy/nosnippet-chunk.php /www --chunk=menu-corpo [--scrivi]
 *   php scripts/deploy/nosnippet-chunk.php /www --ripristina=<cartella backup> --scrivi
 * Ogni ancora deve comparire una volta sola; se l'attributo c'è già, l'ancora si salta. Backup in
 * ~/backup-kos-seo-geo/<data>-nosnippet/, cache delle risorse svuotata dopo la scrittura.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$ANCORE = [
    'menu-corpo' => ['<div id="menu-mobile"', '<div id="topbar"', '<header class="header-area"'],
    'menu' => ['<div id="menu-mobile"', '<div id="topbar"', '<header class="header-area"'],
];
$opt = []; $pos = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
$web = rtrim((string) ($pos[0] ?? ''), '/');
if ($web === '' || !is_file("$web/config.core.php")) { fwrite(STDERR, "Uso: php nosnippet-chunk.php /www --chunk=<nome> [--scrivi] | --ripristina=<dir> --scrivi\n"); exit(1); }
require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modChunk};
$modx = modX::getInstance();
$modx->initialize('mgr');
$scrivi = isset($opt['scrivi']);
$casa = (string) (getenv('HOME') ?: '');
echo ($scrivi ? '== SCRITTURA' : '== PROVA (aggiungere --scrivi)') . "\n";

if (isset($opt['ripristina'])) {
    $dir = rtrim((string) $opt['ripristina'], '/');
    foreach (glob("$dir/*.html") ?: [] as $f) {
        $nome = basename($f, '.html');
        $c = $modx->getObject(modChunk::class, ['name' => $nome]);
        if (!$c) { echo "  ! $nome non c'è\n"; continue; }
        echo "  ~ $nome dal backup\n";
        if ($scrivi) { $c->set('snippet', (string) file_get_contents($f)); $c->save(); }
    }
    if ($scrivi) $modx->cacheManager->refresh();
    exit(0);
}
$nome = (string) ($opt['chunk'] ?? '');
if (!isset($ANCORE[$nome])) { fwrite(STDERR, "FERMO: chunk non previsto (" . implode(', ', array_keys($ANCORE)) . ")\n"); exit(1); }
$c = $modx->getObject(modChunk::class, ['name' => $nome]);
if (!$c) { fwrite(STDERR, "FERMO: chunk $nome non trovato\n"); exit(1); }
if ((int) $c->get('static') === 1) { fwrite(STDERR, "FERMO: $nome è statico: si modifica il file nel repository\n"); exit(1); }
$prima = (string) $c->get('snippet');
$dopo = $prima;
foreach ($ANCORE[$nome] as $a) {
    $con = preg_replace('/^<(\w+) /', '<$1 data-nosnippet ', $a);
    if (strpos($dopo, $con) !== false) { echo "  = $a: già con data-nosnippet\n"; continue; }
    $n = substr_count($dopo, $a);
    if ($n !== 1) { fwrite(STDERR, "FERMO: «{$a}» compare $n volte in $nome\n"); exit(1); }
    $dopo = str_replace($a, $con, $dopo);
    echo "  + $a\n";
}
if ($dopo === $prima) { echo "  = $nome già aggiornato\n"; exit(0); }
if (!$scrivi) exit(0);
$dir = "$casa/backup-kos-seo-geo/" . date('Ymd-His') . '-nosnippet';
if (!is_dir($dir) && !mkdir($dir, 0700, true)) { fwrite(STDERR, "FERMO: non riesco a creare $dir\n"); exit(1); }
file_put_contents("$dir/$nome.html", $prima);
$c->set('snippet', $dopo);
$c->save();
$modx->cacheManager->refresh();
echo "  scritto; ripristino: php scripts/deploy/nosnippet-chunk.php /www --ripristina=$dir --scrivi\n";
