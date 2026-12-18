import {createHash} from 'node:crypto';
import {gzipSync} from 'node:zlib';
import {parse} from 'acorn';
import {simple} from 'acorn-walk';
import puppeteer from 'puppeteer-core';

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
const browserInputs = [];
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
  const exact = [];
  for (const prefix of [...staticCandidates].slice(0,4)) {
    for (const filename of ['bundle_default.min.js','bundle_default.js']) {
      const url = new URL(prefix+'js/bundle/'+filename,origin);
      const response = await fetch(url,{headers:{authorization:'Basic '+credentials},redirect:'error'});
      if (!response.ok || !/javascript/.test(response.headers.get('content-type') ?? '')) {
        await response.body?.cancel();
        continue;
      }
      const body = await response.text();
      const part = body.trim();
      const start = source.indexOf(part);
      if (part && start > 0 && source.indexOf(part,start+part.length) === -1) {
        const before = source.slice(0,start);
        const after = source.slice(start+part.length);
        if (after.trim()) {
          parse(before,{ecmaVersion:'latest'});
          parse(part,{ecmaVersion:'latest'});
          parse(after,{ecmaVersion:'latest'});
          exact.push({url:url.href,before,after});
        }
      }
      shipped.push({filename,cache:response.headers.get('cache-control'),
        gzip:gzipSync(body).length,digest:digest(body.trim()),embedded:source.includes(body.trim())});
    }
  }
  if (exact.length === 1 && html.includes(tag[0]+'</script>') && !/\b(?:async|defer|integrity|nonce)\s*(?:=|>)/i.test(tag[0])) {
    browserInputs.push({url,html,asset:asset.href,tag:tag[0],parts:exact[0]});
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

if (browserInputs.length === 0) throw Error('No safe exact bundle split found');
for (const profile of ['mobile','desktop']) {
  for (let pair = 0; pair < 3; pair++) {
    const variants = pair % 2 ? ['candidate','control'] : ['control','candidate'];
    const snapshots = new Map();
    for (const variant of variants) {
      const browser = await puppeteer.launch({
        executablePath:'/usr/bin/google-chrome',
        args:['--no-sandbox','--disable-background-networking',
          '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
      });
      let stage = 'browser';
      let route = '';
      try {
        const page = await browser.newPage();
        const mobile = profile === 'mobile';
        await page.setViewport({width:mobile ? 412 : 1350,height:823,deviceScaleFactor:1,isMobile:mobile,hasTouch:mobile});
        if (mobile) {
          const cdp = await page.createCDPSession();
          await cdp.send('Emulation.setCPUThrottlingRate',{rate:4});
        }
        await page.evaluateOnNewDocument(() => {
          window.bundleTiming = {lcp:0};
          new PerformanceObserver(entries => {
            for (const entry of entries.getEntries()) window.bundleTiming.lcp = Math.round(entry.startTime);
          }).observe({type:'largest-contentful-paint',buffered:true});
        });
        let active;
        const errors = [];
        page.on('pageerror',error => errors.push(digest(error.message)));
        await page.setRequestInterception(true);
        page.on('request',req => {
          const address = new URL(req.url());
          if (['about:','blob:','data:'].includes(address.protocol)) return req.continue();
          if (address.origin !== origin || !['GET','HEAD'].includes(req.method())) return req.abort();
          if (req.isNavigationRequest() && active?.url === req.url()) {
            return req.respond({status:200,contentType:'text/html; charset=utf-8',body:active.html});
          }
          if (active?.segments.has(req.url())) {
            return req.respond({status:200,contentType:'application/javascript',body:active.segments.get(req.url())});
          }
          return req.continue({headers:{...req.headers(),authorization:'Basic '+credentials}});
        });
        for (const input of browserInputs) {
          const {url,html,parts,tag,asset} = input;
          route = new URL(url).pathname;
          stage = 'navigation';
          const beforeUrl = origin+'/.pagespeed-audit/'+digest(parts.before)+'.js';
          const afterUrl = origin+'/.pagespeed-audit/'+digest(parts.after)+'.js';
          active = {url,html,segments:new Map()};
          if (variant === 'candidate') {
            active.html = html.replace(tag+'</script>',[beforeUrl,parts.url,afterUrl].map(href => tag.replace(
              /\bsrc=(["'])[^"']+\1/i, (_match, quote) => 'src='+quote+href+quote
            )+'</script>').join(''));
            active.segments = new Map([[beforeUrl,parts.before],[afterUrl,parts.after]]);
          }
          errors.length = 0;
          const response = await page.goto(url,{waitUntil:'load',timeout:45000});
          if (response.status() !== 200 || page.url() !== url) throw Error('Unexpected navigation response');
          stage = 'RequireJS';
          await page.waitForFunction(() => window.requirejs?.s?.contexts?._?.config?.config?.jsbuild &&
            document.querySelector('main')?.textContent.trim(),{timeout:10000});
          await new Promise(resolve=>setTimeout(resolve,750));
          const observed = await page.evaluate((shared,original) => {
            const context = window.requirejs.s.contexts._;
            const modules = Object.entries(context.config.config.jsbuild).sort(([a],[b])=>a.localeCompare(b));
            const main = document.querySelector('main');
            const resource = performance.getEntriesByName(shared,'resource')[0];
            return {modules,title:document.title,heading:main.querySelector('h1')?.innerText.trim(),
              links:[...main.querySelectorAll('.product-item-link')].map(link=>link.getAttribute('href')),
              cards:main.querySelectorAll('.product-item-info').length,
              sharedTransfer:resource?.transferSize ?? null,
              originalRequests:performance.getEntriesByName(original,'resource').length,
              lcp:window.bundleTiming.lcp};
          },parts.url,asset);
          const modules = digest(JSON.stringify(observed.modules));
          const content = digest(JSON.stringify([observed.title,observed.heading,observed.links,observed.cards]));
          stage = 'resource check';
          const key = new URL(url).pathname;
          if (!observed.modules.length || (variant==='control' && observed.originalRequests!==1) ||
              (variant==='candidate' && (observed.sharedTransfer===null || observed.originalRequests!==0))) {
            console.log('::error::PageSpeed bundle resource counts '+JSON.stringify({route,profile,variant,modules:observed.modules.length,original:observed.originalRequests,shared:observed.sharedTransfer}));
            throw Error('Bundle resources differ from intended treatment');
          }
          const snapshot = {modules,content,errors:[...new Set(errors)].sort().join(',')};
          const previous = snapshots.get(key);
          stage = 'browser parity';
          if (previous && JSON.stringify(previous) !== JSON.stringify(snapshot)) {
            console.log('::error::PageSpeed bundle comparison '+JSON.stringify({route,profile,variant,modules:previous.modules===modules,content:previous.content===content,errors:previous.errors===snapshot.errors}));
            throw Error('Module, content or JavaScript error parity failed for '+key);
          }
          snapshots.set(key,snapshot);
          console.log('::notice::PageSpeed shared bundle browser '+JSON.stringify({
            key,profile,variant,pair:pair+1,lcp:observed.lcp,modules:observed.modules.length,cards:observed.cards,
            sharedTransfer:observed.sharedTransfer,errors:new Set(errors).size,
          }));
        }
      } catch (error) {
        console.log('::error::PageSpeed bundle browser interrupted '+JSON.stringify({route,profile,variant,stage,timeout:error.name==='TimeoutError'}));
        throw new Error('Shared bundle browser gate failed');
      } finally {
        await browser.close();
      }
    }
  }
}
