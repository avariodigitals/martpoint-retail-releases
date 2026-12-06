<?php $this->load->view('finance/desktop/_styles'); ?>
<div class="mp-page-head">
  <div>
    <h2><?= htmlspecialchars($page_title ?? 'Settlements', ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="mp-page-sub">Successful MartPoint Pay payments for store invoices and online sales. Payments recorded directly in MartPoint are not included.</div>
  </div>
</div>

<div class="mp-table-wrap" style="padding:18px;">
  <?php $settlement_filters = $settlement_filters ?? array('from'=>'','to'=>''); ?>
  <form method="get" action="<?= base_url('accounts/settlements'); ?>" style="display:flex;gap:14px;align-items:flex-end;flex-wrap:wrap;margin-bottom:18px;">
    <div><label for="settlement-from">Transaction date from</label><input id="settlement-from" class="form-control" type="date" name="from" value="<?= htmlspecialchars($settlement_filters['from'], ENT_QUOTES, 'UTF-8'); ?>"></div>
    <div><label for="settlement-to">Transaction date to</label><input id="settlement-to" class="form-control" type="date" name="to" value="<?= htmlspecialchars($settlement_filters['to'], ENT_QUOTES, 'UTF-8'); ?>"></div>
    <button type="submit" class="mp-qa-btn blue"><i class="fa fa-filter"></i> Filter</button>
    <a class="mp-qa-btn" href="<?= base_url('accounts/settlements'); ?>">Clear</a>
  </form>

  <?php if(!empty($settlement_error)): ?><div class="alert alert-warning"><?= htmlspecialchars($settlement_error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
  <?php if(empty($settlement_error)): $settlement_summary = $settlement_summary ?? array(); ?>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin:0 0 18px;">
    <div style="padding:14px;border:1px solid var(--mp-border);border-radius:10px;background:var(--mp-surface);"><small>Filtered successful payments</small><div style="font-size:20px;font-weight:700;"><?= number_format((int)($settlement_summary['count'] ?? $settlement_total ?? 0)); ?></div></div>
    <div style="padding:14px;border:1px solid var(--mp-border);border-radius:10px;background:var(--mp-surface);"><small>Fleet net share</small><div style="font-size:20px;font-weight:700;">₦<?= number_format((float)($settlement_summary['net_share'] ?? 0), 2); ?></div></div>
    <div style="padding:14px;border:1px solid var(--mp-border);border-radius:10px;background:var(--mp-surface);"><small>Paid out</small><div style="font-size:20px;font-weight:700;">₦<?= number_format((float)($settlement_summary['paid_out'] ?? 0), 2); ?></div></div>
    <div style="padding:14px;border:1px solid var(--mp-border);border-radius:10px;background:var(--mp-surface);"><small>Awaiting payout</small><div style="font-size:20px;font-weight:700;">₦<?= number_format((float)($settlement_summary['awaiting_payout'] ?? 0), 2); ?></div></div>
    <div style="padding:14px;border:1px solid var(--mp-border);border-radius:10px;background:var(--mp-surface);"><small>Payout failed</small><div style="font-size:20px;font-weight:700;">₦<?= number_format((float)($settlement_summary['payout_failed'] ?? 0), 2); ?></div></div>
  </div>
  <?php if(!empty($settlement_summary['amount_unconfirmed'])): ?><p class="text-muted">Net share could not be confirmed for <?= (int)$settlement_summary['amount_unconfirmed']; ?> payment(s); those amounts are excluded from the payout totals.</p><?php endif; ?>
  <?php endif; ?>
  <div class="mp-dt-scroll">
    <table class="table mp-dt-table" width="100%">
      <thead><tr><th>Transaction date</th><th>Received</th><th>Payout date</th><th>Payout status</th></tr></thead>
      <tbody>
      <?php if(!empty($settlement_rows)): foreach($settlement_rows as $row): ?>
        <tr>
          <td><?= !empty($row['date']) ? htmlspecialchars(show_date($row['date']).' '.date('H:i', strtotime($row['date'])), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
          <td><?= is_numeric($row['amount'] ?? null) ? htmlspecialchars($row['currency'] ?: 'NGN', ENT_QUOTES, 'UTF-8').' '.number_format((float)$row['amount'], 2) : 'Awaiting provider details'; ?></td>
          <td><?= !empty($row['payout_date']) ? htmlspecialchars(show_date($row['payout_date']), ENT_QUOTES, 'UTF-8') : 'Pending'; ?></td>
          <td><span class="label <?= ($row['payout_status'] ?? 'pending') === 'success' ? 'label-success' : 'label-warning'; ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $row['payout_status'] ?? 'pending')), ENT_QUOTES, 'UTF-8'); ?></span></td>
        </tr>
      <?php endforeach; else: ?><tr><td colspan="4" class="text-center text-muted"><?= empty($settlement_error) ? 'No successful MartPoint Pay payments found for this store.' : 'Settlement records could not be loaded.'; ?></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if((int)$settlement_page_count > 1): ?><nav style="display:flex;justify-content:space-between;margin-top:16px;">
    <?php if((int)$settlement_page > 1): ?><a class="mp-qa-btn" href="<?= base_url('accounts/settlements').'?'.http_build_query(array_merge($settlement_filters, array('page'=>(int)$settlement_page - 1))); ?>">Previous</a><?php else: ?><span></span><?php endif; ?>
    <?php if((int)$settlement_page < (int)$settlement_page_count): ?><a class="mp-qa-btn" href="<?= base_url('accounts/settlements').'?'.http_build_query(array_merge($settlement_filters, array('page'=>(int)$settlement_page + 1))); ?>">Next</a><?php endif; ?>
  </nav><?php endif; ?>
</div>
