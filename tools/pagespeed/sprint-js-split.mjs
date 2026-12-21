import {createHash} from 'node:crypto';
import {readFileSync, writeFileSync} from 'node:fs';
import {join} from 'node:path';
import {gzipSync} from 'node:zlib';
import {parse} from 'acorn';

const [bundlePath, fallbackRoot, planPath, outputPath] = process.argv.slice(2);
if (!outputPath) throw new Error('Expected bundle, fallback directory, split plan, and output path');

const plan = JSON.parse(readFileSync(planPath, 'utf8'));
const source = readFileSync(bundlePath, 'utf8');
if (createHash('sha256').update(source).digest('hex') !== plan.sha256) {
    throw new Error('The merged file differs from the inventoried source');
}

if (!Array.isArray(plan.modules) || plan.modules.length === 0) throw new Error('Empty split plan');
const planned = new Set(plan.modules);
for (const name of planned) {
    if (!/^[\w@.-]+(?:\/[\w@.-]+)*\.js$/.test(name) ||
        name.split('/').some(part => part === '.' || part === '..')) {
        throw new Error('Invalid standalone script path');
    }
}

function property(object, name) {
    return object?.type === 'ObjectExpression'
        ? object.properties.find(entry => !entry.computed && (entry.key.name ?? entry.key.value) === name)?.value
        : undefined;
}

const removed = new Set();
const replacements = [];
for (const statement of parse(source, {ecmaVersion: 'latest'}).body) {
    const call = statement.expression;
    if (call?.type !== 'CallExpression' ||
        call.callee.object?.name !== 'require' || call.callee.property?.name !== 'config') continue;
    const pool = property(property(call.arguments[0], 'config'), 'jsbuild');
    if (pool?.type !== 'ObjectExpression') continue;
    const kept = pool.properties.filter(entry => {
        const name = entry.computed ? null : entry.key?.name ?? entry.key?.value;
        if (!planned.has(name)) return true;
        const standalone = readFileSync(join(fallbackRoot, name), 'utf8').trim();
        if (!standalone || standalone !== entry.value?.value?.trim?.()) {
            throw new Error('The standalone module differs from the bundled module: ' + name);
        }
        removed.add(name);
        return false;
    });
    if (kept.length !== pool.properties.length) {
        const content = kept.map(entry => source.slice(entry.start, entry.end)).join(',');
        replacements.push({start: pool.start, end: pool.end, content: '{' + content + '}'});
    }
}
if (removed.size !== planned.size) throw new Error('One or more selected modules were absent from the source');

let candidate = source;
for (const {start, end, content} of replacements.reverse()) {
    candidate = candidate.slice(0, start) + content + candidate.slice(end);
}
parse(candidate, {ecmaVersion: 'latest'});
const savings = gzipSync(source).length - gzipSync(candidate).length;
if (savings < 50000) throw new Error('The candidate saves only ' + savings + ' gzip bytes');
writeFileSync(outputPath, candidate, {flag: 'wx'});
console.log(JSON.stringify({modules: [...removed], savings}));
