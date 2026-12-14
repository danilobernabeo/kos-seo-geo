<?php
/**
 * Galleria di una news di anniazzurri.it (snippet NewsGallery: assets/img/news/<id>/ con alt.txt).
 * Copia le foto di una cartella del pacchetto nella cartella della news, con backup e ripristino;
 * svuota la cache della sola news.
 * Uso: php galleria.php /www --uri=<uri della news> --da=<cartella del pacchetto> [--scrivi]
 *      php galleria.php /www --ripristina=<cartella backup> [--scrivi]
 */
$opt = []; $pos = [];
foreach (array_slice($argv, 1) as $a) { if (preg_match('/^--([a-z]+)(?:=(.*))?$/', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a; }
$scrivi = isset($opt['scrivi']);
$webroot = rtrim($pos[0] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php galleria.php /www --uri=<uri> --da=<cartella> [--scrivi]\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource};
$modx = modX::getInstance();
$modx->initialize('mgr');
$svuota = function (int $id): int { $n = 0; foreach (array_unique(array_merge(glob(MODX_CORE_PATH . "cache/*/*/resources/$id.cache.php") ?: [], glob(MODX_CORE_PATH . "cache/*/resources/$id.cache.php") ?: [])) as $f) if (@unlink($f)) $n++; return $n; };
$copia = function (string $da, string $a): void { @mkdir($a, 0755, true); foreach (glob("$da/*") as $f) if (is_file($f)) copy($f, "$a/" . basename($f)); };

if (isset($opt['ripristina'])) {
    $bk = rtrim((string) $opt['ripristina'], '/'); $info = json_decode((string) @file_get_contents("$bk/ripristino.json"), true);
    if (!$info) { echo "Backup non leggibile: $bk\n"; exit(1); }
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DEL RIPRISTINO') . " della cartella {$info['cartella']}\n";
    if (!$scrivi) exit(0);
    foreach (glob($info['cartella'] . '/*') ?: [] as $f) @unlink($f);
    if ($info['esisteva']) $copia("$bk/prima", $info['cartella']); else @rmdir($info['cartella']);
    echo "== Ripristinato. Cache svuotata: " . $svuota((int) $info['id']) . " file\n"; exit(0);
}

$uri = trim((string) ($opt['uri'] ?? ''), '/'); $da = rtrim((string) ($opt['da'] ?? ''), '/');
$r = $uri !== '' ? $modx->getObject(modResource::class, ['uri' => $uri, 'context_key' => 'web']) : null;
if (!$r) { echo "News non trovata: $uri\n"; exit(1); }
if (!is_dir($da)) { echo "Cartella del pacchetto non trovata: $da\n"; exit(1); }
$id = (int) $r->get('id');
$rif = $modx->getObject(modResource::class, 480);
echo ($scrivi ? '== SCRITTURA' : '== PROVA (aggiungere --scrivi)') . " — galleria della news $id /$uri «{$r->get('pagetitle')}»\n";
echo "   template {$r->get('template')}" . ($rif ? " (news di Bagnolo, 480: template {$rif->get('template')})" : '') . ($r->get('published') ? ', pubblicata' : ', NON pubblicata') . "\n";
if ($rif && $rif->get('template') != $r->get('template')) echo "   ATTENZIONE: template diverso da quello della news di Bagnolo, la galleria potrebbe non comparire\n";
$cartella = MODX_BASE_PATH . "assets/img/news/$id";
$esiste = is_dir($cartella);
echo "   cartella assets/img/news/$id: " . ($esiste ? 'esiste già (' . count(glob("$cartella/*")) . ' file, va in backup e viene sostituita)' : 'nuova') . "\n";
$foto = array_values(array_filter(glob("$da/*"), fn($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f)));
natsort($foto);
$alt = [];
foreach (is_file("$da/alt.txt") ? file("$da/alt.txt", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $l) if ($l[0] !== '#' && str_contains($l, '|')) { [$f, $t] = array_map('trim', explode('|', $l, 2)); $alt[$f] = $t; }
foreach ($foto as $f) { $s = getimagesize($f); echo "   + " . basename($f) . " {$s[0]}×{$s[1]}, " . round(filesize($f) / 1024) . " KB — " . ($alt[basename($f)] ?? 'SENZA ALT') . "\n"; }
if (!$scrivi) exit(0);

$bk = rtrim((string) (getenv('HOME') ?: sys_get_temp_dir()), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . "-news-galleria-$id";
@mkdir("$bk/prima", 0700, true);
if ($esiste) $copia($cartella, "$bk/prima");
file_put_contents("$bk/ripristino.json", json_encode(['id' => $id, 'cartella' => $cartella, 'esisteva' => $esiste], JSON_UNESCAPED_SLASHES));
if ($esiste) foreach (glob("$cartella/*") as $f) @unlink($f);
$copia($da, $cartella);
echo "== Galleria scritta. Cache svuotata: " . $svuota($id) . " file (solo la news)\n";
echo "== Ripristino: php extra/aa-news-aggiornamenti/galleria.php /www --ripristina=$bk --scrivi\n";
