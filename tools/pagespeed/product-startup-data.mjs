import {gzipSync} from 'node:zlib';
const origin='https://pagespeed.schallenkammer.de';
const routes=['/ampeln.html','/magnetfolie-190-roh.html','/magnetsystem-topfmagnet-mit-magnetkern-aus-ferrit.html','/en/traffic-lights.html'];
if (!process.env.U || !process.env.P) throw Error('Missing authentication');
const authorization='Basic '+Buffer.from(process.env.U+':'+process.env.P).toString('base64');
delete process.env.U;
delete process.env.P;
for (const path of routes) {
  const res=await fetch(origin+path,{headers:{authorization},redirect:'error',signal:AbortSignal.timeout(20000)});
  if (res.status!==200) throw Error('HTTP '+res.status);
  const html=await res.text();
  const scripts=[...html.matchAll(/<script\b[^>]*type=(["'])text\/x-magento-init\1[^>]*>([\s\S]*?)<\/script>/gi)];
  const rows={gallery:[],attributes:[],configurable:[]};
  for (const [, , source] of scripts) {
    if (!/mage\/gallery\/gallery|attribute-update|swatch-renderer/.test(source)) continue;
    const init=JSON.parse(source);
    for (const components of Object.values(init)) {
      for (const [module,data] of Object.entries(components)) {
        if (module==='mage/gallery/gallery') {
          const records=data.data;
          const images=records.filter(row=>row.type==='image'||!row.type);
          const placeholder=html.match(/<img\b(?=[^>]*\bclass=["'][^"']*gallery-placeholder__image)[^>]*\bsrc=(["'])(.*?)\1/i)?.[2];
          const main=images.find(row=>row.isMain)??images[0];
          const full=main?.img?new URL(main.img,origin):null;
          const original=placeholder?new URL(placeholder.replaceAll('&amp;','&'),origin):null;
          rows.gallery.push({frames:records.length,bytes:Buffer.byteLength(JSON.stringify(data)),samePlaceholder:full?.href===original?.href});
        }
        if (module==='Econsor_UpdateChildAttributes/js/attribute-update') {
          const values=Object.values(data.attributeValues??{});
          const tables=values.flatMap(entry=>typeof entry.product_table==='string'?[entry.product_table]:[]);
          rows.attributes.push({variants:values.length,tables:tables.length,unique:new Set(tables).size,
            bytes:Buffer.byteLength(JSON.stringify(data)),gzip:gzipSync(JSON.stringify(data)).length});
        }
        if (module==='Magento_Swatches/js/swatch-renderer') {
          const options=data.jsonConfig??{};
          rows.configurable.push({variants:Object.keys(options.index??{}).length,
            bytes:Buffer.byteLength(JSON.stringify(data)),gzip:gzipSync(JSON.stringify(data)).length});
        }
      }
    }
  }
  if (!rows.gallery.length) throw Error('Gallery data not found');
  console.log('::notice::PageSpeed product startup data '+JSON.stringify({path,...rows}));
}
