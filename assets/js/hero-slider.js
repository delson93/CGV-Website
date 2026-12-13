(() => {
  'use strict';
  const root=document.querySelector('.hero');
  const controls=root?.querySelector('.builder-hero-slider');
  const slides=Array.from(root?.querySelectorAll('[data-hero-slide]') || []);
  if(!controls || slides.length < 2) return;
  const video=root.querySelector('.hero-video');
  let selected=0;
  function show(i){
    selected=(i+slides.length)%slides.length;
    slides.forEach((img,index)=>{img.hidden=index!==selected;});
    if(video) video.hidden=selected!==0;
    controls.querySelector('[aria-live]').textContent=(selected+1)+' / '+slides.length;
  }
  controls.querySelector('[data-hero-prev]').addEventListener('click',()=>show(selected-1));
  controls.querySelector('[data-hero-next]').addEventListener('click',()=>show(selected+1));
  controls.hidden=false;
})();
