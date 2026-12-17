import lighthouse from 'lighthouse';
import desktop from 'lighthouse/core/config/desktop-config.js';
import puppeteer from 'puppeteer-core';
const paths=['/magnetfolie-190-roh.html','/en/magnetic-foil-190.html','/ampeln.html','/en/traffic-lights.html'];
const origin='https://pagespeed.schallenkammer.de', path=paths[Number(process.argv[2])];
if(!path||!process.env.U||!process.env.P) throw Error('Missing input');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U; delete process.env.P;
const url=origin+path;
const warm=await fetch(url,{headers:{authorization},redirect:'error'});
if(warm.status!==200||!(await warm.text()).includes('page-wrapper')) throw Error('Preflight');
for(let i=0;i<1;i++) {
 const profile=i%2?'desktop':'mobile';
 const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:['--no-sandbox','--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
 try {
  const page=await browser.newPage();
  await page.setRequestInterception(true);
  page.on('request',req=>{
   const u=new URL(req.url());
   if(['data:','blob:','about:'].includes(u.protocol))return req.continue();
   if(u.origin!==origin||!['GET','HEAD'].includes(req.method()))return req.abort();
   return req.continue({headers:{...req.headers(),authorization}});
  });
  await page.setViewport({width:i?1350:412,height:i?850:823,isMobile:!i,deviceScaleFactor:i?1:1.75});
  const cdp=await page.createCDPSession();
  await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
  await page.evaluateOnNewDocument(()=>{
    const keys=new Set(['all','used']);
    const stats={reads:0,writes:0,ms:0,chars:0};
    window.pagespeedBundleStats=stats;
    window.pagespeedLongTasks=[];
    window.pagespeedLongFrames=[];
    if (PerformanceObserver.supportedEntryTypes.includes('long-animation-frame')) {
      new PerformanceObserver(list=>{
        for (const frame of list.getEntries()) {
          const rendering=frame.renderStart ? frame.startTime+frame.duration-frame.renderStart : 0;
          const style=frame.styleAndLayoutStart ? frame.startTime+frame.duration-frame.styleAndLayoutStart : 0;
          const scripts=frame.scripts.filter(script=>script.sourceURL.startsWith(location.origin+'/static/'))
            .sort((a,b)=>b.duration-a.duration).slice(0,4)
            .map(script=>[
              new URL(script.sourceURL).pathname.split('/').pop(),
              /^[\w.$<> -]{1,60}$/.test(script.sourceFunctionName)?script.sourceFunctionName:'anonymous',
              Math.round(script.duration),Math.round(script.forcedStyleAndLayoutDuration),
            ]);
          window.pagespeedLongFrames.push([
            Math.round(frame.startTime),Math.round(frame.duration),Math.round(frame.blockingDuration),
            Math.round(rendering),Math.round(style),scripts,
          ]);
        }
      }).observe({type:'long-animation-frame',buffered:true});
    }
    new PerformanceObserver(list=>{
      window.pagespeedLongTasks.push(...list.getEntries().map(task=>[task.startTime,task.duration]));
    }).observe({type:'longtask',buffered:true});
    for(const method of ['getItem','setItem']){
      const original=Storage.prototype[method];
      Storage.prototype[method]=function(key,...args){
        if(!keys.has(key))return original.call(this,key,...args);
        const t=performance.now();
        try{return original.call(this,key,...args)}
        finally{
          stats.ms+=performance.now()-t;
          if(method==='getItem')stats.reads++;
          else{stats.writes++;stats.chars+=String(args[0]).length;}
        }
      };
    }
  });
  await cdp.send('Performance.enable');
  const scripts=new Map();
  cdp.on('Debugger.scriptParsed',entry=>scripts.set(entry.scriptId,{
    parent:entry.stackTrace?.callFrames?.some(frame=>frame.functionName==='require.load')??false,
    inline:!entry.url,
  }));
  await cdp.send('Debugger.enable');
  await cdp.send('Profiler.enable');
  await cdp.send('Profiler.start');
  await page.goto(url,{waitUntil:'domcontentloaded'});
  await new Promise(resolve=>setTimeout(resolve,6500));
  console.log('::notice::storage '+JSON.stringify([path,await page.evaluate(()=>window.pagespeedBundleStats)]));
  const {profile:cpu}=await cdp.send('Profiler.stop');
  const evalHits=new Map();
  for(const node of cpu.nodes){
    const id=node.callFrame.scriptId;
    if(node.hitCount&&scripts.get(id)?.inline&&Number(id)>0){
      evalHits.set(id,(evalHits.get(id)??0)+node.hitCount);
    }
  }
  const modules=[];
  const jqueryIds=new Set();
  const idPattern=/^[A-Za-z0-9_@/.-]{2,100}$/;
  for(const [id,count] of [...evalHits].sort((a,b)=>b[1]-a[1]).slice(0,20)){
    if(!scripts.get(id)?.parent)continue;
    const source=(await cdp.send('Debugger.getScriptSource',{scriptId:id})).scriptSource??'';
    const name=source.match(/\bdefine\s*\(\s*['"]([A-Za-z0-9_@/.-]{2,100})['"]\s*,/)?.[1]??null;
    const dependencyList=source.match(/\bdefine\s*\(\s*(?:['"][A-Za-z0-9_@/.-]{2,100}['"]\s*,\s*)?\[([^\]]{0,1800})\]/)?.[1]??'';
    const deps=[...dependencyList.matchAll(/['"]([A-Za-z0-9_@/.-]{2,100})['"]/g)]
      .map(value=>value[1]).filter(dependency=>idPattern.test(dependency)).slice(0,6);
    modules.push({name,deps,hits:count});
    if(name==='jquery')jqueryIds.add(id);
  }
  console.log('::notice::CPU loader modules '+JSON.stringify([path,modules]));
  const parents=new Map();
  const byId=new Map(cpu.nodes.map(node=>[node.id,node]));
  for(const node of cpu.nodes)for(const child of node.children??[])parents.set(child,node);
  const ownFunctions=new Map();
  const callers=new Map();
  const clean=name=>/^[\w.$<> -]{1,60}$/.test(name)?name:'anonymous';
  for(const [id,node] of byId){
    if(!node.hitCount||!jqueryIds.has(node.callFrame.scriptId))continue;
    const fn=clean(node.callFrame.functionName);
    ownFunctions.set(fn,(ownFunctions.get(fn)??0)+node.hitCount);
    let parent=parents.get(id);
    while(parent&&(jqueryIds.has(parent.callFrame.scriptId)||Number(parent.callFrame.scriptId)===0))parent=parents.get(parent.id);
    if(!parent)continue;
    const frame=parent.callFrame;
    const bucket=JSON.stringify([frame.scriptId,clean(frame.functionName),
      frame.url.match(/\/static\/[^?#]+\/([^/?#]+\.js)$/)?.[1]??null]);
    callers.set(bucket,(callers.get(bucket)??0)+node.hitCount);
  }
  const topEntries=entries=>[...entries].sort((a,b)=>b[1]-a[1]).slice(0,8);
  const origins=[];
  for(const [key,hits] of topEntries(callers)){
    const [id,fn,file]=JSON.parse(key);
    const script=scripts.get(id);
    let module=null,dependencies=[];
    if(script?.inline&&script.parent){
      const code=(await cdp.send('Debugger.getScriptSource',{scriptId:id})).scriptSource??'';
      module=code.match(/\bdefine\s*\(\s*['"]([A-Za-z0-9_@/.-]{2,100})['"]\s*,/)?.[1]??null;
      const list=code.match(/\bdefine\s*\(\s*(?:['"][A-Za-z0-9_@/.-]{2,100}['"]\s*,\s*)?\[([^\]]{0,1800})\]/)?.[1]??'';
      dependencies=[...list.matchAll(/['"]([A-Za-z0-9_@/.-]{2,100})['"]/g)].map(value=>value[1]).slice(0,8);
    }
    origins.push({module,fn,file,dependencies,hits});
  }
  console.log('::notice::CPU jQuery callers '+JSON.stringify([path,topEntries(ownFunctions),origins]));
  await cdp.send('Debugger.disable');
  const {metrics}=await cdp.send('Performance.getMetrics');
  const counters=Object.fromEntries(metrics.filter(metric=>[
    'LayoutCount','RecalcStyleCount','LayoutDuration','RecalcStyleDuration','ScriptDuration','TaskDuration',
  ].includes(metric.name)).map(metric=>[metric.name,Number(metric.value.toFixed(5))]));
  console.log('::notice::CPU page counters '+JSON.stringify([path,counters]));
  const framesByBlocking=await page.evaluate(()=>window.pagespeedLongFrames
    .slice().sort((a,b)=>b[2]-a[2]).slice(0,6));
  console.log('::notice::CPU long frames '+JSON.stringify([path,framesByBlocking]));
  const navigationMicros=metrics.find(metric=>metric.name==='NavigationStart')?.value*1e6;
  const longTasks=await page.evaluate(()=>window.pagespeedLongTasks.slice().sort((a,b)=>a[0]-b[0]));
  const framesById=new Map(cpu.nodes.map(node=>[node.id,node.callFrame]));
  const samplesByTask=longTasks.map(()=>new Map());
  if(Number.isFinite(navigationMicros)){
    let sampleTime=cpu.startTime;
    for(const [index,sample] of (cpu.samples??[]).entries()){
      sampleTime+=cpu.timeDeltas?.[index]??0;
      const navigationTime=(sampleTime-navigationMicros)/1000;
      const task=longTasks.findIndex(([start,duration])=>navigationTime>=start&&navigationTime<start+duration);
      if(task<0)continue;
      const frame=framesById.get(sample);
      const bundle=frame?.url.match(/\/static\/[^?#]+\/([^/?#]+\.js)$/)?.[1];
      if(!bundle)continue;
      const fn=/^[\w.$<> -]{1,60}$/.test(frame.functionName)?frame.functionName:'anonymous';
      const key=bundle+' '+fn;
      samplesByTask[task].set(key,(samplesByTask[task].get(key)||0)+1);
    }
  }
  const taskSummary=longTasks.map(([start,duration],index)=>[
    Math.round(start),Math.round(duration),[...samplesByTask[index]].sort((a,b)=>b[1]-a[1]).slice(0,4)
  ]).sort((a,b)=>b[1]-a[1]).slice(0,8);
  console.log('::notice::CPU long tasks '+JSON.stringify([path,taskSummary]));
  const bundles=new Map(),frames=new Map();
  for(const entry of cpu.nodes){
    const frame=entry.callFrame;
    const file=frame.url.match(/\/static\/[^?#]+\/([^/?#]+\.js)$/)?.[1];
    if(!file || !entry.hitCount)continue;
    bundles.set(file,(bundles.get(file)||0)+entry.hitCount);
    const fn=/^[\w.$<> -]{1,60}$/.test(frame.functionName)?frame.functionName:'anonymous';
    const key=file+' '+fn;
    frames.set(key,(frames.get(key)||0)+entry.hitCount);
  }
  const top=m=>[...m].sort((a,b)=>b[1]-a[1]).slice(0,8);
  console.log('::notice::CPU '+JSON.stringify([path,top(bundles),top(frames)]));
 }finally{await browser.close()}
}
