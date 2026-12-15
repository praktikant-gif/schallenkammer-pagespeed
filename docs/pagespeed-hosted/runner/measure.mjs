import fs from 'node:fs';
import http from 'node:http';
import net from 'node:net';
import {pathToFileURL} from 'node:url';
import {launch} from 'chrome-launcher';
import lighthouse from 'lighthouse';
import desktop from 'lighthouse/core/config/desktop-config.js';

const host = 'pagespeed.schallenkammer.de';
const origin = 'https://' + host;
const metrics = ['largest-contentful-paint','first-contentful-paint','cumulative-layout-shift',
  'total-blocking-time','speed-index','server-response-time'];
function check(ok) { if (!ok) throw Error('audit rejected'); }
export function routes(pages) {
  check(Object.keys(pages).length === 3);
  return ['cms-index-index','cms-whiteboards','catalog-product-view'].map(type=>{
    const route = pages[type];
    check(route === {'cms-index-index':'/','cms-whiteboards':'/whiteboards',
      'catalog-product-view':'/magnetfolie-190-roh.html'}[type]);
    check(typeof route==='string' && /^\/[A-Za-z0-9_./-]*$/.test(route) &&
      !route.includes('//') && !route.includes('..') && (type==='cms-index-index') === (route==='/'));
    return [type,origin+route];
  });
}
export function allowed(target) { return target === host+':443'; }
export function sample(lhr,url) {
  check(!lhr.runtimeError && lhr.finalDisplayedUrl === url && lhr.audits['http-status-code'].score===1);
  const score = lhr.categories.performance.score;
  check(Number.isFinite(score));
  const result = {score:Math.round(100*score)};
  for (const key of metrics) {
    const value = lhr.audits[key]?.numericValue;
    check(Number.isFinite(value));
    result[key]=value;
  }
  return result;
}
async function audit() {
  const auth = fs.readFileSync(0,'utf8').trim();
  check(/^Basic [A-Za-z0-9+/]+=*$/.test(auth));
  const pages = routes(JSON.parse(fs.readFileSync('/opt/pagespeed/routes.json','utf8')));
  check(new Set(pages.map(x=>x[1])).size === 3);
  // Only tunnel TLS to this exact hostname. The audit UID must also have
  // outbound filtering at OS level (see operator instructions).
  const proxy = http.createServer((req,res)=>{res.writeHead(403);res.end();});
  proxy.on('connect',(req,socket,head)=>{
    if (!allowed(req.url)) return socket.destroy();
    const upstream = net.connect(443,fs.readFileSync('/opt/pagespeed/target-ip','utf8').trim(),()=>{
      socket.write('HTTP/1.1 200 Connection Established\r\n\r\n');
      upstream.write(head); upstream.pipe(socket); socket.pipe(upstream);
    });
    upstream.on('error',()=>socket.destroy());
    socket.on('error',()=>upstream.destroy());
    socket.on('close',()=>upstream.destroy());
  });
  await new Promise(resolve=>proxy.listen(0,'127.0.0.1',resolve));
  const output=[];
  try {
    for(const [type,url] of pages) for(const device of ['mobile','desktop']) {
      const runs=[];
      for(let i=0;i<3;i++) {
        const chrome=await launch({chromeFlags:['--headless=new','--disable-quic','--disable-background-networking',
          '--disable-extensions','--disable-sync','--disable-component-update','--proxy-bypass-list=<-loopback>',
          '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1',
          '--proxy-server=http://127.0.0.1:'+proxy.address().port]});
        try {
          const result = await lighthouse(url,{port:chrome.port,onlyCategories:['performance','seo'],
            output:'json',logLevel:'error',extraHeaders:{Authorization:auth},maxWaitForLoad:45000},
            device==='desktop'?desktop:undefined);
          runs.push(sample(result.lhr,url));
        } finally { await chrome.kill(); }
      }
      const median=Object.fromEntries(Object.keys(runs[0]).map(k=>[k,runs.map(r=>r[k]).sort((a,b)=>a-b)[1]]));
      output.push({type,device,runs,median,above91:runs.every(r=>r.score>91)});
    }
  } finally { proxy.close(); }
  process.stdout.write(JSON.stringify(output));
}
if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href)
  audit().catch(()=>{process.exitCode=1;});
