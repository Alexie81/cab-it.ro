/* CAB-IT contact measurement: local attribution and consent-aware Google events. */
(function () {
  'use strict';
  if (window.__cabitTrackingInitialized || window.__CABIT_OFFER_PREVIEW__ || /\/adminpanelcabitro\//.test(location.pathname)) return;
  window.__cabitTrackingInitialized = true;
  var script = document.currentScript;
  var endpoint = script && script.src ? new URL('../../site-event.php', script.src) : null;
  var capturedAudits = Object.create(null), pageViewed = false, lastClick = '', lastClickAt = 0;
  var placements = ['hero','mid-page','final','sticky','header','footer','assistant','page'];
  function allowed() {
    return navigator.doNotTrack !== '1' && navigator.globalPrivacyControl !== true && window.__cabitAnalyticsConsent !== false;
  }
  function id() {
    if (window.crypto && window.crypto.randomUUID) return window.crypto.randomUUID();
    return Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2);
  }
  function token(value) {
    return /^[a-z0-9][a-z0-9_.-]{0,79}$/i.test(value || '') && !/\d{7,}/.test(value) ? value.toLowerCase() : '';
  }
  function context() {
    var url = new URL(location.href), referrer = '';
    try { var ref = new URL(document.referrer); referrer = ref.origin === url.origin ? 'internal' : ref.hostname.replace(/^www\./,''); } catch (_) {}
    return {page:url.pathname, source:token(url.searchParams.get('utm_source')),
      medium:token(url.searchParams.get('utm_medium')), campaign:token(url.searchParams.get('utm_campaign')),
      paid_google:url.searchParams.has('gclid') || url.searchParams.has('gbraid') || url.searchParams.has('wbraid'), referrer:token(referrer)};
  }
  function record(name, extra, accepted) {
    if (!allowed() || !endpoint || endpoint.origin !== location.origin || !window.fetch) return;
    var payload = Object.assign(context(),extra || {},{event:name,id:id()});
    window.fetch(endpoint.href,{method:'POST',body:JSON.stringify(payload),keepalive:true,
      credentials:'same-origin',referrerPolicy:'no-referrer',headers:{'Content-Type':'application/json'}}).then(function(response){if(response.ok && response.headers.get('X-Cabit-Measurement')==='recorded' && accepted)accepted();}).catch(function () {});
  }
  function visiblePage() {
    if (pageViewed || !allowed() || document.prerendering || document.visibilityState === 'hidden') return;
    pageViewed = true; record('views');
  }
  function emit(name, parameters) {
    if (!allowed() || typeof window.gtag !== 'function') return false;
    // Do not forward query strings, contact values or message text to Google.
    var data = Object.assign({send_to:'G-QPKXFL2GW9',page_location:location.origin+location.pathname,
      page_referrer:context().referrer === 'internal' ? location.origin : ''},parameters);
    try { window.gtag('event',name,data); return true; } catch (_) { return false; }
  }
  function placement(link) {
    var value = link.getAttribute('data-placement');
    if (placements.indexOf(value) !== -1) return value;
    if (link.closest('[data-site-header], .next-header, .cabit-global-header, .cabit-global-drawer')) return 'header';
    if (link.closest('footer')) return 'footer';
    if (link.closest('.cabi-ai-panel')) return 'assistant';
    if (link.closest('.sticky-contact, .cabit-contact-dock, .floating-whatsapp')) return 'sticky';
    return 'page';
  }
  document.addEventListener('click',function (event) {
    if (typeof event.button === 'number' && event.button !== 0) return;
    var target = event.target;
    if (target && target.nodeType === 3) target = target.parentElement;
    var link = target && typeof target.closest === 'function' ? target.closest('a[href]') : null;
    if (!link || link.closest('[data-article-share-dialog]')) return;
    var href = (link.getAttribute('href') || '').trim(), method = '', destination, number = '';
    if (/^tel:/i.test(href)) { method='phone'; number=href.slice(4).replace(/\D/g,''); }
    else if (/^mailto:[^?\s]+@[^?\s]+(?:\?|$)/i.test(href)) method='email';
    else try {
      destination = new URL(href,location.href);
      if (destination.protocol === 'whatsapp:' || (/^https?:$/.test(destination.protocol) &&
          ['wa.me','api.whatsapp.com','web.whatsapp.com'].indexOf(destination.hostname) !== -1)) {
        // Share URLs without a recipient are not a contact with the company.
        number = (destination.searchParams.get('phone') || (destination.hostname === 'wa.me' ? destination.pathname.slice(1) : '')).replace(/\D/g,'');
        if (number) method='whatsapp';
      }
    } catch (_) { return; }
    if (!method) return;
    if (/^0[237]\d{8}$/.test(number)) number='40'+number.slice(1);
    if (number.indexOf('00') === 0) number=number.slice(2);
    var key=method+href,now=Date.now();
    if (key===lastClick && now-lastClickAt<700) return;
    lastClick=key;lastClickAt=now;
    var position=placement(link), contact=['40771532949','40764198917','40762093915'].indexOf(number)!==-1?number:'other';
    record(method,{placement:position,target:contact},function(){emit(method+'_click',{method:method,placement:position,contact_target:contact});});
  },{capture:true});
  function attach(form) {
    if (!form || !form.querySelector || !/\/(?:audit-request|whatsapp-contact)\.php(?:$|\?)/.test(form.action)) return;
    [['submission_id',null],['attribution',allowed()?JSON.stringify(context()):'{"disabled":true}']].forEach(function (pair) {
      var field=form.querySelector('input[name="'+pair[0]+'"]');
      if (!field) { field=document.createElement('input');field.type='hidden';field.name=pair[0];form.appendChild(field); }
      if (pair[0]==='submission_id') { if (!field.value) field.value=id(); }
      else field.value=pair[1];
    });
  }
  document.addEventListener('submit',function (event) { attach(event.target); },true);
  window.cabitTracking = {
    attach:attach,
    auditCaptured:function (requestId) {
      if (!Number.isSafeInteger(requestId) || requestId<=0 || capturedAudits[requestId]) return false;
      capturedAudits[requestId]=true;
      // One successful saved request -> one recommended lead event, never three aliases.
      return emit('generate_lead',{form_id:'audit_request',method:'audit_form'});
    },
    handoffConfirmed:function () { return emit('contact_form_handoff',{form_id:'contact',method:'whatsapp'}); }
  };
  visiblePage();
  document.addEventListener('visibilitychange',visiblePage);
  document.addEventListener('prerenderingchange',visiblePage);
  document.addEventListener('cabit:analytics-consent',visiblePage);
})();
