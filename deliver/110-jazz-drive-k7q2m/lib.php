<?php
function cfg(){ static $c; if(!$c) $c=require __DIR__.'/config.php'; return $c; }
function state_path(){ return __DIR__.'/data/state.json'; }
function state(){ $p=state_path(); if(!is_file($p)) return []; $s=json_decode(@file_get_contents($p),true); return is_array($s)?$s:[]; }
function save_state($s){ $p=state_path(); $f=fopen($p,'c+'); if(!$f) return; flock($f,LOCK_EX); ftruncate($f,0); fwrite($f,json_encode($s)); fflush($f); flock($f,LOCK_UN); fclose($f); }
function closes_at(){ $s=state(); if(empty($s['downloaded_at'])) return null; return $s['downloaded_at']+3600*cfg()['expire_hours_after_download']; }
function is_closed(){ $c=closes_at(); if($c!==null && time()>=$c) return true; return time()>strtotime(cfg()['access_until']); }
function unlocked(){ if(session_status()!==PHP_SESSION_ACTIVE){ session_name('bsd'); session_start(); } return !empty($_SESSION['ok']); }
