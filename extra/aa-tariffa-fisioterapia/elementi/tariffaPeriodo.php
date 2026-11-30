<?php
/**
 * tariffaPeriodo — mostra un chunk solo tra due date (comprese), con il fuso Europe/Rome esplicito: PHP sul cloud di
 * anniazzurri.it non è sull'ora italiana (30/11: UTC−6). Lavoro extra aa-tariffa-fisioterapia.
 * Chiamata SEMPRE non in cache, nel contenuto della risorsa (mai nell'head):
 *   [[!tariffaPeriodo? &dal=`2026-12-01` &al=`2027-01-31` &chunk=`aa-tariffa-fisio-box`]]
 * Date non valide o chunk mancante: niente in pagina (e una riga nel registro di MODX).
 */
$dal = trim((string) ($dal ?? ''));
$al = trim((string) ($al ?? ''));
$chunk = trim((string) ($chunk ?? ''));
$valida = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4));
if (!$valida($dal) || !$valida($al) || $chunk === '') {
    $modx->log(1, "[tariffaPeriodo] parametri non validi: dal «{$dal}», al «{$al}», chunk «{$chunk}»");
    return '';
}
$oggi = (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Y-m-d');
if ($oggi < $dal || $oggi > $al) return '';
return (string) $modx->getChunk($chunk);
