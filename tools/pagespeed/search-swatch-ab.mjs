import lighthouse from 'lighthouse';
import desktop from 'lighthouse/core/config/desktop-config.js';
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
    if (++seen <= 2) return script;
    return script.replace(/text\/x-magento-init/i, 'application/x-pagespeed-swatch');
  });
if (!response.ok || seen < 3) {
  console.log('::error::Swatch AB declaration count '+JSON.stringify({route,seen}));
  throw Error('Could not isolate list swatch initializers');
}
const bodies = {control: html, candidate: modified};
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
    if (variant === 'candidate') {
      await page.evaluateOnNewDocument(moduleId => {
        document.addEventListener('DOMContentLoaded', () => {
          const declarations = document.querySelectorAll('script[type="application/x-pagespeed-swatch"]');
          window.pageSpeedDeferredSwatches = {expected: declarations.length, activated: 0};
          window.require(['mage/apply/main'], engine => {
            const pending = new Map();
            function activate(card) {
              if (!pending.has(card)) return;
              const entries = pending.get(card);
              pending.delete(card);
              observer?.unobserve(card);
              for (const [target, config] of entries) {
                engine.applyFor(target, config, moduleId);
                window.pageSpeedDeferredSwatches.activated++;
              }
            }
            const observer = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
              for (const entry of entries) if (entry.isIntersecting) activate(entry.target);
            }, {rootMargin:'240px 0px'}) : null;
            for (const declaration of declarations) {
              const [[selector, modules]] = Object.entries(JSON.parse(declaration.textContent));
              const target = document.querySelector(selector);
              const card = target?.closest('.product-item-info');
              if (!card) continue;
              if (!pending.has(card)) pending.set(card, []);
              pending.get(card).push([target, modules[moduleId]]);
            }
            for (const card of pending.keys()) {
              if (observer) observer.observe(card);
              else activate(card);
            }
            document.addEventListener('focusin', event => activate(event.target.closest?.('.product-item-info')));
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
    stage = 'lighthouse';
    const result = await lighthouse(url, {
      onlyCategories: ['performance'], logLevel: 'silent',
      port: Number(new URL(browser.wsEndpoint()).port),
    }, profile === 'desktop' ? desktop : undefined, page);
    const audit = result.lhr;
    stage = 'initial state';
    const hud = await page.evaluate(() => ({
      cards: document.querySelectorAll('.product-item-info').length,
      controls: document.querySelectorAll('.product-item-info .swatch-option').length,
      deferred: window.pageSpeedDeferredSwatches ?? null,
    }));
    if (audit.runtimeError || audit.finalDisplayedUrl !== url || audit.categories.performance.score == null ||
        !served || hud.cards !== 36 ||
        (variant === 'candidate' && (!hud.deferred || hud.deferred.expected !== seen - 2 || hud.deferred.activated >= hud.deferred.expected))) {
      console.log('::error::Swatch AB invalid '+JSON.stringify({route,profile,variant,hud,served}));
      throw Error('Unexpected swatch or search state');
    }
    stage = 'deferred controls';
    const targets = await page.$$('[data-role^="swatch-option-"]');
    for (const [index, target] of targets.entries()) {
      targetIndex = index;
      await target.evaluate(element => element.closest('.product-item-info')?.scrollIntoView({block:'center',behavior:'instant'}));
      await target.waitForSelector('.swatch-option', {timeout: 5000});
    }
    stage = 'select late option';
    const options = await page.$$('.product-item-info .swatch-option:not(.disabled):not(.selected)');
    let option;
    for (const item of options.reverse()) {
      if (await item.isVisible()) {
        option = item;
        break;
      }
    }
    if (!option) throw Error('Missing usable swatch');
    await option.click();
    stage = 'confirm option selection';
    await page.waitForFunction(element => element.classList.contains('selected') ||
      element.getAttribute('aria-checked') === 'true' || Boolean(element.closest('.swatch-attribute[data-option-selected]')),
      {timeout:5000}, option);
    const finalControls = await page.$$eval('.product-item-info .swatch-option', options => options.length);
    const metric = key => Math.round(audit.audits[key].numericValue);
    console.log('::notice::Swatch AB '+JSON.stringify({
      route, profile, variant, pair: Math.floor(run / 2) + 1,
      score: Math.round(audit.categories.performance.score * 100),
      lcp: metric('largest-contentful-paint'), tbt: metric('total-blocking-time'), hud, finalControls,
    }));
  } catch (error) {
    const kind = ['TimeoutError','TypeError','ProtocolError','Error'].includes(error.name) ? error.name : 'unknown';
    console.log('::error::Swatch AB interrupted '+JSON.stringify({route,profile,variant,stage,targetIndex,kind}));
    throw error;
  } finally {
    await browser.close();
  }
}
