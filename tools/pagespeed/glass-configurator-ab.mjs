import assert from 'node:assert/strict';
import puppeteer from 'puppeteer-core';

const origin='https://pagespeed.schallenkammer.de';
const url=origin+'/whiteboards/glassboards/';
assert(process.env.U && process.env.P);
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
const fetched=await fetch(url,{headers:{authorization},redirect:'error',signal:AbortSignal.timeout(30000)});
assert.equal(fetched.status,200);
const delivered=await fetched.text();
const loader=/(<script\b[^>]*>)([\s\S]*?)\nfunction pagespeedLoadGlassboardFragment\([\s\S]*?\n}\n(<\/script\s*>)/gi;
const call=/pagespeedLoadGlassboardFragment\((\$\(\s*(['"])#configurator-main-softline(?:-2)?\2\s*\)),\s*/;
let restored=0;
const html=delivered.replace(/(<script\b[^>]*>)([\s\S]*?)(<\/script\s*>)/gi, (script)=>{
  if (!script.includes('function pagespeedLoadGlassboardFragment(')) return script;
  return script.replace(loader, (_,opening,body,closing)=>{
    assert.match(body,call);
    restored++;
    return opening+body.replace(call,'$1.load(')+closing;
  });
});
assert.equal(restored,2,'Both installed fragment loaders must be present');
const headers={};
for(const key of ['content-security-policy','content-security-policy-report-only']) {
  if(fetched.headers.has(key)) headers[key]=fetched.headers.get(key);
}
const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:[
  '--no-sandbox','--disable-background-networking',
  '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1',
]});
const targets=['#configurator-main-softline','#configurator-main-softline-2'];
const output=[];
try {
  for(const [stage,body] of [['control',html],['installed',delivered]]) {
    const context=await browser.createBrowserContext();
    try {
      const page=await context.newPage();
      await page.setViewport({width:412,height:823,isMobile:true,hasTouch:true,deviceScaleFactor:1.75});
      await page.setRequestInterception(true);
      const extras=new Set();
      const errors=[];
      page.on('pageerror',error=>errors.push(error.name));
      page.on('request',req=>{
        const target=new URL(req.url());
        if(['about:','blob:','data:'].includes(target.protocol)) return req.continue();
        if(target.origin!==origin || !['GET','HEAD'].includes(req.method())) return req.abort();
        if(target.pathname.startsWith('/media/catalog/category/') || target.pathname==='/media/wysiwyg/schallenkammer_kontakt_2.png') extras.add(target.pathname);
        if(stage!=='installed' && req.isNavigationRequest() && req.url()===url && req.frame()===page.mainFrame()) {
          return req.respond({status:200,contentType:'text/html; charset=utf-8',headers,body});
        }
        return req.continue({headers:{...req.headers(),authorization}});
      });
      const response=await page.goto(url,{waitUntil:'domcontentloaded',timeout:65000});
      assert.equal(response.status(),200);
      const selectors=targets.map(target=>target+' .swatch-option');
      await page.waitForNetworkIdle({idleTime:800,timeout:45000}).catch(error=>{
        if(error.name!=='TimeoutError') throw error;
      });
      const structure=await page.evaluate(targets=>({
        totalOptions:document.querySelectorAll('.swatch-option').length,
        totalAttributes:document.querySelectorAll('.swatch-attribute').length,
        productRequests:performance.getEntriesByType('resource').map(entry=>new URL(entry.name).pathname)
          .filter(path=>/^\/glas-whiteboard(?:-premium)?\.html$/.test(path)),
        targets:targets.map(target=>{
          const root=document.querySelector(target);
          return root ? {children:root.children.length, options:root.querySelectorAll('.swatch-option').length,
            links:root.querySelectorAll('a[href]').length, textLength:root.textContent.trim().length} : null;
        }),
      }),targets);
      console.log('::notice::PageSpeed Glassboards configurator structure '+JSON.stringify({stage,...structure,errors}));
      assert(structure.targets.every(root=>root?.children>0), 'Original or candidate configurator content is empty');
      assert.deepEqual(new Set(structure.productRequests),new Set(['/glas-whiteboard.html','/glas-whiteboard-premium.html']));
      const chosen=[];
      for(const selector of selectors) {
        const option=await page.$(selector+':not(.selected):not(.disabled)');
        if (!option) { chosen.push(null); continue; }
        const descriptor=await option.evaluate(node=>[node.getAttribute('option-id'),node.getAttribute('aria-label')]);
        if (await option.isVisible()) await option.click();
        else await option.evaluate(node=>node.click());
        chosen.push(descriptor);
      }
      const state=await page.evaluate(targets=>targets.map(target=>{
        const root=document.querySelector(target);
        return {
          options:[...root.querySelectorAll('.swatch-option')].map(node=>[
            node.getAttribute('option-id'),node.getAttribute('aria-label'),node.classList.contains('selected'),node.classList.contains('disabled'),
          ]),
          links:[...root.querySelectorAll('a[href]')].map(link=>link.href),
          prices:[...root.querySelectorAll('.price')].map(price=>price.textContent.trim()),
        };
      }),targets);
      const imageBytes=await page.evaluate(paths=>performance.getEntriesByType('resource').filter(entry=>
        paths.includes(new URL(entry.name).pathname)).reduce((sum,entry)=>sum+entry.transferSize,0),[...extras]);
      output.push({extras:extras.size, imageBytes, state, chosen, errors, targets:structure.targets});
      console.log('::notice::PageSpeed Glassboards configurator '+JSON.stringify({
        variant:stage, requests:extras.size, imageBytes,
        options:state.map(row=>row.options.length), selections:state.map(row=>row.options.filter(option=>option[2]).length),
        errors,
      }));
    } finally {await context.close();}
  }
  assert.deepEqual(output[0].targets,output[1].targets,'Fragment text, links or structure differ');
  assert.deepEqual(output[0].state,output[1].state,'Configurator options, selection, links or prices differ');
  assert.deepEqual(output[0].chosen,output[1].chosen,'Selected choices differ');
  assert.deepEqual(output[0].errors,output[1].errors,'Browser errors differ');
  assert(output[0].extras>0 && output[1].extras===0,'Hidden product image requests persisted');
} catch(error) {
  console.error('::error::Glassboards configurator '+error.name+' '+error.message.split('\n')[0]);
  process.exitCode=1;
} finally { await browser.close(); }
