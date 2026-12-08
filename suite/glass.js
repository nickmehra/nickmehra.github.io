/* Glass layer (Dec 5 2026). On nickmehra.ca it carries the Night Shift look (suite/nm-glass.css). Spatial floating glass, matching BlackSheep Studio.
   Modes: auto | daylight | golden | dusk | midnight. Auto follows the visitor's own clock: Golden 5 to 8 am, Daylight 8 am to 5 pm,
   Dusk 5 to 8 pm, Midnight after 8 pm. No location is used. Saved in this browser only: bsg-mode (the choice), bss-msgs (last 30 messages). */
(function(){
  var root=document.documentElement, host=location.hostname;
  var NM=/nickmehra/.test(host)||(!/blacksheep/.test(host)&&!!document.querySelector('meta[name="bss-site"][content="nm"]'));
  root.classList.add('bss-on', NM?'bss-nm':'bss-bs','bsg');
  var THEME_KEY=NM?'nm-theme':'bs-theme';
  var SW={dawn:'radial-gradient(circle at 30% 25%,#f6dcc9,#c99aa6 45%,#3a2532 100%)',day:'radial-gradient(circle at 30% 25%,#eef4fa,#8fb0cc 45%,#1c2733 100%)',
    golden:'radial-gradient(circle at 30% 25%,#fbe6c0,#d49a58 45%,#3b2414 100%)',night:'radial-gradient(circle at 30% 25%,#dfe6f6,#5b6aa8 40%,#0c1224 100%)',
    light:'radial-gradient(circle at 30% 25%,#ffffff,#efe7d8 55%,#bfb29a 100%)'};
  var NAMES={auto:'Auto',daylight:'Daylight',golden:'Golden',dusk:'Dusk',midnight:'Midnight'};
  var ORDER=['auto','daylight','golden','dusk','midnight'];
  var MI={auto:'<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
    daylight:'<circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2.5 12h2M19.5 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    golden:'<path d="M3 18h18M6 18a6 6 0 0 1 12 0M12 7V4M5.6 10.6 4 9M18.4 10.6 20 9"/>',
    dusk:'<path d="M3 18h18M7 18a5 5 0 0 1 10 0M12 11V4M9 8l3 3 3-3"/>',
    midnight:'<path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/>'};
  function get(k){try{return localStorage.getItem(k)}catch(e){return null}}
  function set(k,v){try{localStorage.setItem(k,v)}catch(e){}}
  var MODE=get('bsg-look');
  if(!NAMES[MODE]){ MODE = 'auto'; }

  function autoMood(d){var h=(d||new Date()).getHours(); return h>=5&&h<8?'golden':h>=8&&h<17?'daylight':h>=17&&h<20?'dusk':'midnight';}
  function current(){return MODE==='auto'?autoMood():MODE}
  function apply(){
    var m=current(); root.removeAttribute('data-mood'); root.setAttribute('data-glass',m);
    root.setAttribute('data-theme',m==='daylight'?'light':'dark'); set(THEME_KEY,m==='daylight'?'light':'dark');
    if(window.__theme3d){try{window.__theme3d(m!=='daylight')}catch(e){}}
    var meta=document.querySelector('meta[name="theme-color"]'); if(meta)meta.setAttribute('content',{daylight:'#EEEAE2',golden:'#21170C',dusk:'#13131F',midnight:'#07090C'}[m]);
    var bi=document.querySelectorAll('header .bar .brand img, header .bar .mark img.bsg-ram'); for(var i=0;i<bi.length;i++){bi[i].src='/suite/ram-'+m+'-256.webp';bi[i].classList.add('bsg-ram')}
    paintBtn();
  }
  apply();
  setInterval(function(){if(MODE==='auto')apply()},5*60*1000);

  /* ---------- icons ---------- */
  var I={home:'<path d="M3 11l9-7 9 7v9H3z"/><path d="M10 20v-6h4v6"/>',cal:'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    tag:'<path d="M20 12l-8 8-9-9V3h8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',mail:'<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 7l9 6 9-6"/>',
    img:'<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',cam:'<rect x="3" y="7" width="18" height="13" rx="3"/><circle cx="12" cy="13.5" r="3.6"/><path d="M8 7l1.6-2.5h4.8L16 7"/>',
    book:'<path d="M4 4h6a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H4zM20 4h-6a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h6z"/>',user:'<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4.5 4.5-6.5 8-6.5s7 2 8 6.5"/>',
    play:'<rect x="3" y="5" width="18" height="14" rx="4"/><path d="M10 9l5 3-5 3z"/>',grid:'<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
    moon:'<path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/>',bell:'<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
    ram:'<circle cx="12" cy="12" r="8.5"/><path d="M8 10c0-2 2-3 4-3s4 1 4 3M9 14c1 1.5 5 1.5 6 0"/>',edit:'<rect x="3" y="3" width="18" height="18" rx="4"/><circle cx="12" cy="12" r="4"/>',
    nav:'<path d="M12 2l7 19-7-4-7 4z"/>',star:'<path d="M12 3l2.6 5.6 6 .7-4.5 4.1 1.2 6L12 16.5 6.7 19.4l1.2-6L3.4 9.3l6-.7z"/>',
    menu:'<path d="M4 7h16M4 12h16M4 17h16"/>',work:'<rect x="3" y="7" width="18" height="13" rx="3"/><path d="M9 7V5h6v2"/>'};
  function svg(k){return '<svg viewBox="0 0 24 24" aria-hidden="true">'+(I[k]||'')+'</svg>'}

  /* ---------- site config ---------- */
  var BSURL='https://blacksheepdigitalworks.ca', NMURL='https://nickmehra.ca';
  var SUITE={g:'The BlackSheep suite',t:[
    NM?{h:BSURL+'/',i:'ram',b:'BlackSheep Digital Works',s:'Real estate, dealership and event media ↗',a:'#E5484D',ext:1}
      :{h:NMURL+'/',i:'user',b:'The founder',s:'The story behind the company ↗',a:'#F7A440',ext:1},
    {i:'edit',b:'BlackSheep Studio',s:'Photo & video editing app',soon:1},
    {i:'nav',b:'Viatrix',s:'3D navigation and Android Auto',soon:1}]};
  var CFG=NM?{
    pill:{h:'/#series',t:'Watch the series'},
    groups:[{g:'Explore',t:[{h:'/',i:'home',b:'Home',s:'Start here',a:'#F7A440'},{h:'/story/',i:'book',b:'Story',s:'Five chapters, one decision',a:'#F7A440'},
      {h:'/portraits/',i:'img',b:'Portraits',s:'A ring of frames',a:'#F7A440'},{h:'/work/',i:'work',b:'Work',s:'Campaigns & coverage',a:'#F7A440'},
      {h:'/#series',i:'play',b:'Series',s:'The Black Sheep Journal',a:'#E5484D'},{h:'/journal/',i:'book',b:'Journal',s:'Notes from the restart',a:'#E5484D'},
      {h:'/now/',i:'star',b:'Now',s:'What I am working on',a:'#9AA3AE'},{h:'/contact/',i:'mail',b:'Contact',s:'Say hello',a:'#9AA3AE'}]},SUITE],
    dock:[{h:'/',i:'home',t:'Home'},{h:'/story/',i:'book',t:'Story'},{h:'/#series',i:'play',t:'Series',c:1},{h:'/portraits/',i:'img',t:'Portraits'},{h:'/journal/',i:'grid',t:'Journal'}]
  }:{
    pill:{h:'/#booking',t:'Book a shoot'},
    groups:[{g:'Book',t:[{h:'/#booking',i:'cal',b:'Book a shoot',s:'Monday to Friday',a:'#E5484D'},{h:'/pricing/',i:'tag',b:'Pricing',s:'Packages & partner rates',a:'#E5484D'}]},
      {g:'See the work',t:[{h:'/#portfolio',i:'img',b:'Portfolio',s:'Recent shoots',a:'#D6B477'},{h:'/#services',i:'cam',b:'Services',s:'Photo, video, drone',a:'#D6B477'},
      {h:'/journal/',i:'book',b:'Journal',s:'Notes & guides',a:'#D6B477'},{h:'/#about',i:'user',b:'About',s:'Who is behind the lens',a:'#D6B477'}]},
      {g:'Talk to us',t:[{h:'/#contact',i:'mail',b:'Contact',s:'Email and Instagram',a:'#9AA3AE'}]},SUITE],
    dock:[{h:'/',i:'home',t:'Home'},{h:'/#portfolio',i:'img',t:'Work'},{h:'/#booking',i:'cal',t:'Book',c:1},{h:'/pricing/',i:'tag',t:'Pricing'},{h:'/journal/',i:'book',t:'Journal'}]
  };

  /* ---------- messages ---------- */
  var KC={info:'#D6B477',done:'#E5484D',problem:'#E5484D'};
  function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
  function loadMsgs(){try{return JSON.parse(get('bss-msgs')||'[]')||[]}catch(e){return []}}
  function noteHTML(m,close){return '<div class="d">'+(m.kind==='problem'?'!':m.kind==='done'?'✓':'★')+'</div><div><h5>'+esc(m.title)+'</h5>'+(m.body?'<p>'+esc(m.body)+'</p>':'')+'</div>'+(close?'<button class="x" type="button" aria-label="Close message">✕</button>':'')}
  var notes,unread=0;
  window.BSSuite={notify:function(o){ // o: {title, body, kind}
    o=o||{}; var m={title:o.title||'',body:o.body||'',kind:o.kind||'info',t:Date.now()};
    var list=loadMsgs(); list.unshift(m); set('bss-msgs',JSON.stringify(list.slice(0,30)));
    unread++; badge();
    if(!notes){notes=document.createElement('div');notes.className='bss-notes';notes.setAttribute('role','status');notes.setAttribute('aria-live','polite');document.body.appendChild(notes)}
    var el=document.createElement('div');el.className='bss-note';el.style.setProperty('--k',KC[m.kind]||KC.info);el.innerHTML=noteHTML(m,true);
    el.querySelector('.x').onclick=function(){el.remove()};notes.appendChild(el); return el;
  },mood:function(m){if(NAMES[m]){MODE=m;set('bsg-look',m);apply()}},current:current};

  /* ---------- build UI once the page is ready ---------- */
  var switches=[];
  function label(){var m=current();return MODE==='auto'?'Auto: '+NAMES[m]:NAMES[m]}
  function switchHTML(){return '<span class="bsg-ml"></span><span class="bsg-seg" role="radiogroup" aria-label="Look">'+ORDER.map(function(k){
    return '<button type="button" role="radio" data-m="'+k+'" aria-label="'+NAMES[k]+(k==='auto'?', follows the time of day':'')+'" title="'+NAMES[k]+'">'+(k==='auto'?'<span class="bsg-auto">Auto</span>':'<svg viewBox="0 0 24 24" aria-hidden="true">'+MI[k]+'</svg>')+'</button>'}).join('')+'</span>'}
  function makeSwitch(cls){var el=document.createElement('div');el.className='bsg-modes '+(cls||'');el.innerHTML=switchHTML();
    el.addEventListener('click',function(e){var b=e.target.closest('button[data-m]');if(!b)return;MODE=b.dataset.m;set('bsg-look',MODE);apply()});switches.push(el);return el}
  function paintBtn(){var m=current();if(!switches)return;switches.forEach(function(el){el.querySelector('.bsg-ml').textContent=label();
    el.querySelectorAll('button[data-m]').forEach(function(b){b.setAttribute('aria-checked',String(b.dataset.m===MODE));b.classList.remove('now')})})}
  var pop,panel,scrim,menuBadge=[];
  function badge(){menuBadge.forEach(function(b){b.textContent=unread?String(unread):''})}
  function tile(t){
    if(t.soon)return '<div class="bss-t soon" style="--a:#9AA3AE" aria-disabled="true"><i>'+svg(t.i)+'</i><b>'+esc(t.b)+'</b><span>'+esc(t.s)+'</span><em>COMING SOON</em></div>';
    return '<a class="bss-t" style="--a:'+(t.a||'#E5484D')+'" href="'+t.h+'"'+(t.ext?' target="_blank" rel="noopener"':'')+'><i>'+svg(t.i)+'</i><b>'+esc(t.b)+'</b><span>'+esc(t.s)+'</span></a>';
  }
  function openPanel(view){
    if(!panel)return; unread=0; badge();
    var body=panel.querySelector('.bss-pb');
    if(view==='msgs'){
      var list=loadMsgs();
      body.innerHTML='<div class="bss-gl">Messages</div><div class="bss-msgs">'+(list.length?list.map(function(m){return '<div class="bss-note" style="--k:'+(KC[m.kind]||KC.info)+'">'+noteHTML(m,false)+'</div>'}).join(''):'<div class="empty">No messages yet. Anything this site tells you is kept here.</div>')+'</div>'+
        '<div class="bss-g2" style="margin-top:14px"><button class="bss-t" type="button" data-back style="--a:#9AA3AE"><i>'+svg('menu')+'</i><b>Back to menu</b><span>All pages</span></button>'+(list.length?'<button class="bss-t" type="button" data-clear style="--a:#9AA3AE"><i>'+svg('bell')+'</i><b>Clear all</b><span>Remove saved messages</span></button>':'')+'</div>';
      var bk=body.querySelector('[data-back]'); if(bk)bk.onclick=function(){openPanel()};
      var cl=body.querySelector('[data-clear]'); if(cl)cl.onclick=function(){set('bss-msgs','[]');openPanel('msgs')};
    }else{
      body.innerHTML=CFG.groups.map(function(g){return '<div class="bss-gl">'+esc(g.g)+'</div><div class="bss-g2">'+g.t.map(tile).join('')+'</div>'}).join('')+
        '<div class="bss-gl">Look</div><div class="bsg-pslot"></div>'+(/translate\.goog$/.test(location.hostname)?'':'<div class="bss-gl">Translate</div><div class="bsg-tr"><select translate="no" aria-label="Translate this page"><option value="">Translate this page</option><option value="fr">Français (French)</option><option value="es">Español (Spanish)</option><option value="pa">ਪੰਜਾਬੀ (Punjabi)</option><option value="hi">हिन्दी (Hindi)</option><option value="ta">தமிழ் (Tamil)</option><option value="gu">ગુજરાતી (Gujarati)</option><option value="ur">اردو (Urdu)</option><option value="zh-CN">中文 (Chinese)</option><option value="tl">Tagalog (Filipino)</option><option value="ar">العربية (Arabic)</option><option value="pt">Português (Portuguese)</option><option value="it">Italiano (Italian)</option></select><small>Opens a translated copy through Google Translate. Booking and quote forms work best on the original page.</small></div>')+'<div class="bss-gl">This site</div><div class="bss-g2">'+
        '<button class="bss-t" type="button" data-msgs style="--a:#D6B477"><i>'+svg('bell')+'</i><b>Messages</b><span>'+loadMsgs().length+' saved</span></button></div>';
      var ps=body.querySelector('.bsg-pslot'); ps.appendChild(makeSwitch('bsg-inpanel')); paintBtn();
      body.querySelector('[data-msgs]').onclick=function(){openPanel('msgs')};var tr=body.querySelector('.bsg-tr select');if(tr)tr.onchange=function(){var v=tr.value;if(!v)return;window.open('https://translate.google.com/translate?sl=en&tl='+encodeURIComponent(v)+'&u='+encodeURIComponent(location.href),'_blank','noopener');tr.value=''};
    }
    panel.classList.add('on');scrim.classList.add('on');panel.setAttribute('aria-hidden','false');
    setTimeout(function(){var x=panel.querySelector('.bss-x');if(x)x.focus()},60);
  }
  function closePanel(){if(!panel)return;panel.classList.remove('on');scrim.classList.remove('on');panel.setAttribute('aria-hidden','true')}
  function build(){

    var bar=document.querySelector(NM?'header.nav .bar':'header .bar');
    var tools=document.createElement('div');tools.className='bss-tools';
    tools.innerHTML='<a class="bss-pill bss-top" href="'+CFG.pill.h+'">'+esc(CFG.pill.t)+'</a>'+
      '<button class="bss-menu-btn" type="button" aria-haspopup="dialog" aria-label="Open menu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 9h14M5 15h14"/></svg><span class="bss-badge"></span></button>';
    tools.insertBefore(makeSwitch('bsg-top'),tools.firstChild);
    if(bar){var old=bar.querySelector('.theme-switch,#theme'); bar.appendChild(tools);}
    else{tools.style.cssText='position:fixed;top:14px;right:14px;z-index:7000';document.body.appendChild(tools)}
    if(NM){var mk=document.querySelector('header .bar .mark');if(mk&&!mk.querySelector('img')){var ri=document.createElement('img');ri.className='bsg-ram';ri.alt='';ri.width=58;ri.height=50;ri.src='/suite/ram-'+current()+'-256.webp';mk.insertBefore(ri,mk.firstChild)}}
    var hdr=bar&&bar.closest('header'); if(hdr){var row=document.createElement('div');row.className='bsg-row';row.appendChild(makeSwitch('bsg-phone'));hdr.parentNode.insertBefore(row,hdr.nextSibling);var pin=function(){row.style.top=((parseFloat(getComputedStyle(hdr).top)||0)+hdr.offsetHeight+10)+'px'};pin();addEventListener('resize',pin);addEventListener('load',pin)}

    scrim=document.createElement('div');scrim.className='bss-scrim';scrim.onclick=closePanel;
    panel=document.createElement('aside');panel.className='bss-panel';panel.setAttribute('role','dialog');panel.setAttribute('aria-label','Menu');panel.setAttribute('aria-hidden','true');
    panel.innerHTML='<div class="bss-ph"><img src="/suite/ram.png" alt=""><b>Menu</b><button class="bss-x" type="button" aria-label="Close menu">✕</button></div><div class="bss-pb"></div>';
    document.body.appendChild(scrim);document.body.appendChild(panel);
    panel.querySelector('.bss-x').onclick=closePanel;
    panel.addEventListener('click',function(e){var a=e.target.closest('a.bss-t');if(a&&!a.target)closePanel()});
    document.addEventListener('keydown',function(e){if(e.key==='Escape'){closePanel()}});
    tools.querySelector('.bss-menu-btn').onclick=function(){openPanel()};
    menuBadge.push(tools.querySelector('.bss-badge'));

    var path=location.pathname.replace(/index\.html$/,'');
    var dock=document.createElement('nav');dock.className='bss-dock';dock.setAttribute('aria-label','Quick links');
    dock.innerHTML=CFG.dock.map(function(d){var on=(d.h===path&&!location.hash)||(d.h.indexOf('#')<0&&d.h!=='/'&&path.indexOf(d.h)===0);
      if(d.c)return '<a class="bsg-c" href="'+d.h+'" aria-label="'+(NM?'Watch the series':'Book a shoot')+'">'+svg(d.i)+'</a>';
      return '<a href="'+d.h+'"'+(on?' class="on" aria-current="page"':'')+'>'+svg(d.i)+d.t+'</a>'}).join('')+'';
    document.body.appendChild(dock);document.body.classList.add('bss-has-dock');

    paintBtn();
    /* let the nav's "More" overflow re-measure now that the mood, action and Menu buttons share the bar */
    function refit(){try{window.dispatchEvent(new Event('resize'))}catch(e){}}
    refit(); setTimeout(refit,300); if(document.fonts&&document.fonts.ready)document.fonts.ready.then(refit); addEventListener('load',refit);

    /* service tiles get Studio-style icons */
    if(!NM){var map=[[/photo/i,'cam'],[/video/i,'play'],[/drone/i,'nav'],[/plan|tour/i,'grid'],[/event/i,'star'],[/dealer/i,'work']];
      document.querySelectorAll('.services .svc').forEach(function(s){var h=s.querySelector('h3');if(!h||s.querySelector('.bss-ic'))return;
        var k='cam';map.some(function(p){if(p[0].test(h.textContent)){k=p[1];return true}});
        var d=document.createElement('span');d.className='bss-ic';d.innerHTML=svg(k);s.insertBefore(d,s.firstChild)});}

    /* chapter doors lift and tilt toward the pointer */
    if(NM&&matchMedia('(hover:hover)').matches&&!matchMedia('(prefers-reduced-motion:reduce)').matches){
      document.querySelectorAll('.door').forEach(function(d){
        d.addEventListener('pointermove',function(e){var r=d.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;
          d.style.transform='perspective(900px) translateY(-12px) rotateX('+(-y*8).toFixed(2)+'deg) rotateY('+(x*10).toFixed(2)+'deg)';d.classList.add('bss-lit')});
        d.addEventListener('pointerleave',function(){d.style.transform='';d.classList.remove('bss-lit')});
      });
    }

    /* Opera's forced-dark setting repaints the site badly: tell Opera visitors once, as a message card */
    if(/OPR\//.test(navigator.userAgent)&&!get('vn-off')){
      var n=window.BSSuite.notify({title:'Using Opera?',body:'Turn off its "Dark web pages" setting so the colours on this site show correctly.',kind:'info'});
      n.querySelector('.x').addEventListener('click',function(){set('vn-off','1')});
    }
  }
  function boot(){try{document.querySelectorAll('header .brand,header .mark,header .wm,.bss-brand,footer .brand,footer .mark,.bsg-ram').forEach(function(e){e.setAttribute('translate','no')})}catch(_){}build();apply();var t=0;function sc(){root.classList.toggle('bsg-scrolled',(window.scrollY||0)>16)}addEventListener('scroll',function(){if(!t){t=requestAnimationFrame(function(){t=0;sc()})}},{passive:true});sc()}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot);else boot();
})();
