import {createHash} from 'node:crypto';
import puppeteer from 'puppeteer-core';
const origin = 'https://pagespeed.schallenkammer.de';
const store = Number(process.argv[2]);
if (![0,1,2,3].includes(store) || !process.env.U || !process.env.P) throw Error('Missing input');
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
const routes=['/catalogsearch/result/?q=Magnet','/en/catalogsearch/result/?q=Magnet','/magnetfolien/','/'];
const path=routes[store];
const url=origin+path;

const hash = source => createHash('sha256').update(source.trim()).digest('hex');
const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:browserArgs});
try {
  const page=await browser.newPage();
  await page.setViewport({width:412,height:823,deviceScaleFactor:1.75,isMobile:true,hasTouch:true});
  await restrict(page);
  const cdp=await page.createCDPSession();
  await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
  await cdp.send('Performance.enable');
  await cdp.send('Debugger.enable');
  await cdp.send('Profiler.enable');
  const appScripts = new Map();
  cdp.on('Debugger.scriptParsed',entry=>{
    if (entry.url.startsWith(origin+'/static/')) {
      appScripts.set(entry.scriptId,{asset:new URL(entry.url).pathname.split('/').pop()});
    } else if (!entry.url && entry.stackTrace?.callFrames?.some(frame=>
      frame.functionName==='require.load' && frame.url.startsWith(origin+'/static/'))) {
      appScripts.set(entry.scriptId,{eval:true});
    }
  });
  const errors=[];
  page.on('pageerror',error=>errors.push(error.name));
  await page.evaluateOnNewDocument(()=>{
    window.cpuTasks=[];
    window.lcp=0;
    new PerformanceObserver(entries=>{for(const entry of entries.getEntries()) window.lcp=entry.startTime;}).observe({type:'largest-contentful-paint',buffered:true});
    new PerformanceObserver(entries=>{
      for (const task of entries.getEntries()) window.cpuTasks.push([task.startTime,task.duration]);
    }).observe({type:'longtask',buffered:true});
  });
  await cdp.send('Profiler.start');
  const response=await page.goto(url,{waitUntil:'domcontentloaded',timeout:45000});
  if (response.status()!==200 || page.url()!==url) throw Error('Filter navigation failed');
  await page.waitForSelector(store===3?'.page-wrapper':'.product-item-info');
  await new Promise(resolve=>setTimeout(resolve,4500));
  const beforeStop=await page.evaluate(()=>performance.now());
  const startup=(await cdp.send('Profiler.stop')).profile;
  const afterStop=await page.evaluate(()=>performance.now());
  const startupMetrics=await page.evaluate(()=>{
    const nav=performance.getEntriesByType('navigation')[0];
    const cards=[...document.querySelectorAll('.product-item-info')];
    return {ttfb:Math.round(nav.responseStart),cards:cards.length,lcp:Math.round(window.lcp),
      prioritized:cards[0]?.querySelector('img.product-image-photo')?.fetchPriority,
      tasks:window.cpuTasks.filter(([start])=>start>=nav.responseStart)};
  });
  if (!startupMetrics.lcp || (store!==3&&!startupMetrics.cards)) throw Error('Unexpected storefront page state');
  const bracketMs=afterStop-beforeStop;
  const navUs=startup.endTime-((beforeStop+afterStop)/2)*1000;
  const aligned=bracketMs<=35&&navUs>=startup.startTime-20000;
  const blockingWindows=aligned?startupMetrics.tasks.filter(([,duration])=>duration>50+bracketMs)
    .map(([start,duration])=>[navUs+(start+50+bracketMs/2)*1000,navUs+(start+duration-bracketMs/2)*1000]):null;
  const built=await page.evaluate(()=>Object.entries(window.requirejs?.s?.contexts?._?.config?.config?.jsbuild??{}));
  const map=new Map();
  for (const [name,source] of built) {
    if (!/^[\w./@-]{2,130}$/.test(name) || typeof source!=='string') continue;
    const digest=hash(source);
    if (!map.has(digest)) map.set(digest,[]);
    map.get(digest).push(name);
  }
  if (map.size < 100) throw Error('Expected named module sources');
  const modules=new Map();
  async function moduleFor(id) {
    if (!appScripts.get(id)?.eval) return [];
    if (!modules.has(id)) {
      const {scriptSource}=await cdp.send('Debugger.getScriptSource',{scriptId:id});
      const body=scriptSource.match(/^\(?function anonymous\(\s*\)\s*\{([\s\S]*)\}\)?\s*$/)?.[1];
      modules.set(id,map.get(hash(scriptSource))??(body===undefined ? [] : map.get(hash(body))??[]));
    }
    return modules.get(id);
  }
  async function summarize(profile, windows=null) {
    const nodes=new Map(profile.nodes.map(node=>[node.id,node]));
    const parents=new Map();
    for (const node of profile.nodes) for (const child of node.children??[]) parents.set(child,node);
    const hits=new Map();
    const functionHits=new Map();
    const functions=new Map();
    const round=usec=>Math.round(usec/100)/10;
    let sampledAt=profile.startTime;
    for (const [index,id] of (profile.samples??[]).entries()) {
      sampledAt+=profile.timeDeltas?.[index]??0;
      if (windows&&!windows.some(([start,end])=>sampledAt>=start&&sampledAt<end)) continue;
      const node=nodes.get(id);
      if (!node) continue;
      const frame=node.callFrame;
      const key=appScripts.has(frame.scriptId) ? frame.scriptId : frame.functionName==='(idle)' ? 'idle' : 'other';
      const duration=profile.timeDeltas?.[index]??0;
      hits.set(key,(hits.get(key)??0)+duration);
      functionHits.set(id,(functionHits.get(id)??0)+duration);
      if (appScripts.get(frame.scriptId)?.asset && /^[A-Za-z0-9_.$<> -]{1,60}$/.test(frame.functionName)) {
        functions.set(frame.functionName,(functions.get(frame.functionName)??0)+duration);
      }
    }
    const scriptTimes=[...hits].filter(([id])=>appScripts.has(id)).sort((a,b)=>b[1]-a[1]);
    let mapped=0;
    let unmatched=0;
    const labels=new Map();
    for (const [id,time] of scriptTimes) {
      const meta=appScripts.get(id);
      if (meta.asset) {
        labels.set(meta.asset,(labels.get(meta.asset)??0)+time);
        continue;
      }
      const names=await moduleFor(id);
      if (names.length!==1) {
        unmatched+=time;
        continue;
      }
      mapped+=time;
      labels.set(names[0],(labels.get(names[0])??0)+time);
    }
    const callers=new Map();
    const jqueryIds=new Set([...modules].filter(([,names])=>names.length===1 && names[0]==='jquery.min.js').map(([id])=>id));
    const safeName=/^[\w.$<> -]{1,60}$/;
    for (const [id,duration] of functionHits) {
      if (!jqueryIds.has(nodes.get(id).callFrame.scriptId)) continue;
      let parent=parents.get(id);
      let label='unattributed';
      while (parent) {
        const {scriptId,functionName}=parent.callFrame;
        if (!jqueryIds.has(scriptId)) {
          const names=await moduleFor(scriptId);
          const asset=appScripts.get(scriptId)?.asset;
          const safeFunction=safeName.test(functionName) ? functionName : null;
          if (names.length===1 || (asset && safeFunction)) {
            label=names.length===1 ? names[0] : 'merged:'+safeFunction;
            break;
          }
        }
        parent=parents.get(parent.id);
      }
      callers.set(label,(callers.get(label)??0)+duration);
    }
    return {mappedMs:round(mapped),unmatchedMs:round(unmatched),idleMs:round(hits.get('idle')??0),
      jqueryCallers:[...callers].sort((a,b)=>b[1]-a[1]).slice(0,10).map(([name,time])=>[name,round(time)]),
      otherMs:round(hits.get('other')??0),
      functions:[...functions].sort((a,b)=>b[1]-a[1]).slice(0,8).map(([name,time])=>[name,round(time)]),
      largest:[...labels].sort((a,b)=>b[1]-a[1]).slice(0,12).map(([name,time])=>[name,round(time)])};
  }
  const taskMs=startupMetrics.tasks.reduce((sum,[,duration])=>sum+Math.max(0,duration-50),0);
  console.log('::notice::PageSpeed blocking module CPU '+JSON.stringify({
    path,ttfb:startupMetrics.ttfb,lcp:startupMetrics.lcp,cards:startupMetrics.cards,
    tasks:startupMetrics.tasks.length,taskExcessMs:Math.round(taskMs),
    moduleCount:built.length,aligned,bracketMs:Math.round(bracketMs),startup:await summarize(startup),blocking:aligned?await summarize(startup,blockingWindows):null,
    pageErrors:errors.length,
  }));
} catch(error) {
  console.log('::error::PageSpeed module profile '+store+' '+error.name+' '+String(error.message).replace(/[^a-zA-Z0-9 .:-]/g,' ').slice(0,100));
  process.exitCode=1;
} finally {
  await browser.close();
}
