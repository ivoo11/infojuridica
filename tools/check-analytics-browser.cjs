// Optional local check: requires Playwright. All requests are intercepted; nothing is sent to Google.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const root = path.resolve(__dirname, '..');
const source = fs.readFileSync(path.join(root, 'assets/js/analytics.js'), 'utf8');
const css = fs.readFileSync(path.join(root, 'assets/css/analytics-consent.css'), 'utf8');
const id = 'G-G7LEBNWNLS', version = 'ga4-v1';
const assert = (value, message) => { if (!value) throw new Error(message); };
(async () => {
  const browser = await chromium.launch();
  async function fixture(url = 'https://infojuridica.com.ar/', choice = null) {
    const context = await browser.newContext({ viewport: { width: 393, height: 852 } });
    if (choice) await context.addInitScript(({ choice, version }) => localStorage.setItem('ij-analytics-consent', JSON.stringify({ version, choice: choice.choice, at: choice.at ?? Date.now() })), { choice, version });
    let googleRequests = 0;
    await context.route('**/*', async route => {
      const request = route.request();
      if (request.url().startsWith('https://www.googletagmanager.com/gtag/js?')) { googleRequests++; return route.fulfill({ contentType: 'text/javascript', body: '/* intercepted Google loader, no network */' }); }
      if (request.isNavigationRequest()) return route.fulfill({ contentType: 'text/html', body: `<style>${css}</style><script type="application/json" id="ij-analytics-config">${JSON.stringify({ id, version, page: { path: '/', title: 'Inicio' } })}</script><form onsubmit="return false"><input name="email"><input name="dni"><button>Enviar</button></form><button data-analytics-preferences>Preferencias</button><script src="/assets/js/analytics.js"></script>` });
      if (request.url().endsWith('/assets/js/analytics.js')) return route.fulfill({ contentType: 'text/javascript', body: source });
      throw new Error('Unexpected request blocked: ' + request.url());
    });
    const page = await context.newPage();
    await page.goto(url);
    return { context, page, requests: () => googleRequests };
  }
  let f = await fixture();
  assert(f.requests() === 0, 'No Google before consent');
  await f.page.locator('[data-choice="rejected"]').click();
  await f.page.reload();
  assert(f.requests() === 0, 'No Google after rejection/reload');
  await f.context.close();
  f = await fixture();
  await f.page.locator('[data-choice="accepted"]').click();
  await f.page.waitForFunction(() => document.querySelector('script[src*="googletagmanager.com/"]'));
  await f.page.waitForTimeout(50);
  assert(f.requests() === 1, 'Single Google loader');
  let data = await f.page.evaluate(() => window.dataLayer.map(x => Array.from(x)));
  const configs = data.filter(x => x[0] === 'config'), views = data.filter(x => x[0] === 'event' && x[1] === 'page_view');
  assert(configs.length === 1 && configs[0][2].send_page_view === false, 'No automatic config pageview');
  assert(views.length === 1 && views[0][2].page_location === 'https://infojuridica.com.ar/' && views[0][2].page_referrer === '', 'One sanitized pageview');
  await f.page.locator('[name=email]').fill('persona@example.invalid');await f.page.locator('[name=dni]').fill('12345678');await f.page.locator('form button').click();
  await f.page.addScriptTag({ content: source });
  data = await f.page.evaluate(() => window.dataLayer.map(x => Array.from(x)));
  assert(data.filter(x => x[0] === 'event').length === 1, 'No duplicate or form events');
  assert(!JSON.stringify(data).includes('persona@example.invalid') && !JSON.stringify(data).includes('12345678'), 'No input values');
  await f.context.addCookies([{ name: '_ga', value: 'test', domain: 'infojuridica.com.ar', path: '/', secure: true }]);
  await f.page.locator('[data-analytics-preferences]').click();
  await f.page.locator('[data-choice="rejected"]').click();
  await f.page.waitForTimeout(100);
  assert(!(await f.context.cookies()).some(c => c.name.startsWith('_ga')), 'Withdrawal clears Analytics cookies');
  assert(f.requests() === 1, 'No loader after withdrawal reload');
  await f.context.close();
  for (const url of ['https://infojuridica.com.ar/padron/', 'https://infojuridica.com.ar/buscar/?q=12345678', 'https://infojuridica.com.ar/?email=persona@example.invalid', 'https://infojuridica.com.ar/admin/', 'https://infojuridica.com.ar/#persona@example.invalid', 'http://localhost/']) {
    f = await fixture(url, { choice: 'accepted' });assert(f.requests() === 0, 'Sensitive URL: ' + url);await f.context.close();
  }
  f = await fixture('https://infojuridica.com.ar/', { choice: 'accepted', at: Date.now() - 181 * 86400000 });
  assert(f.requests() === 0, 'Expired consent');await f.context.close();
  f = await fixture();
  for (const width of [320, 393, 768, 1440]) { await f.page.setViewportSize({ width, height: 900 });assert(!await f.page.evaluate(() => document.documentElement.scrollWidth > innerWidth), 'Responsive consent panel'); }
  await f.context.close();await browser.close();
  console.log('OK: no Google before consent, rejection, withdrawal, one sanitized page_view, no form data, sensitive routes, expired consent, responsive panel. All Google requests intercepted.');
})().catch(error => { console.error(error);process.exit(1); });
