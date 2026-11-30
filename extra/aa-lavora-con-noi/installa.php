<?php
/**
 * installa.php — pagine OSS regionali di anniazzurri.it (lavoro extra aa-lavora-con-noi, fuori progetto).
 *
 * Uso (SSH sul cloud, dalla cartella dell'archivio del repository):
 *   php extra/aa-lavora-con-noi/installa.php /www --regioni=piemonte            prova: controlla e mostra, non scrive
 *   php extra/aa-lavora-con-noi/installa.php /www --regioni=piemonte --scrivi   installa (ripetibile: aggiorna)
 *   php extra/aa-lavora-con-noi/installa.php /www --regioni=tutte --scrivi      tutte le regioni di regioni.json
 *   php extra/aa-lavora-con-noi/installa.php /www --lavora-con-noi [--scrivi]     pagina principale /lavora-con-noi (titoli del
 *        brief, sezione figure professionali, Gruppo KOS e regioni OSS sotto il video; ripetibile)
 *   php extra/aa-lavora-con-noi/installa.php /www --ripristina <backup>/ripristino.json [--scrivi]
 *   php extra/aa-lavora-con-noi/installa.php --test --regioni=piemonte          genera il contenuto senza MODX (stdout)
 *
 * Cosa fa (backup e manifest di ripristino a ogni esecuzione con --scrivi):
 *   1. copia i file di files/ (libreria dell'import, indirizzo dell'import pianificato, foglio di stile); un file diverso
 *      già presente si sostituisce solo se è una versione precedente di questo lavoro (backup);
 *   2. crea la tabella <prefisso>aa_oss_offerte e le impostazioni aa.lcn_arca24_token (vuota: il token lo incolla Danilo
 *      dal pannello); l'import pianificato è /core/cron/aa-oss-offerte.php, lanciato dal crontab del cloud di anniazzurri.it ogni 4 ore;
 *      la versione con chiamata HTTP (importa.php e aa.lcn_import_chiave, fino al 29/11) si toglie, con backup;
 *   3. crea o aggiorna lo snippet aaLavoraConNoi;
 *   4. per ogni regione: contenuto generato da elementi/pagina-regione.html e regioni.json (il blocco del modulo di
 *      candidatura #contatti si riprende identico dalla pagina, o da /oss-piemonte per le pagine nuove), pagetitle,
 *      longtitle (meta title), description, TV regione; editor visuale spento sulla pagina (TinyMCE toglie <link>);
 *      le pagine nuove (/oss-marche, /oss-lazio) si creano con lo stesso template e TV; tutte figlie di /lavora-con-noi
 *      con l'indirizzo bloccato (uri_override: l'URL resta /oss-<regione>);
 *   5. chunk schema-<id> della pagina: FAQPage con le domande visibili e ItemList delle residenze (riferimento al loro
 *      #localbusiness), uniti da aaSchema nell'unico @graph della pagina;
 *   6. svuota la cache.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR, "Solo da riga di comando.\n"); exit(1); }

$DIR = __DIR__;
$opt = []; $pos = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $a, $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $a;
}
$scrivi = isset($opt['scrivi']);
$CONF = json_decode((string) file_get_contents("$DIR/regioni.json"), true);
if (!is_array($CONF)) { fwrite(STDERR, "regioni.json non valido\n"); exit(1); }
$TPL_PAGINA = (string) file_get_contents("$DIR/elementi/pagina-regione.html");
$SNIPPET = 'aaLavoraConNoi';
$MARCA = 'aa-lavora-con-noi';
$CSS = 'assets/components/aalavoraconnoi/aa-lavora-con-noi.css';

$scelte = strtolower((string) ($opt['regioni'] ?? ''));
$regioni = array_values(array_filter($CONF['regioni'], fn($r) => $scelte === 'tutte' || in_array($r['alias'], array_map(fn($x) => 'oss-' . trim($x), explode(',', $scelte)), true)));
$LCN_MODO = isset($opt['lavora-con-noi']);
if (!isset($opt['ripristina']) && !$regioni && !$LCN_MODO) { fwrite(STDERR, "Indicare --regioni=piemonte[,lombardia...] oppure --regioni=tutte\n"); exit(1); }

/* ---------------------------------------------------------------- funzioni pure */
$h = fn($s) => htmlspecialchars((string) $s, ENT_NOQUOTES, 'UTF-8');

/** Fine (offset dopo </div>) dell'elemento <div> che inizia in $pos, contando l'annidamento. */
function fineDiv(string $c, int $pos): ?int
{
    $prof = 0; $off = $pos;
    while (preg_match('#<div\b|</div\s*>#i', $c, $m, PREG_OFFSET_CAPTURE, $off)) {
        $prof += stripos($m[0][0], '</') === 0 ? -1 : 1;
        $off = $m[0][1] + strlen($m[0][0]);
        if ($prof === 0) return $off;
    }
    return null;
}

/** Blocco del modulo di candidatura: il <div class="bg-primary" ...> che contiene id="contatti" (con il FormIt). */
function bloccoModulo(string $c): ?string
{
    $i = strpos($c, 'id="contatti"');
    if ($i === false) return null;
    $ini = strrpos(substr($c, 0, $i), '<div class="bg-primary"');
    if ($ini === false) return null;
    $fine = fineDiv($c, $ini);
    if ($fine === null || $fine < $i) return null;
    $b = substr($c, $ini, $fine - $ini);
    return str_contains($b, 'FormIt') ? $b : null;
}

/** Video al clic (elementi/video-facciata.html): nessun iframe YouTube nell'HTML iniziale. */
$facciata = function (string $embed, string $link, string $titolo, string $sotto, string $poster = '') use ($DIR, $h): string {
    // anteprima: miniatura del video salvata sul sito (files/assets/img/lavora-con-noi/), mai caricata da YouTube
    $ha = $poster !== '' && is_file("$DIR/files/" . ltrim($poster, '/'));
    return strtr((string) file_get_contents("$DIR/elementi/video-facciata.html"), ['{{embed}}' => $h($embed), '{{link}}' => $h($link),
        '{{titolo}}' => $h($titolo), '{{sottotitolo}}' => $h($sotto), '{{classe_poster}}' => $ha ? ' aa-video-con-poster' : '',
        '{{poster}}' => $ha ? '  [[immagine? &src=`' . $poster . '` &alt=`` &class=`aa-video-poster` &sizes=`(min-width: 992px) 900px, 100vw`]]' : '']);
};

$genera = function (array $r, string $modulo) use ($facciata, $CONF, $TPL_PAGINA, $h, $DIR, $CSS): string {
    $C = $CONF['comune'];
    $li = fn(array $v) => implode("\n", array_map(fn($x) => "              <li>$x</li>", $v));
    $prov = '';
    foreach ($r['province'] as $p) {
        $prov .= "    <div class=\"aa-oss-provincia\">\n      <h3>" . $h($p['nome']) . "</h3>\n      <p>" . $h($p['testo']) . "</p>\n"
            . "      [[aaLavoraConNoi? &type=`residenze` &regione=`{$r['nome']}` &provincia=`{$p['sigla']}`]]\n    </div>\n";
    }
    $faq = '';
    foreach ($r['faq'] as $f) $faq .= '    <h3>' . $h($f['domanda']) . "</h3>\n    <p>" . $h($f['risposta']) . "</p>\n";
    $num = '';
    foreach ($C['numeri']['valori'] as [$v, $et, $ico])
        $num .= "        <div class=\"number-container px-lg-5 d-flex flex-column justify-content-between align-items-center mb-3 mb-lg-0\">\n"
            . "          [[immagine? &src=`$ico` &alt=`` &sizes=`64px`]]\n"
            . "          <span class=\"h2 text-primary fw-bold\" data-countUp=\"\" data-end-val=\"$v\">$v</span>\n"
            . "          <span class=\"h4 text-azure fw-normal\">" . $h($et) . "</span>\n        </div>\n";
    $css = is_file("$DIR/files/$CSS") ? substr(md5_file("$DIR/files/$CSS"), 0, 8) : '1';
    return strtr($TPL_PAGINA, [
        '{{versione_css}}' => $css, '{{h1}}' => $h($r['h1']),
        '{{intro}}' => implode("\n", array_map(fn($p) => '              <p>' . $h($p) . '</p>', $r['intro'])),
        '{{alias}}' => $r['alias'], '{{prep}}' => $r['prep'], '{{regione}}' => $r['nome'],
        '{{cosa_offriamo}}' => $li($C['cosa_offriamo']), '{{requisiti}}' => $li($C['requisiti']),
        '{{retribuzione}}' => "[[aaLavoraConNoi? &type=`retribuzione` &regione=`{$r['nome']}` &prep=`{$r['prep']}` &predefinita=`" . str_replace('`', "'", $C['retribuzione']) . '`]]', '{{video_facciata}}' => $facciata('https://www.youtube-nocookie.com/embed/' . $C['video_youtube'] . '?rel=0&autoplay=1',
            'https://www.youtube.com/watch?v=' . $C['video_youtube'], 'Guarda le testimonianze degli operatori', 'Video su YouTube',
            '/assets/img/lavora-con-noi/video-testimonianze-oss.jpg'), '{{form}}' => trim($modulo),
        '{{h2_province}}' => $h($r['h2_province']), '{{province}}' => rtrim($prov),
        '{{sigle}}' => implode(',', array_map(fn($p) => $p['sigla'], $r['province'])),
        '{{numeri}}' => rtrim($num), '{{faq}}' => rtrim($faq),
    ]);
};

/**
 * /lavora-con-noi: sostituzioni puntuali sul contenuto attuale (titoli del brief, immagine OSSigeno con dimensioni,
 * intestazione dell'informativa non più titolo) e sezione nuova dopo il video KOSplayers, tra due segni. Ripetibile:
 * una sostituzione già fatta si salta, la sezione tra i segni si rigenera. [contenuto, righe di log] o [null, errori].
 */
$lcnTrasforma = function (string $c) use ($CONF, $h, $DIR, $CSS, $facciata): array {
    $L = $CONF['lavora_con_noi'];
    $nl = '\r?\n\s*';
    $regole = [
        // [nome, espressione del prima, sostituzione, testo che c'è solo dopo]
        ['H1', '#<h1 class="h2 text-primary">Lavora con noi</h1>#', '<h1 class="h2 text-primary">' . $h($L['h1']) . '</h1>', '<h1 class="h2 text-primary">' . $h($L['h1'])],
        ['H2 stage', '#<h3 class="text-primary">Le opportunità di stage</h3>#u', '<h2 class="h3 text-primary">Opportunità di stage e tirocini</h2>', 'Opportunità di stage e tirocini</h2>'],
        ['H2 selezione', '#<h3 class="text-primary">Il processo di selezione</h3>#', '<h2 class="h3 text-primary">Il processo di selezione</h2>', '<h2 class="h3 text-primary">Il processo di selezione</h2>'],
        ['immagine OSSigeno', '#<img src="assets/img/news/giornata-nazionale-delloss\.jpg" alt="([^"]*)" class="card-img-top">#',
            '[[immagine? &src=`/assets/img/news/giornata-nazionale-delloss.jpg` &alt=`$1` &class=`card-img-top` &sizes=`(min-width: 992px) 700px, 100vw`]]', '&src=`/assets/img/news/giornata-nazionale-delloss.jpg`'],
        ['H3 OSSigeno', '#<h4 class="card-title text-primary mb-3">Nasce OSSigeno puro[^<]*</h4>#u', '<h3 class="h4 card-title text-primary mb-3">OSSigeno puro: uno spazio dedicato agli operatori socio sanitari</h3>', 'OSSigeno puro: uno spazio dedicato agli operatori socio sanitari</h3>'],
        ['H2 KOSplayers', '#<h3 class="text-primary mt-5">KOSplayers\. Una squadra di professionisti</h3>#', '<h2 class="h3 text-primary mt-5">KOSplayers. Una squadra di professionisti</h2>', 'KOSplayers. Una squadra di professionisti</h2>'],
        ['informativa non più titolo', '#<h2 class="accordion-header">(' . $nl . '<button[^>]*>' . $nl . ')<h4 class="flex-1 pt-4 pe-5">(Informativa[^<]*)</h4>(.*?</button>' . $nl . ')</h2>#su',
            '<div class="accordion-header">$1<span class="h4 d-block flex-1 pt-4 pe-5">$2</span>$3</div>', '<span class="h4 d-block flex-1 pt-4 pe-5">Informativa'],
        ['ancora #stage', '#<h2 class="h3 text-primary">Opportunità di stage e tirocini</h2>#u', '<h2 class="h3 text-primary" id="stage" style="scroll-margin-top: 6em;">Opportunità di stage e tirocini</h2>', 'id="stage"'],
    ];
    $log = []; $err = [];
    foreach ($regole as [$nome, $re, $sost, $dopo]) {
        $n = preg_match_all($re, $c);
        if ($n === 0 && str_contains($c, $dopo)) { $log[] = "= $nome: già fatto"; continue; }
        if ($n !== 1) { $err[] = "$nome: trovato $n volte, atteso 1"; continue; }
        $c = preg_replace($re, $sost, $c, 1);
        $log[] = "~ $nome";
    }
    // blocchi tra segni: si rigenerano; la prima volta si inseriscono dopo un punto di aggancio
    $blocco = function (string $nome, string $html, string $dopoRe) use (&$c, &$log, &$err) {
        $re = '#<!-- aa-lavora-con-noi:' . $nome . ':inizio -->.*?<!-- aa-lavora-con-noi:' . $nome . ':fine -->#s';
        $b = "<!-- aa-lavora-con-noi:$nome:inizio -->\n$html\n<!-- aa-lavora-con-noi:$nome:fine -->";
        if (preg_match($re, $c)) { $c = preg_replace_callback($re, fn() => $b, $c, 1); $log[] = "~ $nome rigenerato"; return; }
        $n = preg_match_all($dopoRe, $c);
        if ($n !== 1) { $err[] = "$nome: punto di aggancio trovato $n volte, atteso 1"; return; }
        $c = preg_replace_callback($dopoRe, fn($m) => $m[0] . "\n" . $b, $c, 1);
        $log[] = "+ $nome";
    };
    // percorsi rapidi: sotto l'apertura (testo e foto), centrati, prima del contenuto (Danilo, 29/11); una versione
    // precedente dentro la colonna del testo si toglie e si rimette qui
    $percorsi = "<!-- aa-lavora-con-noi:percorsi:inizio -->\n<div class=\"container\">\n<nav class=\"aa-lcn-percorsi\" aria-label=\"Percorsi rapidi\">\n"
        . "<a href=\"https://lavoraconnoi.kosgroup.com/jobs.php\" target=\"_blank\" rel=\"noopener\">Posizioni aperte</a>\n"
        . "<a href=\"/lavora-con-noi#lavoro-oss\">Lavoro OSS per regione</a>\n<a href=\"/lavora-con-noi#stage\">Stage e tirocini</a>\n</nav>\n</div>\n<!-- aa-lavora-con-noi:percorsi:fine -->";
    $c = preg_replace('#\n?<!-- aa-lavora-con-noi:percorsi:inizio -->.*?<!-- aa-lavora-con-noi:percorsi:fine -->#s', '', $c, 1, $tolti);
    $reCorpo = '#<div class="row">\s*<div class="col-lg-9">#';
    if (preg_match_all($reCorpo, $c) !== 1) $err[] = 'percorsi: inizio del contenuto (row > col-lg-9) non trovato una volta sola';
    else { $c = preg_replace_callback($reCorpo, fn($m) => $percorsi . "\n\n" . $m[0], $c, 1); $log[] = ($tolti ? '~' : '+') . ' percorsi rapidi sotto l\'apertura'; }
    // video KOSplayers al clic al posto del chunk con l'iframe (che con Cookiebot lascia un riquadro vuoto)
    $lista = 'PLzzx4jrDVm0unUkY6k3FoOpeUD8fDFxkM';
    $video = "<div class=\"my-4 my-md-5\">\n" . $facciata("https://www.youtube-nocookie.com/embed/videoseries?list=$lista&rel=0&autoplay=1",
        "https://www.youtube.com/playlist?list=$lista", 'Guarda i video di KOSplayers', 'La parola ai nostri professionisti · playlist su YouTube',
        '/assets/img/lavora-con-noi/video-kosplayers.jpg') . "\n</div>";
    if (str_contains($c, '[[$playlist-kosplayers]]')) {
        if (substr_count($c, '[[$playlist-kosplayers]]') !== 1) $err[] = 'video [[$playlist-kosplayers]] più di una volta';
        else { $c = str_replace('[[$playlist-kosplayers]]', "<!-- aa-lavora-con-noi:video:inizio -->\n$video\n<!-- aa-lavora-con-noi:video:fine -->", $c); $log[] = '+ video KOSplayers al clic (al posto del chunk playlist-kosplayers)'; }
    } else $blocco('video', $video, '#(?!)#');

    $ruoli = implode("\n", array_map(fn($r) => '  <li><b>' . $h($r['ruolo']) . ':</b> ' . $h($r['testo']) . '</li>', $L['ruoli']));
    $card = implode("\n", array_map(fn($r) => "  [[aaLavoraConNoi? &type=`regione` &regione=`{$r['nome']}` &alias=`{$r['alias']}`]]", $CONF['regioni']));
    $sez = "<!-- aa-lavora-con-noi:inizio (generato da installa.php, testi in regioni.json) -->\n"
        . "<section class=\"aa-lcn-figure\" id=\"figure-professionali\">\n<h2 class=\"h3 text-primary\">Lavorare in una casa di riposo: le figure professionali</h2>\n"
        . '<p class="text-brown">' . $h($L['figure_intro']) . "</p>\n<p class=\"text-brown\">" . $h($L['figure_lead']) . "</p>\n<ul class=\"aa-lcn-ruoli text-brown\">\n$ruoli\n</ul>\n"
        . "<div class=\"aa-lcn-kos\">\n<h3 class=\"h5 text-primary mb-2\">Scopri le opportunità di lavoro nel Gruppo KOS</h3>\n<p class=\"text-brown mb-3\">" . $h($L['kos_testo'])
        . "</p>\n<a class=\"btn btn-primary\" href=\"{$L['kos_link']}\" target=\"_blank\" rel=\"noopener\">Scopri le posizioni aperte</a>\n</div>\n"
        . "<div class=\"aa-lcn-oss\" id=\"lavoro-oss\">\n<h3 class=\"h5 text-primary mb-2\">Cerchi lavoro come OSS? Scopri le opportunità per regione</h3>\n"
        . implode("\n", array_map(fn($p) => '<p class="text-brown">' . $h($p) . '</p>', $L['oss_testi']))
        . "\n<ul class=\"aa-lcn-regioni\" aria-label=\"Offerte di lavoro OSS per regione\">\n$card\n</ul>\n</div>\n</section>\n<!-- aa-lavora-con-noi:fine -->";
    $reSez = '#<!-- aa-lavora-con-noi:inizio.*?<!-- aa-lavora-con-noi:fine -->#s';
    if (preg_match($reSez, $c)) { $c = preg_replace_callback($reSez, fn() => $sez, $c, 1); $log[] = '~ sezione figure professionali e regioni OSS rigenerata'; }
    elseif (substr_count($c, '<!-- aa-lavora-con-noi:video:fine -->') === 1) {
        $c = str_replace('<!-- aa-lavora-con-noi:video:fine -->', "<!-- aa-lavora-con-noi:video:fine -->\n\n$sez", $c);
        $log[] = '+ sezione figure professionali e regioni OSS dopo il video KOSplayers';
    } else $err[] = 'segno della fine del video non trovato una volta sola';
    $v = is_file("$DIR/files/$CSS") ? substr(md5_file("$DIR/files/$CSS"), 0, 8) : '1';
    $link = "<link rel=\"stylesheet\" href=\"/$CSS?v=$v\">";
    $reLink = '#<link rel="stylesheet" href="/' . preg_quote($CSS, '#') . '\?v=[^"]*">#';
    if (preg_match($reLink, $c)) $c = preg_replace($reLink, $link, $c, 1);
    else { $c = $link . "\n" . $c; $log[] = '+ foglio di stile del lavoro'; }
    return $err ? [null, $err] : [$c, $log];
};

$controllaTesti = function (array $r): array {
    $err = [];
    foreach (['longtitle' => 60, 'description' => 155] as $k => $max)
        if (mb_strlen($r[$k]) > $max) $err[] = "$k di " . mb_strlen($r[$k]) . " caratteri (massimo $max)";
    if (count($r['faq']) < 1) $err[] = 'nessuna FAQ';
    return $err;
};

if (isset($opt['test']) && $LCN_MODO) {
    [$c, $log] = $lcnTrasforma((string) file_get_contents((string) ($opt['file'] ?? '')));
    echo implode("\n", $log) . "\n" . ($c ?? '') . "\n";
    exit($c === null ? 2 : 0);
}
if (isset($opt['test'])) {
    foreach ($regioni as $r) {
        $mod = '<div class="bg-primary" stripe-text=""><div id="contatti">[[!FormIt? …]] modulo di prova</div></div>';
        echo "== {$r['alias']} " . json_encode($controllaTesti($r), JSON_UNESCAPED_UNICODE) . "\n" . $genera($r, $mod) . "\n";
    }
    exit(0);
}

/* ---------------------------------------------------------------- MODX */
$webroot = rtrim($pos[0] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php installa.php /www --regioni=… [--scrivi]\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modResource, modDocument, modChunk, modSnippet, modTemplate, modTemplateVar, modSystemSetting};
$modx = modX::getInstance();
$modx->initialize('mgr');
$errori = 0;
$ferma = function (string $m) use (&$errori) { echo "  ! $m — FERMO\n"; $errori++; };
// i file sotto core/ vanno nella cartella core di MODX (che su MODX Cloud può non stare nel webroot)
$dest = fn(string $rel) => str_starts_with($rel, 'core/') ? MODX_CORE_PATH . substr($rel, 5) : "$webroot/$rel";

/* ---------------------------------------------------------------- ripristino */
if (isset($opt['ripristina'])) {
    $R = json_decode((string) @file_get_contents((string) $opt['ripristina']), true);
    if (!is_array($R)) { fwrite(STDERR, "Manifest di ripristino non leggibile\n"); exit(1); }
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DI RIPRISTINO (aggiungere --scrivi)') . " da {$opt['ripristina']}\n";
    foreach (array_reverse($R['pagine_create'] ?? []) as $id) {
        echo "  - risorsa $id (creata dall'installazione)\n";
        if ($scrivi && ($o = $modx->getObject(modResource::class, $id))) $o->remove();
    }
    foreach ($R['pagine'] ?? [] as $x) {
        echo "  ~ risorsa {$x['id']}: campi e TV di prima\n";
        if (!$scrivi || !($o = $modx->getObject(modResource::class, $x['id']))) continue;
        foreach ($x['campi'] as $k => $v) $o->set($k, $v);
        $o->save();
        foreach ($x['tv'] as $k => $v) $o->setTVValue($k, $v);
    }
    foreach ($R['elementi'] ?? [] as $x) {
        $cl = $x['tipo'] === 'snippet' ? modSnippet::class : modChunk::class;
        $o = $modx->getObject($cl, ['name' => $x['nome']]);
        if ($x['prima'] === null) { echo "  - {$x['tipo']} {$x['nome']}\n"; if ($scrivi && $o) $o->remove(); }
        else { echo "  ~ {$x['tipo']} {$x['nome']}: versione di prima\n"; if ($scrivi && $o) { $o->setContent($x['prima']); $o->save(); } }
    }
    foreach ($R['impostazioni'] ?? [] as $k) {
        echo "  - impostazione $k\n";
        if ($scrivi && ($o = $modx->getObject(modSystemSetting::class, $k))) $o->remove();
    }
    foreach ($R['impostazioni_tolte'] ?? [] as $x) {
        echo "  + impostazione {$x['key']} (tolta dall'installazione)\n";
        if ($scrivi && !$modx->getObject(modSystemSetting::class, $x['key'])) { $o = $modx->newObject(modSystemSetting::class); $o->fromArray($x, '', true, true); $o->save(); }
    }
    foreach ($R['file_tolti'] ?? [] as $x) {
        echo "  + /{$x['file']} (tolto dall'installazione)\n";
        if ($scrivi) { @mkdir(dirname("$webroot/{$x['file']}"), 0775, true); copy($x['backup'], "$webroot/{$x['file']}"); }
    }
    foreach ($R['file'] ?? [] as $x) {
        echo ($x['backup'] ? "  ~ file {$x['file']}: versione di prima\n" : "  - file {$x['file']}\n");
        if ($scrivi) $x['backup'] ? copy($x['backup'], $dest($x['file'])) : @unlink($dest($x['file']));
    }
    if (!empty($R['tabella'])) echo "  = tabella {$R['tabella']} lasciata (solo dati delle offerte pubbliche; DROP TABLE a mano se serve)\n";
    if ($scrivi) { $modx->cacheManager->refresh(); echo "== Fatto, cache svuotata.\n"; }
    exit(0);
}

echo ($scrivi ? '== APPLICAZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . ' — ' . implode(', ', array_map(fn($r) => '/' . $r['alias'], $regioni)) . "\n";

/* ---------------------------------------------------------------- controlli */
echo "\n-- Elementi e impostazioni\n";
$tpl = $modx->getObject(modTemplate::class, ['templatename' => 'oss-landing']);
if (!$tpl) $ferma('template oss-landing non trovato');
foreach (['immagine', 'aaSchema', 'FormIt'] as $s) if (!$modx->getObject(modSnippet::class, ['name' => $s])) $ferma("snippet $s non trovato");
foreach (['regione', 'data-yext-id', 'cta-landing'] as $t) if (!$modx->getObject(modTemplateVar::class, ['name' => $t])) $ferma("TV $t non trovata");
$sn = $modx->getObject(modSnippet::class, ['name' => $SNIPPET]);
$codice = trim(preg_replace('/^\s*<\?php\s*/', '', (string) file_get_contents("$DIR/elementi/$SNIPPET.php")));
echo $sn ? ($sn->getContent() === $codice ? "  = snippet $SNIPPET invariato\n" : "  ~ snippet $SNIPPET aggiornato\n") : "  + snippet $SNIPPET\n";
$token = $modx->getObject(modSystemSetting::class, 'aa.lcn_arca24_token');
echo $token ? '  = impostazione aa.lcn_arca24_token ' . ($token->get('value') === '' ? "presente, VUOTA: incollare il token dal pannello\n" : "presente, compilata\n") : "  + impostazione aa.lcn_arca24_token (vuota)\n";
// non più usati dal 30/11 (import dal cron del cloud, niente chiamata HTTP): si tolgono, con backup
$OBSOLETI_FILE = ['assets/components/aalavoraconnoi/importa.php'];
$OBSOLETE_IMP = ['aa.lcn_import_chiave'];
foreach ($OBSOLETE_IMP as $k) if ($modx->getObject(modSystemSetting::class, $k)) echo "  - impostazione $k (non più usata)\n";
foreach ($OBSOLETI_FILE as $f) if (is_file("$webroot/$f")) echo "  - /$f (non più usato)\n";
$tabella = $modx->getOption('table_prefix') . 'aa_oss_offerte';
$haTabella = (bool) $modx->query("SHOW TABLES LIKE " . $modx->quote($tabella))->fetchColumn();
echo $haTabella ? "  = tabella $tabella presente\n" : "  + tabella $tabella\n";

echo "\n-- File\n";
$file = [];
$sorg = "$DIR/files";
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sorg, FilesystemIterator::SKIP_DOTS)) as $f) {
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($sorg) + 1));
    $d = $dest($rel);
    if (!is_file($d)) { echo "  + $d\n"; $file[$rel] = [$f->getPathname(), false]; continue; }
    if (md5_file($d) === md5_file($f->getPathname())) { echo "  = $d invariato\n"; continue; }
    if (!str_contains((string) file_get_contents($d), 'aa-lavora-con-noi')) { $ferma("$d esiste e non è di questo lavoro"); continue; }
    echo "  ~ $d aggiornato (backup)\n";
    $file[$rel] = [$f->getPathname(), true];
}

/* residenze dal database, come le legge lo snippet (per il dato strutturato e il controllo dei testi) */
$PROV = ['TO' => 'Piemonte', 'CN' => 'Piemonte', 'NO' => 'Piemonte', 'VC' => 'Piemonte', 'AT' => 'Piemonte', 'MI' => 'Lombardia', 'MB' => 'Lombardia',
    'CO' => 'Lombardia', 'BG' => 'Lombardia', 'BS' => 'Lombardia', 'GE' => 'Liguria', 'IM' => 'Liguria', 'SV' => 'Liguria', 'SP' => 'Liguria',
    'VE' => 'Veneto', 'RO' => 'Veneto', 'BO' => 'Emilia-Romagna', 'MO' => 'Emilia-Romagna', 'RE' => 'Emilia-Romagna', 'FI' => 'Toscana',
    'GR' => 'Toscana', 'AN' => 'Marche', 'AP' => 'Marche', 'FM' => 'Marche', 'MC' => 'Marche', 'PU' => 'Marche', 'RM' => 'Lazio'];
$c = $modx->getTableName(modResource::class);
$q = $modx->query("SELECT c.id, c.uri, tv.name, v.value FROM $c c
    JOIN " . $modx->getTableName(modTemplate::class) . " tp ON tp.id = c.template AND tp.templatename = 'rsa'
    JOIN " . $modx->getTableName(\MODX\Revolution\modTemplateVarResource::class) . " v ON v.contentid = c.id
    JOIN " . $modx->getTableName(modTemplateVar::class) . " tv ON tv.id = v.tmplvarid AND tv.name IN ('str.nome','str.provincia','str.citta')
    WHERE c.published = 1 AND c.deleted = 0 AND c.context_key = 'web'");
$res = [];
foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $x) { $res[$x['id']]['uri'] = $x['uri']; $res[$x['id']][$x['name']] = trim((string) $x['value']); }
$res = array_filter($res, fn($x) => ($x['str.nome'] ?? '') !== '' && isset($PROV[strtoupper($x['str.provincia'] ?? '')]));
$CANON = rtrim((string) ($modx->getOption('aa.canonical_base') ?: 'https://anniazzurri.it'), '/');

$lcn = $modx->getObject(modResource::class, ['uri:IN' => ['lavora-con-noi', 'lavora-con-noi/'], 'deleted' => 0])
    ?: $modx->getObject(modResource::class, ['alias' => 'lavora-con-noi', 'deleted' => 0]);
echo "\n-- /lavora-con-noi (madre delle pagine OSS, per le briciole): " . ($lcn ? "risorsa {$lcn->get('id')}, madre {$lcn->get('parent')}, uri {$lcn->get('uri')}, contenitore {$lcn->get('isfolder')} (non si modifica)" : 'non trovata') . "\n";
if (!$lcn) $ferma('/lavora-con-noi non trovata: le pagine OSS non possono esserne figlie');

echo "\n-- Pagine\n";
$piemonte = $modx->getObject(modResource::class, ['alias' => 'oss-piemonte', 'deleted' => 0]);
$moduloPiemonte = $piemonte ? bloccoModulo((string) $piemonte->get('content')) : null;
$piano = [];
foreach ($regioni as $r) {
    echo "  [{$r['alias']}]\n";
    foreach ($controllaTesti($r) as $m) $ferma($m);
    $p = $modx->getObject(modResource::class, ['alias' => $r['alias'], 'deleted' => 0, 'context_key' => 'web']);
    if ($p && $r['id'] && (int) $p->get('id') !== (int) $r['id']) $ferma("id {$p->get('id')} diverso da quello di regioni.json ({$r['id']})");
    if (!$p && $r['id']) $ferma("pagina con id {$r['id']} non trovata");
    if ($p && $tpl && (int) $p->get('template') !== (int) $tpl->get('id')) $ferma('template diverso da oss-landing');
    $modulo = $p ? bloccoModulo((string) $p->get('content')) : $moduloPiemonte;
    if ($modulo === null) { $ferma('blocco del modulo di candidatura (id="contatti" con FormIt) non riconosciuto'); continue; }
    echo $p ? "    = risorsa {$p->get('id')}, modulo ripreso dalla pagina (" . strlen($modulo) . " byte)\n" : "    + pagina nuova, modulo ripreso da /oss-piemonte\n";
    if ($lcn && (!$p || (int) $p->get('parent') !== (int) $lcn->get('id'))) echo "    ~ sotto /lavora-con-noi (risorsa {$lcn->get('id')}), indirizzo bloccato su /{$r['alias']}\n";
    $nuovo = $genera($r, $modulo);
    // residenze della regione e controllo dei nomi nei testi dell'agenzia
    $mie = array_filter($res, fn($x) => $PROV[strtoupper($x['str.provincia'])] === $r['nome']);
    $testi = implode(' ', array_map(fn($p) => $p['testo'], $r['province']));
    foreach ($mie as $x) {
        $corto = trim(preg_replace('/^Residenza Anni Azzurri /i', '', $x['str.nome']));
        if (stripos($testi, $corto) === false) echo "    i «{$x['str.nome']}» ({$x['str.provincia']}) non nominata nei testi della provincia (compare comunque nell'elenco)\n";
    }
    $sigleTesto = array_map(fn($p) => $p['sigla'], $r['province']);
    foreach (array_unique(array_map(fn($x) => strtoupper($x['str.provincia']), $mie)) as $s)
        if (!in_array($s, $sigleTesto, true)) echo "    i provincia $s con residenze ma senza testo: compare con il solo elenco\n";
    echo '    = ' . count($mie) . " residenze dal database, " . count($r['faq']) . " FAQ, title " . mb_strlen($r['longtitle']) . ", description " . mb_strlen($r['description']) . "\n";
    $piano[] = [$r, $p, $nuovo, $mie];
}

$lcnNuovo = null;
if ($LCN_MODO) {
    echo "\n-- /lavora-con-noi\n";
    $L = $CONF['lavora_con_noi'];
    foreach (['longtitle' => 60, 'description' => 155] as $k => $max) if (mb_strlen($L[$k]) > $max) $ferma("$k di " . mb_strlen($L[$k]) . " caratteri");
    if (!$lcn || (int) $lcn->get('id') !== (int) $L['id']) $ferma('risorsa /lavora-con-noi diversa da quella di regioni.json');
    else {
        [$lcnNuovo, $log] = $lcnTrasforma((string) $lcn->get('content'));
        foreach ($log as $x) echo ($lcnNuovo === null ? '  ! ' : '    ') . "$x\n";
        if ($lcnNuovo === null) $errori++;
        else echo "    = title " . mb_strlen($L['longtitle']) . ", description " . mb_strlen($L['description']) . ', ' . count($L['ruoli']) . ' figure, ' . count($CONF['regioni']) . " regioni\n";
    }
}

if ($errori) { echo "\n== $errori problemi: niente è stato scritto.\n"; exit(2); }
if (!$scrivi) { echo "\n== Prova riuscita. Rilanciare con --scrivi.\n"; exit(0); }

/* ---------------------------------------------------------------- scrittura */
$bk = rtrim((string) (getenv('HOME') ?: $DIR), '/') . '/backup-kos-seo-geo/' . date('Ymd-His') . '-' . $MARCA;
mkdir($bk, 0700, true);
$R = ['pagine' => [], 'pagine_create' => [], 'elementi' => [], 'impostazioni' => [], 'file' => [], 'tabella' => null];
$salva = fn() => file_put_contents("$bk/ripristino.json", json_encode($R, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
echo "\n-- Scrittura (backup in $bk)\n";

foreach ($file as $rel => [$src, $esiste]) {
    $d = $dest($rel);
    @mkdir(dirname($d), 0775, true);
    $b = null;
    if ($esiste) { $b = "$bk/file/$rel"; @mkdir(dirname($b), 0775, true); copy($d, $b); }
    if (!copy($src, $d)) { echo "  ! $d: copia non riuscita\n"; $errori++; continue; }
    $R['file'][] = ['file' => $rel, 'backup' => $b];
    echo "  " . ($esiste ? '~' : '+') . " $d\n";
}
$salva();

require_once MODX_CORE_PATH . 'components/aalavoraconnoi/OssOfferte.php';
(new AaLavoraConNoi\OssOfferte($modx))->creaTabella();
if (!$haTabella) { $R['tabella'] = $tabella; echo "  + tabella $tabella\n"; }

$impostazione = function (string $k, string $v, string $nome, string $descr) use ($modx, &$R) {
    if ($modx->getObject(modSystemSetting::class, $k)) return false;
    $s = $modx->newObject(modSystemSetting::class);
    $s->fromArray(['key' => $k, 'value' => $v, 'xtype' => $k === 'aa.lcn_arca24_token' ? 'text-password' : 'textfield',
        'namespace' => 'core', 'area' => 'aa-lavora-con-noi'], '', true, true);
    $s->save();
    $R['impostazioni'][] = $k;
    echo "  + impostazione $k\n";
    return true;
};
$impostazione('aa.lcn_arca24_token', '', 'Token Arca24', 'Token Bearer del feed delle offerte (lo stesso di kosgroup.com)');
foreach ($OBSOLETE_IMP as $k) {
    $o = $modx->getObject(modSystemSetting::class, $k);
    if (!$o) continue;
    $R['impostazioni_tolte'][] = $o->toArray();
    $o->remove();
    echo "  - impostazione $k\n";
}
foreach ($OBSOLETI_FILE as $f) {
    if (!is_file("$webroot/$f") || !str_contains((string) file_get_contents("$webroot/$f"), 'aa-lavora-con-noi')) continue;
    $b = "$bk/file/$f"; @mkdir(dirname($b), 0775, true); copy("$webroot/$f", $b);
    unlink("$webroot/$f");
    $R['file_tolti'][] = ['file' => $f, 'backup' => $b];
    echo "  - /$f\n";
}
$salva();

$o = $modx->getObject(modSnippet::class, ['name' => $SNIPPET]);
if (!$o || $o->getContent() !== $codice) {
    $R['elementi'][] = ['tipo' => 'snippet', 'nome' => $SNIPPET, 'prima' => $o ? $o->getContent() : null];
    if (!$o) { $o = $modx->newObject(modSnippet::class); $o->set('name', $SNIPPET); }
    $o->set('description', 'Pagine OSS regionali: offerte, residenze, mappa (extra/aa-lavora-con-noi)');
    $o->setContent($codice);
    $o->save();
    echo "  ~ snippet $SNIPPET\n";
}
$salva();

foreach ($piano as [$r, $p, $nuovo, $mie]) {
    $creata = false;
    if (!$p) {
        $p = $modx->newObject(modDocument::class);
        $p->fromArray(['context_key' => 'web', 'parent' => (int) $lcn->get('id'), 'template' => (int) $tpl->get('id'),
            'alias' => $r['alias'], 'published' => 1, 'publishedon' => time(), 'searchable' => 1, 'cacheable' => 1, 'hidemenu' => (int) $piemonte->get('hidemenu'),
            'content_type' => 1, 'class_key' => modDocument::class, 'menuindex' => (int) $piemonte->get('menuindex') + 1]);
        $creata = true;
    } else {
        $R['pagine'][] = ['id' => (int) $p->get('id'), 'campi' => array_intersect_key($p->toArray(), array_flip(['content', 'pagetitle', 'longtitle', 'description', 'menutitle', 'richtext', 'parent', 'uri', 'uri_override'])),
            'tv' => ['regione' => (string) $p->getTVValue('regione'), 'data-yext-id' => (string) $p->getTVValue('data-yext-id'), 'cta-landing' => (string) $p->getTVValue('cta-landing')]];
        file_put_contents("$bk/risorsa-{$p->get('id')}.html", (string) $p->get('content'));
    }
    $p->fromArray(['content' => $nuovo, 'pagetitle' => $r['pagetitle'], 'longtitle' => $r['longtitle'], 'description' => $r['description'],
        'menutitle' => $r['pagetitle'], 'richtext' => 0,
        // figlia di /lavora-con-noi (briciole «Anni Azzurri > Lavora con noi > …»), con l'indirizzo di sempre bloccato
        'parent' => (int) $lcn->get('id'), 'uri_override' => 1, 'uri' => $r['alias']]);
    if (!$p->save()) { echo "  ! /{$r['alias']}: salvataggio non riuscito\n"; $errori++; continue; }
    if ($creata) $R['pagine_create'][] = (int) $p->get('id');
    $p->setTVValue('regione', $r['nome']);
    $p->setTVValue('data-yext-id', $r['nome']);
    if ((string) $p->getTVValue('cta-landing') === '') $p->setTVValue('cta-landing', (string) $piemonte->getTVValue('cta-landing'));
    $salva();
    echo '  ' . ($creata ? '+' : '~') . " /{$r['alias']} (risorsa {$p->get('id')})\n";

    // dato strutturato della pagina: unito da aaSchema nell'unico @graph
    $url = $CANON . '/' . $r['alias'];
    $ordine = array_flip(array_map(fn($x) => $x['sigla'], $r['province']));
    uasort($mie, fn($a, $b) => (($ordine[strtoupper($a['str.provincia'])] ?? 99) <=> ($ordine[strtoupper($b['str.provincia'])] ?? 99))
        ?: strcmp($a['str.citta'] ?? '', $b['str.citta'] ?? '') ?: strcmp($a['str.nome'], $b['str.nome']));
    $grafo = [
        ['@type' => 'FAQPage', '@id' => "$url#faq", 'isPartOf' => ['@id' => "$url#webpage"], 'inLanguage' => 'it-IT',
         'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f['domanda'],
             'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['risposta']]], $r['faq'])],
        ['@type' => 'ItemList', '@id' => "$url#residenze", 'name' => "Residenze Anni Azzurri {$r['prep']} {$r['nome']}",
         'numberOfItems' => count($mie), 'itemListElement' => array_map(fn($i, $x) => ['@type' => 'ListItem', 'position' => $i + 1,
             'item' => ['@id' => $CANON . '/' . rtrim((string) $x['uri'], '/') . '#localbusiness']], array_keys(array_values($mie)), array_values($mie))],
    ];
    $nome = 'schema-' . $p->get('id');
    $ch = $modx->getObject(modChunk::class, ['name' => $nome]);
    $json = json_encode(['@context' => 'https://schema.org', '@graph' => $grafo], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!$ch || $ch->getContent() !== $json) {
        $R['elementi'][] = ['tipo' => 'chunk', 'nome' => $nome, 'prima' => $ch ? $ch->getContent() : null];
        if (!$ch) { $ch = $modx->newObject(modChunk::class); $ch->set('name', $nome); }
        $ch->set('description', "Dato strutturato di /{$r['alias']}: generato da extra/aa-lavora-con-noi/installa.php (non modificare a mano)");
        $ch->setContent($json);
        $ch->save();
        echo "  ~ chunk $nome (FAQPage " . count($r['faq']) . " domande, ItemList " . count($mie) . " residenze)\n";
    }
    $salva();
}

if ($lcnNuovo !== null) {
    $R['pagine'][] = ['id' => (int) $lcn->get('id'), 'campi' => array_intersect_key($lcn->toArray(), array_flip(['content', 'longtitle', 'description', 'richtext'])), 'tv' => []];
    file_put_contents("$bk/risorsa-{$lcn->get('id')}.html", (string) $lcn->get('content'));
    $lcn->fromArray(['content' => $lcnNuovo, 'longtitle' => $CONF['lavora_con_noi']['longtitle'], 'description' => $CONF['lavora_con_noi']['description'], 'richtext' => 0]);
    if ($lcn->save()) echo "  ~ /lavora-con-noi (risorsa {$lcn->get('id')})\n"; else { echo "  ! /lavora-con-noi: salvataggio non riuscito\n"; $errori++; }
    $salva();
}

$modx->cacheManager->refresh();
echo "== Cache svuotata. Ripristino: php extra/aa-lavora-con-noi/installa.php $webroot --ripristina $bk/ripristino.json --scrivi\n";
exit($errori ? 2 : 0);
