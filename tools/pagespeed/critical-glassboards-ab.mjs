import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
import {gzipSync} from 'node:zlib';
import puppeteer from 'puppeteer-core';
import {criticalStylesheet} from './critical-build.mjs';

const origin='https://pagespeed.schallenkammer.de';
const url=origin+'/en/whiteboards/glassboards/';
const styleAddress=origin+'/static/_cache/merged/6a3758f8f5509371b1f6c11fea3ae852.min.css';
const fullAddress=styleAddress+'?pagespeed-ab-full=1';
const viewport={width:412,height:823,deviceScaleFactor:1.75,isMobile:true,hasTouch:true};
assert.ok(process.env.U&&process.env.P);
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U; delete process.env.P;
const hash=value=>createHash('sha256').update(value).digest('hex');

async function browserPage(intercept) {
  const browser=await puppeteer.launch({
    executablePath:'/usr/bin/google-chrome',
    args:['--no-sandbox','--disable-background-networking','--window-size=412,900',
      '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
  });
  const page=await browser.newPage();
  await page.setViewport(viewport);
  await page.setRequestInterception(true);
  page.on('request',request=>{
    const address=new URL(request.url());
    if(['about:','blob:','data:'].includes(address.protocol))return request.continue();
    if(address.origin!==origin||!['GET','HEAD'].includes(request.method()))return request.abort();
    const response=intercept?.(address.href,request.method());
    if(response!==undefined)return request.respond({status:200,contentType:'text/css; charset=utf-8',body:response});
    return request.continue({headers:{...request.headers(),authorization}});
  });
  return {browser,page};
}

async function train() {
  const {browser,page}=await browserPage();
  try {
    const client=await page.createCDPSession();
    const ids=[];
    await client.send('DOM.enable');
    client.on('CSS.styleSheetAdded',({header})=>{
      if(header.sourceURL===styleAddress)ids.push(header.styleSheetId);
    });
    await client.send('CSS.enable');
    await client.send('CSS.startRuleUsageTracking');
    await page.goto(url,{waitUntil:'load'});
    assert.ok(await page.evaluate(()=>innerWidth<=767),'Unexpected training viewport');
    assert.equal(ids.length,1,'Expected the deployed merged stylesheet');
    const {ruleUsage}=await client.send('CSS.stopRuleUsageTracking');
    const {text:css}=await client.send('CSS.getStyleSheetText',{styleSheetId:ids[0]});
    const ranges=ruleUsage.filter(rule=>rule.styleSheetId===ids[0]&&rule.used);
    const critical=criticalStylesheet(css,ranges);
    console.log('::notice::Critical CSS source '+JSON.stringify([hash(css),css.length,critical.length,ranges.length]));
    return {css,critical,ranges};
  } finally {await browser.close();}
}

const styles=await train();

const manifest={
  source:new URL(styleAddress).pathname,
  sourceSha256:hash(styles.css),
  criticalSha256:hash(styles.critical),
  criticalBytes:Buffer.byteLength(styles.critical),
  ranges:styles.ranges.map(rule=>[rule.startOffset,rule.endOffset]),
};
const metadata=gzipSync(JSON.stringify(manifest)).toString('base64');
for(let cursor=0;cursor<metadata.length;cursor+=2800){
  console.log('::notice::Critical CSS metadata '+(cursor/2800)+' '+metadata.slice(cursor,cursor+2800));
}

let linksHash;
for(let repeat=1;repeat<=3;repeat++){
  for(const candidate of [false,true]){
    const variant=candidate?'candidate':'control';
    const {browser,page}=await browserPage((address,method)=>{
      if(method!=='GET')return;
      if(address===styleAddress)return candidate?styles.critical:styles.css;
      if(address===fullAddress&&candidate)return styles.css;
    });
    try {
      await page.evaluateOnNewDocument(({candidate,initial,full})=>{
        if(window!==window.top)return;
        window.criticalExperiment={shifts:[],paints:[],blocking:[]};
        new PerformanceObserver(entries=>{
          window.criticalExperiment.shifts.push(...entries.getEntries().filter(entry=>!entry.hadRecentInput)
            .map(entry=>[entry.startTime,entry.value]));
        }).observe({type:'layout-shift',buffered:true});
        new PerformanceObserver(entries=>{
          window.criticalExperiment.paints.push(...entries.getEntries().map(entry=>entry.startTime));
        }).observe({type:'largest-contentful-paint',buffered:true});
        new PerformanceObserver(entries=>{
          window.criticalExperiment.blocking.push(...entries.getEntries().map(entry=>[entry.startTime,entry.duration]));
        }).observe({type:'longtask',buffered:true});
        if(candidate){
          window.addEventListener('load',()=>{
            requestAnimationFrame(()=>{
              const partial=[...document.querySelectorAll('link[rel=stylesheet]')].find(link=>link.href===initial);
              if(!partial)return;
              window.criticalExperiment.scheduled=true;
              const complete=document.createElement('link');
              complete.rel='stylesheet';
              complete.href=full;
              complete.addEventListener('load',()=>{partial.remove();window.criticalExperiment.full=true;},{once:true});
              complete.addEventListener('error',()=>{window.criticalExperiment.failed=true;},{once:true});
              partial.after(complete);
            });
          },{once:true});
        }
      },{candidate,initial:styleAddress,full:fullAddress});
      const client=await page.createCDPSession();
      await client.send('Performance.enable');
      await client.send('Emulation.setCPUThrottlingRate',{rate:4});
      await client.send('Network.enable');
      await client.send('Network.emulateNetworkConditions',{
        offline:false,latency:150,downloadThroughput:200000,uploadThroughput:95000,connectionType:'cellular4g',
      });
      const response=await page.goto(url,{waitUntil:'domcontentloaded'});
      assert.equal(response.status(),200);
      assert.equal(page.url(),url);
      await page.waitForFunction(()=>performance.now()>=7000,{timeout:15000});
      const result=await page.evaluate(()=>{
        const exp=window.criticalExperiment;
        const fcp=performance.getEntriesByName('first-contentful-paint')[0]?.startTime??null;
        const lcp=exp.paints.filter(time=>time<=7000).at(-1)??null;
        const tbt=exp.blocking.filter(([start])=>start>=fcp&&start<=7000)
          .reduce((sum,[,duration])=>sum+Math.max(0,duration-50),0);
        const shifts=exp.shifts.filter(([time])=>time<=7000);
        let cls=0,start=-Infinity,last=-Infinity,score=0;
        for(const [time,value] of shifts){
          if(time-last>=1000||time-start>=5000){start=time;score=0;}
          score+=value;last=time;cls=Math.max(cls,score);
        }
        const logo=document.querySelector('a.logo img');
        return {fcp,lcp,tbt,cls,width:innerWidth,full:!!exp.full,logo:!!logo?.naturalWidth};
      });
      assert.ok(result.width<=767&&result.logo&&result.fcp!==null&&result.lcp!==null,'Invalid browser measurement');
      if(candidate){
        try {
          await page.waitForFunction(()=>window.criticalExperiment.full,{timeout:15000});
        } catch(error) {
          const state=await page.evaluate(()=>{
            const {scheduled,full,failed}=window.criticalExperiment;
            return {scheduled:!!scheduled,full:!!full,failed:!!failed,state:document.readyState};
          });
          console.log('::error::Complete CSS state '+JSON.stringify(state));
          throw error;
        }
      }
      const sliders = await page.$$eval('main .pagebuilder-slider.slick-initialized', elements=>elements
        .filter(element=>element.slick)
        .map(element=>{
          const slider=element.slick;
          slider.slickPause();
          slider.slickGoTo(0,true);
          return [...element.querySelectorAll('.slick-slide:not(.slick-cloned)')].map(slide=>
            slide.textContent.replace(/\s+/g,' ').trim());
        }));
      await page.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
      const main=await page.$eval('main',element=>({
        text:element.innerText.replace(/\s+/g,' ').trim(),
        visibleImages:[...element.querySelectorAll('img')].filter(image=>image.getClientRects().length&&image.naturalWidth).length,
        banner:[...element.querySelectorAll('.pagebuilder-banner-wrapper')].some(banner=>
          banner.getBoundingClientRect().height>0&&getComputedStyle(banner).backgroundImage.includes('/banner-glassboard.webp')),

      }));
      assert.ok(main.text.length>0&&main.banner,'Expected visible Glassboards banner');
      const items=await page.$$eval('main a[href]', links=>links.filter(a=>!a.closest('.slick-cloned'))
        .filter(a=>!new URL(a.href).pathname.includes('/customer/account/'))
        .map(a=>JSON.stringify([a.href,a.textContent.replace(/\s+/g,' ').trim()])));
      const normalized=[...new Set(items)].sort();
      const digest=hash(JSON.stringify([main.text,normalized,sliders]));
      linksHash??={digest,links:normalized,text:hash(main.text),slides:hash(JSON.stringify(sliders))};
      if(digest!==linksHash.digest){
        const paths=items=>items.slice(0,12).map(item=>{
          const address=new URL(JSON.parse(item)[0]);
          return address.origin===origin?address.pathname:'external';
        });
        console.log('::error::Glassboards content compare '+JSON.stringify([variant,repeat,{
          sameText:hash(main.text)===linksHash.text,
          sameSlides:hash(JSON.stringify(sliders))===linksHash.slides,
          missing:paths(linksHash.links.filter(link=>!normalized.includes(link))),
          added:paths(normalized.filter(link=>!linksHash.links.includes(link))),
        }]));
        throw new Error('Main link destinations or visible text changed');
      }
      console.log('::notice::Critical CSS AB '+JSON.stringify([variant,repeat,result,digest]));
    } catch (error) {
      console.log('::error::Critical CSS AB '+variant+' '+repeat+' '+String(error.message).replace(/[^a-zA-Z0-9 .:-]/g,' ').slice(0,120));
      throw error;
    } finally {await browser.close();}
  }
}
