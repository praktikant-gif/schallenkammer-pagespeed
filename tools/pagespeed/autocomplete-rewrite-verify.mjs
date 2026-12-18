import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
import {readFileSync,writeFileSync} from 'node:fs';
import {performance} from 'node:perf_hooks';

const [phase,baselinePath]=process.argv.slice(2);
assert.ok(['before','after'].includes(phase) && baselinePath && process.env.U && process.env.P);
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const origin='https://pagespeed.schallenkammer.de';
const rows=[];
for (const [locale,prefix] of [['de',''],['en','/en']]) {
  const routes={home:prefix+'/',search:prefix+'/catalogsearch/result/?q=Magnet',
    filtered:prefix+'/catalogsearch/result/index/?cat=3&q=Magnet'};
  for (const [type,path] of Object.entries(routes)) {
    const start=performance.now();
    const response=await fetch(origin+path,{headers:{authorization},redirect:'error'});
    const ttfb=Math.round(performance.now()-start);
    assert.equal(response.status,200);
    assert.equal(response.url,origin+path);
    const html=await response.text();
    const match=html.match(/let\s+parentProducts\s*=\s*(\{[^\n]*?\})\s*%>/);
    assert.ok(match,'Autocomplete parent URL template missing');
    const map=JSON.parse(match[1]);
    const entries=Object.entries(map);
    assert.ok(entries.length && entries.every(([key,value])=>/^[0-9]+$/.test(key)&&
      typeof value==='string' && value.length>0),'Autocomplete data invalid');
    assert.ok(!html.includes('pagespeed-parent-map:'),'Probe present in ordinary response');
    const hash=createHash('sha256').update(match[1]).digest('hex');
    rows.push({locale,type,count:entries.length,hash,ttfb});
  }
}
if (phase==='before') {
  writeFileSync(baselinePath,JSON.stringify(rows),{flag:'wx'});
} else {
  const signatures=items=>items.map(({ttfb,...fields})=>fields);
  const before=JSON.parse(readFileSync(baselinePath,'utf8'));
  assert.ok(JSON.stringify(signatures(rows))===JSON.stringify(signatures(before)),'Autocomplete destination map changed');
}
console.log('::notice::PageSpeed autocomplete maps '+JSON.stringify({
  phase,routes:rows.map(({hash,...measure})=>measure),
}));
