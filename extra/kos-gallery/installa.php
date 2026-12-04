<?php
/**
 * installa.php — gallery fotografica in una news di kosgroup.com (lavoro extra kos-gallery), con lo stesso codice delle
 * gallery di testata delle schede struttura: snippet galleryStruttura (griglia .gallery-struttura, PhotoSwipe, testi
 * alternativi «<nome> – foto N di T», varianti WebP dal filtro del sito).
 *
 *   php extra/kos-gallery/installa.php /www extra/kos-gallery/<gallery>.json             prova
 *   php extra/kos-gallery/installa.php /www extra/kos-gallery/<gallery>.json --scrivi
 *   php extra/kos-gallery/installa.php /www extra/kos-gallery/<gallery>.json --togli --scrivi
 *   ... --varianti --scrivi     rigenera le varianti WebP anche delle foto già presenti
 *   php extra/kos-gallery/installa.php /www --ripristina <backup>/ripristino.json [--scrivi]
 *
 * Copia le foto da extra/kos-gallery/files/<cartella>/ in /www/<cartella>/ (le foto già presenti e uguali restano; una
 * foto diversa con lo stesso nome va nel backup) e mette la chiamata allo snippet nel contenuto della news, fra i segni
 * <!-- inizio gallery-news --> e <!-- fine gallery-news -->: prima del testo «prima_di», se c'è, altrimenti in fondo.
 * Svuota la cache della sola news.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$DIR = __DIR__;
$opt = []; $pos = [];
$args = array_slice($argv, 1);
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--ripristina') { $opt['ripristina'] = $args[++$i] ?? ''; continue; }
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $args[$i], $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $args[$i];
}
$scrivi = isset($opt['scrivi']);
$webroot = rtrim($pos[0] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php installa.php /www <gallery>.json [--scrivi]\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource};
$modx = modX::getInstance();
$modx->initialize('mgr');
$svuota = function (modResource $r) use ($modx): void {
    $modx->cacheManager->delete($r->getCacheKey((string) $r->get('context_key')), [xPDO\xPDO::OPT_CACHE_KEY => $modx->getOption('cache_resource_key', null, 'resource')]);
};

if (isset($opt['ripristina'])) {
    $R = json_decode((string) @file_get_contents((string) $opt['ripristina']), true);
    if (!is_array($R)) { fwrite(STDERR, "Manifest non leggibile\n"); exit(1); }
    $bk = dirname((string) $opt['ripristina']);
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DI RIPRISTINO (aggiungere --scrivi)') . " — risorsa {$R['id']}\n";
    foreach ($R['foto_aggiunte'] as $f) { echo "  - /$f\n"; if ($scrivi) @unlink("$webroot/$f"); }
    foreach ($R['foto_sostituite'] as $f) { echo "  ~ /$f (versione di prima)\n"; if ($scrivi) copy("$bk/foto/" . basename($f), "$webroot/$f"); }
    if ($scrivi && ($r = $modx->getObject(modResource::class, (int) $R['id']))) { $r->set('content', $R['content']); $r->save(); $svuota($r); echo "== Fatto, cache della news svuotata.\n"; }
    exit(0);
}

$G = json_decode((string) @file_get_contents($pos[1] ?? ''), true);
if (!is_array($G) || empty($G['uri']) || empty($G['cartella']) || empty($G['nome'])) { fwrite(STDERR, "File della gallery non leggibile (uri, cartella, nome)\n"); exit(1); }
$cartella = trim($G['cartella'], '/');
if (!preg_match('#^assets/img/news/[a-z0-9-]+$#', $cartella)) { fwrite(STDERR, "cartella attesa: assets/img/news/<nome>\n"); exit(1); }
$togli = isset($opt['togli']);
$r = $modx->getObject(modResource::class, ['uri:IN' => [$G['uri'], $G['uri'] . '/'], 'context_key' => 'web', 'deleted' => 0]);
if (!$r) { echo "  ! /{$G['uri']} non trovata — FERMO\n"; exit(2); }
echo ($scrivi ? '== APPLICAZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . ($togli ? ' — TOGLIE la gallery' : '') . " su /{$r->get('uri')} (risorsa {$r->get('id')}) di " . $modx->getOption('site_url') . "\n";

// foto
$src = "$DIR/files/$cartella"; $dst = "$webroot/$cartella";
$foto = $togli ? [] : (glob("$src/*.{jpg,jpeg,png}", GLOB_BRACE) ?: []);
if (!$togli && !$foto) { echo "  ! nessuna foto in files/$cartella — FERMO\n"; exit(2); }
$aggiunte = []; $sostituite = [];
foreach ($foto as $f) {
    $b = basename($f); $kb = round(filesize($f) / 1024);
    if (filesize($f) > 200 * 1024) { echo "  ! $b: $kb KB, oltre 200 KB — FERMO\n"; exit(2); }
    [$w, $h] = getimagesize($f);
    if (!is_file("$dst/$b")) { $aggiunte[] = "$cartella/$b"; echo "  + /$cartella/$b ({$w}×{$h}, $kb KB)\n"; }
    elseif (md5_file("$dst/$b") !== md5_file($f)) { $sostituite[] = "$cartella/$b"; echo "  ~ /$cartella/$b ({$w}×{$h}, $kb KB)\n"; }
    else echo "  = /$cartella/$b\n";
}
if (!$togli && is_dir($dst)) foreach (array_diff(array_map('basename', glob("$dst/*.{jpg,jpeg,png,gif}", GLOB_BRACE) ?: []), array_map('basename', $foto)) as $x) echo "  ! /$cartella/$x è nella cartella sul server ma non nel repository: entra nella gallery\n";

// contenuto
$c0 = (string) $r->get('content');
$NL = str_contains($c0, "\r\n") ? "\r\n" : "\n";
$re = '#\R?<!-- inizio gallery-news -->.*?<!-- fine gallery-news -->#s';
$n = preg_match_all($re, $c0);
if ($n > 1) { echo "  ! gallery presente $n volte nel contenuto — FERMO\n"; exit(2); }
$fuori = preg_replace($re, '', $c0);
if (!$togli && preg_match('#\[\[!?galleryStruttura\b[^\]]*\]\]#', $fuori, $g)) { echo "  ! nel contenuto c'è già una chiamata alla gallery fuori dai segni (l'editor visuale toglie i commenti?): " . mb_substr($g[0], 0, 120) . " — FERMO\n"; exit(2); }
$chiamata = '[[galleryStruttura? &path=`' . $cartella . '/` &nome=`' . str_replace('`', "'", $G['nome']) . '` &priorita=`0` &subito=`1`]]';
$blocco = "<!-- inizio gallery-news -->$NL$chiamata$NL<!-- fine gallery-news -->";
if ($togli) {
    if ($n === 0) { echo "== Gallery già assente nel contenuto.\n"; exit(0); }
    $c = preg_replace($re, '', $c0, 1); echo "  - gallery tolta dal contenuto (le foto restano sul server)\n";
} elseif ($n === 1) {
    $c = preg_replace_callback($re, fn($x) => (preg_match('#^\R#', $x[0], $y) ? $y[0] : '') . $blocco, $c0, 1);
    echo $c === $c0 ? "  = gallery già nel contenuto e uguale\n" : "  ~ chiamata della gallery aggiornata\n";
} elseif (!empty($G['prima_di']) && substr_count($c0, $G['prima_di']) === 1) {
    $c = str_replace($G['prima_di'], $blocco . $NL . $G['prima_di'], $c0);
    $p = strpos($c0, $G['prima_di']); echo "  + gallery nel contenuto prima di «" . mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags(substr($c0, $p, 400)))), 0, 70) . "…»\n";
} else {
    if (!empty($G['prima_di'])) { echo "  ! testo «prima_di» trovato " . substr_count($c0, $G['prima_di']) . " volte, atteso 1 — FERMO\n"; exit(2); }
    $c = rtrim($c0) . $NL . $blocco . $NL; echo "  + gallery in fondo al contenuto\n";
}
echo "  chiamata: $chiamata\n";
// varianti WebP e larghezze dello srcset (libreria comune del sito, come il plugin ImmaginiCaricamento al caricamento
// dal pannello): senza, il filtro ImmaginiDifferite non avvolge le foto in <picture>. --varianti: anche per le foto già presenti.
$lib = MODX_CORE_PATH . 'components/kosseogeo/Immagini.php';
$perVarianti = $togli ? [] : (isset($opt['varianti']) ? array_map(fn($f) => "$cartella/" . basename($f), $foto) : array_merge($aggiunte, $sostituite));
if ($perVarianti) echo is_file($lib) ? '  varianti WebP da generare: ' . count($perVarianti) . " foto\n" : "  ! libreria Immagini non installata: niente varianti WebP\n";
if ($c === $c0 && !$aggiunte && !$sostituite && !(isset($opt['varianti']) && $perVarianti)) { echo "== Niente da scrivere.\n"; exit(0); }
if (!$scrivi) { echo "== Prova riuscita. Rilanciare con --scrivi.\n"; exit(0); }

$bk = rtrim((string) (getenv('HOME') ?: $DIR), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . '-gallery-' . basename($cartella);
is_dir("$bk/foto") || mkdir("$bk/foto", 0700, true);
is_dir($dst) || mkdir($dst, 0755, true);
foreach ($sostituite as $f) copy("$webroot/$f", "$bk/foto/" . basename($f));
foreach (array_merge($aggiunte, $sostituite) as $f) { if (!copy("$DIR/files/$f", "$webroot/$f")) { echo "  ! copia fallita: $f\n"; exit(2); } @chmod("$webroot/$f", 0644); }
file_put_contents("$bk/ripristino.json", json_encode(['id' => (int) $r->get('id'), 'content' => $c0, 'foto_aggiunte' => $aggiunte, 'foto_sostituite' => $sostituite], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
if ($c !== $c0) { $r->set('content', $c); $r->save(); }
if ($perVarianti && is_file($lib)) {
    require_once $lib;
    $im = new \KosSeoGeo\Immagini(MODX_BASE_PATH, ['solo_webp' => (string) $modx->getOption('kosseogeo.img_solo_webp', null, '0') === '1']);
    foreach ($perVarianti as $f) {
        @touch("$webroot/$f", time() - 1);   // data nuova: il filtro WebP rilegge le varianti (le tiene in cache per file e data); le varianti restano più recenti
        $v = $im->varianti("$webroot/$f", true);
        echo "  varianti $f: " . implode(', ', array_map(fn($x) => $x['w'], $v)) . "\n";
    }
}
$svuota($r);
echo "== Scritto, cache della news svuotata.\n== Ripristino: php extra/kos-gallery/installa.php $webroot --ripristina $bk/ripristino.json --scrivi\n";
