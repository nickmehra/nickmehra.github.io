<?php
// All listing photos as one ZIP, made on the fly (stored, not compressed).
require __DIR__.'/lib.php'; need_key(); if(is_closed()){ http_response_code(410); exit; } if(!full()){ http_response_code(403); exit; } $c=cfg(); $L=[]; $n=22;
foreach($c['photos'] as $p){ $i=$c['files'][$p['f']]; $L[]=[$p['f'],$i]; $n+=76+2*strlen($i['name'])+$i['size']; }
@set_time_limit(0); while(ob_get_level()) ob_end_clean();
header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="'.$c['zip_name'].'"'); header('Content-Length: '.$n); if($_SERVER['REQUEST_METHOD']==='HEAD') exit;
$o=0; $cd='';
foreach($L as [$f,$i]){ $z=$i['size']; $m=pack('vvvvvVVVvv',20,0x800,0,$c['dos_time'],$c['dos_date'],$i['crc'],$z,$z,strlen($i['name']),0);
  echo "PK\x03\x04".$m.$i['name']; send_part($f,0,$z-1);
  $cd.="PK\x01\x02".pack('v',20).$m.pack('vvvVV',0,0,0,0,$o).$i['name']; $o+=30+strlen($i['name'])+$z; }
echo $cd."PK\x05\x06".pack('vvvvVVv',0,0,count($L),count($L),strlen($cd),$o,0);
