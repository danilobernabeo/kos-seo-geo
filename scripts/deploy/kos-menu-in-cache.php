<?php
/**
 * kos-menu-in-cache.php — KOS, consuntivo come KOS 2 (dopo la verifica dell'11/12). Due interventi sul tempo delle
 * pagine a freddo, applicati al contenuto ATTUALE del database (non ai file della baseline, che non coincidono al byte):
 *   1. menu: il contenuto del chunk `menu` passa invariato nel nuovo chunk `menu-corpo`; `menu` diventa
 *      [[kosMenuInCache? &chunk=`menu-corpo`]] (snippet dal repository): il menu si calcola una volta, non a ogni pagina;
 *   2. listaStrutture: alla chiamata getResources si aggiungono &includeTVList e &processTVList con le due TV usate
 *      dalle card (indirizzo_struttura, regione), invece di tutte le TV delle strutture.
 *
 * Uso (dalla cartella del pacchetto):
 *   php scripts/deploy/kos-menu-in-cache.php /www [--uri-da=<file>]                prova + confronto al byte per pagina
 *   php scripts/deploy/kos-menu-in-cache.php /www --scrivi                          applica (backup in ~/backup-kos-seo-geo/)
 *   php scripts/deploy/kos-menu-in-cache.php /www --ripristina=<cartella backup> --scrivi
 * Il confronto elabora in memoria, per ogni pagina dell'elenco, la versione attuale e quella nuova dei due chunk
 * (menu senza scrivere la cache) e si ferma se una pagina è diversa: in quel caso --scrivi non procede.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$pos = []; $opt = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
$web = rtrim((string) ($pos[0] ?? ''), '/');
if (!is_file("$web/config.core.php")) { fwrite(STDERR, "Uso: php kos-menu-in-cache.php /www [--scrivi]\n"); exit(1); }
$scrivi = isset($opt['scrivi']);
$base = getcwd();
require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modChunk, modSnippet, modResource};
$modx = modX::getInstance();
$modx->initialize('web');
$modx->getParser();
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? parse_url((string) $modx->getOption('site_url'), PHP_URL_HOST);

$CHIAMATA = '[[kosMenuInCache? &chunk=`menu-corpo`]]';
$fileSnippet = "$base/kosgroup/elements/snippets/kosMenuInCache.php";

// --- Ripristino -------------------------------------------------------------------------------------------------
if (isset($opt['ripristina'])) {
    $dir = rtrim((string) $opt['ripristina'], '/');
    $b = json_decode((string) @file_get_contents("$dir/backup.json"), true);
    if (!is_array($b)) { fwrite(STDERR, "backup.json mancante in $dir\n"); exit(1); }
    foreach (['menu', 'listaStrutture'] as $n) {
        $c = $modx->getObject(modChunk::class, ['name' => $n]);
        echo "chunk $n: torna alla versione salvata (" . strlen($b['chunk'][$n]) . " byte)\n";
        if ($scrivi && $c) { $c->set('snippet', $b['chunk'][$n]); $c->save(); }
    }
    foreach (['chunk' => [modChunk::class, 'menu-corpo'], 'snippet' => [modSnippet::class, 'kosMenuInCache']] as $t => [$cls, $n]) {
        if (!empty($b['creati'][$t]) && ($o = $modx->getObject($cls, ['name' => $n]))) { echo "$t $n: eliminato\n"; if ($scrivi) $o->remove(); }
    }
    if ($scrivi) $modx->cacheManager->refresh();
    echo $scrivi ? "Ripristinato, cache svuotata.\n" : "Prova: niente scritto.\n";
    exit(0);
}

// --- Contenuti attuali e nuovi ---------------------------------------------------------------------------------
$cMenu = $modx->getObject(modChunk::class, ['name' => 'menu']);
$cLista = $modx->getObject(modChunk::class, ['name' => 'listaStrutture']);
if (!$cMenu || !$cLista) { fwrite(STDERR, "Chunk menu o listaStrutture assente.\n"); exit(1); }
$menuOra = (string) $cMenu->get('snippet');
$listaOra = (string) $cLista->get('snippet');
if (trim($menuOra) === $CHIAMATA) { echo "menu: già con kosMenuInCache, niente da fare.\n"; exit(0); }
if ($modx->getObject(modChunk::class, ['name' => 'menu-corpo'])) { fwrite(STDERR, "FERMO: il chunk menu-corpo esiste già.\n"); exit(1); }

$n1 = preg_match_all('/^([ \t]*)&includeTVs=`1`[ \t]*\r?$/m', $listaOra, $m1);
$n2 = preg_match_all('/^([ \t]*)&processTVs=`1`[ \t]*\r?$/m', $listaOra, $m2);
if ($n1 !== 1 || $n2 !== 1 || str_contains($listaOra, 'includeTVList')) {
    fwrite(STDERR, "FERMO: in listaStrutture attese una riga &includeTVs=`1` e una &processTVs=`1` (trovate $n1 e $n2), senza includeTVList.\n"); exit(1);
}
$a_capo = str_contains($listaOra, "\r\n") ? "\r\n" : "\n";
$listaNuova = preg_replace_callback('/^([ \t]*)(&includeTVs=`1`)([ \t]*)(\r?)$/m',
    fn($m) => $m[1] . $m[2] . $m[3] . $m[4] . "\n" . $m[1] . '&includeTVList=`indirizzo_struttura,regione`' . $m[4], $listaOra);
$listaNuova = preg_replace_callback('/^([ \t]*)(&processTVs=`1`)([ \t]*)(\r?)$/m',
    fn($m) => $m[1] . $m[2] . $m[3] . $m[4] . "\n" . $m[1] . '&processTVList=`indirizzo_struttura,regione`' . $m[4], $listaNuova);
$codiceSnippet = preg_replace('/^\s*<\?php\s*/', '', str_replace("\r\n", "\n", (string) file_get_contents($fileSnippet)));
printf("menu: %d byte → menu-corpo (invariato); menu = %s\nlistaStrutture: %d → %d byte (a capo %s)\n",
    strlen($menuOra), $CHIAMATA, strlen($listaOra), strlen($listaNuova), $a_capo === "\r\n" ? 'CRLF' : 'LF');

// --- Confronto per pagina ------------------------------------------------------------------------------------
$uri = isset($opt['uri-da']) ? array_filter(array_map('trim', file((string) $opt['uri-da'])))
    : array_filter(array_map('trim', @file("$base/kosgroup/dati/uri-campione-menu-20261201.txt") ?: []));
$uri = array_unique(array_merge($uri, array_filter(array_map('trim', @file("$base/kosgroup/dati/uri-lista-strutture-20261201.txt") ?: []))));
$elabora = function (string $s) use ($modx): string {
    $modx->elementCache = [];
    $modx->parser->processElementTags('', $s, false, false, '[[', ']]', [], 10);
    $modx->parser->processElementTags('', $s, true, false, '[[', ']]', [], 10);
    $modx->parser->processElementTags('', $s, true, true, '[[', ']]', [], 10);
    return $s;
};
$menuNuovo = function () use ($modx, $codiceSnippet, $elabora): string {
    $modx->elementCache = [];
    $r = (function ($modx, $scriptProperties) use ($codiceSnippet) { extract($scriptProperties); return eval($codiceSnippet); })($modx, ['chunk' => 'menu', 'cache' => 0]);
    return $elabora((string) $r);
};
$diverse = 0; $conLista = 0; $tA = $tB = 0.0;
foreach ($uri as $u) {
    $id = $modx->findResource(ltrim($u, '/'), 'web');
    $r = $id ? $modx->getObject(modResource::class, $id) : null;
    if (!$r) { echo "  ?? /$u non trovata\n"; continue; }
    $modx->resource = $r; $modx->resourceIdentifier = $id;
    // listaStrutture solo dove la pagina la usa davvero (contenuto o template): altrove, con mapServiziStrutture vuota,
    // getResources elencherebbe i figli della pagina, un caso che sul sito non si presenta
    $tplR = $r->getOne('Template');
    $usaLista = str_contains((string) $r->get('content') . ($tplR ? (string) $tplR->get('content') : ''), '$listaStrutture');
    if ($usaLista) $conLista++;
    $t0 = microtime(true); $mA = $elabora('[[$menu]]'); $lA = $usaLista ? $elabora('[[$listaStrutture]]') : ''; $tA += microtime(true) - $t0;
    $t0 = microtime(true); $mB = $menuNuovo(); $lB = $usaLista ? $elabora($listaNuova) : ''; $tB += microtime(true) - $t0;
    if ($mA !== $mB) { $diverse++; echo "  KO menu /$u\n"; }
    if ($lA !== $lB) { $diverse++; echo "  KO listaStrutture /$u\n"; }
}
printf("Confronto: %d pagine (listaStrutture su %d), %d differenze; attuale %.1f s, nuova %.1f s (menu senza cache)\n", count($uri), $conLista, $diverse, $tA, $tB);
if ($diverse) { fwrite(STDERR, "FERMO: uscita diversa, niente scritto.\n"); exit(1); }
if (!$scrivi) { echo "Prova: niente scritto. Rilancia con --scrivi.\n"; exit(0); }

// --- Scrittura -----------------------------------------------------------------------------------------------
$dir = getenv('HOME') . '/backup-kos-seo-geo/' . date('Ymd-His') . '-kos-menu-in-cache';
@mkdir($dir, 0700, true);
$creati = ['chunk' => true, 'snippet' => !$modx->getObject(modSnippet::class, ['name' => 'kosMenuInCache'])];
file_put_contents("$dir/backup.json", json_encode(['data' => date('c'), 'chunk' => ['menu' => $menuOra, 'listaStrutture' => $listaOra], 'creati' => $creati], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$s = $modx->getObject(modSnippet::class, ['name' => 'kosMenuInCache']) ?: $modx->newObject(modSnippet::class);
$s->fromArray(['name' => 'kosMenuInCache', 'description' => 'Menu principale in cache (partizione resource), una versione per ramo attivo; 1/12/2026', 'category' => (int) $cMenu->get('category')]);
$s->set('snippet', $codiceSnippet);
$corpo = $modx->newObject(modChunk::class);
$corpo->fromArray(['name' => 'menu-corpo', 'description' => 'Corpo del menu principale (ex contenuto di menu, invariato), letto da kosMenuInCache', 'category' => (int) $cMenu->get('category')]);
$corpo->set('snippet', $menuOra);
if (!$s->save() || !$corpo->save()) { fwrite(STDERR, "ERRORE nel salvataggio di snippet o menu-corpo.\n"); exit(1); }
$cMenu->set('snippet', $CHIAMATA); $cMenu->save();
$cLista->set('snippet', $listaNuova); $cLista->save();
$modx->cacheManager->refresh();
echo "Scritto e cache svuotata. Ripristino:\n  php scripts/deploy/kos-menu-in-cache.php /www --ripristina=$dir --scrivi\n";
