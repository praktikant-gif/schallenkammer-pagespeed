import postcss from 'postcss';
import {gzipSync} from 'node:zlib';

const origin='https://pagespeed.schallenkammer.de';
const routes=['/whiteboards/glassboards/','/magnetfolien/','/ampeln.html','/alle-produkte/'];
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
    .filter(url=>url.origin===origin&&/^\/static\/(?:version[0-9]+\/)?_cache\/merged\//.test(url.pathname)&&url.pathname.endsWith('.css'));
  if (!merged.length) throw Error('No matching merged stylesheet');
  for (const url of merged) {
    if (!styles.has(url.href)) styles.set(url.href,[]);
    styles.get(url.href).push(path);
  }
}
// Count independently identifiable CSS families without changing the served stylesheet.
const families = {
  fontAwesome: /(?:^|[^\w-])\.(?:fa(?:-[\w-]+)?|fab|fad|fal|far|fas|fat)(?![\w-])/,
  motion: /(?:^|[^\w-])\.(?:animated|animate__[\w-]+)(?![\w-])/,
  checkout: /(?:^|[^\w-])\.(?:checkout-index-index|checkout-cart-index|opc-wrapper|opc-progress-bar)(?![\w-])/,
  account: /(?:^|[^\w-])\.(?:customer-account|account-nav|account-dashboard)(?![\w-])/,
  pageBuilder: /(?:\[data-content-type\b|\.pagebuilder-[\w-]+)/,
};
for (const [url, paths] of styles) {
  const css = await get(url);
  const root = postcss.parse(css);
  const profile = {};
  for (const [name, pattern] of Object.entries(families)) {
    const candidate = root.clone();
    const counts = { rules: 0, bytes: 0 };
    candidate.walkRules((rule) => {
      if (!rule.selectors.every((selector) => pattern.test(selector))) return;
      counts.rules += 1;
      counts.bytes += Buffer.byteLength(rule.toString());
      rule.remove();
    });
    profile[name] = { ...counts, gzipDifference: gzipSync(css).length - gzipSync(candidate.toString()).length };
  }
  console.log('::notice::PageSpeed CSS families ' + JSON.stringify({
    file: new URL(url).pathname.split('/').pop(),
    routes: [...new Set(paths)],
    profile,
  }));
}
