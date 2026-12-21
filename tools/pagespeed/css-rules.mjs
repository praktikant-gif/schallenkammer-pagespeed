import postcss from 'postcss';
import {gzipSync} from 'node:zlib';

const origin='https://pagespeed.schallenkammer.de';
const routes=['/','/magnetfolien/','/ampeln.html','/en/'];
if (!process.env.U || !process.env.P) throw Error('Missing authentication');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;

async function get(path) {
  const url=new URL(path,origin);
  if (url.origin!==origin) throw Error('Unexpected origin');
  const response=await fetch(url,{headers:{authorization},redirect:'error',signal:AbortSignal.timeout(20000)});
  if (response.status!==200) throw Error('HTTP '+response.status);
  return response.text();
}

const styles=new Map();
for (const path of routes) {
  const html=await get(path);
  const links=[...html.matchAll(/<link\b[^>]*>/gi)].map(match=>match[0]);
  const merged=links.filter(link=>/\brel=["']stylesheet["']/i.test(link)&&!/(?:\bmedia=["'](?:print|not all)|\bonload=)/i.test(link))
    .map(link=>link.match(/\shref=(["'])(.*?)\1/i)?.[2])
    .filter(href=>href)
    .map(href=>new URL(href,origin))
    .filter(url=>url.origin===origin&&url.pathname.startsWith('/static/_cache/merged/')&&url.pathname.endsWith('.css'));
  if (!merged.length) throw Error('No matching merged stylesheet');
  for (const url of merged) {
    if (!styles.has(url.href)) styles.set(url.href,[]);
    styles.get(url.href).push(path);
  }
}
for (const [url,paths] of styles) {
  const css=await get(url);
  const root=postcss.parse(css);
  let removed=0;
  function deduplicate(parent) {
    const seen=new Set();
    for (const rule of [...parent.nodes].reverse()) {
      if (rule.type==='atrule'&&/^(media|supports|container)$/.test(rule.name)&&rule.nodes) deduplicate(rule);
      if (rule.type!=='rule'||!rule.nodes?.length||rule.nodes.some(node=>node.type!=='decl')) continue;
      const key=JSON.stringify([rule.selector,rule.nodes.map(node=>[node.prop,node.value,Boolean(node.important)])]);
      if (seen.has(key)) {rule.remove();removed++;}
      else seen.add(key);
    }
  }
  deduplicate(root);
  const smaller=root.toString();
  console.log('::notice::PageSpeed merged CSS '+JSON.stringify({file:new URL(url).pathname.split('/').pop(),
    routes:[...new Set(paths)],repeatedLinks:paths.length-new Set(paths).size,removed,
    raw:[Buffer.byteLength(css),Buffer.byteLength(smaller)],gzip:[gzipSync(css).length,gzipSync(smaller).length],
  }));
}
