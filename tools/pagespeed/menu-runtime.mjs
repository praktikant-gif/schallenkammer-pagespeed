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
const calls = [...html.matchAll(/playMegamenuJs\(\s*\$\s*,\s*'[^']+'\s*,\s*\d+\s*,\s*'[^']+'\s*,\s*(\w+)\s*\)/g)]
  .map(match=>match[1]).filter(value=>['0','1','true','false'].includes(value));
console.log('::notice::PageSpeed menu rendered flags '+JSON.stringify({store,calls}));

const browser = await puppeteer.launch({
  executablePath:'/usr/bin/google-chrome',
  args:['--no-sandbox','--disable-background-networking',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
});
async function observe() {
  const page = await browser.newPage();
  try {
    await page.setViewport({width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1});
    await page.setRequestInterception(true);
    page.on('request',req=>{
      const target = new URL(req.url());
      if (['about:','blob:','data:'].includes(target.protocol)) return req.continue();
      if (target.origin !== origin || !['GET','HEAD'].includes(req.method())) return req.abort();
      return req.continue({headers:{...req.headers(),authorization}});
    });
    const runtimeErrors = [];
    page.on('pageerror',error=>runtimeErrors.push(error.name));
    await page.evaluateOnNewDocument(()=>{
      const stats = {div:0,p:0,cleanup:0};
      Object.defineProperty(window,'__menuInventory',{value:stats});
      const originalQsa = Document.prototype.querySelectorAll;
      Document.prototype.querySelectorAll = function (selector) {
        if (selector === '.section-items.nav-sections-items') stats.cleanup++;
        return originalQsa.call(this,selector);
      };
      const originalFind = Element.prototype.getElementsByTagName;
      Element.prototype.getElementsByTagName = function (selector) {
        if (selector === 'div' && this.matches('.section-items.nav-sections-items')) stats.div++;
        return originalFind.call(this,selector);
      };
      const originalTag = Document.prototype.getElementsByTagName;
      Document.prototype.getElementsByTagName = function (selector) {
        if (selector === 'p' && (new Error().stack ?? '').includes('playMegamenuJs')) stats.p++;
        return originalTag.call(this,selector);
      };
    });
    await page.goto(url,{waitUntil:'load'});
    await page.waitForSelector('.ves-megamenu');
    await page.waitForFunction(()=>window.jQuery && document.querySelectorAll('.product-item-info').length>0);
    const result = await page.evaluate(async ()=>{
      const signatures = () => [...document.querySelectorAll('.ves-megamenu a[href]')]
        .map(link=>[link.getAttribute('href'),link.textContent.trim()]);
      const before = signatures();
      const start = {...window.__menuInventory};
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
      return {elapsed,before,after,start,end:{...window.__menuInventory},empty:[...candidates].filter(node=>node.innerHTML==='').length};
    });
    return {duration:result.elapsed.reduce((a,b)=>a+b,0),empty:result.empty,
      links:result.before.length,searchesBefore:result.start,searchesAfter:result.end,
      stableLinks:createHash('sha256').update(JSON.stringify(result.before)).digest('hex')===
        createHash('sha256').update(JSON.stringify(result.after)).digest('hex'),
      errors:[...new Set(runtimeErrors)].sort()};
  } finally { await page.close(); }
}

try {
  const result = await observe();
  assert.ok(result.links>0 && result.stableLinks);
  console.log('::notice::PageSpeed active menu cleanup '+JSON.stringify({store,...result}));
} catch (error) {
  console.log('::error::Menu scroll comparison '+store+' '+error.name);
  process.exitCode = 1;
} finally { await browser.close(); }
