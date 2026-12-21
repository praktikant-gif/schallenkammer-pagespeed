import { readFile } from 'node:fs/promises';
import assert from 'node:assert/strict';
import puppeteer from 'puppeteer-core';

const origin = 'https://pagespeed.schallenkammer.de';
const url = origin + '/magnete-fuer-lean-management';
const names = ['Magnete-Organisationsmagnete-bedruckt-farbig-Ferrit-Neodym-01-web_1.webp', 'Magnetsysmbol-Pfeil_1.webp'];
const originals = names.map(name => '/media/iopt/wysiwyg/' + name);
const variants = originals.map(path => path.replace('.webp', '-720.webp'));
if (!process.env.U || !process.env.P) throw Error('Missing input');
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const assets = new Map(await Promise.all(variants.map(async path => [path, await readFile(path.split('/').pop())])));
const response = await fetch(url, { headers: { authorization }, redirect: 'error' });
assert.equal(response.status, 200);
const html = await response.text();
const changes = [0, 0];
const modified = html.replace(/<img\b[^>]*>/gi, tag => {
  const match = /\ssrc=(["'])(.*?)\1/i.exec(tag);
  const index = originals.indexOf(match?.[2]);
  if (index < 0 || /\ssrcset=/i.test(tag)) return tag;
  changes[index]++;
  return tag.replace(match[0], match[0] + ' srcset="' + variants[index] + ' 720w, ' + originals[index] + ' 1200w" sizes="(max-width: 420px) calc(100vw - 70px), 1200px"');
});
assert(changes.every(count => count > 0), 'Expected two exact image sources in origin HTML');
const browser = await puppeteer.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox','--disable-background-networking'] });
try {
  for (const [label, viewport] of [
    ['mobile', { width: 412, height: 823, deviceScaleFactor: 1.75, isMobile: true, hasTouch: true }],
    ['desktop', { width: 1440, height: 900, deviceScaleFactor: 1 }],
  ]) {
    const results = [];
    for (const body of [html, modified]) {
      const context = await browser.createBrowserContext();
      try {
        const page = await context.newPage();
        await page.setViewport(viewport);
        await page.setRequestInterception(true);
        page.on('request', req => {
          const target = new URL(req.url());
          if (['about:', 'blob:', 'data:'].includes(target.protocol)) return req.continue();
          if (target.origin !== origin || !['GET','HEAD'].includes(req.method())) return req.abort();
          if (req.isNavigationRequest() && target.href === url) return req.respond({ status: 200, contentType: 'text/html; charset=utf-8', body });
          const asset = assets.get(target.pathname);
          if (asset) return req.respond({ status: 200, contentType: 'image/webp', body: asset });
          return req.continue({ headers: { ...req.headers(), authorization } });
        });
        await page.goto(url, { waitUntil: 'load', timeout: 60000 });
        const images = await page.evaluate(async paths => {
          const rows = [];
          for (const path of paths) {
            const img = [...document.querySelectorAll('main img')].find(element =>
              element.getAttribute('src') === path && element.getBoundingClientRect().width > 0);
            if (!img) throw Error('Missing visible image');
            img.scrollIntoView();
            await img.decode();
            const rect = img.getBoundingClientRect();
            rows.push({ selected: new URL(img.currentSrc).pathname, width: Math.round(rect.width),
              height: Math.round(rect.height), alt: img.alt, loading: img.loading });
          }
          return rows;
        }, originals);
        results.push(images);
      } finally { await context.close(); }
    }
    console.log('::notice::PageSpeed CMS browser geometry '+ JSON.stringify({
      profile: label, rows: results.map(rows => rows.map(({selected,width,height}) => ({selected,width,height}))),
    }));
    for (const [index, before] of results[0].entries()) {
      const after = results[1][index];
      assert.equal(before.selected, originals[index]);
      assert.equal(after.selected, label === 'mobile' ? variants[index] : originals[index]);
      assert.equal(after.alt, before.alt);
      assert.equal(after.loading, before.loading);
      assert(Math.abs(after.width - before.width) <= 1 && Math.abs(after.height - before.height) <= 1);
    }
    console.log('::notice::PageSpeed CMS responsive browser ' + JSON.stringify({
      profile: label, dimensions: results[1].map(({selected,width,height}) => ({selected,width,height})),
    }));
  }
} catch (error) {
  console.error('::error::CMS browser check failed '+ error.name + ' ' + error.message.split('\n')[0]);
  process.exitCode = 1;
} finally { await browser.close(); }
