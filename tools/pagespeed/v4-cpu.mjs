import lighthouse from 'lighthouse';
import desktop from 'lighthouse/core/config/desktop-config.js';
import puppeteer from 'puppeteer-core';
const paths=['/magnetfolien/','/magnetsysteme/topfmagnete/','/en/magnetsysteme/topfmagnete/'];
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
  page.on('request',req=>{
   const u=new URL(req.url());
   if(['data:','blob:','about:'].includes(u.protocol))return req.continue();
   if(u.origin!==origin||!['GET','HEAD'].includes(req.method()))return req.abort();
   return req.continue({headers:{...req.headers(),authorization}});
  });
  await page.setViewport({width:i?1350:412,height:i?850:823,isMobile:!i,deviceScaleFactor:i?1:1.75});
  const cdp=await page.createCDPSession();
  await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
  await page.evaluateOnNewDocument(()=>{
    const keys=new Set(['all','used']);
    const stats={reads:0,writes:0,ms:0,chars:0};
    window.pagespeedBundleStats=stats;
    for(const method of ['getItem','setItem']){
      const original=Storage.prototype[method];
      Storage.prototype[method]=function(key,...args){
        if(!keys.has(key))return original.call(this,key,...args);
        const t=performance.now();
        try{return original.call(this,key,...args)}
        finally{
          stats.ms+=performance.now()-t;
          if(method==='getItem')stats.reads++;
          else{stats.writes++;stats.chars+=String(args[0]).length;}
        }
      };
    }
  });
  await cdp.send('Profiler.enable');
  await cdp.send('Profiler.start');
  await page.goto(url,{waitUntil:'domcontentloaded'});
  await new Promise(resolve=>setTimeout(resolve,6500));
  console.log('::notice::storage '+JSON.stringify([path,await page.evaluate(()=>window.pagespeedBundleStats)]));
  const {profile:cpu}=await cdp.send('Profiler.stop');
  const bundles=new Map(),frames=new Map();
  for(const entry of cpu.nodes){
    const frame=entry.callFrame;
    const file=frame.url.match(/\/static\/[^?#]+\/([^/?#]+\.js)$/)?.[1];
    if(!file || !entry.hitCount)continue;
    bundles.set(file,(bundles.get(file)||0)+entry.hitCount);
    const fn=/^[\w.$<> -]{1,60}$/.test(frame.functionName)?frame.functionName:'anonymous';
    const key=file+' '+fn;
    frames.set(key,(frames.get(key)||0)+entry.hitCount);
  }
  const top=m=>[...m].sort((a,b)=>b[1]-a[1]).slice(0,8);
  console.log('::notice::CPU '+JSON.stringify([path,top(bundles),top(frames)]));
 }finally{await browser.close()}
}
