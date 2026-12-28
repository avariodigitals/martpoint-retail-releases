(function(root) {
  'use strict';
  function amount(value, fallback) {
    var n = Number(value);
    return value !== null && value !== '' && Number.isFinite(n) ? n : fallback;
  }
  function price(normal, wholesale, policy) {
    if (!policy || policy.source === 'normal') return amount(normal, 0);
    var base = policy.source === 'group' ? amount(wholesale, null) : amount(normal, 0);
    if (base === null || (policy.source === 'group' && base <= 0)) return null;
    var factor = 1 + (policy.direction === 'Decrease' ? -1 : 1) * Number(policy.percent) / 100;
    var scale = Math.pow(10, policy.decimals === undefined ? 2 : policy.decimals);
    return Math.round((base * factor + Number.EPSILON) * scale) / scale;
  }
  function label(p) {
    if (!p || p.source === 'normal') return '';
    return p.name + ' · ' + (p.source === 'group' ? 'Wholesale ' : 'Selected price ') +
      (p.direction === 'Decrease' ? '−' : '+') + p.percent + '%';
  }
  function storage() { try { return root.localStorage || null; } catch (e) { return null; } }
  function readJson(key) {
    var ls = storage(); if (!ls) return null;
    try { return JSON.parse(ls.getItem(key)); } catch (e) { return null; }
  }
  function writeJson(key, value) {
    var ls = storage(); if (!ls) return false;
    try { ls.setItem(key, JSON.stringify(value)); return true; } catch (e) { return false; }
  }
  /* The rule this device last saw for a customer: their own lookup, or the
   * store-wide list saved by prime(). */
  function saved(store, customer) {
    var own = readJson('mp-customer-price:' + store + ':' + customer);
    if (own && own.version) return own;
    var all = readJson('mp-customer-prices:' + store);
    var p = all && all.policies ? all.policies[String(customer)] : null;
    return p && p.version ? p : null;
  }
  function timedFetch(url, ms) {
    var ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
    var timer = ctrl ? setTimeout(function(){ ctrl.abort(); }, ms) : null;
    return fetch(url, {credentials:'same-origin', cache:'no-store', signal: ctrl ? ctrl.signal : undefined})
      .then(function(r){ if (timer) clearTimeout(timer); return r; }, function(e){ if (timer) clearTimeout(timer); throw e; });
  }
  function load(base, store, customer) {
    var key = 'mp-customer-price:' + store + ':' + customer;
    var url = base.replace(/\/$/, '') + '/customer_groups/pricing?customer_id=' + encodeURIComponent(customer);
    return timedFetch(url, 8000)
      .then(function(r){
        if(!r.ok) throw new Error('Could not check customer pricing.');
        return r.json().then(function(res){
          if(res.error) throw new Error(res.error);
          writeJson(key, res.policy);
          return res.policy;
        });
      }, function(){
        // No connection (or a dead one that timed out). Offline rules are only
        // a quote: checkout/sync validates their version and price.
        var p = saved(store, customer);
        if (p) return p;
        throw new Error('Offline: this customer\'s pricing is not saved on this device yet. Use walk-in, or reconnect once to prepare it.');
      });
  }
  /* Save every customer's rule for this store on the device (for offline tills). */
  function prime(base, store) {
    return timedFetch(base.replace(/\/$/, '') + '/customer_groups/pricing_all', 30000)
      .then(function(r){ if(!r.ok) throw new Error('Could not download customer pricing.'); return r.json(); })
      .then(function(res){
        if (!res || res.error || !res.policies) throw new Error((res && res.error) || 'Could not download customer pricing.');
        writeJson('mp-customer-prices:' + store, {policies: res.policies, savedAt: Date.now()});
        return Object.keys(res.policies).length;
      });
  }
  var api = {price:price, label:label, load:load, prime:prime, saved:saved};
  root.MpCustomerPricing = api;
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
})(typeof window === 'undefined' ? globalThis : window);
