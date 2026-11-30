<?php
/**
 * aaLavoraConNoi — anniazzurri.it, pagine OSS regionali (lavoro extra aa-lavora-con-noi).
 * Chiamata SEMPRE in cache (senza «!»): l'import delle offerte svuota la cache delle sole pagine OSS quando l'elenco cambia.
 *
 *   [[aaLavoraConNoi? &type=`offerte` &regione=`Piemonte` &form=`/oss-piemonte#contatti`]]
 *       offerte OSS aperte della regione (tabella <prefisso>aa_oss_offerte, riempita da importa-offerte.php);
 *       nessuna offerta: messaggio con il link al modulo di candidatura della pagina
 *   [[aaLavoraConNoi? &type=`residenze` &regione=`Piemonte` &provincia=`TO`]]
 *       elenco delle residenze pubblicate della provincia (nome con link alla scheda, comune)
 *   [[aaLavoraConNoi? &type=`altre` &regione=`Piemonte` &note=`TO,CN,NO,VC,AT`]]
 *       province della regione con residenze ma senza testo nella pagina: H3 ed elenco (una provincia nuova compare da sola)
 *   [[aaLavoraConNoi? &type=`retribuzione` &regione=`Liguria` &prep=`in` &predefinita=`…`]]
 *       retribuzione lorda mensile degli annunci OSS aperti della regione (campo net_salary del feed, che sul portale
 *       Arca24 è «Salario lordo mensile», es. «EUR 1200 -
 *       EUR 1600»): un valore, un intervallo o «a partire da»; senza annunci con la retribuzione, il testo &predefinita
 *   [[aaLavoraConNoi? &type=`regione` &regione=`Lombardia` &alias=`oss-lombardia`]]
 *       voce dell'elenco di /lavora-con-noi: link alla pagina OSS della regione, numero di offerte OSS aperte (se ce ne sono),
 *       province con residenze (senza link); /lavora-con-noi è tra le pagine di cui l'import svuota la cache
 *   [[aaLavoraConNoi? &type=`mappa` &regione=`Piemonte` &form=`/oss-piemonte#contatti` &titolo=`…`]]
 *       sezione della mappa (motore /js/mappa-oss-engine.js già caricato dal template), dati dal database
 *
 * Residenze: template rsa, pubblicate, non cestinate, con str.nome e str.provincia; la regione si ricava dalla sigla
 * della provincia (tabella qui sotto). Link nella forma /percorso (regola dei link assoluti del repository).
 */
$tipo    = (string) ($type ?? '');
$regione = trim((string) ($regione ?? ''));
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

$PROVINCE = [
    'TO' => ['Torino', 'Piemonte'], 'CN' => ['Cuneo', 'Piemonte'], 'NO' => ['Novara', 'Piemonte'], 'VC' => ['Vercelli', 'Piemonte'],
    'AT' => ['Asti', 'Piemonte'], 'AL' => ['Alessandria', 'Piemonte'], 'BI' => ['Biella', 'Piemonte'], 'VB' => ['Verbano-Cusio-Ossola', 'Piemonte'],
    'MI' => ['Milano', 'Lombardia'], 'MB' => ['Monza e Brianza', 'Lombardia'], 'CO' => ['Como', 'Lombardia'], 'BG' => ['Bergamo', 'Lombardia'],
    'BS' => ['Brescia', 'Lombardia'], 'VA' => ['Varese', 'Lombardia'], 'LC' => ['Lecco', 'Lombardia'], 'PV' => ['Pavia', 'Lombardia'],
    'LO' => ['Lodi', 'Lombardia'], 'CR' => ['Cremona', 'Lombardia'], 'MN' => ['Mantova', 'Lombardia'], 'SO' => ['Sondrio', 'Lombardia'],
    'GE' => ['Genova', 'Liguria'], 'IM' => ['Imperia', 'Liguria'], 'SV' => ['Savona', 'Liguria'], 'SP' => ['La Spezia', 'Liguria'],
    'VE' => ['Venezia', 'Veneto'], 'RO' => ['Rovigo', 'Veneto'], 'PD' => ['Padova', 'Veneto'], 'VR' => ['Verona', 'Veneto'],
    'VI' => ['Vicenza', 'Veneto'], 'TV' => ['Treviso', 'Veneto'], 'BL' => ['Belluno', 'Veneto'],
    'BO' => ['Bologna', 'Emilia-Romagna'], 'MO' => ['Modena', 'Emilia-Romagna'], 'RE' => ['Reggio Emilia', 'Emilia-Romagna'],
    'PR' => ['Parma', 'Emilia-Romagna'], 'PC' => ['Piacenza', 'Emilia-Romagna'], 'FE' => ['Ferrara', 'Emilia-Romagna'],
    'RA' => ['Ravenna', 'Emilia-Romagna'], 'FC' => ['Forlì-Cesena', 'Emilia-Romagna'], 'RN' => ['Rimini', 'Emilia-Romagna'],
    'FI' => ['Firenze', 'Toscana'], 'GR' => ['Grosseto', 'Toscana'], 'PI' => ['Pisa', 'Toscana'], 'LI' => ['Livorno', 'Toscana'],
    'LU' => ['Lucca', 'Toscana'], 'PT' => ['Pistoia', 'Toscana'], 'PO' => ['Prato', 'Toscana'], 'SI' => ['Siena', 'Toscana'],
    'AR' => ['Arezzo', 'Toscana'], 'MS' => ['Massa-Carrara', 'Toscana'],
    'AN' => ['Ancona', 'Marche'], 'AP' => ['Ascoli Piceno', 'Marche'], 'FM' => ['Fermo', 'Marche'], 'MC' => ['Macerata', 'Marche'],
    'PU' => ['Pesaro e Urbino', 'Marche'],
    'RM' => ['Roma', 'Lazio'], 'LT' => ['Latina', 'Lazio'], 'FR' => ['Frosinone', 'Lazio'], 'VT' => ['Viterbo', 'Lazio'], 'RI' => ['Rieti', 'Lazio'],
];
// grafie dei comuni: maiuscole delle preposizioni («Bagnolo In Piano», «Quarto D`Altino») e frazioni dove serve il comune
$CITTA = ['Noverasco - Opera' => 'Opera'];
$comune = function (string $c) use ($CITTA): string {
    $c = trim(preg_replace('/\s+/', ' ', str_replace(['`', '’'], "'", $c)));
    if (isset($CITTA[$c])) return $CITTA[$c];
    $min = ['in', 'di', 'del', 'della', 'dei', 'de', 'sul', 'sulla', 'nel', 'e', 'al', 'a'];
    $parole = explode(' ', mb_strtolower($c, 'UTF-8'));
    foreach ($parole as $i => $p) {
        $pezzi = explode("'", $p);
        foreach ($pezzi as $k => $x) {
            $articolo = $k < count($pezzi) - 1 && in_array($x, ['d', 'l', 'de', 'dell', 'all', 'nell', 'sull'], true);
            if ($x === '' || (($i > 0 || $k > 0) && ($articolo || ($k === 0 && count($pezzi) === 1 && in_array($x, $min, true))))) continue;
            $pezzi[$k] = mb_strtoupper(mb_substr($x, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($x, 1, null, 'UTF-8');
        }
        $parole[$i] = implode("'", $pezzi);
    }
    return implode(' ', $parole);
};

/* --- residenze della regione dal database (una lettura per richiesta, condivisa tra le chiamate) --------------- */
$residenze = function () use ($modx, $PROVINCE, $comune): array {
    static $tutte = null;
    if ($tutte !== null) return $tutte;
    $tutte = [];
    $c = $modx->getTableName(\MODX\Revolution\modResource::class);
    $v = $modx->getTableName(\MODX\Revolution\modTemplateVarResource::class);
    $t = $modx->getTableName(\MODX\Revolution\modTemplateVar::class);
    $tp = $modx->getTableName(\MODX\Revolution\modTemplate::class);
    $sql = "SELECT c.id, c.uri, tv.name, val.value FROM $c c
            JOIN $tp tp ON tp.id = c.template AND tp.templatename = 'rsa'
            JOIN $v val ON val.contentid = c.id
            JOIN $t tv ON tv.id = val.tmplvarid
                AND tv.name IN ('str.nome','str.via','str.cap','str.citta','str.provincia','str.lat','str.lng')
            WHERE c.published = 1 AND c.deleted = 0 AND c.context_key = 'web'";
    $st = $modx->query($sql);
    if (!$st) return $tutte;
    $per = [];
    foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $r) { $per[$r['id']]['uri'] = $r['uri']; $per[$r['id']][$r['name']] = trim((string) $r['value']); }
    foreach ($per as $id => $r) {
        $pr = strtoupper($r['str.provincia'] ?? '');
        if (($r['str.nome'] ?? '') === '' || !isset($PROVINCE[$pr])) continue;
        $tutte[] = [
            'id' => (int) $id, 'nome' => $r['str.nome'], 'url' => '/' . ltrim((string) $r['uri'], '/'),
            'comune' => $comune($r['str.citta'] ?? ''), 'provincia' => $pr, 'regione' => $PROVINCE[$pr][1],
            'via' => $r['str.via'] ?? '', 'cap' => $r['str.cap'] ?? '', 'lat' => $r['str.lat'] ?? '', 'lng' => $r['str.lng'] ?? '',
        ];
    }
    usort($tutte, fn($a, $b) => strcmp($a['provincia'], $b['provincia']) ?: strcmp($a['comune'], $b['comune']) ?: strcmp($a['nome'], $b['nome']));
    return $tutte;
};
$diRegione = fn(string $reg) => array_values(array_filter($residenze(), fn($r) => $r['regione'] === $reg));

$elenco = function (array $lista) use ($e): string {
    if (!$lista) return '';
    $h = '<ul class="aa-oss-residenze">';
    foreach ($lista as $r)
        $h .= '<li><a href="' . $e($r['url']) . '">' . $e($r['nome']) . '</a><span class="aa-oss-comune">' . $e($r['comune']) . '</span></li>';
    return $h . '</ul>';
};

switch ($tipo) {

case 'residenze':
    $pr = strtoupper(trim((string) ($provincia ?? '')));
    return $elenco(array_values(array_filter($diRegione($regione), fn($r) => $r['provincia'] === $pr)));

case 'altre':
    $note = array_filter(array_map('strtoupper', array_map('trim', explode(',', (string) ($note ?? '')))));
    $h = '';
    $gruppi = [];
    foreach ($diRegione($regione) as $r) if (!in_array($r['provincia'], $note, true)) $gruppi[$r['provincia']][] = $r;
    foreach ($gruppi as $pr => $lista)
        $h .= '<div class="aa-oss-provincia"><h3>' . $e($PROVINCE[$pr][0]) . '</h3>' . $elenco($lista) . '</div>';
    return $h;

case 'retribuzione':
    // frase di HR con le cifre degli annunci OSS aperti (campo net_salary del feed, sul portale Arca24 «Salario lordo
    // mensile»): prima quelli della regione, se non ce ne sono quelli di tutte le regioni, se la tabella è vuota il testo
    // &predefinita (Danilo, 30/11)
    $tab = $modx->getOption('table_prefix') . 'aa_oss_offerte';
    $intervallo = function (?string $reg) use ($modx, $tab): ?array {
        $min = null; $max = null;
        try {
            $st = $reg === null ? $modx->prepare("SELECT retribuzione FROM `$tab`") : $modx->prepare("SELECT retribuzione FROM `$tab` WHERE regione = ?");
            if ($st && $st->execute($reg === null ? [] : [$reg])) foreach ($st->fetchAll(\PDO::FETCH_COLUMN) as $v) {
                preg_match_all('/\d{1,2}[.\s]?\d{3}|\d{3,5}/', (string) $v, $m);
                $n = array_values(array_filter(array_map(fn($x) => (int) preg_replace('/\D/', '', $x), $m[0]), fn($x) => $x >= 300 && $x <= 20000));
                if (!$n) continue;
                $min = $min === null ? min($n) : min($min, min($n));
                $max = $max === null ? max($n) : max($max, max($n));
            }
        } catch (\Throwable $x) { $modx->log(1, '[aaLavoraConNoi] retribuzione: ' . $x->getMessage()); }
        return $min === null ? null : [$min, $max];
    };
    $r = $intervallo($regione) ?? $intervallo(null);
    if ($r === null) return (string) ($predefinita ?? '');
    $eur = fn($x) => '<strong>€&nbsp;' . number_format($x, 0, ',', '.') . '</strong>';
    return 'La retribuzione lorda mensile prevista per la posizione di Operatore Socio Sanitario è indicativamente '
        . ($r[0] === $r[1] ? 'di ' . $eur($r[0]) : 'compresa tra ' . $eur($r[0]) . ' e ' . $eur($r[1]))
        . ", in base all'inquadramento previsto dal CCNL e all'esperienza maturata.";

case 'regione':
    $conta = [];
    foreach ($diRegione($regione) as $r) $conta[$r['provincia']] = ($conta[$r['provincia']] ?? 0) + 1;
    uksort($conta, fn($a, $b) => ($conta[$b] <=> $conta[$a]) ?: strcmp($PROVINCE[$a][0], $PROVINCE[$b][0]));
    $prov = implode(', ', array_map(fn($s) => $PROVINCE[$s][0], array_keys($conta)));
    $alias = trim((string) ($alias ?? ''), '/');
    $n = 0;
    try {
        $st = $modx->prepare('SELECT COUNT(*) FROM `' . $modx->getOption('table_prefix') . 'aa_oss_offerte` WHERE regione = ?');
        if ($st && $st->execute([$regione])) $n = (int) $st->fetchColumn();
    } catch (\Throwable $x) { $n = 0; }
    return '<li><a href="/' . $e($alias) . '">' . $e($regione) . '</a>'
        . ($n > 0 ? ' <span class="aa-lcn-regione-offerte">' . ($n === 1 ? '1 offerta aperta' : $n . ' offerte aperte') . '</span>' : '')
        . ($prov !== '' ? '<span class="aa-lcn-regione-province">' . $e($prov) . '</span>' : '') . '</li>';

case 'mappa':
    $lista = array_values(array_filter($diRegione($regione), fn($r) => $r['lat'] !== '' && $r['lng'] !== ''));
    if (!$lista) return '';
    $form = (string) ($form ?? '#contatti');
    $titolo = (string) ($titolo ?? ('Esplora le residenze Anni Azzurri ' . $regione));
    $lat = array_map(fn($r) => (float) $r['lat'], $lista);
    $lng = array_map(fn($r) => (float) $r['lng'], $lista);
    $span = max(max($lat) - min($lat), (max($lng) - min($lng)) * 0.7);
    $zoom = $span < 0.05 ? 12 : ($span < 0.4 ? 10 : ($span < 1.2 ? 9 : ($span < 2.5 ? 8 : 7)));
    $dati = [
        'formUrl' => $form,
        'center'  => ['lat' => round((min($lat) + max($lat)) / 2, 5), 'lng' => round((min($lng) + max($lng)) / 2, 5)],
        'zoom'    => $zoom,
        'markers' => array_map(fn($r) => [
            'name' => $r['nome'],
            'address' => trim($r['via'] . ' - ' . trim($r['cap'] . ' ' . $r['comune'])) . ' (' . $r['provincia'] . ')',
            'lat' => (string) $r['lat'], 'lng' => (string) $r['lng'],
        ], $lista),
    ];
    return '<section class="map-section" id="mappa-residenze">'
        . '<div class="map-header"><h2>' . $e($titolo) . '</h2><p>Seleziona la provincia più vicina a te</p></div>'
        . '<div class="province-filter" id="provinceFilter"></div>'
        . '<div class="map-layout"><div id="map"></div><div class="residences-list" id="residencesList"></div></div>'
        . '<p class="count-badge" id="countBadge"></p></section>'
        . '<script>var MAPPA_OSS = ' . json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ';</script>';

case 'offerte':
    $form = (string) ($form ?? '#contatti');
    $tab = $modx->getOption('table_prefix') . 'aa_oss_offerte';
    $righe = [];
    try {
        $st = $modx->prepare("SELECT titolo, citta, url, data_pubblicazione FROM `$tab` WHERE regione = ? ORDER BY data_pubblicazione DESC, citta");
        if ($st && $st->execute([$regione])) $righe = $st->fetchAll(\PDO::FETCH_ASSOC);
    } catch (\Throwable $x) { $modx->log(1, '[aaLavoraConNoi] offerte: ' . $x->getMessage()); }
    $prep = (string) ($prep ?? 'in');
    if (!$righe) {
        return '<div class="aa-oss-offerte-vuoto"><p>In questo momento non ci sono offerte OSS aperte ' . $e($prep . ' ' . $regione)
            . ': le posizioni si aprono nel corso dell\'anno. Puoi candidarti comunque compilando il <a href="' . $e($form)
            . '">modulo di candidatura</a>: ti contatteremo quando si apre una posizione nella tua zona.</p></div>';
    }
    $h = '<p class="aa-oss-offerte-conteggio">' . (count($righe) === 1 ? '1 offerta aperta' : count($righe) . ' offerte aperte') . ' ' . $e($prep . ' ' . $regione) . '</p><ul class="aa-oss-offerte">';
    foreach ($righe as $r) {
        $data = $r['data_pubblicazione'] ? date('d/m/Y', strtotime((string) $r['data_pubblicazione'])) : '';
        $h .= '<li><a href="' . $e($r['url']) . '" target="_blank" rel="noopener">' . $e(trim(str_replace('_', ' ', (string) $r['titolo'])))
            . '</a><span class="aa-oss-comune">' . $e($comune((string) $r['citta'])) . '</span>'
            . ($data ? '<span class="aa-oss-data">Pubblicata il ' . $e($data) . '</span>' : '') . '</li>';
    }
    return $h . '</ul>';
}
return '';
