(function(){
 'use strict';
 const reduced=matchMedia('(prefers-reduced-motion: reduce)');
 document.querySelectorAll('[data-out-tabs]').forEach(group=>{
  const bar=group.querySelector('.out-tabs'),buttons=[...bar.querySelectorAll('[data-out-tab]')],panels=buttons.map(b=>document.getElementById(b.dataset.outTab));
  function select(index,animate=true){buttons.forEach((b,i)=>{b.setAttribute('aria-pressed',String(i===index));panels[i].hidden=i!==index;});if(animate&&!reduced.matches)panels[index].animate([{opacity:0,transform:'translateY(7px)'},{opacity:1,transform:'translateY(0)'}],{duration:280,easing:'cubic-bezier(.2,.7,.2,1)'});}
  buttons.forEach((b,i)=>{b.addEventListener('click',()=>select(i));b.addEventListener('keydown',e=>{if(!['ArrowLeft','ArrowRight','Home','End'].includes(e.key))return;e.preventDefault();const n=e.key==='Home'?0:e.key==='End'?buttons.length-1:(i+(e.key==='ArrowRight'?1:-1)+buttons.length)%buttons.length;buttons[n].focus();select(n);});});
  select(0,false);bar.hidden=false;
 });
 // Match the @supports rule in seo-service.css. Starting another animation on
 // the answer would make ::details-content collapse again when open is cleared.
 const usesNativeTransition = window.CSS?.supports('interpolate-size: allow-keywords');
 document.querySelectorAll('.out-faq-grid details').forEach(details => {
   if (usesNativeTransition && details.closest('.seo-page')) return;
   const summary = details.querySelector('summary');
   const answer = details.querySelector('p');
   const icon = summary?.querySelector('span[aria-hidden="true"]');
   if (!summary || !answer?.animate) return;

   let animation = null;
   let expanding = false;
   function settle() {
     const finished = animation;
     animation = null;
     details.open = expanding;
     if (icon) icon.style.removeProperty('transform');
     finished.onfinish = finished.oncancel = null;
     finished.cancel();
   }

   summary.addEventListener('click', event => {
     if (event.defaultPrevented) return;
     if (reduced.matches) {
       if (animation) settle();
       return; // Native details interaction, including keyboard activation.
     }
     event.preventDefault();
     expanding = animation ? !expanding : !details.open;
     if (icon) icon.style.transform = expanding ? 'rotate(45deg)' : 'rotate(0deg)';
     if (animation) {
       animation.reverse();
       return;
     }

     // Animate only the answer. The summary and the border never change height.
     details.open = true;
     const natural = {
       height: answer.getBoundingClientRect().height + 'px',
       paddingBottom: getComputedStyle(answer).paddingBottom,
       opacity: 1
     };
     const folded = { height: '0px', paddingBottom: '0px', opacity: 0 };
     animation = answer.animate(expanding ? [folded, natural] : [natural, folded], {
       duration: 300, easing: 'cubic-bezier(.35,0,.2,1)', fill: 'both'
     });
     // Hold the final frame until the native open state is in sync.
     animation.onfinish = animation.oncancel = settle;
   });
 });
})();
