import lighthouse from 'lighthouse';
import desktop from 'lighthouse/core/config/desktop-config.js';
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
const warm=await fetch(url,{headers:{authorization},redirect:'error'});
if(warm.status!==200||!(await warm.text()).includes('page-wrapper')) throw Error('Preflight');
const repeats=Number(process.env.REPEATS||3);
const singleMobile=process.env.PS_MOBILE_SINGLE==="1";
if(![3,5].includes(repeats))throw Error('Unexpected repetitions');
for(let i=0;i<(singleMobile?1:repeats*2);i++) {
 const profile=i%2?'desktop':'mobile';
 const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:browserArgs});
 try {
  const page=await browser.newPage();
  await restrict(page);
  const result=await lighthouse(url,{onlyCategories:['performance'],logLevel:'silent',port:Number(new URL(browser.wsEndpoint()).port)},i%2?desktop:undefined,page);
  if(!await page.$('.product-item-info'))throw Error('Empty category');
  const language=await page.$eval('html',element=>element.lang.toLowerCase().split('-')[0]);
  if(language!==(path.startsWith('/en/')?'en':'de'))throw Error('Unexpected store language');
  const l=result.lhr,a=l.audits;
  if(l.runtimeError||l.finalDisplayedUrl!==url||l.categories.performance.score==null||!await page.$('.page-wrapper'))throw Error('Invalid audit');
  const n=k=>a[k]?.numericValue??null,items=k=>a[k]?.details?.items??[];
  const req=items('network-requests'), type=t=>req.filter(r=>r.resourceType===t);
  const size=rs=>rs.reduce((s,r)=>s+(r.transferSize||0),0);
  const phases=items('lcp-breakdown-insight')[0]?.items??items('largest-contentful-paint-element')[1]?.items??[];
  const tag=items('largest-contentful-paint-element')[0]?.items?.[0]?.node?.nodeLabel;
  const selector=items('largest-contentful-paint-element')[0]?.items?.[0]?.node?.snippet??'';
  const data=[path,profile,1+Math.floor(i/2),l.fetchTime,l.lighthouseVersion,await browser.version(),Math.round(l.categories.performance.score*100),
   ...['first-contentful-paint','largest-contentful-paint','total-blocking-time','cumulative-layout-shift','speed-index','server-response-time'].map(n),
   req.length,size(req),...['Script','Stylesheet','Image','Font'].map(t=>size(type(t))),type('Font').length,n('mainthread-work-breakdown'),items('render-blocking-resources').length,n('render-blocking-resources'),a['unused-javascript']?.details?.overallSavingsBytes??null,a['unused-css-rules']?.details?.overallSavingsBytes??null,
   selector.match(/^<([a-z0-9]+)/i)?.[1]??null,...phases.map(p=>p.timing??p.duration??null)];
  console.log('::notice::PAIR'+JSON.stringify(data.map(v=>typeof v==='number'?Math.round(v*10000)/10000:v)));
 } catch(e) {console.log('::error::Audit '+i+' '+e.name+' '+String(e.message).replace(/[^a-zA-Z0-9 ]/g,' ').slice(0,55));process.exitCode=1;break}
 finally{await browser.close()}
}
