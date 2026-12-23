<?php
// Private delivery page. Contents are stored encrypted; the key is only in the client's link.
function key_bin(){ static $k=null; if($k!==null) return $k; if(session_status()!==PHP_SESSION_ACTIVE){ session_name('bsd2'); session_start(['cookie_httponly'=>true,'cookie_secure'=>true,'cookie_samesite'=>'Lax']); }
  $q=$_GET['k']??''; if(is_string($q)&&preg_match('/^[0-9a-f]{64}$/',$q)&&dec_with(hex2bin($q),__DIR__.'/page.bin')!==false) $_SESSION['k']=$q;
  $k=isset($_SESSION['k'])?hex2bin($_SESSION['k']):''; session_write_close(); return $k; }
function dec_with($k,$p){ $b=@file_get_contents($p); if($b===false||strlen($b)<28||strlen($k)!==32) return false; return openssl_decrypt(substr($b,28),'aes-256-gcm',$k,OPENSSL_RAW_DATA,substr($b,0,12),substr($b,12,16)); }
function cfg(){ static $c=null; if($c===null){ $d=dec_with(key_bin(),__DIR__.'/page.bin'); $c=$d===false?[]:json_decode($d,true); } return $c; }
function state(){ $p=__DIR__.'/data/state.json'; if(!is_file($p)) return []; $s=json_decode(@file_get_contents($p),true); return is_array($s)?$s:[]; }
function save_state($s){ $f=fopen(__DIR__.'/data/state.json','c+'); if(!$f) return false; flock($f,LOCK_EX); ftruncate($f,0); fwrite($f,json_encode($s)); fflush($f); flock($f,LOCK_UN); fclose($f); return true; }
function closes_at(){ $s=state(); return empty($s['downloaded_at'])?null:$s['downloaded_at']+3600*cfg()['expire_hours_after_download']; }
function is_closed(){ $c=closes_at(); return ($c!==null&&time()>=$c)||time()>strtotime(cfg()['access_until']); }
function need_key(){ if(!cfg()){ http_response_code(404); header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store'); echo 'Not found'; exit; } }
