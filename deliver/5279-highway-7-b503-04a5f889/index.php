<?php require __DIR__.'/lib.php'; need_key(); $c=cfg(); header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: private, no-store');
if(is_closed()){ ?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Delivery closed · BlackSheep Digital Works</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0d0d0f;color:#ece4d6;font:20px/1.6 Georgia,serif;text-align:center;padding:24px}h1{font-weight:500;font-size:42px;margin:0 0 12px}p{color:#96928c;max-width:560px}a{color:#c4a46c}</style></head>
<body><div><h1>This private delivery page has closed</h1><p>The full package for <?=htmlspecialchars($c['title'])?> was downloaded and the 24 hour viewing window has ended. Need anything again? Contact us at <a href="mailto:info@blacksheepdigitalworks.ca">info@blacksheepdigitalworks.ca</a> or 905-995-0970.</p></div></body></html><?php exit; } ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive">
<title><?=htmlspecialchars($c['title'])?> · Private delivery · BlackSheep Digital Works</title>
<style>
:root{--ink:#0d0d0f;--ink2:#16161a;--cream:#ece4d6;--gold:#c4a46c;--grey:#96928c}
*{box-sizing:border-box}html{-webkit-text-size-adjust:100%}
body{margin:0;background:var(--ink);color:var(--cream);font:19px/1.55 Georgia,"Times New Roman",serif;-webkit-user-select:none;user-select:none;-webkit-touch-callout:none}
img,video{-webkit-user-drag:none;user-drag:none;pointer-events:none}
.sans{font-family:system-ui,-apple-system,"Segoe UI",sans-serif}
header{text-align:center;padding:64px 20px 26px}
.mark{width:86px;opacity:.9}
h1{font-weight:500;font-size:clamp(42px,7vw,84px);margin:14px 0 0;letter-spacing:.3px}
.sub{font:600 14px/1 system-ui,sans-serif;letter-spacing:.32em;color:var(--gold);margin-top:16px;text-transform:uppercase}
.rule{width:120px;height:1px;background:var(--gold);margin:26px auto}
.lead{color:var(--grey);max-width:720px;margin:0 auto;padding:0 20px}
.notice{max-width:860px;margin:26px auto 0;border:1px solid rgba(196,164,108,.55);background:rgba(196,164,108,.08);border-radius:12px;padding:16px 20px;font:500 17px/1.5 system-ui,sans-serif;color:var(--cream)}
.notice b{color:var(--gold)}
.actions{display:flex;gap:14px;justify-content:center;flex-wrap:wrap;margin:26px 0 6px;padding:0 16px}
.btn{font:600 17px system-ui,sans-serif;letter-spacing:.04em;border-radius:999px;padding:16px 28px;border:1px solid var(--gold);background:var(--gold);color:#141210;cursor:pointer}
.btn.ghost{background:transparent;color:var(--cream)}
.btn:disabled{opacity:.4;cursor:default}
section{padding:34px 4vw}
h2{font-weight:500;font-size:34px;margin:0 0 18px;text-align:center}
.films{display:grid;grid-template-columns:2fr 1fr;gap:20px;max-width:1300px;margin:0 auto}
.films figure{margin:0}.films video{width:100%;border-radius:10px;background:#000;pointer-events:auto}
figcaption{font:500 15px system-ui,sans-serif;color:var(--grey);margin-top:8px;letter-spacing:.04em}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:20px}
.card{position:relative;border-radius:8px;overflow:hidden;background:var(--ink2);cursor:pointer}
.card img{width:100%;aspect-ratio:3/2;object-fit:cover;display:block}
.card .cap{display:flex;justify-content:space-between;align-items:center;padding:10px 12px;font:500 15px system-ui,sans-serif;color:var(--grey)}
.card .cap span{color:var(--gold);margin-right:8px}
.pick{position:absolute;top:10px;left:10px;width:34px;height:34px;border-radius:50%;border:2px solid var(--cream);background:rgba(13,13,15,.55);display:grid;place-items:center;font:700 18px system-ui;color:var(--ink)}
.card.sel .pick{background:var(--gold);border-color:var(--gold)}
.ba{font:600 12px system-ui,sans-serif;letter-spacing:.14em;color:var(--gold);border:1px solid var(--gold);border-radius:999px;padding:4px 10px}
#bar{position:sticky;bottom:0;display:none;justify-content:center;gap:14px;padding:14px;background:rgba(13,13,15,.94);border-top:1px solid rgba(196,164,108,.35);z-index:5}
#bar.on{display:flex}
.lb{position:fixed;inset:0;background:rgba(6,6,8,.97);display:none;align-items:center;justify-content:center;z-index:20;flex-direction:column}
.lb.on{display:flex}.lb img{max-width:94vw;max-height:80vh}
.lb .x{position:absolute;top:14px;right:22px;font:300 46px system-ui;color:var(--cream);cursor:pointer;background:none;border:0}
.lb .nav{position:absolute;top:50%;transform:translateY(-50%);font:300 54px system-ui;color:var(--cream);background:none;border:0;cursor:pointer;padding:20px}
.lb .prev{left:6px}.lb .next{right:6px}
.lb .t{font:500 17px system-ui,sans-serif;color:var(--grey);margin-top:14px}
.cmp{position:relative;max-width:94vw;max-height:80vh;aspect-ratio:3/2;width:min(94vw,120vh)}
.cmp img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain}
.cmp .after{clip-path:inset(0 0 0 var(--p,50%))}
.cmp input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:ew-resize;pointer-events:auto}
.cmp .line{position:absolute;top:0;bottom:0;left:var(--p,50%);width:2px;background:var(--gold)}
.cmp .tag{position:absolute;top:12px;font:600 13px system-ui;letter-spacing:.14em;background:rgba(13,13,15,.7);padding:6px 10px;border-radius:6px}
.modal{position:fixed;inset:0;background:rgba(6,6,8,.8);display:none;align-items:center;justify-content:center;z-index:30;padding:20px}
.modal.on{display:flex}
.box{background:var(--ink2);border:1px solid rgba(196,164,108,.45);border-radius:16px;max-width:520px;width:100%;padding:30px;text-align:center}
.box h3{font-weight:500;font-size:30px;margin:0 0 10px}
.box p{font:400 17px/1.55 system-ui,sans-serif;color:var(--grey);margin:8px 0}
.box input{width:100%;font:600 24px system-ui;letter-spacing:.2em;text-align:center;padding:14px;border-radius:10px;border:1px solid var(--grey);background:#0b0b0d;color:var(--cream);margin:16px 0 6px;-webkit-user-select:text;user-select:text}
.err{color:#e09a8a!important;min-height:26px}
.box a{color:var(--gold)}
footer{text-align:center;color:var(--grey);font:500 14px system-ui,sans-serif;letter-spacing:.16em;padding:40px 16px 70px}
body.shield main,body.shield section,body.shield header{filter:blur(22px)}
.wm{position:absolute;inset:0;pointer-events:none}
@media(max-width:820px){.films{grid-template-columns:1fr}.grid{grid-template-columns:1fr 1fr;gap:10px}.card .cap{font-size:13px;padding:8px}}
@media print{body{display:none}}
#lbN{max-width:760px;margin:8px auto 0;padding:0 16px;font-size:17px;line-height:1.45;color:#ece4d6;opacity:.9;text-align:center}.sunnote{max-width:820px;margin:0 auto 30px;padding:22px 26px;border:1px solid rgba(196,164,108,.45);border-radius:10px;color:#ece4d6;font-size:18px;line-height:1.55}.sunnote b{display:block;color:#c4a46c;font-size:15px;letter-spacing:.2em;text-transform:uppercase;margin-bottom:8px}</style></head><body>
<header>
  <img class="mark" src="m.php?f=ram.png" alt="">
  <h1><?=htmlspecialchars($c['title'])?></h1>
  <div class="sub"><?=htmlspecialchars($c['city'])?> &nbsp;·&nbsp; <?=htmlspecialchars($c['status'])?></div>
  <div class="rule"></div>
  <p class="lead"><?=htmlspecialchars($c['lead'])?></p>
  <div class="notice sans" id="notice"><b>Please note:</b> once the full package has been downloaded, this private page closes <b>24 hours later</b> and can no longer be viewed. Save everything you need when you download.</div>
  <div class="actions">
    <button class="btn" id="dlAll">Download everything</button>
  </div>
</header>
<section><h2>Reels</h2>
  <div class="films" style="grid-template-columns:1fr 1fr;max-width:820px">
    <figure><video src="m.php?f=reel_a.mp4" poster="m.php?f=reel_a.jpg" controls playsinline preload="none" controlslist="nodownload noplaybackrate" disablepictureinpicture oncontextmenu="return false"></video><figcaption>Social reel with your branding</figcaption></figure>
    <figure><video src="m.php?f=reel_b.mp4" poster="m.php?f=reel_b.jpg" controls playsinline preload="none" controlslist="nodownload noplaybackrate" disablepictureinpicture oncontextmenu="return false"></video><figcaption>Unbranded reel</figcaption></figure>
  </div>
</section>
<section><h2>Photographs</h2><div class="sunnote"><b>Please note</b>Photos where furniture or belongings were digitally removed are labelled &ldquo;Virtually staged&rdquo;. Tap a photo marked BEFORE / AFTER to compare it with the same view as it was shot. The previews here carry our watermark; the files in your package do not.</div><main class="grid" id="grid"></main></section>
<footer>BLACKSHEEP DIGITAL WORKS &nbsp;·&nbsp; info@blacksheepdigitalworks.ca &nbsp;·&nbsp; 905-995-0970</footer>
<div class="lb" id="lb"><button class="x" aria-label="Close">&times;</button><button class="nav prev" aria-label="Previous">&#8249;</button><div id="lbBody"></div><button class="nav next" aria-label="Next">&#8250;</button><div class="t" id="lbT"></div></div>
<script>
const P=<?=json_encode($c['photos'])?>;
const $=s=>document.querySelector(s), grid=$('#grid'); 
P.forEach((p,k)=>{const d=document.createElement('div');d.className='card';d.innerHTML=`<img src="m.php?f=${p.f}" alt="" loading="lazy" draggable="false"><div class="pick" style="display:none">&#10003;</div><div class="cap"><div><span>${String(p.n).padStart(2,'0')}</span>${p.r}</div>${p.b?'<div class="ba">BEFORE / AFTER</div>':''}</div>`;
 d.onclick=()=>show(k); grid.appendChild(d); p.el=d;});
let cur=0; const lb=$('#lb');
function show(k){cur=(k+P.length)%P.length;const p=P[cur];
 $('#lbBody').innerHTML=p.b?`<div class="cmp" style="--p:50%"><img src="m.php?f=${p.b}" alt=""><img class="after" src="m.php?f=${p.f}" alt=""><div class="line"></div><span class="tag" style="left:12px">BEFORE</span><span class="tag" style="right:12px">AFTER</span><input type="range" min="0" max="100" value="50" aria-label="Before and after"></div>`:`<img src="m.php?f=${p.f}" alt="" draggable="false">`;
 const r=$('#lbBody input'); if(r) r.oninput=e=>e.target.parentNode.style.setProperty('--p',e.target.value+'%');
 $('#lbT').textContent=String(p.n).padStart(2,'0')+'  '+p.r; let nb=$('#lbN'); if(!nb){nb=document.createElement('div');nb.id='lbN';$('#lbT').after(nb);} nb.textContent=p.x||''; nb.style.display=p.x?'block':'none'; lb.classList.add('on');}
lb.querySelector('.x').onclick=()=>lb.classList.remove('on'); lb.querySelector('.prev').onclick=()=>show(cur-1); lb.querySelector('.next').onclick=()=>show(cur+1);
document.addEventListener('keydown',e=>{ if(e.key==='PrintScreen'){shield(1500)} if(!lb.classList.contains('on'))return; if(e.key==='Escape')lb.classList.remove('on'); if(e.key==='ArrowRight')show(cur+1); if(e.key==='ArrowLeft')show(cur-1);});
// screenshots can't be blocked on the web; this discourages casual saving
document.addEventListener('contextmenu',e=>e.preventDefault()); document.addEventListener('dragstart',e=>e.preventDefault());
function shield(ms){document.body.classList.add('shield'); if(ms) setTimeout(()=>document.body.classList.remove('shield'),ms);}
window.addEventListener('blur',()=>shield()); window.addEventListener('focus',()=>document.body.classList.remove('shield'));
document.addEventListener('visibilitychange',()=>document.hidden?shield():document.body.classList.remove('shield'));
function closesText(t){ const d=new Date(t*1000); return d.toLocaleString([], {weekday:'long',hour:'numeric',minute:'2-digit'}); }
$('#dlAll').onclick=async()=>{ const b=$('#dlAll'); b.disabled=true; const r=await fetch('api.php?a=package',{method:'POST'}).then(r=>r.json()).catch(()=>({})); b.disabled=false; if(r.closed) return location.reload();
  if(!r.ok){ $('#notice').innerHTML='<b>Connection problem.</b> Please try the button again.'; return; }
  $('#notice').innerHTML='<b>Your package is downloading.</b> This private page closes 24 hours from the first download, on <b>'+closesText(r.closes_at)+'</b>. Save everything you need before then.'; window.location.href=r.url; };
fetch('api.php?a=state').then(r=>r.json()).then(r=>{ if(r.closed) return location.reload(); if(r.closes_at) $('#notice').innerHTML='<b>Please note:</b> the full package has been downloaded. This private page closes on <b>'+closesText(r.closes_at)+'</b>.'; }).catch(()=>{});
</script></body></html>
