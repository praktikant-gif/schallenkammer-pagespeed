const origin='https://pagespeed.schallenkammer.de';
if (!process.env.U || !process.env.P) throw Error('Missing storefront authentication');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
const routes=['/catalogsearch/result/?q=Magnet','/en/catalogsearch/result/?q=Magnet'];
const firstProduct=/<img\b[^>]*\sclass=(?:"[^"]*\bproduct-image-photo\b[^"]*"|'[^']*\bproduct-image-photo\b[^']*')[^>]*>/i;
function cacheState(response) {
  const values={};
  for (const header of ['x-magento-cache-debug','x-cache','age']) {
    const value=response.headers.get(header);
    if (value && /^[A-Z0-9 ,_-]{1,40}$/i.test(value)) values[header]=value;
  }
  return values;
}

for (const seconds of [0,15,30]) {
  if (seconds) await new Promise(resolve=>setTimeout(resolve,seconds*1000));
  const result=await Promise.all(routes.map(async (route,index)=>{
    const response=await fetch(origin+route,{headers:{authorization},redirect:'error',signal:AbortSignal.timeout(20000)});
    const markup=await response.text();
    const tag=markup.match(firstProduct)?.[0]??'';
    const high=/\sfetchpriority=(["'])high\1/i.test(tag);
    const eager=/\sloading=(["'])eager\1/i.test(tag);
    console.log('::notice::PageSpeed delivery gate '+JSON.stringify({
      store:index===0?'de':'en',status:response.status,high,eager,cache:cacheState(response),
    }));
    return response.status===200&&high&&eager;
  }));
  if (result.every(Boolean)) process.exit(0);
}
process.exitCode=1;
