import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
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
for (let run = 0; run < 6; run++) {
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
      window.viewportTasks=[];
      window.viewportShifts=[];
      new PerformanceObserver(entries=>{
        window.viewportTasks.push(...entries.getEntries().map(entry=>[entry.startTime,entry.duration]));
      }).observe({type:'longtask',buffered:true});
      new PerformanceObserver(entries=>{
        window.viewportShifts.push(...entries.getEntries().filter(entry=>!entry.hadRecentInput)
          .map(entry=>[entry.startTime,entry.value]));
      }).observe({type:'layout-shift',buffered:true});
      new PerformanceObserver(entries=>{
        for (const entry of entries.getEntries()) {
          window.viewportSamples.push({
            time:Math.round(entry.startTime),
            width:innerWidth,
            screen:screen.width,
            clientWidth:document.documentElement.clientWidth,
            visualWidth:Math.round(visualViewport?.width??0),
            viewportMeta:document.querySelector('meta[name="viewport"]')?.content?.slice(0,100)??null,
            media:matchMedia('(max-width:767px)').matches,
            visibility:selectors.map(selector=>{
              const element=document.querySelector(selector);
              return element ? getComputedStyle(element).contentVisibility : null;
            }),
          });
        }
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
    const session=await page.createCDPSession();
    await session.send('Performance.enable');
    await session.send('Emulation.setCPUThrottlingRate',{rate:4});
    await session.send('Network.enable');
    await session.send('Network.emulateNetworkConditions',{
      offline:false,latency:150,downloadThroughput:200000,uploadThroughput:95000,connectionType:'cellular4g',
    });
    const response=await page.goto(url,{waitUntil:'domcontentloaded'});
    assert.equal(response.status(),200);
    assert.equal(page.url(),url);
    await page.waitForFunction(()=>performance.now()>=7000,{timeout:15000});
    const timing=await page.evaluate(()=>{
      const fcp=performance.getEntriesByName('first-contentful-paint')[0]?.startTime??null;
      const lcp=window.viewportSamples.filter(sample=>sample.time<=7000).at(-1)?.time??null;
      const tbt=window.viewportTasks.filter(([start])=>start>=fcp&&start<=7000)
        .reduce((sum,[,duration])=>sum+Math.max(0,duration-50),0);
      let cls=0,sessionStart=-Infinity,last=-Infinity,score=0;
      for(const [start,value] of window.viewportShifts.filter(([time])=>time<=7000)){
        score=start-last<1000&&start-sessionStart<5000?score+value:value;
        if(start-last>=1000||start-sessionStart>=5000)sessionStart=start;
        last=start;
        cls=Math.max(cls,score);
      }
      return {fcp,lcp,tbt,cls};
    });
    assert.ok(timing.fcp!==null&&timing.lcp!==null,'Missing native paint metrics');
    const {metrics}=await session.send('Performance.getMetrics');
    const counters=Object.fromEntries(metrics.filter(metric=>[
      'LayoutDuration','RecalcStyleDuration','ScriptDuration','TaskDuration',
    ].includes(metric.name)).map(metric=>[metric.name,Math.round(metric.value*1000)]));
    const samples = await page.evaluate(()=>window.viewportSamples);
    const expected = variant==='candidate'?'auto':'visible';
    const measured = samples?.some(sample=>sample.media && sample.visibility.every(value=>value===expected));
    if (!measured) {
      console.log('::error::Viewport measured styles '+JSON.stringify([variant,samples]));
      throw new Error('Styles were not confirmed during mobile paint');
    }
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
    console.log('::notice::VIEWPORT NATIVE '+JSON.stringify([variant,Math.floor(run/2)+1,
      timing,counters,signatures.length,digest]));
  } catch (error) {
    const message = String(error.message).replace(/[^a-zA-Z0-9 .:-]/g,' ').slice(0,120);
    console.log('::error::Viewport AB '+variant+' '+(run+1)+' '+message);
    throw error;
  } finally {
    await browser.close();
  }
}
