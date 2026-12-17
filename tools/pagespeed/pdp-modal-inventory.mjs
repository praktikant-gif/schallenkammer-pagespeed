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
  const inventory = () => page.evaluate(() => {
    const contact = document.querySelector('#contact-popup-modal');
    const modals = Array.from(document.querySelectorAll('.modal-popup, .modal-slide, .ui-dialog'), modal => ({
      classes: Array.from(modal.classList).slice(0, 10),
      open: modal.classList.contains('_show'),
      contact: Boolean(contact && modal.contains(contact)),
      images: modal.querySelectorAll('img').length,
    }));
    return {
      trigger: Boolean(document.querySelector('#individual-Request')),
      contact: Boolean(contact),
      modals: modals.slice(0, 20),
    };
  });
  const initial = await inventory();
  let after = null;
  const trigger = await page.$('#individual-Request');
  if (trigger && await trigger.isVisible()) {
    await trigger.click();
    try {
      await page.waitForFunction(() => document.querySelector('._show #contact-popup-modal'), {timeout: 5000});
    } catch (error) {
      if (error.name !== 'TimeoutError') throw error;
    }
    after = await inventory();
  }
  console.log('::notice::Product modal inventory ' + JSON.stringify({route, initial, after}));
} finally {
  await browser.close();
}
