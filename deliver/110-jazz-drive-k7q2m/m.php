<?php
// Media for viewing (watermarked). Nothing is served once the page has closed.
require __DIR__.'/lib.php';
if(is_closed()){ http_response_code(410); exit; }
$f=basename($_GET['f']??''); $p=__DIR__.'/media/'.$f;
if($f===''||!is_file($p)){ http_response_code(404); exit; }
$ext=strtolower(pathinfo($p,PATHINFO_EXTENSION)); $t=['jpg'=>'image/jpeg','mp4'=>'video/mp4','png'=>'image/png'][$ext]??'application/octet-stream';
header('Content-Type: '.$t); header('Cache-Control: private, no-store'); header('Content-Disposition: inline'); header('Accept-Ranges: bytes');
$size=filesize($p); $start=0; $end=$size-1;
if(isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/',$_SERVER['HTTP_RANGE'],$m)){
  if($m[1]!=='') $start=(int)$m[1]; if($m[2]!=='') $end=min((int)$m[2],$size-1);
  http_response_code(206); header("Content-Range: bytes $start-$end/$size");
}
header('Content-Length: '.($end-$start+1));
$h=fopen($p,'rb'); fseek($h,$start); $left=$end-$start+1;
while($left>0 && !feof($h)){ $b=fread($h,min(1<<16,$left)); echo $b; $left-=strlen($b); flush(); }
fclose($h);
