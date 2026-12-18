import {connect} from 'node:http2';
import {once} from 'node:events';
import {setTimeout as delay} from 'node:timers/promises';

const origin='https://pagespeed.schallenkammer.de';
const routes=[
  ['de','control','/magnetfolien/'],
  ['de','search','/catalogsearch/result/?q=Magnet'],
  ['de','filtered','/catalogsearch/result/index/?cat=3&q=Magnet'],
  ['en','control','/en/magnetfolien/'],
  ['en','search','/en/catalogsearch/result/?q=Magnet'],
  ['en','filtered','/en/catalogsearch/result/index/?cat=3&q=Magnet'],
];
if (!process.env.U || !process.env.P) throw Error('Missing authentication');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;

const ms=(since)=>Math.round(performance.now()-since);
const cacheHint=value=>String(value??'').match(/\b(HIT|MISS|PASS|BYPASS|DYNAMIC)\b/i)?.[1]?.toUpperCase()??null;

function sample(session,[language,kind,path],round,repeat) {
  return new Promise((resolve,reject)=>{
    const start=performance.now();
    const stream=session.request({':path':path,authorization,'accept-encoding':'gzip'});
    let observation,bytes=0;
    stream.setTimeout(15000,()=>stream.destroy(new Error('Request timeout')));
    stream.once('response',headers=>{
      const control=String(headers['cache-control']??'');
      observation={language,kind,path,round,repeat,ttfb:ms(start),status:headers[':status'],
        magento:cacheHint(headers['x-magento-cache-debug']),proxy:cacheHint(headers['x-cache']),
        age:/^\d+$/.test(headers.age??'')?Number(headers.age):null,
        private:/\bprivate\b/i.test(control),noStore:/\bno-store\b/i.test(control),
        noCache:/\bno-cache\b/i.test(control),setsCookie:headers['set-cookie']!==undefined,
        encoding:headers['content-encoding']==='gzip'?'gzip':'identity'};
    });
    stream.on('data',chunk=>{bytes+=chunk.length;});
    stream.once('error',reject);
    stream.once('end',()=>resolve({...observation,bytes,complete:ms(start)}));
    stream.end();
  });
}

const pairs=[[routes[0],routes[1]],[routes[3],routes[4]],
  [routes[1],routes[2]],[routes[4],routes[5]]];
const observationsByRoute=new Map();
let invalid=false;
for (let round=1;round<=3;round++) {
  for (const [index,pair] of pairs.entries()) {
    const order=(round+index)%2?pair:[...pair].reverse();
    let complete=false;
    for (let attempt=1;attempt<=2&&!complete;attempt++) {
      const started=performance.now();
      const session=connect(origin,{settings:{enablePush:false}});
      session.setTimeout(18000,()=>session.destroy(new Error('Connection timed out')));
      session.on('error',()=>{});
      try {
        await once(session,'connect');
        const tls=ms(started), observations=[];
        for (const [repeat,route] of order.entries()) {
          if (session.closed||session.destroyed) throw Error('HTTP/2 session closed');
          const observation=await sample(session,route,round,repeat+1);
          if (observation.status!==200||!observation.bytes) throw Error('Unexpected storefront response');
          observations.push(observation);
          if (!repeat) await delay(350);
        }
        for (const observation of observations) {
          const records=observationsByRoute.get(observation.path)??[];
          records.push({tls,pair:index,...observation});
          observationsByRoute.set(observation.path,records);
        }
        complete=true;
      } catch (error) {
        console.log('::notice::Origin timing retry '+JSON.stringify({round,pair:index,attempt,error:error.code??error.name}));
      } finally {session.destroy();}
    }
    if (!complete) {
      console.log('::error::Incomplete origin timing pair '+round+'/'+index);
      invalid=true;
    }
    await delay(350);
  }
}
for (const [path,observations] of observationsByRoute) {
  console.log('::notice::PageSpeed reused origin group '+JSON.stringify({path,observations}));
}
if (invalid || [...observationsByRoute.values()].flat().length!==24) process.exitCode=1;
