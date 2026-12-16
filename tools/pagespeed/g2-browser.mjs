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
console.log('::notice::page media '+JSON.stringify([warm.status,...(await warm.clone().text()).matchAll(/Glass_board_Premium_2(?:-pagespeed-1600)?\.webp/g)].map((v,i)=>i?v[0]:v).slice(0,20)));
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
  await page.goto(url,{waitUntil:'domcontentloaded'});
  const selector='[data-background-images*="Glass_board_Premium_2"]';
  await page.waitForSelector(selector,{timeout:15000});
  console.log('::notice::background '+await page.$eval(selector,el=>getComputedStyle(el).backgroundImage.match(/Glass_board_Premium_2[a-z0-9.-]*\.webp/i)?.[0]??'none'));
  await page.$eval(selector,el=>el.scrollIntoView());
  const state=await page.waitForFunction(sel=>{
    const el=document.querySelector(sel);
    const bg=getComputedStyle(el).backgroundImage;
    const entries=performance.getEntriesByType('resource').filter(r=>r.name.includes('Glass_board_Premium_2'));
    const img=entries.find(r=>r.name.includes('pagespeed-1600')&&r.decodedBodySize>0);
    return bg.includes('pagespeed-1600')&&img&&{bytes:img.encodedBodySize,original:entries.some(r=>r.name.endsWith('Premium_2.webp')),width:el.offsetWidth,height:el.offsetHeight};
  },{timeout:15000},selector);
  console.log('::notice::G2 '+profile+' '+JSON.stringify(await state.jsonValue()));
 }finally{await browser.close()}
}
