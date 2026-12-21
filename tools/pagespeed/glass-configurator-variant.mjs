const localProducts = ['/glas-whiteboard.html','/glas-whiteboard-premium.html'];
const mark = 'pagespeed-glass-configurator-fragments';

function loadGlassConfigurator(target, address, complete) {
  const match = typeof address === 'string' && /^([^\s]+)\s+(.+)$/.exec(address.trim());
  const product = match && new URL(match[1], location.href);
  if (!product || product.origin !== location.origin ||
      !['/glas-whiteboard.html','/glas-whiteboard-premium.html'].includes(product.pathname) ||
      typeof complete !== 'function') {
    return target.load(address, complete);
  }
  if (!target.length) return target;
  let success;
  target.constructor.ajax({url:product.href, type:'GET', dataType:'html'}).done(function (html, status, xhr) {
    success = [html,status,xhr];
    const template = document.createElement('template');
    template.innerHTML = html;
    const findIn = target.constructor(template.content);
    findIn.find('script').remove();
    target.html(findIn.find(match[2]));
  }).always(function (xhr, status) {
    target.each(function () {
      complete.apply(this, success || [xhr.responseText,status,xhr]);
    });
  });
  return target;
}

export function rewriteGlass(html) {
  const documents = [...html.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)]
    .filter(([,body]) => localProducts.some(path=>body.includes(path)) &&
      body.includes('#configurator-main-softline') && body.includes('.load('));
  if (documents.length !== 2) throw Error('Expected exactly two configurator scripts');
  for (const [full,body] of documents) {
    const calls = [...body.matchAll(/(\$\(\s*(["'])#configurator-main-softline(?:-2)?\2\s*\))\s*\.load\(/g)];
    if (calls.length !== 1) throw Error('Unexpected Glassboards load call shape');
    const changed = body.replace(calls[0][0], 'loadGlassConfigurator(' + calls[0][1] + ', ');
    html = html.replace(full, full.replace(body,()=>changed));
  }
  return html.replace(/<\/head>/i, '<script id="' + mark + '">' + loadGlassConfigurator.toString() + '</script></head>');
}
