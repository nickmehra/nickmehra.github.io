<?php
require __DIR__.'/lib.php'; need_key(); $c=cfg(); $f=$_GET['f']??''; $i=is_string($f)?($c['files'][$f]??null):null;
if(!$i){ http_response_code(404); exit; }
if(is_closed()&&$f!=='logo.png'){ http_response_code(410); exit; }
if(!empty($i['lock'])&&!full()){ http_response_code(403); exit; }   // not paid yet
@set_time_limit(0); while(ob_get_level()) ob_end_clean();
$n=$i['size']; $s=0; $e=$n-1;
header('Content-Type: '.['jpg'=>'image/jpeg','png'=>'image/png','mp4'=>'video/mp4'][pathinfo($f,PATHINFO_EXTENSION)]); header('Accept-Ranges: bytes');
header('Content-Disposition: '.(isset($_GET['dl'])?'attachment':'inline').'; filename="'.$i['name'].'"');
if(isset($_SERVER['HTTP_RANGE'])&&preg_match('/^bytes=(\d*)-(\d*)$/D',$_SERVER['HTTP_RANGE'],$m)&&($m[1]!==''||$m[2]!=='')){
  if($m[1]==='') $s=max(0,$n-(int)$m[2]); else { $s=(int)$m[1]; if($m[2]!=='') $e=min((int)$m[2],$n-1); }
  if($s>$e){ http_response_code(416); header("Content-Range: bytes */$n"); exit; }
  http_response_code(206); header("Content-Range: bytes $s-$e/$n"); }
header('Content-Length: '.($e-$s+1)); if($_SERVER['REQUEST_METHOD']!=='HEAD') send_part($f,$s,$e);
