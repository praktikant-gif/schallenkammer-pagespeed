import lighthouse from 'lighthouse';
import desktop from 'lighthouse/core/config/desktop-config.js';
import puppeteer from 'puppeteer-core';

const routes = ['/ampeln.html', '/en/traffic-lights.html'];
const origin = 'https://pagespeed.schallenkammer.de';
const store = Number(process.argv[2]);
const route = routes[store];
const profile = process.argv[3];
if (!route || !['mobile', 'desktop'].includes(profile) || !process.env.U || !process.env.P) {
  throw Error('Missing input');
}
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const url = origin + route;
const response = await fetch(url, {headers: {authorization}, redirect: 'error'});
const html = await response.text();
const placeholders = [...html.matchAll(/<img\b[^>]*>/gi)].map(match => match[0])
  .filter(tag => /\bclass=["'][^"']*\bgallery-placeholder__image\b[^"']*["']/i.test(tag));
const source = placeholders[0]?.match(/\s+src=["']([^"']+)["']/i)?.[1];
const image = source && new URL(source, url);
if (!response.ok || placeholders.length !== 1 || !image || image.origin !== origin ||
    !/^\/media\/catalog\/product\/cache\/[a-zA-Z0-9_./-]+\.jpg$/.test(image.pathname) ||
    !/<\/head>/i.test(html)) {
  console.log('::error::Product gallery AB ambiguous placeholder '+JSON.stringify({route,count:placeholders.length}));
  throw Error('Cannot identify the primary product image');
}
const preload = '<link rel="preload" as="image" fetchpriority="high" href="' + image.pathname + '">';
const bodies = {control: html, candidate: html.replace(/<\/head>/i, preload + '</head>')};
for (let run = 0; run < 6; run++) {
  const variant = (run + store) % 2 === 0 ? 'control' : 'candidate';
  const browser = await puppeteer.launch({
    executablePath: '/usr/bin/google-chrome',
    args: ['--no-sandbox', '--disable-background-networking',
      '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
  });
  let served = false;
  try {
    const page = await browser.newPage();
    await page.setRequestInterception(true);
    page.on('request', request => {
      const address = new URL(request.url());
      if (['about:', 'blob:', 'data:'].includes(address.protocol)) return request.continue();
      if (address.origin !== origin || !['GET', 'HEAD'].includes(request.method())) return request.abort();
      if (request.isNavigationRequest() && request.url() === url && request.method() === 'GET') {
        served = true;
        return request.respond({status: 200, contentType: 'text/html; charset=utf-8', body: bodies[variant]});
      }
      return request.continue({headers: {...request.headers(), authorization}});
    });
    const result = await lighthouse(url, {
      onlyCategories: ['performance'], logLevel: 'silent',
      port: Number(new URL(browser.wsEndpoint()).port),
    }, profile === 'desktop' ? desktop : undefined, page);
    const audit = result.lhr;
    const rendered = await page.evaluate(path => {
      const first = document.querySelector('.fotorama__active img.fotorama__img, img.gallery-placeholder__image');
      const resource = performance.getEntriesByType('resource').find(entry => new URL(entry.name).pathname === path);
      const realImage = first && new URL(first.currentSrc || first.src).pathname === path;
      return {validImage: Boolean(realImage && first.complete && first.naturalWidth),
        start: resource ? Math.round(resource.startTime) : null,
        end: resource ? Math.round(resource.responseEnd) : null};
    }, image.pathname);
    if (audit.runtimeError || audit.finalDisplayedUrl !== url || audit.categories.performance.score == null ||
        !served || !rendered.validImage || rendered.start === null) {
      console.log('::error::Product gallery AB invalid '+JSON.stringify({route,profile,variant,served,rendered}));
      throw Error('Unexpected image or page state');
    }
    const metric = key => Math.round(audit.audits[key].numericValue);
    console.log('::notice::Product gallery AB '+JSON.stringify({
      route, profile, variant, pair: Math.floor(run / 2) + 1,
      score: Math.round(audit.categories.performance.score * 100),
      lcp: metric('largest-contentful-paint'), tbt: metric('total-blocking-time'), ...rendered,
    }));
  } finally {
    await browser.close();
  }
}
