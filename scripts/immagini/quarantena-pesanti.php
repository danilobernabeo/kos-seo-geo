<?php
/**
 * quarantena-pesanti.php — immagini oltre una soglia (predefinita 200.000 byte) che nessun contenuto del sito cita:
 * prova (elenco), spostamento in quarantena fuori dal webroot, ripristino. Facoltativo, dopo l'11/12 (piano interno).
 *
 * Uso (sul cloud, dalla cartella del pacchetto):
 *   php scripts/immagini/quarantena-pesanti.php /www                          prova: candidati, esclusi e motivo
 *   php scripts/immagini/quarantena-pesanti.php /www --usate=<file>           + URL di immagini viste dalle pagine (uno per riga)
 *   php scripts/immagini/quarantena-pesanti.php /www --soglia=200000 --escludi=assets/img/strutture/,assets/doc/
 *   php scripts/immagini/quarantena-pesanti.php /www --scrivi                 sposta i candidati in ~/quarantena-immagini-<data>/
 *   php scripts/immagini/quarantena-pesanti.php /www --ripristina=<cartella> --scrivi
 *
 * «Citata» = il nome del file (senza cartella, senza distinzione di maiuscole) compare in: contenuti e campi testuali
 * delle risorse (anche non pubblicate e cestinate), valori delle TV, chunk, template, snippet, plugin, impostazioni di
 * sistema e di contesto; nei file di testo del webroot (css, js, html, json, xml, txt, php fuori dal core); nell'elenco
 * --usate (immagini viste dalle pagine, es. dal controllo dei pesi). Le varianti in assets/cache-img/ seguono
 * l'originale: si spostano con lui; quelle senza originale sono candidate a sé.
 * Escluse per costruzione le cartelle lette dagli snippet per elenco di file (gallerie delle strutture, documenti):
 * lì il nome non compare nel database. Il nome corto (es. «01.jpg») vale come citato solo con la sua cartella.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$pos = []; $opt = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
$web = rtrim($pos[0] ?? '', '/');
if (!is_file("$web/config.core.php")) { fwrite(STDERR, "Uso: php quarantena-pesanti.php /www [--scrivi] [--ripristina=<dir>]\n"); exit(1); }
$scrivi = isset($opt['scrivi']);

// --- Ripristino ---------------------------------------------------------------------------------------------------
if (isset($opt['ripristina'])) {
    $dir = rtrim((string) $opt['ripristina'], '/');
    $man = json_decode((string) @file_get_contents("$dir/manifesto.json"), true);
    if (!is_array($man)) { fwrite(STDERR, "Manifesto mancante in $dir\n"); exit(1); }
    $ok = 0; $ko = 0;
    foreach ($man['file'] as $rel) {
        $src = "$dir/file/$rel"; $dst = "$web/$rel";
        if (!is_file($src)) { echo "  manca in quarantena: $rel\n"; $ko++; continue; }
        if (is_file($dst)) { echo "  già presente, salto: $rel\n"; $ko++; continue; }
        if ($scrivi) { @mkdir(dirname($dst), 0755, true); if (!rename($src, $dst)) { echo "  ERRORE $rel\n"; $ko++; continue; } }
        $ok++;
    }
    echo ($scrivi ? "Ripristinati" : "Da ripristinare (prova)") . ": $ok; saltati: $ko\n";
    exit($ko ? 1 : 0);
}

$soglia = (int) ($opt['soglia'] ?? 200000);
$escludi = array_filter(array_map('trim', explode(',', (string) ($opt['escludi'] ?? 'assets/img/strutture/,assets/doc/,assets/components/,manager/,core/,connectors/'))));
$radici = ['assets', 'dist'];
$estImg = '~\.(jpe?g|png|gif|webp|avif|svg|bmp|tiff?)$~i';

// --- 1. Testo in cui cercare -----------------------------------------------------------------------------------------
require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
$modx = \MODX\Revolution\modX::getInstance();
$modx->initialize('mgr');
$testo = '';
$tab = fn(string $c) => $modx->getTableName($c);
$query = [
    'SELECT CONCAT_WS(" ", pagetitle, longtitle, description, introtext, content, properties) FROM ' . $tab(\MODX\Revolution\modResource::class),
    'SELECT value FROM ' . $tab(\MODX\Revolution\modTemplateVarResource::class),
    'SELECT CONCAT_WS(" ", default_text, elements, output_properties) FROM ' . $tab(\MODX\Revolution\modTemplateVar::class),
    'SELECT CONCAT_WS(" ", snippet, properties) FROM ' . $tab(\MODX\Revolution\modChunk::class),
    'SELECT CONCAT_WS(" ", content, properties) FROM ' . $tab(\MODX\Revolution\modTemplate::class),
    'SELECT snippet FROM ' . $tab(\MODX\Revolution\modSnippet::class),
    'SELECT plugincode FROM ' . $tab(\MODX\Revolution\modPlugin::class),
    'SELECT value FROM ' . $tab(\MODX\Revolution\modSystemSetting::class),
    'SELECT value FROM ' . $tab(\MODX\Revolution\modContextSetting::class),
];
foreach ($query as $q) {
    $st = $modx->query($q);
    if (!$st) { fwrite(STDERR, "Query non riuscita: $q\n"); exit(1); }
    while (($v = $st->fetchColumn()) !== false) $testo .= "\n" . (string) $v;
}
$byteDb = strlen($testo);
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($web, FilesystemIterator::SKIP_DOTS));
$nTesto = 0;
foreach ($it as $f) {
    $rel = substr($f->getPathname(), strlen($web) + 1);
    if (preg_match('~^(core|manager|connectors|setup)/|/cache/|^assets/cache-img/~', $rel)) continue;
    if (!preg_match('~\.(css|js|mjs|html?|json|xml|txt|php|tpl|svg|webmanifest)$~i', $rel) || $f->getSize() > 5_000_000) continue;
    $testo .= "\n" . (string) @file_get_contents($f->getPathname()); $nTesto++;
}
if (isset($opt['usate'])) $testo .= "\n" . (string) @file_get_contents((string) $opt['usate']);
$testo = strtolower(rawurldecode($testo));
echo "Testo esaminato: " . round($byteDb / 1e6, 1) . " MB dal database, $nTesto file di testo" . (isset($opt['usate']) ? ', elenco --usate' : '') . "\n";

// --- 2. Immagini pesanti --------------------------------------------------------------------------------------------
$citata = function (string $rel) use ($testo): bool {
    $nome = strtolower(basename($rel));
    $senzaEst = preg_replace('~\.[a-z0-9]+$~', '', $nome);
    if (strlen($senzaEst) <= 4) return str_contains($testo, strtolower(dirname($rel)) . '/' . $nome); // 01.jpg, bg.png: serve la cartella
    return str_contains($testo, $nome);
};
$originaleDi = function (string $rel) use ($web): ?string {           // assets/cache-img/img/x/foo-800.webp → assets/img/x/foo.*
    if (!preg_match('~^assets/cache-img/(.+)/([^/]+?)-\d+\.webp$~i', $rel, $m)) return null;
    foreach (glob("$web/assets/{$m[1]}/{$m[2]}.*") ?: [] as $g) if (preg_match('~\.(jpe?g|png)$~i', $g)) return substr($g, strlen($web) + 1);
    return '';
};
$cand = []; $esclusi = []; $citate = 0; $tot = 0;
foreach ($radici as $r) {
    if (!is_dir("$web/$r")) continue;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$web/$r", FilesystemIterator::SKIP_DOTS)) as $f) {
        $rel = substr($f->getPathname(), strlen($web) + 1);
        if (!preg_match($estImg, $rel) || $f->getSize() <= $soglia) continue;
        $tot++;
        if (str_contains($rel, '/vendor/')) { $esclusi['/vendor/'] = ($esclusi['/vendor/'] ?? 0) + 1; continue; } // librerie: nomi composti dal codice
        foreach ($escludi as $e) if (str_starts_with($rel, $e)) { $esclusi[$e] = ($esclusi[$e] ?? 0) + 1; continue 2; }
        $orig = $originaleDi($rel);
        if ($orig) foreach ($escludi as $e) if (str_starts_with($orig, $e)) { $esclusi[$e . ' (varianti)'] = ($esclusi[$e . ' (varianti)'] ?? 0) + 1; continue 2; }
        if ($orig) { if ($citata($orig)) { $citate++; continue; } }      // variante di un originale citato
        elseif ($orig === null && $citata($rel)) { $citate++; continue; }
        $cand[$rel] = $f->getSize();
    }
}
// Varianti in cache degli originali candidati (di ogni peso): si spostano insieme
foreach (array_keys($cand) as $rel) {
    if (str_starts_with($rel, 'assets/cache-img/')) continue;
    $base = preg_replace('~^assets/~', '', preg_replace('~\.[a-z0-9]+$~i', '', $rel));
    foreach (glob("$web/assets/cache-img/$base-*.webp") ?: [] as $g) $cand[substr($g, strlen($web) + 1)] ??= filesize($g);
}
ksort($cand);
printf("Immagini oltre %d byte: %d; citate: %d; escluse per cartella: %s; candidate: %d (%.1f MB)\n", $soglia, $tot, $citate,
    json_encode($esclusi, JSON_UNESCAPED_SLASHES), count($cand), array_sum($cand) / 1e6);
$perDir = [];
foreach ($cand as $rel => $b) { $d = dirname($rel); $perDir[$d][0] = ($perDir[$d][0] ?? 0) + 1; $perDir[$d][1] = ($perDir[$d][1] ?? 0) + $b; }
arsort($perDir);
echo "== Per cartella\n";
foreach ($perDir as $d => [$n, $b]) printf("  %4d  %7.1f MB  %s\n", $n, $b / 1e6, $d);
$elenco = getenv('HOME') . '/quarantena-candidate-' . date('Ymd') . '.txt';
file_put_contents($elenco, implode("\n", array_map(fn($r, $b) => "$b\t$r", array_keys($cand), $cand)) . "\n");
echo "Elenco completo: $elenco\n";

if (!$scrivi) { echo "Prova: nessun file spostato. Rilancia con --scrivi dopo aver controllato l'elenco.\n"; exit(0); }

// --- 3. Spostamento ------------------------------------------------------------------------------------------------
$q = getenv('HOME') . '/quarantena-immagini-' . date('Ymd-His');
@mkdir("$q/file", 0700, true);
$spostati = [];
foreach (array_keys($cand) as $rel) {
    $dst = "$q/file/$rel";
    @mkdir(dirname($dst), 0700, true);
    if (rename("$web/$rel", $dst)) $spostati[] = $rel; else echo "  ERRORE $rel\n";
}
file_put_contents("$q/manifesto.json", json_encode(['data' => date('c'), 'webroot' => $web, 'soglia' => $soglia, 'file' => $spostati], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
printf("Spostati %d file in %s\nRipristino: php scripts/immagini/quarantena-pesanti.php %s --ripristina=%s --scrivi\n", count($spostati), $q, $web, $q);
