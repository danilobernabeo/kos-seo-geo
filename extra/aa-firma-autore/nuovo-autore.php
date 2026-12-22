<?php
/**
 * Firma autore su anniazzurri.it (lavoro extra aa-firma-autore): pagina di un autore in più.
 * Template «autore», TV aut.*, contenitore /autori/ e plugin esistono già (installa.php, 3/11): qui si crea solo la
 * pagina /autori/<alias> dal JSON dell'autore e se ne copia la foto. La pagina compare da sola nella select della TV
 * aut.ref degli articoli (resourcelist: figli del contenitore /autori/ con il template autore).
 *
 * Uso (in SSH sul cloud, dalla cartella extra/aa-firma-autore estratta dall'archivio):
 *   php nuovo-autore.php /www autore-<alias>.json              prova: controlla e mostra, non scrive
 *   php nuovo-autore.php /www autore-<alias>.json --scrivi     crea la pagina (pubblicata solo se aut.consenso = 1)
 *   php nuovo-autore.php /www autore-<alias>.json --aggiorna [--scrivi]
 *                                                              pagina esistente: riscrive campi, contenuto e TV; se la foto
 *                                                              del pacchetto è diversa la sostituisce (backup) e ne rigenera le varianti
 *   php nuovo-autore.php /www --ripristina <cartella>/ripristino.json [--scrivi]
 *
 * Nel contenuto i link interni si scrivono [[~{{uri:<uri>}}]]: lo script li risolve in [[~id]] e si ferma se la
 * pagina non c'è. Cache: mappa del contesto (alias nuovo), la sola pagina autore e la sitemap; niente svuotamento del sito.
 */
if (PHP_SAPI !== 'cli') exit(1);
$DIR = __DIR__;
$webroot = rtrim($argv[1] ?? '', '/');
$scrivi = in_array('--scrivi', $argv, true);
$aggiorna = in_array('--aggiorna', $argv, true);
$iRip = array_search('--ripristina', $argv, true);
$fileRip = $iRip !== false ? ($argv[$iRip + 1] ?? '') : null;
$fileJ = $fileRip === null ? ($argv[2] ?? '') : '';
if ($webroot === '' || !is_file("$webroot/config.core.php") || ($fileRip === null && !is_file("$DIR/$fileJ"))) {
    fwrite(STDERR, "Uso: php nuovo-autore.php /www autore-<alias>.json [--aggiorna] [--scrivi] | /www --ripristina <file> [--scrivi]\n");
    exit(1);
}
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modDocument, modTemplate, modTemplateVar, modTemplateVarResource, modTemplateVarTemplate};
$modx = modX::getInstance();
$modx->initialize('mgr');
$errori = 0;
$ferma = function (string $m) use (&$errori) { echo "  ! $m — FERMO\n"; $errori++; };
$svuota = function (array $ids) use ($modx): int {
    $modx->cacheManager->refresh(['context_settings' => ['contexts' => ['web']]]);
    $n = 0;
    foreach ($ids as $id) foreach (array_unique(array_merge(glob(MODX_CORE_PATH . "cache/*/*/resources/$id.cache.php") ?: [],
        glob(MODX_CORE_PATH . "cache/*/resources/$id.cache.php") ?: [])) as $f) $n += (int) @unlink($f);
    // sitemap di pdoSitemap: ha una cache propria (core/cache/pdotools/sitemap/<chiave>/…), che non segue quella delle risorse
    foreach (glob(MODX_CORE_PATH . 'cache/*/sitemap', GLOB_ONLYDIR) ?: [] as $d) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f)
            $f->isDir() ? @rmdir($f->getPathname()) : ($n += (int) @unlink($f->getPathname()));
    }
    return $n;
};

/* ---------- ripristino ---------- */
if ($fileRip !== null) {
    $R = json_decode((string) @file_get_contents($fileRip), true);
    if (!is_array($R)) { fwrite(STDERR, "Manifest non leggibile\n"); exit(1); }
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DI RIPRISTINO (aggiungere --scrivi)') . "\n";
    if (!empty($R['creata']) && ($p = $modx->getObject(modResource::class, (int) $R['creata']))) {
        echo "  - pagina {$R['creata']} /{$p->get('uri')} (con le sue TV)\n";
        if ($scrivi) $p->remove();
    }
    if (!empty($R['prima'])) {
        $p = $modx->getObject(modResource::class, (int) $R['prima']['id']);
        echo "  ~ pagina {$R['prima']['id']}: campi, contenuto e TV di prima\n";
        if ($scrivi && $p) {
            $p->fromArray($R['prima']['campi']); $p->save();
            foreach ($R['prima']['tv'] as $n => $v) $p->setTVValue($n, $v);
        }
    }
    foreach ($R['file_creati'] ?? [] as $rel) { echo "  - /$rel\n"; if ($scrivi) @unlink("$webroot/$rel"); }
    foreach ($R['file_modificati'] ?? [] as $x) {
        echo "  ~ /{$x['rel']}: versione di prima\n";
        if ($scrivi) { copy($x['backup'], "$webroot/{$x['rel']}"); foreach (glob("$webroot/assets/cache-img/" . preg_replace('#^assets/#', '', preg_replace('/\.[a-z]+$/i', '', $x['rel'])) . '-*') ?: [] as $v) @unlink($v); }
    }
    if ($scrivi) echo '== Cache: mappa del contesto e ' . $svuota(array_filter([(int) ($R['creata'] ?? 0), (int) ($R['prima']['id'] ?? 0)])) . " file. Fatto.\n";
    exit(0);
}

/* ---------- controlli ---------- */
$J = json_decode((string) file_get_contents("$DIR/$fileJ"), true);
if (!is_array($J) || empty($J['risorsa']['alias']) || !isset($J['tv'], $J['contenuto'])) { fwrite(STDERR, "$fileJ non valido\n"); exit(1); }
$R = $J['risorsa'];
echo ($scrivi ? '== SCRITTURA' : '== PROVA (aggiungere --scrivi)') . " — pagina autore {$R['pagetitle']} su " . $modx->getOption('site_url') . "\n";
$tpl = $modx->getObject(modTemplate::class, ['templatename' => 'autore']);
$cont = $modx->getObject(modResource::class, ['alias' => 'autori', 'parent' => 0, 'context_key' => 'web', 'deleted' => 0]);
if (!$tpl) $ferma('template «autore» non trovato (prima installa.php)');
if (!$cont) $ferma('contenitore /autori/ non trovato (prima installa.php)');
if ($errori) exit(2);
echo "  template autore {$tpl->get('id')}, contenitore /autori/ {$cont->get('id')}\n";
$esistente = $modx->getObject(modResource::class, ['uri' => $R['uri'], 'context_key' => 'web']);
if ($esistente && !$aggiorna) $ferma("/{$R['uri']} esiste già (id {$esistente->get('id')}): per riscriverla --aggiorna");
if (!$esistente && $aggiorna) $ferma("/{$R['uri']} non esiste: niente da aggiornare");
if ($modx->getObject(modResource::class, ['alias' => $R['alias'], 'context_key' => 'web', 'id:!=' => $esistente ? $esistente->get('id') : 0])) $ferma("alias {$R['alias']} già usato");
// TV: tutte quelle del JSON devono esistere ed essere sul template autore
$tvObj = [];
foreach ($J['tv'] as $n => $v) {
    $tv = $modx->getObject(modTemplateVar::class, ['name' => $n]);
    if (!$tv) { $ferma("TV $n inesistente"); continue; }
    if (!$modx->getCount(modTemplateVarTemplate::class, ['tmplvarid' => $tv->get('id'), 'templateid' => $tpl->get('id')])) $ferma("TV $n non assegnata al template autore");
    $tvObj[$n] = $tv;
}
$pubblica = (int) ($J['tv']['aut.consenso'] ?? 0) === 1 && (int) ($R['published'] ?? 0) === 1;
// contenuto: link interni
$contenuto = preg_replace_callback('/\{\{uri:([^}]+)\}\}/', function ($m) use ($modx, $ferma) {
    $r = $modx->getObject(modResource::class, ['uri' => $m[1], 'context_key' => 'web', 'deleted' => 0, 'published' => 1]);
    if (!$r) { $ferma("link a /{$m[1]}: pagina pubblicata non trovata"); return $m[0]; }
    return (string) $r->get('id');
}, (string) $J['contenuto']);
if (preg_match('/\{\{|\[\[!|<h1/i', $contenuto)) $ferma('contenuto con segnaposto, chiamate non in cache o H1');
foreach (['longtitle' => 65, 'description' => 160] as $k => $max) if (mb_strlen((string) $R[$k]) > $max) $ferma("$k oltre $max caratteri");
printf("  %s /%s «%s» (%s, ricercabile %d, nascosta dal menu %d)\n", $esistente ? '~' : '+', $R['uri'], $R['pagetitle'],
    $pubblica ? 'pubblicata' : 'NON pubblicata (aut.consenso o published)', (int) $R['searchable'], (int) $R['hidemenu']);
foreach (['longtitle', 'description', 'introtext'] as $k) echo "    $k: {$R[$k]}\n";
preg_match_all('/\[\[~(\d+)\]\]/', $contenuto, $ln);
echo '    contenuto: ' . strlen($contenuto) . ' byte; link [[~id]]: ' . implode(', ', array_map(fn($i) => $i . ' /' . $modx->getObject(modResource::class, (int) $i)->get('uri'), $ln[1])) . "\n";
foreach ($J['tv'] as $n => $v) if ((string) $v !== '') echo "    $n = " . mb_strimwidth(str_replace("\n", ' | ', (string) $v), 0, 110, '…') . "\n";
// foto
$foto = ltrim((string) $J['foto']['destinazione_sul_sito'], '/');
$src = "$DIR/" . $J['foto']['file'];
if (ltrim((string) $J['tv']['aut.foto'], '/') !== $foto) $ferma('aut.foto e foto.destinazione_sul_sito non coincidono');
$copia = false; $sostituisci = false;
if (!is_file($src)) $ferma("foto $src mancante");
elseif (is_file("$webroot/$foto")) {
    if (md5_file("$webroot/$foto") === md5_file($src)) echo "  = /$foto già presente\n";
    elseif ($aggiorna) { $sostituisci = $copia = true; $d = getimagesize($src); echo "  ~ /$foto sostituita ({$d[0]}×{$d[1]}, " . filesize($src) . " byte; la vecchia nel backup; varianti in assets/cache-img rigenerate)\n"; }
    else $ferma("/$foto esiste con un contenuto diverso (per sostituirla --aggiorna)");
} else { $copia = true; $d = getimagesize($src); echo "  + /$foto ({$d[0]}×{$d[1]}, " . filesize($src) . " byte)\n"; }
// select della TV aut.ref
$ref = $modx->getObject(modTemplateVar::class, ['name' => 'aut.ref']);
$ip = $ref ? $ref->get('input_properties') : [];
echo '  select aut.ref: ' . ($ref && (string) ($ip['parents'] ?? '') === (string) $cont->get('id') ? "elenca i figli di /autori/ col template autore: la pagina ci entra da sola" : 'DA CONTROLLARE (parents ' . ($ip['parents'] ?? '?') . ')') . "\n";
if ($errori) { echo "== $errori problemi: niente scritto.\n"; exit(2); }
if (!$scrivi) { echo "== Prova riuscita. Rilanciare con --scrivi.\n"; exit(0); }

/* ---------- scrittura ---------- */
$bk = rtrim((string) getenv('HOME'), '/') . '/backup-kos-seo-geo/' . date('Ymd-His') . '-autore-' . $R['alias'];
if (!@mkdir($bk, 0775, true)) { echo "  ! backup $bk non creato — FERMO\n"; exit(2); }
$rip = ['creata' => null, 'prima' => null, 'file_creati' => [], 'file_modificati' => []];
$salva = fn() => file_put_contents("$bk/ripristino.json", json_encode($rip, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$campi = ['pagetitle' => $R['pagetitle'], 'longtitle' => $R['longtitle'], 'description' => $R['description'],
          'introtext' => $R['introtext'], 'content' => $contenuto, 'hidemenu' => (int) $R['hidemenu'], 'searchable' => (int) $R['searchable']];
if ($esistente) {
    $rip['prima'] = ['id' => (int) $esistente->get('id'), 'campi' => [], 'tv' => []];
    foreach (array_keys($campi) as $k) $rip['prima']['campi'][$k] = $esistente->get($k);
    foreach (array_keys($tvObj) as $n) $rip['prima']['tv'][$n] = (string) $esistente->getTVValue($n);
    $salva();
    $p = $esistente;
    $p->fromArray($campi);
    $p->save();
} else {
    $p = $modx->newObject(modDocument::class);
    $p->fromArray($campi + ['alias' => $R['alias'], 'parent' => (int) $cont->get('id'), 'template' => (int) $tpl->get('id'),
        'published' => $pubblica ? 1 : 0, 'publishedon' => $pubblica ? time() : 0, 'publishedby' => $pubblica ? 1 : 0,
        'richtext' => 1, 'cacheable' => 1, 'isfolder' => 0, 'context_key' => 'web', 'createdon' => time(), 'createdby' => 1,
        // use_alias_path spento: /autori/<alias> solo con l'URI fissato, chiave dell'entità (@id), da non cambiare
        'uri_override' => 1, 'uri' => $R['uri']]);
    if (!$p->save()) { echo "  ! pagina: salvataggio fallito — FERMO\n"; exit(2); }
    $rip['creata'] = (int) $p->get('id'); $salva();
    if ($p->get('uri') !== $R['uri']) { echo "  ! uri {$p->get('uri')} diverso da {$R['uri']} — FERMO (ripristinare)\n"; exit(2); }
}
foreach ($J['tv'] as $n => $v) if ((string) $v !== '' || $esistente) $p->setTVValue($n, (string) $v);
echo '  ' . ($esistente ? '~' : '+') . " pagina {$p->get('id')} /{$p->get('uri')}\n";
if ($copia) {
    @mkdir(dirname("$webroot/$foto"), 0775, true);
    if ($sostituisci) {
        copy("$webroot/$foto", "$bk/" . basename($foto));
        $rip['file_modificati'][] = ['rel' => $foto, 'backup' => "$bk/" . basename($foto)];
    } else $rip['file_creati'][] = $foto;
    $salva();
    copy($src, "$webroot/$foto"); @chmod("$webroot/$foto", 0644);
    // varianti dello snippet immagine (assets/cache-img/<percorso senza assets/>-<larghezza>.*): si rigenerano dalla foto nuova
    $base = preg_replace('#^assets/#', '', preg_replace('/\.[a-z]+$/i', '', $foto));
    foreach (glob("$webroot/assets/cache-img/$base-*") ?: [] as $v) @unlink($v);
    echo '  ' . ($sostituisci ? '~' : '+') . " /$foto\n";
}
echo '== Cache: mappa del contesto e ' . $svuota([(int) $p->get('id')]) . " file della pagina; niente scaldacache.\n";
echo "== Ripristino: php nuovo-autore.php /www --ripristina $bk/ripristino.json --scrivi\n";
exit(0);
