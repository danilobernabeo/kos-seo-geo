<?php
/**
 * allegati.php — documenti scaricabili delle residenze di anniazzurri.it (lavoro extra aa-allegati-residenze).
 *
 * La tabella «Documenti» delle schede è generata dallo snippet docList dai file della cartella
 * /assets/doc/strutture/<alias>/ (ordine alfabetico, nome del file = testo della riga): aggiungere o togliere un
 * documento vuol dire aggiungere o togliere un file. Lo script lo fa con prova, backup e ripristino, e svuota la cache
 * della sola scheda.
 *
 *   php extra/aa-allegati-residenze/allegati.php /www --cartella=<alias> [--aggiungi=<file sul server> --nome=<nome.pdf>]
 *       [--togli='<nome1.pdf>|<nome2.pdf>'] [--scrivi]
 *   php extra/aa-allegati-residenze/allegati.php /www --ripristina <backup>/ripristino.json [--scrivi]
 *
 * Il file tolto non si cancella: va nella cartella di backup, da cui il ripristino lo rimette.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$opt = []; $pos = [];
$args = array_slice($argv, 1);
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--ripristina') { $opt['ripristina'] = $args[++$i] ?? ''; continue; }
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $args[$i], $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $args[$i];
}
$scrivi = isset($opt['scrivi']);
$webroot = rtrim($pos[0] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php allegati.php /www --cartella=<alias> ...\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource};
$modx = modX::getInstance();
$modx->initialize('mgr');

$svuota = function (string $alias) use ($modx): string {
    $r = $modx->getObject(modResource::class, ['alias' => $alias, 'context_key' => 'web', 'deleted' => 0]);
    if (!$r) return "risorsa con alias $alias non trovata: cache non svuotata";
    $modx->cacheManager->delete($r->getCacheKey((string) $r->get('context_key')), [xPDO\xPDO::OPT_CACHE_KEY => $modx->getOption('cache_resource_key', null, 'resource')]);
    return "cache della scheda {$r->get('id')} /{$r->get('uri')} svuotata";
};

if (isset($opt['ripristina'])) {
    $R = json_decode((string) @file_get_contents((string) $opt['ripristina']), true);
    if (!is_array($R)) { fwrite(STDERR, "Manifest non leggibile\n"); exit(1); }
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DI RIPRISTINO (aggiungere --scrivi)') . " — {$R['cartella']}\n";
    foreach ($R['aggiunti'] as $f) { echo "  - $f\n"; if ($scrivi) @unlink("$webroot/{$R['cartella']}/$f"); }
    foreach ($R['tolti'] as $f) { echo "  + $f\n"; if ($scrivi) copy(dirname((string) $opt['ripristina']) . '/' . $f, "$webroot/{$R['cartella']}/$f"); }
    if ($scrivi) echo '== ' . $svuota(basename($R['cartella'])) . "\n";
    exit(0);
}

$alias = (string) ($opt['cartella'] ?? '');
if (!preg_match('/^[a-z0-9-]+$/', $alias)) { fwrite(STDERR, "--cartella=<alias della residenza> obbligatorio\n"); exit(1); }
$rel = "assets/doc/strutture/$alias";
$dir = "$webroot/$rel";
echo ($scrivi ? '== APPLICAZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . " — /$rel su " . $modx->getOption('site_url') . "\n";
if (!is_dir($dir)) { echo "  ! cartella /$rel non trovata — FERMO\n"; exit(2); }
$errori = 0;
$ferma = function (string $m) use (&$errori) { echo "  ! $m — FERMO\n"; $errori++; };

$togli = array_values(array_filter(array_map('trim', explode('|', (string) ($opt['togli'] ?? '')))));
$aggiungi = is_string($opt['aggiungi'] ?? null) ? $opt['aggiungi'] : '';
$nome = is_string($opt['nome'] ?? null) ? $opt['nome'] : ($aggiungi !== '' ? basename($aggiungi) : '');
if ($aggiungi !== '') {
    if (!is_file($aggiungi)) $ferma("file da aggiungere $aggiungi non trovato");
    elseif (strtolower(pathinfo($nome, PATHINFO_EXTENSION)) !== 'pdf' || file_get_contents($aggiungi, false, null, 0, 5) !== '%PDF-') $ferma("$nome: atteso un PDF");
    if (str_contains($nome, '/') || $nome === '' || $nome[0] === '.') $ferma("nome non valido: $nome");
}

$elenco = array_values(array_filter(scandir($dir) ?: [], fn($f) => $f[0] !== '.' && is_file("$dir/$f")));
natcasesort($elenco);
echo "  oggi " . count($elenco) . " documenti\n";
foreach ($togli as $f) if (!in_array($f, $elenco, true)) {
    echo "  = $f: già assente\n";
}
$sostituisci = false;
if ($aggiungi !== '' && in_array($nome, $elenco, true)) {
    if (md5_file("$dir/$nome") === md5_file($aggiungi)) { echo "  = $nome: già presente e uguale\n"; $aggiungi = ''; }
    else { $sostituisci = true; }
}
$dopo = array_values(array_diff($elenco, $togli));
if ($aggiungi !== '' && !$sostituisci) $dopo[] = $nome;
natcasesort($dopo);
foreach ($dopo as $f) {
    $segno = ($f === $nome && $aggiungi !== '') ? ($sostituisci ? '~' : '+') : '=';
    echo "  $segno $f" . ($segno !== '=' ? ' (' . round(filesize($aggiungi) / 1024) . ' KB)' : '') . "\n";
}
foreach ($togli as $f) if (in_array($f, $elenco, true)) echo "  - $f\n";
echo '  dopo: ' . count($dopo) . " documenti\n";

if ($errori) { echo "== $errori problemi: niente scritto.\n"; exit(2); }
$tolti = array_values(array_intersect($togli, $elenco));
if (!$tolti && $aggiungi === '') { echo "== Niente da fare.\n"; exit(0); }
if (!$scrivi) { echo "== Prova riuscita. Rilanciare con --scrivi.\n"; exit(0); }

$bk = rtrim((string) (getenv('HOME') ?: sys_get_temp_dir()), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . "-allegati-$alias";
mkdir($bk, 0700, true);
$man = ['cartella' => $rel, 'aggiunti' => [], 'tolti' => []];
if ($sostituisci) { copy("$dir/$nome", "$bk/$nome"); $man['tolti'][] = $nome; }
foreach ($tolti as $f) { if (!rename("$dir/$f", "$bk/$f")) { echo "  ! spostamento fallito: $f\n"; exit(2); } $man['tolti'][] = $f; }
if ($aggiungi !== '') {
    if (!copy($aggiungi, "$dir/$nome")) { echo "  ! copia fallita: $nome\n"; exit(2); }
    @chmod("$dir/$nome", 0644);
    if (!$sostituisci) $man['aggiunti'][] = $nome;
}
file_put_contents("$bk/ripristino.json", json_encode($man, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo '== Scritto; ' . $svuota($alias) . ".\n== Ripristino: php extra/aa-allegati-residenze/allegati.php $webroot --ripristina $bk/ripristino.json --scrivi\n";
