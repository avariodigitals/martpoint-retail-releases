<?php $bm_invoice_register=(mp_get_store_profile()['industry_type'] ?? '')==='building_materials'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
<?php $this->load->view('comman/app_icons'); ?>
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <title><?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint'); ?> — <?= $bm_invoice_register?'Invoice register':'Sales List'; ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css">
  <style>
    :root { --mp-primary: #0057FF; --mp-primary-dark: #0044CC; --mp-bg: #F1F5F9; --mp-surface: #FFFFFF; --mp-text: #0F172A; --mp-muted: #64748B; --mp-border: #E2E8F0; --mp-success: #10B981; --mp-danger: #EF4444; --mp-warning: #F59E0B; --mp-info: #3B82F6; --safe-bottom: env(safe-area-inset-bottom, 0px); }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; background: var(--mp-bg); color: var(--mp-text); height: 100%; overscroll-behavior: none; }
    #app { max-width: 430px; margin: 0 auto; background: var(--mp-surface); min-height: 100vh; position: relative; }
    .screen { padding: 12px 12px 100px; }
    .topbar { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; padding-top: 8px; }
    .topbar .back { color: var(--mp-primary); font-size: 20px; text-decoration: none; }
    .topbar h1 { font-size: 20px; font-weight: 700; margin: 0;}
    .topbar .add { background: var(--mp-primary); color: #fff; width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; text-decoration: none; font-size: 16px; }
    .search-bar { display: flex; gap: 8px; margin-bottom: 12px; }
    .search-bar input { flex: 1; padding: 12px 14px; border: 1px solid var(--mp-border); border-radius: 12px; font-size: 15px; background: #fff; }
    .sale-card { background: #fff; border-radius: 14px; padding: 14px; margin-bottom: 12px; border: 1px solid var(--mp-border); }
    .sale-title { font-size: 15px; font-weight: 700; margin-bottom: 4px; }
    .sale-meta { font-size: 13px; color: var(--mp-muted); margin: 3px 0; }
    .sale-meta i { margin-right: 4px; color: var(--mp-primary); width: 16px; }
    .sale-address { overflow-wrap: anywhere; }
    .sale-actions { display: flex; gap: 8px; margin-top: 12px; }
    .cancel-sale-form { display: grid; grid-template-columns: minmax(0,1fr) auto; gap: 8px; margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--mp-border); }
    .cancel-sale-form input { min-width: 0; padding: 10px 12px; border: 1px solid var(--mp-border); border-radius: 10px; font-size: 13px; }
    .cancel-sale-form button { padding: 9px 12px; border: 1px solid #fecaca; border-radius: 10px; background: #fff; color: #b91c1c; font-weight: 700; }
    .action { flex: 1; text-align: center; padding: 9px 0; border-radius: 10px; font-size: 12px; font-weight: 600; text-decoration: none; color: #fff; }
    .action.view { background: #E0E7FF; color: var(--mp-primary); }
    .action.print { background: #FEF3C7; color: #B45309; }
    .empty-state { text-align: center; padding: 32px; color: var(--mp-muted); }
    .badge { display: inline-block; font-size: 11px; font-weight: 600; padding: 3px 8px; border-radius: 20px; }
    .badge.paid { background: #D1FAE5; color: #065F46; }
    .badge.unpaid { background: #FEE2E2; color: #B91C1B; }
    .badge.partial { background: #FEF3C7; color: #B45309; }
    .badge.partially-paid { background: #FEF3C7; color: #B45309; }
    .badge.failed { background: #FEE2E2; color: #B91C1B; }
    .badge.refunded { background: #E0E7FF; color: #3730A3; }
    .badge.cancelled { background: #E2E8F0; color: #475569; }
    .badge.order-status { background: #DBEAFE; color: #1D4ED8; }
    .row-between { display: flex; justify-content: space-between; align-items: flex-start; }
    .bottom-nav { position: fixed; bottom: 0; left: 50%; transform: translateX(-50%); width: 100%; max-width: 430px; background: #fff; border-top: 1px solid var(--mp-border); display: flex; justify-content: space-around; padding: 8px 0 calc(8px + var(--safe-bottom)); z-index: 1000; }
    .nav-item { display: flex; flex-direction: column; align-items: center; gap: 3px; padding: 6px 14px; border: none; background: transparent; color: var(--mp-muted); font-size: 10px; font-weight: 500; text-decoration: none; }
    .nav-item .icon { font-size: 20px; }
    .nav-item.active { color: var(--mp-primary); }
    @media (min-width: 600px) { #app { max-width: 100%; margin: 0; } .bottom-nav { max-width: 100%; left: 0; right: 0; transform: none; } .screen { padding: 16px 16px 100px; } }
    @media (min-width: 1024px) { .screen { padding: 24px 48px 120px; } }
    .topbar .topbar-titles { flex: 1; min-width: 0; }
    .topbar .store-name { font-size: 11px; color: var(--mp-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 2px; }
    .filter-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-bottom: 12px; }
    .filter-group { display: flex; flex-direction: column; gap: 4px; }
    .filter-group label { font-size: 12px; color: var(--mp-muted); font-weight: 600; }
    .mp-select { display: none; }
    .mp-select-wrap { position: relative; }
    .mp-select-trigger {
      display: flex; align-items: center; justify-content: space-between;
      padding: 12px 14px; border: 1px solid var(--mp-border); border-radius: 12px;
      background: #fff; font-size: 15px; cursor: pointer;
    }
    .mp-select-options {
      display: none; position: absolute; top: 100%; left: 0; right: 0; z-index: 200;
      background: #fff; border: 1px solid var(--mp-border); border-radius: 12px;
      max-height: 220px; overflow-y: auto; margin-top: 4px; box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .mp-select-options.open { display: block; }
    .mp-option { padding: 12px 14px; border-bottom: 1px solid var(--mp-border); cursor: pointer; font-size: 14px; }
    .mp-option:last-child { border-bottom: none; }
    .mp-option.active { background: #E0E7FF; color: var(--mp-primary); font-weight: 600; }
  </style>
<?php $this->load->view('mobile/building_commercial_style'); ?>
</head>
<body>
  <?php $is_cashier = (strpos(strtolower($this->session->userdata('role_name') ?: ''), 'cashier') !== false); ?>
  <?php $cashier_reprint_enabled = $is_cashier && !empty($pos_receipt_reprint); ?>
  <div id="app">
    <section class="screen">
      <div class="topbar">
        <a href="<?= base_url('mobile/more'); ?>" class="back"><i class="fa fa-chevron-left"></i></a>
        <div class="topbar-titles">
          <div class="store-name"><?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint'); ?></div>
          <h1><?= $bm_invoice_register?'Invoice register':'Sales List'; ?></h1>
        </div>
        <?php if(permissions('sales_add')): ?>
          <a href="<?= base_url($bm_invoice_register?'sales/add?mobile=1':'mobile/sale'); ?>" class="add" aria-label="Create invoice"><i class="fa fa-plus"></i></a>
        <?php endif; ?>
      </div>

      <div class="search-bar">
        <input type="text" id="saleSearch" placeholder="Search code, customer or reference..." oninput="filterSales()">
      </div>

      <div class="filter-row">
        <div class="filter-group">
          <label for="customerFilter">Customer</label>
          <select class="mp-select" id="customerFilter" onchange="filterSales()">
            <option value="">All Customers</option>
            <?= $customers; ?>
          </select>
        </div>
        <div class="filter-group">
          <label for="orderStatusFilter">Order status</label>
          <select class="mp-select" id="orderStatusFilter" onchange="filterSales()">
            <option value="">All order statuses</option>
            <?php foreach($order_statuses as $s): ?>
              <option value="<?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $s)), ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-group">
          <label for="paymentStatusFilter">Payment status</label>
          <select class="mp-select" id="paymentStatusFilter" onchange="filterSales()">
            <option value="">All payment statuses</option>
            <?php foreach($statuses as $s): ?>
              <option value="<?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $s)), ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div id="saleList">
        <?php if(!empty($records)): ?>
          <?php foreach($records as $r):
            $is_online_order = !empty($r->linked_online_order_id);
            $online_status = strtolower(trim((string)($r->online_order_status ?? '')));
            $address_text = trim((string)($r->online_customer_address ?? ''));
            $address_label = 'Address';
            if($address_text !== ''){
              $address_label = 'Shipping';
            } else {
              $address_text = trim((string)($r->sale_shipping_address ?? ''));
              $address_city = trim((string)($r->sale_shipping_city ?? ''));
              $address_postcode = trim((string)($r->sale_shipping_postcode ?? ''));
              if($address_text !== '') $address_label = 'Shipping';
              if($address_city !== '' || $address_postcode !== '') $address_text .= ($address_text !== '' ? "\n" : '') . trim($address_city . ' ' . $address_postcode);
            }
            if($address_text === ''){
              $address_text = trim((string)($r->customer_address ?? ''));
              $customer_city = trim((string)($r->customer_city ?? ''));
              $customer_postcode = trim((string)($r->customer_postcode ?? ''));
              if($customer_city !== '' || $customer_postcode !== '') $address_text .= ($address_text !== '' ? "\n" : '') . trim($customer_city . ' ' . $customer_postcode);
            }
            $payment_status = strtolower(trim((string)($r->online_payment_status ?? '')));
            if($payment_status === '') $payment_status = strtolower(trim((string)($r->payment_status ?? 'unpaid')));
            $sale_state = trim((string)($r->sales_status ?? ''));
            $isVoided = $sale_state === 'Cancelled' || !empty($r->cancelled_at) || strtolower((string)($r->invoice_status ?? '')) === 'void';
            if($isVoided) $payment_status = 'cancelled';
            $payment_label = $isVoided ? 'Voided' : ucwords(str_replace('_', ' ', $payment_status));
            $payment_map = ['paid' => 'paid', 'partial' => 'partial', 'partially_paid' => 'partially-paid', 'unpaid' => 'unpaid', 'failed' => 'failed', 'refunded' => 'refunded', 'cancelled' => 'cancelled'];
            $payment_class = $payment_map[$payment_status] ?? 'unpaid';
            $due = $isVoided ? 0 : (float)$r->grand_total - (float)$r->paid_amount;
            $document_label = $isVoided ? 'Voided' : ($sale_state === 'Opening' ? 'Opening Balance'
              : ($sale_state !== '' && $sale_state !== 'Final' ? ucfirst($sale_state)
              : (strtolower((string)($r->invoice_status ?? '')) === 'sent' ? 'Sent' : 'Issued')));
          ?>
            <div class="sale-card" data-search="<?= htmlspecialchars(strtolower(($r->sales_code ?? '').' '.($r->customer_name ?? '').' '.($r->reference_no ?? '')), ENT_QUOTES, 'UTF-8'); ?>" data-customer="<?= (int)($r->customer_id ?? 0); ?>" data-order-status="<?= htmlspecialchars($is_online_order ? $online_status : '', ENT_QUOTES, 'UTF-8'); ?>" data-payment-status="<?= htmlspecialchars($payment_status, ENT_QUOTES, 'UTF-8'); ?>">
              <div class="row-between">
                <div>
                  <div class="sale-title"><?= $r->sales_code; ?></div>
                  <div class="sale-meta">Document: <?= htmlspecialchars($document_label, ENT_QUOTES, 'UTF-8'); ?></div>
                  <?php if($is_online_order): ?>
                    <div class="badge order-status" style="margin:2px 0 4px;">Order: <?= htmlspecialchars($online_status !== '' ? ucwords(str_replace('_', ' ', $online_status)) : '—', ENT_QUOTES, 'UTF-8'); ?></div>
                  <?php endif; ?>
                  <div class="sale-meta"><i class="fa fa-user"></i> <?= $r->customer_name ?: 'Walk-in'; ?></div>
                  <?php if($address_text !== ''): ?><div class="sale-meta sale-address"><i class="fa fa-map-marker"></i> <?= htmlspecialchars($address_label, ENT_QUOTES, 'UTF-8'); ?>: <?= nl2br(htmlspecialchars($address_text, ENT_QUOTES, 'UTF-8')); ?></div><?php endif; ?>
                  <div class="sale-meta"><i class="fa fa-calendar"></i> <?= show_date($r->sales_date); ?></div>
                  <?php if(!empty($r->reference_no)): ?>
                    <div class="sale-meta"><i class="fa fa-hashtag"></i> <?= $r->reference_no; ?></div>
                  <?php endif; ?>
                </div>
                <div style="text-align:right;">
                  <div class="badge <?= $payment_class; ?>" style="margin-bottom:4px;">Payment: <?= htmlspecialchars($payment_label, ENT_QUOTES, 'UTF-8'); ?></div>
                  <?php if($due > 0 && ($r->sales_status ?? '')!=='Draft'): ?>
                    <div class="sale-meta" style="color:var(--mp-danger); font-weight:600;">Due: <?= store_number_format($due); ?></div>
                  <?php endif; ?>
                </div>
              </div>
              <div class="sale-meta" style="margin-top:8px; font-weight:600; color:var(--mp-text);">
                <i class="fa fa-money"></i> Total: <?= store_number_format($r->grand_total); ?> &nbsp;|&nbsp; Paid: <?= store_number_format($r->paid_amount); ?>
              </div>
              <div class="sale-actions">
                <a href="<?= base_url('mobile/sales_invoice/'.$r->id); ?>" class="action view"><i class="fa fa-eye"></i> View</a>
                <?php if(!$is_cashier): ?>
                <a href="<?= base_url('sales/print_invoice/'.$r->id); ?>" target="_blank" class="action print"><i class="fa fa-print"></i> Print</a>
                <?php elseif($cashier_reprint_enabled): ?>
                <a href="<?= base_url('sales/print_invoice_pos/'.(int)$r->id.'?reprint=1'); ?>" target="_blank" rel="noopener" class="action print"><i class="fa fa-print"></i> Reprint invoice</a>
                <?php endif; ?>
              </div>
              <?php if(!empty($can_cancel_sales) && $sale_state==='Final' && strtolower((string)($r->payment_status ?? ''))==='unpaid' && (float)($r->paid_amount ?? 0)<=0): ?>
                <form class="cancel-sale-form" method="post" action="<?= base_url('sales/cancel_invoice/'.(int)$r->id); ?>" onsubmit="return confirmMobileSaleCancellation(this);">
                  <input type="hidden" name="<?= htmlspecialchars($this->security->get_csrf_token_name(), ENT_QUOTES, 'UTF-8'); ?>" value="<?= htmlspecialchars($this->security->get_csrf_hash(), ENT_QUOTES, 'UTF-8'); ?>">
                  <input type="hidden" name="return_to" value="mobile">
                  <input type="text" name="reason" maxlength="255" required placeholder="Reason for cancelling this unpaid invoice" aria-label="Cancellation reason">
                  <button type="submit"><i class="fa fa-ban"></i> Cancel invoice</button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="empty-state">
            <i class="fa fa-file-text-o" style="font-size:48px; margin-bottom:12px;"></i>
            <div>No sales found.</div>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </div>

  <?php $this->load->view('mobile/bottom_nav', ['active' => $is_cashier ? 'sales_list' : 'more']); ?>
  <?php $this->load->view('mobile/mp_alert'); ?>
  <?php $this->load->view('mobile/chat'); ?>

  <script>
    function confirmMobileSaleCancellation(form){
      var reason = form.querySelector('[name="reason"]').value.trim();
      if(!reason){ window.alert('Enter a reason for cancelling this unpaid invoice.'); return false; }
      return window.confirm('Cancel this unpaid invoice and remove it from the customer balance?');
    }
    function filterSales(){
      var q = document.getElementById('saleSearch').value.toLowerCase();
      var customer = document.getElementById('customerFilter').value;
      var orderStatus = document.getElementById('orderStatusFilter').value;
      var paymentStatus = document.getElementById('paymentStatusFilter').value;
      document.querySelectorAll('.sale-card').forEach(function(card){
        var matchesSearch = (card.getAttribute('data-search') || '').indexOf(q) >= 0;
        var matchesCustomer = !customer || (card.getAttribute('data-customer') || '') === customer;
        var matchesOrderStatus = !orderStatus || (card.getAttribute('data-order-status') || '') === orderStatus;
        var matchesPaymentStatus = !paymentStatus || (card.getAttribute('data-payment-status') || '') === paymentStatus;
        card.style.display = (matchesSearch && matchesCustomer && matchesOrderStatus && matchesPaymentStatus) ? '' : 'none';
      });
    }

    document.querySelectorAll('select.mp-select').forEach(function(sel){
      var wrap = document.createElement('div'); wrap.className = 'mp-select-wrap';
      sel.parentNode.insertBefore(wrap, sel);
      wrap.appendChild(sel);
      var trigger = document.createElement('div'); trigger.className = 'mp-select-trigger';
      var opts = document.createElement('div'); opts.className = 'mp-select-options';
      var label = document.createElement('span');
      var icon = document.createElement('i'); icon.className = 'fa fa-chevron-down'; icon.style.fontSize = '12px';
      trigger.appendChild(label); trigger.appendChild(icon);
      wrap.appendChild(trigger); wrap.appendChild(opts);
      function setLabel(){
        var txt = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : 'Select';
        label.textContent = txt;
      }
      Array.from(sel.options).forEach(function(opt, idx){
        var d = document.createElement('div'); d.className = 'mp-option'; d.textContent = opt.text;
        if(idx === sel.selectedIndex) d.classList.add('active');
        d.addEventListener('click', function(e){
          e.stopPropagation();
          sel.selectedIndex = idx;
          setLabel();
          opts.querySelectorAll('.mp-option').forEach(function(o){ o.classList.remove('active'); });
          d.classList.add('active');
          opts.classList.remove('open');
          sel.dispatchEvent(new Event('change'));
        });
        opts.appendChild(d);
      });
      setLabel();
      trigger.addEventListener('click', function(e){
        e.stopPropagation();
        document.querySelectorAll('.mp-select-options.open').forEach(function(o){ if(o !== opts) o.classList.remove('open'); });
        opts.classList.toggle('open');
      });
    });
    document.addEventListener('click', function(){ document.querySelectorAll('.mp-select-options.open').forEach(function(o){ o.classList.remove('open'); }); });
  </script>
</body>
</html>
