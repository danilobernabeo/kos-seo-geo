<?php
/**
 * sincronizza.php — giro manuale della sincronizzazione YouTube → sezione Video di kosgroup.com (lavoro extra
 * kos-video-youtube). Usa la libreria installata in /www/core/components/kosvideoyoutube/ (installa.php).
 *
 *   php extra/kos-video-youtube/sincronizza.php /www                 prova: video nuovi della playlist del sito, scartati e da controllare
 *   php extra/kos-video-youtube/sincronizza.php /www --scrivi        crea le bozze dei video nuovi (fermo oltre 10, salvo --forza)
 *   php extra/kos-video-youtube/sincronizza.php /www --scrivi --forza
 *   php extra/kos-video-youtube/sincronizza.php /www --elenco        CSV di tutti i video del canale per la redazione
 *        (~/video-youtube-elenco-<data>.csv: «nella playlist del sito sì/no», stato rispetto al sito, playlist); non scrive nel sito
 *   php extra/kos-video-youtube/sincronizza.php /www --elenco-sito   id YouTube di tutte le pagine video (una tantum, per
 *        popolare la playlist del sito con playlist-sito.mjs): ~/video-sito-<data>.txt, un id per riga
 *   php extra/kos-video-youtube/sincronizza.php /www --verifica-sito confronto pagine video del sito / playlist del sito
 *   php extra/kos-video-youtube/sincronizza.php /www --sonda-vertex [--modelli=a,b] [--regioni=x,y] [--video=<id>]
 *        quali modelli Gemini rispondono in quali regioni UE (solo lettura, pochi token)
 *   php extra/kos-video-youtube/sincronizza.php /www --trascrizioni [--max=10] [--id=<risorsa>] [--rifai] [--scrivi]
 *        trascrizione (TV videoTrascrizione) delle pagine video che non l'hanno, dai sottotitoli via Gemini
 *   php extra/kos-video-youtube/sincronizza.php /www --strutture [--id=<risorsa>] [--scrivi]   paragrafo «Strutture citate nel video» sulle bozze
 *   php extra/kos-video-youtube/sincronizza.php /www --ripristina <backup>/ripristino.json [--scrivi]
 *        toglie le bozze create in quel giro (solo se ancora non pubblicate), le miniature e le cartelle rimaste vuote;
 *        rimette testo, description, introtext e trascrizione delle pagine toccate dal giro delle trascrizioni
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$opt = []; $pos = [];
$args = array_slice($argv, 1);
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--ripristina') { $opt['ripristina'] = $args[++$i] ?? ''; continue; }
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $args[$i], $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $args[$i];
}
$scrivi = isset($opt['scrivi']);
$webroot = rtrim($pos[0] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php sincronizza.php /www [--scrivi] [--forza]\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
$lib = MODX_CORE_PATH . 'components/kosvideoyoutube/Sincronizza.php';
if (!is_file($lib)) { fwrite(STDERR, "Libreria non installata: lanciare prima extra/kos-video-youtube/installa.php\n"); exit(1); }
require $lib;
use MODX\Revolution\{modX, modResource};
$modx = modX::getInstance();
$modx->initialize('mgr');

if (isset($opt['mappa'])) {
    // solo la mappa degli indirizzi del contesto web (bozze create prima di questa correzione che danno 404 in anteprima)
    (new KosVideoYoutube\Sincronizza($modx))->aggiornaMappa();
    echo "== Mappa degli indirizzi del contesto web rigenerata.\n"; exit(0);
}
if (isset($opt['ripristina'])) {
    $R = json_decode((string) @file_get_contents((string) $opt['ripristina']), true);
    if (!is_array($R)) { fwrite(STDERR, "Manifest non leggibile\n"); exit(1); }
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DI RIPRISTINO (aggiungere --scrivi)') . "\n";
    foreach ($R['pagine'] ?? [] as [$id, $prima]) {
        $r = $modx->getObject(modResource::class, (int) $id);
        if (!$r) { echo "  ! $id: non trovata\n"; continue; }
        echo "  ~ $id /{$r->get('uri')}: testo e trascrizione di prima\n";
        if (!$scrivi) continue;
        $r->set('content', $prima['content']); $r->set('description', $prima['description']); $r->set('introtext', $prima['introtext']); $r->save();
        $r->setTVValue(KosVideoYoutube\Trascrizioni::TV, $prima['tv']);
        foreach (glob(MODX_CORE_PATH . "cache/*/*/resources/$id.cache.php") ?: [] as $f) @unlink($f);
    }
    foreach ($R['risorse'] ?? [] as $id) {
        $r = $modx->getObject(modResource::class, (int) $id);
        if (!$r) { echo "  = $id: già assente\n"; continue; }
        if ($r->get('published')) { echo "  ! $id /{$r->get('uri')}: pubblicata nel frattempo, la lascio\n"; continue; }
        echo "  - $id /{$r->get('uri')} (bozza, con le sue categorie)\n";
        if ($scrivi) { $r->remove(); $modx->exec('DELETE FROM `' . $modx->getOption('table_prefix') . 'tagger_tag_resources` WHERE `resource` = ' . (int) $id); }
    }
    foreach ($R['file'] ?? [] as $f) {
        echo "  - /$f\n";
        if ($scrivi) { @unlink("$webroot/$f"); foreach (glob("$webroot/assets/cache-img/" . preg_replace('#^assets/|\.jpg$#', '', $f) . '-*.webp') ?: [] as $w) @unlink($w); }
    }
    foreach (array_reverse($R['cartelle'] ?? []) as $id) {
        $r = $modx->getObject(modResource::class, (int) $id);
        if (!$r) continue;
        if ($modx->getCount(modResource::class, ['parent' => $id])) { echo "  ! cartella $id /{$r->get('uri')}: non vuota, la lascio\n"; continue; }
        echo "  - cartella $id /{$r->get('uri')}\n";
        if ($scrivi) $r->remove();
    }
    if ($scrivi && (!empty($R['risorse']) || !empty($R['cartelle']))) { (new KosVideoYoutube\Sincronizza($modx))->aggiornaMappa(); echo "  mappa degli indirizzi rigenerata\n"; }
    exit(0);
}

$s = new KosVideoYoutube\Sincronizza($modx);
$salvaManifest = function (array $c) use ($webroot): string {
    $bk = rtrim((string) (getenv('HOME') ?: '.'), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . '-video-youtube';
    @mkdir($bk, 0700, true);
    file_put_contents("$bk/ripristino.json", json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    return "php extra/kos-video-youtube/sincronizza.php $webroot --ripristina $bk/ripristino.json --scrivi";
};
if (isset($opt['elenco'])) {
    $file = rtrim((string) (getenv('HOME') ?: '.'), '/') . '/video-youtube-elenco-' . date('Ymd') . '.csv';
    try { $s->elencoCsv($file); } catch (Throwable $e) { echo "  ! {$e->getMessage()}\n"; exit(2); }
    echo implode('', array_map(fn($x) => "  $x\n", $s->righe)) . "== Scaricare con: scp kos-stage:" . basename($file) . " .  (o kos-prod)\n";
    exit(0);
}
if (isset($opt['elenco-sito'])) {
    $file = rtrim((string) (getenv('HOME') ?: '.'), '/') . '/video-sito-' . date('Ymd') . '.txt';
    $c = $s->elencoSito($file);
    echo "== $file: {$c['totale']} video ({$c['bozze']} con la sola bozza, {$c['pubblicate']} con la pagina pubblicata)\n== Scaricare con: scp kos-stage:" . basename($file) . " .\n";
    exit(0);
}
if (isset($opt['verifica-sito'])) {
    try { $v = $s->verificaSito(); } catch (Throwable $e) { echo "  ! {$e->getMessage()}\n"; exit(2); }
    echo "== Playlist del sito: {$v['playlist']} video; pagine video del sito: {$v['sito']}\n";
    echo $v['mancanti'] ? '  ! pagine il cui video NON è nella playlist (' . count($v['mancanti']) . '): ' . implode(' ', $v['mancanti']) . "\n" : "  = ogni pagina e bozza ha il suo video nella playlist\n";
    echo $v['senza_pagina'] ? '  ~ video nella playlist senza pagina (' . count($v['senza_pagina']) . ', diventano bozze al prossimo giro se importabili): ' . implode(' ', $v['senza_pagina']) . "\n" : "  = nessun video della playlist senza pagina\n";
    exit($v['mancanti'] ? 2 : 0);
}
if (isset($opt['sonda-vertex'])) {
    // quali modelli Gemini rispondono in quali regioni UE, e se la prima coppia accetta un video YouTube (pochi token)
    $mod = is_string($opt['modelli'] ?? null) ? explode(',', $opt['modelli']) : ['gemini-2.5-flash', 'gemini-3-flash-preview', 'gemini-3.1-flash-lite', 'gemini-3.5-flash', 'gemini-3.5-flash-lite'];
    $reg = is_string($opt['regioni'] ?? null) ? explode(',', $opt['regioni']) : ['europe-west8', 'eu', 'europe-west1', 'europe-west4', 'europe-west9'];
    echo "== SONDA VERTEX (progetto " . $modx->getOption('kos.vertex_progetto') . ")\n";
    try { foreach ((new \KosVideoYoutube\Trascrizioni($modx))->sonda($mod, $reg, is_string($opt['video'] ?? null) ? $opt['video'] : 'iNnNZSGVQtc') as $r) echo "  $r\n"; }
    catch (Throwable $e) { echo "  ! {$e->getMessage()}\n"; exit(2); }
    exit(0);
}
if (isset($opt['aggiorna-testi'])) {
    echo ($scrivi ? '== TESTI DELLE BOZZE' : '== PROVA DEI TESTI DELLE BOZZE (aggiungere --scrivi)') . ' — ' . $modx->getOption('site_url') . "\n";
    $s = new KosVideoYoutube\Sincronizza($modx);
    try { $fatte = $s->aggiornaTesti($scrivi); } catch (Throwable $e) { echo "  ! {$e->getMessage()}\n"; exit(2); }
    echo implode('', array_map(fn($x) => "  $x\n", $s->righe));
    if ($fatte) {
        $bk = rtrim((string) (getenv('HOME') ?: '.'), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . '-video-testi';
        @mkdir($bk, 0700, true);
        file_put_contents("$bk/ripristino.json", json_encode(['pagine' => $fatte], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo '== ' . count($fatte) . " bozze aggiornate.\n== Ripristino: php extra/kos-video-youtube/sincronizza.php $webroot --ripristina $bk/ripristino.json --scrivi\n";
    }
    exit(0);
}
if (isset($opt['strutture'])) {
    echo ($scrivi ? '== STRUTTURE CITATE NELLE BOZZE' : '== PROVA DELLE STRUTTURE CITATE NELLE BOZZE (aggiungere --scrivi)') . ' — ' . $modx->getOption('site_url') . "\n";
    $s = new KosVideoYoutube\Sincronizza($modx);
    try { $fatte = $s->aggiornaStrutture($scrivi, (int) ($opt['id'] ?? 0)); } catch (Throwable $e) { echo "  ! {$e->getMessage()}\n"; exit(2); }
    echo implode('', array_map(fn($x) => "  $x\n", $s->righe));
    if ($fatte) {
        $bk = rtrim((string) (getenv('HOME') ?: '.'), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . '-video-strutture';
        @mkdir($bk, 0700, true);
        file_put_contents("$bk/ripristino.json", json_encode(['pagine' => $fatte], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo '== ' . count($fatte) . " bozze aggiornate.\n== Ripristino: php extra/kos-video-youtube/sincronizza.php $webroot --ripristina $bk/ripristino.json --scrivi\n";
    }
    exit(0);
}
if (isset($opt['trascrizioni']) || isset($opt['descrizioni-neutre'])) {
    echo ($scrivi ? '== TRASCRIZIONI' : '== PROVA DELLE TRASCRIZIONI (aggiungere --scrivi; la prova non chiama YouTube né Gemini)') . (isset($opt['descrizioni-neutre']) ? ' — solo descrizioni generiche delle testimonianze senza testo' : '') . ' — ' . $modx->getOption('site_url') . "\n";
    try { $fatte = $s->trascriviPagine($scrivi, (int) ($opt['max'] ?? 10), (int) ($opt['id'] ?? 0), isset($opt['rifai']), isset($opt['descrizioni-neutre'])); }
    catch (Throwable $e) { echo "  ! {$e->getMessage()}\n"; exit(2); }
    echo implode('', array_map(fn($x) => "  $x\n", $s->righe));
    if ($fatte) echo '== ' . count($fatte) . " pagine con la trascrizione.\n== Ripristino: " . $salvaManifest(['pagine' => $fatte]) . "\n";
    exit(0);
}
echo ($scrivi ? '== SINCRONIZZAZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . ' — ' . $modx->getOption('site_url') . "\n";
try {
    $r = $s->esegui($scrivi, isset($opt['forza']));
} catch (Throwable $e) {
    echo "  ! {$e->getMessage()}\n"; exit(2);
}
echo implode('', array_map(fn($x) => "  $x\n", $s->righe));
$c = $r['creati'];
if ($scrivi && ($c['risorse'] || $c['file'] || $c['cartelle'])) {
    if ($c['risorse'] || $c['cartelle']) $s->aggiornaMappa();   // senza, le bozze nuove danno 404 anche in anteprima
    echo '== ' . count($c['risorse']) . " bozze create (da rivedere e pubblicare dal pannello).\n== Ripristino: " . $salvaManifest($c) . "\n";
} elseif (!$scrivi) echo $r['fermo'] ? "== Con --scrivi si fermerebbe: vedi FERMO.\n" : "== Prova riuscita. Rilanciare con --scrivi per creare le bozze.\n";
exit($r['fermo'] ? 2 : 0);
