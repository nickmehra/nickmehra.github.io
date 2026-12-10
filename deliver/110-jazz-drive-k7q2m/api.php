<?php
require __DIR__.'/lib.php';
header('Content-Type: application/json'); header('Cache-Control: no-store');
$a=$_GET['a']??'';
if(is_closed()){ echo json_encode(['closed'=>true]); exit; }
if($a==='state'){ unlocked(); $c=closes_at(); echo json_encode(['ok'=>!empty($_SESSION['ok']),'closes_at'=>$c]); exit; }
if($a==='unlock' && $_SERVER['REQUEST_METHOD']==='POST'){
  unlocked(); $s=state(); $now=time();
  $s['tries']=array_values(array_filter($s['tries']??[],fn($t)=>$t>$now-900));
  if(count($s['tries'])>=8){ save_state($s); echo json_encode(['ok'=>false,'msg'=>'Too many tries. Please wait 15 minutes or contact us.']); exit; }
  $code=(string)(json_decode(file_get_contents('php://input'),true)['code']??'');
  if(hash_equals(cfg()['code_hash'],hash('sha256',cfg()['code_salt'].$code))){ $_SESSION['ok']=1; save_state($s); echo json_encode(['ok'=>true]); }
  else { $s['tries'][]=$now; save_state($s); echo json_encode(['ok'=>false,'msg'=>'That code is not right. It is provided by BlackSheep Digital Works once payment is received.']); }
  exit;
}
if($a==='package'){ // full package: start the 24 hour clock, then hand over the link
  if(!unlocked()){ http_response_code(403); echo json_encode(['ok'=>false]); exit; }
  $s=state(); if(empty($s['downloaded_at'])){ $s['downloaded_at']=time(); save_state($s); }
  echo json_encode(['ok'=>true,'url'=>cfg()['package_url'],'closes_at'=>closes_at()]); exit;
}
if($a==='selected'){ // a few photos for a quick post: zip of the MLS-size files, no watermark
  if(!unlocked()){ http_response_code(403); exit; }
  $ids=array_slice(array_filter(explode(',',$_GET['ids']??''),'ctype_digit'),0,80);
  $files=[]; foreach(glob(__DIR__.'/dl/*.jpg') as $f){ $n=(int)substr(basename($f),0,2); if(in_array((string)$n,$ids,true)||in_array(sprintf('%02d',$n),$ids,true)) $files[]=$f; }
  if(!$files){ http_response_code(404); exit; }
  $tmp=tempnam(sys_get_temp_dir(),'bs'); $z=new ZipArchive(); $z->open($tmp,ZipArchive::OVERWRITE);
  foreach($files as $f) $z->addFile($f,'110 Jazz Drive - Selected/'.basename($f)); $z->close();
  header_remove('Content-Type'); header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="110 Jazz Drive - Selected Photos.zip"');
  header('Content-Length: '.filesize($tmp)); readfile($tmp); @unlink($tmp); exit;
}
http_response_code(400); echo json_encode(['ok'=>false]);
