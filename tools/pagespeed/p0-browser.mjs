import puppeteer from 'puppeteer-core';
const paths=['/magnetsysteme/topfmagnete/','/catalogsearch/result/?q=Magnet','/en/magnetsysteme/topfmagnete/'];
const origin='https://pagespeed.schallenkammer.de', path=paths[Number(process.argv[2])];
if(!path||!process.env.U||!process.env.P) throw Error('Missing input');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U; delete process.env.P;
const url=origin+path;
const warm=await fetch(url,{headers:{authorization},redirect:'error'});
console.log("::notice::warm "+warm.status);
for(let i=0;i<2;i++) {
 const profile=i%2?'desktop':'mobile';
 const browser=await puppeteer.launch({executablePath:'/usr/bin/google-chrome',args:['--no-sandbox','--disable-background-networking','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE pagespeed.schallenkammer.de, EXCLUDE localhost, EXCLUDE 127.0.0.1']});
 try {
  const page=await browser.newPage();
  await page.setRequestInterception(true);
  page.on('request',req=>{
   const u=new URL(req.url());
   if(['data:','blob:','about:'].includes(u.protocol))return req.continue();
   if(u.origin!==origin||!['GET','HEAD'].includes(req.method()))return req.abort();
   return req.continue({headers:{...req.headers(),authorization}});
  });
  await page.setViewport({width:i?1350:412,height:i?850:823,isMobile:!i,deviceScaleFactor:i?1:1.75});
  let js=0,ajax=0;page.on('pageerror',()=>js++);page.on('response',r=>{if(r.status()>=400&&['fetch','xhr'].includes(r.request().resourceType()))ajax++});
  const response=await page.goto(url,{waitUntil:'domcontentloaded'});
  await new Promise(r=>setTimeout(r,4500));
  const read=()=>page.evaluate(()=>{
    const list=document.querySelectorAll('main .products.list .product-item-info');
    return [document.documentElement.lang,document.querySelectorAll('.message.empty').length,list.length,document.querySelector('.toolbar-amount')?.textContent.match(/\d+/g),document.querySelectorAll('#narrow-by-list a').length,document.querySelectorAll('main .pages-item-next a').length,document.querySelectorAll('main .sorter-options').length,document.querySelectorAll('main .product-item-photo img').length];
  });
  const result=await read();
  console.log('::notice::view '+JSON.stringify([profile,response.status(),result,js,ajax]));
  if(response.status()!==200||!result[2])throw Error('Missing product list');
  if(process.argv[2]==='0'){
    const links=await page.$$eval('#narrow-by-list a[href]',a=>a.map(x=>x.href).filter(x=>new URL(x).search));
    const filter=links.find(x=>new URL(x).origin===origin);
    if(filter){
      await page.goto(filter,{waitUntil:'domcontentloaded'});
      console.log('::notice::filter '+JSON.stringify(await read()));
      await page.goto(url,{waitUntil:'domcontentloaded'});
    }
    await page.goto(url+'?product_list_order=name',{waitUntil:'domcontentloaded'});
    console.log('::notice::sort '+JSON.stringify(await read()));
    await page.goto(url,{waitUntil:'domcontentloaded'});
  }
  const area=await page.$('main .message.empty,main .products.list, main .toolbar-products');
  if(area)await area.evaluate(x=>x.scrollIntoView({block:'center'}));
  await new Promise(r=>setTimeout(r,900));
  if(process.argv[2]==='0'){
    const root=await page.$('main');
    if(root){
      await root.evaluate(el=>el.scrollIntoView());
      await new Promise(r=>setTimeout(r,1200));
      const image=await page.screenshot({type:'webp',quality:42,encoding:'base64',clip:{x:0,y:await page.evaluate(()=>window.scrollY),width:i?1050:400,height:520}});
      for(let j=0;j<image.length;j+=2800)console.log('::notice::preview-'+profile+' '+j+' '+image.slice(j,j+2800));
    }
  }
 }finally{await browser.close()}
}
