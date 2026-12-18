import {readFileSync} from 'node:fs';
import {parse} from 'acorn';
import {simple} from 'acorn-walk';
import puppeteer from 'puppeteer-core';
const origin = 'https://pagespeed.schallenkammer.de';
const store = Number(process.argv[2]);
if (![0,1].includes(store) || !process.env.U || !process.env.P) throw Error('Missing input');
const authorization = 'Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const browserArgs = ['--no-sandbox','--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'];
async function restrict(page) {
  await page.setRequestInterception(true);
  page.on('request',req=>{
    const url=new URL(req.url());
    if (['about:','blob:','data:'].includes(url.protocol)) return req.continue();
    if (url.origin!==origin || !['GET','HEAD'].includes(req.method())) return req.abort();
    return req.continue({headers:{...req.headers(),authorization}});
  });
}
const prefix=store===0 ? '' : '/en';
const search=origin+prefix+'/catalogsearch/result/?q=Magnet';
const discovery=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:browserArgs});
let url;
try {
  const page=await discovery.newPage();
  await restrict(page);
  const response=await page.goto(search,{waitUntil:'domcontentloaded'});
  if (response.status()!==200 || page.url()!==search) throw Error('Search preflight');
  url=await page.$$eval('#narrow-by-list a[href],.filter-options a[href]',anchors=>anchors.map(anchor=>new URL(anchor.href))
    .find(url=>url.origin===location.origin && ['/catalogsearch/result/','/en/catalogsearch/result/','/catalogsearch/result/index/','/en/catalogsearch/result/index/'].includes(url.pathname) &&
      url.searchParams.get('q')==='Magnet' && /^[0-9]+$/.test(url.searchParams.get('cat') ?? ''))?.href ?? null);
} finally {
  await discovery.close();
}
if (!url) throw Error('Missing rendered category filter');
const parsed=new URL(url);
if (parsed.origin!==origin || ![prefix+'/catalogsearch/result/',prefix+'/catalogsearch/result/index/'].includes(parsed.pathname)) {
  throw Error('Unexpected filter destination');
}
const path=parsed.pathname+parsed.search;

const candidate=readFileSync(new URL('./tracker-candidate.js',import.meta.url),'utf8');
parse(candidate,{ecmaVersion:'latest'});
const htmlResponse=await fetch(url,{headers:{authorization},redirect:'error'});
if (!htmlResponse.ok) throw Error('Filtered HTML fetch failed');
const html=await htmlResponse.text();
const bundles=[...html.matchAll(/<script\b[^>]*\bsrc=["']([^"']+\/_cache\/merged\/[a-f0-9]+\.min\.js)["'][^>]*>/gi)]
  .map(match=>new URL(match[1],origin)).filter(address=>address.origin===origin);
if (bundles.length!==1) throw Error('Expected one same-origin merged script');
const asset=bundles[0].href;
const originalResponse=await fetch(asset,{headers:{authorization},redirect:'error'});
if (!originalResponse.ok) throw Error('Merged script fetch failed');
const original=await originalResponse.text();
const trackerPaths=new Set(['Mirasvit_OptimizeJs/js/bundle/track.js','Mirasvit_OptimizeJs/js/bundle/track.min.js']);
const spans=[];
simple(parse(original,{ecmaVersion:'latest'}),{Property(node){
  const key=node.key.value??node.key.name;
  if (!node.computed && trackerPaths.has(key) && typeof node.value.value==='string') spans.push(node.value);
}});
if (spans.length!==1) throw Error('Expected one tracker source entry');
const span=spans[0];
if (!span.value.includes('mirasvit.optimizeJsTrack') || !span.value.includes('setInterval')) throw Error('Unexpected tracker implementation');
const changed=original.slice(0,span.start)+JSON.stringify(candidate)+original.slice(span.end);
parse(changed,{ecmaVersion:'latest'});
const records=[];
for (let pair=1;pair<=3;pair++) {
  for (const variant of pair%2?['control','candidate']:['candidate','control']) {
    const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:browserArgs});
    try {
      const page=await browser.newPage();
      await page.setViewport({width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1.75});
      const cdp=await page.createCDPSession();
      await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
      const errors=[];
      page.on('pageerror',error=>errors.push(error.name));
      let intercepts=0;
      let attemptedPosts=0;
      await page.setRequestInterception(true);
      page.on('request',req=>{
        const address=new URL(req.url());
        if (['about:','blob:','data:'].includes(address.protocol)) return req.continue();
        if (address.origin!==origin) return req.abort();
        if (!['GET','HEAD'].includes(req.method())) {
          if (address.pathname.toLowerCase().includes('/optimizejs/bundle/track')) attemptedPosts++;
          return req.abort();
        }
        if (req.url()===asset && req.method()==='GET') {
          intercepts++;
          return req.respond({status:200,contentType:'application/javascript; charset=utf-8',body:variant==='control'?original:changed});
        }
        return req.continue({headers:{...req.headers(),authorization}});
      });
      await page.evaluateOnNewDocument(()=>{
        window.trackLongTasks=[];
        new PerformanceObserver(entries=>{
          for(const task of entries.getEntries()) window.trackLongTasks.push(task.duration);
        }).observe({type:'longtask',buffered:true});
      });
      const response=await page.goto(url,{waitUntil:'domcontentloaded',timeout:45000});
      if (response.status()!==200 || page.url()!==url) throw Error('Filter navigation failed');
      await page.waitForFunction(()=>{
        const $=window.requirejs?.s?.contexts?._?.defined?.jquery;
        return [...document.querySelectorAll('div')].some(element=>$?.data?.(element,'mirasvit-optimizeJsTrack')?.collected?.length);
      },{timeout:15000});
      const diagnostics=await page.evaluate(async variant=>{
        const context=window.requirejs.s.contexts._;
        const $=context.defined.jquery;
        const tracker=[...document.querySelectorAll('div')].map(element=>$.data(element,'mirasvit-optimizeJsTrack'))
          .find(instance=>instance?.collected?.length);
        if (!tracker || Boolean(tracker.knownUrls)!==(variant==='candidate')) throw Error('Incorrect tracker variant');
        const original=tracker.callback;
        const samples=[];
        tracker.callback=function (...args) {
          const start=performance.now();
          try{return original.apply(this,args);}finally{samples.push(performance.now()-start);}
        };
        try {
          await new Promise(resolve=>setTimeout(resolve,3800));
          const cards=[...document.querySelectorAll('.product-item-info')];
          const links=cards.map(card=>card.querySelector('.product-item-link')?.getAttribute('href')??'');
          return {samples,links,priority:cards[0]?.querySelector('img.product-image-photo')?.fetchPriority,
            known:tracker.collected.length,urls:tracker.urls.length,
            longTaskExcess:window.trackLongTasks.reduce((sum,duration)=>sum+Math.max(0,duration-50),0)};
        } finally {
          tracker.callback=original;
        }
      },variant);
      if (intercepts!==1 || diagnostics.samples.length<3 || diagnostics.links.length!==20 ||
          diagnostics.priority!=='high' || errors.length) throw Error('Tracker or storefront checks failed');
      records.push({pair,variant,intercepts,attemptedPosts,known:diagnostics.known,urls:diagnostics.urls,
        samples:diagnostics.samples.map(value=>Math.round(value*100)/100),
        longTaskExcess:Math.round(diagnostics.longTaskExcess),links:diagnostics.links});
    } finally {
      await browser.close();
    }
  }
}
const first=JSON.stringify(records[0].links);
if (!records.every(row=>JSON.stringify(row.links)===first)) throw Error('Product card links differ');
console.log('::notice::PageSpeed bundle tracker native comparison '+JSON.stringify({
  store,records:records.map(({links,...row})=>({...row,cards:links.length})),
}));
