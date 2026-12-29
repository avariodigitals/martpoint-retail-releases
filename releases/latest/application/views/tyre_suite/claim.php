<?php $names = array('inspecting' => 'Start inspection', 'approved' => 'Approve', 'rejected' => 'Reject', 'awaiting_parts' => 'Waiting for new tyre', 'repaired' => 'Repaired', 'replaced' => 'Tyre replaced', 'refunded' => 'Money or credit given', 'resolved' => 'Close claim', 'cancelled' => 'Cancel claim'); ?>
<div class="ts-split">
<div>
  <div class="ts-card">
    <p><b class="ts-state is-<?= $claim->status; ?>"><?= ucfirst(str_replace('_', ' ', $claim->status)); ?></b></p>
    <strong><?= (float)$claim->claim_qty; ?> x <?= htmlspecialchars($claim->item_name); ?></strong>
    <dl class="ts-facts">
      <div><dt>Fault</dt><dd><?= htmlspecialchars($faults[$claim->fault_code] ?? 'Not recorded'); ?></dd></div>
      <div><dt>DOT</dt><dd><?= htmlspecialchars($claim->batch_lot); ?><?= $claim->age !== '' ? ', '.$claim->age.' old' : ''; ?></dd></div>
      <div><dt>Tread left</dt><dd><?= (float)$claim->tread_mm; ?> mm<?= $claim->tread_new_mm !== null ? ' of '.(float)$claim->tread_new_mm.' mm' : ''; ?></dd></div>
      <div><dt>Sold</dt><dd><?= htmlspecialchars($claim->sales_code); ?>, <?= date('d M Y', strtotime($claim->sales_date)); ?></dd></div>
      <?php if ($claim->mileage): ?><div><dt>Mileage</dt><dd><?= number_format((int)$claim->mileage); ?> km</dd></div><?php endif; ?>
      <?php if ($claim->mobile): ?><div><dt>Phone</dt><dd><?= htmlspecialchars($claim->mobile); ?></dd></div><?php endif; ?>
      <?php if ($claim->credit_amount !== null): ?><div><dt>Credit agreed</dt><dd><?= mp_format_money($claim->credit_amount); ?></dd></div><?php endif; ?>
      <?php if ($claim->supplier_ref): ?><div><dt>Supplier claim</dt><dd><?= htmlspecialchars($claim->supplier_ref); ?></dd></div><?php endif; ?>
    </dl>
    <p><?= nl2br(htmlspecialchars($claim->issue)); ?></p>
    <?php if ($claim->dot_known && !$claim->dot_matches): ?><p class="ts-notice is-error">This DOT is not one recorded on <?= htmlspecialchars($claim->sales_code); ?>. Check that the tyre is one you sold.</p><?php endif; ?>
    <?php if ($claim->warranty_over): ?><p class="ts-notice is-error">The warranty recorded on this sale ended on <?= date('d M Y', strtotime($claim->warranty_end)); ?>.</p><?php endif; ?>
    <?php if ($claim->guide !== null): ?><p class="ts-notice"><?= $claim->left_percent; ?>% of the usable tread is left. That share of the price paid is <?= mp_format_money($claim->guide); ?>. Your supplier's terms decide the real credit.</p><?php endif; ?>
  </div>
  <?php if ($claim->photos || $photo_room): ?><div class="ts-card"><strong>Photos</strong>
    <div class="ts-photos"><?php foreach ($claim->photos as $n => $p): ?><a href="<?= base_url($p->path); ?>" target="_blank" rel="noopener"><img src="<?= base_url($p->path); ?>" alt="Tyre photo <?= $n + 1; ?>" loading="lazy"></a><?php endforeach; ?></div>
    <?php if ($photo_room): ?><?= form_open_multipart('tyre_suite/claim_photos/'.(int)$claim->id, array('class' => 'ts-form', 'data-photos' => (int)$photo_room)); ?><label><?= $claim->photos ? 'Add more' : 'Add photos'; ?><input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label><button type="submit" class="ts-btn">Upload</button><?= form_close(); ?><?php endif; ?>
  </div><?php endif; ?>
</div>
<div>
  <?php if ($may_decide): ?><div class="ts-card"><strong><?= $next ? 'Decide' : 'Claim closed'; ?></strong>
    <?= form_open('tyre_suite/claim_update/'.(int)$claim->id, array('class' => 'ts-form')); ?>
      <?php if ($next): ?><label>Note<textarea name="note" rows="3" maxlength="2000" placeholder="Your reason, or what was done"></textarea></label><?php endif; ?>
      <div class="ts-grid is-two">
        <label>Credit agreed<input type="text" inputmode="decimal" name="credit_amount" value="<?= $claim->credit_amount !== null ? (float)$claim->credit_amount : ''; ?>"></label>
        <label>Supplier claim number<input type="text" name="supplier_ref" maxlength="100" value="<?= htmlspecialchars((string)$claim->supplier_ref); ?>"></label>
      </div>
      <div class="ts-row"><?php foreach ($next as $n): ?><button type="submit" name="status" value="<?= $n; ?>" class="ts-btn<?= in_array($n, array('approved', 'resolved'), true) ? ' is-main' : (in_array($n, array('rejected', 'cancelled'), true) ? ' is-bad' : ''); ?>"><?= $names[$n]; ?></button><?php endforeach; ?><button type="submit" name="status" value="" class="ts-btn">Save without moving</button></div>
    <?= form_close(); ?>
    <?php if (in_array($claim->status, array('approved', 'replaced', 'refunded', 'resolved'), true)): ?><p class="ts-dim">A claim does not move stock or money. To swap or refund the tyre, <?php if ($may_return): ?><a href="<?= base_url('sales_return/add/'.(int)$claim->sales_id); ?>">record a Warranty return on <?= htmlspecialchars($claim->sales_code); ?></a><?php else: ?>ask a manager to record a Warranty return on <?= htmlspecialchars($claim->sales_code); ?><?php endif; ?>.</p><?php endif; ?>
  </div><?php endif; ?>
  <div class="ts-card"><strong>History</strong><?php foreach ($claim->history as $e): ?><div class="ts-line"><span><b><?= ucfirst(str_replace('_', ' ', $e->to_status)); ?></b><?php if ($e->note): ?><small><?= nl2br(htmlspecialchars($e->note)); ?></small><?php endif; ?></span><span class="ts-num"><small><?= date('d M Y, H:i', strtotime($e->created_at)); ?></small></span></div><?php endforeach; ?></div>
</div>
</div>
