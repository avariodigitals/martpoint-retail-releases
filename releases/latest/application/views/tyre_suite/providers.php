<?php if (!$providers): ?>
<div class="ts-card"><strong>No credit company set up yet</strong><p>Open Payment Modes, add or edit the company, then tick "A credit company pays you later". Its sales will be listed here.</p><?php if ($may_setup): ?><a class="ts-btn is-main" href="<?= base_url('payment_modes'); ?>">Open Payment Modes</a><?php endif; ?></div>
<?php else: ?>
<dl class="ts-sum">
  <div class="is-total"><dt>Still to arrive</dt><dd><?= mp_format_money($totals->owed); ?></dd></div>
  <div><dt>Sales waiting</dt><dd><?= (int)$totals->waiting; ?></dd></div>
  <div><dt>Received so far</dt><dd><?= mp_format_money($totals->received); ?></dd></div>
  <div><dt>Kept as charges</dt><dd><?= mp_format_money(max(0, $totals->settled - $totals->received)); ?></dd></div>
</dl>
<?php if ((int)$totals->unreferenced): ?><p class="ts-notice is-error"><?= (int)$totals->unreferenced; ?> waiting <?= (int)$totals->unreferenced === 1 ? 'sale has' : 'sales have'; ?> no approval reference. The company may not be able to trace <?= (int)$totals->unreferenced === 1 ? 'it' : 'them'; ?>.</p><?php endif; ?>
<nav class="ts-chips" aria-label="Payments shown"><a href="<?= base_url('tyre_suite/provider_payments'); ?>" class="<?= $received ? '' : 'is-on'; ?>">Waiting</a><a href="<?= base_url('tyre_suite/provider_payments?show=received'); ?>" class="<?= $received ? 'is-on' : ''; ?>">Received</a></nav>
<?php if (!$rows): ?><p class="ts-none"><?= $received ? 'Nothing marked as received yet.' : 'No credit company owes you anything.'; ?></p><?php endif; ?>
<?php foreach ($rows as $r): ?>
<div class="ts-item is-form">
  <span><strong><?= htmlspecialchars($r->customer_name ?: 'Walk-in customer'); ?></strong><small><?= htmlspecialchars($r->provider); ?> <?= trim((string)$r->payment_reference) !== '' ? htmlspecialchars($r->payment_reference) : '<b class="is-owing">no reference</b>'; ?></small><small><?= htmlspecialchars($r->sales_code); ?>, <?= date('d M Y', strtotime($r->payment_date)); ?></small></span>
  <span class="ts-num"><?= mp_format_money($r->payment); ?><?php if ($received): ?><small><?= mp_format_money($r->received_amount); ?> arrived <?= date('d M', strtotime($r->received_date)); ?></small><?php else: $days = (int)floor((strtotime(date('Y-m-d')) - strtotime($r->payment_date)) / 86400); ?><small><?= $days < 1 ? 'today' : $days.($days === 1 ? ' day' : ' days'); ?></small><?php endif; ?></span>
  <?php if ($may_mark): ?><?php if ($received): ?><?= form_open('tyre_suite/provider_receive/'.(int)$r->id); ?><button type="submit" name="undo" value="1" class="ts-link">Undo</button><?= form_close(); ?>
  <?php else: ?><details class="ts-more"><summary>Money arrived</summary><?= form_open('tyre_suite/provider_receive/'.(int)$r->id, array('class' => 'ts-form')); ?><div class="ts-grid is-two"><label>Amount received<input type="text" inputmode="decimal" name="amount" value="<?= (float)$r->payment; ?>" required></label><label>Date<input type="date" name="date" value="<?= date('Y-m-d'); ?>" min="<?= $r->payment_date; ?>" max="<?= date('Y-m-d'); ?>" required></label></div><button type="submit" class="ts-btn is-main">Save</button><?= form_close(); ?></details><?php endif; ?><?php endif; ?>
</div>
<?php endforeach; ?>
<p class="ts-foot">This list tracks what has arrived. It does not change your account balances.</p>
<?php endif; ?>
