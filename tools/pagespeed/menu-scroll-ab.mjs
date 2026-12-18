import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
import puppeteer from 'puppeteer-core';

const origin = 'https://pagespeed.schallenkammer.de';
const store = process.argv[2];
assert.ok(['de','en'].includes(store) && process.env.U && process.env.P);
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const url = origin + (store === 'en' ? '/en/magnetfolien/' : '/magnetfolien/');
const source = await fetch(url,{headers:{authorization},redirect:'error'});
assert.equal(source.status,200);
const html = await source.text();
const selector = "'.section-items.nav-sections-items').find('div')";
const narrowed = "'.section-items.nav-sections-items').find('div[class=\"\"]')";
const handlers = html.split(selector).length-1;
console.log('::notice::PageSpeed inline menu cleanup handlers '+JSON.stringify({store,handlers}));
if (!handlers) process.exit(0);
const candidate = html.replaceAll(selector,narrowed);

const browser = await puppeteer.launch({
  executablePath:'/usr/bin/google-chrome',
  args:['--no-sandbox','--disable-background-networking',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
});
async function observe(markup) {
  const page = await browser.newPage();
  try {
    await page.setViewport({width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1});
    await page.setRequestInterception(true);
    page.on('request',req=>{
      const target = new URL(req.url());
      if (['about:','blob:','data:'].includes(target.protocol)) return req.continue();
      if (target.origin !== origin || !['GET','HEAD'].includes(req.method())) return req.abort();
      if (req.isNavigationRequest() && req.frame()===page.mainFrame() && target.href===url)
        return req.respond({status:200,contentType:'text/html; charset=utf-8',body:markup});
      return req.continue({headers:{...req.headers(),authorization}});
    });
    const runtimeErrors = [];
    page.on('pageerror',error=>runtimeErrors.push(error.name));
    await page.goto(url,{waitUntil:'load'});
    await page.waitForSelector('.ves-megamenu');
    await page.waitForFunction(()=>window.jQuery && document.querySelectorAll('.product-item-info').length>0);
    const result = await page.evaluate(async ()=>{
      const signatures = () => [...document.querySelectorAll('.ves-megamenu a[href]')]
        .map(link=>[link.getAttribute('href'),link.textContent.trim()]);
      const before = signatures();
      const elapsed = [];
      for (let step=0;step<40;step++) {
        const begin = performance.now();
        window.dispatchEvent(new Event('scroll'));
        elapsed.push(performance.now()-begin);
      }
      window.scrollTo(0,350);
      await new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)));
      window.scrollTo(0,0);
      await new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)));
      const after = signatures();
      const candidates = document.querySelectorAll('.section-items.nav-sections-items div[class=""]');
      return {elapsed,before,after,empty:[...candidates].filter(node=>node.innerHTML==='').length};
    });
    return {duration:result.elapsed.reduce((a,b)=>a+b,0),empty:result.empty,
      links:result.before.length,
      layout:createHash('sha256').update(JSON.stringify([result.before,result.after])).digest('hex'),
      errors:[...new Set(runtimeErrors)].sort()};
  } finally { await page.close(); }
}

try {
  for (let pair=0;pair<3;pair++) {
    const results={};
    for (const version of pair%2 ? ['candidate','before'] : ['before','candidate']) {
      results[version] = await observe(version==='before'?html:candidate);
    }
    const {before, candidate:after}=results;
    assert.ok(before.links>0);
    assert.deepEqual({ ...before,duration:0 },{ ...after,duration:0 });
    console.log('::notice::PageSpeed menu scroll pair '+JSON.stringify({store,pair,
      before:before.duration,after:after.duration,links:before.links,remainingEmpty:before.empty}));
  }
} catch (error) {
  console.log('::error::Menu scroll comparison '+store+' '+error.name);
  process.exitCode = 1;
} finally { await browser.close(); }
