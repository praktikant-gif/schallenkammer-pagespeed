import puppeteer from 'puppeteer-core';
const paths=['/magnetsysteme/topfmagnete/','/ampeln.html','/en/magnetsysteme/topfmagnete/','/catalogsearch/result/?q=Magnet','/magnetfolie-190-roh.html'];
const origin='https://pagespeed.schallenkammer.de', path=paths[Number(process.argv[2])];
if(!path||!process.env.U||!process.env.P) throw Error('Missing input');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U; delete process.env.P;
const url=origin+path;
const warm=await fetch(url,{headers:{authorization},redirect:'error'});
console.log("::notice::warm "+warm.status);
for(let i=0;i<2;i++) {
 const profile=i%2?'desktop':'mobile';
 const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:['--no-sandbox','--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
 try {
  const page=await browser.newPage();
  await page.setRequestInterception(true);
  page.on('request',req=>{
   const u=new URL(req.url());
   if(['data:','blob:','about:'].includes(u.protocol))return req.continue();
   if(u.origin!==origin||(!['GET','HEAD'].includes(req.method()) && !(req.method()==='POST' && /^\/(?:default\/)?checkout\/cart\/add\//.test(u.pathname))))return req.abort();
   return req.continue({headers:{...req.headers(),authorization}});
  });
  await page.setViewport({width:i?1350:412,height:i?850:823,isMobile:!i,deviceScaleFactor:i?1:1.75});
  let js=0,ajax=0;page.on('pageerror',()=>js++);page.on('response',r=>{if(r.status()>=400&&['fetch','xhr'].includes(r.request().resourceType()))ajax++});
  async function visit(target){
    const res=await page.goto(target,{waitUntil:'domcontentloaded'});
    if(res.status()!==200 || new URL(page.url()).origin!==origin)throw Error('Navigation failed');
  }
  await visit(url);
  if(!path.endsWith('.html')){
    const count=()=>page.$$eval('.products.list .product-item-info',items=>items.length);
    const start=await count();
    const hrefs=await page.$$eval('.products.list .product-item-info .product-item-photo',items=>items.map(a=>a.getAttribute('href')));
    const {createHash}=await import('node:crypto');
    const expected = {
      '/en/magnetsysteme/topfmagnete/': '5079dc10c9d832d1b16871e06c4dbeb546face8b5384325b40d14312c2c3c53e',
      '/magnetsysteme/topfmagnete/': 'ad8db808927469561496bbbe3387c4c25f53e6b13d0130f85a9b447cc63dba5a',
      '/catalogsearch/result/?q=Magnet': '8b1ac5ed6821fbc95a5576cec99f189b47f80d9ec7a0dda0a029ed144fd75caf',
    };
    const digest=createHash('sha256').update(JSON.stringify(hrefs)).digest('hex');
    console.log('::notice::card-links '+JSON.stringify([path,profile,hrefs.length,digest]));
    if(expected[path] && expected[path]!==digest)throw Error('Product card links differ from baseline');
    console.log('::notice::P02b card-link baseline matched '+path);
    const labels=await page.$$eval('.products.list .product-item-category',items=>items.map(a=>a.textContent));
    const expectedLabels={"/magnetsysteme/topfmagnete/": "3f4d37cbd59f9135ef7cf56f1ff4f3b662a76b607f44c54a3f4e82b6d9bc7c97", "/en/magnetsysteme/topfmagnete/": "f77d5d12e4f264f922b3320c030a8e9cdcacfb329bfcd4479d013c7aa24bdde2", "/catalogsearch/result/?q=Magnet": "703a89be6d5e02d6804307f3627c74330ccfdadd7de78db465b22fd96fd614d5"};
    if(expectedLabels[path]!==createHash('sha256').update(JSON.stringify(labels)).digest('hex'))throw Error('Category labels differ from baseline');
    console.log('::notice::category-labels '+JSON.stringify([path,profile,labels.length,createHash('sha256').update(JSON.stringify(labels)).digest('hex')]));
    if(!start)throw Error('Empty product list');
    const filters=await page.$$eval('#narrow-by-list a[href],.filter-options a[href]',a=>a.map(e=>e.href));
    const filter=filters.find(s=>new URL(s).origin===origin&&new URL(s).search);
    let filtered=null, reset=null;
    if(filter){
      await visit(filter);filtered=await count();
      await visit(url);reset=await count();
      if(reset!==start)throw Error('Filter reset differs');
    }
    console.log('::notice::catalog '+JSON.stringify({path,profile,start,filtered,reset,js,ajax}));
  }else{
    await page.waitForSelector('.swatch-option',{timeout:20000});
    for(const group of await page.$$('.swatch-attribute')){
      const option=await group.$('.swatch-option:not(.disabled):not(.selected)');
      if(option)await option.evaluate(el=>el.click());
      await new Promise(r=>setTimeout(r,500));
    }
    const variant=await page.evaluate(()=>({
      choices:document.querySelectorAll('.swatch-option.selected').length,
      tier:document.querySelectorAll('.prices-tier tr.item,.price-tier_price .price').length,
      cart:!!document.querySelector('#product-addtocart-button')?.getClientRects().length
    }));
    console.log('::notice::variant '+JSON.stringify({path,profile,variant,js,ajax}));
    if(path==='/ampeln.html'&&variant.cart){
      const added=page.waitForResponse(r=>new URL(r.url()).origin===origin&&r.request().method()==='POST'&&new URL(r.url()).pathname.includes('/checkout/cart/add/'),{timeout:15000});
      await page.click('#product-addtocart-button');
      if(!(await added).ok())throw Error('Add to cart failed');
      await visit(origin+'/checkout/cart/');
      await page.waitForSelector('.cart.item');
      await visit(origin+'/checkout/');
      await page.waitForSelector('#checkout-shipping-method-load,#shipping,[name="shippingAddress.firstname"]',{timeout:25000});
      console.log('::notice::guest checkout loaded '+profile);
    }
  }
 }finally{await browser.close()}
}
