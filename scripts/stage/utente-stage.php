<?php
/**
 * utente-stage.php — utenti in più della Basic Auth dello stage (es. accesso temporaneo di un fornitore).
 *
 * Lavora su /www/core/.htpasswd (stesso file per tutto il sito, vedi docs/ambienti-di-prova.md) e non tocca
 * l'utente «kos». La password dell'utente nuovo è generata qui e stampata UNA volta sola: non finisce in file
 * del repository né nella cronologia della shell.
 *
 *   php scripts/stage/utente-stage.php /www --elenco
 *   php scripts/stage/utente-stage.php /www --aggiungi=retailtune [--scrivi]   (se esiste, nuova password)
 *   php scripts/stage/utente-stage.php /www --togli=retailtune [--scrivi]
 *
 * Prima di scrivere copia il file in ~/backup-kos-seo-geo/<data>-htpasswd. Si ferma sui cloud di produzione.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$opt = []; $pos = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
$web = rtrim((string) ($pos[0] ?? ''), '/');
$file = "$web/core/.htpasswd";
$casa = (string) (getenv('HOME') ?: '');
if ($casa === '' || preg_match('#/(c0095|c0072)(/|$)#', $casa)) { fwrite(STDERR, "FERMO: «{$casa}» non è uno stage.\n"); exit(1); }
if ($web === '' || !is_file($file)) { fwrite(STDERR, "Uso: php utente-stage.php /www --elenco | --aggiungi=<utente> | --togli=<utente> [--scrivi]\n(manca $file)\n"); exit(1); }
$scrivi = isset($opt['scrivi']);
$righe = array_values(array_filter(array_map('rtrim', file($file)), 'strlen'));
$utenti = array_map(fn($r) => strstr($r, ':', true), $righe);
echo "Utenti in $file: " . implode(', ', $utenti) . "\n";
if (isset($opt['elenco'])) exit(0);

$nome = (string) ($opt['aggiungi'] ?? $opt['togli'] ?? '');
if (!preg_match('/^[a-z][a-z0-9-]{2,30}$/', $nome)) { fwrite(STDERR, "FERMO: nome utente non valido (minuscole, cifre, trattino)\n"); exit(1); }
if ($nome === 'kos') { fwrite(STDERR, "FERMO: l'utente kos si gestisce a mano (docs/ambienti-di-prova.md)\n"); exit(1); }
$altre = array_values(array_filter($righe, fn($r) => strpos($r, "$nome:") !== 0));
$password = null;
if (isset($opt['aggiungi'])) {
    $password = rtrim(strtr(base64_encode(random_bytes(15)), '+/', 'Kx'), '=');
    $altre[] = $nome . ':' . crypt($password, '$6$' . bin2hex(random_bytes(8)) . '$');
    echo (in_array($nome, $utenti, true) ? "  ~ $nome: password nuova\n" : "  + $nome\n");
} else {
    if (!in_array($nome, $utenti, true)) { echo "  = $nome non c'è\n"; exit(0); }
    echo "  - $nome\n";
}
if (!$scrivi) { echo "PROVA: aggiungere --scrivi\n"; exit(0); }
$dir = "$casa/backup-kos-seo-geo/" . date('Ymd-His') . '-htpasswd';
if (!is_dir($dir) && !mkdir($dir, 0700, true)) { fwrite(STDERR, "FERMO: non riesco a creare $dir\n"); exit(1); }
copy($file, "$dir/.htpasswd");
file_put_contents($file, implode("\n", $altre) . "\n");
chmod($file, 0644);
echo "  scritto; copia del file precedente in $dir/.htpasswd\n";
if ($password !== null) echo "\n  Password di $nome (mostrata solo ora): $password\n";
