<?php $this->load->view('storefront/commerce'); ?>
<div class="mp-breadcrumb">
  <a href="<?= base_url('store/' . ($settings->store_slug ?? '')); ?>">Home</a> &rsaquo; Cart
</div>

<div id="mp-commerce-identity" role="status" style="padding:12px 24px;font-size:13px;"></div>
<div class="mp-section mp-cart-section" id="cart-container"></div>

<!-- Order Success Overlay -->
<div class="mp-order-success-overlay" id="order-success-overlay">
  <div class="mp-order-success-card">
    <div class="mp-success-icon-wrap">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
    </div>
    <div class="mp-success-title" id="success-title">Order Received!</div>
    <div class="mp-success-msg" id="success-msg">Your order has been received and is being processed. We'll contact you shortly.</div>
    <div class="mp-success-order-code" id="success-code">Order #---</div>
    <div id="success-wa-note" style="display:none;" class="mp-success-wa-note">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.008-.57-.008-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347"/></svg>
      <span>Your order has also been sent to the store on WhatsApp.</span>
    </div>
    <div class="mp-success-actions">
      <a href="<?= base_url('store/' . ($settings->store_slug ?? '')); ?>" class="mp-success-btn mp-success-btn-secondary">Continue Shopping</a>
      <a href="#" id="success-track-btn" class="mp-success-btn mp-success-btn-primary">View Order</a>
    </div>
  </div>
</div>

<style>
  .mp-sticky-cart { display:none !important; }
  /* The floating WhatsApp bubble overlaps the sticky Place Order button on
     mobile checkout — hide it here, the shopper is already ordering. */
  .mp-sticky-wa { display:none !important; }
  .mp-cart-section { padding-top:24px !important; }

  /* Checkout UI always renders in a clean sans face — theme display fonts
     (serif headlines etc.) must not leak into forms and controls */
  #cart-container, #cart-container input, #cart-container textarea,
  #cart-container select, #cart-container button, #cart-container label {
    font-family: var(--mp-font, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif);
  }

  /* Two-column layout — spacious item list + form on the left,
     compact sticky summary on the right */
  .mp-cart-layout { display:grid; grid-template-columns:minmax(0,1fr) 360px; gap:32px; align-items:start; }
  @media(max-width:959px){
    .mp-cart-layout { grid-template-columns:1fr; gap:24px; }
  }
  .mp-cart-aside { position:sticky; top:80px; }
  @media(max-width:959px){ .mp-cart-aside { position:static; } }

  /* Item list — one bordered container, rows separated by hairlines */
  .mp-items-card { background:var(--mp-white); border:1px solid var(--mp-border); border-radius:var(--mp-radius); margin-bottom:24px; overflow:hidden; }
  .mp-items-head { display:flex; justify-content:space-between; align-items:baseline; padding:18px 24px; border-bottom:1px solid var(--mp-border); }
  .mp-items-title { font-size:15px; font-weight:700; color:var(--mp-dark); }
  .mp-items-count { font-size:13px; color:var(--mp-gray); }
  .mp-item { display:grid; grid-template-columns:72px minmax(0,1fr) auto; grid-template-areas:'img body side'; gap:16px; padding:18px 24px; align-items:center; }
  .mp-item + .mp-item { border-top:1px solid var(--mp-border); }
  .mp-item-img { grid-area:img; width:72px; height:72px; border-radius:10px; background:var(--mp-light-gray); overflow:hidden; }
  .mp-item-img img { width:100%; height:100%; object-fit:cover; display:block; }
  .mp-item-body { grid-area:body; min-width:0; }
  .mp-item-name { font-size:15px; font-weight:600; color:var(--mp-dark); line-height:1.35; }
  .mp-item-meta { display:flex; align-items:center; gap:8px; margin-top:4px; font-size:12.5px; color:var(--mp-gray); flex-wrap:wrap; }
  .mp-item-type { font-size:10.5px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; padding:2px 8px; border-radius:999px; background:var(--mp-light-gray); color:var(--mp-gray); }
  .mp-item-stockwarn { font-size:12px; color:var(--mp-warning); font-weight:600; margin-top:4px; }
  .mp-item-side { grid-area:side; display:flex; flex-direction:column; align-items:flex-end; gap:10px; }
  .mp-item-price { font-size:15px; font-weight:700; color:var(--mp-dark); white-space:nowrap; }
  .mp-item-actions { display:flex; align-items:center; gap:8px; }
  .mp-stepper { display:inline-flex; align-items:center; border:1px solid var(--mp-border); border-radius:999px; }
  .mp-stepper button { width:36px; height:36px; border:none; background:transparent; font-size:17px; line-height:1; cursor:pointer; color:var(--mp-dark); display:flex; align-items:center; justify-content:center; }
  .mp-stepper button:hover { background:var(--mp-light-gray); }
  .mp-stepper button:first-child { border-radius:999px 0 0 999px; }
  .mp-stepper button:last-child { border-radius:0 999px 999px 0; }
  .mp-stepper span { min-width:30px; text-align:center; font-weight:600; font-size:14px; color:var(--mp-dark); }
  .mp-item-remove { background:none; border:none; color:var(--mp-gray); cursor:pointer; padding:8px; border-radius:8px; display:flex; align-items:center; }
  .mp-item-remove:hover { color:var(--mp-danger); background:rgba(239,68,68,.08); }
  .mp-item-remove svg { width:16px; height:16px; }
  @media(max-width:959px){
    .mp-item { grid-template-columns:56px minmax(0,1fr); grid-template-areas:'img body' 'side side'; padding:16px; }
    .mp-item-img { width:56px; height:56px; }
    .mp-item-side { flex-direction:row; align-items:center; justify-content:space-between; }
  }

  /* Checkout sections — restrained cards, no shadows */
  .mp-checkout-card { background:var(--mp-white); border-radius:var(--mp-radius); border:1px solid var(--mp-border); padding:22px 24px; margin-bottom:16px; }
  .mp-checkout-card-title { font-size:15px; font-weight:700; margin-bottom:16px; display:flex; align-items:center; gap:10px; color:var(--mp-dark); }
  .mp-checkout-card-title .mp-step-num { width:22px; height:22px; border-radius:50%; background:var(--mp-primary); color:#fff; font-size:12px; font-weight:700; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
  .mp-checkout-fields { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
  .mp-checkout-fields .mp-field-full { grid-column:1 / -1; }
  @media(max-width:560px){ .mp-checkout-fields { grid-template-columns:1fr; } }
  .mp-cart-input { width:100%; padding:12px 14px; border:1px solid var(--mp-border); border-radius:var(--mp-radius-sm); font-size:14px; outline:none; transition:border-color .2s, box-shadow .2s; background:var(--mp-white); color:var(--mp-dark); }
  .mp-cart-input:focus { border-color:var(--mp-primary); box-shadow:0 0 0 3px rgba(59,130,246,0.1); }
  .mp-cart-input.mp-error { border-color:var(--mp-danger); box-shadow:0 0 0 3px rgba(239,68,68,0.08); }
  .mp-field-error { font-size:12px; color:var(--mp-danger); margin-top:4px; display:none; }
  .mp-field-error.show { display:block; }
  .mp-cart-label { font-size:12.5px; font-weight:600; color:var(--mp-gray); margin-bottom:6px; display:block; letter-spacing:.01em; }

  /* Shipping notice */
  .mp-ship-notice { background:#FEF3C7; border:1px solid #FCD34D; border-radius:var(--mp-radius-sm); padding:12px 14px; margin-bottom:16px; font-size:13px; color:#92400E; line-height:1.5; display:flex; gap:8px; align-items:flex-start; }
  .mp-ship-notice i { margin-top:2px; flex-shrink:0; }

  /* Inline city selector — expands within the page, never an OS dropdown */
  .mp-citysel { position:relative; }
  .mp-citysel-btn { width:100%; display:flex; align-items:center; justify-content:space-between; padding:12px 14px; border:1px solid var(--mp-border); border-radius:var(--mp-radius-sm); font-size:14px; background:var(--mp-white); color:var(--mp-dark); cursor:pointer; text-align:left; }
  .mp-citysel-btn i { color:var(--mp-gray); font-size:12px; }
  .mp-citysel-btn.mp-error { border-color:var(--mp-danger); }
  .mp-citysel-list { display:none; margin-top:4px; border:1px solid var(--mp-border); border-radius:var(--mp-radius-sm); background:var(--mp-white); max-height:240px; overflow-y:auto; }
  .mp-citysel.open .mp-citysel-list { display:block; }
  .mp-citysel-group { padding:8px 14px 4px; font-size:11px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--mp-gray); }
  .mp-citysel-opt { padding:10px 14px; font-size:14px; color:var(--mp-dark); cursor:pointer; }
  .mp-citysel-opt:hover { background:var(--mp-light-gray); }
  .mp-citysel-opt.disabled { color:var(--mp-gray); cursor:not-allowed; opacity:.7; }
  .mp-location-suggestions { display:none; margin-top:4px; border:1px solid var(--mp-border); border-radius:var(--mp-radius-sm); background:var(--mp-white); max-height:200px; overflow-y:auto; }
  .mp-location-suggestions.open { display:block; }
  .mp-location-suggestions button { display:block; width:100%; border:0; border-bottom:1px solid var(--mp-border); background:transparent; padding:10px 12px; text-align:left; color:var(--mp-dark); cursor:pointer; }
  .mp-location-suggestions button:hover,.mp-location-suggestions button:focus { background:var(--mp-light-gray); }

  /* Payment/Shipping option rows — hairline borders, tinted active state */
  .mp-payment-options { display:flex; flex-direction:column; gap:8px; }
  .mp-payment-option { display:flex; align-items:center; gap:12px; padding:14px 16px; border:1px solid var(--mp-border); border-radius:var(--mp-radius-sm); cursor:pointer; background:var(--mp-white); transition:border-color .15s, background .15s; }
  .mp-fulfilment-copy { flex:1; min-width:0; display:block; }
  .mp-payment-option:hover { border-color:var(--mp-primary); }
  .mp-payment-option.active { border-color:var(--mp-primary); background:#EFF6FF; }
  .mp-pay-divider { font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--mp-gray); margin:14px 0 4px; display:flex; align-items:center; gap:10px; }
  .mp-pay-divider::after { content:''; flex:1; height:1px; background:var(--mp-border); }
  .mp-payment-option input { width:18px; height:18px; flex-shrink:0; accent-color:var(--mp-primary); }
  .mp-payment-option > div { flex:1; min-width:0; }
  .mp-pay-label { font-size:14px; font-weight:600; color:var(--mp-dark); }
  .mp-pay-desc { font-size:12px; color:var(--mp-gray); margin-top:2px; line-height:1.45; }
  .mp-fulfilment-copy .mp-pay-label, .mp-fulfilment-copy .mp-pay-desc { display:block; }
  .mp-cart-hint { font-size:12px; color:var(--mp-gray); margin-top:10px; line-height:1.45; }
  .mp-pay-fee { font-size:13.5px; font-weight:700; color:var(--mp-primary); white-space:nowrap; }
  @media(max-width:560px){
    .mp-cart-section { padding-left:12px!important; padding-right:12px!important; }
    .mp-checkout-card { padding:16px!important; margin-bottom:14px!important; }
    .mp-checkout-card-title { gap:10px; line-height:1.3; margin-bottom:16px; }
    .mp-payment-option { gap:10px; padding:13px 12px; }
    .mp-pay-fee { font-size:12px; }
  }

  /* Primary action — consistent radius, no heavy shadow */
  .mp-cart-checkout { width:100%; padding:15px; border-radius:var(--mp-radius-sm); background:var(--mp-button); color:#fff; font-weight:700; border:none; cursor:pointer; font-size:15px; margin-top:16px; transition:background .2s, transform .1s; }
  .mp-cart-checkout:hover { background:var(--mp-button-dark); }
  .mp-cart-checkout:active { transform:scale(0.99); }
  .mp-cart-checkout:disabled { background:#CBD5E1; cursor:not-allowed; }
  .mp-cart-checkout .mp-btn-spinner { display:inline-block; width:16px; height:16px; border:2px solid rgba(255,255,255,.4); border-top-color:#fff; border-radius:50%; vertical-align:-3px; margin-right:8px; animation:mpSpin .7s linear infinite; }
  @keyframes mpSpin { to { transform:rotate(360deg); } }
  /* On mobile the summary sits below the form in one column — the
     button stays in normal flow so nothing is obstructed. */

  /* Compact summary — mini item list + totals only */
  .mp-order-summary { background:var(--mp-white); border-radius:var(--mp-radius); border:1px solid var(--mp-border); padding:20px 22px; }
  .mp-order-summary-title { font-size:15px; font-weight:700; margin-bottom:14px; color:var(--mp-dark); }
  .mp-summary-items { max-height:220px; overflow-y:auto; margin-bottom:14px; }
  .mp-summary-item { display:flex; align-items:center; gap:10px; padding:7px 0; }
  .mp-summary-item + .mp-summary-item { border-top:1px solid var(--mp-border); }
  .mp-summary-item-img { width:40px; height:40px; border-radius:8px; background:var(--mp-light-gray); overflow:hidden; flex-shrink:0; }
  .mp-summary-item-img img { width:100%; height:100%; object-fit:cover; display:block; }
  .mp-summary-item-body { flex:1; min-width:0; }
  .mp-summary-item-name { font-size:12.5px; font-weight:600; color:var(--mp-dark); line-height:1.3; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .mp-summary-item-qty { font-size:11.5px; color:var(--mp-gray); margin-top:1px; }
  .mp-summary-item-price { font-size:12.5px; font-weight:700; color:var(--mp-dark); white-space:nowrap; }
  .mp-continue-shopping { display:inline-flex; align-items:center; gap:6px; margin-top:12px; font-size:13px; font-weight:600; color:var(--mp-primary); }
  .mp-continue-shopping:hover { color:var(--mp-primary-dark); }
  .mp-quote-note { font-size:12px; color:var(--mp-gray); line-height:1.5; margin-top:10px; padding:10px 12px; background:var(--mp-light-gray); border-radius:var(--mp-radius-sm); }

  .mp-summary-totals { border-top:1px solid var(--mp-border); padding-top:14px; }
  .mp-cart-row { display:flex; justify-content:space-between; font-size:13.5px; margin-bottom:8px; color:var(--mp-gray); }
  .mp-cart-row span:last-child { color:var(--mp-dark); font-weight:600; }
  .mp-cart-total { display:flex; justify-content:space-between; align-items:center; font-size:19px; font-weight:800; border-top:1px solid var(--mp-border); padding-top:12px; margin-top:10px; color:var(--mp-dark); }
  .mp-cart-total span:last-child { color:var(--mp-primary); }

  /* Empty cart */
  .mp-empty { text-align:center; padding:60px 16px; color:var(--mp-gray); }

  /* Order success overlay */
  .mp-order-success-overlay { position:fixed; inset:0; background:rgba(15,23,42,0.6); backdrop-filter:blur(4px); z-index:2000; display:none; align-items:center; justify-content:center; padding:16px; }
  .mp-order-success-overlay.show { display:flex; }
  .mp-order-success-card { background:#fff; border-radius:16px; max-width:440px; width:100%; padding:40px 28px; text-align:center; box-shadow:0 24px 64px rgba(0,0,0,0.2); animation:mpSuccessIn .4s ease; }
  @keyframes mpSuccessIn { from{opacity:0;transform:scale(0.92) translateY(12px);} to{opacity:1;transform:scale(1) translateY(0);} }
  .mp-success-icon-wrap { width:72px; height:72px; border-radius:50%; background:#D1FAE5; display:flex; align-items:center; justify-content:center; margin:0 auto 20px; animation:mpSuccessPop .5s ease .15s both; }
  @keyframes mpSuccessPop { 0%{transform:scale(0);} 60%{transform:scale(1.15);} 100%{transform:scale(1);} }
  .mp-success-icon-wrap svg { width:36px; height:36px; color:#059669; }
  .mp-success-title { font-size:22px; font-weight:800; color:#0F172A; margin-bottom:8px; }
  .mp-success-msg { font-size:15px; color:#64748B; line-height:1.6; margin-bottom:20px; }
  .mp-success-order-code { display:inline-block; background:#EFF6FF; color:#2563EB; padding:10px 20px; border-radius:10px; font-size:15px; font-weight:700; font-family:monospace; margin-bottom:20px; letter-spacing:0.02em; }
  .mp-success-actions { display:flex; gap:10px; }
  @media(max-width:480px){ .mp-success-actions { flex-direction:column; } }
  .mp-success-btn { flex:1; padding:14px; border-radius:10px; font-weight:700; border:none; cursor:pointer; font-size:14px; text-decoration:none; text-align:center; display:block; }
  .mp-success-btn-primary { background:var(--mp-primary); color:#fff; }
  .mp-success-btn-primary:hover { background:var(--mp-primary-dark); }
  .mp-success-btn-secondary { background:#fff; color:#0F172A; border:1px solid #E2E8F0; }
  .mp-success-btn-secondary:hover { background:#F8FAFC; }
  .mp-success-wa-note { margin-top:16px; padding:12px; background:#F0FDF4; border:1px solid #BBF7D0; border-radius:10px; font-size:13px; color:#166534; display:flex; align-items:center; gap:8px; justify-content:center; }
  .mp-success-wa-note svg { width:18px; height:18px; flex-shrink:0; }
</style>

<script src="https://js.paystack.co/v1/inline.js"></script>
<script>
let CSRF_NAME = '<?= $csrf_name ?? ''; ?>';
let CSRF_HASH = '<?= $csrf_hash ?? ''; ?>';
let cartData = JSON.parse(localStorage.getItem('sf_cart_' + STORE_ID) || '[]');
const SF_TAX_ENABLED = <?= !empty($settings->storefront_tax_enabled) ? 'true' : 'false'; ?>;
const SF_TAX_RATE = <?= json_encode((float)($settings->storefront_tax_rate ?? 0)); ?>;
const SF_TAX_MODE = <?= json_encode(($settings->storefront_tax_mode ?? 'exclusive') === 'inclusive' ? 'inclusive' : 'exclusive'); ?>;
let selectedPayment = 'pay_on_delivery';
let pendingWhatsAppWindow = null;
let selectedShippingMethod = '';
let selectedCityIdx = -1;
let cityShipMode = false;
let selectedFulfilment = '';
const SHIPPING_NOTICE = <?= json_encode($settings->shipping_notice ?? ''); ?>;
const SHIPPING_METHODS = <?= json_encode(array_values(array_filter(json_decode($settings->shipping_methods_json ?? '[]', true) ?? [], function($m){ return !empty($m['enabled']); }))); ?>;
const CITY_SHIPPING = <?= json_encode(!empty($settings->city_shipping_enabled) ? array_values(array_filter(json_decode($settings->city_shipping_json ?? '[]', true) ?? [], function($z){ return is_array($z) && (trim($z['city'] ?? '') !== '' || trim($z['state'] ?? '') !== '' || trim($z['country'] ?? '') !== ''); })) : []); ?>;
const PICKUP_METHODS = SHIPPING_METHODS.filter(m => /pick[\s-]*up|collect/i.test(String(m.name||'')));
const TABLE_NUMBER = <?= json_encode($table_number ?? ''); ?>;
const MP_PAYSTACK_FEE_PERCENT = <?= json_encode((float)($paystack_fee_percent ?? 0)); ?>;
const MP_PAYSTACK_FEE_CAP = <?= json_encode((float)($paystack_fee_cap ?? 0)); ?>;
const MP_PAYSTACK_FEE_POLICY = <?= json_encode((string)($paystack_fee_policy ?? 'buyer_pays_all')); ?>;
// Outlets the shopper can order from. One outlet means no choice is shown.
const OUTLETS = <?= json_encode(array_map(function($o){
  $area = trim((string)($o->city ?? ''));
  return ['id' => (int)$o->id, 'name' => (string)$o->warehouse_name, 'area' => $area];
}, (isset($outlets) && is_array($outlets)) ? $outlets : [])); ?>;
const DEFAULT_OUTLET = <?= (int)($settings->default_branch_id ?? 0); ?>;
let selectedOutlet = (function(){
  var saved = parseInt(localStorage.getItem('sf_outlet_' + STORE_ID) || '0', 10);
  var ids = OUTLETS.map(function(o){ return o.id; });
  if(ids.indexOf(saved) > -1) return saved;
  if(ids.indexOf(DEFAULT_OUTLET) > -1) return DEFAULT_OUTLET;
  return OUTLETS.length > 1 ? 0 : (OUTLETS[0] ? OUTLETS[0].id : 0);
})();
// Keep one retry key for the current checkout attempt. It survives a page
// reload/network retry, then is cleared only after the server acknowledges the
// order. The server remains authoritative and enforces uniqueness per tenant.
const checkoutKeyStorage = 'sf_checkout_key_' + STORE_ID;
let checkoutIdempotencyKey = localStorage.getItem(checkoutKeyStorage) || '';
function getCheckoutIdempotencyKey(){
  if(!checkoutIdempotencyKey){
    const entropy = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : (Date.now()+'-'+Math.random().toString(36).slice(2));
    checkoutIdempotencyKey = 'web-'+STORE_ID+'-'+entropy;
    localStorage.setItem(checkoutKeyStorage, checkoutIdempotencyKey);
  }
  return checkoutIdempotencyKey;
}
const ALLOW_BACKORDER = false; // Online orders may only use currently available physical stock.
const MP_CART_REVIEW_ONLY = <?= !empty($cart_review_only) ? 'true' : 'false'; ?>;
const MP_PHARMACY_UPLOAD = <?= (($theme_key ?? '') === 'pharma_mediq') ? 'true' : 'false'; ?>;

// A cart needs delivery only if it contains something physically
// deliverable — merchandise or a service. Digital downloads, courses
// and memberships never trigger the shipping section.
const MP_DELIVERABLE_TYPES = ['product','physical','service'];
function cartNeedsDelivery(){
  if(cartData.length === 0) return false;
  return cartData.some(i => MP_DELIVERABLE_TYPES.indexOf(i.type || 'product') !== -1 || i.product_type === 'physical' || i.product_type === 'service');
}

function isCartPhysicalOnly(){
  if(cartData.length === 0) return false;
  // Cart 'type' carries the item kind: shared sections pass the product_type
  // ('physical','digital',...) while theme overrides pass the literal
  // 'product' for merchandise. Both mean a physical deliverable here.
  return cartData.every(i => ['physical','product'].indexOf(i.type || 'product') !== -1 || i.product_type === 'physical');
}

function mpCartImage(value){try{if(!value)return '';const u=new URL(value,<?= json_encode(base_url()); ?>);return ['http:','https:'].includes(u.protocol)?u.href:'';}catch(e){return '';}}

function renderCart(){
  const savedFields = {};
  document.querySelectorAll('#cart-container input[id],#cart-container textarea[id]').forEach(el=>{ if(!['radio','checkbox','file','hidden'].includes(el.type)) savedFields[el.id]=el.value; });
  const savedPay = selectedPayment, savedShip = selectedShippingMethod, savedCity = selectedCityIdx;
  const savedPrescription = document.getElementById('prescription_file');
  const c = document.getElementById('cart-container');
  if(cartData.length === 0){
    c.innerHTML = '<div class="mp-empty"><div style="margin-bottom:12px;color:#CBD5E1;"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg></div><div>Your cart is empty</div><a href="<?= base_url('store/' . ($settings->store_slug ?? '')); ?>" style="display:inline-block;margin-top:16px;padding:12px 24px;background:var(--mp-primary);color:#fff;border-radius:var(--mp-radius-sm);font-weight:600;">Start Shopping</a></div>';
    return;
  }

  const needsDelivery = cartNeedsDelivery();

  // Build two-column layout
  let html = '<div class="mp-cart-layout">';

  // === LEFT COLUMN: item list, then checkout fields on the checkout page ===
  html += '<div class="mp-cart-main">';

  // Items — spacious rows, quantity/remove handled here; the summary
  // on the right mirrors the totals only.
  html += '<div class="mp-items-card">';
  html += '<div class="mp-items-head"><span class="mp-items-title">Your items</span><span class="mp-items-count">'+cartData.length+' item'+(cartData.length>1?'s':'')+'</span></div>';
  html += '<div id="cart-items"></div>';
  html += '</div>';
  html += '<div class="mp-checkout-card" id="mp-cart-upsell-wrap" style="display:none"><div class="mp-checkout-card-title">You may also like</div><div id="mp-cart-upsells" class="mp-cart-upsells"></div></div>';

  // Table QR banner
  if(TABLE_NUMBER){
    html += '<div style="background:#EFF6FF;border:1px solid var(--mp-primary);border-radius:var(--mp-radius);padding:14px 16px;margin-bottom:16px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:600;color:var(--mp-primary);"><i class="fa fa-qrcode"></i> Ordering for Table: ' + TABLE_NUMBER + '</div>';
  }

  // Lumière's cart reviews items and totals; the same shared renderer adds
  // contact, delivery, service and payment fields only on its checkout page.
  cityShipMode = false;
  if(!MP_CART_REVIEW_ONLY){
  // Step numbering adjusts as sections appear
  let stepNum = 1;

  // Fulfilment location is the first customer decision, before contact data.
  if(OUTLETS.length > 1){
    html += '<div class="mp-checkout-card" id="outlet-card">';
    html += '<div class="mp-checkout-card-title"><span class="mp-step-num">'+stepNum+'</span> Fulfilment location *</div>';
    stepNum++;
    html += '<input type="hidden" id="outlet" value="'+(selectedOutlet||'')+'">';
    const currentOutlet=OUTLETS.find(function(o){return o.id===selectedOutlet;});
    html += '<div style="display:flex;justify-content:space-between;gap:14px;align-items:center;padding:12px 14px;border:1px solid var(--mp-border);border-radius:10px;background:var(--mp-surface)"><div><strong id="selected-outlet-name">'+(currentOutlet?String(currentOutlet.name).replace(/</g,'&lt;'):'Choose a location')+'</strong><div class="mp-cart-hint" id="selected-outlet-availability" data-sf-outlet-availability="'+(selectedOutlet||'')+'">'+(selectedOutlet?'Checking availability…':'A location is required before checkout.')+'</div></div><button type="button" style="border:0;background:transparent;color:var(--mp-primary);text-decoration:underline;cursor:pointer;font-weight:600;padding:8px" onclick="sfShowLocationPicker(null)">Switch location</button></div>';
    html += '<div class="mp-field-error" id="err-outlet">Please choose a location</div>';
    html += '</div>';
  }

  // Contact details
  html += '<div class="mp-checkout-card">';
  html += '<div class="mp-checkout-card-title"><span class="mp-step-num">'+stepNum+'</span> ' + (TABLE_NUMBER ? 'Your Name for Table ' + TABLE_NUMBER + ' *' : 'Contact Details') + '</div>';
  stepNum++;
  html += '<div class="mp-checkout-fields">';
  html += '<div><label class="mp-cart-label" for="cust-name">Full Name *</label><input type="text" class="mp-cart-input" id="cust-name" placeholder="John Doe" oninput="clearErr(this)"><div class="mp-field-error" id="err-cust-name">Please enter your name</div></div>';
  html += '<div><label class="mp-cart-label" for="cust-phone">Phone Number *</label><input type="tel" class="mp-cart-input" id="cust-phone" placeholder="08012345678" oninput="clearErr(this)"><div class="mp-field-error" id="err-cust-phone">Please enter your phone number</div></div>';
  html += '<div class="mp-field-full"><label class="mp-cart-label" for="cust-email">Email (optional)</label><input type="email" class="mp-cart-input" id="cust-email" placeholder="john@example.com"><small class="mp-cart-hint">No email? You can still pay online. Payment confirmations will use the phone number on your order; email receipts will not reach you.</small></div>';
  html += '<div class="mp-field-full"><details><summary class="mp-cart-label" style="cursor:pointer;">Customer address (optional)</summary><textarea class="mp-cart-input" style="min-height:64px;resize:vertical;margin-top:8px;" id="cust-address" placeholder="Use this for a billing or customer-record address"></textarea></details></div>';
  html += '</div>';
  html += '</div>';

  // Delivery — only when the cart contains a deliverable item
  cityShipMode = needsDelivery && !TABLE_NUMBER && CITY_SHIPPING.length > 0;
  if(needsDelivery && !TABLE_NUMBER){
    html += '<div class="mp-checkout-card">';
    html += '<div class="mp-checkout-card-title"><span class="mp-step-num">'+stepNum+'</span> Delivery or pickup</div>';
    stepNum++;
    const deliveryMethods=SHIPPING_METHODS.filter(m=>!PICKUP_METHODS.some(p=>p.name===m.name));
    html += '<div class="mp-payment-options" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));margin-bottom:14px;">';
    html += '<button type="button" class="mp-payment-option" id="fulfil-delivery" onclick="setFulfilment(\'delivery\')" style="text-align:left;cursor:pointer"><span class="mp-fulfilment-copy"><span class="mp-pay-label">Deliver</span><span class="mp-pay-desc">Choose your address and see the delivery fee</span></span></button>';
    if(PICKUP_METHODS.length) html += '<button type="button" class="mp-payment-option" id="fulfil-pickup" onclick="setFulfilment(\'pickup\')" style="text-align:left;cursor:pointer"><span class="mp-fulfilment-copy"><span class="mp-pay-label">Pickup</span><span class="mp-pay-desc">Collect your order from the store</span></span></button>';
    html += '</div><div id="delivery-fields" style="display:none">';
    if(SHIPPING_NOTICE){
      html += '<div class="mp-ship-notice"><i class="fa fa-info-circle"></i><span>' + SHIPPING_NOTICE.replace(/</g,'&lt;') + '</span></div>';
    }
    html += '<div class="mp-checkout-fields" style="margin-bottom:12px"><div><label class="mp-cart-label" for="delivery-state">State / region *</label><input class="mp-cart-input" id="delivery-state" autocomplete="address-level1" placeholder="Choose or type a state" onfocus="showDeliveryStates()" oninput="filterDeliveryAreas()"><div class="mp-location-suggestions" id="delivery-state-options"></div></div><div><label class="mp-cart-label" for="delivery-city">City / town *</label><input class="mp-cart-input" id="delivery-city" autocomplete="address-level2" placeholder="Choose a state first" onfocus="showDeliveryCities()" oninput="filterDeliveryAreas()"><div class="mp-location-suggestions" id="delivery-city-options"></div></div><div class="mp-field-full"><label class="mp-cart-label" for="delivery-street">Street address *</label><textarea class="mp-cart-input" style="min-height:72px;resize:vertical;" id="delivery-street" autocomplete="street-address" placeholder="House number, street and nearby landmark"></textarea></div></div><div class="mp-field-error" id="err-delivery-fields">Enter the delivery state, city and street address</div>';
    html += '<div class="mp-cart-hint" id="delivery-fee-status" aria-live="polite">Enter your state and city to check delivery availability.</div>';
    if(cityShipMode){
      html += '<label class="mp-cart-label">Available delivery options</label>';
      // Inline custom select — the hidden input keeps the posted semantics
      // while the list expands inside the page (no OS dropdown).
      html += '<input type="hidden" id="ship-city" value="">';
      html += '<div class="mp-citysel">';
      html += '<button type="button" class="mp-citysel-btn" id="ship-city-btn" onclick="toggleCitySel(event)"><span id="ship-city-label">Select your city...</span><i class="fa fa-chevron-down"></i></button>';
      html += '<div class="mp-citysel-list" id="ship-city-list">';
      const cartSubtotal = cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0);
      let czGroups = {};
      CITY_SHIPPING.forEach((z,idx)=>{ const country=(z.country||'').trim()||'Other countries'; const st=(z.state||'').trim()||'Other regions'; const key=country+'|'+st; (czGroups[key]=czGroups[key]||[]).push(idx); });
      Object.keys(czGroups).sort().forEach(key=>{
        const parts=key.split('|');
        html += '<div class="mp-citysel-group">' + String(parts[0]).replace(/</g,'&lt;') + (parts[1]&&parts[1]!=='Other regions'?' · '+String(parts[1]).replace(/</g,'&lt;'):'') + '</div>';
        czGroups[key].forEach(idx=>{
          const z = CITY_SHIPPING[idx];
          const freeOver = parseFloat(z.free_over)||0;
          const minOrder = parseFloat(z.min_order)||0;
          const destination = z.city === '*' ? 'Other cities' : [z.city, z.state].filter(Boolean).join(', ');
          let lbl = (z.name ? z.name + (destination ? ' · ' + destination : '') : (destination||z.country||'Other areas'));
          if(minOrder > 0 && cartSubtotal < minOrder){
            lbl += ' — min order ' + formatMoney(minOrder);
            html += '<div class="mp-citysel-opt disabled" data-idx="' + idx + '">' + String(lbl).replace(/</g,'&lt;') + '</div>';
            return;
          }
          lbl += (freeOver > 0 && cartSubtotal < freeOver)
            ? ' — ' + formatMoney(parseFloat(z.fee)||0) + ' (free over ' + formatMoney(freeOver) + ')'
            : (parseFloat(z.fee) > 0 ? ' — ' + formatMoney(z.fee) : ' — Free');
          html += '<div class="mp-citysel-opt" data-idx="' + idx + '" onclick="pickCity(' + idx + ')">' + String(lbl).replace(/</g,'&lt;') + '</div>';
        });
      });
      html += '</div></div>';
      html += '<div class="mp-field-error" id="err-ship-city">Please select a delivery area</div>';
      html += '<div style="font-size:12px;color:var(--mp-gray);margin-top:6px;">Delivery fee is based on the selected area.</div>';

    } else if(deliveryMethods.length > 0){
      html += '<div class="mp-payment-options">';
      deliveryMethods.forEach((m,idx)=>{
        const feeLabel = (m.quote ? 'Confirmed after order' : (m.free || !(parseFloat(m.fee)>0) ? 'Free' : formatMoney(m.fee)));
        const active = idx === 0 ? ' active' : '';
        const checked = idx === 0 ? ' checked' : '';
        html += '<div class="mp-payment-option'+active+'" onclick="selShip(this,\''+m.name.replace(/'/g,"\\'")+'\')">';
        html += '<input type="radio" name="shipmethod" value="'+m.name.replace(/"/g,'&quot;')+'"'+checked+'>';
        html += '<div><div class="mp-pay-label">'+m.name.replace(/</g,'&lt;')+'</div>';
        if(m.description) html += '<div class="mp-pay-desc">'+m.description.replace(/</g,'&lt;')+'</div>';
        html += '</div><div class="mp-pay-fee">'+feeLabel+'</div></div>';
      });
      html += '</div>';
    }
    html += '</div>';
    if(PICKUP_METHODS.length){
      html += '<div id="pickup-options" style="display:none"><div class="mp-payment-options">';
      PICKUP_METHODS.forEach((m)=>{
        const feeLabel=(m.quote?'Confirmed after order':(m.free||!(parseFloat(m.fee)>0)?'Free':formatMoney(m.fee)));
        html += '<div class="mp-payment-option" onclick="selShip(this,\''+m.name.replace(/'/g,"\\'")+'\')"><input type="radio" name="shipmethod" value="'+m.name.replace(/"/g,'&quot;')+'"><div><div class="mp-pay-label">'+m.name.replace(/</g,'&lt;')+'</div>';
        if(m.description) html += '<div class="mp-pay-desc">'+m.description.replace(/</g,'&lt;')+'</div>';
        html += '</div><div class="mp-pay-fee">'+feeLabel+'</div></div>';
      });
      html += '</div></div>';
    }
    html += '</div>';
  }

  // Service fields (dynamic)
  let hasAppt=false, hasNote=false;
  cartData.forEach(i=>{ if(i.type==='service'){ if(i.requires_appointment)hasAppt=true; if(i.requires_note)hasNote=true; }});
  if(hasAppt || hasNote){
    html += '<div class="mp-checkout-card">';
    html += '<div class="mp-checkout-card-title"><span class="mp-step-num">'+stepNum+'</span> Service Details</div>';
    stepNum++;
    if(hasAppt){
      html += '<div class="mp-checkout-fields">';
      html += '<div><label class="mp-cart-label">Preferred Service Date</label><input type="date" class="mp-cart-input" id="service-date"></div>';
      html += '<div><label class="mp-cart-label">Preferred Time</label><input type="time" class="mp-cart-input" id="service-time"></div>';
      html += '</div>';
    }
    if(hasNote){
      html += '<label class="mp-cart-label" style="margin-top:12px;">Service Request Details</label>';
      html += '<textarea class="mp-cart-input" style="min-height:72px;resize:vertical;" id="service-note" placeholder="Describe what you need..."></textarea>';
    }
    html += '</div>';
  }

  if(MP_PHARMACY_UPLOAD){
    html += '<div class="mp-checkout-card mdq-rx-card"><div class="mp-checkout-card-title"><span class="mp-step-num">+</span> Prescription (optional)</div>';
    html += '<p class="mp-cart-hint" style="margin:0 0 10px;">If your medicine needs a prescription, attach a clear photo or PDF. A pharmacist will review it before fulfilment.</p>';
    html += '<input type="file" id="prescription_file" name="prescription_file" accept="image/jpeg,image/png,image/webp,application/pdf" class="mp-cart-input" style="padding:9px;">';
    html += '<div class="mp-cart-hint">Maximum 5 MB. You can continue without a prescription for non-prescription products.</div></div>';
  }

  // Order & Payment
  html += '<div class="mp-checkout-card">';
  html += '<div class="mp-checkout-card-title"><span class="mp-step-num">'+stepNum+'</span> Order &amp; Payment</div>';
  html += '<div class="mp-payment-options">';
  <?php if($settings->allow_paystack && $paystack_enabled): ?>
  html += '<div class="mp-payment-option<?= ($payment_provider ?? '') === 'paystack' ? ' active' : ''; ?>" onclick="selPay(this,\'paystack\')"><input type="radio" name="paymethod" aria-label="Pay now" value="paystack"<?= ($payment_provider ?? '') === 'paystack' ? ' checked' : ''; ?>><div><div class="mp-pay-label">Pay Now</div><div class="mp-pay-desc">Pay securely with card, bank or USSD · checkout provided by Paystack</div></div></div>';
  <?php endif; ?>
  <?php if($settings->allow_paystack && !empty($monnify_enabled)): ?>
  html += '<div class="mp-payment-option<?= ($payment_provider ?? '') === 'monnify' ? ' active' : ''; ?>" onclick="selPay(this,\'monnify\')"><input type="radio" name="paymethod" aria-label="Pay now with Monnify" value="monnify"<?= ($payment_provider ?? '') === 'monnify' ? ' checked' : ''; ?>><div><div class="mp-pay-label">Pay Now</div><div class="mp-pay-desc">Pay securely by card, bank transfer or USSD · checkout provided by Monnify</div></div></div>';
  <?php endif; ?>
  <?php if(!empty($nomba_enabled)): ?>
  html += '<div class="mp-payment-option<?= ($payment_provider ?? '') === 'nomba' ? ' active' : ''; ?>" onclick="selPay(this,\'nomba\')"><input type="radio" name="paymethod" aria-label="Pay now with Nomba" value="nomba"<?= ($payment_provider ?? '') === 'nomba' ? ' checked' : ''; ?>><div><div class="mp-pay-label">Pay Now</div><div class="mp-pay-desc">Secure hosted checkout provided by Nomba</div></div></div>';
  <?php endif; ?>
  <?php if(!empty($payaza_enabled)): ?>
  html += '<div class="mp-payment-option<?= ($payment_provider ?? '') === 'payaza' ? ' active' : ''; ?>" onclick="selPay(this,\'payaza\')"><input type="radio" name="paymethod" aria-label="Pay now with Payaza" value="payaza"<?= ($payment_provider ?? '') === 'payaza' ? ' checked' : ''; ?>><div><div class="mp-pay-label">Pay Now</div><div class="mp-pay-desc">Secure card and bank checkout provided by Payaza</div></div></div>';
  <?php endif; ?>
  <?php if(!empty($paypal_enabled)): ?>
  html += '<div class="mp-payment-option<?= empty($payment_provider) ? ' active' : ''; ?>" onclick="selPay(this,\'paypal\')"><input type="radio" name="paymethod" aria-label="Pay securely with PayPal" value="paypal"<?= empty($payment_provider) ? ' checked' : ''; ?>><div><div class="mp-pay-label">Pay securely with PayPal</div><div class="mp-pay-desc">Complete payment in <?= htmlspecialchars($store_currency['code']??'foreign currency',ENT_QUOTES); ?> through PayPal</div></div></div>';
  <?php endif; ?>
  <?php if($settings->allow_pay_on_delivery): ?>
  if(isCartPhysicalOnly()){
    html += '<div class="mp-payment-option" onclick="selPay(this,\'pay_on_delivery\')"><input type="radio" name="paymethod" aria-label="Pay on delivery" value="pay_on_delivery"<?= empty($payment_provider) && empty($paypal_enabled)?' checked':''; ?>><div><div class="mp-pay-label">Pay on Delivery</div><div class="mp-pay-desc">Pay when your order arrives</div></div></div>';
  }
  <?php endif; ?>
  html += '</div>';
  html += '</div>'; // end payment card
  }

  html += '</div>'; // end left column

  // === RIGHT COLUMN: compact order summary ===
  html += '<div class="mp-cart-aside">';
  html += '<div class="mp-order-summary">';
  html += '<div class="mp-order-summary-title">Order summary</div>';
  html += '<div class="mp-summary-items" id="summary-items"'+(MP_CART_REVIEW_ONLY?' style="display:none"':'')+'></div>';
  if(!MP_CART_REVIEW_ONLY){
  html += '<div class="mp-coupon-box" id="coupon-box">'
       +  '<div style="display:flex;gap:8px;">'
       +  '<input type="text" class="mp-cart-input" id="coupon-code" aria-label="Coupon code" placeholder="Coupon code" style="flex:1;text-transform:uppercase;">'
       +  '<button type="button" class="mp-cart-checkout" id="coupon-btn" onclick="applyCoupon()" style="margin-top:0;width:auto;padding:10px 16px;font-size:13px;">Apply</button>'
       +  '</div>'
       +  '<div id="coupon-msg" style="font-size:12px;margin-top:6px;display:none;"></div>'
       +  '</div>';
  }
  html += '<div class="mp-summary-totals">';
  html += '<div class="mp-cart-row"><span>Subtotal</span><span id="summary-subtotal"></span></div>';
  if(SF_TAX_ENABLED && SF_TAX_RATE>0) html += '<div class="mp-cart-row"><span>Tax</span><span id="summary-tax"></span></div>';
  if(MP_CART_REVIEW_ONLY && needsDelivery) html += '<div class="mp-cart-row"><span>Delivery</span><span>Calculated at checkout</span></div>';
  if(!MP_CART_REVIEW_ONLY){
  html += '<div class="mp-cart-row" id="summary-discount-row" style="display:none;color:#059669;"><span>Coupon <span id="summary-coupon-code"></span> <a href="javascript:void(0)" onclick="removeCoupon()" style="color:#991B1B;font-size:11px;">[remove]</a></span><span id="summary-discount"></span></div>';
  html += '<div class="mp-cart-row" id="summary-shipping-row" style="display:none;"><span>Shipping</span><span id="summary-shipping"></span></div>';
  html += '<div class="mp-cart-row" id="summary-platform-fee-row" style="display:none;"><span>Online payment charges</span><span id="summary-platform-fee"></span></div>';
  }
  html += '<div class="mp-cart-total"><span id="summary-total-label">'+(MP_CART_REVIEW_ONLY?'Items total':'Total')+'</span><span id="summary-total"></span></div>';
  if(!MP_CART_REVIEW_ONLY) html += '<div class="mp-quote-note" id="summary-quote-note" style="display:none;"><i class="fa fa-info-circle"></i> Delivery for the selected method is priced by the store — the delivery fee will be confirmed when your order is processed. This total covers your items only.</div>';
  html += '</div>';
  if(MP_CART_REVIEW_ONLY){
    html += '<div class="mp-cart-review-actions"><a class="mp-cart-next" href="<?= base_url('store/' . ($settings->store_slug ?? '') . '/checkout'); ?>">Continue to Checkout <span aria-hidden="true">↗</span></a><a class="mp-continue-shopping" href="<?= base_url('store/' . ($settings->store_slug ?? '') . '/products'); ?>">← Continue Shopping</a></div>';
  } else {
  html += '<button class="mp-cart-checkout" id="checkout-btn" onclick="placeOrder()">Place Order</button>';
  <?php if(!empty($settings->allow_whatsapp) && !empty($settings->whatsapp_number)): ?>
  html += '<button type="button" class="mp-cart-checkout" id="whatsapp-checkout-btn" onclick="placeOrder(\'whatsapp\')" style="margin-top:10px;background:#25d366;color:#fff">Order via WhatsApp</button>';
  <?php endif; ?>
  html += '<a class="mp-continue-shopping" href="<?= base_url('store/' . ($settings->store_slug ?? '') . '/products'); ?>">&larr; Continue shopping</a>';
  }
  html += '</div>';
  html += '</div>'; // end right column

  html += '</div>'; // end layout
  c.innerHTML = html;
  if(window.sfRefreshLocationAvailability) window.sfRefreshLocationAvailability(cartData);
  loadCartUpsells();

  // Render item rows (left column) + compact summary list (right column)
  const MP_TYPE_LABELS = {digital:'Digital download',course:'Course',membership:'Membership',service:'Service'};
  const trashSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>';
  let subtotal=0, itemsHtml='', miniHtml='';
  cartData.forEach((item,idx)=>{
    let it=sfCartLineTotal(item); subtotal+=it;
    const unitTotal=sfCartUnitTotal(item);
    const addonText=(item.addons||[]).map(addon=>String(addon.qty)+' × '+String(addon.name||'Extra')+' ('+formatMoney((Number(addon.price)||0)*(Number(addon.qty)||0))+')').join(', ');
    const isPhys = MP_DELIVERABLE_TYPES.indexOf(item.type || 'product') !== -1 || item.product_type === 'physical';
    const typeLabel = MP_TYPE_LABELS[item.type] || (MP_TYPE_LABELS[item.product_type] || '');
    const stockValue = Number(item.stock);
    const hasStockValue = item.stock !== undefined && item.stock !== null && Number.isFinite(stockValue);
    const lowStock = (item.type !== 'service') && isPhys && ((item.available === false) || (hasStockValue && (stockValue < 1 || item.qty > stockValue)));
    const safeImage=mpCartImage(item.image);
    const imgHtml = safeImage ? '<img src="'+safeImage.replace(/"/g,'&quot;')+'" alt="'+String(item.name).replace(/[<"]/g,ch=>ch==='<'?'&lt;':'&quot;')+'">' : '';

    itemsHtml+='<div class="mp-item">';
    itemsHtml+='<div class="mp-item-img">'+imgHtml+'</div>';
    itemsHtml+='<div class="mp-item-body">';
    itemsHtml+='<div class="mp-item-name">'+String(item.name).replace(/</g,'&lt;')+'</div>';
    itemsHtml+='<div class="mp-item-meta">'+(typeLabel?'<span class="mp-item-type">'+typeLabel+'</span>':'')+'<span>'+formatMoney(unitTotal)+' each</span></div>';
    if(addonText) itemsHtml+='<div class="mp-item-meta">Extras: '+addonText.replace(/</g,'&lt;')+'</div>';
    if(lowStock) itemsHtml+='<div class="mp-item-stockwarn">'+(stockValue < 1 ? 'Out of stock at the selected location' : (item.available === false ? 'This quantity is not available at the selected location' : 'Only '+item.stock+' in stock'))+'</div>';
    itemsHtml+='</div>';
    itemsHtml+='<div class="mp-item-side">';
    itemsHtml+='<div class="mp-item-price">'+formatMoney(it)+'</div>';
    itemsHtml+='<div class="mp-item-actions">';
    itemsHtml+='<div class="mp-stepper"><button onclick="upQty('+idx+',-1)" aria-label="Decrease quantity">&minus;</button><span>'+item.qty+'</span><button onclick="upQty('+idx+',1)" aria-label="Increase quantity">+</button></div>';
    itemsHtml+='<button class="mp-item-remove" onclick="rmItem('+idx+')" aria-label="Remove '+String(item.name).replace(/"/g,'&quot;')+'" title="Remove">'+trashSvg+'</button>';
    itemsHtml+='</div>';
    itemsHtml+='</div>';
    itemsHtml+='</div>';

    miniHtml+='<div class="mp-summary-item">';
    miniHtml+='<div class="mp-summary-item-img">'+imgHtml+'</div>';
    miniHtml+='<div class="mp-summary-item-body"><div class="mp-summary-item-name">'+String(item.name).replace(/</g,'&lt;')+'</div><div class="mp-summary-item-qty">'+item.qty+' × '+formatMoney(unitTotal)+(addonText?'<br>Extras: '+addonText.replace(/</g,'&lt;'):'')+'</div></div>';
    miniHtml+='<div class="mp-summary-item-price">'+formatMoney(it)+'</div>';
    miniHtml+='</div>';
  });
  document.getElementById('cart-items').innerHTML=itemsHtml;
  document.getElementById('summary-items').innerHTML=miniHtml;
  document.getElementById('summary-subtotal').textContent=formatMoney(subtotal);
  if(!MP_CART_REVIEW_ONLY&&!document.querySelector('input[name="paymethod"]:checked')){const first=document.querySelector('input[name="paymethod"]');if(first){first.checked=true;const option=first.closest('.mp-payment-option');if(option)option.classList.add('active');}}
  selectedPayment=MP_CART_REVIEW_ONLY?'':(document.querySelector('input[name="paymethod"]:checked')?.value||'pay_on_delivery');
  selectedShippingMethod=MP_CART_REVIEW_ONLY?'':(document.querySelector('input[name="shipmethod"]:checked')?.value||((needsDelivery && !cityShipMode && SHIPPING_METHODS.length>0)?SHIPPING_METHODS[0].name:''));
  selectedCityIdx=savedCity;
  Object.keys(savedFields).forEach(id=>{const el=document.getElementById(id);if(el)el.value=savedFields[id];});
  if(selectedFulfilment){setFulfilment(selectedFulfilment,false);}
  if(document.getElementById('delivery-state') && document.getElementById('delivery-state').value) filterDeliveryAreas();
  if(savedPrescription && savedPrescription.files && savedPrescription.files.length){const el=document.getElementById('prescription_file');if(el)el.replaceWith(savedPrescription);}
  [['paymethod',savedPay],['shipmethod',savedShip]].forEach(([name,value])=>{
    const input=Array.from(document.querySelectorAll('input[name="'+name+'"]')).find(el=>el.value===value);
    if(input){document.querySelectorAll('input[name="'+name+'"]').forEach(el=>{el.checked=el===input;el.closest('.mp-payment-option')?.classList.toggle('active',el===input);});}
  });
  selectedPayment=document.querySelector('input[name="paymethod"]:checked')?.value||selectedPayment;
  selectedShippingMethod=document.querySelector('input[name="shipmethod"]:checked')?.value||selectedShippingMethod;
  updateShipSummary(subtotal);
}

let mpCartUpsellItems = [];
function loadCartUpsells(){
  const wrap=document.getElementById('mp-cart-upsell-wrap');
  const target=document.getElementById('mp-cart-upsells');
  if(!wrap||!target||!cartData.length)return;
  const body=new URLSearchParams({store_id:STORE_ID,cart_ids:JSON.stringify(cartData.map(i=>i.id)),[CSRF_NAME]:CSRF_HASH});
  fetch('<?= base_url('storefront/cart_upsells'); ?>',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body.toString()})
    .then(r=>r.json()).then(res=>{
      mpCartUpsellItems=Array.isArray(res.items)?res.items:[];
      if(!mpCartUpsellItems.length)return;
      const esc=value=>String(value??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
      target.innerHTML=mpCartUpsellItems.map((item,index)=>'<div class="mp-cart-upsell">'+(item.image?'<img src="'+esc(item.image)+'" alt="">':'')+'<div class="mp-cart-upsell-info"><strong>'+esc(item.name)+'</strong><span>'+formatMoney(item.price)+'</span></div><button type="button" aria-label="Add '+esc(item.name)+'" onclick="addUpsellToCart('+index+')"><i class="fa fa-plus"></i></button></div>').join('');
      wrap.style.display='block';
    }).catch(()=>{});
}
function addUpsellToCart(index){
  const item=mpCartUpsellItems[index];if(!item)return;
  const available=Math.max(0,Math.floor(Number(item.stock)||0));
  if(available<1){showToast('Out of stock');return;}
  const existing=cartData.find(row=>String(row.id)===String(item.id)&&(row.type==='product'||row.type==='physical'));
  const current=existing?(parseInt(existing.qty,10)||1):0;
  if(current+1>available){showToast('Only '+available+' in stock');return;}
  if(existing){existing.qty=current+1;}
  else{cartData.push({key:'product_'+item.id,id:item.id,type:'product',name:item.name,price:item.price,image:item.image,qty:1,stock:item.stock});}
  cart=cartData;saveCartState();
}

function getShipFee(){
  if(selectedShippingMethod && PICKUP_METHODS.some(m=>m.name===selectedShippingMethod)){
    const pickup=PICKUP_METHODS.find(m=>m.name===selectedShippingMethod);
    return (pickup.quote||pickup.free)?0:(parseFloat(pickup.fee)||0);
  }
  if(cityShipMode){
    const z=CITY_SHIPPING[selectedCityIdx];
    if(!z) return 0;
    const freeOver = parseFloat(z.free_over)||0;
    const subtotal = cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0);
    if(freeOver > 0 && subtotal >= freeOver) return 0;
    return parseFloat(z.fee)||0;
  }
  if(!selectedShippingMethod) return 0;
  const sm=SHIPPING_METHODS.find(m=>m.name===selectedShippingMethod);
  return sm?(sm.quote||sm.free?0:(parseFloat(sm.fee)||0)):0;
}
function selectedShipIsQuote(){
  const sm=SHIPPING_METHODS.find(m=>m.name===selectedShippingMethod);
  return !!(sm && sm.quote);
}
function setFulfilment(kind,refresh){
  selectedFulfilment=kind;
  const delivery=kind==='delivery';
  const fields=document.getElementById('delivery-fields'),pickup=document.getElementById('pickup-options');
  if(fields) fields.style.display=delivery?'block':'none';
  if(pickup) pickup.style.display=delivery?'none':'block';
  document.getElementById('fulfil-delivery')?.classList.toggle('active',delivery);
  document.getElementById('fulfil-pickup')?.classList.toggle('active',!delivery);
  document.querySelectorAll('input[name="shipmethod"]').forEach(input=>{input.checked=false;input.closest('.mp-payment-option')?.classList.remove('active');});
  if(delivery){
    if(selectedShippingMethod && PICKUP_METHODS.some(m=>m.name===selectedShippingMethod)) selectedShippingMethod='';
    if(cityShipMode && selectedCityIdx>=0){pickCity(selectedCityIdx);}
    else if(!selectedShippingMethod){const first=document.querySelector('#delivery-fields input[name="shipmethod"]');if(first){first.checked=true;selectedShippingMethod=first.value;first.closest('.mp-payment-option')?.classList.add('active');}}
  } else {
    selectedCityIdx=-1;
    const hidden=document.getElementById('ship-city');if(hidden)hidden.value='';
    selectedShippingMethod='';
  }
  if(refresh!==false) updateShipSummary(cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0));
}
function showDeliveryStates(){
  const input=document.getElementById('delivery-state'),panel=document.getElementById('delivery-state-options');if(!input||!panel)return;
  const q=input.value.trim().toLowerCase(),states=Array.from(new Set(CITY_SHIPPING.map(z=>(z.state||'').trim()).filter(Boolean))).sort((a,b)=>a.localeCompare(b));
  panel.textContent='';states.filter(name=>!q||name.toLowerCase().includes(q)).forEach(name=>{const option=document.createElement('button');option.type='button';option.textContent=name;option.onclick=()=>{input.value=name;panel.classList.remove('open');const city=document.getElementById('delivery-city');if(city){city.disabled=false;city.placeholder='Choose or type a city';city.value='';}selectedCityIdx=-1;selectedShippingMethod='';showDeliveryCities();updateShipSummary(cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0));};panel.appendChild(option);});
  panel.classList.toggle('open',!!panel.children.length);
}
function showDeliveryCities(){
  const state=(document.getElementById('delivery-state')?.value||'').trim().toLowerCase(),input=document.getElementById('delivery-city'),panel=document.getElementById('delivery-city-options');if(!state||!input||!panel)return;
  const q=input.value.trim().toLowerCase(),cities=Array.from(new Set(CITY_SHIPPING.filter(z=>(z.state||'').trim().toLowerCase()===state).map(z=>(z.city||'').trim()).filter(city=>city&&city!=='*'))).sort((a,b)=>a.localeCompare(b));
  panel.textContent='';cities.filter(name=>!q||name.toLowerCase().includes(q)).forEach(name=>{const option=document.createElement('button');option.type='button';option.textContent=name;option.onclick=()=>{input.value=name;panel.classList.remove('open');input.blur();filterDeliveryAreas();};panel.appendChild(option);});
  if(CITY_SHIPPING.some(z=>(z.state||'').trim().toLowerCase()===state&&(z.city||'').trim()==='*')){const other=document.createElement('button');other.type='button';other.textContent='Other city in this state';other.onclick=()=>{input.value='Other';panel.classList.remove('open');input.blur();filterDeliveryAreas();};panel.appendChild(other);}
  panel.classList.toggle('open',!!panel.children.length);
}
function filterDeliveryAreas(){
  const stateInput=document.getElementById('delivery-state'),cityInput=document.getElementById('delivery-city');
  const state=(stateInput?.value||'').trim().toLowerCase(),city=(cityInput?.value||'').trim().toLowerCase();
  if(cityInput){cityInput.disabled=!state;cityInput.placeholder=state?'Choose or type a city':'Choose a state first';}
  if(stateInput && document.activeElement===stateInput) showDeliveryStates();
  if(cityInput && document.activeElement===cityInput) showDeliveryCities();
  const options=document.querySelectorAll('#ship-city-list .mp-citysel-opt');
  let exact=-1,fallback=-1;
  options.forEach(option=>{
    const idx=parseInt(option.dataset.idx,10),z=CITY_SHIPPING[idx];if(!z)return;
    const zState=(z.state||'').trim().toLowerCase(),zCity=(z.city||'').trim().toLowerCase();
    const stateOk=!state||!zState||zState===state,cityOk=!city||!zCity||zCity==='*'||zCity===city;
    option.style.display=stateOk&&cityOk?'':'none';
    const subtotal=cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0),minimum=parseFloat(z.min_order)||0;
    if(!state||!city||!stateOk)return;
    if(zCity===city) exact=idx;
    else if(fallback<0 && (zCity==='*'||zCity==='')) fallback=idx;
  });
  const groups=document.querySelectorAll('#ship-city-list .mp-citysel-group');
  groups.forEach(group=>{let next=group.nextElementSibling,visible=false;while(next&&!next.classList.contains('mp-citysel-group')){if(next.classList.contains('mp-citysel-opt')&&next.style.display!=='none')visible=true;next=next.nextElementSibling;}group.style.display=visible?'':'none';});
  const status=document.getElementById('delivery-fee-status'),match=exact>=0?exact:fallback;
  if(match>=0){pickCity(match);if(status){const z=CITY_SHIPPING[match],fee=getShipFee(),minimum=parseFloat(z.min_order)||0,subtotal=cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0);status.textContent=minimum>0&&subtotal<minimum?'This area requires a minimum order of '+formatMoney(minimum)+'.':('Delivery available · '+(fee>0?formatMoney(fee):'Free delivery')+(z.free_over?' · Free over '+formatMoney(z.free_over):''));}}
  else if(cityShipMode){selectedCityIdx=-1;selectedShippingMethod='';const hidden=document.getElementById('ship-city');if(hidden)hidden.value='';if(status)status.textContent=state&&city?'No delivery option is configured for this city yet. Try another city or contact the store.':'Select a state and city to check delivery availability.';updateShipSummary(cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0));}
}

function toggleCitySel(e){
  if(e) e.stopPropagation();
  const box=document.querySelector('.mp-citysel');
  if(box) box.classList.toggle('open');
}
document.addEventListener('click',function(e){
  const box=document.querySelector('.mp-citysel');
  if(box && !box.contains(e.target)) box.classList.remove('open');
});
function pickCity(idx){
  const hidden=document.getElementById('ship-city');
  const lbl=document.getElementById('ship-city-label');
    const z=CITY_SHIPPING[idx];
  if(!hidden||!z) return;
  hidden.value=idx;
  const freeOver=parseFloat(z.free_over)||0;
  const subtotal=cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0);
  const destination=z.city==='*'?'Other cities':[z.city,z.state].filter(Boolean).join(', ');
  let name=(z.name?(z.name+(destination?' · '+destination:'')):(destination||z.country||'Other areas'));
  const minOrder=parseFloat(z.min_order)||0;
  if(minOrder>0&&subtotal<minOrder) name+=' — Minimum order '+formatMoney(minOrder);
  else if(freeOver>0&&subtotal>=freeOver) name+=' — Free delivery';
  else if(freeOver>0) name+=' — '+formatMoney(parseFloat(z.fee)||0)+' (free over '+formatMoney(freeOver)+')';
  else name+=(parseFloat(z.fee)>0?' — '+formatMoney(z.fee):' — Free');
  if(lbl) lbl.textContent=name;
  const box=document.querySelector('.mp-citysel');
  if(box) box.classList.remove('open');
  clearErr(document.getElementById('ship-city-btn'));
  selCity();
}
function selCity(){
  const sel=document.getElementById('ship-city');
  selectedCityIdx=sel&&sel.value!==''?parseInt(sel.value):-1;
  if(selectedCityIdx>=0){
    document.querySelectorAll('input[name="shipmethod"]').forEach(input=>{input.checked=false;input.closest('.mp-payment-option')?.classList.remove('active');});
    const z=CITY_SHIPPING[selectedCityIdx];
    const locationParts=[];
    if(z.city&&z.city!=='*') locationParts.push(z.city);
    if(z.state&&z.city!=='*') locationParts.push(z.state);
    if(z.country) locationParts.push(z.country);
    selectedShippingMethod='Delivery - '+(z.name?(z.name+(locationParts.length?' · '+locationParts.join(', '):'')):(z.city==='*'?'Other areas':(locationParts.join(', ')||'Other areas')));
  } else {
    selectedShippingMethod='';
  }
  const subtotal=cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0);
  updateShipSummary(subtotal);
}
// Coupon state — the displayed discount is a preview; place_order recomputes
// it server-side before saving the order.
var appliedCoupon='', couponDiscountPreview=0;
function applyCoupon(){
  const code=(document.getElementById('coupon-code').value||'').trim().toUpperCase();
  const msg=document.getElementById('coupon-msg');
  if(!code){ msg.style.display='none'; return; }
  const subtotal=cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0);
  const data=new URLSearchParams();
  data.append('store_id',STORE_ID); data.append('coupon_code',code); data.append('subtotal',subtotal);
  if(CSRF_NAME && CSRF_HASH) data.append(CSRF_NAME, CSRF_HASH);
  const btn=document.getElementById('coupon-btn'); btn.disabled=true;
  fetch('<?= base_url('storefront/validate_coupon'); ?>',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:data.toString()})
  .then(r=>r.json()).then(res=>{
    btn.disabled=false;
    if(res.csrf_hash) CSRF_HASH = res.csrf_hash;
    if(res.status){
      appliedCoupon=code; couponDiscountPreview=parseFloat(res.discount)||0;
      msg.style.display='block'; msg.style.color='#059669';
      msg.textContent=(res.promo_name||'Coupon')+' applied — you save '+formatMoney(couponDiscountPreview);
      document.getElementById('coupon-code').disabled=true;
      btn.textContent='Applied';
    } else {
      appliedCoupon=''; couponDiscountPreview=0;
      msg.style.display='block'; msg.style.color='#991B1B';
      msg.textContent=res.message||'Invalid coupon';
    }
    updateShipSummary(subtotal);
  }).catch(()=>{ btn.disabled=false; showToast('Could not validate coupon'); });
}
function removeCoupon(){
  appliedCoupon=''; couponDiscountPreview=0;
  const inp=document.getElementById('coupon-code'); inp.disabled=false; inp.value='';
  const btn=document.getElementById('coupon-btn'); btn.disabled=false; btn.textContent='Apply';
  document.getElementById('coupon-msg').style.display='none';
  const subtotal=cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0);
  updateShipSummary(subtotal);
}
function updateShipSummary(subtotal){
  const fee=getShipFee();
  const taxBase=Math.max(0,subtotal-couponDiscountPreview);
  const tax=SF_TAX_ENABLED&&SF_TAX_RATE>0?(SF_TAX_MODE==='inclusive'?taxBase*SF_TAX_RATE/(100+SF_TAX_RATE):taxBase*SF_TAX_RATE/100):0;
  const taxNode=document.getElementById('summary-tax');if(taxNode)taxNode.textContent=formatMoney(tax);
  const row=document.getElementById('summary-shipping-row');
  if(row){
    if(fee>0||selectedShippingMethod||selectedCityIdx>=0){
      row.style.display='flex';
      const lbl=row.querySelector('span');
      const isPickupChoice=!!selectedShippingMethod&&(PICKUP_METHODS.some(m=>m.name===selectedShippingMethod)||/pick[\s_-]*up|collect/i.test(selectedShippingMethod));
      if(lbl) lbl.textContent=isPickupChoice?'Pickup':(cityShipMode&&selectedCityIdx>=0&&!PICKUP_METHODS.some(m=>m.name===selectedShippingMethod))?'Delivery ('+(CITY_SHIPPING[selectedCityIdx].city||CITY_SHIPPING[selectedCityIdx].state||CITY_SHIPPING[selectedCityIdx].country||'Other areas')+')':'Shipping';
      document.getElementById('summary-shipping').textContent=(fee>0?formatMoney(fee):(selectedShipIsQuote()?'Quoted after order':(isPickupChoice?'Collect from the store':(selectedCityIdx>=0||selectedShippingMethod?'Free':'—'))));
    }
    else { row.style.display='none'; }
  }
  const quotePending = selectedShipIsQuote();
  const note=document.getElementById('summary-quote-note');
  const totalLbl=document.getElementById('summary-total-label');
  const buyerPaysPlatformFee=selectedPayment==='paystack'&&MP_PAYSTACK_FEE_POLICY==='buyer_pays_all';
  if(note){
    const showPaystackProcessingNote=selectedPayment==='paystack';
    note.style.display = quotePending || showPaystackProcessingNote ? 'block' : 'none';
    note.textContent = quotePending && showPaystackProcessingNote
      ? 'The store will confirm the delivery fee after your order. Payment provider will show its processing fee before you confirm payment.'
      : quotePending
        ? 'The store will confirm the delivery fee after your order. It is not included in this payment total.'
        : showPaystackProcessingNote
          ? 'Payment provider will show any processing fee before you confirm payment.'
          : '';
  }
  if(totalLbl) totalLbl.textContent = selectedPayment==='paystack' ? 'Amount' : (MP_CART_REVIEW_ONLY || quotePending ? 'Items total' : 'Total');
  const dRow=document.getElementById('summary-discount-row');
  if(dRow){
    if(appliedCoupon && couponDiscountPreview>0){
      dRow.style.display='flex';
      document.getElementById('summary-coupon-code').textContent=appliedCoupon;
      document.getElementById('summary-discount').textContent='−'+formatMoney(couponDiscountPreview);
    } else { dRow.style.display='none'; }
  }
  const orderTotal=Math.max(0,subtotal+fee-couponDiscountPreview+(SF_TAX_MODE==='exclusive'?tax:0));
  const platformFee=selectedPayment==='paystack'&&MP_PAYSTACK_FEE_PERCENT>0?Math.min(MP_PAYSTACK_FEE_CAP,Math.round(orderTotal*MP_PAYSTACK_FEE_PERCENT)/100):0;
  const feeRow=document.getElementById('summary-platform-fee-row');
  if(feeRow){
    feeRow.style.display=buyerPaysPlatformFee&&platformFee>0?'flex':'none';
    const feeValue=document.getElementById('summary-platform-fee');
    if(feeValue) feeValue.textContent='+ '+formatMoney(platformFee);
  }
  document.getElementById('summary-total').textContent=formatMoney(orderTotal+(MP_PAYSTACK_FEE_POLICY==='buyer_pays_all'&&selectedPayment==='paystack'?platformFee:0));
  updateCheckoutBtn();
}

// The action button describes the selected order channel — pay now,
// pay on delivery, or send to the store on WhatsApp.
function updateCheckoutBtn(){
  const btn=document.getElementById('checkout-btn');
  if(!btn || btn.disabled) return;
  if(selectedPayment==='paystack') btn.textContent='Pay Now';
  else if(selectedPayment==='whatsapp') btn.textContent='Pay Now';
  else if(selectedPayment==='pay_on_delivery') btn.textContent='Place order — pay on delivery';
  else btn.textContent='Place Order';
}
function selShip(el,method){
  document.querySelectorAll('input[name="shipmethod"]').forEach(o=>o.closest('.mp-payment-option').classList.remove('active'));
  el.classList.add('active'); el.querySelector('input').checked=true; selectedShippingMethod=method;
  const subtotal=cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0);
  updateShipSummary(subtotal);
}

function selPay(el,m){
  document.querySelectorAll('input[name="paymethod"]').forEach(o=>o.closest('.mp-payment-option').classList.remove('active'));
  el.classList.add('active'); el.querySelector('input').checked=true; selectedPayment=m;
  updateCheckoutBtn();
}

function selOutlet(el,id){
  selectedOutlet=id;
  const hidden=document.getElementById('outlet'); if(hidden) hidden.value=id;
  const err=document.getElementById('err-outlet'); if(err) err.classList.remove('show');
  localStorage.setItem('sf_outlet_' + STORE_ID, String(id));
  refreshCommerceCart(true).catch(error=>showToast(error.message));
}

document.addEventListener('sf:location-selected',function(event){
  const id=Number(event.detail&&event.detail.id||0);
  if(!id||!OUTLETS.some(function(outlet){return outlet.id===id;})) return;
  selectedOutlet=id;
  localStorage.setItem('sf_outlet_'+STORE_ID,String(id));
  const hidden=document.getElementById('outlet'); if(hidden)hidden.value=String(id);
  const name=document.getElementById('selected-outlet-name');
  const outlet=OUTLETS.find(function(row){return row.id===id;});
  if(name&&outlet)name.textContent=outlet.name;
  const availability=document.getElementById('selected-outlet-availability');
  if(availability){availability.dataset.sfOutletAvailability=String(id);availability.textContent='Checking availability…';}
  refreshCommerceCart(true).catch(error=>showToast(error.message));
});

function setErr(id){
  const input=document.getElementById(id);
  const err=document.getElementById('err-'+id);
  if(input) input.classList.add('mp-error');
  const btn=document.getElementById(id+'-btn');
  if(btn) btn.classList.add('mp-error');
  if(err) err.classList.add('show');
  const target=btn||input;
  if(target && target.scrollIntoView) target.scrollIntoView({behavior:'smooth',block:'center'});
}
function clearErr(el){
  if(!el) return;
  el.classList.remove('mp-error');
  const err=document.getElementById('err-'+(el.id||'').replace(/-btn$/,''));
  if(err) err.classList.remove('show');
}
function upQty(idx,delta){
  const it=cartData[idx];
  if(!it)return;
  const isPhys=['product','physical'].indexOf(it.type||'product')!==-1||it.product_type==='physical';
  let q=it.qty+delta;
  if(q<1) q=1;
  const stock=Number(it.stock);
  if(isPhys && it.stock!==undefined && it.stock!==null && Number.isFinite(stock) && q>stock){
    showToast(stock<1?'Out of stock':'Only '+stock+' in stock');
    return;
  }
  it.qty=q; saveCartState();
}
function rmItem(idx){ cartData.splice(idx,1); saveCartState(); }
function saveCartState(){ cart=cartData; localStorage.setItem('sf_cart_'+STORE_ID,JSON.stringify(cartData)); renderCart(); updateCartUI(); mpSaveCart(); }

async function refreshCommerceCart(redraw){
  if(!window.MPCommerce || !cartData.length) return false;
  const before=JSON.stringify(cartData);
  const result=await window.MPCommerce.quote(cartData, selectedOutlet);
  if(result.csrf_hash) CSRF_HASH=result.csrf_hash;
  if(before!==JSON.stringify(cartData)) throw new Error('Your cart changed. Please review it and try again.');
  let changed=window.MPCommerce.changed(cartData,result.items);
  cartData=result.items; cart=cartData;
  localStorage.setItem('sf_cart_'+STORE_ID,JSON.stringify(cartData));
  if(result.has_group_price && appliedCoupon){appliedCoupon='';couponDiscountPreview=0;changed=true;}
  if(redraw || changed){renderCart();updateCartUI();}
  return changed;
}
let commerceSubmitting=false;
function showWhatsAppCheckoutChoice(){
  let dialog=document.getElementById('mp-whatsapp-choice');
  if(!dialog){
    dialog=document.createElement('div');
    dialog.id='mp-whatsapp-choice';
    dialog.setAttribute('role','dialog');
    dialog.setAttribute('aria-modal','true');
    dialog.setAttribute('aria-labelledby','mp-whatsapp-choice-title');
    dialog.style.cssText='position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(15,23,42,.62);';
    dialog.innerHTML='<div style="width:min(100%,460px);background:#fff;border-radius:16px;padding:24px;box-shadow:0 20px 60px rgba(0,0,0,.25);color:#172033"><h2 id="mp-whatsapp-choice-title" style="font-size:20px;margin:0 0 8px">How would you like to place this order?</h2><p style="margin:0 0 20px;color:#64748b">Pay securely now, or send the order to the store on WhatsApp and pay later.</p><div style="display:grid;gap:10px"><button type="button" data-choice="pay" style="border:0;border-radius:10px;padding:14px 16px;background:#24513b;color:#fff;font-weight:700;font-size:16px">Pay now</button><button type="button" data-choice="whatsapp" style="border:0;border-radius:10px;padding:14px 16px;background:#25d366;color:#073b20;font-weight:700;font-size:16px">No, order via WhatsApp</button><button type="button" data-choice="cancel" style="border:1px solid #cbd5e1;border-radius:10px;padding:12px 16px;background:#fff;color:#334155;font-weight:600">Cancel</button></div></div>';
    dialog.addEventListener('click',function(event){if(event.target===dialog)resolveWhatsAppCheckoutChoice('cancel');});
    dialog.querySelectorAll('button[data-choice]').forEach(function(button){button.addEventListener('click',function(){resolveWhatsAppCheckoutChoice(button.dataset.choice);});});
    document.body.appendChild(dialog);
  }
  dialog.style.display='flex';
  dialog.querySelector('[data-choice="pay"]').focus();
}
function resolveWhatsAppCheckoutChoice(choice){
  const dialog=document.getElementById('mp-whatsapp-choice');
  if(dialog)dialog.style.display='none';
  if(choice==='pay'){placeOrder();return;}
  if(choice==='whatsapp'){
    // Reserve a tab during this user gesture; checkout validation includes async
    // price refresh, after which browsers may block a newly opened WhatsApp tab.
    pendingWhatsAppWindow=window.open('about:blank','_blank');
    placeOrder('whatsapp',true);
  }
}
async function placeOrder(methodOverride, whatsappChoiceConfirmed){
  const orderMethod=methodOverride||selectedPayment;
  const actionBtn=document.getElementById(methodOverride==='whatsapp'?'whatsapp-checkout-btn':'checkout-btn');
  if(methodOverride==='whatsapp'&&!whatsappChoiceConfirmed){showWhatsAppCheckoutChoice();return;}
  if(commerceSubmitting){if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed)pendingWhatsAppWindow.close();pendingWhatsAppWindow=null;return;}
  commerceSubmitting=true;
  try {
    if(await refreshCommerceCart(false)){if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed)pendingWhatsAppWindow.close();pendingWhatsAppWindow=null;showToast('Your prices have been updated. Please review the total and place your order again.');return;}
  } catch(error){if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed)pendingWhatsAppWindow.close();pendingWhatsAppWindow=null;showToast(error.message);return;}
  finally {commerceSubmitting=false;}
  if(!ALLOW_BACKORDER && cartData.some(item=>item.available===false)){if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed)pendingWhatsAppWindow.close();pendingWhatsAppWindow=null;showToast('Reduce the quantity of unavailable items or choose another location.');return;}

  const name=document.getElementById('cust-name').value.trim();
  const phone=document.getElementById('cust-phone').value.trim();
  const email=document.getElementById('cust-email').value.trim();
  const recordAddress=document.getElementById('cust-address')?.value.trim()||'';
  const deliveryState=document.getElementById('delivery-state')?.value.trim()||'';
  const deliveryCity=document.getElementById('delivery-city')?.value.trim()||'';
  const deliveryStreet=document.getElementById('delivery-street')?.value.trim()||'';
  const address=selectedFulfilment==='delivery'?[deliveryStreet,deliveryCity,deliveryState].filter(Boolean).join(', '):recordAddress;
  const sDate=document.getElementById('service-date')?.value||'';
  const sTime=document.getElementById('service-time')?.value||'';
  const sNote=document.getElementById('service-note')?.value||'';
  let firstBad=null;
  if(!name){ setErr('cust-name'); firstBad=firstBad||'cust-name'; }
  if(!phone){ setErr('cust-phone'); firstBad=firstBad||'cust-phone'; }
  if(selectedFulfilment==='delivery' && (!deliveryState||!deliveryCity||!deliveryStreet)){
    const error=document.getElementById('err-delivery-fields');if(error)error.classList.add('show');
    const missing=!deliveryState?'delivery-state':(!deliveryCity?'delivery-city':'delivery-street');
    document.getElementById(missing)?.focus();firstBad=firstBad||missing;
  }
  if(selectedFulfilment==='delivery' && cityShipMode && selectedCityIdx<0){ setErr('ship-city'); firstBad=firstBad||'ship-city'; }
  if(selectedFulfilment==='delivery' && cityShipMode && selectedCityIdx>=0){const z=CITY_SHIPPING[selectedCityIdx],min=parseFloat(z.min_order)||0,subtotal=cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0);if(min>0&&subtotal<min){if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed)pendingWhatsAppWindow.close();pendingWhatsAppWindow=null;showToast('Delivery to this area requires a minimum order of '+formatMoney(min));return;}}
  if(cartNeedsDelivery() && !TABLE_NUMBER && !selectedFulfilment){if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed)pendingWhatsAppWindow.close();pendingWhatsAppWindow=null;showToast('Choose delivery or pickup to continue');return;}
  if(selectedFulfilment==='pickup' && PICKUP_METHODS.length && !PICKUP_METHODS.some(m=>m.name===selectedShippingMethod)){if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed)pendingWhatsAppWindow.close();pendingWhatsAppWindow=null;showToast('Choose a pickup option to continue');return;}
  if(selectedFulfilment==='delivery' && !cityShipMode && SHIPPING_METHODS.some(m=>!PICKUP_METHODS.some(p=>p.name===m.name)) && !SHIPPING_METHODS.some(m=>m.name===selectedShippingMethod)){if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed)pendingWhatsAppWindow.close();pendingWhatsAppWindow=null;showToast('Choose a delivery option to continue');return;}
  if(firstBad){if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed)pendingWhatsAppWindow.close();pendingWhatsAppWindow=null;const el=document.getElementById(firstBad); if(el&&el.focus) el.focus(); return; }
  if(OUTLETS.length>1 && !selectedOutlet){
    const err=document.getElementById('err-outlet'); if(err) err.classList.add('show');
    const card=document.getElementById('outlet-card'); if(card&&card.scrollIntoView) card.scrollIntoView({behavior:'smooth',block:'center'});
    if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed)pendingWhatsAppWindow.close();pendingWhatsAppWindow=null;return;
  }
  if(cartData.length===0){if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed)pendingWhatsAppWindow.close();pendingWhatsAppWindow=null;showToast('Cart is empty'); return; }
  const btn=actionBtn; if(btn){btn.disabled=true;btn.innerHTML='<span class="mp-btn-spinner"></span>'+(orderMethod==='whatsapp'?'Sending order...':orderMethod==='paystack'?'Opening payment...':'Placing order...');}
  const payload=cartData.map(i=>({id:i.id,type:i.type==='physical'?'product':i.type,name:i.name,price:i.price,pricing_version:i.pricing_version,session_id:i.session_id,spice_level:i.spice_level,qty:i.qty,image:i.image,note:i.service_note||'',addons:(i.addons||[]).map(addon=>({id:addon.id,qty:addon.qty})),requires_appointment:i.requires_appointment||false,requires_note:i.requires_note||false}));
  if(orderMethod==='whatsapp'){
    let msg='Hello, I would like to place an order from <?= htmlspecialchars(addslashes($store->store_name ?? 'your store')); ?>';
    msg+='\n\nItems:\n'; let total=0;
    cartData.forEach(i=>{ msg+=i.qty+' x '+i.name+' — '+formatMoney(sfCartLineTotal(i))+'\n'; (i.addons||[]).forEach(addon=>{msg+='   + '+addon.qty+' x '+addon.name+'\n';}); total+=sfCartLineTotal(i); });
    const shipFee=getShipFee();
    msg+='\nSubtotal: '+formatMoney(total);
    if(selectedShippingMethod){ msg+='\nShipping: '+selectedShippingMethod+(shipFee>0?' ('+formatMoney(shipFee)+')':(selectedShipIsQuote()?' (fee quoted by store)':(/pick[\s_-]*up|collect/i.test(selectedShippingMethod)?' (customer collects)':' (Free)'))); } else if(cityShipMode&&selectedCityIdx>=0){ const z=CITY_SHIPPING[selectedCityIdx]; msg+='\nDelivery Area: '+(z.city||z.state||z.country||'Other areas')+(shipFee>0?' ('+formatMoney(shipFee)+')':' (Free)'); }
    msg+='\nTotal: '+formatMoney(total+shipFee); msg+='\n\nName: '+name; msg+='\nPhone: '+phone;
    if(email) msg+='\nEmail: '+email; if(address) msg+='\nAddress: '+address; if(selectedShippingMethod) msg+='\nShipping Method: '+selectedShippingMethod; if(sDate) msg+='\nService Date: '+sDate; if(sTime) msg+='\nService Time: '+sTime; if(sNote) msg+='\nService Note: '+sNote; if(TABLE_NUMBER){ msg+='\nTable: '+TABLE_NUMBER; } if(OUTLETS.length>1){ const oc=OUTLETS.find(o=>o.id===selectedOutlet); if(oc){ msg+='\nOrdering from: '+oc.name; } } msg+='\n\nThank you.';
    const wnum='<?= preg_replace('/[^0-9]/', '', $settings->whatsapp_number ?? ''); ?>';
    if(wnum){const whatsappUrl='https://wa.me/'+wnum+'?text='+encodeURIComponent(msg);if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed)pendingWhatsAppWindow.location.href=whatsappUrl;else pendingWhatsAppWindow=window.open(whatsappUrl,'_blank');}
    submitOrder('whatsapp',name,phone,email,address,sDate,sTime,sNote,payload,btn); return;
  }
  submitOrder(orderMethod,name,phone,email,address,sDate,sTime,sNote,payload,btn);
}

function submitOrder(pm,name,phone,email,address,sDate,sTime,sNote,payload,btn){
  window.mpCheckoutInProgress = true;
  let data=new URLSearchParams();
  data.append('store_id',STORE_ID); data.append('customer_name',name); data.append('customer_phone',phone);
  data.append('customer_email',email); data.append('customer_address',address); data.append('payment_method',pm);
  data.append('shipping_method',selectedShippingMethod||'');
  if(cityShipMode && selectedCityIdx>=0){
    const z=CITY_SHIPPING[selectedCityIdx];
    data.append('shipping_city',(z.city||'')+'|'+(z.state||'').trim()+'|'+(z.country||'').trim());
  }
  data.append('service_date',sDate); data.append('service_time',sTime); data.append('service_note',sNote);
  data.append('table_number',TABLE_NUMBER);
  data.append('warehouse_id',selectedOutlet||'');
  data.append('idempotency_key',getCheckoutIdempotencyKey());
  data.append('coupon_code',appliedCoupon||'');
  data.append('cart',JSON.stringify(payload));
  data.append('cart_token',mpCartToken());
  data.append('consent',(window.mpTrackConsent && window.mpTrackConsent.granted())?'1':'0');
  if(CSRF_NAME && CSRF_HASH) data.append(CSRF_NAME, CSRF_HASH);
  const rxInput=document.getElementById('prescription_file');
  if(MP_PHARMACY_UPLOAD && rxInput && rxInput.files && rxInput.files[0]){
    const multipart=new FormData();
    data.forEach(function(value,key){ multipart.append(key,value); });
    multipart.append('prescription_file',rxInput.files[0]);
    data=multipart;
  }
  const requestOptions={method:'POST',body:data};
  if(!(data instanceof FormData)) requestOptions.headers={'Content-Type':'application/x-www-form-urlencoded'};
  fetch('<?= base_url('storefront/place_order'); ?>',requestOptions)
  .then(r=>{
    if(!r.ok) return r.text().then(text=>{ throw new Error('Server error ' + r.status + (text?': '+text.substring(0,200):'')); });
    return r.json();
  }).then(res=>{
    if(res.csrf_hash) CSRF_HASH = res.csrf_hash;
    if(res.status){
      if(res.payment_required&&res.gateway==='payaza'){openPayazaCheckout(res);return;}
      if(res.payment_required&&(res.gateway==='paypal'||res.gateway==='monnify'||res.gateway==='nomba')&&(res.approval_url||res.redirect_url)){window.location.href=res.approval_url||res.redirect_url;return;}
      if(res.payment_required&&res.public_key){
        payWithPaystack(res.public_key,res.email,res.amount_kobo,res.reference,res.order_id,res.currency||'NGN',res.paystack_split||{});
      } else {
        showOrderSuccess(res.order_code, res.redirect_url, pm);
        cartData=[]; cart=[]; localStorage.removeItem('sf_cart_'+STORE_ID); localStorage.removeItem('sf_cart_token_'+STORE_ID); updateCartUI();
        localStorage.removeItem(checkoutKeyStorage); checkoutIdempotencyKey='';
      }
    } else {
      if(res.price_changed)refreshCommerceCart(true).catch(()=>{});
      if(res.restart_checkout){ localStorage.removeItem(checkoutKeyStorage); checkoutIdempotencyKey=''; }
      window.mpCheckoutInProgress = false; if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed){pendingWhatsAppWindow.close();pendingWhatsAppWindow=null;} showToast(res.message||'Failed to place order'); btn.disabled=false; if(btn.id==='whatsapp-checkout-btn')btn.textContent='Order via WhatsApp';else updateCheckoutBtn();
    }
  }).catch(err=>{ window.mpCheckoutInProgress = false; if(pendingWhatsAppWindow&&!pendingWhatsAppWindow.closed){pendingWhatsAppWindow.close();pendingWhatsAppWindow=null;} showToast(err.message || 'Network error. Please try again.'); btn.disabled=false; if(btn.id==='whatsapp-checkout-btn')btn.textContent='Order via WhatsApp';else updateCheckoutBtn(); });
}

function openPayazaCheckout(res){
  if(Number(res.platform_fee||0)>0&&!window.confirm('MartPoint platform fee: NGN '+Number(res.platform_fee).toLocaleString('en-NG',{minimumFractionDigits:2,maximumFractionDigits:2})+'. Payaza checkout total: NGN '+Number(res.amount).toLocaleString('en-NG',{minimumFractionDigits:2,maximumFractionDigits:2})+'. Continue?')){window.mpCheckoutInProgress=false;const cancelBtn=document.getElementById('checkout-btn');if(cancelBtn){cancelBtn.disabled=false;updateCheckoutBtn();}return;}
  const launch=function(){
    if(!window.PayazaCheckout){window.mpCheckoutInProgress=false;showToast('Payaza checkout could not load. Your order is saved; please retry.');return;}
    let verified=false;
    const checkout=PayazaCheckout.setup({merchant_key:res.merchant_key,connection_mode:res.connection_mode,checkout_amount:Number(res.amount),currency_code:'NGN',email_address:res.email,first_name:res.first_name||'Customer',last_name:res.last_name||'Customer',phone_number:res.phone||'0000000000',transaction_reference:res.reference,split_accounts:[{code:res.split_account_code}],additional_details:{order_id:String(res.order_id),order_code:String(res.order_code)},callback:function(){
      fetch('<?= base_url('payaza/verify_checkout'); ?>?reference='+encodeURIComponent(res.reference)).then(r=>r.json()).then(v=>{
        if(v.status){verified=true;showOrderSuccess(v.order&&v.order.order_code||res.order_code,v.order&&v.order.order_code?('<?= base_url('store/' . ($settings->store_slug ?? '') . '/order_received/'); ?>'+v.order.order_code):'','paystack');cartData=[];cart=[];localStorage.removeItem('sf_cart_'+STORE_ID);localStorage.removeItem('sf_cart_token_'+STORE_ID);updateCartUI();localStorage.removeItem(checkoutKeyStorage);checkoutIdempotencyKey='';}
        else{window.mpCheckoutInProgress=false;showToast(v.message||'Payaza has not confirmed the payment yet. Your order is saved.');const b=document.getElementById('checkout-btn');if(b){b.disabled=false;updateCheckoutBtn();}}
      }).catch(()=>{window.location.href='<?= base_url('storefront/payaza_callback'); ?>?reference='+encodeURIComponent(res.reference);});
    },onClose:function(){if(!verified){window.mpCheckoutInProgress=false;showToast('Checkout closed. Your order is still awaiting payment.');const b=document.getElementById('checkout-btn');if(b){b.disabled=false;updateCheckoutBtn();}}}});
    checkout.showPopup();
  };
  if(window.PayazaCheckout){launch();return;}
  const s=document.createElement('script');s.src='https://checkout-v2.payaza.africa/js/v1/bundle.js';s.onload=launch;s.onerror=function(){window.mpCheckoutInProgress=false;showToast('Payaza checkout could not load. Your order is saved; please retry.');};document.head.appendChild(s);
}

function payWithPaystack(key,email,amount,reference,orderId,currency,split){
  const config={
    key:key, email:email, amount:amount, currency:currency||'NGN', ref:reference,
    callback:function(response){
      // The popup callback is client-side only — ask the server to verify
      // the reference against the order (store, amount, currency, status)
      // before telling the customer the payment succeeded.
      fetch('<?= base_url('storefront/verify_payment'); ?>?reference='+encodeURIComponent(response.reference))
      .then(r=>r.json())
      .then(v=>{
        if(v.status){
          cartData=[]; cart=[]; localStorage.removeItem('sf_cart_'+STORE_ID); localStorage.removeItem('sf_cart_token_'+STORE_ID); updateCartUI();
          localStorage.removeItem(checkoutKeyStorage); checkoutIdempotencyKey='';
          window.location.href = v.redirect_url||('<?= base_url('store/' . ($settings->store_slug ?? '') . '/order_received/'); ?>'+(v.order_code||response.reference));
        } else {
          window.mpCheckoutInProgress = false;
          showToast(v.message||'Payment could not be verified');
          const btn=document.getElementById('checkout-btn'); if(btn){ btn.disabled=false; updateCheckoutBtn(); }
        }
      })
      .catch(()=>{
        // Verify endpoint unreachable — hand off to the server-side callback,
        // which verifies the reference itself before showing any outcome.
        window.location.href = '<?= base_url('storefront/paystack_callback'); ?>?reference=' + encodeURIComponent(response.reference);
      });
    },
    onClose:function(){ window.mpCheckoutInProgress = false; showToast('Payment cancelled'); const btn=document.getElementById('checkout-btn'); if(btn){ btn.disabled=false; updateCheckoutBtn(); } }
  };
  if(split&&split.subaccount) config.subaccount=split.subaccount;
  if(split&&split.subaccount&&split.transaction_charge!==undefined) config.transaction_charge=split.transaction_charge;
  if(split&&split.bearer) config.bearer=split.bearer;
  const handler=PaystackPop.setup(config);
  handler.openIframe();
}

function showOrderSuccess(orderCode, redirectUrl, paymentMethod){
  const overlay = document.getElementById('order-success-overlay');
  const codeEl = document.getElementById('success-code');
  const titleEl = document.getElementById('success-title');
  const msgEl = document.getElementById('success-msg');
  const waNote = document.getElementById('success-wa-note');
  const trackBtn = document.getElementById('success-track-btn');
  if(!overlay) return;
  if(codeEl) codeEl.textContent = 'Order #' + orderCode;
  if(paymentMethod === 'whatsapp'){
    if(titleEl) titleEl.textContent = 'Order Sent!';
    if(msgEl) msgEl.innerHTML = 'Your order has been received and sent to the store on WhatsApp.<br>The store will contact you to confirm your order.';
    if(waNote) waNote.style.display = 'flex';
  } else if(paymentMethod === 'paystack'){
    if(titleEl) titleEl.textContent = 'Payment Successful!';
    if(msgEl) msgEl.innerHTML = 'Your payment has been confirmed and your order is being processed.<br>We\'ll contact you shortly with delivery details.';
    if(waNote) waNote.style.display = 'none';
  } else {
    if(titleEl) titleEl.textContent = 'Order Received!';
    if(msgEl) msgEl.innerHTML = 'Your order has been received and is being processed.<br>We\'ll contact you shortly with delivery details.';
    if(waNote) waNote.style.display = 'none';
  }
  if(trackBtn && redirectUrl) trackBtn.href = redirectUrl;
  overlay.classList.add('show');
  document.body.style.overflow = 'hidden';
}

// Recover a persisted cart when the page is opened via a recovery link
// (?cart=TOKEN — the merchant shares it with the customer directly).
// The server revalidates every line (live price/stock/availability) and
// returns only items — saved contact details are never exposed here.
(function(){
  const params = new URLSearchParams(window.location.search);
  const token = params.get('cart');
  if(!token || cartData.length) return;
  const body = new URLSearchParams({store_id: STORE_ID, cart_token: token});
  if(CSRF_NAME && CSRF_HASH) body.append(CSRF_NAME, CSRF_HASH);
  fetch('<?= base_url('storefront/get_cart'); ?>',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body.toString()})
    .then(r=>r.json()).then(res=>{
      if(res.csrf_hash) CSRF_HASH = res.csrf_hash;
      if(res.status && Array.isArray(res.items) && res.items.length){
        cartData = res.items; cart = res.items;
        localStorage.setItem('sf_cart_'+STORE_ID, JSON.stringify(cartData));
        // Restored cart adopts the recovered token so further snapshots
        // keep updating the same server row.
        try{ localStorage.setItem('sf_cart_token_'+STORE_ID, token); }catch(e){}
        renderCart(); updateCartUI();
        showToast('Your saved cart has been restored with current prices');
        if(Array.isArray(res.dropped) && res.dropped.length){
          showToast('No longer available: ' + res.dropped.join(', '));
        }
        // Opt-out affordance — recovery link holders can stop reminders.
        const box = document.createElement('div');
        box.id = 'mp-cart-optout';
        box.style.cssText = 'margin:8px auto 0;max-width:640px;text-align:center;font-size:12px;color:#64748B;';
        box.innerHTML = '<a href="#" id="mp-cart-optout-link" style="color:inherit;text-decoration:underline;">Don\'t remind me about this cart</a>';
        const host = document.querySelector('.cart-container, .sf-section, main, body');
        if(host && host.insertBefore) host.insertBefore(box, host.firstChild);
        const link = document.getElementById('mp-cart-optout-link');
        if(link) link.addEventListener('click', function(e){
          e.preventDefault();
          const b2 = new URLSearchParams({store_id: STORE_ID, cart_token: token});
          if(CSRF_NAME && CSRF_HASH) b2.append(CSRF_NAME, CSRF_HASH);
          fetch('<?= base_url('storefront/cart_optout'); ?>',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:b2.toString()})
            .then(r=>r.json()).then(r2=>{ if(r2.csrf_hash) CSRF_HASH = r2.csrf_hash; box.innerHTML='Reminders stopped.'; }).catch(()=>{});
        });
      }
    }).catch(()=>{});
})();

// Begin-checkout funnel event + initial persisted snapshot (consent-gated
// by mpTrackEvent). Persisted carts are order-adjacent, not ads — they are
// always saved so the merchant can see abandonment.
if(cartData.length){
  if(!MP_CART_REVIEW_ONLY && typeof mpTrackEvent === 'function') mpTrackEvent('begin_checkout', 0, cartData.reduce((sum,item)=>sum+sfCartLineTotal(item),0));
  if(typeof mpSaveCart === 'function') mpSaveCart();
}

// Contact fields flow into the persisted cart — that's what makes an
// abandoned checkout reachable for a manual reminder.
['cust-name','cust-phone','cust-email'].forEach(function(id){
  document.addEventListener('input', function(e){
    if(e.target && e.target.id === id){
      mpSaveCart({
        customer_name: (document.getElementById('cust-name')||{}).value || '',
        customer_phone: (document.getElementById('cust-phone')||{}).value || '',
        customer_email: (document.getElementById('cust-email')||{}).value || ''
      });
    }
  });
});

renderCart();
document.addEventListener('DOMContentLoaded',()=>refreshCommerceCart(true).catch(error=>showToast(error.message)));
</script>
