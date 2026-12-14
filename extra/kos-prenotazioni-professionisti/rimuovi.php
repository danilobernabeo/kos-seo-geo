<?php
/**
 * Toglie il bottone di prenotazione TuoTempo dalle schede dei professionisti (TV prenotaProfessionista).
 * Sceglie le risorse la cui TV contiene un link a TuoTempo; al posto del bottone non mette nulla (decisione 14/12).
 * Uso: php rimuovi.php /www [--scrivi]
 *      php rimuovi.php /www --ripristina=<cartella backup> [--scrivi]
 * Cache: svuota solo i file di cache delle schede toccate.
 */
$opt = []; $pos = [];
foreach (array_slice($argv, 1) as $a) { if (preg_match('/^--([a-z]+)(?:=(.*))?$/', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a; }
$scrivi = isset($opt['scrivi']);
$webroot = rtrim($pos[0] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php rimuovi.php /www [--scrivi] [--ripristina=<cartella>]\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modTemplateVar, modTemplateVarResource};
$modx = modX::getInstance();
$modx->initialize('mgr');

$svuota = function (array $ids): int {
    $n = 0;
    foreach ($ids as $id) foreach (array_unique(array_merge(glob(MODX_CORE_PATH . "cache/*/*/resources/$id.cache.php") ?: [], glob(MODX_CORE_PATH . "cache/*/resources/$id.cache.php") ?: [])) as $f) { if (@unlink($f)) $n++; }
    return $n;
};
$tv = $modx->getObject(modTemplateVar::class, ['name' => 'prenotaProfessionista']);
if (!$tv) { echo "TV prenotaProfessionista non trovata\n"; exit(1); }

if (isset($opt['ripristina'])) {
    $f = rtrim((string) $opt['ripristina'], '/') . '/valori.json';
    $dati = json_decode((string) @file_get_contents($f), true);
    if (!is_array($dati)) { echo "Backup non leggibile: $f\n"; exit(1); }
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DEL RIPRISTINO (aggiungere --scrivi)') . " — " . count($dati) . " schede\n";
    foreach ($dati as $id => $val) {
        $r = $modx->getObject(modResource::class, (int) $id);
        echo "  ~ $id " . ($r ? '/' . $r->get('uri') : '(risorsa non trovata)') . "\n";
        if (!$scrivi || !$r) continue;
        $v = $modx->getObject(modTemplateVarResource::class, ['tmplvarid' => $tv->get('id'), 'contentid' => (int) $id]) ?: $modx->newObject(modTemplateVarResource::class, ['tmplvarid' => $tv->get('id'), 'contentid' => (int) $id]);
        $v->set('value', $val); $v->save();
    }
    if ($scrivi) echo "== Ripristinato. Cache svuotata: " . $svuota(array_keys($dati)) . " file\n";
    exit(0);
}

echo ($scrivi ? '== RIMOZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . " — bottoni TuoTempo dalle schede dei professionisti su {$modx->getOption('site_url')}\n";
$scelte = [];
foreach ($modx->getIterator(modTemplateVarResource::class, ['tmplvarid' => $tv->get('id')]) as $v) {
    $val = (string) $v->get('value');
    if (trim($val) === '') continue;
    if (stripos(html_entity_decode($val, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'tuotempo') === false) {
        echo "  = {$v->get('contentid')}: TV compilata senza link TuoTempo, non la tocco\n"; continue;
    }
    $r = $modx->getObject(modResource::class, $v->get('contentid'));
    $scelte[$v->get('contentid')] = $val;
    echo "  - {$v->get('contentid')} " . ($r ? "/{$r->get('uri')} «{$r->get('pagetitle')}»" . ($r->get('published') ? '' : ' (non pubblicata)') . ($r->get('deleted') ? ' (cestino)' : '') : '(risorsa non trovata)') . ": bottone tolto\n";
}
if (!$scelte) { echo "== Nessun bottone TuoTempo da togliere\n"; exit(0); }
echo "== " . count($scelte) . " schede\n";
if (!$scrivi) exit(0);

$dir = rtrim((string) (getenv('HOME') ?: sys_get_temp_dir()), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . '-prenota-professionisti';
if (!@mkdir($dir, 0700, true) || !file_put_contents("$dir/valori.json", json_encode($scelte, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))) { echo "Backup non scritto in $dir: mi fermo\n"; exit(1); }
foreach (array_keys($scelte) as $id) {
    $v = $modx->getObject(modTemplateVarResource::class, ['tmplvarid' => $tv->get('id'), 'contentid' => $id]);
    if ($v) $v->remove();
}
echo "== Fatto. Cache svuotata: " . $svuota(array_keys($scelte)) . " file (solo le schede toccate)\n";
echo "== Ripristino: php extra/kos-prenotazioni-professionisti/rimuovi.php /www --ripristina=$dir --scrivi\n";
