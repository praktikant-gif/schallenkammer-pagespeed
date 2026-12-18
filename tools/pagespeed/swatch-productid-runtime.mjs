import assert from 'node:assert/strict';
import puppeteer from 'puppeteer-core';
import {instrumentProductIdReads} from './swatch-productid-instrumentation.mjs';

const origin = 'https://pagespeed.schallenkammer.de';
const store = process.argv[2];
const profile = process.argv[3];
assert.ok(['de','en'].includes(store)&&['mobile','desktop'].includes(profile)&&process.env.U&&process.env.P);
const authorization = 'Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const en = store === 'en';
const mobile = profile === 'mobile';
const prefix = en ? '/en' : '';
const routes = {
  search:prefix+'/catalogsearch/result/?q=Magnet',
  category:prefix+'/magnetfolien/',
  product:en ? '/en/traffic-lights.html' : '/ampeln.html',
};
const browser = await puppeteer.launch({
  executablePath:'/usr/bin/google-chrome',
  args:['--no-sandbox','--disable-background-networking',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
});
try {
  const page = await browser.newPage();
  await page.setViewport({width:mobile?412:1350,height:823,deviceScaleFactor:1,isMobile:mobile,hasTouch:mobile});
  await page.setRequestInterception(true);
  page.on('request',req=>{
    const url=new URL(req.url());
    if(['about:','blob:','data:'].includes(url.protocol)) return req.continue();
    if(url.origin!==origin||!['GET','HEAD'].includes(req.method())) return req.abort();
    return req.continue({headers:{...req.headers(),authorization}});
  });
  const errors = [];
  page.on('pageerror',error=>errors.push(error.name));
  for (const [type,path] of Object.entries(routes)) {
    errors.length = 0;
    const response = await page.goto(origin+path,{waitUntil:'load',timeout:45000});
    assert.equal(response.status(),200);
    assert.equal(page.url(),origin+path);
    assert.equal(await page.$eval('html',e=>e.lang.toLowerCase().split('-')[0]),store);
    await page.waitForSelector(type==='product'?'.product-info-main':'.product-item-info');
    await new Promise(resolve=>setTimeout(resolve,750));
    const state = await page.evaluate(instrumentProductIdReads);
    let controls = 0;
    if (state.active && state.candidates) {
      const selector = type==='product' ? '.product-info-main .swatch-attribute' :
        '.product-item-info:first-of-type .swatch-attribute';
      for (const group of (await page.$$(selector)).slice(0,4)) {
        const choices = await group.$$('.swatch-option:not(.disabled):not(.selected)');
        for (const choice of choices) {
          if (!await choice.isVisible()) continue;
          await choice.click();
          controls++;
          break;
        }
      }
    }
    const result = await page.evaluate(()=>({
      metrics:window.productIdReads??null,
      dataFrames:document.querySelectorAll('.child-update-frame').length,
      selected:document.querySelectorAll('.swatch-option.selected').length,
      tierPriceLabels:document.querySelectorAll('.price-tier_price .price,.prices-tier .price').length,
    }));
    console.log('::notice::PageSpeed swatch product ID '+JSON.stringify({store,profile,type,state,controls,result,pageErrors:errors.length}));
  }
} finally {
  await browser.close();
}
