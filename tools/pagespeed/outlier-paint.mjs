// Paired mobile Lighthouse comparison against the server's own switch: ?psab=<name> leaves one package out.
import {execFileSync} from 'node:child_process';
import {createRequire} from 'node:module';
import {tmpdir} from 'node:os';
import {pathToFileURL} from 'node:url';

const origin = 'https://pagespeed.schallenkammer.de', SWITCH = 'bilder', RUNS = 5, job = Number(process.argv[2]);
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const route = ['/', '/magnetfolien/', '/magnethaftflachen/', '/ampeln.html', '/en/alle-produkte/'][job];
const layout = ['/whiteboards/glassboards/', '/glas-whiteboard.html', '/en/', '/en/whiteboards/glassboards/', '/checkout/cart/'][job];
const variants = {ohne: '?psab=' + SWITCH, mit: '?psab=an'};
const median = values => [...values].sort((a, b) => a - b)[Math.floor(values.length / 2)];
execFileSync('npm', ['install', '--prefix', tmpdir() + '/lh', '--ignore-scripts', '--no-audit', '--no-fund', 'lighthouse@12.8.2'], {stdio: 'ignore'});
const {default: lighthouse} = await import(pathToFileURL(createRequire(tmpdir() + '/lh/').resolve('lighthouse')));
const {default: puppeteer} = await import('puppeteer-core');
const start = () => puppeteer.launch({executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox', '--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
for (const path of [route, layout]) {
  for (const width of [412, 1350]) {
    const browser = await start(), result = {};
    try {
      for (const name of ['ohne', 'mit']) {
        const page = await browser.newPage();
        await page.setExtraHTTPHeaders({authorization});
        await page.setViewport({width, height: 900, isMobile: width < 700, hasTouch: width < 700});
        await page.goto(origin + path + variants[name], {waitUntil: 'domcontentloaded', timeout: 60000});
        await page.waitForNetworkIdle({idleTime: 1000, timeout: 20000}).catch(() => {});
        await page.evaluate(() => document.querySelectorAll('img[loading=lazy]').forEach(n => { n.loading = 'eager'; }));
        await page.waitForNetworkIdle({idleTime: 1000, timeout: 20000}).catch(() => {});
        result[name] = await page.evaluate(() => ({hoehe: document.body.scrollHeight, bilder: [...document.images].filter(n => n.getClientRects().length).map(n => {
          const b = n.getBoundingClientRect(); return [(n.getAttribute('src') ?? '').slice(-42), Math.round(b.width), Math.round(b.height)]; })}));
        await page.close();
      }
      const {ohne, mit} = result, changed = ohne.bilder.map((x, i) => [x, mit.bilder[i]]).filter(([x, y]) => !y || Math.abs(x[1] - y[1]) > 1 || Math.abs(x[2] - y[2]) > 1);
      console.log(`DIAG Layout ${path} ${width}: ` + JSON.stringify({hoehe: [ohne.hoehe, mit.hoehe], bilder: [ohne.bilder.length, mit.bilder.length], abweichend: changed.length, beispiele: changed.slice(0, 3)}));
    } catch (error) {
      console.log(`DIAG Layout ${path} ${width} nicht prüfbar: ${error.message}`);
    } finally {
      await browser.close();
    }
  }
}
const rows = {ohne: [], mit: []};
for (let run = 0; run < RUNS; run++) {
  for (const name of run % 2 ? ['mit', 'ohne'] : ['ohne', 'mit']) {
    const browser = await start();
    try {
      const {lhr} = await lighthouse(origin + route + variants[name], {port: Number(new URL(browser.wsEndpoint()).port), extraHeaders: {authorization}, onlyCategories: ['performance'], logLevel: 'silent'});
      if (lhr.runtimeError || lhr.categories.performance.score === null) { console.log('DIAG Lauf ungültig'); continue; }
      const value = id => lhr.audits[id].numericValue, items = lhr.audits['network-requests'].details.items;
      const pictures = items.filter(x => x.resourceType === 'Image' && x.url.startsWith(origin));
      const entry = lhr.audits['largest-contentful-paint-element']?.details?.items ?? [];
      rows[name].push({punkte: Math.round(lhr.categories.performance.score * 100), fcp: Math.round(value('first-contentful-paint')), lcp: Math.round(value('largest-contentful-paint')), tbt: Math.round(value('total-blocking-time')),
        cls: Number(value('cumulative-layout-shift').toFixed(3)), bilder: pictures.length, kb: Math.round(pictures.reduce((sum, x) => sum + (x.transferSize ?? 0), 0) / 1024), element: entry[0]?.items?.[0]?.node?.snippet?.slice(0, 160)});
    } finally {
      await browser.close();
    }
  }
}
for (const name of ['ohne', 'mit']) {
  const list = rows[name];
  console.log(`DIAG Messung ${route} ${name}: ` + JSON.stringify({punkte: list.map(r => r.punkte), lcp: list.map(r => r.lcp), median: Object.fromEntries(['punkte', 'fcp', 'lcp', 'tbt', 'cls', 'bilder', 'kb'].map(key => [key, median(list.map(r => r[key]))])), element: list[0]?.element}));
}
