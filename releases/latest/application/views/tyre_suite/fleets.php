<?php $this->load->view('tyre_suite/month', array('month_url' => 'tyre_suite/fleets')); ?>
<form method="get" action="<?= base_url('tyre_suite/fleets'); ?>" class="ts-search"><input type="hidden" name="month" value="<?= $month; ?>"><label class="ts-hide" for="fleet-q">Company name or phone</label><input id="fleet-q" type="search" name="q" value="<?= htmlspecialchars($search); ?>" placeholder="Any customer, by name or phone"><button type="submit" class="ts-btn is-main">Search</button></form>
<?php if (!$companies): ?><p class="ts-none"><?= $search !== '' ? 'No customer matches that.' : 'No customer has two or more vehicles on file yet. Add vehicles to a customer, or search for one above.'; ?></p><?php endif; ?>
<?php foreach ($companies as $c): ?>
<a class="ts-item" href="<?= base_url('tyre_suite/fleet/'.(int)$c->id.'?month='.$month); ?>">
  <span><strong><?= htmlspecialchars($c->customer_name); ?></strong><small><?= (int)$c->vehicles; ?> <?= (int)$c->vehicles === 1 ? 'vehicle' : 'vehicles'; ?> · <?= (int)$c->invoices; ?> <?= (int)$c->invoices === 1 ? 'invoice' : 'invoices'; ?> this month</small></span>
  <span class="ts-num"><small>Billed</small><?= mp_format_money($c->billed); ?></span>
  <span class="ts-num<?= $c->balance > 0.5 ? ' is-owing' : ''; ?>"><small>Owes today</small><?= mp_format_money(max(0, $c->balance)); ?></span>
</a>
<?php endforeach; ?>
