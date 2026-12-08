<!-- Help Center — desktop content for mp_layout -->
<style>
  .mp-help-wrap { width: min(100%, 1180px); margin: 0 auto; padding: clamp(16px, 3vw, 32px); }
  .mp-help-wrap h2 { margin: 0 0 8px; font-size: clamp(22px, 2.4vw, 28px); line-height: 1.2; font-weight: 700; color: #0F172A; }
  .mp-help-wrap .lead { color: #64748B; margin: 0 0 24px; font-size: 15px; }
  .mp-folder-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap: 14px; margin-bottom: 24px; }
  .mp-folder-grid-detailed { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .mp-guide-section-label { grid-column: 1 / -1; margin: 4px 0 0; font-size: 16px; font-weight: 700; color: #0F172A; }
  .mp-folder-card { display: flex; align-items: flex-start; gap: 14px; min-width: 0; padding: 18px; background: #fff; border: 1px solid #E2E8F0; border-radius: 14px; color: #0F172A; text-decoration: none; box-shadow: 0 1px 3px rgba(0,0,0,0.04); transition: transform .15s, box-shadow .15s; }
  .mp-folder-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,87,255,0.08); border-color: #0057FF; }
  .mp-folder-card .icon { width: 52px; height: 52px; border-radius: 14px; background: rgba(0,87,255,0.08); color: #0057FF; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
  .mp-folder-card .text { flex: 1; min-width: 0; }
  .mp-folder-card .title { font-weight: 700; font-size: 16px; line-height: 1.35; margin-bottom: 4px; overflow-wrap: anywhere; }
  .mp-folder-card .desc { font-size: 13px; color: #64748B; line-height: 1.5; }
  .mp-folder-card.locked { opacity: .65; background: #F8FAFC; cursor: default; }
  .mp-folder-card.locked .icon { background: #E2E8F0; color: #57534E; }
  .mp-folder-card.locked .badge { display: inline-block; margin-left: 8px; padding: 2px 8px; border-radius: 999px; background: #E2E8F0; color: #57534E; font-size: 10px; font-weight: 600; text-transform: uppercase; }
  .mp-support-cta { display: inline-flex; align-items: center; gap: 10px; padding: 14px 22px; background: #0057FF; color: #fff; border-radius: 12px; text-decoration: none; font-weight: 600; }
  .mp-support-cta:hover { background: #0044CC; }
  @media (max-width: 900px) { .mp-folder-grid-detailed { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 600px) { .mp-folder-grid, .mp-folder-grid-detailed { grid-template-columns: minmax(0, 1fr); gap: 10px; } .mp-folder-card { padding: 14px; } .mp-folder-card .icon { width: 44px; height: 44px; border-radius: 12px; font-size: 19px; } }
</style>

<?php $this->load->helper('industry_guide'); $industry_guide = mp_industry_guide(); ?>
<?php $industry_type = function_exists('mp_get_store_profile') ? (mp_get_store_profile()['industry_type'] ?? '') : ''; ?>
<div class="mp-help-wrap">
  <h2>Help Center</h2>
  <p class="lead"><?= $industry_guide ? 'Start with your industry walkthrough, then use the standard guides for shared tasks.' : 'Guides and support resources for MartPoint.'; ?></p>

  <div class="mp-folder-grid">
    <?php if($industry_guide): ?>
    <h3 class="mp-guide-section-label">Your industry walkthrough</h3>
    <a href="<?= base_url('docs/product-design/customer-guide/'.$industry_guide['file']); ?>" target="_blank" rel="noopener" class="mp-folder-card">
      <div class="icon"><i class="fa <?= htmlspecialchars($industry_guide['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i></div>
      <div class="text"><div class="title"><?= htmlspecialchars($industry_guide['title'], ENT_QUOTES, 'UTF-8'); ?></div><div class="desc"><?= htmlspecialchars($industry_guide['description'], ENT_QUOTES, 'UTF-8'); ?></div></div>
    </a>
    <?php if($industry_guide['pdf']): ?><a href="<?= base_url('docs/product-design/customer-guide/'.$industry_guide['pdf']); ?>" target="_blank" rel="noopener" class="mp-folder-card">
      <div class="icon"><i class="fa fa-file-pdf-o"></i></div>
      <div class="text"><div class="title">Download industry guide (PDF)</div><div class="desc">Printable walkthrough for your team.</div></div>
    </a><?php endif; ?>
    <?php endif; ?>
    <h3 class="mp-guide-section-label">Shared guides</h3>
    <a href="<?= base_url('docs/product-design/customer-guide/index.html?industry='.rawurlencode($industry_type)); ?>" target="_blank" rel="noopener" class="mp-folder-card">
      <div class="icon"><i class="fa fa-users"></i></div>
      <div class="text">
        <div class="title">Customer Guide</div>
        <div class="desc">General user manual, purchasing, invoices and reports for shared tasks.</div>
      </div>
    </a>

    <?php if(!$industry_guide): ?>
    <a href="<?= base_url('docs/product-design/customer-guide/cashier-guide.html'); ?>" target="_blank" rel="noopener" class="mp-folder-card">
      <div class="icon"><i class="fa fa-calculator"></i></div>
      <div class="text">
        <div class="title">Cashier Guide</div>
        <div class="desc">POS, payment, receipts, holds, returns, and password changes.</div>
      </div>
    </a>

    <div class="mp-folder-card locked">
      <div class="icon"><i class="fa fa-cogs"></i></div>
      <div class="text">
        <div class="title">Technical Guide <span class="badge">Internal</span></div>
        <div class="desc">Installation and technology documentation for internal use only.</div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <h3 class="mp-guide-section-label" style="margin:0 0 14px;">More shared guides</h3>
  <div class="mp-folder-grid mp-folder-grid-detailed" style="margin-bottom: 28px;">
    <a href="<?= base_url('docs/product-design/customer-guide/user-manual.html'); ?>" target="_blank" rel="noopener" class="mp-folder-card">
      <div class="icon"><i class="fa fa-book"></i></div>
      <div class="text">
        <div class="title">User Manual</div>
      </div>
    </a>
    <a href="<?= base_url('docs/product-design/customer-guide/sales.html'); ?>" target="_blank" rel="noopener" class="mp-folder-card">
      <div class="icon"><i class="fa fa-shopping-cart"></i></div>
      <div class="text">
        <div class="title">Sales</div><div class="desc">Create a sale, take payment, and manage receipts or returns.</div>
      </div>
    </a>
    <a href="<?= base_url('docs/product-design/customer-guide/purchase.html'); ?>" target="_blank" rel="noopener" class="mp-folder-card">
      <div class="icon"><i class="fa fa-cart-arrow-down"></i></div>
      <div class="text">
        <div class="title">Purchases</div><div class="desc">Record supplier orders, received goods, and payments.</div>
      </div>
    </a>
    <a href="<?= base_url('docs/product-design/customer-guide/shipping-creation-guide.html'); ?>" target="_blank" rel="noopener" class="mp-folder-card">
      <div class="icon"><i class="fa fa-truck"></i></div>
      <div class="text"><div class="title">Shipping</div><div class="desc">Set delivery methods and shipping fees.</div></div>
    </a>
    <a href="<?= base_url('docs/product-design/customer-guide/products.html'); ?>" target="_blank" rel="noopener" class="mp-folder-card">
      <div class="icon"><i class="fa fa-cubes"></i></div>
      <div class="text">
        <div class="title">Products &amp; Catalogue</div><div class="desc">Add products and maintain prices, stock, and variants.</div>
      </div>
    </a>
    <a href="<?= base_url('docs/product-design/customer-guide/barcode-labels-guide.html'); ?>" target="_blank" rel="noopener" class="mp-folder-card">
      <div class="icon"><i class="fa fa-barcode"></i></div>
      <div class="text"><div class="title">Barcode, Batch &amp; Labels</div><div class="desc">Set up sizes, record batches, and print labels.</div></div>
    </a>
    <?php if($industry_type !== 'oil_processing_plant'): ?><a href="<?= base_url('docs/product-design/customer-guide/services.html'); ?>" target="_blank" rel="noopener" class="mp-folder-card">
      <div class="icon"><i class="fa fa-scissors"></i></div>
      <div class="text">
        <div class="title">Services</div><div class="desc">Create and manage service items and packages.</div>
      </div>
    </a><?php endif; ?>
    <a href="<?= base_url('docs/product-design/customer-guide/reports.html'); ?>" target="_blank" rel="noopener" class="mp-folder-card">
      <div class="icon"><i class="fa fa-pie-chart"></i></div>
      <div class="text">
        <div class="title">Reports</div><div class="desc">Review sales, stock, and account activity.</div>
      </div>
    </a>
  </div>

  <a href="<?= base_url('dashboard/support'); ?>" class="mp-support-cta"><i class="fa fa-life-ring"></i> Go to Support</a>
</div>

<script>
if (matchMedia('(max-width:768px)').matches || matchMedia('(max-width:1024px) and (orientation:portrait)').matches) {
  location.replace(<?= json_encode(base_url('mobile/help')); ?>);
}
</script>
