import {readFileSync} from 'node:fs';
import {parse} from 'acorn';
import puppeteer from 'puppeteer-core';
import lighthouse from 'lighthouse';
import desktop from 'lighthouse/core/config/desktop-config.js';

const origin='https://pagespeed.schallenkammer.de';
const path=['/magnetfolie-190-roh.html','/en/traffic-lights.html'][Number(process.argv[2])];
const profile=process.argv[3];
if(!path||!['mobile','desktop'].includes(profile)||!process.env.U||!process.env.P)throw Error('Missing input');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U; delete process.env.P;
const url=origin+path;
async function get(address){
 if(new URL(address).origin!==origin)throw Error('Unexpected origin');
 const response=await fetch(address,{headers:{authorization},redirect:'error'});
 if(!response.ok)throw Error('HTTP '+response.status);
 return response.text();
}
const html=await get(url);
const triggerConfig = /data-mage-init=(['"])\{\s*"categoryModal"\s*:\s*\{\s*\}\s*\}\1/g;
const configCount = [...html.matchAll(triggerConfig)].length;
if (configCount < 1) {
 console.log('::error::Modal AB cannot identify the original categoryModal initialization');
 throw Error('Missing categoryModal initializer');
}
const candidate = readFileSync('category-dialog-candidate.js', 'utf8');
parse(candidate, {ecmaVersion: 'latest'});
const bodies = {control: html, candidate: html.replace(triggerConfig, '')};
for(let i=0;i<6;i++){
 const variant=(i%2===0)===(Number(process.argv[2])===0)?'control':'candidate';
 const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:['--no-sandbox','--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
 let stage = 'browser';
 try{
  const page=await browser.newPage();
  let served=0,errors=0;
  if (variant === 'candidate') {
   const install = '(function (define) {' + candidate + '\n})(function (deps, factory) {'
     + 'document.addEventListener("DOMContentLoaded", function () { window.require(deps, factory); }, {once: true}); });';
   await page.evaluateOnNewDocument(install);
  }

  const errorKinds=new Map();
  page.on('pageerror',error=>{
   errors++;
   const message=String(error.message);
   const detail=message.match(/^(?:Cannot read properties of (?:undefined|null) \(reading '[a-zA-Z0-9_$-]+'\)|[a-zA-Z0-9_$-]+ is not (?:defined|a function)|Illegal invocation|Unexpected token|Invalid or unexpected token|Script error)/)?.[0]??'other';
   const file=String(error.stack).match(/\/static\/[^\s():]+\/([a-zA-Z0-9_.-]+\.js)(?=:)/)?.[1]??null;
   const key=JSON.stringify([error.name,detail,file]);
   errorKinds.set(key,(errorKinds.get(key)??0)+1);
  });
  await page.setRequestInterception(true);
  page.on('request',req=>{
   const u=new URL(req.url());
   if(['data:','blob:','about:'].includes(u.protocol))return req.continue();
   if(u.origin!==origin||!['GET','HEAD'].includes(req.method()))return req.abort();
   if(req.isNavigationRequest() && req.url()===url && req.method()==='GET'){
    served++;
    return req.respond({status:200,contentType:'text/html; charset=utf-8',body:bodies[variant]});
   }
   return req.continue({headers:{...req.headers(),authorization}});
  });
  stage = 'lighthouse';
  const result=await lighthouse(url,{onlyCategories:['performance'],logLevel:'silent',port:Number(new URL(browser.wsEndpoint()).port)},profile==='desktop'?desktop:undefined,page);
  const l=result.lhr,a=l.audits;
  stage = 'individual request locator';
  await page.waitForSelector('#individual-Request', {timeout: 8000});
  const dialogBefore = await page.$('#contact-popup-modal');
  const wrappedBefore = dialogBefore && await dialogBefore.evaluate(dialog => Boolean(dialog.closest('.modal-popup')));
  const validAudit=Boolean(!l.runtimeError&&l.finalDisplayedUrl===url&&l.categories.performance.score!=null);
  if (!served || errors || !validAudit || !dialogBefore || wrappedBefore !== (variant === 'control')) {
   console.log('::error::Modal AB validation '+JSON.stringify([path,profile,variant,i+1,{served,errors,validAudit,wrappedBefore,errorKinds:[...errorKinds]}]));
   throw Error('Invalid audit or unexpected dialog state');
  }
  for (let attempt = 0; attempt < 2; attempt++) {
   stage = 'visible request trigger';
   const trigger = await page.waitForSelector('#individual-Request', {visible: true, timeout: 8000});
   await trigger.evaluate(element => element.scrollIntoView({block: 'center', behavior: 'instant'}));
   await trigger.click();
   stage = 'visible contact content';
   await page.waitForSelector('.modal-popup._show #contact-popup-modal', {visible: true, timeout: 8000});
   stage = 'contact close action';
   if (attempt === 0) {
    await page.keyboard.press('Escape');
   } else {
    const closer = await page.waitForSelector('.modal-popup._show:has(#contact-popup-modal) .action-close',
     {visible: true, timeout: 8000});
    await closer.click();
   }
   stage = 'contact closed';
   await page.waitForSelector('.modal-popup._show #contact-popup-modal', {hidden: true, timeout: 8000});
  }
  if (errors) {
   stage = 'interaction script errors';
   console.log('::error::Modal AB interaction errors '+JSON.stringify([path,profile,variant,[...errorKinds]]));
   throw Error('An error occurred opening or closing the dialog');
  }
  console.log('::notice::Modal AB '+JSON.stringify([path,profile,variant,Math.floor(i/2)+1,Math.round(l.categories.performance.score*100),...['total-blocking-time','largest-contentful-paint','server-response-time'].map(k=>Math.round(a[k].numericValue))]));
 } catch (error) {
  const errorType = ['TimeoutError', 'ProtocolError', 'Error'].includes(error.name) ? error.name : 'unknown';
  console.log('::error::Modal AB interrupted '+JSON.stringify({path, profile, variant, stage, errorType}));
  throw error;
 } finally {
  await browser.close();
 }
}
