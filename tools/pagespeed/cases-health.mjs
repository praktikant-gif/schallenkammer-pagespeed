import assert from 'node:assert/strict';
import puppeteer from 'puppeteer-core';

const origin='https://pagespeed.schallenkammer.de';
const url=origin+'/en/anwendungsbeispiele';
const full='/static/_cache/merged/6a3758f8f5509371b1f6c11fea3ae852.min.css';
assert.ok(process.env.U&&process.env.P);
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U; delete process.env.P;
for(const width of [412,1350]){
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
      const critical=sheets.some(sheet=>sheet.href&&new URL(sheet.href).pathname.includes('/cases-en-critical-')&&active(sheet));
      const logo=document.querySelector('a.logo img');
      const main=document.querySelector('main');
      const hero=[...main?.querySelectorAll('img')??[]].some(image=>image.naturalWidth>0&&image.getClientRects().length&&
        (!mobile||image.currentSrc.includes('KVP-Dokumentation-Magnetfolie-beschreibbar')));
      return fullActive&&!critical&&logo?.naturalWidth>0&&main?.innerText.trim().length>0&&hero;
    },{timeout:20000},{full,mobile});
    const result=await page.evaluate(mobile=>{
      const logo=document.querySelector('a.logo');
      const target=new URL(logo.href);
      const main=document.querySelector('main');
      const hero=[...main.querySelectorAll('img')].some(image=>image.naturalWidth>0&&image.getClientRects().length&&
        (!mobile||image.currentSrc.includes('KVP-Dokumentation-Magnetfolie-beschreibbar')));
      return {home:target.origin===location.origin&&target.pathname==='/en/',
        text:main.innerText.trim().length,hero,
        language:document.documentElement.lang};
    },mobile);
    assert.ok(result.home&&result.text>0&&result.hero&&/^en/i.test(result.language));
    console.log('::notice::Anwendungsbeispiele CSS und Navigation bestätigt '+(mobile?'mobile':'desktop'));
  } catch(error) {
    console.log('::error::Anwendungsbeispiele CSS '+(mobile?'mobile':'desktop')+' '+String(error.message).replace(/[^a-zA-Z0-9 .:-]/g,' ').slice(0,120));
    throw error;
  } finally {await browser.close();}
}
