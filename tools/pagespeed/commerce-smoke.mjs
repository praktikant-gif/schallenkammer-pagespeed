import assert from 'node:assert/strict';
import puppeteer from 'puppeteer-core';

const origin='https://pagespeed.schallenkammer.de';
const store=process.argv[2], profile=process.argv[3];
assert.ok(['de','en'].includes(store)&&['mobile','desktop'].includes(profile)&&process.env.U&&process.env.P);
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U; delete process.env.P;
const en=store==='en', mobile=profile==='mobile', prefix=en?'/en':'';
const browser=await puppeteer.launch({
  executablePath:'/usr/bin/google-chrome',
  args:['--no-sandbox','--disable-background-networking',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
});
let part='initialization', allowCart=false;
try{
  const page=await browser.newPage();
  await page.setViewport({width:mobile?412:1350,height:823,deviceScaleFactor:1,isMobile:mobile,hasTouch:mobile});
  await page.setRequestInterception(true);
  page.on('request',req=>{
    const url=new URL(req.url());
    if(['about:','blob:','data:'].includes(url.protocol))return req.continue();
    if(url.origin!==origin)return req.abort();
    const cart=allowCart&&req.method()==='POST'&&/^\/(?:en\/|default\/)?checkout\/cart\/add\//.test(url.pathname);
    if(!['GET','HEAD'].includes(req.method())&&!cart)return req.abort();
    return req.continue({headers:{...req.headers(),authorization}});
  });
  async function visit(path){
    assert.ok(path.startsWith('/')&&!path.startsWith('//'));
    const res=await page.goto(origin+path,{waitUntil:'domcontentloaded'});
    assert.equal(res.status(),200);
    assert.equal(new URL(page.url()).origin,origin);
    assert.equal(await page.$eval('html',e=>e.lang.toLowerCase().split('-')[0]),store);
  }
  async function chooseVariant(){
    await page.waitForSelector('.swatch-option:not(.disabled)',{timeout:20000});
    const groups=await page.$$('.swatch-attribute');
    assert.ok(groups.length>0,'Expected variant groups');
    for(const group of groups){
      const option=await group.$('.swatch-option:not(.disabled):not(.selected)');
      if(option) await option.click();
    }
    await page.waitForFunction(()=>document.querySelectorAll('.swatch-option.selected').length>0);
  }
  part='category and filter';
  const category=prefix+'/magnetsysteme/topfmagnete/';
  await visit(category);
  const cardSelector='.products.list .product-item-info';
  await page.waitForSelector(cardSelector);
  const initial=await page.$$eval(cardSelector,cards=>cards.length);
  assert.ok(initial>0);
  const filter=await page.$$eval('#narrow-by-list a[href],.filter-options a[href]',links=>links
    .map(a=>new URL(a.href)).find(address=>address.origin===location.origin&&address.search&&
     address.pathname===location.pathname)?.href??null);
  if(filter){
    const address=new URL(filter);
    await visit(address.pathname+address.search);
    assert.equal(new URL(page.url()).search,address.search);
    assert.ok(await page.$$eval(cardSelector,cards=>cards.length)<=initial);
    await visit(category);
    assert.equal(await page.$$eval(cardSelector,cards=>cards.length),initial);
  }
  console.log('::notice::Commerce category '+JSON.stringify([store,profile,initial,!!filter]));

  part='search filter and reset';
  const search=prefix+'/catalogsearch/result/?q=Magnet';
  await visit(search);
  await page.waitForSelector(cardSelector);
  const links=()=>page.$$eval(cardSelector,cards=>cards.map(card=>card.querySelector('.product-item-link')?.href??'').join(' '));
  const baseline=await links();
  assert.ok(baseline.length>0);
  const filterLink=await page.$$eval('#narrow-by-list a[href],.filter-options a[href]',elements=>elements
    .map(a=>new URL(a.href)).find(address=>address.origin===location.origin&&/^\/(?:en\/)?catalogsearch\/result\/(?:index\/)?$/.test(address.pathname)&&
     address.searchParams.get('q')==='Magnet'&&address.searchParams.has('cat'))?.href??null);
  if(!filterLink){
    const choices=await page.$$eval('#narrow-by-list a[href],.filter-options a[href]',elements=>elements.slice(0,20)
      .map(anchor=>{
        const url=new URL(anchor.href);
        return {sameOrigin:url.origin===location.origin,path:url.origin===location.origin?url.pathname:null,
          params:[...url.searchParams.keys()].filter(key=>/^[a-zA-Z0-9_]{1,28}$/.test(key)),
          sameTerm:url.searchParams.get('q')==='Magnet',fragment:!!url.hash,visible:anchor.getClientRects().length>0};
      }));
    console.log('::notice::Commerce filter links '+JSON.stringify([store,profile,choices]));
    throw new Error('No rendered search filter link matches the current search');
  }
  const filteredAddress=new URL(filterLink);
  await visit(filteredAddress.pathname+filteredAddress.search);
  assert.equal(new URL(page.url()).search,filteredAddress.search);
  assert.notEqual(await links(),baseline,'Search cards did not change');
  const resetLink=await page.$$eval('.filter-actions a[href],.filter-current a[href]',elements=>elements
    .map(a=>new URL(a.href)).find(address=>address.origin===location.origin&&/^\/(?:en\/)?catalogsearch\/result\/(?:index\/)?$/.test(address.pathname)&&
     address.searchParams.get('q')==='Magnet'&&[...address.searchParams.keys()].every(key=>key==='q'))?.href??null);
  assert.ok(resetLink,'No rendered clear-filter link matches the original search');
  const reset=new URL(resetLink);
  await visit(reset.pathname+reset.search);
  await page.waitForSelector(cardSelector);
  assert.equal(await links(),baseline,'Search cards were not restored');
  console.log('::notice::Commerce query filter and reset verified '+store+' '+profile);

  part='magnetic foil variants';
  await visit(en?'/en/magnetic-foil-190.html':'/magnetfolie-190-roh.html');
  await chooseVariant();
  const foil=await page.evaluate(()=>({
    selected:document.querySelectorAll('.swatch-option.selected').length,
    visiblePrice:[...document.querySelectorAll('.price-box .price')].some(e=>e.getClientRects().length&&e.textContent.trim()),
    cart:!!document.querySelector('#product-addtocart-button')?.getClientRects().length,
    quote:[...document.querySelectorAll('main button,main a')].some(e=>e.getClientRects().length&&/anfrageliste|request list|quote list|wish\s*list/i.test(e.innerText)),
  }));
  assert.ok(foil.selected>0);
  console.log('::notice::Commerce foil '+JSON.stringify([store,profile,foil]));

  part='traffic-light variants and prices';
  await visit(en?'/en/traffic-lights.html':'/ampeln.html');
  await chooseVariant();
  await page.waitForSelector('#product-addtocart-button',{visible:true,timeout:15000});
  const tiers=await page.$$eval('.prices-tier .price,.price-tier_price .price',elements=>
    elements.filter(e=>e.getClientRects().length&&e.textContent.trim()).length);
  assert.ok(tiers>0,'Expected traffic-light tier prices');
  console.log('::notice::Commerce traffic lights '+JSON.stringify([store,profile,tiers]));

  part='synthetic cart and checkout';
  const formAction=await page.$eval('#product_addtocart_form',form=>new URL(form.action).pathname);
  assert.match(formAction,/^\/(?:en\/|default\/)?checkout\/cart\/add\//);
  allowCart=true;
  const added=page.waitForResponse(r=>new URL(r.url()).origin===origin&&r.request().method()==='POST'&&
    new URL(r.url()).pathname===formAction,{timeout:15000});
  await page.click('#product-addtocart-button');
  const cartResponse=await added;
  assert.ok(cartResponse.ok()||[302,303].includes(cartResponse.status()),'Cart request failed');
  allowCart=false;
  await visit(prefix+'/checkout/cart/');
  await page.waitForSelector('.cart.item',{visible:true,timeout:15000});
  await visit(prefix+'/checkout/');
  await page.waitForSelector('#shipping,[name="shippingAddress.firstname"]',{timeout:25000});
  console.log('::notice::Commerce cart and checkout verified '+store+' '+profile);
} catch(error){
  console.log('::error::Commerce '+store+' '+profile+' '+part+' '+String(error.message).replace(/[^a-zA-Z0-9 .:-]/g,' ').slice(0,120));
  throw error;
} finally {await browser.close();}
