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
  const client=await page.createCDPSession();
  if(!i && path.endsWith('.html')){
    await client.send('Emulation.setCPUThrottlingRate',{rate:4});
    await client.send('Profiler.enable');await client.send('Profiler.start');
  }
  await page.evaluateOnNewDocument(()=>{
   window.long=[];window.lcp=[];
   new PerformanceObserver(l=>l.getEntries().forEach(x=>long.push(Math.round(x.duration)))).observe({type:'longtask',buffered:true});
   new PerformanceObserver(l=>l.getEntries().forEach(x=>window.lcp.push([x.element?.tagName,x.element?.className?.toString().slice(0,40),x.url?.split('?')[0].split('/').pop()?.slice(-70),Math.round(x.startTime)]))).observe({type:'largest-contentful-paint',buffered:true})
  });
  const errors=[];page.on('pageerror',()=>errors.push(1));
  const blocked=[];page.on("request",r=>{if(r.method()==="POST"&&new URL(r.url()).origin===origin)blocked.push(new URL(r.url()).pathname.split("/").slice(1,3).join("/").replace(/[^a-z_\/]/gi,"").slice(0,40))});
  const response=await page.goto(url,{waitUntil:'domcontentloaded',timeout:60000});
  await new Promise(r=>setTimeout(r,6500));
  if(!i && path.endsWith('.html')){
    const {profile:cpu}=await client.send('Profiler.stop');
    const counts={};
    for(const n of cpu.nodes){
      const f=n.callFrame.functionName;
      if(/^[a-zA-Z_$][a-zA-Z_$0-9.]{2,44}$/.test(f))counts[f]=(counts[f]||0)+(n.hitCount||0);
    }
    await client.send('Emulation.setCPUThrottlingRate',{rate:1});
  }
  const visible=await page.evaluate(()=>({
    main:!!document.querySelector('main')?.getClientRects().length,
    page:!!document.querySelector('.page-wrapper')?.getClientRects().length,
    badge:!!document.querySelector('#codex-upload-notice'),
    nav:!!document.querySelector('.navigation'),
    broken:[...document.images].filter(el=>el.currentSrc&&el.complete&&!el.naturalWidth&&el.getBoundingClientRect().width>0&&el.getBoundingClientRect().top<innerHeight).length,
    overflow:document.documentElement.scrollWidth>innerWidth+2,
    jsErrors:0
  }));
  visible.jsErrors=errors.length;
  console.log('::notice::web '+JSON.stringify([path,profile,response.status(),visible]));
  if(response.status()!==200||page.url()!==url||!visible.main||!visible.page||visible.badge) throw Error('Page check');
  const assets=await page.evaluate(()=>performance.getEntriesByType('resource').filter(x=>x.name.startsWith(location.origin+'/media/')).sort((a,b)=>b.encodedBodySize-a.encodedBodySize).slice(0,7).map(x=>[new URL(x.name).pathname.slice(-115),Math.round(x.encodedBodySize/1024),Math.round(x.startTime)]));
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
  
    await page.evaluate(()=>document.querySelector('[data-background-images*="Glass_board_Premium_2"]')?.scrollIntoView());
    await new Promise(r=>setTimeout(r,4500));
    console.log('::notice::scroll '+profile+' '+await page.evaluate(()=>performance.getEntriesByType('resource').filter(r=>r.name.includes('Glass_board_Premium_2')).map(r=>r.encodedBodySize).join(',')));
    const watch=await page.evaluate(async()=>{
      const k='Glass_board_Premium_2';
      const el=document.querySelector('[data-background-images*="'+k+'"]');
      const dim=e=>e?[e.tagName,e.dataset.contentType,Math.floor(e.getBoundingClientRect().top),e.offsetWidth,e.offsetHeight]:[];
      const pic=new Image();pic.src='/media/iopt/wysiwyg/14800.xxx_Glass_board_Premium_2.webp';
      await pic.decode();
      return {images:[pic.naturalWidth,pic.naturalHeight],base:dim(el),slider:dim(el?.closest('[data-content-type="slider"]')),bg:getComputedStyle(el).backgroundImage.includes(k),style:[...document.querySelectorAll('style')].filter(s=>s.textContent.includes(k)).map(s=>[s.textContent.includes('!important'),s.textContent.length]),bytes:performance.getEntriesByType('resource').filter(r=>r.name.includes(k)).map(r=>[r.initiatorType,r.transferSize])};
    });
    console.log('::notice::post '+profile+' '+JSON.stringify(watch));
  }
  if(path.endsWith('.html')){
    const inspect=()=>page.evaluate(()=>({
      choices:[...document.querySelectorAll('.swatch-attribute')].map(e=>[e.querySelectorAll('.swatch-option').length,!!e.querySelector('.selected')]),
      inputs:[...document.querySelectorAll('.super-attribute-select')].map(e=>[e.tagName,e.disabled,!!e.value]),
      qty:!!document.querySelector('input[name=qty]'),
      prices:document.querySelectorAll('.price-box,[data-price-amount],.price,.prices-tier').length,
      eur:document.querySelector('.product-info-main')?.innerText.includes('€'),
      cart:!!document.querySelector('#product-addtocart-button:enabled')
    }));
    const before=await inspect();
    for(const attr of await page.$$('.swatch-attribute')){
      const option=await attr.$('.swatch-option:not(.disabled):not(.selected)');
      if(option) await option.evaluate(el=>el.click());
      const select=await attr.$('select');
      if(select){
        const value=await select.evaluate(e=>[...e.options].find(o=>o.value&&!o.disabled)?.value);
        if(value)await select.select(value);
      }
      await new Promise(r=>setTimeout(r,500));
    }
    await new Promise(r=>setTimeout(r,1700));
    const pricing=await page.evaluate(async()=>{
      const results=[];
      for(const item of document.querySelectorAll('.swatch-attribute:first-of-type .swatch-option:not(.disabled)')){
        if(results.length>=5)break;
        if(!item.classList.contains('selected'))item.click();
        await new Promise(r=>setTimeout(r,450));
        for(const att of document.querySelectorAll('.swatch-attribute')){
          if(!att.querySelector('.selected'))att.querySelector('.swatch-option:not(.disabled)')?.click();
        }
        await new Promise(r=>setTimeout(r,700));
        const el=document.querySelector('#product-addtocart-button');
        const prices=[...document.querySelectorAll('.prices-tier tr.item,.price-tier_price .price')].filter(e=>e.getBoundingClientRect().width);
        const gal=document.querySelector('.fotorama__active img');
        results.push([prices.length,!!el?.getClientRects().length,!!gal?.naturalWidth,document.querySelectorAll('.swatch-option.selected').length]);
      }
      return results;
    });
    console.log('::notice::price '+JSON.stringify([path,profile,pricing]));
    console.log("::notice::product "+JSON.stringify([path,profile,errors.length,[...new Set(blocked)].slice(0,6),await page.evaluate(()=>({quote:/anfrag/i.test(document.querySelector(".product-info-main")?.innerText||""),tier:document.querySelectorAll(".custom-tier-price-container").length,hide:!!document.querySelector(".action.warn-invalid-conf")?.getClientRects().length,form:!!document.querySelector("form#product_addtocart_form")}))]));
  }
 }finally{await browser.close()}
}
