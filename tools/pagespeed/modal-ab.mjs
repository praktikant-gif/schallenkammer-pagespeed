import {readFileSync} from 'node:fs';
import {createHash} from 'node:crypto';
import {parse} from 'acorn';
import {simple} from 'acorn-walk';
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
const sources=[...new Set([...html.matchAll(/<script\b[^>]*\bsrc=["']([^"']+)["']/gi)].map(m=>new URL(m[1],url).href))];
const hits=[];
for(const address of sources){
 if(new URL(address).origin!==origin||!new URL(address).pathname.includes('/_cache/merged/')||!address.endsWith('.js'))continue;
 const source=await get(address);
 if(!source.includes('individual-Request'))continue;
 simple(parse(source,{ecmaVersion:'latest'}),{CallExpression(node){
  if(node.callee.name==='define'&&['categoryModal','js/categoryModal'].includes(node.arguments[0]?.value))hits.push({address,source,node});
 }});
}
if(hits.length!==1)throw Error('Expected exactly one shipped categoryModal, found '+hits.length);
const {address,source,node}=hits[0];
const original=source.slice(node.start,node.end);
if(!['contact-popup-modal','individual-Request','openModal'].every(word=>original.includes(word)))throw Error('Shipped statistician contract differs');
const candidate=readFileSync('category-dialog-candidate.js','utf8').trim().replace(/;$/,'')
 .replace('define(', 'define('+JSON.stringify(node.arguments[0].value)+',');
const patched=source.slice(0,node.start)+candidate+source.slice(node.end);
parse(patched,{ecmaVersion:'latest'});
const sha=s=>createHash('sha256').update(s).digest('hex');
const bodies={control:Buffer.from(source),candidate:Buffer.from(patched)};
console.log('::notice::bundle '+JSON.stringify([path,new URL(address).pathname,sha(source),sha(original),sha(patched),source.length]));
for(let i=0;i<6;i++){
 const variant=(i%2===0)===(Number(process.argv[2])===0)?'control':'candidate';
 const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:['--no-sandbox','--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
 try{
  const page=await browser.newPage();
  let served=0,errors=0;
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
   if(req.url()===address&&req.method()==='GET'){
    served++;
    return req.respond({status:200,contentType:'application/javascript',body:bodies[variant]});
   }
   return req.continue({headers:{...req.headers(),authorization}});
  });
  const result=await lighthouse(url,{onlyCategories:['performance'],logLevel:'silent',port:Number(new URL(browser.wsEndpoint()).port)},profile==='desktop'?desktop:undefined,page);
  const l=result.lhr,a=l.audits;
  await page.waitForSelector('#individual-Request');
  const dialogBefore = await page.$('#contact-popup-modal');
  const wrappedBefore = dialogBefore && await dialogBefore.evaluate(dialog => Boolean(dialog.closest('.modal-popup')));
  const validAudit=Boolean(!l.runtimeError&&l.finalDisplayedUrl===url&&l.categories.performance.score!=null);
  if (!served || errors || !validAudit || !dialogBefore || wrappedBefore !== (variant === 'control')) {
   console.log('::error::Modal AB validation '+JSON.stringify([path,profile,variant,i+1,{served,errors,validAudit,wrappedBefore,errorKinds:[...errorKinds]}]));
   throw Error('Invalid audit or unexpected dialog state');
  }
  for (let attempt = 0; attempt < 2; attempt++) {
   await page.click('#individual-Request');
   await page.waitForSelector('.modal-popup._show #contact-popup-modal', {visible: true});
   await page.click('.modal-popup._show:has(#contact-popup-modal) .action-close');
   await page.waitForSelector('.modal-popup._show #contact-popup-modal', {hidden: true});
  }
  if (errors) throw Error('An error occurred opening or closing the dialog');
  console.log('::notice::Modal AB '+JSON.stringify([path,profile,variant,Math.floor(i/2)+1,Math.round(l.categories.performance.score*100),...['total-blocking-time','largest-contentful-paint','server-response-time'].map(k=>Math.round(a[k].numericValue))]));
 }finally{await browser.close()}
}
