<?php
/**
 * sezioni-albero.php — SOLA LETTURA. Sezioni dell'albero delle risorse per i pulsanti di filtro della ricerca (linea C).
 *
 * Per ogni ramo di primo livello (e di secondo livello sotto la home di kosgroup.com, contesto «it») conta le pagine
 * pubblicate e ricercabili e dice se i loro indirizzi stanno sotto un percorso comune (filtro «/percorso/*») o, con
 * indirizzi piatti, quali inizi di nome li coprono (filtro «/inizio-*»). Stampa una tabella e scrive il dettaglio in
 * JSON su --uscita (facoltativo). Non modifica niente.
 *
 *   php scripts/ricerca/sezioni-albero.php /www [--livello=2] [--uscita=~/sezioni.json]
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$opt = []; $pos = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
$web = rtrim((string) ($pos[0] ?? ''), '/');
if ($web === '' || !is_file("$web/config.core.php")) { fwrite(STDERR, "Uso: php sezioni-albero.php /www [--livello=2] [--uscita=file]\n"); exit(1); }
require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\modX;
$modx = modX::getInstance();
$modx->initialize('mgr');
$pre = $modx->getOption('table_prefix', null, 'modx_');
$righe = $modx->query("SELECT id, parent, pagetitle, menutitle, uri, published, deleted, searchable, hidemenu, class_key, context_key
    FROM {$pre}site_content ORDER BY menuindex")->fetchAll(PDO::FETCH_ASSOC);
$figli = []; $per = [];
foreach ($righe as $r) { $figli[(int) $r['parent']][] = (int) $r['id']; $per[(int) $r['id']] = $r; }
function discendenti(int $id, array $figli): array {
    $out = []; $coda = $figli[$id] ?? [];
    while ($coda) { $x = array_shift($coda); $out[] = $x; foreach ($figli[$x] ?? [] as $y) $coda[] = $y; }
    return $out;
}
$visibile = fn($r) => $r['published'] == 1 && $r['deleted'] == 0 && $r['searchable'] == 1
    && !in_array($r['class_key'], ['MODX\\Revolution\\modWebLink', 'MODX\\Revolution\\modSymLink', 'modWebLink', 'modSymLink'], true);
// radici: risorse di primo livello; se una sola contiene quasi tutto (home di kosgroup.com), si scende di un livello
$radici = $figli[0] ?? [];
$livello = (int) ($opt['livello'] ?? 1);
if ($livello >= 2) { $r2 = []; foreach ($radici as $id) foreach ($figli[$id] ?? [] as $c) $r2[] = $c; $radici = array_merge($radici, $r2); }
$esito = [];
foreach ($radici as $id) {
    $r = $per[$id];
    $ds = array_values(array_filter(discendenti($id, $figli), fn($d) => $visibile($per[$d])));
    if (!$ds) continue;
    $uris = array_map(fn($d) => (string) $per[$d]['uri'], $ds);
    $base = rtrim((string) $r['uri'], '/');
    $sotto = $base !== '' ? count(array_filter($uris, fn($u) => strpos($u, $base . '/') === 0)) : 0;
    // indirizzi piatti: inizi di nome (prime due parole dell'alias) che coprono le pagine
    $inizi = [];
    foreach ($uris as $u) {
        $ultimo = basename(rtrim($u, '/'));
        $parole = explode('-', preg_replace('/\.[a-z]+$/', '', $ultimo));
        $k = implode('-', array_slice($parole, 0, min(2, count($parole))));
        $inizi[$k] = ($inizi[$k] ?? 0) + 1;
    }
    arsort($inizi);
    $esito[] = ['id' => $id, 'titolo' => $r['menutitle'] ?: $r['pagetitle'], 'uri' => $r['uri'], 'pagine' => count($ds),
        'sotto_percorso' => $sotto, 'inizi' => array_slice($inizi, 0, 8, true), 'contesto' => $r['context_key']];
}
usort($esito, fn($a, $b) => $b['pagine'] <=> $a['pagine']);
printf("%-6s %-32s %-40s %7s %7s  inizi di nome più frequenti\n", 'id', 'sezione', 'uri', 'pagine', 'sotto/');
foreach ($esito as $e) {
    $in = implode(', ', array_map(fn($k, $v) => "$k ($v)", array_keys($e['inizi']), $e['inizi']));
    printf("%-6d %-32s %-40s %7d %7d  %s\n", $e['id'], mb_substr($e['titolo'], 0, 32), mb_substr((string) $e['uri'], 0, 40), $e['pagine'], $e['sotto_percorso'], mb_substr($in, 0, 120));
}
if (!empty($opt['uscita'])) { file_put_contents((string) $opt['uscita'], json_encode($esito, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); echo "dettaglio: {$opt['uscita']}\n"; }
