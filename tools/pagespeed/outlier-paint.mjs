// Paired mobile Lighthouse comparison of package 10-009. "ohne" serves the same page with the package's image
// attributes removed; both variants are answered from memory, so only the markup differs.
import {execFileSync} from 'node:child_process';
import {createRequire} from 'node:module';
import {tmpdir} from 'node:os';
import {pathToFileURL} from 'node:url';

const origin = 'https://pagespeed.schallenkammer.de';
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const route = ['/', '/magnetfolien/', '/magnethaftflachen/', '/ampeln.html', '/en/alle-produkte/'][Number(process.argv[2])];
const median = values => [...values].sort((a, b) => a - b)[Math.floor(values.length / 2)];
execFileSync('npm', ['install', '--prefix', tmpdir() + '/lh', '--ignore-scripts', '--no-audit', '--no-fund', 'lighthouse@12.8.2'], {stdio: 'ignore'});
const {default: lighthouse} = await import(pathToFileURL(createRequire(tmpdir() + '/lh/').resolve('lighthouse')));
const {default: puppeteer} = await import('puppeteer-core');
// Same page with every picture fully loaded: sizes and page height must not depend on the package.
const strip = html => html.replace(/<img( loading="lazy")?( width="\d+" height="\d+")?(?=\s)/g, '<img');
const all = ['/', '/magnetfolien/', '/ampeln.html', '/catalogsearch/result/?q=Magnet', '/magnete-fuer-lean-management', '/whiteboards/glassboards/', '/magnetfolie-190-roh.html',
  '/magnetsystem-topfmagnet-mit-magnetkern-aus-ferrit.html', '/anwendungsbeispiele', '/magnetsysteme/topfmagnete/', '/glas-whiteboard.html', '/glas-whiteboard-premium.html', '/magnethaftflachen/',
  '/magnetfolien/magnetfolie-selbstklebend/', '/alle-produkte/', '/en/', '/en/magnetfolien/', '/en/traffic-lights.html', '/en/catalogsearch/result/?q=Magnet', '/en/magnete-fuer-lean-management',
  '/en/whiteboards/glassboards/', '/en/magnetic-foil-190.html', '/en/magnetic-system-pot-magnet-with-magnetic-core-made-of-ferrite.html', '/en/anwendungsbeispiele', '/en/magnetsysteme/topfmagnete/',
  '/en/magnethaftflachen/', '/en/alle-produkte/', '/en/magnetfolien/magnetfolie-selbstklebend/', '/en/whiteboards/mobile-whiteboards/', '/en/magnete-zur-organisation/wertstrom-magnete/', '/checkout/cart/'];
{
  const browser = await puppeteer.launch({executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox', '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de']});
  for (const path of all.filter((_, index) => index % 5 === Number(process.argv[2]))) {
    const html = await (await fetch(origin + path, {headers: {authorization}, redirect: 'follow'})).text();
    for (const width of [412, 1350]) {
      const result = {};
      await Promise.all([['ohne', strip(html)], ['mit', html]].map(async ([name, body]) => {
        const context = await browser.createBrowserContext(), page = await context.newPage();
        await page.setViewport({width, height: 900, isMobile: width < 700, hasTouch: width < 700});
        await page.setRequestInterception(true);
        page.on('request', request => {
          if (!request.url().startsWith(origin + '/')) return request.abort();
          if (request.isNavigationRequest() && request.frame() === page.mainFrame()) return request.respond({status: 200, contentType: 'text/html; charset=UTF-8', body});
          return request.continue({headers: {...request.headers(), authorization}});
        });
        await page.goto(origin + path, {waitUntil: 'load', timeout: 60000});
        await page.evaluate(() => document.querySelectorAll('img[loading=lazy]').forEach(n => { n.loading = 'eager'; }));
        await page.waitForNetworkIdle({idleTime: 1000, timeout: 20000}).catch(() => {});
        await page.evaluate(() => Promise.race([Promise.all([...document.images].filter(n => !n.complete).map(n => new Promise(r => { n.onload = n.onerror = r; }))), new Promise(r => setTimeout(r, 8000))]));
        await new Promise(r => setTimeout(r, 800));
        result[name] = await page.evaluate(() => ({hoehe: document.body.scrollHeight, bilder: [...document.images].filter(n => n.getClientRects().length).map(n => {
          const b = n.getBoundingClientRect(); return [(n.getAttribute('src') ?? '').slice(-42), Math.round(b.width), Math.round(b.height), n.naturalWidth > 0]; })}));
        await context.close();
      }));
      const {ohne, mit} = result;
      const changed = ohne.bilder.map((x, i) => [x, mit.bilder[i]]).filter(([x, y]) => !y || Math.abs(x[1] - y[1]) > 1 || Math.abs(x[2] - y[2]) > 1);
      console.log(`DIAG Layout ${path} ${width}: ` + JSON.stringify({hoehe: [ohne.hoehe, mit.hoehe], bilder: [ohne.bilder.length, mit.bilder.length], abweichend: changed.length, beispiele: changed.slice(0, 4), nichtGeladen: mit.bilder.filter(x => !x[3]).length}));
    }
  }
  await browser.close();
}
const mit = await (await fetch(origin + route, {headers: {authorization}, redirect: 'error'})).text();
let sized = 0, lazy = 0;
// The package writes its attributes directly behind "<img", which no template does.
const ohne = mit.replace(/<img( loading="lazy")?( width="\d+" height="\d+")?(?=\s)/g, (all, a, b) => { if (a) lazy++; if (b) sized++; return '<img'; });
console.log('DIAG Paketwirkung ' + route + ': ' + JSON.stringify({abmessungen: sized, lazyMenue: lazy, zeichen: [ohne.length, mit.length]}));
const bodies = {ohne, mit}, rows = {ohne: [], mit: []}, loaded = {ohne: [], mit: []};
for (let run = 0; run < 5; run++) {
  for (const name of run % 2 ? ['mit', 'ohne'] : ['ohne', 'mit']) {
    const browser = await puppeteer.launch({executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox', '--disable-background-networking',
      '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
    try {
      const page = await browser.newPage();
      await page.setRequestInterception(true);
      page.on('request', request => {
        if (!request.url().startsWith(origin + '/')) return request.continue();
        if (request.isNavigationRequest() && request.url() === origin + route) return request.respond({status: 200, contentType: 'text/html; charset=UTF-8', body: bodies[name]});
        return request.continue({headers: {...request.headers(), authorization}});
      });
      const {lhr} = await lighthouse(origin + route, {onlyCategories: ['performance'], logLevel: 'silent'}, undefined, page);
      if (lhr.runtimeError || lhr.categories.performance.score === null) throw Error('Lauf ungültig');
      const value = id => lhr.audits[id].numericValue;
      rows[name].push([Math.round(lhr.categories.performance.score * 100), Math.round(value('first-contentful-paint')), Math.round(value('largest-contentful-paint')), Math.round(value('total-blocking-time')), Number(value('cumulative-layout-shift').toFixed(3))]);
      const pictures = lhr.audits['network-requests'].details.items.filter(x => x.resourceType === 'Image' && x.url.startsWith(origin));
      loaded[name].push([pictures.length, Math.round(pictures.reduce((sum, x) => sum + (x.transferSize ?? 0), 0) / 1024)]);
    } finally {
      await browser.close();
    }
  }
}
for (const name of ['ohne', 'mit']) {
  console.log(`DIAG Messung ${route} ${name}: ` + JSON.stringify({punkte: rows[name].map(r => r[0]), cls: rows[name].map(r => r[4]),
    median: Object.fromEntries(['punkte', 'fcp', 'lcp', 'tbt', 'cls'].map((key, i) => [key, median(rows[name].map(r => r[i]))])), bilderUndKB: loaded[name]}));
}
