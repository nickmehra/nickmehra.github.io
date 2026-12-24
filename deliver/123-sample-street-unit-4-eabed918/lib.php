<?php
// Private delivery page. Everything is stored encrypted; the preview key exists only in the client's link,
// and the real files have their own key, which the client gets once the job is paid.
const CH=4194304;
header('X-Robots-Tag: noindex, nofollow, noarchive'); header('Referrer-Policy: no-referrer'); header('Cache-Control: private, no-store'); header('X-Content-Type-Options: nosniff');
function k(){ $q=$_GET['k']??''; return is_string($q)&&preg_match('/^[0-9a-f]{64}$/D',$q)?$q:''; }
function u(){ $q=$_GET['u']??$_COOKIE['bsu']??''; return is_string($q)&&preg_match('/^[0-9a-f]{64}$/D',$q)?$q:''; }
function dec($path,$aad,$k=null){ $k??=k(); $b=$k===''?false:@file_get_contents($path); if($b===false||strlen($b)<28) return false;
  return openssl_decrypt(substr($b,28),'aes-256-gcm',hex2bin($k),OPENSSL_RAW_DATA,substr($b,0,12),substr($b,12,16),$aad); }
function cfg(){ static $c=null; if($c===null){ $d=dec(__DIR__.'/page.bin','page'); $c=$d===false?[]:(json_decode($d,true)?:[]); } return $c; }
function full(){ static $c=null; if($c===null){ $d=dec(__DIR__.'/full.bin','full',u()); $c=$d===false?[]:json_decode($d,true); } return $c; }   // empty until paid
function need_key(){ if(!cfg()){ http_response_code(404); echo 'Not found'; exit; } }
function is_closed(){ return time()>=cfg()['closes_at']; }
function send_part($name,$s,$e){ $key=empty(cfg()['files'][$name]['lock'])?k():u(); for($i=intdiv($s,CH);$i<=intdiv($e,CH);$i++){ $d=dec(__DIR__."/media/$name.$i.bin","$name.$i",$key); if($d===false) exit; $a=max(0,$s-$i*CH); echo substr($d,$a,min(CH,$e-$i*CH+1)-$a); flush(); } }
