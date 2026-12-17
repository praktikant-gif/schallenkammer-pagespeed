import puppeteer from 'puppeteer-core';
const paths=['/','/whiteboards/','/magnetfolie-190-roh.html','/magnetfolien/','/whiteboards/glassboards/','/sondermagnete/','/ampeln.html','/unternehmen','/anwendungsbeispiele','/magnete-fuer-lean-management','/magnetsysteme/topfmagnete/','/en/magnetsysteme/topfmagnete/','/en/','/en/magnetfolien/','/en/whiteboards/glassboards/','/en/anwendungsbeispiele','/en/whiteboards/','/en/magnetic-foil-190.html','/alle-produkte/','/en/alle-produkte/','/catalogsearch/result/?q=Magnet','/en/catalogsearch/result/?q=Magnet','/en/traffic-lights.html'];
const origin='https://pagespeed.schallenkammer.de', path=paths[Number(process.argv[2])];
if(!path||!process.env.U||!process.env.P) throw Error('Missing input');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U; delete process.env.P;
const url=origin+path;
const warm=await fetch(url,{headers:{authorization},redirect:'error'});
if(warm.status!==200||!(await warm.text()).includes('page-wrapper')) throw Error('Preflight');
for(let i=0;i<1;i++) {
 const profile=i%2?'desktop':'mobile';
 const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:['--no-sandbox','--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
 try {
  const page=await browser.newPage();
  await page.setRequestInterception(true);
  const galleryFormats=new Map();
  page.on('response',response=>{
   const url=new URL(response.url());
   if(url.origin===origin&&url.pathname.startsWith('/media/catalog/product/')){
    const type=response.headers()['content-type']?.split(';')[0];
    if(type?.startsWith('image/'))galleryFormats.set(url.pathname,type);
   }
  });
  page.on('request',req=>{
   const u=new URL(req.url());
   if(['data:','blob:','about:'].includes(u.protocol))return req.continue();
   if(u.origin!==origin||!['GET','HEAD'].includes(req.method()))return req.abort();
   return req.continue({headers:{...req.headers(),authorization}});
  });
  await page.setViewport({width:i?1350:412,height:i?850:823,isMobile:!i,deviceScaleFactor:i?1:1.75});
  await page.evaluateOnNewDocument(()=>{
   window.pagePerf=[];
   window.longTasks=[];
   window.layoutShifts=[];
   const box = rect => [rect.x, rect.y, rect.width, rect.height].map(Math.round);
   new PerformanceObserver(list => {
    for (const shift of list.getEntries()) {
     if (shift.hadRecentInput) continue;
     window.layoutShifts.push({
      time: Math.round(shift.startTime),
      value: Number(shift.value.toFixed(5)),
      sources: (shift.sources ?? []).map(({node, previousRect, currentRect}) => ({
       tag: node?.nodeName ?? null,
       type: node?.closest?.('[data-content-type]')?.getAttribute('data-content-type') ?? null,
       classes: typeof node?.className === 'string' ? node.className.slice(0, 100) : null,
       before: box(previousRect),
       after: box(currentRect),
      })),
     });
    }
   }).observe({type:'layout-shift',buffered:true});
   new PerformanceObserver(list=>{
    window.longTasks.push(...list.getEntries().map(e=>[Math.round(e.startTime),Math.round(e.duration)]));
   }).observe({type:'longtask',buffered:true});
   new PerformanceObserver(list=>{
    for(const entry of list.getEntries()){
     const el=entry.element;
     const imageUrl = entry.url ? new URL(entry.url) : null;
     const resource = imageUrl?.protocol === 'data:' ? 'inline-image' : (imageUrl?.pathname ?? null);
     window.pagePerf.push({tag:el?.tagName,role:el?.getAttribute('data-content-type'),className:typeof el?.className==='string'?el.className.slice(0,100):null,path:resource,ms:Math.round(entry.startTime),size:entry.size});
    }
   }).observe({type:'largest-contentful-paint',buffered:true});
  });
  const cdp=await page.createCDPSession();
  await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
  const sheets=new Map();
  await cdp.send('DOM.enable');
  cdp.on('CSS.styleSheetAdded',({header})=>{
   const url=new URL(header.sourceURL,origin);
   if(url.origin===origin&&url.pathname.endsWith('.css'))sheets.set(header.styleSheetId,url.pathname);
  });
  cdp.on('CSS.styleSheetRemoved',({styleSheetId})=>sheets.delete(styleSheetId));
  await cdp.send('CSS.enable');
  await cdp.send('CSS.startRuleUsageTracking');
  await page.goto(url,{waitUntil:'load',timeout:60000});
  const {coverage:first}=await cdp.send('CSS.takeCoverageDelta');
  console.log('::notice::css-coverage '+path+' '+JSON.stringify(
   await Promise.all([...sheets].map(async ([styleSheetId,name])=>{
    const {text:css}=await cdp.send('CSS.getStyleSheetText',{styleSheetId});
    const ranges=first.filter(rule=>rule.styleSheetId===styleSheetId&&rule.used)
      .map(rule=>[rule.startOffset,rule.endOffset]).sort((a,b)=>a[0]-b[0]);
    let cursor=0,covered=0;
    for(const [start,end] of ranges){
      covered+=Math.max(0,end-Math.max(start,cursor));
      cursor=Math.max(cursor,end);
    }
    return [name,css.length,covered,ranges.length];
   })).then(rows=>rows.sort((a,b)=>b[1]-a[1]).slice(0,8))
  ));
  await cdp.send('CSS.stopRuleUsageTracking');
  await new Promise(resolve=>setTimeout(resolve,4500));
  const result=await page.evaluate(()=>{
    const resources=performance.getEntriesByType('resource').filter(r=>r.name.startsWith(location.origin));
    const timing=({name,startTime,responseEnd,transferSize,initiatorType})=>[new URL(name).pathname,Math.round(startTime),Math.round(responseEnd),transferSize,initiatorType];
    const iconGlyphs = new Map();
    for (const element of document.querySelectorAll('body *')) {
      for (const pseudo of ['::before', '::after']) {
        const style = getComputedStyle(element, pseudo);
        if (!/font\s*awesome/i.test(style.fontFamily) || style.content === 'none' || style.display === 'none') continue;
        const codepoints = [...style.content].map(character => character.codePointAt(0))
          .filter(code => code >= 0xe000 && code <= 0xf8ff);
        if (!codepoints.length) continue;
        const key = style.fontFamily + ':' + style.fontWeight;
        if (!iconGlyphs.has(key)) iconGlyphs.set(key, new Set());
        codepoints.forEach(code => iconGlyphs.get(key).add(code));
      }
    }
    const icons = [...iconGlyphs].map(([key, codes]) => [key, [...codes].sort((a,b) => a-b)]);
    const layoutShifts = window.layoutShifts.sort((a,b) => b.value - a.value).slice(0, 6);
    const controls = [...document.querySelectorAll('.eln-filter-option,.eln-price.input-text,#narrow-by-list a,.filter-options a')]
      .map(element=>({
        code:element.getAttribute('attribute-code')??element.closest('[attribute-code]')?.getAttribute('attribute-code')??null,
        disabled:element.matches('.disabled,[disabled]'),
        visible:element.getClientRects().length>0,
        htmlTag:element.tagName,
      }));
    const filterAudit={blocks:document.querySelectorAll('[data-role=eln-filters-content]').length,
      actions:document.querySelectorAll('.eln-layer-clear-all,.filter-actions .filter-clear').length,
      cards:document.querySelectorAll('.product-item-info').length,controls:controls.slice(0,20)};
    const backgroundUrl=element=>{
      const css=getComputedStyle(element).backgroundImage;
      const match=css.match(/^url\(["']?([^)"']+)["']?\)$/);
      if(!match)return null;
      const url=new URL(match[1],location.href);
      return url.origin===location.origin?url.href:null;
    };
    const sliderThumbnails=[...document.querySelectorAll('.thumbnail-slider-wrap')].slice(0,6).map(wrapper=>{
      const dots=[...wrapper.querySelectorAll('.slick-dots button')].map(backgroundUrl).filter(Boolean);
      const slides=[...wrapper.querySelectorAll('.slick-slide [data-background-images]')].map(backgroundUrl).filter(Boolean);
      const pure=[...new Set(dots)].filter(address=>!slides.includes(address));
      return {top:Math.round(wrapper.getBoundingClientRect().top+scrollY),dots:dots.length,slides:slides.length,
        onlyDot:pure.map(address=>{
          const request=resources.find(r=>r.name===address);
          return [new URL(address).pathname,request?.transferSize??0,Math.round(request?.startTime??0)];
        })};
    });
    const route = {
      actions:[...document.body.classList].filter(name=>/^(?:catalog|cms)-[a-z-]+$/.test(name)),
      merged:[...document.head.querySelectorAll('link[rel=stylesheet]')].filter(link=>link.href.includes('/_cache/merged/'))
        .map(link=>[new URL(link.href).origin===location.origin,new URL(link.href).pathname,link.media]),
    };
    const logo = document.querySelector('a.logo img');
    const logoInfo = logo ? {
      homeLink: (() => {
        const target = new URL(logo.closest('a').href);
        return target.origin === location.origin && target.pathname === (location.pathname.startsWith('/en/') ? '/en/' : '/');
      })(),
      inline: logo.currentSrc.startsWith('data:image/svg+xml;base64,'),
      loaded: logo.complete && logo.naturalWidth > 0,
      requests: resources.filter(r=>new URL(r.name).pathname.endsWith('/images/logo.svg')).map(timing),
    } : null;
    const sections = [...document.querySelectorAll('main [data-content-type="row"],main [data-content-type="slider"],main .product.media,main .product-info-main,main .product.info.detailed,main .block.related,main .block.upsell')]
      .map(section => {
        const rect = section.getBoundingClientRect();
        return {
          kind: section.getAttribute('data-content-type') ?? section.className,
          position: Array.prototype.indexOf.call(section.parentElement.children, section) + 1,
          parent: section.parentElement.getAttribute('data-content-type') ?? section.parentElement.className,
          grandparent: section.parentElement.parentElement?.getAttribute('data-content-type')
            ?? section.parentElement.parentElement?.className ?? null,
          appearance: section.getAttribute('data-appearance'),

          top: Math.round(rect.top + scrollY),
          height: Math.round(rect.height),
          children: section.getElementsByTagName('*').length,
          images: section.getElementsByTagName('img').length,
        };
      })
      .filter(section => section.height > 0)
      .sort((a,b) => a.top - b.top)
      .slice(0,20);
    const dom = {viewport:innerHeight,total:document.getElementsByTagName('*').length,sections};
    const imageResources = new Map(resources.filter(resource=>resource.initiatorType==='img')
      .map(resource=>[resource.name,resource]));
    const imageStats = [...document.querySelectorAll('main img')].flatMap(image=>{
      if(!image.currentSrc) return [];
      const url = new URL(image.currentSrc);
      if(url.origin!==location.origin) return [];
      const rect = image.getBoundingClientRect();
      if(rect.width<=0 || rect.height<=0) return [];
      const resource = imageResources.get(image.currentSrc);
      const row = image.closest('.column.main > [data-content-type="row"]');
      return [{
        path:url.pathname, top:Math.round(rect.top + scrollY),
        width:Math.round(rect.width), naturalWidth:image.naturalWidth,
        row:row?Array.prototype.indexOf.call(row.parentElement.children,row)+1:null,
        loading:image.getAttribute('loading'), responsive:!!image.getAttribute('srcset'),
        bytes:resource?.transferSize??0, start:resource?Math.round(resource.startTime):null,
      }];
    });
    const requestedImages = imageStats.filter(image=>image.bytes>0)
      .sort((a,b)=>b.bytes-a.bytes).slice(0,12);
    const offscreenImages = imageStats.filter(image=>image.top > 2 * innerHeight);
    const imageAudit = {height:innerHeight,total:imageStats.length,requestedImages,
      offscreen:{count:offscreenImages.length,bytes:offscreenImages.reduce((sum,image)=>sum+image.bytes,0),
        eager:offscreenImages.filter(image=>image.loading!=='lazy').length},
    };
    return {sliderThumbnails,filterAudit,route,imageAudit,dom,logo:logoInfo,layoutShifts,icons,language:document.documentElement.lang,lcp:window.pagePerf,longTasks:window.longTasks.sort((a,b)=>b[1]-a[1]).slice(0,8),preloads:[...document.querySelectorAll('link[rel=preload][as=image]')].map(e=>[new URL(e.href).pathname,e.media]),images:resources.filter(r=>/\.webp(?:\?|$)/i.test(r.name)).sort((a,b)=>b.transferSize-a.transferSize).slice(0,8).map(timing),
      fonts:resources.filter(r=>/\.(?:woff2?|ttf|otf)(?:\?|$)/i.test(r.name)).sort((a,b)=>b.transferSize-a.transferSize).map(timing),
      fontFaces:[...document.fonts].filter(font=>font.status==='loaded').map(font=>[font.family,font.weight,font.style]),
      styles:resources.filter(r=>/\.css(?:\?|$)/i.test(r.name)).slice(0,5).map(timing),
      navigation:performance.getEntriesByType('navigation').map(r=>[Math.round(r.responseStart),Math.round(r.domContentLoadedEventEnd)])};
  });
  const {sliderThumbnails,filterAudit,route,imageAudit,dom,...timings} = result;
  console.log('::notice::slider-thumbnails '+path+' '+JSON.stringify(sliderThumbnails));
  const gallery=await page.evaluate(()=>{
    const resources=performance.getEntriesByType('resource').map(entry=>[entry,new URL(entry.name)])
      .filter(([,url])=>url.origin===location.origin&&url.pathname.startsWith('/media/catalog/product/'))
      .map(([entry,url])=>({path:url.pathname,start:Math.round(entry.startTime),end:Math.round(entry.responseEnd),
        bytes:entry.transferSize,initiator:entry.initiatorType}));
    const target=[...document.querySelectorAll('.gallery-placeholder img, .fotorama__stage__frame img')]
      .filter(img=>img.currentSrc&&img.getClientRects().length>0).slice(0,8)
      .map(img=>{
        const url=new URL(img.currentSrc);
        return {path:url.origin===location.origin?url.pathname:null,
          width:Math.round(img.getBoundingClientRect().width),naturalWidth:img.naturalWidth,
          active:!!img.closest('.fotorama__active'),priority:img.getAttribute('fetchpriority')};
      });
    return {resources:resources.sort((a,b)=>a.start-b.start).slice(0,12),target,
      total:resources.reduce((sum,resource)=>sum+resource.bytes,0)};
  });
  for(const resource of gallery.resources)resource.format=galleryFormats.get(resource.path)??null;
  console.log('::notice::gallery-audit '+path+' '+JSON.stringify(gallery));
  console.log('::notice::filter-audit '+path+' '+JSON.stringify(filterAudit));
  console.log('::notice::route-audit '+path+' '+JSON.stringify(route));
  console.log('::notice::image-audit '+path+' '+JSON.stringify(imageAudit));
  console.log('::notice::viewport '+path+' '+JSON.stringify(dom));
  console.log('::notice::mobile-trace '+path+' '+JSON.stringify(timings));
  if (['/en/whiteboards/', '/whiteboards/'].includes(path) && !result.logo?.loaded) {
    throw new Error('Whiteboards logo did not render');
  }
 }finally{await browser.close()}
}
