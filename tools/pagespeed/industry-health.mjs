import puppeteer from 'puppeteer-core';

const routes = ['/magnete-fuer-lean-management', '/en/magnete-fuer-lean-management'];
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
  const response = await page.goto(origin + route, {waitUntil: 'domcontentloaded'});
  const expectedRoute = new URL(page.url()).origin === origin && new URL(page.url()).pathname === route;
  if (response.status() !== 200 || !expectedRoute) {
    console.log('::error::Industry page response '+JSON.stringify({route,status:response.status(),expectedRoute}));
    throw Error('Unexpected industry route');
  }
  const health = await page.evaluate(() => {
    const main = document.querySelector('main');
    const visible = node => Boolean(node.getBoundingClientRect().width && node.getBoundingClientRect().height &&
      getComputedStyle(node).visibility === 'visible');
    const primaryHeading = [...(main?.querySelectorAll('h1') ?? [])].find(visible);
    const images = [...(main?.querySelectorAll('img') ?? [])].filter(visible);
    return {
      language: document.documentElement.lang.toLowerCase().split('-')[0],
      heading: Boolean(primaryHeading?.textContent.trim()),
      textLength: main?.innerText.trim().length ?? 0,
      visibleLinks: [...(main?.querySelectorAll('a[href]') ?? [])].filter(visible).length,
      visibleImages: images.length,
    };
  });
  console.log('::notice::Industry page health '+JSON.stringify({route,health}));
  if (!health.heading || health.textLength === 0 || !health.visibleLinks ||
      health.language !== (route.startsWith('/en/') ? 'en' : 'de')) throw Error('Industry content health failed');
} finally {
  await browser.close();
}
