import {readFileSync} from 'node:fs';
import {createHash} from 'node:crypto';
import {parse} from 'acorn';
import {simple} from 'acorn-walk';
import puppeteer from 'puppeteer-core';
const baseline = JSON.parse(readFileSync('altimage-filter-before.json', 'utf8'));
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

const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:browserArgs});
try {
  const page=await browser.newPage();
  const mobile=process.argv[3]==='mobile';
  await page.setViewport({width:mobile?412:1350,height:823,isMobile:mobile,hasTouch:mobile,deviceScaleFactor:1});
  await restrict(page);
  for (const [type,target] of [['ordinary',search],['filtered',url]]) {
    const response=await page.goto(target,{waitUntil:'load',timeout:45000});
    if (response.status()!==200 || page.url()!==target) throw Error('Search navigation failed');
    await page.waitForSelector('.product-item-info');
    await new Promise(resolve=>setTimeout(resolve,750));
    const observation=await page.evaluate(()=>{
      const script=[...document.querySelectorAll('script')].find(item=>
        item.textContent.includes('altnative_text_value') && item.textContent.includes('product_config_value'));
      const cards=[...document.querySelectorAll('.product-items li')];
      const targets=cards.filter(card=>card.querySelector('input[name="product"]')?.value &&
        card.querySelector('img')?.getAttribute('alt'));
      return {code:script?.textContent??null,cards:cards.length,
        eligible:targets.map(card=>card.querySelector('input[name="product"]').value),
        alts:[...document.querySelectorAll('img')].map(image=>[image.getAttribute('src'),image.getAttribute('alt')]),
      };
    });
    if (!observation.code || !observation.cards) throw Error('Altimage data source missing');
    const slots={};
    const keys=new Set(['name','sku','color','manufacturer']);
    simple(parse(observation.code,{ecmaVersion:'latest'}),{VariableDeclarator(node){
      if (keys.has(node.id.name) && ['ObjectExpression','ArrayExpression'].includes(node.init?.type)) {
        const src=observation.code.slice(node.init.start,node.init.end);
        if (slots[node.id.name]) throw Error('Duplicate Altimage data map');
        const data=JSON.parse(src);
        slots[node.id.name]={bytes:Buffer.byteLength(src),ids:Object.keys(data),
          nonempty:Object.values(data).filter(value=>value!=='').length};
      }
    }});
    if (Object.keys(slots).length!==4) throw Error('Missing Altimage maps');
    const ids=new Set(slots.name.ids);
    const relevant=observation.eligible.filter(id=>ids.has(id)).length;
    const sizes=Object.fromEntries(Object.entries(slots).map(([key,map])=>[key,{bytes:map.bytes,entries:map.ids.length,nonempty:map.nonempty}]));
    const signature=createHash('sha256').update(JSON.stringify(observation.alts)).digest('hex');
    const previous = baseline[[store, Number(mobile), type].join('/')];
    const expectedLimit = type === 'filtered' ? observation.cards : previous.sizes.name.entries;
    if (signature !== previous.signature || observation.cards !== previous.cards ||
        relevant !== previous.relevant || observation.eligible.length !== previous.eligible ||
        Object.values(sizes).some(map => !map.entries || map.entries > expectedLimit) ||
        (type === 'ordinary' && JSON.stringify(sizes) !== JSON.stringify(previous.sizes))) {
      throw Error('Image or catalogue metadata check failed for '+type+' with '+JSON.stringify({sizes, signature}));
    }
    console.log('::notice::PageSpeed Altimage search '+JSON.stringify({
      store,mobile,type,cards:observation.cards,eligible:observation.eligible.length,relevant,sizes,
      images:observation.alts.length,signature,
    }));
  }
} finally {
  await browser.close();
}
