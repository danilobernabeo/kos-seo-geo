<?php
/**
 * aggiungi.php — aggiunge in fondo al contenuto di una news di anniazzurri.it un blocco di elementi/ (lavoro extra
 * aa-news-aggiornamenti), fra i segni <!-- inizio <nome> --> e <!-- fine <nome> -->: al rilancio lo aggiorna.
 *
 *   php extra/aa-news-aggiornamenti/aggiungi.php /www --uri=<uri della news> --blocco=<file in elementi/>   prova
 *   ... --scrivi
 *   ... --togli --scrivi                                    toglie il blocco
 *   php extra/aa-news-aggiornamenti/aggiungi.php /www --ripristina <backup>/ripristino.json [--scrivi]
 *
 * Tocca solo il campo content della risorsa; svuota la cache della sola pagina (contesto della risorsa).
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
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php aggiungi.php /www --uri=... --blocco=...\n"); exit(1); }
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

$uri = trim((string) ($opt['uri'] ?? ''), '/');
$file = "$DIR/elementi/" . basename((string) ($opt['blocco'] ?? ''));
if ($uri === '' || !is_file($file)) { fwrite(STDERR, "--uri e --blocco (file in elementi/) obbligatori\n"); exit(1); }
$blocco = rtrim((string) file_get_contents($file));
if (!preg_match('#^<!-- inizio ([a-z0-9-]+) -->#', $blocco, $m) || !str_ends_with($blocco, "<!-- fine {$m[1]} -->")) { fwrite(STDERR, "il blocco deve iniziare con <!-- inizio <nome> --> e finire con <!-- fine <nome> -->\n"); exit(1); }
$nome = $m[1];
$r = $modx->getObject(modResource::class, ['uri:IN' => [$uri, "$uri/"], 'context_key' => 'web', 'deleted' => 0]);
if (!$r) { echo "  ! /$uri non trovata — FERMO\n"; exit(2); }
$togli = isset($opt['togli']);
echo ($scrivi ? '== APPLICAZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . ($togli ? ' — TOGLIE' : '') . " «{$nome}» su /{$r->get('uri')} (risorsa {$r->get('id')}) di " . $modx->getOption('site_url') . "\n";
$c0 = (string) $r->get('content');
$NL = str_contains($c0, "\r\n") ? "\r\n" : "\n";
$blocco = str_replace("\n", $NL, str_replace("\r\n", "\n", $blocco));
$re = '#\R?<!-- inizio ' . $nome . ' -->.*?<!-- fine ' . $nome . ' -->#s';
$n = preg_match_all($re, $c0);
if ($n > 1) { echo "  ! blocco presente $n volte — FERMO\n"; exit(2); }
if ($togli) {
    if ($n === 0) { echo "== Blocco già assente.\n"; exit(0); }
    $c = preg_replace($re, '', $c0, 1); echo "  - blocco tolto\n";
} elseif ($n === 1) {
    $c = preg_replace_callback($re, fn($x) => (preg_match('#^\R#', $x[0], $y) ? $y[0] : '') . $blocco, $c0, 1);
    echo $c === $c0 ? "  = blocco già presente e uguale\n" : "  ~ blocco aggiornato\n";
} else {
    $c = rtrim($c0) . $NL . $blocco . $NL;
    echo "  + blocco aggiunto in fondo, dopo: …" . mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags(substr(rtrim($c0), -220)))), -110) . "\n";
}
if ($c === $c0) { echo "== Niente da scrivere.\n"; exit(0); }
echo '  contenuto: ' . strlen($c0) . ' → ' . strlen($c) . " byte\n";
if (!$scrivi) { echo "== Prova riuscita. Rilanciare con --scrivi.\n"; exit(0); }
$bk = rtrim((string) (getenv('HOME') ?: $DIR), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . "-news-$nome" . ($togli ? '-tolto' : '');
is_dir($bk) || mkdir($bk, 0700, true);
file_put_contents("$bk/ripristino.json", json_encode(['id' => (int) $r->get('id'), 'content' => $c0], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$r->set('content', $c);
$r->save();
$svuota($r);
echo "== Scritto, cache della pagina svuotata.\n== Ripristino: php extra/aa-news-aggiornamenti/aggiungi.php $webroot --ripristina $bk/ripristino.json --scrivi\n";
