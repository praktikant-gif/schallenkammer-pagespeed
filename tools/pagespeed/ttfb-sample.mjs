import {spawnSync} from 'node:child_process';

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
  const result = spawnSync('curl', [
    '--config', '-', '--silent', '--show-error', '--max-time', '15',
    '--dump-header', '-', '--output', '/dev/null',
    '--write-out', '\nCODE=%{http_code} TLS=%{time_appconnect} FIRST=%{time_starttransfer}\n',
    origin + path,
  ], {input: 'header = "Authorization: ' + authorization + '"\n', encoding: 'utf8'});
  const data = result.stdout || '';
  const measures = data.match(/CODE=(\d+) TLS=([\d.]+) FIRST=([\d.]+)/);
  if (!measures || result.status !== 0) return {exit: result.status, status: null};
  const headers = data.split(/\r?\n/).reduce((values, line) => {
    const header = line.match(/^([a-z0-9-]+):\s*(.*)$/i);
    if (header) values.set(header[1].toLowerCase(), header[2]);
    return values;
  }, new Map());
  const cache = value => String(value ?? '').toUpperCase().match(/\b(HIT|MISS|PASS|BYPASS|DYNAMIC)\b/)?.[1] ?? null;
  const tls = Math.round(Number(measures[2]) * 1000);
  const ttfb = Math.round(Number(measures[3]) * 1000);
  return {
    status: Number(measures[1]), ttfb, tls, afterTls: ttfb - tls,
    magento: cache(headers.get('x-magento-cache-debug')),
    proxy: cache(headers.get('x-cache')),
    privacy: /\b(private|no-store|no-cache)\b/i.test(headers.get('cache-control') ?? ''),
    setsCookie: headers.has('set-cookie'),
  };
}

const results = new Map(routes.map(path => [path, []]));
for (let repeat = 0; repeat < 5; repeat++) {
  for (const path of routes) {
    results.get(path).push(sample(path));
  }
}
for (const [path, observations] of results) {
  console.log('::notice::PageSpeed TTFB ' + JSON.stringify({path, observations}));
}
if ([...results.values()].flat().some(sample => sample.status !== 200)) {
  throw Error('Unexpected response status');
}
