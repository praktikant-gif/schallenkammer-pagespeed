// Builds above-the-fold CSS per page type from the delivered merged stylesheet and compares
// the first viewport with the complete stylesheet. Read-only for the shop.
import {gzipSync} from 'node:zlib';
import {createHash} from 'node:crypto';
import postcss from 'postcss';
import puppeteer from 'puppeteer-core';

const origin = 'https://pagespeed.schallenkammer.de';
const types = {
  catalog: ['/magnetfolien/', '/magnetfolien/magnetfolie-selbstklebend/', '/alle-produkte/', '/magnethaftflachen/',
    '/catalogsearch/result/?q=Magnet', '/whiteboards/glassboards/', '/magnetsysteme/topfmagnete/',
    '/en/magnetfolien/', '/en/magnethaftflachen/', '/en/catalogsearch/result/?q=Magnet'],
  product: ['/ampeln.html', '/glas-whiteboard.html', '/glas-whiteboard-premium.html', '/magnetfolie-190-roh.html',
    '/magnetsystem-topfmagnet-mit-magnetkern-aus-ferrit.html', '/en/traffic-lights.html', '/en/magnetic-foil-190.html'],
};
const type = process.argv[2];
if (!types[type] || !process.env.U || !process.env.P) throw Error('Missing input');
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const linkPattern = /<link\b(?=[^>]*\brel=["']stylesheet["'])(?=[^>]*\bhref=["']([^"']*\/_cache\/merged\/([a-f0-9]{32})\.min\.css)["'])[^>]*>/gi;
const viewports = [[360, 640], [412, 823], [767, 900]];
const notice = value => console.log('::notice::' + value);

async function fetchText(address) {
  const url = new URL(address, origin);
  if (url.origin !== origin) throw Error('Foreign stylesheet origin ' + url.hostname);
  const response = await fetch(url, {headers: {authorization}});
  if (response.status !== 200) throw Error('HTTP ' + response.status + ' ' + url.pathname);
  return response.text();
}

const pages = [];
const sheets = new Map();
for (const route of types[type]) {
  const html = await fetchText(route);
  const links = [...html.slice(0, html.indexOf('</head>')).matchAll(linkPattern)];
  if (links.length !== 1) { notice(`${route}: ${links.length} Merge-Stylesheets, ausgelassen`); continue; }
  const [tag, address, digest] = links[0];
  if (!sheets.has(digest)) sheets.set(digest, await fetchText(address));
  pages.push({route, html, tag, digest});
}

const browser = await puppeteer.launch({executablePath: '/usr/bin/google-chrome',
  args: ['--no-sandbox', '--disable-background-networking',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});

async function open(entry, css, [width, height]) {
  const page = await browser.newPage();
  await page.setJavaScriptEnabled(false);
  await page.setViewport({width, height, isMobile: true, hasTouch: true, deviceScaleFactor: 1});
  await page.setRequestInterception(true);
  // Real visitors run JavaScript, so noscript hints must not occupy the first screen.
  const body = entry.html.replace(entry.tag, () => '<style id="variant">' + css + '</style>')
    .replace(/<noscript\b[^>]*>[\s\S]*?<\/noscript>/gi, '');
  page.on('request', request => {
    const url = new URL(request.url());
    if (['about:', 'blob:', 'data:'].includes(url.protocol)) return request.continue();
    if (request.isNavigationRequest()) return request.respond({status: 200, contentType: 'text/html; charset=utf-8', body});
    // Fonts are blocked in both variants, so text metrics are comparable.
    if (url.origin !== origin || request.method() !== 'GET' || request.resourceType() === 'font') return request.abort();
    return request.continue({headers: {...request.headers(), authorization}});
  });
  await page.goto(origin + entry.route, {waitUntil: 'load', timeout: 60000});
  return page;
}

// Elements that decide the first screen: visible there, or hidden/off-canvas only because of a rule.
const markElements = height => {
  const keep = new Set();
  for (const element of document.querySelectorAll('html, body, body *')) {
    if (['SCRIPT', 'STYLE', 'NOSCRIPT', 'TEMPLATE', 'LINK'].includes(element.tagName)) continue;
    const style = getComputedStyle(element);
    const parent = element.parentElement;
    if (parent && getComputedStyle(parent).display === 'none') continue;
    if (parent && !keep.has(parent)) continue;
    const box = element.getBoundingClientRect();
    if (style.display === 'none' || style.display === 'contents' || !box.width || !box.height
      || box.top < height || ['fixed', 'absolute'].includes(style.position)) keep.add(element);
  }
  window.criticalElements = [...keep];
  return keep.size;
};
const matchSelectors = selectors => selectors.map(selector => {
  const base = selector.replace(/::?(?:before|after|first-letter|first-line|placeholder|marker|backdrop|selection|-webkit-[\w-]+|-moz-[\w-]+|-ms-[\w-]+)/g, '')
    .replace(/\s*([>+~,])\s*/g, '$1').replace(/([\s>+~,(]|^)(?=$|[\s>+~,)])/g, '$1*').trim() || '*';
  try { return window.criticalElements.some(element => element.matches(base)); } catch { return false; }
});
const usefulMedia = query => !/\bprint\b/.test(query) || /\bscreen\b/.test(query)
  ? ![...query.matchAll(/min-width:\s*([\d.]+)px/g)].some(match => Number(match[1]) >= 768) : false;

const used = new Set();
const parsed = new Map([...sheets].map(([digest, css]) => [digest, postcss.parse(css)]));
const selectorsOf = new Map([...parsed].map(([digest, root]) => {
  const all = new Set();
  root.walkRules(rule => { if (!/keyframes$/i.test(rule.parent.name ?? '')) rule.selectors.forEach(s => all.add(s)); });
  return [digest, [...all]];
}));
for (const entry of pages) {
  for (const viewport of viewports) {
    const page = await open(entry, sheets.get(entry.digest), viewport);
    try {
      await page.evaluate(markElements, viewport[1] + 120);
      const selectors = selectorsOf.get(entry.digest);
      (await page.evaluate(matchSelectors, selectors)).forEach((hit, index) => { if (hit) used.add(selectors[index]); });
    } finally { await page.close(); }
  }
}

function build(digest) {
  const root = postcss.parse(sheets.get(digest));
  root.walkComments(comment => { comment.remove(); });
  root.walkAtRules(rule => {
    if (/^(?:font-face|charset|import|page)$|keyframes$/i.test(rule.name)
      || (rule.name.toLowerCase() === 'media' && !usefulMedia(rule.params.toLowerCase()))) rule.remove();
  });
  root.walkRules(rule => {
    const kept = rule.selectors.filter(selector => used.has(selector));
    if (!kept.length) rule.remove();
    else if (kept.length < rule.selectors.length) rule.selectors = kept;
  });
  let removed;
  do { removed = false; root.walkAtRules(rule => { if (rule.nodes?.length === 0) { rule.remove(); removed = true; } }); } while (removed);
  return root.toString().replaceAll(origin + '/', '/').replace(/\n/g, '');
}

const german = pages.find(entry => !entry.route.startsWith('/en/')).digest;
const css = build(german);
if (/<\/style|staging2|https?:\/\//i.test(css)) throw Error('Unexpected address in critical CSS: ' + css.match(/.{60}(?:staging2|https?:\/\/).{60}/i)?.[0]);
const file = `pagespeed-critical-${type}.css`;
const packed = gzipSync(css, {level: 9}).toString('base64');
for (let at = 0; at < packed.length; at += 4000) console.log('CRITICAL ' + type + ' ' + packed.slice(at, at + 4000));
notice(`${file} ${Buffer.byteLength(css)} B, gzip ${gzipSync(css).length} B, sha256 ${createHash('sha256').update(css).digest('hex')}`);
notice('Merge-Dateien ' + JSON.stringify(pages.map(({route, digest}) => [route, digest])));

let failed = 0;
const snapshot = height => window.criticalElements.filter(element => element.isConnected).map(element => {
  const box = element.getBoundingClientRect(), style = getComputedStyle(element);
  const shown = style.display !== 'none' && style.visibility !== 'hidden' && style.opacity !== '0'
    && box.width > 1 && box.height > 1 && box.top < height && box.bottom > 0 && box.right > 0 && box.left < innerWidth;
  return [element.tagName.toLowerCase() + '.' + [...element.classList].slice(0, 3).join('.'), shown,
    ...[box.x, box.y, box.width].map(Math.round), style.color, style.backgroundColor, style.fontSize];
});
for (const entry of pages) {
  const locale = entry.route.startsWith('/en/') ? css.replaceAll('/de_DE/', '/en_US/') : css;
  for (const viewport of viewports.slice(0, 2)) {
    const views = [];
    for (const [name, sheet] of [['full', sheets.get(entry.digest)], ['critical', locale]]) {
      const page = await open(entry, sheet, viewport);
      await page.evaluate(() => { window.criticalElements = [...document.querySelectorAll('body *')]
        .filter(e => !['SCRIPT', 'STYLE', 'NOSCRIPT', 'TEMPLATE', 'LINK', 'BR'].includes(e.tagName)); });
      views.push(await page.evaluate(snapshot, viewport[1]));
      await page.close();
    }
    const [full, critical] = views;
    const differences = full.map((row, index) => [row, critical[index]]).filter(([a, b]) => (a[1] || b?.[1])
      && (!b || a[1] !== b[1] || a.slice(2, 5).some((value, i) => Math.abs(value - b[i + 2]) > 2) || a.slice(5).some((v, i) => v !== b[i + 5])));
    if (differences.length) failed++;
    notice(`${entry.route} ${viewport[0]}px: ${full.filter(row => row[1]).length} sichtbar, ${differences.length} abweichend ${JSON.stringify(differences.slice(0, 6))}`.slice(0, 1300));
  }
}
await browser.close();
notice(`Abweichende Ansichten: ${failed}`);
