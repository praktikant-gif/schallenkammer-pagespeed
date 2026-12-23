// Read-only: which element paints last, what shifts, and what delays it on the five weakest mobile pages.
import puppeteer from 'puppeteer-core';

const routes = ['/glas-whiteboard.html', '/glas-whiteboard-premium.html', '/magnethaftflachen/',
  '/magnetfolien/magnetfolie-selbstklebend/', '/alle-produkte/'];
const origin = 'https://pagespeed.schallenkammer.de';
const route = routes[Number(process.argv[2])];
if (!route || !process.env.U || !process.env.P) throw Error('Missing input');
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;

const browser = await puppeteer.launch({
  executablePath: '/usr/bin/google-chrome',
  args: ['--no-sandbox', '--disable-background-networking',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
});

async function visit(report) {
  const context = await browser.createBrowserContext();
  try {
    const page = await context.newPage();
    await page.setRequestInterception(true);
    page.on('request', request => {
      const url = new URL(request.url());
      if (['about:', 'blob:', 'data:'].includes(url.protocol)) return request.continue();
      if (url.origin !== origin || !['GET', 'HEAD'].includes(request.method())) return request.abort();
      return request.continue({headers: {...request.headers(), authorization}});
    });
    await page.setViewport({width: 412, height: 823, isMobile: true, deviceScaleFactor: 1.75, hasTouch: true});
    const cdp = await page.createCDPSession();
    await cdp.send('Emulation.setCPUThrottlingRate', {rate: 4});
    await cdp.send('Network.emulateNetworkConditions', {
      offline: false, latency: 150, downloadThroughput: 1638400 / 8, uploadThroughput: 675000 / 8,
    });
    await page.evaluateOnNewDocument(() => {
      const describe = node => {
        if (!node) return null;
        const element = node.nodeType === 1 ? node : node.parentElement;
        const parts = [];
        for (let e = element; e && parts.length < 4; e = e.parentElement) {
          parts.unshift(e.tagName.toLowerCase() + (e.id ? '#' + e.id : '')
            + [...e.classList].slice(0, 2).map(c => '.' + c).join(''));
        }
        return parts.join('>');
      };
      window.paintTrace = {lcp: [], shifts: []};
      new PerformanceObserver(list => {
        for (const entry of list.getEntries()) {
          window.paintTrace.lcp.push({
            node: describe(entry.element), size: entry.size, time: Math.round(entry.startTime),
            file: entry.url ? new URL(entry.url).pathname.split('/').pop() : null,
            loading: entry.element?.getAttribute('loading') ?? null,
            priority: entry.element?.getAttribute('fetchpriority') ?? null,
          });
        }
      }).observe({type: 'largest-contentful-paint', buffered: true});
      new PerformanceObserver(list => {
        for (const entry of list.getEntries()) {
          if (entry.hadRecentInput || entry.value < 0.005) continue;
          window.paintTrace.shifts.push({
            value: Number(entry.value.toFixed(3)), time: Math.round(entry.startTime),
            nodes: entry.sources.slice(0, 3).map(s => ({
              node: describe(s.node), y: [Math.round(s.previousRect.y), Math.round(s.currentRect.y)],
              h: [Math.round(s.previousRect.height), Math.round(s.currentRect.height)],
            })),
          });
        }
      }).observe({type: 'layout-shift', buffered: true});
    });
    const response = await page.goto(origin + route, {waitUntil: 'load', timeout: 90000});
    if (response.status() !== 200 || page.url() !== origin + route) throw Error('Unexpected page');
    await page.waitForSelector('.page-wrapper');
    await new Promise(resolve => setTimeout(resolve, 4000));
    if (!report) return;
    const result = await page.evaluate(() => {
      const last = window.paintTrace.lcp.at(-1);
      const resources = performance.getEntriesByType('resource').map(r => ({
        file: new URL(r.name).pathname.split('/').pop().slice(0, 48),
        start: Math.round(r.startTime), end: Math.round(r.responseEnd), kb: Math.round(r.encodedBodySize / 1024),
      }));
      return {
        ttfb: Math.round(performance.getEntriesByType('navigation')[0].responseStart),
        fcp: Math.round(performance.getEntriesByName('first-contentful-paint')[0]?.startTime ?? 0),
        lcp: window.paintTrace.lcp, shifts: window.paintTrace.shifts,
        key: resources.filter(r => /\.(?:min\.css|min\.js|woff2?|ttf)$/.test(r.file) || r.file === last?.file).slice(0, 14),
      };
    });
    for (const [name, value] of Object.entries(result)) {
      console.log('::notice title=' + name + '::' + route + ' ' + JSON.stringify(value));
    }
  } finally {
    await context.close();
  }
}

try {
  await visit(false);
  await visit(true);
} finally {
  await browser.close();
}
