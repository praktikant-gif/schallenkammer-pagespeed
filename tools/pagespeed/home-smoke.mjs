import assert from 'node:assert/strict';
import puppeteer from 'puppeteer-core';

const origin = 'https://pagespeed.schallenkammer.de';
const store = process.argv[2];
if (!['de', 'en'].includes(store) || !process.env.U || !process.env.P) {
  throw new Error('Missing test inputs');
}
const prefix = store === 'en' ? '/en' : '';
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;

for (const profile of ['mobile', 'desktop']) {
  const mobile = profile === 'mobile';
  const browser = await puppeteer.launch({
    executablePath: '/usr/bin/google-chrome',
    args: [
      '--no-sandbox',
      '--disable-background-networking',
      '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1',
    ],
  });
  try {
    const page = await browser.newPage();
    await page.setViewport({
      width: mobile ? 412 : 1350,
      height: mobile ? 823 : 850,
      deviceScaleFactor: mobile ? 1.75 : 1,
      isMobile: mobile,
      hasTouch: mobile,
    });
    await page.setRequestInterception(true);
    page.on('request', request => {
      const url = new URL(request.url());
      if (['about:', 'blob:', 'data:'].includes(url.protocol)) return request.continue();
      if (url.origin !== origin || !['GET', 'HEAD'].includes(request.method())) return request.abort();
      return request.continue({headers: {...request.headers(), authorization}});
    });

    async function visit(path) {
      const target = origin + path;
      const response = await page.goto(target, {waitUntil: 'domcontentloaded'});
      assert.equal(response?.status(), 200, 'Unexpected HTTP status for ' + path);
      const actual = new URL(page.url());
      assert.equal(actual.origin, origin, 'Unexpected origin');
      assert.equal(actual.pathname + actual.search, path, 'Unexpected route');
      assert.equal(await page.$eval('html', element => element.lang.toLowerCase().split('-')[0]), store);
    }

    await visit(prefix + '/');
    await page.waitForSelector('header.page-header, .page-header', {visible: true});
    await page.waitForSelector('main', {visible: true});
    const slider = '.pagebuilder-slider.slick-initialized';
    await page.waitForSelector(slider, {visible: true});
    const info = await page.$eval(slider, element => new Promise((resolve, reject) => {
      window.require(['jquery'], $ => {
        try {
          const carousel = $(element);
          const state = carousel.slick('getSlick');
          carousel.slick('slickPause');
          resolve({
            slides: state.slideCount,
            shown: Number(state.options.slidesToShow),
            active: element.querySelectorAll('.slick-active').length,
          });
        } catch (error) {
          reject(error);
        }
      }, reject);
    }));
    assert.ok(info.slides > 0 && info.shown > 0 && info.active > 0, 'No active homepage slide');
    if (info.slides > info.shown) {
      await page.waitForFunction(selector => !document.querySelector(selector)?.slick?.animating, {}, slider);
      const changed = await page.$eval(slider, element => {
        const carousel = element.slick;
        const before = carousel.currentSlide;
        if (before + carousel.options.slidesToShow >= carousel.slideCount) {
          carousel.slickPrev();
        } else {
          carousel.slickNext();
        }
        return carousel.currentSlide !== before;
      });
      assert.ok(changed, 'Homepage slider did not advance');
    }
    console.log('::notice::Homepage slider verified ' + store + ' ' + profile + ' ' + JSON.stringify(info));

    await visit(prefix + '/catalogsearch/result/?q=Magnet');
    await page.waitForSelector('.product-item-info .product-item-link', {visible: true});
    console.log('::notice::Search verified ' + store + ' ' + profile);
  } catch (error) {
    const detail = error.message.replace(/[^a-zA-Z0-9 /?_=.-]/g, ' ').slice(0, 140);
    console.log('::error::Homepage smoke ' + store + ' ' + profile + ' ' + error.name + ' ' + detail);
    process.exitCode = 1;
  } finally {
    await browser.close();
  }
}
