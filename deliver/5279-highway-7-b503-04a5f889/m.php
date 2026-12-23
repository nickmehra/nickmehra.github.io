<?php
require __DIR__.'/lib.php'; need_key(); if(is_closed()){ http_response_code(410); exit; }
$f=basename($_GET['f']??''); $d=preg_match('/^[a-z0-9_]+\.(jpg|mp4|png)$/',$f)?dec_with(key_bin(),__DIR__.'/media/'.$f.'.bin'):false;
if($d===false){ http_response_code(404); exit; }
$t=['jpg'=>'image/jpeg','mp4'=>'video/mp4','png'=>'image/png'][pathinfo($f,PATHINFO_EXTENSION)];
header('Content-Type: '.$t); header('Cache-Control: private, no-store'); header('Content-Disposition: inline'); header('Accept-Ranges: bytes');
$n=strlen($d); $s=0; $e=$n-1;
if(isset($_SERVER['HTTP_RANGE'])&&preg_match('/bytes=(\d*)-(\d*)/',$_SERVER['HTTP_RANGE'],$m)){ if($m[1]==='' && $m[2]!==''){ $s=max(0,$n-(int)$m[2]); } else { $s=(int)$m[1]; if($m[2]!=='') $e=min((int)$m[2],$n-1); }
  if($s>$e){ http_response_code(416); header("Content-Range: bytes */$n"); exit; } http_response_code(206); header("Content-Range: bytes $s-$e/$n"); }
header('Content-Length: '.($e-$s+1)); echo substr($d,$s,$e-$s+1);
