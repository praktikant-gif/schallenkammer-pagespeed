import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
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
let part='initialization';
try{
  const page=await browser.newPage();
  await page.setViewport({width:mobile?412:1350,height:823,deviceScaleFactor:1,isMobile:mobile,hasTouch:mobile});
  await page.setRequestInterception(true);
  page.on('request',req=>{
    const url=new URL(req.url());
    if(['about:','blob:','data:'].includes(url.protocol))return req.continue();
    if(url.origin!==origin)return req.abort();
    if(!['GET','HEAD'].includes(req.method()))return req.abort();
    return req.continue({headers:{...req.headers(),authorization}});
  });
  async function visit(path){
    assert.ok(path.startsWith('/')&&!path.startsWith('//'));
    const res=await page.goto(origin+path,{waitUntil:'domcontentloaded'});
    assert.equal(res.status(),200);
    assert.equal(new URL(page.url()).origin,origin);
    assert.equal(await page.$eval('html',e=>e.lang.toLowerCase().split('-')[0]),store);
  }
  const cardSelector='.products.list .product-item-info';
  const capture = async route => {
    const rows = await page.$$eval(cardSelector, cards => cards.map(card => ({
      label:card.querySelector('.product-item-category')?.textContent.trim() ?? null,
      href:card.querySelector('.product-item-link')?.getAttribute('href') ?? null,
      title:card.querySelector('.product-item-link')?.textContent.trim() ?? null,
    })));
    assert.ok(rows.length && rows.every(row=>row.href&&row.title&&row.label!==null));
    const hash = createHash('sha256').update(JSON.stringify(rows)).digest('hex');
    console.log('::notice::PageSpeed listing label '+JSON.stringify({store,profile,route,count:rows.length,nonempty:rows.filter(row=>row.label).length,hash}));
    return hash;
  };
  part='category labels';
  await visit(prefix+'/magnetsysteme/topfmagnete/');
  await page.waitForSelector(cardSelector);
  await capture('category');
  part='search filter and reset';
  const search=prefix+'/catalogsearch/result/?q=Magnet';
  await visit(search);
  await page.waitForSelector(cardSelector);
  const links=()=>page.$$eval(cardSelector,cards=>cards.map(card=>card.querySelector('.product-item-link')?.href??'').join(' '));
  const states = await page.$$eval('.product-item-info img.product-image-photo', images =>
    images.map(image => image.getAttribute('loading')));
  assert.equal(states.length, 36);
  assert.deepEqual(states.slice(0, 2), ['eager', 'eager']);
  assert.ok(states.slice(2).every(loading => loading === 'lazy'));
  const priorities = await page.$$eval('.product-item-info img.product-image-photo', images =>
    images.map(image => image.getAttribute('fetchpriority')));
  const expectedPriority = process.env.PS_EXPECT_ORDINARY_PRIORITY === '1' ? 'high' : null;
  assert.equal(priorities[0], expectedPriority);
  assert.ok(priorities.slice(1).every(priority => priority !== 'high'));
  if (process.env.PS_EXPECT_SEARCH_WEBP === '1') {
    const selected = await page.evaluate(async () => {
      const first=document.querySelector('.product-item-info img.product-image-photo');
      await first.decode();
      return {requested:new URL(first.currentSrc).pathname,original:new URL(first.src).pathname,
        webp:!!first.closest('picture[data-pagespeed-search-webp]'),width:first.naturalWidth,height:first.naturalHeight};
    });
    if (store === 'en') {
      assert.equal(selected.requested,'/media/pagespeed-search-graviflex-cb53a3d6caccb35f.webp');
      assert.match(selected.original,/graviflex-magnetsystem-mit-gummimantel-beidseitig-haftend-39147xxgp_1\.png$/);
      assert.ok(selected.webp);
      assert.deepEqual([selected.width,selected.height],[285,214]);
    } else {
      assert.equal(selected.webp,false);
      assert.equal(selected.requested,selected.original);
    }
    console.log('::notice::Search selected image verified '+store+' '+profile);
  }
  console.log('::notice::Search image attributes verified '+store+' '+profile);
  const baseline=await links();
  const baselineLabels=await capture('search');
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
  if (process.env.PS_EXPECT_FILTER_PRIORITY === '1') {
    const filteredImages=await page.$$eval('.product-item-info img.product-image-photo', images =>
      images.map(image=>[image.getAttribute('loading'),image.getAttribute('fetchpriority')]));
    assert.equal(filteredImages.length,20);
    assert.deepEqual(filteredImages[0],['eager','high']);
    assert.ok(filteredImages.slice(1).every(([loading,priority])=>loading==='lazy'&&priority!=='high'));
    console.log('::notice::Exactly one filtered product image is prioritized');
  }
  await capture('filtered');
  const resetLink=await page.$$eval('.filter-actions a[href],.filter-current a[href]',elements=>elements
    .map(a=>new URL(a.href)).find(address=>address.origin===location.origin&&/^\/(?:en\/)?catalogsearch\/result\/(?:index\/)?$/.test(address.pathname)&&
     address.searchParams.get('q')==='Magnet'&&[...address.searchParams.keys()].every(key=>key==='q'))?.href??null);
  assert.ok(resetLink,'No rendered clear-filter link matches the original search');
  const reset=new URL(resetLink);
  await visit(reset.pathname+reset.search);
  await page.waitForSelector(cardSelector);
  assert.equal(await links(),baseline,'Search cards were not restored');
  assert.equal(await capture('reset'),baselineLabels,'Category labels changed after resetting the filter');
  console.log('::notice::Commerce query filter and reset verified '+store+' '+profile);

} catch(error){
  console.log('::error::Commerce '+store+' '+profile+' '+part+' '+String(error.message).replace(/[^a-zA-Z0-9 .:-]/g,' ').slice(0,120));
  throw error;
} finally {await browser.close();}
