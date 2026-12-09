<!DOCTYPE html>
<html lang="en">
<head>
<?php $this->load->view('sales/commercial_assets'); ?>

  <meta charset="utf-8">
<?php $this->load->view('comman/app_icons'); ?>
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <title><?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint'); ?> — Invoice</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css">
  <style>
    :root { --mp-primary: #0057FF; --mp-primary-dark: #0044CC; --mp-bg: #F1F5F9; --mp-surface: #FFFFFF; --mp-text: #0F172A; --mp-ink: #1E293B; --mp-muted: #64748B; --mp-border: #E2E8F0; --mp-success: #10B981; --mp-danger: #EF4444; --mp-warning: #F59E0B; --safe-bottom: env(safe-area-inset-bottom, 0px); }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; background: var(--mp-bg); color: var(--mp-text); height: 100%; overscroll-behavior: none; -webkit-tap-highlight-color: transparent; }
    #app { max-width: 430px; margin: 0 auto; background: var(--mp-surface); min-height: 100vh; position: relative; }
    .screen { padding: 12px 12px 120px; }
    .topbar { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; padding-top: 8px; }
    .topbar .back { color: var(--mp-primary); font-size: 20px; text-decoration: none; width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 12px; background: var(--mp-bg); }
    .topbar h1 { font-size: 22px; font-weight: 700; margin: 0; }
    .topbar-titles { flex: 1; min-width: 0; }
    .store-name { font-size: 11px; color: var(--mp-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 2px; }
    .card { background: #fff; border-radius: 16px; border: 1px solid var(--mp-border); padding: 16px; margin-bottom: 12px; box-shadow: 0 1px 3px rgba(15,23,42,0.04); }
    .card-title { font-size: 15px; font-weight: 700; margin-bottom: 10px; }
    .invoice-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
    .invoice-header .code { font-size: 13px; color: var(--mp-muted); }
    .invoice-header .status { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
    .status-paid { background: #D1FAE5; color: #065F46; }
    .status-partial { background: #FFFBEB; color: #B45309; }
    .status-unpaid { background: #FEF2F2; color: #DC2626; }
    .status-cancelled { background: #F1F5F9; color: #475569; }
    .info-row { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px; }
    .info-row .label { color: var(--mp-muted); }
    .info-block { margin-bottom: 12px; }
    .info-block:last-child { margin-bottom: 0; }
    .info-block .name { font-weight: 700; font-size: 14px; margin-bottom: 4px; }
    .info-block .detail { font-size: 13px; color: var(--mp-ink); line-height: 1.4; }
    .item-card { padding: 14px 0; border-bottom: 1px solid var(--mp-border); }
    .item-card:last-child { border-bottom: none; }
    .item-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px; }
    .item-name { font-weight: 600; font-size: 14px; flex: 1; padding-right: 8px; }
    .item-qty { font-size: 12px; color: var(--mp-muted); }
    .item-row { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 4px; }
    .item-row .label { color: var(--mp-muted); }
    .total-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--mp-border); }
    .total-row:last-child { border-bottom: none; }
    .total-row.grand { font-size: 18px; font-weight: 700; color: var(--mp-primary); }
    .total-row .label { color: var(--mp-muted); }
    .payment-card { padding: 12px 0; border-bottom: 1px solid var(--mp-border); }
    .payment-card:last-child { border-bottom: none; }
    .payment-head { display: flex; justify-content: space-between; font-weight: 600; }
    .payment-meta { font-size: 12px; color: var(--mp-muted); }
    .actions { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .actions a { display: flex; align-items: center; justify-content: center; gap: 6px; padding: 12px; border-radius: 12px; font-size: 13px; font-weight: 600; text-decoration: none; color: #fff; }
    .btn-edit { background: #10B981; }
    .btn-pos { background: #3B82F6; }
    .btn-pdf { background: #0057FF; }
    .btn-whatsapp { background: #25D366; }
    .btn-return { background: #DC2626; }
    .empty { text-align: center; padding: 24px; color: var(--mp-muted); font-size: 13px; }
    @media (min-width: 600px) { #app { max-width: 100%; margin: 0; } .screen { padding: 16px 16px 140px; } }
  </style>
<?php $this->load->view('mobile/building_commercial_style'); ?>
</head>
<body class="mp-document-scope">
  <div id="app">
    <section class="screen">
      <div class="topbar">
        <a href="<?= base_url('mobile/sales_list'); ?>" class="back" aria-label="Back to sales list"><i class="fa fa-chevron-left"></i></a>
        <div class="topbar-titles">
          <div class="store-name"><?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint'); ?></div>
          <h1>Invoice</h1>
        </div>
      </div>

      <?php
        $sales_id = (int)$sales_id;
        $store_id = get_current_store_id();
        $CI =& get_instance();
        $is_cashier = (strpos(strtolower($CI->session->userdata('role_name') ?: ''), 'cashier') !== false);

        $ship_sel = $this->db->field_exists('shipping_fee','db_sales')
          ? ',coalesce(b.shipping_fee,0) as shipping_fee,b.shipping_label'
          : ',0 as shipping_fee,null as shipping_label';
        $online_order_sel = $this->db->field_exists('online_order_id', 'db_sales')
          ? ',b.online_order_id'
          : ',NULL AS online_order_id';
        $sale_shippingaddress_sel = $this->db->field_exists('shippingaddress_id', 'db_sales')
          ? ',b.shippingaddress_id AS sale_shippingaddress_id'
          : ',NULL AS sale_shippingaddress_id';
        $q3 = $this->db->query("SELECT b.coupon_id,b.coupon_amt,b.due_date,b.quotation_id,b.store_id,b.customer_id,COALESCE(a.customer_name,'Walk-in Customer') as customer_name,a.mobile,a.phone,a.gstin,a.tax_number,a.email,a.shippingaddress_id,COALESCE(a.id,b.customer_id) as id,a.opening_balance,a.country_id,a.state_id,a.city,a.postcode,COALESCE(a.address,'') as address,b.sales_date,b.created_time,b.reference_no,b.sales_code,b.sales_status,b.sales_note,b.invoice_terms,coalesce(b.grand_total,0) as grand_total,coalesce(b.subtotal,0) as subtotal,coalesce(b.paid_amount,0) as paid_amount,coalesce(b.other_charges_input,0) as other_charges_input,b.other_charges_tax_id,coalesce(b.other_charges_amt,0) as other_charges_amt,b.discount_to_all_input,b.discount_to_all_type,coalesce(b.tot_discount_to_all_amt,0) as tot_discount_to_all_amt,coalesce(b.round_off,0) as round_off" . $ship_sel . $online_order_sel . $sale_shippingaddress_sel . ",b.payment_status,b.pos FROM db_sales b LEFT JOIN db_customers a ON a.id=b.customer_id WHERE b.id=? AND b.store_id=?", [$sales_id, $store_id]);
        $res3 = $q3->row();
        if(empty($res3) || $res3->store_id != $store_id){
          echo '<div class="card"><div class="empty">Invoice not found. (sales_id=' . $sales_id . ', store_id=' . $store_id . ')</div></div>';
        } else {
          $this->load->view('oil_processing/document_banner', array('document_kind'=>'invoice'));
          $customer_id = $res3->customer_id;
          $customer_name = $res3->customer_name;
          $customer_mobile = $res3->mobile ?? '';
          $customer_phone = $res3->phone ?? '';
          $customer_email = $res3->email ?? '';
          $customer_country = $res3->country_id ? get_country($res3->country_id) : '';
          $customer_state = $res3->state_id ? get_state($res3->state_id) : '';
          $customer_city = $res3->city ?? '';
          $customer_address = $res3->address ?? '';
          $customer_postcode = $res3->postcode ?? '';
          $customer_gst_no = $res3->gstin ?? '';
          $customer_tax_number = $res3->tax_number ?? '';
          $sales_date = $res3->sales_date;
          $due_date = !empty($res3->due_date) ? show_date($res3->due_date) : '-';
          $reference_no = $res3->reference_no;
          $sales_code = $res3->sales_code;
          $sales_status = $res3->sales_status;
          $workflowRow=$this->db->where('id',$sales_id)->where('store_id',$store_id)->get('db_sales')->row();
          $invoiceIsDraft=$sales_status==='Draft';
          $invoiceIsCancelled=!empty($workflowRow->cancelled_at) || $sales_status==='Cancelled';
          $documentState=$invoiceIsCancelled?'cancelled':($invoiceIsDraft?'draft':(($workflowRow->invoice_status ?? '')==='sent'?'sent':'issued'));
          $sales_note = $res3->sales_note;
          $display_sales_note = function_exists('mp_invoice_note_without_dosage')
              ? mp_invoice_note_without_dosage($sales_note)
              : $sales_note;
          $invoice_terms = $res3->invoice_terms;
          $quotation_id = $res3->quotation_id;
          $pos = $res3->pos;

          $coupon_id = $res3->coupon_id;
          $coupon_amt = $res3->coupon_amt;
          $coupon_code = '';
          $coupon_type = '';
          $coupon_value = 0;
          if(!empty($coupon_id)){
            $coupon_details = get_customer_coupon_details($coupon_id);
            $coupon_code = $coupon_details->code;
            $coupon_value = $coupon_details->value;
            $coupon_type = $coupon_details->type;
          }

          $subtotal = $res3->subtotal;
          $grand_total = $res3->grand_total;
          $other_charges_amt = $res3->other_charges_amt;
          $paid_amount = $res3->paid_amount;
          $discount_to_all_input = $res3->discount_to_all_input;
          $discount_to_all_type = ($res3->discount_to_all_type == 'in_percentage') ? '%' : 'Fixed';
          $tot_discount_to_all_amt = $res3->tot_discount_to_all_amt;
          $round_off = $res3->round_off;
          $shipping_fee = (float)($res3->shipping_fee ?? 0);
          $shipping_label = (string)($res3->shipping_label ?? '');
          $payment_status = $res3->payment_status;
          if($invoiceIsCancelled) $payment_status='Cancelled';

          $q1 = $this->db->where('id', $res3->store_id)->get('db_store');
          $res1 = $q1->row();
    $res1 = mp_document_store($res1, 'db_sales', $sales_id);
          $invoice_bank_account = null;
          if ($this->db->field_exists('invoice_account_id', 'db_sales') && $this->db->field_exists('bank_account_number', 'ac_accounts')) {
            $selected = $this->db->select('invoice_account_id')->where('id', (int)$sales_id)->where('store_id', (int)$res3->store_id)->get('db_sales')->row();
            if ($selected && (int)$selected->invoice_account_id > 0) {
              $invoice_bank_account = $this->db->where('id', (int)$selected->invoice_account_id)->where('store_id', (int)$res3->store_id)->get('ac_accounts')->row();
            }
          }
          $store_name = $res1->store_name ?? '';
          $company_mobile = $res1->mobile ?? '';
          $company_phone = $res1->phone ?? '';
          $company_email = $res1->email ?? '';
          $company_city = $res1->city ?? '';
          $company_address = $res1->address ?? '';
          $company_gst_no = $res1->gst_no ?? '';

          $shipping_country = $shipping_state = $shipping_city = $shipping_address = $shipping_postcode = '';
          $shippingaddress_id = !empty($res3->sale_shippingaddress_id)
            ? (int)$res3->sale_shippingaddress_id
            : (int)($res3->shippingaddress_id ?? 0);
          if($shippingaddress_id > 0 && $this->db->table_exists('db_shippingaddress')){
            $Q2 = $this->db->select("c.country,s.state,a.city,a.postcode,a.address")
                            ->where("a.id", $shippingaddress_id)
                            ->from("db_shippingaddress a")
                            ->join("db_country c", "c.id = a.country_id", 'left')
                            ->join("db_states s", "s.id = a.state_id", 'left')
                            ->get();
            if($Q2->num_rows() > 0){
              $r = $Q2->row();
              $shipping_country = $r->country;
              $shipping_state = $r->state;
              $shipping_city = $r->city;
              $shipping_address = $r->address;
              $shipping_postcode = $r->postcode;
            }
          }
          // Online storefront and manually created WhatsApp orders keep the
          // delivery address on db_online_orders. Prefer that order-specific
          // address over a customer's reusable address-book entry.
          $online_shipping_address = '';
          $onlineOrderAddress = null;
          if($this->db->table_exists('db_online_orders')
              && $this->db->field_exists('customer_address', 'db_online_orders')){
            $onlineOrderQuery = $this->db->select('customer_address')->where('store_id', (int)$store_id);
            if(!empty($res3->online_order_id)){
              $onlineOrderQuery->where('id', (int)$res3->online_order_id);
            } elseif($this->db->field_exists('sales_id', 'db_online_orders')) {
              // Support older linked invoices where only the order's sales_id
              // was populated.
              $onlineOrderQuery->where('sales_id', (int)$sales_id);
            } else {
              $onlineOrderQuery = null;
            }
            $onlineOrderAddress = $onlineOrderQuery ? $onlineOrderQuery->get('db_online_orders')->row() : null;
            if(!$onlineOrderAddress && $this->db->field_exists('order_code', 'db_online_orders')){
              $orderCodes = array_unique(array_filter([
                trim((string)($res3->sales_code ?? '')),
                trim((string)($res3->reference_no ?? ''))
              ]));
              if($orderCodes){
                $onlineOrderAddress = $this->db->select('customer_address')->where('store_id', (int)$store_id)
                  ->where_in('order_code', $orderCodes)->order_by('id', 'desc')->limit(1)
                  ->get('db_online_orders')->row();
              }
            }
            $online_shipping_address = trim((string)($onlineOrderAddress->customer_address ?? ''));
          }
          if($online_shipping_address !== ''){
            $shipping_address = $online_shipping_address;
            $shipping_city = $shipping_postcode = $shipping_state = $shipping_country = '';
          }
          $has_shipping_details = trim(implode(' ', [
            (string)$shipping_address,
            (string)$shipping_city,
            (string)$shipping_postcode,
            (string)$shipping_state,
            (string)$shipping_country
          ])) !== '';
      ?>

      <?php if($this->session->flashdata('success')): ?><div class="card" role="status" style="border-color:#86efac;color:#166534;"><?= htmlspecialchars($this->session->flashdata('success'),ENT_QUOTES,'UTF-8'); ?></div><?php endif; ?>
      <?php if($this->session->flashdata('error')): ?><div class="card" role="alert" style="border-color:#fca5a5;color:#991b1b;"><?= htmlspecialchars($this->session->flashdata('error'),ENT_QUOTES,'UTF-8'); ?></div><?php endif; ?>
      <div class="card">
        <div class="invoice-header">
          <div>
            <div class="code">#<?= htmlspecialchars($sales_code); ?></div>
            <div class="info-row"><span class="label">Document</span><strong><?= ucfirst($documentState); ?></strong></div>
            <div class="info-row" style="margin-top:6px;"><span class="label">Date</span><span><?= show_date($sales_date); ?></span></div>
            <div class="info-row"><span class="label">Due</span><span><?= $due_date; ?></span></div>
            <?php if($reference_no): ?><div class="info-row"><span class="label">Ref</span><span><?= htmlspecialchars($reference_no); ?></span></div><?php endif; ?>
          </div>
          <span class="status status-<?= strtolower($payment_status); ?>"><?= $payment_status; ?></span>
        </div>
      </div>

      <?php if($invoice_bank_account && !empty($invoice_bank_account->bank_account_number)): ?>
      <div class="card">
        <div class="card-title">Payment account</div>
        <div class="info-block">
          <div class="name"><?= htmlspecialchars($invoice_bank_account->account_name, ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="detail"><?php if(!empty($invoice_bank_account->bank_name)): ?><?= htmlspecialchars($invoice_bank_account->bank_name, ENT_QUOTES, 'UTF-8'); ?><br><?php endif; ?><?= htmlspecialchars($invoice_bank_account->bank_account_name ?: $invoice_bank_account->account_name, ENT_QUOTES, 'UTF-8'); ?><br><strong><?= htmlspecialchars($invoice_bank_account->bank_account_number, ENT_QUOTES, 'UTF-8'); ?></strong></div>
        </div>
      </div>
      <?php endif; ?>

      <div class="card">
        <?= mp_document_location_html($res1); ?>
        <div class="card-title">Customer</div>
        <div class="info-block">
          <div class="name"><?= htmlspecialchars($customer_name); ?></div>
          <div class="detail">
            <?= htmlspecialchars($customer_address); ?>
            <?php
              $addr = [];
              if($customer_city) $addr[] = $customer_city;
              if($customer_state) $addr[] = $customer_state;
              if($customer_country) $addr[] = $customer_country;
              if($customer_postcode) $addr[] = $customer_postcode;
              if(!empty($addr)) echo '<br>' . htmlspecialchars(implode(', ', $addr));
            ?>
          </div>
          <?php if($customer_mobile): ?><div class="detail"><i class="fa fa-phone"></i> <?= htmlspecialchars($customer_mobile); ?></div><?php endif; ?>
          <?php if($customer_email): ?><div class="detail"><i class="fa fa-envelope"></i> <?= htmlspecialchars($customer_email); ?></div><?php endif; ?>
        </div>
        <?php if($has_shipping_details): ?>
        <div class="info-block" style="border-top:1px solid var(--mp-border); padding-top:12px;">
          <div class="name">Shipping</div>
          <div class="detail"><?php
            $shipping_lines = array_filter([
              trim((string)$shipping_address),
              trim(implode(' ', array_filter([(string)$shipping_city, (string)$shipping_postcode]))),
              trim(implode(', ', array_filter([(string)$shipping_state, (string)$shipping_country])))
            ], function($line){ return $line !== ''; });
            echo nl2br(htmlspecialchars(implode("\n", $shipping_lines), ENT_QUOTES, 'UTF-8'));
          ?></div>
        </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-title">Items</div>
        <?php
          $this->db->select("COALESCE(NULLIF(TRIM(a.description),''),NULLIF(TRIM(c.description),''),'') AS description,c.mrp,COALESCE(c.item_name, a.description, 'Unknown Item') as item_name,a.sales_qty,a.tax_type,a.price_per_unit,b.tax,b.tax_name,a.tax_amt,a.discount_input,a.discount_amt,a.unit_total_cost,a.total_cost,d.unit_name as base_unit_name,c.sku,c.hsn,a.unit_id,a.unit_name as sold_unit_name,e.shortcode as sold_unit_shortcode");
          $this->db->where("a.sales_id", $sales_id);
          $this->db->from("db_salesitems a");
          $this->db->join("db_tax b", "b.id=a.tax_id", "left");
          $this->db->join("db_items c", "c.id=a.item_id", "left");
          $this->db->join("db_units d", "d.id=c.unit_id", "left");
          $this->db->join("db_units e", "e.id=a.unit_id", "left");
          $q2 = $this->db->get();

          $tot_qty = $tot_tax_amt = $tot_discount_amt = $tot_total_cost = $sum_of_tot_price = 0;
          foreach($q2->result() as $res2):
                $res2->total_cost=mp_document_line_amount($res2,'sales_qty',$hasLegacyLineAmount);
            $tax_str = ($res2->tax_type == 'Inclusive') ? 'Inc.' : 'Exc.';
            $price_per_unit = $res2->price_per_unit;
            if($res2->tax_type == 'Inclusive'){
              $price_per_unit -= ($res2->tax_amt / $res2->sales_qty);
            }
            $tot_price = $price_per_unit * $res2->sales_qty;
            $tot_qty += $res2->sales_qty;
            $tot_tax_amt += $res2->tax_amt;
            $tot_discount_amt += $res2->discount_amt;
            $tot_total_cost += $res2->total_cost;
            $sum_of_tot_price += $tot_price;
        ?>
          <div class="item-card">
            <div class="item-top">
              <span class="item-name"><?= htmlspecialchars($res2->item_name); ?></span>
              <span class="item-qty"><?= format_qty($res2->sales_qty); ?> <?= htmlspecialchars(trim($res2->sold_unit_shortcode ?: $res2->sold_unit_name) ?? ''); ?></span>
            </div>
            <?= mp_document_description($res2->description); ?>
            <div class="item-row"><span class="label">Unit</span><span><?= store_number_format($price_per_unit); ?></span></div>
            <div class="item-row"><span class="label">Price</span><span><?= store_number_format($tot_price); ?></span></div>
            <div class="item-row"><span class="label">Tax</span><span><?= store_number_format($res2->tax); ?>% <?= htmlspecialchars($res2->tax_name); ?> [<?= $tax_str; ?>]</span></div>
            <div class="item-row"><span class="label">Tax Amt</span><span><?= store_number_format($res2->tax_amt); ?></span></div>
            <div class="item-row"><span class="label">Discount</span><span><?= (empty($res2->discount_input) || $res2->discount_input == 0) ? '0' : store_number_format($res2->discount_input) . '%'; ?></span></div>
            <div class="item-row"><span class="label">Total</span><span><?= store_number_format($res2->total_cost); ?></span></div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="card">
        <div class="card-title">Summary</div>
        <div class="total-row"><span class="label">Subtotal</span><span><?= store_number_format($subtotal); ?></span></div>
        <?php if($other_charges_amt): ?><div class="total-row"><span class="label">Other Charges</span><span><?= store_number_format($other_charges_amt); ?></span></div><?php endif; ?>
        <?php if($coupon_amt): ?><div class="total-row"><span class="label">Coupon <?= htmlspecialchars(getTruncatedCCNumber($coupon_code)); ?></span><span><?= store_number_format($coupon_amt); ?></span></div><?php endif; ?>
        <?php if($tot_discount_to_all_amt): ?><div class="total-row"><span class="label">Discount</span><span><?= store_number_format($tot_discount_to_all_amt); ?></span></div><?php endif; ?>
        <div class="total-row"><span class="label">Round Off</span><span><?= store_number_format($round_off); ?></span></div>
        <?php if($tot_tax_amt): ?><div class="total-row"><span class="label">Tax</span><span><?= store_number_format($tot_tax_amt); ?></span></div><?php endif; ?>
        <?php if($shipping_fee > 0): ?><div class="total-row"><span class="label">Shipping<?= $shipping_label !== '' ? ' ('.htmlspecialchars($shipping_label).')' : ''; ?></span><span><?= store_number_format($shipping_fee); ?></span></div><?php endif; ?>
        <div class="total-row grand"><span>Paid</span><span><?= store_number_format($paid_amount); ?></span></div>
        <div class="total-row grand" style="color:var(--mp-ink);"><span>Grand Total</span><span><?= store_number_format($grand_total); ?></span></div>
      </div>

      <div class="card">
        <?php if(!empty($hasLegacyLineAmount)): ?><p class="msg-alert" role="status">An older line-amount formatting error was detected. Line amounts shown here use the saved quantity and unit cost. Payments and the invoice balance have not been changed; an administrator should review the stored line totals.</p><?php endif; ?>
<div class="card-title">Payments</div>
        <?php
          $q3p = $this->db->where('sales_id', $sales_id)->where('status',1)->get('db_salespayments');
          if($q3p->num_rows() > 0):
            $total_paid = 0;
            foreach($q3p->result() as $res3p):
              $total_paid += $res3p->payment;
        ?>
          <div class="payment-card">
            <div class="payment-head"><span><?= show_date($res3p->payment_date); ?></span><span><?= store_number_format($res3p->payment); ?></span></div>
            <div class="payment-meta"><?= htmlspecialchars(payment_mode_label($res3p->payment_type)); ?> &middot; <?= htmlspecialchars(get_account_name($res3p->account_id)); ?><?php if($res3p->cheque_number): ?> &middot; Cheque: <?= htmlspecialchars($res3p->cheque_number); ?><?php endif; ?></div>
          </div>
        <?php endforeach; ?>
          <div class="total-row grand" style="border-top:1px solid var(--mp-border); margin-top:8px; padding-top:12px;"><span>Total Paid</span><span><?= store_number_format($total_paid); ?></span></div>
        <?php else: ?>
          <div class="empty">No payments recorded.</div>
        <?php endif; ?>
      </div>

      <?php if($display_sales_note || $invoice_terms): ?>
      <div class="card">
        <?php if($display_sales_note): ?><div class="info-block"><div class="name"><?= htmlspecialchars(mp_invoice_note_label(), ENT_QUOTES, 'UTF-8'); ?></div><div class="detail"><?= nl2br(htmlspecialchars($display_sales_note)); ?></div></div><?php endif; ?>
        <?php if($invoice_terms): ?><div class="info-block" style="border-top:1px solid var(--mp-border); padding-top:12px;"><div class="name">Terms</div><div class="detail"><?= nl2br(htmlspecialchars(html_entity_decode(trim((string)$invoice_terms), ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8')); ?></div></div><?php endif; ?>
      </div>
      <?php endif; ?>

      <?php if($invoiceIsDraft): ?><div class="card" role="status"><strong>DRAFT — NOT ISSUED</strong><p>No payment is due and stock has not been consumed. Edit this draft to issue it.</p></div><?php endif; ?>
      <?php if($invoiceIsCancelled): ?><div class="card" role="status"><strong>INVOICE CANCELLED</strong><p><?= htmlspecialchars((string)($workflowRow->cancel_reason ?? 'No reason recorded.'),ENT_QUOTES,'UTF-8'); ?></p></div><?php endif; ?>
      <?php if(!$invoiceIsDraft && !$invoiceIsCancelled && empty($pos) && $CI->permissions('sales_payment_add') && (float)$grand_total>(float)$paid_amount): ?>
      <div class="card"><a href="<?= base_url('mobile/pay_due/'.$sales_id); ?>" style="display:block;padding:14px;background:var(--mp-primary);color:white;text-align:center;border-radius:12px;font-weight:700;">Record payment</a></div>
      <?php endif; ?>
      <?php if($invoiceIsDraft && $CI->permissions('sales_payment_add') && $CI->permissions('sales_edit')): ?>
      <div class="card"><a href="<?= base_url('sales/update/'.(int)$sales_id.'?record_payment=1'); ?>" style="display:block;padding:14px;background:var(--mp-primary);color:white;text-align:center;border-radius:12px;font-weight:700;">Issue &amp; record payment</a></div>
      <?php endif; ?>
      <?php if(!$invoiceIsDraft && !$invoiceIsCancelled && empty($pos) && $documentState!=='sent' && $CI->permissions('sales_edit')): ?>
      <div class="card"><?= form_open('sales/mark_sent'); ?><input type="hidden" name="sales_id" value="<?= (int)$sales_id; ?>"><input type="hidden" name="mobile" value="1"><button type="submit" style="padding:12px;border:1px solid var(--mp-border);border-radius:12px;background:white;">Mark as sent / shared</button><?= form_close(); ?></div>
      <?php endif; ?>
      <?php if(!$invoiceIsDraft && !$invoiceIsCancelled && $sales_status==='Final' && !$pos && $payment_status==='Unpaid' && (float)$paid_amount<=0 && empty($workflowRow->online_order_id) && $CI->permissions('sales_edit')): ?>
      <div class="card">
        <div class="card-title">Cancel unpaid invoice</div>
        <?= form_open('sales/cancel_invoice', ['onsubmit' => "return confirm('Cancel this invoice and return its stock?');"]); ?>
        <input type="hidden" name="id" value="<?= (int)$sales_id; ?>"><input type="hidden" name="mobile" value="1">
        <label for="invoice_cancel_reason">Reason</label>
        <textarea id="invoice_cancel_reason" name="reason" required maxlength="255" style="display:block;width:100%;min-height:84px;margin:6px 0 12px;padding:10px;border:1px solid var(--mp-border);border-radius:10px;"></textarea>
        <button type="submit" style="padding:12px 16px;border:0;border-radius:10px;background:#b42318;color:#fff;font-weight:700;">Cancel invoice</button>
        <?= form_close(); ?>
      </div>
      <?php endif; ?>
      <?php if(!$is_cashier): ?>
      <div class="actions">
        <?php if($CI->permissions('sales_edit')): ?>
          <a href="<?= base_url(($pos == 1 ? 'pos/edit/' : 'sales/update/') . $sales_id); ?>" class="btn-edit"><i class="fa fa-edit"></i> Edit</a>
        <?php endif; ?>
        <a href="<?= base_url('pos/print_invoice_pos/' . $sales_id); ?>" target="_blank" class="btn-pos"><i class="fa fa-file-text"></i> POS</a>
        <a href="<?= base_url('pdf/sales/' . $sales_id); ?>" target="_blank" class="btn-pdf"><i class="fa fa-file-pdf-o"></i> PDF</a>
        <?php $wa_share = get_whatsapp_share_url('sales', $sales_id); ?>
        <a href="<?= $wa_share['url']; ?>" target="_blank" class="btn-whatsapp"><i class="fa fa-whatsapp"></i> Share</a>
        <?php if(!$invoiceIsDraft && $CI->permissions('sales_return_add')): ?>
          <a href="<?= base_url('mobile/sales_return_form/' . $sales_id); ?>" class="btn-return" style="grid-column: span 2;"><i class="fa fa-undo"></i> Sales Return</a>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <?php } ?>
    </section>

    <?php $this->load->view('mobile/bottom_nav', ['active' => 'more']); ?>
  </div>

  <?php $this->load->view('mobile/mp_alert'); ?>
  <?php $this->load->view('mobile/chat'); ?>
</body>
</html>
