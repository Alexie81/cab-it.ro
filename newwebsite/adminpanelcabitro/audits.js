(function(){
  'use strict';
  var records=JSON.parse(document.getElementById('audit-records').textContent),detail=document.getElementById('audit-detail'),exportDialog=document.getElementById('audit-export');
  var form=document.getElementById('audit-edit-form'),notes=form.elements.notes,original='';
  document.querySelectorAll('[data-audit-query]').forEach(function(button){button.addEventListener('click',function(){
    var filters=document.querySelector('[data-audit-filters]');filters.elements.q.value=button.dataset.auditQuery;filters.elements.status.value='';filters.elements.period.value='all';filters.elements.period.dispatchEvent(new Event('change'));filters.requestSubmit();
  });});
  document.querySelectorAll('.audit-page-size select').forEach(function(select){select.addEventListener('change',function(){select.form.requestSubmit();});});
  setTimeout(function(){var requested=new URLSearchParams(location.search).get('audit');if(requested)document.querySelector('[data-open-audit="'+Number(requested)+'"]')?.click();},0);
  function snapshot(){return JSON.stringify([form.elements.status.value,notes.value]);}
  function contact(target,label,href,demo){
    target.replaceChildren();if(!label){target.textContent='Nespecificat';return;}
    var element=document.createElement(!demo&&href?'a':'span');element.textContent=label;
    if(element.tagName==='A'){element.href=href;if(/^https?:/.test(href)){element.target='_blank';element.rel='noopener noreferrer';}}
    target.append(element);
  }
  document.querySelectorAll('[data-open-audit]').forEach(function(button){button.addEventListener('click',function(){
    var row=records.find(function(item){return String(item.id)===button.dataset.openAudit;});if(!row)return;
    var demo=Number(row.is_demo)===1;
    detail.querySelector('h2').textContent=row.name;detail.querySelector('[data-audit-id]').textContent='SOLICITAREA #'+row.id;
    detail.querySelector('[data-demo-notice]').hidden=!demo;
    detail.querySelector('[data-audit-source]').textContent=row.source_label||'Sursă necunoscută';
    detail.querySelector('[data-audit-landing]').textContent=row.landing_page?'Prima pagină: '+row.landing_page:'';
    detail.querySelector('[data-audit-contact-page]').textContent=row.contact_page?'Solicitare din: '+row.contact_page:'';
    contact(detail.querySelector('[data-audit-website]'),row.website_url,row.safe_website,demo);
    contact(detail.querySelector('[data-audit-email]'),row.email,'',demo);
    contact(detail.querySelector('[data-audit-phone]'),row.phone,'',demo);
    var raw=String(row.phone||'').trim(), digits=raw.replace(/\D/g,'');
    if(digits.startsWith('00'))digits=digits.slice(2);
    else if(/^0[237]\d{8}$/.test(digits))digits='40'+digits.slice(1);
    var valid=!demo&&/^[1-9]\d{7,14}$/.test(digits);
    [['[data-audit-call]','tel:+'],['[data-audit-whatsapp]','https://wa.me/']].forEach(function(pair){
      var link=detail.querySelector(pair[0]);link.removeAttribute('href');link.setAttribute('aria-disabled',String(!valid));
      if(valid){link.href=pair[1]+digits;link.removeAttribute('tabindex');link.removeAttribute('title');}
      else{link.tabIndex=-1;link.title=demo?'Contact fictiv pentru demonstrație':'Număr de telefon indisponibil';}
    });
    detail.querySelector('[data-audit-received]').textContent=row.received_label;detail.querySelector('[data-audit-delivered]').textContent=row.delivered_label==='—'?'În așteptare':row.delivered_label;
    detail.querySelectorAll('[name=id]').forEach(function(input){input.value=row.id;});
    form.elements.status.value=['new','in_progress','delivered'].includes(row.status)?row.status:'new';notes.value=row.notes||'';updateCount();original=snapshot();
    window.CmsDialogs.open(detail);
  });});
  function updateCount(){detail.querySelector('[data-notes-count]').textContent=Array.from(notes.value).length.toLocaleString('ro-RO');}
  notes.addEventListener('input',updateCount);
  detail.beforeClose=async function(){return original===snapshot() || !!(await window.CmsDialogs.ask({kind:'unsaved',title:'Păstrezi modificările?',message:'Statusul sau notițele au fost modificate. Continuă editarea pentru a le salva sau revino la listă fără aceste schimbări.',cancel:'Continuă editarea',accept:'Renunță la modificări'}));};
  form.addEventListener('submit',function(){detail.beforeClose=null;});
  document.querySelector('[data-open-export]').addEventListener('click',function(){window.CmsDialogs.open(exportDialog);});
  document.querySelectorAll('[data-period]').forEach(function(select){
    var owner=select.form,range=owner.querySelector('[data-date-range]'),from=owner.elements.from,until=owner.elements.until;
    function sync(){var custom=select.value==='custom';range.hidden=!custom;from.required=until.required=custom;from.disabled=until.disabled=!custom;until.min=from.value;until.setCustomValidity(custom&&until.value&&until.value<from.value?'Data de sfârșit trebuie să fie după data de început.':'');}
    select.addEventListener('change',sync);from.addEventListener('change',sync);until.addEventListener('change',sync);sync();
  });
  var exportForm=document.getElementById('audit-export-form'),busy=false;
  exportForm.addEventListener('submit',async function(event){
    event.preventDefault();if(busy)return;busy=true;
    var button=exportDialog.querySelector('[type=submit]'),feedback=exportDialog.querySelector('[data-export-feedback]');button.disabled=true;button.setAttribute('aria-busy','true');feedback.hidden=false;feedback.textContent='Pregătim fișierul Excel…';
    try{
      var response=await fetch('index.php?'+new URLSearchParams(new FormData(exportForm)),{credentials:'same-origin',cache:'no-store'});
      if(!response.ok||!response.headers.get('Content-Type')?.includes('spreadsheetml'))throw new Error('Exportul nu a putut fi creat. Verifică sesiunea și încearcă din nou.');
      var blob=await response.blob(),url=URL.createObjectURL(blob),link=document.createElement('a');
      var filename=(response.headers.get('Content-Disposition')||'').match(/filename="?([^";]+)/);
      link.href=url;link.download=filename?filename[1]:'audituri-cabit.xlsx';document.body.append(link);link.click();link.remove();setTimeout(function(){URL.revokeObjectURL(url);},60000);
      feedback.textContent='Fișierul Excel este pregătit. Îl găsești în descărcări.';
    }catch(error){feedback.textContent=error.message;}finally{busy=false;button.disabled=false;button.removeAttribute('aria-busy');}
  });
})();
