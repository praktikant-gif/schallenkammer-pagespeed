import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFile, writeFile } from 'node:fs/promises';
import puppeteer from 'puppeteer-core';

const origin = 'https://pagespeed.schallenkammer.de';
const paths = ['/magnetfolien/', '/magnetfolie-190-roh.html'];
if (!process.env.U || !process.env.P) throw Error('Missing storefront authentication');
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const browser = await puppeteer.launch({executablePath: '/usr/bin/google-chrome', args: [
  '--no-sandbox','--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1',
]});
const subsetPath = '/media/pagespeed-fontawesome-test-plus.woff2';
const legacyPath = /\/fontawesome-webfont\.woff2$/;
let subset;
let sourcePath;
try {
  for (const path of paths) {
    const url = origin + path;
    const source = await fetch(url, {headers: {authorization}, redirect: 'error', signal: AbortSignal.timeout(20000)});
    assert.equal(source.status, 200);
    const html = await source.text();
    const results = [];
    for (const candidate of [false, true]) {
      const context = await browser.createBrowserContext();
      try {
        const page = await context.newPage();
        await page.setViewport({width: 412, height: 823, isMobile: true, hasTouch: true, deviceScaleFactor: 1.75});
        await page.setRequestInterception(true);
        let full = 0;
        let small = 0;
        const errors = [];
        page.on('pageerror', error => errors.push(error.name));
        page.on('request', req => {
          const destination = new URL(req.url());
          if (['about:', 'blob:', 'data:'].includes(destination.protocol)) return req.continue();
          if (destination.origin !== origin || !['GET','HEAD'].includes(req.method())) return req.abort();
          if (destination.pathname === subsetPath && candidate && subset) {
            small++;
            return req.respond({status: 200, contentType: 'font/woff2', body: subset});
          }
          if (legacyPath.test(destination.pathname)) {
            full++;
            sourcePath = destination.href;
          }
          if (req.url() === url && req.isNavigationRequest() && req.frame() === page.mainFrame()) {
            const style = '<style>@font-face{font-family:FontAwesome;font-style:normal;font-weight:400;src:url('
              + subsetPath + ') format("woff2");unicode-range:U+F067}</style>';
            const body = candidate ? html.replace(/<\/head>/i, style + '</head>') : html;
            return req.respond({status: 200, contentType: 'text/html; charset=utf-8', body});
          }
          return req.continue({headers: {...req.headers(), authorization}});
        });
        const response = await page.goto(url, {waitUntil: 'load', timeout: 50000});
        assert.equal(response.status(), 200);
        assert.equal(page.url(), url);
        const icons = await page.evaluate(async () => {
          await document.fonts.ready;
          return [...document.querySelectorAll('body *')].flatMap(element => {
            if (!element.getClientRects().length) return [];
            return ['::before','::after'].flatMap(pseudo => {
              const style = getComputedStyle(element, pseudo);
              if (!/^["']?FontAwesome["']?$/.test(style.fontFamily) || style.content === 'none') return [];
              return [...style.content].map(character => character.codePointAt(0)).filter(code => code >= 0xe000 && code <= 0xf8ff)
                .map(code => [code, pseudo, style.fontWeight, style.fontSize, style.width, style.height]);
            });
          });
        });
        assert(icons.length, 'No visible legacy icons');
        assert.equal(errors.length, 0, 'Browser page errors');
        results.push({full, small, icons});
        if (!candidate && !subset) {
          assert(full > 0 && sourcePath, 'Legacy font was not requested');
          const asset = await fetch(sourcePath, {headers: {authorization}, redirect: 'error', signal: AbortSignal.timeout(20000)});
          assert.equal(asset.status, 200);
          await writeFile('legacy-original.woff2', Buffer.from(await asset.arrayBuffer()));
          execFileSync('python', ['legacy-icon-subset.py', 'legacy-original.woff2', 'legacy-subset.woff2']);
          subset = await readFile('legacy-subset.woff2');
        }
        if (candidate) {
          assert.deepEqual(icons, results[0].icons, 'Icon computed geometry changed');
          assert(small > 0, 'Subset was not selected');
          await page.evaluate(async () => {
            const alternate = document.createElement('span');
            alternate.style.fontFamily = 'FontAwesome';
            alternate.textContent = '\uF002';
            document.body.append(alternate);
            await document.fonts.load('16px FontAwesome', alternate.textContent);
          });
          assert(full > 0, 'Full legacy font unavailable for other glyphs');
        }
      } finally { await context.close(); }
    }
    console.log('::notice::PageSpeed legacy icon subset '+JSON.stringify({
      path, controlFullRequests: results[0].full, candidateFullRequests: results[1].full,
      candidateSubsetRequests: results[1].small, checkedIcons: results[0].icons.length, subsetBytes: subset.length,
    }));
  }
} catch (error) {
  console.error('::error::Legacy icon subset ' + error.name + ' ' + error.message.split('\n')[0]);
  process.exitCode = 1;
} finally { await browser.close(); }
