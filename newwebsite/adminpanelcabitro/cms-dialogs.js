(function () {
  'use strict';
  var reduce = matchMedia('(prefers-reduced-motion: reduce)');
  var mobile = matchMedia('(max-width:620px)');
  function sheet(dialog){return mobile.matches||(dialog.classList.contains('cms-notice-panel')&&matchMedia('(max-width:820px)').matches);}
  var state = new WeakMap(), active = new Set();
  function duration(ms) { return reduce.matches ? 0 : ms; }
  function animate(dialog, frames, ms) { return dialog.animate(frames,{duration:duration(ms),easing:'cubic-bezier(.22,.8,.25,1)',fill:'both'}); }
  function setup(dialog) {
    if (state.has(dialog)) return;
    var data = {closing:false, origin:null, animation:null}; state.set(dialog,data);
    dialog.querySelectorAll('[data-dialog-close]').forEach(function (button) { button.addEventListener('click',function () { close(dialog); }); });
    dialog.addEventListener('cancel', function (event) { event.preventDefault(); close(dialog); });
    var backdropDown = false;
    function outside(event) { var r=dialog.getBoundingClientRect();return event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom; }
    dialog.addEventListener('pointerdown',function(event){backdropDown=event.target===dialog&&outside(event);});
    dialog.addEventListener('click',function(event){if(backdropDown&&event.target===dialog&&outside(event))close(dialog);backdropDown=false;});
    dialog.querySelectorAll('[data-dialog-grip],[data-dialog-drag]').forEach(function(grip) {
      var start=null, delta=0;
      grip.addEventListener('pointerdown',function(event){
        if(!sheet(dialog)||data.closing||event.button!==0||event.target.closest('button,a,input,select,textarea'))return;
        start=event.clientY;delta=0;grip.setPointerCapture(event.pointerId);
        if(data.animation)data.animation.cancel();
      });
      grip.addEventListener('pointermove',function(event){if(start===null)return;delta=Math.max(0,event.clientY-start);dialog.style.transform='translateY('+delta+'px)';});
      function release(){if(start===null)return;start=null;if(delta>80){close(dialog);}else{var a=animate(dialog,[{transform:'translateY('+delta+'px)'},{transform:'translateY(0)'}],300);a.finished.catch(function(){}).then(function(){a.cancel();dialog.style.transform='';});}}
      grip.addEventListener('pointerup',release);grip.addEventListener('pointercancel',release);
    });
  }
  function open(dialog, options) {
    options=options||{};
    setup(dialog);var data=state.get(dialog);if(dialog.open)return;
    data.origin=document.activeElement;data.closing=false;dialog.style.transform='';dialog.classList.remove('is-leaving');
    if(options.modal===false)dialog.show();else{dialog.showModal();active.add(dialog);document.documentElement.classList.add('cms-dialog-open');}
    data.animation=animate(dialog,[{opacity:0,transform:sheet(dialog)?'translateY(100%)':'translateY(18px) scale(.97)'},{opacity:1,transform:'translateY(0) scale(1)'}],440);
    data.animation.finished.catch(function(){}).then(function(){if(!data.closing)data.animation.cancel();});
    var focus=dialog.querySelector('[data-dialog-focus], h2');if(focus&&options.focus!==false)focus.focus({preventScroll:true});
  }
  async function close(dialog,result) {
    var data=state.get(dialog);if(!dialog.open||data.closing)return;
    data.closing=true;
    if(dialog.beforeClose && !(await dialog.beforeClose())){data.closing=false;dialog.style.transform='';return;}
    if(data.animation)data.animation.cancel();
    var from=getComputedStyle(dialog).transform;dialog.classList.add('is-leaving');
    data.animation=animate(dialog,[{opacity:1,transform:from==='none'?'translateY(0)':from},{opacity:0,transform:sheet(dialog)?'translateY(100%)':'translateY(12px) scale(.98)'}],260);
    await data.animation.finished.catch(function(){});data.animation.cancel();dialog.style.transform='';
    dialog.close();active.delete(dialog);if(!active.size)document.documentElement.classList.remove('cms-dialog-open');
    if(data.origin&&data.origin.isConnected)data.origin.focus({preventScroll:true});
    if(data.resolve){var resolve=data.resolve;data.resolve=null;resolve(result===undefined?null:result);dialog.remove();}
  }
  function ask(options) {
    return new Promise(function(resolve){
      var dialog=document.createElement('dialog');dialog.className='cms-dialog cms-question';
      dialog.innerHTML='<div class="cms-dialog-grip" data-dialog-grip aria-hidden="true"><span></span></div><button type="button" class="cms-dialog-x" data-dialog-close aria-label="Închide"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m7 7 10 10M17 7 7 17"/></svg></button><div class="cms-question-symbol" aria-hidden="true"></div><h2 tabindex="-1"></h2><p></p><form><label class="cms-question-input"><span></span><input data-dialog-focus></label><div class="cms-dialog-actions"><button type="button" data-dialog-close class="cms-dialog-secondary">Anulează</button><button type="submit" class="cms-dialog-primary admin-popup__close"></button></div></form>';
      var id='cms-question-'+Math.random().toString(36).slice(2);var title=dialog.querySelector('h2');title.id=id;dialog.setAttribute('aria-labelledby',id);title.textContent=options.title||'Confirmă acțiunea';
      var message=dialog.querySelector('p');message.id=id+'-description';message.textContent=options.message||'';dialog.setAttribute('aria-describedby',message.id);
      dialog.querySelector('.cms-question-symbol').textContent=options.danger?'!':(options.notice?'i':'+');
      if(options.cancel)dialog.querySelector('.cms-dialog-secondary').textContent=options.cancel;
      if(options.kind==='unsaved'){
        dialog.classList.add('is-unsaved');
        dialog.querySelector('.cms-question-symbol').innerHTML='<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 5H8a3 3 0 0 0-3 3v17a3 3 0 0 0 3 3h12a3 3 0 0 0 3-3v-6M10 12h6m-6 5h4m-4 5h3m8-16 5 5M18 19l-1 5 5-1 8-8-4-4-8 8Z"/></svg><i></i>';
      }
      var label=dialog.querySelector('label'),input=dialog.querySelector('input');label.hidden=!options.input;label.querySelector('span').textContent=options.message||'Valoare';
      if(options.input){input.type=options.type||'text';input.value=options.value||'';input.required=true;if(options.min!==undefined)input.min=options.min;if(options.max!==undefined)input.max=options.max;}
      else input.removeAttribute('data-dialog-focus');
      var accept=dialog.querySelector('[type=submit]');accept.textContent=options.accept||'Confirmă';if(options.danger)accept.classList.add('is-danger');
      if(options.notice)dialog.querySelector('.cms-dialog-secondary').hidden=true;
      document.body.append(dialog);setup(dialog);state.get(dialog).resolve=resolve;
      dialog.querySelector('form').addEventListener('submit',function(event){event.preventDefault();close(dialog,options.input?input.value:true);});
      open(dialog);
    });
  }
  var confirmed=new WeakSet(),pending=new WeakSet();
  document.addEventListener('submit',async function(event){
    var form=event.target;if(!form.matches('form[data-confirm]'))return;
    if(confirmed.has(form)){confirmed.delete(form);return;}
    event.preventDefault();event.stopImmediatePropagation();if(pending.has(form))return;pending.add(form);
    var submitter=event.submitter;
    var answer=await ask({title:'Ștergi această înregistrare?',message:form.dataset.confirm,accept:'Șterge definitiv',danger:true});
    pending.delete(form);if(answer){confirmed.add(form);form.requestSubmit(submitter);}
  },true);
  window.CmsDialogs={open:open,close:close,ask:ask};
})();
