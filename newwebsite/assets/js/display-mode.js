/* Seasonal presentation hooks. Visual themes are added separately. */
(()=>{'use strict';if(window.__cabitDisplayMode)return;window.__cabitDisplayMode=true;let timer;
async function update(){clearTimeout(timer);if(document.hidden)return;let delay=60000;
try{const r=await fetch('/display-mode.php',{cache:'no-store',credentials:'omit'});if(!r.ok)throw Error();const v=await r.json();if(!['standard','national-day','christmas','new-year'].includes(v.mode))throw Error();document.documentElement.dataset.displayMode=v.mode;window.dispatchEvent(new CustomEvent('cabit:display-mode',{detail:{mode:v.mode,label:v.label}}));if(v.next_change)delay=Math.min(delay,Math.max(1000,(v.next_change-v.server_time)*1000));}catch(_){document.documentElement.dataset.displayMode='standard';}
timer=setTimeout(update,delay);}document.addEventListener('visibilitychange',update);update();})();
