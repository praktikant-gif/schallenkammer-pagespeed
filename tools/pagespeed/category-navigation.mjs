import {createHash} from 'node:crypto';
import {readFileSync,writeFileSync} from 'node:fs';

const origin='https://pagespeed.schallenkammer.de';
const routes=['/magnetfolien/','/magnetsysteme/topfmagnete/','/whiteboards/glassboards/','/en/magnetfolien/','/en/magnetsysteme/topfmagnete/'];
if (!process.env.U||!process.env.P) throw Error('Missing authentication');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const [phase,baselineFile]=process.argv.slice(2);
const signatures=[];
for (const path of routes) {
  const started=performance.now();
  const response=await fetch(origin+path,{headers:{authorization},redirect:'error',signal:AbortSignal.timeout(20000)});
  const ttfb=Math.round(performance.now()-started);
  if (response.status!==200) throw Error('HTTP '+response.status);
  const html=await response.text();
  const lists=[...html.matchAll(/<div\s+class=["']categorylist["'][^>]*>[\s\S]*?<\/ul>/gi)].map(m=>m[0]);
  const cards=[...html.matchAll(/<a\b[^>]*\bclass=["'][^"']*product-item-link[^"']*["'][^>]*>/gi)].map(m=>m[0]);
  const panels=[...html.matchAll(/<div\b[^>]*\bclass=["']individual-request-img["'][^>]*>([\s\S]*?)<\/div>/gi)];
  const layerCount=[...html.matchAll(/\bid=["']layered-filter-block["']/gi)].length;
  const panelImages=panels.flatMap(panel=>[...panel[1].matchAll(/<img\b[^>]*>/gi)].map(m=>m[0]));
  const panelSources=panelImages.filter(img=>/\s+src=["'][^"']+["']/i.test(img)).length;
  const lazyPanels=panelImages.filter(img=>/\sloading=["']lazy["']/i.test(img)).length;
  const signature=createHash('sha256').update(JSON.stringify([lists,cards])).digest('hex');
  signatures.push(signature);
  console.log('::notice::PageSpeed category navigation '+JSON.stringify({phase:phase??'inventory',path,ttfb,
    copies:lists.length,unique:new Set(lists).size,cards:cards.length,layerCount,panelSources,lazyPanels,signature}));
}
if (phase==='before') writeFileSync(baselineFile,JSON.stringify(signatures),{flag:'wx'});
if (phase==='after'&&readFileSync(baselineFile,'utf8')!==JSON.stringify(signatures)) throw Error('Category navigation or product links changed');
