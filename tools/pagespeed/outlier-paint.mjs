// Paired mobile Lighthouse comparison of one package: both variants alternate in the same job on the same runner.
// 10-008: an unknown query parameter makes the server build the hidden product options as before.
import {execFileSync} from 'node:child_process';
import {createRequire} from 'node:module';
import {tmpdir} from 'node:os';
import {pathToFileURL} from 'node:url';

const origin = 'https://pagespeed.schallenkammer.de';
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const routes = ['/magnetfolien/', '/alle-produkte/', '/magnethaftflachen/', '/en/alle-produkte/', '/magnetfolien/magnetfolie-selbstklebend/'];
const route = routes[Number(process.argv[2])];
const variants = {ohne: route + '?psab=1', mit: route + '?p=1'};
const headers = {authorization};
const median = values => [...values].sort((a, b) => a - b)[Math.floor(values.length / 2)];

// Uncached server time: a new address per request, both variants in turn.
const server = {ohne: [], mit: []}, bytes = {};
for (let run = 0; run < 5; run++) {
  for (const name of run % 2 ? ['mit', 'ohne'] : ['ohne', 'mit']) {
    const stamp = Date.now() + '' + run;
    const start = performance.now();
    const response = await fetch(origin + route + (name === 'mit' ? '?id=' + stamp : '?psab=' + stamp), {headers, redirect: 'error'});
    server[name].push(Math.round(performance.now() - start));
    bytes[name] = (await response.text()).length;
    if (!response.ok) throw Error('HTTP ' + response.status);
  }
}
console.log('DIAG Server ohne Cache ' + route + ': ' + JSON.stringify({ohne: server.ohne, mit: server.mit, median: [median(server.ohne), median(server.mit)], zeichen: bytes}));

// Where sliders and hCaptcha really occur, from the delivered HTML of all reference pages.
const inventory = ['/', '/magnetfolien/', '/ampeln.html', '/catalogsearch/result/?q=Magnet', '/magnete-fuer-lean-management', '/whiteboards/glassboards/', '/magnetfolie-190-roh.html',
  '/magnetsystem-topfmagnet-mit-magnetkern-aus-ferrit.html', '/anwendungsbeispiele', '/magnetsysteme/topfmagnete/', '/glas-whiteboard.html', '/glas-whiteboard-premium.html', '/magnethaftflachen/',
  '/magnetfolien/magnetfolie-selbstklebend/', '/alle-produkte/', '/en/', '/en/magnetfolien/', '/en/traffic-lights.html', '/en/catalogsearch/result/?q=Magnet', '/en/magnete-fuer-lean-management',
  '/en/whiteboards/glassboards/', '/en/magnetic-foil-190.html', '/en/magnetic-system-pot-magnet-with-magnetic-core-made-of-ferrite.html', '/en/anwendungsbeispiele', '/en/magnetsysteme/topfmagnete/',
  '/en/magnethaftflachen/', '/en/alle-produkte/', '/en/magnetfolien/magnetfolie-selbstklebend/', '/en/whiteboards/mobile-whiteboards/', '/en/magnete-zur-organisation/wertstrom-magnete/', '/checkout/cart/'];
for (const path of inventory.filter((_, index) => index % 5 === Number(process.argv[2]))) {
  const response = await fetch(origin + path, {headers}), html = await response.text();
  const count = pattern => (html.match(pattern) ?? []).length;
  console.log('DIAG Inventar ' + path + ': ' + JSON.stringify({status: response.status, sliderListe: count(/class="[^"]*owl-carousel-products-/g), owl: count(/owl_carousel|owlCarousel|owl-carousel/g), slick: count(/data-appearance="(?:carousel|default)"[^>]*data-autoplay|slick/g),
    pagebuilderSlider: count(/data-content-type="slider"/g), fotorama: count(/mage\/gallery\/gallery/g), newsletter: count(/newsletter-validate-detail/g), hcaptcha: [...new Set(html.match(/"enabled":\{"login"[^}]*\}/g) ?? [])], groesse: html.match(/"size":"(?:invisible|normal|compact)"/g)}));
}

execFileSync('npm', ['install', '--prefix', tmpdir() + '/lh', '--ignore-scripts', '--no-audit', '--no-fund', 'lighthouse@12.8.2'], {stdio: 'ignore'});
const load = createRequire(tmpdir() + '/lh/');
const {default: lighthouse} = await import(pathToFileURL(load.resolve('lighthouse')));
const {default: puppeteer} = await import('puppeteer-core');
// Card by card: which visible text differs between the two variants once all scripts have run?
{
  const browser = await puppeteer.launch({executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de']});
  const texts = {};
  for (const name of ['ohne', 'mit']) {
    const page = await browser.newPage();
    await page.setExtraHTTPHeaders(headers);
    await page.setViewport({width: 412, height: 823, isMobile: true, hasTouch: true});
    await page.goto(origin + variants[name], {waitUntil: 'load', timeout: 60000});
    await page.waitForNetworkIdle({idleTime: 1500, timeout: 15000}).catch(() => {});
    texts[name] = await page.$$eval('.products-grid .product-item-info', n => n.map(x => x.innerText.replace(/\s+/g, ' ').trim()));
    await page.close();
  }
  await browser.close();
  const amounts = text => (text.match(/\d[\d.,]*/g) ?? []).join(' ');
  const plain = text => text.replace(/[\s.]/g, '');
  const pairs = texts.ohne.map((text, i) => [text, texts.mit[i] ?? '']);
  console.log('DIAG Kartentexte ' + route + ': ' + JSON.stringify({karten: [texts.ohne.length, texts.mit.length], verschieden: pairs.filter(([a, b]) => a !== b).length,
    nurAbstandOderPunkt: pairs.filter(([a, b]) => a !== b && plain(a) === plain(b)).length, betragAnders: pairs.filter(([a, b]) => amounts(a) !== amounts(b)).slice(0, 6), wortlautAnders: pairs.filter(([a, b]) => plain(a) !== plain(b)).slice(0, 4)}));
}

for (const path of Object.values(variants)) await (await fetch(origin + path, {headers})).text();
const rows = {ohne: [], mit: []};
for (let run = 0; run < 5; run++) {
  for (const name of run % 2 ? ['mit', 'ohne'] : ['ohne', 'mit']) {
    const browser = await puppeteer.launch({executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox', '--disable-background-networking',
      '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
    try {
      const {lhr} = await lighthouse(origin + variants[name], {port: Number(new URL(browser.wsEndpoint()).port), extraHeaders: headers, onlyCategories: ['performance'], logLevel: 'silent'});
      const value = id => lhr.audits[id].numericValue;
      if (lhr.runtimeError || lhr.categories.performance.score === null) throw Error('Lauf ungültig');
      rows[name].push([Math.round(lhr.categories.performance.score * 100), Math.round(value('server-response-time')), Math.round(value('first-contentful-paint')),
        Math.round(value('largest-contentful-paint')), Math.round(value('total-blocking-time')), Number(value('cumulative-layout-shift').toFixed(3))]);
    } finally {
      await browser.close();
    }
  }
}
for (const name of ['ohne', 'mit']) {
  console.log(`DIAG Messung ${route} ${name}: ` + JSON.stringify({punkte: rows[name].map(r => r[0]),
    median: Object.fromEntries(['punkte', 'ttfb', 'fcp', 'lcp', 'tbt', 'cls'].map((key, i) => [key, median(rows[name].map(r => r[i]))]))}));
}
