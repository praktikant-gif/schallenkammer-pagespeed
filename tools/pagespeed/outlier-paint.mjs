// Add-to-cart function check on the glass board pages. Only a synthetic guest cart is written.
import puppeteer from 'puppeteer-core';

const origin = 'https://pagespeed.schallenkammer.de';
const cases = [
  ['installiert mobil', '/whiteboards/glassboards/', true, null],
  ['installiert desktop', '/whiteboards/glassboards/', false, null],
  ['Produktseite mobil', '/glas-whiteboard.html', true, null],
  ['Produktseite desktop', '/glas-whiteboard.html', false, null],
  ['englisch mobil', '/en/whiteboards/glassboards/', true, null],
];
const [name, route, mobile, undo] = cases[Number(process.argv[2])];
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const say = (label, value) => {
  const text = typeof value === 'string' ? value : JSON.stringify(value);
  for (let at = 0; at < Math.max(text.length, 1); at += 3000) console.log(`DIAG [${name}] ${label}: ${text.slice(at, at + 3000)}`);
};
const page0 = await fetch(origin + route, {headers: {authorization}});
let html = await page0.text();
if (undo === 'css') {
  html = html.replace(/<style id="pagespeed-critical-sprint"[\s\S]*?<\/style>\s*<link[^>]*><noscript>([\s\S]*?)<\/noscript>/, '$1')
    .replace(/<style id="pagespeed-fonts"[\s\S]*?<\/style>/, '');
}
if (undo === 'loader') html = html.replace(/pagespeedLoadGlassboardFragment\((\$\([^)]*\)),\s*/g, '$1.load(');
if (undo === 'fix') {
  const source = await (await fetch('https://raw.githubusercontent.com/praktikant-gif/schallenkammer-pagespeed/' + process.env.GITHUB_SHA
    + '/app/code/Econsor/Schallenkammer/Plugin/PagespeedCriticalWhiteboards.php')).text();
  const helper = source.match(/<<<'JAVASCRIPT'\r?\n([\s\S]*?)\r?\nJAVASCRIPT;/)[1];
  let replaced = 0;
  html = html.replace(/function pagespeedLoadGlassboardFragment\([\s\S]*?\n}\n(?=<\/script)/g, () => { replaced++; return helper + '\n'; });
  say('Lader ersetzt', String(replaced));
}
if (name === 'aktuell') {
  for (const path of ['/glas-whiteboard.html', '/glas-whiteboard-premium.html']) {
    const product = await (await fetch(origin + path, {headers: {authorization}})).text();
    const start = product.indexOf('product-info-main'), button = product.indexOf('id="product-addtocart-button"'), end = product.indexOf('</form>', button);
    say('Skripte zum Formular ' + path, [...product.matchAll(/<script\b[^>]*x-magento-init[^>]*>([\s\S]*?)<\/script>/g)]
      .filter(match => /addtocart|tocart|grouped|qty|swatch|priceBox/i.test(match[1]))
      .map(match => ({position: match.index, text: match[1].replace(/\s+/g, ' ').slice(0, 350)})));
    say('Lage ' + path, {start, button, formEnd: end, bodyEnd: product.lastIndexOf('</body>'), scriptsImFormular: (product.slice(start, end).match(/<script/g) ?? []).length});
  }
}
if (name === 'englisch mobil') {
  for (const [, body] of html.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)) {
    if (/configurator|tocart|addtocart|glas-whiteboard/i.test(body)) say('Inline-Skript', body.replace(/[ \t]+/g, ' '));
  }
}
const browser = await puppeteer.launch({executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox', '--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
const page = await browser.newPage();
await page.setViewport({width: mobile ? 412 : 1350, height: 900, isMobile: mobile, hasTouch: mobile});
await page.setRequestInterception(true);
page.on('pageerror', error => say('JS-Fehler', String(error.stack ?? error).slice(0, 700)));
page.on('console', message => { if (/onfigurator|rror/.test(message.text()) && !/ERR_FAILED/.test(message.text())) say('Konsole', message.text().slice(0, 300)); });
page.on('request', request => {
  const url = new URL(request.url());
  if (['about:', 'blob:', 'data:'].includes(url.protocol)) return request.continue();
  if (url.origin !== origin) return request.abort();
  const cart = request.method() === 'POST' && /\/checkout\/cart\/add\//.test(url.pathname);
  if (cart) say('POST', url.pathname + ' ' + (request.postData() ?? '').replace(/form_key[^&]*?(?=&|------|$)/g, 'form_key').slice(0, 500));
  if (!['GET', 'HEAD'].includes(request.method()) && !cart) return request.abort();
  if (request.isNavigationRequest() && request.url() === origin + route && undo) {
    return request.respond({status: 200, contentType: 'text/html; charset=utf-8', body: html});
  }
  return request.continue({headers: {...request.headers(), authorization}});
});
page.on('response', async response => {
  const url = new URL(response.url());
  if (url.origin === origin && response.status() >= 400) say('HTTP ' + response.status(), url.pathname);
  if (/\/checkout\/cart\/add\//.test(url.pathname)) say('Warenkorb-Antwort', response.status() + ' ' + (await response.text().catch(() => '')).slice(0, 300));
});
await page.goto(origin + route, {waitUntil: 'load', timeout: 60000});
await page.waitForNetworkIdle({idleTime: 1500, timeout: 25000}).catch(() => {});
const state = () => page.evaluate(() => [...document.querySelectorAll('main button, main a')]
  .filter(node => /warenkorb|add to cart/i.test(node.textContent + (node.title ?? '')) ).slice(0, 12).map(node => {
    const style = getComputedStyle(node), chain = [];
    for (let e = node.parentElement; e && chain.length < 7; e = e.parentElement) chain.push(e.tagName.toLowerCase() + (e.id ? '#' + e.id : '') + [...e.classList].slice(0, 3).map(c => '.' + c).join(''));
    return {html: node.outerHTML.replace(/\s+/g, ' ').slice(0, 400), visible: !!node.getClientRects().length, disabled: node.disabled ?? null,
      color: style.backgroundColor, text: style.color, border: style.border, opacity: style.opacity, pointer: style.pointerEvents, form: node.form?.getAttribute('action')?.replace(/uenc\/[^/]*/, 'uenc') ?? null, chain};
  }));
say('Buttons geladen', await state());
say('Formularfelder', await page.evaluate(() => [...document.querySelectorAll('#product_addtocart_form')].map(form =>
  [...form.querySelectorAll('input,select')].map(i => [i.name.replace(/form_key/, 'fk'), i.type, i.name === 'form_key' ? '' : i.value, !!i.getClientRects().length]).slice(0, 25))));
say('Menge', await page.evaluate(() => [...document.querySelectorAll('#product_addtocart_form')].map(form => {
  const input = [...form.querySelectorAll('input[name^="super_group"], input[name="qty"]')].find(i => i.getClientRects().length);
  if (!input) return null;
  input.value = '1';
  input.dispatchEvent(new Event('change', {bubbles: true}));
  return input.name;
})));
const groups = await page.evaluate(() => [...document.querySelectorAll('main .swatch-attribute')].map(group => {
  const option = group.querySelector('.swatch-option:not(.disabled):not(.selected)');
  option?.click();
  return [group.closest('[id]')?.id ?? null, group.getAttribute('attribute-code') ?? group.dataset.attributeCode ?? null, option?.textContent.trim() ?? null];
}));
await new Promise(resolve => setTimeout(resolve, 2500));
say('Auswahl', groups);
say('Buttons nach Auswahl', await state());
const targets = await page.$$('main button, main a');
let clicked = 0;
for (const target of targets) {
  const usable = await target.evaluate(node => /in den warenkorb|add to cart/i.test(node.textContent) && !!node.getClientRects().length).catch(() => false);
  if (!usable || clicked >= 3) continue;
  clicked++;
  await target.evaluate(node => node.scrollIntoView({block: 'center'}));
  await target.click().catch(error => say('Klickfehler', error.message));
  await new Promise(resolve => setTimeout(resolve, 5000));
  say('Nach Klick', {url: page.url().replace(origin, ''), messages: await page.$$eval('.message, .mage-error', nodes => nodes.filter(n => n.getClientRects().length).map(n => n.textContent.trim().slice(0, 150))),
    counter: await page.$eval('.minicart-wrapper .counter-number', node => node.textContent.trim()).catch(() => null)});
}
say('Klicks', String(clicked));
await browser.close();
