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
  const staticCandidates = new Set([...html.matchAll(/(?:https:\/\/pagespeed\.schallenkammer\.de)?(\/static\/(?:version[0-9]+\/)?frontend\/[\w.-]+\/[\w.-]+\/(?:de_DE|en_US)\/)/g)]
    .map(match=>new URL(match[1],origin).pathname));
  const shipped = [];
  for (const prefix of [...staticCandidates].slice(0,4)) {
    for (const filename of ['bundle_default.min.js','bundle_default.js']) {
      const url = new URL(prefix+'js/bundle/'+filename,origin);
      const response = await fetch(url,{headers:{authorization:'Basic '+credentials},redirect:'error'});
      if (!response.ok || !/javascript/.test(response.headers.get('content-type') ?? '')) {
        await response.body?.cancel();
        continue;
      }
      const body = await response.text();
      shipped.push({filename,cache:response.headers.get('cache-control'),
        gzip:gzipSync(body).length,digest:digest(body.trim()),embedded:source.includes(body.trim())});
    }
  }
  const definitions = new Map();
  const segments = [];
  const repeated = new Set();
  const keyOf = property => property?.computed ? null : property?.key?.name ?? property?.key?.value;
  const property = (object,name) => object?.type === 'ObjectExpression'
    ? object.properties.find(item=>keyOf(item)===name)?.value : null;
  let pools = 0;
  const ast = parse(source,{ecmaVersion:'latest'});
  simple(ast,{CallExpression(node) {
    if (node.callee.type !== 'MemberExpression' || node.callee.object.name !== 'require' ||
        node.callee.property.name !== 'config' || node.callee.computed) return;
    const pool = property(property(node.arguments[0],'config'),'jsbuild');
    if (pool?.type !== 'ObjectExpression') return;
    pools++;
    const statement = ast.body.find(item => item.type === 'ExpressionStatement' && item.expression === node);
    if (statement) {
      const script = source.slice(statement.start,statement.end);
      segments.push({digest:digest(script),gzip:gzipSync(script).length,entries:pool.properties.length,
        before:Buffer.byteLength(source.slice(0,statement.start)),
        after:Buffer.byteLength(source.slice(statement.end))});
      parse(source.slice(0,statement.start),{ecmaVersion:'latest'});
      parse(source.slice(statement.end),{ecmaVersion:'latest'});
    }
    for (const entry of pool.properties) {
      const name = keyOf(entry);
      const value = entry.value?.value;
      if (typeof name !== 'string' || !/^[\w/@.-]{2,130}$/.test(name) || typeof value !== 'string') continue;
      if (definitions.has(name) && definitions.get(name) !== value) repeated.add(name);
      definitions.set(name,value);
    }
  }});
  if (!pools || !definitions.size) {
    console.log('::error::PageSpeed bundle pool unavailable '+JSON.stringify({path,pools}));
    throw Error('Expected serialized jsbuild module map');
  }
  for (const id of repeated) definitions.delete(id);
  pages.push({path, sourceBytes:Buffer.byteLength(source), definitions, repeated:repeated.size,pools,segments,shipped,
    head:tag.index < html.indexOf('</head>'), defer:/\bdefer\b/.test(tag[0]), async:/\basync\b/.test(tag[0])});
}
const common = [...pages[0].definitions].filter(([name,body]) =>
  pages.slice(1).every(page=>page.definitions.get(name)===body));
const highest = [...common].sort((a,b)=>b[1].length-a[1].length)
  .slice(0,12).map(([name,value])=>[name,Buffer.byteLength(value)]);
console.log('::notice::PageSpeed jsbuild overlap '+JSON.stringify({
  store,pages:pages.map(({definitions,...page})=>({...page,modules:definitions.size})),
  common:common.length, commonDecoded:Buffer.byteLength(common.map(entry=>entry[1]).join('\n')),
  commonGzip:gzipSync(common.map(entry=>entry[1]).join('\n')).length,
  fingerprint:digest(JSON.stringify(common.map(([name,source])=>[name,digest(source)]))),largest:highest,
}));
