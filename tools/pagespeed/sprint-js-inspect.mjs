import {execFileSync} from 'node:child_process';
import {mkdirSync, readFileSync, writeFileSync} from 'node:fs';
import {dirname, join} from 'node:path';
import {createHash} from 'node:crypto';
import {gzipSync} from 'node:zlib';
import {parse} from 'acorn';

const origin = 'https://pagespeed.schallenkammer.de';
const routes = ['/', '/magnetfolien/', '/ampeln.html', '/catalogsearch/result/?q=Magnet', '/magnete-fuer-lean-management'];
const {HTTP_USER, HTTP_PASSWORD} = process.env;
if (!HTTP_USER || !HTTP_PASSWORD) throw new Error('HTTP credentials unavailable');
function fetchText(url) {
    const target = new URL(url, origin);
    if (target.origin !== origin || target.username || target.password) throw new Error('Unexpected origin');
    const result = execFileSync('curl', [
        '--silent', '--show-error', '--max-time', '30',
        '--user', HTTP_USER + ':' + HTTP_PASSWORD,
        '--write-out', '\n%{http_code}', target.href
    ], {encoding: 'utf8', maxBuffer: 8 * 1024 * 1024});
    if (!result.endsWith('\n200')) throw new Error('HTTP ' + result.slice(-3) + ' for ' + target.pathname);
    return result.slice(0, -4);
}

function property(object, name) {
    return object?.type === 'ObjectExpression'
        ? object.properties.find(entry => !entry.computed && (entry.key.name ?? entry.key.value) === name)?.value
        : undefined;
}

function pools(source) {
    return parse(source, {ecmaVersion: 'latest'}).body.flatMap(statement => {
        const expression = statement.expression;
        if (expression?.type !== 'CallExpression' ||
            expression.callee.object?.name !== 'require' || expression.callee.property?.name !== 'config') return [];
        const pool = property(property(expression.arguments[0], 'config'), 'jsbuild');
        return pool?.type === 'ObjectExpression' ? [pool] : [];
    });
}

const summaries = new Map();
for (const route of routes) {
    const html = fetchText(route);
    const assets = [...html.matchAll(/<script\b[^>]*\bsrc=["']([^"']+)["'][^>]*>/gi)]
        .map(match => new URL(match[1], origin))
        .filter(url => url.origin === origin && /^\/static\/(?:version\d+\/)?_cache\/merged\/[\da-f]+\.min\.js$/.test(url.pathname));
    if (assets.length !== 1) throw new Error('Expected one merged script for ' + route);
    const path = assets[0].pathname;
    if (!summaries.has(path)) {
        const source = fetchText(path);
        const groups = new Map();
        const largest = [];
        for (const pool of pools(source)) {
            for (const entry of pool.properties) {
                const name = entry.key?.name ?? entry.key?.value;
                if (typeof name !== 'string' || typeof entry.value?.value !== 'string') continue;
                const group = name.match(/^[a-zA-Z0-9]+_[a-zA-Z0-9]+(?=\/)/)?.[0] ?? '(other)';
                if (!groups.has(group)) groups.set(group, []);
                groups.get(group).push(entry.value.value);
                if (/^[a-zA-Z0-9_@./-]+$/.test(name)) {
                    largest.push([name, gzipSync(entry.value.value).length]);
                }
            }
        }
        summaries.set(path, {
            routes: [],
            bytes: Buffer.byteLength(source),
            gzip: gzipSync(source).length,
            sha256: createHash('sha256').update(source).digest('hex'),
            largest: largest.sort((a, b) => b[1] - a[1]).slice(0, 15),
            groups: [...groups].map(([group, entries]) => [group, entries.length, gzipSync(entries.join('\n')).length])
                .sort((a, b) => b[2] - a[2]).slice(0, 15)
        });
    }
    summaries.get(path).routes.push(route);
}
for (const [path, summary] of summaries) {
    console.log(JSON.stringify({path, ...summary}));
}


const planPath = process.argv[2];
if (planPath) {
    const plans = JSON.parse(readFileSync(planPath, 'utf8'));
    const fallback = join(process.cwd(), 'standalone');
    for (const plan of plans) {
        if (!summaries.has(plan.path)) throw new Error('Unrecognized merged script');
        for (const name of plan.modules) {
            if (!/^[\w@.-]+(?:\/[\w@.-]+)*\.js$/.test(name) ||
                name.split('/').some(part => part === '.' || part === '..')) {
                throw new Error('Unexpected module path');
            }
            const file = join(fallback, name);
            mkdirSync(dirname(file), {recursive: true});
            writeFileSync(file, fetchText('/static/frontend/econsor/schallenkammer/de_DE/' + name));
        }
        const original = join(process.cwd(), 'original.js');
        const candidate = join(process.cwd(), 'candidate-' + plan.sha256 + '.js');
        const input = join(process.cwd(), 'split-plan.json');
        writeFileSync(original, fetchText(plan.path));
        writeFileSync(input, JSON.stringify(plan));
        const summary = execFileSync(process.execPath, [
            'split.mjs', original, fallback, input, candidate
        ], {encoding: 'utf8'});
        console.log(JSON.stringify({path: plan.path, ...JSON.parse(summary)}));
    }
}
