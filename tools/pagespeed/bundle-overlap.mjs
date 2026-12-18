import {createHash} from 'node:crypto';
import {gzipSync} from 'node:zlib';
import {parse} from 'acorn';
import {simple} from 'acorn-walk';

const origin = 'https://pagespeed.schallenkammer.de';
const store = Number(process.argv[2]);
if (![0,1].includes(store) || !process.env.U || !process.env.P) throw Error('Missing input');
const credentials = Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const base = store ? '/en' : '';
const routes = [base+'/',base+'/magnetfolien/',base+'/catalogsearch/result/?q=Magnet'];
async function get(url) {
  if (new URL(url).origin !== origin) throw Error('Unexpected origin');
  const response = await fetch(url,{headers:{authorization:'Basic '+credentials},redirect:'error'});
  if (!response.ok) throw Error('Bundle fetch failed');
  return response.text();
}
const digest = value => createHash('sha256').update(value).digest('hex');
const pages = [];
for (const path of routes) {
  const url = origin+path;
  const html = await get(url);
  const tags = [...html.matchAll(/<script\b[^>]*\bsrc=["']([^"']+)["'][^>]*>/gi)];
  const bundles = tags.map(tag=>({tag,url:new URL(tag[1],url)})).filter(item =>
    item.url.origin === origin && /\/_cache\/merged\/[\da-f]+\.min\.js$/.test(item.url.pathname));
  if (bundles.length !== 1) throw Error('Could not isolate one merged bundle');
  const [{tag,url:asset}] = bundles;
  const source = await get(asset.href);
  const definitions = new Map();
  const repeated = new Set();
  simple(parse(source,{ecmaVersion:'latest'}),{CallExpression(node) {
    const name = node.arguments[0]?.value;
    if (node.callee.name !== 'define' || typeof name !== 'string' || !/^[\w/@.-]{2,100}$/.test(name)) return;
    if (definitions.has(name)) repeated.add(name);
    definitions.set(name,source.slice(node.start,node.end));
  }});
  for (const id of repeated) definitions.delete(id);
  pages.push({path, sourceBytes:Buffer.byteLength(source), definitions, repeated:repeated.size,
    head:tag.index < html.indexOf('</head>'), defer:/\bdefer\b/.test(tag[0]), async:/\basync\b/.test(tag[0])});
}
const common = [...pages[0].definitions].filter(([name,body]) =>
  pages.slice(1).every(page=>page.definitions.get(name)===body));
const highest = [...common].sort((a,b)=>b[1].length-a[1].length)
  .slice(0,12).map(([name,value])=>[name,Buffer.byteLength(value)]);
console.log('::notice::PageSpeed bundle overlap '+JSON.stringify({
  store,pages:pages.map(({definitions,...page})=>({...page,modules:definitions.size})),
  common:common.length, commonDecoded:Buffer.byteLength(common.map(entry=>entry[1]).join('\n')),
  commonGzip:gzipSync(common.map(entry=>entry[1]).join('\n')).length,
  fingerprint:digest(JSON.stringify(common.map(([name,source])=>[name,digest(source)]))),largest:highest,
}));
