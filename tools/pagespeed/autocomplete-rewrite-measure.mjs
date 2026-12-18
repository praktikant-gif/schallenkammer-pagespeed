import assert from 'node:assert/strict';
import {createHash,randomBytes} from 'node:crypto';
import {performance} from 'node:perf_hooks';

const store=Number(process.argv[2]);
assert.ok([0,1].includes(store) && process.env.U && process.env.P);
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const url='https://pagespeed.schallenkammer.de'+(store?'/en':'')+'/catalogsearch/result/index/?cat=3&q=Magnet';
const samples=[];
let signature=null;
const digest=value=>createHash('sha256').update(value).digest('hex');
for (let pair=1;pair<=3;pair++) {
  for (const variant of pair%2?['control','batched']:['batched','control']) {
    const nonce='pmap-'+randomBytes(12).toString('hex');
    const start=performance.now();
    const response=await fetch(url,{headers:{
      authorization,'x-pagespeed-parent-map':nonce,'x-pagespeed-parent-variant':variant,
    },redirect:'error'});
    const ttfb=Math.round(performance.now()-start);
    assert.equal(response.status,200);
    assert.equal(response.url,url);
    const html=await response.text();
    const found=html.match(/let\s+parentProducts\s*=\s*(\{[^\n]*?\})\s*\/\*\s*pagespeed-parent-map:(pmap-[a-f0-9]{24}):(batched|control):(\d+):(\d+):(\d+)\s*\*\//);
    assert.ok(found && found[2]===nonce && found[3]===variant,'Missing, unexpected or cached autocomplete marker');
    const map=JSON.parse(found[1]);
    const count=Number(found[4]);
    const preloaded=Number(found[5]);
    const elapsed=Number(found[6]);
    assert.ok(count>0 && Object.keys(map).length===count);
    assert.ok(Object.entries(map).every(([key,value])=>/^[0-9]+$/.test(key) && typeof value==='string' && value.length>0));
    const hash=digest(found[1]);
    if (signature===null) signature=hash;
    assert.ok(signature===hash,'Autocomplete URL map differs');
    assert.ok(variant==='batched' ? preloaded>0 : preloaded===0,'Unexpected rewrite preload count');
    samples.push({pair,variant,count,preloaded,elapsed,ttfb});
  }
}
const last=await fetch(url,{headers:{authorization},redirect:'error'});
assert.equal(last.status,200);
const ordinary=await last.text();
assert.ok(!ordinary.includes('pagespeed-parent-map:'),'Marker leaked into ordinary response');
console.log('::notice::PageSpeed autocomplete rewrite paired '+JSON.stringify({store:store?'en':'de',samples,signature}));
