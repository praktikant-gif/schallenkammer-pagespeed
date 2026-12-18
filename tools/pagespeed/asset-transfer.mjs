import {brotliCompressSync, constants, gzipSync} from 'node:zlib';
import {createHash} from 'node:crypto';
import puppeteer from 'puppeteer-core';

const routes = ['/', '/en/', '/catalogsearch/result/?q=Magnet', '/en/catalogsearch/result/?q=Magnet'];
const origin = 'https://pagespeed.schallenkammer.de';
const route = routes[Number(process.argv[2])];
if (!route || !process.env.U || !process.env.P) throw Error('Missing input');
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;

const browser = await puppeteer.launch({
  executablePath: '/usr/bin/google-chrome',
  args: ['--no-sandbox', '--disable-background-networking',
    '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
});
try {
  const page = await browser.newPage();
  await page.setRequestInterception(true);
  const transfers = new Map();
  page.on('request', request => {
    const url = new URL(request.url());
    if (['about:', 'blob:', 'data:'].includes(url.protocol)) return request.continue();
    if (url.origin !== origin || !['GET', 'HEAD'].includes(request.method())) return request.abort();
    return request.continue({headers: {...request.headers(), authorization}});
  });
  page.on('response', resource => {
    const url = new URL(resource.url());
    const type = resource.request().resourceType();
    if (url.origin !== origin || !['document','stylesheet','script','font'].includes(type)) return;
    const headers = resource.headers();
    const encoding = String(headers['content-encoding'] ?? 'identity').toLowerCase();
    const name = type === 'document' ? 'document' : url.pathname.split('/').pop();
    transfers.set(url.href, {type,name,encoding:['br','gzip','zstd','deflate','identity'].includes(encoding) ? encoding : 'other',
      status:resource.status()});
  });
  const response = await page.goto(origin + route, {waitUntil:'networkidle2', timeout:45000});
  if (response.status() !== 200 || page.url() !== origin + route) throw Error('Unexpected page');
  await page.waitForSelector('.page-wrapper');
  const timings = await page.evaluate(() => [...performance.getEntriesByType('navigation'),
    ...performance.getEntriesByType('resource')].filter(entry=>entry.name.startsWith(location.origin))
    .map(entry=>[entry.name, {
      transfer:entry.transferSize, encoded:entry.encodedBodySize, decoded:entry.decodedBodySize,
      start:Math.round(entry.startTime), end:Math.round(entry.responseEnd), protocol:entry.nextHopProtocol,
    }]));
  const inventory = timings.flatMap(([url,timing]) => transfers.has(url) ? [{...transfers.get(url),...timing}] : []);
  console.log('::notice::PageSpeed asset transfer '+JSON.stringify({route,inventory:inventory.slice(0,14)}));
  const compare = [];
  for (const kind of ['script','stylesheet']) {
    const entry = timings.filter(([address]) => transfers.get(address)?.type === kind)
      .sort((a,b) => b[1].encoded - a[1].encoded)[0];
    if (!entry || !new URL(entry[0]).pathname.includes('/static/')) continue;
    const values = [];
    let fingerprint;
    for (const encoding of ['gzip','br']) {
      const probe = await fetch(entry[0], {redirect:'error',headers:{authorization,'accept-encoding':encoding}});
      if (!probe.ok) throw Error('Static asset fetch failed');
      const body = Buffer.from(await probe.arrayBuffer());
      const hash = createHash('sha256').update(body).digest('hex');
      if (fingerprint && hash !== fingerprint) throw Error('Negotiation changed decoded contents');
      fingerprint = hash;
      const actual = probe.headers.get('content-encoding') ?? 'identity';
      values.push({requested:encoding,actual,
        reportedLength:Number(probe.headers.get('content-length')) || null});
      if (encoding === 'br') {
        compare.push({kind,current:entry[1].encoded,decoded:body.length,
          gzipLevel6:gzipSync(body,{level:6}).length,
          brotliLevel5:brotliCompressSync(body,{params:{[constants.BROTLI_PARAM_QUALITY]:5}}).length,
          brotliLevel9:brotliCompressSync(body,{params:{[constants.BROTLI_PARAM_QUALITY]:9}}).length,negotiated:values});
      }
    }
  }
  console.log('::notice::PageSpeed static encoding comparison '+JSON.stringify({route,compare}));
} finally {
  await browser.close();
}
