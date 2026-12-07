<?php
/**
 * foto-schede.php — candidati foto delle schede struttura per il widget RetailTune (linea C). Solo lettura.
 *
 * Per ogni scheda con l'anagrafica (TV str.nome o str.via non vuote) scarica la pagina pubblica e ne ricava:
 *   - header: immagine dell'intestazione (anniazzurri.it: TV imgHeader, sfondo del riquadro 4:3);
 *   - gallery: prima foto della galleria (data-pswp-src, snippet galleryStruttura);
 *   - og: og:image; infoImage: TV infoImage (kosgroup.com, foto del comune 900×400 nelle schede senza galleria);
 * con larghezza × altezza lette dal file sul disco. Stampa un TSV su stdout.
 *
 *   php scripts/retailtune/foto-schede.php /www --base=https://kosgroup.com > ~/foto-kos.tsv
 *   php scripts/retailtune/foto-schede.php /www --base=https://anniazzurri.it > ~/foto-aa.tsv
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$opt = []; $pos = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
$web = rtrim((string) ($pos[0] ?? ''), '/');
$base = rtrim((string) ($opt['base'] ?? ''), '/');
if ($web === '' || !is_file("$web/config.core.php") || $base === '') { fwrite(STDERR, "Uso: php foto-schede.php /www --base=https://<sito>\n"); exit(1); }
require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modTemplateVar, modTemplateVarResource};
$modx = modX::getInstance();
$modx->initialize('mgr');

$ids = [];
foreach (['str.nome', 'str.via'] as $n) {
    $tv = $modx->getObject(modTemplateVar::class, ['name' => $n]);
    if (!$tv) continue;
    foreach ($modx->getIterator(modTemplateVarResource::class, ['tmplvarid' => $tv->get('id'), 'value:!=' => '']) as $v) $ids[(int) $v->get('contentid')] = true;
}
$dim = function (string $u) use ($web, $base): string {
    if ($u === '') return '';
    $p = parse_url($u, PHP_URL_PATH) ?? '';
    if (!str_starts_with($u, 'http') || str_starts_with($u, $base)) {
        $f = $web . '/' . ltrim(rawurldecode($p ?: $u), '/');
        if (is_file($f) && ($s = @getimagesize($f))) return $s[0] . 'x' . $s[1];
        return 'file?';
    }
    return 'esterna';
};
$assoluto = fn(string $u) => $u === '' ? '' : (str_starts_with($u, 'http') ? $u : $base . '/' . ltrim($u, '/'));
echo "id\turi\theader\theader_dim\tgallery\tgallery_dim\tn_gallery\tog\tog_dim\tinfoImage\tinfoImage_dim\n";
foreach (array_keys($ids) as $id) {
    $r = $modx->getObject(modResource::class, ['id' => $id, 'published' => 1, 'deleted' => 0]);
    if (!$r) continue;
    $url = $base . '/' . ltrim((string) $r->get('uri'), '/');
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_USERAGENT => 'kos-seo-geo foto-schede']);
    $h = (string) curl_exec($ch);
    $st = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($st !== 200) { echo "$id\t{$r->get('uri')}\tHTTP $st\n"; continue; }
    $header = preg_match("#ratio-4x3[^>]*background-image:\s*url\('([^']+)'\)#", $h, $m) ? $m[1] : '';
    $tvh = $r->getTVValue('imgHeader');
    if ($header === '' && is_string($tvh) && $tvh !== '') $header = $tvh;
    preg_match_all('#data-pswp-src="([^"]+)"#', $h, $g);
    $gal = $g[1][0] ?? '';
    $og = preg_match('#<meta property="og:image" content="([^"]+)"#', $h, $m) ? $m[1] : '';
    $info = $r->getTVValue('infoImage');
    $info = is_string($info) ? $info : '';
    echo implode("\t", [$id, $r->get('uri'), $assoluto($header), $dim($header), $assoluto($gal), $dim($gal), count($g[1]), $og, $dim($og), $assoluto($info), $dim($info)]) . "\n";
    usleep(1000000);   // una pagina al secondo: la protezione anti-bot di MODX Cloud blocca ritmi più alti
}
