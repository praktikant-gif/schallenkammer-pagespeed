import {createHash} from 'node:crypto';
import {readFileSync,writeFileSync} from 'node:fs';
import {parse} from 'acorn';
import {simple} from 'acorn-walk';

const [bundlePath,candidatePath,sourceHash,moduleHash,outputPath]=process.argv.slice(2);
if(![sourceHash,moduleHash].every(v=>/^[a-f0-9]{64}$/.test(v||''))||!outputPath)
 throw Error('Expected bundle, module, two SHA-256 values and a new output file');

const sha=value=>createHash('sha256').update(value).digest('hex');
const bundle=readFileSync(bundlePath,'utf8');
if(sha(bundle)!==sourceHash)throw Error('Unexpected original bundle hash');
const candidate=readFileSync(candidatePath,'utf8').trim().replace(/;$/,'');
const moduleCalls=text=>{
 const nodes=[];
 simple(parse(text,{ecmaVersion:'latest'}),{CallExpression(node){
  if(node.callee.name==='define'&&node.arguments[0]?.value==='statistician')nodes.push(node);
 }});
 return nodes;
};
const calls=moduleCalls(bundle);
if(calls.length!==1||moduleCalls(candidate).length!==1)throw Error('Expected exactly one statistician definition');
const node=calls[0];
if(sha(bundle.slice(node.start,node.end))!==moduleHash)throw Error('Unexpected statistician definition');
const output=bundle.slice(0,node.start)+candidate+bundle.slice(node.end);
parse(output,{ecmaVersion:'latest'});
writeFileSync(outputPath,output,{flag:'wx'});
console.log(JSON.stringify({original:sourceHash,module:moduleHash,output:sha(output),bytes:Buffer.byteLength(output)}));
