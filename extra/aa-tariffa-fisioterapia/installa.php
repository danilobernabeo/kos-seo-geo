<?php
/**
 * installa.php — tariffa della fisioterapia a domicilio su /cure-domiciliari-private-milano (lavoro extra
 * aa-tariffa-fisioterapia). Ripetibile: aggiorna snippet, chunk e chiamate; backup e manifest a ogni --scrivi.
 *
 * Uso (SSH, dalla cartella dell'archivio del repository):
 *   php extra/aa-tariffa-fisioterapia/installa.php /www                          prova (date vere: 2026-12-01 → 2027-01-31)
 *   php extra/aa-tariffa-fisioterapia/installa.php /www --scrivi
 *   php extra/aa-tariffa-fisioterapia/installa.php /www --dal=2026-11-30 --scrivi    box, FAQ e riga dell'apertura dal 30/11
 *        (la riga del modulo resta dal 1/12: non cita la data d'inizio); con --collaudo anche la riga (solo stage)
 *   php extra/aa-tariffa-fisioterapia/installa.php /www --ripristina <backup>/ripristino.json [--scrivi]
 *
 * Elementi: snippet tariffaPeriodo; chunk aa-tariffa-fisio-box, aa-tariffa-fisio-riga, aa-tariffa-fisio-faq, aa-tariffa-fisio-hero.
 * Contenuto della risorsa (solo questo; template, head, CSS del sito e dato strutturato non si toccano):
 *   - id="comuni" sul titolo «Scopri se il servizio è attivo nel tuo comune» (destinazione del link del box);
 *   - [[!tariffaPeriodo? … &chunk=`aa-tariffa-fisio-box`]] dopo la griglia «Cosa offre Anni Azzurri a Casa»;
 *   - [[!tariffaPeriodo? … &chunk=`aa-tariffa-fisio-riga`]] dopo il testo introduttivo del modulo;
 *   - [[!tariffaPeriodo? … &chunk=`aa-tariffa-fisio-faq`]] come prima domanda delle FAQ;
 *   - [[!tariffaPeriodo? … &chunk=`aa-tariffa-fisio-hero`]] nell'apertura, fra il testo introduttivo e i pulsanti: riquadro
 *     con il prezzo in grande (17/12, richiesta del referente; fino al 16/12 era una riga piccola sotto la nota).
 * Pagina pubblica /assistenza-e-cure-domiciliari-in-regime-privato (17/12): [[!tariffaPeriodo? … &chunk=`aa-tariffa-fisio-pubblica`]]
 * prima del primo titolo «Anni Azzurri a Casa. …».
 * Cache: solo le due pagine e gli elementi (regola del 14/12), niente svuotamento del sito.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$DIR = __DIR__;
$opt = []; $pos = [];
foreach (array_slice($argv, 1) as $a) { if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a; }
$scrivi = isset($opt['scrivi']);
$DAL = (string) ($opt['dal'] ?? '2026-12-01');
$AL = (string) ($opt['al'] ?? '2027-01-31');
foreach ([$DAL, $AL] as $d) if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) { fwrite(STDERR, "Data non valida: $d\n"); exit(1); }
$webroot = rtrim($pos[0] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php installa.php /www [--dal=AAAA-MM-GG] [--al=AAAA-MM-GG] [--scrivi]\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modChunk, modSnippet};
$modx = modX::getInstance();
$modx->initialize('mgr');
// cache (regola del 14/12): elementi e sole pagine toccate
$svuota = function (array $ids) use ($modx): int {
    $modx->cacheManager->refresh(['scripts' => []]); $n = 0;
    foreach ($ids as $id) foreach (array_unique(array_merge(glob(MODX_CORE_PATH . "cache/*/*/resources/$id.cache.php") ?: [], glob(MODX_CORE_PATH . "cache/*/resources/$id.cache.php") ?: [])) as $f) if (@unlink($f)) $n++;
    return $n;
};

if (isset($opt['ripristina'])) {
    $R = json_decode((string) @file_get_contents((string) $opt['ripristina']), true);
    if (!is_array($R)) { fwrite(STDERR, "Manifest non leggibile\n"); exit(1); }
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DI RIPRISTINO (aggiungere --scrivi)') . "\n";
    $risorse = $R['risorse'] ?? (isset($R['risorsa']) ? [$R['risorsa']] : []);
    foreach ($risorse as $x) { echo "  ~ risorsa {$x['id']}: contenuto di prima\n"; if ($scrivi && ($r = $modx->getObject(modResource::class, $x['id']))) { $r->set('content', $x['content']); $r->save(); } }
    foreach ($R['elementi'] ?? [] as $x) {
        $cl = $x['tipo'] === 'snippet' ? modSnippet::class : modChunk::class;
        $o = $modx->getObject($cl, ['name' => $x['nome']]);
        if ($x['prima'] === null) { echo "  - {$x['tipo']} {$x['nome']}\n"; if ($scrivi && $o) $o->remove(); }
        else { echo "  ~ {$x['tipo']} {$x['nome']}: versione di prima\n"; if ($scrivi && $o) { $o->setContent($x['prima']); $o->save(); } }
    }
    if ($scrivi) { echo '== Fatto. Cache: elementi e ' . $svuota(array_column($risorse, 'id')) . " file delle pagine.\n"; }
    exit(0);
}

echo ($scrivi ? '== APPLICAZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . " — periodo $DAL → $AL"
    . (($DAL !== '2026-12-01' || $AL !== '2027-01-31') ? '  (date diverse da quelle della tariffa' . (isset($opt['collaudo']) ? ', COLLAUDO: anche la riga del modulo' : ', riga del modulo dal 2026-12-01') . ')' : '') . "\n";
$oggi = (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Y-m-d');
echo "  oggi a Roma $oggi (PHP: " . date_default_timezone_get() . ', ' . date('Y-m-d H:i') . '): il box ' . ($oggi >= $DAL && $oggi <= $AL ? 'COMPARE' : 'non compare') . "\n";
$errori = 0;
$ferma = function (string $m) use (&$errori) { echo "  ! $m — FERMO\n"; $errori++; };

$r = $modx->getObject(modResource::class, ['uri:IN' => ['cure-domiciliari-private-milano', 'cure-domiciliari-private-milano/'], 'deleted' => 0]);
if (!$r) { echo "  ! risorsa non trovata — FERMO\n"; exit(2); }
echo "  risorsa {$r->get('id')} /{$r->get('uri')}, in cache {$r->get('cacheable')}\n";
$c0 = (string) $r->get('content');
$c = $c0;

// elementi
$el = [['snippet', 'tariffaPeriodo', trim(preg_replace('/^\s*<\?php\s*/', '', (string) file_get_contents("$DIR/elementi/tariffaPeriodo.php")))]];
foreach (['aa-tariffa-fisio-box', 'aa-tariffa-fisio-riga', 'aa-tariffa-fisio-faq', 'aa-tariffa-fisio-hero', 'aa-tariffa-fisio-pubblica'] as $n) $el[] = ['chunk', $n, rtrim((string) file_get_contents("$DIR/elementi/$n.html"))];
foreach ($el as [$tipo, $nome, $testo]) {
    $o = $modx->getObject($tipo === 'snippet' ? modSnippet::class : modChunk::class, ['name' => $nome]);
    echo '  ' . (!$o ? '+' : ($o->getContent() === $testo ? '=' : '~')) . " $tipo $nome\n";
}

// contenuto: ogni chiamata si aggiorna se c'è, altrimenti si inserisce dopo il suo punto di aggancio
// la riga del modulo («€ 50 a seduta per le sedute eseguite fino al 31 gennaio») non dice da quando vale: non si
// anticipa mai prima del 1/12; box, FAQ e riga dell'apertura citano le date e possono comparire prima (Danilo, 30/11)
$dalDi = fn(string $ch) => $ch === 'aa-tariffa-fisio-riga' && $DAL < '2026-12-01' && !isset($opt['collaudo']) ? '2026-12-01' : $DAL;
$chiamata = fn(string $ch) => "[[!tariffaPeriodo? &dal=`{$dalDi($ch)}` &al=`$AL` &chunk=`$ch`]]";
$NL = str_contains($c, "\r\n") ? "\r\n" : "\n";
$punti = [
    'aa-tariffa-fisio-box' => ['#(\r?\n  </div>\r?\n</section>\r?\n\r?\n\[\[- =+ TELEMEDICINA)#', 'prima', '    '],
    'aa-tariffa-fisio-riga' => ['#<p class="contatti-lead">.*?</p>#s', 'dopo', '        '],
    'aa-tariffa-fisio-faq' => ['#<div class="acc" data-acc="faq">#', 'dopo', '      '],
    'aa-tariffa-fisio-hero' => ['#<div class="hero-cta">#', 'prima', '    '],
];
// 17/12: la chiamata del riquadro nell'apertura si sposta da sotto la nota a prima dei pulsanti
$reHeroVecchia = '#(<p class="hero-note">.*?</p>)\R[ \t]*\[\[!tariffaPeriodo\?[^\]]*&chunk=`aa-tariffa-fisio-hero`\]\]#s';
if (preg_match($reHeroVecchia, $c)) { $c = preg_replace($reHeroVecchia, '$1', $c, 1); echo "  - chiamata aa-tariffa-fisio-hero sotto la nota dell'apertura (si sposta prima dei pulsanti)\n"; }
foreach ($punti as $ch => [$re, $dove, $rientro]) {
    $reEsiste = '#\[\[!tariffaPeriodo\?[^\]]*&chunk=`' . preg_quote($ch, '#') . '`\]\]#';
    $n = preg_match_all($reEsiste, $c);
    if ($n === 1) { $c = preg_replace_callback($reEsiste, fn() => $chiamata($ch), $c); echo "  = chiamata $ch presente (date aggiornate)\n"; continue; }
    if ($n > 1) { $ferma("chiamata $ch presente $n volte"); continue; }
    $k = preg_match_all($re, $c);
    if ($k !== 1) { $ferma("punto di aggancio di $ch trovato $k volte, atteso 1"); continue; }
    $c = preg_replace_callback($re, fn($m) => $dove === 'prima' ? ($ch === 'aa-tariffa-fisio-hero' ? $chiamata($ch) . $NL . $rientro . $m[0] : $NL . $rientro . $chiamata($ch) . $m[0]) : $m[0] . $NL . $rientro . $chiamata($ch), $c, 1);
    echo "  + chiamata $ch (" . ($dove === "prima" ? "prima del" : "dopo il") . " punto di aggancio)\n";
}
if (str_contains($c, '<h2 id="comuni"')) echo "  = id=\"comuni\" presente\n";
elseif (substr_count($c, '<h2>Scopri se il servizio è attivo nel tuo comune</h2>') === 1) {
    $c = str_replace('<h2>Scopri se il servizio è attivo nel tuo comune</h2>', '<h2 id="comuni" style="scroll-margin-top:24px">Scopri se il servizio è attivo nel tuo comune</h2>', $c);
    echo "  + id=\"comuni\" sul titolo della copertura\n";
} else $ferma('titolo «Scopri se il servizio è attivo nel tuo comune» non trovato una volta sola');
foreach (['tariffaPeriodo' => 4] as $t => $atteso) if (substr_count($c, "[[!$t?") !== $atteso) $ferma("chiamate $t: " . substr_count($c, "[[!$t?") . ", attese $atteso");
echo '  contenuto: ' . ($c === $c0 ? 'invariato' : strlen($c0) . ' → ' . strlen($c) . ' byte') . "\n";

// pagina pubblica del servizio privato
$rp = $modx->getObject(modResource::class, ['uri:IN' => ['assistenza-e-cure-domiciliari-in-regime-privato', 'assistenza-e-cure-domiciliari-in-regime-privato/'], 'deleted' => 0]);
$p0 = $rp ? (string) $rp->get('content') : ''; $pc = $p0;
if (!$rp) $ferma('pagina /assistenza-e-cure-domiciliari-in-regime-privato non trovata');
else {
    echo "  risorsa {$rp->get('id')} /{$rp->get('uri')}, in cache {$rp->get('cacheable')}\n";
    $ch = 'aa-tariffa-fisio-pubblica';
    $reEsiste = '#\[\[!tariffaPeriodo\?[^\]]*&chunk=`' . $ch . '`\]\]#';
    $n = preg_match_all($reEsiste, $pc);
    if ($n === 1) { $pc = preg_replace_callback($reEsiste, fn() => $chiamata($ch), $pc); echo "  = chiamata $ch presente (date aggiornate)\n"; }
    elseif ($n > 1) $ferma("chiamata $ch presente $n volte");
    else {
        $re = '#<h2\b[^>]*>\s*Anni Azzurri a Casa\.#u';
        $k = preg_match_all($re, $pc);
        if ($k !== 1) $ferma("titolo «Anni Azzurri a Casa. …» della pagina pubblica trovato $k volte, atteso 1");
        else { $pc = preg_replace_callback($re, fn($m) => $chiamata($ch) . "\n" . $m[0], $pc, 1); echo "  + chiamata $ch prima del titolo «Anni Azzurri a Casa. …»\n"; }
    }
    echo '  contenuto della pagina pubblica: ' . ($pc === $p0 ? 'invariato' : strlen($p0) . ' → ' . strlen($pc) . ' byte') . "\n";
}

if ($errori) { echo "== $errori problemi: niente scritto.\n"; exit(2); }
if (!$scrivi) { echo "== Prova riuscita. Rilanciare con --scrivi.\n"; exit(0); }

$bk = rtrim((string) (getenv('HOME') ?: $DIR), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . '-aa-tariffa-fisioterapia';
mkdir($bk, 0700, true);
$R = ['elementi' => []];
foreach ($el as [$tipo, $nome, $testo]) {
    $cl = $tipo === 'snippet' ? modSnippet::class : modChunk::class;
    $o = $modx->getObject($cl, ['name' => $nome]);
    if ($o && $o->getContent() === $testo) continue;
    $R['elementi'][] = ['tipo' => $tipo, 'nome' => $nome, 'prima' => $o ? $o->getContent() : null];
    if (!$o) { $o = $modx->newObject($cl); $o->set('name', $nome); }
    $o->set('description', 'Tariffa fisioterapia a domicilio 1/12/2026-31/1/2027 (extra/aa-tariffa-fisioterapia): da togliere a febbraio 2027');
    $o->setContent($testo);
    $o->save();
    echo "  ~ $tipo $nome\n";
}
$R['risorse'] = [];
foreach ([[$r, $c0, $c], [$rp, $p0, $pc]] as [$ris, $prima, $dopo]) {
    if ($dopo === $prima) continue;
    $R['risorse'][] = ['id' => (int) $ris->get('id'), 'content' => $prima];
    file_put_contents("$bk/risorsa-{$ris->get('id')}.html", $prima);
    $ris->set('content', $dopo);
    $ris->save();
    echo "  ~ risorsa {$ris->get('id')}\n";
}
file_put_contents("$bk/ripristino.json", json_encode($R, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo '== Cache: elementi e ' . $svuota([(int) $r->get('id'), (int) $rp->get('id')]) . " file delle due pagine (niente scaldacache). Ripristino: php extra/aa-tariffa-fisioterapia/installa.php $webroot --ripristina $bk/ripristino.json --scrivi\n";
