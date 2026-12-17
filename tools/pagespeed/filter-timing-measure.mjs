import puppeteer from 'puppeteer-core';

const routes = ['/', '/en/'];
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
  const stages = [];
  const cdp = await page.createCDPSession();
  await cdp.send('Emulation.setCPUThrottlingRate', {rate: 4});
  const searchPath = (route === '/en/' ? '/en' : '') + '/catalogsearch/result/?q=Magnet';
  const selector = '.product-item-info .product-item-link';

  async function navigate(path, ready, label) {
    const start = performance.now();
    const response = await page.goto(origin + path, {waitUntil:'domcontentloaded'});
    if (response.status() !== 200 || new URL(page.url()).origin !== origin) throw Error('Navigation response');
    await page.waitForSelector(ready, {visible:true, timeout:15000});
    const times = await page.evaluate(() => {
      const nav = performance.getEntriesByType('navigation')[0];
      return [Math.round(nav.responseStart), Math.round(nav.domContentLoadedEventEnd)];
    });
    const value = response.headers()['server-timing'] ?? '';
    const metric = key => {
      const match = value.match(new RegExp('(?:^|,\\s*)' + key + ';dur=([0-9.]+)(?:,|$)'));
      return match ? Number(match[1]) : null;
    };
    stages.push({label, ready:Math.round(performance.now()-start), ttfb:times[0], domReady:times[1],
      beforeLayout:metric('ps_before_layout'), layout:metric('ps_layout')});
  }

  await navigate(route, '.logo', 'home');
  await navigate(searchPath, selector, 'search');
  const links = () => page.$$eval(selector, anchors => anchors.map(anchor => anchor.href).join(' '));
  const baseline = await links();
  const facet = await page.$$eval('#narrow-by-list a[href],.filter-options a[href]', anchors =>
    anchors.map(anchor => new URL(anchor.href)).find(address =>
      address.origin === location.origin && /^\/(?:en\/)?catalogsearch\/result\/(?:index\/)?$/.test(address.pathname) &&
      address.searchParams.get('q') === 'Magnet' && address.searchParams.has('cat'))?.href ?? null);
  if (!facet) throw Error('Missing facet link');
  const filter = new URL(facet);
  await navigate(filter.pathname + filter.search, selector, 'filter');
  if (await links() === baseline) throw Error('Filter did not change results');
  const reset = await page.$$eval('.filter-actions a[href],.filter-current a[href]', anchors =>
    anchors.map(anchor => new URL(anchor.href)).find(address =>
      address.origin === location.origin && /^\/(?:en\/)?catalogsearch\/result\/(?:index\/)?$/.test(address.pathname) &&
      address.searchParams.get('q') === 'Magnet' && [...address.searchParams.keys()].every(key => key === 'q'))?.href ?? null);
  if (!reset) throw Error('Missing reset link');
  const resetUrl = new URL(reset);
  await navigate(resetUrl.pathname + resetUrl.search, selector, 'reset filter');
  if (await links() !== baseline) throw Error('Reset did not restore results');

  const repeated = [];
  for (let repeat = 0; repeat < 3; repeat++) {
    await navigate(filter.pathname + filter.search, selector, 'filter repeat');
    if (await links() === baseline) throw Error('Repeated filter did not change results');
    await navigate(resetUrl.pathname + resetUrl.search, selector, 'reset repeat');
    if (await links() !== baseline) throw Error('Repeated reset did not restore results');
    repeated.push(stages.splice(-2, 2));
  }
  console.log('::notice::PageSpeed filter server timing '+JSON.stringify({route,initial:stages,repeated}));
  if ([...stages,...repeated.flat()].filter(stage=>stage.label.startsWith('filter'))
    .some(stage=>stage.beforeLayout===null||stage.layout===null)) throw Error('Missing isolated server timing');
} finally {
  await browser.close();
}
