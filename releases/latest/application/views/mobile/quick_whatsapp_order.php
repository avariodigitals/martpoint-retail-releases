<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<?php $this->load->view('comman/app_icons'); ?>
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title><?= htmlspecialchars(($store_name ?: 'MartPoint') . ' — Create WhatsApp Order'); ?></title>
<link rel="stylesheet" href="<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css">
<style>
:root{--p:#0057ff;--bg:#f1f5f9;--ink:#0f172a;--muted:#64748b;--line:#dbe3ee;--danger:#b42318}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:15px system-ui,-apple-system,sans-serif}
.screen{max-width:680px;margin:auto;min-height:100vh;padding:calc(12px + env(safe-area-inset-top,0px)) 14px calc(135px + env(safe-area-inset-bottom,0px))}
.topbar{display:flex;gap:12px;align-items:center;margin:4px 0 18px}.back{font-size:20px;color:var(--p);text-decoration:none;width:40px;height:40px;display:grid;place-items:center;border-radius:12px;background:#fff}.titles{min-width:0}.store{font-size:11px;letter-spacing:.04em;text-transform:uppercase;color:var(--muted);font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.topbar h1{font-size:21px;margin:2px 0}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px;margin-bottom:12px}.card h2{font-size:17px;margin:0 0 12px}.field{margin:12px 0}.field label{display:block;font-size:13px;font-weight:700;margin-bottom:6px}.field input,.field textarea{width:100%;min-height:46px;border:1px solid var(--line);border-radius:11px;padding:11px 12px;font:inherit;background:#fff;color:var(--ink)}.field textarea{min-height:72px;resize:vertical}
.customer-lookup{position:relative}.customer-results{display:none;position:relative;margin-top:6px;max-height:250px;overflow-y:auto;overscroll-behavior:contain;border:1px solid var(--line);border-radius:12px;background:#fff;box-shadow:0 8px 20px rgba(15,23,42,.08);z-index:4}.customer-lookup.open .customer-results{display:block}.customer-option{display:block;width:100%;padding:12px;border:0;border-bottom:1px solid #edf1f6;background:#fff;color:var(--ink);text-align:left;font:inherit}.customer-option:last-child{border-bottom:0}.customer-option:active{background:#eff6ff}.customer-option strong,.customer-option small{display:block}.customer-option small{margin-top:3px;color:var(--muted);font-size:12px;line-height:1.4}.lookup-help{font-size:12px;color:var(--muted);line-height:1.45;margin:6px 0 0}
.quick-wa-item{padding:12px;border:1px solid var(--line);border-radius:14px;background:#fbfdff;margin:10px 0 12px}.product-search-wrap{position:relative}.product-search{padding-left:40px!important}.product-search-icon{position:absolute;left:14px;top:15px;color:#64748b;pointer-events:none}.product-results{display:none;position:relative;margin-top:5px;border:1px solid var(--line);border-radius:12px;background:#fff;max-height:230px;overflow:auto;overscroll-behavior:contain;box-shadow:0 8px 20px rgba(15,23,42,.08);z-index:3}.product-search-wrap.open .product-results{display:block}.product-option{padding:12px;border-bottom:1px solid #edf1f6;cursor:pointer;line-height:1.35}.product-option:last-child{border-bottom:0}.product-option:active,.product-option[aria-selected="true"]{background:#eff6ff}.product-option-name{font-weight:700}.product-option-meta{display:block;color:var(--muted);font-size:12px;margin-top:3px}.selected-product{display:none;color:#1e40af;background:#eff6ff;border-radius:9px;padding:8px 10px;margin-top:7px;font-size:12px;line-height:1.4}.selected-product.show{display:block}.product-select{position:absolute!important;width:1px!important;height:1px!important;opacity:0!important;pointer-events:none!important}
.item-controls{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:end;margin-top:12px}.quantity-field{margin:0;min-width:0}.quantity-field input{min-height:46px}.remove-item{min-height:46px;min-width:94px;padding:0 14px;border:1px solid #f1c5c2;background:#fff;color:var(--danger);border-radius:11px;font:inherit;font-weight:700}.remove-item:disabled{opacity:.45;color:var(--muted);border-color:var(--line)}
.add-item{width:100%;min-height:48px;border:1px dashed #94a3b8;border-radius:12px;background:#fff;color:var(--ink);font:inherit;font-weight:700}.submit{width:100%;min-height:52px;border:0;border-radius:12px;background:#25d366;color:#fff;font-weight:750;font-size:16px}.note{font-size:12px;color:var(--muted);line-height:1.5;margin:12px 0 0}.alert{padding:12px;border-radius:12px;background:#fff7ed;color:#9a3412;margin-bottom:12px}.guide{background:#eff6ff;border-color:#bfdbfe}.guide ol{margin:0;padding-left:20px;color:var(--ink);line-height:1.65}
.qw-summary{margin-top:14px;border-top:1px solid var(--line);padding-top:12px}.qw-summary-row{display:flex;justify-content:space-between;gap:12px;padding:5px 0;color:var(--muted);font-size:14px}.qw-summary-row strong{color:var(--ink);font-variant-numeric:tabular-nums}.qw-summary-row.total{margin-top:6px;padding-top:10px;border-top:1px dashed var(--line);color:var(--ink);font-weight:750;font-size:17px}.qw-summary-row.discount strong{color:#047857}.discount-msg{margin:8px 0 0;padding:10px 12px;border-radius:10px;background:#fef3f2;color:var(--danger);font-size:13px;line-height:1.45}
.location-choice{display:flex;align-items:flex-start;gap:10px;padding:12px;border:1px solid var(--line);border-radius:12px;margin:9px 0;background:#fff}.location-choice input{margin:4px 0 0;accent-color:var(--p)}.location-choice strong,.location-choice small{display:block}.location-choice small{margin-top:3px;color:var(--muted);line-height:1.4}
</style>
</head>
<body>
<main class="screen">
  <header class="topbar"><a class="back" href="<?= base_url('mobile/online_store/orders'); ?>" aria-label="Back to orders"><i class="fa fa-chevron-left"></i></a><div class="titles"><div class="store"><?= htmlspecialchars($store_name ?: 'MartPoint'); ?></div><h1>Create WhatsApp Order</h1></div></header>
  <?php if($this->session->flashdata('error')): ?><div class="alert"><?= htmlspecialchars($this->session->flashdata('error')); ?></div><?php endif; ?>
  <section class="card guide"><h2><i class="fa fa-info-circle" aria-hidden="true"></i> Quick guide</h2><ol><li>Enter the customer's name, phone number and delivery note.</li><li>Search for each product and set its quantity. Add another row for every item.</li><li>Enter a discount if you agreed one with the customer. The total to pay updates as you type.</li><li>Review the order and tap <strong>Create order</strong>. Stock is reserved until the order is cancelled or fulfilled.</li><li>Open the order to record and confirm money received against the discounted total.</li></ol><p class="note">This is manual order entry. WhatsApp ordering does not need to be enabled in Online Store settings.</p></section>
  <form id="quick-wa-form" method="post" action="<?= base_url('online_store/quick_wa_save'); ?>" novalidate>
    <input type="hidden" name="screen" value="mobile"><input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
    <section class="card"><h2>Customer</h2>
      <input type="hidden" id="customer_id" name="customer_id" value="">
      <div class="field customer-lookup"><label for="saved_customer_search">Find saved customer by name or phone</label><input id="saved_customer_search" type="search" autocomplete="off" placeholder="Type a name or phone number" aria-controls="saved_customer_results"><div id="saved_customer_results" class="customer-results" role="listbox" aria-label="Saved customers"></div><p class="lookup-help">Choose a match to fill the saved name, phone and address. You can edit them for this order.</p></div>
      <div class="field"><label for="customer_name">Customer name</label><input id="customer_name" name="customer_name" autocomplete="name" maxlength="120" placeholder="Enter their name"></div>
      <div class="field"><label for="customer_phone">Phone / WhatsApp</label><input id="customer_phone" name="customer_phone" inputmode="tel" autocomplete="tel" maxlength="40" placeholder="e.g. 2348012345678"></div>
      <div class="field"><label for="customer_address">Address or delivery note</label><textarea id="customer_address" name="customer_address" maxlength="1000" placeholder="Optional"></textarea></div>
    </section>
    <section class="card"><h2>Fulfilment location</h2>
      <?php if(!empty($warehouse_options)): ?>
        <?php foreach($warehouse_options as $location): ?>
          <label class="location-choice"><input type="radio" name="warehouse_id" value="<?= (int)$location->id; ?>" <?= (int)$selected_warehouse_id === (int)$location->id ? 'checked' : ''; ?> required><span><strong><?= htmlspecialchars($location->warehouse_name); ?></strong><small>This is the location that will fulfil the order.</small></span></label>
        <?php endforeach; ?>
      <?php else: ?><p class="note">No eligible fulfilment location is assigned to your account. Ask a store manager to assign one before creating the order.</p><?php endif; ?>
    </section>
    <section class="card"><h2>Order items</h2>
      <div id="quick-wa-items">
        <div class="quick-wa-item">
          <div class="field"><label>Find a published product</label><div class="product-search-wrap"><i class="fa fa-search product-search-icon" aria-hidden="true"></i><input class="product-search" type="search" autocomplete="off" placeholder="Search by product name" aria-label="Search published products"><div class="product-results" role="listbox"></div></div>
            <select name="product_id[]" class="product-select" tabindex="-1" aria-hidden="true"><option value="">Choose a product</option><?php foreach($products as $p): ?><option value="<?= (int)$p->id; ?>" data-name="<?= htmlspecialchars($p->item_name, ENT_QUOTES, 'UTF-8'); ?>" data-unit-price="<?= htmlspecialchars(number_format((float)$p->quick_order_price, 4, '.', ''), ENT_QUOTES, 'UTF-8'); ?>" data-price="<?= htmlspecialchars(store_number_format($p->quick_order_price), ENT_QUOTES, 'UTF-8'); ?>" data-stock="<?= htmlspecialchars(number_format((float)$p->stock,0), ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($p->item_name); ?> · <?= store_number_format($p->quick_order_price); ?> · <?= number_format((float)$p->stock,0); ?> in stock</option><?php endforeach; ?></select>
            <div class="selected-product" aria-live="polite"></div>
          </div>
          <div class="item-controls"><div class="field quantity-field"><label>Quantity</label><input name="qty[]" type="number" min="1" step="1" value="1" inputmode="numeric"></div><button type="button" class="remove-item">Remove</button></div>
        </div>
      </div>
      <button type="button" id="add-item" class="add-item"><i class="fa fa-plus" aria-hidden="true"></i> Add another product</button>
      <p class="note">Prices use the current storefront price. Stock is reserved for this order and released if it is cancelled.</p>
    </section>
    <section class="card"><h2>Discount and total</h2>
      <div class="field"><label for="qw-discount">Discount (amount)</label><input id="qw-discount" name="discount" type="text" inputmode="decimal" autocomplete="off" maxlength="16" placeholder="0.00" aria-describedby="qw-discount-help"><p id="qw-discount-help" class="lookup-help">Optional. The amount taken off the whole order, for example 500. A large discount may need a manager's PIN.</p></div>
      <input type="hidden" id="qw-discount-approval" name="discount_approval_log" value="">
      <p id="qw-discount-msg" class="discount-msg" role="alert" style="display:none"></p>
      <div class="qw-summary" aria-live="polite"><div class="qw-summary-row"><span>Subtotal</span><strong id="qw-subtotal">0.00</strong></div><div class="qw-summary-row discount"><span>Discount</span><strong id="qw-discount-shown">0.00</strong></div><div class="qw-summary-row total"><span>Total to pay</span><strong id="qw-total">0.00</strong></div></div>
    </section>
    <button class="submit" type="submit"><i class="fa fa-whatsapp" aria-hidden="true"></i> Create order</button>
  </form>
</main>
<?php $this->load->view('mobile/bottom_nav',['active'=>'more']); ?>
<?php $this->load->view('mobile/mp_alert'); ?>
<?php $this->load->view('mobile/chat'); ?>
<script>
(function(){
  var rows=document.getElementById('quick-wa-items'), add=document.getElementById('add-item'), form=document.getElementById('quick-wa-form');
  var lookup=document.getElementById('saved_customer_search'), lookupWrap=document.querySelector('.customer-lookup'), customerResults=document.getElementById('saved_customer_results');
  var customerId=document.getElementById('customer_id'), customerName=document.getElementById('customer_name'), customerPhone=document.getElementById('customer_phone'), customerAddress=document.getElementById('customer_address');
  var lookupTimer=null, customerRequest=null;
  function closeCustomerResults(){lookupWrap.classList.remove('open');customerResults.innerHTML='';}
  function chooseCustomer(customer){customerId.value=customer.id;customerName.value=customer.name||'';customerPhone.value=customer.phone||'';customerAddress.value=customer.address||'';lookup.value=(customer.name||'Customer')+(customer.phone?' · '+customer.phone:'');closeCustomerResults();customerName.focus();}
  function showCustomerResults(customers){
    customerResults.innerHTML='';
    if(!customers.length){var none=document.createElement('div');none.className='customer-option';none.textContent='No saved customer found. Continue entering the details below.';customerResults.appendChild(none);lookupWrap.classList.add('open');return;}
    customers.forEach(function(customer){var option=document.createElement('button');option.type='button';option.className='customer-option';option.setAttribute('role','option');var name=document.createElement('strong');name.textContent=customer.name||'Unnamed customer';var detail=document.createElement('small');detail.textContent=[customer.phone,customer.code,customer.address].filter(Boolean).join(' · ');option.appendChild(name);option.appendChild(detail);option.addEventListener('click',function(){chooseCustomer(customer);});customerResults.appendChild(option);});lookupWrap.classList.add('open');
  }
  lookup.addEventListener('input',function(){clearTimeout(lookupTimer);customerId.value='';var query=lookup.value.trim();if(query.length<2){closeCustomerResults();return;}lookupTimer=setTimeout(function(){if(customerRequest)customerRequest.abort();customerRequest=new XMLHttpRequest();customerRequest.open('GET','<?= base_url('online_store/quick_wa_customer_search'); ?>?q='+encodeURIComponent(query),true);customerRequest.withCredentials=true;customerRequest.onload=function(){var data={};try{data=JSON.parse(customerRequest.responseText);}catch(e){}if(customerRequest.status>=200&&customerRequest.status<300&&data.status==='success')showCustomerResults(data.customers||[]);else showCustomerResults([]);};customerRequest.onerror=function(){showCustomerResults([]);};customerRequest.send();},220);});
  document.addEventListener('click',function(event){if(!lookupWrap.contains(event.target))closeCustomerResults();});
  function fillResults(row, query){
    var select=row.querySelector('.product-select'), wrap=row.querySelector('.product-search-wrap'), list=row.querySelector('.product-results'), selected=row.querySelector('.selected-product');
    list.innerHTML=''; var q=(query||'').trim().toLowerCase(), matches=0;
    Array.prototype.forEach.call(select.options,function(option){
      if(!option.value || (q && option.textContent.toLowerCase().indexOf(q)===-1)) return;
      matches++; var item=document.createElement('div'); item.className='product-option'; item.setAttribute('role','option'); item.setAttribute('aria-selected',select.value===option.value?'true':'false');
      var name=document.createElement('span'); name.className='product-option-name'; name.textContent=option.getAttribute('data-name')||option.textContent;
      var meta=document.createElement('span'); meta.className='product-option-meta'; meta.textContent='₦'+(option.getAttribute('data-price')||'')+' · '+(option.getAttribute('data-stock')||'0')+' in stock';
      item.appendChild(name); item.appendChild(meta); item.addEventListener('click',function(){select.value=option.value;select.dispatchEvent(new Event('change',{bubbles:true}));row.querySelector('.product-search').value=option.getAttribute('data-name')||'';selected.textContent='Selected: '+(option.getAttribute('data-name')||'')+' · ₦'+(option.getAttribute('data-price')||'')+' · '+(option.getAttribute('data-stock')||'0')+' in stock';selected.classList.add('show');wrap.classList.remove('open');}); list.appendChild(item);
    });
    if(!matches){var empty=document.createElement('div');empty.className='product-option product-option-meta';empty.textContent='No matching published products. Try another name.';list.appendChild(empty);}
  }
  function initRow(row){
    var search=row.querySelector('.product-search'),wrap=row.querySelector('.product-search-wrap'),select=row.querySelector('.product-select'),selected=row.querySelector('.selected-product');
    fillResults(row,'');
    search.addEventListener('focus',function(){fillResults(row,search.value);wrap.classList.add('open');});
    search.addEventListener('input',function(){fillResults(row,search.value);wrap.classList.add('open');select.value='';selected.classList.remove('show');});
    row.querySelector('.remove-item').addEventListener('click',function(){if(rows.querySelectorAll('.quick-wa-item').length>1){row.remove();updateRemove();}});
  }
  function updateRemove(){var all=rows.querySelectorAll('.quick-wa-item');all.forEach(function(row){row.querySelector('.remove-item').disabled=all.length===1;});}
  document.addEventListener('click',function(e){rows.querySelectorAll('.quick-wa-item').forEach(function(row){if(!row.querySelector('.product-search-wrap').contains(e.target))row.querySelector('.product-search-wrap').classList.remove('open');});});
  var first=rows.querySelector('.quick-wa-item');initRow(first);updateRemove();
  add.addEventListener('click',function(){var row=first.cloneNode(true);row.querySelector('.product-select').value='';row.querySelector('.product-search').value='';row.querySelector('.product-results').innerHTML='';row.querySelector('.selected-product').textContent='';row.querySelector('.selected-product').classList.remove('show');row.querySelector('input[name="qty[]"]').value='1';rows.appendChild(row);initRow(row);updateRemove();row.querySelector('.product-search').focus();});
  form.addEventListener('submit',function(e){
    var valid=true;rows.querySelectorAll('.quick-wa-item').forEach(function(row){var select=row.querySelector('.product-select'),qty=row.querySelector('input[name="qty[]"]');if(!select.value||parseInt(qty.value,10)<1){valid=false;if(!select.value)row.querySelector('.product-search').focus();else qty.focus();}});
    if(!valid){e.preventDefault();if(window.mpAlert)window.mpAlert('Choose a product and enter a quantity of at least 1 for every row.','warning');else alert('Choose a product and enter a quantity of at least 1 for every row.');return;}
    var submit=form.querySelector('.submit');submit.disabled=true;submit.textContent='Creating order…';
  });
})();
</script>
<?php $this->load->view('online_store/_quick_wa_discount'); ?>
</body>
</html>
