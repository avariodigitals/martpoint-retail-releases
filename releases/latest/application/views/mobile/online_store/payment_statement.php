<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <?php $this->load->view('comman/app_icons'); ?>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <title><?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint', ENT_QUOTES, 'UTF-8'); ?> — MartPoint Pay Statement</title>
  <link rel="stylesheet" href="<?= $theme_link; ?>css/font-awesome-4.7.0/css/font-awesome.min.css">
  <style>
    :root{--mp-primary:#0057FF;--mp-bg:#F1F5F9;--mp-surface:#FFF;--mp-text:#0F172A;--mp-ink:#1E293B;--mp-muted:#64748B;--mp-border:#E2E8F0}
    *{box-sizing:border-box}html,body{margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:var(--mp-bg);color:var(--mp-text);min-height:100%;-webkit-tap-highlight-color:transparent}
    #app{max-width:430px;margin:0 auto;background:var(--mp-surface);min-height:100vh;position:relative}.screen{padding:12px 12px 100px}
    .topbar{display:flex;align-items:center;gap:12px;margin-bottom:16px;padding-top:8px}.back{color:var(--mp-primary);font-size:20px;text-decoration:none;width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:12px;background:var(--mp-bg)}
    .topbar-titles{flex:1;min-width:0}.store-name{font-size:11px;color:var(--mp-muted);font-weight:600;text-transform:uppercase;letter-spacing:.4px;margin-bottom:2px}.topbar h1{font-size:21px;font-weight:700;margin:0}
    .intro{font-size:13px;color:var(--mp-muted);line-height:1.45;margin:0 0 14px}.transaction{padding:14px;margin-bottom:10px;border:1px solid var(--mp-border);border-radius:14px;background:#fff}.row{display:flex;justify-content:space-between;gap:14px;font-size:13px;margin-bottom:8px}.row:last-child{margin-bottom:0}.label{color:var(--mp-muted)}.value{text-align:right;font-weight:600;color:var(--mp-ink);overflow-wrap:anywhere}.status{text-transform:capitalize}.unmatched{color:#92400E}.notice{padding:12px;border:1px solid #FCD34D;border-radius:12px;background:#FFFBEB;color:#92400E;font-size:13px;margin-bottom:12px}.empty{text-align:center;padding:36px 18px;color:var(--mp-muted);font-size:14px}
    .pager{display:flex;justify-content:space-between;gap:12px;margin:12px 0}.pager a{padding:10px 14px;border:1px solid var(--mp-border);border-radius:10px;color:var(--mp-primary);text-decoration:none;font-weight:600}
    .filters{padding:14px;margin-bottom:12px;border:1px solid var(--mp-border);border-radius:14px;background:#fff}.filters label{display:block;font-size:12px;font-weight:650;margin:0 0 5px}.filters input[type=date]{width:100%;min-height:44px;border:1px solid var(--mp-border);border-radius:10px;background:#fff;padding:10px 12px;font-size:14px;color:var(--mp-text);margin-bottom:12px}.status-options{display:flex;gap:7px;flex-wrap:wrap;margin-bottom:12px}.status-options label{margin:0}.status-options input{position:absolute;opacity:0;pointer-events:none}.status-options span{display:block;border:1px solid var(--mp-border);border-radius:20px;padding:8px 11px;font-size:12px;font-weight:600;color:var(--mp-ink)}.status-options input:checked+span{background:#eaf2ff;color:var(--mp-primary);border-color:#bfdbfe}.filter-actions{display:flex;gap:8px}.filter-actions button,.filter-actions a{flex:1;text-align:center;padding:11px;border-radius:10px;font-weight:650;text-decoration:none}.filter-actions button{border:0;background:var(--mp-primary);color:#fff}.filter-actions a{border:1px solid var(--mp-border);color:var(--mp-ink)}
    .summary{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px}.summary-card{padding:12px;border:1px solid var(--mp-border);border-radius:12px;background:#fff}.summary-card span{display:block;color:var(--mp-muted);font-size:12px}.summary-card strong{display:block;margin-top:4px;font-size:16px;overflow-wrap:anywhere}
    @media(min-width:600px){#app{max-width:100%;margin:0}.screen{padding:16px 16px 120px}.transaction{max-width:760px}}
  </style>
</head>
<body>
  <div id="app">
    <section class="screen">
      <div class="topbar">
        <a href="<?= base_url('mobile/online_store/orders'); ?>" class="back" aria-label="Back to orders"><i class="fa fa-chevron-left"></i></a>
        <div class="topbar-titles"><div class="store-name"><?= htmlspecialchars($store_name ?? $SITE_TITLE ?? 'MartPoint', ENT_QUOTES, 'UTF-8'); ?></div><h1>MartPoint Pay Statement</h1></div>
      </div>
      <p class="intro">Choose a final payment outcome. In-progress payment attempts are not included.</p>
      <?php $statement_filters = $statement_filters ?? array('from'=>'','to'=>'','status'=>'success'); ?>
      <form class="filters" method="get" action="<?= base_url('mobile/online_store/payment_statement'); ?>">
        <label for="statement-from">From date</label><input id="statement-from" type="date" name="from" value="<?= htmlspecialchars($statement_filters['from'], ENT_QUOTES, 'UTF-8'); ?>">
        <label for="statement-to">To date</label><input id="statement-to" type="date" name="to" value="<?= htmlspecialchars($statement_filters['to'], ENT_QUOTES, 'UTF-8'); ?>">
        <label>Final payment outcome</label><div class="status-options">
          <?php foreach(array('success'=>'Success','failed'=>'Failed','abandoned'=>'Abandoned') as $value=>$label): ?><label><input required type="radio" name="status" value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>" <?= $statement_filters['status'] === $value ? 'checked' : ''; ?>><span><?= $label; ?></span></label><?php endforeach; ?>
        </div>
        <div class="filter-actions"><button type="submit"><i class="fa fa-filter"></i> Filter</button><a href="<?= base_url('mobile/online_store/payment_statement'); ?>">Clear</a></div>
      </form>
      <?php $statement_summary = $statement_summary ?? array(); $statementAmountLabel = array('success'=>'Successful payment total','failed'=>'Failed attempt total','abandoned'=>'Abandoned attempt total')[$statement_filters['status'] ?? 'success'] ?? 'Filtered payment total'; ?>
      <div class="summary">
        <div class="summary-card"><span>Filtered transactions</span><strong><?= number_format((int)($statement_summary['count'] ?? $statement_total ?? 0)); ?></strong></div>
        <div class="summary-card"><span><?= htmlspecialchars($statementAmountLabel, ENT_QUOTES, 'UTF-8'); ?></span><strong><?= htmlspecialchars($statement_summary['currency'] ?? 'NGN', ENT_QUOTES, 'UTF-8'); ?> <?= number_format((float)($statement_summary['amount'] ?? 0), 2); ?></strong></div>
      </div>
      <?php if(!empty($statement_error)): ?><div class="notice"><?= htmlspecialchars($statement_error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <?php if(!empty($statement_rows)): foreach($statement_rows as $row): ?>
        <article class="transaction">
          <div class="row"><span class="label">Date</span><span class="value"><?= !empty($row['date']) ? htmlspecialchars(show_date($row['date']) . ' ' . date('H:i', strtotime($row['date'])), ENT_QUOTES, 'UTF-8') : '—'; ?></span></div>
          <div class="row"><span class="label">Order ID</span><span class="value"><?php if(!empty($row['order_id'])): ?><a href="<?= base_url('mobile/online_store/order/' . (int)$row['order_id']); ?>"><?= htmlspecialchars($row['order_code'] ?: ('Order #' . (int)$row['order_id']), ENT_QUOTES, 'UTF-8'); ?></a><?php else: ?><span class="unmatched">Unmatched payment</span><?php endif; ?></span></div>
          <div class="row"><span class="label">Payment</span><span class="value"><?= htmlspecialchars($row['currency'] ?: 'NGN', ENT_QUOTES, 'UTF-8'); ?> <?= number_format((float)$row['amount'], 2); ?></span></div>
          <div class="row"><span class="label">Status</span><span class="value status"><?= htmlspecialchars(str_replace('_', ' ', $row['status']), ENT_QUOTES, 'UTF-8'); ?></span></div>
        </article>
      <?php endforeach; else: ?><div class="empty"><?= empty($statement_error) ? 'No MartPoint Pay transactions found.' : 'Transactions could not be loaded.'; ?></div><?php endif; ?>
      <?php if((int)$statement_page_count > 1): ?>
        <div class="pager">
          <?php if((int)$statement_page > 1): ?><a href="<?= base_url('mobile/online_store/payment_statement') . '?' . http_build_query(array_merge($statement_filters, array('page'=>(int)$statement_page - 1))); ?>">Previous</a><?php else: ?><span></span><?php endif; ?>
          <?php if((int)$statement_page < (int)$statement_page_count): ?><a href="<?= base_url('mobile/online_store/payment_statement') . '?' . http_build_query(array_merge($statement_filters, array('page'=>(int)$statement_page + 1))); ?>">Next</a><?php endif; ?>
        </div>
      <?php endif; ?>
    </section>
    <?php $this->load->view('mobile/bottom_nav', ['active' => 'more']); ?>
  </div>
  <?php $this->load->view('mobile/mp_alert'); ?>
  <?php $this->load->view('mobile/chat'); ?>
</body>
</html>
