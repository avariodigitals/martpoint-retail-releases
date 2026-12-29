<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($customer->customer_name.' statement '.date('F Y', strtotime($st['from']))); ?></title>
  <link rel="stylesheet" href="<?= $theme_link; ?>css/tyre-suite.css?v=1">
  <style>
    body { margin:0; background:#fff; color:#0F172A; font-family:Inter,Arial,sans-serif; }
    .sheet { max-width:800px; margin:0 auto; padding:28px 20px; }
    .head { display:flex; justify-content:space-between; gap:24px; margin-bottom:20px; }
    .head h1 { font-size:20px; margin:0 0 4px; } .head p { margin:0; font-size:13px; line-height:1.5; }
    .head img { max-height:56px; max-width:160px; display:block; margin-bottom:8px; }
    .pay { margin-top:20px; font-size:13px; line-height:1.6; }
    @page { margin:14mm; }
    @media print { .sheet { padding:0; max-width:none; } .no-print { display:none; } }
  </style>
</head>
<body><div class="sheet ts">
  <p class="no-print"><button type="button" class="ts-btn is-main" onclick="window.print()">Print or save as PDF</button></p>
  <div class="head">
    <div><?php if (!empty($store->store_logo) && is_file(FCPATH.$store->store_logo)): ?><img src="<?= base_url($store->store_logo); ?>" alt=""><?php endif; ?><h1><?= htmlspecialchars($store->store_name); ?></h1><p><?= htmlspecialchars(implode(', ', array_unique(array_filter(array($store->address, $store->city, $store->state))))); ?><br><?= htmlspecialchars(implode(' · ', array_filter(array($store->mobile, $store->email)))); ?></p></div>
    <div><h1>Statement</h1><p><?= htmlspecialchars($customer->customer_name); ?><br><?= date('d M Y', strtotime($st['from'])); ?> to <?= date('d M Y', strtotime(min($st['to'], date('Y-m-d')))); ?></p></div>
  </div>
  <?php $this->load->view('tyre_suite/fleet_figures'); ?>
  <?php if ($accounts): ?><div class="pay"><strong>Pay to</strong><?php foreach ($accounts as $a): ?><br><?= htmlspecialchars(implode(' · ', array_filter(array($a->bank_name, $a->bank_account_name, $a->bank_account_number)))); ?><?php endforeach; ?></div><?php endif; ?>
</div></body></html>
