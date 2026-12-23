// Mobile Lighthouse overview of all reference pages with the causes of LCP and blocking time.
import {execFileSync} from 'node:child_process';
import {createRequire} from 'node:module';
import {tmpdir} from 'node:os';
import {pathToFileURL} from 'node:url';

const origin = 'https://pagespeed.schallenkammer.de', RUNS = 3, DESKTOP = false;
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const all = ['/', '/magnetfolien/', '/ampeln.html', '/catalogsearch/result/?q=Magnet', '/magnete-fuer-lean-management', '/whiteboards/glassboards/', '/magnetfolie-190-roh.html',
  '/magnetsystem-topfmagnet-mit-magnetkern-aus-ferrit.html', '/anwendungsbeispiele', '/magnetsysteme/topfmagnete/', '/glas-whiteboard.html', '/glas-whiteboard-premium.html', '/magnethaftflachen/',
  '/magnetfolien/magnetfolie-selbstklebend/', '/alle-produkte/', '/en/', '/en/magnetfolien/', '/en/traffic-lights.html', '/en/catalogsearch/result/?q=Magnet', '/en/magnete-fuer-lean-management',
  '/en/whiteboards/glassboards/', '/en/magnetic-foil-190.html', '/en/magnetic-system-pot-magnet-with-magnetic-core-made-of-ferrite.html', '/en/anwendungsbeispiele', '/en/magnetsysteme/topfmagnete/',
  '/en/magnethaftflachen/', '/en/alle-produkte/', '/en/magnetfolien/magnetfolie-selbstklebend/', '/en/whiteboards/mobile-whiteboards/', '/en/magnete-zur-organisation/wertstrom-magnete/'];
const median = values => [...values].sort((a, b) => a - b)[Math.floor(values.length / 2)];
execFileSync('npm', ['install', '--prefix', tmpdir() + '/lh', '--ignore-scripts', '--no-audit', '--no-fund', 'lighthouse@12.8.2'], {stdio: 'ignore'});
const load = createRequire(tmpdir() + '/lh/');
const {default: lighthouse} = await import(pathToFileURL(load.resolve('lighthouse')));
const {default: desktop} = await import(pathToFileURL(load.resolve('lighthouse/core/config/desktop-config.js')));
const {default: puppeteer} = await import('puppeteer-core');
for (const path of all.filter((_, index) => index % 5 === Number(process.argv[2]))) {
  await (await fetch(origin + path, {headers: {authorization}})).text();
  const runs = [];
  for (let run = 0; run < RUNS; run++) {
    const browser = await puppeteer.launch({executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox', '--disable-background-networking',
      '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
    try {
      const {lhr} = await lighthouse(origin + path, {port: Number(new URL(browser.wsEndpoint()).port), extraHeaders: {authorization}, onlyCategories: ['performance'], logLevel: 'silent'}, DESKTOP ? desktop : undefined);
      if (lhr.runtimeError || lhr.categories.performance.score === null) { console.log('DIAG Ungültig ' + path); continue; }
      const value = id => lhr.audits[id]?.numericValue ?? 0;
      runs.push({score: Math.round(lhr.categories.performance.score * 100), ttfb: Math.round(value('server-response-time')), fcp: Math.round(value('first-contentful-paint')), lcp: Math.round(value('largest-contentful-paint')),
        tbt: Math.round(value('total-blocking-time')), cls: Number(value('cumulative-layout-shift').toFixed(3)), si: Math.round(value('speed-index')), lhr});
    } finally {
      await browser.close();
    }
  }
  if (!runs.length) continue;
  const typical = runs.find(r => r.score === median(runs.map(x => x.score))), {audits} = typical.lhr;
  console.log(`DIAG Uebersicht ${path}: ` + JSON.stringify({punkte: runs.map(r => r.score), ...Object.fromEntries(['score', 'ttfb', 'fcp', 'lcp', 'tbt', 'cls', 'si'].map(k => [k, median(runs.map(r => r[k]))]))}));
  const parts = audits['largest-contentful-paint-element']?.details?.items ?? [];
  const short = url => String(url).replace(origin, '').slice(-70);
  console.log(`DIAG LCP ${path}: ` + JSON.stringify({element: parts[0]?.items?.[0]?.node?.snippet?.slice(0, 260), phasen: parts[1]?.items?.map(x => [x.phase, Math.round(x.timing)])}));
  const requests = audits['network-requests'].details.items;
  const sum = type => { const list = requests.filter(x => x.resourceType === type); return [list.length, Math.round(list.reduce((s, x) => s + (x.transferSize ?? 0), 0) / 1024)]; };
  console.log(`DIAG Last ${path}: ` + JSON.stringify({bilder: sum('Image'), skripte: sum('Script'), css: sum('Stylesheet'), schrift: sum('Font'), html: sum('Document'), daten: [sum('XHR'), sum('Fetch')],
    grosseBilder: requests.filter(x => x.resourceType === 'Image').sort((a, b) => b.transferSize - a.transferSize).slice(0, 4).map(x => [short(x.url), Math.round(x.transferSize / 1024), x.priority])}));
  console.log(`DIAG Arbeit ${path}: ` + JSON.stringify({haupt: audits['mainthread-work-breakdown'].details.items.slice(0, 5).map(x => [x.group, Math.round(x.duration)]), skript: audits['bootup-time'].details.items.slice(0, 3).map(x => [short(x.url), Math.round(x.total)]),
    lang: audits['long-tasks'].details?.items.slice(0, 6).map(x => [short(x.url), Math.round(x.startTime), Math.round(x.duration)])}));
}
