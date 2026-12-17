import lighthouse from 'lighthouse';
import desktop from 'lighthouse/core/config/desktop-config.js';
import puppeteer from 'puppeteer-core';

const routes = ['/catalogsearch/result/?q=Magnet', '/en/catalogsearch/result/?q=Magnet'];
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
const titles = [...html.matchAll(/<img\b[^>]*>/gi)].filter(match =>
  /\bclass=["'][^"']*\bproduct-image-photo\b[^"']*["']/i.test(match[0]));
const firstRow = titles.slice(0, 2);
if (!response.ok || firstRow.length !== 2 ||
    firstRow.some(match => !/\sloading=["']lazy["']/i.test(match[0]))) {
  console.log('::error::Search image AB unexpected first row '+JSON.stringify({route,count:titles.length}));
  throw Error('Cannot identify the first two lazy product images');
}
let modified = html;
for (const match of [...firstRow].reverse()) {
  const tag = match[0].replace(/\sloading=["']lazy["']/i, ' loading="eager"');
  modified = modified.slice(0, match.index) + tag + modified.slice(match.index + match[0].length);
}
const bodies = {control: html, candidate: modified};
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
    const rendered = await page.evaluate(() => {
      const images = [...document.querySelectorAll('.product-item-info img.product-image-photo')];
      const firstRow = images.slice(0, 2).map(image => {
        const timings = performance.getEntriesByName(image.currentSrc || image.src, 'resource');
        return {complete: Boolean(image.complete && image.naturalWidth), loading: image.getAttribute('loading'),
          start: timings[0] ? Math.round(timings[0].startTime) : null,
          end: timings[0] ? Math.round(timings[0].responseEnd) : null};
      });
      return {firstRow, laterLazy: images.slice(2).filter(image => image.loading === 'lazy').length,
        total: images.length, links: document.querySelectorAll('.filter-options a').length};
    });
    const expectedLoading = variant === 'control' ? 'lazy' : 'eager';
    if (audit.runtimeError || audit.finalDisplayedUrl !== url || audit.categories.performance.score == null ||
        !served || rendered.total !== 36 || rendered.laterLazy !== 34 || rendered.firstRow.length !== 2 ||
        !rendered.firstRow.every(image => image.complete && image.loading === expectedLoading && image.start !== null)) {
      console.log('::error::Search image AB invalid '+JSON.stringify({route,profile,variant,served,rendered}));
      throw Error('Unexpected image or search state');
    }
    const metric = key => Math.round(audit.audits[key].numericValue);
    console.log('::notice::Search image AB '+JSON.stringify({
      route, profile, variant, pair: Math.floor(run / 2) + 1,
      score: Math.round(audit.categories.performance.score * 100),
      lcp: metric('largest-contentful-paint'), tbt: metric('total-blocking-time'), ...rendered,
    }));
  } finally {
    await browser.close();
  }
}
