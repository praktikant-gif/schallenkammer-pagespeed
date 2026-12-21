import assert from 'node:assert/strict';
import { readFile, writeFile } from 'node:fs/promises';
import puppeteer from 'puppeteer-core';

const origin = 'https://pagespeed.schallenkammer.de';
let probeLabel = '';
const [mode, snapshot] = process.argv.slice(2);
assert(['before','after'].includes(mode) && snapshot, 'Invalid verification input');
const expected = mode === 'after' ? JSON.parse(await readFile(snapshot, 'utf8')) : {};
const observed = {};
const receipts = [];
const expanded = new Set(["/ampeln.html", "/en/magnetfolien/", "/en/magnetic-foil-190.html", "/en/magnetic-system-pot-magnet-with-magnetic-core-made-of-ferrite.html", "/en/traffic-lights.html", "/en/whiteboards/glassboards/", "/magnetsystem-topfmagnet-mit-magnetkern-aus-ferrit.html", "/whiteboards/glassboards/"]);
const probes = [["/ampeln.html", "mobile"], ["/en/magnetfolien/", "mobile"], ["/en/magnetic-foil-190.html", "mobile"], ["/en/magnetic-system-pot-magnet-with-magnetic-core-made-of-ferrite.html", "mobile"], ["/en/traffic-lights.html", "mobile"], ["/en/whiteboards/glassboards/", "mobile"], ["/magnetsystem-topfmagnet-mit-magnetkern-aus-ferrit.html", "mobile"], ["/whiteboards/glassboards/", "mobile"], ["/magnetfolien/", "mobile"], ["/en/magnetfolien/", "desktop"], ["/magnete-fuer-lean-management", "mobile"]];
if (!process.env.U || !process.env.P) throw Error('Missing storefront authentication');
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const browser = await puppeteer.launch({executablePath: '/usr/bin/google-chrome', args: [
  '--no-sandbox','--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1',
]});
const legacyPath = /\/fontawesome-webfont\.woff2$/;
try {
  for (const [path, profile] of probes) {
    probeLabel = profile + ' ' + path;
    const url = origin + path;
    const alreadyInstalled = path === '/magnetfolien/';
    const markerExpected = alreadyInstalled || (mode === 'after' && expanded.has(path));
    const active = markerExpected && profile === 'mobile';
    const key = profile + ' ' + path;
    {
      const context = await browser.createBrowserContext();
      try {
        const page = await context.newPage();
        await page.setViewport(profile === 'mobile'
          ? {width: 412, height: 823, isMobile: true, hasTouch: true, deviceScaleFactor: 1.75}
          : {width: 1440, height: 900, deviceScaleFactor: 1});
        await page.setRequestInterception(true);
        let full = 0;
        const errors = [];
        page.on('pageerror', error => errors.push(error.name));
        page.on('request', req => {
          const destination = new URL(req.url());
          if (['about:', 'blob:', 'data:'].includes(destination.protocol)) return req.continue();
          if (destination.origin !== origin || !['GET','HEAD'].includes(req.method())) return req.abort();
          if (legacyPath.test(destination.pathname)) full++;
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
        if (active) assert(icons.length, 'No visible legacy icons');
        assert.equal(errors.length, 0, 'Browser page errors');
        const loadedSubset = await page.evaluate(() => [...document.fonts].some(face =>
          face.family === 'FontAwesome' && face.unicodeRange.toUpperCase() === 'U+F067' && face.status === 'loaded'));
        const marker = !!await page.$('#pagespeed-fa4-plus');
        assert.equal(marker, markerExpected, 'Unexpected stylesheet target');
        assert.equal(loadedSubset, active, 'Unexpected font-face selection');
        observed[key] = {icons, errors, full};
        if (mode === 'after') {
          assert.deepEqual(icons, expected[key].icons, 'Icon computed geometry changed');
          assert.deepEqual(errors, expected[key].errors, 'Browser errors changed');
          if (active) assert.equal(full, 0, 'Legacy font loaded before fallback use');
          if (profile === 'mobile' && expanded.has(path)) assert(expected[key].full > 0, 'Missing baseline legacy request');
          if (!active && !expanded.has(path)) assert.equal(full, expected[key].full, 'Unexpected control font requests');
          if (active) {
            await page.evaluate(async () => {
              const alternate = document.createElement('span');
              alternate.style.fontFamily = 'FontAwesome';
              alternate.textContent = '\uF002';
              document.body.append(alternate);
              await document.fonts.load('16px FontAwesome', alternate.textContent);
            });
            assert(full > 0, 'Full legacy font unavailable for other glyphs');
          }
          if (profile === 'mobile' && ['/whiteboards/glassboards/', '/en/magnetfolien/'].includes(path)) {
            const linksBefore = await page.$$eval('.ves-megamenu a[href]', links => links.map(link => link.href));
            assert(linksBefore.length > 0, 'Menu links missing');
            const toggle = '.nav-toggle, [data-action="toggle-nav"]';
            await page.waitForSelector(toggle, {visible: true, timeout: 6000});
            await page.click(toggle);
            await page.waitForFunction(() => document.documentElement.classList.contains('nav-open'), {timeout: 6000});
            const overlay = await page.$('.ves-overlay');
            if (overlay) await overlay.click();
            else await page.click(toggle);
            await page.waitForFunction(() => !document.documentElement.classList.contains('nav-open'), {timeout: 6000});
            assert.deepEqual(await page.$$eval('.ves-megamenu a[href]', links => links.map(link => link.href)), linksBefore);
            observed[key].menuLinks = linksBefore.length;
          }
          receipts.push({
            key, active, icons: icons.length, before: expected[key].full, after: observed[key].full, menuLinks: observed[key].menuLinks,
          });
        }
      } finally { await context.close(); }
    }
  }
  if (mode === 'before') await writeFile(snapshot, JSON.stringify(observed));
  else console.log('::notice::PageSpeed expanded icon delivery '+JSON.stringify(receipts));
} catch (error) {
  console.error('::error::Legacy icon subset ' + probeLabel + ' ' + error.name + ' ' + error.message.split('\n')[0]);
  process.exitCode = 1;
} finally { await browser.close(); }
