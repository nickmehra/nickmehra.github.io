/* BlackSheep suite layer (Nov 29 2026). Shared by blacksheepdigitalworks.ca and nickmehra.ca.
   Moods: auto | dawn | day | golden | night | light. Auto follows the visitor's own clock (no location is used).
   Saved in this browser only: bss-mood (the choice), bss-msgs (last 30 messages). */
(function(){
  var root=document.documentElement, host=location.hostname;
  var NM=/nickmehra/.test(host)||(!/blacksheep/.test(host)&&!!document.querySelector('meta[name="bss-site"][content="nm"]'));
  root.classList.add('bss-on', NM?'bss-nm':'bss-bs');
  var THEME_KEY=NM?'nm-theme':'bs-theme';
  var SW={dawn:'radial-gradient(circle at 30% 25%,#f6dcc9,#c99aa6 45%,#3a2532 100%)',day:'radial-gradient(circle at 30% 25%,#eef4fa,#8fb0cc 45%,#1c2733 100%)',
    golden:'radial-gradient(circle at 30% 25%,#fbe6c0,#d49a58 45%,#3b2414 100%)',night:'radial-gradient(circle at 30% 25%,#dfe6f6,#5b6aa8 40%,#0c1224 100%)',
    light:'radial-gradient(circle at 30% 25%,#ffffff,#efe7d8 55%,#bfb29a 100%)'};
  var NAMES={auto:'Auto',dawn:'Dawn',day:'Day',golden:'Golden hour',night:'Night',light:'Light'};
  function get(k){try{return localStorage.getItem(k)}catch(e){return null}}
  function set(k,v){try{localStorage.setItem(k,v)}catch(e){}}
  var MODE=get('bss-mood');
  if(!NAMES[MODE]){ MODE = get(THEME_KEY)==='light' ? 'light' : 'auto'; }

  /* approximate sunrise / sunset for southern Ontario (lat 44) on the visitor's clock; no location used */
  function autoMood(d){
    d=d||new Date(); var start=new Date(d.getFullYear(),0,0), N=Math.floor((d-start)/864e5);
    var decl=23.44*Math.sin(2*Math.PI*(284+N)/365)*Math.PI/180, lat=44*Math.PI/180;
    var H=Math.acos(Math.max(-1,Math.min(1,-Math.tan(lat)*Math.tan(decl))))*180/Math.PI/15; // half day length, hours
    var jan=new Date(d.getFullYear(),0,1).getTimezoneOffset(), dst=d.getTimezoneOffset()<jan?1:0;
    var noon=12.3+dst, rise=noon-H, sset=noon+H, h=d.getHours()+d.getMinutes()/60;
    if(h>=rise-.6&&h<rise+.9)return 'dawn'; if(h>=sset-1.2&&h<sset+.4)return 'golden'; if(h>=rise+.9&&h<sset-1.2)return 'day'; return 'night';
  }
  function current(){return MODE==='auto'?autoMood():MODE}
  function apply(){
    var m=current();
    if(m==='light'){root.removeAttribute('data-mood');root.setAttribute('data-theme','light');set(THEME_KEY,'light');}
    else{root.setAttribute('data-mood',m);root.setAttribute('data-theme','dark');set(THEME_KEY,'dark');}
    if(window.__theme3d){try{window.__theme3d(m!=='light')}catch(e){}}
    var meta=document.querySelector('meta[name="theme-color"]'); if(meta)meta.setAttribute('content',m==='light'?'#F5F5F2':({dawn:'#18121a',day:'#131a21',golden:'#15100c',night:'#080c18'})[m]);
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
    NM?{h:BSURL+'/',i:'ram',b:'BlackSheep Digital Works',s:'Real estate, dealership & event media ↗',a:'#E5484D',ext:1}
      :{h:NMURL+'/',i:'user',b:'Nick Mehra',s:'The story behind the company ↗',a:'#F7A440',ext:1},
    {i:'edit',b:'BlackSheep Studio',s:'Photo & video editing app',soon:1},
    {i:'nav',b:'BlackSheep Drive',s:'3D navigation · Android Auto',soon:1}]};
  var CFG=NM?{
    pill:{h:'/#series',t:'Watch the series'},
    groups:[{g:'Explore',t:[{h:'/',i:'home',b:'Home',s:'Start here',a:'#F7A440'},{h:'/story/',i:'book',b:'Story',s:'Five chapters, one decision',a:'#F7A440'},
      {h:'/portraits/',i:'img',b:'Portraits',s:'A ring of frames',a:'#F7A440'},{h:'/work/',i:'work',b:'Work',s:'Campaigns & coverage',a:'#F7A440'},
      {h:'/#series',i:'play',b:'Series',s:'The Black Sheep Journal',a:'#E5484D'},{h:'/journal/',i:'book',b:'Journal',s:'Notes from the restart',a:'#E5484D'},
      {h:'/now/',i:'star',b:'Now',s:'What I am working on',a:'#9AA3AE'},{h:'/contact/',i:'mail',b:'Contact',s:'Say hello',a:'#9AA3AE'}]},SUITE],
    dock:[{h:'/',i:'home',t:'Home'},{h:'/story/',i:'book',t:'Story'},{h:'/#series',i:'play',t:'Series'},{h:'/journal/',i:'grid',t:'Journal'}]
  }:{
    pill:{h:'/#booking',t:'Book a shoot'},
    groups:[{g:'Book',t:[{h:'/#booking',i:'cal',b:'Book a shoot',s:'Monday to Friday',a:'#E5484D'},{h:'/pricing/',i:'tag',b:'Pricing',s:'Packages & partner rates',a:'#E5484D'}]},
      {g:'See the work',t:[{h:'/#portfolio',i:'img',b:'Portfolio',s:'Recent shoots',a:'#D6B477'},{h:'/#services',i:'cam',b:'Services',s:'Photo · video · drone',a:'#D6B477'},
      {h:'/journal/',i:'book',b:'Journal',s:'Notes & guides',a:'#D6B477'},{h:'/#about',i:'user',b:'About',s:'Who is behind the lens',a:'#D6B477'}]},
      {g:'Talk to us',t:[{h:'/#contact',i:'mail',b:'Contact',s:'Phone, email, Instagram',a:'#9AA3AE'}]},SUITE],
    dock:[{h:'/',i:'home',t:'Home'},{h:'/#portfolio',i:'img',t:'Work'},{h:'/pricing/',i:'tag',t:'Pricing'},{h:'/#booking',i:'cal',t:'Book'}]
  };

  /* ---------- messages ---------- */
  var KC={info:'#D6B477',done:'#46C37B',problem:'#E5484D'};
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
  },mood:function(m){if(NAMES[m]){MODE=m;set('bss-mood',m);apply()}},current:current};

  /* ---------- build UI once the page is ready ---------- */
  var moodBtn;
  function paintBtn(){
    var m=current(); if(!moodBtn)return;
    moodBtn.querySelector('.bss-sw').style.background=SW[m];
    moodBtn.querySelector('.bss-ml').textContent=MODE==='auto'?'Auto · '+NAMES[m]:NAMES[m];
    moodBtn.setAttribute('aria-label','Colour mood: '+moodBtn.querySelector('.bss-ml').textContent+'. Change mood');
    if(pop)pop.querySelectorAll('button[data-m]').forEach(function(b){b.setAttribute('aria-checked',String(b.dataset.m===MODE))});
  }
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
        '<div class="bss-gl">This site</div><div class="bss-g2"><button class="bss-t" type="button" data-mood style="--a:#B9D4F1"><i>'+svg('moon')+'</i><b>Mood</b><span>'+esc(MODE==='auto'?'Auto · '+NAMES[current()]:NAMES[MODE])+'</span></button>'+
        '<button class="bss-t" type="button" data-msgs style="--a:#D6B477"><i>'+svg('bell')+'</i><b>Messages</b><span>'+loadMsgs().length+' saved</span></button></div>';
      body.querySelector('[data-mood]').onclick=function(e){closePanel();togglePop(true)};
      body.querySelector('[data-msgs]').onclick=function(){openPanel('msgs')};
    }
    panel.classList.add('on');scrim.classList.add('on');panel.setAttribute('aria-hidden','false');
    setTimeout(function(){var x=panel.querySelector('.bss-x');if(x)x.focus()},60);
  }
  function closePanel(){if(!panel)return;panel.classList.remove('on');scrim.classList.remove('on');panel.setAttribute('aria-hidden','true')}
  function togglePop(force){
    var on=force!=null?force:!pop.classList.contains('on'); pop.classList.toggle('on',on);
    if(on){var r=moodBtn.getBoundingClientRect(); if(innerWidth>820){pop.style.top=(r.bottom+10)+'px';pop.style.right=Math.max(12,innerWidth-r.right)+'px'}else{pop.style.top='';pop.style.right=''}}
  }
  function build(){
    var amb=document.createElement('div');amb.className='bss-amb';amb.setAttribute('aria-hidden','true');
    var st=document.createElement('div');st.className='bss-stars';st.setAttribute('aria-hidden','true');
    document.body.insertBefore(st,document.body.firstChild);document.body.insertBefore(amb,document.body.firstChild);

    var bar=document.querySelector(NM?'header.nav .bar':'header .bar');
    var tools=document.createElement('div');tools.className='bss-tools';
    tools.innerHTML='<button class="bss-mood" type="button" aria-haspopup="true"><span class="bss-sw"></span><span class="bss-ml"></span></button>'+
      '<a class="bss-pill bss-top" href="'+CFG.pill.h+'">'+esc(CFG.pill.t)+'</a>'+
      '<button class="bss-menu-btn" type="button" aria-haspopup="dialog" aria-label="Open menu"><b>☰</b><span class="bss-mt"> Menu</span><span class="bss-badge"></span></button>';
    if(bar){var old=bar.querySelector('.theme-switch,#theme'); bar.appendChild(tools);}
    else{tools.style.cssText='position:fixed;top:14px;right:14px;z-index:7000';document.body.appendChild(tools)}
    moodBtn=tools.querySelector('.bss-mood');

    pop=document.createElement('div');pop.className='bss-pop';pop.setAttribute('role','menu');
    pop.innerHTML='<h6>Colour mood</h6>'+['auto','day','golden','night','light'].map(function(k){
      var sub={auto:'Follows the time of day',day:'Platinum and pale sky',golden:'Cognac and amber light',night:'Midnight sapphire, moonlight',light:'The classic light pages'}[k];
      return '<button type="button" role="menuitemradio" data-m="'+k+'"><span class="bss-sw" style="background:'+(k==='auto'?'conic-gradient(from 200deg,#8fb0cc,#d49a58,#c99aa6,#5b6aa8,#8fb0cc)':SW[k])+'"></span><span>'+NAMES[k]+'<small>'+sub+'</small></span></button>'}).join('');
    document.body.appendChild(pop);
    pop.addEventListener('click',function(e){var b=e.target.closest('button[data-m]');if(!b)return;MODE=b.dataset.m;set('bss-mood',MODE);apply();togglePop(false)});
    moodBtn.addEventListener('click',function(e){e.stopPropagation();togglePop()});
    document.addEventListener('click',function(e){if(pop.classList.contains('on')&&!pop.contains(e.target))togglePop(false)});

    scrim=document.createElement('div');scrim.className='bss-scrim';scrim.onclick=closePanel;
    panel=document.createElement('aside');panel.className='bss-panel';panel.setAttribute('role','dialog');panel.setAttribute('aria-label','Menu');panel.setAttribute('aria-hidden','true');
    panel.innerHTML='<div class="bss-ph"><img src="/suite/ram.png" alt=""><b>Menu</b><button class="bss-x" type="button" aria-label="Close menu">✕</button></div><div class="bss-pb"></div>';
    document.body.appendChild(scrim);document.body.appendChild(panel);
    panel.querySelector('.bss-x').onclick=closePanel;
    panel.addEventListener('click',function(e){var a=e.target.closest('a.bss-t');if(a&&!a.target)closePanel()});
    document.addEventListener('keydown',function(e){if(e.key==='Escape'){closePanel();togglePop(false)}});
    tools.querySelector('.bss-menu-btn').onclick=function(){openPanel()};
    menuBadge.push(tools.querySelector('.bss-badge'));

    var path=location.pathname.replace(/index\.html$/,'');
    var dock=document.createElement('nav');dock.className='bss-dock';dock.setAttribute('aria-label','Quick links');
    dock.innerHTML=CFG.dock.map(function(d){var on=(d.h===path&&!location.hash)||(d.h.indexOf('#')<0&&d.h!=='/'&&path.indexOf(d.h)===0);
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
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',build);else build();
})();
