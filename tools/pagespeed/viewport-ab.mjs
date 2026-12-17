import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
import lighthouse from 'lighthouse';
import puppeteer from 'puppeteer-core';

const origin = 'https://pagespeed.schallenkammer.de';
const url = origin + '/en/';
if (!process.env.U || !process.env.P) throw new Error('Missing test inputs');
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;

const prefix = 'main .columns > .column.main > [data-content-type="row"][data-appearance="full-width"]';
const rows = [
  {selector: prefix + ':nth-child(12)', height: 1008, minTop: 2500},
  {selector: prefix + ':nth-child(17)', height: 2266, minTop: 5500},
];
const treatment = '@media (max-width:767px){' + rows.map(({selector,height}) =>
  selector + '{content-visibility:auto;contain-intrinsic-block-size:auto ' + height + 'px}'
).join('') + '}';
const viewport = {width:412,height:823,deviceScaleFactor:1.75,isMobile:true,hasTouch:true};
const warm = await fetch(url, {headers:{authorization}, redirect:'error'});
assert.equal(warm.status, 200);
await warm.arrayBuffer();

let reference;
for (let run = 0; run < 10; run++) {
  const variant = run % 2 ? 'candidate' : 'control';
  const browser = await puppeteer.launch({
    executablePath:'/usr/bin/google-chrome',
    args:['--no-sandbox','--disable-background-networking',
      '--window-size=412,900',
      '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
  });
  try {
    const page = await browser.newPage();
    await page.setViewport(viewport);
    await page.setRequestInterception(true);
    page.on('request', request => {
      const address = new URL(request.url());
      if (['about:','blob:','data:'].includes(address.protocol)) return request.continue();
      if (address.origin !== origin || !['GET','HEAD'].includes(request.method())) return request.abort();
      return request.continue({headers:{...request.headers(),authorization}});
    });
    await page.evaluateOnNewDocument((css,selectors)=>{
      if (window !== window.top) return;
      window.viewportPolicy = [];
      window.viewportSamples=[];
      const sample=(phase,time)=>{
        window.viewportSamples.push({
          phase,time:Math.round(time),width:innerWidth,screen:screen.width,
          clientWidth:document.documentElement.clientWidth,
          visualWidth:Math.round(visualViewport?.width??0),
          viewportMeta:document.querySelector('meta[name="viewport"]')?.content?.slice(0,100)??null,
          media:matchMedia('(max-width:767px)').matches,
          visibility:selectors.map(selector=>{
            const element=document.querySelector(selector);
            return element ? getComputedStyle(element).contentVisibility : null;
          }),
        });
      };
      document.addEventListener('DOMContentLoaded',()=>sample('dom',performance.now()),{once:true});
      new PerformanceObserver(entries=>{
        for (const entry of entries.getEntries()) sample('lcp',entry.startTime);
      }).observe({type:'largest-contentful-paint',buffered:true});
      window.addEventListener('securitypolicyviolation', event=>{
        if (event.effectiveDirective.startsWith('style-')) window.viewportPolicy.push(event.effectiveDirective);
      });
      const observer=new MutationObserver(()=>{
        if (!document.head) return;
        observer.disconnect();
        const style=document.createElement('style');
        style.id='pagespeed-viewport-ab';
        style.textContent=css;
        document.head.append(style);
      });
      observer.observe(document,{subtree:true,childList:true});
    },variant==='candidate'?treatment:'',rows.map(row=>row.selector));
    const result = await lighthouse(url,{
      onlyCategories:['performance'], logLevel:'silent', port:Number(new URL(browser.wsEndpoint()).port),
      formFactor:'mobile',
    },undefined,page);
    const lhr=result.lhr;
    assert.equal(lhr.finalDisplayedUrl,url);
    assert.ok(!lhr.runtimeError && lhr.categories.performance.score != null);
    const samples = await page.evaluate(()=>window.viewportSamples);
    const expected = variant==='candidate'?'auto':'visible';
    const measured = samples?.some(sample=>sample.media && sample.visibility.every(value=>value===expected));
    if (!measured) {
      console.log('::error::Viewport measured styles '+JSON.stringify([variant,samples,lhr.configSettings.screenEmulation]));
      throw new Error('Styles were not confirmed during mobile paint');
    }
    await page.setViewport(viewport);
    await page.waitForFunction(()=>matchMedia('(max-width:767px)').matches,{timeout:5000});
    const rowLinks=rows.map(({selector})=>selector+' a[href]').join(',');
    const links=await page.$$eval(rowLinks, elements=>elements
      .filter(anchor=>!anchor.closest('.slick-cloned'))
      .map(anchor=>[anchor.href,anchor.textContent.replace(/\s+/g,' ').trim()]));
    const signatures=[...new Set(links.map(link=>JSON.stringify(link)))].sort();
    assert.ok(signatures.length>0,'Expected links in experimental PageBuilder rows');
    const digest=createHash('sha256').update(JSON.stringify(signatures)).digest('hex');
    reference ??= signatures;
    if (JSON.stringify(signatures)!==JSON.stringify(reference)) {
      const categories = values => values.map(value=>{
        const [href]=JSON.parse(value);
        const address=new URL(href);
        return address.origin===origin?address.pathname:'external';
      });
      const missing=categories(reference.filter(value=>!signatures.includes(value)));
      const added=categories(signatures.filter(value=>!reference.includes(value)));
      console.log('::error::Viewport links '+JSON.stringify([variant,reference.length,signatures.length,missing,added]));
      throw new Error('Distinct PageBuilder target-row link destinations or labels changed');
    }

    for (const {selector,minTop} of rows) {
      const state=await page.$$eval(selector,elements=>elements.map(element=>({
        top:element.getBoundingClientRect().top+scrollY,
        visibility:getComputedStyle(element).contentVisibility,
        images:element.querySelectorAll('img').length,
      })));
      assert.equal(state.length,1,'Expected a unique PageBuilder row');
      assert.ok(state[0].top>=minTop && state[0].images>0,'Expected an offscreen image row');
      if (state[0].visibility !== (variant==='candidate'?'auto':'visible')) {
        const diagnostics=await page.evaluate(()=>{
          const style=document.getElementById('pagespeed-viewport-ab');
          return {
            width:innerWidth,
            media:matchMedia('(max-width:767px)').matches,
            style:!!style,
            length:style?.textContent.length??0,
            rules:style?.sheet?.cssRules.length??0,
            policies:window.viewportPolicy??[],
          };
        });
        console.log('::error::Viewport style '+JSON.stringify([variant,selector,diagnostics]));
        throw new Error('Experiment style did not take effect');
      }
      await page.$eval(selector,element=>element.scrollIntoView({block:'start',behavior:'instant'}));
      await page.waitForFunction(select=>{
        const element=document.querySelector(select);
        return [...element.querySelectorAll('img')].some(image=>
          image.getBoundingClientRect().width>0 && image.naturalWidth>0 &&
          image.checkVisibility({contentVisibilityAuto:true})
        );
      },{timeout:10000},selector);
      await page.evaluate(()=>window.scrollTo({top:0,behavior:'instant'}));
    }
    const audit=lhr.audits;
    const values=['largest-contentful-paint','total-blocking-time','cumulative-layout-shift',
      'first-contentful-paint','mainthread-work-breakdown','server-response-time'].map(k=>audit[k]?.numericValue??null);
    console.log('::notice::VIEWPORT AB '+JSON.stringify([variant,Math.floor(run/2)+1,
      Math.round(lhr.categories.performance.score*100),...values,signatures.length,digest]));
  } catch (error) {
    const message = String(error.message).replace(/[^a-zA-Z0-9 .:-]/g,' ').slice(0,120);
    console.log('::error::Viewport AB '+variant+' '+(run+1)+' '+message);
    throw error;
  } finally {
    await browser.close();
  }
}
