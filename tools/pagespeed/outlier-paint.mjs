// Shop function check in a real browser: menu, filter, options, gallery, cart, CookieYes and a card fingerprint that
// can be compared between two deployments. Only a synthetic guest cart is written; no form or order is sent.
import {createHash} from 'node:crypto';
import puppeteer from 'puppeteer-core';

const origin = 'https://pagespeed.schallenkammer.de';
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const job = Number(process.argv[2]);
let failed = false;
const say = (label, value) => console.log(`DIAG ${label}: ${typeof value === 'string' ? value : JSON.stringify(value)}`);
const check = (label, ok, value) => { if (!ok) { failed = true; console.log('::error::' + label); } say((ok ? 'OK ' : 'FEHLER ') + label, value ?? ''); };
const pause = ms => new Promise(resolve => setTimeout(resolve, ms));
const browser = await puppeteer.launch({executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox', '--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE *.cookieyes.com, EXCLUDE cdn-cookieyes.com, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
async function open(path, mobile) {
  const context = await browser.createBrowserContext(), page = await context.newPage();
  page.seen = [];
  await page.setViewport({width: mobile ? 412 : 1350, height: mobile ? 823 : 940, isMobile: mobile, hasTouch: mobile});
  if (mobile) await page.setUserAgent('Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Mobile Safari/537.36');
  await page.setRequestInterception(true);
  page.on('pageerror', error => page.seen.push('JS-Fehler ' + String(error.message ?? error).slice(0, 200)));
  page.on('request', request => {
    const url = new URL(request.url());
    if (['about:', 'blob:', 'data:'].includes(url.protocol)) return request.continue();
    if (/(^|\.|-)cookieyes\.com$/.test(url.hostname)) return request.method() === 'GET' ? request.continue() : request.abort();
    if (url.origin !== origin) { if (/hcaptcha/.test(url.hostname)) page.seen.push('hCaptcha angefordert'); return request.abort(); }
    if (!['GET', 'HEAD'].includes(request.method()) && !/\/checkout\/cart\/add\//.test(url.pathname)) return request.abort();
    return request.continue({headers: {...request.headers(), authorization}});
  });
  page.on('response', response => { if (response.url().startsWith(origin) && response.status() >= 400) page.seen.push('HTTP ' + response.status() + ' ' + new URL(response.url()).pathname); });
  const response = await page.goto(origin + path, {waitUntil: 'load', timeout: 60000});
  check('Seite ' + path, response.status() === 200, response.status());
  await page.waitForNetworkIdle({idleTime: 1000, timeout: 15000}).catch(() => {});
  return page;
}
async function cookie(page, name) {
  const button = await page.waitForFunction(() => [...document.querySelectorAll(".cky-btn-reject, .cky-btn-accept")].find(n => n.getClientRects().length), {timeout: 10000}).catch(() => null);
  const state = () => page.evaluate(() => ({cookies: document.cookie.split("; ").map(c => c.split("=")[0]).filter(c => /cky|cookieyes/i.test(c)), sichtbar: [...document.querySelectorAll(".cky-btn-reject, .cky-btn-accept")].filter(n => n.getClientRects().length).length,
    kette: (() => { const chain = []; for (let e = document.querySelector(".cky-btn-reject"); e && chain.length < 7; e = e.parentElement) chain.push([...e.classList].join(".") + ":" + getComputedStyle(e).display); return chain; })()}));
  check("CookieYes-Banner " + name, !!button, await state());
  await page.evaluate(() => [...document.querySelectorAll(".cky-btn-reject, .cky-btn-accept")].find(n => n.getClientRects().length)?.click());
  await pause(1500);
  const after = await state();
  check("CookieYes schließt nach Auswahl " + name, !!button && after.sichtbar === 0, after);
}
async function images(page, path) {
  await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 700) { scrollTo(0, y); await new Promise(r => setTimeout(r, 60)); } scrollTo(0, 0); });
  await page.waitForNetworkIdle({idleTime: 800, timeout: 8000}).catch(() => {});
  say('Bilder ' + path, await page.evaluate(() => {
    const shown = [...document.images].filter(i => i.getClientRects().length && i.complete && i.naturalWidth > 1);
    const bad = shown.filter(i => { const b = i.getBoundingClientRect(); return b.width && b.height && getComputedStyle(i).objectFit === 'fill' && Math.abs(b.width / b.height / (i.naturalWidth / i.naturalHeight) - 1) > 0.04; });
    return {geladen: shown.length, verzerrt: bad.map(i => i.currentSrc.slice(-45)), hoehe: document.body.scrollHeight};
  }));
}
async function cards(path, mobile) {
  const page = await open(path, mobile);
  const rows = await page.$$eval('.products-grid .product-item-info', nodes => nodes.map(node => {
    const box = node.getBoundingClientRect();
    return [node.querySelector('.product-item-link')?.getAttribute('href'), node.innerText.replace(/\s+/g, ' ').trim(), Math.round(box.width), Math.round(box.height)];
  }));
  const hash = value => createHash('sha256').update(JSON.stringify(value)).digest('hex').slice(0, 16);
  check('Karten ' + path, rows.length > 0, {profil: mobile ? 'mobil' : 'desktop', karten: rows.length, inhalt: hash(rows.map(r => r.slice(0, 2))), masse: hash(rows.map(r => r.slice(2))),
    varianten: await page.$$eval('.products-grid .swatch-option', n => n.length), sichtbar: await page.$$eval('.products-grid .swatch-option', n => n.filter(x => x.getClientRects().length).length), beispiel: rows[0]?.slice(1)});
  say('Captcha-Formulare ' + path, await page.evaluate(() => ({url: performance.getEntriesByType('resource').map(r => r.name).filter(u => /hcaptcha/.test(u)).map(u => u.slice(0, 60)),
    behaelter: [...document.querySelectorAll('[id^="captcha-container-"], .hcaptcha-container, .field-hcaptcha')].map(n => ({id: n.id || n.className, popup: !!n.closest('#contact-popup-modal'), sichtbar: n.getClientRects().length > 0,
      oben: Math.round(n.getBoundingClientRect().top + scrollY), in: [...function* () { for (let e = n.parentElement; e && e !== document.body; e = e.parentElement) if (e.id) yield e.id; }()].slice(0, 4)}))})));
  await images(page, path + (mobile ? ' mobil' : ' desktop'));
  say('Auffällig ' + path, [...new Set(page.seen)]);
  await page.browserContext().close();
}
async function category(mobile, name) {
  const page = await open('/magnetfolien/', mobile);
  await cookie(page, name);
  if (mobile) {
    await page.evaluate(() => document.querySelector('.action.nav-toggle')?.click());
    await pause(1200);
    check('Menü öffnet', await page.evaluate(() => document.documentElement.classList.contains('nav-open')), await page.$$eval('nav.navigation a', n => n.length));
    const images = await page.$$eval('nav.navigation img', n => n.filter(i => i.getClientRects().length).map(i => [i.complete && i.naturalWidth > 0, Math.round(i.getBoundingClientRect().width), Math.round(i.getBoundingClientRect().height)]));
    say('Menübilder sichtbar', {anzahl: images.length, geladen: images.filter(i => i[0]).length, masse: images.map(i => i.slice(1).join('x')).join(' ').slice(0, 900)});
  } else {
    await page.hover('nav.navigation .nav-item.level0, nav.navigation .level0');
    await pause(1000);
    check('Menü öffnet', (await page.$$eval('nav.navigation .submenu, nav.navigation .dropdown-menu', n => n.filter(x => x.getClientRects().length).length)) > 0);
  }
  say('hCaptcha ' + name, await page.evaluate(() => ({schalter: [...new Set(document.documentElement.innerHTML.match(/"enabled":\{"login"[^}]*\}/g) ?? [])], newsletter: document.querySelectorAll('#newsletter-validate-detail').length, popup: document.querySelectorAll('#authenticationPopup').length})));
  say('Auffällig Kategorie ' + name, [...new Set(page.seen)]);
  await page.browserContext().close();
}
async function filter(mobile, name) {
  const page = await open('/catalogsearch/result/?q=Magnet', mobile);
  const link = await page.$$eval('#narrow-by-list a[href], .filter-options a[href]', nodes => nodes.map(n => n.href).find(h => /[?&]cat=\d+/.test(h)) ?? null);
  const all = await page.$$eval('.product-item-link', n => n.map(a => a.href).join());
  if (link) await page.goto(link, {waitUntil: 'load', timeout: 60000});
  const some = await page.$$eval('.product-item-link', n => n.map(a => a.href).join());
  check('Filter ' + name, !!link && some.length > 0 && some !== all, link?.replace(origin, ''));
  await page.browserContext().close();
}
async function product(mobile, name) {
  const page = await open('/ampeln.html', mobile);
  await images(page, '/ampeln.html ' + name);
  await page.waitForSelector('.fotorama__stage__frame img', {timeout: 15000}).catch(() => {});
  const active = () => page.$eval('.fotorama__active img, .fotorama__stage__frame.fotorama__active', n => n.src ?? n.getAttribute('href')).catch(() => null);
  const before = await active();
  await page.evaluate(() => (document.querySelectorAll('.fotorama__nav__frame--thumb, .fotorama__nav__frame--dot')[1] ?? document.querySelector('.fotorama__arr--next'))?.dispatchEvent(new MouseEvent('click', {bubbles: true})));
  await page.evaluate(() => { const f = window.jQuery?.('.fotorama').data('fotorama'); if (f && f.activeIndex === 0) f.show(1); });
  await pause(1500);
  const after = await active();
  check('Galerie ' + name, !!before && (before !== after || (await page.$$eval('.fotorama__nav__frame--thumb, .fotorama__nav__frame--dot', n => n.length)) < 2), [before, after].map(x => x?.slice(-40)));
  const price = () => page.$eval('.product-info-main', n => n.innerText.replace(/\s+/g, ' ')).catch(() => '');
  const priceBefore = await price();
  const chosen = await page.evaluate(() => [...document.querySelectorAll('.product-info-main .swatch-attribute')].map(group => {
    const option = group.querySelector('.swatch-option.selected') ?? group.querySelector('.swatch-option:not(.disabled)');
    if (option && !option.classList.contains('selected')) option.click();
    return option?.textContent.trim() ?? null;
  }));
  await pause(1500);
  check('Varianten ' + name, chosen.length > 0 && chosen.every(x => x !== null), {chosen, geaendert: priceBefore !== await price()});
  await page.evaluate(() => { const qty = document.querySelector('#product_addtocart_form input[name="qty"]'); if (qty && !Number(qty.value)) qty.value = 1; document.querySelector('#product-addtocart-button')?.click(); });
  await pause(6000);
  const cart = await page.evaluate(() => ({zaehler: document.querySelector('.minicart-wrapper .counter-number')?.textContent.trim(), meldung: [...document.querySelectorAll('.message, .mage-error')].filter(n => n.getClientRects().length).map(n => n.textContent.trim().slice(0, 120))}));
  check('Warenkorb ' + name, Number(cart.zaehler) > 0, cart);
  say('Auffällig Produkt ' + name, [...new Set(page.seen)]);
  await page.browserContext().close();
}
// Every slider must build itself, show its pictures and really move with arrows, dots and a swipe.
async function slider(path, mobile) {
  const name = path + (mobile ? ' mobil' : ' desktop'), page = await open(path, mobile), all = '[data-content-type="slider"]';
  await page.waitForSelector('.cky-btn-reject', {visible: true, timeout: 8000}).then(n => n.click()).catch(() => {});
  await images(page, name);
  const count = (await page.$$(all)).length;
  for (let index = 0; index < count; index++) {
    await page.evaluate((s, i) => document.querySelectorAll(s)[i].scrollIntoView({block: 'center'}), all, index);
    await pause(1200);
    const state = () => page.evaluate((s, i) => {
      const node = document.querySelectorAll(s)[i], frame = node.getBoundingClientRect(), slick = node.classList.contains('slick-initialized') ? window.jQuery(node).slick('getSlick') : null;
      const seen = [...node.querySelectorAll('.slick-slide')].filter(x => { const b = x.getBoundingClientRect(); return b.width && b.left > frame.left - 3 && b.right < frame.right + 3; });
      const pictures = seen.flatMap(x => [...x.querySelectorAll('img')]).filter(x => x.getClientRects().length);
      const backgrounds = seen.flatMap(x => [x, ...x.querySelectorAll('*')]).filter(x => /url\(/.test(getComputedStyle(x).backgroundImage)).length;
      const controls = q => [...node.querySelectorAll(q)].filter(x => x.getClientRects().length && getComputedStyle(x).visibility !== 'hidden').length;
      return {gebaut: !!slick, sichtbar: frame.width > 0 && frame.height > 0, folien: slick?.slideCount ?? 0, jeAnsicht: slick?.options.slidesToShow, aktuell: slick?.currentSlide, auto: slick?.options.autoplay, hoehe: Math.round(frame.height),
        bilder: pictures.length, geladen: pictures.filter(x => x.complete && x.naturalWidth > 1).length, hintergrund: backgrounds, pfeile: controls('.slick-arrow'), punkte: controls('.slick-dots button')};
    }, all, index);
    const first = await state();
    if (!first.sichtbar) { say(`Slider ${index} hier ausgeblendet ` + name, first); continue; }
    check(`Slider ${index} gebaut, Bilder da ` + name, first.gebaut && first.folien > 0 && first.geladen === first.bilder && first.bilder + first.hintergrund > 0, first);
    if (!first.gebaut) continue;
    await page.evaluate((s, i) => { window.jQuery(document.querySelectorAll(s)[i]).slick('slickPause'); }, all, index);
    const move = async action => {
      const before = (await state()).aktuell;
      if (await action() === false) return null;
      await pause(1300);
      const after = await state();
      return {von: before, nach: after.aktuell, bilder: after.geladen === after.bilder};
    };
    const press = (query, last) => move(async () => {
      const handle = await page.evaluateHandle((s, i, q, l) => {
        const found = [...document.querySelectorAll(s)[i].querySelectorAll(q)].filter(x => x.getClientRects().length);
        return l ? found.at(-1) : found[0];
      }, all, index, query, last);
      const target = handle.asElement();
      if (!target) return false;
      await target.click();
    });
    const swipe = () => move(async () => {
      if (!mobile) return false;
      const box = await page.evaluate((s, i) => { const b = document.querySelectorAll(s)[i].getBoundingClientRect(); return {x: b.left, y: b.top + b.height / 2, w: b.width}; }, all, index);
      const finger = await page.touchscreen.touchStart(box.x + box.w * 0.8, box.y);
      for (let step = 1; step <= 6; step++) await finger.move(box.x + box.w * (0.8 - step * 0.1), box.y);
      await finger.end();
    });
    const moves = {wischen: await swipe(), punkt: await press('.slick-dots li:not(.slick-active) button', true), zurueck: await press('.slick-prev'), weiter: await press('.slick-next')};
    const used = Object.values(moves).filter(Boolean), movable = first.folien > first.jeAnsicht;
    check(`Slider ${index} Navigation ` + name, !movable || (used.length > 0 && used.every(m => m.bilder && m.von !== m.nach)), {beweglich: movable, ...moves});
  }
  say('Auffällig Slider ' + name, {anzahl: count, hinweise: [...new Set(page.seen)]});
  await page.browserContext().close();
  return count;
}
const shop = (mobile, name) => Promise.all([category(mobile, name), filter(mobile, name), product(mobile, name)]);
if (job === 0) await shop(true, "mobil");
if (job === 1) await shop(false, "desktop");
if (job === 2) await Promise.all(['/magnetfolien/', '/magnethaftflachen/', '/alle-produkte/'].map(path => cards(path, true)));
if (job === 3) await Promise.all(['/magnetfolien/', '/en/alle-produkte/', '/catalogsearch/result/?q=Magnet'].map(path => cards(path, false)));
if (job === 4) await Promise.all(['/en/magnetfolien/', '/en/alle-produkte/', '/catalogsearch/result/?q=Magnet'].map(path => cards(path, true)));
const sliderPages = ['/', '/en/', '/whiteboards/glassboards/'];
if (job === 2 || job === 3) {
  let found = 0;
  for (const path of sliderPages) found += await slider(path, job === 2);
  check('Slider vorhanden', found === 4, found);
}
await browser.close();
if (failed) process.exitCode = 1;
