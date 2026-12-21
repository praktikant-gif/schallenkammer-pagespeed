import {writeFile} from 'node:fs/promises';
const origin='https://pagespeed.schallenkammer.de';
const names=['Magnete-Organisationsmagnete-bedruckt-farbig-Ferrit-Neodym-01-web_1.webp','Magnetsysmbol-Pfeil_1.webp'];
if (!process.env.U||!process.env.P) throw Error('Missing input');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
for(const name of names){
  const response=await fetch(origin+'/media/iopt/wysiwyg/'+name,{headers:{authorization},redirect:'error',signal:AbortSignal.timeout(20000)});
  if(response.status!==200||!/^image\/webp/i.test(response.headers.get('content-type')??''))throw Error('Incorrect image response');
  await writeFile(name,Buffer.from(await response.arrayBuffer()),{flag:'wx'});
}
