import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
import {parse} from 'acorn';
import {simple} from 'acorn-walk';
import puppeteer from 'puppeteer-core';
const origin = 'https://pagespeed.schallenkammer.de';
const store = Number(process.argv[2]);
if (![0,1].includes(store) || !process.env.U || !process.env.P) throw Error('Missing input');
const authorization = 'Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const browserArgs = ['--no-sandbox','--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'];
async function restrict(page) {
  await page.setRequestInterception(true);
  page.on('request',req=>{
    const url=new URL(req.url());
    if (['about:','blob:','data:'].includes(url.protocol)) return req.continue();
    if (url.origin!==origin || !['GET','HEAD'].includes(req.method())) return req.abort();
    return req.continue({headers:{...req.headers(),authorization}});
  });
}
const prefix=store===0 ? '' : '/en';
const search=origin+prefix+'/catalogsearch/result/?q=Magnet';
const discovery=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:browserArgs});
let url;
try {
  const page=await discovery.newPage();
  await restrict(page);
  const response=await page.goto(search,{waitUntil:'domcontentloaded'});
  if (response.status()!==200 || page.url()!==search) throw Error('Search preflight');
  url=await page.$$eval('#narrow-by-list a[href],.filter-options a[href]',anchors=>anchors.map(anchor=>new URL(anchor.href))
    .find(url=>url.origin===location.origin && ['/catalogsearch/result/','/en/catalogsearch/result/','/catalogsearch/result/index/','/en/catalogsearch/result/index/'].includes(url.pathname) &&
      url.searchParams.get('q')==='Magnet' && /^[0-9]+$/.test(url.searchParams.get('cat') ?? ''))?.href ?? null);
} finally {
  await discovery.close();
}
if (!url) throw Error('Missing rendered category filter');
const parsed=new URL(url);
if (parsed.origin!==origin || ![prefix+'/catalogsearch/result/',prefix+'/catalogsearch/result/index/'].includes(parsed.pathname)) {
  throw Error('Unexpected filter destination');
}
const path=parsed.pathname+parsed.search;

const htmlResponse=await fetch(url,{headers:{authorization},redirect:'error'});
assert.ok(htmlResponse.ok,'Filtered HTML fetch failed');
const html=await htmlResponse.text();
const bundles=[...html.matchAll(/<script\b[^>]*\bsrc=["']([^"']+\/_cache\/merged\/[a-f0-9]+\.min\.js)["'][^>]*>/gi)]
  .map(match=>new URL(match[1],origin)).filter(address=>address.origin===origin);
assert.equal(bundles.length,1,'Expected one same-origin merged script');
const asset=bundles[0].href;
const originalResponse=await fetch(asset,{headers:{authorization},redirect:'error'});
assert.ok(originalResponse.ok,'Merged script fetch failed');
const original=await originalResponse.text();
const paths=new Set(['Magento_Swatches/js/swatch-renderer.js','Econsor_UpdateChildAttributes/js/swatch-renderer/productid-provider-mixin.js']);
const spans=[];
simple(parse(original,{ecmaVersion:'latest'}),{Property(node){
  const key=node.key.value??node.key.name;
  if (!node.computed && paths.has(key) && typeof node.value.value==='string') spans.push({key,node:node.value});
}});
assert.equal(new Set(spans.map(span=>span.key)).size,2,'Need both swatch modules');
assert.equal(spans.length,2,'Expected one copy of each swatch module');
function reduceAllocations(activeSource) {
  let source=activeSource;
  for (const [expression,count] of [['item.label',2],['optionConfig[id].value',1],['this.label',1]]) {
    const expected="$('<i></i>').text("+expression+").html()";
    assert.equal(source.split(expected).length-1,count,'Unexpected HTML encoder source');
    source=source.replaceAll(expected,'encodeSwatchText('+expression+')');
  }
  const ast=parse(source,{ecmaVersion:'latest'});
  const declaration=ast.body.find(statement=>statement.type==='ExpressionStatement' && statement.expression.callee?.name==='define');
  const body=declaration?.expression.arguments.at(-1)?.body;
  assert.equal(body?.type,'BlockStatement','Expected AMD factory block');
  const directive=body.body.find(statement=>statement.directive==='use strict');
  const after=directive?.end??body.start+1;
  return source.slice(0,after)+
    "\nvar swatchTextElement = document.createElement('i');\n"+
    "function encodeSwatchText(value) { swatchTextElement.textContent = value == null ? '' : value; return swatchTextElement.innerHTML; }\n"+
    source.slice(after);
}
let changed=original;
for (const {node} of spans.sort((a,b)=>b.node.start-a.node.start)) {
  changed=changed.slice(0,node.start)+JSON.stringify(reduceAllocations(node.value))+changed.slice(node.end);
}
parse(changed,{ecmaVersion:'latest'});
const records=[];
for (let pair=1;pair<=3;pair++) {
  for (const variant of pair%2?['control','candidate']:['candidate','control']) {
    const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:browserArgs});
    try {
      const page=await browser.newPage();
      await page.setViewport({width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1.75});
      const cdp=await page.createCDPSession();
      await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
      const errors=[];
      page.on('pageerror',error=>errors.push(error.name));
      let intercepts=0;
      await page.setRequestInterception(true);
      page.on('request',req=>{
        const address=new URL(req.url());
        if (['about:','blob:','data:'].includes(address.protocol)) return req.continue();
        if (address.origin!==origin || !['GET','HEAD'].includes(req.method())) return req.abort();
        if (req.url()===asset && req.method()==='GET') {
          intercepts++;
          return req.respond({status:200,contentType:'application/javascript; charset=utf-8',body:variant==='control'?original:changed});
        }
        return req.continue({headers:{...req.headers(),authorization}});
      });
      await page.evaluateOnNewDocument(()=>{
        window.tasks=[];
        new PerformanceObserver(entries=>{
          for(const task of entries.getEntries()) window.tasks.push(task.duration);
        }).observe({type:'longtask',buffered:true});
      });
      const response=await page.goto(url,{waitUntil:'domcontentloaded',timeout:45000});
      assert.equal(response.status(),200);
      assert.equal(page.url(),url);
      await page.waitForFunction(()=>document.querySelector('.swatch-option'));
      const observed=await page.evaluate(()=>{
        const context=window.requirejs.s.contexts._;
        const $=context.defined.jquery;
        const input=['',null,undefined,0,false,12.25,'<>&"\\\u00a0ä','orange','&amp;','rgb(1,2,3)'];
        const reusable=document.createElement('i');
        const textParity=input.every(value=>{
          reusable.textContent=value==null?'':value;
          return reusable.innerHTML===$('<i></i>').text(value).html();
        });
        const cards=[...document.querySelectorAll('.product-item-info')].map(card=>[
          card.querySelector('.product-item-link')?.getAttribute('href'),
          card.querySelector('.product-item-link')?.innerText,
          card.querySelector('.product-item-category')?.innerText,
          card.querySelector('.price-box')?.innerText??'',
          [...card.querySelectorAll('.swatch-option')].map(option=>option.outerHTML),
        ]);
        return {textParity,cards,options:cards.reduce((sum,c)=>sum+c[4].length,0),
          priority:document.querySelector('.product-item-info img.product-image-photo')?.fetchPriority,
          tasks:window.tasks.reduce((sum,duration)=>sum+Math.max(0,duration-50),0)};
      });
      assert.ok(intercepts===1 && observed.textParity && observed.cards.length===20 &&
        observed.options && observed.priority==='high' && !errors.length,'Storefront fixture failed');
      records.push({pair,variant,cards:observed.cards.length,options:observed.options,excessMs:Math.round(observed.tasks),
        signature:createHash('sha256').update(JSON.stringify(observed.cards)).digest('hex')});
    } finally {
      await browser.close();
    }
  }
}
assert.ok(records.every(row=>row.signature===records[0].signature),'Swatch or product markup differs');
console.log('::notice::PageSpeed swatch text A/B '+JSON.stringify({
  store,records:records.map(({signature,...row})=>row),
}));
