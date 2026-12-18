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
} finally {
  await browser.close();
}
