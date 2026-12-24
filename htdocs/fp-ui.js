(()=>{
'use strict';
const el=(tag,text,cls)=>{const n=document.createElement(tag);if(text)n.textContent=text;if(cls)n.className=cls;return n};
function modal(title){
 const d=el('dialog',null,'fp-dialog'),h=el('h2',title);
 d.setAttribute('aria-label',title);d.append(h);document.body.append(d);
 d.addEventListener('close',()=>d.remove(),{once:true});return d;
}
function ask(msg,yes){
 return new Promise(resolve=>{
 const d=modal(yes?'Please confirm':'FitnessPro'),row=el('div',null,'fp-actions');
 const cancel=el('button',yes?'Cancel':'Got it','fp-chip');cancel.onclick=()=>d.close();row.append(cancel);
 if(yes){const ok=el('button','Confirm','fp-chip fp-lime');ok.onclick=()=>d.close('yes');row.append(ok);}
 d.append(el('p',msg),row);d.onclose=()=>resolve(d.returnValue==='yes');d.showModal();cancel.focus();
 });
}
window.fpConfirm=m=>ask(m,true);window.fpAlert=m=>ask(m,false);
const approved=new WeakSet();
document.addEventListener('submit',async e=>{
 const f=e.target,b=e.submitter,q=b?.dataset.ask||f.dataset.ask;
 if(!q||approved.has(f))return;
 e.preventDefault();e.stopImmediatePropagation();
 if(await ask(q,true)){approved.add(f);try{f.requestSubmit(b||undefined)}finally{approved.delete(f)}}
},true);
const menu=[
 ['Dashboard','dashboard'],['Workout journal · routines · rest timer','workout_journal'],['Nutrition · meals','nutrition_log'],['Body weight','weight_log'],['Sleep log','sleep_log'],['Water tracker','water_log'],['Exercise library','exercises'],['Personal records','records'],['Workout analytics','analytics'],['Calendar · training heatmap','calendar'],['Achievements · milestones','hub?tab=mine'],['Notifications','hub?tab=news'],['Blocked members','hub?tab=blocked'],['Recovery guide','recovery'],['Weight loss guide','weight_loss'],['Weight gain guide','weight_gain'],['Muscle gain guide','muscle_gain'],['Maintenance guide','maintain'],['Calorie calculator','calorie_calculator'],['BMI calculator','bmi'],['One rep max','onerepmax'],['Progress photos','gallery'],['Members','roster'],['Community photos','community'],['Following','hub?tab=following'],['Achievement feed','hub'],['Profile','profile'],['Settings · export · delete account','settings'],['Messages','inbox'],['Supplements','supplements'],['Leaderboard','leaderboard'],['Training levels','skill_tree'],['Feedback · report bug','contact'],['Password recovery','forgot']
].map(([name,path])=>[name,path.replace(/^\w+/,m=>m+'.php')]);
let library;
async function search(){
 if(document.querySelector('dialog[open]'))return;
 const d=modal('Search FitnessPro'),q=el('input'),results=el('div'),close=el('button','Close','fp-chip');
 close.onclick=()=>d.close();q.type='search';q.placeholder='Exercises, guides and tools';q.setAttribute('aria-label',q.placeholder);
 d.append(q,results,close);d.showModal();q.focus();
 function draw(){
 const words=q.value.toLowerCase().trim().split(/\s+/);
 results.replaceChildren();
 for(const [name,url] of menu.concat(library||[])){
 if(!words.every(w=>name.toLowerCase().includes(w)))continue;
 const a=el('a',name);a.href=url;results.append(a);
 }
 if(!results.children.length)results.append(el('p',library?'No matches found.':'Looking for exercises…'));
 }
 q.oninput=draw;draw();
 if(!library){
 const sk=el('p','Loading exercises…','fp-skeleton');d.insertBefore(sk,results);
 try{const r=await fetch('fp-find.php');if(!r.ok)throw Error();
 library=(await r.json()).map(x=>[x.name+' · '+x.muscle,'exercises.php?q='+encodeURIComponent(x.name)]);
 sk.remove();draw()}catch{sk.className='';sk.textContent='Exercise search unavailable. Try reopening search.';if(!results.querySelector('a'))results.replaceChildren()}
 }
}
document.querySelectorAll('[data-search]').forEach(b=>b.onclick=search);
// Local, decorative line icons. Keep the visible text as the accessible name.
const shapes={
 Home:'M3 10 12 3l9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z',
 Train:'M2 10v4m3-8v12m3-9v6m0-3h8m0-3v6m3-9v12m3-8v4',
 Calendar:'M3 5h18v16H3ZM7 3v4m10-4v4M3 10h18M7 14h2m3 0h2m3 0h.1M7 17h2m3 0h2',
 Search:'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0Zm-2 5 6 6',
 Meals:'M4 3v5a3 3 0 0 0 6 0V3M7 3v18M19 3c-4 2-5 6-5 10h5V3v18',
 Social:'M14 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM2 20a8 6 0 0 1 16 0M17 4a4 4 0 0 1 0 8m2 3q3 1 3 5',
 Notifications:'M5 10a7 7 0 0 1 14 0v4l2 3H3l2-3Zm5 10q2 2 4 0',
 Milestones:'M7 3h10v6a5 5 0 0 1-10 0ZM7 5H3q0 7 5 7m9-7h4q0 7-5 7m-4 2v6m-4 1h8',
 Customize:'M3 7h4m4 0h10M3 17h10m4 0h4M7 5h4v4H7Zm6 10h4v4h-4Z',
 previous:'M15 5 8 12l7 7',next:'m9 5 7 7-7 7'
};
function symbol(node,key){
 if(!node||!shapes[key])return;
 const ns='http://www.w3.org/2000/svg',svg=document.createElementNS(ns,'svg'),path=document.createElementNS(ns,'path');
 svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('class','fp-ui-symbol');
 svg.setAttribute('aria-hidden','true');svg.setAttribute('focusable','false');
 path.setAttribute('d',shapes[key]);svg.append(path);node.prepend(svg);
}
document.querySelectorAll('.node-icon i.fa-fire-pulse').forEach(i=>i.classList.replace('fa-fire-pulse','fa-heart-pulse'));
for(const [selector,label] of [
 ['.btn-remove','Remove set'],['.admin-remove-btn','Remove from community'],['.btn-purge','Delete media'],
 ['.btn-send','Send message'],['.upload-icon','Choose profile photo'],['.btn-nav:first-child','Previous month'],
 ['.btn-nav:last-child','Next month'],['button[name="delete"]','Delete entry'],['.fp-nexus_sync .header a[href="inbox.php"]','Return to inbox']
]){
 document.querySelectorAll(selector).forEach(n=>{if(!n.hasAttribute('aria-label'))n.setAttribute('aria-label',n.title||label)});
}
for(const [sel,key] of [['[data-search]','Search'],['.workspace main a[href="hub.php?tab=news"]','Notifications'],['.workspace main a[href="hub.php?tab=mine"]','Milestones'],['#fp-widgets summary','Customize']])symbol(document.querySelector(sel),key);
document.querySelectorAll('.arrows button[data-scroll]').forEach(b=>{
 if(!b.hasAttribute('aria-label'))return;
 b.textContent='';symbol(b,Number(b.dataset.scroll)<0?'previous':'next');
});
// Keep moderation in the author row even when the name wraps.
document.querySelectorAll('.post-card .admin-remove-btn').forEach(button=>{
 const form=button.form,author=button.closest('.post-card').querySelector('.post-author');
 if(form&&author&&form.previousElementSibling===author)author.append(form);
});
const removeTemplate=document.querySelector('.set-row .btn-remove');
if(removeTemplate){
 const form=removeTemplate.closest('form');
 if(form)new MutationObserver(()=>form.querySelectorAll('.btn-remove:not([aria-label])').forEach(b=>b.setAttribute('aria-label','Remove set'))).observe(form,{childList:true,subtree:true});
}

const page=location.pathname.split('/').pop();
if(!['contact.php','index.php'].includes(page)){
 const nav=el('nav',null,'fp-bottom');nav.setAttribute('aria-label','Quick access');
 for(const [name,path] of [['Home','dashboard'],['Train','workout_journal'],['Calendar','calendar'],['Meals','nutrition_log'],['Social','community']]){
 const a=el('a',name);
 a.href=path+'.php';if(page===path+'.php'||(page==='hub.php'&&path==='community'))a.setAttribute('aria-current','page');
 symbol(a,name);nav.append(a);
 }
 document.body.append(nav);document.body.classList.add('fp-has-dock');
 if(page==='dashboard.php')document.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();search()}});
}
for(const img of document.images)if(!img.complete){
 img.classList.add('fp-skeleton');const done=()=>img.classList.remove('fp-skeleton');
 img.addEventListener('load',done);img.addEventListener('error',done);
}
document.querySelectorAll('.fp-heat button').forEach(b=>b.onclick=()=>document.querySelector('.fp-heat output').textContent=b.title);
const box=document.getElementById('fp-widgets');
if(box){
 const key='fp-layout:'+location.pathname+':'+box.dataset.user;
 let hidden=new Set();try{hidden=new Set(JSON.parse(localStorage.getItem(key)||'[]'))}catch{}
 document.querySelectorAll('main > :is(.welcome,.browse,.guides,.stats,.fp-week,.split)').forEach((n,i)=>{
 const title=['Welcome','Training & recovery','Health & nutrition','Fitness guides','Your overview','Weekly progress','Today’s activity & goals'][i]||'Section '+i;
 const l=el('label'),c=el('input');c.type='checkbox';c.checked=!hidden.has(title);
 function update(){n.classList.toggle('fp-away',!c.checked);if(n.matches('.stats'))n.previousElementSibling.classList.toggle('fp-away',!c.checked)}
 update();c.onchange=()=>{update();if(c.checked)hidden.delete(title);else hidden.add(title);try{localStorage.setItem(key,JSON.stringify([...hidden]))}catch{fpAlert('Layout changes only apply to this visit.')}};
 l.append(c,document.createTextNode(' '+title));box.querySelector('div').append(l);
 });
}
})();

(()=>{
 const dock=document.querySelector('nav.fp-bottom');
 if(dock){
  const fit=()=>{
   const typing=document.activeElement?.matches('textarea,input:not([type=button],[type=checkbox],[type=radio],[type=submit]),[contenteditable=true]');
   if(typing&&matchMedia('(max-width:900px), (pointer:coarse)').matches)dock.style.setProperty('display','none','important');
   else dock.style.removeProperty('display');
  };
  document.addEventListener('focusin',fit);
  document.addEventListener('focusout',()=>requestAnimationFrame(fit));
  window.visualViewport?.addEventListener('resize',fit);
 }
 const news=document.querySelector('[data-fp-news]'),dm=document.querySelector('[data-fp-dms]'),list=document.querySelector('#fp-notices');
 if(!news&&!dm&&!list)return;
 let busy=false,last='',failures=0,timer;
 function draw(rows){
  const stamp=JSON.stringify(rows);
  if(last===stamp||list.contains(document.activeElement))return;
  const nodes=rows.map(r=>{
   const item=document.createElement('section'),a=document.createElement('a');
   a.href=Number(r.post)?'?tab=feed&post='+Number(r.post):'view_athlete.php?id='+Number(r.actor);
   a.textContent=r.username+' '+r.event_name;
   item.append(Number(r.seen)?'':'● ',a,' · '+r.posted);return item
  });
  if(!nodes.length){const p=document.createElement('p');p.textContent='No notifications yet.';nodes.push(p)}
  list.replaceChildren(...nodes);last=stamp
 }
 async function refresh(){
  clearTimeout(timer);
  if(document.hidden||busy)return;
  busy=true;
  try{
   const res=await fetch('fp-pulse.php'+(list?'?list=1':''),{cache:'no-store',signal:AbortSignal.timeout(10000)});
   if(!res.ok||res.redirected)throw Error();
   const data=await res.json();
   if(news){news.textContent=data.news;news.hidden=news.tagName==='B'&&!data.news}
   if(dm)dm.textContent=data.dm;
   if(list&&Array.isArray(data.list))draw(data.list);
   failures=0
  }catch{failures=Math.min(3,failures+1)}
  finally{busy=false;if(!document.hidden)timer=setTimeout(refresh,12000*2**failures)}
 }
 document.addEventListener('visibilitychange',refresh);
 window.addEventListener('pageshow',refresh);
 timer=setTimeout(refresh,12000);
})();
