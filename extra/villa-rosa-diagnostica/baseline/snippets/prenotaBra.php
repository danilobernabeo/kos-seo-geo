<?php
$ch = curl_init('https://app.tuotempo.com/api/v3/tt_kosgroup_portale/activities?include_waiting_times=1&application=MOP');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
$tplChunk = $modx->getOption('tpl', $scriptProperties, '');
$string = curl_exec($ch);
$curl_errno = curl_errno($ch);
$curl_error = curl_error($ch);
curl_close($ch);

if ($curl_errno > 0) {
   echo "cURL Error ($curl_errno): $curl_error\n";
} else {
$arr = json_decode($string,true);
$output = '';
foreach($arr['return']['results'] as $key=>$val){ 
	$output .= $modx->getChunk($tplChunk, $val);
    }
return $output;
}