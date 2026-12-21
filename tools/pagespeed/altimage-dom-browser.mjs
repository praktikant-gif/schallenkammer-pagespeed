import assert from 'node:assert/strict';
import puppeteer from 'puppeteer-core';
import { prepareAltimage } from './altimage-dom-variant.mjs';

const origin = 'https://pagespeed.schallenkammer.de';
const paths = ['/magnete-fuer-lean-management', '/magnetfolien/'];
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
    const results = [];
    for (const candidate of [false, true, true, false]) {
      const body = prepareAltimage(html, candidate);
      const context = await browser.createBrowserContext();
      try {
        const page = await context.newPage();
        await page.setViewport({width: 412, height: 823, isMobile: true, hasTouch: true});
        const cdp = await page.createCDPSession();
        await cdp.send('Emulation.setCPUThrottlingRate', {rate: 4});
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
        const response = await page.goto(url, {waitUntil: 'load', timeout: 45000});
        assert.equal(response.status(), 200);
        assert.equal(page.url(), url);
        await page.waitForFunction(() => Number.isFinite(window.psAltimageMs), {timeout: 10000});
        const observation = await page.evaluate(() => ({
          cards: document.querySelectorAll('.product-items li input[name="product"]').length,
          images: [...document.querySelectorAll('img')].map(img => [img.getAttribute('src'), img.getAttribute('alt')]),
        }));
        assert(observation.images.length > 0);
        results.push({candidate, observation, errors, ms: await page.evaluate(() => window.psAltimageMs)});
      } finally { await context.close(); }
    }
    for (const result of results) {
      assert.deepEqual(result.observation, results[0].observation, 'Image alt text or source changed');
      assert.deepEqual(result.errors, results[0].errors, 'Browser errors changed');
    }
    console.log('::notice::PageSpeed Altimage DOM ' + JSON.stringify({
      path, images: results[0].observation.images.length, baselineErrors: results[0].errors,
      controlMs: results.filter(run => !run.candidate).map(run => run.ms),
      candidateMs: results.filter(run => run.candidate).map(run => run.ms),
    }));
  }
} catch (error) {
  console.error('::error::Altimage CMS browser ' + error.name + ' ' + error.message.split('\n')[0]);
  process.exitCode = 1;
} finally { await browser.close(); }
