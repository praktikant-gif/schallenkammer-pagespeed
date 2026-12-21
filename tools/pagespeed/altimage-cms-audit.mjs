import { gzipSync } from 'node:zlib';

const origin = 'https://pagespeed.schallenkammer.de';
if (!process.env.U || !process.env.P) throw Error('Missing storefront authentication');
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
const paths = ['/magnete-fuer-lean-management', '/anwendungsbeispiele', '/en/magnete-fuer-lean-management', '/en/anwendungsbeispiele'];
const mapPattern = /\bvar (name|sku|color|manufacturer) = (\{[^\n]*\}|\[\]);/g;
for (const path of paths) {
  const response = await fetch(origin + path, {headers: {authorization}, redirect: 'manual', signal: AbortSignal.timeout(20000)});
  if (response.status !== 200 || !response.headers.get('content-type')?.includes('text/html')) {
    console.log('::notice::PageSpeed Altimage '+ JSON.stringify({path, status: response.status}));
    continue;
  }
  const html = await response.text();
  const scripts = [...html.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)];
  const altScript = scripts.find(([, body]) => body.includes('altnative_text_value') && body.includes('.product-items li'));
  const maps = altScript ? [...altScript[1].matchAll(mapPattern)] : [];
  const count = Object.fromEntries(maps.map(([, field, value]) => [field, Object.keys(JSON.parse(value)).length]));
  const candidate = maps.length === 4 ? html.replace(altScript[0], altScript[0].replace(mapPattern, 'var $1 = [];')) : html;
  const productInputs = [...html.matchAll(/<input\b[^>]*\bname\s*=\s*["']product["'][^>]*>/gi)].length;
  const productLists = [...html.matchAll(/\bclass\s*=\s*["'][^"']*\bproduct-items\b[^"']*["']/gi)].length;
  const mappedIds = html.match(/<input\b[^>]*\bid=["']cms_page_value["'][^>]*>/i)?.[0];
  console.log('::notice::PageSpeed Altimage '+ JSON.stringify({path, status: response.status, count,
    cmsFlag: /\bvalue=["']1["']/.test(mappedIds ?? ''), productInputs, productLists,
    htmlSaved: Buffer.byteLength(html) - Buffer.byteLength(candidate),
    gzipSaved: gzipSync(html).length - gzipSync(candidate).length}));
}
