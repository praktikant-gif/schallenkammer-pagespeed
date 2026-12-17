import assert from 'node:assert/strict';
import postcss from 'postcss';

function criticalStylesheet(css, ranges) {
  const root=postcss.parse(css);
  const matched=ranges.map(({startOffset,endOffset})=>[startOffset,endOffset])
    .filter(([start,end])=>Number.isSafeInteger(start)&&Number.isSafeInteger(end)&&start>=0&&end>start)
    .sort((a,b)=>a[0]-b[0]);
  assert.ok(matched.length>0,'Expected matched stylesheet rules');
  const keepDefinition=/^(?:-webkit-|-moz-)?keyframes$|^(?:font-face|font-feature-values|property|counter-style|layer|namespace|import)$/i;
  root.walkRules(rule=>{
    let parent=rule.parent;
    while(parent.type!=='root'){
      if(parent.type==='atrule'&&/keyframes$/i.test(parent.name))return;
      parent=parent.parent;
    }
    const start=rule.source.start.offset,end=rule.source.end.offset;
    if(!matched.some(([from,to])=>from<end&&to>start))rule.remove();
  });
  const wrappers=[];
  root.walkAtRules(rule=>{wrappers.push(rule);});
  for(const at of wrappers.reverse()){
    if(at.nodes?.length===0&&!keepDefinition.test(at.name))at.remove();
  }
  const output=root.toString();
  assert.ok(output.length<css.length/2&&output.length>0,'Coverage did not produce a smaller initial stylesheet');
  return output;
}

export {criticalStylesheet};
