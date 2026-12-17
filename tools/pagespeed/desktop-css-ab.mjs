import {createHash} from 'node:crypto';
import puppeteer from 'puppeteer-core';

const routes = ['/magnetsysteme/topfmagnete/', '/en/catalogsearch/result/?q=Magnet'];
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
const links = [...html.matchAll(/<link\b[^>]*>/gi)].map(match => match[0]);
const candidates = links.filter(link => /\bhref=["'][^"']*\/styles-l\.min\.css["']/i.test(link) &&
  /\brel=["']stylesheet["']/i.test(link));
const desktopLink = candidates[0];
const media = desktopLink?.match(/\bmedia=["']([^"']+)["']/i)?.[1];
const source = desktopLink?.match(/\bhref=["']([^"']+)["']/i)?.[1];
if (!response.ok || candidates.length !== 1 || !media || !/min-width\s*:\s*[0-9]+px/i.test(media) ||
    !source || new URL(source, url).origin !== origin) {
  console.log('::error::Desktop CSS AB missing exact desktop-only link '+JSON.stringify({route,count:candidates.length,hasMedia:Boolean(media)}));
  throw Error('Could not isolate desktop-only stylesheet');
}
const desktopAsset = new URL(source,url).href;
const bodies = {control:html,candidate:html.replace(desktopLink,
  desktopLink.replace(/\brel=["']stylesheet["']/i,'rel="pagespeed-desktop-stylesheet"'))};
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
      await page.evaluateOnNewDocument(condition => {
        document.addEventListener('DOMContentLoaded', () => {
          const link = document.querySelector('link[rel="pagespeed-desktop-stylesheet"]');
          if (!link) return;
          const query = matchMedia(condition);
          const activate = () => {
            if (!query.matches) return;
            link.rel = 'stylesheet';
            query.removeEventListener('change', activate);
          };
          query.addEventListener('change', activate);
          activate();
        }, {once:true});
      }, media);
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
    stage = 'mobile content parity';
    const hud = await page.evaluate(asset => {
      const main = document.querySelector('main');
      const cards = [...document.querySelectorAll('.product-item-info')];
      const layout = cards.slice(0,4).map(card => {
        const rect = card.getBoundingClientRect();
        return [Math.round(rect.x), Math.round(rect.y), Math.round(rect.width)];
      });
      return {
        width:innerWidth, stats:window.swatchNativeStats, cards:cards.length,
        text:main?.innerText.replace(/\s+/g,' ').trim() ?? '',
        links:cards.map(card=>card.querySelector('.product-item-link')?.getAttribute('href')),
        layout, requests:performance.getEntriesByName(asset,'resource').length,
      };
    },desktopAsset);
    if (response.status() !== 200 || page.url() !== url || !hud.stats.lcp || !served || hud.width !== 412 ||
        !hud.text || !hud.cards || (variant==='candidate' && hud.requests!==0) ||
        (variant==='control' && hud.requests!==1)) {
      console.log('::error::Desktop CSS AB validation '+JSON.stringify({route,variant,width:hud.width,cards:hud.cards,requests:hud.requests,served}));
      throw Error('Unexpected mobile page or asset state');
    }
    const signature = hash(JSON.stringify([hud.text,hud.links,hud.layout]));
    const key = Math.floor(run / 2);
    const previous = comparisons.get(key);
    if (previous && previous !== signature) throw Error('Visible mobile layout or results differ');
    comparisons.set(key,signature);
    stage = 'desktop resize stylesheet';
    await page.setViewport({width:1350,height:823,deviceScaleFactor:1,isMobile:true,hasTouch:true});
    await page.waitForFunction(asset=>[...document.styleSheets].some(sheet =>
      sheet.href === asset && matchMedia(sheet.ownerNode.media).matches),{timeout:10000},desktopAsset);
    console.log('::notice::Desktop CSS AB '+JSON.stringify({
      route,variant,pair:key+1,width:hud.width,cards:hud.cards,requests:hud.requests,
      lcp:hud.stats.lcp,blocking:Math.round(hud.stats.blocking),
    }));
  } catch (error) {
    const kind = ['TimeoutError','TypeError','ProtocolError','Error'].includes(error.name) ? error.name : 'unknown';
    console.log('::error::Swatch AB interrupted '+JSON.stringify({route,profile,variant,stage,targetIndex,kind}));
    throw error;
  } finally {
    await browser.close();
  }
}
