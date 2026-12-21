import assert from 'node:assert/strict';
import puppeteer from 'puppeteer-core';

const origin = 'https://pagespeed.schallenkammer.de';
const paths = ['/magnete-fuer-lean-management', '/anwendungsbeispiele', '/en/magnete-fuer-lean-management', '/en/anwendungsbeispiele'];
if (!process.env.U || !process.env.P) throw Error('Missing storefront authentication');
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
const browser = await puppeteer.launch({executablePath: '/usr/bin/google-chrome', args: [
  '--no-sandbox','--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1',
]});
try {
  for (const path of paths) {
    const url = origin + path;
    const source = await fetch(url, {headers: {authorization}, redirect: 'error', signal: AbortSignal.timeout(20000)});
    assert.equal(source.status, 200);
    const html = await source.text();
    const scripts = [...html.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)]
      .filter(([,body]) => body.includes('altnative_text_value') && body.includes('.product-items li'));
    assert.equal(scripts.length, 1, 'Expected exactly one Altimage script');
    let maps = 0;
    const script = scripts[0][0].replace(/\bvar (name|sku|color|manufacturer) = \{[^\n]*\};/g, (_, field) => {
      maps++;
      return 'var ' + field + ' = [];';
    });
    assert.equal(maps, 4, 'Expected four populated maps');
    const before = scripts[0].index;
    const candidate = html.slice(0, before) + script + html.slice(before + scripts[0][0].length);
    const results = [];
    for (const body of [html, candidate]) {
      const context = await browser.createBrowserContext();
      try {
        const page = await context.newPage();
        await page.setViewport({width: 412, height: 823, isMobile: true, hasTouch: true});
        const errors = [];
        page.on('pageerror', error => errors.push(error.name));
        await page.setRequestInterception(true);
        page.on('request', req => {
          const destination = new URL(req.url());
          if (['about:', 'blob:', 'data:'].includes(destination.protocol)) return req.continue();
          if (destination.origin !== origin || !['GET','HEAD'].includes(req.method())) return req.abort();
          if (req.url() === url && req.isNavigationRequest() && req.frame() === page.mainFrame()) {
            return req.respond({status: 200, contentType: 'text/html; charset=utf-8', body});
          }
          return req.continue({headers: {...req.headers(), authorization}});
        });
        await page.evaluateOnNewDocument(() => {
          window.altimageObserved = false;
          const observer = new MutationObserver(records => {
            if (records.some(({target}) => target.closest('main'))) window.altimageObserved = true;
          });
          observer.observe(document, {subtree: true, attributes: true, attributeFilter: ['alt']});
        });
        const response = await page.goto(url, {waitUntil: 'load', timeout: 45000});
        assert.equal(response.status(), 200);
        assert.equal(page.url(), url);
        await page.waitForFunction(() => window.altimageObserved, {timeout: 10000});
        const observation = await page.evaluate(() => ({
          cards: document.querySelectorAll('.product-items li input[name="product"]').length,
          images: [...document.querySelectorAll('main img')].map(img => [img.getAttribute('src'), img.getAttribute('alt')]),
        }));
        assert(observation.images.length > 0);
        results.push({observation, errors});
      } finally { await context.close(); }
    }
    assert.equal(results[0].observation.cards, 0);
    assert.deepEqual(results[0], results[1], 'Image alt text, image source or browser error changed');
    console.log('::notice::PageSpeed CMS Altimage parity ' + JSON.stringify({
      path, images: results[0].observation.images.length, baselineErrors: results[0].errors,
      productConsumers: results[0].observation.cards, identical: true,
    }));
  }
} catch (error) {
  console.error('::error::Altimage CMS browser ' + error.name + ' ' + error.message.split('\n')[0]);
  process.exitCode = 1;
} finally { await browser.close(); }
