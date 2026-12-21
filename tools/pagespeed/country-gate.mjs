import {createHash} from 'node:crypto';
import {readFileSync,writeFileSync} from 'node:fs';

const [phase,baselineFile]=process.argv.slice(2);
if (!['before','after'].includes(phase)||!baselineFile||!process.env.U||!process.env.P) throw Error('Missing input');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const root='https://pagespeed.schallenkammer.de';
const routes=['/','/en/catalogsearch/result/?q=Magnet','/catalogsearch/result/index/?cat=3&q=Magnet'];
const observations=[];
try {
  for (const [index,route] of routes.entries()) {
    const started=performance.now();
    const response=await fetch(root+route,{headers:{authorization},redirect:'error',signal:AbortSignal.timeout(20000)});
    const ttfb=Math.round(performance.now()-started);
    if (response.status!==200) throw Error('HTTP '+response.status);
    const html=await response.text();
    const form=html.match(/<div\b[^>]*\bid=["']contact-popup-modal["'][^>]*>[\s\S]*?<\/form>/i)?.[0]??'';
    const selects=[...form.matchAll(/<select\b[^>]*>[\s\S]*?<\/select>/gi)].map(match=>match[0]);
    const country=selects.filter(select=>/value=["']DE["']/i.test(select)&&/value=["']AT["']/i.test(select)).map(select=>
      [...select.matchAll(/<option\b[^>]*>[\s\S]*?<\/option>/gi)].map(match=>match[0]));
    const marker=form.includes('<!-- pagespeed-country-selection -->');
    const hasKey=/\bname=["']form_key["']/i.test(form);
    const captcha=/captcha/i.test(form);
    if (country.length!==1||country[0].length<10||!hasKey||!captcha||marker!==(phase==='after')) {
      throw Error('Country, marker, or form protection missing on route '+index);
    }
    const signature=createHash('sha256').update(JSON.stringify(country)).digest('hex');
    observations.push(signature);
    console.log('::notice::PageSpeed country field '+JSON.stringify({phase,index,ttfb,options:country[0].length,marker,hasKey,captcha,signature}));
  }
  if (phase==='before') writeFileSync(baselineFile,JSON.stringify(observations),{flag:'wx'});
  else if (JSON.stringify(observations)!==readFileSync(baselineFile,'utf8')) throw Error('Country options or selected value changed');
} catch(error) {
  console.log('::error::Country field '+phase+' '+error.name+' '+error.message);
  process.exitCode=1;
}
