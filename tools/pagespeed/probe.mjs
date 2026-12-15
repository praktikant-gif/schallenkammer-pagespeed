import lighthouse from 'lighthouse';
import desktop from 'lighthouse/core/config/desktop-config.js';
import puppeteer from 'puppeteer-core';
const paths=['/','/whiteboards/','/magnetfolie-190-roh.html','/magnetfolien/','/whiteboards/glassboards/','/sondermagnete/','/ampeln.html','/unternehmen','/anwendungsbeispiele','/magnete-fuer-lean-management'];
const origin='https://pagespeed.schallenkammer.de', path=paths[Number(process.argv[2])];
if(!path||!process.env.U||!process.env.P) throw Error('Missing input');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U; delete process.env.P;
const url=origin+path;
const warm=await fetch(url,{headers:{authorization},redirect:'error'});
if(warm.status!==200||!(await warm.text()).includes('page-wrapper')) throw Error('Preflight');
for(let i=0;i<2;i++) {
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
  await page.setViewport({width:i?1350:412,height:i?850:823,isMobile:!i,deviceScaleFactor:i?1:1.75});
  await page.evaluateOnNewDocument(()=>{
   window.long=[];window.lcp=[];
   new PerformanceObserver(l=>l.getEntries().forEach(x=>long.push(Math.round(x.duration)))).observe({type:'longtask',buffered:true});
   new PerformanceObserver(l=>l.getEntries().forEach(x=>window.lcp.push([x.element?.tagName,x.element?.className?.toString().slice(0,40),x.url?.split('?')[0].split('/').pop()?.slice(-70),Math.round(x.startTime)]))).observe({type:'largest-contentful-paint',buffered:true})
  });
  const errors=[];page.on('pageerror',()=>errors.push(1));
  await page.goto(url,{waitUntil:'domcontentloaded',timeout:60000});
  await new Promise(r=>setTimeout(r,6500));
  const assets=await page.evaluate(()=>performance.getEntriesByType('resource').filter(x=>x.name.startsWith(location.origin+'/media/')).sort((a,b)=>b.encodedBodySize-a.encodedBodySize).slice(0,7).map(x=>[new URL(x.name).pathname.slice(-115),Math.round(x.encodedBodySize/1024),Math.round(x.startTime)]));
  console.log('::notice::assets '+JSON.stringify([path,profile,assets]));
  // Page-specific checks
  const detail=await page.evaluate(()=>{
    const large=performance.getEntriesByType('resource').filter(r=>r.transferSize>180000).map(r=>[r.initiatorType,new URL(r.name).pathname.split('/').pop().slice(-60),Math.round(r.transferSize/1024)]);
    const targets=[...document.querySelectorAll('body *')].filter(e=>getComputedStyle(e).backgroundImage.includes('Glass_board_Premium_2')).map(e=>[e.tagName,e.className?.toString().slice(0,60),e.dataset.contentType,e.dataset.element,Math.round(e.getBoundingClientRect().top),e.offsetWidth,e.offsetHeight]);
    const loaded=[...document.images].filter(e=>/KVP-Dokumentation|magnetfolie-165-170/.test(e.src)).map(e=>[e.loading,e.complete,e.naturalWidth]);
    return {large,targets,loaded,links:document.links.length,seo:!!document.querySelector('link[rel=canonical]'),nav:!!document.querySelector('.navigation'),w:document.documentElement.scrollWidth,pre:[...document.querySelectorAll('link[as=image]')].map(e=>e.href.split('/').pop().slice(-32))};
  });
  console.log('::notice::detail '+JSON.stringify([path,profile,detail]));
  const stats=await page.evaluate(()=>{
   const imgs=[...document.querySelectorAll('img')], resources=performance.getEntriesByType('resource');
   const info=imgs.map(x=>[x.currentSrc.split('?')[0].split('/').pop().slice(-55),Math.round(x.getBoundingClientRect().top),x.width,x.naturalWidth,x.loading,x.fetchPriority,Math.round((resources.find(r=>r.name===x.currentSrc)?.encodedBodySize||0)/1024)]);
   return {lcp:window.lcp.slice(-2),long:window.long.sort((a,b)=>b-a).slice(0,5),priority:[...document.querySelectorAll('link[as=image],img[fetchpriority=high]')].map(e=>(e.href||e.src).split('/').pop().slice(-45)).slice(0,5),images:imgs.length,srcset:imgs.filter(x=>x.srcset).length,lazy:imgs.filter(x=>x.loading==='lazy').length,first:info.filter(x=>x[2]).slice(0,4),heavy:info.sort((a,b)=>b[6]-a[6]).slice(0,3), js:resources.filter(x=>x.initiatorType==='script').length,modules:Object.keys(window.requirejs?.s?.contexts?._?.defined||{}).length,
    checks:['h1','main','.navigation','.price','.fotorama','.super-attribute-select','#product-addtocart-button','.prices-tier'].map(x=>document.querySelectorAll(x).length)}
  });
  console.log('::notice::'+JSON.stringify({path,profile,errors:errors.length,...stats}));
  if(path.includes('glassboards')){
    const slide=await page.evaluate(()=>[...document.querySelectorAll('.pagebuilder-slide-wrapper')].filter(e=>e.outerHTML.split('>')[0].includes('Glass_board_Premium_2')).map(e=>[...e.attributes].map(a=>a.name)));
    console.log('::notice::slide '+JSON.stringify(slide));
    await page.evaluate(()=>document.querySelector('[data-background-images*="Glass_board_Premium_2"]')?.scrollIntoView());
    await new Promise(r=>setTimeout(r,4500));
    console.log('::notice::scroll '+profile+' '+await page.evaluate(()=>performance.getEntriesByType('resource').filter(r=>r.name.includes('Glass_board_Premium_2')).map(r=>r.encodedBodySize).join(',')));
  }
  if(path.endsWith('.html')){
    const inspect=()=>page.evaluate(()=>({
     price:!!document.querySelector('[data-price-type=finalPrice]'),
     selected:document.querySelectorAll('select.super-attribute-select:enabled').length,
     cart:!!document.querySelector('#product-addtocart-button:enabled'),
     tier:document.querySelectorAll('.prices-tier,.tier-prices,.price-tier_price').length,
     gallery:document.querySelectorAll('.fotorama__stage__frame').length,
     variant:!!document.querySelector('input[name=selected_configurable_option]')?.value}));
    const before=await inspect();
    for(const select of await page.$$('select.super-attribute-select')){
      const value=await select.evaluate(e=>[...e.options].find(o=>o.value&&!o.disabled)?.value);
      if(value)await select.select(value);
      await new Promise(r=>setTimeout(r,350));
    }
    await new Promise(r=>setTimeout(r,1200));
    console.log('::notice::variant '+JSON.stringify([path,profile,before,await inspect(),errors.length]));
  }
 }finally{await browser.close()}
}
