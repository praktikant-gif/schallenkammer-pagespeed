import {readFileSync} from 'node:fs';
import {createHash} from 'node:crypto';
import {parse} from 'acorn';
import {simple} from 'acorn-walk';
import puppeteer from 'puppeteer-core';
import lighthouse from 'lighthouse';
import desktop from 'lighthouse/core/config/desktop-config.js';

const origin='https://pagespeed.schallenkammer.de';
const path=['/magnetsysteme/topfmagnete/','/en/magnetsysteme/topfmagnete/'][Number(process.argv[2])];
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
try {
const html=await get(url);
const sources=[...new Set([...html.matchAll(/<script\b[^>]*\bsrc=["']([^"']+)["']/gi)].map(m=>new URL(m[1],url).href))];
const hits=[];
for(const address of sources){
 if(new URL(address).origin!==origin||!new URL(address).pathname.includes('/_cache/merged/')||!address.endsWith('.js'))continue;
 const source=await get(address);
 if(!/["']statistician["']/.test(source))continue;
 simple(parse(source,{ecmaVersion:'latest'}),{CallExpression(node){
  if(node.callee.name==='define'&&node.arguments[0]?.value==='statistician')hits.push({address,source,node});
 }});
}
if(hits.length!==1)throw Error('Expected exactly one shipped statistician, found '+hits.length);
const {address,source,node}=hits[0];
const original=source.slice(node.start,node.end);
if(!['localStorage','setItem','getItem','utilize','getUnused','export'].every(word=>original.includes(word)))throw Error('Shipped statistician contract differs');
const candidate=readFileSync('statistician-candidate.js','utf8').trim().replace(/;$/,'');
const matches=[];
function matchDeduplication(fn) {
 const result=fn.body?.body?.[0]?.argument;
 if(fn.params?.length!==1 || fn.params[0].type!=='Identifier' ||
    fn.body.body.length!==1 || result?.type!=='CallExpression' ||
    result.callee.property?.name!=='filter' || result.callee.object?.name!==fn.params[0].name) return;
 const snippet=original.slice(fn.body.start,fn.body.end);
 if(snippet.includes('indexOf')) matches.push(fn);
}
simple(parse(original,{ecmaVersion:'latest'}),{
 FunctionDeclaration:matchDeduplication,FunctionExpression:matchDeduplication,ArrowFunctionExpression:matchDeduplication,
});
if(matches.length!==1)throw Error('Delivered deduplication pattern matched '+matches.length+' times');
const [before]=matches;
const newMatches=[];
simple(parse(candidate,{ecmaVersion:'latest'}),{FunctionDeclaration(node){
 if(node.id.name==='uniq') newMatches.push(node);
}});
if(newMatches.length!==1)throw Error('Missing fixture implementation');
const [after]=newMatches;
const replacement=candidate.slice(after.body.start,after.body.end).replace(/\barr\b/g,before.params[0].name);
const patched=source.slice(0,node.start+before.body.start)+replacement+source.slice(node.start+before.body.end);
parse(patched,{ecmaVersion:'latest'});
const sha=s=>createHash('sha256').update(s).digest('hex');
const bodies={control:Buffer.from(source),candidate:Buffer.from(patched)};
console.log('::notice::bundle '+JSON.stringify([path,new URL(address).pathname,sha(source),sha(original),sha(patched),source.length]));
for(let i=0;i<2;i++){
 const variant=(i%2===0)===(Number(process.argv[2])===0)?'control':'candidate';
 const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:['--no-sandbox','--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
 try{
  const page=await browser.newPage();
  let served=0,errors=0;
  await page.evaluateOnNewDocument(()=>{
   const counters={reads:0,writes:0,chars:0};
   window.pageSpeedAbStorage=counters;
   const get=Storage.prototype.getItem;
   const set=Storage.prototype.setItem;
   Storage.prototype.getItem=function(key){
    if(key==='all'||key==='used')counters.reads++;
    return get.call(this,key);
   };
   Storage.prototype.setItem=function(key,value){
    if(key==='all'||key==='used'){
     counters.writes++;
     counters.chars+=String(value).length;
    }
    return set.call(this,key,value);
   };
  });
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
  const cards=await page.$$eval('.products.list .product-item-info',els=>els.length);
  const urls=await page.$$eval('.products.list .product-item-info .product-item-photo',els=>els.map(e=>e.getAttribute('href')));
  const validAudit=Boolean(!l.runtimeError&&l.finalDisplayedUrl===url&&l.categories.performance.score!=null);
  if(!served||errors||cards!==21||!validAudit){
   console.log('::error::JSAB validation '+JSON.stringify([path,profile,variant,i+1,{served,errors,cards,validAudit,errorKinds:[...errorKinds]}]));
   throw Error('Invalid audit or product cards');
  }
  const counters=await page.evaluate(()=>window.pageSpeedAbStorage);
  console.log('::notice::JSAB storage '+JSON.stringify([path,profile,variant,Math.floor(i/2)+1,counters]));
  console.log('::notice::JSAB '+JSON.stringify([path,profile,variant,Math.floor(i/2)+1,Math.round(l.categories.performance.score*100),...['total-blocking-time','largest-contentful-paint','server-response-time'].map(k=>Math.round(a[k].numericValue)),cards,sha(JSON.stringify(urls))]));
 }finally{await browser.close()}
}

} catch(error) {
 console.log('::error::RequireJS setup '+error.name+' '+String(error.message).replace(/[^a-zA-Z0-9 .:-]/g,' ').slice(0,120));
 process.exitCode=1;
}
