import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
import puppeteer from 'puppeteer-core';

const origin='https://pagespeed.schallenkammer.de', url=origin+'/en/';
assert.ok(process.env.U&&process.env.P);
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U; delete process.env.P;
const selector='.pagebuilder-slider[data-content-type="slider"]';
const css='@media(max-width:767px){html[lang^="en"] body.cms-index-index '+selector+
  ':not(.slick-initialized):has(> [data-content-type="slide"]:only-child){visibility:visible}}';
let reference;
for(let repeat=1;repeat<=3;repeat++){
  for(const candidate of [false,true]){
    const variant=candidate?'candidate':'control';
    const browser=await puppeteer.launch({
      executablePath:'/usr/bin/google-chrome',
      args:['--no-sandbox','--disable-background-networking','--window-size=412,900',
        '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
    });
    try {
      const page=await browser.newPage();
      await page.setViewport({width:412,height:823,deviceScaleFactor:1.75,isMobile:true,hasTouch:true});
      await page.setRequestInterception(true);
      page.on('request',req=>{
        const address=new URL(req.url());
        if(['about:','blob:','data:'].includes(address.protocol))return req.continue();
        if(address.origin!==origin||!['GET','HEAD'].includes(req.method()))return req.abort();
        return req.continue({headers:{...req.headers(),authorization}});
      });
      await page.evaluateOnNewDocument(({rules,selector})=>{
        if(window!==window.top)return;
        const stats={firstVisible:null,ready:null,eligible:false,paints:[],shifts:[]};
        window.heroExperiment=stats;
        const observer=new MutationObserver(()=>{
          if(!document.head)return;
          observer.disconnect();
          const style=document.createElement('style');
          style.textContent=rules;
          document.head.append(style);
        });
        observer.observe(document,{subtree:true,childList:true});
        new PerformanceObserver(entries=>{
          stats.paints.push(...entries.getEntries().map(entry=>entry.startTime));
        }).observe({type:'largest-contentful-paint',buffered:true});
        new PerformanceObserver(entries=>{
          stats.shifts.push(...entries.getEntries().filter(entry=>!entry.hadRecentInput)
            .map(entry=>[entry.startTime,entry.value]));
        }).observe({type:'layout-shift',buffered:true});
        function frame(time){
          const slider=document.querySelector(selector);
          if(slider){
            stats.eligible||=slider.matches(':has(> [data-content-type="slide"]:only-child)');
            if(stats.firstVisible===null&&getComputedStyle(slider).visibility==='visible'&&
              slider.getBoundingClientRect().height>0)stats.firstVisible=Math.round(time);
            if(slider.classList.contains('slick-initialized'))stats.ready=Math.round(time);
          }
          if(time<15000&&(stats.firstVisible===null||stats.ready===null))requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
      },{rules:candidate?css:'',selector});
      const client=await page.createCDPSession();
      await client.send('Emulation.setCPUThrottlingRate',{rate:4});
      await client.send('Network.enable');
      await client.send('Network.emulateNetworkConditions',{
        offline:false,latency:150,downloadThroughput:200000,uploadThroughput:95000,connectionType:'cellular4g',
      });
      const response=await page.goto(url,{waitUntil:'domcontentloaded'});
      assert.equal(response.status(),200);
      assert.equal(page.url(),url);
      await page.waitForFunction(()=>{
        const stats=window.heroExperiment;
        return performance.now()>=7000&&stats.ready!==null&&stats.firstVisible!==null&&stats.paints.length>0;
      },{timeout:17000}).catch(()=>{});
      await page.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
      const result=await page.$eval(selector,element=>{
        const stats=window.heroExperiment;
        const first=performance.getEntriesByName('first-contentful-paint')[0]?.startTime??null;
        const lcp=stats.paints.at(-1)??null;
        let cls=0,start=-Infinity,last=-Infinity,score=0;
        for(const [time,value] of stats.shifts.filter(([t])=>t<=7000)){
          if(time-last>=1000||time-start>=5000){start=time;score=0;}
          score+=value;last=time;cls=Math.max(cls,score);
        }
        const rect=element.getBoundingClientRect();
        const links=[...element.querySelectorAll('a[href]')].filter(a=>!a.closest('.slick-cloned'))
          .map(a=>[a.href,a.textContent.replace(/\s+/g,' ').trim()]);
        return {first,lcp,cls,firstVisible:stats.firstVisible,ready:stats.ready,eligible:stats.eligible,
          width:innerWidth,slides:element.slick?.slideCount??0,rect:[rect.y,rect.width,rect.height].map(Math.round),links};
      });
      const {links,...metrics}=result;
      assert.ok(metrics.width<=767&&metrics.eligible&&metrics.slides===1&&metrics.rect[2]>0,'Expected one initialized hero slide');
      if(metrics.lcp===null||metrics.firstVisible===null||metrics.ready===null){
        console.log('::error::Hero browser timing '+JSON.stringify([variant,repeat,metrics]));
        throw new Error('Hero timing samples missing');
      }
      const signature=createHash('sha256').update(JSON.stringify([metrics.rect,links])).digest('hex');
      reference??=signature;
      assert.equal(signature,reference,'Hero layout or link content changed');
      console.log('::notice::Hero browser AB '+JSON.stringify([variant,repeat,metrics,links.length,signature]));
    } catch(error) {
      console.log('::error::Hero browser AB '+variant+' '+repeat+' '+String(error.message).replace(/[^a-zA-Z0-9 .:-]/g,' ').slice(0,120));
      throw error;
    } finally {await browser.close();}
  }
}
