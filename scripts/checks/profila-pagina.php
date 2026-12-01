<?php
/**
 * profila-pagina.php — SOLA LETTURA: quanto costa, a freddo, ogni tag MODX di una pagina (template e contenuto),
 * con tempo e istruzioni SQL; i chunk sono scomposti nei loro tag fino a 3 livelli. Serve a trovare gli snippet
 * che rallentano la prima richiesta dopo uno svuotamento della cache (come getMedici, 1/12/2026).
 * Non scrive la cache della pagina: elabora i tag in memoria, come farebbe la richiesta, ma senza salvarli.
 *
 * Uso: php scripts/checks/profila-pagina.php /www <uri senza / iniziale> [altri uri] [--soglia=20]
 *   es. php scripts/checks/profila-pagina.php /www it/servizi-e-cure/ambulatori-e-medicina-specialistica/otorinolaringoiatria
 * --soglia: mostra solo i tag sopra N ms (predefinito 20) e il totale.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$pos = []; $opt = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
$web = rtrim((string) array_shift($pos), '/');
if (!is_file("$web/config.core.php") || !$pos) { fwrite(STDERR, "Uso: php profila-pagina.php /www <uri> [...]\n"); exit(1); }
$soglia = (float) ($opt['soglia'] ?? 20);
require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modChunk};
$modx = modX::getInstance();
$modx->initialize('web');
$modx->getParser();
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? parse_url((string) $modx->getOption('site_url'), PHP_URL_HOST);

$domande = function () use ($modx): int {
    $st = $modx->query("SHOW SESSION STATUS LIKE 'Questions'");
    return $st ? (int) $st->fetch(PDO::FETCH_NUM)[1] : 0;
};
// Tag di primo livello (bilanciati) in un testo
$tag = function (string $s): array {
    $out = []; $n = strlen($s); $i = 0;
    while (($i = strpos($s, '[[', $i)) !== false) {
        $d = 0; $j = $i;
        while ($j < $n - 1) {
            if ($s[$j] === '[' && $s[$j + 1] === '[') { $d++; $j += 2; continue; }
            if ($s[$j] === ']' && $s[$j + 1] === ']') { $d--; $j += 2; if ($d === 0) break; continue; }
            $j++;
        }
        if ($d !== 0) break;
        $out[] = substr($s, $i, $j - $i);
        $i = $j;
    }
    return $out;
};
$nome = fn(string $t) => preg_replace('/\s+/', ' ', mb_substr(trim(preg_replace('/^\[\[[!]?/', '', $t)), 0, 70));

$profila = function (string $t, int $liv) use (&$profila, $modx, $tag, $nome, $domande, $soglia): float {
    $modx->elementCache = [];                     // ogni misura a freddo (senza i risultati dei tag già elaborati)
    $q0 = $domande(); $t0 = microtime(true);
    $o = $t;
    $modx->parser->processElementTags('', $o, true, false, '[[', ']]', [], 10);
    $ms = (microtime(true) - $t0) * 1000; $q = $domande() - $q0 - 1;
    if ($ms >= $soglia) printf("%s%7.0f ms %5d sql  %s\n", str_repeat('    ', $liv), $ms, $q, $nome($t));
    // Chunk: scomponi i tag interni (fino a 3 livelli), solo se il chunk costa
    if ($ms >= $soglia && $liv < 3 && preg_match('/^\[\[!?\$([A-Za-z0-9_.-]+)/', $t, $m)) {
        $c = $modx->getObject(modChunk::class, ['name' => $m[1]]);
        if ($c) foreach ($tag((string) $c->get('snippet')) as $x) $profila($x, $liv + 1);
    }
    // Tag con :notempty / :then che racchiudono altri tag (es. [[*tv:notempty=`[[pdoMenu ...]]`]]): scomponi
    if ($ms >= $soglia && $liv < 3 && !preg_match('/^\[\[!?\$/', $t)) {
        $dentro = substr($t, 2, -2);
        foreach ($tag($dentro) as $x) if ($x !== $t) $profila($x, $liv + 1);
    }
    return $ms;
};

foreach ($pos as $uri) {
    $uri = ltrim($uri, '/');
    $id = $modx->findResource($uri, 'web');
    $r = $id ? $modx->getObject(modResource::class, $id) : null;
    if (!$r) { echo "== $uri: risorsa non trovata\n"; continue; }
    $modx->resource = $r; $modx->resourceIdentifier = $id; $modx->elementCache = [];
    $tpl = $r->getOne('Template');
    echo "== /$uri (risorsa $id, template " . ($tpl ? $tpl->get('templatename') : '-') . ")\n";
    $tot = 0.0; $q0 = $domande();
    foreach (['contenuto' => (string) $r->get('content'), 'template' => $tpl ? (string) $tpl->get('content') : ''] as $dove => $testo) {
        echo "  -- $dove\n";
        foreach ($tag($testo) as $t) $tot += $profila($t, 1);
    }
    printf("  totale tag: %.0f ms, %d istruzioni SQL\n", $tot, $domande() - $q0);
}
