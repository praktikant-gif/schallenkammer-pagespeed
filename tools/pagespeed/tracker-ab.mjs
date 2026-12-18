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

const observer=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:browserArgs});
try {
  const page=await observer.newPage();
  await page.setViewport({width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1.75});
  await restrict(page);
  const cdp=await page.createCDPSession();
  await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
  const response=await page.goto(url,{waitUntil:'domcontentloaded',timeout:45000});
  if (response.status()!==200 || page.url()!==url) throw Error('Filter navigation failed');
  await page.waitForFunction(()=>{
    const $=window.requirejs?.s?.contexts?._?.defined?.jquery;
    if (!$?.mirasvit?.optimizeJsTrack) return false;
    return [...document.querySelectorAll('div')].some(element=>{
      const tracker=$.data(element,'mirasvit-optimizeJsTrack');
      return tracker && Array.isArray(tracker.collected) && tracker.collected.length>0;
    });
  },{timeout:15000});
  const metrics=await page.evaluate(()=>{
    const context=window.requirejs.s.contexts._;
    const $=context.defined.jquery;
    const tracker=[...document.querySelectorAll('div')].map(element=>$.data(element,'mirasvit-optimizeJsTrack'))
      .find(instance=>instance?.collected?.length);
    if (!tracker || typeof tracker.callback!=='function') throw Error('Missing live tracker');
    const original=tracker.callback;
    function optimized() {
      this.urls=Object.keys(context.urlFetched).filter(url=>{
        if (!url.length) return false;
        if (!this.knownUrls.has(url)) {
          this.knownUrls.set(url,this.collected.some(filename=>url.indexOf(filename)>=0));
        }
        return !this.knownUrls.get(url);
      });
    }
    const beforeKeys=Object.keys(context.urlFetched).length;
    const run=(variant,fn)=>{
      const state={collected:tracker.collected.slice(),urlsNumber:Number.MAX_SAFE_INTEGER,knownUrls:new Map()};
      fn.call(state);
      const start=performance.now();
      for (let i=0;i<30;i++) fn.call(state);
      const duration=performance.now()-start;
      return {variant,urls:state.urls,duration:Math.round(duration*100)/100};
    };
    const medians=[];
    for (let pair=0;pair<3;pair++) {
      const result=(pair%2?[['candidate',optimized],['control',original]]:[['control',original],['candidate',optimized]])
        .map(([variant,fn])=>run(variant,fn));
      if (JSON.stringify(result[0].urls)!==JSON.stringify(result[1].urls)) throw Error('Tracker output changes');
      for (const {variant,duration} of result) medians.push({pair:pair+1,variant,duration});
    }
    return {collected:tracker.collected.length,beforeKeys,afterKeys:Object.keys(context.urlFetched).length,medians};
  });
  if (!metrics.beforeKeys || metrics.beforeKeys!==metrics.afterKeys) throw Error('Unstable script list');
  console.log('::notice::PageSpeed bundle tracker comparison '+JSON.stringify({store,...metrics}));
} finally {
  await observer.close();
}
