<?php
/**
 * Copia il valore di un'impostazione di sistema da un cloud all'altro senza mostrarlo (es. kos.vertex_account,
 * che nel pannello è una password e non si legge). Il valore passa in base64 su una riga sola, da ssh a ssh:
 *
 *   ssh kos-stage "php ~/video/extra/kos-video-youtube/copia-impostazione.php /www --esporta kos.vertex_account" |
 *     ssh kos-prod "php ~/video/extra/kos-video-youtube/copia-impostazione.php /www --importa kos.vertex_account"
 *
 * --importa scrive solo se il valore è un JSON valido quando il nome contiene «account» e stampa solo lunghezza e
 * impronta (sha256, 12 caratteri), da confrontare con --impronta sul cloud di partenza. Solo impostazioni kos.*.
 */
if (PHP_SAPI !== 'cli') exit(1);
[$webroot, $modo, $nome] = [rtrim($argv[1] ?? '', '/'), $argv[2] ?? '', $argv[3] ?? ''];
if (!is_file("$webroot/config.core.php") || !in_array($modo, ['--esporta', '--importa', '--impronta'], true) || !preg_match('/^kos\.[\w.]+$/', $nome)) {
    fwrite(STDERR, "Uso: php copia-impostazione.php /www --esporta|--importa|--impronta kos.<nome>\n"); exit(1);
}
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
$modx = MODX\Revolution\modX::getInstance();
$modx->initialize('mgr');
$s = $modx->getObject(MODX\Revolution\modSystemSetting::class, $nome);
if (!$s) { fwrite(STDERR, "Impostazione $nome inesistente\n"); exit(2); }
$impronta = fn(string $v) => strlen($v) . ' caratteri, impronta ' . substr(hash('sha256', $v), 0, 12);
if ($modo === '--esporta') { $v = (string) $s->get('value'); if ($v === '') { fwrite(STDERR, "$nome vuota\n"); exit(2); } echo base64_encode($v), "\n"; exit(0); }
if ($modo === '--impronta') { echo "$nome: " . $impronta((string) $s->get('value')) . "\n"; exit(0); }
$v = base64_decode(trim((string) stream_get_contents(STDIN)), true);
if ($v === false || $v === '') { fwrite(STDERR, "Nessun valore valido in ingresso: niente scritto\n"); exit(2); }
if (str_contains($nome, 'account') && !is_array(json_decode($v, true))) { fwrite(STDERR, "Il valore non è un JSON valido: niente scritto\n"); exit(2); }
$prima = (string) $s->get('value');
$s->set('value', $v);
if (!$s->save()) { fwrite(STDERR, "Salvataggio fallito\n"); exit(2); }
$modx->cacheManager->refresh(['system_settings' => []]);
echo "$nome scritta: " . $impronta($v) . ($prima !== '' ? ' (prima: ' . $impronta($prima) . ')' : ' (prima vuota)') . "\n";
