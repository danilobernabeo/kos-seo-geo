<?php
/**
 * esporta-stato.php — SOLA LETTURA: fotografia di anniazzurri.it per il lavoro extra aa-lavora-con-noi.
 * Non modifica nulla.
 *
 * Uso (SSH su aa-prod o aa-stage, dalla cartella dell'archivio del repository):
 *   php extra/aa-lavora-con-noi/esporta-stato.php /www
 * Scrive ~/aa-lcn-stato-<host>-<data>.tar con:
 *   stato.json        pagine OSS e /lavora-con-noi (campi, TV, contenuto), pagine regione/provincia, strutture
 *                     (template rsa e centro-diurno: str.*, regione, immagine, madre e nonna), impostazioni aa.*,
 *                     template e chunk richiamati
 *   chunk/<nome>.html chunk richiamati dalle pagine OSS e da /lavora-con-noi (versione nel database o nel file statico)
 *   file/...          /js/mappa-oss-engine.js e i CSS del sito che le pagine caricano
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR, "Solo da riga di comando.\n"); exit(1); }
$webroot = rtrim($argv[1] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php esporta-stato.php /www\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modTemplate, modChunk, modTemplateVar, modTemplateVarResource, modSystemSetting};
$modx = modX::getInstance();
$modx->initialize('mgr');

$host = parse_url((string) $modx->getOption('site_url'), PHP_URL_HOST) ?: 'sito';
$out = rtrim((string) (getenv('HOME') ?: '.'), '/') . "/aa-lcn-stato-$host-" . date('Ymd-His');
mkdir("$out/chunk", 0775, true);
mkdir("$out/file", 0775, true);

$tplNome = [];
foreach ($modx->getIterator(modTemplate::class) as $t) $tplNome[(int) $t->get('id')] = $t->get('templatename');
$tvNome = [];
foreach ($modx->getIterator(modTemplateVar::class) as $t) $tvNome[(int) $t->get('id')] = $t->get('name');
$tvDi = function (int $id) use ($modx, $tvNome): array {
    $v = [];
    foreach ($modx->getIterator(modTemplateVarResource::class, ['contentid' => $id]) as $x)
        if ((string) $x->get('value') !== '') $v[$tvNome[(int) $x->get('tmplvarid')] ?? $x->get('tmplvarid')] = $x->get('value');
    ksort($v);
    return $v;
};
$base = fn(modResource $r) => [
    'id' => (int) $r->get('id'), 'parent' => (int) $r->get('parent'), 'template' => $tplNome[(int) $r->get('template')] ?? (string) $r->get('template'),
    'published' => (int) $r->get('published'), 'deleted' => (int) $r->get('deleted'), 'searchable' => (int) $r->get('searchable'),
    'hidemenu' => (int) $r->get('hidemenu'), 'cacheable' => (int) $r->get('cacheable'), 'menuindex' => (int) $r->get('menuindex'),
    'pagetitle' => $r->get('pagetitle'), 'longtitle' => $r->get('longtitle'), 'menutitle' => $r->get('menutitle'),
    'description' => $r->get('description'), 'introtext' => $r->get('introtext'), 'alias' => $r->get('alias'), 'uri' => $r->get('uri'),
    'editedon' => $r->get('editedon'),
];
$tplId = fn(array $nomi) => array_keys(array_filter($tplNome, fn($n) => in_array($n, $nomi, true)));

$S = ['host' => $host, 'data' => date('c'), 'pagine' => [], 'territorio' => [], 'strutture' => [], 'impostazioni' => [], 'template' => []];

// pagine OSS (template oss-landing) e /lavora-con-noi, con contenuto e TV
$pagine = $modx->getCollection(modResource::class, ['template:IN' => $tplId(['oss-landing', 'recruiting'])]);
foreach (['lavora-con-noi', 'lavora-con-noi/'] as $u) if ($r = $modx->getObject(modResource::class, ['uri' => $u])) $pagine[] = $r;
$chunkNomi = [];
foreach ($pagine as $r) {
    $p = $base($r) + ['tv' => $tvDi((int) $r->get('id')), 'content' => $r->get('content')];
    $S['pagine'][$p['id']] = $p;
    preg_match_all('/\[\[\$([A-Za-z0-9_\-\.]+)/', (string) $r->get('content'), $m);
    $chunkNomi = array_merge($chunkNomi, $m[1]);
    if ($t = $modx->getObject(modTemplate::class, $r->get('template'))) {
        $S['template'][$t->get('templatename')] = ['static' => (int) $t->get('static'), 'static_file' => $t->get('static_file'), 'content' => $t->get('content')];
        preg_match_all('/\[\[\$([A-Za-z0-9_\-\.]+)/', (string) $t->get('content'), $m);
        $chunkNomi = array_merge($chunkNomi, $m[1]);
    }
}
// pagine regione e provincia (anche non pubblicate: le province con una sola residenza lo sono)
foreach ($modx->getCollection(modResource::class, ['template:IN' => $tplId(['regione', 'provincia'])]) as $r) $S['territorio'][(int) $r->get('id')] = $base($r);
foreach ($modx->getCollection(modResource::class, ['template' => 0, 'uri:LIKE' => 'rsa-in-provincia-%']) as $r) $S['territorio'][(int) $r->get('id')] = $base($r);

// strutture: schede residenza e centri diurni
foreach ($modx->getCollection(modResource::class, ['template:IN' => $tplId(['rsa', 'centro-diurno'])]) as $r) {
    $p = $base($r) + ['tv' => $tvDi((int) $r->get('id'))];
    $m = $r->get('parent') ? $modx->getObject(modResource::class, $r->get('parent')) : null;
    $n = $m && $m->get('parent') ? $modx->getObject(modResource::class, $m->get('parent')) : null;
    $p['madre'] = $m ? $base($m) : null;
    $p['nonna'] = $n ? $base($n) : null;
    $S['strutture'][$p['id']] = $p;
}

// impostazioni aa.* e quelle che servono alle pagine
foreach ($modx->getIterator(modSystemSetting::class, ['key:LIKE' => 'aa.%']) as $s) $S['impostazioni'][$s->get('key')] = $s->get('value');
foreach (['link_tag_scheme', 'site_url', 'cache_resource', 'friendly_urls', 'container_suffix'] as $k) $S['impostazioni'][$k] = $modx->getOption($k);

// chunk richiamati, un livello più giù compreso
$visti = [];
for ($giro = 0; $giro < 3; $giro++) {
    foreach (array_unique($chunkNomi) as $nome) {
        if (isset($visti[$nome]) || str_contains($nome, '[[')) continue;
        $visti[$nome] = true;
        $c = $modx->getObject(modChunk::class, ['name' => $nome]);
        if (!$c) { $S['chunk_mancanti'][] = $nome; continue; }
        $testo = (string) $c->get('snippet');
        $S['chunk'][$nome] = ['static' => (int) $c->get('static'), 'static_file' => $c->get('static_file')];
        file_put_contents("$out/chunk/$nome.html", $testo);
        preg_match_all('/\[\[\$([A-Za-z0-9_\-\.]+)/', $testo, $m);
        $chunkNomi = array_merge($chunkNomi, $m[1]);
    }
}
// chunk delle regioni anche se non richiamati in modo letterale ([[$campagna-oss-[[*alias]]]] ecc.)
foreach ($modx->getIterator(modChunk::class) as $c) {
    $nome = $c->get('name');
    if (isset($visti[$nome]) || !preg_match('/oss|lavora|recruit|candid|mappa_landing|rsa-province-row/i', $nome)) continue;
    file_put_contents("$out/chunk/$nome.html", (string) $c->get('snippet'));
    $S['chunk'][$nome] = ['static' => (int) $c->get('static'), 'static_file' => $c->get('static_file'), 'per_nome' => 1];
}

foreach (['js/mappa-oss-engine.js', 'dist/css/kos-seo-geo.css', 'dist/css/custom.css'] as $f)
    if (is_file("$webroot/$f")) { @mkdir(dirname("$out/file/$f"), 0775, true); copy("$webroot/$f", "$out/file/$f"); }

file_put_contents("$out/stato.json", json_encode($S, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$tar = "$out.tar";
exec('cd ' . escapeshellarg(dirname($out)) . ' && tar cf ' . escapeshellarg($tar) . ' ' . escapeshellarg(basename($out)), $o, $rc);
printf("== pagine %d, territorio %d, strutture %d, chunk %d%s\n== %s\n", count($S['pagine']), count($S['territorio']), count($S['strutture']),
    count($S['chunk'] ?? []), empty($S['chunk_mancanti']) ? '' : ' (mancanti: ' . implode(', ', $S['chunk_mancanti']) . ')', $rc === 0 ? $tar : "tar non riuscito: $out");
