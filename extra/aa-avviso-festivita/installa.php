<?php
/**
 * installa.php — avviso sugli orari del Numero Verde durante le festività nella pagina /contatti di anniazzurri.it
 * (lavoro extra aa-avviso-festivita). Testo in elementi/avviso.html.
 *
 *   php extra/aa-avviso-festivita/installa.php /www              prova
 *   php extra/aa-avviso-festivita/installa.php /www --scrivi     inserisce (o aggiorna) l'avviso
 *   php extra/aa-avviso-festivita/installa.php /www --togli [--scrivi]     toglie l'avviso (dal 7 gennaio)
 *   php extra/aa-avviso-festivita/installa.php /www --svuota --scrivi     svuota solo la cache della pagina
 *   php extra/aa-avviso-festivita/installa.php /www --ripristina <backup>/ripristino.json [--scrivi]
 *
 * L'avviso va subito dopo la frase «Compila i tuoi dati … numero verde … dalle 17.00» e prima del form, fra i segni
 * <!-- inizio avviso-festivita --> e <!-- fine avviso-festivita -->. Tocca solo il contenuto della risorsa e svuota la
 * cache della sola pagina.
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
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php installa.php /www [--togli] [--scrivi]\n"); exit(1); }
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
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DI RIPRISTINO (aggiungere --scrivi)') . " — risorsa {$R['id']}\n";
    if ($scrivi && ($r = $modx->getObject(modResource::class, (int) $R['id']))) { $r->set('content', $R['content']); $r->save(); $svuota($r); echo "== Fatto, cache della pagina svuotata.\n"; }
    exit(0);
}

$r = $modx->getObject(modResource::class, ['uri:IN' => ['contatti', 'contatti/'], 'context_key' => 'web', 'deleted' => 0]);
if (!$r) { echo "  ! risorsa /contatti non trovata — FERMO\n"; exit(2); }
$togli = isset($opt['togli']);
echo ($scrivi ? '== APPLICAZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . ($togli ? ' — TOGLIE' : '') . " l'avviso su /{$r->get('uri')} (risorsa {$r->get('id')}) di " . $modx->getOption('site_url') . "\n";
$c0 = (string) $r->get('content');
$NL = str_contains($c0, "\r\n") ? "\r\n" : "\n";
$reAvviso = '#\R?<!-- inizio avviso-festivita -->.*?<!-- fine avviso-festivita -->#s';
$n = preg_match_all($reAvviso, $c0);
if ($n > 1) { echo "  ! avviso presente $n volte — FERMO\n"; exit(2); }
$avviso = str_replace("\n", $NL, rtrim((string) file_get_contents("$DIR/elementi/avviso.html")));

if ($togli) {
    if ($n === 0) { echo "== Avviso già assente: niente da fare.\n"; exit(0); }
    $c = preg_replace($reAvviso, '', $c0, 1);
    echo "  - avviso tolto\n";
} elseif ($n === 1) {
    $c = preg_replace_callback($reAvviso, fn($m) => (str_starts_with($m[0], "\r\n") ? "\r\n" : (str_starts_with($m[0], "\n") ? "\n" : '')) . $avviso, $c0, 1);
    echo $c === $c0 ? "  = avviso già presente e uguale\n" : "  ~ avviso aggiornato\n";
} else {
    $re = '#<p class="h4 text-azure">Compila i tuoi dati.*?</p>#s';
    if (preg_match_all($re, $c0, $m, PREG_OFFSET_CAPTURE) !== 1) { echo "  ! frase «Compila i tuoi dati … numero verde» trovata " . count($m[0] ?? []) . " volte, attesa 1 — FERMO\n"; exit(2); }
    if (!str_contains($m[0][0][0], '800 131 851') || !str_contains($m[0][0][0], '17.00')) { echo "  ! la frase non contiene più numero verde e orari — FERMO\n"; exit(2); }
    $fine = $m[0][0][1] + strlen($m[0][0][0]);
    $c = substr($c0, 0, $fine) . $NL . $avviso . substr($c0, $fine);
    echo "  + avviso inserito dopo la frase con numero verde e orari, prima del form\n";
}
if (!$togli) {
    // dopo l'avviso deve venire la colonna del form (div.content-left con lo script di HubSpot, un chunk o un <form>)
    $dopo = substr($c, strpos($c, '<!-- fine avviso-festivita -->') + 30, 600);
    echo '  dopo l\'avviso: ' . mb_substr(trim(preg_replace('/\s+/', ' ', $dopo)), 0, 160) . " …\n";
    if (!preg_match('#content-left|hbspt\.forms|<form\b|\[\[\$?\!?[a-zA-Z]#', $dopo)) { echo "  ! dopo l'avviso non c'è la colonna del form — FERMO\n"; exit(2); }
}
echo '  contenuto: ' . ($c === $c0 ? 'invariato' : strlen($c0) . ' → ' . strlen($c) . ' byte') . "\n";
if ($c === $c0) {
    if (isset($opt['svuota']) && $scrivi) { $svuota($r); echo "== Niente da scrivere; cache della pagina svuotata (--svuota).\n"; exit(0); }
    echo "== Niente da scrivere" . (isset($opt['svuota']) ? ' (con --scrivi svuota la cache della pagina)' : '') . ".\n"; exit(0);
}
if (!$scrivi) { echo "== Prova riuscita. Rilanciare con --scrivi.\n"; exit(0); }

$bk = rtrim((string) (getenv('HOME') ?: $DIR), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . '-aa-avviso-festivita' . ($togli ? '-tolto' : '');
is_dir($bk) || mkdir($bk, 0700, true);
file_put_contents("$bk/ripristino.json", json_encode(['id' => (int) $r->get('id'), 'content' => $c0], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$r->set('content', $c);
$r->save();
$svuota($r);
echo "== Scritto, cache della pagina svuotata.\n== Ripristino: php extra/aa-avviso-festivita/installa.php $webroot --ripristina $bk/ripristino.json --scrivi\n";
