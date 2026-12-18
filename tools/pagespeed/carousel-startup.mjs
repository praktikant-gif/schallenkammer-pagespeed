import puppeteer from 'puppeteer-core';

const origin='https://pagespeed.schallenkammer.de';
const store=process.argv[2];
if (!['de','en'].includes(store)||!process.env.U||!process.env.P) throw Error('Missing input');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:[
  '--no-sandbox','--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1',
]});
const targets=store==='de'?['/','/magnetfolien/','/whiteboards/glassboards/']:
  ['/en/','/en/magnetfolien/','/en/whiteboards/glassboards/'];
try {
  for (const [index,path] of targets.entries()) {
    const page=await browser.newPage();
    try {
      await page.setViewport({width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1.75});
      await page.setRequestInterception(true);
      page.on('request',req=>{
        const url=new URL(req.url());
        if (['about:','blob:','data:'].includes(url.protocol)) return req.continue();
        if (url.origin!==origin||!['GET','HEAD'].includes(req.method())) return req.abort();
        return req.continue({headers:{...req.headers(),authorization}});
      });
      const cdp=await page.createCDPSession();
      await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
      await page.evaluateOnNewDocument(()=>{
        const firstSeen=new WeakMap();
        window.initializedSliders=firstSeen;
        const observer=new MutationObserver(records=>{
          for (const mutation of records) {
            const element=mutation.target;
            if (element.classList?.contains('slick-initialized')&&!firstSeen.has(element)) {
              firstSeen.set(element,Math.round(performance.now()));
            }
          }
        });
        observer.observe(document,{subtree:true,attributes:true,attributeFilter:['class']});
      });
      const response=await page.goto(origin+path,{waitUntil:'load',timeout:60000});
      if (response.status()!==200||page.url()!==origin+path) throw Error('Unexpected storefront response');
      await page.waitForSelector('.page-wrapper');
      await new Promise(resolve=>setTimeout(resolve,1500));
      const data=await page.evaluate(()=>{
        const firstSeen=window.initializedSliders;
        const sliders=[...document.querySelectorAll('.slick-initialized')].map(element=>{
          const box=element.getBoundingClientRect();
          return {firstSeen:firstSeen.get(element)??null,top:Math.round(box.top),height:Math.round(box.height),
            visible:box.bottom>0&&box.top<innerHeight&&box.height>0,
            slides:element.slick?.slideCount??null,clones:element.querySelectorAll('.slick-cloned').length,
            auto:element.slick?.options?.autoplay??null,type:element.closest('[data-content-type]')?.getAttribute('data-content-type')??null};
        });
        return {screen:innerHeight,sliders};
      });
      console.log('::notice::PageSpeed carousel startup '+JSON.stringify({store,index,...data}));
    } catch (error) {
      console.log('::error::Carousel startup '+store+'/'+index+' '+error.name);
      process.exitCode=1;
    } finally {await page.close();}
  }
} finally {await browser.close();}
