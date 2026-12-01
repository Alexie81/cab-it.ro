(function(){
 'use strict';
 const reduced=matchMedia('(prefers-reduced-motion: reduce)');
 document.querySelectorAll('[data-out-tabs]').forEach(group=>{
  const bar=group.querySelector('.out-tabs'),buttons=[...bar.querySelectorAll('[data-out-tab]')],panels=buttons.map(b=>document.getElementById(b.dataset.outTab));
  function select(index,animate=true){buttons.forEach((b,i)=>{b.setAttribute('aria-pressed',String(i===index));panels[i].hidden=i!==index;});if(animate&&!reduced.matches)panels[index].animate([{opacity:0,transform:'translateY(7px)'},{opacity:1,transform:'translateY(0)'}],{duration:280,easing:'cubic-bezier(.2,.7,.2,1)'});}
  buttons.forEach((b,i)=>{b.addEventListener('click',()=>select(i));b.addEventListener('keydown',e=>{if(!['ArrowLeft','ArrowRight','Home','End'].includes(e.key))return;e.preventDefault();const n=e.key==='Home'?0:e.key==='End'?buttons.length-1:(i+(e.key==='ArrowRight'?1:-1)+buttons.length)%buttons.length;buttons[n].focus();select(n);});});
  select(0,false);bar.hidden=false;
 });
 document.querySelectorAll('.out-faq-grid details').forEach(details=>{
  const summary=details.querySelector('summary'),body=details.querySelector('p');let animation=null;
  summary.addEventListener('click',event=>{
   if(reduced.matches)return;event.preventDefault();if(animation)return;
   const opening=!details.open,start=details.offsetHeight;if(opening)details.open=true;
   const end=opening?details.offsetHeight:summary.offsetHeight;
   animation=details.animate([{height:start+'px'},{height:end+'px'}],{duration:300,easing:'cubic-bezier(.2,.7,.2,1)'});
   body.animate([{opacity:opening?0:1,transform:opening?'translateY(-5px)':'translateY(0)'},{opacity:opening?1:0,transform:opening?'translateY(0)':'translateY(-5px)'}],{duration:230,fill:'none'});
   animation.finished.then(()=>{if(!opening)details.open=false;animation=null;}).catch(()=>{animation=null;});
  });
 });
})();
