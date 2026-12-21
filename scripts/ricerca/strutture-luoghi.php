<?php
/**
 * strutture-luoghi.php — SOLA LETTURA. Strutture con coordinate per il riconoscimento dei luoghi della ricerca (linea C).
 *
 * Legge le schede pubblicate con le TV anagrafiche str.* (aggiornate ogni notte dall'importazione RetailTune) e scrive
 * un JSON con indirizzo della scheda, nome, città, sigla della provincia, coordinate, tipo e (dal 14/12) via, CAP,
 * telefono, orari e place_id di Google per le schede del riquadro dei luoghi. Non modifica niente.
 *
 *   php scripts/ricerca/strutture-luoghi.php /www --sito=kosgroup.com|anniazzurri.it --uscita=~/strutture-luoghi.json
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$opt = []; $pos = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
$web = rtrim((string) ($pos[0] ?? ''), '/');
$sito = (string) ($opt['sito'] ?? '');
$uscita = (string) ($opt['uscita'] ?? '');
if ($web === '' || !is_file("$web/config.core.php") || !in_array($sito, ['kosgroup.com', 'anniazzurri.it'], true) || $uscita === '') {
    fwrite(STDERR, "Uso: php strutture-luoghi.php /www --sito=kosgroup.com|anniazzurri.it --uscita=file\n"); exit(1);
}
require "$web/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\modX;
$modx = modX::getInstance();
$modx->initialize('mgr');
$pre = $modx->getOption('table_prefix', null, 'modx_');
$tv = ['str.nome', 'str.citta', 'str.provincia', 'str.lat', 'str.lng', 'str.tipo', 'str.marchio',
    'str.via', 'str.cap', 'str.telefono', 'str.orari', 'str.orari_speciali', 'str.place_id', 'str.codice', 'str.aree', 'noindex'];
$in = implode(',', array_map(fn($n) => $modx->quote($n), $tv));
$righe = $modx->query("SELECT c.id, c.uri, c.pagetitle, c.searchable, t.name, v.value
    FROM {$pre}site_content c
    JOIN {$pre}site_tmplvar_contentvalues v ON v.contentid = c.id
    JOIN {$pre}site_tmplvars t ON t.id = v.tmplvarid AND t.name IN ($in)
    WHERE c.published = 1 AND c.deleted = 0")->fetchAll(PDO::FETCH_ASSOC);
$per = [];
foreach ($righe as $r) {
    $id = (int) $r['id'];
    $per[$id] ??= ['uri' => (string) $r['uri'], 'titolo' => (string) $r['pagetitle'], 'cercabile' => (int) $r['searchable']];
    $per[$id][$r['name']] = trim((string) $r['value']);
}
$base = "https://$sito/";
$out = [];
foreach ($per as $p) {
    // schede non pubbliche (21/12: Ospedale Maria Luigia in approvazione): non ricercabili o con la TV noindex
    if (!$p['cercabile'] || ($p['noindex'] ?? '') === '1') { echo "esclusa (non pubblica): /{$p['uri']}\n"; continue; }
    $lat = (float) str_replace(',', '.', $p['str.lat'] ?? '');
    $lng = (float) str_replace(',', '.', $p['str.lng'] ?? '');
    if (!$lat || !$lng) continue;
    $out[] = ['url' => $base . ltrim($p['uri'], '/'), 'nome' => ($p['str.nome'] ?? '') ?: $p['titolo'],
        'citta' => $p['str.citta'] ?? '', 'sp' => strtoupper($p['str.provincia'] ?? ''), 'lat' => round($lat, 6),
        'lon' => round($lng, 6), 'tipo' => $p['str.tipo'] ?? '', 'marchio' => $p['str.marchio'] ?? '',
        // scheda con nome, indirizzo, telefono e orari nel riquadro dei luoghi (14/12): dati pubblici delle schede
        'via' => $p['str.via'] ?? '', 'cap' => $p['str.cap'] ?? '', 'telefono' => $p['str.telefono'] ?? '',
        'orari' => $p['str.orari'] ?? '', 'orari_speciali' => $p['str.orari_speciali'] ?? '',
        'place_id' => $p['str.place_id'] ?? '',
        // codice negozio e aree RetailTune (TV tecniche scritte dall'import, 14/12): filtro per area e filtro storeids
        'codice' => $p['str.codice'] ?? '', 'aree' => $p['str.aree'] ?? ''];
}
usort($out, fn($a, $b) => strcmp($a['url'], $b['url']));
$uscita = preg_replace('#^~#', (string) getenv('HOME'), $uscita);
file_put_contents($uscita, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
echo count($out) . " strutture con coordinate -> $uscita\n";
