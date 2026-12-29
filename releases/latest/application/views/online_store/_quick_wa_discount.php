<?php defined('BASEPATH') OR exit('No direct script access allowed');
/**
 * Discount + live order summary for Create WhatsApp Order (desktop and mobile).
 * Expects the form #quick-wa-form, rows inside #quick-wa-items with
 * select[name="product_id[]"] (options carry data-unit-price) and qty[] inputs,
 * and the summary elements rendered by the calling view:
 * #qw-discount, #qw-discount-approval, #qw-subtotal, #qw-discount-shown,
 * #qw-total, #qw-discount-msg.
 *
 * The browser only collects a manager PIN when the store's discount limit
 * needs one; Online_store::quick_wa_save enforces the limit and redeems the
 * approval once, so nothing here is trusted.
 */
$CI =& get_instance();
$this->load->view('components/dialog');
$qwSymbol = trim(html_entity_decode((string)($CI->session->userdata('currency') ?? ''), ENT_QUOTES, 'UTF-8'));
$qwDecimals = function_exists('decimals') ? (int)decimals() : 2;
?>
<script>
(function(){
  var form = document.getElementById('quick-wa-form');
  var items = document.getElementById('quick-wa-items');
  var input = document.getElementById('qw-discount');
  if(!form || !items || !input) return;
  var approvalField = document.getElementById('qw-discount-approval');
  var subtotalEl = document.getElementById('qw-subtotal');
  var discountEl = document.getElementById('qw-discount-shown');
  var totalEl = document.getElementById('qw-total');
  var messageEl = document.getElementById('qw-discount-msg');
  var SYMBOL = <?= json_encode($qwSymbol); ?>;
  var DECIMALS = <?= max(0, min(4, $qwDecimals)); ?>;
  var BASE = <?= json_encode(rtrim(base_url(), '/') . '/'); ?>;
  var CSRF_NAME = <?= json_encode($this->security->get_csrf_token_name()); ?>;
  var CSRF_HASH = <?= json_encode($this->security->get_csrf_hash()); ?>;
  var approved = null; // {amount} once a manager approved this exact discount
  var sending = false;
  var buttons = Array.prototype.map.call(form.querySelectorAll('button[type="submit"]'), function(button){
    return { el: button, html: button.innerHTML };
  });

  function round2(value){ return Math.round(value * 100) / 100; }
  function money(value){
    var text = Number(value || 0).toLocaleString('en-US', { minimumFractionDigits: DECIMALS, maximumFractionDigits: DECIMALS });
    return SYMBOL ? SYMBOL + ' ' + text : text;
  }
  function discountValue(){
    var n = parseFloat(String(input.value || '').replace(/[^0-9.]/g, ''));
    return isFinite(n) && n > 0 ? round2(n) : 0;
  }
  function subtotalValue(){
    var total = 0;
    var selects = items.querySelectorAll('select[name="product_id[]"]');
    var quantities = items.querySelectorAll('input[name="qty[]"]');
    Array.prototype.forEach.call(selects, function(select, index){
      var option = select.options[select.selectedIndex];
      if(!select.value || !option) return;
      var price = parseFloat(option.getAttribute('data-unit-price')) || 0;
      var qty = parseInt((quantities[index] || {}).value, 10) || 0;
      if(qty > 0) total += round2(price * qty);
    });
    return round2(total);
  }
  function notify(text){
    if(window.mpAlert) window.mpAlert(text, 'warning');
    else if(window.mpPrompt) window.mpPrompt({ title: 'Check the discount', message: text, okText: 'OK', confirm: true });
    else alert(text);
  }
  function restoreButtons(){
    buttons.forEach(function(button){ button.el.disabled = false; button.el.innerHTML = button.html; });
  }
  function refresh(){
    var subtotal = subtotalValue(), discount = discountValue();
    var tooBig = discount > 0 && discount >= subtotal;
    subtotalEl.textContent = money(subtotal);
    discountEl.textContent = discount > 0 ? '− ' + money(discount) : money(0);
    totalEl.textContent = money(Math.max(0, round2(subtotal - discount)));
    messageEl.textContent = tooBig
      ? (subtotal > 0 ? 'The discount must be less than the subtotal of ' + money(subtotal) + '.' : 'Choose the products first, then enter the discount.')
      : '';
    messageEl.style.display = tooBig ? 'block' : 'none';
    // An approval covers one amount only: changing the discount needs a new one.
    if(approved && Math.abs(approved.amount - discount) >= 0.005){ approved = null; approvalField.value = ''; }
    return { subtotal: subtotal, discount: discount, tooBig: tooBig };
  }
  function post(url, data){
    var body = new URLSearchParams();
    Object.keys(data).forEach(function(key){ body.append(key, data[key]); });
    body.append(CSRF_NAME, CSRF_HASH);
    return fetch(BASE + url, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
      body: body
    }).then(function(response){ return response.json(); });
  }
  function askApproval(discount, subtotal, done){
    var pct = subtotal > 0 ? round2(discount / subtotal * 100) : 100;
    post('approvals/check_ajax', { type: 'discount', context: JSON.stringify({ amount: discount, percentage: pct }) })
      .then(function(check){
        if(!check || !check.required){ approved = { amount: discount }; done(true); return; }
        if(!window.mpPrompt){ notify('A manager must approve this discount.'); done(false); return; }
        window.mpPrompt({
          title: 'Manager approval',
          message: 'A discount of ' + money(discount) + ' (' + pct + '% of the order) is over this store\'s limit. A manager must approve it.',
          placeholder: 'Manager PIN or password', secret: true, okText: 'Approve'
        }).then(function(pin){
          if(pin === null || !String(pin).trim()){ done(false); return; }
          post('approvals/validate', { log_id: check.log_id, input: String(pin).trim() }).then(function(result){
            if(result && result.success){
              approved = { amount: discount };
              approvalField.value = check.log_id;
              done(true);
            } else {
              notify((result && result.message) || 'The manager PIN was not accepted.');
              done(false);
            }
          }).catch(function(){ notify('Could not check the manager PIN. Please try again.'); done(false); });
        });
      })
      .catch(function(){ notify('Could not reach the approval check. Refresh the page and try again.'); done(false); });
  }

  input.addEventListener('input', refresh);
  input.addEventListener('blur', function(){ var d = discountValue(); input.value = d > 0 ? d.toFixed(2) : ''; refresh(); });
  items.addEventListener('input', refresh);
  items.addEventListener('change', refresh);
  // Rows are added and removed by the page: keep the summary in step.
  if(window.MutationObserver) new MutationObserver(refresh).observe(items, { childList: true });

  form.addEventListener('submit', function(event){
    if(sending || event.defaultPrevented) return;
    var state = refresh();
    if(state.tooBig){
      event.preventDefault(); restoreButtons(); notify(messageEl.textContent); input.focus(); return;
    }
    if(state.discount <= 0 || approved) return;
    event.preventDefault();
    askApproval(state.discount, state.subtotal, function(ok){
      if(ok){ sending = true; form.submit(); }
      else restoreButtons();
    });
  });
  refresh();
})();
</script>
