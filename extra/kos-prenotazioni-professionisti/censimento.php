<?php
/**
 * Censimento in sola lettura dei bottoni di prenotazione TuoTempo nelle schede dei professionisti.
 * Elenca ogni risorsa con la TV prenotaProfessionista compilata (anche non pubblicate, nascoste o nel cestino)
 * e ogni risorsa del template medici con link a TuoTempo nel contenuto. Non scrive nulla.
 * Uso: php censimento.php /www
 */
$webroot = rtrim($argv[1] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php censimento.php /www\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modTemplateVar, modTemplateVarResource, modTemplate};
$modx = modX::getInstance();
$modx->initialize('mgr');

$link = function (string $html): array {
    $h = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    preg_match_all('~https?://[^\s"\'<>]*tuotempo[^\s"\'<>]*~i', $h, $m);
    $out = [];
    foreach (array_unique($m[0]) as $u) {
        parse_str((string) parse_url(html_entity_decode($u), PHP_URL_QUERY), $q);
        $out[] = ['url' => $u, 'resourceid' => $q['resourceid'] ?? '', 'areaid' => $q['areaid'] ?? '', 'activityid' => $q['activityid'] ?? ''];
    }
    return $out;
};
$stato = fn(modResource $r) => ($r->get('deleted') ? 'CESTINO' : ($r->get('published') ? 'pubblicata' : 'non pubblicata'))
    . ($r->get('hidemenu') ? ', nascosta dal menu' : '') . ($r->get('searchable') ? '' : ', non ricercabile');

$tv = $modx->getObject(modTemplateVar::class, ['name' => 'prenotaProfessionista']);
if (!$tv) { echo "TV prenotaProfessionista non trovata\n"; exit(1); }
$tpl = $modx->getObject(modTemplate::class, ['templatename' => 'medici']);
echo "== CENSIMENTO (sola lettura) — bottoni di prenotazione dei professionisti su {$modx->getOption('site_url')}\n";
echo "   TV prenotaProfessionista id {$tv->get('id')}, default " . (trim((string) $tv->get('default_text')) === '' ? 'vuoto' : '«' . $tv->get('default_text') . '»') . "\n";

$n = 0; $visti = [];
foreach ($modx->getIterator(modTemplateVarResource::class, ['tmplvarid' => $tv->get('id')]) as $v) {
    $val = trim((string) $v->get('value'));
    if ($val === '') continue;
    $r = $modx->getObject(modResource::class, $v->get('contentid'));
    if (!$r) continue;
    $n++; $visti[$r->get('id')] = true;
    $l = $link($val);
    $testo = trim(strip_tags(html_entity_decode($val, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    echo "\n  * {$r->get('id')} /{$r->get('uri')} [{$stato($r)}] template {$r->get('template')}\n";
    echo "    «{$r->get('pagetitle')}» — testo «" . mb_substr($testo, 0, 40) . "»\n";
    foreach ($l ?: [['url' => '(nessun link TuoTempo: ' . mb_substr($val, 0, 80) . ')', 'resourceid' => '', 'areaid' => '', 'activityid' => '']] as $x)
        echo "    {$x['url']}\n      resourceid={$x['resourceid']} areaid={$x['areaid']}" . ($x['activityid'] ? " activityid={$x['activityid']}" : '') . "\n";
}
echo "\n== TV compilata in $n risorse\n";

if ($tpl) {
    $m = 0; $tot = 0;
    foreach ($modx->getIterator(modResource::class, ['template' => $tpl->get('id')]) as $r) {
        $tot++;
        if (isset($visti[$r->get('id')])) continue;
        $l = $link((string) $r->get('content') . ' ' . (string) $r->get('introtext'));
        if (!$l) continue;
        $m++;
        echo "  + link TuoTempo nel contenuto: {$r->get('id')} /{$r->get('uri')} [{$stato($r)}]: " . implode(' | ', array_column($l, 'url')) . "\n";
    }
    echo "== Template medici: $tot risorse; altre $m con link TuoTempo nel contenuto\n";
}
