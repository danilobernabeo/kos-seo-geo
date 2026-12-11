<?php
/**
 * aggiorna.php — correzioni di testo nelle schede delle strutture di kosgroup.com (contenuto e TV, es. il box contatti
 * `contatti_struttura`), lavoro extra kos-schede-aggiornamenti. Stessa logica di extra/punti-prelievo/aggiorna-orari.php.
 *
 *   php extra/kos-schede-aggiornamenti/aggiorna.php /www --dati=<regole.json>            prova
 *   php extra/kos-schede-aggiornamenti/aggiorna.php /www --dati=<regole.json> --scrivi
 *   ... --salta-assenti   salta le risorse che non esistono (stage non allineato)
 *   php extra/kos-schede-aggiornamenti/aggiorna.php /www --ripristina <backup>/ripristino.json [--scrivi]
 *
 * Ogni sostituzione cerca il testo attuale nel contenuto, in description, introtext e longtitle e nelle TV non str.*
 * della risorsa; con "tutte": true sostituisce tutte le occorrenze (stato finale «fatto» se non ne resta nessuna),
 * altrimenti deve trovarlo una volta
 * sola; se trova invece lo stato «fatto» dice «già fatto» (rilancio); altrimenti si ferma. Le TV (str.orari) si
 * scrivono solo se il valore attuale è quello atteso («da»). Svuota la cache delle sole risorse toccate.
 * "campi": {"pagetitle": {"da", "a"}, "alias": {...}} cambia i campi della risorsa con lo stesso controllo esatto delle TV
 * (con l'alias cambia anche l'URI: il 301 dal vecchio indirizzo va nelle regole web). "svuota_cache_con": [testi] svuota
 * anche la cache delle pagine che contengono quei testi (es. l'URL di un medico negli elenchi dell'équipe) e, se cambia
 * un alias, la cache del contesto (mappa degli URI), senza svuotare tutto il sito.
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
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php aggiorna.php /www --dati=<regole.json> [--scrivi]\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modTemplateVar, modTemplateVarResource};
$modx = modX::getInstance();
$modx->initialize('mgr');

$tvDi = function (modResource $r) use ($modx): array {
    $out = [];
    foreach ($modx->getCollection(modTemplateVarResource::class, ['contentid' => $r->get('id')]) as $v) {
        $tv = $modx->getObject(modTemplateVar::class, (int) $v->get('tmplvarid'));
        if ($tv) $out[(string) $tv->get('name')] = (string) $v->get('value');
    }
    return $out;
};
$svuota = function (modResource $r) use ($modx): void {
    // file di cache della risorsa in ogni contesto (come scripts/deploy/cache-risorsa.php: da riga di comando la chiave
    // di getCacheKey() non sempre corrisponde al file servito)
    $id = (int) $r->get('id');
    foreach (array_unique(array_merge(glob(MODX_CORE_PATH . "cache/*/*/resources/$id.cache.php") ?: [], glob(MODX_CORE_PATH . "cache/*/resources/$id.cache.php") ?: [])) as $f) @unlink($f);
};
$svuotaCon = function (array $testi, bool $contesto) use ($modx): int {
    $n = 0;
    foreach (array_unique(array_merge(glob(MODX_CORE_PATH . 'cache/*/*/resources/*.cache.php') ?: [], glob(MODX_CORE_PATH . 'cache/*/resources/*.cache.php') ?: [])) as $f) {
        $c = (string) @file_get_contents($f);
        foreach ($testi as $t) if ($t !== '' && str_contains($c, $t)) { @unlink($f); $n++; break; }
    }
    if ($contesto) $modx->cacheManager->refresh(['context_settings' => ['contexts' => ['web']]]);
    return $n;
};
$salva = function (modResource $r, string $k, string $v): bool {
    if (!str_starts_with($k, 'tv:')) { $r->set($k, $v); return (bool) $r->save(); }
    return (bool) $r->setTVValue(substr($k, 3), $v);
};

if (isset($opt['ripristina'])) {
    $R = json_decode((string) @file_get_contents((string) $opt['ripristina']), true);
    if (!is_array($R)) { fwrite(STDERR, "Manifest non leggibile\n"); exit(1); }
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DI RIPRISTINO (aggiungere --scrivi)') . "\n";
    foreach ($R['risorse'] as $x) {
        $r = $modx->getObject(modResource::class, (int) $x['id']);
        if (!$r) { echo "  ! risorsa {$x['id']} non trovata\n"; continue; }
        foreach ($x['parti'] as $k => $v) { echo "  ~ {$x['id']} /{$r->get('uri')} $k\n"; if ($scrivi) $salva($r, $k, $v); }
        if ($scrivi) $svuota($r);
    }
    if ($scrivi && !empty($R['svuota_cache_con'])) echo '  cache: ' . $svuotaCon($R['svuota_cache_con'], !empty($R['alias'])) . " pagine con i testi indicati\n";
    if ($scrivi) echo "== Fatto, cache delle risorse svuotata.\n";
    exit(0);
}

if (!is_string($opt['dati'] ?? null) || !is_file($opt['dati'])) { fwrite(STDERR, "--dati=<regole.json> obbligatorio\n"); exit(1); }
$D = json_decode((string) file_get_contents($opt['dati']), true);
if (!is_array($D) || !isset($D['risorse'])) { fwrite(STDERR, "Regole non leggibili\n"); exit(1); }
echo ($scrivi ? '== APPLICAZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . " — {$D['nome']} su " . $modx->getOption('site_url') . "\n";
$errori = 0; $lavori = [];
foreach ($D['risorse'] as $x) {
    $r = $modx->getObject(modResource::class, ['uri' => $x['uri'], 'context_key' => 'web']);
    if (!$r) {
        if (isset($opt['salta-assenti'])) { echo "\n== /{$x['uri']}: assente, salto (--salta-assenti)\n"; continue; }
        echo "\n  ! /{$x['uri']} non trovata — FERMO (sullo stage: --salta-assenti)\n"; $errori++; continue;
    }
    echo "\n== /{$x['uri']} (id {$r->get('id')})\n";
    $tv = $tvDi($r);
    $parti = ['content' => (string) $r->get('content')];
    foreach (['description', 'introtext', 'longtitle'] as $campo) $parti[$campo] = (string) $r->get($campo);
    foreach ($tv as $n => $v) if (!str_starts_with($n, 'str.')) $parti["tv:$n"] = $v;
    $prima = $parti;
    foreach ($x['sostituzioni'] ?? [] as $s) {
        $reC = '#' . str_replace('#', '\#', $s['cerca']) . '#su'; $reF = '#' . str_replace('#', '\#', $s['fatto']) . '#su';
        $dove = []; $gia = [];
        foreach ($parti as $k => $v) { $n = preg_match_all($reC, $v); if ($n) $dove[$k] = $n; if (preg_match_all($reF, $v)) $gia[] = $k; }
        if (!empty($s['tutte'])) {
            // tutte le occorrenze, in qualunque parte (es. un numero di telefono ripetuto nella pagina)
            if ($dove) {
                foreach ($dove as $k => $n) $parti[$k] = preg_replace($reC, $s['sostituisci'], $parti[$k]);
                echo "  ~ {$s['cosa']}: " . implode(', ', array_map(fn($k, $n) => "$n in $k", array_keys($dove), $dove)) . "\n";
            } elseif ($gia) echo "  = {$s['cosa']}: già fatto (" . implode(', ', $gia) . ")\n";
            else { echo "  ! {$s['cosa']}: né il testo attuale né lo stato finale trovati — FERMO\n"; $errori++; }
        } elseif (count($dove) === 1 && reset($dove) === 1) {
            $k = array_key_first($dove);
            $parti[$k] = preg_replace($reC, $s['sostituisci'], $parti[$k], 1);
            echo "  ~ {$s['cosa']} (in $k)\n";
        } elseif (!$dove && count($gia) === 1) {
            echo "  = {$s['cosa']}: già fatto ({$gia[0]})\n";
        } else {
            echo "  ! {$s['cosa']}: testo atteso trovato " . (array_sum($dove) ?: 0) . ' volte' . ($gia ? ', stato finale in ' . implode(', ', $gia) : '') . " — FERMO\n";
            $errori++;
        }
    }
    foreach ($x['tv'] ?? [] as $n => $atteso) {
        $v = $tv[$n] ?? '';
        if ($v === $atteso['a']) echo "  = TV $n: già «{$atteso['a']}»\n";
        elseif ($v === $atteso['da']) { $parti["tv:$n"] = $atteso['a']; $prima["tv:$n"] = $v; echo "  ~ TV $n: «{$v}» → «{$atteso['a']}»\n"; }
        else { echo "  ! TV $n: valore attuale «" . str_replace("\n", '\n', $v) . "», atteso «{$atteso['da']}» — FERMO\n"; $errori++; }
    }
    foreach ($x['campi'] ?? [] as $n => $atteso) {
        $v = (string) $r->get($n);
        if ($v === $atteso['a']) echo "  = $n: già «{$atteso['a']}»\n";
        elseif ($v === $atteso['da']) { $parti[$n] = $atteso['a']; $prima[$n] = $v; echo "  ~ $n: «{$v}» → «{$atteso['a']}»\n"; }
        else { echo "  ! $n: valore attuale «{$v}», atteso «{$atteso['da']}» — FERMO\n"; $errori++; }
    }
    $cambiate = array_keys(array_filter($parti, fn($v, $k) => ($prima[$k] ?? null) !== $v, ARRAY_FILTER_USE_BOTH));
    if ($cambiate) $lavori[] = ['r' => $r, 'prima' => array_intersect_key($prima, array_flip($cambiate)), 'dopo' => array_intersect_key($parti, array_flip($cambiate))];
}

if ($errori) { echo "\n== $errori problemi: niente scritto.\n"; exit(2); }
if (!$lavori) { echo "\n== Niente da scrivere.\n"; exit(0); }
if (!$scrivi) { echo "\n== Prova riuscita. Rilanciare con --scrivi.\n"; exit(0); }

$bk = rtrim((string) (getenv('HOME') ?: $DIR), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . '-kos-schede';
mkdir($bk, 0700, true);
$alias = false;
foreach ($lavori as $l) if (array_key_exists('alias', $l['dopo'])) $alias = true;
$man = ['risorse' => [], 'svuota_cache_con' => $D['svuota_cache_con'] ?? [], 'alias' => $alias];
foreach ($lavori as $l) {
    $man['risorse'][] = ['id' => (int) $l['r']->get('id'), 'parti' => $l['prima']];
    foreach ($l['dopo'] as $k => $v) if (!$salva($l['r'], $k, $v)) { echo "  ! scrittura fallita: {$l['r']->get('id')} $k\n"; exit(2); }
    $svuota($l['r']);
    if (array_key_exists('alias', $l['dopo'])) echo "  nuovo URI: /{$l['r']->get('uri')}\n";
}
if ($man['svuota_cache_con'] || $alias) echo '  cache: ' . $svuotaCon($man['svuota_cache_con'], $alias) . ' pagine con i testi indicati' . ($alias ? ', mappa degli URI rigenerata' : '') . "\n";
file_put_contents("$bk/ripristino.json", json_encode($man, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo "\n== Scritto, cache delle risorse svuotata. Ripristino: php extra/kos-schede-aggiornamenti/aggiorna.php $webroot --ripristina $bk/ripristino.json --scrivi\n";
