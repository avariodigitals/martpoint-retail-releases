<?php
$mp_mobile_profile = function_exists('mp_get_store_profile') ? mp_get_store_profile() : [];
$mp_is_pharmacy = in_array(($mp_mobile_profile['industry_type'] ?? ''), ['pharmacy', 'medical_store'], true);
$mp_is_supplements = ($mp_mobile_profile['industry_type'] ?? '') === 'supplements_wellness';
$mp_mobile_palette = $mp_is_pharmacy ? [
  'primary'=>'#0F766E','primary_dark'=>'#0B5B55','primary_soft'=>'#E5F4F1','bg'=>'#F2F8F7',
  'text'=>'#16323A','muted'=>'#6B7F86','border'=>'#D7E7E5','success'=>'#0F766E','danger'=>'#C94F4F','warning'=>'#B7791F','ink'=>'#16323A'
] : ($mp_is_supplements ? [
  'primary'=>'#15803D','primary_dark'=>'#166534','primary_soft'=>'#E8F5EC','bg'=>'#F2F8F4',
  'text'=>'#203329','muted'=>'#6B7C70','border'=>'#DCE8DF','success'=>'#15803D','danger'=>'#C94F4F','warning'=>'#B7791F','ink'=>'#203329'
] : [
  'primary'=>'#0057FF','primary_dark'=>'#0044CC','primary_soft'=>'#E0E7FF','bg'=>'#F1F5F9',
  'text'=>'#0F172A','muted'=>'#64748B','border'=>'#E2E8F0','success'=>'#10B981','danger'=>'#EF4444','warning'=>'#F59E0B','ink'=>'#1E293B'
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
<?php $this->load->view('comman/app_icons'); ?>
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <title><?= htmlspecialchars($SITE_TITLE ?? 'MartPoint', ENT_QUOTES, 'UTF-8'); ?> — <?= htmlspecialchars($mp_is_pharmacy ? 'Dispensing desk' : ($page_title ?? 'Sale'), ENT_QUOTES, 'UTF-8'); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="<?= $theme_link; ?>plugins/select2/select2.min.css">
  <style>
    :root {
      --mp-primary: <?= $mp_mobile_palette['primary']; ?>;
      --mp-primary-dark: <?= $mp_mobile_palette['primary_dark']; ?>;
      --mp-primary-soft: <?= $mp_mobile_palette['primary_soft']; ?>;
      --mp-bg: <?= $mp_mobile_palette['bg']; ?>;
      --mp-surface: #FFFFFF;
      --mp-text: <?= $mp_mobile_palette['text']; ?>;
      --mp-muted: <?= $mp_mobile_palette['muted']; ?>;
      --mp-border: <?= $mp_mobile_palette['border']; ?>;
      --mp-success: <?= $mp_mobile_palette['success']; ?>;
      --mp-danger: <?= $mp_mobile_palette['danger']; ?>;
      --mp-warning: <?= $mp_mobile_palette['warning']; ?>;
      --mp-ink: <?= $mp_mobile_palette['ink']; ?>;
      --safe-bottom: env(safe-area-inset-bottom, 0px);
    }
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; font-family: <?= ($mp_is_pharmacy || $mp_is_supplements) ? "'Manrope'" : "'Inter'" ?>, -apple-system, BlinkMacSystemFont, sans-serif; background: var(--mp-bg); color: var(--mp-text); height: 100%; overscroll-behavior: none; -webkit-tap-highlight-color: transparent; }
    #app { max-width: 430px; margin: 0 auto; background: var(--mp-surface); min-height: 100vh; position: relative; box-shadow: 0 0 40px rgba(0,0,0,0.08); }
    .screen { padding: 16px 16px 120px; min-height: 100vh; }
    .topbar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; padding-top: 8px; }
    .topbar h1 { font-size: 22px; font-weight: 700; margin: 0; }
    .topbar .sub { font-size: 13px; color: var(--mp-muted); margin-top: 2px; }
    .avatar { width: 38px; height: 38px; border-radius: 50%; background: var(--mp-primary-soft); color: var(--mp-primary); display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 14px; }
    .form-group { margin-bottom: 16px; }
    .option-chips { display: flex; flex-wrap: nowrap; border: 1px solid var(--mp-border); border-radius: 14px; overflow: hidden; background: var(--mp-surface); }
    .option-chips button { flex: 1; min-width: 0; padding: 12px 6px; border: none; border-left: 1px solid var(--mp-border); border-radius: 0; background: var(--mp-surface); color: var(--mp-ink); font-size: 14px; font-weight: 600; cursor: pointer; white-space: nowrap; }
    .option-chips button:first-child { border-left: none; border-top-left-radius: 14px; border-bottom-left-radius: 14px; }
    .option-chips button:last-child { border-top-right-radius: 14px; border-bottom-right-radius: 14px; }
    .option-chips button.active { background: var(--mp-primary); color: #fff; border-left-color: var(--mp-primary); }
    .option-chips button.active + button { border-left-color: var(--mp-primary); }
    .form-row { display: flex; gap: 10px; align-items: flex-end; }
    .form-row .form-group { flex: 1; min-width: 0; }
    .payment-row { border: 1px solid var(--mp-border); border-radius: 12px; padding: 12px; margin-bottom: 12px; background: #fff; }
    .plan-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    @media (max-width: 430px) { .plan-grid { grid-template-columns: 1fr; } .recent-grid { grid-template-columns: repeat(2, 1fr); } .screen { padding: 12px 12px 120px; } }
    .form-group label { display: block; font-size: 14px; font-weight: 500; margin-bottom: 6px; }
    .form-control { width: 100%; padding: 16px; border: 1px solid var(--mp-border); border-radius: 14px; font-size: 16px; background: var(--mp-surface); outline: none; min-height: 54px; }
    .form-control:focus { border-color: var(--mp-primary); }
    textarea.form-control { font-family: inherit; resize: vertical; min-height: 80px; }
    select.form-control { appearance: none; -webkit-appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236B7C70' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 14px center; padding-right: 42px; }
    .custom-select { position: relative; }
    .custom-select select { position: absolute; opacity: 0; pointer-events: none; }
    .custom-select-trigger { display: flex; align-items: center; width: 100%; padding: 14px 42px 14px 16px; border: 1px solid var(--mp-border); border-radius: 14px; background: var(--mp-surface); font-size: 16px; min-height: 54px; cursor: pointer; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236B7C70' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 14px center; }
    .custom-select-options { display: none; position: relative; left: auto; right: auto; top: auto; max-height: 240px; overflow-y: auto; background: #fff; border: 1px solid var(--mp-border); border-radius: 0 0 14px 14px; z-index: 3; box-shadow: 0 10px 25px rgba(0,0,0,0.12); }
    .custom-select-options .optgroup-label { padding: 10px 16px; font-weight: 700; color: var(--mp-ink); background: var(--mp-bg); font-size: 13px; }
    .custom-select-options .opt { padding: 12px 16px; cursor: pointer; border-bottom: 1px solid var(--mp-border); }
    .custom-select-options .opt:last-child { border-bottom: none; }
    .custom-select-options .opt:hover, .custom-select-options .opt.active { background: var(--mp-primary); color: #fff; }
    .custom-select-options .opt.selected { background: var(--mp-primary); color: #fff; font-weight: 600; }
    .customer-row { display: flex; gap: 8px; }
    .customer-row .form-control { flex: 1; }
    .customer-row button { width: 54px; border: 1px solid var(--mp-border); border-radius: 14px; background: var(--mp-surface); font-size: 20px; color: var(--mp-primary); }
    .search-bar { display: flex; align-items: center; background: var(--mp-bg); border-radius: 14px; padding: 8px 12px; border: 1px solid var(--mp-border); margin-bottom: 0; }
    .search-bar input { border: none; background: transparent; flex: 1; font-size: 16px; outline: none; min-height: 40px; }
    .search-bar input::placeholder { color: var(--mp-muted); }
    .ship-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .ship-chip { padding: 9px 14px; border-radius: 999px; border: 1.5px solid var(--mp-border); background: var(--mp-surface); font-size: 12.5px; font-weight: 600; color: var(--mp-ink); cursor: pointer; min-height: 40px; }
    .ship-chip.active { background: var(--mp-primary); border-color: var(--mp-primary); color: #fff; }
    .ship-fee-note { font-size: 12px; color: var(--mp-muted); margin-top: 6px; display: none; }
    .cart-total { display: flex; justify-content: space-between; align-items: center; margin: 16px 0; padding: 16px; background: var(--mp-surface); border-radius: 16px; border: 1px solid var(--mp-border); }
    .cart-total .label { font-size: 16px; color: var(--mp-muted); }
    .cart-total .value { font-size: clamp(20px, 6vw, 26px); font-weight: 700; color: var(--mp-primary); word-break: keep-all; overflow-wrap: break-word; }
    .btn-primary { width: 100%; padding: 18px; border: none; border-radius: 14px; background: var(--mp-primary); color: white; font-size: 17px; font-weight: 600; cursor: pointer; }
    .btn-primary:active { background: var(--mp-primary-dark); }
    .btn-primary:disabled { opacity: 0.7; cursor: not-allowed; }
    .btn-secondary { width: 100%; padding: 18px; border: 1px solid var(--mp-border); border-radius: 14px; background: #fff; color: var(--mp-ink); font-size: 17px; font-weight: 600; cursor: pointer; }
    .cart-item { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid var(--mp-border); }
    .cart-item:last-child { border-bottom: none; }
    .cart-item .name { font-weight: 600; }
    .cart-item .meta { font-size: 13px; color: var(--mp-muted); }
    .cart-item .qty { display: flex; align-items: center; gap: 12px; background: var(--mp-bg); border-radius: 10px; padding: 4px; }
    .cart-item .qty button { width: 32px; height: 32px; border: none; border-radius: 8px; background: var(--mp-surface); font-size: 18px; font-weight: 600; color: var(--mp-primary); }
    .cart-item .qty .mobile-qty-input { width: 76px; min-width: 58px; height: 36px; padding: 4px; border: 1px solid var(--mp-border); border-radius: 8px; background: var(--mp-surface); color: var(--mp-ink); text-align: center; font-size: 15px; font-weight: 700; }
    .cart-item .qty span { min-width: 24px; text-align: center; font-weight: 600; }
    .cart-item .weight-qty { flex-wrap: wrap; justify-content: flex-end; gap: 6px; max-width: 62%; background: transparent; padding: 0; }
    .cart-item .weight-qty label { display: grid; gap: 3px; font-size: 10px; color: var(--mp-muted); font-weight: 700; }
    .cart-item .weight-qty input { width: 82px; min-height: 36px; padding: 6px; border: 1px solid var(--mp-border); border-radius: 8px; background: var(--mp-surface); color: var(--mp-ink); font-size: 14px; }
    .cart-item .weight-qty small { width: 100%; text-align: right; color: var(--mp-muted); }
    .bottom-nav { position: fixed; bottom: 0; left: 50%; transform: translateX(-50%); width: 100%; max-width: 430px; background: rgba(255,255,255,0.96); backdrop-filter: blur(10px); border-top: 1px solid var(--mp-border); display: flex; justify-content: space-around; padding: 10px 0 calc(10px + var(--safe-bottom)); z-index: 100; }
    .nav-item { display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 6px 10px; border: none; background: transparent; color: var(--mp-muted); font-size: 11px; font-weight: 500; text-decoration: none; }
    .nav-item .icon { font-size: 22px; }
    .nav-item.active { color: var(--mp-primary); }
    .empty-cart { text-align: center; padding: 24px; color: var(--mp-muted); }
    .result-list { border: 1px solid var(--mp-border); border-radius: 14px; background: #fff; margin-top: 8px; overflow: hidden; }
    .result-item { padding: 14px 16px; border-bottom: 1px solid var(--mp-border); cursor: pointer; }
    .result-item.out-of-stock { opacity: .55; cursor: not-allowed; }
    .result-item:last-child { border-bottom: none; }
    .result-item .title { font-weight: 600; }
    .result-item .meta { font-size: 13px; color: var(--mp-muted); }
    .chip-list { display: flex; gap: 10px; overflow-x: auto; padding-bottom: 4px; }
    .chip { flex: 0 0 auto; padding: 10px 16px; border-radius: 20px; border: 1px solid var(--mp-border); background: #fff; font-size: 13px; font-weight: 500; cursor: pointer; white-space: nowrap; }
    .chip:active { background: var(--mp-bg); }
    .recent-dropdown { border: 1px solid var(--mp-border); border-radius: 16px; background: #fff; padding: 16px; overflow-x: hidden; }
    .recent-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; max-height: 340px; overflow-y: auto; overflow-x: hidden; }
    .recent-item { display: flex; flex-direction: column; align-items: center; padding: 16px; border: 1px solid var(--mp-border); border-radius: 14px; background: #fff; cursor: pointer; text-align: center; min-width: 0; overflow: hidden; }
    .recent-item:active { background: var(--mp-bg); }
    .recent-item img { width: 56px; height: 56px; object-fit: cover; border-radius: 12px; margin-bottom: 10px; background: #f1f5f9; }
    .recent-item .name { font-size: 13px; font-weight: 600; line-height: 1.35; height: 2.7em; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; word-break: break-word; }
    .recent-item .price { font-size: 14px; font-weight: 700; color: var(--mp-primary); margin-top: 6px; word-break: break-word; }
    .recent-item .price-alt { font-size: 11px; color: var(--mp-muted); margin-top: 2px; word-break: break-word; }
    .catalog-count { font-size: 12px; color: var(--mp-muted); padding: 0 2px 8px; }
    .catalog-header { display: flex; gap: 10px; position: sticky; top: 0; background: #fff; z-index: 5; padding-bottom: 12px; margin-bottom: 0; }
    .catalog-header .form-control { flex: 1; }
    .catalog-header .custom-select { flex: 1; min-width: 0; }
    .select2-container { width: 100% !important; }
    .select2-container--default .select2-selection--single { height: 54px; border: 1px solid var(--mp-border); border-radius: 14px; font-size: 16px; padding: 12px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 28px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 52px; }
    .due-text { font-size: 13px; color: var(--mp-danger); margin-top: 6px; }
    .modal { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 500; align-items: center; justify-content: center; padding: 16px; }
    .modal.active { display: flex; }
    .modal-box { background: #fff; border-radius: 20px; padding: 24px; width: 92%; max-width: 620px; text-align: center; max-height: 90vh; overflow-y: auto; position: relative; }
    .modal-box h3 { margin: 0 0 16px; }
    .modal-close { position: absolute; top: 14px; right: 18px; width: 32px; height: 32px; border: none; background: transparent; color: var(--mp-muted); font-size: 26px; line-height: 30px; border-radius: 8px; cursor: pointer; }
    .modal-box .btn { display: block; width: 100%; margin-bottom: 12px; padding: 14px; border-radius: 12px; border: none; font-size: 16px; font-weight: 600; cursor: pointer; }
    .modal-box .btn-primary { background: var(--mp-primary); color: #fff; }
    .modal-box .btn-secondary { background: var(--mp-bg); color: var(--mp-ink); }
    .modal-box .form-row .btn { width: auto; flex: 0 0 auto; margin-bottom: 0; white-space: nowrap; }
    #payment_modal .modal-box { display: flex; flex-direction: column; padding: 0; overflow: hidden; }
    #payment_modal .modal-body { flex: 1; overflow-y: auto; padding: 0 24px 16px; text-align: left; }
    #payment_modal .modal-box h3 { padding: 20px 24px 10px; margin: 0; }
    #payment_modal .modal-actions { padding: 12px 24px; border-top: 1px solid var(--mp-border); background: #fff; }
    #payment_modal .modal-close { top: 18px; right: 20px; }
    @media (max-width: 430px) {
      .modal-box { padding: 16px; width: 100%; border-radius: 16px; max-height: 95vh; }
      .modal-box h3 { font-size: 18px; }
      .modal-box .cart-total { padding: 10px; margin: 8px 0; }
      .modal-box .form-group { margin-bottom: 12px; }
      .modal-box .form-group label { font-size: 13px; }
      .modal-box .form-control { padding: 12px 14px; min-height: 46px; font-size: 15px; }
      .modal-box select.form-control { padding-right: 36px; }
      .modal-box .form-row { gap: 8px; }
      .modal-box .option-chips { flex-wrap: wrap; overflow: visible; }
      .modal-box .option-chips button { flex: 1 1 auto; border: 1px solid var(--mp-border); border-radius: 10px; margin: 2px; min-width: 44px; font-size: 13px; white-space: nowrap; }
      .modal-box .btn { padding: 12px; font-size: 15px; }
      #payment_modal .modal-box { border-radius: 16px; }
      #payment_modal .modal-box h3 { padding: 16px 16px 8px; font-size: 18px; }
      #payment_modal .modal-body { padding: 0 16px 12px; }
      #payment_modal .modal-actions { padding: 10px 16px; }
    }
    #toast {
      position: fixed;
      top: 16px;
      left: 50%;
      transform: translateX(-50%) translateY(-120%);
      max-width: 360px;
      width: calc(100% - 32px);
      padding: 14px 18px;
      border-radius: 14px;
      background: #0F172A;
      color: #fff;
      font-size: 14px;
      font-weight: 500;
      box-shadow: 0 10px 25px rgba(0,0,0,0.2);
      z-index: 1000;
      opacity: 0;
      transition: all 0.3s ease;
      pointer-events: none;
    }
    #toast.active { transform: translateX(-50%) translateY(0); opacity: 1; }
    #toast.error { background: var(--mp-danger); }
    #toast.success { background: var(--mp-success); }
    #toast.warning { background: var(--mp-warning); color: #1a1a1a; }
    @media (min-width: 600px) {
      #app { max-width: 100%; margin: 0; box-shadow: none; }
      .bottom-nav { max-width: 100%; left: 0; right: 0; transform: none; }
      .screen { padding: 24px 24px 130px; }
    }
    @media (min-width: 1024px) {
      .screen { padding: 32px 48px 150px; }
      .topbar h1 { font-size: 26px; }
      .cart-item, .result-item { padding: 16px 0; }
    }
    @media (orientation: landscape) and (min-width: 600px) {
      #app { max-width: 100%; margin: 0; box-shadow: none; }
      .topbar { position: fixed; top: 0; left: 0; width: 100%; height: 60px; padding: 0 16px; margin: 0; background: var(--mp-surface); border-bottom: 1px solid var(--mp-border); z-index: 20; }
      .screen { width: 50%; padding: 76px 16px 120px; }
      .bottom-nav { max-width: 50%; left: 0; right: auto; transform: none; }
      #catalog_toggle { display: none; }
      #catalog_dropdown { display: flex !important; flex-direction: column; position: fixed; top: 60px; right: 0; width: 50%; height: calc(100vh - 60px); padding: 16px; margin: 0; border-radius: 0; border: none; border-left: 1px solid var(--mp-border); background: #fff; z-index: 10; overflow-y: auto; }
      #catalog_close { display: none; }
      .recent-grid { grid-template-columns: repeat(3, 1fr); grid-auto-rows: minmax(180px, auto); gap: 18px; max-height: none; width: 100%; }
      .recent-item { height: 100%; justify-content: flex-start; }
      .recent-item .price { margin-top: auto; padding-top: 6px; }
      .recent-item img { width: 64px; height: 64px; }
    }
    .topbar .topbar-titles { flex: 1; min-width: 0; }
    .topbar .store-name { font-size: 11px; color: var(--mp-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 2px; }
    .sale-guide-launcher { display:flex; flex-direction:column; align-items:flex-start; gap:5px; width:100%; margin:-4px 0 16px; }
    .sale-guide-launcher button { display:inline-flex; align-items:center; justify-content:center; gap:8px; width:100%; min-height:42px; padding:9px 13px; border:1px solid var(--mp-border); border-radius:12px; color:var(--mp-primary); background:var(--mp-primary-soft); font-size:13px; font-weight:800; white-space:nowrap; cursor:pointer; }
    .sale-guide-launcher span { color:var(--mp-muted); font-size:12px; }
    .sale-tour[hidden] { display:none!important; }
    .sale-tour { position:fixed; inset:0; z-index:10010; pointer-events:none; }
    .sale-tour-card { position:fixed; left:50%; bottom:calc(var(--mp-mobile-footer-height, 86px) + 112px + env(safe-area-inset-bottom, 0px)); transform:translateX(-50%); width:min(390px,calc(100vw - 28px)); max-height:min(52vh,390px); overflow-y:auto; padding:16px; border:1px solid var(--mp-border); border-radius:16px; background:#fff; color:var(--mp-text); box-shadow:0 16px 48px rgba(15,23,42,.24); pointer-events:auto; }
    .sale-tour-card .tour-top { display:flex; align-items:center; justify-content:space-between; gap:10px; color:var(--mp-muted); font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.04em; }
    .sale-tour-card .tour-close { border:0; background:transparent; color:var(--mp-muted); font-size:22px; line-height:1; cursor:pointer; }
    .sale-tour-card h3 { margin:8px 0 5px; font-size:17px; }
    .sale-tour-card p { margin:0; font-size:13px; line-height:1.5; }
    .sale-tour-card .tour-actions { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-top:14px; }
    .sale-tour-card .tour-actions button { min-height:40px; padding:8px 13px; border:1px solid var(--mp-border); border-radius:10px; background:#fff; color:var(--mp-ink); font-weight:700; cursor:pointer; }
    .sale-tour-card .tour-actions .tour-skip { margin-right:auto; padding-left:0; border:0; color:var(--mp-muted); }
    .sale-tour-card .tour-actions .tour-next { margin-left:auto; border-color:var(--mp-primary); background:var(--mp-primary); color:#fff; }
    .sale-tour-card .tour-auto-start { display:flex;align-items:flex-start;gap:8px;margin-top:12px;color:var(--mp-muted);font-size:12px;line-height:1.35; }
    .sale-tour-card .tour-auto-start input { flex:0 0 auto;margin:1px 0 0; }
    .mp-sale-tour-target { position:relative!important; z-index:10011!important; outline:3px solid var(--mp-primary)!important; outline-offset:3px; border-radius:12px; box-shadow:0 0 0 4px var(--mp-primary-soft)!important; }
    .add-customer-modal { text-align:left; }
    .add-customer-modal .form-group { margin-bottom:12px; }
    .sale-section-title { display:none; }
    @media (min-width:700px) and (max-width:1024px) and (orientation:portrait) {
      #app { max-width:1100px; margin:0 auto; background:var(--mp-bg); }
      .screen { max-width:1080px; margin:0 auto; padding:24px 28px 150px; }
      .topbar { padding:14px 18px; margin-bottom:18px; border:1px solid var(--mp-border); border-radius:18px; background:var(--mp-surface); box-shadow:0 5px 18px rgba(15,23,42,.05); }
      .topbar h1 { font-size:26px; }
      .sale-guide-launcher { margin-bottom:18px; }
      .sale-layout { display:flex; flex-direction:column; gap:18px; align-items:stretch; }
      .sale-main-column,.sale-checkout-column { min-width:0; padding:18px; border:1px solid var(--mp-border); border-radius:18px; background:var(--mp-surface); box-shadow:0 5px 18px rgba(15,23,42,.04); }
      .sale-main-column,.sale-checkout-column { width:100%; }
      .sale-checkout-column { position:static; }
      .sale-section-title { display:flex; align-items:center; gap:9px; margin:0 0 16px; color:var(--mp-ink); font-size:15px; font-weight:800; }
      .sale-section-title .step { display:inline-flex; align-items:center; justify-content:center; width:25px; height:25px; border-radius:50%; background:var(--mp-primary-soft); color:var(--mp-primary); font-size:12px; }
      .sale-main-column .form-group { margin-bottom:14px; }
      #cart { max-height:310px; overflow:auto; }
      .ship-chips { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); max-height:250px; overflow:auto; padding:2px; }
      .ship-chip { min-width:0; border-radius:12px; text-align:left; line-height:1.35; }
      .sale-checkout-column .cart-total { margin-top:8px; }
      .tablet-customer-details-toggle { display:inline-flex !important; }
      .tablet-customer-details { display:none; }
      .tablet-customer-details.is-open { display:block; }
    }
    @media (min-width:700px) and (max-width:820px) and (orientation:portrait) {
      .screen { padding-right:18px; padding-left:18px; }
      .sale-layout { gap:12px; }
      .sale-main-column,.sale-checkout-column { padding:14px; }
      .ship-chips { grid-template-columns:1fr; }
    }
    /* A phone held sideways can report a 600–1023px CSS viewport. Keep it in
       the mobile flow instead of applying the tablet landscape split. */
    @media (max-width:1023px) and (orientation:landscape) {
      #app { max-width:600px; margin:0 auto; }
      .screen { width:100%; max-width:600px; padding:76px 16px 160px; }
      .sale-layout { display:block; }
      .sale-main-column,.sale-checkout-column { padding:0; border:0; border-radius:0; box-shadow:none; background:transparent; }
      .sale-checkout-column { position:static; }
      #catalog_toggle { display:flex !important; }
      #catalog_dropdown:not([style*="display: block"]) { display:none !important; }
      #catalog_dropdown { position:static; width:auto; height:auto; padding:16px; margin:0; border:1px solid var(--mp-border); border-radius:16px; background:#fff; overflow-y:visible; }
      #catalog_close { display:block; }
      .recent-grid { grid-template-columns:repeat(2,minmax(0,1fr)); grid-auto-rows:auto; gap:12px; max-height:340px; }
      .recent-item { height:auto; }
    }
    <?php if($mp_is_pharmacy): ?>
    body.pharmacy-mobile .topbar { border-bottom-color:#d7e7e5; }
    body.pharmacy-mobile .pharmacy-consult-card { padding:14px; border:1px solid #cfe4e4; border-radius:16px; background:#eff9f7; }
    body.pharmacy-mobile .pharmacy-consult-head { display:flex; align-items:center; gap:10px; }
    body.pharmacy-mobile .pharmacy-consult-head strong, body.pharmacy-mobile .pharmacy-consult-head small { display:block; }
    body.pharmacy-mobile .pharmacy-consult-head strong { font-size:14px; }
    body.pharmacy-mobile .pharmacy-consult-head small { margin-top:2px; color:var(--mp-muted); font-size:11px; }
    body.pharmacy-mobile .pharmacy-consult-card button { margin-top:10px; width:100%; padding:11px; border:1px solid #9bcac7; border-radius:10px; background:#fff; color:#0f766e; font-weight:800; }
    body.pharmacy-mobile .pharmacy-consult-card textarea { min-height:74px; }
    body.pharmacy-mobile .pharmacy-mobile-voice { display:inline-flex; align-items:center; justify-content:center; width:42px; min-width:42px; height:42px; padding:0!important; margin:8px 0 0 auto; border-radius:11px; font-size:16px!important; }
    <?php endif; ?>
  </style>
</head>
<body data-no-ptr class="<?= $mp_is_pharmacy ? 'pharmacy-mobile' : ''; ?>">
  <div id="app">
    <section class="screen">
      <div class="topbar">
        <div class="topbar-titles">
            <div class="store-name"><?= htmlspecialchars($SITE_TITLE ?? 'MartPoint', ENT_QUOTES, 'UTF-8'); ?></div>
            <h1><?= $mp_is_pharmacy ? 'Dispensing desk' : ($page_title ?? 'Quick Sale'); ?></h1>
          <div class="sub"><?= $init_code . $count_id; ?></div>
        </div>
      </div>

      <?php if(!empty($warehouse_options) && count($warehouse_options) > 1): ?>
      <div class="form-group" style="padding:12px 14px;margin:0 0 14px;border:1px solid var(--mp-border);border-radius:14px;background:var(--mp-surface);">
        <label for="mobileWarehouseSelect" style="display:block;margin-bottom:7px;font-weight:700;"><i class="fa fa-map-marker" aria-hidden="true"></i> Selling location <span style="color:var(--mp-danger);">*</span></label>
        <select class="form-control" id="mobileWarehouseSelect" name="warehouse_id" aria-label="Required selling location" style="min-height:48px;font-size:16px;">
          <?php foreach($warehouse_options as $outlet): ?>
          <option value="<?= (int)$outlet['id']; ?>" <?= (int)$warehouse_id === (int)$outlet['id'] ? 'selected' : ''; ?>><?= htmlspecialchars($outlet['name'], ENT_QUOTES, 'UTF-8'); ?></option>
          <?php endforeach; ?>
        </select>
        <small style="display:block;margin-top:5px;color:var(--mp-muted);">Catalogue stock and this sale will use this location.</small>
      </div>
      <?php endif; ?>

      <div class="sale-guide-launcher">
        <button type="button" id="start_sale_tour"><i class="fa fa-location-arrow" aria-hidden="true"></i> Show me what to do</button>
        <span>Follow the prompts to complete a sale.</span>
      </div>

      <div class="sale-layout">
      <div class="sale-main-column">
      <div class="sale-section-title"><span class="step">1</span> Add items</div>
      <div class="form-group">
        <label><?= $mp_is_pharmacy ? 'Patient' : 'Customer'; ?></label>
        <div class="customer-row">
          <select class="form-control" id="customer_id" style="flex:1">
            <option value=""><?= $mp_is_pharmacy ? 'Select patient' : 'Select customer'; ?></option>
            <option value="<?= get_walk_in_customer_id(); ?>" selected><?= $mp_is_pharmacy ? 'Walk-in Patient' : 'Walk-in Customer'; ?></option>
          </select>
          <?php if(get_instance()->permissions('customers_add')): ?>
          <button type="button" id="add_customer_open" aria-label="Add customer" title="Add customer"><i class="fa fa-user-plus" aria-hidden="true"></i></button>
          <?php endif; ?>
        </div>
        <div id="customer_contact_summary" style="font-size:12px;color:var(--mp-muted);margin:4px 0 8px;"></div>
        <button type="button" class="btn-secondary tablet-customer-details-toggle" aria-expanded="false" aria-controls="tabletCustomerDetails" onclick="toggleTabletCustomerDetails()" style="display:none;margin:4px 0 8px;padding:9px 12px;">
          <i class="fa fa-pencil" aria-hidden="true"></i> Edit customer details
        </button>
        <div id="tabletCustomerDetails" class="tablet-customer-details">
        <div class="form-group" style="margin-top:8px;<?= mp_feature_enabled('pos_customer_address') ? '' : 'display:none;'; ?>">
          <label for="customer_address">Customer Address</label>
          <textarea class="form-control" id="customer_address" rows="2" placeholder="Enter customer address" disabled></textarea>
        </div>
        <div class="form-group" style="margin-top:8px;<?= mp_feature_enabled('pos_customer_email') ? '' : 'display:none;'; ?>">
          <label for="customer_email">Customer Email</label>
          <input class="form-control" id="customer_email" type="email" readonly placeholder="No email on file">
        </div>
        </div>
        <div class="due-text" id="customer_due" style="display:none;">Previous due: <strong>₦ 0.00</strong></div>
        <?php if(!empty($pos_vehicle_picker)): ?>
        <div id="mpVehicleWrap" style="display:none; margin-top:8px;">
          <label>Fit to vehicle</label>
          <select class="form-control" id="vehicle_id">
            <option value="0">No vehicle</option>
          </select>
        </div>
        <?php endif; ?>
      </div>

      <?php if(!empty($tables) && mp_feature_enabled('kitchen_workflow')): ?>
      <div class="form-group">
        <label>Table</label>
        <select class="form-control" id="table_id" style="flex:1">
          <option value="0">No Table</option>
          <?php foreach($tables as $t): ?>
          <option value="<?= (int)$t->id; ?>"><?= htmlspecialchars($t->table_name); ?><?= !empty($t->zone) ? ' (' . htmlspecialchars($t->zone) . ')' : ''; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>

      <?php if(mp_feature_enabled('running_tabs')): ?>
      <div class="form-group" id="mpTabGroup">
        <label>Running tab</label>
        <div class="chip-list" id="mpTabChips">
          <button type="button" class="chip active" data-tab="0" onclick="mpPickTab(0)">Pay this round now</button>
          <button type="button" class="chip" onclick="mpOpenTab()">+ New tab</button>
        </div>
        <div class="due-text" id="mpTabHint" style="display:none;">Rounds on a tab are saved unpaid and settled later against the bill.</div>
      </div>
      <?php endif; ?>

      <?php if ($pos_retail_button || $pos_wholesale_button): ?>
      <div class="form-group">
        <label><?= $mp_is_pharmacy ? 'Price basis' : 'Price Type'; ?></label>
        <div id="customerPricingInfo" role="status" style="font-size:12px;color:var(--mp-primary);margin-bottom:8px"></div><input type="hidden" id="price_type" value="<?= $default_price_type; ?>">
        <div class="option-chips" id="price_type_chips">
          <?php if ($pos_retail_button): ?>
          <button type="button" data-value="retail" class="<?= $default_price_type === 'retail' ? 'active' : ''; ?>"><?= $mp_is_pharmacy ? 'Standard' : 'Retail (MRP)'; ?></button>
          <?php endif; ?>
          <?php if ($pos_wholesale_button): ?>
          <button type="button" data-value="wholesale" class="<?= $default_price_type === 'wholesale' ? 'active' : ''; ?>"><?= $mp_is_pharmacy ? 'Trade' : 'Wholesale'; ?></button>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="form-group">
        <label><?= $mp_is_pharmacy ? 'Medicine barcode / code' : 'Barcode / IMEI'; ?></label>
        <div class="search-bar">
          <input type="text" class="form-control" id="barcode_input" placeholder="Scan or type barcode and press Enter" style="border:none;background:transparent;flex:1;min-height:38px;padding:0;" autocomplete="off">
          <button type="button" id="barcode_btn" aria-label="Add barcode item" title="Add barcode item" style="background:none;border:none;color:var(--mp-primary);font-size:20px;"><i class="fa fa-plus" aria-hidden="true"></i></button>
        </div>
      </div>

      <div class="form-group">
        <label>Search Item</label>
        <div class="search-bar">
          <input type="text" class="form-control" id="item_search" placeholder="Type item name, code or SKU" style="border:none;background:transparent;flex:1;min-height:38px;padding:0;">
          <button type="button" id="item_search_btn" aria-label="Search items" title="Search items" style="background:none;border:none;color:var(--mp-primary);font-size:20px;"><i class="fa fa-search" aria-hidden="true"></i></button>
        </div>
        <div id="item_results" class="result-list" style="display:none;"></div>
      </div>

      <div class="form-group" id="cart-section">
        <label><?= $mp_is_pharmacy ? 'Dispensing queue' : 'Cart'; ?></label>
        <div id="cart" style="border:1px solid var(--mp-border); border-radius:16px; padding:0 16px; background:#fff;">
          <div class="empty-cart"><?= $mp_is_pharmacy ? 'No medicines selected. Search to add.' : 'No items yet. Search to add.'; ?></div>
        </div>
      </div>

      <div class="form-group">
        <button type="button" class="btn-secondary" id="catalog_toggle" style="width:100%; display:flex; align-items:center; justify-content:space-between; padding:12px 16px; margin-bottom:8px;">
            <span><i class="fa fa-th-large"></i> <?= $mp_is_pharmacy ? 'Medicine catalogue' : 'Product Catalog'; ?></span>
          <i class="fa fa-chevron-down" id="catalog_chevron"></i>
        </button>
        <div id="catalog_dropdown" class="recent-dropdown" style="display:none;">
          <div class="catalog-header" style="margin-bottom:12px;">
            <select class="form-control" id="catalog_category">
              <option value="">All Cat</option>
            </select>
            <select class="form-control" id="catalog_brand">
              <option value="">All Brands</option>
            </select>
          </div>
          <div class="catalog-count" id="catalog_count">Loading products…</div>
          <div id="catalog_items" class="recent-grid">
            <span class="empty-cart" style="padding:12px;">Loading...</span>
          </div>
          <button type="button" class="btn-secondary" id="catalog_close" style="width:100%; margin-top:8px;">Close</button>
        </div>
      </div>

      </div>
      <div class="sale-checkout-column">
      <div class="sale-section-title"><span class="step">2</span> Review and checkout</div>
      <div class="form-group">
        <label>Discount (₦)</label>
        <input type="number" class="form-control" id="discount" value="0" min="0" step="0.01">
      </div>

      <?php if(!empty($shipping_fees)): ?>
      <div class="form-group">
        <label>Shipping / Delivery</label>
        <div class="ship-chips" id="shipping_chips">
          <button type="button" class="ship-chip active" data-id="0" data-fee="0" data-label="">None</button>
          <?php foreach($shipping_fees as $sf): ?>
          <button type="button" class="ship-chip" data-id="<?= (int)$sf->id; ?>" data-fee="<?= htmlspecialchars($sf->fee); ?>" data-label="<?= htmlspecialchars($sf->label); ?>"><?= htmlspecialchars($sf->label); ?><?= !empty($sf->location) ? ' · ' . htmlspecialchars($sf->location) : ''; ?> — <?= htmlspecialchars(store_number_format($sf->fee)); ?></button>
          <?php endforeach; ?>
        </div>
        <div class="ship-fee-note" id="ship_fee_note"></div>
      </div>
      <?php endif; ?>

      <?php if($mp_is_pharmacy): ?>
      <div class="form-group pharmacy-consult-card" id="pharmacyConsultCard">
        <div class="pharmacy-consult-head"><i class="fa fa-stethoscope" style="color:#0f766e;font-size:20px;"></i><div><strong>Pharmacist consultation</strong><small>Add assessment, dosage and counselling notes. Dosage will appear on the pharmacy invoice.</small></div></div>
        <button type="button" onclick="openMobilePharmacyConsult()"><i class="fa fa-clipboard"></i> Add patient guidance</button>
        <div id="pharmacyConsultSummary" style="display:none;margin-top:9px;padding-top:9px;border-top:1px solid #cfe4e4;font-size:11px;color:#47636a;white-space:pre-line;"></div>
      </div>
      <?php endif; ?>
      <div class="form-group">
        <label>Note</label>
        <textarea class="form-control" id="sales_note" rows="2" style="min-height:80px;" placeholder="Optional note..."></textarea>
      </div>

      <div class="cart-total">
        <div class="label"><?= $mp_is_pharmacy ? 'Dispensing total' : 'Total Amount'; ?></div>
        <div class="value" id="grand_total">₦ 0.00</div>
      </div>

      <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; margin-bottom:16px;">
        <button class="btn-secondary" id="hold_sale" type="button">Hold</button>
        <button class="btn-secondary" id="split_pay" type="button">Split Pay</button>
        <button class="btn-secondary" id="pay_plan" type="button">PayPlan</button>
        <button class="btn-primary" id="pay_sale" type="button" style="background:var(--mp-success);">Pay</button>
        <?php if(!empty($martpoint_pay_enabled)): ?>
        <button class="btn-primary" id="martpoint_pay_sale" type="button" style="grid-column:1/-1;background:#D97706;">MartPoint Pay</button>
        <?php endif; ?>
      </div>
      </div>
      </div>

      <div class="sale-tour" id="sale_tour" data-tour-user="<?= (int)$this->session->userdata('inv_userid'); ?>" data-tour-store="<?= (int)$this->session->userdata('store_id'); ?>" hidden aria-hidden="true">
        <div class="sale-tour-card" role="dialog" aria-modal="false" aria-labelledby="sale_tour_title" aria-describedby="sale_tour_text" aria-live="polite">
          <div class="tour-top"><span id="sale_tour_step"></span><button type="button" class="tour-close" id="sale_tour_close" aria-label="Close guide">&times;</button></div>
          <h3 id="sale_tour_title"></h3>
          <p id="sale_tour_text"></p>
          <label class="tour-auto-start"><input type="checkbox" id="sale_tour_never_auto"> Never start automatically. I’ll open the guide when I need it.</label>
          <div class="tour-actions"><button type="button" class="tour-skip" id="sale_tour_skip">Skip guide</button><button type="button" id="sale_tour_prev">Back</button><button type="button" class="tour-next" id="sale_tour_next">Next</button></div>
        </div>
      </div>

    </section>


  </div>

  <?php if($mp_is_pharmacy): ?>
  <div class="modal" id="pharmacy_consult_modal">
    <div class="modal-box" style="text-align:left;">
      <button class="modal-close" type="button" onclick="closeMobilePharmacyConsult()">&times;</button>
      <h3 style="padding-right:28px;">Patient guidance</h3>
      <p style="font-size:12px;color:var(--mp-muted);">Use the microphone controls for hands-free entry before payment.</p>
      <div class="form-group"><label>Short assessment</label><textarea class="form-control" id="pharmacy_assessment" rows="3" placeholder="Symptoms, duration, relevant context..."></textarea><button type="button" class="btn-secondary pharmacy-mobile-voice" data-target="pharmacy_assessment" aria-label="Dictate assessment" title="Dictate assessment"><i class="fa fa-microphone" aria-hidden="true"></i></button></div>
      <div class="form-group"><label>Dosage / directions</label><textarea class="form-control" id="pharmacy_dosage" rows="3" placeholder="Example: Take 1 tablet after food, twice daily for 5 days..."></textarea><button type="button" class="btn-secondary pharmacy-mobile-voice" data-target="pharmacy_dosage" aria-label="Dictate dosage" title="Dictate dosage"><i class="fa fa-microphone" aria-hidden="true"></i></button></div>
      <div class="form-group"><label>Counselling / cautions</label><textarea class="form-control" id="pharmacy_counselling" rows="2" placeholder="Food, driving, storage or follow-up advice..."></textarea><button type="button" class="btn-secondary pharmacy-mobile-voice" data-target="pharmacy_counselling" aria-label="Dictate counselling" title="Dictate counselling"><i class="fa fa-microphone" aria-hidden="true"></i></button></div>
      <div class="form-group"><label>Allergies / cautions noted</label><input class="form-control" id="pharmacy_allergies" type="text" placeholder="Optional"></div>
      <div style="display:flex;gap:10px;"><button type="button" class="btn-secondary" onclick="closeMobilePharmacyConsult()">Cancel</button><button type="button" class="btn-primary" onclick="saveMobilePharmacyConsult()">Add to invoice</button></div>
    </div>
  </div>
  <?php endif; ?>

  <div id="toast"></div>

  <div class="modal" id="add_customer_modal" role="dialog" aria-modal="true" aria-labelledby="add_customer_title">
    <div class="modal-box add-customer-modal">
      <button class="modal-close" type="button" id="add_customer_close" aria-label="Close">&times;</button>
      <h3 id="add_customer_title">Add <?= htmlspecialchars(ucfirst(mp_label('customer')), ENT_QUOTES, 'UTF-8'); ?></h3>
      <div class="form-group"><label for="new_customer_name">Name *</label><input class="form-control" id="new_customer_name" type="text" autocomplete="name" required></div>
      <div class="form-group"><label for="new_customer_mobile">Mobile number</label><input class="form-control" id="new_customer_mobile" type="tel" autocomplete="tel"></div>
      <div class="form-group" style="<?= mp_feature_enabled('pos_customer_address') ? '' : 'display:none;'; ?>"><label for="new_customer_address">Customer address</label><textarea class="form-control" id="new_customer_address" rows="2" autocomplete="street-address"></textarea></div>
      <div class="form-group" style="<?= mp_feature_enabled('pos_customer_email') ? '' : 'display:none;'; ?>"><label for="new_customer_email">Customer email</label><input class="form-control" id="new_customer_email" type="email" autocomplete="email"></div>
      <button type="button" class="btn-primary" id="add_customer_submit">Save customer</button>
    </div>
  </div>

  <div class="modal" id="payment_modal">
    <div class="modal-box">
      <button class="modal-close" type="button" aria-label="Close">&times;</button>
      <h3 id="payment_title" style="text-align:center;">Payment</h3>
      <div class="modal-body">
        <div class="cart-total" style="margin:12px 0; padding:12px;">
        <div class="label">Total</div>
        <div class="value" id="payment_total" style="color:var(--mp-primary);">₦ 0.00</div>
      </div>
      <input type="hidden" id="redeem_discount" value="0">
      <input type="hidden" id="redeem_points" value="0">
      <input type="hidden" id="redeem_store_credit_val" value="0">
      <input type="hidden" id="redeem_gift_card_id" value="">
      <div id="payment_extras">
        <div class="form-row" style="margin-bottom:8px;">
          <div class="form-group" style="flex:1; margin-bottom:0;">
            <label id="customer_advance_label">Advance: ₦ 0.00</label>
            <label style="display:flex; align-items:center; gap:8px; font-weight:500; cursor:pointer; margin-top:4px;">
              <input type="checkbox" id="allow_tot_advance" value="checked" style="width:18px; height:18px;"> Use advance payment
            </label>
          </div>
          <div class="form-group" style="flex:1; margin-bottom:0;">
            <label>Discount Coupon Code</label>
            <input type="text" class="form-control" id="coupon_code" placeholder="Enter coupon code">
          </div>
        </div>
      </div>
      <div id="payment_loyalty" style="display:none; border:1px solid var(--mp-border); border-radius:14px; padding:12px; margin-bottom:16px; background:#fff;">
        <div style="font-weight:700; margin-bottom:10px;">Loyalty & Rewards</div>
        <div class="form-row" style="margin-bottom:8px; align-items:flex-start;">
          <div class="form-group" style="flex:1; margin-bottom:0;">
            <label>Redeem Points (<span id="avail_points">0</span>)</label>
            <input type="number" class="form-control" id="points_redeem_amount" min="0" step="1" placeholder="Points" style="min-height:46px;">
          </div>
          <button type="button" class="btn btn-secondary" id="points_apply" style="margin-bottom:0; background:var(--mp-success); color:#fff; white-space:nowrap;">Apply</button>
        </div>
        <div class="form-row" style="margin-bottom:8px; align-items:flex-start;">
          <div class="form-group" style="flex:1; margin-bottom:0;">
            <label>Store Credit (<span id="avail_store_credit">₦ 0.00</span>)</label>
            <input type="number" class="form-control" id="store_credit_redeem_amount" min="0" step="0.01" placeholder="Amount" style="min-height:46px;">
          </div>
          <button type="button" class="btn btn-secondary" id="store_credit_apply" style="margin-bottom:0; background:#F59E0B; color:#fff; white-space:nowrap;">Apply</button>
        </div>
        <div class="form-row" style="align-items:flex-start;">
          <div class="form-group" style="flex:1; margin-bottom:0;">
            <label>Gift Card</label>
            <input type="text" class="form-control" id="gift_card_number" placeholder="Card #" style="min-height:46px;">
            <input type="number" class="form-control" id="gift_card_redeem_amount" min="0" step="0.01" placeholder="Amount" style="min-height:46px; margin-top:8px;">
          </div>
          <button type="button" class="btn btn-secondary" id="gift_card_apply" style="margin-bottom:0; background:#8B5CF6; color:#fff; white-space:nowrap;">Apply</button>
        </div>
      </div>
      <div class="form-group" id="payment_mode_group">
        <label>Payment Mode</label>
        <select class="form-control" id="payment_mode_select">
          <?php foreach($payment_modes as $pm): ?>
            <option value="<?= $pm->code; ?>" <?= !empty($pm->is_default) ? 'selected' : ''; ?>><?= $pm->name; ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" id="payment_reference_group">
        <label for="payment_reference">Reference</label>
        <input type="text" class="form-control" id="payment_reference" maxlength="100" placeholder="Transfer, card or approval number">
      </div>
      <div class="form-group" id="payment_amount_group">
        <label>Amount Paid</label>
        <input type="number" class="form-control" id="payment_amount_paid" value="" min="0" step="0.01" placeholder="Enter amount received">
      </div>
      <div class="form-group" id="payment_account_group">
        <label>Account to Credit</label>
        <select class="form-control" id="account_id_select">
          <?= get_accounts_select_list($till_account_id); ?>
        </select>
      </div>
      <div id="payment_rows" style="display:none;"></div>
      <div class="form-group" id="payment_split_summary" style="display:none;">
        <div class="cart-total" style="background:var(--mp-primary-soft); border-color:var(--mp-primary); margin:0;">
          <div class="label">Balance</div>
          <div class="value" id="payment_split_balance" style="color:var(--mp-primary);">₦ 0.00</div>
        </div>
      </div>
      <template id="payment_row_template">
        <div class="payment-row" data-index="__IDX__">
          <div class="form-row">
            <div class="form-group" style="flex:1;">
              <label>Amount</label>
              <input type="number" class="form-control payment-row-amount" min="0" step="0.01" value="" placeholder="0.00">
            </div>
            <div class="form-group" style="flex:1;">
              <label>Payment Type</label>
              <select class="form-control payment-row-mode">
                <?php foreach($payment_modes as $pm): ?>
                  <option value="<?= $pm->code; ?>" <?= !empty($pm->is_default) ? 'selected' : ''; ?>><?= $pm->name; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label>Account</label>
            <select class="form-control payment-row-account">
              <?= get_accounts_select_list($till_account_id); ?>
            </select>
          </div>
          <button type="button" class="btn btn-danger payment-row-remove" style="background:#EF4444; color:#fff; margin-bottom:12px;">Remove</button>
        </div>
      </template>
      <button class="btn btn-primary" id="payment_add_row" type="button" style="display:none; margin-bottom:12px; background:var(--mp-primary);">Add Payment Row</button>
      <div class="cart-total" id="payment_change_row" style="display:none; background:#ECFDF5; border-color:#10B981; margin:12px 0;">
        <div class="label" style="color:#065F46;">Change</div>
        <div class="value" id="payment_change_amount" style="color:var(--mp-success);">₦ 0.00</div>
      </div>
      <div id="payment_plan_fields" style="display:none;">
        <div class="plan-grid">
          <div class="form-group">
            <label>Down Payment (%)</label>
            <input type="number" class="form-control" id="bnpl_down_pct" value="30" min="0" max="100" step="1">
          </div>
          <div class="form-group">
            <label>Installments</label>
            <input type="hidden" id="bnpl_count" value="3">
            <div class="option-chips" id="bnpl_count_chips">
              <button type="button" data-value="2">2</button>
              <button type="button" data-value="3" class="active">3</button>
              <button type="button" data-value="4">4</button>
              <button type="button" data-value="6">6</button>
              <button type="button" data-value="8">8</button>
              <button type="button" data-value="12">12</button>
            </div>
          </div>
          <div class="form-group">
            <label>Frequency</label>
            <input type="hidden" id="bnpl_frequency" value="biweekly">
            <div class="option-chips" id="bnpl_frequency_chips">
              <button type="button" data-value="weekly">Weekly</button>
              <button type="button" data-value="biweekly" class="active">Bi-Weekly</button>
              <button type="button" data-value="monthly">Monthly</button>
            </div>
          </div>
        </div>
        <div class="plan-grid">
          <div class="form-group">
            <label>Down Payment Amount</label>
            <input type="number" class="form-control" id="bnpl_down_amt" value="0.00" readonly>
          </div>
          <div class="form-group">
            <label>Each Installment</label>
            <input type="number" class="form-control" id="bnpl_each_amt" value="0.00" readonly>
          </div>
          <div class="form-group">
            <label>First Due Date</label>
            <input type="date" class="form-control" id="bnpl_first_due" value="">
          </div>
        </div>
        <div class="form-group">
          <label>Late Fee / Day</label>
          <input type="number" class="form-control" id="bnpl_late_fee" value="0" min="0" step="0.01">
        </div>
      </div>
      </div>
      <div class="modal-actions">
        <button class="btn btn-primary" id="payment_confirm" type="button" style="margin-bottom:12px;">Confirm</button>
        <button class="btn btn-secondary" id="payment_cancel" type="button" style="margin-bottom:0;">Cancel</button>
      </div>
    </div>
  </div>

  <?php if(!empty($martpoint_pay_enabled)): ?>
  <div class="modal" id="martpoint_provider_modal" role="dialog" aria-modal="true" aria-labelledby="martpoint_provider_title">
    <div class="modal-box" style="text-align:left;">
      <button class="modal-close" type="button" aria-label="Close" onclick="$('#martpoint_provider_modal').removeClass('active')">&times;</button>
      <h3 id="martpoint_provider_title">MartPoint Pay</h3>
      <p style="color:var(--mp-muted);font-size:13px;">Choose a provider enabled for this store. The invoice will settle after provider confirmation.</p>
      <div id="martpoint_provider_options" style="display:grid;gap:10px;">
        <?php foreach((array)($martpoint_pay_providers ?? []) as $provider => $label): ?>
        <button type="button" class="btn-secondary mobile-martpoint-provider" data-provider="<?= html_escape($provider); ?>" style="padding:12px;text-align:left;"><?= html_escape($label); ?></button>
        <?php endforeach; ?>
        <?php if(empty($martpoint_pay_providers)): ?>
        <div style="padding:12px;border:1px solid var(--mp-border);border-radius:10px;color:var(--mp-muted);">No payment provider is ready. Configure one in Payment Settings.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="modal" id="pay_modal">
    <div class="modal-box">
      <button class="modal-close" type="button" aria-label="Close">&times;</button>
      <h3 id="pay_modal_title">Payment Successful</h3>
      <p id="pay_message"><?= $mp_is_pharmacy ? 'Dispensing record saved.' : 'Sale saved.'; ?></p>
      <div id="martpoint_pay_transfer" hidden style="margin:12px 0;padding:12px;border:1px solid var(--mp-border);border-radius:10px;text-align:left;line-height:1.7;">
        <div><strong>Bank:</strong> <span id="martpoint_pay_bank"></span></div>
        <div><strong>Account name:</strong> <span id="martpoint_pay_account_name"></span></div>
        <div><strong>Account number:</strong> <span id="martpoint_pay_account_number" style="font-weight:800;"></span></div>
        <div><strong>Amount:</strong> <span id="martpoint_pay_amount"></span></div>
        <div><strong>Expires:</strong> <span id="martpoint_pay_expiry"></span></div>
      </div>
      <a id="martpoint_pay_checkout_link" class="btn btn-primary" href="#" target="_blank" rel="noopener" hidden style="text-decoration:none;">Open secure checkout</a>
      <button class="btn btn-primary" id="btn_print" type="button" style="display:none;">Print Receipt</button>
      <button class="btn btn-secondary" id="btn_share" type="button" style="display:none;">Share Receipt</button>
      <button class="btn btn-secondary" id="btn_done" type="button" style="margin-bottom:0;">Done</button>
    </div>
  </div>

  <script src="<?= $theme_link; ?>plugins/jQuery/jquery-2.2.3.min.js"></script>
  <script src="<?= $theme_link; ?>plugins/select2/select2.min.js"></script>
  <script src="<?= base_url('theme/js/customer_pricing.js'); ?>?v=2"></script>
  <script>
    var base_url = '<?= base_url(); ?>';
    var cart = [];
    var shippingFee = 0, shippingFeeId = 0, shippingFeeLabel = '';
    var holdData = <?= json_encode($hold ?? null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>;
    var searchItemsMap = {};
    var catalogItemsMap = {};
    var lastSalesId = 0;
    var lastWhatsAppUrl = '';
    var csrf_name = '<?= $this->security->get_csrf_token_name(); ?>';
    var csrf_hash = '<?= $this->security->get_csrf_hash(); ?>';
    // Cashier shift: a payment needs an open shift when the store requires it.
    var shiftRequired = <?= !empty($shift_required) ? 'true' : 'false'; ?>;
    var openShiftId = <?= !empty($open_shift) ? (int)$open_shift->id : 0; ?>;
    var martpointPayEnabled = <?= !empty($martpoint_pay_enabled) ? 'true' : 'false'; ?>;
    var martpointPayProviders = <?= json_encode($martpoint_pay_providers ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>;
    var mobileMartpointProvider = '';
    var mobileMartpointPollTimer = null;
    var mobileMartpointExpiryTimer = null;
    var mobileMartpointSaleId = 0;
    var mobileMartpointInitiated = false;
    var currency = '<?= $this->session->userdata("currency"); ?>';
    var mobileWarehouseId = <?= (int)($warehouse_id ?? 0); ?>;
    var isPharmacyMobile = <?= $mp_is_pharmacy ? 'true' : 'false'; ?>;
    var showSaleStockLabels = <?= !empty($show_sale_stock_labels) ? 'true' : 'false'; ?>;
    var weightScaleMode = <?= json_encode($weight_scale_mode ?? 'analog'); ?>;
    var mobileQtyDecimals = <?= max(0, min(4, (int)qty_decimal())); ?>;
    var mobileQtyStep = mobileQtyDecimals > 0 ? Math.pow(10, -mobileQtyDecimals) : 1;
    function changeMobileWarehouse(value){
      var id = parseInt(value, 10) || 0;
      if(id <= 0) return;
      var nextUrl = new URL(window.location.href);
      nextUrl.searchParams.set('warehouse_id', String(id));
      window.location.assign(nextUrl.toString());
    }
    function toggleTabletCustomerDetails(){
      var details = document.getElementById('tabletCustomerDetails');
      var button = document.querySelector('.tablet-customer-details-toggle');
      if(!details || !button) return;
      var open = details.classList.toggle('is-open');
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
      button.innerHTML = open
        ? '<i class="fa fa-times" aria-hidden="true"></i> Hide customer details'
        : '<i class="fa fa-pencil" aria-hidden="true"></i> Edit customer details';
    }
    function mobilePharmacyNote(){
      if(!isPharmacyMobile) return '';
      var parts = [];
      var fields = [['pharmacy_assessment','Assessment'],['pharmacy_dosage','Dosage / directions'],['pharmacy_counselling','Counselling'],['pharmacy_allergies','Allergies / cautions']];
      fields.forEach(function(pair){ var el = document.getElementById(pair[0]); var value = el ? el.value.trim() : ''; if(value) parts.push(pair[1] + ': ' + value); });
      return parts.join('\n');
    }
    window.openMobilePharmacyConsult = function(){ $('#pharmacy_consult_modal').addClass('active'); };
    window.closeMobilePharmacyConsult = function(){ $('#pharmacy_consult_modal').removeClass('active'); };
    window.saveMobilePharmacyConsult = function(){ var note = mobilePharmacyNote(); $('#pharmacyConsultSummary').text(note || 'No guidance added yet.').show(); closeMobilePharmacyConsult(); };
    $(document).on('click', '.pharmacy-mobile-voice', function(){
      var btn = this, Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
      if(!Recognition){ showToast('Voice dictation is not supported in this browser. You can type the note instead.', 'warning'); return; }
      if(btn._recognition){ btn._recognition.stop(); return; }
      var target = document.getElementById(btn.getAttribute('data-target')); if(!target) return;
      var recognition = new Recognition(); btn._recognition = recognition; recognition.lang = 'en-NG'; recognition.interimResults = false; recognition.continuous = false;
      btn.setAttribute('aria-label', 'Stop dictation'); btn.setAttribute('title', 'Stop dictation'); btn.innerHTML = '<i class="fa fa-stop" aria-hidden="true"></i>';
      recognition.onresult = function(event){ var text = event.results[0][0].transcript.trim(); target.value = (target.value ? target.value + ' ' : '') + text; };
      recognition.onerror = function(){ showToast('Voice note could not be captured.', 'warning'); };
      recognition.onend = function(){ btn._recognition = null; btn.setAttribute('aria-label', 'Dictate'); btn.setAttribute('title', 'Dictate'); btn.innerHTML = '<i class="fa fa-microphone" aria-hidden="true"></i>'; };
      recognition.start();
    });

    function formatMoney(num){
      return currency + ' ' + Number(num).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
    }

    function showToast(message, type){
      type = type || 'error';
      var $toast = $('#toast');
      $toast.removeClass('error success warning').addClass(type).text(message).addClass('active');
      setTimeout(function(){ $toast.removeClass('active'); }, 3000);
    }

    function loadHold(hold){
      console.log('[loadHold] hold', hold);
      if(!hold || !hold.items){ showToast('No held sale data found', 'error'); return; }
      if(hold.items.length === 0){ showToast('Hold has no items', 'warning'); return; }
      showToast('Recalling ' + hold.items.length + ' items', 'success');
      $('#discount').val(hold.discount || 0);
      $('#sales_note').val(hold.sales_note || '');
      // Restore shipping chip selection from the held sale
      if(hold.shipping && hold.shipping.id){
        selectShippingChip(hold.shipping.id);
      }
      cart = hold.items.map(function(it){
        return {
          id: it.id,
          name: it.name || 'Unnamed item',
          price: parseFloat(it.price) || 0,
          pricing_snapshot: it.pricing_snapshot, price_type: it.price_type || hold.price_type || 'retail',
          unit_id: it.unit_id || '', unit_name: it.unit_name || '', conversion_factor: it.conversion_factor || 1,
          purchase_price: parseFloat(it.purchase_price) || 0,
          tax_value: parseFloat(it.tax_value) || 0,
          tax_id: it.tax_id || 0,
          tax_name: it.tax_name || '',
          tax_type: it.tax_type || 'Exclusive',
          qty: parseFloat(it.qty) || 1
        };
      });
      if(hold.customer_id){
        var option = new Option(hold.customer_name || 'Customer', hold.customer_id, true, true);
        $('#customer_id').append(option).trigger('change');
        loadCustomerDue(hold.customer_id);
      }
      $('#price_type').val(hold.price_type || 'retail');
      $('#price_type_chips button').removeClass('active').filter('[data-value="'+hold.price_type+'"]').addClass('active');
      $('#price_type').trigger('change');
      renderCart();
    }

    function addPaymentRow(amount){
      var idx = $('.payment-row').length + 1;
      var tpl = $('#payment_row_template').html().replace(/__IDX__/g, idx);
      var $row = $(tpl);
      $row.find('.payment-row-amount').val(amount ? amount.toFixed(2) : '');
      $row.find('.payment-row-remove').on('click', function(){ $(this).closest('.payment-row').remove(); updateSplitTotals(); updateRemoveButtons(); });
      $row.find('.payment-row-amount').on('input', updateSplitTotals);
      $row.find('select').each(function(){ initCustomSelect($(this)); });
      $('#payment_rows').append($row);
      updateSplitTotals();
      updateRemoveButtons();
    }

    function updateRemoveButtons(){
      $('.payment-row').each(function(i){
        $(this).find('.payment-row-remove').toggle(i > 0);
      });
    }

    function updateSplitTotals(){
      var total = getCartTotal();
      var paid = 0;
      $('.payment-row-amount').each(function(){ paid += (parseFloat($(this).val()) || 0); });
      var balance = Math.max(0, total - paid);
      $('#payment_split_balance').text(formatMoney(balance));
    }

    function getPaymentRows(){
      var rows = [];
      $('.payment-row').each(function(){
        var amt = parseFloat($(this).find('.payment-row-amount').val()) || 0;
        if(amt > 0){
          rows.push({
            amount: amt,
            payment_type: $(this).find('.payment-row-mode').val(),
            account_id: $(this).find('.payment-row-account').val()
          });
        }
      });
      return rows;
    }

    function getRedeemDiscount(){
      var total = parseFloat($('#redeem_discount').val()) || 0;
      return total;
    }

    function setRedeemDiscount(extra){
      $('#redeem_discount').val(extra);
      $('#payment_total').text(formatMoney(getCartTotal()));
      updatePaymentChange();
      updateSplitTotals();
    }

    $(document).on('click', '#payment_add_row', function(){
      addPaymentRow(0);
    });

    $(document).on('click', '#points_apply', function(){
      var customer_id = $('#customer_id').val();
      var points = parseInt($('#points_redeem_amount').val()) || 0;
      if(points <= 0){ showToast('Enter points to redeem', 'warning'); return; }
      if(points > parseInt($('#avail_points').text() || 0)){ showToast('Not enough points', 'warning'); return; }
      $.post(base_url + 'loyalty/get_settings_json', {}, function(settings){
        if(settings && settings.redemption_rate){
          var discount = (points / 100) * parseFloat(settings.redemption_rate);
          $('#redeem_points').val(points);
          setRedeemDiscount(parseFloat($('#redeem_discount').val()||0) + discount);
          showToast('Points applied: ' + formatMoney(discount) + ' off', 'success');
        } else {
          showToast('Loyalty settings not available', 'error');
        }
      }, 'json').fail(function(xhr){
        showToast(typeof mpAjaxError === 'function' ? mpAjaxError(xhr, 'Could not load loyalty settings. Please try again.') : 'Could not load loyalty settings. Please try again.', 'error');
      });
    });

    $(document).on('click', '#store_credit_apply', function(){
      var customer_id = $('#customer_id').val();
      var amount = parseFloat($('#store_credit_redeem_amount').val()) || 0;
      if(amount <= 0){ showToast('Enter store credit amount', 'warning'); return; }
      var balance = parseFloat(window.customerExtras.store_credit_balance) || 0;
      if(amount > balance){ showToast('Store credit exceeds balance', 'warning'); return; }
      $('#redeem_store_credit_val').val(amount);
      setRedeemDiscount(parseFloat($('#redeem_discount').val()||0) + amount);
      showToast('Store credit applied: ' + formatMoney(amount) + ' off', 'success');
    });

    $(document).on('click', '#gift_card_apply', function(){
      var customer_id = $('#customer_id').val();
      var amount = parseFloat($('#gift_card_redeem_amount').val()) || 0;
      var cardNumber = $('#gift_card_number').val().trim();
      if(!cardNumber || amount <= 0){ showToast('Enter gift card and amount', 'warning'); return; }
      $.post(base_url + 'gift_cards/validate_card_ajax', { card_number: cardNumber }, function(card){
        if(card.valid && card.balance >= amount){
          $('#redeem_gift_card_id').val(card.card_id);
          setRedeemDiscount(parseFloat($('#redeem_discount').val()||0) + amount);
          showToast('Gift card applied: ' + formatMoney(amount) + ' off', 'success');
        } else {
          showToast(card.message || 'Invalid card or insufficient balance', 'error');
        }
      }, 'json').fail(function(xhr){
        showToast(typeof mpAjaxError === 'function' ? mpAjaxError(xhr, 'Could not check the gift card. Please try again.') : 'Could not check the gift card. Please try again.', 'error');
      });
    });

    function getActivePriceType(){
      return $('#price_type_chips button.active').data('value') || $('#price_type').val() || 'retail';
    }

    var customerPricePolicy = {source:'normal'}, customerPricingReady = false, customerPricingRequest = 0;
    function selectedPrice(item, unit){
      var normal = selectedNormalPrice(item, unit);
      if(item && item.is_bundle) return normal;
      var activeUnit = unit || ((item.selling_units || []).find(function(u){return u.is_default;}) || (item.selling_units || [])[0]);
      return MpCustomerPricing.price(normal, activeUnit ? activeUnit.wholesale_price : (item.raw_sales_price !== undefined ? item.raw_sales_price : item.sales_price), customerPricePolicy);
    }
    function selectedNormalPrice(item, unit){
      if(unit){
        if(getActivePriceType() === 'retail' && unit.selling_price > 0) return parseFloat(unit.selling_price);
        if(getActivePriceType() === 'wholesale' && unit.wholesale_price > 0) return parseFloat(unit.wholesale_price);
        return parseFloat(unit.selling_price || unit.wholesale_price || 0);
      }
      if(item && item.selling_units && item.selling_units.length > 0){
        var defaultUnit = item.selling_units.find(function(u){ return u.is_default; }) || item.selling_units[0];
        return selectedNormalPrice(item, defaultUnit);
      }
      var retail = parseFloat(item.mrp_price) || 0;
      var wholesale = parseFloat(item.sales_price) || 0;
      if(getActivePriceType() === 'retail'){
        if(retail > 0) return retail;
        return <?= mp_feature_enabled('auto_retail_markup') ? '0' : 'wholesale'; ?>;
      }
      return wholesale;
    }

    function getCartTotal(){
      var subtotal = 0;
      cart.forEach(function(item){
        var line = item.qty * mobileWeightUnitPrice(item);
        if(item.tax_type === 'Exclusive'){
          line += (line * item.tax_value / 100);
        }
        subtotal += line;
      });
      var discount = parseFloat($('#discount').val()) || 0;
      var redeem = parseFloat($('#redeem_discount').val()) || 0;
      return Math.max(0, subtotal - discount - redeem + shippingFee);
    }

    function mobileWeightUnitPrice(item){
      if(!item || !item.weight_pricing_enabled) return parseFloat(item.price) || 0;
      var base = parseFloat(item.weight_pricing_base_kg) || 1;
      var step = parseFloat(item.weight_pricing_increment_kg) || 0.05;
      var charge = parseFloat(item.weight_pricing_increment_charge) || 0;
      var lines = (weightScaleMode === 'digital') ? 0 : (parseInt(item.weight_lines, 10) || 0);
      var digitalKg = (weightScaleMode === 'analog')
        ? Math.max(0, (parseFloat(item.weight_base_qty) || 0) * base)
        : Math.max(0, parseFloat(item.weight_digital_kg) || 0);
      var total = ((digitalKg / base) * (parseFloat(item.price) || 0)) + (lines * charge);
      return item.qty > 0 ? total / item.qty : 0;
    }

    function mobileExceedsStock(item, baseQty){
      if(!item || Number(item.service_bit) === 1) return false;
      var stock = parseFloat(item.stock);
      if(!isFinite(stock)) stock = 0;
      return (parseFloat(baseQty) || 0) > stock + 0.000001;
    }

    function setMobileWeight(index, part, value){
      var item = cart[index]; if(!item) return;
      var previous = { qty:item.qty, weight_base_qty:item.weight_base_qty, weight_digital_kg:item.weight_digital_kg, weight_lines:item.weight_lines };
      if(part === 'kg') item.weight_base_qty = Math.max(0, parseFloat(value) || 0);
      if(part === 'digital') item.weight_digital_kg = Math.max(0, parseFloat(value) || 0);
      if(part === 'lines') item.weight_lines = Math.max(0, parseInt(value, 10) || 0);
      var base = parseFloat(item.weight_pricing_base_kg) || 1;
      var step = parseFloat(item.weight_pricing_increment_kg) || 0.05;
      item.qty = weightScaleMode === 'analog'
        ? ((parseFloat(item.weight_base_qty) || 0) * base) + ((parseInt(item.weight_lines, 10) || 0) * step)
        : (parseFloat(item.weight_digital_kg) || 0) + ((weightScaleMode === 'hybrid' ? (parseInt(item.weight_lines, 10) || 0) : 0) * step);
      if(mobileExceedsStock(item, item.qty * (item.conversion_factor || 1))){
        item.qty = previous.qty; item.weight_base_qty = previous.weight_base_qty; item.weight_digital_kg = previous.weight_digital_kg; item.weight_lines = previous.weight_lines;
        showToast('Not enough stock for ' + item.name, 'warning'); renderCart(); return;
      }
      renderCart();
    }

    function setMobileQty(index, value){
      var item = cart[index]; if(!item || item.weight_pricing_enabled) return;
      var raw = String(value == null ? '' : value).trim();
      var qty = Number(raw);
      if(!raw || !isFinite(qty) || qty <= 0){
        showToast('Enter a quantity greater than zero.', 'warning'); renderCart(); return;
      }
      var rounded = Number(qty.toFixed(mobileQtyDecimals));
      if(Math.abs(rounded - qty) > 0.0000001){
        showToast('This store allows ' + mobileQtyDecimals + ' decimal place(s) for quantity.', 'warning'); renderCart(); return;
      }
      if(mobileExceedsStock(item, rounded * (item.conversion_factor || 1))){
        showToast('Not enough stock for ' + item.name, 'warning'); renderCart(); return;
      }
      item.qty = rounded; renderCart();
    }

    function updatePaymentChange(){
      var total = getCartTotal();
      var paid = parseFloat($('#payment_amount_paid').val()) || 0;
      if(paid > total){
        $('#payment_change_amount').text(formatMoney(paid - total));
        $('#payment_change_row').show();
      } else {
        $('#payment_change_row').hide();
      }
    }

    function calculatePlan(){
      var total = getCartTotal();
      var downPct = parseFloat($('#bnpl_down_pct').val()) || 0;
      var count = parseInt($('#bnpl_count').val()) || 0;
      var downAmt = Math.round((total * downPct / 100) * 100) / 100;
      var remain = Math.round((total - downAmt) * 100) / 100;
      var eachAmt = count > 0 ? (Math.round((remain / count) * 100) / 100) : 0;
      $('#bnpl_down_amt').val(downAmt.toFixed(2));
      $('#bnpl_each_amt').val(eachAmt.toFixed(2));
    }

    $(document).on('input', '#bnpl_down_pct', function(){
      calculatePlan();
    });

    $(document).on('click', '.option-chips button', function(){
      $(this).siblings().removeClass('active');
      $(this).addClass('active');
      var $chips = $(this).closest('.option-chips');
      if($chips.attr('id') === 'bnpl_count_chips'){
        $('#bnpl_count').val($(this).data('value'));
      } else if($chips.attr('id') === 'bnpl_frequency_chips'){
        $('#bnpl_frequency').val($(this).data('value'));
      } else if($chips.attr('id') === 'price_type_chips'){
        $('#price_type').val($(this).data('value')).trigger('change');
      }
      calculatePlan();
    });

    // Manual shipping — chip selection (server verifies the fee on save)
    function selectShippingChip(id){
      var chip = $('#shipping_chips .ship-chip[data-id="' + id + '"]');
      if(!chip.length) chip = $('#shipping_chips .ship-chip[data-id="0"]');
      $('#shipping_chips .ship-chip').removeClass('active');
      chip.addClass('active');
      shippingFeeId = parseInt(chip.data('id')) || 0;
      shippingFee = parseFloat(chip.data('fee')) || 0;
      shippingFeeLabel = chip.data('label') || '';
      var note = $('#ship_fee_note');
      if(shippingFeeId && shippingFee > 0){
        note.text('+' + formatMoney(shippingFee) + ' shipping added to total').show();
      } else {
        note.hide();
      }
      renderCart();
    }
    $(document).on('click', '#shipping_chips .ship-chip', function(){
      selectShippingChip($(this).data('id'));
    });

    function renderCart(){
      var html = '';
      if(cart.length === 0){
        $('#cart').html('<div class="empty-cart">' + (isPharmacyMobile ? 'No medicines selected. Search to add.' : 'No items yet. Search to add.') + '</div>');
      } else {
        cart.forEach(function(item, index){
          var unitLabel = item.unit_name ? ' · ' + item.unit_name : '';
          html += '<div class="cart-item" data-index="'+index+'">' +
            '<div>' +
              '<div class="name">'+(item.name || 'Unnamed item')+'</div>' +
              '<div class="meta">'+formatMoney(mobileWeightUnitPrice(item))+' · '+item.tax_type+unitLabel+'</div>' +
            '</div>' +
            (item.weight_pricing_enabled ? '<div class="qty weight-qty">' +
              (weightScaleMode === 'analog'
                ? '<label>KG <input type="number" min="0" step="1" value="'+(item.weight_base_qty || 0)+'" data-weight-part="kg"></label>'
                : '<label>Measured kg <input type="number" min="0.001" step="0.001" value="'+(item.weight_digital_kg || 0)+'" data-weight-part="digital"></label>') +
              (weightScaleMode !== 'digital' ? '<label>Lines <input type="number" min="0" step="1" value="'+(item.weight_lines || 0)+'" data-weight-part="lines"></label>' : '') +
              '<small>'+Number(item.qty || 0).toFixed(3)+' kg</small></div>' : '<div class="qty">' +
              '<button class="qty-minus">-</button>' +
              '<input class="mobile-qty-input" aria-label="Quantity for '+String(item.name || 'item').replace(/[&<>\"']/g, '')+'" type="number" min="'+mobileQtyStep+'" step="'+mobileQtyStep+'" value="'+Number(item.qty || 0).toFixed(mobileQtyDecimals)+'" data-qty-index="'+index+'">' +
              '<button class="qty-plus">+</button>' +
            '</div>') +
          '</div>';
        });
        $('#cart').html(html);
      }
      var total = getCartTotal();
      $('#grand_total').text(formatMoney(total));
      if($('#payment_modal').hasClass('active')){
        $('#payment_total').text(formatMoney(total));
        updatePaymentChange();
      }
    }

    function openUnitPicker(item, callback){
      $('#unit_picker_title').text(item.item_name || 'Select Unit');
      var body = $('#unit_picker_body').empty();
      (item.selling_units || []).forEach(function(unit){
        var p = selectedPrice(item, unit);
        var label = (unit.unit_shortcode || unit.unit_name || 'Unit') + ' (x' + (unit.conversion_factor || 1) + ')';
        var btn = $('<button class="btn btn-secondary" type="button"></button>').text(label + ' — ' + formatMoney(p));
        btn.on('click', function(){
          $('#unit_picker_modal').removeClass('active');
          callback(unit);
        });
        body.append(btn);
      });
      $('#unit_picker_modal').addClass('active');
    }

    function addItem(item, selectedUnit){
      if(!item || !item.id) return;

      // Show unit picker if product has multiple selling units and no unit chosen yet
      if(!selectedUnit && item.selling_units && item.selling_units.length > 1){
        openUnitPicker(item, function(u){ addItem(item, u); });
        return;
      }
      if(!selectedUnit && item.selling_units && item.selling_units.length === 1){
        selectedUnit = item.selling_units[0];
      }

      var price = selectedPrice(item, selectedUnit);
      if(!customerPricingReady || price === null || price < 0){
        showToast('No ' + ($('#price_type').val() === 'retail' ? 'retail (MRP)' : 'wholesale') + ' price for this item.', 'error');
        return;
      }
      if(item.promo_name){
        showToast(item.item_name + ' — Promo: ' + item.promo_name, 'success');
      }

      var unitId = selectedUnit ? (selectedUnit.unit_id || '') : '';
      var unitName = selectedUnit ? (selectedUnit.unit_shortcode || selectedUnit.unit_name || '') : (item.unit || '');
      var conversionFactor = selectedUnit ? (parseFloat(selectedUnit.conversion_factor) || 1) : 1;

      var found = cart.find(function(c){ return c.id == item.id && c.unit_id == unitId; });
      var itemStock = parseFloat(item.stock) || 0;
      if(mobileExceedsStock(item, ((found ? found.qty : 0) + 1) * conversionFactor)){
        showToast('Not enough stock — ' + item.item_name + ': 1 ' + (unitName || 'unit') + ' uses ' + conversionFactor + ' stock units, only ' + itemStock + ' available', 'warning');
        return;
      }
      if(found){
        if(found.weight_pricing_enabled){
          if(weightScaleMode === 'analog') found.weight_base_qty = (parseFloat(found.weight_base_qty) || 0) + 1;
          else found.weight_digital_kg = (parseFloat(found.weight_digital_kg) || 0) + 1;
          var step = parseFloat(found.weight_pricing_increment_kg) || 0.05;
          found.qty = weightScaleMode === 'analog'
            ? ((parseFloat(found.weight_base_qty) || 0) * (parseFloat(found.weight_pricing_base_kg) || 1)) + ((parseInt(found.weight_lines, 10) || 0) * step)
            : (parseFloat(found.weight_digital_kg) || 0) + ((weightScaleMode === 'hybrid' ? (parseInt(found.weight_lines, 10) || 0) : 0) * step);
        } else found.qty += 1;
      } else {
        cart.push({
          id: item.id,
          pricing_product: item,
          pricing_unit: selectedUnit,
          price_type: getActivePriceType(),
          pricing_snapshot: item.is_bundle ? null : customerPricePolicy,
          name: item.item_name,
          price: price,
          purchase_price: parseFloat(item.purchase_price) || 0,
          tax_value: parseFloat(item.tax_value) || 0,
          tax_id: item.tax_id || 0,
          tax_name: item.tax_name || '',
          tax_type: item.tax_type || 'Exclusive',
          unit_id: unitId,
          unit_name: unitName,
          conversion_factor: conversionFactor,
          stock: parseFloat(item.stock) || 0,
          qty: 1,
          weight_pricing_enabled: !!parseInt(item.weight_pricing_enabled, 10),
          weight_pricing_base_kg: parseFloat(item.weight_pricing_base_kg) || 1,
          weight_pricing_increment_kg: parseFloat(item.weight_pricing_increment_kg) || 0.05,
          weight_pricing_increment_charge: parseFloat(item.weight_pricing_increment_charge) || 0,
          weight_base_qty: weightScaleMode === 'analog' && !!parseInt(item.weight_pricing_enabled, 10) ? 1 : 0,
          weight_digital_kg: weightScaleMode !== 'analog' && !!parseInt(item.weight_pricing_enabled, 10) ? 1 : 0,
          weight_lines: 0
        });
        if(item.weight_pricing_enabled) cart[cart.length - 1].qty = weightScaleMode === 'analog' ? (parseFloat(item.weight_pricing_base_kg) || 1) : 1;
      }
      $('#item_results').hide();
      $('#item_search').val('');
      $('#barcode_input').val('');
      renderCart();
      showToast(item.item_name + ' added', 'success');
    }

    function showResults(items){
      searchItemsMap = {};
      if(items.length === 0){
        $('#item_results').hide();
        return;
      }
      var html = '';
      items.forEach(function(item){
        searchItemsMap[item.id] = item;
        var resultPrice = selectedPrice(item);
        var resultSale = showSaleStockLabels && parseFloat(item.original_price || 0) > resultPrice;
        var resultOld = resultSale ? ' <del style="color:var(--mp-muted);font-size:11px;">'+formatMoney(item.original_price)+'</del>' : '';
        var outOfStock = Number(item.service_bit) !== 1 && (parseFloat(item.stock) || 0) <= 0;
        var resultStock = Number(item.service_bit) === 1 ? '<span>Service</span>' : (outOfStock ? '<span style="color:var(--mp-danger);font-weight:700;">Out of stock</span>' : 'Stock: '+(item.stock || 0));
        html += '<div class="result-item'+(outOfStock ? ' out-of-stock' : '')+'" data-id="'+item.id+'"'+(outOfStock ? ' aria-disabled="true"' : '')+'>' +
          '<div class="title">'+item.item_name+'</div>' +
          '<div class="meta">'+(resultSale ? '<strong style="color:var(--mp-danger);">SALE</strong> ' : '')+formatMoney(resultPrice)+resultOld+' · '+resultStock+'</div>' +
        '</div>';
      });
      $('#item_results').html(html).show();
    }

    function searchItems(q){
      q = $.trim(q || '');
      if(!q || q.length < 2){
        if(itemSearchRequest && itemSearchRequest.readyState !== 4) itemSearchRequest.abort();
        searchItemsMap = {};
        $('#item_results').empty().hide();
        return;
      }
      if(itemSearchRequest && itemSearchRequest.readyState !== 4) itemSearchRequest.abort();
      itemSearchRequest = $.get(base_url + 'mobile/item_search', { q: q, price_type: getActivePriceType(), warehouse_id: mobileWarehouseId, _: new Date().getTime() }, function(data){
        if($.trim($('#item_search').val()) !== q) return;
        if(typeof data === 'string') data = JSON.parse(data);
        showResults(data || []);
      }, 'json').fail(function(xhr){
        if(xhr.statusText === 'abort') return;
        showToast(typeof mpAjaxError === 'function' ? mpAjaxError(xhr, 'Could not search right now. Please try again.') : 'Could not search right now. Please try again.', 'error');
      });
    }

    function addByBarcode(q){
      if(!q) return;
      $.get(base_url + 'mobile/item_search', { q: q, price_type: getActivePriceType(), warehouse_id: mobileWarehouseId, _: new Date().getTime() }, function(data){
        if(typeof data === 'string') data = JSON.parse(data);
        var items = data || [];
        if(items.length === 1){
          var item = items[0];
          var qLower = q.toLowerCase();
          var matchedUnit = null;
          if(item.selling_units && item.selling_units.length > 0){
            matchedUnit = item.selling_units.find(function(u){ return u.barcode && u.barcode.toLowerCase() === qLower; }) || null;
            if(!matchedUnit) matchedUnit = item.selling_units.find(function(u){ return u.is_default; }) || item.selling_units[0];
          }
          addItem(item, matchedUnit);
        } else if(items.length > 1){
          showResults(items);
        } else {
          showToast('Item not found: ' + q, 'warning');
        }
      }).fail(function(xhr){
        showToast(typeof mpAjaxError === 'function' ? mpAjaxError(xhr, 'Could not search right now. Please try again.') : 'Could not search right now. Please try again.', 'error');
      });
    }

    function getThumb(url){
      return url || 'theme/images/no_image.png';
    }

    function loadCategories(){
      $.get(base_url + 'mobile/categories', { _: new Date().getTime() }, function(data){
        if(typeof data === 'string') data = JSON.parse(data);
        var categories = data || [];
        var html = '<option value="">All Cat</option>';
        categories.forEach(function(cat){
          html += '<option value="'+cat.id+'">'+cat.category_name+'</option>';
        });
        $('#catalog_category').html(html);
        initCustomSelect($('#catalog_category'), function(){ loadCatalog(); });
      }).fail(function(){
        $('#catalog_category').html('<option value="">All Cat</option>');
        initCustomSelect($('#catalog_category'), function(){ loadCatalog(); });
      });
    }

    function loadBrands(){
      $.get(base_url + 'mobile/brands', { _: new Date().getTime() }, function(data){
        if(typeof data === 'string') data = JSON.parse(data);
        var brands = data || [];
        var html = '<option value="">All Brands</option>';
        brands.forEach(function(brand){
          html += '<option value="'+brand.id+'">'+brand.brand_name+'</option>';
        });
        $('#catalog_brand').html(html);
        initCustomSelect($('#catalog_brand'), function(){ loadCatalog(); });
      }).fail(function(){
        $('#catalog_brand').html('<option value="">All Brands</option>');
        initCustomSelect($('#catalog_brand'), function(){ loadCatalog(); });
      });
    }

    function loadCatalog(){
      var category = $('#catalog_category').val();
      var brand = $('#catalog_brand').val();
      var activeType = getActivePriceType();
      $.get(base_url + 'mobile/item_search', { q: '', category: category, brand: brand, price_type: activeType, warehouse_id: mobileWarehouseId, _: new Date().getTime(), limit: 100 }, function(data){
        if(typeof data === 'string') data = JSON.parse(data);
        var items = data || [];
        $('#catalog_count').text(items.length + ' product' + (items.length === 1 ? '' : 's'));
        if(items.length === 0){
          $('#catalog_items').html('<span class="empty-cart" style="padding:12px;">No products match this filter</span>');
          return;
        }
        catalogItemsMap = {};
        var activeLabel = activeType === 'retail' ? (isPharmacyMobile ? 'Standard' : 'Retail') : (isPharmacyMobile ? 'Trade' : 'Wholesale');
        var altLabel = activeType === 'retail' ? (isPharmacyMobile ? 'Trade' : 'Wholesale') : (isPharmacyMobile ? 'Standard' : 'Retail');
        var html = '';
        items.forEach(function(item){
          catalogItemsMap[String(item.id)] = item;
          var retail = parseFloat(item.mrp_price) || 0;
          var wholesale = parseFloat(item.sales_price) || 0;
          // Fallback: if retail (MRP) is not set, use wholesale so a real price always shows.
          if(retail <= 0) retail = wholesale;
          var active = activeType === 'retail' ? retail : wholesale;
          var altPrice = activeType === 'retail' ? wholesale : retail;
          var catalogSale = showSaleStockLabels && parseFloat(item.original_price || 0) > active;
          var thumb = base_url + getThumb(item.item_image);
          html += '<div class="recent-item" data-id="'+item.id+'">' +
                    '<img src="'+thumb+'" alt="" onerror="this.src=\'' + base_url + 'theme/images/no_image.png\'">' +
                    '<div class="name">'+item.item_name+'</div>' +
                    '<div class="price">'+(catalogSale ? '<span style="display:block;color:var(--mp-danger);font-size:10px;text-transform:uppercase;">Sale</span>' : '')+formatMoney(active)+(catalogSale ? ' <del class="price-alt">'+formatMoney(item.original_price)+'</del>' : '')+'</div>' +
                    '<div class="price-alt">'+altLabel+': '+formatMoney(altPrice)+'</div>' +
                  '</div>';
        });
        $('#catalog_items').html(html);
      }).fail(function(xhr){
        var msg = (typeof mpAjaxError === 'function') ? mpAjaxError(xhr, 'Could not load products. Tap a filter to retry.') : 'Could not load products. Tap a filter to retry.';
        $('#catalog_count').text('Failed to load products');
        $('#catalog_items').empty().append($('<span class="empty-cart" style="padding:12px;"></span>').text(msg));
      });
    }

    var customerAddressLoadedFor = null;
    function loadCustomerDue(customer_id){
      if(!customer_id){
        customerAddressLoadedFor = null;
        $('#customer_address').val('').prop('disabled', false);
        $('#customer_due').hide();
        return;
      }
      customerAddressLoadedFor = null;
      $('#customer_address').val('').prop('disabled', true);
      $.get(base_url + 'mobile/customer_due/' + customer_id, function(data){
        if(typeof data === 'string') data = JSON.parse(data);
        if(String($('#customer_id').val()) === String(customer_id)){
          $('#customer_address').val(data.address || '').prop('disabled', false);
          customerAddressLoadedFor = String(customer_id);
        }
        window.customerExtras = data || {};
        window.customerMobile = (data.mobile || '').replace(/\D/g, '');
        $('#customer_contact_summary').text(data.mobile || '');
        $('#customer_email').val(data.email || '');
        var due = parseFloat(data.due) || 0;
        if(due > 0){
          $('#customer_due').html('Previous due: <strong>' + formatMoney(due) + '</strong>').show();
        } else {
          $('#customer_due').hide();
        }
        $('#customer_advance_label').text('Advance: ' + formatMoney(data.tot_advance || 0));
        $('#avail_points').text(data.loyalty_points || 0);
        $('#avail_store_credit').text(formatMoney(data.store_credit_balance || 0));
        if((data.loyalty_points || 0) > 0 || (data.store_credit_balance || 0) > 0 || (data.gift_card_balance || 0) > 0){
          $('#payment_loyalty').show();
        } else {
          $('#payment_loyalty').hide();
        }
      }).fail(function(xhr){
        if(String($('#customer_id').val()) === String(customer_id)){
          $('#customer_address').prop('disabled', false);
        }
        showToast(typeof mpAjaxError === 'function' ? mpAjaxError(xhr, 'Could not load this customer’s balance details. The sale can continue, but due and loyalty info may be missing.') : 'Could not load this customer’s balance details. The sale can continue, but due and loyalty info may be missing.', 'warning');
      });
    }
    $('#customer_address').on('input', function(){
      var selectedCustomerId = $('#customer_id').val();
      customerAddressLoadedFor = selectedCustomerId ? String(selectedCustomerId) : null;
    });

    $('#customer_id').select2({
      ajax: {
        url: base_url + 'mobile/customer_search',
        dataType: 'json',
        delay: 250,
        data: function(params){ return { q: params.term }; },
        processResults: function(data){ return { results: data.map(function(r){ return { id: r.id, text: r.customer_name }; }) }; }
      },
      minimumInputLength: 1
    }).on('change', function(){
      loadCustomerDue($(this).val());
      loadCustomerVehicles($(this).val());
      refreshMobileCustomerPricing();
    });

    $('#add_customer_open').on('click', function(){
      $('#new_customer_name, #new_customer_mobile, #new_customer_address, #new_customer_email').val('');
      $('#add_customer_modal').addClass('active');
      setTimeout(function(){ $('#new_customer_name').trigger('focus'); }, 50);
    });
    $('#add_customer_close').on('click', function(){ $('#add_customer_modal').removeClass('active'); });
    $('#add_customer_modal').on('click', function(e){
      if(e.target === this) $(this).removeClass('active');
    });
    $('#add_customer_submit').on('click', function(){
      var $button = $(this);
      var name = $.trim($('#new_customer_name').val());
      if(!name){ showToast('Enter the customer name', 'warning'); $('#new_customer_name').trigger('focus'); return; }
      $button.prop('disabled', true).text('Saving…');
      $.ajax({
        url: base_url + 'customers/add_customer_ajax',
        type: 'POST',
        dataType: 'json',
        data: {
          customer_name: name,
          mobile: $.trim($('#new_customer_mobile').val()),
          address: $.trim($('#new_customer_address').val()),
          email: $.trim($('#new_customer_email').val()),
          [csrf_name]: csrf_hash
        }
      }).done(function(result){
        if(!result || result.status !== 'success' || !(Number(result.customer_id) > 0)){
          showToast((result && result.message) || 'Could not add customer', 'error');
          return;
        }
        $('#customer_id').append(new Option(result.customer_name, result.customer_id, true, true)).trigger('change');
        $('#add_customer_modal').removeClass('active');
        showToast(result.existing ? (result.customer_name + ' selected') : (result.customer_name + ' added'), 'success');
      }).fail(function(xhr){
        var message = 'Could not add customer. Please try again.';
        try { var response = JSON.parse(xhr.responseText); if(response.message) message = response.message; } catch(e) {}
        showToast(message, 'error');
      }).always(function(){ $button.prop('disabled', false).text('Save customer'); });
    });

    // Fit-to-vehicle: tyre shops bill a fitting to the exact car on file.
    var mpVehicleIds = [];
    window.loadCustomerVehicles = function(cid){
      var $wrap = $('#mpVehicleWrap');
      if(!$wrap.length){ return; }
      var keep = $('#vehicle_id').val() || '0';
      $wrap.hide();
      mpVehicleIds = [];
      if(!cid || cid == '<?= get_walk_in_customer_id(); ?>'){ return; }
      $.get(base_url + 'automobile/customer_vehicles/' + cid, function(res){
        var list = (res && res.vehicles) || [];
        var $sel = $('#vehicle_id');
        $sel.empty().append(new Option('No vehicle', '0', true, true));
        list.forEach(function(v){
          mpVehicleIds.push(String(v.id));
          $sel.append(new Option(v.label, v.id));
        });
        if(keep !== '0' && mpVehicleIds.indexOf(keep) !== -1) $sel.val(keep);
        if(list.length) $wrap.show();
      }, 'json').fail(function(){ /* no vehicle list is not a sale blocker */ });
    };
    function currentVehicleId(){
      if(!$('#mpVehicleWrap').length || $('#mpVehicleWrap').css('display') === 'none') return 0;
      var v = String($('#vehicle_id').val() || '0');
      return mpVehicleIds.indexOf(v) !== -1 ? parseInt(v, 10) : 0;
    }

    var itemSearchRequest = null;
    $('#item_search').on('input', function(){
      var q = $(this).val().trim();
      if(q.length >= 2) searchItems(q);
      else searchItems('');
    });

    // Tyre Finder opens the till on the chosen tyre.
    var findTerm = new URLSearchParams(window.location.search).get('find');
    if(findTerm) $('#item_search').val(findTerm.slice(0, 100)).trigger('input');

    $('#item_search_btn').on('click', function(){
      searchItems($('#item_search').val().trim());
    });

    $(document).on('click', '.result-item', function(){
      var id = $(this).data('id');
      addItem(searchItemsMap[id]);
    });

    $(document).on('click', '.recent-item[data-id]', function(){
      var item = catalogItemsMap[String($(this).data('id'))];
      if(!item){ showToast('Product not found', 'error'); return; }
      addItem(item);
    });

    $('#catalog_toggle').on('click', function(){
      var open = $('#catalog_dropdown').toggle().is(':visible');
      $('#catalog_chevron').toggleClass('fa-chevron-down fa-chevron-up');
    });

    $('#catalog_close').on('click', function(){
      $('#catalog_dropdown').hide();
      $('#catalog_chevron').removeClass('fa-chevron-up').addClass('fa-chevron-down');
    });

    $('#barcode_input').on('keypress', function(e){
      if(e.which === 13){
        addByBarcode($(this).val().trim());
      }
    });

    $('#barcode_btn').on('click', function(){
      addByBarcode($('#barcode_input').val().trim());
    });

    $(document).on('click', '.qty-plus', function(){
      var idx = $(this).closest('.cart-item').data('index');
      var item = cart[idx];
      if(mobileExceedsStock(item, (item.qty + mobileQtyStep) * (item.conversion_factor || 1))){
        showToast('Not enough stock for ' + item.name, 'warning');
        return;
      }
      item.qty = Number((item.qty + mobileQtyStep).toFixed(mobileQtyDecimals));
      renderCart();
    });

    $(document).on('change', '[data-qty-index]', function(){
      setMobileQty(parseInt($(this).attr('data-qty-index'), 10), this.value);
    });

    $(document).on('change', '[data-weight-part]', function(){
      var idx = $(this).closest('.cart-item').data('index');
      setMobileWeight(idx, $(this).attr('data-weight-part'), this.value);
    });

    $(document).on('click', '.qty-minus', function(){
      var idx = $(this).closest('.cart-item').data('index');
      cart[idx].qty = Number((cart[idx].qty - mobileQtyStep).toFixed(mobileQtyDecimals));
      if(cart[idx].qty <= 0) cart.splice(idx, 1);
      renderCart();
    });

    function repriceMobileCart(){
      cart.forEach(function(item){
        if(!item.pricing_product){return;}
        item.price=selectedPrice(item.pricing_product,item.pricing_unit);
        item.price_type=getActivePriceType();
        item.pricing_snapshot=item.pricing_product.is_bundle ? null : customerPricePolicy;
      });
      renderCart();
    }
    function refreshMobileCustomerPricing(){
      var request=++customerPricingRequest; customerPricingReady=false;
      MpCustomerPricing.load(base_url, <?= (int)get_current_store_id(); ?>, $('#customer_id').val()).then(function(policy){
        if(request!==customerPricingRequest)return;
        customerPricePolicy=policy;customerPricingReady=true;
        $('#customerPricingInfo').text(MpCustomerPricing.label(policy));
        $('#price_type_chips button').prop('disabled',policy.source==='group');
        if(policy.source==='group'){$('#price_type').val('wholesale');$('#price_type_chips button').removeClass('active').filter('[data-value="wholesale"]').addClass('active');}
        repriceMobileCart();loadCatalog();
      }).catch(function(error){if(request===customerPricingRequest){$('#customerPricingInfo').text(error.message);showToast(error.message,'error');}});
    }
    $(document).on('change', '#price_type', function(){
      repriceMobileCart();
      var q = $('#item_search').val().trim();
      if(q.length >= 2) searchItems(q);
      loadCatalog();
      renderCart();
    });

    $(document).on('input', '#discount', function(){
      renderCart();
    });

    $(document).on('change', '#catalog_category', function(){
      loadCatalog();
    });

    $(document).on('change', '#catalog_brand', function(){
      loadCatalog();
    });

    $('#payment_amount_paid').on('input', function(){
      updatePaymentChange();
    });

    refreshMobileCustomerPricing();
    var selectedAction = '';

    function openPayment(action){
      if(!customerPricingReady || cart.some(function(item){return item.price===null;})){showToast('Refresh customer pricing before payment.','warning');return;}
      var customer_id = $('#customer_id').val();
      if(!customer_id){ showToast('Please select a customer', 'warning'); return; }
      if(cart.length === 0){ showToast('Please add at least one item', 'warning'); return; }
      if(shiftRequired && !openShiftId){ openShiftSheet(); return; }

      selectedAction = action;
      $('#redeem_discount').val('0');
      $('#redeem_points').val('0');
      $('#redeem_store_credit_val').val('0');
      $('#redeem_gift_card_id').val('');
      var total = getCartTotal();
      $('#payment_total').text(formatMoney(total));
      $('#payment_change_row').hide();

      if(action === 'pay'){
        $('#payment_title').text('Pay Sale');
        $('#payment_reference').val('');
        $('#payment_reference_group').show();
        $('#payment_mode_group').show();
        $('#payment_amount_group').show();
        $('#payment_account_group').show();
        $('#payment_plan_fields').hide();
        $('#payment_rows').hide();
        $('#payment_add_row').hide();
        $('#payment_split_summary').hide();
        $('#payment_amount_paid').val(total.toFixed(2)).attr('placeholder','Enter amount received');
        $('#payment_confirm').text('Confirm Payment');
        initCustomSelect($('#payment_mode_select'));
        initCustomSelect($('#account_id_select'));
      } else if(action === 'split'){
        $('#payment_title').text('Split Payment');
        $('#payment_reference_group').hide();
        $('#payment_mode_group').hide();
        $('#payment_amount_group').hide();
        $('#payment_account_group').hide();
        $('#payment_plan_fields').hide();
        $('#payment_split_summary').show();
        $('#payment_change_row').hide();
        $('#payment_rows').show().html('');
        $('#payment_add_row').show();
        addPaymentRow(0);
        $('#payment_confirm').text('Confirm Split');
      } else if(action === 'plan'){
        $('#payment_title').text('PayPlan');
        $('#payment_reference_group').hide();
        $('#payment_mode_group').show();
        $('#payment_amount_group').hide();
        $('#payment_account_group').show();
        $('#payment_plan_fields').show();
        $('#payment_rows').hide();
        $('#payment_add_row').hide();
        $('#payment_split_summary').hide();
        $('#payment_mode_select').val($('#payment_mode_select option:first').val());
        var today = new Date();
        var inOneWeek = new Date(today.getTime() + 7 * 24 * 60 * 60 * 1000);
        $('#bnpl_first_due').val(inOneWeek.toISOString().split('T')[0]);
        calculatePlan();
        $('#payment_confirm').text('Confirm Plan');
        initCustomSelect($('#payment_mode_select'));
        initCustomSelect($('#account_id_select'));
      }

      updatePaymentChange();
      $('#payment_modal').addClass('active');
    }

    /* Running tabs: the tab only groups rounds; the money stays on the invoice. */
    var mpTabs = [];
    var mpTabId = 0;
    function mpSelectedTabId(){ return mpTabId || 0; }
    function mpTableForTab(){ return parseInt($('#table_id').val() || '0', 10) || 0; }
    function mpRenderTabChips(){
      var box = document.getElementById('mpTabChips');
      if(!box) return;
      var tableId = mpTableForTab();
      var html = '<button type="button" class="chip' + (mpTabId === 0 ? ' active' : '') + '" onclick="mpPickTab(0)">Pay this round now</button>';
      mpTabs.forEach(function(t){
        if(tableId > 0 && Number(t.table_id) > 0 && Number(t.table_id) !== tableId) return;
        html += '<button type="button" class="chip' + (mpTabId === Number(t.id) ? ' active' : '') + '" onclick="mpPickTab(' + Number(t.id) + ')">'
             + escMP(t.tab_code) + ' · ' + Number(t.rounds) + ' rd · ' + escMP(t.outstanding_fmt) + ' owing</button>';
      });
      html += '<button type="button" class="chip" onclick="mpOpenTab()">+ New tab</button>';
      box.innerHTML = html;
      var hint = document.getElementById('mpTabHint');
      if(hint) hint.style.display = mpTabId > 0 ? 'block' : 'none';
    }
    function mpPickTab(id){ mpTabId = Number(id) || 0; mpRenderTabChips(); }
    function mpLoadTabs(){
      if(!document.getElementById('mpTabChips')) return;
      $.get(base_url + 'operations/tabs_ajax', function(res){
        if(!res || !res.success) return;
        mpTabs = res.tabs || [];
        if(mpTabId && !mpTabs.some(function(t){ return Number(t.id) === mpTabId; })) mpTabId = 0;
        mpRenderTabChips();
      }, 'json');
    }
    function mpOpenTab(){
      var body = {
        table_id: mpTableForTab(),
        guest_name: '',
        covers: 0,
        tab_key: 'tab-' + Date.now() + '-' + Math.random().toString(36).slice(2)
      };
      body[csrf_name] = csrf_hash;
      $.post(base_url + 'operations/tab_open', body, function(res){
        if(res && res.success){
          mpLoadTabs();
          mpTabId = Number(res.id) || 0;
          mpRenderTabChips();
          showToast(res.tab_code + ' is now running.', 'success');
        } else {
          showToast((res && res.message) || 'Could not open a tab.', 'error');
        }
      }, 'json').fail(function(){ showToast('Could not open a tab. Check your connection.', 'error'); });
    }
    function escMP(v){
      var d = document.createElement('div');
      d.textContent = (v === null || v === undefined) ? '' : String(v);
      return d.innerHTML;
    }
    $(document).on('change', '#table_id', function(){
      // A round picked for another table must not stay on this table's tab.
      mpTabId = 0;
      mpRenderTabChips();
    });
    mpLoadTabs();

    var mpDiscountApproval = null; // {amount, log_id} once a manager has approved
    function mpDiscountSubtotal(){
      var subtotal = 0;
      cart.forEach(function(item){ subtotal += (parseFloat(item.qty) || 0) * mobileWeightUnitPrice(item); });
      return subtotal;
    }
    function mpDiscountAmountTotal(){
      return (parseFloat($('#discount').val()) || 0) + (parseFloat($('#redeem_discount').val()) || 0);
    }
    function mpAskDiscountApproval(message, amount, done){
      var pct = mpDiscountSubtotal() > 0 ? (amount / mpDiscountSubtotal()) * 100 : 100;
      var post = function(url, data){
        data[csrf_name] = csrf_hash;
        return $.post(base_url + url, data);
      };
      post('approvals/check_ajax', { type: 'discount', context: JSON.stringify({ amount: amount, percentage: pct }) })
        .then(function(check){
          if(!check || !check.required){ done('none'); return; }
          if(!window.mpPrompt){ showToast('A manager must approve this discount. Use a till screen that offers manager approval.', 'warning'); done(null); return; }
          mpPrompt({ title: 'Manager approval', message: message || 'A manager must approve this discount.', placeholder: 'Manager PIN or password', secret: true, okText: 'Approve' }).then(function(pin){
            if(pin === null || !pin.trim()){ done(null); return; }
            post('approvals/validate', { log_id: check.log_id, input: pin.trim() }).then(function(val){
              if(val && val.success){
                mpDiscountApproval = { amount: amount, log_id: check.log_id };
                showToast('Discount approved', 'success');
                done(check.log_id);
              } else {
                showToast((val && val.message) || 'The manager PIN was not accepted.', 'error');
                done(null);
              }
            }).fail(function(){ showToast('Could not verify the manager PIN. Please try again.', 'error'); done(null); });
          });
        })
        .fail(function(){ showToast('Could not reach the approval service.', 'error'); done(null); });
    }

    function submitSale(action, provider){
      if(action === 'martpoint' && provider) mobileMartpointProvider = provider;
      var customer_id = $('#customer_id').val();
      if(!customer_id){ showToast('Please select a customer', 'warning'); return; }
      if(cart.length === 0){ showToast('Please add at least one item', 'warning'); return; }

      // Block walk-in customer from using coupon codes
      var couponCodeVal = ($('#coupon_code').val() || '').trim();
      var walkinCid = '<?= get_walk_in_customer_id(); ?>';
      if(couponCodeVal && customer_id == walkinCid){
        showToast('Coupons require a real customer, not Walk-in', 'warning'); return;
      }

      var total = getCartTotal();
      var inputPaid = parseFloat($('#payment_amount_paid').val()) || 0;
      var amountPaid = 0;

      if(action === 'pay'){
        if(inputPaid > 0 && inputPaid < total){
          showToast('Amount received must be at least the total', 'warning'); return;
        }
        amountPaid = inputPaid > 0 ? inputPaid : -1;
      } else if(action === 'split'){
        var rows = getPaymentRows();
        if(rows.length === 0){
          showToast('Please add at least one payment row', 'warning'); return;
        }
        var rowTotal = rows.reduce(function(s, r){ return s + r.amount; }, 0);
        if(rowTotal < total){
          showToast('Total split payments must equal the sale total (' + formatMoney(total) + ')', 'warning'); return;
        }
        if(rowTotal > total){
          showToast('Total split payments cannot exceed the sale total (' + formatMoney(total) + ')', 'error'); return;
        }
        amountPaid = rowTotal;
      } else if(action === 'plan'){
        calculatePlan();
        var downPct = parseFloat($('#bnpl_down_pct').val()) || 0;
        amountPaid = parseFloat($('#bnpl_down_amt').val()) || 0;
        if(amountPaid > total){
          showToast('Down payment cannot exceed total', 'warning'); return;
        }
      } else if(action === 'hold' || action === 'martpoint'){
        amountPaid = 0;
      }

      var btn = (action === 'hold' ? '#hold_sale' : (action === 'martpoint' ? '#martpoint_pay_sale' : (action === 'split' ? '#split_pay' : (action === 'plan' ? '#pay_plan' : '#pay_sale'))));
      var original = $(btn).text();
      $(btn).prop('disabled', true).text('Processing...');
      $('#payment_confirm, #payment_cancel').prop('disabled', true);

      var consultationNote = mobilePharmacyNote();
      var saleNote = ($('#sales_note').val() || '').trim();
      var payload = {
        customer_id: customer_id,
        customer_address: $('#customer_address').val(),
        customer_address_loaded: customerAddressLoadedFor === String(customer_id) ? '1' : '0',
        vehicle_id: currentVehicleId(),
        table_id: $('#table_id').val() || 0,
        tab_id: mpSelectedTabId(),
        payment_type: $('#payment_mode_select').val(),
        payment_reference: action === 'pay' ? ($('#payment_reference').val() || '').trim() : '',
        account_id: $('#account_id_select').val(),
        action: action,
        martpoint_provider: action === 'martpoint' ? mobileMartpointProvider : '',
        warehouse_id: mobileWarehouseId,
        discount: (parseFloat($('#discount').val()) || 0) + (parseFloat($('#redeem_discount').val()) || 0),
        discount_approval_log: (mpDiscountApproval && Math.abs(mpDiscountApproval.amount - ((parseFloat($('#discount').val()) || 0) + (parseFloat($('#redeem_discount').val()) || 0))) < 0.005) ? mpDiscountApproval.log_id : 0,
        sales_note: [consultationNote, saleNote].filter(Boolean).join('\n\n'),
        pharmacy_assessment: consultationNote,
        amount_paid: amountPaid,
        redeem_points: $('#redeem_points').val() || 0,
        redeem_store_credit: $('#redeem_store_credit_val').val() || 0,
        redeem_gift_card_id: $('#redeem_gift_card_id').val() || '',
        redeem_gift_card_amount: $('#gift_card_redeem_amount').val() || 0,
        coupon_code: $('#coupon_code').val() || '',
        allow_tot_advance: $('#allow_tot_advance').is(':checked') ? 'checked' : '',
        cart: cart.map(function(item){ var copy = Object.assign({}, item); copy.base_price = parseFloat(item.price) || 0; copy.price = mobileWeightUnitPrice(item); return copy; }),
        shipping: shippingFeeId ? { id: shippingFeeId } : null
        ,restaurant_order_key: window.__mpRestaurantOrderKey || (window.__mpRestaurantOrderKey = 'pos-' + Date.now() + '-' + Math.random().toString(36).slice(2))
      };
      if(action === 'split' || action === 'martpoint'){
        payload.payment_rows = getPaymentRows();
        if(action === 'martpoint') payload.payment_rows = [];
      }
      if(action === 'plan'){
        payload.bnpl = {
          down_pct: $('#bnpl_down_pct').val(),
          count: $('#bnpl_count').val(),
          frequency: $('#bnpl_frequency').val(),
          down_amt: $('#bnpl_down_amt').val(),
          each_amt: $('#bnpl_each_amt').val(),
          first_due: $('#bnpl_first_due').val(),
          late_fee: $('#bnpl_late_fee').val()
        };
      }
      // Keep one retry key for the same checkout. If the server saves the
      // invoice but the response is delayed or lost, retrying returns that
      // invoice instead of charging stock and creating a second sale.
      var saleIdentity = JSON.stringify({
        action: action,
        customer_id: payload.customer_id,
        warehouse_id: payload.warehouse_id,
        cart: payload.cart.map(function(item){ return [item.item_id || item.id, item.qty, item.price]; }),
        amount_paid: payload.amount_paid,
        payment_type: payload.payment_type,
        account_id: payload.account_id,
        payment_rows: payload.payment_rows || [],
        bnpl: payload.bnpl || {}
      });
      if(window.__mpMobileSaleIdentity !== saleIdentity || !window.__mpMobileSaleKey){
        window.__mpMobileSaleIdentity = saleIdentity;
        window.__mpMobileSaleKey = 'mobile-' + Date.now() + '-' + Math.random().toString(36).slice(2);
      }
      payload.pos_idempotency_key = window.__mpMobileSaleKey;
      // Keep CSRF in payload AND send as header for maximum compatibility
      payload[csrf_name] = csrf_hash;

      var headers = {};
      headers[csrf_name] = csrf_hash;
      headers['X-CSRF-Token'] = csrf_hash; // hyphenated form survives proxies that drop underscored headers
      
      $.ajax({
        url: base_url + (action === 'hold' ? 'mobile/hold' : 'mobile/save'),
        type: 'POST',
        data: JSON.stringify(payload),
        contentType: 'application/json',
        dataType: 'json',
        timeout: 90000,
        headers: headers,
        success: function(res){
          if(res.status === 'success'){
            mpDiscountApproval = null;
            window.__mpRestaurantOrderKey = null;
            window.__mpMobileSaleIdentity = null;
            window.__mpMobileSaleKey = null;
            // The next invoice starts off the tab this one was charged to.
            mpTabId = 0;
            mpLoadTabs();
            if((action === 'pay' || action === 'martpoint') && res.sales_id){
              lastSalesId = res.sales_id;
              lastWhatsAppUrl = res.whatsapp_url || '';
              $('#payment_modal').removeClass('active');
              $('#payment_confirm, #payment_cancel').prop('disabled', false);
              if(action === 'martpoint'){
                mobileMartpointSaleId = Number(res.sales_id);
                mobileMartpointInitiated = false;
                $('#pay_modal_title').text('MartPoint Pay');
                $('#pay_message').text('Invoice ' + (res.sales_code || ('#' + res.sales_id)) + ' saved. Preparing the selected provider…');
                $('#martpoint_pay_transfer').prop('hidden', true);
                $('#martpoint_pay_checkout_link').prop('hidden', true);
                $('#btn_print, #btn_share').hide();
                $('#pay_modal').addClass('active');
                startMobileMartpointProvider(res.sales_id, mobileMartpointProvider);
              } else {
                $('#pay_modal_title').text('Payment Successful');
                $('#btn_print, #btn_share').show();
                $('#pay_message').text('Invoice ' + (res.sales_code || ('#' + res.sales_id)) + ' saved.');
                $('#pay_modal').addClass('active');
              }
            } else {
              window.location.href = res.redirect;
            }
          } else if(res && res.shift_required){
            $(btn).prop('disabled', false).text(original);
            $('#payment_confirm, #payment_cancel').prop('disabled', false);
            $('#payment_modal').removeClass('active');
            openShiftId = 0;
            shiftRequired = true;
            openShiftSheet();
          } else if(res && res.approval_required){
            var wantAmount = mpDiscountAmountTotal();
            var alreadyRetried = (window.__mpApprovalRetryFor === wantAmount);
            mpAskDiscountApproval(res.message, wantAmount, function(logId){
              $(btn).prop('disabled', false).text(original);
              $('#payment_confirm, #payment_cancel').prop('disabled', false);
              if(logId === null) return; // cashier gave up
              if(alreadyRetried && logId === 'none'){
                showToast('This discount still needs manager approval. Ask a manager, or reduce the discount.', 'error');
                return;
              }
              window.__mpApprovalRetryFor = wantAmount;
              submitSale(action);
            });
          } else {
            showToast(res.message || 'The sale could not be saved. Please check the details and try again.', 'error');
            $(btn).prop('disabled', false).text(original);
            $('#payment_confirm, #payment_cancel').prop('disabled', false);
          }
        },
        error: function(xhr){
          var msg = (typeof mpAjaxError === 'function')
            ? mpAjaxError(xhr, 'Could not save the sale. Please check the details and try again.')
            : 'Could not save the sale. Please check the details and try again.';
          if(xhr.statusText === 'timeout'){
            msg = 'This checkout is taking longer than expected. Check the Sales List; retrying this same checkout will not create a duplicate invoice.';
          }
          if(xhr.status === 403 && xhr.responseText && !/action you have requested is not allowed/i.test(xhr.responseText) && !(xhr.responseJSON && xhr.responseJSON.message)){
            msg = 'You do not have permission to save sales. Please ask an admin to check your role.';
          }
          showToast(msg, 'error');
          $(btn).prop('disabled', false).text(original);
          $('#payment_confirm, #payment_cancel').prop('disabled', false);
        }
      });
    }

    function mobileMartpointPost(path, values){
      values = values || {};
      values[csrf_name] = csrf_hash;
      return $.ajax({url:base_url + path.replace(/^\//,''), type:'POST', data:values, dataType:'json'}).then(function(result){
        if(!result || result.status === false) return $.Deferred().reject({responseJSON:result}).promise();
        return result;
      });
    }

    function mobileMartpointPoll(salesId){
      if(mobileMartpointPollTimer) clearTimeout(mobileMartpointPollTimer);
      var poll = function(){
        $.getJSON(base_url + 'pos/martpoint_pay_status/' + encodeURIComponent(salesId))
          .done(function(state){
            if(state && state.status && state.settled){
              if(mobileMartpointPollTimer) clearTimeout(mobileMartpointPollTimer);
              $('#pay_modal_title').text('Payment Successful');
              $('#pay_message').text('Payment confirmed and applied to invoice ' + salesId + '.');
              $('#martpoint_pay_transfer').prop('hidden', true);
              $('#martpoint_pay_checkout_link').prop('hidden', true);
              $('#btn_print, #btn_share').show();
              showToast('MartPoint Pay confirmed. The invoice is settled.', 'success');
              return;
            }
            mobileMartpointPollTimer = setTimeout(poll, 3500);
          })
          .fail(function(){ mobileMartpointPollTimer = setTimeout(poll, 5000); });
      };
      mobileMartpointPollTimer = setTimeout(poll, 1500);
    }

    function mobileMartpointStart(salesId, provider){
      if(mobileMartpointInitiated){
        $('#pay_modal_title').text('MartPoint Pay — Payment Pending');
        $('#pay_message').text('This invoice already has a payment attempt. Wait for provider confirmation before starting another payment.');
        $('#pay_modal').addClass('active');
        mobileMartpointPoll(salesId);
        return;
      }
      if(!martpointPayEnabled || !Object.prototype.hasOwnProperty.call(martpointPayProviders, provider)){
        $('#pay_message').text('This provider is no longer enabled for the store. Check Payment Settings.');
        return;
      }
      var customerId = parseInt($('#customer_id').val(),10) || 0;
      var email = $.trim($('#customer_email').val() || '');
      if(!email) email = window.prompt('Enter the customer email for the payment:') || '';
      if(!email){ $('#pay_message').text('A customer email is required. This invoice remains unpaid.'); return; }
      var name = $('#customer_id option:selected').text() || 'Customer';
      var phone = $.trim($('#customer_contact_summary').text() || '');
      var amount = getCartTotal();
      var path = provider === 'paystack' ? 'paystack/generate_link'
        : provider === 'nomba' ? 'nomba/generate_link'
        : provider === 'payaza' ? 'payaza/generate_link'
        : 'monnify/generate_transfer_account';
      $('#pay_message').text('Connecting to ' + (martpointPayProviders[provider] || provider) + '…');
      mobileMartpointPost(path, {
        amount:amount, sales_id:salesId, customer_id:customerId, email:email,
        phone:phone, customer_name:name
      }).done(function(result){
        mobileMartpointInitiated = true;
        $('#pay_modal_title').text('MartPoint Pay — Payment Pending');
        $('#pay_message').text('The sale is saved and will settle automatically after the provider confirms payment.');
        if(provider === 'monnify'){
          $('#martpoint_pay_bank').text(result.bank_name || 'Bank transfer');
          $('#martpoint_pay_account_name').text(result.account_name || '');
          $('#martpoint_pay_account_number').text(result.account_number || '');
          $('#martpoint_pay_amount').text(formatMoney(amount));
          var expiry = result.expiry_time || 'One-time account';
          var expiryAt = Date.parse(expiry);
          if(mobileMartpointExpiryTimer) clearInterval(mobileMartpointExpiryTimer);
          if(Number.isFinite(expiryAt)){
            var tick = function(){
              var seconds = Math.max(0, Math.floor((expiryAt - Date.now()) / 1000));
              $('#martpoint_pay_expiry').text(seconds > 0 ? Math.floor(seconds/60) + ':' + String(seconds%60).padStart(2,'0') + ' remaining' : 'Expired');
            };
            tick(); mobileMartpointExpiryTimer = setInterval(tick,1000);
          } else { $('#martpoint_pay_expiry').text(expiry); }
          $('#martpoint_pay_transfer').prop('hidden', false);
        } else if(provider === 'payaza'){
          var launch = function(){
            if(!window.PayazaCheckout) throw new Error('Payaza checkout could not load.');
            var checkout = PayazaCheckout.setup({
              merchant_key:result.merchant_key, connection_mode:result.connection_mode,
              checkout_amount:Number(result.amount || amount), currency_code:'NGN',
              email_address:result.email || email, first_name:result.first_name || name,
              last_name:result.last_name || 'Customer', phone_number:result.phone || phone || '0000000000',
              transaction_reference:result.reference, split_accounts:[{code:result.split_account_code}],
              additional_details:{sales_id:String(salesId)},
              callback:function(){
                $.getJSON(base_url + 'payaza/verify_checkout?reference=' + encodeURIComponent(result.reference))
                  .always(function(){ mobileMartpointPoll(salesId); });
              },
              onClose:function(){ mobileMartpointPoll(salesId); }
            });
            checkout.showPopup();
          };
          if(window.PayazaCheckout) launch();
          else $.getScript('https://checkout-v2.payaza.africa/js/v1/bundle.js').done(launch).fail(function(){ $('#pay_message').text('Payaza checkout could not load. This sale remains unpaid.'); });
        } else {
          var checkoutUrl = result.authorization_url || result.checkout_url || result.payment_url || '';
          if(!checkoutUrl){ $('#pay_message').text('The provider did not return a checkout link. The sale remains unpaid.'); return; }
          $('#martpoint_pay_checkout_link').attr('href',checkoutUrl).prop('hidden',false);
        }
        mobileMartpointPoll(salesId);
      }).fail(function(xhr){
        mobileMartpointInitiated = true;
        var message = xhr && xhr.responseJSON && xhr.responseJSON.message;
        $('#pay_message').text(message || 'The provider request may have been received. Check this invoice before starting another payment.');
        mobileMartpointPoll(salesId);
      });
    }

    $('#martpoint_pay_sale').on('click', function(){
      if(!martpointPayEnabled) return;
      if(mobileMartpointSaleId && mobileMartpointInitiated){
        $('#pay_modal_title').text('MartPoint Pay — Payment Pending');
        $('#pay_message').text('This invoice already has a payment attempt. It will settle automatically after provider confirmation.');
        $('#pay_modal').addClass('active');
        mobileMartpointPoll(mobileMartpointSaleId);
        return;
      }
      if(mobileMartpointSaleId){ $('#martpoint_provider_modal').addClass('active'); return; }
      if(!customerPricingReady || cart.some(function(item){return item.price===null;})){showToast('Refresh customer pricing before payment.','warning');return;}
      if(!$('#customer_id').val() || !cart.length){showToast('Select a customer and add items first.','warning');return;}
      $('#martpoint_provider_modal').addClass('active');
    });
    $(document).on('click', '.mobile-martpoint-provider', function(){
      var provider = String($(this).data('provider') || '');
      $('#martpoint_provider_modal').removeClass('active');
      if(mobileMartpointSaleId){ mobileMartpointStart(mobileMartpointSaleId, provider); }
      else submitSale('martpoint', provider);
    });

    $('#pay_sale').on('click', function(){ openPayment('pay'); });
    $('#hold_sale').on('click', function(){ submitSale('hold'); });
    $('#split_pay').on('click', function(){ openPayment('split'); });
    $('#pay_plan').on('click', function(){ openPayment('plan'); });

    $('#payment_confirm').on('click', function(){ submitSale(selectedAction); });
    $('#payment_cancel').on('click', function(){ $('#payment_modal').removeClass('active'); });

    $('#btn_print').on('click', function(){
      window.open(base_url + 'sales/print_invoice_pos/' + lastSalesId, '_blank');
    });

    $('#btn_share').on('click', function(){
      if(lastWhatsAppUrl){
        window.open(lastWhatsAppUrl, '_blank');
      } else {
        showToast('Receipt link not available yet', 'warning');
      }
    });

    $('#btn_done').on('click', function(){
      window.location.href = base_url + 'mobile';
    });

    function initCustomSelect($sel, onChange){
      if($sel.data('custom-done')) return;
      $sel.data('custom-done', true);
      var $wrap = $('<div class="custom-select"></div>');
      $sel.wrap($wrap);
      $wrap = $sel.closest('.custom-select');
      var $trigger = $('<div class="custom-select-trigger"></div>');
      var $options = $('<div class="custom-select-options"></div>');
      var selVal = $sel.val();
      var selectedText = '';

      $sel.children().each(function(){
        var $opt = $(this);
        if($opt.is('optgroup')){
          $options.append('<div class="optgroup-label">'+$opt.attr('label')+'</div>');
          $opt.children('option').each(function(){
            var $o = $(this);
            var text = $o.text();
            var value = $o.val();
            var cls = 'opt' + (value == selVal ? ' selected' : '');
            if(value == selVal) selectedText = text;
            $options.append('<div class="'+cls+'" data-value="'+value+'">'+text+'</div>');
          });
        } else {
          var text = $opt.text();
          var value = $opt.val();
          var cls = 'opt' + (value == selVal ? ' selected' : '');
          if(value == selVal) selectedText = text;
          $options.append('<div class="'+cls+'" data-value="'+value+'">'+text+'</div>');
        }
      });

      $trigger.text(selectedText || $sel.find('option:first').text());
      $wrap.append($trigger).append($options);

      $trigger.on('click', function(e){
        e.stopPropagation();
        $('.custom-select-options').not($options).hide();
        $options.toggle();
      });

      $options.on('click', '.opt', function(e){
        e.stopPropagation();
        $options.find('.opt').removeClass('selected');
        $(this).addClass('selected');
        var val = $(this).data('value');
        $sel.val(val).trigger('change');
        $trigger.text($(this).text());
        $options.hide();
        if(typeof onChange === 'function') onChange(val);
      });

      $sel.on('change', function(){
        var val = $(this).val();
        $options.find('.opt').removeClass('selected').filter(function(){ return $(this).data('value') == val; }).addClass('selected');
        $trigger.text($options.find('.opt.selected').text() || $sel.find('option:first').text());
      });
    }

    $(document).on('click', function(){
      $('.custom-select-options').hide();
    });

    $(document).on('click', '.modal-close', function(){
      $(this).closest('.modal').removeClass('active');
    });

    function openShiftSheet(){
      if(!$('#shift_modal').length){
        showToast('Your shift must be open before taking payment. Ask a manager to give your role "Open / Close Cashier Shifts".', 'error');
        return;
      }
      if($('#shift_till_id').length) initCustomSelect($('#shift_till_id'));
      $('#shift_modal').addClass('active');
    }

    $(document).on('click', '#shift_open_btn', function(){
      var $btn = $(this);
      var amount = String($('#shift_opening_float').val() || '0').trim();
      if(amount === '' || isNaN(Number(amount)) || Number(amount) < 0){
        showToast('Enter the opening float as a number (0 or more).', 'warning');
        return;
      }
      var data = { opening_float: amount, till_id: $('#shift_till_id').val() || '' };
      data[csrf_name] = csrf_hash;
      $btn.prop('disabled', true).text('Opening…');
      $.ajax({
        url: base_url + 'cashier_shifts/open', type: 'POST', data: data, dataType: 'json', timeout: 20000,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(res){
          if(res && res.status === 'success'){
            openShiftId = Number(res.shift_id) || 0;
            $('#shift_modal').removeClass('active');
            showToast('Shift ' + (res.shift_code || '') + ' is open. You can take payments now.', 'success');
          } else {
            showToast((res && res.message) || 'Could not open the shift.', 'error');
          }
        },
        error: function(xhr){
          showToast(xhr.status === 0
            ? 'You are offline. A shift can only be opened while connected.'
            : ((typeof mpAjaxError === 'function') ? mpAjaxError(xhr, 'Could not open the shift.') : 'Could not open the shift.'), 'error');
        },
        complete: function(){ $btn.prop('disabled', false).text('Open shift'); }
      });
    });

    $(function(){
      if($('#mobileWarehouseSelect').length) initCustomSelect($('#mobileWarehouseSelect'), changeMobileWarehouse);
      loadCategories();
      loadBrands();
      loadCatalog();
      if(holdData && holdData.items){
        loadHold(holdData);
      } else {
        var urlParams = new URLSearchParams(window.location.search);
        var holdId = parseInt(urlParams.get('hold_id')) || 0;
        if(holdId > 0){
          $.get(base_url + 'mobile/get_hold/' + holdId, function(data){
            if(data && data.items){
              loadHold(data);
            } else {
              showToast('Hold not found or empty', 'error');
            }
          }, 'json').fail(function(xhr){
            showToast(typeof mpAjaxError === 'function' ? mpAjaxError(xhr, 'Could not load the held sale. Please try again.') : 'Could not load the held sale. Please try again.', 'error');
          });
        }
      }
    });
  </script>
  <div class="modal" id="unit_picker_modal">
    <div class="modal-box">
      <button class="modal-close" type="button" onclick="$('#unit_picker_modal').removeClass('active')">&times;</button>
      <h3 id="unit_picker_title" style="margin-bottom:16px;">Select Unit</h3>
      <div id="unit_picker_body" style="display:flex; flex-direction:column; gap:10px;"></div>
    </div>
  </div>

  <?php if(!empty($shift_required)): ?>
  <div class="modal" id="shift_modal">
    <div class="modal-box">
      <button class="modal-close" type="button" aria-label="Close">&times;</button>
      <h3 style="margin-bottom:8px;">Open your shift</h3>
      <p style="color:var(--mp-muted);font-size:14px;line-height:1.5;margin:0 0 14px;">Count the cash in the drawer and enter it as your opening float. Every payment you take is then recorded on this shift's Z-report.</p>
      <?php if(!empty($tills)): ?>
      <div class="form-group">
        <label for="shift_till_id">Till</label>
        <select class="form-control" id="shift_till_id">
          <?php foreach($tills as $till): ?>
          <option value="<?= (int)$till->id ?>"><?= htmlspecialchars($till->till_name . (!empty($till->account_name) ? ' — ' . $till->account_name : '')) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php else: ?>
      <p style="color:var(--mp-muted);font-size:13px;margin:0 0 14px;">No till is assigned to you, so the store's default cash account is used.</p>
      <?php endif; ?>
      <div class="form-group">
        <label for="shift_opening_float">Opening float</label>
        <input type="number" class="form-control" id="shift_opening_float" min="0" step="0.01" value="0" inputmode="decimal">
      </div>
      <button class="btn btn-primary" id="shift_open_btn" type="button">Open shift</button>
    </div>
  </div>
  <?php endif; ?>

  <?php $this->load->view('mobile/bottom_nav', ['active' => ($active ?? 'sale')]); ?>
  <?php $this->load->view('mobile/mp_alert'); ?>
  <?php $this->load->view('mobile/chat'); ?>
  <script>
  (function(){
    var steps = [
      {selector:'#customer_id', title:'Choose a customer', text:'Tap here to keep the walk-in customer or choose someone from your customer list.'},
      {selector:'#price_type_chips', title:'Choose a price type', text:'Select retail or wholesale when both options are available.'},
      {selector:'#barcode_input', title:'Scan a barcode', text:'Tap here and scan or enter a barcode. You can also search for an item in the next step.'},
      {selector:'#item_search', title:'Find an item', text:'Tap here and type the item name, code or SKU. Choose a result to add it to the cart.'},
      {selector:'#catalog_toggle', title:'Browse the catalog', text:'Open Product Catalog to browse items by category if you do not know the item name.'},
      {selector:'#cart', title:'Review the cart', text:'Check the selected items and quantities here. Tap a line to edit it when needed.'},
      {selector:'#discount', title:'Apply a discount', text:'Enter a discount if this sale needs one. Leave it at zero if there is no discount.'},
      {selector:'#grand_total', title:'Check the total', text:'Review the amount due, including any delivery charge, before taking payment.'},
      {selector:'#pay_sale', title:'Complete the sale', text:'When the customer is ready, tap Pay to choose the payment method and save the sale.'}
    ];
    var tour = document.getElementById('sale_tour');
    var current = 0;
    var activeTarget = null;
    if(!tour) return;
    var guideStoragePrefix = 'mp-pos-sale-guide:' + tour.getAttribute('data-tour-store') + ':' + tour.getAttribute('data-tour-user');
    var neverAutoKey = guideStoragePrefix + ':never-auto';
    var lastAutoKey = guideStoragePrefix + ':last-auto-date';
    var autoStartChoice = document.getElementById('sale_tour_never_auto');
    function localDateKey(){
      var now = new Date();
      return now.getFullYear() + '-' + String(now.getMonth()+1).padStart(2,'0') + '-' + String(now.getDate()).padStart(2,'0');
    }
    function storageGet(key){ try { return window.localStorage.getItem(key); } catch(e) { return null; } }
    function storageSet(key,value){ try { window.localStorage.setItem(key,value); } catch(e) {} }
    var visibleSteps = steps.filter(function(step){
      var el = document.querySelector(step.selector);
      return !!(el && (el.offsetWidth || el.offsetHeight || el.getClientRects().length));
    });
    function closeTour(){
      if(activeTarget) activeTarget.classList.remove('mp-sale-tour-target');
      activeTarget = null;
      tour.hidden = true;
      tour.setAttribute('aria-hidden','true');
    }
    function showStep(index){
      if(index < 0 || index >= visibleSteps.length) return closeTour();
      if(activeTarget) activeTarget.classList.remove('mp-sale-tour-target');
      current = index;
      var step = visibleSteps[current];
      activeTarget = document.querySelector(step.selector);
      if(!activeTarget) return closeTour();
      activeTarget.scrollIntoView({behavior:'smooth', block:'center'});
      activeTarget.classList.add('mp-sale-tour-target');
      document.getElementById('sale_tour_step').textContent = 'Step ' + (current + 1) + ' of ' + visibleSteps.length;
      document.getElementById('sale_tour_title').textContent = step.title;
      document.getElementById('sale_tour_text').textContent = step.text;
      document.getElementById('sale_tour_prev').hidden = current === 0;
      document.getElementById('sale_tour_next').textContent = current === visibleSteps.length - 1 ? 'Finish' : 'Next';
      tour.hidden = false;
      tour.setAttribute('aria-hidden','false');
    }
    autoStartChoice.checked = storageGet(neverAutoKey) === '1';
    autoStartChoice.addEventListener('change', function(){ storageSet(neverAutoKey, this.checked ? '1' : '0'); });
    document.getElementById('start_sale_tour').addEventListener('click', function(){ storageSet(lastAutoKey, localDateKey()); showStep(0); });
    document.getElementById('sale_tour_close').addEventListener('click', closeTour);
    document.getElementById('sale_tour_skip').addEventListener('click', closeTour);
    document.getElementById('sale_tour_prev').addEventListener('click', function(){ showStep(current - 1); });
    document.getElementById('sale_tour_next').addEventListener('click', function(){ current === visibleSteps.length - 1 ? closeTour() : showStep(current + 1); });
    document.addEventListener('keydown', function(event){ if(event.key === 'Escape' && !tour.hidden) closeTour(); });
    var today = localDateKey();
    if(storageGet(neverAutoKey) !== '1' && storageGet(lastAutoKey) !== today){
      storageSet(lastAutoKey, today);
      window.setTimeout(function(){ if(tour.hidden) showStep(0); }, 850);
    }
  })();
  </script>
</body>
</html>
