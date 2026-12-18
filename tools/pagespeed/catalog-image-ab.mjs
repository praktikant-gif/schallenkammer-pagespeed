import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';
import {createHash} from 'node:crypto';
import {mkdtemp,readFile,rm,writeFile} from 'node:fs/promises';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
import puppeteer from 'puppeteer-core';

const origin='https://pagespeed.schallenkammer.de';
const url=origin+'/en/catalogsearch/result/?q=Magnet';
const expected='graviflex-magnetsystem-mit-gummimantel-beidseitig-haftend-39147xxgp_1.png';
assert.ok(process.env.U && process.env.P);
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:[
  '--no-sandbox','--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1',
]});
const directory=await mkdtemp(join(tmpdir(),'pagespeed-catalog-image-'));
let asset;
async function setup(context, replacement) {
  const page=await context.newPage();
  await page.setViewport({width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1.75});
  await page.setRequestInterception(true);
  page.on('request',req=>{
    const target=new URL(req.url());
    if (['about:','blob:','data:'].includes(target.protocol)) return req.continue();
    if (target.origin!==origin || !['GET','HEAD'].includes(req.method())) return req.abort();
    if (replacement && req.url()===asset) {
      return req.respond({status:200,contentType:replacement.type,body:replacement.body});
    }
    return req.continue({headers:{...req.headers(),authorization}});
  });
  const cdp=await page.createCDPSession();
  await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
  await cdp.send('Network.setCacheDisabled',{cacheDisabled:true});
  await page.evaluateOnNewDocument(()=>{
    window.catalogImageLcp=[];
    new PerformanceObserver(list=>{
      for(const entry of list.getEntries()) window.catalogImageLcp.push([entry.url,entry.startTime]);
    }).observe({type:'largest-contentful-paint',buffered:true});
  });
  return page;
}

try {
  const discovery=await browser.createBrowserContext();
  try {
    const page=await setup(discovery,null);
    const response=await page.goto(url,{waitUntil:'domcontentloaded'});
    assert.equal(response.status(),200);
    assert.equal(page.url(),url);
    asset=await page.$$eval('.product-item-info img.product-image-photo',(images,basename)=>
      images.slice(0,2).map(image=>image.currentSrc||image.src)
        .find(source=>new URL(source).pathname.split('/').pop()===basename),expected);
  } finally {await discovery.close();}
  assert.ok(asset);
  const target=new URL(asset);
  assert.equal(target.origin,origin);
  assert.ok(target.pathname.startsWith('/media/catalog/product/'));
  const response=await fetch(asset,{headers:{authorization},redirect:'error'});
  assert.equal(response.status,200);
  assert.match(response.headers.get('content-type'),/^image\/png/);
  const before=Buffer.from(await response.arrayBuffer());
  const png=join(directory,'original.png'), webp=join(directory,'candidate.webp');
  await writeFile(png,before);
  const dimensions=execFileSync('python',['webp-lossless.py',png,webp],{encoding:'utf8'}).trim().split(' ').map(Number);
  const after=await readFile(webp);
  console.log('::notice::PageSpeed lossless image '+JSON.stringify({file:expected,dimensions,
    originalHash:createHash('sha256').update(before).digest('hex'),
    candidateHash:createHash('sha256').update(after).digest('hex')}));
  for (const [type,body] of [['image/png',before],['image/webp',after]]) {
    const context=await browser.createBrowserContext();
    try {
      const page=await setup(context,{type,body});
      const response=await page.goto(url,{waitUntil:'load'});
      assert.equal(response.status(),200);
      const data=await page.$$eval('.product-item-info img.product-image-photo',(images,source)=>{
        const image=images.slice(0,2).find(img=>(img.currentSrc||img.src)===source);
        if (!image?.complete || !image.naturalWidth) return null;
        const canvas=document.createElement('canvas');
        [canvas.width,canvas.height]=[image.naturalWidth,image.naturalHeight];
        const ctx=canvas.getContext('2d');
        ctx.drawImage(image,0,0);
        const box=image.getBoundingClientRect();
        return {width:box.width,height:box.height,alt:image.alt,
          href:image.closest('a')?.href??null,pixel:canvas.toDataURL(),cards:images.length};
      },asset);
      if (!data) throw Error('Image did not render');
      if (type==='image/png') globalThis.control=data;
      else assert.deepEqual(data,globalThis.control);
      console.log('::notice::PageSpeed lossless browser parity '+JSON.stringify({type,
        cards:data.cards,width:data.width,height:data.height}));
    } finally {await context.close();}
  }
} catch (error) {
  console.log('::error::Lossless catalogue image '+error.name);
  process.exitCode=1;
} finally {
  await browser.close();
  await rm(directory,{force:true,recursive:true});
}
