<?php
// getMediciStrutturaOrdered — medici della struttura corrente (TV idSedeLavoro) nella scheda, in ordine di cognome.
// Versione del 1/12/2026 (consuntivo, come KOS 2): stesso HTML al byte della versione in baseline, ma con le TV
// `idSedeLavoro`, `ruolo` e `infoImage` di tutti i medici lette in una sola query, invece di 2-3 letture per medico
// (circa 170 medici, circa 250 istruzioni SQL a ogni scheda dopo uno svuotamento della cache).
// Dove il valore grezzo non basta (TV immagine o file, resa non predefinita, binding @...), torna a getTVValue.
// Confronto al byte con la baseline: scripts/checks/confronta-tag.php (dipende dalla pagina corrente).
$currentPageId = $modx->resource->get('id');

// Schema dei link uguale a [[~id]] (impostazione link_tag_scheme, oggi "abs": /it/...)
$scheme = $modx->getOption('link_tag_scheme');

$clsRes = class_exists('\MODX\Revolution\modResource') ? \MODX\Revolution\modResource::class : 'modResource';
$clsTv  = class_exists('\MODX\Revolution\modTemplateVar') ? \MODX\Revolution\modTemplateVar::class : 'modTemplateVar';
$clsTvr = class_exists('\MODX\Revolution\modTemplateVarResource') ? \MODX\Revolution\modTemplateVarResource::class : 'modTemplateVarResource';
$tabRes = $modx->getTableName($clsRes);

// Medici: id e titolo (stesso filtro e stesso ordine di partenza di getCollection)
$righe = array();
$st = $modx->prepare("SELECT `id`, `pagetitle` FROM $tabRes WHERE `parent` = 280 AND `published` = 1 AND `deleted` = 0 ORDER BY `id`");
if ($st && $st->execute()) $righe = $st->fetchAll(PDO::FETCH_ASSOC);

// TV: definizione e valori di tutti i medici in una query
$tvDef = array();
$st = $modx->prepare("SELECT `id`, `name`, `type`, `default_text`, `display` FROM " . $modx->getTableName($clsTv) . " WHERE `name` IN ('idSedeLavoro', 'ruolo', 'infoImage')");
if ($st && $st->execute()) {
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $t) {
        $grezzo = in_array((string) $t['display'], array('', 'default', 'text'), true) && !in_array((string) $t['type'], array('image', 'file'), true);
        $tvDef[$t['name']] = array((int) $t['id'], (string) $t['default_text'], $grezzo);
    }
}
$valori = array();
if ($righe && $tvDef) {
    $idTv = implode(',', array_map(function ($d) { return (int) $d[0]; }, $tvDef));
    $idMed = implode(',', array_map(function ($r) { return (int) $r['id']; }, $righe));
    $st = $modx->prepare("SELECT `tmplvarid`, `contentid`, `value` FROM " . $modx->getTableName($clsTvr) . " WHERE `tmplvarid` IN ($idTv) AND `contentid` IN ($idMed)");
    if ($st && $st->execute()) foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $v) $valori[(int) $v['tmplvarid']][(int) $v['contentid']] = (string) $v['value'];
}
$valoreTv = function ($nome, $idRisorsa) use ($modx, $clsRes, $tvDef, $valori) {
    if (!isset($tvDef[$nome])) return null;
    list($idTv, $predefinito, $grezzo) = $tvDef[$nome];
    $v = isset($valori[$idTv][$idRisorsa]) ? $valori[$idTv][$idRisorsa] : $predefinito;
    if (!$grezzo || strpos(ltrim($v), '@') === 0) {
        $r = $modx->getObject($clsRes, $idRisorsa);
        return $r ? $r->getTVValue($nome) : null;
    }
    return $v;
};

// Lista dei prefissi comuni nei cognomi italiani
$prefissiCognomi = array('de', 'del', 'della', 'dello', 'dei', 'degli', 'delle', 'da', 'dal', 'dalla', 'dallo', 'dai', 'dagli', 'dalle', 'di', 'lo', 'la', 'li', 'san', 'santa', 'santo');

// Funzione per estrarre correttamente il cognome
// (protetta: anche getMedici la definisce, e due definizioni nella stessa pagina darebbero errore)
if (!function_exists('estraiCognome')) {
function estraiCognome($nome, $prefissiCognomi) {
    $parole = explode(' ', strtolower($nome));
    $numParole = count($parole);
    
    // Se c'è solo una parola, è il cognome
    if ($numParole <= 1) {
        return $nome;
    }
    
    // Controlliamo se la penultima parola è un prefisso
    $indicePenultima = $numParole - 2;
    if ($indicePenultima >= 0 && in_array($parole[$indicePenultima], $prefissiCognomi)) {
        // Se la penultima parola è un prefisso, il cognome inizia da lì
        return $parole[$indicePenultima] . ' ' . $parole[$numParole - 1];
    }
    
    // Altrimenti prendiamo solo l'ultima parola
    return $parole[$numParole - 1];
}
}

// Medici della sede corrente, da ordinare per cognome
$resourceArray = array();
foreach ($righe as $r) {
    $idMedico = (int) $r['id'];
    // Gestione di ID multipli separati da virgola
    $sediLavoro = array_map('trim', explode(',', (string) $valoreTv('idSedeLavoro', $idMedico)));
    // Verifica se l'ID della pagina corrente è tra le sedi di lavoro del medico
    if (!in_array($currentPageId, $sediLavoro)) {
        continue;
    }
    $nomeCompleto = (string) $r['pagetitle'];
    $resourceArray[] = array(
        'id' => $idMedico,
        'cognome' => estraiCognome($nomeCompleto, $prefissiCognomi),
        'nomeCompleto' => $nomeCompleto
    );
}

// Ordina l'array per cognome
usort($resourceArray, function($a, $b) {
    return strcasecmp($a['cognome'], $b['cognome']);
});

// Costruisci l'output
$output = '';
foreach($resourceArray as $item) {
    // Valori delle TV
    $ruolo = $valoreTv('ruolo', $item['id']);
    $infoImage = $valoreTv('infoImage', $item['id']);
    
    // Usa l'immagine predefinita se infoImage è vuota; percorso sempre assoluto (/assets/...)
    $imageSrc = !empty($infoImage) ? '/' . ltrim($infoImage, '/') : '/assets/img/medico-thumb.svg';
    $pagetitle = $item['nomeCompleto'];
    $link = $modx->makeUrl($item['id'], '', '', $scheme);
    
    $output .= '
    <div class="col-12 col-md-6 equipe-persona">
        <a href="' . $link . '" title="' . htmlspecialchars($pagetitle) . '">
            <img class="equipe-foto" src="' . $imageSrc . '" alt="' . htmlspecialchars($pagetitle) . '">
        </a>
        <div class="equipe-info">
            <span class="equipe-ruolo">
                <a href="' . $link . '" title="' . htmlspecialchars($pagetitle) . '">' . htmlspecialchars($pagetitle) . '</a>
            </span>
            <span class="equipe-nome">' . htmlspecialchars($ruolo) . '</span>
        </div>                                       
    </div>';
}

return $output;
