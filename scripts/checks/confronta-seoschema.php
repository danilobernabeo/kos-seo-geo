<?php
/**
 * SOLA LETTURA — esegue due versioni della libreria del dato strutturato (shared/snippets/seoSchema.php) sulle pagine di
 * un sito e confronta l'uscita al byte, pagina per pagina e per ogni tipo di chiamata (auto, briciole, box, firma).
 * Serve a dimostrare che una modifica alla libreria (es. le impostazioni facoltative per villarosadiagnostica.it,
 * 19/12/2026) non cambia nulla su kosgroup.com e anniazzurri.it.
 *
 * Uso (in SSH sul cloud, dalla cartella dell'archivio del repository):
 *   php scripts/checks/confronta-seoschema.php /www <prima.php> <dopo.php> --prefisso=kos --snippet=kosSchema [opzioni]
 *   php scripts/checks/confronta-seoschema.php /www ~/prima/shared/snippets/seoSchema.php shared/snippets/seoSchema.php --prefisso=aa --snippet=aaSchema
 * Opzioni:
 *   --snippet=<nome>     snippet installato: si controlla che <prima.php> sia identico al suo codice (avviso se no)
 *   --tutte              tutte le pagine pubblicate (default: fino a --per-template pagine per template)
 *   --per-template=N     default 5; --template=a,b solo questi template; --risorse=1,2 pagine in più
 * Prima del confronto stampa le impostazioni <prefisso>.* che la modifica introduce e se la TV str.url esiste: la prova
 * dell'identità vale solo se sono assenti (sul sito non ancora configurato).
 * Esito (uscita 0) solo se: nessuna differenza, nessuna eccezione, stessi avvisi PHP, e almeno una pagina con JSON-LD.
 * Le uscite diverse in ~/confronta-seoschema/<id>-<tipo>-{prima,dopo}.txt; in fondo lo sha256 di tutte le uscite.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR, "Solo da riga di comando.\n"); exit(2); }
$pos = []; $opt = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
[$webroot, $fileA, $fileB] = array_pad($pos, 3, '');
$webroot = rtrim($webroot, '/');
$prefisso = (string) ($opt['prefisso'] ?? '');
if (!is_file("$webroot/config.core.php") || !is_file($fileA) || !is_file($fileB) || $prefisso === '') {
    fwrite(STDERR, "Uso: php confronta-seoschema.php /www <prima.php> <dopo.php> --prefisso=kos|aa|vrd [--snippet=nome] [--tutte|--per-template=5] [--template=a,b] [--risorse=1,2]\n");
    exit(2);
}
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modSnippet};
$modx = modX::getInstance();
$modx->initialize('web');
$p = $modx->getOption('table_prefix', null, 'modx_');
$norm = fn(string $c): string => (string) preg_replace('/^\s*<\?php/', '', str_replace("\r\n", "\n", $c));
$A = $norm((string) file_get_contents($fileA));
$B = $norm((string) file_get_contents($fileB));

/* 1. condizioni della prova */
if (!empty($opt['snippet'])) {
    $sn = $modx->getObject(modSnippet::class, ['name' => (string) $opt['snippet']]);
    if (!$sn) echo "AVVISO: snippet {$opt['snippet']} non trovato\n";
    elseif (trim($norm((string) $sn->get('snippet'))) !== trim($A)) echo "AVVISO: <prima.php> NON coincide con lo snippet installato {$opt['snippet']}\n";
    else echo "prima.php = snippet installato {$opt['snippet']}\n";
}
$nuove = ['org_tipo', 'org_orari', 'org_geo', 'org_mappa', 'org_email', 'org_provincia', 'org_legal', 'org_vat', 'medico_sede_ente'];
$trovate = [];
foreach ($nuove as $k) if (($v = $modx->getOption("$prefisso.$k", null, null)) !== null && $v !== '') $trovate[] = "$prefisso.$k=$v";
echo 'impostazioni introdotte presenti: ' . ($trovate ? implode('; ', $trovate) : 'nessuna') . "\n";
$st = $modx->query("SELECT COUNT(*) FROM {$p}site_tmplvars WHERE name = 'str.url'");
echo 'TV str.url: ' . (($st && (int) $st->fetchColumn() > 0) ? 'ESISTE' : 'assente') . "\n";

/* 2. esecuzione con eccezioni e avvisi */
$avvisi = 0;
set_error_handler(function ($n, $msg, $f, $l) use (&$avvisi) { $avvisi++; fwrite(STDERR, "avviso PHP: $msg (riga $l)\n"); return true; });
$esegui = function (string $codice, array $prop) use ($modx, &$avvisi): array {
    $prima = $avvisi;
    ob_start();
    $ecc = null;
    try {
        $ret = (function ($modx, $scriptProperties) use ($codice) { extract($scriptProperties); return eval($codice); })($modx, $prop);
    } catch (\Throwable $e) {
        $ret = null;
        $ecc = get_class($e) . ': ' . $e->getMessage() . ' (riga ' . $e->getLine() . ')';
    }
    $out = (string) ob_get_clean();
    return [$out . (is_scalar($ret) ? (string) $ret : ''), $ecc, $avvisi - $prima];
};

/* 3. campione */
$n = max(1, (int) ($opt['per-template'] ?? 5));
$soloTpl = array_filter(array_map('trim', explode(',', (string) ($opt['template'] ?? ''))));
$st = $modx->query("SELECT c.id, t.templatename FROM {$p}site_content c LEFT JOIN {$p}site_templates t ON t.id = c.template
                    WHERE c.published = 1 AND c.deleted = 0 AND c.class_key NOT LIKE '%WebLink' AND c.class_key NOT LIKE '%SymLink'
                    ORDER BY c.template, c.id");
$ids = []; $perTpl = [];
foreach ($st ? $st->fetchAll(PDO::FETCH_ASSOC) : [] as $r) {
    $t = (string) $r['templatename'];
    if ($soloTpl && !in_array($t, $soloTpl, true)) continue;
    if (empty($opt['tutte']) && ($perTpl[$t] ?? 0) >= $n) continue;
    $perTpl[$t] = ($perTpl[$t] ?? 0) + 1;
    $ids[] = (int) $r['id'];
}
foreach (array_filter(array_map('intval', explode(',', (string) ($opt['risorse'] ?? '')))) as $id) $ids[] = $id;
$ids = array_values(array_unique($ids));
echo count($ids) . ' pagine nel campione, ' . count($perTpl) . " template\n";

/* 4. confronto */
$dir = getenv('HOME') . '/confronta-seoschema';
@mkdir($dir, 0700, true);
$tipi = ['auto', 'briciole', 'box', 'firma'];
$diversi = 0; $chiamate = 0; $eccezioni = 0; $conJson = 0; $hashA = hash_init('sha256'); $hashB = hash_init('sha256');
foreach ($ids as $id) {
    $r = $modx->getObject(modResource::class, $id);
    if (!$r) continue;
    if ($r->get('context_key') !== $modx->context->get('key')) $modx->switchContext($r->get('context_key'));
    $modx->resource = $r;
    $modx->resourceIdentifier = $id;
    foreach ($tipi as $t) {
        $prop = ['prefisso' => $prefisso, 'type' => $t];
        [$a, $ea, $wa] = $esegui($A, $prop);
        [$b, $eb, $wb] = $esegui($B, $prop);
        $chiamate++;
        hash_update($hashA, "$id|$t|$a\n"); hash_update($hashB, "$id|$t|$b\n");
        if ($t === 'auto' && strpos($a, 'application/ld+json') !== false) $conJson++;
        if ($ea || $eb) { $eccezioni++; printf("ECCEZIONE risorsa %d tipo %s\n  prima: %s\n  dopo:  %s\n", $id, $t, $ea ?? '-', $eb ?? '-'); }
        if ($wa !== $wb) { $diversi++; printf("AVVISI DIVERSI risorsa %d tipo %s: prima %d, dopo %d\n", $id, $t, $wa, $wb); }
        if ($a === $b) continue;
        $diversi++;
        file_put_contents("$dir/$id-$t-prima.txt", $a);
        file_put_contents("$dir/$id-$t-dopo.txt", $b);
        $k = min(strlen($a), strlen($b));
        for ($i = 0; $i < $k && $a[$i] === $b[$i]; $i++);
        printf("DIVERSO risorsa %d (%s), tipo %s, dal byte %d\n  prima: …%s…\n  dopo:  …%s…\n", $id, $r->get('uri'), $t, $i,
            substr($a, max(0, $i - 60), 160), substr($b, max(0, $i - 60), 160));
    }
}
restore_error_handler();
printf("%d pagine, %d chiamate, %d con JSON-LD (auto), %d eccezioni, %d differenze, avvisi PHP totali %d\n",
    count($ids), $chiamate, $conJson, $eccezioni, $diversi, $avvisi);
printf("sha256 prima %s\nsha256 dopo  %s\n", hash_final($hashA), hash_final($hashB));
if ($diversi === 0 && $eccezioni === 0 && $conJson > 0) { echo "IDENTICO su " . count($ids) . " pagine\n"; exit(0); }
echo $conJson === 0 ? "NON VALIDO: nessuna pagina con JSON-LD (prefisso o impostazioni sbagliati?)\n" : "DIVERSO\n";
exit(1);
