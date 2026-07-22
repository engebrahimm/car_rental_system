(()=>{
  const viewport=document.querySelector('[data-fleet-carousel]');
  const track=document.querySelector('[data-fleet-track]');
  if(!viewport||!track)return;
  const cards=[...track.children];
  const dotsWrap=document.querySelector('[data-fleet-dots]');
  const previous=document.querySelector('[data-fleet-prev]');
  const next=document.querySelector('[data-fleet-next]');
  const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
  let index=0,timer=0,visible=3,maxIndex=0;
  const measure=()=>{
    const width=viewport.clientWidth;
    visible=width<768?1:width<992?2:3;
    maxIndex=Math.max(0,cards.length-visible);
    index=Math.min(index,maxIndex);
    renderDots();
    move(false);
  };
  const step=()=>cards[0]?(cards[0].getBoundingClientRect().width+20):0;
  const move=(animate=true)=>{
    track.style.transitionDuration=animate?'.85s':'0s';
    track.style.transform=`translate3d(${-index*step()}px,0,0)`;
    dotsWrap?.querySelectorAll('button').forEach((dot,i)=>dot.classList.toggle('active',i===index));
  };
  const go=value=>{index=value>maxIndex?0:value<0?maxIndex:value;move(true)};
  const renderDots=()=>{
    if(!dotsWrap)return;
    dotsWrap.innerHTML='';
    for(let i=0;i<=maxIndex;i++){
      const dot=document.createElement('button');
      dot.type='button';dot.className='guest-fleet-dot'+(i===index?' active':'');
      dot.setAttribute('aria-label',`${i+1}`);dot.addEventListener('click',()=>{go(i);restart()});
      dotsWrap.append(dot);
    }
  };
  const stop=()=>{if(timer)clearInterval(timer);timer=0};
  const start=()=>{if(reduced||maxIndex===0)return;stop();timer=setInterval(()=>go(index+1),3000)};
  const restart=()=>{stop();start()};
  previous?.addEventListener('click',()=>{go(index-1);restart()});
  next?.addEventListener('click',()=>{go(index+1);restart()});
  document.addEventListener('visibilitychange',()=>document.hidden?stop():start());
  let resizeTimer=0;
  addEventListener('resize',()=>{clearTimeout(resizeTimer);resizeTimer=setTimeout(()=>{measure();start()},120)});
  measure();start();
})();
