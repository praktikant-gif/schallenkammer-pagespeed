import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { readFileSync, writeFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';

const origin = 'https://pagespeed.schallenkammer.de';
const [phase, baselineFile, packageId] = process.argv.slice(2);
const extendEnglish = packageId === '8-002';
assert(['before', 'after'].includes(phase) && baselineFile);
assert(process.env.PAGESPEED_HTTP_USER && process.env.PAGESPEED_HTTP_PASSWORD);
const credentials = process.env.PAGESPEED_HTTP_USER + ':' + process.env.PAGESPEED_HTTP_PASSWORD;
const headers = {authorization: 'Basic ' + Buffer.from(credentials).toString('base64')};
delete process.env.PAGESPEED_HTTP_USER;
delete process.env.PAGESPEED_HTTP_PASSWORD;

async function get(path, auth) {
    const url = new URL(path, origin);
    assert.equal(url.origin, origin);
    return fetch(url, {headers: auth, redirect: 'error', signal: AbortSignal.timeout(25000)});
}

assert.equal((await get('/')).status, 401);
const ordinary = '/catalogsearch/result/?q=Magnet';
const routes = [
    {path: ordinary, prune: true},
    {path: '/catalogsearch/result/?q=Magnetfolie', prune: true},
    {path: '/en/catalogsearch/result/?q=Magnet', prune: extendEnglish},
];
const signatures = [];
for (const {path, prune} of routes) {
    const response = await get(path, headers);
    assert.equal(response.status, 200);
    const html = await response.text();
    const scripts = [...html.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script\s*>/gi)]
        .filter(([,body]) => body.includes('altnative_text_value') && body.includes("$('.product-items li')"));
    assert.equal(scripts.length, 1, 'Expected one Altimage script on ' + path);
    const maps = new Map();
    const normalized = scripts[0][1].replace(
        /\bvar (name|sku|color|manufacturer) = (\{[^\r\n]*\}|\[\]);/g,
        (_, key, data) => {
            assert(!maps.has(key), 'Repeated image data map');
            maps.set(key, Object.keys(JSON.parse(data)).length);
            return 'var ' + key + ' = [];';
        }
    );
    assert.equal(maps.size, 4);
    const previouslyPruned = extendEnglish && !path.startsWith('/en/');
    if (prune && (phase === 'after' || previouslyPruned)) {
        assert([...maps.values()].every(count => count === 0), 'Product data maps still present on ' + path);
    } else {
        assert((maps.get('name') ?? 0) > 0, 'Full maps expected on ' + path);
    }

    const links = [...html.matchAll(/<a\b[^>]*\bclass=["'][^"']*product-item-link[^"']*["'][^>]*>/gi)]
        .map(match => match[0]);
    assert(links.length > 0, 'Expected search cards on ' + path);
    const images = [...html.matchAll(/<img\b[^>]*>/gi)].map(match => match[0]);
    const signature = createHash('sha256')
        .update(JSON.stringify([prune ? normalized : scripts[0][1], links, images]))
        .digest('hex');
    signatures.push(signature);
    const measured = [path, links.length, images.length, maps.get('name'), gzipSync(html).length];
    console.log('::notice::Altimage ' + phase + ' ' + JSON.stringify(measured));
}
if (phase === 'before') {
    writeFileSync(baselineFile, JSON.stringify(signatures), {flag: 'wx', mode: 0o600});
} else {
    assert.equal(readFileSync(baselineFile, 'utf8'), JSON.stringify(signatures), 'Image or search markup changed');
}
