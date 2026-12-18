import {createHash} from 'node:crypto';
import {gzipSync} from 'node:zlib';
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
const url=search;
const htmlResponse=await fetch(url,{headers:{authorization},redirect:'error'});
if (!htmlResponse.ok) throw Error('Search HTML fetch failed');
const html=await htmlResponse.text();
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
const names=['name','sku','color','manufacturer'];
const packed=Object.fromEntries(keys.map(id=>[id,names.map(name=>maps[name][id])]));
const expand=JSON.parse(JSON.stringify(packed));
for(const [index,name] of names.entries()){
  if(JSON.stringify(Object.fromEntries(keys.map(id=>[id,expand[id][index]])))!==JSON.stringify(maps[name])) {
    throw Error('Packed metadata is not identical');
  }
}
const loop=originalScript.slice(widget.start,widget.end);
const method=`$('.product-items li').each(function () {
  var id = $('input[name="product"]', this).val();
  var $images = $('img', this);
  if (!$images.attr('alt') || !Object.prototype.hasOwnProperty.call(productAltData, id)) {
    return;
  }
  var altText = product_config_value;
  var codes = ['{product_name}','{product_sku}','{color}','{manufacturer}','{category_name}','{parent_category_name}'];
  var details = productAltData[id].concat([category_name, parent_category_name]);
  for (var index = 0; index < codes.length; index++) {
    altText = altText.replace(codes[index], details[index]);
  }
  $images.attr('alt', altText);
})`;
if (!loop.includes('key==id') || !loop.includes('product_config_value') || !loop.includes('name[key],sku[key]')) {
  throw Error('Unexpected image widget semantics');
}
const edits=nodes.map((node,index)=>({
  start:node.start,end:node.end,text:index===0?'var productAltData='+JSON.stringify(packed).replaceAll('<','\\u003c')+';':'',
}));
edits.push({start:widget.start,end:widget.end,text:method});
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
      if (intercepts!==1 || errors.length || observed.priority!=='high' || observed.cards.length!==36) {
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
console.log('::notice::PageSpeed Altimage packed A/B '+JSON.stringify({
  store,products:keys.length,htmlBytes:[Buffer.byteLength(html),Buffer.byteLength(changed)],
  gzipBytes:[gzipSync(html).length,gzipSync(changed).length],observations:records.length,
  checkedImages:records[0].images,cards:records[0].cards,
}));
