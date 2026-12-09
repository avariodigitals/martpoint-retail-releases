<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <?php $this->load->view('comman/app_icons'); ?>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <title><?= htmlspecialchars($SITE_TITLE ?? 'MartPoint', ENT_QUOTES, 'UTF-8'); ?> — Update Customer Contact</title>
  <link rel="stylesheet" href="<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css">
  <style>
    :root { --mp-primary:#0057FF; --mp-bg:#F1F5F9; --mp-text:#0F172A; --mp-muted:#64748B; --mp-border:#E2E8F0; }
    * { box-sizing:border-box; }
    html,body { margin:0; min-height:100%; background:var(--mp-bg); color:var(--mp-text); font-family:Arial,sans-serif; }
    .screen { max-width:620px; margin:0 auto; padding:16px 14px 110px; }
    .topbar { margin-bottom:16px; }
    .store-name { color:var(--mp-muted); font-size:11px; font-weight:700; letter-spacing:.4px; text-transform:uppercase; }
    h1 { margin:4px 0 0; font-size:21px; }
    .card { padding:16px; margin-bottom:12px; border:1px solid var(--mp-border); border-radius:14px; background:#fff; }
    .field { margin-bottom:14px; }
    .field:last-child { margin-bottom:0; }
    label { display:block; margin-bottom:6px; font-size:13px; font-weight:700; }
    input,textarea { width:100%; padding:12px; border:1px solid var(--mp-border); border-radius:10px; font:inherit; }
    textarea { min-height:92px; resize:vertical; }
    input[readonly] { background:#F8FAFC; color:var(--mp-muted); }
    .hint { margin:0 0 14px; color:var(--mp-muted); font-size:12px; }
    .alert { padding:11px 12px; margin-bottom:12px; border-radius:10px; background:#FEF2F2; color:#991B1B; }
    .save { width:100%; padding:14px; border:0; border-radius:10px; background:var(--mp-primary); color:#fff; font-size:15px; font-weight:700; }
    .back { display:inline-block; margin-bottom:12px; color:var(--mp-primary); text-decoration:none; }
  </style>
</head>
<body>
  <main class="screen">
    <a class="back" href="<?= base_url('mobile/customers'); ?>"><i class="fa fa-chevron-left"></i> Customers</a>
    <header class="topbar">
      <div class="store-name"><?= htmlspecialchars($SITE_TITLE ?? 'MartPoint', ENT_QUOTES, 'UTF-8'); ?></div>
      <h1>Update Customer Contact</h1>
    </header>
    <?php if($this->session->flashdata('failed')): ?>
      <div class="alert"><?= htmlspecialchars($this->session->flashdata('failed'), ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <form method="post" action="<?= base_url('customers/cashier_contact_save'); ?>">
      <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
      <input type="hidden" name="customer_id" value="<?= (int)$customer->id; ?>">
      <input type="hidden" name="mobile_view" value="1">
      <div class="card">
        <p class="hint">Only the customer’s email and address can be changed here.</p>
        <div class="field">
          <label for="customer-name">Customer Name</label>
          <input id="customer-name" type="text" value="<?= htmlspecialchars($customer->customer_name, ENT_QUOTES, 'UTF-8'); ?>" readonly>
        </div>
        <div class="field">
          <label for="customer-mobile">Mobile</label>
          <input id="customer-mobile" type="text" value="<?= htmlspecialchars($customer->mobile ?? '', ENT_QUOTES, 'UTF-8'); ?>" readonly>
        </div>
        <div class="field">
          <label for="customer-email">Email</label>
          <input id="customer-email" type="email" name="email" value="<?= htmlspecialchars($customer->email ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="field">
          <label for="customer-address">Address</label>
          <textarea id="customer-address" name="address"><?= htmlspecialchars($customer->address ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
        </div>
      </div>
      <button class="save" type="submit">Save Contact Details</button>
    </form>
  </main>
  <?php $this->load->view('mobile/bottom_nav', ['active' => 'customers']); ?>
  <?php $this->load->view('mobile/chat'); ?>
</body>
</html>
