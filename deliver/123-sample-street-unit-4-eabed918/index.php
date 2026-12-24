<?php require __DIR__.'/lib.php'; need_key(); $c=cfg(); $h='htmlspecialchars'; $k=k(); $closed=is_closed(); $go=in_array($_GET['go']??'',['photos','reels','all'],true)?'&go='.$_GET['go']:'';
if(isset($_GET['u'])&&!$closed&&full()){ setcookie('bsu',u(),['expires'=>$c['closes_at'],'path'=>rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']); header('Location: ?k='.$k.$go,true,303); exit; }
$x=full(); $open=(bool)$x; $all=$x['all']??null; $print=$x['print']??null; $pay=$c['pay']; ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive"><meta name="color-scheme" content="light only">
<title><?=$h($c['title'])?> · BlackSheep Digital Works</title><style>
*{box-sizing:border-box}html{-webkit-text-size-adjust:100%;scroll-behavior:smooth}body{margin:0;background:#fff;color:#1b1a1c;font:400 17px/1.5 system-ui,-apple-system,"Segoe UI",Arial,sans-serif;padding-bottom:130px}
.logo{background:#0d0d0f;text-align:center;padding:16px}.logo img{width:210px;max-width:60%;display:block;margin:auto}
main{max-width:1180px;margin:0 auto;padding:24px 18px}h1{font:600 34px/1.15 Georgia,serif;margin:0 0 6px}h2{font:600 27px/1.2 Georgia,serif;margin:44px 0 10px}p{margin:0 0 14px}
nav a{color:#8e1426;font-weight:700;margin-right:22px;display:inline-block;padding:8px 0}
.btn{display:block;width:100%;max-width:520px;background:#a3152b;color:#fff;border:2px solid #a3152b;border-radius:12px;padding:15px 12px;text-align:center;font:700 20px/1.2 system-ui,-apple-system,"Segoe UI",Arial,sans-serif;text-decoration:none;cursor:pointer;margin:0 0 12px}
.btn small{display:block;font-weight:500;font-size:14px;margin-top:4px}.btn.l{background:#fff;color:#8e1426}.btn:focus-visible,.g button:focus-visible,a:focus-visible{outline:3px solid #1b5fbf;outline-offset:2px}
.g{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:10px;margin-top:12px}.g button{border:0;padding:0;background:none;cursor:zoom-in;display:block}.g img{width:100%;aspect-ratio:3/2;object-fit:cover;border-radius:8px;display:block;background:#eee}
.v{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,340px));gap:24px}.v video,.v img{width:100%;object-fit:cover;aspect-ratio:9/16;background:#000;border-radius:10px;display:block;margin-bottom:10px}.v p{margin:0 0 8px;font-weight:600}
.note{border-top:1px solid #dcd8d1;margin-top:44px;padding-top:18px;font-size:16px}.note a{color:#8e1426}
.stick{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid #d5d1ca;padding:12px 18px calc(12px + env(safe-area-inset-bottom));z-index:5}.stick .btn{margin:0 auto}.msg{max-width:520px;margin:0 auto;text-align:center;font-size:15px}.msg:not(:empty){padding-bottom:9px}.msg a{color:#8e1426}
#lb{position:fixed;inset:0;background:#0b0b0d;display:none;z-index:20;flex-direction:column;align-items:center;justify-content:center;gap:14px;padding:60px 10px 16px}#lb.on{display:flex}#lb img{max-width:100%;max-height:calc(100% - 130px);object-fit:contain}#lb p{color:#fff;margin:0}
#lb .x,#lb .n{position:absolute;background:rgba(0,0,0,.55);color:#fff;border:0;width:52px;height:52px;border-radius:50%;font:400 32px/1 system-ui;cursor:pointer}#lb .x{top:8px;right:10px}#lb .n{top:42%}#lb .btn{max-width:340px;margin:0}
@media(max-width:620px){.g{grid-template-columns:1fr 1fr;gap:6px}h1{font-size:29px}}
</style></head><body>
<div class="logo"><img src="m.php?k=<?=$k?>&amp;f=logo.png" alt="BlackSheep Digital Works"></div>
<main><h1><?=$h($c['title'])?></h1>
<?php if($closed){ ?><p>This private page has closed. Need your files again? Reply to our email, or call <a href="tel:+19059950970">905-995-0970</a> and we’ll send a new link.</p></main></body></html><?php exit; } ?>
<?php if($open){ ?><p><?=count($c['photos'])?> photos. Tap one to see it full size.</p><?php }else{ ?><p><b>These are previews.</b> Your downloads open on this page as soon as you’ve paid. The BlackSheep mark is only on the previews, not on your files.</p><?php } ?>
<nav><?php if($c['reels']){ ?><a href="#reels">Reels</a><?php } if($print){ ?><a href="#more">Print sizes</a><?php } if($all){ ?><a href="#more">Everything</a><?php } ?></nav>
<div class="g" id="photos"></div>
<?php if($c['reels']){ ?><h2 id="reels">Social reels</h2><p>For Instagram, TikTok and Facebook.<?php if($c['staged']){ ?> Please write “Photos are virtually staged” in the caption of every post.<?php } ?></p><div class="v">
<?php foreach($c['reels'] as $r){ ?><div><p><?=$h($r['t'])?></p><?php if(!$open){ ?><img src="m.php?k=<?=$k?>&amp;f=<?=$r['w']?>" alt="Preview of the reel"></div><?php continue; } ?><video controls playsinline preload="none" poster="m.php?k=<?=$k?>&amp;f=<?=$r['p']?>" src="m.php?k=<?=$k?>&amp;f=<?=$r['f']?>"></video><button class="btn reel" data-f="<?=$r['f']?>">SAVE THIS REEL<small><?=round($c['files'][$r['f']]['size']/1e6)?> MB</small></button><div class="msg" aria-live="polite"></div></div><?php } ?></div><?php } ?>
<?php if($all||$print){ ?><h2 id="more">Print sizes and everything</h2>
<?php if($print){ ?><a class="btn l big" href="<?=$h($print['url'])?>">PRINT SIZES<small>Full resolution · <?=$print['mb']?> MB</small></a><?php } if($all){ ?><a class="btn l big" id="all" href="<?=$h($all['url'])?>">EVERYTHING<small>Best on a computer · <?=$all['mb']?> MB</small></a><?php } ?><div class="msg" id="bigmsg" aria-live="polite" style="margin:0;text-align:left"></div><?php } ?>
<div class="note"><?php if(!$open&&$c['etransfer']){ ?><p><b>Prefer Interac e-Transfer?</b> <?=$h($c['etransfer'])?> We’ll email you a link that opens your downloads when it arrives.</p><?php } if($c['staged']){ ?><p>Photos marked “Virtually staged” must keep that label wherever they are published.</p><?php } ?><p>This page is open until <b><?=$h($c['closes_text'])?></b>. You can come back<?=$open?' and save again':''?> until then.</p><p><b>Trouble saving?</b> Reply to our email, or call <a href="tel:+19059950970">905-995-0970</a>.</p></div></main>
<div class="stick"><div class="msg" id="msg" aria-live="polite"></div><?php if(!$open){ if($pay){ ?><a class="btn" id="pay" href="<?=$h($pay['url'])?>"><?=$h($pay['label'])?><small><?=$h($pay['sub'])?></small></a><?php }else{ ?><p class="msg"><b>Your downloads open here once your payment arrives.</b></p><?php } } ?><button class="btn" id="save"<?=$open?'':' style="display:none"'?>>SAVE ALL PHOTOS<small></small></button></div>
<div id="lb" role="dialog" aria-modal="true" aria-label="Photo"><button class="x" aria-label="Close">×</button><button class="n" style="left:8px" aria-label="Previous photo">‹</button><button class="n" style="right:8px" aria-label="Next photo">›</button><img alt=""><p></p><button class="btn" id="one"<?=$open?'':' style="display:none"'?>>SAVE THIS PHOTO</button></div>
<script>
const OPEN=<?=$open?'true':'false'?>,K=<?=json_encode($k)?>,P=<?=json_encode(array_map(fn($p)=>$p+['name'=>$c['files'][$p['f']]['name']],$c['photos']),JSON_HEX_TAG)?>,ZIP=<?=json_encode($c['zip_name'],JSON_HEX_TAG)?>,MB=<?=(int)$c['photos_mb']?>;
const $=s=>document.querySelector(s),U=f=>`m.php?k=${K}&f=${f}`,ua=navigator.userAgent,N=P.length;
const ios=/iPhone|iPad|iPod/.test(ua)||(/Macintosh/.test(ua)&&navigator.maxTouchPoints>1),android=/Android/.test(ua);
const canShare=(()=>{try{return !!navigator.canShare&&navigator.canShare({files:[new File(['x'],'x.jpg',{type:'image/jpeg'})]})}catch(e){return false}})();
const zipLink=`<a href="zip.php?k=${K}">Download them as one ZIP file</a>`;
const label=(b,t,s)=>{b.firstChild.nodeValue=t;b.querySelector('small').textContent=s||''};
const grab=href=>{const a=document.createElement('a');a.href=href;a.download='';document.body.appendChild(a);a.click();a.remove()};
P.forEach((p,i)=>{const b=document.createElement('button');b.setAttribute('aria-label','Open photo '+(i+1)+', '+p.r);b.innerHTML=`<img loading="lazy" alt="" src="${U(OPEN?p.t:p.w)}">`;b.onclick=()=>show(i);$('#photos').appendChild(b)});

// iPhone and iPad: the photos are fetched first, then the phone's own "Save Images" sheet opens. It only opens straight from a tap.
const save=$('#save'),msg=$('#msg');let files=null,loading=null,got=0,wanted=false;
async function file(f,name,type,tick){const r=await fetch(U(f));if(!r.ok)throw Error(r.status);const b=await r.blob();tick&&tick();return new File([b],name,{type})}
function load(){return loading||(loading=(async()=>{const out=Array(N);let i=0;
  const run=async()=>{while(i<N){const k=i++;for(let t=0;;t++){try{out[k]=await file(P[k].f,P[k].name,'image/jpeg');break}catch(e){if(t>1)throw e}}got++;if(wanted)label(save,'GETTING YOUR PHOTOS READY',got+' of '+N)}};
  await Promise.all([run(),run(),run(),run()]);files=out;if(wanted){label(save,'READY. TAP TO SAVE','Then choose Save '+N+' Images');msg.textContent=''}})().catch(()=>{loading=null;got=0;if(wanted){wanted=false;idle();msg.innerHTML='The connection dropped. Tap again, or '+zipLink+'.'}}))}
async function sheet(list,out,done){try{await navigator.share({files:list});out.textContent=done}catch(e){if(e.name!=='AbortError')out.innerHTML='Your phone didn’t open the save screen. '+zipLink+' instead.'}}
const mode=ios&&canShare?'share':android?'each':'zip';
function idle(){label(save,'SAVE ALL PHOTOS',mode==='share'?'Then choose Save '+N+' Images':mode==='each'?N+' photos · '+MB+' MB':N+' photos in one ZIP file · '+MB+' MB')}
idle();if(OPEN&&mode==='share')load();
save.onclick=async()=>{
  if(mode==='share'){if(!files){wanted=true;label(save,'GETTING YOUR PHOTOS READY',got+' of '+N);load();return}
    await sheet(files,msg,'Done. Look in your Photos app.');wanted=false;idle();return}
  if(mode==='each'){save.disabled=true;msg.textContent='If your phone asks about multiple downloads, tap Allow.';
    for(let i=0;i<N;i++){label(save,'SAVING YOUR PHOTOS',(i+1)+' of '+N);grab(U(P[i].f)+'&dl=1');await new Promise(r=>setTimeout(r,700))}
    save.disabled=false;idle();msg.innerHTML='Look in your Gallery, in the Download album. Some missing? '+zipLink+'.';return}
  grab('zip.php?k='+K);msg.innerHTML='Downloading. Look in your <b>Downloads</b> folder for <b></b>';msg.lastChild.textContent=ZIP};

document.querySelectorAll('.reel').forEach(b=>{let f=null,busy=false;const s=b.querySelector('small').textContent,m=b.nextElementSibling;b.onclick=async()=>{
  if(mode!=='share'){grab(U(b.dataset.f)+'&dl=1');m.textContent=android?'Saving. Look in your Gallery, in the Download album.':'Downloading. Look in your Downloads folder.';return}
  if(f){await sheet([f],m,'Done. Look in your Photos app.');return}
  if(busy)return;busy=true;label(b,'GETTING YOUR REEL READY','This can take a minute');
  try{f=await file(b.dataset.f,b.dataset.f,'video/mp4');label(b,'READY. TAP TO SAVE','Then choose Save Video')}catch(e){label(b,'SAVE THIS REEL',s);m.textContent='The connection dropped. Please tap again.'}busy=false}});

document.querySelectorAll('.big').forEach(a=>a.addEventListener('click',()=>{$('#bigmsg').textContent='Your download is starting. Look in your Downloads folder.'}));

const lb=$('#lb'),im=lb.querySelector('img');let cur=0;
function show(i){cur=(i+N)%N;im.src=U(OPEN?P[cur].f:P[cur].w);im.alt=P[cur].r;lb.querySelector('p').textContent=(cur+1)+' of '+N+' · '+P[cur].r;lb.classList.add('on');document.body.style.overflow='hidden'}
function shut(){lb.classList.remove('on');document.body.style.overflow='';$('#photos').children[cur].focus()}
lb.querySelector('.x').onclick=shut;const nav=lb.querySelectorAll('.n');nav[0].onclick=()=>show(cur-1);nav[1].onclick=()=>show(cur+1);
$('#one').onclick=()=>{if(mode==='share'&&files)navigator.share({files:[files[cur]]}).catch(()=>{});else grab(U(P[cur].f)+'&dl=1')};
document.addEventListener('keydown',e=>{if(!lb.classList.contains('on'))return;if(e.key==='Escape')shut();if(e.key==='ArrowRight')show(cur+1);if(e.key==='ArrowLeft')show(cur-1)});
let x0=null;lb.addEventListener('touchstart',e=>{x0=e.touches.length===1?e.touches[0].clientX:null},{passive:true});lb.addEventListener('touchend',e=>{if(x0===null)return;const d=e.changedTouches[0].clientX-x0;if(Math.abs(d)>50)show(cur+(d<0?1:-1));x0=null});

// The email's buttons open the right part of this page.
const go=new URLSearchParams(location.search).get('go');
if(go==='reels'&&$('#reels'))$('#reels').scrollIntoView();
if(go==='all'&&$('#all')){$('#more').scrollIntoView();if(!ios&&!android)$('#all').click()}
</script></body></html>
