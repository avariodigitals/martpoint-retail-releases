<div class="ts-row ts-tools"><a class="ts-btn is-main" href="<?= base_url('tyre_suite/claim_new'); ?>"><i class="fa fa-plus" aria-hidden="true"></i> New claim</a></div>
<nav class="ts-chips" aria-label="Claims shown"><a href="<?= base_url('tyre_suite/claims'); ?>" class="<?= $all ? '' : 'is-on'; ?>">Open</a><a href="<?= base_url('tyre_suite/claims?show=all'); ?>" class="<?= $all ? 'is-on' : ''; ?>">All</a></nav>
<form method="get" action="<?= base_url('tyre_suite/claims'); ?>" class="ts-search"><label class="ts-hide" for="claim-q">Find a claim</label><input id="claim-q" type="search" name="q" value="<?= htmlspecialchars($search); ?>" placeholder="Claim, DOT, plate, customer or invoice"><button type="submit" class="ts-btn">Search</button></form>
<?php if (!$claims): ?><p class="ts-none"><?= $search !== '' ? 'No claim matches that.' : 'No open claims.'; ?></p><?php endif; ?>
<?php foreach ($claims as $c): ?>
<a class="ts-item" href="<?= base_url('tyre_suite/claim/'.(int)$c->id); ?>">
  <span><strong><?= htmlspecialchars($c->customer_name ?: 'Walk-in customer'); ?></strong><small><?= (float)$c->claim_qty; ?> x <?= htmlspecialchars($c->item_name); ?></small><small><?= htmlspecialchars(implode(' · ', array_filter(array($c->batch_lot, $faults[$c->fault_code] ?? '', $c->license_plate)))); ?></small></span>
  <span class="ts-num"><b class="ts-state is-<?= $c->status; ?>"><?= ucfirst(str_replace('_', ' ', $c->status)); ?></b><small><?= htmlspecialchars($c->claim_code); ?>, <?= date('d M', strtotime($c->received_at)); ?></small></span>
</a>
<?php endforeach; ?>
