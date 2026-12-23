<?php
/**
 * News nuova su anniazzurri.it, creata come BOZZA (non pubblicata): la redazione la rilegge e la pubblica dal pannello.
 *
 * Uso (in SSH sul cloud, dalla radice dell'archivio del repository):
 *   php extra/aa-news-aggiornamenti/nuova-news.php /www extra/aa-news-aggiornamenti/<news>.json             prova
 *   ... --scrivi                                                                                              crea
 *   php extra/aa-news-aggiornamenti/nuova-news.php /www --ripristina <backup>/ripristino.json [--scrivi]
 *
 * Dal JSON: campi della risorsa, contenuto (file in elementi/, con i link interni scritti [[~{{uri:<uri>}}]]), TV
 * (newsImage), immagine della news (in assets/img/news/) e cartella della galleria (copiata in assets/img/news/<id>/,
 * come per Bagnolo: la griglia è nel contenuto, con src /assets/img/news/[[*id]]/…). Template, genitore e impostazioni
 * dalla news modello; nessuna TV del modello copiata. Non sovrascrive mai un file esistente diverso.
 * Cache: la pagina nuova è una bozza, non compare negli elenchi: si svuota solo la mappa del contesto (alias nuovo).
 */
if (PHP_SAPI !== 'cli') exit(1);
$webroot = rtrim($argv[1] ?? '', '/');
$scrivi = in_array('--scrivi', $argv, true);
$iRip = array_search('--ripristina', $argv, true);
$fileRip = $iRip !== false ? ($argv[$iRip + 1] ?? '') : null;
$fileJ = $fileRip === null ? ($argv[2] ?? '') : '';
if (!is_file("$webroot/config.core.php") || ($fileRip === null && !is_file($fileJ))) {
    fwrite(STDERR, "Uso: php nuova-news.php /www <news>.json [--scrivi] | /www --ripristina <file> [--scrivi]\n"); exit(1);
}
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modTemplateVar};
$modx = modX::getInstance();
$modx->initialize('mgr');
$errori = 0;
$ferma = function (string $m) use (&$errori) { echo "  ! $m — FERMO\n"; $errori++; };

if ($fileRip !== null) {
    $R = json_decode((string) @file_get_contents($fileRip), true);
    if (!is_array($R)) { fwrite(STDERR, "Manifest non leggibile\n"); exit(1); }
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DI RIPRISTINO (aggiungere --scrivi)') . "\n";
    if (!empty($R['creata']) && ($p = $modx->getObject(modResource::class, (int) $R['creata']))) {
        echo "  - news {$R['creata']} /{$p->get('uri')} (con le sue TV)\n";
        if ($scrivi) $p->remove();
    }
    foreach (array_reverse($R['file_creati'] ?? []) as $rel) { echo "  - /$rel\n"; if ($scrivi) @unlink("$webroot/$rel"); }
    foreach (array_reverse($R['cartelle_create'] ?? []) as $rel) if ($scrivi) @rmdir("$webroot/$rel");
    if ($scrivi) { $modx->cacheManager->refresh(['context_settings' => ['contexts' => ['web']]]); echo "== Fatto.\n"; }
    exit(0);
}

$J = json_decode((string) file_get_contents($fileJ), true);
$base = dirname($fileJ);
$R = $J['risorsa'];
echo ($scrivi ? '== CREAZIONE DELLA BOZZA' : '== PROVA (aggiungere --scrivi)') . " — {$R['pagetitle']} su " . $modx->getOption('site_url') . "\n";
$modello = $modx->getObject(modResource::class, ['uri:IN' => [$J['modello_uri'], $J['modello_uri'] . '/'], 'deleted' => 0]);
if (!$modello) { $ferma("news modello /{$J['modello_uri']} non trovata"); exit(2); }
echo "  modello {$modello->get('id')} /{$modello->get('uri')} (template {$modello->get('template')}, genitore {$modello->get('parent')})\n";
if ($modx->getObject(modResource::class, ['parent' => $modello->get('parent'), 'alias' => $R['alias'], 'context_key' => 'web']))
    $ferma("alias {$R['alias']} già usato sotto lo stesso genitore");
foreach (['longtitle' => 50, 'description' => 155] as $k => $max) if (mb_strlen($R[$k]) > $max) $ferma("$k oltre $max caratteri");
// contenuto e link
$contenuto = preg_replace_callback('/\{\{uri:([^}]+)\}\}/', function ($m) use ($modx, $ferma) {
    $r = $modx->getObject(modResource::class, ['uri:IN' => [$m[1], $m[1] . '/'], 'published' => 1, 'deleted' => 0]);
    if (!$r) { $ferma("link a /{$m[1]}: pagina pubblicata non trovata"); return $m[0]; }
    return (string) $r->get('id');
}, (string) file_get_contents("$base/" . ltrim(preg_replace('#^extra/aa-news-aggiornamenti/#', '', $J['contenuto']), '/')));
if (preg_match('/\{\{|\[\[!|<h1/i', $contenuto)) $ferma('contenuto con segnaposto, chiamate non in cache o H1');
preg_match_all('/\[\[~(\d+)\]\]/', $contenuto, $ln);
foreach (['pagetitle', 'longtitle', 'alias', 'description', 'introtext'] as $k) echo "  $k: {$R[$k]}\n";
echo '  contenuto: ' . strlen($contenuto) . ' byte, ' . substr_count($contenuto, '<p>') . ' paragrafi; link: '
   . implode(', ', array_map(fn($i) => "$i /" . $modx->getObject(modResource::class, (int) $i)->get('uri'), $ln[1])) . "\n";
foreach ($J['tv'] as $n => $v) { if (!$modx->getObject(modTemplateVar::class, ['name' => $n])) $ferma("TV $n inesistente"); else echo "  TV $n = $v\n"; }
// file
$img = "$base/" . preg_replace('#^extra/aa-news-aggiornamenti/#', '', $J['immagine']);
$destImg = ltrim($J['tv']['newsImage'], '/');
$copie = [];
if (!is_file($img)) $ferma("immagine $img mancante");
elseif (is_file("$webroot/$destImg")) { if (md5_file($img) !== md5_file("$webroot/$destImg")) $ferma("/$destImg esiste con un contenuto diverso"); else echo "  = /$destImg già presente\n"; }
else { $copie[] = [$img, $destImg]; $d = getimagesize($img); echo "  + /$destImg ({$d[0]}×{$d[1]}, " . filesize($img) . " byte)\n"; }
$gal = "$base/" . preg_replace('#^extra/aa-news-aggiornamenti/#', '', $J['galleria']);
$foto = glob("$gal/*.{jpg,jpeg,png,webp}", GLOB_BRACE) ?: [];
if (!$foto) $ferma("galleria $gal vuota");
foreach ($foto as $f) {
    if (!str_contains($contenuto, '/' . basename($f) . '"')) $ferma('foto ' . basename($f) . ' non usata nel contenuto');
    $d = getimagesize($f); echo '  + /assets/img/news/<id>/' . basename($f) . " ({$d[0]}×{$d[1]}, " . filesize($f) . " byte)\n";
}
preg_match_all('#/assets/img/news/\[\[\*id\]\]/([^"]+)"#', $contenuto, $usate);
foreach ($usate[1] as $u) if (!is_file("$gal/$u")) $ferma("il contenuto usa $u, che non è nella galleria");
if ($errori) { echo "== $errori problemi: niente scritto.\n"; exit(2); }
if (!$scrivi) { echo "== Prova riuscita: con --scrivi la news nasce NON pubblicata.\n"; exit(0); }

$bk = rtrim((string) getenv('HOME'), '/') . '/backup-kos-seo-geo/' . date('Ymd-His') . '-news-' . substr($R['alias'], 0, 40);
if (!@mkdir($bk, 0775, true)) { echo "  ! backup non creato — FERMO\n"; exit(2); }
$rip = ['creata' => null, 'file_creati' => [], 'cartelle_create' => []];
$salva = fn() => file_put_contents("$bk/ripristino.json", json_encode($rip, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$campi = array_intersect_key($modello->toArray(), array_flip(['class_key', 'template', 'parent', 'context_key', 'content_type', 'cacheable', 'searchable', 'richtext', 'hidemenu', 'isfolder']));
$p = $modx->newObject($modello->get('class_key') ?: modResource::class);
$p->fromArray($campi + ['pagetitle' => $R['pagetitle'], 'longtitle' => $R['longtitle'], 'alias' => $R['alias'], 'description' => $R['description'],
    'introtext' => $R['introtext'], 'content' => $contenuto, 'published' => 0, 'publishedon' => 0, 'createdon' => time(), 'createdby' => 1]);
// l'editor visuale riscriverebbe la griglia della galleria e i commenti: spento sulla bozza (come per la galleria del Parkinson)
$p->set('richtext', 0);
if (!$p->save()) { echo "  ! salvataggio fallito — FERMO\n"; exit(2); }
$ID = (int) $p->get('id');
$rip['creata'] = $ID; $salva();
foreach ($J['tv'] as $n => $v) $p->setTVValue($n, $v);
foreach ($foto as $f) $copie[] = [$f, "assets/img/news/$ID/" . basename($f)];
foreach ($copie as [$da, $a]) {
    $dir = dirname("$webroot/$a");
    if (!is_dir($dir)) { mkdir($dir, 0775, true); $rip['cartelle_create'][] = dirname($a); }
    if (is_file("$webroot/$a")) { echo "  = /$a già presente, non sovrascritto\n"; continue; }
    copy($da, "$webroot/$a"); @chmod("$webroot/$a", 0644);
    $rip['file_creati'][] = $a; $salva();
    echo "  + /$a\n";
}
$modx->cacheManager->refresh(['context_settings' => ['contexts' => ['web']]]);
echo "  + bozza $ID /{$p->get('uri')} (non pubblicata, editor visuale spento)\n";
echo "== Anteprima dal pannello: risorsa $ID. Ripristino: php extra/aa-news-aggiornamenti/nuova-news.php /www --ripristina $bk/ripristino.json --scrivi\n";
exit(0);
