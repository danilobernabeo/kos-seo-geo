<?php
/**
 * Cerca nel database MODX dove è richiamato un testo (di solito il percorso di un PDF), in sola lettura:
 * contenuto e introduzione delle risorse (anche non pubblicate, nascoste o nel cestino), valori delle TV, chunk,
 * template, snippet, plugin e impostazioni di sistema.
 * Uso: php scripts/pdf/cerca-riferimenti.php /www <testo> [<testo> ...]
 */
$webroot = rtrim($argv[1] ?? '', '/');
$testi = array_slice($argv, 2);
if ($webroot === '' || !$testi || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php cerca-riferimenti.php /www <testo> [...]\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
$modx = MODX\Revolution\modX::getInstance();
$modx->initialize('mgr');
$modx->getConnection();
$pdo = $modx->pdo;
$pre = $modx->getOption('table_prefix', null, 'modx_');

$dove = [
    'risorse'      => ["SELECT id, CONCAT(uri, ' [', IF(deleted,'cestino',IF(published,'pubblicata','non pubblicata')), ']') AS nome FROM {$pre}site_content WHERE content LIKE :t OR introtext LIKE :t2 OR description LIKE :t3", 'risorsa'],
    'TV'           => ["SELECT v.contentid AS id, CONCAT(c.uri, ' (TV ', t.name, ')') AS nome FROM {$pre}site_tmplvar_contentvalues v JOIN {$pre}site_tmplvars t ON t.id = v.tmplvarid LEFT JOIN {$pre}site_content c ON c.id = v.contentid WHERE v.value LIKE :t", 'risorsa'],
    'chunk'        => ["SELECT id, name AS nome FROM {$pre}site_htmlsnippets WHERE snippet LIKE :t", 'chunk'],
    'template'     => ["SELECT id, templatename AS nome FROM {$pre}site_templates WHERE content LIKE :t", 'template'],
    'snippet'      => ["SELECT id, name AS nome FROM {$pre}site_snippets WHERE snippet LIKE :t", 'snippet'],
    'plugin'       => ["SELECT id, name AS nome FROM {$pre}site_plugins WHERE plugincode LIKE :t", 'plugin'],
    'impostazioni' => ["SELECT 0 AS id, `key` AS nome FROM {$pre}system_settings WHERE value LIKE :t", 'impostazione'],
];
echo "== RIFERIMENTI (sola lettura) su {$modx->getOption('site_url')}\n";
$totale = 0;
foreach ($testi as $t) {
    echo "\n«$t»\n";
    $n = 0;
    // anche nella forma con gli spazi codificati (%20) e con le entità HTML
    $varianti = array_unique([$t, str_replace(' ', '%20', $t), htmlspecialchars($t, ENT_QUOTES)]);
    foreach ($dove as $tipo => [$sql, $cosa]) {
        foreach ($varianti as $v) {
            $st = $pdo->prepare($sql);
            $par = [':t' => '%' . $v . '%'];
            if (str_contains($sql, ':t2')) $par += [':t2' => '%' . $v . '%', ':t3' => '%' . $v . '%'];
            $st->execute($par);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $n++; echo "  - $tipo: $cosa {$r['id']} {$r['nome']}\n"; }
        }
    }
    echo $n ? "  = $n riferimenti\n" : "  = nessun riferimento nel database\n";
    $totale += $n;
}
echo "\n== Totale: $totale\n";
