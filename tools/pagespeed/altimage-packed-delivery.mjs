import {createHash} from 'node:crypto';
import {readFileSync,writeFileSync} from 'node:fs';
import {gzipSync} from 'node:zlib';
import {parse} from 'acorn';
import {simple} from 'acorn-walk';

const origin='https://pagespeed.schallenkammer.de';
const routes=[
  ['de','search','/catalogsearch/result/?q=Magnet'],
  ['en','search','/en/catalogsearch/result/?q=Magnet'],
  ['de','filtered','/catalogsearch/result/index/?cat=3&q=Magnet'],
  ['en','filtered','/en/catalogsearch/result/index/?cat=3&q=Magnet'],
];
const columns=['name','sku','color','manufacturer'];
const titles=new Set([...columns,'productAltData']);
const phase=process.argv[2], file=process.argv[3];
if (!['before','after'].includes(phase)||!file||!process.env.U||!process.env.P) throw Error('Missing input');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;

function readData(html, expectPacked) {
  const script=[...html.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script\s*>/g)]
    .filter(match=>match[1].includes('altnative_text_value')&&match[1].includes('product_config_value'));
  if (script.length!==1) throw Error('Expected one image metadata script');
  const source=script[0][1];
  const maps={};
  simple(parse(source,{ecmaVersion:'latest'}),{VariableDeclarator(node){
    if (!titles.has(node.id.name)||!['ObjectExpression','ArrayExpression'].includes(node.init?.type)) return;
    if (Object.prototype.hasOwnProperty.call(maps,node.id.name)) throw Error('Repeated data map');
    maps[node.id.name]=JSON.parse(source.slice(node.init.start,node.init.end));
  }});
  let tuples;
  if (expectPacked) {
    if (Object.keys(maps).length!==1||!maps.productAltData) throw Error('Packed data not served');
    tuples=maps.productAltData;
  } else {
    if (Object.keys(maps).length!==4||!columns.every(name=>maps[name])) throw Error('Legacy maps missing');
    const ids=Object.keys(maps.name);
    if (!columns.every(name=>JSON.stringify(Object.keys(maps[name]))===JSON.stringify(ids))) throw Error('Legacy ID sets differ');
    tuples=Object.fromEntries(ids.map(id=>[id,columns.map(name=>maps[name][id])]));
  }
  const ids=Object.keys(tuples);
  if (!ids.length||!ids.every(id=>/^[0-9]+$/.test(id)&&tuples[id].length===4)) throw Error('Unexpected image metadata shape');
  return {entries:ids.length, signature:createHash('sha256').update(JSON.stringify(tuples)).digest('hex'),
    scriptBytes:Buffer.byteLength(source),htmlBytes:Buffer.byteLength(html),estimatedGzip:gzipSync(html).length};
}

const baseline=phase==='after'?JSON.parse(readFileSync(file,'utf8')):{};
const observations={};
for (const [language,kind,path] of routes) {
  const key=language+'/'+kind;
  try {
    const response=await fetch(origin+path,{headers:{authorization},redirect:'error',signal:AbortSignal.timeout(20000)});
    if (response.status!==200) throw Error('Unexpected storefront status');
    const data=readData(await response.text(),phase==='after'&&kind==='search');
    if (phase==='after'&&data.signature!==baseline[key]?.signature) throw Error('Image metadata changed');
    observations[key]=data;
    console.log('::notice::PageSpeed packed data '+JSON.stringify({phase,key,...data}));
  } catch (error) {
    console.log('::error::PageSpeed packed data '+phase+' '+key+' '+error.message);
    process.exitCode=1;
  }
}
if (!process.exitCode&&phase==='before') writeFileSync(file,JSON.stringify(observations),{flag:'wx'});
