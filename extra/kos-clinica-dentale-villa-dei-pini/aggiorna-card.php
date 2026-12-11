<?php
/**
 * aggiorna-card.php — immagine della card della Clinica Dentale Villa dei Pini negli elenchi (/it/strutture/cliniche-dentali,
 * /it/centri e ovunque compaia /assets/img/strutture/clinica-dentale-villa-dei-pini.jpg), lavoro extra
 * kos-clinica-dentale-villa-dei-pini, richiesta di Danilo dell'11/12: la prima foto della galleria (Ingresso C), ritagliata
 * quadrata 500×500 come le card delle altre cliniche (files/assets/img/strutture/clinica-dentale-villa-dei-pini.jpg).
 *
 *   php extra/kos-clinica-dentale-villa-dei-pini/aggiorna-card.php /www              prova
 *   php extra/kos-clinica-dentale-villa-dei-pini/aggiorna-card.php /www --scrivi
 *   php extra/kos-clinica-dentale-villa-dei-pini/aggiorna-card.php /www --ripristina <backup>/ripristino.json [--scrivi]
 *
 * Sostituisce il file (backup del precedente), crea le varianti WebP con la libreria comune KosSeoGeo\Immagini (senza,
 * il filtro delle immagini non avvolge la card in <picture>) e svuota la cache delle sole pagine che la mostrano.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$DIR = __DIR__;
$opt = []; $pos = [];
$args = array_slice($argv, 1);
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--ripristina') { $opt['ripristina'] = $args[++$i] ?? ''; continue; }
    if (preg_match('/^--([a-z-]+)$/', $args[$i], $m)) $opt[$m[1]] = true; else $pos[] = $args[$i];
}
$scrivi = isset($opt['scrivi']);
$webroot = rtrim($pos[0] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php aggiorna-card.php /www [--scrivi]\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\modX;
$modx = modX::getInstance();
$modx->initialize('mgr');

$REL = 'assets/img/strutture/clinica-dentale-villa-dei-pini.jpg';
$SRC = "$DIR/files/$REL";
$dest = "$webroot/$REL";

$varianti = function () use ($modx, $dest): string {
    $lib = MODX_CORE_PATH . 'components/kosseogeo/Immagini.php';
    if (!is_file($lib)) return 'libreria Immagini non installata: niente varianti WebP';
    require_once $lib;
    $imv = new \KosSeoGeo\Immagini(MODX_BASE_PATH, ['solo_webp' => (string) $modx->getOption('kosseogeo.img_solo_webp', null, '0') === '1']);
    @touch($dest, time() - 1);   // data nuova: il filtro WebP rilegge le varianti
    return 'varianti WebP: ' . implode(', ', array_map(fn($x) => $x['w'], $imv->varianti($dest, true)));
};
// cache delle sole pagine che mostrano la card (come extra/kos-schede-aggiornamenti/aggiorna.php)
$svuota = function () use ($REL): int {
    $n = 0;
    foreach (array_unique(array_merge(glob(MODX_CORE_PATH . 'cache/*/*/resources/*.cache.php') ?: [], glob(MODX_CORE_PATH . 'cache/*/resources/*.cache.php') ?: [])) as $f)
        if (str_contains((string) @file_get_contents($f), basename($REL))) { @unlink($f); $n++; }
    return $n;
};

if (isset($opt['ripristina'])) {
    $R = json_decode((string) @file_get_contents((string) $opt['ripristina']), true);
    if (!is_array($R) || !is_file($R['backup'] ?? '')) { fwrite(STDERR, "Manifest o backup non leggibili\n"); exit(1); }
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DI RIPRISTINO (aggiungere --scrivi)') . ": /$REL dal backup ({$R['backup']})\n";
    if (!$scrivi) exit(0);
    copy($R['backup'], $dest);
    echo '  ' . $varianti() . "\n  cache svuotata in " . $svuota() . " pagine\n== Fatto.\n";
    exit(0);
}

echo ($scrivi ? '== APPLICAZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . ' — card della Clinica Dentale Villa dei Pini su ' . $modx->getOption('site_url') . "\n";
if (!is_file($SRC)) { echo "  ! sorgente del pacchetto assente: files/$REL — FERMO\n"; exit(2); }
[$w, $h] = getimagesize($SRC);
echo "  nuova:  {$w}×{$h}, " . filesize($SRC) . " byte (Ingresso C, dalla foto 01 della galleria)\n";
if (is_file($dest)) {
    [$w0, $h0] = getimagesize($dest);
    echo "  attuale: {$w0}×{$h0}, " . filesize($dest) . ' byte, ' . date('d/m/Y H:i', filemtime($dest)) . "\n";
    if (md5_file($dest) === md5_file($SRC)) { echo "== Già aggiornata.\n"; exit(0); }
} else echo "  attuale: assente\n";
$pagine = 0;
foreach (array_unique(array_merge(glob(MODX_CORE_PATH . 'cache/*/*/resources/*.cache.php') ?: [], glob(MODX_CORE_PATH . 'cache/*/resources/*.cache.php') ?: [])) as $f)
    if (str_contains((string) @file_get_contents($f), basename($REL))) $pagine++;
echo "  pagine in cache che la mostrano: $pagine (se ne svuota solo la cache)\n";
if (!$scrivi) { echo "== Prova riuscita. Rilanciare con --scrivi.\n"; exit(0); }

$bk = rtrim((string) (getenv('HOME') ?: $DIR), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . '-card-clinica-dentale';
mkdir($bk, 0700, true);
$R = ['rel' => $REL, 'backup' => is_file($dest) ? "$bk/" . basename($REL) : ''];
if ($R['backup']) copy($dest, $R['backup']);
file_put_contents("$bk/ripristino.json", json_encode($R, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
$tmp = "$dest.tmp-" . getmypid();
copy($SRC, $tmp); chmod($tmp, 0644); rename($tmp, $dest);
echo "  ~ /$REL sostituita\n  " . $varianti() . "\n  cache svuotata in " . $svuota() . " pagine\n";
echo "== Fatto. Ripristino: php extra/kos-clinica-dentale-villa-dei-pini/aggiorna-card.php $webroot --ripristina $bk/ripristino.json --scrivi\n";
