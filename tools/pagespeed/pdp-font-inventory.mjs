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
  const response = await page.goto(origin + route, {waitUntil: 'networkidle2'});
  if (response.status() !== 200 || new URL(page.url()).pathname !== route) throw Error('Unexpected page');
  await page.waitForSelector('.page-wrapper');
  await page.evaluate(() => document.fonts.ready);
  const cdp = await page.createCDPSession();
  await cdp.send('DOM.enable');
  await cdp.send('CSS.enable');
  const {root} = await cdp.send('DOM.getDocument');
  const {nodeIds} = await cdp.send('DOM.querySelectorAll', {
    nodeId: root.nodeId,
    selector: 'header *, main *, footer *',
  });
  const result = await page.evaluate(() => {
    const sampled = Array.from(document.querySelectorAll('header *, main *, footer *'), (node, index) => {
      const box = node.getBoundingClientRect();
      if (!box.width || !box.height || box.bottom <= 0 || box.top >= innerHeight ||
          box.right <= 0 || box.left >= innerWidth) return -1;
      const style = getComputedStyle(node);
      if (style.visibility !== 'visible') return -1;
      const hasText = Array.from(node.childNodes).some(child => child.nodeType === 3 && child.textContent.trim());
      const pseudo = ['::before', '::after'].some(pseudo => !['none', 'normal', '""'].includes(getComputedStyle(node, pseudo).content));
      return hasText || pseudo ? index : -1;
    }).filter(index => index >= 0);
    const files = performance.getEntriesByType('resource').filter(entry => {
      const url = new URL(entry.name);
      return url.origin === location.origin && /\.(?:woff2?|ttf|otf)$/i.test(url.pathname);
    }).map(entry => ({
      file: new URL(entry.name).pathname.split('/').pop(),
      bytes: entry.transferSize,
      start: Math.round(entry.startTime),
      end: Math.round(entry.responseEnd),
    }));
    return {sampled, files};
  });
  const families = new Map();
  for (const index of result.sampled.slice(0, 100)) {
    if (!nodeIds[index]) continue;
    const {fonts} = await cdp.send('CSS.getPlatformFontsForNode', {nodeId: nodeIds[index]});
    for (const font of fonts) {
      const key = font.postScriptName || font.familyName;
      families.set(key, (families.get(key) ?? 0) + font.glyphCount);
    }
  }
  console.log('::notice::Product font inventory ' + JSON.stringify({
    route, files: result.files, sampled: result.sampled.length,
    glyphCounts: [...families].sort((a, b) => b[1] - a[1]),
  }));
} finally {
  await browser.close();
}
