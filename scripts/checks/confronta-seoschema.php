<?php
/**
 * SOLA LETTURA — esegue due versioni della libreria del dato strutturato (shared/snippets/seoSchema.php) sulle pagine di
 * un sito e confronta l'uscita al byte, pagina per pagina e per ogni tipo di chiamata (auto, briciole, box, firma).
 * Serve a dimostrare che una modifica alla libreria (es. le impostazioni facoltative per villarosadiagnostica.it,
 * 19/12/2026) non cambia nulla su kosgroup.com e anniazzurri.it.
 *
 * Uso (in SSH sul cloud, dalla cartella dell'archivio del repository):
 *   php scripts/checks/confronta-seoschema.php /www <prima.php> <dopo.php> --prefisso=kos [--per-template=5] [--risorse=1,2,3]
 *   php scripts/checks/confronta-seoschema.php /www ~/prima/shared/snippets/seoSchema.php shared/snippets/seoSchema.php --prefisso=aa
 * Campione: fino a --per-template pagine pubblicate per ogni template (default 5) più le risorse indicate.
 * Esito: «IDENTICO su N pagine» (uscita 0) oppure l'elenco delle differenze (uscita 1); le uscite diverse sono salvate
 * in ~/confronta-seoschema/<id>-<tipo>-{prima,dopo}.txt.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR, "Solo da riga di comando.\n"); exit(2); }
$pos = []; $opt = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)=(.*)$/s', $a, $m)) $opt[$m[1]] = $m[2]; else $pos[] = $a;
}
[$webroot, $fileA, $fileB] = array_pad($pos, 3, '');
$webroot = rtrim($webroot, '/');
$prefisso = (string) ($opt['prefisso'] ?? '');
if (!is_file("$webroot/config.core.php") || !is_file($fileA) || !is_file($fileB) || $prefisso === '') {
    fwrite(STDERR, "Uso: php confronta-seoschema.php /www <prima.php> <dopo.php> --prefisso=kos|aa|vrd [--per-template=5] [--risorse=1,2]\n");
    exit(2);
}
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource};
$modx = modX::getInstance();
$modx->initialize('web');
$p = $modx->getOption('table_prefix', null, 'modx_');

$codice = function (string $f): string {
    return (string) preg_replace('/^\s*<\?php/', '', str_replace("\r\n", "\n", (string) file_get_contents($f)));
};
$A = $codice($fileA); $B = $codice($fileB);
$esegui = function (string $codice, array $prop) use ($modx): string {
    ob_start();
    try {
        $ret = (function ($modx, $scriptProperties) use ($codice) { extract($scriptProperties); return eval($codice); })($modx, $prop);
    } catch (\Throwable $e) {
        $ret = 'ECCEZIONE: ' . get_class($e) . ': ' . $e->getMessage();
    }
    $out = (string) ob_get_clean();
    return $out . (is_scalar($ret) ? (string) $ret : '');
};

/* campione */
$n = max(1, (int) ($opt['per-template'] ?? 5));
$ids = [];
$st = $modx->query("SELECT c.id, c.template FROM {$p}site_content c WHERE c.published = 1 AND c.deleted = 0
                    AND c.class_key NOT LIKE '%WebLink' AND c.class_key NOT LIKE '%SymLink' ORDER BY c.template, c.id");
$perTpl = [];
foreach ($st ? $st->fetchAll(PDO::FETCH_ASSOC) : [] as $r) {
    if (($perTpl[$r['template']] ?? 0) >= $n) continue;
    $perTpl[$r['template']] = ($perTpl[$r['template']] ?? 0) + 1;
    $ids[] = (int) $r['id'];
}
foreach (array_filter(array_map('intval', explode(',', (string) ($opt['risorse'] ?? '')))) as $id) $ids[] = $id;
$ids = array_values(array_unique($ids));

$dir = getenv('HOME') . '/confronta-seoschema';
@mkdir($dir, 0700, true);
$tipi = ['auto', 'briciole', 'box', 'firma'];
$diversi = 0; $chiamate = 0; $vuote = 0;
foreach ($ids as $id) {
    $r = $modx->getObject(modResource::class, $id);
    if (!$r) continue;
    if ($r->get('context_key') !== $modx->context->get('key')) $modx->switchContext($r->get('context_key'));
    $modx->resource = $r;
    $modx->resourceIdentifier = $id;
    $modx->elementCache = [];
    foreach ($tipi as $t) {
        $prop = ['prefisso' => $prefisso, 'type' => $t];
        $a = $esegui($A, $prop);
        $b = $esegui($B, $prop);
        $chiamate++;
        if ($a === '') $vuote++;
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
printf("%d pagine, %d chiamate (%d con uscita vuota), %d diverse\n", count($ids), $chiamate, $vuote, $diversi);
if ($diversi === 0) { echo "IDENTICO su " . count($ids) . " pagine\n"; exit(0); }
exit(1);
