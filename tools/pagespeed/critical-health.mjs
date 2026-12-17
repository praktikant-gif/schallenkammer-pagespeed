import assert from 'node:assert/strict';
import puppeteer from 'puppeteer-core';

const origin='https://pagespeed.schallenkammer.de';
const cssByStore={
  de:'/static/_cache/merged/f5289b91d5a0b705efd22748857bdf58.min.css',
  en:'/static/_cache/merged/6a3758f8f5509371b1f6c11fea3ae852.min.css',
};
assert.ok(process.env.U&&process.env.P);
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U; delete process.env.P;
for(const store of ['de','en'])for(const width of [412,1350]){
  const homepage=store==='en'?'/en/':'/';
  const url=origin+homepage+'whiteboards/';
  const full=cssByStore[store];
  const mobile=width<768;
  const browser=await puppeteer.launch({
    executablePath:'/usr/bin/google-chrome',
    args:['--no-sandbox','--disable-background-networking',
      '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
  });
  try {
    const page=await browser.newPage();
    await page.setViewport({width,height:823,deviceScaleFactor:1,isMobile:mobile,hasTouch:mobile});
    await page.setRequestInterception(true);
    page.on('request',req=>{
      const address=new URL(req.url());
      if(['about:','blob:','data:'].includes(address.protocol))return req.continue();
      if(address.origin!==origin||!['GET','HEAD'].includes(req.method()))return req.abort();
      return req.continue({headers:{...req.headers(),authorization}});
    });
    const response=await page.goto(url,{waitUntil:'domcontentloaded'});
    assert.equal(response.status(),200);
    assert.equal(page.url(),url);
    await page.waitForFunction(({full,mobile})=>{
      const sheets=[...document.styleSheets];
      const active=sheet=>sheet.ownerNode?.media?matchMedia(sheet.ownerNode.media).matches:true;
      const fullActive=sheets.some(sheet=>sheet.href&&new URL(sheet.href).pathname===full&&active(sheet));
      const critical=sheets.some(sheet=>sheet.href&&new URL(sheet.href).pathname.includes('/whiteboards-en-critical-')&&active(sheet));
      const logo=document.querySelector('a.logo img');
      return fullActive&&!critical&&logo?.naturalWidth>0;
    },{timeout:20000},{full,mobile});
    await page.waitForSelector('main',{visible:true,timeout:12000});
    const result=await page.evaluate(homepage=>{
      const logo=document.querySelector('a.logo');
      const target=new URL(logo.href);
      const links=[...document.querySelectorAll('main a[href]')];
      const main=document.querySelector('main');
      return {home:target.origin===location.origin&&[homepage,homepage.replace(/\/$/,'')].includes(target.pathname),
        renders:main.getBoundingClientRect().height>0&&main.innerText.trim().length>0,
        links:links.length,visibleLinks:links.filter(a=>a.getBoundingClientRect().width>0).length,
        width:innerWidth,language:document.documentElement.lang};
    },homepage);

    const content=await page.evaluate(()=>{
      const main=document.querySelector('main');
      const outline=[...main.children].map(element=>{
        const rect=element.getBoundingClientRect();
        const style=getComputedStyle(element);
        return {tag:element.tagName,classes:typeof element.className==='string'?element.className.slice(0,100):null,
          box:[rect.width,rect.height].map(Math.round),display:style.display,visibility:style.visibility};
      });
      const sections=[...main.querySelectorAll('.column.main, .category-description, .category-cms, .products, [data-content-type]')]
        .map(element=>{
          const rect=element.getBoundingClientRect();
          return {kind:element.getAttribute('data-content-type')??element.className,height:Math.round(rect.height),
            chars:element.innerText?.trim().length??0,images:element.querySelectorAll('img').length};
        }).slice(0,12);
      const dependencies=[...main.querySelectorAll('script[src],iframe[src],img[src]')].map(element=>{
        const url=new URL(element.getAttribute('src'),location.href);
        const ancestors=[];
        for(let node=element;node&&node!==main;node=node.parentElement){
          const style=getComputedStyle(node);
          if(style.display==='none'||style.visibility!=='visible'){
            ancestors.push([node.tagName,typeof node.className==='string'?node.className.slice(0,100):null,
              style.display,style.visibility]);
          }
        }
        return {tag:element.tagName,origin:url.origin===location.origin?'same':url.protocol,
          path:url.origin===location.origin?url.pathname:null,hiddenBy:ancestors.slice(0,4)};
      });
      return {dependencies,mainHeight:Math.round(main.getBoundingClientRect().height),bodyText:document.body.innerText.trim().length,
        mainText:main.innerText.trim().length,markupText:main.textContent.trim().length,mainImages:main.querySelectorAll('img').length,
        loadedImages:[...main.querySelectorAll('img')].filter(img=>img.naturalWidth&&img.getClientRects().length).length,
        outline,sections};
    });
    console.log('::notice::Whiteboards content '+(mobile?'mobile':'desktop')+' '+store+' '+JSON.stringify(content));
    assert.ok(result.home&&result.language.toLowerCase().split('-')[0]===store);
    console.log('::notice::Whiteboards CSS und Navigation bestätigt '+(mobile?'mobile':'desktop'));
  } catch(error) {
    console.log('::error::Whiteboards CSS '+(mobile?'mobile':'desktop')+' '+String(error.message).replace(/[^a-zA-Z0-9 .:-]/g,' ').slice(0,120));
    throw error;
  } finally {await browser.close();}
}
