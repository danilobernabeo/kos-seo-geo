<?php
// getMedici — elenco dei medici (figli della risorsa 280) per /it/chi-siamo/qualita-delle-cure/medici.
// Versione del 1/12/2026 (consuntivo, come KOS 2): stesso HTML al byte della versione in baseline, ma con le TV
// `ruolo` e `idSedeLavoro` lette in una sola query per tutti i medici e le sedi in un'altra, invece di una lettura
// per TV e una per sede per ciascun medico (circa 170 medici: centinaia di query a ogni svuotamento della cache).
// Dove il valore grezzo non basta (TV con resa diversa da quella predefinita, binding @...), torna a getTVValue.
// Confronto al byte con la baseline: scripts/checks/confronta-snippet.php.

// Schema dei link uguale a [[~id]] (impostazione link_tag_scheme, oggi "abs": /it/...)
$scheme = $modx->getOption('link_tag_scheme');

$clsRes = class_exists('\MODX\Revolution\modResource') ? \MODX\Revolution\modResource::class : 'modResource';
$clsTv  = class_exists('\MODX\Revolution\modTemplateVar') ? \MODX\Revolution\modTemplateVar::class : 'modTemplateVar';
$clsTvr = class_exists('\MODX\Revolution\modTemplateVarResource') ? \MODX\Revolution\modTemplateVarResource::class : 'modTemplateVarResource';
$tabRes = $modx->getTableName($clsRes);
$tabTv  = $modx->getTableName($clsTv);
$tabTvr = $modx->getTableName($clsTvr);

// Medici: id e titolo (stesso filtro e stesso ordine di partenza di getCollection)
$righe = array();
$st = $modx->prepare("SELECT `id`, `pagetitle` FROM $tabRes WHERE `parent` = 280 AND `published` = 1 AND `deleted` = 0 ORDER BY `id`");
if ($st && $st->execute()) $righe = $st->fetchAll(PDO::FETCH_ASSOC);

// TV ruolo e idSedeLavoro: definizione, poi tutti i valori dei medici in una query
$tvDef = array();   // nome => [id, default_text, grezzo utilizzabile]
$st = $modx->prepare("SELECT `id`, `name`, `type`, `default_text`, `display` FROM $tabTv WHERE `name` IN ('ruolo', 'idSedeLavoro')");
if ($st && $st->execute()) {
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $t) {
        $grezzo = in_array((string) $t['display'], array('', 'default', 'text'), true) && !in_array((string) $t['type'], array('image', 'file'), true);
        $tvDef[$t['name']] = array((int) $t['id'], (string) $t['default_text'], $grezzo);
    }
}
$valori = array();  // id TV => id medico => valore
if ($righe && $tvDef) {
    $idTv = implode(',', array_map(function ($d) { return (int) $d[0]; }, $tvDef));
    $idMed = implode(',', array_map(function ($r) { return (int) $r['id']; }, $righe));
    $st = $modx->prepare("SELECT `tmplvarid`, `contentid`, `value` FROM $tabTvr WHERE `tmplvarid` IN ($idTv) AND `contentid` IN ($idMed)");
    if ($st && $st->execute()) {
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $v) $valori[(int) $v['tmplvarid']][(int) $v['contentid']] = (string) $v['value'];
    }
}
// Valore come getTVValue: valore della risorsa o predefinito; altrimenti (resa o binding particolari) getTVValue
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
// (protetta: anche getMediciStrutturaOrdered la definisce, e due definizioni nella stessa pagina darebbero errore)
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

// Array da ordinare per cognome
$resourceArray = array();
foreach ($righe as $r) {
    $resourceArray[] = array(
        'id' => (int) $r['id'],
        'pagetitle' => (string) $r['pagetitle'],
        'cognome' => estraiCognome((string) $r['pagetitle'], $prefissiCognomi)
    );
}

// Ordina l'array per cognome
usort($resourceArray, function($a, $b) {
    return strcasecmp($a['cognome'], $b['cognome']);
});

// Sedi citate dai medici: id, titolo e genitore in una query
$sedi = array();
$idSedi = array();
foreach ($resourceArray as $item) {
    $s = $valoreTv('idSedeLavoro', $item['id']);
    foreach (explode(',', (string) $s) as $x) {
        $x = trim($x);
        if ($x !== '' && ctype_digit($x)) $idSedi[(int) $x] = true;
    }
}
if ($idSedi) {
    $st = $modx->prepare("SELECT `id`, `pagetitle`, `parent` FROM $tabRes WHERE `id` IN (" . implode(',', array_keys($idSedi)) . ")");
    if ($st && $st->execute()) foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $s) $sedi[(int) $s['id']] = $s;
}

// Calcola il numero totale di professionisti
$totalMedici = count($resourceArray);

// Container principale
echo '<div class="box-dettaglio-content">';
echo '<div class="col box-dettaglio-txt">';
echo '<h3>I nostri medici <small>(' . $totalMedici . ' professionisti)</small></h3>';
echo '</div>';
echo '<div class="col-12 d-flex align-items-center mb-4">
		<label for="mediciInput" class="me-2 mb-0">Cerca:</label>
		<input class="form-control mb-0" 
		type="text" id="mediciInput" 
		name="mediciInput"
		onkeyup="mediciFunction()" 
		placeholder="Cerca un medico, specializzazione o un centro" 
		title="Cerca un medico">
	</div>';
echo '<div class="row" id="mediciGrid">';

foreach($resourceArray as $item) {
    // Valori delle TV
    $ruolo = $valoreTv('ruolo', $item['id']);
    $idSedeLavoro = $valoreTv('idSedeLavoro', $item['id']);

    // Gestione dei campi vuoti e conversione nome in maiuscolo
    $name = !empty($item['pagetitle']) ? mb_strtoupper($item['pagetitle']) : '-';
    $notes = !empty($ruolo) ? $ruolo : '-';

    echo '<div class="col-12 col-md-6 equipe-persona searchable">';
    echo '<img class="equipe-foto" src="/assets/img/medico-thumb.svg" alt="' . htmlspecialchars($name) . '">';
    echo '<div class="equipe-info">';
    echo '<span class="equipe-ruolo"><a href="' . $modx->makeUrl($item['id'], '', '', $scheme) . '">' . htmlspecialchars($name) . '</a></span>';
    echo '<span class="equipe-nome">' . htmlspecialchars($notes) . '</span>';

    // Gestione sedi di lavoro multiple
    if(!empty($idSedeLavoro)) {
        $sediIds = array_map('trim', explode(',', $idSedeLavoro));

        foreach($sediIds as $sedeId) {
            if ($sedeId === '' || !ctype_digit($sedeId) || !isset($sedi[(int) $sedeId])) continue;
            $sede = $sedi[(int) $sedeId];
            // Solo le strutture figlie della risorsa 167 (o la 167 stessa)
            if ((int) $sede['parent'] == 167 || (int) $sede['id'] == 167) {
                echo '<span class="equipe-ruolo mb-1"><a href="' . $modx->makeUrl($sedeId, '', '', $scheme) . '">' . htmlspecialchars($sede['pagetitle']) . '</a></span>';
            }
        }
    }

    echo '</div>';
    echo '</div>';
}

echo '</div>'; // Chiude row

// Script per la ricerca (invariato)
echo '<script>
function mediciFunction() {
    var input = document.getElementById("mediciInput");
    var filter = input.value.toUpperCase();
    var items = document.getElementsByClassName("equipe-persona");
    
    for (var i = 0; i < items.length; i++) {
        var info = items[i].getElementsByClassName("equipe-info")[0];
        var txtValue = info.textContent || info.innerText;
        
        if (txtValue.toUpperCase().indexOf(filter) > -1) {
            items[i].style.display = "";
        } else {
            items[i].style.display = "none";
        }
    }
}
</script>';
echo '</div>'; // Chiude box-dettaglio-content
