const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(process.argv[2], 'utf8');
let widget, writes = 0, pending, pagehide;
const storage = new Map();
const window = {
  localStorage: {
    getItem: key => storage.get(key),
    setItem: (key, value) => { writes++; storage.set(key, value); },
    removeItem: key => storage.delete(key),
  },
  setTimeout: fn => { pending = fn; return 1; },
  clearTimeout: () => { pending = undefined; },
  addEventListener: (event, fn) => { if (event === 'pagehide') pagehide = fn; },
};
vm.runInNewContext(source, {
  window,
  define(name, deps, factory) { if (name === 'statistician') widget = factory(); },
});
widget.collect({ a: true, b: true, c: true });
for (let index = 0; index < 249; index++)widget.utilize(index % 2 ? 'a' : 'b');
assert.equal(writes, 1);
assert.deepEqual([...widget.getUsed()].sort(), ['a','b']);
assert.deepEqual([...widget.getUnused()], ['c']);
pending();
assert.equal(writes, 2);
assert.deepEqual(JSON.parse(storage.get('used')).sort(), ['a','b']);
widget.utilize('c');
pagehide();
assert.deepEqual(JSON.parse(storage.get('used')).sort(), ['a','b','c']);
widget.utilize('a');
widget.clear();
pagehide();
assert.equal(storage.has('used'), false);
assert.equal(pending, undefined);
console.log('249 module registrations batched, buffer reads, pagehide and clear verified');
