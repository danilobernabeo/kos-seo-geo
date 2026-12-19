<?php
$ist = $modx->resource->getTVValue('istanzaPortale');
//$flt = $modx->resource->getTVValue('branca');
$flt = $input;
$fltrimdash = str_replace('-', '', $flt);
$fltrimbrackets = preg_replace("/\([^)]+\)/","",$fltrimdash);
$fltrimmed = str_replace(' ', '', $fltrimbrackets);
$strfltrimmed = strtolower($fltrimmed);
$ch = curl_init('https://app.tuotempo.com/api/v3/tt_kosgroup_portale/activities?areaid=sc159b65735c3969@tt_kosgroup_villarosa');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_FORBID_REUSE, 1);
curl_setopt($ch, CURLOPT_FRESH_CONNECT, 1);
// $tplChunk = $modx->getOption('tpl', $scriptProperties, '');
$string = curl_exec($ch);
$curl_errno = curl_errno($ch);
$curl_error = curl_error($ch);
curl_close($ch);

if ($curl_errno > 0) {
   echo "cURL Error ($curl_errno): $curl_error\n";
} else {
$arr = json_decode($string,true);

$branca = array();

foreach ($arr['return']['results'] as $value ) {
    $branca[$value['typologyTitle']][] = $value;
}

//echo '<pre>';
//print_r($branca);
//print_r(array_keys($branca));
//$keys = array_search($flt, array_keys($branca));
//echo $keys;
//print_r(array_slice($branca, $keys,1));
//echo '</pre>';

echo '<div class="accordion" id="accordion">';
foreach ($branca as $key => $value) {
    $trimdash = str_replace('-', '', $key);
    $trimbrackets = preg_replace("/\([^)]+\)/","",$trimdash);
    $trimmed = str_replace(' ', '', $trimbrackets);
    $strtrimmed = strtolower($trimmed);
    if($strtrimmed == $strfltrimmed) {
	    echo '<div class="card card-default"><div class="card-header"><h4 class="card-title m-0"><a class="accordion-toggle" data-toggle="collapse" data-parent="#accordion" href="#';
	    echo $trimmed;
	    echo '"><i class="fas fa-indent"></i> ';
	    $conta = count($value);
	    echo ucwords(strtolower($key));
	    echo ' <span class="text-1 text-tertiary">(' . $conta. ' prestazioni)</span>';
	    echo '</a></h4></div>';
	    echo '<div id="' . $trimmed . '" class="collapse"><div class="card-body p-0"><input class="form-control text-2 m-2" type="text" id="' . $trimmed . 'Input" onkeyup="' . $trimmed . 'Function()" placeholder="Cerca una prestazione di ' . $key . '" title="Cerca una prestazione">';
	    echo '<table id="' . $trimmed . '" class="table table-striped mt-0"><thead><tr><th class="text-left text-2 align-middle text-nowrap">Prestazione</th><th></th></tr></thead><tbody>';
	    foreach($value as $key2 => $value2){
	        echo '<tr><td class="align-middle text-2" style="width:80%">';
	        echo strtoupper($value2['activityTitle']);
	        echo '</td>';
	        echo '<td class="text-center align-middle font-weight-light text-2" style="width:20%">';
	        if ($value2['isHidden'] == 1) {
	            echo '<a class="btn btn-xlg btn-modern btn-block btn-tertiary font-weight-semibold line-height-1 text-1 xd-none d-md-inline-block py-3" href="tel:+39059306335"><i class="icon-phone"></i> TELEFONA</a>';
	           } 
	        else {
	            echo '<a class="btn btn-xlg btn-modern btn-block btn-primary font-weight-semibold line-height-1 text-1 xd-none d-md-inline-block py-3" href="https://app.tuotempo.com/mop/search_activity.php?dbName=tt_kosgroup_portale&activityid=';
	            echo $value2['activityid'];
	            echo '&areaid=' . $ist;
	            echo '" target="_blank" title="Prenota online"><i class="icon-mouse"></i> PRENOTA</a>';
	        }
	        echo '</td></tr>';
	    	}
		echo '</tbody></table></div></div></div>';
		echo '<script>function ' . $trimmed . 'Function() {  var input, filter, table, tr, td, i, txtValue;  input = document.getElementById("' . $trimmed . 'Input");  filter = input.value.toUpperCase();  table = document.getElementById("' . $trimmed . '");  tr = table.getElementsByTagName("tr"); for (i = 0; i < tr.length; i++) { td = tr[i].getElementsByTagName("td")[0]; if (td) { txtValue = td.textContent || td.innerText; if (txtValue.toUpperCase().indexOf(filter) > -1) { tr[i].style.display = ""; } else {        tr[i].style.display = "none"; } } }}</script>';
			}
		}
	echo '</div>';
}