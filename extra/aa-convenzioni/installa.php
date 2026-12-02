<?php
/**
 * installa.php — elenco delle convenzioni su /le-convenzioni di anniazzurri.it (lavoro extra aa-convenzioni).
 * Ripetibile: riscrive l'elenco da convenzioni.json (ordine alfabetico), backup e ripristino a ogni --scrivi.
 *
 * Uso (SSH, dalla cartella dell'archivio del repository):
 *   php extra/aa-convenzioni/installa.php /www                    prova: confronto voce per voce, niente scritto
 *   php extra/aa-convenzioni/installa.php /www --scrivi
 *   php extra/aa-convenzioni/installa.php /www --ripristina <backup>/ripristino.json [--scrivi]
 *
 * Tocca solo il contenuto della risorsa, e solo i paragrafi fra «Gli Enti con cui sono convenzionate le RSA Anni Azzurri
 * sono:» e il riquadro «Hai bisogno di informazioni più dettagliate?». Testi introduttivi, template e dato strutturato
 * restano come sono. La voce Fasdac conserva il suo paragrafo (riquadro azzurro con il link «Leggi di più»).
 * Si ferma se sulla pagina c'è una voce che non è né in «voci» (nome o «prima») né in «rimosse»: chi ha aggiunto una
 * convenzione dal pannello non la perde.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$DIR = __DIR__;
$opt = []; $pos = [];
foreach (array_slice($argv, 1) as $a) { if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a; }
if (isset($opt['ripristina']) && $opt['ripristina'] === true) { $i = array_search('--ripristina', $argv, true); $opt['ripristina'] = $argv[$i + 1] ?? ''; $pos = array_values(array_diff($pos, [$opt['ripristina']])); }
$scrivi = isset($opt['scrivi']);
$webroot = rtrim($pos[0] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php installa.php /www [--scrivi]\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource};
$modx = modX::getInstance();
$modx->initialize('mgr');

if (isset($opt['ripristina'])) {
    $R = json_decode((string) @file_get_contents((string) $opt['ripristina']), true);
    if (!is_array($R) || !isset($R['risorsa'])) { fwrite(STDERR, "Manifest non leggibile\n"); exit(1); }
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DI RIPRISTINO (aggiungere --scrivi)') . "\n  ~ risorsa {$R['risorsa']['id']}: contenuto di prima\n";
    if ($scrivi && ($r = $modx->getObject(modResource::class, $R['risorsa']['id']))) { $r->set('content', $R['risorsa']['content']); $r->save(); $modx->cacheManager->refresh(); echo "== Fatto, cache svuotata.\n"; }
    exit(0);
}

$C = json_decode((string) file_get_contents("$DIR/convenzioni.json"), true);
$norm = fn(string $s): string => trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
$chiave = fn(string $s): string => mb_strtolower(preg_replace('/\p{Mn}/u', '', Normalizer::normalize($s, Normalizer::FORM_D)));

echo ($scrivi ? '== APPLICAZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . " — /le-convenzioni\n";
$errori = 0;
$ferma = function (string $m) use (&$errori) { echo "  ! $m — FERMO\n"; $errori++; };

$r = $modx->getObject(modResource::class, ['uri:IN' => ['le-convenzioni', 'le-convenzioni/'], 'deleted' => 0]);
if (!$r) { echo "  ! risorsa /le-convenzioni non trovata — FERMO\n"; exit(2); }
echo "  risorsa {$r->get('id')} /{$r->get('uri')} (template {$r->get('template')}, pubblicata {$r->get('published')})\n";
$c0 = (string) $r->get('content');
$NL = str_contains($c0, "\r\n") ? "\r\n" : "\n";

// blocco dell'elenco: dopo la frase d'apertura, fino al primo <div (riquadro dei contatti)
$re = '#(Gli Enti con cui sono convenzionate le RSA Anni Azzurri sono:\s*</p>)(.*?)(\s*<div\b)#s';
if (preg_match_all($re, $c0, $mm) !== 1) { echo "  ! frase «Gli Enti con cui sono convenzionate…» seguita da un <div> non trovata una volta sola nel contenuto — FERMO\n"; exit(2); }
$blocco = $mm[2][0];
preg_match_all('#<p\b[^>]*>.*?</p>#s', $blocco, $pp);
$resto = trim(preg_replace('#<p\b[^>]*>.*?</p>#s', '', $blocco));
if ($resto !== '') $ferma('fra i paragrafi dell\'elenco c\'è altro: ' . mb_substr($resto, 0, 120));
$attuali = [];   // testo normalizzato → html del paragrafo
foreach ($pp[0] as $p) {
    $t = $norm($p);
    if (str_starts_with($t, 'Fasdac')) $t = 'Fasdac Forma diretta';
    if (isset($attuali[$t])) $ferma("voce doppia sulla pagina: $t");
    $attuali[$t] = $p;
}
echo '  sulla pagina: ' . count($attuali) . " voci\n";

$usate = [];
$righe = [];
$conta = ['=' => 0, '~' => 0, '+' => 0, '-' => 0];
foreach ($C['voci'] as $v) {
    $nome = $v['nome'];
    if ($nome === 'Fasdac Forma diretta') {
        if (!isset($attuali[$nome])) { $ferma('paragrafo Fasdac non trovato sulla pagina'); continue; }
        $righe[] = $attuali[$nome]; $usate[$nome] = 1; $conta['=']++;
        echo "  = $nome (paragrafo attuale, con il link)\n";
        continue;
    }
    $html = '<p><strong>' . htmlspecialchars($nome, ENT_NOQUOTES | ENT_HTML5, 'UTF-8') . '</strong></p>';
    $righe[] = $html;
    if (isset($attuali[$nome])) { $usate[$nome] = 1; $conta['=']++; echo "  = $nome\n"; }
    elseif (isset($v['prima']) && isset($attuali[$v['prima']])) { $usate[$v['prima']] = 1; $conta['~']++; echo "  ~ {$v['prima']}  →  $nome\n"; }
    else { $conta['+']++; echo "  + $nome" . (isset($v['prima']) ? "  (attesa sulla pagina come «{$v['prima']}», non trovata)" : '') . "\n"; }
}
foreach (array_keys($attuali) as $t) {
    if (isset($usate[$t])) continue;
    if (in_array($t, $C['rimosse'], true)) { $conta['-']++; echo "  - $t\n"; }
    else $ferma("voce sulla pagina non prevista in convenzioni.json: «{$t}» (aggiungerla a «voci» o a «rimosse»)");
}
foreach ($C['rimosse'] as $t) if (!isset($attuali[$t])) echo "  = $t: già tolta\n";

// ordine alfabetico crescente, senza accenti e maiuscole
$nomi = array_column($C['voci'], 'nome');
$ordinati = $nomi; usort($ordinati, fn($a, $b) => strcmp($chiave($a), $chiave($b)));
if ($nomi !== $ordinati) $ferma('convenzioni.json non è in ordine alfabetico');

$nuovo = $NL . implode($NL, $righe);
$c = preg_replace_callback($re, fn($m) => $m[1] . $nuovo . $m[3], $c0, 1);
echo "  totale: " . count($righe) . " voci (= {$conta['=']} invariate, ~ {$conta['~']} modificate, + {$conta['+']} nuove, - {$conta['-']} tolte)\n";
echo '  contenuto: ' . ($c === $c0 ? 'invariato' : strlen($c0) . ' → ' . strlen($c) . ' byte') . "\n";

if ($errori) { echo "== $errori problemi: niente scritto.\n"; exit(2); }
if (!$scrivi) { echo "== Prova riuscita. Rilanciare con --scrivi.\n"; exit(0); }
if ($c === $c0) { echo "== Niente da scrivere.\n"; exit(0); }

$bk = rtrim((string) (getenv('HOME') ?: $DIR), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . '-aa-convenzioni';
mkdir($bk, 0700, true);
file_put_contents("$bk/risorsa-{$r->get('id')}.html", $c0);
file_put_contents("$bk/ripristino.json", json_encode(['risorsa' => ['id' => (int) $r->get('id'), 'content' => $c0]], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$r->set('content', $c);
$r->save();
$modx->cacheManager->refresh();
echo "  ~ risorsa {$r->get('id')}\n== Cache svuotata. Ripristino: php extra/aa-convenzioni/installa.php $webroot --ripristina $bk/ripristino.json --scrivi\n";
