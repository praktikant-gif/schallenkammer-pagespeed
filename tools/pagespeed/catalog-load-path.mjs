import puppeteer from 'puppeteer-core';

const origin='https://pagespeed.schallenkammer.de';
const store=process.argv[2];
if (!['de','en'].includes(store) || !process.env.U || !process.env.P) throw Error('Missing input');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const prefix=store==='en'?'/en':'';
const routes=store==='de'
  ? ['/magnetfolien/', '/magnetfolie-190-roh.html', '/magnetsystem-topfmagnet-mit-magnetkern-aus-ferrit.html']
  : ['/magnetfolien/', '/magnetic-foil-190.html', '/magnetic-system-pot-magnet-with-magnetic-core-made-of-ferrite.html'];
const paths=routes.map(route=>prefix+route);
const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:[
  '--no-sandbox','--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1',
]});

try {
  for (const [index,path] of paths.entries()) {
    const context=await browser.createBrowserContext();
    const page=await context.newPage();
    try {
      await page.setViewport({width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1.75});
      await page.setRequestInterception(true);
      page.on('request',req=>{
        const url=new URL(req.url());
        if (['about:','blob:','data:'].includes(url.protocol)) return req.continue();
        if (url.origin!==origin || !['GET','HEAD'].includes(req.method())) return req.abort();
        return req.continue({headers:{...req.headers(),authorization}});
      });
      const cdp=await page.createCDPSession();
      await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
      await cdp.send('Network.enable');
      await cdp.send('Network.setCacheDisabled',{cacheDisabled:true});
      const priorities=new Map();
      cdp.on('Network.requestWillBeSent',event=>{
        if (event.request.url.startsWith(origin+'/')) priorities.set(event.request.url,event.request.initialPriority);
      });
      await page.evaluateOnNewDocument(()=>{
        window.loadPath={lcp:[],longTasks:[]};
        new PerformanceObserver(list=>{
          for (const entry of list.getEntries()) {
            const node=entry.element, box=node?.getBoundingClientRect();
            window.loadPath.lcp.push({time:entry.startTime,load:entry.loadTime,url:entry.url,tag:node?.tagName,
              width:Math.round(box?.width||0),height:Math.round(box?.height||0),
              naturalWidth:node?.naturalWidth,naturalHeight:node?.naturalHeight,
              productIndex:[...document.querySelectorAll('.product-item-info img.product-image-photo')].indexOf(node),
              loading:node?.getAttribute('loading'),fetchPriority:node?.getAttribute('fetchpriority')});
          }
        }).observe({type:'largest-contentful-paint',buffered:true});
        new PerformanceObserver(list=>{
          for (const entry of list.getEntries()) window.loadPath.longTasks.push([entry.startTime,entry.duration]);
        }).observe({type:'longtask',buffered:true});
      });
      const response=await page.goto(origin+path,{waitUntil:'load',timeout:60000});
      if (response.status()!==200 || page.url()!==origin+path) throw Error('Unexpected storefront response');
      await page.waitForSelector('main');
      await new Promise(resolve=>setTimeout(resolve,2500));
      const data=await page.evaluate(()=>{
        const nav=performance.getEntriesByType('navigation')[0];
        const lcp=window.loadPath.lcp.at(-1);
        if (!lcp) return null;
        const resources=performance.getEntriesByType('resource').filter(r=>r.name.startsWith(location.origin+'/')&&r.startTime<lcp.time);
        return {ttfb:nav.responseStart, htmlBytes:nav.transferSize,lcp,
          scriptTasks:window.loadPath.longTasks.filter(([start])=>start<lcp.time),
          resourceCounts:Object.fromEntries([...new Set(resources.map(r=>r.initiatorType))].map(type=>[
            type,resources.filter(r=>r.initiatorType===type).length,
          ])),
          blocking:resources.filter(r=>r.renderBlockingStatus==='blocking').map(r=>[r.name,r.startTime,r.responseEnd,r.transferSize,r.initiatorType]),
          top:performance.getEntriesByType('resource').filter(resource=>resource.name.startsWith(location.origin+'/')).sort((a,b)=>b.transferSize-a.transferSize).slice(0,9).map(r=>[r.name,r.startTime,r.responseEnd,r.transferSize,r.initiatorType]),
          hero:resources.filter(r=>r.name===lcp.url).map(r=>[r.name,r.startTime,r.responseEnd,r.transferSize,r.initiatorType]),
          images:[...document.querySelectorAll('main img[src]')].map(img=>{
            const url=new URL(img.currentSrc||img.src);
            const resource=performance.getEntriesByName(url.href,'resource')[0];
            const box=img.getBoundingClientRect();
            return {file:url.origin===location.origin?url.pathname.split('/').pop():null,top:Math.round(box.top),
              height:Math.round(box.height),width:Math.round(box.width),naturalWidth:img.naturalWidth,naturalHeight:img.naturalHeight,
              source:url.origin===location.origin?url.pathname:null,srcset:img.hasAttribute('srcset'),picture:!!img.closest('picture'),
              loading:img.getAttribute('loading'),bytes:resource?.transferSize??0,
              start:Math.round(resource?.startTime??0)};
          }).filter(img=>img.file&&img.bytes>10000&&img.width>0).sort((a,b)=>b.bytes-a.bytes).slice(0,5),
          matchingPreload:[...document.querySelectorAll('link[rel="preload"]')].filter(link=>link.href===lcp.url).map(link=>link.as),
        };
      });
      if (!data) throw Error('Missing LCP');
      const row=([url,start,end,bytes,type])=>[new URL(url).pathname.split('/').pop(),
        Math.round(start),Math.round(end),bytes,type,priorities.get(url)??null];
      const {lcp,blocking,top,hero,...rest}=data;
      const {url,...target}=lcp;
      console.log('::notice::PageSpeed Catalog load path '+JSON.stringify({store,path,...rest,target,
        blocking:blocking.map(row),top:top.map(row),hero:hero.map(row)}));
    } catch (error) {
      console.log('::error::Load path '+store+'/'+index+' '+error.name);
      process.exitCode=1;
    } finally { await context.close(); }
  }
} finally {await browser.close();}
