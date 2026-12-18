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
const variant='/media/pagespeed-search-graviflex-cb53a3d6caccb35f.webp';
const sha=bytes=>createHash('sha256').update(bytes).digest('hex');
assert.ok(process.env.U && process.env.P);
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;

const originalResponse=await fetch(url,{headers:{authorization},redirect:'error'});
assert.equal(originalResponse.status,200);
const html=await originalResponse.text();
const firstProduct=/<img\b[^>]*\sclass=(?:"[^"]*\bproduct-image-photo\b[^"]*"|'[^']*\bproduct-image-photo\b[^']*')[^>]*>/i;
const first=html.match(firstProduct);
assert.ok(first);
assert.doesNotMatch(first[0],/\ssrcset\s*=/i);
assert.match(first[0],/\sfetchpriority=(["'])high\1/i);
const src=first[0].match(/\ssrc=(["'])([^"']+)\1/i)?.[2];
assert.ok(src);
const asset=new URL(src,origin);
assert.equal(asset.origin,origin);
assert.ok(asset.pathname.startsWith('/media/catalog/product/'));
assert.equal(asset.pathname.split('/').pop(),expected);
assert.equal(asset.search,'');
const preceding=html.slice(0,first.index).toLowerCase();
assert.ok(preceding.lastIndexOf('<picture')<=preceding.lastIndexOf('</picture>'));
const picture='<picture data-pagespeed-search-webp="1" style="display:contents"><source type="image/webp" srcset="'+variant+'">'+first[0]+'</picture>';
const candidate=html.replace(firstProduct,()=>picture);
const srcResponse=await fetch(asset,{headers:{authorization},redirect:'error'});
assert.equal(srcResponse.status,200);
assert.match(srcResponse.headers.get('content-type'),/^image\/png/);
const original=Buffer.from(await srcResponse.arrayBuffer());
assert.equal(sha(original),'e89683d1f5b8479bfdb0ee49420f9e212ec2510e744affcafaff078d00ff188b');

const directory=await mkdtemp(join(tmpdir(),'pagespeed-search-webp-'));
const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:[
  '--no-sandbox','--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1',
]});
async function observe(markup,webp,profile) {
  const context=await browser.createBrowserContext();
  try {
    const page=await context.newPage();
    await page.setViewport(profile==='mobile'?{width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1.75}:
      {width:1350,height:900,deviceScaleFactor:1});
    await page.setRequestInterception(true);
    let pngCount=0,webpCount=0;
    page.on('request',req=>{
      const target=new URL(req.url());
      if (['about:','blob:','data:'].includes(target.protocol)) return req.continue();
      if (target.origin!==origin||!['GET','HEAD'].includes(req.method())) return req.abort();
      if (req.isNavigationRequest()&&req.frame()===page.mainFrame()&&req.url()===url)
        return req.respond({status:200,contentType:'text/html; charset=utf-8',body:markup});
      if (target.href===asset.href) {
        pngCount++;
        return req.respond({status:200,contentType:'image/png',body:original});
      }
      if (target.pathname===variant&&webp) {
        webpCount++;
        return req.respond({status:200,contentType:'image/webp',body:webp});
      }
      return req.continue({headers:{...req.headers(),authorization}});
    });
    const response=await page.goto(url,{waitUntil:'load',timeout:60000});
    assert.equal(response.status(),200);
    const data=await page.$$eval('.product-item-info img.product-image-photo',images=>{
      const image=images[0];
      if (!image?.complete||!image.naturalWidth) return null;
      const canvas=document.createElement('canvas');
      [canvas.width,canvas.height]=[image.naturalWidth,image.naturalHeight];
      const ctx=canvas.getContext('2d');
      ctx.drawImage(image,0,0);
      const box=image.getBoundingClientRect();
      return {x:box.x,y:box.y,width:box.width,height:box.height,
        pixels:canvas.toDataURL(),source:image.currentSrc,priority:image.getAttribute('fetchpriority'),
        cards:images.map(img=>[img.getAttribute('src'),img.alt,img.closest('a')?.href]),
      };
    });
    assert.ok(data&&data.cards.length===36);
    assert.equal(data.priority,'high');
    assert.equal(data.source,webp?origin+variant:asset.href);
    assert.equal(pngCount,webp?0:1);
    assert.equal(webpCount,webp?1:0);
    delete data.source;
    return data;
  } finally {await context.close();}
}

try {
  const png=join(directory,'original.png'),webp=join(directory,'candidate.webp');
  await writeFile(png,original);
  execFileSync('python',['webp-lossless.py',png,webp]);
  const converted=await readFile(webp);
  assert.equal(sha(converted),'cb53a3d6caccb35ff4570ab418ee2e8c3c357ae772ce774d7e5b0301c9d3e30d');
  for (const profile of ['mobile','desktop']) {
    const control=await observe(html,null,profile);
    const test=await observe(candidate,converted,profile);
    assert.deepEqual(test,control);
    console.log('::notice::PageSpeed picture parity '+JSON.stringify({profile,cards:test.cards.length,
      width:test.width,height:test.height,before:original.length,after:converted.length,pngRequests:0,webpRequests:1}));
  }
} catch (error) {
  console.log('::error::Search picture parity '+error.name+' '+(error.code??''));
  process.exitCode=1;
} finally {
  await browser.close();
  await rm(directory,{force:true,recursive:true});
}
