import {readFile} from 'node:fs/promises';
import lighthouse from 'lighthouse';
import desktop from 'lighthouse/core/config/desktop-config.js';
import puppeteer from 'puppeteer-core';

const routes = ['/magnetfolie-190-roh.html', '/en/traffic-lights.html'];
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
const fonts = new Map();
for (const weight of ['Regular', 'Bold']) {
  const name = 'PTSans-' + weight;
  const pathname = '/media/pagespeed-fonts/' + name + '.woff';
  const response = await fetch(origin + pathname, {headers: {authorization}, redirect: 'error'});
  const control = Buffer.from(await response.arrayBuffer());
  const candidate = await readFile(name + '.woff2');
  if (!response.ok || String(control.subarray(0, 4)) !== 'wOFF' ||
      String(candidate.subarray(0, 4)) !== 'wOF2' || candidate.length >= control.length) {
    throw Error('Unexpected PT Sans response');
  }
  fonts.set(pathname, {control, candidate});
}
for (let run = 0; run < 6; run++) {
  const variant = (run + store) % 2 === 0 ? 'control' : 'candidate';
  const browser = await puppeteer.launch({
    executablePath: '/usr/bin/google-chrome',
    args: ['--no-sandbox', '--disable-background-networking',
      '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
  });
  const served = new Set();
  try {
    const page = await browser.newPage();
    await page.setRequestInterception(true);
    page.on('request', request => {
      const address = new URL(request.url());
      if (['about:', 'blob:', 'data:'].includes(address.protocol)) return request.continue();
      if (address.origin !== origin || !['GET', 'HEAD'].includes(request.method())) return request.abort();
      const font = fonts.get(address.pathname);
      if (font && request.method() === 'GET') {
        served.add(address.pathname);
        return request.respond({status: 200, contentType: variant === 'control' ? 'font/woff' : 'font/woff2', body: font[variant]});
      }
      return request.continue({headers: {...request.headers(), authorization}});
    });
    const result = await lighthouse(url, {
      onlyCategories: ['performance'], logLevel: 'silent',
      port: Number(new URL(browser.wsEndpoint()).port),
    }, profile === 'desktop' ? desktop : undefined, page);
    const audit = result.lhr;
    const rendered = await page.evaluate(async () => {
      await document.fonts.ready;
      const title = document.querySelector('.page-title');
      const faces = Array.from(document.fonts).filter(face => face.family.replace(/['"]/g, '') === 'PTSans' && face.status === 'loaded');
      const context = document.createElement('canvas').getContext('2d');
      const widths = [400, 700].map(weight => {
        context.font = weight + ' 20px PTSans';
        return context.measureText('Magnetfolie 190 ÄÖÜ äöü ß 0123456789').width;
      });
      return {weights: faces.map(face => face.weight).sort(), widths,
        title: Boolean(title && title.getBoundingClientRect().width)};
    });
    if (audit.runtimeError || audit.finalDisplayedUrl !== url || audit.categories.performance.score == null ||
        served.size !== fonts.size || !rendered.title || !['400', '700'].every(weight => rendered.weights.includes(weight))) {
      console.log('::error::Product font AB invalid ' + JSON.stringify({route, profile, variant, served: served.size, rendered}));
      throw Error('Unexpected page or font state');
    }
    const metric = key => Math.round(audit.audits[key].numericValue);
    console.log('::notice::Product font AB ' + JSON.stringify({
      route, profile, variant, pair: Math.floor(run / 2) + 1,
      score: Math.round(audit.categories.performance.score * 100),
      lcp: metric('largest-contentful-paint'), tbt: metric('total-blocking-time'),
      widths: rendered.widths, bytes: Array.from(fonts.values()).reduce((total, font) => total + font[variant].length, 0),
    }));
  } finally {
    await browser.close();
  }
}
