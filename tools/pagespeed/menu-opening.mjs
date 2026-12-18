import puppeteer from 'puppeteer-core';

const origin = 'https://pagespeed.schallenkammer.de';
const store = process.argv[2];
if (!['de','en'].includes(store) || !process.env.U || !process.env.P) throw Error('Missing input');
const credential = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;

const prefix = store === 'en' ? '/en' : '';
const routes = [prefix + '/magnetfolien/'];
const browser = await puppeteer.launch({
  executablePath:'/usr/bin/google-chrome',
  args:['--no-sandbox','--disable-background-networking',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
});
try {
  for (const [index, path] of routes.entries()) {
    const page = await browser.newPage();
    let stage='page';
    try {
      await page.setViewport({width:412, height:823, isMobile:true, hasTouch:true, deviceScaleFactor:1});
      await page.setRequestInterception(true);
      page.on('request', request => {
        const url = new URL(request.url());
        if (['about:','blob:','data:'].includes(url.protocol)) return request.continue();
        if (url.origin !== origin || !['GET','HEAD'].includes(request.method())) return request.abort();
        return request.continue({headers:{...request.headers(),authorization:credential}});
      });
      const response = await page.goto(origin + path,{waitUntil:'domcontentloaded'});
      if (response.status() !== 200 || page.url() !== origin + path) throw Error('Unexpected storefront response');
      stage='menu-tree';
      await page.waitForSelector('.ves-megamenu a[href]');
      const toggle = '.nav-toggle, [data-action="toggle-nav"]';
      stage='toggle';
      await page.waitForSelector(toggle,{visible:true,timeout:6000});
      await page.waitForNetworkIdle({idleTime:500,timeout:6000}).catch(()=>{});
      const cdp = await page.createCDPSession();
      await cdp.send('Performance.enable');
      await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
      const measurements = await page.evaluate(()=>{
        const longFrames=[];
        new PerformanceObserver(list=>{
          for (const entry of list.getEntries()) longFrames.push(entry.duration);
        }).observe({type:'long-animation-frame',buffered:false});
        window.menuProbe={longFrames,links:document.querySelectorAll('.ves-megamenu a[href]').length};
        return {links:window.menuProbe.links,nodes:document.querySelector('.ves-megamenu')?.querySelectorAll('*').length};
      });
      const metric = async()=>Object.fromEntries((await cdp.send('Performance.getMetrics')).metrics.map(({name,value})=>[name,value]));
      const click = async open => {
        await page.evaluate(()=>performance.mark('menu-click-start'));
        if (open) {
          await page.click(toggle);
        } else {
          const close = await page.$('.ves-overlay');
          if (close) await close.click();
          else await page.click(toggle);
        }
        await page.waitForFunction(value=>document.documentElement.classList.contains('nav-open')===value,{timeout:6000},open);
        return await page.evaluate(()=>performance.now()-performance.getEntriesByName('menu-click-start').at(-1).startTime);
      };
      const opening=[];
      const phases=['ScriptDuration','LayoutDuration','RecalcStyleDuration','TaskDuration'];
      for (let repeat=0;repeat<3;repeat++) {
        const before=await metric();
        stage='open-'+repeat;
        const openMs=await click(true);
        await new Promise(resolve=>setTimeout(resolve,450));
        const after=await metric();
        opening.push({openMs:Math.round(openMs),...Object.fromEntries(phases.map(name=>[name,Math.round((after[name]-before[name])*1000)]))});
        stage='close-'+repeat;
        await click(false);
        await new Promise(resolve=>setTimeout(resolve,400));
      }
      const result=await page.evaluate(()=>({
        longFrames:window.menuProbe.longFrames.map(Math.round),
        sameLinks:document.querySelectorAll('.ves-megamenu a[href]').length===window.menuProbe.links,
      }));
      if (!result.sameLinks || !measurements.links) throw Error('Navigation links changed during the menu cycles');
      console.log('::notice::PageSpeed menu opening '+JSON.stringify({store,...measurements,opening,...result}));
    } catch (error) {
      console.log('::error::Menu opening '+store+'/'+index+' '+stage+' '+error.name);
      process.exitCode = 1;
    } finally { await page.close(); }
  }
} finally { await browser.close(); }
