<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <?php $this->load->view('comman/app_icons'); ?>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <title><?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint', ENT_QUOTES, 'UTF-8'); ?> — Settlements</title>
  <link rel="stylesheet" href="<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css">
  <style>
    :root{--mp-primary:#0057FF;--mp-bg:#F1F5F9;--mp-surface:#FFF;--mp-text:#0F172A;--mp-ink:#1E293B;--mp-muted:#64748B;--mp-border:#E2E8F0}
    *{box-sizing:border-box}html,body{margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:var(--mp-bg);color:var(--mp-text);min-height:100%;-webkit-tap-highlight-color:transparent}#app{max-width:430px;margin:0 auto;background:var(--mp-surface);min-height:100vh;position:relative}.screen{padding:12px 12px 100px}.topbar{display:flex;align-items:center;gap:12px;margin-bottom:14px;padding-top:8px}.back{color:var(--mp-primary);font-size:20px;text-decoration:none;width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:12px;background:var(--mp-bg)}.topbar-titles{flex:1;min-width:0}.store-name{font-size:11px;color:var(--mp-muted);font-weight:600;text-transform:uppercase;letter-spacing:.4px;margin-bottom:2px}.topbar h1{font-size:21px;font-weight:700;margin:0}.intro{font-size:13px;color:var(--mp-muted);line-height:1.45;margin:0 0 14px}.filters,.transaction{padding:14px;margin-bottom:12px;border:1px solid var(--mp-border);border-radius:14px;background:#fff}.filters label{display:block;font-size:12px;font-weight:650;margin:0 0 5px}.filters input[type=date]{width:100%;min-height:44px;border:1px solid var(--mp-border);border-radius:10px;background:#fff;padding:10px 12px;font-size:14px;color:var(--mp-text);margin-bottom:12px}.actions{display:flex;gap:8px}.actions button,.actions a{flex:1;text-align:center;padding:11px;border-radius:10px;font-weight:650;text-decoration:none}.actions button{border:0;background:var(--mp-primary);color:#fff}.actions a{border:1px solid var(--mp-border);color:var(--mp-ink)}.row{display:flex;justify-content:space-between;gap:14px;font-size:13px;margin-bottom:8px}.row:last-child{margin-bottom:0}.label{color:var(--mp-muted)}.value{text-align:right;font-weight:600;color:var(--mp-ink);overflow-wrap:anywhere}.status{text-transform:capitalize}.pending{color:#92400E}.notice{padding:12px;border:1px solid #FCD34D;border-radius:12px;background:#FFFBEB;color:#92400E;font-size:13px;margin-bottom:12px}.empty{text-align:center;padding:36px 18px;color:var(--mp-muted);font-size:14px}.pager{display:flex;justify-content:space-between;gap:12px;margin:12px 0}.pager a{padding:10px 14px;border:1px solid var(--mp-border);border-radius:10px;color:var(--mp-primary);text-decoration:none;font-weight:600}@media(min-width:600px){#app{max-width:100%;margin:0}.screen{padding:16px 16px 120px}.transaction,.filters{max-width:760px}}
    .summary{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px}.summary-card{padding:12px;border:1px solid var(--mp-border);border-radius:12px;background:#fff}.summary-card span{display:block;color:var(--mp-muted);font-size:12px}.summary-card strong{display:block;margin-top:4px;font-size:16px;overflow-wrap:anywhere}
  </style>
</head>
<body>
  <div id="app">
    <section class="screen">
      <div class="topbar"><a href="<?= base_url('mobile/more'); ?>" class="back" aria-label="Back to menu"><i class="fa fa-chevron-left"></i></a><div class="topbar-titles"><div class="store-name"><?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint', ENT_QUOTES, 'UTF-8'); ?></div><h1>Settlements</h1></div></div>
      <p class="intro">Successful MartPoint Pay payments for store invoices and online sales. View the amounts received and payout progress for this store.</p>
      <?php $settlement_filters = $settlement_filters ?? array('from'=>'','to'=>''); ?>
      <form class="filters" method="get" action="<?= base_url('mobile/finance/settlements'); ?>">
        <label for="settlement-from">Transaction date from</label><input id="settlement-from" type="date" name="from" value="<?= htmlspecialchars($settlement_filters['from'], ENT_QUOTES, 'UTF-8'); ?>">
        <label for="settlement-to">Transaction date to</label><input id="settlement-to" type="date" name="to" value="<?= htmlspecialchars($settlement_filters['to'], ENT_QUOTES, 'UTF-8'); ?>">
        <div class="actions"><button type="submit"><i class="fa fa-filter"></i> Filter</button><a href="<?= base_url('mobile/finance/settlements'); ?>">Clear</a></div>
      </form>
      <?php if(!empty($settlement_error)): ?><div class="notice"><?= htmlspecialchars($settlement_error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <?php if(empty($settlement_error)): $settlement_summary = $settlement_summary ?? array(); ?>
        <div class="summary">
          <div class="summary-card"><span>Filtered successful payments</span><strong><?= number_format((int)($settlement_summary['count'] ?? $settlement_total ?? 0)); ?></strong></div>
          <div class="summary-card"><span>Fleet net share</span><strong>₦<?= number_format((float)($settlement_summary['net_share'] ?? 0), 2); ?></strong></div>
          <div class="summary-card"><span>Paid out</span><strong>₦<?= number_format((float)($settlement_summary['paid_out'] ?? 0), 2); ?></strong></div>
          <div class="summary-card"><span>Awaiting payout</span><strong>₦<?= number_format((float)($settlement_summary['awaiting_payout'] ?? 0), 2); ?></strong></div>
          <div class="summary-card"><span>Payout failed</span><strong>₦<?= number_format((float)($settlement_summary['payout_failed'] ?? 0), 2); ?></strong></div>
        </div>
        <?php if(!empty($settlement_summary['amount_unconfirmed'])): ?><p class="intro">Net share could not be confirmed for <?= (int)$settlement_summary['amount_unconfirmed']; ?> payment(s); those amounts are excluded from the payout totals.</p><?php endif; ?>
      <?php endif; ?>
      <?php if(!empty($settlement_rows)): foreach($settlement_rows as $row): ?>
        <article class="transaction">
          <div class="row"><span class="label">Transaction date</span><span class="value"><?= !empty($row['date']) ? htmlspecialchars(show_date($row['date']) . ' ' . date('H:i', strtotime($row['date'])), ENT_QUOTES, 'UTF-8') : '—'; ?></span></div>
          <div class="row"><span class="label">Received</span><span class="value"><?= is_numeric($row['amount'] ?? null) ? htmlspecialchars($row['currency'] ?: 'NGN', ENT_QUOTES, 'UTF-8').' '.number_format((float)$row['amount'], 2) : 'Awaiting payout details'; ?></span></div>
          <div class="row"><span class="label">Payout date</span><span class="value"><?= !empty($row['payout_date']) ? htmlspecialchars(show_date($row['payout_date']), ENT_QUOTES, 'UTF-8') : 'Pending'; ?></span></div>
          <div class="row"><span class="label">Payout status</span><span class="value status <?= ($row['payout_status'] ?? 'pending') !== 'success' ? 'pending' : ''; ?>"><?= htmlspecialchars(str_replace('_', ' ', $row['payout_status'] ?? 'pending'), ENT_QUOTES, 'UTF-8'); ?></span></div>
        </article>
      <?php endforeach; else: ?><div class="empty"><?= empty($settlement_error) ? 'No successful MartPoint Pay payments found for this store.' : 'Settlement records could not be loaded.'; ?></div><?php endif; ?>
      <?php if((int)$settlement_page_count > 1): ?><div class="pager">
        <?php if((int)$settlement_page > 1): ?><a href="<?= base_url('mobile/finance/settlements').'?'.http_build_query(array_merge($settlement_filters, array('page'=>(int)$settlement_page - 1))); ?>">Previous</a><?php else: ?><span></span><?php endif; ?>
        <?php if((int)$settlement_page < (int)$settlement_page_count): ?><a href="<?= base_url('mobile/finance/settlements').'?'.http_build_query(array_merge($settlement_filters, array('page'=>(int)$settlement_page + 1))); ?>">Next</a><?php endif; ?>
      </div><?php endif; ?>
    </section>
    <?php $this->load->view('mobile/bottom_nav', ['active' => 'more']); ?>
  </div>
  <?php $this->load->view('mobile/mp_alert'); ?>
  <?php $this->load->view('mobile/chat'); ?>
</body>
</html>
