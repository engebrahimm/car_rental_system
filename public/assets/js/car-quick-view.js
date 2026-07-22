(()=>{
  const modal=document.querySelector('[data-car-modal]');
  const content=modal?.querySelector('[data-car-modal-content]');
  const dialog=modal?.querySelector('.car-modal-dialog');
  const title=document.getElementById('carModalTitle');
  if(!modal||!content||!dialog)return;
  const loading=content.innerHTML;
  let opener=null,controller=null,imageTimer=0;
  const stopImages=()=>{if(imageTimer)clearInterval(imageTimer);imageTimer=0};
  const startImages=()=>{
    stopImages();
    const image=content.querySelector('[data-quick-main-image]');
    if(!image)return;
    let images=[];
    try{images=JSON.parse(image.dataset.quickImages||'[]')}catch(error){images=[]}
    if(images.length<2)return;
    let index=Math.max(0,images.indexOf(image.getAttribute('src')));
    const dots=[...content.querySelectorAll('.car-quick-image-progress span')];
    imageTimer=setInterval(()=>{
      index=(index+1)%images.length;
      image.classList.add('is-changing');
      const next=new Image();
      next.onload=()=>{image.src=images[index];dots.forEach((dot,i)=>dot.classList.toggle('active',i===index));requestAnimationFrame(()=>image.classList.remove('is-changing'))};
      next.src=images[index];
    },3000);
  };
  const close=()=>{
    controller?.abort();controller=null;stopImages();
    modal.hidden=true;modal.setAttribute('aria-hidden','true');
    document.documentElement.classList.remove('car-modal-open');
    document.body.classList.remove('car-modal-open');
    content.innerHTML=loading;
    opener?.focus?.();opener=null;
  };
  const open=async anchor=>{
    opener=anchor;controller?.abort();controller=new AbortController();
    modal.hidden=false;modal.setAttribute('aria-hidden','false');
    document.documentElement.classList.add('car-modal-open');document.body.classList.add('car-modal-open');
    content.innerHTML=loading;dialog.scrollTop=0;
    modal.querySelector('[data-car-modal-close]')?.focus();
    const url=new URL(anchor.href,location.href);url.searchParams.set('quick','1');url.searchParams.set('lang',document.documentElement.lang||'ar');
    try{
      const response=await fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'},signal:controller.signal});
      if(!response.ok)throw new Error('load');
      content.innerHTML=await response.text();
      const view=content.querySelector('[data-quick-title]');
      if(title&&view)title.textContent=view.dataset.quickTitle||title.textContent;
      startImages();
    }catch(error){if(error.name==='AbortError')return;location.href=anchor.href}
  };
  document.addEventListener('click',event=>{
    const closeButton=event.target.closest('[data-car-modal-close]');
    if(closeButton){event.preventDefault();close();return}
    const anchor=event.target.closest('a[href*="car-details.php?id="]');
    if(!anchor||event.button!==0||event.metaKey||event.ctrlKey||event.shiftKey||event.altKey)return;
    event.preventDefault();open(anchor);
  });
  document.addEventListener('keydown',event=>{if(event.key==='Escape'&&!modal.hidden)close()});
})();
