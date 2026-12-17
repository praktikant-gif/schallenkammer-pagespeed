import puppeteer from 'puppeteer-core';

const routes = ['/magnetsysteme/topfmagnete/', '/en/magnetsysteme/topfmagnete/',
  '/magnete-fuer-lean-management', '/en/magnete-fuer-lean-management'];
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
try {
  const page = await browser.newPage();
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
  await page.evaluateOnNewDocument(() => {
    window.categoryLcp = [];
    window.lcpLongTasks = [];
    new PerformanceObserver(list => {
      for (const entry of list.getEntries()) {
        window.lcpLongTasks.push([Math.round(entry.startTime), Math.round(entry.duration)]);
      }
    }).observe({type:'longtask',buffered:true});
    new PerformanceObserver(list => {
      for (const entry of list.getEntries()) {
        const node = entry.element;
        const url = entry.url && new URL(entry.url);
        const resource = entry.url && performance.getEntriesByName(entry.url, 'resource')[0];
        window.categoryLcp.push({
          tag: node?.tagName ?? null,
          font: node ? getComputedStyle(node).fontFamily.split(',')[0].trim() : null,
          insideMain: Boolean(node?.closest('main')),
          textLength: node?.textContent?.trim().length ?? 0,
          classNames: node?.classList ? [...node.classList].slice(0, 5) : [],
          file: url?.origin === location.origin ? url.pathname.split('/').pop() : null,
          product: Boolean(node?.closest('.product-item-info')),
          loading: node?.getAttribute('loading'),
          priority: node?.getAttribute('fetchpriority'),
          time: Math.round(entry.startTime),
          load: Math.round(entry.loadTime),
          render: Math.round(entry.renderTime),
          imageRequest: resource ? Math.round(resource.startTime) : null,
          imageEnd: resource ? Math.round(resource.responseEnd) : null,
          initiator: resource?.initiatorType ?? null,
        });
      }
    }).observe({type:'largest-contentful-paint', buffered:true});
  });
  const response = await page.goto(origin + route, {waitUntil:'load', timeout:60000});
  if (response.status() !== 200 || page.url() !== origin + route) throw Error('Unexpected page');
  await page.waitForSelector('.page-wrapper');
  await new Promise(resolve => setTimeout(resolve, 4500));
  const result = await page.evaluate(() => ({
    lcp: window.categoryLcp,
    nav: performance.getEntriesByType('navigation').map(entry => [
      Math.round(entry.responseStart), Math.round(entry.domContentLoadedEventEnd),
    ]),
    paints: performance.getEntriesByType('paint').map(entry => [entry.name,Math.round(entry.startTime)]),
    resources: performance.getEntriesByType('resource').filter(entry => {
      const address = new URL(entry.name);
      return address.origin === location.origin && /\.(?:css|woff2?|ttf)$/.test(address.pathname);
    }).slice(0,12).map(entry => [
      new URL(entry.name).pathname.split('/').pop(),
      Math.round(entry.startTime), Math.round(entry.responseEnd), entry.transferSize, entry.renderBlockingStatus,
    ]),
    longTasks: window.lcpLongTasks.slice(0,14),
  }));
  console.log('::notice::Text native timing '+JSON.stringify({route,result}));
} finally {
  await browser.close();
}
