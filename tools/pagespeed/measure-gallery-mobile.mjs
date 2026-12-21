import lighthouse from 'lighthouse';
import desktop from 'lighthouse/core/config/desktop-config.js';
import puppeteer from 'puppeteer-core';
const paths=["/","/en/","/whiteboards/","/en/whiteboards/","/magnetfolien/","/en/magnetfolien/","/whiteboards/glassboards/","/en/whiteboards/glassboards/","/magnetfolie-190-roh.html","/en/magnetic-foil-190.html","/ampeln.html","/en/traffic-lights.html","/magnetsystem-topfmagnet-mit-magnetkern-aus-ferrit.html","/en/magnetic-system-pot-magnet-with-magnetic-core-made-of-ferrite.html","/anwendungsbeispiele","/en/anwendungsbeispiele","/magnete-fuer-lean-management","/en/magnete-fuer-lean-management","/catalogsearch/result/?q=Magnet","/en/catalogsearch/result/?q=Magnet"];
const origin='https://pagespeed.schallenkammer.de', path=paths[Number(process.argv[2])];
if(!path||!process.env.U||!process.env.P) throw Error('Missing input');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U; delete process.env.P;
const url=origin+path;
const warm=await fetch(url,{headers:{authorization},redirect:'error'});
if(warm.status!==200||!(await warm.text()).includes('page-wrapper')) throw Error('Preflight');
const repeats=Number(process.env.REPEATS||3);
if(![3,5].includes(repeats))throw Error('Unexpected repetitions');
for(let i=0;i<(process.env.PS_MOBILE_SINGLE==="1"?1:repeats*2);i++) {
 const profile=i%2?'desktop':'mobile';
 const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:['--no-sandbox','--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
 try {
  const page=await browser.newPage();
  await page.setRequestInterception(true);
  page.on('request',req=>{
   const u=new URL(req.url());
   if(['data:','blob:','about:'].includes(u.protocol))return req.continue();
   if(u.origin!==origin||!['GET','HEAD'].includes(req.method()))return req.abort();
   return req.continue({headers:{...req.headers(),authorization}});
  });
  const result=await lighthouse(url,{onlyCategories:['performance'],logLevel:'silent',port:Number(new URL(browser.wsEndpoint()).port)},i%2?desktop:undefined,page);
  if([4,5,18,19].includes(Number(process.argv[2])) && !await page.$('.product-item-info'))throw Error('Empty category');
  if(!await page.$('.gallery-placeholder__image')||!(await page.content()).includes('pagespeed-gallery-single-pass'))throw Error('Gallery deployment not active');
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
  await page.waitForSelector('.fotorama-item .fotorama__stage',{timeout:15000});
  await page.waitForSelector('.swatch-option:not(.disabled)',{timeout:15000});
  const groups=await page.$$('.swatch-attribute');
  for(const group of groups){
   const option=await group.$('.swatch-option:not(.disabled):not(.selected)');
   if(option) await option.click();
  }
  await page.waitForFunction(()=>document.querySelector('.swatch-option.selected'));
  await page.waitForSelector('#product-addtocart-button',{visible:true,timeout:15000});
  await page.waitForFunction(()=>[...document.querySelectorAll('.prices-tier .price,.price-tier_price .price')]
    .some(element=>element.getClientRects().length&&element.textContent.trim()),{timeout:15000});
  console.log('::notice::PageSpeed gallery, variant and tier price rendered');

 } catch(e) {console.log('::error::Audit '+i+' '+e.name+' '+String(e.message).replace(/[^a-zA-Z0-9 ]/g,' ').slice(0,55));process.exitCode=1;break}
 finally{await browser.close()}
}
