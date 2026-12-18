import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
import puppeteer from 'puppeteer-core';

const origin='https://pagespeed.schallenkammer.de';
const store=process.argv[2];
assert.ok(['de','en'].includes(store)&&process.env.U&&process.env.P);
const url=origin+(store==='de'?'':'/en')+'/catalogsearch/result/?q=Magnet';
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const initial=await fetch(url,{headers:{authorization},redirect:'error'});
assert.equal(initial.status,200);
const html=await initial.text();
const pattern=/<img\b[^>]*\sclass=(?:"[^"]*\bproduct-image-photo\b[^"]*"|'[^']*\bproduct-image-photo\b[^']*')[^>]*>/i;
let modified=false;
const candidate=html.replace(pattern,tag=>{
  assert.match(tag,/\sloading=(["'])eager\1/i);
  assert.doesNotMatch(tag,/\sfetchpriority\s*=/i);
  modified=true;
  return tag.replace(/^<img/i,'<img fetchpriority="high"');
});
assert.ok(modified);

const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:[
  '--no-sandbox','--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1',
]});
async function observe(markup,variant) {
  const context=await browser.createBrowserContext();
  try {
    const page=await context.newPage();
    await page.setViewport({width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1.75});
    await page.setRequestInterception(true);
    page.on('request',req=>{
      const target=new URL(req.url());
      if (['about:','blob:','data:'].includes(target.protocol)) return req.continue();
      if (target.origin!==origin || !['GET','HEAD'].includes(req.method())) return req.abort();
      if (req.isNavigationRequest() && req.frame()===page.mainFrame() && req.url()===url)
        return req.respond({status:200,contentType:'text/html; charset=utf-8',body:markup});
      return req.continue({headers:{...req.headers(),authorization}});
    });
    const cdp=await page.createCDPSession();
    await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
    await cdp.send('Network.enable');
    await cdp.send('Network.setCacheDisabled',{cacheDisabled:true});
    const requests=new Map();
    cdp.on('Network.requestWillBeSent',event=>{
      requests.set(event.request.url,event.request.initialPriority);
    });
    await page.evaluateOnNewDocument(()=>{
      window.searchLcp=[];
      new PerformanceObserver(list=>{
        for (const entry of list.getEntries()) window.searchLcp.push({url:entry.url,time:entry.startTime});
      }).observe({type:'largest-contentful-paint',buffered:true});
    });
    const response=await page.goto(url,{waitUntil:'load',timeout:60000});
    assert.equal(response.status(),200);
    await page.waitForSelector('.product-item-info');
    await new Promise(resolve=>setTimeout(resolve,1300));
    const data=await page.evaluate(()=>{
      const cards=[...document.querySelectorAll('.product-item-info img.product-image-photo')];
      const first=cards[0];
      const source=first.currentSrc||first.src;
      const asset=performance.getEntriesByName(source,'resource')[0];
      const lcp=window.searchLcp.at(-1);
      return {cards:cards.map(image=>[image.currentSrc||image.src,image.alt,image.closest('a')?.href]),
        source,priority:first.getAttribute('fetchpriority'),lcp:lcp?.time,lcpIsFirst:lcp?.url===source,
        start:asset?.startTime,end:asset?.responseEnd};
    });
    assert.ok(data.cards.length>0&&data.end&&data.lcp);
    assert.equal(data.priority,variant==='candidate'?'high':null);
    const hash=createHash('sha256').update(JSON.stringify(data.cards)).digest('hex');
    return {hash,count:data.cards.length,priority:requests.get(data.source),lcp:Math.round(data.lcp),
      lcpIsFirst:data.lcpIsFirst,start:Math.round(data.start),end:Math.round(data.end)};
  } finally {await context.close();}
}

try {
  for (let pair=1;pair<=3;pair++) {
    const results={};
    for (const variant of pair%2?['control','candidate']:['candidate','control']) {
      results[variant]=await observe(variant==='control'?html:candidate,variant);
    }
    assert.equal(results.control.hash,results.candidate.hash);
    assert.equal(results.candidate.priority,'High');
    delete results.control.hash;
    delete results.candidate.hash;
    console.log('::notice::PageSpeed search priority pair '+JSON.stringify({store,pair,...results}));
  }
} catch (error) {
  console.log('::error::Search image priority '+store+' '+error.name);
  process.exitCode=1;
} finally {await browser.close();}
