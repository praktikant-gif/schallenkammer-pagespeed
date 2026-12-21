import {createHash} from 'node:crypto';
import {readFileSync,writeFileSync} from 'node:fs';

const [phase,baselineFile]=process.argv.slice(2);
if (!['before','after'].includes(phase)||!baselineFile||!process.env.U||!process.env.P) throw Error('Missing input');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const root='https://pagespeed.schallenkammer.de';
const routes=['/ampeln.html','/magnetfolie-190-roh.html','/magnetsystem-topfmagnet-mit-magnetkern-aus-ferrit.html','/en/traffic-lights.html'];
const observations=[];
try {
  for (const [index,route] of routes.entries()) {
    const started=performance.now();
    const response=await fetch(root+route,{headers:{authorization},redirect:'error',signal:AbortSignal.timeout(20000)});
    const ttfb=Math.round(performance.now()-started);
    if (response.status!==200) throw Error('HTTP '+response.status);
    const html=await response.text();
    const placeholder=html.match(/<div\b[^>]*\bdata-gallery-role=["']gallery-placeholder["'][^>]*>[\s\S]*?<\/div>/i)?.[0];
    const inits=[...html.matchAll(/<script\b[^>]*type=(["'])text\/x-magento-init\1[^>]*>([\s\S]*?)<\/script>/gi)]
      .map(match=>match[2]).filter(script=>/mage\/gallery\/gallery|swatch-renderer|attribute-update/.test(script))
      .map(script=>JSON.parse(script));
    const marker=html.includes('<!-- pagespeed-gallery-single-pass -->');
    const hasTier=html.includes('tier-prices-template');
    if (!placeholder||inits.length<2||marker!==(phase==='before')) throw Error('Expected gallery and variant configuration missing on route '+index);
    const signature=createHash('sha256').update(JSON.stringify([placeholder,inits,hasTier])).digest('hex');
    observations.push(signature);
    console.log('::notice::PageSpeed gallery parity '+JSON.stringify({phase,index,ttfb,marker,hasTier,signature}));
  }
  if (phase==='before') writeFileSync(baselineFile,JSON.stringify(observations),{flag:'wx'});
  else if (JSON.stringify(observations)!==readFileSync(baselineFile,'utf8')) throw Error('Gallery, variant, or tier configuration changed');
} catch(error) {
  console.log('::error::Gallery '+phase+' '+error.name+' '+error.message);
  process.exitCode=1;
}
