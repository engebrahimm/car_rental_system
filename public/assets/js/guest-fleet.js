(()=>{
  const viewport=document.querySelector('[data-fleet-carousel]');
  const track=document.querySelector('[data-fleet-track]');
  if(!viewport||!track)return;
  const originalCards=[...track.children];
  if(!originalCards.length)return;
  const dotsWrap=document.querySelector('[data-fleet-dots]');
  const previous=document.querySelector('[data-fleet-prev]');
  const next=document.querySelector('[data-fleet-next]');
  const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
  const rows=Math.max(1,Number(viewport.dataset.fleetRows)||1);
  const originalColumns=Math.ceil(originalCards.length/rows);
  const looping=rows>1&&originalColumns>1;
  if(looping){
    originalCards.forEach(card=>{
      const clone=card.cloneNode(true);
      clone.dataset.fleetClone='1';
      track.append(clone);
    });
  }
  const cards=[...track.children];
  let index=0,timer=0,resetTimer=0,visible=3,maxIndex=0;
  const measure=()=>{
    const width=viewport.clientWidth;
    visible=rows>1?(width<768?1:width<992?2:3):(width<768?1:width<992?2:3);
    track.style.setProperty('--fleet-visible-columns',String(visible));
    maxIndex=looping?Math.max(0,originalColumns-1):Math.max(0,originalColumns-visible);
    index=looping?index%originalColumns:Math.min(index,maxIndex);
    renderDots();
    move(false);
  };
  const step=()=>cards[0]?(cards[0].getBoundingClientRect().width+20):0;
  const move=(animate=true)=>{
    track.style.transitionDuration=animate?'.85s':'0s';
    track.style.transform=`translate3d(${-index*step()}px,0,0)`;
    dotsWrap?.querySelectorAll('button').forEach((dot,i)=>dot.classList.toggle('active',i===(index%originalColumns)));
  };
  const go=value=>{index=value>maxIndex?0:value<0?maxIndex:value;move(true)};
  const nextStep=()=>{
    if(!looping){go(index+1);return}
    clearTimeout(resetTimer);
    index+=1;
    move(true);
    if(index===originalColumns){
      resetTimer=setTimeout(()=>{index=0;move(false)},900);
    }
  };
  const previousStep=()=>{
    if(!looping){go(index-1);return}
    clearTimeout(resetTimer);
    if(index===0){
      index=originalColumns;
      move(false);
      requestAnimationFrame(()=>requestAnimationFrame(()=>{index=originalColumns-1;move(true)}));
      return;
    }
    index-=1;
    move(true);
  };
  const renderDots=()=>{
    if(!dotsWrap)return;
    dotsWrap.innerHTML='';
    for(let i=0;i<=maxIndex;i++){
      const dot=document.createElement('button');
      dot.type='button';dot.className='guest-fleet-dot'+(i===index?' active':'');
      dot.setAttribute('aria-label',`${i+1}`);dot.addEventListener('click',()=>{clearTimeout(resetTimer);index=i;move(true);restart()});
      dotsWrap.append(dot);
    }
  };
  const stop=()=>{if(timer)clearInterval(timer);timer=0};
  const start=()=>{if(reduced||maxIndex===0)return;stop();timer=setInterval(nextStep,3000)};
  const restart=()=>{stop();start()};
  previous?.addEventListener('click',()=>{previousStep();restart()});
  next?.addEventListener('click',()=>{nextStep();restart()});
  document.addEventListener('visibilitychange',()=>document.hidden?stop():start());
  let resizeTimer=0;
  addEventListener('resize',()=>{clearTimeout(resizeTimer);resizeTimer=setTimeout(()=>{clearTimeout(resetTimer);measure();start()},120)});
  measure();start();
})();
