<?php
/**
 * Diagnostica Villa Rosa — esportazione in SOLA LETTURA di risorse, impostazioni e file del sito (MODX 3), per la
 * baseline del repository. Gli elementi (template, chunk, snippet, plugin, TV) li esporta scripts/export-elements.php.
 *
 * Uso (in SSH sul cloud, dalla cartella estratta dall'archivio del repository):
 *   php extra/villa-rosa-diagnostica/esporta.php /www ~/vrd-esporta
 * Output nella cartella indicata:
 *   risorse/<id>.html   campo content così com'è nel database (tag MODX compresi)
 *   risorse.json        campi di tutte le risorse (anche non pubblicate e cestinate) e valori delle TV
 *   impostazioni.json   impostazioni di sistema e di contesto (valori con pass/secret/key/token oscurati)
 *   file.tsv            elenco dei file della webroot (esclusi core, manager, connectors, setup): percorso, byte, data
 *   file/<percorso>     copia dei file di testo (css, js, html, txt, xml, json, svg, htaccess) fino a 1 MB
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR, "Solo da riga di comando.\n"); exit(1); }
$webroot = rtrim($argv[1] ?? '', '/');
$out = rtrim($argv[2] ?? '', '/');
if ($webroot === '' || $out === '' || !is_file("$webroot/config.core.php")) {
    fwrite(STDERR, "Uso: php esporta.php /www <cartella di uscita>\n"); exit(1);
}
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
$modx = \MODX\Revolution\modX::getInstance();
$modx->initialize('mgr');
$p = $modx->getOption('table_prefix', null, 'modx_');
$righe = function (string $sql) use ($modx): array { $st = $modx->query($sql); return $st ? $st->fetchAll(PDO::FETCH_ASSOC) : []; };
$json = fn($v): string => json_encode($v, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
$oscura = fn(string $k, $v) => preg_match('/pass|secret|key|token/i', $k) && (string) $v !== '' ? '(oscurato)' : $v;
@mkdir("$out/risorse", 0775, true);

/* risorse e TV */
$tv = [];
foreach ($righe("SELECT v.contentid, t.name, v.value FROM {$p}site_tmplvar_contentvalues v
                 JOIN {$p}site_tmplvars t ON t.id = v.tmplvarid ORDER BY v.contentid, t.name") as $r)
    $tv[$r['contentid']][$r['name']] = $r['value'];
$campi = 'id, parent, context_key, class_key, template, pagetitle, longtitle, description, introtext, alias, uri, uri_override,
          menutitle, menuindex, published, deleted, hidemenu, searchable, cacheable, richtext, isfolder, content_type,
          link_attributes, publishedon, editedon, properties';
$ris = [];
foreach ($righe("SELECT $campi, content FROM {$p}site_content ORDER BY id") as $r) {
    file_put_contents("$out/risorse/{$r['id']}.html", (string) $r['content']);
    unset($r['content']);
    $r['tv'] = $tv[$r['id']] ?? new stdClass();
    $ris[] = $r;
}
$tpl = [];
foreach ($righe("SELECT id, templatename FROM {$p}site_templates") as $r) $tpl[$r['id']] = $r['templatename'];
foreach ($ris as &$r) $r['template_nome'] = $tpl[$r['template']] ?? '';
unset($r);
file_put_contents("$out/risorse.json", $json($ris));

/* impostazioni */
$imp = ['sistema' => [], 'contesto' => []];
foreach ($righe("SELECT `key`, `value`, namespace, area FROM {$p}system_settings ORDER BY `key`") as $r)
    $imp['sistema'][$r['key']] = ['value' => $oscura($r['key'], $r['value']), 'namespace' => $r['namespace'], 'area' => $r['area']];
foreach ($righe("SELECT context_key, `key`, `value` FROM {$p}context_setting ORDER BY context_key, `key`") as $r)
    $imp['contesto'][$r['context_key']][$r['key']] = $oscura($r['key'], $r['value']);
file_put_contents("$out/impostazioni.json", $json($imp));

/* file della webroot */
$escludi = '#^(core|manager|connectors|setup|_build)(/|$)#';
$testo = '#\.(css|js|mjs|html?|txt|xml|json|svg|htaccess|webmanifest|php)$#i';
$lista = fopen("$out/file.tsv", 'w');
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($webroot, FilesystemIterator::SKIP_DOTS));
$n = 0; $copiati = 0;
foreach ($it as $f) {
    if (!$f->isFile()) continue;
    $rel = substr($f->getPathname(), strlen($webroot) + 1);
    if (preg_match($escludi, $rel)) continue;
    fwrite($lista, $rel . "\t" . $f->getSize() . "\t" . date('Y-m-d H:i', $f->getMTime()) . "\n");
    $n++;
    if (preg_match($testo, $rel) && $f->getSize() <= 1048576 && strpos($rel, 'assets/components/') !== 0) {
        $dest = "$out/file/$rel";
        @mkdir(dirname($dest), 0775, true);
        copy($f->getPathname(), $dest);
        $copiati++;
    }
}
fclose($lista);
echo "Risorse: " . count($ris) . "; file elencati: $n, copiati: $copiati; uscita in $out\n";
