/* Google-certified CMP on published news only. No fallback consent is assumed. */
(() => {
  'use strict';
  if (!/^\/stiri\/[a-z0-9-]+\/$/.test(location.pathname) || location.pathname === '/stiri/politica-editoriala/' || window.__cabitNewsConsent) return;
  window.__cabitNewsConsent = true;
  const publisher = 'pub-7526475103915803';
  const google = window.googlefc = window.googlefc || {};
  google.callbackQueue = google.callbackQueue || [];
  window.dataLayer = window.dataLayer || [];
  const command = function () { window.dataLayer.push(arguments); };
  window.__cabitAnalyticsConsent = false;
  let analytics = false, advertising = false, analyticsConfigured = false, adsLoaded = false, apiReady = false;
  const denied = {ad_storage:'denied', ad_user_data:'denied', ad_personalization:'denied', analytics_storage:'denied'};
  command('consent', 'default', denied);
  command('set', 'ads_data_redaction', true);
  // Existing on-site event handlers must not queue analytics before permission.
  window.gtag = function () { if (analytics && arguments[0] === 'event') command.apply(null, arguments); };
  function script(src, id) {
    if (document.getElementById(id)) return;
    const node = document.createElement('script');
    node.id = id; node.async = true; node.src = src;
    if (id === 'cabit-news-adsense') node.crossOrigin = 'anonymous';
    document.head.appendChild(node);
  }
  function synchronize() {
    if (typeof google.getGoogleConsentModeValues !== 'function') return;
    let values;
    try { values = google.getGoogleConsentModeValues(); } catch (_) { return; }
    if (!values) return;
    // Values 1 and 3 are GRANTED and NOT_APPLICABLE in Google's published API.
    const allowed = value => value === 1 || value === 3;
    const preference = navigator.globalPrivacyControl === true || navigator.doNotTrack === '1';
    analytics = !preference && allowed(values.analyticsStoragePurposeConsentStatus);
    window.__cabitAnalyticsConsent = analytics;
    document.dispatchEvent(new Event('cabit:analytics-consent'));
    advertising = !preference && allowed(values.adStoragePurposeConsentStatus) && allowed(values.adUserDataPurposeConsentStatus);
    command('consent', 'update', {
      ad_storage: advertising ? 'granted' : 'denied',
      ad_user_data: advertising ? 'granted' : 'denied',
      ad_personalization: advertising && allowed(values.adPersonalizationPurposeConsentStatus) ? 'granted' : 'denied',
      analytics_storage: analytics ? 'granted' : 'denied'
    });
    if (analytics && !analyticsConfigured) {
      analyticsConfigured = true;
      command('js', new Date());
      command('config', 'G-QPKXFL2GW9');
      script('https://www.googletagmanager.com/gtag/js?id=G-QPKXFL2GW9', 'cabit-news-analytics');
    }
    if (advertising && !adsLoaded) {
      adsLoaded = true;
      script('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-' + publisher, 'cabit-news-adsense');
    } else if (!advertising && adsLoaded) {
      // Remove the already-loaded advertising context after a revoked decision.
      location.reload();
    }
  }
  google.callbackQueue.push({CONSENT_MODE_DATA_READY: synchronize});
  google.callbackQueue.push({CONSENT_DATA_READY: synchronize});
  google.callbackQueue.push({CONSENT_API_READY: () => {
    apiReady = true;
    if (typeof window.__tcfapi === 'function') window.__tcfapi('addEventListener', 2, (data, success) => {
      if (success && data && ['tcloaded','useractioncomplete'].includes(data.eventStatus)) {
        // The CMP updates consent-mode values in the same event cycle.
        setTimeout(synchronize, 0);
      }
    });
  }});
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-news-privacy]');
    if (!button) return;
    if (!apiReady || typeof google.showRevocationMessage !== 'function') {
      const status = document.querySelector('[data-news-privacy-status]');
      if (status) status.textContent = 'Opțiunile nu s-au încărcat. Reîncarcă pagina sau consultă politica de confidențialitate. Reclamele rămân dezactivate fără acord.';
      return;
    }
    analytics = false;
    window.__cabitAnalyticsConsent = false;
    command('consent', 'update', denied);
    google.callbackQueue.push({CONSENT_API_READY: () => google.showRevocationMessage()});
  });
  // Official Privacy & messaging tag: also serves the dismissible ad-block notice.
  script('https://fundingchoicesmessages.google.com/i/' + publisher + '?ers=1', 'cabit-news-cmp');
  function signal() {
    if (window.frames.googlefcPresent || !document.body) return;
    const iframe = document.createElement('iframe');
    iframe.name = 'googlefcPresent'; iframe.title = 'Google consent availability'; iframe.hidden = true;
    iframe.style.cssText = 'width:0;height:0;border:0;display:none';
    document.body.appendChild(iframe);
  }
  if (document.body) signal(); else document.addEventListener('DOMContentLoaded', signal, {once:true});
})();
