import lighthouse from 'lighthouse';
import desktop from 'lighthouse/core/config/desktop-config.js';
import puppeteer from 'puppeteer-core';
const paths=['/magnetfolie-190-roh.html'];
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
  await page.goto(url,{waitUntil:'domcontentloaded'});
  await page.waitForSelector('.swatch-option');
  const prices=await page.evaluate(()=>{
    const tables=[];
    function walk(node){
      if(!node||typeof node!=='object')return;
      if(node.optionPrices&&typeof node.optionPrices==='object')tables.push(Object.values(node.optionPrices));
      for(const value of Object.values(node))if(value&&typeof value==='object')walk(value);
    }
    for(const script of document.querySelectorAll('script[type="text/x-magento-init"]')){
      try{walk(JSON.parse(script.textContent))}catch{}
    }
    return tables.map(rows=>[rows.length,rows.filter(r=>Number(r.finalPrice?.amount)>0).length,
      rows.filter(r=>r.tierPrices?.some(p=>Number(p.price)>0)).length]);
  });
  const result=[];
  const primary=await page.$('.swatch-attribute');
  for(const option of await primary.$$('.swatch-option')){
    if(await option.evaluate(e=>e.classList.contains('disabled')))continue;
    await option.evaluate(e=>{if(!e.classList.contains('selected'))e.click()});
    for(const group of (await page.$$('.swatch-attribute')).slice(1)){
      const opt=await group.$('.swatch-option:not(.disabled)');
      if(opt)await opt.evaluate(e=>{if(!e.classList.contains('selected'))e.click()});
    }
    await new Promise(r=>setTimeout(r,500));
    result.push(await page.evaluate(()=>({
      selected:document.querySelectorAll('.swatch-option.selected').length,
      prices:[...document.querySelectorAll('.prices-tier .price,.price-tier_price .price')].filter(e=>e.getClientRects().length).length,
      buy:!!document.querySelector('#product-addtocart-button')?.getClientRects().length,
      quote:[...document.querySelectorAll('main button, main a')].some(e=>e.getClientRects().length&&/anfrageliste/i.test(e.innerText)),
    })));
  }
  console.log('::notice::pricing '+JSON.stringify([profile,prices,result]));
 }finally{await browser.close()}
}
