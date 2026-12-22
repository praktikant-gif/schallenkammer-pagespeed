import {createHash} from 'node:crypto';
import {gzipSync} from 'node:zlib';
import {parse} from 'acorn';
import {simple} from 'acorn-walk';
import puppeteer from 'puppeteer-core';
const origin = 'https://pagespeed.schallenkammer.de';
const store = Number(process.argv[2]);
const ordinary = process.argv[3] === 'ordinary';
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
let url=search;
if (!ordinary) {
  const discovery=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:browserArgs});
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
}
const parsed=new URL(url);
if (parsed.origin!==origin || ![prefix+'/catalogsearch/result/',prefix+'/catalogsearch/result/index/'].includes(parsed.pathname)) {
  throw Error('Unexpected filter destination');
}

const htmlResponse=await fetch(url,{headers:{authorization},redirect:'error'});
if (!htmlResponse.ok) throw Error('Filter HTML fetch failed');
const html=await htmlResponse.text();
if (ordinary && /<input\b[^>]*\sname\s*=\s*(?:["'](?:product|[^"']*&[^"']*)["']|product(?=[\s/>]))/i.test(html)) {
  throw Error('Search HTML contains an input that may consume product metadata');
}
const scripts=[...html.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script\s*>/gi)].filter(match=>
  match[1].includes('altnative_text_value') && match[1].includes('product_config_value'));
if (scripts.length!==1) throw Error('Expected one Altimage script');
const originalScript=scripts[0][1];
const maps={};
const nodes=[];
let widget=null;
simple(parse(originalScript,{ecmaVersion:'latest'}),{
  VariableDeclaration(node) {
    if (node.declarations.length!==1) return;
    const declaration=node.declarations[0];
    const key=declaration.id.name;
    if (!['name','sku','color','manufacturer'].includes(key) ||
        !['ObjectExpression','ArrayExpression'].includes(declaration.init?.type)) return;
    if (maps[key]!==undefined) throw Error('Ambiguous Altimage data');
    maps[key]=JSON.parse(originalScript.slice(declaration.init.start,declaration.init.end));
    nodes.push(node);
  },
  CallExpression(node) {
    const callee=node.callee;
    if (callee.type!=='MemberExpression' || callee.property.name!=='each' || callee.object.type!=='CallExpression' ||
      callee.object.arguments[0]?.value!=='.product-items li') return;
    if (widget) throw Error('Ambiguous product image loop');
    widget=node;
  },
});
if (!widget || nodes.length!==4) throw Error('Expected exact Altimage source shape');
const keys=Object.keys(maps.name);
if (!keys.every(id=>/^[0-9]+$/.test(id)) ||
    !['sku','color','manufacturer'].every(name=>JSON.stringify(Object.keys(maps[name]))===JSON.stringify(keys))) {
  throw Error('Existing map ID sets differ');
}
const edits=nodes.map(node=>({
  start:node.declarations[0].init.start,end:node.declarations[0].init.end,text:'[]',
}));
let script=originalScript;
for (const {start,end,text} of edits.sort((a,b)=>b.start-a.start)) script=script.slice(0,start)+text+script.slice(end);
parse(script,{ecmaVersion:'latest'});
const changed=html.replace(scripts[0][0],scripts[0][0].replace(originalScript,()=>script));
if (changed===html) throw Error('Synthetic HTML replacement did not run');

const records=[];
for (let pair=1;pair<=3;pair++) {
  for (const variant of pair%2?['control','candidate']:['candidate','control']) {
    const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:browserArgs});
    try {
      const page=await browser.newPage();
      await page.setViewport({width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1});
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
        if (req.url()===url && req.isNavigationRequest() && req.frame()===page.mainFrame()) {
          intercepts++;
          return req.respond({status:200,contentType:'text/html; charset=utf-8',body:variant==='control'?html:changed});
        }
        return req.continue({headers:{...req.headers(),authorization}});
      });
      const response=await page.goto(url,{waitUntil:'load',timeout:45000});
      if (response.status()!==200 || page.url()!==url) throw Error('Search navigation failed');
      await page.waitForSelector('.product-item-info');
      await new Promise(resolve=>setTimeout(resolve,750));
      const observed=await page.evaluate(()=>{
        const cards=[...document.querySelectorAll('.product-item-info')];
        const consumers=[...document.querySelectorAll('.product-items li')]
          .filter(card=>card.querySelector('input[name="product"]')?.value && card.querySelector('img')?.getAttribute('alt')).length;
        return {consumers,priority:cards[0]?.querySelector('img.product-image-photo')?.fetchPriority,
          cards:cards.map(card=>card.querySelector('.product-item-link')?.getAttribute('href')),
          sources:[...document.querySelectorAll('img')].map(img=>[img.getAttribute('src'),img.getAttribute('alt')]),
        };
      });
      if (intercepts!==1 || errors.length || observed.priority!=='high' || observed.consumers!==0 || observed.cards.length!==(ordinary ? 36 : 20)) {
        throw Error('Storefront assertions failed');
      }
      records.push({pair,variant,cards:observed.cards.length,images:observed.sources.length,
        signature:createHash('sha256').update(JSON.stringify(observed)).digest('hex')});
    } finally {
      await browser.close();
    }
  }
}
if (!records.every(record=>record.signature===records[0].signature)) throw Error('Cards or image alt text differ');
console.log('::notice::PageSpeed Altimage data omission A/B '+JSON.stringify({
  store,ordinary,products:keys.length,htmlBytes:[Buffer.byteLength(html),Buffer.byteLength(changed)],
  gzipBytes:[gzipSync(html).length,gzipSync(changed).length],observations:records.length,
  checkedImages:records[0].images,cards:records[0].cards,
}));
