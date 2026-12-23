<?php
/**
 * Ospedale Maria Luigia su kosgroup.com — scheda nuova sotto Centri (lavoro extra, fuori dal progetto SEO/GEO).
 *
 * Uso (in SSH sul cloud, dalla radice dell'archivio del repository):
 *   php extra/kos-ospedale-maria-luigia/installa.php /www              prova: controlla e mostra, non scrive
 *   php extra/kos-ospedale-maria-luigia/installa.php /www --scrivi     crea o aggiorna la scheda (ripetibile)
 *   ... --forza                                                        procede anche con le voci segnate FERMO
 *   php extra/kos-ospedale-maria-luigia/installa.php /www --ripristina <cartella>/ripristino.json [--scrivi]
 *
 * Cosa fa (dati in config.json, testi in elementi/, immagini in files/; nessun id fisso: tutto dall'URI):
 *   1. crea (o aggiorna) /it/centri/ospedale-maria-luigia con campi e impostazioni della scheda modello (Villa dei Pini
 *      Firenze), contenuto da elementi/contenuto.html, TV da config.json ed elementi/ (nessuna TV del modello copiata),
 *      aree di intervento e prestazioni (TV di mappatura) dagli URI di config.json; i link {{uri:…}} diventano [[~id]];
 *   2. copia le immagini (testata, card dell'elenco, piè di pagina) se mancano o sono diverse, con backup;
 *   3. aggiunge l'id della scheda alla TV idStruttura della news dell'acquisizione (blocco «Le ultime news da …»);
 *   4. llms.txt (se c'è, cioè in produzione): riga della scheda nella sezione Emilia-Romagna;
 *   5. cache: mappa del contesto (alias nuovo) e le sole pagine coinvolte (scheda, elenco delle cliniche psichiatriche,
 *      Centri, news), niente svuotamento del sito (regola del 14/12).
 * I PDF dei documenti informativi vanno in assets/doc/strutture/ospedale-maria-luigia/ con scripts/pdf/sostituisci-pdf.php.
 */
if (PHP_SAPI !== 'cli') { fwrite(STDERR, "Solo da riga di comando.\n"); exit(1); }

$DIR = __DIR__;
$C = json_decode((string) file_get_contents("$DIR/config.json"), true);
if (!is_array($C)) { fwrite(STDERR, "config.json non leggibile\n"); exit(1); }
$webroot = rtrim($argv[1] ?? '', '/');
$scrivi = in_array('--scrivi', $argv, true);
$forza = in_array('--forza', $argv, true);
$iRip = array_search('--ripristina', $argv, true);
$fileRip = $iRip !== false ? ($argv[$iRip + 1] ?? '') : null;
if ($webroot === '' || !is_file("$webroot/config.core.php")) {
    fwrite(STDERR, "Uso: php installa.php /www [--scrivi] [--forza] | --ripristina <file> [--scrivi]\n");
    exit(1);
}
$errori = 0;
$ferma = function (string $msg) use (&$errori, $forza) {
    echo "  ! $msg" . ($forza ? " — procedo per --forza\n" : " — FERMO\n");
    if (!$forza) $errori++;
};
$corto = fn($s, $n = 110) => mb_strlen($s = str_replace(["\r", "\n"], ['', '\n'], (string) $s)) > $n ? mb_substr($s, 0, $n) . '…' : $s;
$leggi = function (string $rel) use ($DIR): string {
    if (!is_file("$DIR/$rel")) { fwrite(STDERR, "File mancante: $rel\n"); exit(1); }
    return rtrim(str_replace("\r\n", "\n", (string) file_get_contents("$DIR/$rel")), "\n");
};

require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modTemplateVar, modTemplateVarResource, modTemplateVarTemplate, modResourceGroupResource};
$modx = modX::getInstance();
$modx->initialize('mgr');
$siteUrl = (string) $modx->getOption('site_url');
$cloud = basename(rtrim((string) (getenv('HOME') ?: ''), '/'));
$STAGE = in_array($cloud, $C['cloud_stage'], true) || (!in_array($cloud, $C['cloud_produzione'], true) && str_contains($siteUrl, 'stage.'));
$perUri = fn(string $u) => $modx->getObject(modResource::class, ['uri' => $u, 'deleted' => 0]);
$tvValore = function (modResource $r, string $nome) use ($modx): string {
    $tv = $modx->getObject(modTemplateVar::class, ['name' => $nome]);
    $v = $tv ? $modx->getObject(modTemplateVarResource::class, ['tmplvarid' => $tv->get('id'), 'contentid' => $r->get('id')]) : null;
    return $v ? (string) $v->get('value') : '';
};
$svuota = function (array $ids, bool $mappa) use ($modx): int {
    if ($mappa) $modx->cacheManager->refresh(['context_settings' => ['contexts' => ['web']]]);
    $n = 0;
    foreach (array_unique($ids) as $id) foreach (array_unique(array_merge(glob(MODX_CORE_PATH . "cache/*/*/resources/$id.cache.php") ?: [],
        glob(MODX_CORE_PATH . "cache/*/resources/$id.cache.php") ?: [])) as $f) $n += (int) @unlink($f);
    return $n;
};

/* ============================================================ RIPRISTINO */
if ($fileRip !== null) {
    $R = json_decode((string) @file_get_contents($fileRip), true);
    if (!is_array($R)) { fwrite(STDERR, "Manifest di ripristino non leggibile: $fileRip\n"); exit(1); }
    echo ($scrivi ? "== RIPRISTINO" : "== PROVA DI RIPRISTINO (aggiungere --scrivi)") . " da $fileRip\n";
    $ids = [];
    if (!empty($R['creata'])) {
        $o = $modx->getObject(modResource::class, (int) $R['creata']);
        echo "  - scheda creata {$R['creata']}" . ($o ? " /{$o->get('uri')}" : ' (già assente)') . " (con le sue TV)\n";
        if ($scrivi && $o) $o->remove();
        $ids[] = (int) $R['creata'];
    }
    foreach ($R['risorse'] ?? [] as $x) {
        $o = $modx->getObject(modResource::class, (int) $x['id']);
        if (!$o) { echo "  ! risorsa {$x['id']} non trovata\n"; continue; }
        echo "  ~ risorsa {$x['id']} /{$o->get('uri')}: " . implode(', ', array_merge(isset($x['content']) ? ['contenuto'] : [],
            array_keys($x['campi'] ?? []), array_map(fn($n) => "TV $n", array_keys($x['tv'] ?? [])))) . "\n";
        $ids[] = (int) $x['id'];
        if (!$scrivi) continue;
        if (isset($x['content'])) $o->set('content', (string) file_get_contents($x['content']));
        foreach ($x['campi'] ?? [] as $k => $v) $o->set($k, $v);
        $o->save();
        foreach ($x['tv'] ?? [] as $n => $v) $o->setTVValue($n, $v);
    }
    foreach ($R['file_modificati'] ?? [] as $x) { echo "  ~ /{$x['rel']}: versione di prima\n"; if ($scrivi) copy($x['backup'], "$webroot/{$x['rel']}"); }
    foreach (array_reverse($R['file_creati'] ?? []) as $rel) { echo "  - /$rel\n"; if ($scrivi) @unlink("$webroot/$rel"); }
    foreach (array_reverse($R['cartelle_create'] ?? []) as $rel) if ($scrivi) @rmdir("$webroot/$rel");
    foreach ($R['pagine_cache'] ?? [] as $id) $ids[] = (int) $id;
    if ($scrivi) echo '== Cache: mappa del contesto e ' . $svuota($ids, true) . " file delle pagine coinvolte. Ripristino completato.\n";
    exit(0);
}

/* ============================================================ 1. RIFERIMENTI */
echo ($scrivi ? "== INSTALLAZIONE" : "== PROVA (nessuna scrittura; aggiungere --scrivi)") . " — Ospedale Maria Luigia su $siteUrl (cloud $cloud: "
   . ($STAGE ? 'stage' : 'PRODUZIONE') . ")\n";
$modello = $perUri($C['modello_uri']);
$elenco = $perUri($C['elenco_uri']);
$centri = $perUri($C['centri_uri']);
if (!$modello) { $ferma("modello /{$C['modello_uri']} non trovato"); exit(2); }
printf("  modello %d /%s (template %d, genitore %d, pubblicata %d, menu %s, ricercabile %d)\n", $modello->get('id'), $modello->get('uri'),
    $modello->get('template'), $modello->get('parent'), $modello->get('published'), $modello->get('hidemenu') ? 'nascosta' : 'visibile', $modello->get('searchable'));
echo '  elenco  ' . ($elenco ? "{$elenco->get('id')} /{$elenco->get('uri')} (la scheda entra con la TV tipo_struttura)" : 'assente') . "\n";

/* ============================================================ 2. CONTENUTO E TV */
$risolvi = function (string $s, ?int $idNuova = null) use ($perUri, $ferma, $C): string {
    return preg_replace_callback('/\{\{uri:([^}]+)\}\}/', function ($m) use ($perUri, $ferma, $idNuova, $C) {
        if ($m[1] === "it/centri/{$C['campi']['alias']}") return $idNuova !== null ? (string) $idNuova : $m[0];
        if ($r = $perUri($m[1])) return (string) $r->get('id');
        $ferma("link a /{$m[1]}: risorsa non trovata");
        return $m[0];
    }, $s);
};
$contenuto = $risolvi($leggi($C['contenuto']));
$RIS = !empty($C['riservata']);   // in approvazione: raggiungibile dall'indirizzo, ma nascosta, non ricercabile, noindex
$tvNuove = [];
foreach ($C['tv'] as $n => $v) $tvNuove[$n] = ['config', (string) $v];
$tvNuove['noindex'] = [$RIS ? 'riservata' : 'pubblica', $RIS ? '1' : ''];
foreach ($C['tv_da_file'] as $n => $f) $tvNuove[$n] = [$f, $risolvi($leggi($f))];
$tvServiziIds = [];
foreach ($C['tv_servizi'] as $n => $uris) {
    $ids = [];
    foreach ($uris as $u) { $r = $perUri($u); if (!$r) $ferma("servizio /$u non trovato"); else $ids[] = (int) $r->get('id'); }
    $tvNuove[$n] = ['servizi: ' . count($ids) . ' pagine', implode(',', $ids)];
    $tvServiziIds = array_merge($tvServiziIds, $ids);
}
ksort($tvNuove);
echo "\n-- Contenuto (" . strlen($contenuto) . " byte) e TV\n";
preg_match_all('/\[\[~(\d+)\]\]/', $contenuto . implode("\n", array_column($tvNuove, 1)), $ln);
echo '  link [[~id]]: ' . implode(', ', array_map(fn($i) => $i . ' /' . (($r = $modx->getObject(modResource::class, (int) $i)) ? $r->get('uri') : '?'), array_unique($ln[1]))) . "\n";
foreach ($tvNuove as $n => [$da, $v]) printf("  TV %-26s %-24s %s\n", $n, "($da)", $corto($v, 80));
$tutto = $contenuto . "\n" . implode("\n", array_column($tvNuove, 1));
foreach ($C['parole_del_modello'] as $w) if (stripos($tutto, $w) !== false) $ferma("resta «{$w}» del modello");
preg_match_all('/\[\[!\s*([\w.\-$]+)/', $tutto, $nc);
foreach (array_unique($nc[1]) as $n) $ferma("chiamata non in cache [[!$n…]] (il chunk documenti, con la sua cache interna, è fuori da qui)");
if (preg_match('/\{\{uri:/', $tutto)) $ferma('link {{uri:…}} non risolti');
foreach (['str.lat', 'str.lng'] as $n) if (($tvNuove[$n][1] ?? '') === '') {
    if ($STAGE) echo "  i TV $n vuota: sullo stage si procede (il nodo della struttura nel dato strutturato resta senza coordinate)\n";
    else { echo "  ! TV $n vuota: coordinate da inserire in config.json prima della produzione — FERMO (anche con --forza)\n"; $errori++; }
}
foreach ($tvNuove as $n => [, $v]) {
    $tvo = $modx->getObject(modTemplateVar::class, ['name' => $n]);
    if (!$tvo) { if ($v !== '') $ferma("TV $n inesistente sul sito"); continue; }
    if (!$modx->getCount(modTemplateVarTemplate::class, ['tmplvarid' => $tvo->get('id'), 'templateid' => (int) $modello->get('template')])) {
        echo "  i TV $n non assegnata al template della scheda: il valore si scrive, ma non compare nel pannello\n";
    }
}

/* ============================================================ 3. CAMPI */
echo "\n-- Campi\n";
$esistente = $modx->getObject(modResource::class, ['parent' => $modello->get('parent'), 'alias' => $C['campi']['alias'], 'deleted' => 0]);
$altro = $modx->getObject(modResource::class, ['alias' => $C['campi']['alias'], 'deleted' => 0, 'context_key' => $modello->get('context_key')]);
if ($altro && (!$esistente || $altro->get('id') !== $esistente->get('id'))) $ferma("alias {$C['campi']['alias']} già usato da {$altro->get('id')} /{$altro->get('uri')}");
echo $esistente ? "  la scheda esiste già (id {$esistente->get('id')}): AGGIORNAMENTO con backup; visibilità invariata\n" : "  scheda nuova\n";
$campi = $modello->toArray('', true);
foreach (['id', 'uri', 'createdon', 'createdby', 'editedon', 'editedby', 'publishedon', 'publishedby', 'deleted', 'deletedon',
          'deletedby', 'pub_date', 'unpub_date', 'properties'] as $k) unset($campi[$k]);
$campi = array_merge($campi, $C['campi'], ['content' => $contenuto, 'uri_override' => 0]);
if ($RIS) { $campi['hidemenu'] = 1; $campi['searchable'] = 0; }
echo '  visibilità: ' . ($RIS ? 'RISERVATA (in approvazione: nascosta dai menu, elenchi e sitemap; non ricercabile; noindex, nofollow; fuori da llms.txt e dalla news)' : 'pubblica') . "\n";
$campi['menuindex'] = $esistente ? (int) $esistente->get('menuindex') : (int) $modello->get('menuindex') + 1;
foreach (['pagetitle', 'longtitle', 'description', 'alias'] as $k) printf("  %-12s %s\n", $k, $campi[$k]);
printf("  %-12s published %d, searchable %d, hidemenu %d, cacheable %d, richtext %d, template %d\n", 'impostazioni',
    $campi['published'], $campi['searchable'], $campi['hidemenu'], $campi['cacheable'], $campi['richtext'], $campi['template']);
$lt = mb_strlen($campi['longtitle']); $ld = mb_strlen($campi['description']);
if ($lt > 65 || substr_count($campi['longtitle'], '| KOS') !== 1) $ferma("title di $lt caratteri o senza « | KOS» una volta");
if ($ld > 160) $ferma("description di $ld caratteri");
echo "  title $lt caratteri, description $ld\n";

/* ============================================================ 4. NEWS, LLMS.TXT, IMMAGINI */
echo "\n-- News (TV idStruttura)\n";
$news = [];
foreach ($C['news_uri'] as $u) {
    $r = $perUri($u);
    if (!$r) { echo "  i /$u assente: salto\n"; continue; }
    $news[] = [$r, $v = $tvValore($r, 'idStruttura')];
    echo "  {$r->get('id')} /$u: idStruttura «{$v}»" . ($RIS ? " (riservata: senza l'id della scheda)\n" : " + id della scheda\n");
}
$llmsNuovo = null;
if (is_file("$webroot/llms.txt")) {
    $l = (string) file_get_contents("$webroot/llms.txt");
    if ($RIS) {
        if (str_contains($l, $C['llms']['riga'])) { $llmsNuovo = str_replace($C['llms']['riga'] . "\n", '', $l); echo "\n-- llms.txt: - riga della scheda (riservata)\n"; }
        else echo "\n-- llms.txt: riga assente (riservata)\n";
    }
    elseif (str_contains($l, $C['llms']['riga'])) echo "\n-- llms.txt: riga già presente\n";
    else {
        $righe = explode("\n", $l); $dopo = null;
        foreach ($righe as $i => $r) if (str_contains($r, $C['llms']['dopo_riga_con'])) $dopo = $i;
        if ($dopo === null) $ferma('llms.txt: riga di riferimento non trovata');
        else { array_splice($righe, $dopo + 1, 0, [$C['llms']['riga']]); $llmsNuovo = implode("\n", $righe); echo "\n-- llms.txt: + {$C['llms']['riga']}\n"; }
    }
} else echo "\n-- llms.txt assente (stage): niente da fare\n";
echo "\n-- Immagini (files/)\n";
$foto = [];
foreach ($C['immagini'] as $a) {
    $src = "$DIR/files/$a";
    if (!is_file($src)) { $ferma("files/$a assente nel pacchetto"); continue; }
    $d = getimagesize($src);
    if (is_file("$webroot/$a") && md5_file($src) === md5_file("$webroot/$a")) { echo "  = /$a già uguale\n"; continue; }
    $foto[] = $a;
    echo '  ' . (is_file("$webroot/$a") ? '~' : '+') . " /$a ({$d[0]}×{$d[1]}, " . filesize($src) . " byte)\n";
}
$doc = "$webroot/assets/doc/strutture/{$C['campi']['alias']}";
$pdf = glob("$doc/*.pdf") ?: [];
echo "\n-- Documenti informativi: /assets/doc/strutture/{$C['campi']['alias']}/ " . ($pdf ? count($pdf) . ' PDF (' . implode(', ', array_map('basename', $pdf)) . ')' : 'vuota: i PDF si mettono con scripts/pdf/sostituisci-pdf.php') . "\n";

/* ============================================================ SCRITTURA */
if ($errori) { echo "\n== $errori problemi (FERMO): niente è stato scritto.\n"; exit(2); }
if (!$scrivi) { echo "\n== Prova completata senza problemi. Per applicare: stesso comando con --scrivi\n"; exit(0); }

$bk = rtrim((string) (getenv('HOME') ?: '.'), '/') . '/backup-kos-seo-geo/' . date('Ymd-His') . '-ospedale-maria-luigia';
@mkdir($bk, 0775, true);
$R = ['creata' => null, 'risorse' => [], 'file_creati' => [], 'cartelle_create' => [], 'file_modificati' => [], 'pagine_cache' => []];
$salvaR = fn() => file_put_contents("$bk/ripristino.json", json_encode($R, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo "\n== Backup in $bk\n";
if ($esistente) {
    $f = "$bk/risorsa-{$esistente->get('id')}.html";
    file_put_contents($f, (string) $esistente->get('content'));
    $x = ['id' => (int) $esistente->get('id'), 'content' => $f, 'campi' => [], 'tv' => []];
    foreach (array_keys(array_diff_key($campi, ['content' => 1])) as $k) $x['campi'][$k] = $esistente->get($k);
    foreach (array_keys($tvNuove) as $n) $x['tv'][$n] = $tvValore($esistente, $n);
    $R['risorse'][] = $x; $salvaR();
    // visibilità sempre da config: riservata → nascosta e non ricercabile; pubblica → come il modello (23/12)
    foreach (['menuindex', 'published', 'alias'] as $k) unset($campi[$k]);
    $o = $esistente;
    $o->fromArray($campi);
} else {
    $o = $modx->newObject($modello->get('class_key') ?: modResource::class);
    $o->fromArray($campi);
    $o->set('createdon', time()); $o->set('createdby', 1);
    if ($campi['published']) { $o->set('publishedon', time()); $o->set('publishedby', 1); }
}
if (!is_dir($bk) || !is_writable($bk)) { echo "  ! cartella di backup $bk non scrivibile: niente scritto\n"; exit(2); }
if (!$o->save()) { echo "  ! scheda: salvataggio fallito\n"; exit(2); }
if ((string) $o->get('uri') === '') { $o->set('uri', $o->getAliasPath($o->get('alias'))); $o->save(); }
$ID = (int) $o->get('id');
if (!$esistente) {
    $R['creata'] = $ID; $salvaR();
    foreach ($modx->getIterator(modResourceGroupResource::class, ['document' => $modello->get('id')]) as $g) {
        $ng = $modx->newObject(modResourceGroupResource::class);
        $ng->fromArray(['document_group' => $g->get('document_group'), 'document' => $ID]);
        $ng->save();
    }
}
// il contenuto e le TV possono contenere il link alla scheda stessa: si risolve ora che c'è l'id
if (str_contains($o->get('content'), '{{uri:')) { $o->set('content', $risolvi((string) $o->get('content'), $ID)); $o->save(); }
foreach ($tvNuove as $n => [, $v]) {
    if (!$modx->getCount(modTemplateVar::class, ['name' => $n]) || ($v === '' && !$esistente)) continue;
    if (!$o->setTVValue($n, $risolvi($v, $ID))) { echo "  ! TV $n non scritta\n"; $errori++; }
}
echo '  ' . ($esistente ? '~' : '+') . " scheda $ID /{$o->get('uri')}\n";
foreach ($news as [$r, $v]) {
    $ids = array_values(array_filter(array_map('trim', explode(',', $v)), 'strlen'));
    if ($RIS) {
        if (!in_array((string) $ID, $ids, true)) { echo "  = news {$r->get('id')}: senza l'id della scheda\n"; continue; }
        $R['risorse'][] = ['id' => (int) $r->get('id'), 'tv' => ['idStruttura' => $v]]; $salvaR();
        $r->setTVValue('idStruttura', implode(',', array_diff($ids, [(string) $ID])));
        echo "  ~ news {$r->get('id')}: tolto l'id della scheda (riservata)\n";
        continue;
    }
    if (in_array((string) $ID, $ids, true)) { echo "  = news {$r->get('id')}: id già presente\n"; continue; }
    $R['risorse'][] = ['id' => (int) $r->get('id'), 'tv' => ['idStruttura' => $v]]; $salvaR();
    $r->setTVValue('idStruttura', implode(',', array_merge($ids, [(string) $ID])));
    echo "  ~ news {$r->get('id')}: idStruttura «" . implode(',', array_merge($ids, [(string) $ID])) . "»\n";
}
if ($llmsNuovo !== null) {
    copy("$webroot/llms.txt", "$bk/llms.txt");
    $R['file_modificati'][] = ['rel' => 'llms.txt', 'backup' => "$bk/llms.txt"]; $salvaR();
    file_put_contents("$webroot/llms.txt", $llmsNuovo);
    echo "  ~ /llms.txt\n";
}
foreach ($foto as $a) {
    $cartella = dirname("$webroot/$a");
    if (!is_dir($cartella)) { mkdir($cartella, 0775, true); $R['cartelle_create'][] = dirname($a); }
    if (is_file("$webroot/$a")) {
        @mkdir("$bk/immagini", 0775, true);
        $b = "$bk/immagini/" . str_replace('/', '__', $a);
        copy("$webroot/$a", $b);
        $R['file_modificati'][] = ['rel' => $a, 'backup' => $b];
    } else $R['file_creati'][] = $a;
    copy("$DIR/files/$a", "$webroot/$a");
    @chmod("$webroot/$a", 0644);
    $salvaR();
    echo "  + /$a\n";
}
$ids = [$ID];
foreach ([$elenco, $centri] as $x) if ($x) $ids[] = (int) $x->get('id');
// pagine dei servizi mappati: possono elencare le strutture che li offrono
foreach ($tvServiziIds as $i) $ids[] = $i;
// sitemap (le schede nascoste dai menu ne escono) e llms.txt sono file o pagine in cache
foreach (['sitemap.xml', 'it/sitemap.xml'] as $u) if ($x = $perUri($u)) $ids[] = (int) $x->get('id');
foreach ($news as [$r]) $ids[] = (int) $r->get('id');
$R['pagine_cache'] = $ids; $salvaR();
echo '== Cache: mappa del contesto e ' . $svuota($ids, true) . ' file delle pagine coinvolte (' . implode(', ', $ids) . "); niente scaldacache.\n";
echo "== Scheda: {$siteUrl}{$o->get('uri')}\n";
echo "== Ripristino: php extra/kos-ospedale-maria-luigia/installa.php /www --ripristina $bk/ripristino.json --scrivi\n";
echo $errori ? "== $errori problemi: vedi sopra.\n" : "== Nessun problema.\n";
exit($errori ? 2 : 0);
