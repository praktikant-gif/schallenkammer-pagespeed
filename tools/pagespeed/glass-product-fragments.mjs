import assert from 'node:assert/strict';
import puppeteer from 'puppeteer-core';

const origin = 'https://pagespeed.schallenkammer.de';
const store = process.argv[2];
assert(['de','en'].includes(store) && process.env.U && process.env.P);
const url = origin + (store === 'de' ? '' : '/en') + '/whiteboards/glassboards/';
const authorization = 'Basic ' + Buffer.from(process.env.U + ':' + process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const browser = await puppeteer.launch({executablePath: '/usr/bin/google-chrome', args: [
  '--no-sandbox','--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1',
]});
try {
  const page = await browser.newPage();
  await page.setViewport({width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1.75});
  await page.setRequestInterception(true);
  const imageUrls = new Set();
  const htmlRequests = [];
  page.on('response', response => {
    const address = new URL(response.url());
    if (address.origin === origin && ['xhr','fetch'].includes(response.request().resourceType())) {
      htmlRequests.push({path: address.pathname, type:response.headers()['content-type']?.split(';')[0]});
    }
    if (address.origin === origin && response.headers()['content-type']?.startsWith('image/')) {
      imageUrls.add(response.url());
    }
  });
  page.on('request', request => {
    const target = new URL(request.url());
    if (['about:','blob:','data:'].includes(target.protocol)) return request.continue();
    if (target.origin !== origin || !['GET','HEAD'].includes(request.method())) return request.abort();
    return request.continue({headers: {...request.headers(), authorization}});
  });
  const traces = [];
  const cdp = await page.createCDPSession();
  await cdp.send('Network.enable');
  cdp.on('Network.requestWillBeSent', event => {
    const target = new URL(event.request.url);
    if (target.origin !== origin || (!target.pathname.startsWith('/media/catalog/category/')
        && target.pathname !== '/media/wysiwyg/schallenkammer_kontakt_2.png')) return;
    if (traces.length >= 24) return;
    const source = event.initiator.url ? new URL(event.initiator.url,origin) : null;
    const frames = event.initiator.stack?.callFrames.slice(0,5).map(frame => ({
      fn:frame.functionName, file:new URL(frame.url||url,origin).origin===origin
        ? new URL(frame.url||url,origin).pathname : null,
      line:frame.lineNumber, column:frame.columnNumber,
    }));
    traces.push({path:target.pathname, type:event.initiator.type,
      source:source?.origin===origin?source.pathname:null,line:event.initiator.lineNumber,frames});
  });
  await page.evaluateOnNewDocument(() => {
    window.glassXhrStarts=[];
    const open=XMLHttpRequest.prototype.open;
    XMLHttpRequest.prototype.open=function(method,address,...rest) {
      const target=new URL(String(address),location.href);
      if (target.origin === location.origin && [
          '/glas-whiteboard.html','/glas-whiteboard-premium.html',
        ].includes(target.pathname)) {
        const stack=(new Error()).stack.split('\n').slice(1,16).map(line=>
          line.match(/https:\/\/pagespeed\.schallenkammer\.de[^)\s]+/)?.[0] ?? null);
        window.glassXhrStarts.push({path:target.pathname,method,stack});
      }
      return open.call(this,method,address,...rest);
    };
    window.glassInsertions = [];
    Error.stackTraceLimit = 25;
    const images = /\/media\/(?:catalog\/category\/|wysiwyg\/schallenkammer_kontakt_2\.png)/;
    const record = (kind, markup) => {
      if (!images.test(markup) || window.glassInsertions.length >= 12) return;
      const stack = (new Error()).stack.split('\n').slice(2,20).map(line => line.match(/https:\/\/pagespeed\.schallenkammer\.de[^)\s]+/)?.[0] ?? null);
      window.glassInsertions.push({kind,stack});
    };
    for (const name of ['write','writeln']) {
      const original = Document.prototype[name];
      Document.prototype[name] = function(...values) {
        record('document.'+name,values.join(''));
        return original.apply(this,values);
      };
    }
    const originalHtml = Object.getOwnPropertyDescriptor(Element.prototype,'innerHTML');
    Object.defineProperty(Element.prototype,'innerHTML',{...originalHtml,set(markup) {
      record('innerHTML',String(markup));
      return originalHtml.set.call(this,markup);
    }});
    const insert = Element.prototype.insertAdjacentHTML;
    Element.prototype.insertAdjacentHTML = function(position, markup) {
      record('insertAdjacentHTML',String(markup));
      return insert.call(this,position,markup);
    };
    performance.setResourceTimingBufferSize(1000);
    window.glassLcp = 0;
    new PerformanceObserver(list => {
      for (const entry of list.getEntries()) window.glassLcp = Math.round(entry.startTime);
    }).observe({type:'largest-contentful-paint', buffered:true});
  });
  const result = await page.goto(url, {waitUntil:'load', timeout:65000});
  assert.equal(result.status(),200);
  assert.equal(page.url(),url);
  const html = await result.text();
  const names = ['Smileys-GP-web.jpg','Ringbuchmechaniken-391461xxxGP-web-menu.jpg','schallenkammer_kontakt_2.png'];
  const markers = names.map(name => ({
    name, occurrences:html.split(name).length-1, line:html.includes(name) ? html.slice(0,html.indexOf(name)).split('\n').length : null,
    tags:[...html.matchAll(/<([a-z][\w:-]*)\b[^<>]*>/gi)].filter(([,tag], index, matches) =>
      matches[index][0].includes(name)).map(([tag])=>tag).slice(0,8),
  }));
  console.log('::notice::PageSpeed Glassboards browser HTML '+JSON.stringify(markers));
  const inlineScripts = [...html.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)].map(([all,body],index)=>({
    index,length:body.length,
    loadUses:body.split('.load(').length-1,
    ref:body.includes('glas-whiteboard'),
    selectorTags:[...body.matchAll(/(['"])(?:[#.][a-zA-Z0-9._ -]+)\1/g)].map(match=>match[0]).slice(0,12),
  })).filter(script=>script.loadUses || script.ref);
  console.log('::notice::PageSpeed Glassboards inline callers '+JSON.stringify(inlineScripts));
  await page.waitForSelector('main');
  await page.waitForFunction(()=>performance.getEntriesByType('resource').some(entry=>
    new URL(entry.name).pathname.includes('/media/catalog/category/')), {timeout:30000}).catch(error => {
      if (error.name !== 'TimeoutError') throw error;
    });
  const inventory = await page.evaluate(knownImages => {
    const known = new Set(knownImages);
    const images = performance.getEntriesByType('resource').filter(entry => known.has(entry.name) && entry.transferSize);
    const visible = new Map();
    const record = (node, src, type) => {
      if (!known.has(src)) return;
      const rect = node.getBoundingClientRect();
      if (!visible.has(src)) visible.set(src, []);
      visible.get(src).push({
        type, top:Math.round(rect.top), width:Math.round(rect.width), height:Math.round(rect.height),
        naturalWidth:node.naturalWidth ?? null, loading:node.loading ?? null,
        slider:!!node.closest('.slick-slider,[data-content-type="slider"]'),
        active:!!node.closest('.slick-active'),
      });
    };
    for (const node of document.querySelectorAll('img,main *')) {
      if (node instanceof HTMLImageElement && node.currentSrc) record(node,node.currentSrc,'image');
      const background = getComputedStyle(node).backgroundImage;
      if (background === 'none') continue;
      for (const match of background.matchAll(/url\(["']?(.*?)["']?\)/g)) {
        record(node,new URL(match[1],location.href).href,'background');
      }
    }
    const rows = images.toSorted((a,b)=>b.transferSize-a.transferSize).map(entry => ({
      path:new URL(entry.name).pathname, type:entry.initiatorType, bytes:entry.transferSize,
      start:Math.round(entry.startTime), nodes:(visible.get(entry.name) ?? []).slice(0,4),
    }));
    return {
      count:images.length, bytes:images.reduce((sum,entry)=>sum+entry.transferSize,0), lcp:window.glassLcp,
      ttfb:Math.round(performance.getEntriesByType('navigation')[0].responseStart), top:rows.slice(0,12),
    };
  }, [...imageUrls]);
  assert(inventory.count > 0);
  console.log('::notice::PageSpeed Glassboards XHR '+JSON.stringify(htmlRequests.slice(-20)));
  const xh = await page.evaluate(()=>window.glassXhrStarts);
  console.log('::notice::PageSpeed Glassboards XHR callers '+JSON.stringify(xh));
  const inserted = await page.evaluate(()=>window.glassInsertions);
  console.log('::notice::PageSpeed Glassboards dynamic markup '+JSON.stringify(inserted));
  for(let index=0;index<Math.min(traces.length,4);index+=5) {
    console.log('::notice::PageSpeed Glassboards image initiators '+JSON.stringify(traces.slice(index,index+5)));
  }
  const {top, ...summary} = inventory;
  console.log('::notice::PageSpeed Glassboards image summary '+JSON.stringify({store,...summary}));
  for (let index=0;index<Math.min(top.length,2);index+=2) {
    console.log('::notice::PageSpeed Glassboards images '+JSON.stringify({store,rows:top.slice(index,index+2)}));
  }
} catch (error) {
  console.error('::error::Glassboards image inventory '+error.name+' '+error.message.split('\n')[0]);
  process.exitCode = 1;
} finally { await browser.close(); }
