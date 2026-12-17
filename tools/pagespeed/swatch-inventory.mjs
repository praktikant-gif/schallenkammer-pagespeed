import puppeteer from 'puppeteer-core';

const routes = ['/catalogsearch/result/?q=Magnet', '/en/catalogsearch/result/?q=Magnet', '/magnetfolien/', '/ampeln.html'];
const origin = 'https://pagespeed.schallenkammer.de';
const route = routes[Number(process.argv[2])];
if (!route || !process.env.U || !process.env.P) throw Error('Missing input');
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;

const browser = await puppeteer.launch({
  executablePath: '/usr/bin/google-chrome',
  args: ['--no-sandbox', '--disable-background-networking',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
});
try {
  const page = await browser.newPage();
  await page.setRequestInterception(true);
  page.on('request', request => {
    const url = new URL(request.url());
    if (['about:', 'blob:', 'data:'].includes(url.protocol)) return request.continue();
    if (url.origin !== origin || !['GET', 'HEAD'].includes(request.method())) return request.abort();
    return request.continue({headers: {...request.headers(), authorization}});
  });
  await page.setViewport({width: 412, height: 823, isMobile: true, deviceScaleFactor: 1.75, hasTouch: true});
  const response = await page.goto(origin + route, {waitUntil: 'networkidle2'});
  if (response.status() !== 200 || page.url() !== origin + route) throw Error('Unexpected page');
  await page.waitForSelector('.page-wrapper');
  await page.waitForSelector('.product-item-info, .product-info-main');
  const inventory = await page.evaluate(() => {
    const cards = [...document.querySelectorAll('.product-item-info')];
    const swatches = [...document.querySelectorAll('.swatch-option')];
    const visible = node => {
      const box = node.getBoundingClientRect();
      return box.width && box.height && box.bottom > 0 && box.top < innerHeight;
    };
    const known = window.requirejs?.s?.contexts?._?.defined ?? {};
    return {
      cardCount: cards.length,
      swatches: swatches.length,
      aboveFold: swatches.filter(visible).length,
      configuredCards: cards.filter(card => card.querySelector('.swatch-attribute')).length,
      renderedContainers: document.querySelectorAll('[data-rendered] .swatch-attribute').length,
      variationActions: document.querySelectorAll('.select-variation').length,
      childUpdates: document.querySelectorAll('.child-update-frame').length,
      activated: Object.keys(known).filter(id =>
        /^[a-zA-Z0-9_./-]{2,100}$/.test(id) && /swatch|attribute-update/i.test(id)).slice(0, 25),
    };
  });
  const original = await fetch(origin + route, {headers: {authorization}, redirect: 'error'});
  if (!original.ok) throw Error('Swatch markup fetch failed');
  const declarations = await page.evaluate(html => {
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const entries = new Map();
    const record = (kind, modules) => {
      for (const id of Object.keys(modules ?? {})) {
        if (!/^[a-zA-Z0-9_./-]{2,100}$/.test(id) || !/swatch/i.test(id)) continue;
        const key = kind + ':' + id;
        entries.set(key, (entries.get(key) ?? 0) + 1);
      }
    };
    for (const node of doc.querySelectorAll('[data-mage-init],script[type="text/x-magento-init"]')) {
      const explicit = node.getAttribute('data-mage-init');
      try {
        const config = JSON.parse(explicit ?? node.textContent);
        if (explicit !== null) record('attribute', config);
        else for (const value of Object.values(config)) record('script', value);
      } catch {
        // Malformed or unrelated embedded settings do not identify a swatch initializer.
      }
    }
    return [...entries];
  }, await original.text());
  const access = await page.evaluate(() => {
    const options = [...document.querySelectorAll('.swatch-option')];
    const counts = {total: options.length, displayed: 0, selectable: 0, accessibilityHidden: 0};
    for (const option of options) {
      const box = option.getBoundingClientRect();
      const style = getComputedStyle(option);
      if (option.closest('[aria-hidden="true"]')) counts.accessibilityHidden++;
      if (box.width <= 0 || box.height <= 0 || style.visibility !== 'visible') continue;
      counts.displayed++;
      if (!option.matches('.disabled,[disabled],[aria-disabled="true"]') &&
          style.pointerEvents !== 'none') counts.selectable++;
    }
    const candidate = options.findLast(option => {
      const box = option.getBoundingClientRect();
      return box.width > 0 && box.height > 0 && getComputedStyle(option).visibility === 'visible' &&
        !option.matches('.disabled,[disabled],[aria-disabled="true"]');
    });
    if (candidate) {
      candidate.scrollIntoView({block:'center', behavior:'instant'});
      const box = candidate.getBoundingClientRect();
      const hit = document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2);
      return {...counts, lastVisibleHit: Boolean(hit && candidate.contains(hit))};
    }
    return {...counts, lastVisibleHit: false};
  });
  console.log('::notice::PageSpeed swatch inventory '+JSON.stringify({route,inventory,declarations,access}));
} finally {
  await browser.close();
}
