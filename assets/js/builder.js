(() => {
  'use strict';
  const find = id => document.getElementById(id);
  const pages = JSON.parse(find('builder-data').textContent);
  const page = find('builder-page');
  const part = find('builder-part');
  const preview = find('builder-preview');
  const editor = find('builder-panel');
  const actions = find('builder-actions');
  const message = find('builder-message');
  const labels = { copy:'Text & labels', homepage:'Text, images & slider', offerings:'Space cards & images', gallery:'Photos & videos', about:'About content', contact:'Links & contact details', bookings:'Packages & content', comparison:'Comparison content', seo:'Search & FAQs', appearance:'Theme' };
  let key = 'home';
  let active = 0;
  let dirty = false;
  let attemptedSave = false;
  const here = () => pages[key].parts[active];
  const canLeave = () => !dirty || window.confirm('Discard unsaved edits in this panel?');
  function highlight(scroll) {
    const d = preview.contentDocument;
    if (!d) return;
    d.querySelector('[data-cgv-selected]')?.removeAttribute('data-cgv-selected');
    const el = d.querySelector(here()[1]);
    if (el) {
      el.setAttribute('data-cgv-selected','');
      if (scroll) el.scrollIntoView({block:'start'});
    }
  }
  function panel(name, filter = '', btn = null, item = '') {
    const u = new URL(name === 'seo' ? 'seo.php' : 'index.php', location.href);
    if (name !== 'seo') u.searchParams.set('page',name);
    u.searchParams.set('embedded','1');
    if (filter) u.searchParams.set('part',filter);
    if (item) u.searchParams.set('item',item);
    for (const b of actions.querySelectorAll('button')) b.setAttribute('aria-pressed',String(btn===b));
    dirty = false;
    attemptedSave = false;
    message.textContent = 'Editing: ' + (labels[name] || name);
    editor.src = u.href;
  }
  function choose(i, opts = {}) {
    if (!opts.skipGuard && !canLeave()) { part.value=String(active); return false; }
    active = i;
    part.value=String(i);
    actions.replaceChildren();
    const cfg = here();
    for (let n=2; n<cfg.length; n+=2) {
      const [name, filter] = cfg.slice(n,n+2);
      const b = document.createElement('button');
      b.type='button';
      b.className='secondary';
      b.textContent=labels[name] || name;
      b.setAttribute('aria-pressed','false');
      b.dataset.name=name;
      b.dataset.filter=filter || '';
      b.addEventListener('click', () => { if(canLeave()) panel(name,filter,b,opts.item || ''); });
      actions.append(b);
    }
    const b = (opts.name && [...actions.children].find(x=>x.dataset.name===opts.name)) || actions.firstElementChild;
    if (b) panel(b.dataset.name,b.dataset.filter,b,opts.item || '');
    highlight(Boolean(opts.scroll));
    return true;
  }
  function changePage(value) {
    key = value;
    part.replaceChildren(...pages[key].parts.map(([label],i)=>new Option(label,String(i))));
    const path = pages[key].path;
    find('builder-live').href = path;
    preview.src=path;
    choose(0,{skipGuard:true});
  }
  page.addEventListener('change', () => { if (canLeave()) changePage(page.value); else page.value=key; });
  part.addEventListener('change', () => choose(Number(part.value),{scroll:true}));
  const shell=preview.closest('.builder-preview-shell');
  function resizePreview(){
    const scale=shell.clientWidth/1280;
    if (scale>0) {
      shell.style.setProperty('--preview-scale',String(scale));
      shell.style.setProperty('--preview-frame-height',String(Math.floor(shell.clientHeight/scale))+'px');
    }
  }
  if (typeof ResizeObserver!=='undefined') new ResizeObserver(resizePreview).observe(shell);
  resizePreview();
  for(const b of document.querySelectorAll('.builder-devices button[data-size]')) {
    b.addEventListener('click',()=>{
      preview.closest('.builder-preview-shell').dataset.size=b.dataset.size;
      for(const other of b.parentElement.children) other.setAttribute('aria-pressed',String(b===other));
    });
  }
  for(const b of document.querySelectorAll('[data-global-panel]')) b.addEventListener('click',()=>{ if(canLeave()) panel(b.dataset.globalPanel); });
  const refresh = () => {
    const u=new URL(pages[key].path,location.href);
    u.searchParams.set('_preview',Date.now());
    preview.src=u.href;
  };
  find('builder-refresh').addEventListener('click',refresh);
  preview.addEventListener('load',()=>{
    const d=preview.contentDocument;
    if (!d?.body) {message.textContent='This page cannot be framed. Use Open live page and the section list.';return;}
    const style=d.createElement('style');
    style.textContent=`
      .loader,.cursor,.motion-toggle{display:none!important}
      [data-reveal] {opacity:1!important;transform:none!important;visibility:visible!important}
      .w>span{animation:none!important;transform:none!important;opacity:1!important}
      body>header{z-index:10}
      iframe{pointer-events:none}
      [data-cgv-selected]{outline:3px dashed #2888ff!important;outline-offset:-3px;scroll-margin-top:100px}
      [data-cgv-marker]{position:relative!important}
      button.cgv-editor-marker{position:absolute!important;top:.55rem;right:.55rem;z-index:15;background:#1743a2;color:white;border:1px solid white;border-radius:6px;padding:.42rem .7rem;line-height:1.2;font:600 13px system-ui;cursor:pointer}
      #home > button.cgv-editor-marker{top:6.5rem}
      #gallery button.cgv-editor-marker{right:1.5rem}
      .dock{opacity:1!important;visibility:visible!important;transform:none!important}
    `;
    d.head.append(style);
    const sections=pages[key].parts.map((row,i)=>[d.querySelector(row[1]),i]).filter(([node])=>node);
    sections.forEach(([node,i])=>{
      if (node.matches('img')) return;
      if (d.defaultView.getComputedStyle(node).position==='static') node.setAttribute('data-cgv-marker','');
      const edit=d.createElement('button');
      edit.type='button';edit.className='cgv-editor-marker';edit.textContent='Edit';
      edit.setAttribute('aria-label','Edit '+pages[key].parts[i][0]);
      edit.dataset.section=String(i);node.prepend(edit);
    });
    d.addEventListener('click',e=>{
      if (!(e.target instanceof d.defaultView.Element)) return;
      if (e.target.closest('a,button,input,select,label')) e.preventDefault();
      const marker=e.target.closest('button.cgv-editor-marker');
      if (marker) {choose(Number(marker.dataset.section));return;}
      const media=e.target.closest('[data-builder-item]');
      const section=sections.filter(([node])=>node.contains(e.target)).at(-1);
      if (section) choose(section[1],{item:media?.dataset.builderItem || '',name:media?.dataset.builderPanel || ''});
    },true);
    d.addEventListener('submit',e=>e.preventDefault(),true);
    highlight(active!==0);
  });
  async function updateScores() {
    try {
      const r=await fetch('index.php?page=builder&scores=1',{credentials:'same-origin',cache:'no-store'});
      if(!r.ok)return;
      for(const [k,item] of Object.entries(await r.json())){
        const out=document.querySelector('[data-score='+k+']');
        const list=document.querySelector('[data-checks='+k+']');
        if(out)out.textContent=item.score;
        if(list)list.replaceChildren(...item.checks.map(check=>{
          const li=document.createElement('li');li.textContent=(check.pass?'Pass: ':'Improve: ')+check.label;return li;
        }));
      }
    } catch { /* Reloading the workspace will recompute the checks. */ }
  }
  editor.addEventListener('load',()=>{
    const d=editor.contentDocument;
    if (!d?.body) return;
    const wasSaving=attemptedSave;
    attemptedSave=false;
    if (wasSaving && d.querySelector('.notice') && !d.querySelector('.error')) {
      dirty=false;
      message.textContent='Published. Preview and scores refreshed.';
      refresh();
      updateScores();
    } else if (wasSaving && d.querySelector('.error')) {
      dirty=true;
      message.textContent='The change was not published. Review the error in the editor.';
    }
    d.addEventListener('input',()=>{dirty=true;});
    d.addEventListener('change',()=>{dirty=true;});
    d.addEventListener('submit',()=>{attemptedSave=true;});
    if (!d.body.classList.contains('admin-embedded')) message.textContent='Editor session expired or frame unavailable. Reload this workspace.';
  });
  window.addEventListener('beforeunload',e=>{ if (dirty && !attemptedSave) {e.preventDefault(); e.returnValue='';} });
  if(matchMedia('(max-width:680px)').matches) document.querySelector('button[data-size=mobile]').click();
  changePage(page.value);
})();
