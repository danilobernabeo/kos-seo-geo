<?php
/**
 * Ospedale Maria Luigia su kosgroup.com (lavoro extra, fuori dal progetto SEO/GEO).
 * Ispezione in SOLA LETTURA prima di creare la scheda: nessuna scrittura nel database né nel webroot.
 *
 * Uso:  php ispeziona.php /www   → stampa lo stato e salva campi, contenuti, TV, template e chunk delle schede
 *       psichiatriche di riferimento in ~/oml-ispezione/ (poi: tar czf ~/oml-ispezione.tgz -C ~ oml-ispezione)
 */
$webroot = rtrim($argv[1] ?? '/www', '/');
require $webroot . '/config.core.php';
require MODX_CORE_PATH . 'vendor/autoload.php';
$modx = \MODX\Revolution\modX::getInstance();
$modx->initialize('mgr');
use MODX\Revolution\{modResource, modTemplate, modChunk, modTemplateVar, modTemplateVarResource, modTemplateVarTemplate};

$out = (getenv('HOME') ?: '.') . '/oml-ispezione';
@mkdir($out, 0775, true);
$salva = fn($nome, $dati) => file_put_contents("$out/$nome", is_string($dati) ? $dati : json_encode($dati,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$CAMPI = ['id', 'context_key', 'parent', 'pagetitle', 'longtitle', 'menutitle', 'description', 'introtext', 'alias',
    'uri', 'uri_override', 'template', 'published', 'publishedon', 'hidemenu', 'searchable', 'cacheable', 'richtext',
    'menuindex', 'isfolder', 'class_key', 'content_type', 'link_attributes', 'deleted'];
$chunkVisti = [];
$ispeziona = function (modResource $r, $etichetta) use ($modx, $CAMPI, $salva, &$chunkVisti) {
    $t = $modx->getObject(modTemplate::class, $r->get('template'));
    $campi = [];
    foreach ($CAMPI as $k) $campi[$k] = $r->get($k);
    $campi['template_nome'] = $t ? $t->get('templatename') : '-';
    $tv = [];
    if ($t) foreach ($modx->getIterator(modTemplateVarTemplate::class, ['templateid' => $t->get('id')]) as $tt) {
        $v = $modx->getObject(modTemplateVar::class, $tt->get('tmplvarid'));
        if (!$v) continue;
        $tv[$v->get('name')] = ['caption' => $v->get('caption'), 'tipo' => $v->get('type'), 'elementi' => $v->get('elements'),
            'grezzo' => (string) ($modx->getObject(modTemplateVarResource::class, ['tmplvarid' => $v->get('id'), 'contentid' => $r->get('id')])?->get('value') ?? '')];
    }
    $salva("risorsa-{$r->get('id')}.json", ['campi' => $campi, 'tv' => $tv]);
    $salva("risorsa-{$r->get('id')}.html", (string) $r->get('content'));
    printf("\n-- %s: id %d /%s\n", $etichetta, $r->get('id'), $r->get('uri'));
    foreach (['parent', 'template_nome', 'published', 'hidemenu', 'searchable', 'cacheable', 'richtext', 'menuindex',
              'pagetitle', 'longtitle', 'menutitle', 'description', 'introtext'] as $k) echo "   $k: " . str_replace("\n", ' ', (string) $campi[$k]) . "\n";
    echo "   content: " . strlen((string) $r->get('content')) . " byte\n   TV compilate:\n";
    foreach ($tv as $n => $d) if ($d['grezzo'] !== '') echo "     $n = " . mb_substr(str_replace("\n", '\n', $d['grezzo']), 0, 160) . "\n";
    if ($t) $salva('template-' . $t->get('templatename') . '.html', (string) $t->get('content'));
    // chunk richiamati da contenuto, TV e template (un livello)
    $testo = (string) $r->get('content') . implode("\n", array_column($tv, 'grezzo')) . ($t ? (string) $t->get('content') : '');
    preg_match_all('/\[\[\$([\w.\-]+)/', $testo, $m);
    foreach (array_unique($m[1]) as $n) {
        if (isset($chunkVisti[$n])) continue;
        $ch = $modx->getObject(modChunk::class, ['name' => $n]);
        $chunkVisti[$n] = (bool) $ch;
        if ($ch) $salva("chunk-$n.html", (string) $ch->get('snippet'));
    }
    return $r;
};
$perUri = fn($uri) => $modx->getObject(modResource::class, ['uri' => $uri, 'deleted' => 0]);

echo "== RISORSE DI RIFERIMENTO\n";
foreach (['it/centri/villa-margherita-vicenza-psichiatria' => 'modello Villa Margherita Vicenza Psichiatria',
          'it/centri/villa-dei-pini-firenze' => 'Villa dei Pini Firenze',
          'it/centri/ospedale-san-pancrazio' => 'Ospedale San Pancrazio',
          'it/centri/clinica-dentale-porto-potenza-picena' => 'testata a immagine unica (Porto Potenza)',
          'it/strutture/cliniche-psichiatriche' => 'elenco cliniche psichiatriche',
          'it/centri' => 'cartella Centri',
          'it/news-e-media/news/2026/kos-acquisisce-l-ospedale-maria-luigia-di-monticelli-terme-parma' => 'news acquisizione'] as $u => $e) {
    $r = $perUri($u);
    if (!$r) { echo "\n-- $e: /$u NON TROVATA\n"; continue; }
    $ispeziona($r, $e);
}

echo "\n== ALIAS LIBERO\n";
foreach (['ospedale-maria-luigia', 'maria-luigia', 'ospedale-maria-luigia-parma'] as $a) {
    $n = $modx->getCount(modResource::class, ['alias' => $a]);
    echo "  $a: " . ($n ? "USATO ($n)" : 'libero') . "\n";
    foreach ($modx->getIterator(modResource::class, ['alias' => $a]) as $r) echo "     id {$r->get('id')} /{$r->get('uri')}\n";
}
echo "\n== RISORSE CON «Maria Luigia» NEL TITOLO\n";
foreach ($modx->getIterator(modResource::class, ['pagetitle:LIKE' => '%Maria Luigia%']) as $r) echo "  {$r->get('id')} /{$r->get('uri')} (published {$r->get('published')}, deleted {$r->get('deleted')})\n";

echo "\n== IMPOSTAZIONI\n";
foreach (['kos.struttura_tv_servizi', 'link_tag_scheme', 'site_url'] as $k) echo "  $k = " . $modx->getOption($k) . "\n";

echo "\n== FILE\n";
foreach (['assets/img/header', 'assets/img/strutture', 'assets/doc/strutture/villa-margherita-vicenza-psichiatria', 'assets/img/strutture/villa-margherita-vicenza-psichiatria'] as $d) {
    $f = glob("$webroot/$d/*villa-margherita*") ?: glob("$webroot/$d/*") ?: [];
    echo "  /$d: " . count($f) . " file; " . implode(', ', array_slice(array_map(fn($x) => basename($x) . ' ' . (@getimagesize($x)[0] ?? '') . '×' . (@getimagesize($x)[1] ?? ''), $f), 0, 12)) . "\n";
}
foreach (['assets/img/bg-villa-margherita-vicenza-psichiatria.jpg', 'assets/img/header/clinica-dentale-porto-potenza-picena.jpg',
          'assets/img/header/clinica-dentale-porto-potenza-picena-mobile.jpg', 'assets/img/strutture/villa-margherita-vicenza-psichiatria.jpg'] as $f) {
    $d = @getimagesize("$webroot/$f");
    echo "  /$f: " . ($d ? "{$d[0]}×{$d[1]}, " . filesize("$webroot/$f") . ' byte' : 'assente') . "\n";
}
echo "  llms.txt: " . (is_file("$webroot/llms.txt") ? 'c\'è; righe con Villa Margherita: ' . implode(' | ', preg_grep('/Margherita/', file("$webroot/llms.txt", FILE_IGNORE_NEW_LINES))) : 'assente') . "\n";
echo "\n== Salvato in $out (chunk: " . implode(', ', array_keys(array_filter($chunkVisti))) . ")\n";
