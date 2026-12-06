<?php $this->load->view('admin/desktop/_styles'); ?>
<style>
.mpp-statement-status{font-weight:700;text-transform:capitalize}
.mpp-statement-nav{display:flex;justify-content:space-between;align-items:center;margin-top:14px}
.mpp-statement-filters{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;margin:0 0 16px;padding:16px;background:#fff;border:1px solid #e5e7eb;border-radius:10px}
.mpp-statement-filters label{display:block;font-size:12px;font-weight:600;margin-bottom:5px}.mpp-statement-filters input,.mpp-statement-filters select{min-height:38px;padding:7px 10px;border:1px solid #d1d5db;border-radius:6px}
.mpp-summary{display:flex;gap:12px;flex-wrap:wrap;margin:0 0 16px}.mpp-summary-card{min-width:190px;padding:14px 16px;background:#fff;border:1px solid #e5e7eb;border-radius:10px}.mpp-summary-card span{display:block;color:#64748b;font-size:12px}.mpp-summary-card strong{display:block;margin-top:4px;font-size:20px}
</style>
<div class="mp-page-head">
  <div>
    <h2>MartPoint Pay Statement</h2>
    <div class="mp-page-sub"><?= number_format((int)$statement_total); ?> Paystack transaction(s)</div>
  </div>
  <a class="btn btn-default" href="<?= base_url('online_store/orders'); ?>"><i class="fa fa-list"></i> Online Orders</a>
</div>
<?php $statement_filters = $statement_filters ?? array('from'=>'','to'=>'','status'=>''); ?>
<form class="mpp-statement-filters" method="get" action="<?= base_url('online_store/payment_statement'); ?>">
  <div><label for="statement-from">From</label><input id="statement-from" type="date" name="from" value="<?= htmlspecialchars($statement_filters['from'], ENT_QUOTES, 'UTF-8'); ?>"></div>
  <div><label for="statement-to">To</label><input id="statement-to" type="date" name="to" value="<?= htmlspecialchars($statement_filters['to'], ENT_QUOTES, 'UTF-8'); ?>"></div>
  <div><label for="statement-status">Final payment outcome</label><select id="statement-status" name="status" required><?php foreach(array('success'=>'Success','failed'=>'Failed','abandoned'=>'Abandoned') as $value=>$label): ?><option value="<?= $value; ?>" <?= $statement_filters['status'] === $value ? 'selected' : ''; ?>><?= $label; ?></option><?php endforeach; ?></select></div>
  <button class="btn btn-primary btn-sm" type="submit"><i class="fa fa-filter"></i> Filter</button>
  <a class="btn btn-default btn-sm" href="<?= base_url('online_store/payment_statement'); ?>">Clear</a>
</form>
<?php $statement_summary = $statement_summary ?? array(); $statementAmountLabel = array('success'=>'Successful payment total','failed'=>'Failed attempt total','abandoned'=>'Abandoned attempt total')[$statement_filters['status'] ?? 'success'] ?? 'Filtered payment total'; ?>
<div class="mpp-summary">
  <div class="mpp-summary-card"><span>Filtered transactions</span><strong><?= number_format((int)($statement_summary['count'] ?? $statement_total)); ?></strong></div>
  <div class="mpp-summary-card"><span><?= htmlspecialchars($statementAmountLabel, ENT_QUOTES, 'UTF-8'); ?></span><strong><?= htmlspecialchars($statement_summary['currency'] ?? 'NGN', ENT_QUOTES, 'UTF-8'); ?> <?= number_format((float)($statement_summary['amount'] ?? 0), 2); ?></strong></div>
</div>
<div class="mp-table-wrap">
  <div class="mp-card-head"><h3>Payment activity</h3></div>
  <div class="box-body">
    <?php if(!empty($statement_error)): ?>
      <div class="alert alert-warning"><?= htmlspecialchars($statement_error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <div class="mp-dt-scroll">
      <table class="table mp-dt-table" width="100%">
        <thead><tr><th>Date</th><th>Order ID</th><th>Payment</th><th>Status</th></tr></thead>
        <tbody>
          <?php if(!empty($statement_rows)): foreach($statement_rows as $row): ?>
          <tr>
            <td><?= !empty($row['date']) ? htmlspecialchars(show_date($row['date']) . ' ' . date('H:i', strtotime($row['date'])), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
            <td><?php if(!empty($row['order_id'])): ?><a href="<?= base_url('online_store/order/' . (int)$row['order_id']); ?>"><?= htmlspecialchars($row['order_code'] ?: ('Order #' . (int)$row['order_id']), ENT_QUOTES, 'UTF-8'); ?></a><?php else: ?><span>Unmatched payment</span><?php endif; ?></td>
            <td class="amt"><?= htmlspecialchars($row['currency'] ?: 'NGN', ENT_QUOTES, 'UTF-8'); ?> <?= number_format((float)$row['amount'], 2); ?></td>
            <td><strong class="mpp-statement-status"><?= htmlspecialchars(str_replace('_', ' ', $row['status']), ENT_QUOTES, 'UTF-8'); ?></strong></td>
          </tr>
          <?php endforeach; else: ?>
          <tr><td colspan="4" class="mp-empty-state"><?= empty($statement_error) ? 'No MartPoint Pay transactions found.' : 'Transactions could not be loaded.'; ?></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if((int)$statement_page_count > 1): ?>
      <div class="mpp-statement-nav">
        <span>Page <?= (int)$statement_page; ?> of <?= (int)$statement_page_count; ?></span>
        <span>
          <?php if((int)$statement_page > 1): ?><a class="btn btn-default btn-sm" href="<?= base_url('online_store/payment_statement') . '?' . http_build_query(array_merge($statement_filters, array('page'=>(int)$statement_page - 1))); ?>">Previous</a><?php endif; ?>
          <?php if((int)$statement_page < (int)$statement_page_count): ?><a class="btn btn-primary btn-sm" href="<?= base_url('online_store/payment_statement') . '?' . http_build_query(array_merge($statement_filters, array('page'=>(int)$statement_page + 1))); ?>">Next</a><?php endif; ?>
        </span>
      </div>
    <?php endif; ?>
  </div>
</div>
