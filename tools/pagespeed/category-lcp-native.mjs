import puppeteer from 'puppeteer-core';

const routes = ['/magnetsysteme/topfmagnete/', '/en/magnetsysteme/topfmagnete/',
  '/magnetfolien/', '/en/magnetfolien/'];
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
    new PerformanceObserver(list => {
      for (const entry of list.getEntries()) {
        const node = entry.element;
        const url = entry.url && new URL(entry.url);
        const resource = entry.url && performance.getEntriesByName(entry.url, 'resource')[0];
        window.categoryLcp.push({
          tag: node?.tagName ?? null,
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
    cards: document.querySelectorAll('.product-item-info').length,
    visibleImages: [...document.querySelectorAll('.product-item-info img')].filter(image => {
      const box = image.getBoundingClientRect();
      return box.width && box.height && box.bottom > 0 && box.top < innerHeight;
    }).slice(0, 6).map(image => ({
      filename: new URL(image.currentSrc || image.src).pathname.split('/').pop(),
      loading: image.getAttribute('loading'),
      y: Math.round(image.getBoundingClientRect().top),
      complete: image.complete,
    })),
  }));
  console.log('::notice::Category native LCP '+JSON.stringify({route,result}));
} finally {
  await browser.close();
}
