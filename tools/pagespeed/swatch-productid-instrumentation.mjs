export function instrumentProductIdReads() {
  const context = window.requirejs?.s?.contexts?._;
  const $ = context?.defined?.jquery;
  const Widget = $?.mage?.SwatchRenderer;
  if (!Widget?.prototype?.getProductId) {
    return {active:false};
  }
  const original = Widget.prototype.getProductId;
  window.productIdReads = {lookups:0, absentWidget:0, duration:0};
  Widget.prototype.getProductId = function (...args) {
    const start = performance.now();
    const result = original.apply(this,args);
    const metrics = window.productIdReads;
    metrics.lookups++;
    metrics.absentWidget += this.attributeUpdate?.data('updatechildattributesAttributeUpdate') === undefined ? 1 : 0;
    metrics.duration += performance.now() - start;
    return result;
  };
  return {
    active:true,
    candidates:[...document.querySelectorAll('.swatch-option')].filter(e => e.getClientRects().length &&
      getComputedStyle(e).visibility === 'visible' &&
      getComputedStyle(e).display !== 'none').length,
  };
}
