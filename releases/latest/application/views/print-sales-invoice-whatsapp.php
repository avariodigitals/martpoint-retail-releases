<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($page_title ?? 'Sales Invoice'); ?> - A4</title>
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= htmlspecialchars($og_site_name ?? 'MartPoint'); ?>">
<meta property="og:title" content="<?= htmlspecialchars($og_title ?? ($page_title ?? 'Sales Invoice')); ?>">
<meta property="og:description" content="<?= htmlspecialchars($og_description ?? ''); ?>">
<meta property="og:url" content="<?= $og_url ?? current_url(); ?>">
<meta property="og:image" content="<?= $og_image ?? base_url('uploads/site/icon.webp'); ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= htmlspecialchars($og_title ?? ($page_title ?? 'Sales Invoice')); ?>">
<meta name="twitter:description" content="<?= htmlspecialchars($og_description ?? ''); ?>">
<meta name="twitter:image" content="<?= $og_image ?? base_url('uploads/site/icon.webp'); ?>">
<style>
@page { size: A4; margin: 14mm 14mm 16mm 14mm; }
body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; color: #1f2937; margin: 0; padding: 0; }

.header { width: 100%; margin-bottom: 18px; }
.header td { vertical-align: middle; padding: 0; }
.header .logo { width: 120px; }
.header .info { padding-left: 12px; }
.header .meta { text-align: right; vertical-align: top; }

.info-table, .meta-table, .party-table, .note-table, .footer-table { width: 100%; border-collapse: collapse; }
.info-table td, .meta-table td, .party-table td { padding: 1px 0; }

.store-name { font-size: 14pt; font-weight: bold; color: #111827; }
.store-meta { font-size: 9pt; color: #4b5563; }
.meta-label { font-size: 8pt; color: #6b7280; text-transform: uppercase; }
.meta-value { font-size: 14pt; font-weight: bold; color: #111827; }
.meta-sm { font-size: 10pt; color: #1f2937; }

.parties { width: 100%; margin-bottom: 18px; }
.parties td { width: 50%; vertical-align: top; padding: 10px; border: 0.5pt solid #e5e7eb; }
.party-title { font-size: 8pt; color: #6b7280; text-transform: uppercase; }
.party-name { font-size: 11pt; font-weight: bold; color: #111827; }
.party-detail { font-size: 9pt; color: #374151; line-height: 1.4; }

.items { width: 100%; border: 0.5pt solid #d1d5db; }
.items th { background: #f3f4f6; color: #374151; font-size: 9pt; font-weight: bold; padding: 8px 6px; border-bottom: 0.5pt solid #d1d5db; text-align: left; }
.items td { padding: 8px 6px; border-bottom: 0.5pt solid #e5e7eb; font-size: 9.5pt; vertical-align: top; }
.items .num { text-align: right; }
.items .qty { text-align: center; }
.items .sl { width: 5%; text-align: center; }

.totals { width: 100%; margin-top: 12px; page-break-inside: avoid; }
.totals td { padding: 4px; }
.totals-inner { width: 100%; border-collapse: collapse; }
.totals-inner td { padding: 5px 4px; font-size: 9.5pt; border-bottom: 0.5pt solid #e5e7eb; }
.totals-inner .label { text-align: right; color: #374151; width: 55%; white-space: nowrap; }
.totals-inner .value { text-align: right; font-weight: bold; width: 45%; min-width: 100px; white-space: nowrap; }
.totals-inner .grand td { font-size: 12pt; color: #111827; border-top: 1pt solid #111827; border-bottom: none; padding-top: 8px; }

.note-table { margin-top: 14px; }
.note-table td { font-size: 9pt; color: #374151; padding: 10px; background: #f9fafb; border: 0.5pt solid #e5e7eb; }
.footer-table { margin-top: 20px; }
.footer-table td { text-align: center; font-size: 8pt; color: #6b7280; padding-top: 10px; border-top: 0.5pt solid #e5e7eb; }
</style>
</head>
<body <?php if(!empty($auto_print)): ?>onload="window.print();"<?php endif; ?> <?php if(!empty($download_url)): ?>style="width:100%; max-width:210mm; margin:0 auto; padding:14mm 14mm 80px 14mm; box-sizing:border-box; background:#fff; box-shadow:0 0 12px rgba(0,0,0,0.08);"<?php endif; ?>>
<?php $this->load->view('sales/document_state_banner', array('sales_id'=>$sales_id)); ?>

<?php
$CI =& get_instance();
$this->load->helper('plant_documents');
$plant_banner_enabled = mp_plant_banner_enabled('invoice');

$q1 = $this->db->query("SELECT * FROM db_store WHERE status=1 AND id=".get_current_store_id());
$res1 = $q1->row();
    $res1 = mp_document_store($res1, 'db_sales', $sales_id);
$store_name = $res1->store_name;
$company_mobile = $res1->mobile;
$company_phone = $res1->phone;
$company_email = $res1->email;
$company_city = $res1->city;
$company_address = $res1->address;
$company_postcode = $res1->postcode;
$company_gst_no = $res1->gst_no;
$company_vat_no = $res1->vat_no;
$store_logo_path = mp_get_store_theme_setting(get_current_store_id(), 'store_logo');
$store_logo = !empty($store_logo_path) ? $store_logo_path : store_demo_logo();
$store_website = $res1->store_website;
$invoice_bank_account = null;
if ($this->db->field_exists('invoice_account_id', 'db_sales') && $this->db->field_exists('bank_account_number', 'ac_accounts')) {
  $selected = $this->db->select('invoice_account_id')->where('id', (int)$sales_id)->where('store_id', (int)$res1->id)->get('db_sales')->row();
  if ($selected && (int)$selected->invoice_account_id > 0) {
    $invoice_bank_account = $this->db->where('id', (int)$selected->invoice_account_id)->where('store_id', (int)$res1->id)->get('ac_accounts')->row();
  }
}
$invoice_bank_name = $invoice_bank_account && !empty($invoice_bank_account->bank_name) ? trim($invoice_bank_account->bank_name) : '';
$invoice_bank_number = $invoice_bank_account && !empty($invoice_bank_account->bank_account_number) ? trim($invoice_bank_account->bank_account_number) : '';
$invoice_account_name = '';
if ($invoice_bank_account) {
  $invoice_account_name = trim((string)$invoice_bank_account->bank_account_name);
  // Some older records stored the account number in both bank fields. Prefer
  // the ledger account label in that case so the number is not shown twice.
  if ($invoice_account_name === '' || ($invoice_bank_number !== '' && strcasecmp($invoice_account_name, $invoice_bank_number) === 0)) {
    $invoice_account_name = trim((string)$invoice_bank_account->account_name);
  }
}
$sales_invoice_footer_text = mp_get_store_receipt_setting(get_current_store_id(), 'sales_invoice_footer_text', '');
$invoice_terms = mp_get_store_receipt_setting(get_current_store_id(), 'invoice_terms', '');

$q3 = $this->db->query("SELECT b.coupon_id,b.coupon_amt,b.due_date,b.customer_previous_due,b.customer_total_due,b.customer_id,COALESCE(a.customer_name,'Walk-in Customer') as customer_name,a.mobile,a.phone,a.gstin,a.tax_number,a.email,a.shippingaddress_id,
                           a.opening_balance,a.country_id,a.state_id,a.city,a.created_by,
                           a.postcode,a.address,b.sales_date,b.created_time,b.reference_no,
                           b.sales_code,b.sales_note,b.sales_status,b.invoice_terms,
                           coalesce(b.grand_total,0) as grand_total,
                           coalesce(b.subtotal,0) as subtotal,
                           a.sales_due,
                           coalesce(b.paid_amount,0) as paid_amount,
                           coalesce(b.other_charges_input,0) as other_charges_input,
                           other_charges_tax_id,
                           coalesce(b.other_charges_amt,0) as other_charges_amt,
                           coalesce(b.shipping_fee,0) as shipping_fee,
                           b.shipping_label,

                           discount_to_all_input,
                           b.discount_to_all_type,
                           coalesce(b.tot_discount_to_all_amt,0) as tot_discount_to_all_amt,
                           coalesce(b.round_off,0) as round_off,
                           b.payment_status
                           FROM db_sales b
                           LEFT JOIN db_customers a ON a.id=b.customer_id
                           WHERE b.id='$sales_id'");
$res3 = $q3->row();

$customer_name = $res3->customer_name;
$customer_mobile = $res3->mobile;
$customer_phone = $res3->phone;
$customer_email = $res3->email;
$customer_country = get_country($res3->country_id);
$customer_state = get_state($res3->state_id);
$customer_city = $res3->city;
$customer_address = $res3->address;
$customer_postcode = $res3->postcode;
$customer_address_parts = array_filter([
  trim((string)$customer_address),
  trim((string)$customer_city),
  trim((string)$customer_state),
  trim((string)$customer_country),
  trim((string)$customer_postcode),
]);
$shipping_address_parts = [];
$print_store_id = (int)($res3->store_id ?? get_current_store_id());
$print_shipping_address = '';
if($this->db->table_exists('db_online_orders') && $this->db->field_exists('customer_address', 'db_online_orders')){
  $onlineOrderRow = null;
  if($this->db->field_exists('online_order_id', 'db_sales')){
    $saleOrderRow = $this->db->select('online_order_id')->where('id', (int)$sales_id)
      ->where('store_id', $print_store_id)->get('db_sales')->row();
    $onlineOrderId = (int)($saleOrderRow->online_order_id ?? 0);
    if($onlineOrderId > 0){
      $onlineOrderRow = $this->db->select('customer_address')->where('id', $onlineOrderId)
        ->where('store_id', $print_store_id)->get('db_online_orders')->row();
    }
  }
  if(!$onlineOrderRow && $this->db->field_exists('sales_id', 'db_online_orders')){
    $onlineOrderRow = $this->db->select('customer_address')->where('sales_id', (int)$sales_id)
      ->where('store_id', $print_store_id)->order_by('id', 'desc')->limit(1)->get('db_online_orders')->row();
  }
  if(!$onlineOrderRow && $this->db->field_exists('order_code', 'db_online_orders')){
    $orderCodes = array_values(array_unique(array_filter([
      trim((string)($res3->sales_code ?? '')),
      trim((string)($res3->reference_no ?? ''))
    ])));
    if($orderCodes){
      $legacyQuery = $this->db->select('customer_address')->where('store_id', $print_store_id)
        ->where_in('order_code', $orderCodes);
      if($this->db->field_exists('sales_id', 'db_online_orders')){
        $legacyQuery->group_start()->where('sales_id', 0)->or_where('sales_id IS NULL', null, false)->group_end();
      }
      $onlineOrderRow = $legacyQuery->order_by('id', 'desc')->limit(1)->get('db_online_orders')->row();
    }
  }
  $print_shipping_address = trim((string)($onlineOrderRow->customer_address ?? ''));
}
if($print_shipping_address !== ''){
  $shipping_address_parts = [$print_shipping_address];
} else {
  $saleShippingId = 0;
  if($this->db->field_exists('shippingaddress_id', 'db_sales')){
    $saleAddressRow = $this->db->select('shippingaddress_id')->where('id', (int)$sales_id)
      ->where('store_id', $print_store_id)->get('db_sales')->row();
    $saleShippingId = (int)($saleAddressRow->shippingaddress_id ?? 0);
  }
  if($saleShippingId <= 0) $saleShippingId = (int)($res3->shippingaddress_id ?? 0);
  if($saleShippingId > 0 && $this->db->table_exists('db_shippingaddress')){
    $shippingFields = $this->db->select('a.address,a.city,a.postcode,s.state,c.country')
      ->from('db_shippingaddress a')->join('db_states s', 's.id = a.state_id', 'left')
      ->join('db_country c', 'c.id = a.country_id', 'left')->where('a.id', $saleShippingId);
    if($this->db->field_exists('store_id', 'db_shippingaddress')) $shippingFields->where('a.store_id', $print_store_id);
    $shippingRow = $shippingFields->get()->row();
    if($shippingRow){
      $shipping_address_parts = array_values(array_filter([
        trim((string)($shippingRow->address ?? '')),
        trim((string)($shippingRow->city ?? '')),
        trim((string)($shippingRow->state ?? '')),
        trim((string)($shippingRow->country ?? '')),
        trim((string)($shippingRow->postcode ?? '')),
      ]));
    }
  }
}
$customer_gst_no = $res3->gstin;
$customer_tax_number = $res3->tax_number;
$sales_date = $res3->sales_date;
$due_date = $res3->due_date;
$created_time = $res3->created_time;
$reference_no = $res3->reference_no;
$sales_code = $res3->sales_code;
$sales_note = $res3->sales_note;
$display_sales_note = function_exists('mp_invoice_note_without_dosage')
  ? mp_invoice_note_without_dosage($sales_note)
  : $sales_note;
$sales_status = $res3->sales_status;
$created_by = $res3->created_by;

$previous_due = $res3->sales_due - ($res3->grand_total - $res3->paid_amount);
$previous_due = ($previous_due > 0) ? $previous_due : 0;
$total_due = $res3->sales_due;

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
$shipping_fee=(float)($res3->shipping_fee ?? 0);
$shipping_label=(string)($res3->shipping_label ?? '');
$other_charges_input = $res3->other_charges_input;
$other_charges_tax_id = $res3->other_charges_tax_id;
$other_charges_amt = $res3->other_charges_amt;
$paid_amount = $res3->paid_amount;
$discount_to_all_input = $res3->discount_to_all_input;
$discount_to_all_type = $res3->discount_to_all_type;
$discount_to_all_type = ($discount_to_all_type == 'in_percentage') ? '%' : 'Fixed';
$tot_discount_to_all_amt = $res3->tot_discount_to_all_amt;
$round_off = $res3->round_off;
$payment_status = $res3->payment_status;

$confirmed_payment_filter = $this->db->field_exists('confirmation_status','db_salespayments') ? ' AND COALESCE(confirmation_status,1)=1' : '';
$q_payments = $this->db->query('SELECT * FROM db_salespayments WHERE sales_id=? AND store_id=? AND status=1'.$confirmed_payment_filter.' ORDER BY id', [(int)$sales_id,(int)$res1->id]);
$first_payment = $q_payments->row();

// Map payment-mode codes (and legacy names) to human-readable names
$pm_map = [];
foreach($this->db->where('store_id', get_current_store_id())->where('status', 1)->get('db_payment_modes')->result() as $pm){
    $pm_map[strtolower($pm->code)] = $pm->name;
    $pm_map[strtolower($pm->name)] = $pm->name;
}
$payment_method = ($q_payments->num_rows() > 0) ? ($pm_map[strtolower($first_payment->payment_type)] ?? payment_mode_label($first_payment->payment_type)) : 'Unpaid';
$payment_note_display = '';
if($q_payments->num_rows() > 0 && !empty($first_payment->payment_note)){
    $pn = $first_payment->payment_note;
    $payment_note_display = (stripos($pn, 'via') !== false) ? 'Created ' . strstr($pn, 'via') : $pn;
}
$paid_amount = 0;
foreach($q_payments->result() as $p){ $paid_amount += $p->payment; }
if($sales_status==='Final') $payment_status = $paid_amount >= $grand_total ? 'Paid' : ($paid_amount > 0 ? 'Partial' : 'Unpaid');

$logo_data = mp_store_logo_round_base64($store_logo, 120);
?>

<?php if($plant_banner_enabled) $this->load->view('oil_processing/document_banner', array('document_kind'=>'invoice')); ?>
<table class="header" width="100%">
  <tr>
    <?php if(!$plant_banner_enabled): ?>
    <td class="logo" width="100">
      <?php if(!empty($logo_data)): ?>
        <img src="<?= $logo_data; ?>" width="100" height="100" alt="store logo">
      <?php endif; ?>
    </td>
    <td class="info">
      <table class="info-table">
        <tr><td class="store-name"><?= $store_name; ?></td></tr>
        <tr><td class="store-meta">
          <?php if(!empty(trim($company_address))): ?><?= $company_address; ?>, <?php endif; ?>
          <?php if(!empty($company_city)): ?><?= $company_city; ?><?php endif; ?>
          <?php if(!empty(trim($company_postcode))): ?> - <?= $company_postcode; ?><?php endif; ?>
        </td></tr>
        <tr><td class="store-meta">
          <?php if(!empty(trim($company_mobile))): ?>Phone: <?= $company_mobile; ?> <?php endif; ?>
        </td></tr>
        <?php if(!empty($company_email) || !empty($store_website)): ?>
        <tr><td class="store-meta">
          <?php if(!empty($company_email)): ?>Email: <?= $company_email; ?><?php endif; ?>
          <?php if(!empty($company_email) && !empty($store_website)): ?> | <?php endif; ?>
          <?php if(!empty($store_website)): ?><?= $store_website; ?><?php endif; ?>
        </td></tr>
        <?php endif; ?>
      </table>
    </td>
    <?php endif; ?>
    <td class="meta" width="140">
      <table class="meta-table">
        <tr><td class="meta-label"><?= $this->lang->line('invoice'); ?></td></tr>
        <tr><td class="meta-value"><?= $sales_code; ?></td></tr>
        <tr><td class="meta-label" style="padding-top: 8px;"><?= $this->lang->line('date'); ?></td></tr>
        <tr><td class="meta-sm"><?= show_date($sales_date); ?></td></tr>
        <?php if(!empty($due_date)): ?>
        <tr><td class="meta-label" style="padding-top: 8px;"><?= $this->lang->line('due_date'); ?></td></tr>
        <tr><td class="meta-sm"><?= show_date($due_date); ?></td></tr>
        <?php endif; ?>
      </table>
    </td>
  </tr>
</table>

<table class="parties">
  <tr>
    <td>
      <div class="party-name" style="font-size:11pt; font-weight:bold; color:#111827;"><?= $customer_name; ?></div>
      <div class="party-detail" style="font-size:8pt; color:#6b7280; line-height:1.4; margin-top:2px;">
        <?php if(!empty($customer_mobile)): ?><?= $this->lang->line('mobile'); ?>: <?= $customer_mobile; ?><?php endif; ?>
        <?php if(!empty($customer_mobile) && !empty($customer_email)): ?> | <?php endif; ?>
        <?php if(!empty($customer_email)): ?>Email: <?= $customer_email; ?><?php endif; ?>
        <?php if(!empty($customer_address_parts)): ?><br><?= $this->lang->line('address'); ?>: <?= htmlspecialchars(implode(', ', $customer_address_parts), ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
        <?php if(!empty($shipping_address_parts)): ?><br><strong>Shipping:</strong> <?= htmlspecialchars(implode(', ', $shipping_address_parts), ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
        <?php if(!empty($customer_gst_no) && gst_number()): ?> | <?= $this->lang->line('gst_number'); ?>: <?= $customer_gst_no; ?><?php endif; ?>
      </div>
    </td>
    <td style="text-align: right;">
      <div class="party-title" style="font-size:8pt; color:#6b7280; text-transform:uppercase;"><?= $this->lang->line('payment_status'); ?></div>
      <?php $status_text = trim((string)$payment_status); $method_text = trim((string)$payment_method); ?>
      <div class="party-name" style="font-size:11pt; font-weight:bold; color:#111827; margin-top:2px;">
        <?= htmlspecialchars($status_text, ENT_QUOTES, 'UTF-8'); ?><?php if($method_text !== '' && strcasecmp($method_text, $status_text) !== 0): ?> : <?= htmlspecialchars($method_text, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
      </div>
      <?php if(!empty($payment_note_display)): ?>
      <div class="party-detail" style="font-size:8pt; color:#6b7280; margin-top:2px;">Note: <?= $payment_note_display; ?></div>
      <?php endif; ?>
    </td>
  </tr>
</table>

<table class="items">
  <thead>
    <tr>
      <th class="sl">#</th>
      <th><?= $this->lang->line('description'); ?></th>
      <th class="qty"><?= $this->lang->line('qty'); ?></th>
      <th class="num"><?= $this->lang->line('rate'); ?></th>
      <th class="num"><?= $this->lang->line('amount'); ?></th>
    </tr>
  </thead>
  <tbody>
    <?php
    $i = 1;
    $tot_qty = 0;
    $tot_tax_amt = 0;
    $tot_discount_amt = 0;
    $tot_total_cost = 0;

    $this->db->select("COALESCE(NULLIF(TRIM(a.description),''),NULLIF(TRIM(c.description),''),'') AS description, c.item_name, a.sales_qty, a.tax_type,
                       a.price_per_unit, b.tax, b.tax_name, a.tax_amt,
                       a.discount_input, a.discount_amt, a.unit_total_cost,
                       a.total_cost, d.unit_name, c.sku, c.hsn");
    $this->db->where("a.sales_id", $sales_id);
    $this->db->from("db_salesitems a");
    $this->db->join("db_tax b", "b.id=a.tax_id", "left");
    $this->db->join("db_items c", "c.id=a.item_id", "left");
    $this->db->join("db_units d", "d.id=c.unit_id", "left");
    $q2 = $this->db->get();

    foreach($q2->result() as $res2){
                $res2->total_cost=mp_document_line_amount($res2,'sales_qty',$hasLegacyLineAmount);
        $discount = (empty($res2->discount_input) || $res2->discount_input == 0) ? '0' : $res2->discount_input . '%';
    ?>
    <tr>
      <td class="sl"><?= $i++; ?></td>
      <td>
        <?= $res2->item_name; ?>
        <?php if(!empty($res2->description)): ?><br><small style="font-size: 8pt; color: #6b7280;">[<?= nl2br(htmlspecialchars(mp_catalogue_name($res2->description), ENT_QUOTES, 'UTF-8')); ?>]</small><?php endif; ?>
      </td>
      <td class="qty"><?= format_qty($res2->sales_qty); ?></td>
      <td class="num"><?= $CI->currency($res2->unit_total_cost); ?></td>
      <td class="num"><?= $CI->currency($res2->total_cost); ?></td>
    </tr>
    <?php
        $tot_qty += $res2->sales_qty;
        $tot_tax_amt += $res2->tax_amt;
        $tot_discount_amt += $res2->discount_amt;
        $tot_total_cost += $res2->total_cost;
    }
    ?>
  </tbody>
</table>

<table class="totals">
  <tr>
    <td valign="top" style="padding-right: 10px; font-size: 9pt; color: #374151;">
      <?php if($invoice_bank_account && ($invoice_bank_name !== '' || $invoice_account_name !== '' || $invoice_bank_number !== '')): ?>
        <strong><?= $this->lang->line('bank_details'); ?>:</strong><br>
        <?php if($invoice_bank_name !== ''): ?><div><strong>Bank Name:</strong> <?= htmlspecialchars($invoice_bank_name, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
        <?php if($invoice_account_name !== ''): ?><div><strong>Account Name:</strong> <?= htmlspecialchars($invoice_account_name, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
        <?php if($invoice_bank_number !== ''): ?><div><strong>Account Number:</strong> <?= htmlspecialchars($invoice_bank_number, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <?php endif; ?>
    </td>
    <td align="right" valign="top" style="white-space: nowrap; text-align: right; width: 50%; vertical-align: top;">
      <table class="totals-inner">
        <tr><td class="label"><?= $this->lang->line('subtotal'); ?></td><td class="value"><?= $CI->currency($subtotal); ?></td></tr>
        <tr><td class="label"><?= $this->lang->line('other_charges'); ?></td><td class="value"><?= $CI->currency($other_charges_amt); ?></td></tr>
        <?php if(!empty($coupon_code)): ?>
        <tr><td class="label"><?= $this->lang->line('couponDiscount'); ?> <?= ($coupon_type == 'Percentage') ? $coupon_value . '%' : '[Fixed]'; ?></td><td class="value"><?= $CI->currency($coupon_amt); ?></td></tr>
        <?php endif; ?>
        <?php if(!empty($tot_discount_to_all_amt) && $tot_discount_to_all_amt != 0): ?>
        <tr><td class="label"><?= $this->lang->line('discount'); ?> <?= ($discount_to_all_type == '%') ? $discount_to_all_input . '%' : '[Fixed]'; ?></td><td class="value"><?= $CI->currency($tot_discount_to_all_amt); ?></td></tr>
        <?php endif; ?>
        <tr><td class="label"><?= $this->lang->line('round_off'); ?></td><td class="value"><?= $CI->currency($round_off); ?></td></tr>
        <?php if(!empty($tot_tax_amt) && $tot_tax_amt != 0): ?>
        <tr><td class="label"><?= $this->lang->line('tax'); ?></td><td class="value"><?= $CI->currency($tot_tax_amt); ?></td></tr>
        <?php endif; ?>
        <?php if($shipping_fee > 0): ?>
        <tr><td class="label">Shipping<?= $shipping_label!=='' ? ' ('.htmlspecialchars($shipping_label).')' : ''; ?></td><td class="value"><?= $CI->currency($shipping_fee); ?></td></tr>
        <?php endif; ?>
        <tr class="grand"><td class="label"><?= $this->lang->line('grand_total'); ?></td><td class="value"><?= $CI->currency($grand_total); ?></td></tr>
        <tr><td class="label"><?= $this->lang->line('paid_amount'); ?></td><td class="value"><?= $CI->currency($paid_amount); ?></td></tr>
        <?php $balance = $grand_total - $paid_amount; if($balance > 0): ?>
        <tr><td class="label">Balance Due</td><td class="value"><?= $CI->currency($balance); ?></td></tr>
        <?php endif; ?>
      </table>
    </td>
  </tr>
</table>

<?php if(!empty($invoice_payment_url) && $sales_status === 'Final' && ($grand_total - $paid_amount) > 0): ?>
<table class="note-table" style="margin-top: 14px; page-break-inside: avoid;">
  <tr><td style="background:#eff6ff; border-color:#bfdbfe;">
    <strong>Pay your outstanding balance</strong><br>
    <span>Pay the outstanding balance securely online:</span><br>
    <a href="<?= htmlspecialchars($invoice_payment_url, ENT_QUOTES, 'UTF-8'); ?>" style="display:inline-block; margin-top:6px; padding:8px 14px; background:#155eef; color:#ffffff; font-weight:bold; text-decoration:none; border-radius:4px;">
      Pay with MartPoint
    </a>
  </td></tr>
</table>
<?php endif; ?>

<?php if(!empty($download_url) && $q_payments->num_rows() > 0): ?>
<table class="items" style="margin-top: 14px;">
  <thead>
    <tr>
      <th class="sl">#</th>
      <th><?= $this->lang->line('date'); ?></th>
      <th><?= $this->lang->line('payment_type'); ?></th>
      <th><?= $this->lang->line('account'); ?></th>
      <th><?= $this->lang->line('payment_note'); ?></th>
      <th class="num"><?= $this->lang->line('payment'); ?></th>
    </tr>
  </thead>
  <tbody>
    <?php $pi=1; foreach($q_payments->result() as $p): ?>
    <tr>
      <td class="sl"><?= $pi++; ?></td>
      <td><?= show_date($p->payment_date); ?></td>
      <td>
        <?= htmlspecialchars($pm_map[strtolower($p->payment_type)] ?? payment_mode_label($p->payment_type), ENT_QUOTES, 'UTF-8'); ?>
        <?php if(!empty($p->cheque_number)): ?><br><small>Cheque no.: <?= $p->cheque_number; ?></small><?php endif; ?>
      </td>
      <td><?= get_account_name($p->account_id); ?></td>
      <td><?= $p->payment_note; ?></td>
      <td class="num"><?= $CI->currency($p->payment); ?></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<table class="note-table">
  <tr><td>
    <strong><?= $this->lang->line('amount_in_words'); ?>:</strong>
    <?= no_to_words($grand_total); ?> Only
  </td></tr>
</table>

<?php if(!empty(trim($display_sales_note)) && trim($display_sales_note) !== 'Created via MartPoint Assist'): ?>
<table class="note-table" style="margin-top: 10px;">
  <tr><td><strong><?= htmlspecialchars(mp_invoice_note_label(), ENT_QUOTES, 'UTF-8'); ?>:</strong> <?= nl2br(htmlspecialchars($display_sales_note, ENT_QUOTES, 'UTF-8')); ?></td></tr>
</table>
<?php endif; ?>

<?php if(!empty($invoice_terms)): ?>
<table class="note-table" style="margin-top: 10px;">
  <tr><td><strong><?= $this->lang->line('invoice_terms_and_conditions'); ?>:</strong> <?= nl2br(htmlspecialchars(html_entity_decode((string)$invoice_terms, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8')); ?></td></tr>
</table>
<?php endif; ?>

<?php $this->load->view('partials/document_signature'); ?>

<table class="footer-table">
  <tr><td>
    <?= !empty($sales_invoice_footer_text) ? $sales_invoice_footer_text : $this->lang->line('thank_you_for_your_business'); ?><br>
    <?= $this->lang->line('this_is_a_computer_generated_invoice'); ?>
  </td></tr>
</table>

<?php if(!empty($download_url)): ?>
<div style="position:fixed; bottom:0; left:0; right:0; text-align:center; padding:14px; background:#f3f4f6; border-top:1px solid #e5e7eb; font-family: system-ui, sans-serif; z-index:100;">
  <a href="<?= $download_url; ?>" style="display:inline-block; padding:12px 22px; background:#111827; color:#fff; border-radius:6px; text-decoration:none; font-weight:600;">Download PDF</a>
</div>
<?php endif; ?>

</body>
</html>
