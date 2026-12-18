import {createHash} from 'node:crypto';
import {gzipSync} from 'node:zlib';
import puppeteer from 'puppeteer-core';

const origin = 'https://pagespeed.schallenkammer.de';
const store = process.argv[2];
if (!['de','en'].includes(store) || !process.env.U || !process.env.P) throw Error('Missing input');
const credential = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;

const prefix = store === 'en' ? '/en' : '';
const routes = [
  prefix + '/',
  prefix + '/magnetfolien/',
  prefix + (store === 'en' ? '/magnetic-foil-190.html' : '/magnetfolie-190-roh.html'),
  prefix + '/catalogsearch/result/index/?cat=3&q=Magnet',
];
const browser = await puppeteer.launch({
  executablePath:'/usr/bin/google-chrome',
  args:['--no-sandbox','--disable-background-networking',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
});
try {
  for (const [index, path] of routes.entries()) {
    const page = await browser.newPage();
    try {
      await page.setViewport({width:412, height:823, isMobile:true, hasTouch:true, deviceScaleFactor:1});
      await page.setRequestInterception(true);
      page.on('request', request => {
        const url = new URL(request.url());
        if (['about:','blob:','data:'].includes(url.protocol)) return request.continue();
        if (url.origin !== origin || !['GET','HEAD'].includes(request.method())) return request.abort();
        return request.continue({headers:{...request.headers(),authorization:credential}});
      });
      const response = await page.goto(origin + path,{waitUntil:'domcontentloaded'});
      if (response.status() !== 200 || page.url() !== origin + path) throw Error('Unexpected storefront response');
      const html = await response.text();
      const observation = await page.evaluate(source => {
        const document = new DOMParser().parseFromString(source,'text/html');
        const modal = document.querySelector('#contact-popup-modal');
        if (!modal) return null;
        const names = new Set([...modal.querySelectorAll('input,textarea,select')].map(node=>node.name));
        return {
          wrapper:modal.outerHTML,
          nodes:modal.querySelectorAll('*').length,
          forms:modal.querySelectorAll('form').length,
          hiddenInputs:modal.querySelectorAll('input[type="hidden"]').length,
          hasFormKey:names.has('form_key'),
          scriptNodes:modal.querySelectorAll('script').length,
          initNodes:modal.querySelectorAll('[data-mage-init]').length,
          captcha:!!modal.querySelector('[data-recaptcha], [class*="captcha" i], [id*="captcha" i]'),
          totalNodes:document.querySelectorAll('*').length,
          menus:[...document.querySelectorAll('.ves-megamenu, [id="store.menu"], .nav-sections')]
            .map(node=>node.querySelectorAll('*').length),
        };
      },html);
      if (!observation) throw Error('Contact element missing');
      const {wrapper,...metrics} = observation;
      const hash = createHash('sha256').update(wrapper).digest('hex');
      console.log('::notice::PageSpeed common HTML '+JSON.stringify({
        store,index,hash,fragmentBytes:Buffer.byteLength(wrapper),
        fragmentStandaloneGzip:gzipSync(wrapper).length,...metrics,
      }));
    } catch (error) {
      console.log('::error::Contact inventory '+store+'/'+index+' '+error.name);
      process.exitCode = 1;
    } finally { await page.close(); }
  }
} finally { await browser.close(); }
