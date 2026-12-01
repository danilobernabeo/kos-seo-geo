<?php
/**
 * SOLA LETTURA — esegue due versioni di uno snippet nel contesto MODX del sito e confronta l'HTML al byte,
 * con tempo e numero di query di ciascuna. Serve per le riscritture «stesso HTML, meno query» (es. getMedici).
 *
 * Uso: php scripts/checks/confronta-snippet.php /www <versione-attuale.php> <versione-nuova.php> [contesto] [--prop=chiave=valore ...]
 *   es. php scripts/checks/confronta-snippet.php /www kosgroup/baseline/snippets/getMedici.php kosgroup/elements/snippets/getMedici.php web
 * Esito: «IDENTICO» (uscita 0) oppure la prima differenza con il contesto (uscita 1). Salva le due uscite in ~/confronta-snippet/.
 */
declare(strict_types=1);
$pos = []; $prop = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--prop=([^=]+)=(.*)$/s', $a, $m)) $prop[$m[1]] = $m[2]; else $pos[] = $a;
}
[$webroot, $fileA, $fileB] = array_pad($pos, 3, '');
$ctx = $pos[3] ?? 'web';
$webroot = rtrim($webroot, '/');
if (!is_file("$webroot/config.core.php") || !is_file($fileA) || !is_file($fileB)) {
    fwrite(STDERR, "Uso: php confronta-snippet.php /www <attuale.php> <nuova.php> [contesto]\n"); exit(2);
}
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\modX;
$modx = modX::getInstance();
$modx->initialize($ctx);

$esegui = function (string $file) use ($modx, $prop): array {
    $codice = str_replace("\r\n", "\n", (string) file_get_contents($file)); // archivi creati su Windows: a capo CRLF
    $codice = preg_replace('/^\s*<\?php/', '', $codice);
    $domande = function () use ($modx): int {       // istruzioni SQL della sessione (conta anche le prepare dirette)
        $st = $modx->query("SHOW SESSION STATUS LIKE 'Questions'");
        return $st ? (int) $st->fetch(PDO::FETCH_NUM)[1] : 0;
    };
    $q0 = $domande();
    $t0 = microtime(true);
    ob_start();
    $ret = (function ($modx, $scriptProperties) use ($codice) { extract($scriptProperties); return eval($codice); })($modx, $prop);
    $out = (string) ob_get_clean();
    if (is_string($ret)) $out .= $ret;
    $ms = round((microtime(true) - $t0) * 1000);
    return [$out, $ms, $domande() - $q0 - 1];
};

// Due giri: il primo scalda le cache di MODX (mappa degli URL), il secondo è il confronto dei tempi.
$esegui($fileA); $esegui($fileB);
[$a, $ta, $qa] = $esegui($fileA);
[$b, $tb, $qb] = $esegui($fileB);

$dir = getenv('HOME') . '/confronta-snippet';
@mkdir($dir, 0700, true);
file_put_contents("$dir/attuale.html", $a);
file_put_contents("$dir/nuova.html", $b);
printf("attuale: %d byte, %d ms, %d query\nnuova:   %d byte, %d ms, %d query\n", strlen($a), $ta, $qa, strlen($b), $tb, $qb);
if ($a === $b) { echo "IDENTICO (sha1 " . sha1($a) . ")\n"; exit(0); }
$n = min(strlen($a), strlen($b));
for ($i = 0; $i < $n && $a[$i] === $b[$i]; $i++);
printf("DIVERSO dal byte %d\n  attuale: …%s…\n  nuova:   …%s…\n", $i,
    substr($a, max(0, $i - 80), 200), substr($b, max(0, $i - 80), 200));
exit(1);
