// Read-only delivery diagnosis: full page cache hits (from the age of the Expires header) and an
// inventory of images, scripts and forms. The previous add-to-cart test is in commit 8eeb8c27c.
const origin = 'https://pagespeed.schallenkammer.de';
const groups = [
  ['/', '/magnetfolien/', '/ampeln.html', '/catalogsearch/result/?q=Magnet'],
  ['/magnete-fuer-lean-management', '/glas-whiteboard-premium.html', '/alle-produkte/', '/magnethaftflachen/'],
  ['/magnetfolien/magnetfolie-selbstklebend/', '/glas-whiteboard.html', '/whiteboards/glassboards/', '/anwendungsbeispiele'],
  ['/en/', '/en/magnetfolien/', '/en/traffic-lights.html', '/en/alle-produkte/'],
  ['/en/magnethaftflachen/', '/en/magnete-zur-organisation/wertstrom-magnete/', '/en/magnetfolien/magnetfolie-selbstklebend/', '/en/magnetic-foil-190.html'],
];
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const say = (label, value) => console.log(`DIAG ${label}: ${typeof value === 'string' ? value : JSON.stringify(value)}`);
const agent = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/140 Mobile Safari/537.36';
async function get(path, headers = {}) {
  const start = performance.now();
  const response = await fetch(origin + path, {headers: {authorization, 'user-agent': agent, ...headers}, redirect: 'manual'});
  const ttfb = Math.round(performance.now() - start);
  const html = await response.text();
  // An uncached page carries Expires = now - 1 year. A cached page keeps the time of its creation.
  const expires = new Date(response.headers.get('expires') ?? NaN), date = new Date(response.headers.get('date') ?? Date.now());
  expires.setUTCFullYear(expires.getUTCFullYear() + 1);
  const cookies = response.headers.getSetCookie().map(cookie => cookie.split('=')[0]);
  return {html, cookies, info: {status: response.status, ttfb, age: Math.round((date - expires) / 1000), bytes: html.length, cookies: cookies.join(',')}};
}
const attribute = (tag, name) => tag.match(new RegExp('\\s' + name + '\\s*=\\s*(?:"([^"]*)"|\'([^\']*)\')', 'i'))?.slice(1).find(v => v !== undefined) ?? null;
const short = url => (url ?? '').replace(origin, '').slice(-90);
for (const path of groups[Number(process.argv[2])]) {
  const first = await get(path), second = await get(path), join = path.includes('?') ? '&' : '?';
  say('Cache ' + path, {erst: first.info, zweit: second.info,
    gclid: (await get(path + join + 'gclid=diag' + Date.now())).info,
    srsltid: (await get(path + join + 'srsltid=diag' + Date.now())).info,
    desktop: (await get(path, {'user-agent': agent.replace('Mobile ', '')})).info});
  const html = second.html, main = html.indexOf('id="maincontent"');
  const images = [...html.matchAll(/<img\b[^>]*>/gi)].map(match => ({at: match.index, tag: match[0]}));
  const count = list => ({n: list.length, lazy: list.filter(i => attribute(i.tag, 'loading') === 'lazy').length,
    ohneMasse: list.filter(i => !attribute(i.tag, 'width') || !attribute(i.tag, 'height')).length});
  say('Bilder ' + path, {vorMain: count(images.filter(i => i.at < main)), main: count(images.filter(i => i.at > main))});
  say('Erste Bilder ' + path, images.filter(i => i.at > main).slice(0, 6).map(i => [short(attribute(i.tag, 'src')), attribute(i.tag, 'loading'),
    attribute(i.tag, 'fetchpriority'), attribute(i.tag, 'width'), attribute(i.tag, 'height'), (attribute(i.tag, 'class') ?? '').slice(0, 40)]));
  say('Menübilder ' + path, images.filter(i => i.at < main).slice(0, 6).map(i => i.tag.slice(0, 230)));
  say('Preload ' + path, [...html.matchAll(/<link\b[^>]*rel="(?:preload|preconnect|stylesheet)"[^>]*>/gi)].map(m => m[0].replace(origin, '').slice(0, 190)));
  const scripts = [...html.matchAll(/<script\b([^>]*)>([\s\S]*?)<\/script>/gi)];
  say('Skripte extern ' + path, scripts.filter(s => /\ssrc=/.test(s[1])).map(s => s[1].replace(origin, '').trim().slice(0, 170)));
  say('Skripte inline groß ' + path, scripts.filter(s => !/\ssrc=/.test(s[1])).map(s => [s[2].length, s[2].replace(/\s+/g, ' ').slice(0, 110)]).sort((a, b) => b[0] - a[0]).slice(0, 9));
  say('Teile ' + path, {hcaptcha: (html.match(/hcaptcha/gi) ?? []).length, newsletter: /newsletter-validate-detail/.test(html), webform: (html.match(/<form\b[^>]*webform/gi) ?? []).length,
    owl: (html.match(/owl-carousel/g) ?? []).length, slick: (html.match(/data-content-type="slider"/g) ?? []).length, cookieyes: (html.match(/cookieyes[^"' ]{0,60}/gi) ?? []).slice(0, 2),
    menuKB: Math.round((html.match(/<nav class="navigation"[\s\S]*?<\/nav>/)?.[0].length ?? 0) / 1024), hintergrund: (html.match(/data-background-images='[^']{5,300}|data-background-images="[^"]{5,300}/g) ?? []).slice(0, 2)});
}
