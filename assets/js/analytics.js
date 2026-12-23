(() => {
  'use strict';
  const element = document.getElementById('ij-analytics-config');
  if (!element || window.__ijAnalytics) return;
  window.__ijAnalytics = true;
  let config;
  try { config = JSON.parse(element.textContent); } catch { return; }
  if (location.protocol !== 'https:' || location.hostname !== 'infojuridica.com.ar' || location.port || !/^G-[A-Z0-9]+$/.test(config.id)) return;
  const key = 'ij-analytics-consent', lifetime = 180 * 86400000;
  const disableKey = 'ga-disable-' + config.id;
  let started = false;
  window[disableKey] = true;
  function readChoice() {
    try {
      const value = JSON.parse(localStorage.getItem(key));
      return value && value.version === config.version && ['accepted', 'rejected'].includes(value.choice) && Number.isFinite(value.at) && value.at <= Date.now() + 300000 && Date.now() - value.at < lifetime ? value.choice : null;
    } catch { return null; }
  }
  function clearAnalyticsCookies() {
    document.cookie.split(';').forEach(part => {
      const name = part.trim().split('=')[0];
      if (!/^_ga(?:_|$)/.test(name)) return;
      ['', '; Domain=infojuridica.com.ar', '; Domain=.infojuridica.com.ar'].forEach(domain => {
        document.cookie = name + '=; Path=/; Max-Age=0; SameSite=Lax; Secure' + domain;
      });
    });
  }
  function eligible() {
    if (!config.page) return false;
    if (location.hash && !['#opinion','#agenda','#en-contexto','#el-debate','#ultimas-noticias'].includes(location.hash)) return false;
    const path = location.pathname, params = [...new URLSearchParams(location.search).entries()];
    const fixed = ['/', '/noticias/', '/justicia/', '/profesion/', '/colegiatura/', '/universidades/', '/opinion/', '/agenda/'];
    if (fixed.includes(path)) return params.length === 0 || (params.length === 1 && params[0][0] === 'pagina' && /^[1-9][0-9]{0,5}$/.test(params[0][1]));
    if (/^\/(noticias|opinion)\/[a-z0-9-]+\/?$/.test(path)) return params.length === 0;
    return path === '/agenda/actividad.php' && params.length === 1 && params[0][0] === 'id' && /^[1-9][0-9]*$/.test(params[0][1]);
  }
  function start() {
    if (started || readChoice() !== 'accepted' || !eligible()) return;
    // Never coexist with a second GA/GTM installation.
    if (window.gtag || window.google_tag_manager || document.querySelector('script[src*="googletagmanager.com/"]')) return;
    started = true;
    window[disableKey] = false;
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { window.dataLayer.push(arguments); };
    const consent = { analytics_storage: 'denied', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' };
    const page = { page_location: 'https://infojuridica.com.ar' + config.page.path, page_title: config.page.title, page_referrer: '' };
    window.gtag('consent', 'default', consent);
    window.gtag('set', { ...page, ads_data_redaction: true, url_passthrough: false, allow_google_signals: false, allow_ad_personalization_signals: false });
    window.gtag('consent', 'update', { ...consent, analytics_storage: 'granted' });
    window.gtag('js', new Date());
    window.gtag('config', config.id, { ...page, send_page_view: false, ignore_referrer: true, allow_google_signals: false, allow_ad_personalization_signals: false, cookie_domain: 'none', cookie_expires: 2592000, cookie_update: false, cookie_flags: 'SameSite=Lax;Secure' });
    // One manual page_view per document, with no raw URL, title, referrer or form values.
    window.gtag('event', 'page_view', { ...page, send_to: config.id });
    const script = document.createElement('script');
    script.async = true;
    script.referrerPolicy = 'no-referrer';
    script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(config.id);
    document.head.append(script);
  }
  const panel = document.createElement('aside');
  panel.className = 'ij-analytics-consent';
  panel.setAttribute('aria-label', 'Preferencias de privacidad');
  panel.hidden = true;
  panel.innerHTML = '<p><strong>Estadísticas opcionales</strong>Solo si aceptás, usamos Google Analytics para medir visitas, con cookies y datos técnicos que Google puede tratar en Estados Unidos y otros países. Podés rechazar sin afectar el uso del sitio o cambiar tu decisión en <a href="/privacidad/#preferencias">Privacidad y cookies</a>.</p><div><button type="button" data-choice="rejected">Rechazar estadísticas</button><button type="button" data-choice="accepted">Aceptar estadísticas</button></div>';
  document.body.append(panel);
  panel.addEventListener('click', event => {
    const button = event.target.closest('button[data-choice]');
    if (!button) return;
    const choice = button.dataset.choice;
    try { localStorage.setItem(key, JSON.stringify({ version: config.version, choice, at: Date.now() })); }
    catch { panel.querySelector('p').textContent = 'No pudimos guardar tu preferencia. Las estadísticas siguen desactivadas.'; return; }
    panel.hidden = true;
    if (choice === 'accepted') start();
    else {
      window[disableKey] = true;
      clearAnalyticsCookies();
      if (started) location.reload();
    }
  });
  document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-analytics-preferences]');
    if (!trigger) return;
    event.preventDefault();panel.hidden = false;panel.querySelector('button').focus();
  });
  window.addEventListener('storage', event => {
    if (event.key !== key && event.key !== null) return;
    if (readChoice() === 'accepted') { panel.hidden = true; start(); }
    else { window[disableKey] = true;clearAnalyticsCookies();if (started) location.reload(); }
  });
  if (readChoice() === 'accepted') start();
  else { clearAnalyticsCookies(); panel.hidden = readChoice() === 'rejected'; }
  if (location.pathname === '/privacidad/' && location.hash === '#preferencias') panel.hidden = false;
})();
