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
  const trigger = await page.waitForSelector('#individual-Request', {visible: true, timeout: 8000});
  const state = () => page.evaluate(() => {
    const modal = document.querySelector('#contact-popup-modal')?.closest('.modal-popup');
    const close = modal?.querySelector('.action-close');
    const bounds = close?.getBoundingClientRect();
    const hit = bounds && document.elementFromPoint(bounds.x + bounds.width / 2, bounds.y + bounds.height / 2);
    return {
      open: Boolean(modal?.classList.contains('_show')),
      focused: Boolean(modal?.contains(document.activeElement)),
      close: Boolean(close),
      closeHasBox: Boolean(bounds?.width && bounds?.height),
      closeHit: Boolean(hit && close.contains(hit)),
    };
  });
  const sequence = [];
  for (const action of ['button', 'escape']) {
    await trigger.evaluate(node => node.scrollIntoView({block: 'center', behavior: 'instant'}));
    await trigger.click();
    await page.waitForSelector('.modal-popup._show #contact-popup-modal', {visible: true, timeout: 8000});
    const before = await state();
    let inputError = null;
    try {
      if (action === 'button') {
        const close = await page.$('.modal-popup._show:has(#contact-popup-modal) .action-close');
        if (close && await close.isVisible()) await close.click();
      } else {
        await page.keyboard.press('Escape');
      }
    } catch (error) {
      inputError = ['TimeoutError', 'ProtocolError', 'Error'].includes(error.name) ? error.name : 'unknown';
    }
    try {
      await page.waitForSelector('.modal-popup._show #contact-popup-modal', {hidden: true, timeout: 4000});
    } catch (error) {
      if (error.name !== 'TimeoutError') throw error;
    }
    const after = await state();
    sequence.push({action, before, after, inputError});
    if (after.open) break;
  }
  console.log('::notice::Product modal native '+JSON.stringify({route,sequence}));
} finally {
  await browser.close();
}
