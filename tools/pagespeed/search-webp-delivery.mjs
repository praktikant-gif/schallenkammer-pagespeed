import assert from 'node:assert/strict';
import {createHash} from 'node:crypto';
import {writeFile} from 'node:fs/promises';

const origin='https://pagespeed.schallenkammer.de';
const sourceSha='e89683d1f5b8479bfdb0ee49420f9e212ec2510e744affcafaff078d00ff188b';
const candidateSha='cb53a3d6caccb35ff4570ab418ee2e8c3c357ae772ce774d7e5b0301c9d3e30d';
const candidate='/media/pagespeed-search-graviflex-cb53a3d6caccb35f.webp';
const prefix='/media/catalog/product/';
const basename='graviflex-magnetsystem-mit-gummimantel-beidseitig-haftend-39147xxgp_1.png';
const imagePattern=/<img\b[^>]*\sclass=(?:"[^"]*\bproduct-image-photo\b[^"]*"|'[^']*\bproduct-image-photo\b[^']*')[^>]*>/i;
assert.ok(process.env.U && process.env.P);
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const sha=bytes=>createHash('sha256').update(bytes).digest('hex');
const get=url=>fetch(url,{headers:{authorization},redirect:'error',signal:AbortSignal.timeout(20000)});

async function search(store) {
  const response=await get(origin+(store==='en'?'/en':'')+'/catalogsearch/result/?q=Magnet');
  assert.equal(response.status,200);
  const html=await response.text();
  const first=html.match(imagePattern)?.[0]??'';
  assert.match(first,/\sfetchpriority=(["'])high\1/i);
  const src=first.match(/\ssrc=(["'])([^"']+)\1/i)?.[2];
  return {html,src};
}

try {
  if (process.argv[2]==='prepare') {
    const {src}=await search('en');
    const url=new URL(src,origin);
    assert.equal(url.origin,origin);
    assert.ok(url.pathname.startsWith(prefix));
    assert.equal(url.pathname.split('/').pop(),basename);
    assert.equal(url.search,'');
    const raw=await get(url);
    assert.equal(raw.status,200);
    assert.match(raw.headers.get('content-type'),/^image\/png/);
    const bytes=Buffer.from(await raw.arrayBuffer());
    assert.equal(sha(bytes),sourceSha);
    await writeFile(process.argv[3],bytes,{flag:'wx'});
    console.log('::notice::PageSpeed source PNG verified '+bytes.length+' bytes');
  } else {
    assert.equal(process.argv[2],'verify');
    const en=await search('en');
    const de=await search('de');
    assert.match(en.src,new RegExp(basename.replaceAll('.','\\.')+'$'));
    assert.equal(en.html.split('data-pagespeed-search-webp="1"').length,2);
    assert.ok(en.html.includes('srcset="'+candidate+'"'));
    assert.ok(!de.html.includes(candidate));
    const response=await get(origin+candidate);
    assert.equal(response.status,200);
    assert.match(response.headers.get('content-type'),/^image\/webp/);
    const bytes=Buffer.from(await response.arrayBuffer());
    assert.equal(sha(bytes),candidateSha);
    console.log('::notice::PageSpeed WebP served with original PNG fallback '+bytes.length+' bytes');
  }
} catch (error) {
  console.log('::error::PageSpeed WebP '+process.argv[2]+' '+error.name+' '+(error.code??''));
  process.exitCode=1;
}
