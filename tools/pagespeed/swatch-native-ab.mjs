import {createHash} from 'node:crypto';
import puppeteer from 'puppeteer-core';

const routes = ['/catalogsearch/result/?q=Magnet', '/en/catalogsearch/result/?q=Magnet'];
const origin = 'https://pagespeed.schallenkammer.de';
const store = Number(process.argv[2]);
const route = routes[store];
const profile = process.argv[3];
if (!route || !['mobile', 'desktop'].includes(profile) || !process.env.U || !process.env.P) {
  throw Error('Missing input');
}
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const url = origin + route;
const response = await fetch(url, {headers: {authorization}, redirect: 'error'});
const html = await response.text();
const component = 'Magento_Swatches/js/swatch-renderer';
const selectorPattern = /^\[data-role=["']?swatch-option-\d+["']?\]$/;
let seen = 0;
const modified = html.replace(/<script\b[^>]*type=["']text\/x-magento-init["'][^>]*>([\s\S]*?)<\/script>/gi,
  (script, source) => {
    let declaration;
    try {
      declaration = JSON.parse(source);
    } catch {
      return script;
    }
    const candidates = Object.entries(declaration);
    if (candidates.length !== 1) return script;
    const [[selector, modules]] = candidates;
    if (!selectorPattern.test(selector) || !modules?.[component] || Object.keys(modules).length !== 1 ||
        modules[component].mixins) return script;
    seen++;
    return script.replace(/text\/x-magento-init/i, 'application/x-pagespeed-swatch');
  });
if (!response.ok || seen < 3) {
  console.log('::error::Swatch AB declaration count '+JSON.stringify({route,seen}));
  throw Error('Could not isolate list swatch initializers');
}
const bodies = {control: html, candidate: modified};
const comparisons = new Map();
const hash = value => createHash('sha256').update(value).digest('hex');
for (let run = 0; run < 6; run++) {
  const variant = (run + store) % 2 === 0 ? 'control' : 'candidate';
  const browser = await puppeteer.launch({
    executablePath: '/usr/bin/google-chrome',
    args: ['--no-sandbox', '--disable-background-networking',
      '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1'],
  });
  let served = false;
  let stage = 'browser';
  let targetIndex = null;
  try {
    const page = await browser.newPage();
    const mobile = profile === 'mobile';
    await page.setViewport({width:mobile ? 412 : 1350, height:823, deviceScaleFactor:1, isMobile:mobile, hasTouch:mobile});
    const cdp = await page.createCDPSession();
    if (mobile) await cdp.send('Emulation.setCPUThrottlingRate', {rate:4});
    await page.evaluateOnNewDocument(() => {
      const timeline = window.swatchNativeStats = {lcp:0, blocking:0};
      new PerformanceObserver(items => {
        for (const entry of items.getEntries()) timeline.lcp = Math.round(entry.startTime);
      }).observe({type:'largest-contentful-paint', buffered:true});
      new PerformanceObserver(items => {
        for (const entry of items.getEntries()) timeline.blocking += Math.max(0, entry.duration - 50);
      }).observe({type:'longtask', buffered:true});
    });
    if (variant === 'candidate') {
      await page.evaluateOnNewDocument(moduleId => {
        document.addEventListener('DOMContentLoaded', () => {
          const declarations = document.querySelectorAll('script[type="application/x-pagespeed-swatch"]');
          window.pageSpeedDeferredSwatches = {expected: declarations.length, activated: 0};
          const pending = new Map();
          for (const declaration of declarations) {
            const [[selector, modules]] = Object.entries(JSON.parse(declaration.textContent));
            const target = document.querySelector(selector);
            if (target?.closest('.product-item-info')) pending.set(target, modules[moduleId]);
          }
          window.require(['mage/apply/main'], engine => {
            const narrow = matchMedia('(max-width: 639px)');
            const activateVisible = () => {
              if (narrow.matches) return;
              for (const [target, config] of pending) {
                if (getComputedStyle(target).display === 'none') continue;
                engine.applyFor(target, config, moduleId);
                pending.delete(target);
                window.pageSpeedDeferredSwatches.activated++;
              }
              if (!pending.size) window.removeEventListener('resize', activateVisible);
            };
            const afterStyles = () => {
              activateVisible();
              if (pending.size) window.addEventListener('resize', activateVisible);
            };
            if (document.readyState === 'complete') afterStyles();
            else window.addEventListener('load', afterStyles, {once: true});
          });
        }, {once: true});
      }, component);
    }
    await page.setRequestInterception(true);
    page.on('request', request => {
      const address = new URL(request.url());
      if (['about:', 'blob:', 'data:'].includes(address.protocol)) return request.continue();
      if (address.origin !== origin || !['GET', 'HEAD'].includes(request.method())) return request.abort();
      if (request.isNavigationRequest() && request.url() === url && request.method() === 'GET') {
        served = true;
        return request.respond({status: 200, contentType: 'text/html; charset=utf-8', body: bodies[variant]});
      }
      return request.continue({headers: {...request.headers(), authorization}});
    });
    stage = 'fixed viewport navigation';
    const response = await page.goto(url, {waitUntil:'load',timeout:45000});
    await page.waitForSelector('.product-item-info');
    await new Promise(resolve => setTimeout(resolve,3000));
    stage = 'card and controls parity';
    const hud = await page.evaluate(() => {
      const shown = node => {
        const rect = node.getBoundingClientRect();
        return rect.width > 0 && rect.height > 0 && getComputedStyle(node).visibility === 'visible';
      };
      const cards = [...document.querySelectorAll('.product-item-info')];
      const options = [...document.querySelectorAll('.product-item-info .swatch-option')];
      return {
        width: innerWidth,
        stats: window.swatchNativeStats,
        narrow: matchMedia('(max-width: 639px)').matches,
        cards: cards.length,
        options: options.length,
        visible: options.filter(shown).length,
        deferred: window.pageSpeedDeferredSwatches ?? null,
        view: cards.map(card => [
          card.querySelector('.product-item-link')?.getAttribute('href'),
          card.innerText.replace(/\s+/g, ' ').trim(),
        ]),
      };
    });
    if (response.status() !== 200 || page.url() !== url || !hud.stats.lcp ||
        !served || hud.cards !== 36 ||
        (variant === 'candidate' && (!hud.deferred || hud.deferred.expected !== seen ||
          (profile === 'mobile' && (hud.deferred.activated !== 0 || hud.options !== 0))))) {
      console.log('::error::Swatch hidden AB invalid '+JSON.stringify([route,profile,variant,hud.width,hud.narrow,hud.cards,hud.options,hud.visible,hud.deferred]));
      throw Error('Unexpected swatch or search state');
    }
    const signature = hash(JSON.stringify(hud.view));
    const key = Math.floor(run / 2);
    const previous = comparisons.get(key);
    if (previous && (previous.signature !== signature || previous.visible !== hud.visible)) {
      throw Error('Visible result content differs');
    }
    comparisons.set(key, {signature,visible:hud.visible});
    console.log('::notice::Swatch native AB '+JSON.stringify({
      route, profile, variant, pair:key+1, width:hud.width,
      lcp:hud.stats.lcp, blocking:Math.round(hud.stats.blocking), options:hud.options,visible:hud.visible,
    }));
  } catch (error) {
    const kind = ['TimeoutError','TypeError','ProtocolError','Error'].includes(error.name) ? error.name : 'unknown';
    console.log('::error::Swatch AB interrupted '+JSON.stringify({route,profile,variant,stage,targetIndex,kind}));
    throw error;
  } finally {
    await browser.close();
  }
}
