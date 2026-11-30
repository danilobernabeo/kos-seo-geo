<?php
// Prova del criterio «valore relativo» del plugin PercorsiAssoluti (correzione del 30/11). Uso: php scripts/checks/test-percorsi-assoluti.php
// test del solo criterio $relativo, estratto dal plugin
$src = file_get_contents('' . __DIR__ . '/../../kosgroup/elements/plugins/PercorsiAssoluti.php');
preg_match('~\$relativo = static function.*?\n};~s', $src, $m);
eval($m[0] . ';');
$casi = ['assets/img/x.jpg'=>true,'mailto:a@b.it'=>false,'m&#97;ilto:a@b.it'=>false,'m&#x61;&#105;lto&#58;u@k.com'=>false,
 'h&#116;tps://www.youtube.com/@KOS'=>false,'https:&#x2f;&#47;x'=>false,'tel:+39'=>false,'t&#101;l:+39'=>false,
 'it/centri/x'=>true,'assets/doc/a&amp;b.pdf'=>true,'_x'=>true,'/assets/x'=>false,'#a'=>false,''=>false,'javascript:void(0)'=>false];
$ko=0; foreach ($casi as $v=>$atteso) { $r=$relativo($v); if ($r!==$atteso) { $ko++; echo "KO $v\n"; } }
echo $ko ? "$ko KO\n" : "tutti OK (".count($casi).")\n";
