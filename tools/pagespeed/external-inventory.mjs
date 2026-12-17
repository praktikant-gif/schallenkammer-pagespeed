import puppeteer from 'puppeteer-core';

const routes = ['/', '/en/', '/magnetfolien/', '/en/whiteboards/glassboards/',
  '/catalogsearch/result/?q=Magnet', '/en/catalogsearch/result/?q=Magnet', '/ampeln.html', '/en/traffic-lights.html'];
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
  const blocked = new Map();
  page.on('request', request => {
    const url = new URL(request.url());
    if (['about:', 'blob:', 'data:'].includes(url.protocol)) return request.continue();
    if (url.origin !== origin) {
      if (['https:', 'http:'].includes(url.protocol)) {
        const key = request.resourceType() + ':' + url.hostname;
        blocked.set(key, (blocked.get(key) ?? 0) + 1);
      }
      return request.abort();
    }
    if (!['GET', 'HEAD'].includes(request.method())) return request.abort();
    return request.continue({headers: {...request.headers(), authorization}});
  });
  await page.setViewport({width: 412, height: 823, isMobile: true, deviceScaleFactor: 1.75, hasTouch: true});
  const response = await page.goto(origin + route, {waitUntil:'networkidle2', timeout:45000});
  if (response.status() !== 200 || page.url() !== origin + route) throw Error('Unexpected page');
  await page.waitForSelector('.page-wrapper');
  const inventory = await page.evaluate(() => {
    const resources = new Map();
    for (const element of document.querySelectorAll('script[src],link[rel="preconnect"],link[rel="dns-prefetch"],iframe[src]')) {
      const address = new URL(element.src || element.href, location.href);
      if (address.origin === location.origin || !['https:', 'http:'].includes(address.protocol)) continue;
      const key = (element.rel || element.tagName.toLowerCase()) + ':' + address.hostname;
      resources.set(key,(resources.get(key) ?? 0)+1);
    }
    const scripts = performance.getEntriesByType('resource').filter(entry =>
      entry.initiatorType === 'script' && new URL(entry.name).origin === location.origin);
    return {externalDeclarations:[...resources],
      firstPartyScripts:scripts.length, firstPartyBytes:scripts.reduce((bytes,entry)=>bytes+entry.transferSize,0)};
  });
  console.log('::notice::PageSpeed external resource inventory '+JSON.stringify({route,blocked:[...blocked],inventory}));
} finally {
  await browser.close();
}
