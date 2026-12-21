import assert from 'node:assert/strict';
import { readFile, writeFile } from 'node:fs/promises';
import { gzipSync } from 'node:zlib';
const [mode, snapshot] = process.argv.slice(2);
assert(['before', 'after'].includes(mode) && snapshot, 'Invalid gate input');
const expected = mode === 'after' ? JSON.parse(await readFile(snapshot, 'utf8')) : {};
const observed = {};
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
    const mapPattern = /\bvar (name|sku|color|manufacturer) = (\{[^\n]*\}|\[\]);/g;
    const maps = [...scripts[0][0].matchAll(mapPattern)];
    assert.equal(maps.length, 4, 'Expected exactly four maps');
    assert(maps.every(([,field, value]) => (value === '[]') === (mode === 'after')), 'Unexpected deployed map state');
    const gzipBytes = gzipSync(html).length;
    {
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
        assert.equal(observation.cards, 0);
        observed[path] = {observation, errors, gzipBytes};
      } finally { await context.close(); }
    }
    if (mode === 'after') {
      assert.deepEqual(observed[path].observation, expected[path].observation, 'CMS images or product widgets changed');
      assert.deepEqual(observed[path].errors, expected[path].errors, 'New browser errors');
      assert(expected[path].gzipBytes - gzipBytes >= 30000, 'Insufficient HTML reduction');
      console.log('::notice::PageSpeed CMS Altimage delivered ' + JSON.stringify({
        path, images: observed[path].observation.images.length, beforeGzip: expected[path].gzipBytes, afterGzip: gzipBytes,
      }));
    }
  }
  if (mode === 'before') await writeFile(snapshot, JSON.stringify(observed));
} catch (error) {
  console.error('::error::Altimage CMS browser ' + error.name + ' ' + error.message.split('\n')[0]);
  process.exitCode = 1;
} finally { await browser.close(); }
