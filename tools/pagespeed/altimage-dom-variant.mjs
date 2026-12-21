export function prepareAltimage(html, candidate) {
  const sources = [...html.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)]
    .filter(([,body]) => body.includes('altnative_text_value') && body.includes('.product-items li'));
  if (sources.length !== 1) throw Error('Expected exactly one Altimage script');
  const source = sources[0];
  const ready = '$(document).ready(function(){';
  const fallback = "var altnative_text_value=$(\"#altnative_text_value\").val();";
  if (!source[1].includes(ready) || !source[1].includes(fallback)) throw Error('Unknown Altimage script shape');
  let script = source[1];
  if (candidate) {
    const start = script.indexOf("            $('img').each(function() {");
    const end = script.indexOf("            $('.product-items li').each", start);
    if (start < 0 || end < 0) throw Error('Missing CMS image loop');
    script = script.slice(0, start) + `
            if ($("#cms_page_value").val()) {
                var cmsBase = cms_config_value.replace('{page_title}', $("#cms_page_title_value").val())
                    .replace('{content_heading}', $("#cms_content_heading").val());
                $('img').each(function() {
                    var image = $(this);
                    var path = image.attr('src').split('/');
                    var basename = path[path.length - 1].split('.')[0];
                    var alt = /adobe/i.test(basename) ? cmsBase : cmsBase + ' ' + basename.toUpperCase();
                    image.attr('alt', alt);
                });
            }

` + script.slice(end);
  }
  const start = script.indexOf(ready) + ready.length;
  const end = script.lastIndexOf('});', script.lastIndexOf('});') - 3);
  if (end <= start) throw Error('Missing Altimage ready callback');
  script = script.slice(0, start) + "\nvar psAltimageStart = performance.now();\n" + script.slice(start, end)
    + "\nwindow.psAltimageMs = performance.now() - psAltimageStart;\n" + script.slice(end);
  return html.slice(0, source.index) + source[0].replace(source[1], () => script) + html.slice(source.index + source[0].length);
}
