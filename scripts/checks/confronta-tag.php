<?php
/**
 * SOLA LETTURA (salvo --cache del menu) — confronta al byte, pagina per pagina, l'uscita di due versioni di un pezzo
 * di markup MODX elaborato con la pagina come risorsa corrente: serve quando l'uscita dipende dalla pagina
 * (menu con la voce attiva, elenchi dalle TV della pagina). Stampa tempo e istruzioni SQL di ciascuna versione.
 *
 * Uso:
 *   php scripts/checks/confronta-tag.php /www --a=<file markup> --b=<file markup> <uri> [<uri> ...]
 *   php scripts/checks/confronta-tag.php /www --a=<file markup> --b-snippet=<file php> [--prop=chiave=valore ...] <uri> ...
 *   --uri-da=<file>   legge gli uri da un file (uno per riga, senza / iniziale)
 *   --svuota-cache    svuota la cache del sito prima del confronto (solo sullo stage)
 *   es. ... --a=kosgroup/baseline/chunks/listaStrutture.html --b=kosgroup/elements/chunks/listaStrutture.html it/servizi-e-cure/riabilitazione/trattamenti/reinserimento-sociale
 *   es. ... --a=kosgroup/baseline/chunks/menu.html --b-snippet=kosgroup/elements/snippets/kosMenuInCache.php --prop=chunk=menu --prop=cache=0 <uri...>
 * Esito: uscita 0 se tutte le pagine sono identiche; altrimenti la prima differenza per pagina.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$pos = []; $opt = []; $prop = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--prop=([^=]+)=(.*)$/s', $a, $m)) $prop[$m[1]] = $m[2];
    elseif (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true;
    else $pos[] = $a;
}
$web = rtrim((string) array_shift($pos), '/');
if (isset($opt['uri-da'])) $pos = array_merge($pos, array_filter(array_map('trim', file((string) $opt['uri-da']))));
if (!is_file("$web/config.core.php") || !isset($opt['a']) || !$pos || (!isset($opt['b']) && !isset($opt['b-snippet']))) {
    fwrite(STDERR, "Uso: php confronta-tag.php /www --a=<file> (--b=<file> | --b-snippet=<php>) <uri> ...\n"); exit(2);
}
require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource};
$modx = modX::getInstance();
$modx->initialize('web');
$modx->getParser();
if (isset($opt['svuota-cache'])) { $modx->cacheManager->refresh(); echo "Cache del sito svuotata.\n"; } // solo sullo stage: confronto da zero
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? parse_url((string) $modx->getOption('site_url'), PHP_URL_HOST);

$domande = function () use ($modx): int {
    $st = $modx->query("SHOW SESSION STATUS LIKE 'Questions'");
    return $st ? (int) $st->fetch(PDO::FETCH_NUM)[1] : 0;
};
$elabora = function (string $s) use ($modx): string {
    $modx->parser->processElementTags('', $s, false, false, '[[', ']]', [], 10);
    $modx->parser->processElementTags('', $s, true, false, '[[', ']]', [], 10);
    $modx->parser->processElementTags('', $s, true, true, '[[', ']]', [], 10);
    return $s;
};
$lf = fn(string $s): string => str_replace("\r\n", "\n", $s); // archivi creati su Windows: a capo CRLF
$markupA = $lf((string) file_get_contents((string) $opt['a']));
$markupB = isset($opt['b']) ? $lf((string) file_get_contents((string) $opt['b'])) : null;
$codiceB = isset($opt['b-snippet']) ? preg_replace('/^\s*<\?php/', '', $lf((string) file_get_contents((string) $opt['b-snippet']))) : null;
$versioneB = function () use ($markupB, $codiceB, $modx, $prop, $elabora): string {
    if ($markupB !== null) return $elabora($markupB);
    ob_start();
    $r = (function ($modx, $scriptProperties) use ($codiceB) { extract($scriptProperties); return eval($codiceB); })($modx, $prop);
    $o = (string) ob_get_clean() . (is_string($r) ? $r : '');
    return $elabora($o);
};
$misura = function (callable $f) use ($modx, $domande): array {
    $modx->elementCache = [];
    $q0 = $domande(); $t0 = microtime(true);
    $o = $f();
    return [$o, (microtime(true) - $t0) * 1000, $domande() - $q0 - 1];
};

$ko = 0; $assenti = 0; $ta = $tb = 0.0; $qa = $qb = 0;
foreach ($pos as $uri) {
    $uri = ltrim($uri, '/');
    $id = $modx->findResource($uri, 'web');
    $r = $id ? $modx->getObject(modResource::class, $id) : null;
    if (!$r) { echo "?? /$uri non trovata nel contesto web\n"; $assenti++; continue; }
    $modx->resource = $r; $modx->resourceIdentifier = $id;
    [$a, $ma, $sa] = $misura(fn() => $elabora($markupA));
    [$b, $mb, $sb] = $misura($versioneB);
    $ta += $ma; $tb += $mb; $qa += $sa; $qb += $sb;
    if ($a === $b) { printf("OK  %6.0f ms %4d sql -> %6.0f ms %4d sql  %6d byte  /%s\n", $ma, $sa, $mb, $sb, strlen($a), $uri); continue; }
    $ko++;
    $n = min(strlen($a), strlen($b));
    for ($i = 0; $i < $n && $a[$i] === $b[$i]; $i++);
    printf("KO  /%s  (%d / %d byte) dal byte %d\n  A: %s\n  B: %s\n", $uri, strlen($a), strlen($b), $i,
        json_encode(substr($a, max(0, $i - 40), 200), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        json_encode(substr($b, max(0, $i - 40), 200), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    if ($ko <= 3) {                                   // le prime tre pagine diverse, per esaminarle per intero
        $d = getenv('HOME') . '/confronta-tag'; @mkdir($d, 0700, true);
        file_put_contents("$d/$ko-A.html", $a); file_put_contents("$d/$ko-B.html", $b);
        echo "  salvate in $d/$ko-A.html e $ko-B.html\n";
    }
}
printf("== %d pagine, %d confrontate, %d diverse, %d non trovate; totale A %.0f ms %d sql, B %.0f ms %d sql\n", count($pos), count($pos) - $assenti, $ko, $assenti, $ta, $qa, $tb, $qb);
exit($ko ? 1 : 0);
