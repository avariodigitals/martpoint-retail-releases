<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
<?php $this->load->view('comman/app_icons'); ?>
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <title><?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint'); ?> — <?= $page_title; ?></title>
  <link rel="stylesheet" href="<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css">
  <style>
    :root { --mp-primary: #0057FF; --mp-primary-dark: #0044CC; --mp-bg: #F1F5F9; --mp-surface: #FFFFFF; --mp-text: #0F172A; --mp-ink: #1E293B; --mp-muted: #64748B; --mp-border: #E2E8F0; --mp-success: #10B981; --mp-danger: #EF4444; --mp-warning: #F59E0B; --safe-bottom: env(safe-area-inset-bottom, 0px); }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: var(--mp-bg); color: var(--mp-text); height: 100%; overscroll-behavior: none; -webkit-tap-highlight-color: transparent; }
    #app { max-width: 430px; margin: 0 auto; background: var(--mp-surface); min-height: 100vh; position: relative; }
    .screen { padding: 12px 12px 100px; }
    .topbar { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; padding-top: 8px; }
    .topbar .back { color: var(--mp-primary); font-size: 20px; text-decoration: none; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 12px; background: var(--mp-bg); }
    .topbar .back:active { background: #E2E8F0; }
    .topbar h1 { font-size: 22px; font-weight: 700; margin: 0; }
    .topbar-titles { flex: 1; min-width: 0; }
    .store-name { font-size: 11px; color: var(--mp-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 2px; }
    .status-row { display: flex; gap: 8px; margin-bottom: 16px; }
    .status-pill { flex: 1; padding: 10px; border-radius: 12px; text-align: center; font-size: 13px; font-weight: 600; text-transform: capitalize; background: #fff; border: 1px solid var(--mp-border); }
    .order-status-pending { background: #FEF3C7; color: #92400E; }
    .order-status-paid { background: #D1FAE5; color: #065F46; }
    .order-status-processing { background: #DBEAFE; color: #1E40AF; }
    .order-status-ready { background: #E0E7FF; color: #3730A3; }
    .order-status-completed { background: #D1FAE5; color: #065F46; }
    .order-status-cancelled { background: #FEF2F2; color: #991B1B; }
    .payment-status-unpaid { background: #FEF3C7; color: #92400E; }
    .payment-status-paid { background: #D1FAE5; color: #065F46; }
    .payment-status-partially_paid { background: #DBEAFE; color: #1E40AF; }
    .payment-status-failed { background: #FEF2F2; color: #991B1B; }
    .payment-status-refunded { background: #F1F5F9; color: #475569; }
    .card { background: #fff; border-radius: 16px; border: 1px solid var(--mp-border); padding: 16px; margin-bottom: 16px; box-shadow: 0 1px 3px rgba(15,23,42,0.04); }
    .card-title { font-size: 15px; font-weight: 700; margin-bottom: 12px; color: var(--mp-ink); }
    .row-pair { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--mp-border); font-size: 14px; }
    .row-pair:last-child { border-bottom: none; }
    .row-pair .label { color: var(--mp-muted); }
    .row-pair .value { font-weight: 600; text-align: right; max-width: 60%; }
    .items-title { font-size: 15px; font-weight: 700; margin-bottom: 12px; }
    .item { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid var(--mp-border); font-size: 14px; }
    .item:last-child { border-bottom: none; }
    .item-info { flex: 1; }
    .item-name { font-weight: 600; }
    .item-meta { font-size: 12px; color: var(--mp-muted); margin-top: 2px; }
    .item-total { font-weight: 700; }
    .section-title { font-size: 13px; font-weight: 600; color: var(--mp-muted); margin: 16px 0 8px; text-transform: uppercase; }
    .actions { display: grid; grid-template-columns: repeat(auto-fit,minmax(112px,1fr)); gap: 9px; margin: 12px 0 4px; }
    .action-btn { min-height: 46px; padding: 10px 12px; border-radius: 13px; border: 1px solid var(--mp-border); background: #fff; color: var(--mp-ink); font: inherit; font-size: 13px; font-weight: 700; line-height: 1.2; cursor: pointer; touch-action: manipulation; }
    .action-btn:active { background: #F1F5F9; transform: translateY(1px); }
    .action-btn:disabled { opacity: .65; cursor: wait; }
    .actions .primary-action { border-color: #bfdbfe; background: #eff6ff; color: #1d4ed8; }
    .action-help { color: var(--mp-muted); font-size: 12px; line-height: 1.45; margin: -4px 0 8px; }
    .total-row { display: flex; justify-content: space-between; font-size: 16px; font-weight: 700; padding-top: 12px; border-top: 2px solid var(--mp-border); margin-top: 12px; }
    .money-line { padding: 10px 0; border-top: 1px solid var(--mp-border); }
    .money-line .row-pair { border-bottom: none; padding: 4px 0; }
    .money-line .actions { margin: 8px 0 0; }
    .money-meta { font-size: 12px; color: var(--mp-muted); }
    .money-note { font-style: italic; margin-top: 3px; }
    .money-entry { display:grid; gap:10px; margin-top:12px; }
    .money-entry input[type="text"], .money-entry input[type="number"] { width:100%; min-height:46px; padding:11px 12px; border:1px solid var(--mp-border); border-radius:12px; background:#fff; color:var(--mp-text); font:inherit; }
    .money-entry .money-amount { min-height:54px; font-size:18px; font-weight:600; }
    .money-entry .money-submit { width:100%; min-height:52px; font-size:15px; }
    .money-channels { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
    .money-channel { display:flex; align-items:center; gap:8px; min-height:44px; padding:9px 10px; border:1px solid var(--mp-border); border-radius:12px; font-size:13px; }
    .money-channel input { accent-color:var(--mp-primary); }
    .money-confirm { display:flex; align-items:flex-start; gap:9px; color:var(--mp-muted); font-size:13px; line-height:1.4; }
    .money-confirm input { margin-top:3px; accent-color:var(--mp-primary); }
    .money-intro { color:var(--mp-muted); font-size:13px; line-height:1.45; margin:12px 0 0; }
    .action-notice { display:none; margin:0 0 14px; padding:12px 14px; border:1px solid var(--mp-border); border-radius:12px; font-size:14px; font-weight:600; line-height:1.45; }
    .action-notice.show { display:block; }
    .action-notice.success { color:#065F46; background:#D1FAE5; border-color:#A7F3D0; }
    .action-notice.error { color:#991B1B; background:#FEF2F2; border-color:#FECACA; }
    .toast { position: fixed; top: 16px; left: 16px; right: 16px; padding: 14px; border-radius: 12px; text-align: center; color: #fff; font-weight: 600; z-index: 1000; display: none; }
    .toast.error { background: var(--mp-danger); }
    .toast.success { background: var(--mp-success); }
    @media (min-width: 600px) { #app { max-width: 100%; margin: 0; } .screen { padding: 16px 16px 120px; } }
  </style>
</head>
<body>
  <div id="toast" class="toast"></div>
  <div id="app">
    <section class="screen">
      <div class="topbar">
        <a href="<?= $back_url; ?>" class="back"><i class="fa fa-chevron-left"></i></a>
        <div class="topbar-titles">
          <div class="store-name"><?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint'); ?></div>
          <h1><?= $page_title; ?></h1>
        </div>
      </div>

      <div class="status-row">
        <div class="status-pill order-status-<?= $order->order_status; ?>"><?= ucfirst($order->order_status); ?></div>
        <div class="status-pill payment-status-<?= $order->payment_status; ?>"><?= ucfirst(str_replace('_',' ',$order->payment_status)); ?></div>
      </div>
      <div id="orderActionNotice" class="action-notice" role="status" aria-live="polite"></div>

      <?php $money = (isset($money_box) && is_array($money_box)) ? $money_box : null; ?>
      <?php if($money): ?>
      <div class="card">
        <div class="card-title">Money in</div>
        <div class="row-pair"><span class="label">Invoiced</span><span class="value"><?= store_number_format($money['due']); ?></span></div>
        <div class="row-pair"><span class="label">Confirmed</span><span class="value"><?= store_number_format($money['verified']); ?></span></div>
        <?php if($money['pending'] > 0): ?>
          <div class="row-pair"><span class="label">Waiting to confirm</span><span class="value"><?= store_number_format($money['pending']); ?></span></div>
        <?php endif; ?>
        <div class="row-pair"><span class="label">Still owing</span><span class="value"><?= $money['outstanding'] > 0 ? store_number_format($money['outstanding']) : 'Nothing'; ?></span></div>
        <?php foreach($money['lines'] as $mline): ?>
          <div class="money-line">
            <div class="row-pair"><span class="label"><?= htmlspecialchars($mline->channel_name); ?></span><span class="value"><?= store_number_format($mline->amount); ?></span></div>
            <div class="money-meta">
              <?php if((string)$mline->status === 'verified'): ?>
                Confirmed<?= $mline->person_name ? ' by ' . htmlspecialchars($mline->person_name) : ''; ?>
              <?php elseif((string)$mline->status === 'rejected'): ?>
                <span style="color:#B91C1C;">Dismissed<?= $mline->person_name ? ' by ' . htmlspecialchars($mline->person_name) : ''; ?></span>
              <?php else: ?>
                <span style="color:#92400E;">Not confirmed yet</span>
              <?php endif; ?>
              <?php if(!empty($mline->reference)): ?> &middot; ref <?= htmlspecialchars($mline->reference); ?><?php endif; ?>
              <?php if(!empty($mline->note)): ?><div class="money-note"><?= htmlspecialchars($mline->note); ?></div><?php endif; ?>
            </div>
            <?php if((string)$mline->status === 'pending' && $can_edit): ?>
              <div class="actions">
                <button type="button" class="action-btn primary-action" onclick="decideMoney(<?= (int)$mline->id; ?>,'verified',this)">Confirm money received</button>
                <button type="button" class="action-btn" onclick="decideMoney(<?= (int)$mline->id; ?>,'rejected',this)">Dismiss entry</button>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        <?php if($can_edit): ?>
          <?php if(!$money['covered'] && empty($online_payment_account_ready)): ?>
            <div class="money-intro" role="status" style="background:#FFFBEB;border:1px solid #FDE68A;color:#92400E;border-radius:10px;padding:12px;"><strong>Choose a receiving account first.</strong> Money recorded on an order cannot reach Sales or the Account Book until Online Store settings has an account for online order payments. <a href="<?= base_url('mobile/online_store/settings'); ?>" style="font-weight:700;">Open settings</a></div>
          <?php elseif(!$money['covered']): ?>
            <p class="money-intro">Enter the amount received. Bank transfers and card payments are confirmed only after you verify the money reached the account. Cash is recorded as received.</p>
            <form class="money-entry" id="moneyEntry" method="post" action="<?= base_url('online_store/mobile_order_action'); ?>">
              <input type="hidden" name="mobile_action" value="record_payment">
              <input type="hidden" name="order_id" value="<?= (int)$order->id; ?>">
              <input type="hidden" name="<?= htmlspecialchars($this->security->get_csrf_token_name(), ENT_QUOTES, 'UTF-8'); ?>" value="<?= htmlspecialchars($this->security->get_csrf_hash(), ENT_QUOTES, 'UTF-8'); ?>">
              <label class="action-help" for="moneyAmount">Amount received</label>
              <input class="money-amount" id="moneyAmount" name="amount" type="number" min="0.01" step="0.01" inputmode="decimal" placeholder="e.g. 3500" value="<?= $money['outstanding'] > 0 ? htmlspecialchars(rtrim(rtrim(number_format($money['outstanding'], 2, '.', ''), '0'), '.')) : ''; ?>" required>
              <div class="money-channels" role="group" aria-label="Payment method">
                <label class="money-channel"><input type="radio" name="channel" value="transfer" checked> Bank transfer</label>
                <label class="money-channel"><input type="radio" name="channel" value="cash"> Cash received</label>
                <label class="money-channel"><input type="radio" name="channel" value="card"> Card / gateway</label>
              </div>
              <label class="money-confirm"><input id="moneySeen" name="seen" value="1" type="checkbox"> <span>I have checked and confirmed the transfer or card payment is in the account.</span></label>
              <input id="moneyReference" name="reference" type="text" maxlength="120" placeholder="Payment reference (optional)">
              <input id="moneyNote" name="note" type="text" maxlength="255" placeholder="Note (optional)">
              <button type="submit" class="action-btn primary-action money-submit"><i class="fa fa-plus-circle" aria-hidden="true"></i> Record payment received</button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <?php if($can_edit): ?>
        <div class="card">
          <div class="card-title">Update Order Status</div>
          <form method="post" action="<?= base_url('online_store/mobile_order_action'); ?>">
          <input type="hidden" name="mobile_action" value="order_status">
          <input type="hidden" name="order_id" value="<?= (int)$order->id; ?>">
          <input type="hidden" name="<?= htmlspecialchars($this->security->get_csrf_token_name(), ENT_QUOTES, 'UTF-8'); ?>" value="<?= htmlspecialchars($this->security->get_csrf_hash(), ENT_QUOTES, 'UTF-8'); ?>">
          <div class="actions">
            <?php foreach(['pending','paid','processing','ready','completed','cancelled'] as $s): ?>
              <?php if($order->order_status !== $s): ?>
                <button type="submit" name="status" value="<?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); ?>" class="action-btn"><?= ucfirst($s); ?></button>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
          </form>
        </div>
        <div class="card">
          <div class="card-title">Update Payment Status</div>
          <form method="post" action="<?= base_url('online_store/mobile_order_action'); ?>">
          <input type="hidden" name="mobile_action" value="payment_status">
          <input type="hidden" name="order_id" value="<?= (int)$order->id; ?>">
          <input type="hidden" name="<?= htmlspecialchars($this->security->get_csrf_token_name(), ENT_QUOTES, 'UTF-8'); ?>" value="<?= htmlspecialchars($this->security->get_csrf_hash(), ENT_QUOTES, 'UTF-8'); ?>">
          <div class="actions">
            <?php foreach(['unpaid','paid','partially_paid','failed','refunded'] as $s): ?>
              <?php if($order->payment_status !== $s): ?>
                <button type="submit" name="status" value="<?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); ?>" class="action-btn"><?= ucfirst(str_replace('_',' ',$s)); ?></button>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
          </form>
        </div>
      <?php endif; ?>

      <?php
        $trail_rows = (isset($trail) && is_array($trail)) ? $trail : [];
        $dv = (isset($delivery_box) && is_array($delivery_box)) ? $delivery_box : null;
      ?>
      <?php if($dv || $trail_rows): ?>
      <div class="card">
        <div class="card-title">Where this order has got to</div>
        <?php if($dv && !$dv['collection']): ?>
          <div class="row-pair"><span class="label">Delivery</span><span class="value"><?= htmlspecialchars($dv['word']); ?></span></div>
          <?php if(!empty($can_move_delivery)): ?>
            <div class="actions">
              <?php if($dv['status'] !== 'out_for_delivery' && $dv['status'] !== 'delivered'): ?>
                <button type="button" class="action-btn primary-action" onclick="sendOut(this)"><?= $dv['status'] === 'failed' ? 'Try sending it again' : 'Send it out'; ?></button>
              <?php endif; ?>
              <?php if($dv['status'] === 'out_for_delivery'): ?>
                <button type="button" class="action-btn primary-action" onclick="markDelivery('delivered', '', this)">It has arrived</button>
                <button type="button" class="action-btn" onclick="markDelivery('failed', '', this)">It did not arrive</button>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        <?php elseif($dv && $dv['collection']): ?>
          <p style="margin:0;font-size:13px;color:#64748b;">This order is for collection at the shop — mark it Ready when it is packed, and Completed once the customer has picked it up.</p>
        <?php endif; ?>

        <?php if($trail_rows): ?>
          <ul style="margin:12px 0 0;padding:0;list-style:none;">
            <?php foreach($trail_rows as $t): ?>
              <li style="padding:7px 0;border-top:1px dashed #E2E8F0;font-size:13px;">
                <strong><?= htmlspecialchars($t['text']); ?></strong>
                <span style="color:#64748b;">
                  · <?= htmlspecialchars($t['actor'] !== '' ? $t['actor'] : 'the system'); ?>
                  · <?= htmlspecialchars(@date('d M Y H:i', strtotime((string)$t['when']))); ?>
                </span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <div class="card">
        <div class="card-title">Customer</div>
        <div class="row-pair"><span class="label">Name</span><span class="value"><?= htmlspecialchars($order->customer_name); ?></span></div>
        <div class="row-pair"><span class="label">Phone</span><span class="value"><?= htmlspecialchars($order->customer_phone); ?></span></div>
        <div class="row-pair"><span class="label">Email</span><span class="value"><?= htmlspecialchars($order->customer_email); ?></span></div>
        <div class="row-pair"><span class="label">Type</span><span class="value"><?= ucfirst($order->order_type); ?></span></div>
        <?php if($order->shipping_method): ?>
          <div class="row-pair"><span class="label">Shipping</span><span class="value"><?= htmlspecialchars($order->shipping_method); ?></span></div>
        <?php endif; ?>
        <?php if($order->service_date): ?>
          <div class="row-pair"><span class="label">Service</span><span class="value"><?= show_date($order->service_date); ?> <?= $order->service_time; ?></span></div>
        <?php endif; ?>
        <div class="row-pair"><span class="label">Placed</span><span class="value"><?= show_date($order->created_at); ?> <?= date('H:i', strtotime($order->created_at)); ?></span></div>
      </div>

      <div class="items-title">Items</div>
      <div class="card">
        <?php foreach($items as $it): ?>
          <div class="item">
            <div class="item-info">
              <div class="item-name"><?= htmlspecialchars($it->item_name); ?></div>
              <div class="item-meta"><?= (int)$it->qty; ?> × <?= store_number_format($it->unit_price); ?></div>
            </div>
            <div class="item-total"><?= store_number_format($it->total_price); ?></div>
          </div>
        <?php endforeach; ?>
        <?php if($order->delivery_fee > 0): ?>
          <div class="item" style="justify-content:space-between;">
            <span class="item-meta"><?= $order->shipping_method ? 'Shipping' : 'Delivery'; ?></span>
            <span class="item-total"><?= store_number_format($order->delivery_fee); ?></span>
          </div>
        <?php endif; ?>
        <?php $orderDiscount=(float)($order->coupon_discount??0); if($orderDiscount>0): ?>
          <div class="item" style="justify-content:space-between;">
            <span class="item-meta"><?= trim((string)($order->coupon_code??''))!=='' ? 'Coupon ('.htmlspecialchars((string)$order->coupon_code).')' : 'Discount'; ?></span>
            <span class="item-total">&minus;<?= store_number_format($orderDiscount); ?></span>
          </div>
        <?php endif; ?>
        <div class="total-row"><span>Grand Total</span><span><?= store_number_format($order->grand_total); ?></span></div>
      </div>
    </section>
    <?php $this->load->view('mobile/bottom_nav', ['active' => 'more']); ?>
  </div>
  <?php $this->load->view('mobile/mp_alert'); ?>
  <?php $this->load->view('mobile/chat'); ?>

  <script>
    function showToast(msg, isError){
      var notice = document.getElementById('orderActionNotice');
      if(notice){
        notice.textContent = msg;
        notice.className = 'action-notice show ' + (isError ? 'error' : 'success');
      }
      /* Use the shared mobile screen notification used by other app screens;
         keep the inline message as a persistent confirmation after reload. */
      if(isError && typeof window.mpError === 'function'){
        window.mpError(msg);
      } else if(!isError && typeof window.mpSuccess === 'function'){
        window.mpSuccess(msg);
      } else {
        var t = document.getElementById('toast');
        if(t){
          t.textContent = msg;
          t.className = 'toast ' + (isError ? 'error' : 'success');
          t.style.display = 'block';
          setTimeout(function(){ t.style.display = 'none'; }, 4000);
        }
      }
    }
    <?php $mobileOrderActionNotice = $this->session->flashdata('mobile_order_action_notice'); ?>
    <?php if(is_array($mobileOrderActionNotice) && !empty($mobileOrderActionNotice['message'])): ?>
    showToast(<?= json_encode((string)$mobileOrderActionNotice['message'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>, <?= empty($mobileOrderActionNotice['success']) ? 'true' : 'false'; ?>);
    <?php endif; ?>
    function postMobileAction(url, fd, button, fallback, successText){
      if(button){ button.disabled = true; button.dataset.originalText = button.textContent.trim(); button.textContent = 'Saving…'; }
      /* These endpoints also serve the desktop order screen, which submits
         URL-encoded fields. Keep the mobile request identical: some older
         CI3/FastCGI and hosting security configurations do not populate or
         accept a multipart body for a POST that contains no uploaded files. */
      var body = new URLSearchParams();
      fd.forEach(function(value, key){ body.append(key, value); });
      var xhr = new XMLHttpRequest();
      xhr.open('POST', url, true);
      xhr.withCredentials = true;
      xhr.setRequestHeader('Content-Type','application/x-www-form-urlencoded; charset=UTF-8');
      xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');
      xhr.setRequestHeader('Accept','application/json');
      xhr.timeout = 30000;
      xhr.onload = function(){
        var data=null;
        try{ data=JSON.parse(xhr.responseText); }catch(e){}
        if(xhr.status >= 200 && xhr.status < 300 && data && data.status === 'success'){
          showToast(successText ? successText(data) : (data.message || 'Saved.'), false);
          setTimeout(function(){ location.reload(); }, 1100);
          return;
        }
        var message = data && data.message ? data.message : (window.mpErrorText ? window.mpErrorText({message:'', status:xhr.status}, fallback) : fallback);
        showToast(message, true);
        if(button){ button.disabled=false; button.textContent=button.dataset.originalText || 'Try again'; }
      };
      xhr.onerror = function(){
        showToast('Could not reach the server. Check your connection and try again.', true);
        if(button){ button.disabled=false; button.textContent=button.dataset.originalText || 'Try again'; }
      };
      xhr.ontimeout = function(){
        showToast('The server did not respond in time. Refresh this order to check whether it changed before retrying.', true);
        if(button){ button.disabled=false; button.textContent=button.dataset.originalText || 'Try again'; }
      };
      xhr.send(body.toString());
    }
    function updateOrderStatus(status, button){
      var fd = new FormData();
      fd.append('order_id', <?= (int)$order->id; ?>);
      fd.append('status', status);
      <?php if($this->security): ?>
      fd.append(<?= json_encode($this->security->get_csrf_token_name()); ?>, <?= json_encode($this->security->get_csrf_hash()); ?>);
      <?php endif; ?>
      postMobileAction('<?= base_url('online_store/update_order_status'); ?>', fd, button, 'The order status could not be updated. Please try again.');
    }
    function updatePaymentStatus(status, button){
      var fd = new FormData();
      fd.append('order_id', <?= (int)$order->id; ?>);
      fd.append('status', status);
      <?php if($this->security): ?>
      fd.append(<?= json_encode($this->security->get_csrf_token_name()); ?>, <?= json_encode($this->security->get_csrf_hash()); ?>);
      <?php endif; ?>
      postMobileAction('<?= base_url('online_store/update_payment_status'); ?>', fd, button, 'The payment status could not be updated. Please try again.');
    }
    function postMoney(fd, button){
      postMobileAction('<?= base_url('online_store/record_order_payment'); ?>', fd, button, 'The payment could not be recorded. Please try again.');
    }
    /* Money in, asked in the order a person actually knows it: how much, which
       channel, and the bank reference if there is one. A transfer they have not
       checked stays unconfirmed so a second pair of eyes is still required. */
    function recordMoney(button){
      var amount = (document.getElementById('moneyAmount').value || '').replace(/,/g,'').trim();
      if(!amount || !/^\d+(\.\d{1,2})?$/.test(amount) || Number(amount) <= 0){ showToast('Enter an amount greater than zero.', true); return; }
      var channelInput = document.querySelector('input[name="channel"]:checked');
      if(!channelInput){ showToast('Choose how the money was received.', true); return; }
      var channel = channelInput.value;
      var fd = new FormData();
      fd.append('order_id', <?= (int)$order->id; ?>);
      fd.append('amount', amount);
      fd.append('channel', channel);
      fd.append('reference', (document.getElementById('moneyReference').value || '').trim());
      fd.append('note', (document.getElementById('moneyNote').value || '').trim());
      fd.append('seen', document.getElementById('moneySeen').checked ? 1 : 0);
      <?php if($this->security): ?>
      fd.append(<?= json_encode($this->security->get_csrf_token_name()); ?>, <?= json_encode($this->security->get_csrf_hash()); ?>);
      <?php endif; ?>
      postMoney(fd, button);
    }
    function decideMoney(paymentId, decision, button){
      var confirming = decision === 'verified';
      mpConfirmAsync(confirming
        ? 'Only confirm this if you have looked and the money is really in.'
        : 'Dismissing keeps this money off the books, and the customer still owes it.',
        {title: confirming ? 'Confirm this payment' : 'Dismiss this payment',
         okText: confirming ? 'Confirm it' : 'Dismiss it', danger: !confirming}
      ).then(function(ok){
        if(!ok) return;
        var fd = new FormData();
        fd.append('payment_id', paymentId);
        fd.append('decision', decision);
        <?php if($this->security): ?>
        fd.append(<?= json_encode($this->security->get_csrf_token_name()); ?>, <?= json_encode($this->security->get_csrf_hash()); ?>);
        <?php endif; ?>
        postMobileAction('<?= base_url('online_store/decide_order_payment'); ?>', fd, button, 'The payment entry could not be updated. Please try again.');
      });
    }
    function markDelivery(status, rider, button){
      var fd = new FormData();
      fd.append('order_id', <?= (int)$order->id; ?>);
      fd.append('status', status);
      fd.append('rider', rider || '');
      fd.append('note', '');
      <?php if($this->security): ?>
      fd.append(<?= json_encode($this->security->get_csrf_token_name()); ?>, <?= json_encode($this->security->get_csrf_hash()); ?>);
      <?php endif; ?>
      postMobileAction('<?= base_url('online_store/update_delivery_status'); ?>', fd, button, 'The delivery status could not be updated. Please try again.', function(d){return (d.message || 'Saved.') + (d.notified ? ' — the customer was ' + d.notified : '');});
    }
    function sendOut(button){
      mpPrompt({title:'Who is taking it?', message:'The rider's name if you know it. You can leave this empty.', placeholder:'e.g. Chidi', required:false, okText:'Send it out'})
        .then(function(raw){
          if(raw === null) return;
          markDelivery('out_for_delivery', (raw || '').trim(), button);
        });
    }
  </script>
</body>
</html>
