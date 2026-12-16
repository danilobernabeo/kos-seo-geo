<?php
/**
 * pagina-risultati.php — pagina dei risultati della ricerca nel sito (linea C, 15/12): sostituisce nel contenuto della
 * pagina dei risultati Yext (kosgroup.com /it/risultati, anniazzurri.it /cerca) il codice di Yext con il chunk
 * ricerca-risultati, e la toglie dall'indice (noindex: TV noindex su kosgroup.com, casella «Ricercabile» spenta su
 * entrambi i siti, che la toglie anche dalle sitemap). Su kosgroup.com imposta anche il titolo lungo «Risultati della ricerca | KOS»
 * (16/12: il titolo della scheda era solo «risultati»; stessa forma «… | KOS» delle altre pagine).
 *
 *   php scripts/ricerca/pagina-risultati.php /www --sito=kosgroup.com [--mappa=/it/strutture/…] [--compatta=/it/strutture/…] [--scrivi]
 * --compatta (16/12): pagina con la mappa compatta RetailTune che il riquadro dei luoghi mostra in un iframe sotto le
 * schede; sugli stage, se non indicata, la pagina di prova dello script pagina-prova-widget.php, se esiste.
 *   php scripts/ricerca/pagina-risultati.php /www --sito=kosgroup.com --ripristina=<backup.json> --scrivi
 * Sui cloud di produzione (c0095, c0072) serve --produzione (giorno del cambio della ricerca).
 * Si ferma se il contenuto attuale non è né il codice Yext atteso né quello di questo script (salvo --forza).
 * Backup in ~/backup-kos-seo-geo/<data>/risultati-<sito>.json; cache: solo la pagina.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$opt = []; $pos = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
$web = rtrim((string) ($pos[0] ?? ''), '/');
$sito = (string) ($opt['sito'] ?? '');
$scrivi = isset($opt['scrivi']);
$CONF = [
    'kosgroup.com' => ['uri' => 'it/risultati', 'codice' => 'kosgroup', 'colore' => '#115974',
        'mappa' => '/it/strutture/prova-store-locator', 'compatta' => '/it/strutture/prova-mappa-compatta', 'tv_noindex' => true, 'longtitle' => 'Risultati della ricerca | KOS'],
    'anniazzurri.it' => ['uri' => 'cerca', 'codice' => 'anniazzurri', 'colore' => '#115974',
        'mappa' => '/prova-store-locator', 'compatta' => '/prova-mappa-compatta', 'tv_noindex' => false, 'longtitle' => null],
];
if ($web === '' || !is_file("$web/config.core.php") || !isset($CONF[$sito])) {
    fwrite(STDERR, "Uso: php pagina-risultati.php /www --sito=kosgroup.com|anniazzurri.it [--mappa=…] [--scrivi] | --ripristina=<file> --scrivi\n");
    exit(1);
}
$c = $CONF[$sito];
require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource};
use xPDO\xPDO;
$modx = modX::getInstance();
$modx->initialize('mgr');
$tvCollegata = static function (\MODX\Revolution\modX $modx, int $template): bool {
    $tv = $modx->getObject(\MODX\Revolution\modTemplateVar::class, ['name' => 'noindex']);
    return $tv && (bool) $modx->getObject(\MODX\Revolution\modTemplateVarTemplate::class, ['tmplvarid' => $tv->get('id'), 'templateid' => $template]);
};
$casa = (string) (getenv('HOME') ?: '');
if ($casa === '') { fwrite(STDERR, "FERMO: HOME vuota, non so se è uno stage.\n"); exit(1); }
$prod = (bool) preg_match('#/(c0095|c0072)(/|$)#', $casa);
if ($prod !== isset($opt['produzione'])) {
    fwrite(STDERR, $prod ? "FERMO: cloud di produzione ({$casa}): serve --produzione.\n" : "FERMO: --produzione su uno stage ({$casa}).\n"); exit(1);
}
echo ($scrivi ? '== SCRITTURA' : '== PROVA (aggiungere --scrivi)') . ' — ' . ($prod ? "https://$sito/" : "https://stage.$sito/") . "{$c['uri']}\n";

$r = $modx->getObject(modResource::class, ['uri' => $c['uri'], 'deleted' => 0]);
if (!$r) { fwrite(STDERR, "FERMO: pagina «{$c['uri']}» non trovata\n"); exit(1); }
$tvNoindex = static fn (modResource $r): string => $c['tv_noindex'] ? (string) $r->getTVValue('noindex') : '';
$stato = ['id' => (int) $r->get('id'), 'uri' => $r->get('uri'), 'content' => (string) $r->get('content'),
    'searchable' => (int) $r->get('searchable'), 'noindex' => $tvNoindex($r), 'longtitle' => (string) $r->get('longtitle')];
echo "  pagina {$stato['id']} (template {$r->get('template')}), ricercabile {$stato['searchable']}" . ($c['tv_noindex'] ? ", TV noindex «{$stato['noindex']}»" : '') . "\n";
echo "  titolo lungo attuale: «{$stato['longtitle']}»\n";
echo '  contenuto attuale: ' . substr(preg_replace('/\s+/', ' ', $stato['content']), 0, 160) . "\n";

$svuota = function () use ($modx, $r): void {
    $modx->cacheManager->delete($r->getCacheKey((string) $r->get('context_key')), [
        xPDO::OPT_CACHE_KEY => $modx->getOption('cache_resource_key', null, 'resource'),
        xPDO::OPT_CACHE_HANDLER => $modx->getOption('cache_resource_handler', null, $modx->getOption(xPDO::OPT_CACHE_HANDLER)),
        xPDO::OPT_CACHE_FORMAT => (int) $modx->getOption('cache_resource_format', null, $modx->getOption(xPDO::OPT_CACHE_FORMAT, null, 0)),
    ]);
};
$applica = function (string $contenuto, int $searchable, string $noindex, ?string $titolo) use ($r, $c, $svuota): void {
    $r->set('content', $contenuto);
    if ($titolo !== null) $r->set('longtitle', $titolo);
    $r->set('searchable', $searchable);
    if (!$r->save()) { fwrite(STDERR, "FERMO: salvataggio della pagina non riuscito\n"); exit(1); }
    if ($c['tv_noindex'] && !$r->setTVValue('noindex', $noindex)) { fwrite(STDERR, "FERMO: TV noindex non scritta\n"); exit(1); }
    $svuota();
};

if (isset($opt['ripristina'])) {
    $b = json_decode((string) @file_get_contents((string) $opt['ripristina']), true);
    if (!is_array($b) || ($b['id'] ?? 0) !== $stato['id']) { fwrite(STDERR, "FERMO: backup non valido o di un'altra pagina\n"); exit(1); }
    echo "  ripristino del contenuto e delle impostazioni salvati: " . substr(preg_replace('/\s+/', ' ', $b['content']), 0, 120) . "\n";
    if ($scrivi) { $applica($b['content'], (int) $b['searchable'], (string) $b['noindex'], isset($b['longtitle']) ? (string) $b['longtitle'] : null); echo "  fatto\n"; }
    exit(0);
}

if ($prod && !isset($opt['mappa'])) { fwrite(STDERR, "FERMO: in produzione serve --mappa=<pagina definitiva dello store locator>\n"); exit(1); }
$mappa = (string) ($opt['mappa'] ?? $c['mappa']);
if (!preg_match('#^/[a-z0-9/_-]+$#', $mappa)) { fwrite(STDERR, "FERMO: --mappa deve essere un percorso del sito (/…)\n"); exit(1); }
if (!$modx->getObject(modResource::class, ['uri' => ltrim($mappa, '/'), 'deleted' => 0, 'published' => 1])) {
    fwrite(STDERR, "FERMO: la pagina della mappa $mappa non esiste o non è pubblicata\n"); exit(1);
}
// mappa compatta: in produzione solo se indicata; sullo stage la pagina di prova, se c'è (altrimenti niente iframe)
$compatta = (string) ($opt['compatta'] ?? ($prod ? '' : $c['compatta']));
if ($compatta !== '') {
    if (!preg_match('#^/[a-z0-9/_-]+$#', $compatta)) { fwrite(STDERR, "FERMO: --compatta deve essere un percorso del sito (/…)\n"); exit(1); }
    if (!$modx->getObject(modResource::class, ['uri' => ltrim($compatta, '/'), 'deleted' => 0, 'published' => 1])) {
        if (isset($opt['compatta'])) { fwrite(STDERR, "FERMO: la pagina della mappa compatta $compatta non esiste o non è pubblicata\n"); exit(1); }
        echo "  ! mappa compatta $compatta non trovata: il riquadro resta senza mappa (crearla con pagina-prova-widget.php)\n";
        $compatta = '';
    }
}
$nuovo = "[[\$ricerca-risultati? &sito=`{$c['codice']}` &colore=`{$c['colore']}` &schede=`1` &mappa=`$mappa` &compatta=`$compatta` &avviso=``]]";
if ($c['tv_noindex'] && !$tvCollegata($modx, (int) $r->get('template'))) {
    fwrite(STDERR, "FERMO: la TV noindex non è collegata al template {$r->get('template')} della pagina\n"); exit(1);
}
$yext = strpos($stato['content'], 'answers-container') !== false;
$nostro = strpos($stato['content'], '[[$ricerca-risultati') !== false;
if (!$yext && !$nostro && !isset($opt['forza'])) {
    fwrite(STDERR, "FERMO: il contenuto non è quello atteso (né Yext né ricerca-risultati): controllarlo, poi --forza\n"); exit(1);
}
if (!$modx->getObject(\MODX\Revolution\modChunk::class, ['name' => 'ricerca-risultati'])) {
    fwrite(STDERR, "FERMO: manca il chunk ricerca-risultati (installare prima il manifest della ricerca)\n"); exit(1);
}
if ($stato['content'] === $nuovo && $stato['searchable'] === 0 && (!$c['tv_noindex'] || $stato['noindex'] === '1')
    && ($c['longtitle'] === null || $stato['longtitle'] === $c['longtitle'])) { echo "  = già aggiornata\n"; exit(0); }
echo "  ~ contenuto: $nuovo\n  ~ ricercabile 0" . ($c['tv_noindex'] ? ', TV noindex 1' : '') .
    ($c['longtitle'] !== null && $stato['longtitle'] !== $c['longtitle'] ? ", titolo lungo «{$c['longtitle']}»" : '') . "\n";
if (!$scrivi) exit(0);
$dir = rtrim($casa, '/') . '/backup-kos-seo-geo/' . date('Ymd-His');
if (!is_dir($dir) && !mkdir($dir, 0700, true)) { fwrite(STDERR, "FERMO: non riesco a creare $dir\n"); exit(1); }
$file = "$dir/risultati-$sito.json";
if (file_put_contents($file, json_encode($stato, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) === false) {
    fwrite(STDERR, "FERMO: backup non scritto ($file)\n"); exit(1);
}
$applica($nuovo, 0, '1', $c['longtitle']);
echo "  backup: $file\n  ripristino: php scripts/ricerca/pagina-risultati.php /www --sito=$sito" . ($prod ? ' --produzione' : '') . " --ripristina=$file --scrivi\n";
