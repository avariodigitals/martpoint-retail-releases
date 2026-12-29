<?php $this->load->view('admin/desktop/_styles'); ?>
<?php $CI =& get_instance(); ?>
<style>
.os-form-grid .full { grid-column:1 / -1; }
.quick-wa-customer-lookup { position:relative; margin-bottom:16px; }
.quick-wa-customer-results { display:none; position:absolute; top:100%; left:0; right:0; max-height:280px; overflow:auto; background:#fff; border:1px solid var(--mp-border); border-radius:10px; box-shadow:0 10px 24px rgba(15,23,42,.12); z-index:30; }
.quick-wa-customer-results.open { display:block; }
.quick-wa-customer-option { display:block; width:100%; padding:12px 14px; border:0; border-bottom:1px solid var(--mp-border); background:#fff; color:var(--mp-ink); text-align:left; cursor:pointer; }
.quick-wa-customer-option:last-child { border-bottom:0; }
.quick-wa-customer-option:hover,.quick-wa-customer-option:focus { background:#eff6ff; }
.quick-wa-customer-option strong,.quick-wa-customer-option small { display:block; }
.quick-wa-customer-option small { margin-top:3px; color:var(--mp-muted); }
.quick-wa-locations { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:10px; }
.quick-wa-location { display:flex; align-items:flex-start; gap:9px; padding:12px; border:1px solid var(--mp-border); border-radius:10px; cursor:pointer; }
.quick-wa-location input { margin-top:3px; }
.quick-wa-location strong,.quick-wa-location small { display:block; }
.quick-wa-location small { margin-top:3px; color:var(--mp-muted); }
.qw-discount-grid { display:grid; grid-template-columns:minmax(220px,320px) minmax(260px,1fr); gap:24px; align-items:start; }
.qw-summary-row { display:flex; justify-content:space-between; gap:12px; padding:6px 0; color:var(--mp-muted); }
.qw-summary-row strong { color:var(--mp-ink); font-variant-numeric:tabular-nums; }
.qw-summary-row.discount strong { color:#047857; }
.qw-summary-row.total { margin-top:6px; padding-top:10px; border-top:1px dashed var(--mp-border); color:var(--mp-ink); font-weight:700; font-size:16px; }
.qw-discount-msg { margin:10px 0 0; padding:10px 12px; border-radius:8px; background:#FEF3F2; color:#B42318; font-weight:600; }
@media (max-width:800px){ .qw-discount-grid { grid-template-columns:1fr; } }
</style>

<div class="mp-page-head">
  <div>
    <h2><?= htmlspecialchars($page_title); ?></h2>
    <div class="mp-page-sub">Create an order from a direct WhatsApp chat. Stock is deducted when you mark it paid.</div>
  </div>
</div>

<?php if($this->session->flashdata('error')): ?>
<div class="mp-card-form" style="margin-bottom:20px; border-left:4px solid #DC2626;">
  <div class="mp-card-body" style="padding:16px 20px; color:#DC2626; font-weight:600;">
    <?= htmlspecialchars($this->session->flashdata('error')); ?>
  </div>
</div>
<?php endif; ?>

<?php if($this->session->flashdata('success')): ?>
<div class="mp-card-form" style="margin-bottom:20px; border-left:4px solid #10B981;">
  <div class="mp-card-body" style="padding:16px 20px; color:#10B981; font-weight:600;">
    <?= htmlspecialchars($this->session->flashdata('success')); ?>
  </div>
</div>
<?php endif; ?>

<form id="quick-wa-form" action="<?= base_url('online_store/quick_wa_save'); ?>" method="post">
  <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">

  <div class="mp-card-form">
    <div class="mp-card-head"><h3><i class="fa fa-user"></i> Customer Details</h3></div>
    <div class="mp-card-body">
      <input type="hidden" id="customer_id" name="customer_id" value="">
      <div class="mp-form-group quick-wa-customer-lookup">
        <label for="saved_customer_search">Find saved customer by name or phone</label>
        <input type="search" class="mp-form-control" id="saved_customer_search" autocomplete="off" placeholder="Start typing a customer name or phone number">
        <div id="saved_customer_results" class="quick-wa-customer-results" role="listbox" aria-label="Saved customers"></div>
        <small class="mp-page-sub">Choose a match to fill their name, phone and saved address. You can still edit the details for this order.</small>
      </div>
      <div class="os-form-grid">
        <div class="mp-form-group">
          <label for="customer_name">Customer Name</label>
          <input type="text" class="mp-form-control" id="customer_name" name="customer_name" placeholder="e.g. Chinedu" value="<?= htmlspecialchars($this->input->post('customer_name') ?? ''); ?>">
        </div>
        <div class="mp-form-group">
          <label for="customer_phone">Customer Phone</label>
          <input type="text" class="mp-form-control" id="customer_phone" name="customer_phone" placeholder="e.g. 2348012345678" value="<?= htmlspecialchars($this->input->post('customer_phone') ?? ''); ?>">
        </div>
        <div class="mp-form-group full">
          <label for="customer_address">Address / Note</label>
          <textarea class="mp-form-control" id="customer_address" name="customer_address" rows="2"><?= htmlspecialchars($this->input->post('customer_address') ?? ''); ?></textarea>
        </div>
      </div>
    </div>
  </div>

  <div class="mp-card-form" style="margin-top:20px!important;">
    <div class="mp-card-head"><h3><i class="fa fa-map-marker"></i> Fulfilment Location</h3></div>
    <div class="mp-card-body">
      <?php if(!empty($warehouse_options)): ?>
        <div class="quick-wa-locations">
          <?php foreach($warehouse_options as $location): ?>
            <label class="quick-wa-location">
              <input type="radio" name="warehouse_id" value="<?= (int)$location->id; ?>" <?= (int)$selected_warehouse_id === (int)$location->id ? 'checked' : ''; ?> required>
              <span><strong><?= htmlspecialchars($location->warehouse_name); ?></strong><small>Stock will be recorded at this location.</small></span>
            </label>
          <?php endforeach; ?>
        </div>
        <p class="mp-page-sub" style="margin:12px 0 0;">Choose the branch that will actually fulfil this order.</p>
      <?php else: ?>
        <div class="mp-page-sub">No eligible fulfilment location is assigned to your account. Ask a store manager to assign one before creating the order.</div>
      <?php endif; ?>
    </div>
  </div>

  <div class="mp-card-form" style="margin-top:20px!important;">
    <div class="mp-card-head"><h3><i class="fa fa-shopping-cart"></i> Order Items</h3></div>
    <div class="mp-card-body">
      <div id="quick-wa-items">
        <div class="quick-wa-item" style="display:grid;grid-template-columns:minmax(220px,1fr) 140px auto;gap:12px;align-items:end;margin-bottom:12px;">
          <div class="mp-form-group">
            <label>Product</label>
            <select class="mp-form-control" name="product_id[]" required>
              <option value="">— Select a product —</option>
              <?php foreach($products as $p): ?>
              <option value="<?= (int)$p->id; ?>" data-unit-price="<?= htmlspecialchars(number_format((float)($p->quick_order_price ?? $p->sales_price), 4, '.', ''), ENT_QUOTES, 'UTF-8'); ?>">
                <?= htmlspecialchars($p->item_name); ?> (<?= store_number_format($p->quick_order_price ?? $p->sales_price); ?>) — <?= (int)$p->stock; ?> in stock
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mp-form-group">
            <label>Quantity</label>
            <input type="number" class="mp-form-control" name="qty[]" value="1" min="1" required>
          </div>
          <button type="button" class="mp-qa-btn quick-wa-remove" style="border:1px solid var(--mp-border);background:var(--mp-surface);color:var(--mp-ink);">Remove</button>
        </div>
      </div>
      <button type="button" id="quick-wa-add" class="mp-qa-btn" style="border:1px solid var(--mp-border);background:var(--mp-surface);color:var(--mp-ink);"><i class="fa fa-plus"></i> Add another product</button>
      <p class="mp-page-sub" style="margin:12px 0 0;">Add every product and quantity from the customer's WhatsApp message.</p>
    </div>
  </div>

  <div class="mp-card-form" style="margin-top:20px!important;">
    <div class="mp-card-head"><h3><i class="fa fa-tag"></i> Discount and Total</h3></div>
    <div class="mp-card-body">
      <div class="qw-discount-grid">
        <div class="mp-form-group">
          <label for="qw-discount">Discount (amount)</label>
          <input type="text" class="mp-form-control" id="qw-discount" name="discount" inputmode="decimal" autocomplete="off" maxlength="16" placeholder="0.00" aria-describedby="qw-discount-help">
          <small id="qw-discount-help" class="mp-page-sub">Optional. The amount taken off the whole order. A large discount may need a manager's PIN. Payments are then recorded against the discounted total.</small>
          <input type="hidden" id="qw-discount-approval" name="discount_approval_log" value="">
          <p id="qw-discount-msg" class="qw-discount-msg" role="alert" style="display:none"></p>
        </div>
        <div aria-live="polite">
          <div class="qw-summary-row"><span>Subtotal</span><strong id="qw-subtotal">0.00</strong></div>
          <div class="qw-summary-row discount"><span>Discount</span><strong id="qw-discount-shown">0.00</strong></div>
          <div class="qw-summary-row total"><span>Total to pay</span><strong id="qw-total">0.00</strong></div>
        </div>
      </div>
    </div>
  </div>

  <div style="margin-top:20px; display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
    <button type="submit" class="mp-qa-btn" style="background:#25D366; color:#fff; border:none; font-weight:700;"><i class="fa fa-whatsapp"></i> Create WhatsApp Order</button>
    <a href="<?= base_url('online_store/orders'); ?>" class="mp-qa-btn" style="background:var(--mp-surface); color:var(--mp-ink); border:1px solid var(--mp-border);">Back to Orders</a>
  </div>
</form>
<script>
(function(){
  var lookup=document.getElementById('saved_customer_search'), results=document.getElementById('saved_customer_results');
  var customerId=document.getElementById('customer_id'), customerName=document.getElementById('customer_name'), customerPhone=document.getElementById('customer_phone'), customerAddress=document.getElementById('customer_address');
  var lookupTimer=null, request=null;
  function closeResults(){results.classList.remove('open');results.innerHTML='';}
  function chooseCustomer(customer){customerId.value=customer.id;customerName.value=customer.name||'';customerPhone.value=customer.phone||'';customerAddress.value=customer.address||'';lookup.value=(customer.name||'Customer')+(customer.phone?' · '+customer.phone:'');closeResults();customerName.focus();}
  function showResults(customers){
    results.innerHTML='';
    if(!customers.length){var empty=document.createElement('div');empty.className='quick-wa-customer-option';empty.textContent='No saved customer found. Continue entering the details below.';results.appendChild(empty);results.classList.add('open');return;}
    customers.forEach(function(customer){var option=document.createElement('button');option.type='button';option.className='quick-wa-customer-option';option.setAttribute('role','option');var name=document.createElement('strong');name.textContent=customer.name||'Unnamed customer';var detail=document.createElement('small');detail.textContent=[customer.phone,customer.code,customer.address].filter(Boolean).join(' · ');option.appendChild(name);option.appendChild(detail);option.addEventListener('click',function(){chooseCustomer(customer);});results.appendChild(option);});results.classList.add('open');
  }
  lookup.addEventListener('input',function(){clearTimeout(lookupTimer);customerId.value='';var query=lookup.value.trim();if(query.length<2){closeResults();return;}lookupTimer=setTimeout(function(){if(request)request.abort();request=new XMLHttpRequest();request.open('GET','<?= base_url('online_store/quick_wa_customer_search'); ?>?q='+encodeURIComponent(query),true);request.withCredentials=true;request.onload=function(){var data={};try{data=JSON.parse(request.responseText);}catch(e){}if(request.status>=200&&request.status<300&&data.status==='success')showResults(data.customers||[]);else showResults([]);};request.onerror=function(){showResults([]);};request.send();},220);});
  document.addEventListener('click',function(event){if(!event.target.closest('.quick-wa-customer-lookup'))closeResults();});
  var list=document.getElementById('quick-wa-items');
  var add=document.getElementById('quick-wa-add');
  function updateRemoveButtons(){var rows=list.querySelectorAll('.quick-wa-item');rows.forEach(function(row){row.querySelector('.quick-wa-remove').disabled=rows.length===1;});}
  add.addEventListener('click',function(){var row=list.querySelector('.quick-wa-item').cloneNode(true);row.querySelector('select').selectedIndex=0;row.querySelector('input').value='1';list.appendChild(row);updateRemoveButtons();});
  list.addEventListener('click',function(event){if(event.target.closest('.quick-wa-remove')){var rows=list.querySelectorAll('.quick-wa-item');if(rows.length>1)event.target.closest('.quick-wa-item').remove();updateRemoveButtons();}});
  updateRemoveButtons();
})();
</script>
<?php $this->load->view('online_store/_quick_wa_discount'); ?>
