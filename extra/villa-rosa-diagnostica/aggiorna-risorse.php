<?php
/**
 * Diagnostica Villa Rosa — modifiche alle risorse da un file JSON del repository, con prova, backup e ripristino (MODX 3).
 *
 * Uso (in SSH sul cloud, dalla cartella estratta dall'archivio del repository):
 *   php extra/villa-rosa-diagnostica/aggiorna-risorse.php /www extra/villa-rosa-diagnostica/deploy/risorse-fase-a.json            # prova
 *   php extra/villa-rosa-diagnostica/aggiorna-risorse.php /www extra/villa-rosa-diagnostica/deploy/risorse-fase-a.json --scrivi
 *   php extra/villa-rosa-diagnostica/aggiorna-risorse.php /www ~/backup-kos-seo-geo/<data>-vrd-risorse/ripristino.json --scrivi --forza
 *
 * Formato: {"nome": "...", "risorse": [{"id": 29, "campi": {"published": {"prima": "1", "dopo": "0"}},
 *            "sostituisci": [["testo esatto", "testo nuovo"], ...]}]}
 *   - campi: qualunque campo di site_content; "template" accetta il nome del template; "content_type" il nome del tipo
 *     (es. "XML"). Se il valore attuale non è né «prima» né «dopo» → FERMO per quella risorsa (salvo --forza).
 *   - sostituisci: sostituzioni nel campo content; ogni testo deve comparire esattamente una volta (o già sostituito).
 * Prima di scrivere: copia dei campi toccati e del contenuto in ~/backup-kos-seo-geo/<data>-vrd-risorse/, con il file
 * ripristino.json nello stesso formato. Alla fine svuota la cache delle sole risorse modificate e la mappa degli URL.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR, "Solo da riga di comando.\n"); exit(1); }
$webroot = rtrim($argv[1] ?? '', '/');
$file = $argv[2] ?? '';
$scrivi = in_array('--scrivi', $argv, true);
$forza = in_array('--forza', $argv, true);
if ($webroot === '' || !is_file($file) || !is_file("$webroot/config.core.php")) {
    fwrite(STDERR, "Uso: php aggiorna-risorse.php /www <file.json> [--scrivi] [--forza]\n"); exit(1);
}
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modTemplate, modContentType};
$modx = modX::getInstance();
$modx->initialize('mgr');
$dati = json_decode((string) file_get_contents($file), true);
if (!is_array($dati) || empty($dati['risorse'])) { fwrite(STDERR, "File non valido\n"); exit(1); }

$daNome = function (string $campo, $valore) use ($modx) {
    if ($campo === 'template' && !ctype_digit((string) $valore)) {
        $t = $modx->getObject(modTemplate::class, ['templatename' => (string) $valore]);
        return $t ? (string) $t->get('id') : null;
    }
    if ($campo === 'content_type' && !ctype_digit((string) $valore)) {
        $t = $modx->getObject(modContentType::class, ['name' => (string) $valore]);
        return $t ? (string) $t->get('id') : null;
    }
    return (string) $valore;
};
$stamp = date('Ymd-His');
$bk = rtrim((string) getenv('HOME'), '/') . "/backup-kos-seo-geo/$stamp-vrd-risorse";
$ripristino = ['nome' => 'ripristino ' . $stamp, 'risorse' => []];
$toccate = []; $fermi = 0;
echo ($scrivi ? '== APPLICAZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . ' — ' . ($dati['nome'] ?? $file) . "\n";

foreach ($dati['risorse'] as $voce) {
    $r = $modx->getObject(modResource::class, (int) $voce['id']);
    if (!$r) { echo "  ! risorsa {$voce['id']} assente — FERMO\n"; $fermi++; continue; }
    $et = "risorsa {$voce['id']} ({$r->get('uri')})";
    $modifiche = []; $rip = ['id' => (int) $voce['id'], 'campi' => [], 'sostituisci' => []]; $ok = true;
    foreach ($voce['campi'] ?? [] as $campo => $pd) {
        $prima = $daNome($campo, $pd['prima']); $dopo = $daNome($campo, $pd['dopo']);
        if ($prima === null || $dopo === null) { echo "  ! $et: $campo, valore «{$pd['dopo']}» sconosciuto — FERMO\n"; $ok = false; break; }
        $att = (string) $r->get($campo);
        if ($att === $dopo) { echo "  = $et: $campo già «{$dopo}»\n"; continue; }
        if ($att !== $prima && !$forza) { echo "  ! $et: $campo vale «{$att}», atteso «{$prima}» — FERMO\n"; $ok = false; break; }
        echo "  ~ $et: $campo «{$att}» → «{$dopo}»\n";
        $modifiche[$campo] = $dopo;
        $rip['campi'][$campo] = ['prima' => $dopo, 'dopo' => $att];
    }
    $contenuto = (string) $r->get('content'); $nuovo = $contenuto;
    foreach ($ok ? ($voce['sostituisci'] ?? []) : [] as [$da, $a]) {
        $n = substr_count($nuovo, $da);
        if ($n === 1) { $nuovo = str_replace($da, $a, $nuovo); $rip['sostituisci'][] = [$a, $da]; continue; }
        if ($n === 0 && strpos($nuovo, $a) !== false) { echo "  = $et: sostituzione già fatta («" . mb_substr($a, 0, 50) . "…»)\n"; continue; }
        echo "  ! $et: testo trovato $n volte («" . mb_substr($da, 0, 60) . "…») — FERMO\n"; $ok = false; break;
    }
    if (!$ok) { $fermi++; continue; }
    if ($nuovo !== $contenuto) { echo "  ~ $et: contenuto, " . count($voce['sostituisci']) . " sostituzioni\n"; $modifiche['content'] = $nuovo; }
    if (!$modifiche) continue;
    $toccate[] = (int) $voce['id'];
    $ripristino['risorse'][] = $rip;
    if (!$scrivi) continue;
    if (!is_dir($bk)) mkdir($bk, 0700, true);
    file_put_contents("$bk/{$voce['id']}.json", json_encode($r->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    foreach ($modifiche as $c => $v) $r->set($c, $v);
    if (!$r->save()) { echo "  ! $et: salvataggio fallito\n"; $fermi++; }
}
if ($scrivi && $toccate) {
    file_put_contents("$bk/ripristino.json", json_encode($ripristino, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    foreach ($toccate as $id) foreach (glob(MODX_CORE_PATH . "cache/*/*/resources/$id.cache.php") ?: [] as $f) @unlink($f);
    $modx->cacheManager->refresh(['context_settings' => ['contexts' => ['web']]]);   // mappa degli URL (alias, pubblicazione)
    echo "Backup e ripristino in $bk\n";
}
echo count($toccate) . " risorse da modificare, $fermi fermate\n";
exit($fermi ? 1 : 0);
