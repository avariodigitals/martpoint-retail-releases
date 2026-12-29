<?php $suite_store = $store_name ?? $SITE_TITLE ?? 'MartPoint'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
<?php $this->load->view('comman/app_icons'); ?>
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= htmlspecialchars($suite_store); ?> — <?= htmlspecialchars($suite_title); ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="<?= $theme_link; ?>css/tyre-suite.css?v=1">
  <style>
    :root { --mp-primary:#0057FF; --mp-bg:#F1F5F9; --mp-surface:#fff; --mp-text:#0F172A; --mp-muted:#64748B; --mp-border:#E2E8F0; --mp-ink:#1E293B; --mp-danger:#EF4444; --safe-bottom:env(safe-area-inset-bottom,0px); }
    * { box-sizing:border-box; }
    html, body { margin:0; padding:0; font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif; background:var(--mp-bg); color:var(--mp-text); }
    #app { max-width:430px; margin:0 auto; background:var(--mp-surface); min-height:100vh; }
    .screen { padding:12px 12px 120px; }
    .topbar { display:flex; align-items:center; justify-content:space-between; margin-bottom:6px; }
    .topbar .topbar-titles { flex:1; min-width:0; }
    .topbar .store-name { font-size:11px; color:var(--mp-muted); font-weight:600; text-transform:uppercase; letter-spacing:.4px; margin-bottom:2px; }
    .topbar h1 { font-size:22px; font-weight:700; margin:0; }
    .screen-sub { margin:0 0 16px; font-size:13px; color:#475569; }
    @media (min-width:600px) { #app { max-width:860px; } }
  </style>
</head>
<body>
  <div id="app"><section class="screen">
    <div class="topbar">
      <div class="topbar-titles">
        <div class="store-name"><?= htmlspecialchars($suite_store); ?></div>
        <h1><?= htmlspecialchars($suite_title); ?></h1>
      </div>
    </div>
    <p class="screen-sub"><?= htmlspecialchars($suite_sub); ?></p>
    <?php foreach (array('success', 'error') as $kind): if ($this->session->flashdata($kind)): ?><p class="ts-notice is-<?= $kind; ?>" role="<?= $kind === 'error' ? 'alert' : 'status'; ?>"><?= htmlspecialchars($this->session->flashdata($kind)); ?></p><?php endif; endforeach; ?>
    <div class="ts"><?php $this->load->view($suite_body); ?></div>
  </section></div>
  <?php $this->load->view('mobile/bottom_nav', ['active' => 'more']); ?>
  <?php $this->load->view('mobile/mp_alert'); ?>
  <?php $this->load->view('mobile/chat'); ?>
  <script src="<?= $theme_link; ?>js/tyre-suite.js?v=1" defer></script>
</body>
</html>
