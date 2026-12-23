<?php
require __DIR__.'/lib.php'; need_key(); header('Content-Type: application/json'); header('Cache-Control: no-store');
if(is_closed()){ echo json_encode(['closed'=>true]); exit; }
$a=$_GET['a']??'';
if($a==='state'){ echo json_encode(['ok'=>true,'closes_at'=>closes_at(),'writable'=>is_writable(__DIR__.'/data')]); exit; }
if($a==='package'&&$_SERVER['REQUEST_METHOD']==='POST'){ // starts the 24 hour clock, then hands over the link
  $s=state(); if(empty($s['downloaded_at'])){ $s['downloaded_at']=time(); save_state($s); }
  echo json_encode(['ok'=>true,'url'=>cfg()['package_url'],'closes_at'=>closes_at()]); exit; }
http_response_code(400); echo json_encode(['ok'=>false]);
