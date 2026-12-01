<!DOCTYPE html>
<html lang='en'>
<head>
  <meta charset='utf-8'>
<?php $this->load->view('comman/app_icons'); ?>
  <meta http-equiv='Cache-Control' content='no-cache, no-store, must-revalidate'>
  <meta http-equiv='Pragma' content='no-cache'>
  <meta http-equiv='Expires' content='0'>
  <meta name='viewport' content='width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover'>
  <title><?= $store_name ?? $SITE_TITLE ?? 'MartPoint'; ?> — <?= htmlspecialchars($item->item_name); ?></title>
  <link rel='stylesheet' href='<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css'>
  <style>
    :root { --mp-primary: #0057FF; --mp-primary-dark: #0044CC; --mp-bg: #F1F5F9; --mp-surface: #FFFFFF; --mp-text: #0F172A; --mp-muted: #64748B; --mp-border: #E2E8F0; --mp-success: #10B981; --mp-danger: #EF4444; --mp-warning: #F59E0B; --mp-info: #3B82F6; --mp-ink: #1E293B; --safe-bottom: env(safe-area-inset-bottom, 0px); }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: var(--mp-bg); color: var(--mp-text); height: 100%; overscroll-behavior: none; -webkit-tap-highlight-color: transparent; }
    #app { max-width: 430px; margin: 0 auto; background: var(--mp-surface); min-height: 100vh; position: relative; }
    .screen { padding: 12px 12px 120px; }
    .topbar { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; padding-top: 8px; }
    .topbar .back { color: var(--mp-primary); font-size: 20px; text-decoration: none; }
    .topbar .topbar-titles { flex: 1; min-width: 0; }
    .topbar .store-name { font-size: 11px; color: var(--mp-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 2px; }
    .topbar h1 { font-size: 20px; font-weight: 700; margin: 0; }
    .card { background: #fff; border-radius: 14px; padding: 14px; margin-bottom: 12px; border: 1px solid var(--mp-border); }
    .hero { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 12px; }
    .hero .avatar { width: 56px; height: 56px; border-radius: 14px; background: var(--mp-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: 700; flex-shrink: 0; }
    .hero .info { flex: 1; min-width: 0; }
    .hero .name { font-size: 18px; font-weight: 700; margin-bottom: 4px; }
    .hero .meta { font-size: 12px; color: var(--mp-muted); line-height: 1.4; }
    .kpi-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .kpi { padding: 14px; border-radius: 12px; background: var(--mp-bg); }
    .kpi .label { font-size: 11px; color: var(--mp-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.3px; margin-bottom: 6px; }
    .kpi .value { font-size: 18px; font-weight: 700; color: var(--mp-ink); }
    .kpi .value.success { color: var(--mp-success); }
    .kpi .value.danger { color: var(--mp-danger); }
    .section-title { font-size: 15px; font-weight: 700; margin: 18px 0 10px; }
    .info-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--mp-border); font-size: 14px; }
    .info-row:last-child { border-bottom: none; }
    .info-row .label { color: var(--mp-muted); }
    .info-row .value { font-weight: 600; text-align: right; }
    .activity-item { display: flex; gap: 12px; padding: 14px 0; border-bottom: 1px solid var(--mp-border); }
    .activity-item:last-child { border-bottom: none; }
    .activity-icon { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; color: #fff; flex-shrink: 0; }
    .activity-icon.sale { background: var(--mp-danger); }
    .activity-icon.purchase { background: var(--mp-success); }
    .activity-icon.adjustment { background: var(--mp-warning); }
    .activity-icon.transfer { background: var(--mp-info); }
    .activity-body { flex: 1; min-width: 0; }
    .activity-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; }
    .activity-type { font-weight: 600; font-size: 14px; }
    .activity-qty { font-weight: 700; font-size: 15px; }
    .activity-qty.sale { color: var(--mp-danger); }
    .activity-qty.purchase { color: var(--mp-success); }
    .activity-qty.adjustment { color: var(--mp-warning); }
    .activity-qty.transfer { color: var(--mp-info); }
    .activity-date { font-size: 12px; color: var(--mp-muted); margin-bottom: 2px; }
    .activity-ref { font-size: 12px; color: var(--mp-muted); margin-bottom: 2px; }
    .activity-party { font-size: 12px; color: var(--mp-ink); margin-bottom: 2px; }
    .activity-note { font-size: 11px; color: var(--mp-muted); }
    .empty-state { text-align: center; padding: 40px 20px; color: var(--mp-muted); font-size: 13px; }
    .empty-state i { font-size: 48px; margin-bottom: 12px; display: block; color: var(--mp-border); }
    .variant-list { margin-top: 12px; }
    .variant-item { display: flex; justify-content: space-between; align-items: flex-start; padding: 10px 0; border-bottom: 1px solid var(--mp-border); }
    .variant-item:last-child { border-bottom: none; }
    .variant-item .v-name { font-weight: 600; font-size: 14px; }
    .variant-item .v-meta { font-size: 12px; color: var(--mp-muted); margin-top: 2px; }
    .variant-item .v-right { text-align: right; flex-shrink: 0; }
    .variant-item .v-price { font-weight: 700; color: var(--mp-primary); }
    .variant-item .v-mrp { font-size: 12px; color: var(--mp-muted); margin-top: 2px; }
    .variant-item .v-stock { font-size: 12px; color: var(--mp-muted); margin-top: 2px; }
    @media (min-width: 600px) { #app { max-width: 100%; margin: 0; } .screen { padding: 16px 16px 120px; } }
    @media (min-width: 1024px) { .screen { padding: 24px 48px 140px; } }
  </style>
</head>
<body>
  <div id='app'>
    <section class='screen'>
      <div class='topbar'>
        <a href='<?= base_url('mobile/catalogue'); ?>' class='back'><i class='fa fa-chevron-left'></i></a>
        <div class='topbar-titles'>
          <div class='store-name'><?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint'); ?></div>
          <h1>Product Details</h1>
        </div>
      </div>

      <div class='card'>
        <div class='hero'>
          <div class='avatar'><i class='fa fa-cube'></i></div>
          <div class='info'>
            <div class='name'><?= htmlspecialchars($item->item_name); ?></div>
            <div class='meta'>
              <?= htmlspecialchars($item->item_code ?: '-'); ?> <?= !empty($item->custom_barcode) ? ' · ' . htmlspecialchars($item->custom_barcode) : ''; ?><br>
              <?= htmlspecialchars($category->category_name ?? 'No category'); ?><?= !empty($brand->brand_name) ? ' · ' . htmlspecialchars($brand->brand_name) : ''; ?>
            </div>
          </div>
        </div>

        <div class='kpi-grid'>
          <div class='kpi'>
            <div class='label'>Stock</div>
            <div class='value <?= (float)$item->stock <= 0 ? 'danger' : 'success'; ?>'><?= number_format((float)$item->stock, 0); ?></div>
          </div>
          <div class='kpi'>
            <div class='label'><?= mp_feature_enabled('auto_retail_markup') ? 'Retail Price' : 'Sales Price'; ?></div>
            <div class='value'><?= mp_feature_enabled('auto_retail_markup') ? ((float)($item->mrp ?? 0) > 0 ? store_number_format($item->mrp) : '—') : store_number_format($item->sales_price); ?></div>
          </div>
          <?php if((float)$item->online_price > 0): ?>
            <div class='kpi'>
              <div class='label'>Online Price</div>
              <div class='value'><?= store_number_format($item->online_price); ?></div>
            </div>
          <?php endif; ?>
          <?php if((float)$item->discount > 0): ?>
            <div class='kpi'>
              <div class='label'>Discount</div>
              <div class='value'><?= strtolower((string)$item->discount_type) === 'finalprice' ? 'Final sale price ' . store_number_format((float)$item->discount) : (($item->discount_type == 'Percentage' ? 'Percentage off ' : 'Amount off ') . store_number_format((float)$item->discount) . ($item->discount_type == 'Percentage' ? '%' : '')); ?></div>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class='card'>
        <div class='section-title' style='margin-top:0;'>Product Info</div>
        <div class='info-row'><span class='label'>Category</span><span class='value'><?= htmlspecialchars($category->category_name ?? '-'); ?></span></div>
        <div class='info-row'><span class='label'>Brand</span><span class='value'><?= htmlspecialchars($brand->brand_name ?? '-'); ?></span></div>
        <div class='info-row'><span class='label'>Code</span><span class='value'><?= htmlspecialchars($item->item_code ?: '-'); ?></span></div>
        <div class='info-row'><span class='label'>Barcode</span><span class='value'><?= htmlspecialchars($item->custom_barcode ?: '-'); ?></span></div>
        <div class='info-row'><span class='label'>Purchase Price</span><span class='value'><?= store_number_format($item->purchase_price); ?></span></div>
        <div class='info-row'><span class='label'><?= mp_feature_enabled('auto_retail_markup') ? 'Retail Price' : 'Sales Price'; ?></span><span class='value'><?= mp_feature_enabled('auto_retail_markup') ? ((float)($item->mrp ?? 0) > 0 ? store_number_format($item->mrp) : '—') : store_number_format($item->sales_price); ?></span></div>
        <div class='info-row'><span class='label'>Online Price</span><span class='value'><?= store_number_format($item->online_price); ?></span></div>
      </div>

      <?php if(!empty($child_items)): ?>
      <div class='section-title'>Variants</div>
      <div class='card variant-list'>
        <?php foreach($child_items as $v): ?>
          <div class='variant-item'>
            <div>
              <div class='v-name'><?= htmlspecialchars($v->variant_name ?? 'Variant'); ?></div>
              <div class='v-meta'><?= htmlspecialchars($v->sku ?: '-'); ?><?= !empty($v->custom_barcode) ? ' · ' . htmlspecialchars($v->custom_barcode) : ''; ?></div>
            </div>
            <div class='v-right'>
              <div class='v-price'><?= store_number_format($v->sales_price); ?></div>
              <?php if((float)$v->mrp > 0): ?>
                <div class='v-mrp'>MRP: <?= store_number_format($v->mrp); ?></div>
              <?php endif; ?>
              <div class='v-stock'><?= number_format((float)$v->stock, 0); ?> in stock</div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class='section-title'>Activity History</div>
      <?php if(!empty($activities)): ?>
        <div class='card'>
          <?php foreach($activities as $a):
            $qtyClass = $a->type == 'Sale' ? 'sale' : ($a->type == 'Purchase' ? 'purchase' : ($a->type == 'Adjustment' ? 'adjustment' : 'transfer'));
            $qtyDisplay = '';
            if($a->type == 'Sale'){ $qtyDisplay = '-' . number_format(abs((float)$a->qty), 0); }
            elseif($a->type == 'Purchase'){ $qtyDisplay = '+' . number_format(abs((float)$a->qty), 0); }
            elseif($a->type == 'Adjustment'){ $qtyDisplay = ((float)$a->qty > 0 ? '+' : '') . number_format((float)$a->qty, 0); }
            else { $qtyDisplay = number_format((float)$a->qty, 0); }
          ?>
            <div class='activity-item'>
              <div class='activity-icon <?= strtolower($a->type); ?>'><i class='fa <?= $a->icon; ?>'></i></div>
              <div class='activity-body'>
                <div class='activity-head'>
                  <div class='activity-type'><?= $a->type; ?></div>
                  <div class='activity-qty <?= $qtyClass; ?>'><?= $qtyDisplay; ?></div>
                </div>
                <div class='activity-date'><?= show_date($a->date); ?></div>
                <div class='activity-ref'><?= htmlspecialchars($a->reference); ?></div>
                <div class='activity-party'><?= htmlspecialchars($a->party); ?></div>
                <?php if(!empty($a->note)): ?>
                  <div class='activity-note'><?= htmlspecialchars($a->note); ?></div>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class='empty-state'>
          <i class='fa fa-history'></i>
          <div>No activity recorded yet. Sales, purchases, adjustments and transfers will appear here.</div>
        </div>
      <?php endif; ?>

      <?php if(permissions('items_edit') || permissions('items_delete')): ?>
      <div class='card' style='padding:12px;'>
        <div style='display:flex; gap:8px;'>
          <?php if(permissions('items_edit')): ?>
            <a href='<?= base_url('mobile/product/' . (int)$item->id); ?>' class='action-btn edit-btn' style='flex:1; text-align:center; padding:12px 0; border-radius:10px; background:var(--mp-primary); color:#fff; font-size:14px; font-weight:600; text-decoration:none;'>Edit Product</a>
          <?php endif; ?>
          <?php if(permissions('items_delete')): ?>
            <button type='button' onclick='deleteProduct(<?= (int)$item->id; ?>, "<?= htmlspecialchars($item->item_name, ENT_QUOTES); ?>")' class='action-btn delete-btn' style='flex:1; padding:12px 0; border-radius:10px; background:#FEF2F2; color:var(--mp-danger); border:1px solid #FECACA; font-size:14px; font-weight:600; cursor:pointer;'>Delete</button>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </section>

    <?php $this->load->view('mobile/bottom_nav', ['active' => 'more']); ?>
  </div>

  <?php $this->load->view('mobile/mp_alert'); ?>
  <?php $this->load->view('mobile/chat'); ?>
  <script>
    function deleteProduct(id, name){
      mpConfirm('Delete "' + name + '"? This action cannot be undone.', function(){
        var formData = new FormData();
        formData.append('q_id', id);
        formData.append('<?= $this->security->get_csrf_token_name(); ?>', '<?= $this->security->get_csrf_hash(); ?>');
        mpFetchJson('<?= base_url('mobile/delete_product'); ?>', {
          method: 'POST',
          body: formData
        })
        .then(function(data){
          if(data.status === 'success'){
            mpSuccess('Product deleted.');
            setTimeout(function(){ window.location.href = '<?= base_url('mobile/catalogue'); ?>'; }, 600);
          } else {
            mpError(data.message || 'The product could not be deleted. Please try again.');
          }
        })
        .catch(function(err){
          mpError(mpErrorText(err));
        });
      }, null, {danger: true, okText: 'Delete'});
    }
  </script>
</body>
</html>
