/* Resource demos work without analytics. The visitor can enable it just for this page. */
(() => {
  'use strict';
  const field = document.getElementById('lab-measure');
  if (!field) return;
  window.__cabitGoogleTagLoaded = true;
  window.__cabitAnalyticsConsent = false;
  if (navigator.doNotTrack === '1' || navigator.globalPrivacyControl === true) {
    field.closest('label').hidden = true;
    return;
  }
  field.checked = false;
  const id = 'G-QPKXFL2GW9';
  window.dataLayer = window.dataLayer || [];
  const tag = function () { window.dataLayer.push(arguments); };
  let loaded = false;
  field.addEventListener('change', () => {
    const allow = field.checked;
    window.__cabitAnalyticsConsent = allow;
    window['ga-disable-' + id] = !allow;
    if (location.hostname !== 'cab-it.ro') return;
    if (!loaded && allow) {
      tag('consent','default',{analytics_storage:'denied',ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied'});
      window.gtag = tag;
      tag('js', new Date());
    }
    tag('consent','update',{analytics_storage:allow ? 'granted' : 'denied'});
    if (allow && !loaded) {
      loaded = true;
      tag('config',id,{page_location:location.origin + location.pathname,page_referrer:'',allow_google_signals:false,allow_ad_personalization_signals:false});
      const script = document.createElement('script');
      script.async = true;
      script.src = 'https://www.googletagmanager.com/gtag/js?id=' + id;
      document.head.appendChild(script);
    }
    document.dispatchEvent(new Event('cabit:analytics-consent'));
  });
})();
