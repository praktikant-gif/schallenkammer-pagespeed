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

const observer = await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:browserArgs});
try {
  const page=await observer.newPage();
  const mobile=process.argv[3]==='mobile';
  await page.setViewport({width:mobile?412:1350,height:823,deviceScaleFactor:1,isMobile:mobile,hasTouch:mobile});
  await page.evaluateOnNewDocument(()=>{
    window.filterLcp=null;
    new PerformanceObserver(entries=>{
      for (const entry of entries.getEntries()) {
        window.filterLcp={element:entry.element,url:entry.url,time:entry.startTime};
      }
    }).observe({type:'largest-contentful-paint',buffered:true});
  });
  await restrict(page);
  const response=await page.goto(url,{waitUntil:'load',timeout:45000});
  if (response.status()!==200 || page.url()!==url) throw Error('Filter navigation failed');
  await page.waitForFunction(()=>window.filterLcp && document.querySelector('.product-item-info'));
  await new Promise(resolve=>setTimeout(resolve,750));
  const result=await page.evaluate(()=>{
    const candidate=window.filterLcp;
    const images=[...document.querySelectorAll('.product-item-info img.product-image-photo')];
    const index=images.indexOf(candidate.element);
    const navigation=performance.getEntriesByType('navigation')[0];
    const resource=performance.getEntriesByName(candidate.url,'resource')[0];
    return {path:location.pathname,lang:document.documentElement.lang,
      count:images.length,first:images.slice(0,4).map(image=>[image.loading,image.fetchPriority]),
      lcp:{ms:Math.round(candidate.time),tag:candidate.element?.tagName??null,index,
        loading:candidate.element?.getAttribute('loading'),fetchPriority:candidate.element?.getAttribute('fetchpriority'),
        resourceStart:resource?Math.round(resource.startTime):null,transfer:resource?.transferSize??null},
      ttfb:Math.round(navigation.responseStart)};
  });
  if (!result.count) throw Error('Filtered product images absent');
  console.log('::notice::PageSpeed filtered LCP '+JSON.stringify({store,mobile,...result}));
} finally {
  await observer.close();
}
