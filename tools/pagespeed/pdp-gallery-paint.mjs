import puppeteer from 'puppeteer-core';

const routes = ['/magnetfolie-190-roh.html', '/en/magnetic-foil-190.html', '/ampeln.html', '/en/traffic-lights.html'];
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
    window.galleryPaintTrace = {lcp: [], firstFrame: null, placeholderRemoved: null};
    const trace = window.galleryPaintTrace;
    new PerformanceObserver(list => {
      for (const entry of list.getEntries()) {
        const node = entry.element;
        trace.lcp.push({
          tag: node?.tagName ?? null,
          galleryImage: Boolean(node?.classList.contains('fotorama__img')),
          placeholder: Boolean(node?.classList.contains('gallery-placeholder__image')),
          time: Math.round(entry.startTime),
          load: Math.round(entry.loadTime),
          render: Math.round(entry.renderTime),
          size: entry.size,
        });
      }
    }).observe({type:'largest-contentful-paint', buffered:true});
    let sawPlaceholder = false;
    const observe = () => {
      const placeholder = document.querySelector('.gallery-placeholder__image');
      if (placeholder) sawPlaceholder = true;
      if (sawPlaceholder && !placeholder && trace.placeholderRemoved === null) {
        trace.placeholderRemoved = Math.round(performance.now());
      }
      const frame = document.querySelector('.fotorama__active img.fotorama__img');
      if (frame && trace.firstFrame === null) trace.firstFrame = Math.round(performance.now());
      if (trace.firstFrame !== null && trace.placeholderRemoved !== null) observer.disconnect();
    };
    const observer = new MutationObserver(observe);
    observer.observe(document, {subtree:true, childList:true});
  });
  const response = await page.goto(origin + route, {waitUntil:'load', timeout:60000});
  if (response.status() !== 200 || new URL(page.url()).pathname !== route) throw Error('Unexpected page');
  await page.waitForSelector('.fotorama__active img.fotorama__img', {timeout: 20000});
  await new Promise(resolve => setTimeout(resolve, 3500));
  const trace = await page.evaluate(() => {
    const gallery = document.querySelector('.fotorama__active img.fotorama__img');
    const timings = performance.getEntriesByName(gallery.currentSrc || gallery.src, 'resource');
    return {...window.galleryPaintTrace, image: timings.map(entry => ({
      start: Math.round(entry.startTime), end: Math.round(entry.responseEnd),
    }))};
  });
  console.log('::notice::Product gallery paint '+JSON.stringify({route,trace}));
} finally {
  await browser.close();
}
