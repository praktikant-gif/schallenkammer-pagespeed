import {request} from 'node:https';
import {performance} from 'node:perf_hooks';

const origin = 'https://pagespeed.schallenkammer.de';
const routes = [
  '/', '/en/', '/magnetfolien/', '/en/magnetfolien/',
  '/catalogsearch/result/?q=Magnet', '/en/catalogsearch/result/?q=Magnet',
  '/ampeln.html', '/en/traffic-lights.html',
];
if (!process.env.U || !process.env.P) throw Error('Missing authentication');
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;

function sample(path) {
  return new Promise((resolve, reject) => {
    const start = performance.now();
    let secure = null;
    const req = request(origin + path, {agent: false, headers: {authorization, accept: 'text/html'}}, res => {
      const ttfb = Math.round(performance.now() - start);
      const cache = value => String(value ?? '').toUpperCase().match(/\b(HIT|MISS|PASS|BYPASS|DYNAMIC)\b/)?.[1] ?? null;
      const marker = {
        status: res.statusCode,
        ttfb,
        tls: secure,
        afterTls: secure === null ? null : ttfb - secure,
        magento: cache(res.headers['x-magento-cache-debug']),
        proxy: cache(res.headers['x-cache']),
        privacy: /\b(private|no-store|no-cache)\b/i.test(res.headers['cache-control'] ?? ''),
        setsCookie: Boolean(res.headers['set-cookie']),
      };
      res.on('error', reject);
      res.on('end', () => resolve(marker));
      res.resume();
    });
    req.on('socket', socket => socket.once('secureConnect', () => { secure = Math.round(performance.now() - start); }));
    req.on('error', reject);
    req.setTimeout(15000, () => req.destroy(new Error('Response timeout')));
    req.end();
  });
}

const results = new Map(routes.map(path => [path, []]));
for (let repeat = 0; repeat < 5; repeat++) {
  for (const path of routes) {
    results.get(path).push(await sample(path));
  }
}
for (const [path, observations] of results) {
  console.log('::notice::PageSpeed TTFB ' + JSON.stringify({path, observations}));
}
if ([...results.values()].flat().some(sample => sample.status !== 200)) {
  throw Error('Unexpected response status');
}
