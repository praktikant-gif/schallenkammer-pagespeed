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

let invalid=false;
for (let round=1;round<=3;round++) {
  const started=performance.now();
  const session=connect(origin,{settings:{enablePush:false}});
  try {
    await once(session,'connect');
    const tls=ms(started);
    const order=round%2?routes:[...routes].reverse();
    for (let repeat=1;repeat<=2;repeat++) {
      for (const route of order) {
        const observation=await sample(session,route,round,repeat);
        console.log('::notice::PageSpeed reused origin TTFB '+JSON.stringify({tls,...observation}));
        if (observation.status!==200||!observation.bytes) invalid=true;
        await delay(350);
      }
    }
  } catch (error) {
    console.log('::error::Origin timing '+round+' '+error.name+' '+(error.code??''));
    invalid=true;
  } finally {session.destroy();}
  if (round<3) await delay(1000);
}
if (invalid) process.exitCode=1;
