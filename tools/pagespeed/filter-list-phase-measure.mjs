import assert from 'node:assert/strict';
import {createHash,randomBytes} from 'node:crypto';
import puppeteer from 'puppeteer-core';

const store = Number(process.argv[2]);
const prefix = store === 0 ? '' : store === 1 ? '/en' : null;
const origin = 'https://pagespeed.schallenkammer.de';
assert.ok(prefix !== null && process.env.U && process.env.P);
const authorization = 'Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const browser = await puppeteer.launch({
  executablePath:'/usr/bin/google-chrome',
  args:['--no-sandbox','--disable-background-networking',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
});
try {
  const page = await browser.newPage();
  await page.setViewport({width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1});
  await page.setCacheEnabled(false);
  let arm = null;
  let trace = null;
  let filter = null;
  await page.setRequestInterception(true);
  page.on('request',req=>{
    const url = new URL(req.url());
    if (['about:','blob:','data:'].includes(url.protocol)) return req.continue();
    if (url.origin !== origin || !['GET','HEAD'].includes(req.method())) return req.abort();
    const headers = {...req.headers(),authorization};
    if (arm && req.isNavigationRequest() && req.frame()===page.mainFrame() && req.url()===filter) {
      headers['x-pagespeed-list-phase'] = trace;
      headers['x-pagespeed-list-variant'] = arm;
    }
    return req.continue({headers});
  });
  const errors = [];
  page.on('pageerror',error=>errors.push(createHash('sha256').update(error.message).digest('hex')));
  const search = origin+prefix+'/catalogsearch/result/?q=Magnet';
  const selector = '.product-item-info';
  const compare = async address => {
    const response = await page.goto(address,{waitUntil:'domcontentloaded',timeout:45000});
    assert.equal(response.status(),200);
    assert.equal(page.url(),address);
    assert.equal(await page.$eval('html',e=>e.lang.toLowerCase().split('-')[0]),store?'en':'de');
    await page.waitForSelector(selector,{timeout:15000});
    return await page.$$eval(selector,cards=>cards.map(card=>({
      title:card.querySelector('.product-item-link')?.textContent.trim(),
      href:card.querySelector('.product-item-link')?.getAttribute('href'),
      label:card.querySelector('.product-item-category')?.textContent.trim(),
      cta:card.querySelector('a.action.tocart')?.getAttribute('href') ?? null,
      price:card.querySelector('.price-box')?.innerText.trim() ?? null,
    })));
  };
  const initial = await compare(search);
  filter = await page.$$eval('#narrow-by-list a[href],.filter-options a[href]',anchors=>anchors.map(anchor=>new URL(anchor.href))
    .find(url=>url.origin===location.origin && ['/catalogsearch/result/','/en/catalogsearch/result/','/catalogsearch/result/index/','/en/catalogsearch/result/index/'].includes(url.pathname) &&
      url.searchParams.get('q')==='Magnet' && /^[0-9]+$/.test(url.searchParams.get('cat') ?? ''))?.href ?? null);
  assert.ok(filter,'Rendered category filter missing');
  let baseline = null;
  let baselineErrors = null;
  const rows = [];
  for (let pair=1;pair<=3;pair++) {
    for (const variant of pair % 2 ? ['control','reuse'] : ['reuse','control']) {
      arm = variant;
      trace = 'lphase-'+randomBytes(12).toString('hex');
      errors.length = 0;
      const cards = await compare(filter);
      assert.ok(cards.length && cards.every(card=>card.href && card.title && typeof card.label==='string'));
      assert.notEqual(cards.map(card=>card.href).join(' '),initial.map(card=>card.href).join(' '),'Filter must change results');
      const timing = await page.evaluate(()=>{
        return [performance.getEntriesByType('navigation')[0].responseStart,
          document.querySelector('[data-pagespeed-list-phase]')?.getAttribute('data-pagespeed-list-phase') ?? null];
      });
      const parts = timing[1]?.split(',') ?? [];
      assert.ok(parts[0]===trace && parts[1]===variant && parts.length===15,'Missing or stale server phases');
      const values = parts.slice(2).map(Number);
      assert.ok(values.every(value=>Number.isSafeInteger(value)&&value>=0),'Invalid server phases');
      assert.ok(values[4]>=values[3] && values[3]>=values[8],'Phase hierarchy invalid');
      const signature = createHash('sha256').update(JSON.stringify(cards)).digest('hex');
      if (baseline===null) baseline=signature;
      assert.ok(signature===baseline,'Filtered product cards, labels, prices or CTA differ');
      const errorSignature = [...new Set(errors)].sort().join();
      if (baselineErrors===null) baselineErrors=errorSignature;
      assert.ok(errorSignature===baselineErrors,'Unexpected browser JavaScript error');
      rows.push({pair,variant,cards:cards.length,ttfb:Math.round(timing[0]),
        beforeTemplate:values[0],items:values[3],template:values[4],labels:values[8]});
    }
  }
  arm = null;
  const reset = await page.$$eval('.filter-actions a[href],.filter-current a[href]',anchors=>anchors.map(anchor=>new URL(anchor.href))
    .find(url=>url.origin===location.origin && ['/catalogsearch/result/','/en/catalogsearch/result/','/catalogsearch/result/index/','/en/catalogsearch/result/index/'].includes(url.pathname) &&
      url.searchParams.get('q')==='Magnet' && [...url.searchParams.keys()].every(key=>key==='q'))?.href ?? null);
  assert.ok(reset,'Rendered clear-filter link missing');
  assert.deepEqual((await compare(reset)).map(card=>card.href),initial.map(card=>card.href),'Reset did not restore results');
  console.log('::notice::PageSpeed listing category label paired '+JSON.stringify({store:store?'en':'de',rows}));
} finally {
  await browser.close();
}
