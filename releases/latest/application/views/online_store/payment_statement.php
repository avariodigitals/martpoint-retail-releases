<?php $this->load->view('admin/desktop/_styles'); ?>
<style>
.mpp-statement-status{font-weight:700;text-transform:capitalize}
.mpp-statement-nav{display:flex;justify-content:space-between;align-items:center;margin-top:14px}
</style>
<div class="mp-page-head">
  <div>
    <h2>MartPoint Pay Statement</h2>
    <div class="mp-page-sub"><?= number_format((int)$statement_total); ?> Paystack transaction(s)</div>
  </div>
  <a class="btn btn-default" href="<?= base_url('online_store/orders'); ?>"><i class="fa fa-list"></i> Online Orders</a>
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
          <?php if((int)$statement_page > 1): ?><a class="btn btn-default btn-sm" href="<?= base_url('online_store/payment_statement?page=' . ((int)$statement_page - 1)); ?>">Previous</a><?php endif; ?>
          <?php if((int)$statement_page < (int)$statement_page_count): ?><a class="btn btn-primary btn-sm" href="<?= base_url('online_store/payment_statement?page=' . ((int)$statement_page + 1)); ?>">Next</a><?php endif; ?>
        </span>
      </div>
    <?php endif; ?>
  </div>
</div>
